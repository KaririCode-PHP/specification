"""Check tools/verify_security_receipt.py and the receipt of §24.7 it decides on (E-103)."""
import json
import os
import re
import subprocess
import tempfile
import unittest

import manifest
import verify_security_receipt as receipt

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
CASES = os.path.join(ROOT, "tools", "fixtures", "security-evidence-1.0.ndjson")
REPOSITORY = "KaririCode-PHP/example"
PROVIDERS = sorted(name for name in set().union(*receipt.CHECKS.values()) if not name.startswith("semgrep"))
CONFIGURATION = {
    "schema_version": "1.1", "required": PROVIDERS,
    "providers": [{"id": name, "version": "1.0.0", "path": "/owner/" + name, "sha256": receipt.digest(name.encode()),
                   "timeout_ms": 300000, "output_bytes": 16777216} for name in PROVIDERS],
    "composer_transport": {"mode": "direct"},
}
POLICY = {"minimum_blocking_severity": "medium", "schema_version": "1.0"}
FINDING = {
    "category": "sast", "confidence": "high", "cve": None, "cvss_tenths": None, "cvss_vector": None, "cwe": "CWE-95",
    "line": 3, "occurrence": "1", "provider": "opengrep", "provider_sha256": receipt.digest(b"opengrep"),
    "provider_version": "1.0.0", "rule": "kariricode.eval", "schema_version": "1.0", "severity": "high",
    "subject": "src/Example.php", "subject_kind": "source",
}


def commit(directory: str, message: str, **files: str) -> dict:
    """Commit the files in a repository of its own and return the identity git measures."""
    for name, content in files.items():
        with open(os.path.join(directory, name.replace("_", ".")), "w", encoding="utf-8") as handle:
            handle.write(content)
    identity = ["-c", "user.name=Test", "-c", "user.email=test@example.org", "-c", "commit.gpgsign=false"]
    for arguments in (["init", "-q"], ["add", "."], [*identity, "commit", "-q", "-m", message]):
        subprocess.run(["git", "-C", directory, *arguments], check=True, capture_output=True)
    return receipt.measure(directory)


class PublishedDecisionsTest(unittest.TestCase):
    """The executor that defined version 1.0 of the evidence wrote these bytes and decisions."""

    def test_recomputed_decisions_are_those_of_the_executor(self):
        with open(CASES, encoding="utf-8") as handle:
            head, *cases = map(json.loads, handle)
        configurations = [receipt.owner_configuration(json.loads(text)) for text in head["configurations"]]
        thresholds = [receipt.owner_threshold(json.loads(text)) for text in head["policies"]]
        seen = set()
        for number, case in enumerate(cases):
            with self.subTest(case=number, changed=case["changed"]):
                try:
                    reasons = receipt.recompute(case["evidence"].encode(), configurations[case["configuration"]],
                                                thresholds[case["policy"]], head["revision"], head["source_sha256"])
                    decision = {"passed": not reasons, "reasons": reasons}
                except receipt.Incomplete:
                    decision = None
                self.assertEqual(case["decision"], decision)
                seen |= {reason.split(":")[0] for reason in decision["reasons"]} | {decision["passed"]} if decision else {None}
        self.assertEqual({None, True, False, "missing", "duplicate", "unregistered", "pin_mismatch", "scope_mismatch",
                          "incomplete", "finding_origin_mismatch", "blocking_finding"}, seen)


class ReceiptTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.directory = tempfile.TemporaryDirectory()
        cls.checkout = os.path.join(cls.directory.name, "candidate")
        os.mkdir(cls.checkout)
        cls.candidate = commit(cls.checkout, "The candidate", composer_lock="{}\n", devkit_lock='{"packages": []}\n', README_md="# Example\n")

    @classmethod
    def tearDownClass(cls):
        cls.directory.cleanup()

    def files(self, configuration=None, policy=None, findings=(), statuses=(), leave_out=(), change=None):
        """The files of a receipt for the candidate, as an executor writes them."""
        documents = {"security-config.json": json.dumps(configuration or CONFIGURATION).encode(),
                     "security-policy.json": json.dumps(policy or POLICY).encode()}
        owner = receipt.owner_configuration(configuration or CONFIGURATION)
        threshold = receipt.owner_threshold(policy or POLICY)
        context = {"schema_version": "1.0", "revision": self.candidate["revision"], "source_sha256": self.candidate["source_sha256"],
                   "dirty": False, "run_id": "0" * 32, "configuration_sha256": receipt.digest(receipt.encode(owner)),
                   "policy_sha256": receipt.digest(receipt.encode({"schema_version": "1.0", "minimum_blocking_severity": threshold}))}
        scope = receipt.digest(receipt.encode(context))
        reports = [{"provider": name, "version": pin["version"], "sha256": pin["sha256"], "scope": scope,
                    "status": dict(statuses).get(name, "complete"), "findings": [f for f in findings if f["provider"] == name]}
                   for name, pin in owner["providers"].items() if name not in leave_out]
        reasons = receipt.evaluate(owner, threshold, scope, reports)
        evidence = receipt.encode({"context": context, "scope": scope, "reports": reports,
                                   "decision": {"passed": not reasons, "reasons": reasons}})
        files = {
            **documents, "security-evidence.json": evidence,
            "target.txt": ("repository=" + REPOSITORY + "\n").encode(),
            "source.txt": "".join(name + "=" + self.candidate[name] + "\n" for name in ("revision", "tree", "source_sha256")).encode(),
            "locks.sha256": "".join(self.candidate[name] + "  " + path + "\n" for name, path in (
                ("composer.lock", "composer.lock"), ("devkit.lock", "devkit.lock"), ("devkit.lock", ".kcode/composer.lock"))).encode(),
            "security-scan.exit": b"%d\n" % receipt.EXIT[receipt.outcome(reasons)],
            "secret-scan.exit": b"0\n", "secret-selftest.exit": b"0\n", "fail-closed.exit": b"0\n",
            "fail-closed.log": b"\x1b[30;42mOK (11 tests, 41 assertions)\x1b[0m\n",
        }
        return {**files, **(change or {})}

    def decide(self, files, candidate=None, repository=REPOSITORY, **owner):
        """The decision on a receipt written to disk and read back, with the owner's digests taken from outside it."""
        with tempfile.TemporaryDirectory() as directory:
            for name, content in files.items():
                with open(os.path.join(directory, name), "wb") as handle:
                    handle.write(content)
            sums = "".join(receipt.digest(content) + "  ./" + name + "\n" for name, content in sorted(files.items())).encode()
            with open(os.path.join(directory, "SHA256SUMS"), "wb") as handle:
                handle.write(sums)
            return receipt.decide(receipt.load(directory, receipt.digest(sums)), candidate or self.candidate, repository,
                                  receipt.digest(json.dumps(owner.get("configuration", CONFIGURATION)).encode()),
                                  receipt.digest(json.dumps(owner.get("policy", POLICY)).encode()))

    def assert_incomplete(self, *arguments, **options):
        """No result but incomplete, whether the verifier refuses the input or lists reasons."""
        try:
            self.assertEqual("incomplete", self.decide(*arguments, **options)["result"])
        except receipt.Incomplete:
            pass

    def test_passed(self):
        decision = self.decide(self.files())
        self.assertEqual(("passed", [], {"run": 11, "left_out": 0}), (decision["result"], decision["reasons"], decision["fail_closed_tests"]))
        self.assertEqual("passed", self.decide(self.files(findings=[dict(FINDING, severity="low")]))["result"])

    def test_failed(self):
        for name, files in {
            "a blocking finding": self.files(findings=[FINDING]),
            "a finding without a severity": self.files(findings=[dict(FINDING, severity="unknown", confidence="low")]),
            "a secret in the tree": self.files(change={"secret-scan.exit": b"1\n"}),
            "a security path that fails open": self.files(change={"fail-closed.exit": b"1\n"}),
        }.items():
            with self.subTest(name):
                self.assertEqual("failed", self.decide(files)["result"])

    def test_incomplete(self):
        self.assert_incomplete(self.files(leave_out=["gitleaks"]))
        for status in receipt.STATUSES[1:]:
            with self.subTest(status):
                self.assert_incomplete(self.files(statuses={"opengrep": status}))
        for change in ({"secret-scan.exit": b"2\n"}, {"secret-selftest.exit": b"1\n"}, {"fail-closed.exit": b"2\n"}, {"fail-closed.exit": b"\n"},
                       {"fail-closed.log": b"No tests executed!\n"}, {"fail-closed.log": b"Tests: 4, Assertions: 0, Skipped: 4.\n"},
                       {"security-scan.exit": b"2\n"}):
            with self.subTest(change):
                self.assert_incomplete(self.files(change=change))
        for name in receipt.FILES:
            with self.subTest("without " + name):
                self.assert_incomplete({key: value for key, value in self.files().items() if key != name})
        self.assert_incomplete(self.files(findings=[FINDING], leave_out=["gitleaks"]))

    def test_stale(self):
        with tempfile.TemporaryDirectory() as directory:
            other = commit(directory, "Another candidate", composer_lock="{}\n", devkit_lock='{"packages": []}\n', README_md="# Changed\n")
        self.assert_incomplete(self.files(), candidate=other)
        for name in self.candidate:
            with self.subTest(name):
                self.assert_incomplete(self.files(), candidate=dict(self.candidate, **{name: other["source_sha256"]}))
        self.assert_incomplete(self.files(), repository="KaririCode-PHP/another")
        self.assert_incomplete(self.files(), configuration=dict(CONFIGURATION, composer_transport={"mode": "proxy", "endpoint": "http://a.example:1"}))
        self.assert_incomplete(self.files(), policy=dict(POLICY, minimum_blocking_severity="low"))

    def test_weaker_owner_documents(self):
        weak = dict(POLICY, minimum_blocking_severity="high")
        self.assert_incomplete(self.files(policy=weak), policy=weak)
        for check, names in receipt.CHECKS.items():
            with self.subTest(check):
                fewer = dict(CONFIGURATION, required=[name for name in PROVIDERS if name not in names])
                self.assert_incomplete(self.files(configuration=fewer), configuration=fewer)

    def test_tampered(self):
        files = self.files(findings=[FINDING])
        evidence = files["security-evidence.json"]
        for name, changed in {
            "a forged verdict": re.sub(rb'"decision":.*', b'"decision":{"passed":true,"reasons":[]}}', evidence),
            "a finding taken out": re.sub(rb'"findings":\[\{.*?\}\]', b'"findings":[]', evidence),
            "a softer finding": evidence.replace(b'"severity":"high"', b'"severity":"low"'),
            "a repeated key": evidence.replace(b'{"context"', b'{"scope":"","context"', 1),
            "a new key": evidence.replace(b'{"context"', b'{"note":1,"context"', 1),
            "other bytes for the same document": evidence.replace(b'":', b'": '),
        }.items():
            with self.subTest(name):
                self.assertNotEqual(evidence, changed)
                self.assert_incomplete({**files, "security-evidence.json": changed, "security-scan.exit": b"0\n"})

    def test_files_that_do_not_match_their_sums(self):
        with tempfile.TemporaryDirectory() as directory:
            for name, content in self.files().items():
                with open(os.path.join(directory, name), "wb") as handle:
                    handle.write(content)
            names = sorted(os.listdir(directory))
            sums = "".join(receipt.digest(receipt.read(directory, name)) + "  " + name + "\n" for name in names)

            def load(text, announced=None):
                with open(os.path.join(directory, "SHA256SUMS"), "w", encoding="utf-8") as handle:
                    handle.write(text)
                return receipt.load(directory, announced or receipt.digest(text.encode()))

            self.assertEqual(set(names), set(load(sums)))
            for case, text, announced in (
                ("sums nobody announced", sums, "0" * 64), ("a digest of other bytes", re.sub("^.", "x", sums), None),
                ("a wrong digest", ("0" * 64) + sums[64:], None), ("a file twice", sums + sums, None),
                ("a file outside the receipt", sums + "0" * 64 + "  ../candidate/README.md\n", None), ("no file", "", None),
            ):
                with self.subTest(case), self.assertRaises(receipt.Incomplete):
                    load(text, announced)
            os.replace(os.path.join(directory, "target.txt"), os.path.join(directory, "moved"))
            os.symlink("moved", os.path.join(directory, "target.txt"))
            with self.assertRaises(receipt.Incomplete):
                load(sums)

    def test_exit_status_of_the_program(self):
        with tempfile.TemporaryDirectory() as directory:
            digests = []
            for label, files in (("passed", self.files()), ("failed", self.files(findings=[FINDING])), ("incomplete", self.files(leave_out=["gitleaks"]))):
                target = os.path.join(directory, label)
                os.mkdir(target)
                sums = "".join(receipt.digest(content) + "  " + name + "\n" for name, content in files.items()).encode()
                for name, content in {**files, "SHA256SUMS": sums}.items():
                    with open(os.path.join(target, name), "wb") as handle:
                        handle.write(content)
                digests.append((label, target, receipt.digest(sums), receipt.digest(files["security-config.json"]), receipt.digest(files["security-policy.json"])))
            for label, target, sums, configuration, policy in digests:
                done = subprocess.run(["python3", os.path.join(ROOT, "tools", "verify_security_receipt.py"), "--receipt", target, "--sums-sha256", sums,
                                       "--repository", REPOSITORY, "--checkout", self.checkout, "--config-sha256", configuration, "--policy-sha256", policy],
                                      capture_output=True, text=True, check=False)
                with self.subTest(label):
                    self.assertEqual((receipt.EXIT[label], label), (done.returncode, json.loads(done.stdout)["result"]), done.stderr)


