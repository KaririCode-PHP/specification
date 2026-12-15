"""Disposable PostgreSQL cluster only. Run from this directory."""
from concurrent.futures import ThreadPoolExecutor
import http.client
import json
import os
from pathlib import Path
import secrets
import socket
import subprocess
import time

import grpc

schema = 'f02_' + secrets.token_hex(8)
psql = ['psql', '-X', '-qAt', '-v', 'ON_ERROR_STOP=1', '-d', 'postgres']
base = dict(os.environ, PGOPTIONS='-c search_path=' + schema, PGAPPNAME=schema)
order = dict(token='alpha', key='one', input=dict(quantity=2, sku='LIVRO-1'))


def check(ok, label):
    if not ok:
        raise RuntimeError(label)


def sql(statement):
    return subprocess.check_output(psql, input=statement, env=base, text=True, timeout=15).strip()


def counts(n):
    for table in ['receipt', 'orders', 'outbox', 'audit']:
        check(sql('SELECT count(*) FROM ' + table) == str(n), table)


def cli(request, code=0, lose=False):
    proc = subprocess.run(['php', 'edge.php'], input=json.dumps(request), text=True, timeout=15,
                          stdout=subprocess.PIPE, env=dict(base, F02_LOSE_REPLY=str(int(lose))))
    check(proc.returncode == code, (code, proc.returncode, proc.stdout))
    return proc.stdout


def unary(raw, context):
    # JSON over a real loopback unary RPC. PHP CLI is the subprocess bridge.
    proc = subprocess.run(['php', 'edge.php'], input=raw, stdout=subprocess.PIPE, env=base, timeout=8)
    if proc.returncode:
        status = {77: grpc.StatusCode.PERMISSION_DENIED, 75: grpc.StatusCode.ALREADY_EXISTS,
                  65: grpc.StatusCode.INVALID_ARGUMENT, 66: grpc.StatusCode.NOT_FOUND}
        context.abort(status.get(proc.returncode, grpc.StatusCode.UNKNOWN), 'Order not confirmed')
    return proc.stdout


def post(port):
    client = http.client.HTTPConnection('127.0.0.1', port, timeout=15)
    try:
        client.request('POST', '/orders', json.dumps(order))
        response = client.getresponse()
        body = response.read()
        check(response.status == 201, body)
        return json.loads(body)
    finally:
        client.close()


def wait_for(condition):
    limit = time.monotonic() + 6
    while not condition():
        if time.monotonic() > limit:
            raise TimeoutError('Expected PostgreSQL blocking relation or listener')
        time.sleep(.025)


def race(port):
    gate = subprocess.Popen(psql, stdin=subprocess.PIPE, stdout=subprocess.PIPE, text=True, env=base)
    try:
        gate.stdin.write("BEGIN; LOCK TABLE orders IN SHARE MODE; SELECT pg_backend_pid();\n")
        gate.stdin.flush()
        pid = int(gate.stdout.readline())
        with ThreadPoolExecutor(max_workers=2) as pool:
            try:
                first = pool.submit(post, port)
                blocked = f"SELECT pid FROM pg_stat_activity WHERE application_name='{schema}' AND {pid}=ANY(pg_blocking_pids(pid))"
                wait_for(lambda: sql(blocked))
                writer = int(sql(blocked))
                second = pool.submit(cli, order)
                wait_for(lambda: sql(blocked.replace(str(pid) + '=ANY', str(writer) + '=ANY')))
            finally:
                gate.communicate('COMMIT;\n', timeout=5)
            answer = first.result()
            check(answer == json.loads(second.result()) and answer['total'] == 2500, answer)
            counts(1)
            print('HTTP writer and CLI contender blocked in sequence, one durable set')
            return answer
    finally:
        if gate.poll() is None:
            gate.kill()
            gate.wait()


