"""Verify the mandatory ASVS minima extracted from §22."""

import unittest

import manifest


class AsvsMinimumsTest(unittest.TestCase):
    def setUp(self):
        self.security = manifest.read("spec/04-Security.md")

    def test_exact_normative_minima(self):
        extractor = manifest.Extractor()
        minima = manifest.asvs_minimums(extractor, self.security)
        self.assertEqual([], extractor.problems)
        self.assertEqual(1, minima["default"])
        self.assertEqual(
            dict.fromkeys(["authenticator", "authorization", "database", "orm", "nosql", "http", "tenancy"], 2),
            minima["components"],
        )

    def test_aspirational_target_is_not_a_mandate(self):
        extractor = manifest.Extractor()
        minima = manifest.asvs_minimums(extractor, self.security)
        self.assertNotIn(3, minima["components"].values())

    def test_malformed_normative_rows_fail_closed(self):
        cases = {
            "missing level": self.security.replace("| **L2** |", "| **L4** |", 1),
            "duplicate level": self.security.replace("| **L2** |", "| **L1** |", 1),
            "missing default": self.security.replace("**Minimum** for every component", "Recommended", 1),
            "missing requirement": self.security.replace("**Required** for Authenticator", "Recommended for Authenticator", 1),
            "duplicate component": self.security.replace("Database, ORM", "Database, DATABASE", 1),
            "invalid component": self.security.replace("Database, ORM", "Database, ORM!", 1),
            "unrecognized target": self.security.replace("Target for multi-tenant", "Recommended for multi-tenant", 1),
        }
        for case, document in cases.items():
            with self.subTest(case=case):
                self.assertNotEqual(self.security, document)
                extractor = manifest.Extractor()
                manifest.asvs_minimums(extractor, document)
                self.assertTrue(extractor.problems, case)


if __name__ == "__main__":
    unittest.main()
