from http.client import HTTPConnection
import json
import os
from pathlib import Path
import secrets
import socket
import sqlite3
import subprocess
import tempfile
import time
from contextlib import contextmanager

import redis
from websockets.sync.client import connect

from broker import Consumer

ORDER = {"request": "purchase-7", "sku": " book ", "units": 2}
BUY = json.dumps(ORDER)
CONFLICT = json.dumps(dict(ORDER, units=1))
FORGED = json.dumps(dict(ORDER, buyer="leo"))
BROKEN = '{"units":'
CASES = [(FORGED, "invalid", 422, 65), (BROKEN, "malformed", 400, 65),
         (BUY, "paid", 201, 0), (BUY, "replayed", 200, 0), (CONFLICT, "conflict", 409, 65)]


def expect(reply, status):
    assert reply == {"status": status, "cents": 2500 if status in ("paid", "replayed") else None}, reply


def ledger(paid):
    with sqlite3.connect(folder / "ledger.db") as db:
        row = db.execute("""SELECT (SELECT units FROM inventory WHERE sku='BOOK'),
            (SELECT cents FROM wallets WHERE buyer='ana'), (SELECT cents FROM wallets WHERE buyer='leo'),
            (SELECT count(*) FROM receipts)""").fetchone()
        assert row == ((3, 2500, 100, 1) if paid else (5, 5000, 100, 0)), row
        if paid:
            assert db.execute("SELECT buyer,request,sku,units,cents FROM receipts").fetchall() == [
                ("ana", "purchase-7", "BOOK", 2, 2500)]


def reset():
    (folder / "ledger.db").unlink(missing_ok=True)
    with sqlite3.connect(folder / "ledger.db") as db:
        db.executescript((Path(env["GUIDE"]) / "schema.sql").read_text())
    ledger(False)


@contextmanager
def server(*args):
    proc = subprocess.Popen(["php", *args], env=env, stdin=subprocess.PIPE, stdout=subprocess.PIPE, text=True)
    try:
        yield proc
    finally:
        if proc.poll() is None:
            proc.terminate()
        proc.wait(timeout=5)


def console(payload, code):
    result = subprocess.run(["php", "console.php", "buy", payload], env=env, capture_output=True, timeout=5)
    assert result.returncode == code, result
    return json.loads(result.stdout)


def http(payload, code, token):
    connection = HTTPConnection("127.0.0.1", port, timeout=4)
    try:
        connection.request("POST", "/orders", payload, {"Content-Type": "application/json",
                           "Authorization": "Bearer " + token})
        response = connection.getresponse()
        assert response.status == code, (response.status, response.read())
        return json.loads(response.read())
    finally:
        connection.close()


def duplex():
    with server("socket.php") as proc:
        address = proc.stdout.readline().strip()
        with connect("ws://" + address, origin="http://127.0.0.1", proxy=None, open_timeout=4,
                     close_timeout=2, additional_headers={"Authorization": "Bearer " + token}) as ws:
            for i, (payload, status, _, _) in enumerate(CASES):
                ws.send(payload)
                expect(json.loads(ws.recv(timeout=4)), status)
                ledger(i >= 2)
            grant.write_text("")
            ws.send(BUY)
            expect(json.loads(ws.recv(timeout=4)), "denied")
            grant.write_text(token)
            ledger(True)
        proc.stdin.write("stop\n")
        proc.stdin.flush()
        assert proc.wait(timeout=5) == 0


def batch(lines, code=0):
    result = subprocess.run(["php", "consume.php", "batch"], env=env, capture_output=True, timeout=5,
                            input=("\n".join(lines) + "\n").encode())
    assert result.returncode == code, result
    return [json.loads(line) for line in result.stdout.splitlines()]


def blocked(consumer):
    try:
        consumer.acknowledge()
    except RuntimeError as error:
        assert str(error) == "No confirmed purchase"
        return
    raise AssertionError("Unexpected ACK")


