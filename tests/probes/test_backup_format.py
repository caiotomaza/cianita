"""Testes das regras operacionais sem Docker; dados artificiais."""
import hashlib
import io
import json
import os
import shutil
from pathlib import Path
import sys
import tarfile
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / "scripts"))
from backup_format import (BackupError, create_manifest, inventory, publish, read_secret,
                           save, sign, unpack_private, valid_relative, verify_manifest)
from backup_schema import SCHEMAS, migration_digest, schema_digest, schema_matches, select_schema


class BackupTransferTest(unittest.TestCase):
    def test_failed_producer_stops_only_its_own_exchange(self):
        from backup_operational_probe import producer_failed

        jobs = [
            {"name": "backup-capture", "status": "completed", "conclusion": "failure"},
            {"name": "backup-restore", "status": "in_progress", "conclusion": None},
            {"name": "legacy-post-restore", "status": "completed", "conclusion": "success"},
        ]
        self.assertTrue(producer_failed("encrypted", jobs))
        self.assertFalse(producer_failed("recipient", jobs))
        self.assertFalse(producer_failed("post-migration", jobs))
        self.assertFalse(producer_failed("post-recipient", jobs))
        self.assertFalse(producer_failed("encrypted", []))
        for outcome in ("cancelled", "timed_out", "skipped"):
            with self.subTest(outcome=outcome):
                self.assertTrue(producer_failed("post-migration", [
                    {"name": "backup-restore", "status": "completed", "conclusion": outcome},
                ]))
        with self.assertRaises(RuntimeError):
            producer_failed("encrypted", [jobs[0], jobs[0]])


class CurrentRecoveryGateTest(unittest.TestCase):
    def test_current_migrations_have_registered_recovery_contract(self):
        # Gate propositalmente vermelho enquanto o schema atual não foi homologado.
        self.assertIsNotNone(select_schema(migration_digest(ROOT / "database/migrations")))