def exercise(port):
    first = race(port)
    sql('UPDATE catalog SET cents=1600')
    rpc = grpc.server(ThreadPoolExecutor(max_workers=1))
    rpc.add_generic_rpc_handlers((grpc.method_handlers_generic_handler(
        'Orders', {'Create': grpc.unary_unary_rpc_method_handler(unary)}),))
    address = '127.0.0.1:' + str(rpc.add_insecure_port('127.0.0.1:0'))
    rpc.start()
    try:
        with grpc.insecure_channel(address) as channel:
            call = channel.unary_unary('/Orders/Create')
            check(json.loads(call(json.dumps(order).encode(), timeout=10)) == first, 'repriced replay')
            for payload, expected in [
                (dict(order, input=dict(order['input'], quantity=3)), grpc.StatusCode.ALREADY_EXISTS),
                (dict(order, token='unknown'), grpc.StatusCode.PERMISSION_DENIED),
            ]:
                try:
                    call(json.dumps(payload).encode(), timeout=10)
                except grpc.RpcError as failure:
                    check(failure.code() == expected, failure.code())
                else:
                    raise RuntimeError('Expected unary rejection')
    finally:
        rpc.stop(0).wait()
    counts(1)
    print('gRPC replay preserved the original price')
    for request, code, outcome in [
        (dict(order, input=dict(order['input'], quantity=3)), 75, 'conflict'),
        (dict(order, input=dict(order['input'], quantity=True)), 65, 'invalid'),
        (dict(order, key='missing', input=dict(order['input'], sku='OTHER')), 66, 'missing'),
        (dict(order, token='unknown'), 77, 'denied'),
    ]:
        check(json.loads(cli(request, code)) == {'outcome': outcome}, outcome)
    sql("DELETE FROM access_grant WHERE tenant='a' AND actor='buyer'")
    check(json.loads(cli(order, 77)) == {'outcome': 'denied'}, 'revocation')
    counts(1)
    for token in ['beta', 'gamma']:
        check(json.loads(cli(dict(order, token=token)))['total'] == 3200, token)
    counts(3)
    print('conflict, invalid, missing, denied, revocation and distinct scopes passed')
    fresh = dict(order, token='beta', key='lost')
    sql('ALTER TABLE audit ADD CONSTRAINT unavailable CHECK (false) NOT VALID')
    check(json.loads(cli(fresh, 70)) == {'outcome': 'uncertain'}, 'audit failure')
    counts(3)
    sql('ALTER TABLE audit DROP CONSTRAINT unavailable')
    sql("""CREATE FUNCTION omit_audit() RETURNS trigger LANGUAGE plpgsql AS
        $$ BEGIN RETURN NULL; END $$;
        CREATE TRIGGER omit BEFORE INSERT ON audit FOR EACH ROW EXECUTE FUNCTION omit_audit()""")
    check(json.loads(cli(fresh, 70)) == {'outcome': 'uncertain'}, 'silent audit omission')
    counts(3)
    sql('DROP TRIGGER omit ON audit')
    sql("""CREATE TABLE allowed (id bigint PRIMARY KEY);
        INSERT INTO allowed SELECT id FROM audit;
        ALTER TABLE audit ADD CONSTRAINT deferred_guard FOREIGN KEY (id)
        REFERENCES allowed(id) DEFERRABLE INITIALLY DEFERRED""")
    check(json.loads(cli(fresh, 70)) == {'outcome': 'uncertain'}, 'deferred rejection')
    counts(3)
    sql('ALTER TABLE audit DROP CONSTRAINT deferred_guard')
    print('zero-row audit and deferred commit rejection left no partial order')
    check(cli(fresh, 73, lose=True) == '', 'lost response')
    counts(4)
    sql('UPDATE catalog SET cents=2000')
    replay = json.loads(cli(fresh))
    check(replay['total'] == 3200, 'receipt recovery')
    counts(4)
    event = int(replay['id'])
    deliver = f'INSERT INTO fulfillment SELECT event FROM outbox WHERE event={event} AND NOT acknowledged ON CONFLICT DO NOTHING'
    sql(deliver)
    sql(deliver)
    check(sql('SELECT event FROM fulfillment') == str(event), 'redelivery')
    sql(f'UPDATE outbox SET acknowledged=true WHERE event={event}')
    print('audit rollback, lost reply, restart, local receiver redelivery passed')


def listening(port):
    with socket.socket() as sock:
        return sock.connect_ex(('127.0.0.1', port)) == 0


sql('CREATE SCHEMA ' + schema)
try:
    sql(Path('schema.sql').read_text())
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        port = sock.getsockname()[1]
    writer = base.get('F04_HTTP_STORE', base.get('F04_STORE', 'pdo'))
    server = subprocess.Popen(['php', '-S', f'127.0.0.1:{port}', 'edge.php'], env=dict(base, F04_STORE=writer))
    try:
        wait_for(lambda: listening(port))
        exercise(port)
    finally:
        server.terminate()
        server.wait(timeout=5)
finally:
    sql('DROP SCHEMA ' + schema + ' CASCADE')
