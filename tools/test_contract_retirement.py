"""Validate the closed E-102 transition extraction, not component admission."""
import unittest

import manifest


class ContractRetirementTest(unittest.TestCase):
    def setUp(self):
        self.process = manifest.read("spec/06-Process-and-Governance.md")
        self.standards = manifest.read("spec/03-Code-Standardization.md")
        self.row = "| `KaririCode\\Contract\\Logging\\LoggerExtendedInterface` | ADR-015 |"

    def test_exact_transition(self):
        extractor = manifest.Extractor()
        result = manifest.contract_retirement(extractor, self.process, self.standards)
        self.assertEqual([], extractor.problems)
        self.assertEqual("kariricode/contract", result["package"])
        self.assertEqual("3.0.0", result["release"])
        self.assertEqual(21, len(result["retiredTypes"]))
        self.assertEqual(16, sum(r["decision"] == "ADR-015" for r in result["retiredTypes"]))
        self.assertEqual(5, sum(r["decision"] == "ADR-016" for r in result["retiredTypes"]))

    def test_wrong_scope_and_missing_duplicate_or_substituted_type_rejected(self):
        for changed in (
            self.process.replace(self.row, "", 1),
            self.process.replace(self.row, self.row + "\n" + self.row, 1),
            self.process.replace(self.row, self.row.replace("LoggerExtendedInterface", "Unexpected"), 1),
            self.process.replace(self.row, self.row.replace("ADR-015", "ADR-016"), 1),
            self.process.replace("`kariricode/contract` 3.0.0", "`kariricode/other` 3.0.0", 1),
            self.process.replace("collection member migration remain governed by §32.3", "", 1),
        ):
            with self.subTest():
                self.assertNotEqual(self.process, changed)
                extractor = manifest.Extractor()
                manifest.contract_retirement(extractor, changed, self.standards)
                self.assertTrue(extractor.problems)

    def test_missing_proof_requirement_rejected(self):
        extractor = manifest.Extractor()
        changed = self.standards.replace(
            "complete inventory of the exact committed production and autoload scope", "", 1
        )
        manifest.contract_retirement(extractor, self.process, changed)
        self.assertTrue(extractor.problems)


if __name__ == "__main__":
    unittest.main()
