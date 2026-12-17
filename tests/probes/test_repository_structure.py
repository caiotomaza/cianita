"""Regression tests for the repository layout verifier."""
import sys
import tempfile
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[2] / "scripts"))
from check_repository_structure import case_collisions, expected_namespace, namespace_issue, local_paths


class RepositoryStructureTest(unittest.TestCase):
    def test_detects_directory_collision_even_with_different_filenames(self):
        self.assertEqual(
            case_collisions(["tests/Integration/FeatureTest.php", "tests/integration/probe.py"]),
            [("tests/Integration", "tests/integration")],
        )

    def test_detects_file_collision(self):
        self.assertEqual(case_collisions(["docs/README.md", "docs/readme.md"]),
                         [("docs/README.md", "docs/readme.md")])

    def test_accepts_distinct_suites(self):
        self.assertEqual(case_collisions(["tests/Integration/FeatureTest.php",
                                          "tests/probes/probe.py"]), [])

    def test_checks_psr4_namespace(self):
        path = "app/Services/Notes/NoteWriteService.php"
        self.assertEqual(expected_namespace(path), r"App\Services\Notes")
        self.assertIsNone(namespace_issue(path, r"<?php" + "\n" + r"namespace App\Services\Notes;"))
        self.assertIsNotNone(namespace_issue(path, r"<?php" + "\n" + r"namespace App\Services;"))

    def test_local_inventory_works_without_git_and_ignores_generated_files(self):
        with tempfile.TemporaryDirectory() as folder:
            root = Path(folder)
            for path in ("app/Model.php", "docs/README.md", "docs/readme.md", ".vscode/tasks.json", "vendor/App.php", ".artifacts/logs/private.log", ".env", ".env.example"):
                file = root / path
                file.parent.mkdir(parents=True, exist_ok=True)
                file.write_text("synthetic")
            paths, issues = local_paths(root)
            self.assertEqual(issues, [])
            self.assertIn(".vscode/tasks.json", paths)
            self.assertIn(".env.example", paths)
            self.assertNotIn(".env", paths)
            self.assertNotIn("vendor/App.php", paths)
            self.assertNotIn(".artifacts/logs/private.log", paths)
            self.assertEqual(case_collisions(paths), [("docs/README.md", "docs/readme.md")])

    def test_local_inventory_refuses_unexpected_symlinks(self):
        with tempfile.TemporaryDirectory() as folder:
            root = Path(folder)
            (root / "app").mkdir()
            try:
                (root / "link").symlink_to(root / "app", target_is_directory=True)
            except (OSError, NotImplementedError):
                self.skipTest("symlinks unavailable on host")
            paths, issues = local_paths(root)
            self.assertNotIn("link", paths)
            self.assertEqual(issues, ["unexpected directory symlink: link"])

    def test_cli_probe_does_not_require_namespace(self):
        self.assertIsNone(expected_namespace("tests/probes/backup_contract.php"))
        self.assertIsNone(namespace_issue("tests/probes/backup_contract.php", "<?php"))


if __name__ == "__main__":
    unittest.main()
