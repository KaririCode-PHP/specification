"""Verify the numerical cognitive reference extracted from §13.1."""

import unittest

import manifest


class CognitiveReferenceTest(unittest.TestCase):
    def setUp(self):
        self.standards = manifest.read("spec/03-Code-Standardization.md")
        self.reference = "numerical reference is `tomasvotruba/cognitive-complexity` version `1.3.0`"

    def test_normative_reference(self):
        extractor = manifest.Extractor()
        self.assertEqual("1.3.0", manifest.cognitive_reference(extractor, self.standards))
        self.assertEqual([], extractor.problems)

    def test_missing_malformed_and_duplicate_reference_fail_closed(self):
        for changed in (
            self.standards.replace(self.reference, "", 1),
            self.standards.replace(self.reference, self.reference.replace("1.3.0", "latest"), 1),
            self.standards + "\n" + self.reference,
        ):
            with self.subTest(document=changed[-100:]):
                self.assertNotEqual(self.standards, changed)
                extractor = manifest.Extractor()
                manifest.cognitive_reference(extractor, changed)
                self.assertTrue(extractor.problems)

    def test_closed_transport(self):
        extractor = manifest.Extractor()
        result = manifest.legacy_cognitive_transport(extractor, self.standards)
        self.assertEqual([], extractor.problems)
        self.assertEqual("kariricode/parser", result["package"])
        self.assertEqual("v5.0.0", result["tag"])
        self.assertEqual(1, result["count"])
        self.assertEqual(1, result["tolerancePercent"])
        self.assertEqual(487750447, result["instructions"])
        self.assertEqual([31, 62, 67, 71], sorted(row["referenceCeiling"] for row in result["methods"].values()))

    def test_transport_rejects_missing_duplicate_or_malformed_rows(self):
        row = next(line for line in self.standards.splitlines() if "PhpLexer::scanPhp" in line)
        for changed in (
            self.standards.replace(row, "", 1),
            self.standards.replace(row, row + "\n" + row, 1),
            self.standards.replace(row, row.replace("scanPhp", "other"), 1),
            self.standards.replace(row, row.replace("parser-nikic/opcache", "other"), 1),
            self.standards.replace(row, row.replace(" | 71 | ", " | 15 | "), 1),
            self.standards.replace("487750447", "487750448", 1),
            self.standards.replace("hot-path:parser-nikic/opcache", "other", 1),
        ):
            with self.subTest(document=changed[-100:]):
                self.assertNotEqual(self.standards, changed)
                extractor = manifest.Extractor()
                manifest.legacy_cognitive_transport(extractor, changed)
                self.assertTrue(extractor.problems)


if __name__ == "__main__":
    unittest.main()
