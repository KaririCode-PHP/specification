"""Adversarial controls for the explicitly non-normative ARFA catalog."""

import copy
import json
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch

import verify


class ArfaCatalogTest(unittest.TestCase):
    def setUp(self):
        arfa = Path(verify.ROOT) / "arfa"
        self.source = (arfa / "ARFA-1.3-SPECIFICATION.md").read_bytes()
        self.catalog = json.loads((arfa / "experimental-requirements.json").read_text())

    def check(self, catalog):
        with tempfile.TemporaryDirectory() as root:
            arfa = Path(root) / "arfa"
            arfa.mkdir()
            (arfa / "ARFA-1.3-SPECIFICATION.md").write_bytes(self.source)
            (arfa / "experimental-requirements.json").write_text(json.dumps(catalog))
            errors = []
            with patch.object(verify, "ROOT", root):
                verify.check_arfa_catalog(errors)
            return errors

    def test_genuine_catalog(self):
        self.assertEqual([], self.check(self.catalog))

    def test_invalid_predicates_and_claims(self):
        for field, value in (
            ("id", "invented"),
            ("section", "99.99"),
            ("capability", ""),
            ("obligation", ""),
            ("evidenceRequired", ""),
            ("minimumArchitectureLevel", True),
            ("verificationStatus", "verified"),
            ("admitted", True),
        ):
            with self.subTest(field=field):
                changed = copy.deepcopy(self.catalog)
                changed["requirements"][0][field] = value
                self.assertTrue(self.check(changed))

    def test_duplicate_omitted_and_changed_checklist(self):
        for change in (
            lambda rows: rows.insert(0, rows[0]),
            lambda rows: rows.pop(),
            lambda rows: rows[-1].update(obligation="altered"),
            lambda rows: rows[-1].update(minimumArchitectureLevel=1),
        ):
            changed = copy.deepcopy(self.catalog)
            change(changed["requirements"])
            self.assertTrue(self.check(changed))

    def test_source_pin_mismatch(self):
        changed = copy.deepcopy(self.catalog)
        changed["source"]["sha256"] = "0" * 64
        self.assertTrue(self.check(changed))


if __name__ == "__main__":
    unittest.main()
