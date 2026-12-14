"""F-03 loopback journey. Only use a disposable cluster."""
import http.client
import json
import os
from pathlib import Path
import secrets
import socket
import subprocess
import time

from websockets.sync.client import connect
from websockets.exceptions import ConnectionClosedError

schema = 'f03_' + secrets.token_hex(8)
env = dict(os.environ, PGOPTIONS='-c search_path=' + schema)


def check(ok, detail):
    if not ok:
        raise AssertionError(detail)


def sql(statement):
    return subprocess.check_output(['psql', '-XqAt', '-v', 'ON_ERROR_STOP=1', '-d', 'postgres'],
                                   env=env, text=True, input=statement, timeout=10).strip()


def exchange(path, status, body=None, token='alpha', cursor=None):
    headers = {'Authorization': 'Bearer ' + token, 'Content-Type': 'application/json'}
    if cursor:
        headers['Last-Event-ID'] = cursor
    conn = http.client.HTTPConnection('127.0.0.1', port, timeout=5)
    try:
        conn.request('POST' if body else 'GET', path, json.dumps(body) if body else None, headers)
        response = conn.getresponse()
        data = response.read().decode()
        check(response.status == status, (response.status, data))
        if path.startswith('/events/') and status == 200:
            check(response.getheader('Content-Type').startswith('text/event-stream'), path)
        return data
    finally:
        conn.close()


def query(key, token='alpha'):
    reply = json.loads(exchange('/graphql', 200, dict(document='OrderStatus.v1', variables=dict(id=key)), token))
    check('errors' not in reply, reply)
    return reply['data']['order']


def frames(raw):
    lines = raw.splitlines()
    return ([s[3:].strip() for s in lines if s.startswith('id:')],
            [json.loads(s[5:]) for s in lines if s.startswith('data:')])


def worker(mode, code, expected):
    result = subprocess.run(['php', 'deliver.php', mode], capture_output=True, env=env, timeout=5)
    check(result.returncode == code and result.stdout.decode() == expected, result)


def journey(ws):
    order = json.loads(exchange('/orders', 201, dict(token='alpha', key='first', input=dict(sku='LIVRO-1', quantity=2))))
    key = str(order['id'])
    events = '/events/' + key
    first, last = key + '-1', key + '-2'
    start = dict(id=key, total=2500, phase='accepted')
    done = dict(start, phase='fulfilled')

    def poll(**extra):
        ws.send(json.dumps(dict(id=key, **extra)))
        return json.loads(ws.recv(timeout=3))

    check(query(key) == poll() == start, 'initial views')
    check(query(key, 'beta') is None, 'foreign query')
    check(poll(tenant='b') == {'status': 404}, 'tenant override')
    exchange(events, 404, token='beta')
    exchange(events, 409, cursor='999-1')
    exchange(events, 409, cursor=last)
    check(frames(exchange(events, 200)) == ([first], [start]), 'initial frame')
    check(frames(exchange(events, 200, cursor=first)) == ([], []), 'pending')
    print('accepted, scoped reads and nonterminal cursor passed')
    subprocess.run(['php', 'cost.php', key], env=env, check=True, timeout=45)
    worker('interrupt', 73, '')
    check(sql('SELECT acknowledged FROM outbox') == 'f', 'premature acknowledgement')
    check(query(key) == poll() == done, 'committed effect before ack')
    check(frames(exchange(events, 200, cursor=first)) == ([last], [done]), 'resume')
    check(frames(exchange(events, 200)) == ([first, last], [start, done]), 'full replay')
    exchange(events, 204, cursor=last)
    worker('reconcile', 0, 'reconciled')
    worker('reconcile', 0, 'idle')
    check(sql('SELECT count(*) FROM fulfillment') == '1', 'duplicate fulfillment')
    check(sql('SELECT acknowledged FROM outbox') == 't', 'lost ack')
    print('post-commit crash, replay, single receiver effect and CLI reconciliation passed')
    sql("DELETE FROM access_grant WHERE tenant='a'")
    check(query(key) is None and poll() == {'status': 404}, 'revoked reads')
    exchange(events, 404, cursor=first)
    ws.send('x' * 1025)
    try:
        ws.recv(timeout=3)
    except ConnectionClosedError as exc:
        check(exc.rcvd and exc.rcvd.code == 1009, exc)
    else:
        raise AssertionError('oversize accepted')


def run():
    server = subprocess.Popen(['php', '-S', f'127.0.0.1:{port}', 'router.php'], env=env)
    try:
        for _ in range(100):
            with socket.socket() as sock:
                if sock.connect_ex(('127.0.0.1', port)) == 0:
                    break
            time.sleep(.025)
        proc = subprocess.Popen(['php', 'socket.php'], env=env, stdin=subprocess.PIPE,
                                stdout=subprocess.PIPE, text=True)
        try:
            address = 'ws://' + proc.stdout.readline().strip()
            with connect(address, origin='http://127.0.0.1',
                         additional_headers={'Authorization': 'Bearer alpha'}, proxy=None,
                         open_timeout=5, close_timeout=3) as ws:
                with connect(address, origin='http://127.0.0.1', proxy=None, close_timeout=3) as slow:
                    slow.send(json.dumps(dict(probe='overflow')))
                    try:
                        slow.recv(timeout=3)
                    except ConnectionClosedError as exc:
                        check(exc.rcvd is None, 'unexpected close frame')
                    else:
                        raise AssertionError('output limit bypassed')
                journey(ws)
            output, _ = proc.communicate('stop\n', timeout=5)
            stats = json.loads(output)
            check(proc.returncode == 0 and stats['active'] == 0 and stats['closed'] == 2, stats)
            print('revocation, size limit and closure passed')
        finally:
            if proc.poll() is None:
                proc.kill()
                proc.wait()
    finally:
        server.terminate()
        server.wait(timeout=5)


with socket.socket() as temp:
    temp.bind(('127.0.0.1', 0))
    port = temp.getsockname()[1]
sql('CREATE SCHEMA ' + schema)
try:
    sql(Path('../operation/schema.sql').read_text())
    run()
finally:
    sql('DROP SCHEMA ' + schema + ' CASCADE')
