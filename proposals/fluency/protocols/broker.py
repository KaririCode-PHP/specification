"""Single-credit Redis Streams consumer for the disposable FL-13 fixture."""
import json
import subprocess


class Consumer:
    group = "checkout"

    def __init__(self, broker, key, env):
        self.broker = broker
        self.key = key
        self.env = env
        self.pending = None

    def read(self):
        if self.pending is not None:
            raise RuntimeError("Delivery still in flight")
        streams = self.broker.xreadgroup(self.group, "first", {self.key: ">"}, count=1)
        if not streams:
            return None
        [(key, [message])] = streams
        return self._run(message)

    def recover(self, message_id):
        if self.pending is not None:
            raise RuntimeError("Delivery still in flight")
        # The test coordinator has already stopped the first worker.
        [message] = self.broker.xclaim(self.key, self.group, "replacement", 0, [message_id])
        return self._run(message)

    def _run(self, message):
        self.pending, fields = message
        self.reply = {"status": "unknown"}
        result = subprocess.run(
            ["php", "consume.php", "delivery"], env=self.env, input=fields[b"order"],
            capture_output=True, check=True, timeout=5,
        )
        self.reply = json.loads(result.stdout)
        return self.reply

    def acknowledge(self):
        if self.pending is None or self.reply["status"] not in ("paid", "replayed"):
            raise RuntimeError("No confirmed purchase")
        if self.broker.xack(self.key, self.group, self.pending) != 1:
            raise RuntimeError("Confirmation unavailable")
        self.pending = None
