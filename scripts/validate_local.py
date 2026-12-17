#!/usr/bin/env python3
"""Gates locais, na stack cianita, sem acesso aos dados da instância."""
import argparse
import os
import secrets
import time
from pathlib import Path
import shutil
import subprocess

ROOT = Path(__file__).resolve().parents[1]


def command(name, args, timeout=180):
    executable = shutil.which(args[0])
    if executable is None:
        print(f"[NÃO EXECUTADO] {name}: ferramenta ausente ({args[0]})", flush=True)
        return name, None
    print(f"\n=== {name} ===", flush=True)
    try:
        result = subprocess.run([executable, *args[1:]], cwd=ROOT, timeout=timeout, check=False)
        print(f"[{'APROVADO' if result.returncode == 0 else 'FALHOU'}] {name}: exit {result.returncode}", flush=True)
        return name, result.returncode
    except (OSError, subprocess.TimeoutExpired):
        print(f"[NÃO EXECUTADO/INTERROMPIDO] {name}: execução indisponível ou timeout", flush=True)
        return name, None


COMPOSE = ["docker", "compose", "-p", "cianita", "-f", "compose.yaml",
           "-f", "compose.local.yaml", "--profile", "checks"]


def postgres_checks(run):
    # Porta privada, rede exclusiva e cluster em RAM. Nunca reaproveitar um container existente.
    name = "cianita-pg-check"
    password = secrets.token_hex(32)
    env = dict(os.environ, POSTGRES_PASSWORD=password, DB_PASSWORD=password)
    cid = None
    try:
        cid = subprocess.check_output(run + ["-d", "--name", name, "-e", "POSTGRES_PASSWORD", "pg-check"],
                                      env=env, cwd=ROOT, text=True, timeout=90).strip()
        for _ in range(45):
            if subprocess.run(["docker", "exec", cid, "pg_isready", "-q", "-h", "127.0.0.1",
                               "-U", "postgres", "-d", "synthetic"], timeout=8).returncode == 0:
                break
            time.sleep(1)
        else:
            return "PostgreSQL", 1
        script = ("set -eu; test ! -e .env; test ! -e bootstrap/cache/config.php; "
                  "export APP_KEY=base64:$(php -r 'echo base64_encode(random_bytes(32));'); "
                  "exec php -d memory_limit=512M vendor/bin/phpunit --filter LegacyMigrationServiceTest")
        result = subprocess.run(run + ["-e", "DB_PASSWORD", "php-check", "sh", "-ec", script],
                                cwd=ROOT, env=env, timeout=240)
        return "PostgreSQL", result.returncode
    finally:
        if cid:
            subprocess.run(["docker", "stop", cid], check=True, timeout=45, stdout=subprocess.DEVNULL)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--full", action="store_true", help="Inclui Composer, Pint e PHPUnit")
    args = parser.parse_args()
    if command("Build Vue/TypeScript/Vite e ferramentas", COMPOSE + ["build", "checks"], 900)[1] != 0:
        return 1
    run = COMPOSE + ["run", "--rm", "--no-deps", "-T"]
    probes = run + ["probes", "python", "-B"]
    php = run + ["checks"]
    guard = ("set -eu; test ! -e .env; test ! -L .env; test ! -e bootstrap/cache/config.php; "
             "test ! -e storage/app/private; "
             "if env | grep -qE '^(DB|REDIS|APP|CACHE|SESSION|QUEUE|MAIL|CIANITA)_'; then exit 1; fi; "
             "export APP_KEY=base64:$(php -r 'echo base64_encode(random_bytes(32));'); "
             "exec php -d memory_limit=512M -d post_max_size=128M -d upload_max_filesize=128M vendor/bin/phpunit --configuration phpunit.xml --display-warnings")
    checks = [
        ("Estrutura", probes + ["scripts/check_repository_structure.py"]),
        ("Probes", probes + ["-m", "unittest", "discover", "-s", "tests/probes", "-p", "test_*.py"]),
        ("Schema", probes + ["scripts/backup_schema.py"]),
        ("Frontend", php + ["npm", "test"]),
        ("Sintaxe PHP", php + ["sh", "-ec", "find app bootstrap config database lang routes resources/views tests scripts -name '*.php' -print0 | xargs -0 -n1 php -l"]),
    ]
    if args.full:
        checks += [
            ("Composer", php + ["composer", "--no-plugins", "--no-scripts", "validate", "--strict", "--no-check-publish"]),
            ("Pint", php + ["php", "vendor/bin/pint", "--test"]),
            ("PHPUnit SQLite", php + ["sh", "-ec", guard]),
        ]
    results = [command(label, argv, 900) for label, argv in checks]
    if args.full:
        results.append(postgres_checks(run))
    for label, code in results:
        print(label, code, flush=True)
    return int(any(code != 0 for _, code in results))


if __name__ == "__main__":
    raise SystemExit(main())
