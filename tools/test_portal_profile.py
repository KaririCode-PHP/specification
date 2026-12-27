"""Negative controls for the machine-readable documentation portal profile."""

import unittest

import manifest


class PortalProfileTest(unittest.TestCase):
    def setUp(self):
        self.standards = manifest.read("spec/03-Code-Standardization.md")

    def test_exact_control_set(self):
        extractor = manifest.Extractor()
        result = manifest.documentation(extractor, self.standards)["portalProfile"]
        self.assertEqual([], extractor.problems)
        self.assertEqual(
            ["scope", "content", "examples", "dependencies", "security", "build", "browser", "publication"],
            result["requiredControls"],
        )
        self.assertEqual("not-applicable", result["nonApplicableVerdict"])
        self.assertTrue(result["ownerPolicyRequired"])

    def test_invalid_profiles_are_refused(self):
        cases = {
            "removed control": self.standards.replace("| `browser` |", "| `other` |", 1),
            "duplicate control": self.standards.replace("| `browser` |", "| `scope` |", 1),
            "unknown profile": self.standards.replace("select the `documentation-portal` profile", "select the `unknown` profile", 1),
            "inapplicable equals pass": self.standards.replace("Such a result is `not-applicable`", "Such a result is `passed`", 1),
            "candidate policy can relax": self.standards.replace("The scanned tree alone cannot authorize a profile or relax a control", "The scanned tree can authorize a profile or relax a control", 1),
            "missing profile": self.standards.replace("### 17.7 ", "### 17.9 ", 1),
        }
        for case, text in cases.items():
            with self.subTest(case=case):
                extractor = manifest.Extractor()
                manifest.documentation(extractor, text)
                self.assertTrue(extractor.problems, case)


if __name__ == "__main__":
    unittest.main()
