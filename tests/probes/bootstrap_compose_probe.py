#!/usr/bin/env python3
"""Ensaios reais de contexto Docker e preservação; exclusivamente CI descartável."""
import argparse
import hashlib
import os
import subprocess
import sys
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def run(*args, data=None, expected=0, timeout=180):
    # Capturar saídas em memória; nunca publicar configuração, dumps ou fixtures.
    result = subprocess.run(args, cwd=ROOT, input=data, capture_output=True, timeout=timeout)
    require(result.returncode == expected, f"Ensaio falhou: {args[0]} (exit {result.returncode})")
    return result.stdout + result.stderr


def context_probe():
    ignored = [
        ".env.bootstrap-fixture", "app/.env.bootstrap-fixture",
        "resources/bootstrap-fixture.key", "storage/app/private/bootstrap-fixture.md",
        "storage/framework/sessions/bootstrap-fixture", "storage/framework/cache/data/bootstrap-fixture",
        "storage/logs/bootstrap-fixture.log", "backups/bootstrap-fixture.tar",
        ".artifacts/backups/bootstrap-fixture.tar", "logs/bootstrap-fixture.log",
        "database/bootstrap-fixture.sqlite", "bootstrap/cache/bootstrap-fixture.php",
        "public/bootstrap-fixture.txt", "public/storage/bootstrap-fixture.md",
        "public/hot", "public/build/bootstrap-fixture.js", "app/backups/bootstrap-fixture.tar",
    ]
    excluded = ignored + ["docs/bootstrap-fixture.txt", "storage/app/public/bootstrap-fixture.txt"]
    created = []
    directories = []
    try:
        for name in excluded:
            path = ROOT / name
            missing = []
            parent = path.parent
            while not parent.exists():
                missing.append(parent)
                parent = parent.parent
            for directory in reversed(missing):
                directory.mkdir()
                directories.append(directory)
            with path.open("xb") as handle:
                created.append(path)
                handle.write(b"CIANITA_SYNTHETIC_CONTEXT_SENTINEL")
        for name in ignored + ["storage/app/public/bootstrap-fixture.txt", ".env"]:
            run("git", "check-ignore", "--no-index", "-q", name)
        for name in (".env.example", "public/index.php", "public/robots.txt", "composer.lock"):
            run("git", "check-ignore", "--no-index", "-q", name, expected=1)
        with tempfile.TemporaryDirectory() as directory:
            run("docker", "buildx", "build", "--file", "-", "--output", f"type=local,dest={directory}",
                ".", data=b"FROM scratch\nCOPY . /context\n", timeout=240)
            exported = Path(directory) / "context"
            for name in excluded + [".env", "storage/app/private", "tests", "public/storage",
                                    "public/build", "bootstrap/cache", ".artifacts", ".git"]:
                path = exported / name
                require(not path.exists() and not path.is_symlink(), "Entrada privada chegou ao contexto de build.")
            for name in ("composer.json", "composer.lock", "package-lock.json", "app/Console/Commands/BootstrapCommand.php",
                         "public/index.php", "public/.htaccess", "docker/Caddyfile", "LICENSE", "docs/THIRD_PARTY.md"):
                require((exported / name).is_file(), "Entrada necessária ausente no contexto de build.")
        print(f"APROVADO: Git check-ignore e contexto Docker real, {len(excluded)} sentinelas excluídas.")
    finally:
        for path in reversed(created):
            path.unlink()
        for directory in reversed(directories):
            directory.rmdir()


def fingerprint():
    result = []
    for table in ("users", "vaults", "notes", "note_revisions", "migrations"):
        sql = ("SELECT count(*)::text || ':' || md5(coalesce(string_agg(row_to_json(t)::text,"
               f"',' ORDER BY row_to_json(t)::text),'')) FROM public.{table} t;")
        value = run("docker", "compose", "-p", "cianita", "exec", "-T", "db", "sh", "-c",
                    'psql -X -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Atc "$1"',
                    "sh", sql)
        if table in ("notes", "note_revisions"):
            require(int(value.decode().strip().split(":")[0]) > 0, "Fixture de nota/revisão ausente.")
        result.append(value)
    storage = run("docker", "compose", "-p", "cianita", "exec", "-T", "app",
                  "tar", "-C", "/app/storage/app/private", "-cf", "-", ".")
    return result, hashlib.sha256(storage).digest()


def existing_probe():
    path = ROOT / ".env"
    original = path.read_bytes()
    mode = path.stat().st_mode & 0o777
    before = fingerprint()
    for action in ("init", "check"):
        run(sys.executable, "scripts/bootstrap.py", action)
    result = run("docker", "compose", "-p", "cianita", "exec", "-T", "app", "php", "artisan", "cianita:bootstrap")
    require(b"estado: existente" in result, "Banco existente não reconhecido.")
    result = run("docker", "compose", "-p", "cianita", "exec", "-T", "app", "php", "artisan", "cianita:bootstrap",
                 "--initial", expected=1)
    require(b"estado: existente" in result, "Instalação nova não recusada corretamente.")
    for invalid in ("", "invalid"):
        result = run("docker", "compose", "-p", "cianita", "exec", "-T", "-e", "APP_KEY=" + invalid,
                     "app", "php", "artisan", "cianita:bootstrap", expected=1)
        require(b"APP_KEY" in result, "Chave inválida não recusada.")
    saved = ROOT / ".env.bootstrap-probe-original"
    require(not saved.exists() and not saved.is_symlink(), "Caminho temporário ocupado.")
    path.rename(saved)
    try:
        output = run(sys.executable, "scripts/bootstrap.py", "init", expected=1)
        require(b"Recursos Compose existentes" in output and not path.exists(),
                "Recuperação insegura de configuração ausente.")
    finally:
        # Somente fixture efêmera de CI; restaurar os bytes originais mesmo se o ensaio falhar.
        saved.replace(path)
    require(path.read_bytes() == original and path.stat().st_mode & 0o777 == mode,
            "Configuração existente modificada.")
    require(fingerprint() == before, "Dados sintéticos alterados pelo bootstrap.")
    print("APROVADO: bootstrap repetido, chave ausente/inválida, recusa de nova instalação, metadados e storage sintéticos preservados.")


if __name__ == "__main__":
    require(os.environ.get("CI") == "true" and os.environ.get("GITHUB_ACTIONS") == "true"
            and os.environ.get("CIANITA_BOOTSTRAP_LAB") == "1", "Somente CI descartável.")
    parser = argparse.ArgumentParser()
    parser.add_argument("phase", choices=("context", "existing"))
    (context_probe if parser.parse_args().phase == "context" else existing_probe)()
