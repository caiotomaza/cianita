"""Unitários e processos do helper; Docker falso somente nestes testes."""
import base64
import json
import os
import shutil
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / "scripts"))
from bootstrap import valid_key

FAKE_DOCKER = r'''#!/usr/bin/env python3
import json, os, sys
from pathlib import Path
args = sys.argv[1:]
if os.environ.get("FAKE_DOCKER_ERROR"):
    print("synthetic-secret-never-log", file=sys.stderr)
    sys.exit(7)
if args[:2] == ["volume", "ls"]:
    if os.environ.get("FAKE_EXISTING") and "--format" in args:
        print("cianita_cianita_pgdata")
    sys.exit(0)
if args[0] == "ps":
    sys.exit(0)
if args[0] != "compose" or "config" not in args:
    sys.exit(9)
env = dict(line.split("=", 1) for line in Path(".env").read_text().splitlines()
           if line and "=" in line and not line.startswith("#"))
env["APP_DEBUG"] = "false"
if os.environ.get("FAKE_KEY_MISMATCH"):
    env["APP_KEY"] = "different"
postgres = {"POSTGRES_DB": env.get("DB_DATABASE"), "POSTGRES_USER": env.get("DB_USERNAME"),
            "POSTGRES_PASSWORD": env.get("DB_PASSWORD")}
if os.environ.get("FAKE_DB_MISMATCH"):
    postgres["POSTGRES_PASSWORD"] = "synthetic-other"
def mount(source, target):
    return [{"type": "volume", "source": source, "target": target}]
config = {"name": "cianita", "services": {
    "app": {"environment": env, "volumes": mount("cianita_storage", "/app/storage"),
            "ports": [{"host_ip": "127.0.0.1", "target": 8080}]},
    "worker": {"environment": env, "volumes": mount("cianita_storage", "/app/storage")},
    "db": {"environment": postgres, "volumes": mount("cianita_pgdata", "/var/lib/postgresql/data")},
    "redis": {"volumes": mount("cianita_redisdata", "/data")}},
    "volumes": {name: {"name": "cianita_" + name} for name in
                ("cianita_storage", "cianita_pgdata", "cianita_redisdata")}}
print(json.dumps(config))
'''


class BootstrapProcessTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name)
        (self.root / "scripts").mkdir()
        (self.root / "bin").mkdir()
        for p in ("composer.json", "composer.lock", "package.json", "package-lock.json", ".env.example", "scripts/bootstrap.py"):
            shutil.copy2(ROOT / p, self.root / p)
        fake = self.root / "bin/docker"
        fake.write_text(FAKE_DOCKER, encoding="utf-8")
        fake.chmod(0o700)
        self.env = {k: v for k, v in os.environ.items() if not k.startswith(("COMPOSE_", "FAKE_"))}
        self.env["PATH"] = str(fake.parent) + os.pathsep + self.env.get("PATH", "")
        self.path = self.root / ".env"

    def run_helper(self, action, **extra):
        return subprocess.run([sys.executable, "scripts/bootstrap.py", action], cwd=self.root,
                              env={**self.env, **extra}, capture_output=True, text=True, timeout=30)

    def create(self):
        result = self.run_helper("init")
        self.assertEqual(result.returncode, 0, result.stdout + result.stderr)
        self.assertEqual(self.path.stat().st_mode & 0o777, 0o600)
        data = dict(line.split("=", 1) for line in self.path.read_text().splitlines() if "=" in line)
        self.assertTrue(valid_key(data["APP_KEY"]))
        self.assertTrue(data["DB_PASSWORD"])
        for secret in ("APP_KEY", "DB_PASSWORD"):
            self.assertNotIn(data[secret], result.stdout + result.stderr)
        return self.path.read_bytes()

    def test_key_validator_positive_negative_and_boundary(self):
        key = "base64:" + base64.b64encode(b"a" * 32).decode()
        self.assertTrue(valid_key(key))
        self.assertTrue(valid_key("x" * 32))
        for value in (None, "", "x" * 31, "x" * 33, "base64:!", key[:-1], key + "\n"):
            self.assertFalse(valid_key(value))

    def test_init_and_check_preserve_existing_bytes(self):
        original = self.create()
        for action in ("init", "check"):
            result = self.run_helper(action, FAKE_EXISTING="1")
            self.assertEqual(result.returncode, 0, result.stdout + result.stderr)
            self.assertEqual(self.path.read_bytes(), original)

    def test_existing_invalid_key_is_never_replaced(self):
        self.path.write_text("APP_KEY=invalid\n", encoding="utf-8")
        self.path.chmod(0o600)
        original = self.path.read_bytes()
        for action in ("init", "check"):
            self.assertNotEqual(self.run_helper(action).returncode, 0)
            self.assertEqual(self.path.read_bytes(), original)

    def test_missing_env_and_existing_volume_refuses_new_key(self):
        result = self.run_helper("init", FAKE_EXISTING="1")
        self.assertNotEqual(result.returncode, 0)
        self.assertFalse(self.path.exists())
        self.assertIn("Recursos Compose existentes", result.stderr)

    def test_local_private_data_refuses_new_key(self):
        private = self.root / "storage/app/private"
        private.mkdir(parents=True)
        note = private / "fixture.md"
        note.write_text("synthetic", encoding="utf-8")
        self.assertNotEqual(self.run_helper("init").returncode, 0)
        self.assertFalse(self.path.exists())
        self.assertEqual(note.read_text(), "synthetic")

    def test_symlink_and_open_permissions_refused(self):
        target = self.root / "original"
        target.write_text("APP_KEY=invalid\n", encoding="utf-8")
        target.chmod(0o600)
        self.path.symlink_to(target)
        self.assertNotEqual(self.run_helper("init").returncode, 0)
        self.assertTrue(self.path.is_symlink())
        self.assertEqual(target.read_text(), "APP_KEY=invalid\n")
        self.path.unlink()
        self.create()
        self.path.chmod(0o644)
        self.assertNotEqual(self.run_helper("check").returncode, 0)
        self.assertEqual(self.path.stat().st_mode & 0o777, 0o644)

    def test_effective_configuration_mismatch_refused_without_writes(self):
        original = self.create()
        for env in ({"FAKE_KEY_MISMATCH": "1"}, {"FAKE_DB_MISMATCH": "1"},
                    {"COMPOSE_PROJECT_NAME": "other"}):
            self.assertNotEqual(self.run_helper("check", **env).returncode, 0)
            self.assertEqual(self.path.read_bytes(), original)

    def test_docker_error_does_not_leak_stderr(self):
        result = self.run_helper("init", FAKE_DOCKER_ERROR="1")
        self.assertNotEqual(result.returncode, 0)
        self.assertNotIn("synthetic-secret-never-log", result.stdout + result.stderr)
        self.assertFalse(self.path.exists())

    def test_lock_mismatch_blocks_before_creating_env(self):
        path = self.root / "composer.lock"
        lock = json.loads(path.read_text())
        lock["platform"]["php"] = "^8.3"
        path.write_text(json.dumps(lock))
        self.assertNotEqual(self.run_helper("init").returncode, 0)
        self.assertFalse(self.path.exists())

    def test_composer_setup_runs_read_only_helper(self):
        composer = shutil.which("composer")
        if not composer and os.environ.get("CI") != "true":
            self.skipTest("Composer indisponível fora da CI")
        self.assertIsNotNone(composer)
        original = self.create()
        result = subprocess.run([composer, "setup"], cwd=self.root, env=self.env,
                                capture_output=True, text=True, timeout=45)
        self.assertEqual(result.returncode, 0, result.stdout + result.stderr)
        self.assertEqual(self.path.read_bytes(), original)
        self.assertIn("conferidos sem escrita", result.stdout + result.stderr)


if __name__ == "__main__":
    unittest.main()
