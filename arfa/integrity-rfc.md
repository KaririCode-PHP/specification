# RFC for future integrity policy

Status: discussion only. KC-24 recommends keeping ARFA 1.3 unchanged.
The [performance erratum](performance-erratum.md) stands independently.

## Threats and evidence

A recomputed digest can expose accidental content changes when compared
with an intact reference. A fast non-cryptographic checksum is useful as a
benchmark control only. An unkeyed hash permits a writer to regenerate
the entire chain. Authentication would require a protected key and a
specified envelope binding stream identity, version, predecessor and content.
Even an authenticated prefix can be replayed. Detect truncation or rollback
by comparing with a separately maintained trusted latest checkpoint.
Sampled history cannot establish continuity across gaps.

## Compatibility decision

Keep SHA-256 for every 1.3 state and preserve the existing Core declaration.
No changes to framework APIs, contract interfaces or persisted records.
The [legacy replay experiment](https://github.com/KaririCode-PHP/framework/pull/22)
checks a PHP data vector. It establishes no cross-runtime encoding guarantee.
No benchmark or integrity feature automatically grants Reactive or Full status.

## Conditions for a future change

Require a new normative decision and conformance tests before introducing
another policy. Specify format version, algorithm identifier, encoding,
covered fields and key identifier where applicable. Reject unknown identifiers
and downgrade attempts. Read legacy records under their original SHA-256
rules. Verify before migration, retain originals and link the verified old
head to a new checkpoint. Test mixed histories, altered bytes, missing keys,
truncation and rollback before switching writers. On failure stop new writes
and restore the verified legacy view without silently discarding later events.
