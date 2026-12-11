"""Registro explícito de esquemas suportados; expansão exige novo contrato e ensaio."""
import hashlib
from pathlib import Path

from backup_format import require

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
    }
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
