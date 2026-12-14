"""Bounded reference model. No transport or wall clock in this check."""
from collections import deque
from dataclasses import dataclass, replace


@dataclass(frozen=True)
class Session:
    budget: int = 3
    buffered: int = 0
    sent: int = 0
    cursor: int = 0
    open: bool = True
    releases: int = 0

    def step(self, action):
        if not self.open:
            return self
        if action in ('cancel', 'revoke') or (action == 'tick' and self.budget == 1):
            return replace(self, open=False, releases=1, buffered=0, budget=0)
        if action == 'tick':
            return replace(self, budget=self.budget - 1)
        if action == 'offer' and self.buffered < 2 and self.sent + self.buffered < 4:
            return replace(self, buffered=self.buffered + 1)
        if action == 'flush' and self.buffered:
            return replace(self, buffered=self.buffered - 1, sent=self.sent + 1)
        if action == 'confirm' and self.cursor < self.sent:
            return replace(self, cursor=self.cursor + 1)
        return self


seen = {Session()}
todo = deque(seen)
checks = 0
while todo:
    old = todo.popleft()
    for event in ('offer', 'flush', 'confirm', 'tick', 'cancel', 'revoke'):
        new = old.step(event)
        checks += 1
        if not (0 <= new.buffered <= 2 and old.cursor <= new.cursor <= new.sent <= 4
                and new.buffered + new.sent <= 4 and new.releases == int(not new.open)
                and new.open == (new.budget > 0) and (new.open or new.buffered == 0)
                and (old.open or new == old)
                and (event == 'confirm' or new.cursor == old.cursor)
                and (event == 'flush' or new.sent == old.sent)
                and (event not in ('cancel', 'revoke') or not new.open)
                and (event != 'tick' or new.budget == max(0, old.budget - 1))
                and (event != 'offer' or old.buffered < 2 or old == new)):
            raise AssertionError((old, event, new))
        if new not in seen:
            seen.add(new)
            todo.append(new)
if not any(s.cursor == 4 for s in seen) or not any(s.buffered == 2 for s in seen):
    raise AssertionError('Unreachable confirmation or backpressure')
print(len(seen), 'reachable states,', checks, 'transitions')
