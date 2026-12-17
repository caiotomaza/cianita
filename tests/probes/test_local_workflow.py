"""Contratos do ambiente local permanente."""
import json
import re
from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[2]


class LocalWorkflowTest(unittest.TestCase):
    def test_compose_identity(self):
        for path in ("compose.yaml", "compose.local.yaml"):
            source = (ROOT / path).read_text()
            self.assertIn("name: cianita", source.splitlines())
            self.assertNotIn("CIANITA_LOCAL_IMAGE_TAG", source)
        launcher = (ROOT / "INICIAR.ps1").read_text(encoding="utf-8-sig")
        self.assertIn("$project = 'cianita'", launcher)
        self.assertIn("compose -p $project", launcher)
        self.assertNotIn("cianita-lab-", launcher)
        self.assertNotIn("Compress-Archive", launcher)

    def test_validation_isolation(self):
        local = (ROOT / "compose.local.yaml").read_text()
        for service in ("checks", "probes"):
            section = re.split(r"(?m)^  [a-z]+:", local.split(f"  {service}:\n", 1)[1], maxsplit=1)[0]
            self.assertIn("network_mode: none", section)
            self.assertNotIn("env_file:", section)
            self.assertNotIn("cianita_storage", section)
            for line in section.splitlines():
                if line.startswith("      - "):
                    self.assertTrue(line.endswith(":ro"))
                    self.assertNotIn("./.env:", line)
        tasks = json.loads((ROOT / ".vscode/tasks.json").read_text())["tasks"]
        for task in tasks:
            if task["command"] == "docker":
                self.assertEqual(task["args"][:3], ["compose", "-p", "cianita"])

    def test_postgres_fixture_has_no_operational_data(self):
        local = (ROOT / "compose.local.yaml").read_text()
        isolated = local.split("  pg-check:", 1)[1]
        self.assertEqual(isolated.count("networks: [verification]"), 2)
        self.assertIn("tmpfs: [/var/lib/postgresql/data]", isolated)
        self.assertIn("internal: true", isolated)
        for value in ("env_file:", "ports:", "cianita_pgdata", "cianita_storage", "backend"):
            self.assertNotIn(value, isolated)