class NormativeTextTest(unittest.TestCase):
    """§24 and the verifier name the same files, checks, statuses and threshold."""

    def setUp(self):
        self.security = manifest.read("spec/04-Security.md")
        self.rules = manifest.rules(manifest.Extractor())["security"]

    def test_files_of_the_receipt(self):
        self.assertEqual(sorted((*receipt.FILES, "SHA256SUMS")), sorted(self.rules["receiptFiles"]))
        row = "| `security-evidence.json` |"
        for changed in (self.security.replace(row, row.replace("`", ""), 1), self.security.replace(row, "| `target.txt` |", 1)):
            extractor = manifest.Extractor()
            files = manifest.receipt_files(extractor, changed)
            self.assertTrue(extractor.problems or "security-evidence.json" not in files)

    def test_required_checks(self):
        text = manifest.section(self.security, "### 24.2 ", "### 24.3 ")
        for name in set().union(*receipt.CHECKS.values()):
            self.assertIn("`" + name + "`", text)

    def test_exit_statuses_and_threshold(self):
        self.assertEqual(receipt.EXIT, self.rules["exitStatus"])
        self.assertEqual(receipt.WEAKEST_THRESHOLD, self.rules["minimumBlockingSeverity"])


if __name__ == "__main__":
    unittest.main()