def broker_corpus(client):
    # Independent requests on the same ledger. Pending refusals are quarantined
    # in the test group until the coordinator destroys its disposable stream.
    key = "fl13:" + secrets.token_hex(10)
    client.xgroup_create(key, Consumer.group, id="0", mkstream=True)
    try:
        pending = 0
        for i, (payload, status, _, _) in enumerate(CASES):
            client.xadd(key, {"order": payload})
            consumer = Consumer(client, key, env)
            expect(consumer.read(), status)
            ledger(i >= 2)
            if status in ("paid", "replayed"):
                consumer.acknowledge()
            else:
                blocked(consumer)
                pending += 1
            assert client.xpending(key, Consumer.group)["pending"] == pending
    finally:
        client.delete(key)


def delivery(client):
    key = "fl13:" + secrets.token_hex(10)
    client.xgroup_create(key, Consumer.group, id="0", mkstream=True)
    try:
        first = client.xadd(key, {"order": BUY})
        client.xadd(key, {"order": CONFLICT})
        with sqlite3.connect(folder / "ledger.db") as db:
            db.execute("CREATE TRIGGER fault BEFORE INSERT ON receipts BEGIN SELECT RAISE(ABORT,'fault'); END")
        worker = Consumer(client, key, env)
        expect(worker.read(), "unavailable")
        blocked(worker)
        ledger(False)
        assert client.xpending(key, Consumer.group)["pending"] == 1
        with sqlite3.connect(folder / "ledger.db") as db:
            db.execute("DROP TRIGGER fault")
        worker = Consumer(client, key, env)
        expect(worker.recover(first), "paid")
        ledger(True)
        try:
            worker.read()
        except RuntimeError as error:
            assert str(error) == "Delivery still in flight"
        else:
            raise AssertionError("Second admission without credit")
        # Discard the reply after durable commit, before XACK.
        assert client.xpending(key, Consumer.group)["pending"] == 1
        worker = Consumer(client, key, env)
        expect(worker.recover(first), "replayed")
        worker.acknowledge()
        assert client.xpending(key, Consumer.group)["pending"] == 0
        expect(worker.read(), "conflict")
        blocked(worker)
        assert client.xpending(key, Consumer.group)["pending"] == 1
        ledger(True)
    finally:
        client.delete(key)


with tempfile.TemporaryDirectory() as root:
    folder = Path(root)
    token = secrets.token_hex(24)
    grant = folder / "grant"
    grant.write_text(token)
    env = dict(os.environ, FL13_DIR=root, FL13_TOKEN=token)
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        port = sock.getsockname()[1]
    with server("-S", f"127.0.0.1:{port}", "http.php") as http_server:
        for _ in range(100):
            try:
                with socket.create_connection(("127.0.0.1", port), timeout=.1):
                    break
            except OSError:
                time.sleep(.02)
        reset()
        expect(http(BUY, 401, "wrong"), "denied")
        expect(http("x" * 1025, 413, token), "oversize")
        ledger(False)
        for i, (payload, status, code, _) in enumerate(CASES):
            expect(http(payload, code, token), status)
            ledger(i >= 2)
        expect(console(BUY, 0), "replayed")
        grant.write_text("")
        expect(console(BUY, 77), "denied")
        grant.write_text(token)
        expect(batch([BUY])[0], "replayed")
        ledger(True)
        print("HTTP and cross-channel replay passed")
    reset()
    for i, (payload, status, _, code) in enumerate(CASES):
        expect(console(payload, code), status)
        ledger(i >= 2)
    reset()
    with sqlite3.connect(folder / "ledger.db") as db:
        db.execute("CREATE TRIGGER fault BEFORE INSERT ON receipts BEGIN SELECT RAISE(ABORT,'fault'); END")
    expect(console(BUY, 75), "unavailable")
    assert batch([BUY, BUY], 75) == [{"status": "unavailable", "cents": None}]
    ledger(False)
    reset()
    duplex()
    reset()
    for response, (_, status, _, _) in zip(batch([case[0] for case in CASES]), CASES, strict=True):
        expect(response, status)
    ledger(True)
    reset()
    assert batch(["x" * 1025, BUY], 75) == [{"status": "oversize", "cents": None}]
    assert len(batch([BROKEN] * 100 + [BUY], 75)) == 100
    ledger(False)
    print("Console, WebSocket revocation and bounded batch passed")
    client = redis.Redis(host="127.0.0.1", port=int(os.getenv("FL13_PORT", "6379")), socket_timeout=4)
    broker_corpus(client)
    reset()
    delivery(client)
    print("Redis rollback, credit, redelivery and ACK passed")
