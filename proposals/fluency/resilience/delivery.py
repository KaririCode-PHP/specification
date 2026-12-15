"""One consumer group, one live checkout worker, no automatic replay of writes."""
import base64
import json
import os
from pathlib import Path
import secrets
import select
import sqlite3
import subprocess
import tempfile

import redis


class Worker:
    def __init__(self, client, stream, env):
        self.client = client
        self.stream = stream
        self.finish = client.register_script(Path("settle.lua").read_text())
        self.process = subprocess.Popen(["php", "worker.php"], env=env, text=True,
                                        stdin=subprocess.PIPE, stdout=subprocess.PIPE)

    def call(self, mode, payload):
        # One synchronous request at a time, bounded before encoding the envelope.
        if len(payload) > 1024:
            return "oversize"
        self.process.stdin.write(json.dumps([mode, base64.b64encode(payload).decode()]) + "\n")
        self.process.stdin.flush()
        if not select.select([self.process.stdout], [], [], 4)[0]:
            raise TimeoutError("No worker result")
        return json.loads(self.process.stdout.readline())["status"]

    def receive(self, owner, previous=None):
        if previous is None:
            [(_, [(identity, fields)])] = self.client.xreadgroup("orders", owner, {self.stream: ">"}, count=1)
        else:
            [(identity, fields)] = self.client.xclaim(self.stream, "orders", owner, 0, [previous])
        [pending] = self.client.xpending_range(self.stream, "orders", identity, identity, 1)
        if pending["consumer"] != owner:
            raise RuntimeError("Lost delivery ownership")
        count = pending["times_delivered"]
        status = self.call("first" if previous is None and count == 1 else "recover", fields[b"order"])
        return ["orders", identity, owner, count, status]

    def settle(self, ticket):
        return self.finish(keys=[self.stream, self.stream + ":dead"], args=ticket)

    def close(self):
        self.process.stdin.close()
        try:
            self.process.wait(timeout=4)
        except subprocess.TimeoutExpired:
            self.process.kill()
            self.process.wait()
            raise
        assert self.process.returncode == 0


def exercise(client, key, folder, local):
    wire = {"request": "r1", "sku": "BOOK", "units": 2}
    token = secrets.token_hex(24)
    env = dict(os.environ, FL13_DIR=str(folder), FL13_TOKEN=token, FL14_LOCAL="1" if local else "0")
    grant = folder / "grant"
    grant.write_text(token)
    db = sqlite3.connect(folder / "ledger.db", isolation_level=None)
    db.executescript((Path(env["GUIDE"]) / "schema.sql").read_text())
    client.xgroup_create(key, "orders", id="0", mkstream=True)
    worker = Worker(client, key, env)
    try:
        malformed = client.xadd(key, {"order": "{"})
        stale = worker.receive(b"a")
        current = worker.receive(b"b", malformed)
        assert stale[-1] == current[-1] == "malformed"
        assert worker.settle(stale) == 0
        client.set(key + ":dead", "wrong-type")
        try:
            worker.settle(current)
        except redis.ResponseError as error:
            assert "WRONGTYPE" in str(error)
        else:
            raise AssertionError("Expected a dead-letter storage error")
        assert client.xpending(key, "orders")["pending"] == 1
        client.delete(key + ":dead")
        assert worker.settle(current) == 1 and worker.settle(current) == 0
        assert client.xrange(key + ":dead")[0][1] == {b"source": malformed, b"reason": b"malformed"}

        identity = client.xadd(key, {"order": json.dumps(wire)})
        paid = worker.receive(b"a")
        assert paid[-1] == "paid"
        # Simulate loss after commit. Even a reclaim by the same name invalidates its prior ticket.
        worker.close()
        worker = Worker(client, key, env)
        grant.write_text("")
        denied = worker.receive(b"a", identity)
        assert denied[-1] == "denied" and worker.settle(denied) == 0
        assert worker.settle(paid) == 0
        grant.write_text(token)
        replay = worker.receive(b"b", identity)
        assert replay[-1] == "replayed" and worker.settle(replay) == 1
        client.xadd(key, {"order": json.dumps(dict(wire, units=1))})
        conflict = worker.receive(b"a")
        assert conflict[-1] == "conflict" and worker.settle(conflict) == 1

        db.execute("CREATE TRIGGER fault BEFORE INSERT ON receipts BEGIN SELECT RAISE(ABORT,'fault'); END")
        missing = client.xadd(key, {"order": json.dumps(dict(wire, request="r2"))})
        unknown = worker.receive(b"a")
        assert unknown[-1] == "unknown" and worker.settle(unknown) == 0
        db.execute("DROP TRIGGER fault")
        lookup = worker.receive(b"b", missing)
        assert lookup[-1] == "unknown" and worker.settle(lookup) == 0
        assert client.xpending(key, "orders")["pending"] == 1
        assert client.xlen(key + ":dead") == 2
        assert db.execute("""SELECT (SELECT count(*) FROM receipts),
            (SELECT cents FROM wallets WHERE buyer='ana'), (SELECT units FROM inventory)""").fetchone() == (1, 2500, 3)
    finally:
        worker.close()
        db.close()


client = redis.Redis(host="127.0.0.1", port=int(os.getenv("FL13_PORT", "6379")), socket_timeout=4)
for local in (False, True):
    key = "fl14:{" + secrets.token_hex(12) + "}"
    try:
        with tempfile.TemporaryDirectory() as directory:
            exercise(client, key, Path(directory), local)
    finally:
        client.delete(key, key + ":dead")
    profile = "local" if local else "standard"
    print(f"FL-14 dead letters, stale acknowledgements and read-only recovery passed ({profile})")