class BackupFormatTest(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.base = Path(self.tmp.name)
        self.previous_umask = os.umask(0o077)
        self.addCleanup(os.umask, self.previous_umask)
        self.root = self.base / "snapshot"
        self.root.mkdir()
        (self.root / "private" / "empty").mkdir(parents=True)
        save(self.root / "database.dump", b"synthetic-dump")
        save(self.root / "private" / "note.md", b"synthetic")
        self.key = b"x" * 32
        self.app_key = "q" * 32
        self.commit = "b" * 40
        # Formato independente do gate operacional: fixture do último esquema registrado.
        # Conferir os bytes históricos reais em vez de inventar fingerprints.
        migrations = self.base / "migrations-v7"
        migrations.mkdir()
        for path in sorted((ROOT / "database/migrations").glob("*.php"))[:11]:
            shutil.copyfile(path, migrations / path.name)
        self.schema = select_schema(migration_digest(migrations))
        self.assertEqual(self.schema["id"], "core-v7")
        entries, dirs = inventory(self.root)
        self.contract = {"format_version": self.schema["contract_version"], "state": "complete",
                         "inventory": {"source_commit": self.commit, "postgres_major": 17,
                                       "entries": entries},
                         "logical_sha256": "a" * 64}
        self.manifest = create_manifest(self.key, self.app_key, "c" * 32, "cianita-source",
                                        self.commit, self.schema, "2026-01-01T00:00:00+00:00",
                                        self.contract, dirs)
        self.path = self.root / "manifest.json"
        save(self.path, json.dumps(self.manifest).encode())

    def verify(self, key=None, app_key=None, schema=None):
        return verify_manifest(self.root, key or self.key, app_key or self.app_key,
                               self.commit, schema or self.schema)

    def test_manifest_preserves_files_and_empty_directories(self):
        self.assertEqual(self.verify(), self.manifest)
        self.assertIn("private/empty", self.manifest["directories"])
        self.assertNotIn(self.app_key, self.path.read_text())

    def test_wrong_key_and_application_key(self):
        for kwargs in ({"key": b"z" * 32}, {"app_key": "d" * 32}):
            with self.subTest(kwargs=list(kwargs)), self.assertRaises(BackupError):
                self.verify(**kwargs)

    def test_checksum_missing_extra_and_directory_changes(self):
        note = self.root / "private/note.md"
        note.write_bytes(b"tampered")
        with self.assertRaises(BackupError):
            self.verify()
        note.write_bytes(b"synthetic")
        (self.root / "private/empty").rmdir()
        with self.assertRaises(BackupError):
            self.verify()
        (self.root / "private/empty").mkdir()
        note.unlink()
        with self.assertRaises(BackupError):
            self.verify()
        save(note, b"synthetic")
        save(self.root / "private/extra", b"extra")
        with self.assertRaises(BackupError):
            self.verify()
        (self.root / "private/extra").unlink()
        self.assertEqual(self.verify(), self.manifest)

    def test_manifest_tampering_and_duplicate_keys(self):
        modified = dict(self.manifest, captured_at="altered")
        self.path.write_text(json.dumps(modified))
        with self.assertRaises(BackupError):
            self.verify()
        self.path.write_text('{"state":"complete","state":"complete"}')
        with self.assertRaises(BackupError):
            self.verify()

    def test_authenticated_but_unsupported_version_rejected(self):
        changed = dict(self.manifest)
        changed.pop("authentication")
        changed["format_version"] = 99
        changed["authentication"] = sign(self.key, changed)
        self.path.write_text(json.dumps(changed))
        with self.assertRaises(BackupError):
            self.verify()

    def test_links_and_nonregular_entries(self):
        outside = self.base / "outside"
        save(outside, b"external")
        link = self.root / "private/link"
        link.symlink_to(outside)
        with self.assertRaises(BackupError):
            self.verify()
        link.unlink()
        os.link(outside, link)
        with self.assertRaises(BackupError):
            self.verify()
        link.unlink()
        os.mkfifo(link)
        with self.assertRaises(BackupError):
            self.verify()

    def test_tar_rejects_traversal_symlink_hardlink_and_duplicate(self):
        for kind in ("traversal", "symlink", "hardlink", "duplicate"):
            with self.subTest(kind=kind):
                archive = self.base / (kind + ".tar")
                dest = self.base / kind
                dest.mkdir()
                with tarfile.open(archive, "w") as tar:
                    root = tarfile.TarInfo("private")
                    root.type = tarfile.DIRTYPE
                    tar.addfile(root)
                    item = tarfile.TarInfo("private/../escape" if kind == "traversal" else "private/a")
                    if kind == "symlink":
                        item.type, item.linkname = tarfile.SYMTYPE, "/etc/passwd"
                    elif kind == "hardlink":
                        item.type, item.linkname = tarfile.LNKTYPE, "private/other"
                    else:
                        item.size = 1
                    tar.addfile(item, io.BytesIO(b"x") if item.isreg() else None)
                    if kind == "duplicate":
                        tar.addfile(item, io.BytesIO(b"y"))
                with self.assertRaises(BackupError):
                    unpack_private(archive, dest)
                self.assertFalse((self.base / "escape").exists())

    def test_path_validation(self):
        for name in ("/private/a", "private/../a", "private//a", "private/a\\b",
                     "private/a:", "private/a.", "private/a ", "private/a\n", "public/a"):
            self.assertFalse(valid_relative(name))
        self.assertTrue(valid_relative("private/cofre/nota é.md"))

    def test_publish_does_not_replace_even_empty_directory(self):
        target = self.base / "existing"
        target.mkdir()
        with self.assertRaises(BackupError):
            publish(self.root, target)
        self.assertTrue(self.root.exists())
        self.assertEqual(list(target.iterdir()), [])
        new = self.base / "new"
        publish(self.root, new)
        self.assertFalse(self.root.exists())
        self.assertEqual(verify_manifest(new, self.key, self.app_key, self.commit, self.schema), self.manifest)

    def test_secret_permissions(self):
        key = self.base / "secret.key"
        save(key, self.key)
        self.assertEqual(read_secret(key), self.key)
        key.chmod(0o644)
        with self.assertRaises(BackupError):
            read_secret(key)

    def test_schema_registry_is_explicit_and_extensible(self):
        self.assertEqual(self.schema["id"], "core-v7")
        with self.assertRaises(BackupError):
            select_schema("0" * 64)
        future = dict(self.schema, migrations_sha256="f" * 64)
        future.pop("id")
        registry = {"future-v2": future}
        self.assertEqual(select_schema("f" * 64, registry)["id"], "future-v2")
        with self.assertRaises(BackupError):
            select_schema("0" * 64, registry)
        self.assertEqual(schema_digest(b"\\restrict random\n-- Dumped by pg_dump version 17\nX\n\\unrestrict random\n"),
                         hashlib.sha256(b"X\n").hexdigest())


    def test_schema_fingerprint_restore_casts_are_explicit(self):
        self.assertTrue(schema_matches(self.schema["schema_sha256"], self.schema))
        self.assertTrue(schema_matches(self.schema["restored_schema_sha256"], self.schema))
        self.assertFalse(schema_matches("0" * 64, self.schema))
        self.assertFalse(schema_matches(None, self.schema))
        self.assertFalse(schema_matches(self.schema["restored_schema_sha256"], SCHEMAS["core-v1"]))
        self.assertFalse(schema_matches(None, SCHEMAS["core-v1"]))


if __name__ == "__main__":
    unittest.main()
