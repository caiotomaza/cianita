"""Registro explícito de esquemas suportados; expansão exige novo contrato e ensaio."""
import hashlib
from pathlib import Path

from backup_format import BackupError, require

# Medido no PostgreSQL 17 pinado, migrations reais: CI 48833890867.
# Não aprender schema desconhecido da própria origem.
SCHEMAS = {
    "core-v1": {
        "postgres_major": 17,
        "migrations_sha256": "b05b3cf2ae502a1672491bc5fdb2e0114600cd80b30a87d6ebc8605c36497cce",
        "schema_sha256": "d519b2f0c694c7717003b134f96532bb41775d0a75e271f85d0ab4e51cca7d75",
        "contract_version": 2,
    },
    # PostgreSQL 17 pinado e migration de journal aplicada: CI 48842988671.
    "core-v2": {
        "postgres_major": 17,
        "migrations_sha256": "28dcf9dd3549b347886f36e5012578d2c5e15d5770925b356ce07d8c1ff0d99a",
        "schema_sha256": "457e986236799cc97ff5af3818dd72dd68fbf0f7888725fec6ce0ddd8f14260d",
        # CI 48845522459: pg_restore reescreve somente casts equivalentes da CHECK.
        "restored_schema_sha256": "dc580ae85d80948395345b9c5a424fe55933e7ec8790530bc239a9c34ec5b287",
        "contract_version": 3,
    },
    # PostgreSQL 17 pinado, migrations e pg_restore reais: CI 48855128907.
    "core-v3": {
        "postgres_major": 17,
        "migrations_sha256": "776ce8ee89b9a30590648a9c401ece507d5888fcfe892b0cab3817f8f739627e",
        "schema_sha256": "35d3800a063923250a23588fef24a67592717ca1d3159ad4244bbe1d9ed9b565",
        "restored_schema_sha256": "664277255112d63c46e6825d9ac0d796a45633787fb15de0c1be73496f647f81",
        "contract_version": 4,
    },
    # DDL real e pg_restore no PostgreSQL 17 pinado, CI 48864911200.
    "core-v4": {
        "postgres_major": 17,
        "migrations_sha256": "a6ec7f6f4f256e020014510a9e2fe07b75f0f3cc6976049ebb240288a18e39c0",
        "schema_sha256": "32023987226cabcec8d6cd37a6352ccf77b5c778c37fa577b7005126f5cce4b5",
        "restored_schema_sha256": "7d530051bb6367f7832d074ca021801bd3ae41e5122a500d823e317a5e9ef938",
        "contract_version": 5,
    },
    # DDL real e pg_restore no PostgreSQL 17 pinado: CI 48872809225.
    "core-v5": {
        "postgres_major": 17,
        "migrations_sha256": "b883967659b4b97d71c2fd1d95a113f4f24eb0fd1c3c93d0a75171d2c285ce4c",
        "schema_sha256": "166a4950be335a0d75dbe250553a17711f3aa052d07a4448a966ec38132de004",
        "restored_schema_sha256": "a439fc0f71a162a43707b691134765bb5daff2aece513b0b2b2144b0f351d609",
        "contract_version": 6,
    },
    # DDL real e pg_restore no PostgreSQL 17 pinado: CI 48895751479.
    "core-v6": {
        "postgres_major": 17,
        "migrations_sha256": "5a055317f75d5f4acd6c9d3dc4345a751d545ae0bac3a2d98334e0e2f260609b",
        "schema_sha256": "64055e18a659f078ae58d117c657e9840a2eca7d8963369d89a2d36744484f07",
        "restored_schema_sha256": "76b0b1548c171059c99c3bb14c5a0a75e3cce80d92308c62f2beec419a391dc1",
        "contract_version": 7,
    },
    # DDL original e restaurado medidos em PG17 pinado, CI 48902644017.
    "core-v7": {
        "postgres_major": 17,
        "migrations_sha256": "c797fab3023684bdf61f5388be5fb6b381efbab0f9a53ef52deb5e23ba8dd802",
        "schema_sha256": "5e44963d5892ad48bb61c09bb0ae4b1b2ee3af6c7321422a8aa0feb3c0567cc4",
        "restored_schema_sha256": "ab2e2ecdc620debfe72c50548ab168651a1259c0fcbdb5ef83625e822bbf7673",
        "contract_version": 8,
    },
}


def migration_digest(directory):
    return hashlib.sha256(b"".join(p.name.encode() + b"\0" + p.read_bytes() + b"\0"
                                    for p in sorted(directory.glob("*.php")))).hexdigest()


def schema_digest(raw):
    normalized = b"\n".join(line for line in raw.splitlines()
                            if not line.startswith((b"\\restrict ", b"\\unrestrict ",
                                                   b"-- Dumped from database version ",
                                                   b"-- Dumped by pg_dump version "))) + b"\n"
    return hashlib.sha256(normalized).hexdigest()


def select_schema(migrations, registry=None):
    registry = SCHEMAS if registry is None else registry
    matches = [{"id": name, **descriptor} for name, descriptor in registry.items()
               if descriptor["migrations_sha256"] == migrations]
    require(len(matches) == 1, "Esquema de migrations sem contrato suportado.")
    return matches[0]


def schema_matches(actual, expected):
    """Aceita exclusivamente fingerprints de DDL medidos e revisados."""
    return actual == expected["schema_sha256"] or (
        "restored_schema_sha256" in expected and actual == expected["restored_schema_sha256"])


def main():
    """Read-only gate: never register a schema or touch an instance."""
    directory = Path(__file__).resolve().parents[1] / "database" / "migrations"
    digest = migration_digest(directory)
    print(f"Migrations: {len(list(directory.glob('*.php')))}; SHA-256: {digest}")
    try:
        schema = select_schema(digest)
    except BackupError:
        print("BLOQUEADO: contrato de recuperação ausente. Exige DDL e restore reais no PostgreSQL 17.")
        return 1
    print(f"Contrato registrado: {schema['id']}. Este gate não comprova restauração.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
