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


if __name__ == "__main__":
    unittest.main()
