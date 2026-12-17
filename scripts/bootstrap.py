#!/usr/bin/env python3
"""Preparação auxiliar do Compose; não inicia serviços nem executa migrations."""
import argparse
import base64
import binascii
import json
import os
import re
import secrets
import stat
import subprocess
import sys
import tempfile
from pathlib import Path

PROJECT = "cianita"


class BootstrapError(Exception):
    """Mensagens estáticas, sem valores de configuração."""


def require(condition, message):
    if not condition:
        raise BootstrapError(message)


def docker(root, *args):
    try:
        result = subprocess.run(
            ["docker", *args], cwd=root, capture_output=True, text=True,
            check=True, timeout=60,
        )
        return result.stdout
    except (OSError, subprocess.SubprocessError, UnicodeError):
        raise BootstrapError("Não foi possível verificar o Docker/Compose; confira o daemon e a configuração sem divulgar segredos.") from None


def valid_key(value):
    if not isinstance(value, str):
        return False
    if value.startswith("base64:"):
        encoded = value[7:]
        try:
            decoded = base64.b64decode(encoded, validate=True)
        except (ValueError, binascii.Error):
            return False
        return len(decoded) == 32 and base64.b64encode(decoded).decode("ascii") == encoded
    return len(value.encode("utf-8")) == 32


def validate_locks(root):
    try:
        composer = json.loads((root / "composer.json").read_text(encoding="utf-8"))
        lock = json.loads((root / "composer.lock").read_text(encoding="utf-8"))
        npm = json.loads((root / "package.json").read_text(encoding="utf-8"))
        npm_lock = json.loads((root / "package-lock.json").read_text(encoding="utf-8"))
        require(
            composer["require"]["php"] == lock["platform"]["php"] == "^8.4.1"
            and bool(lock["packages"]) and not composer.get("config", {}).get("platform"),
            "Plataforma PHP ou lock Composer divergente.",
        )
        require(
            all(npm.get(k, {}) == npm_lock["packages"][""].get(k, {})
                for k in ("dependencies", "devDependencies")),
            "Manifesto npm e lock divergentes.",
        )
    except (OSError, ValueError, KeyError, TypeError, AttributeError):
        raise BootstrapError("Manifestos ou lockfiles ausentes/inválidos.") from None


def validate_project_scope(root):
    require(
        os.environ.get("COMPOSE_PROJECT_NAME", PROJECT) in ("", PROJECT)
        and not any(os.environ.get(k) for k in
                    ("COMPOSE_FILE", "COMPOSE_ENV_FILES", "COMPOSE_DISABLE_ENV_FILE")),
        "Bootstrap suporta somente o projeto Compose padrão cianita, sem overrides de ambiente.",
    )
    require(
        not any((root / name).exists() or (root / name).is_symlink()
                for name in ("compose.override.yaml", "compose.override.yml",
                             "docker-compose.override.yaml", "docker-compose.override.yml")),
        "Override Compose presente; revise manualmente antes do bootstrap.",
    )


def read_key(path):
    try:
        mode = path.lstat().st_mode
        require(stat.S_ISREG(mode) and not path.is_symlink(),
                ".env deve ser arquivo regular, não link.")
        require(os.name == "posix" and mode & 0o077 == 0,
                "Proteja .env com permissões 0600 (POSIX) antes de continuar.")
        text = path.read_text(encoding="utf-8")
    except (OSError, UnicodeError):
        raise BootstrapError(".env ausente ou ilegível; em instância existente, recupere a configuração original.") from None
    require(not re.search(r"(?m)^\s*(?:export\s+)?COMPOSE_[A-Z0-9_]+\s*=", text),
            "Diretivas COMPOSE_* em .env exigem revisão manual.")
    assignments = re.findall(r"(?m)^\s*(?:export\s+)?APP_KEY\s*=(.*)$", text)
    require(len(assignments) == 1, "APP_KEY ausente ou duplicada; não gerar outra chave.")
    value = assignments[0].strip()
    # Aceitar o formato literal do template e chaves legadas literais.
    # Valores interpolados/ambíguos são recusados, nunca reescritos.
    if value.startswith(("'", '"')):
        quote = value[0]
        require(len(value) >= 2 and value.endswith(quote),
                "APP_KEY deve ser literal, sem sintaxe ambígua.")
        value = value[1:-1]
        require(quote == "'" or "$" not in value, "APP_KEY interpolada não é suportada.")
    else:
        value = value.split(" #", 1)[0].rstrip()
        require("$" not in value, "APP_KEY interpolada não é suportada.")
    require(valid_key(value), "APP_KEY ausente/inválida; recupere a chave original, não regenere.")
    return value


def validate_config(config, key, project=PROJECT):
    try:
        require(config["name"] == project, "Projeto Compose inesperado.")
        services = config["services"]
        for name in ("app", "worker"):
            env = services[name]["environment"]
            require(env.get("APP_KEY") == key, "APP_KEY efetiva diverge de .env.")
            required = {
                "DB_CONNECTION": "pgsql", "DB_HOST": "db", "DB_PORT": "5432",
                "REDIS_HOST": "redis", "REDIS_PORT": "6379",
                "REDIS_CLIENT": "phpredis", "FILESYSTEM_DISK": "local", "APP_DEBUG": "false",
            }
            require(all(str(env.get(k, "")).lower() == v for k, v in required.items())
                    and not env.get("DB_URL") and not env.get("REDIS_URL"),
                    "Configuração efetiva fora da topologia privada suportada.")
            postgres = services["db"]["environment"]
            require(all(isinstance(env.get(k), str) and bool(env[k].strip())
                        and env[k] == postgres.get(pg)
                        for k, pg in (("DB_DATABASE", "POSTGRES_DB"),
                                      ("DB_USERNAME", "POSTGRES_USER"),
                                      ("DB_PASSWORD", "POSTGRES_PASSWORD"))),
                    "Credenciais ou destino PostgreSQL ausentes/divergentes.")
        for name, source, target in (
            ("app", "cianita_storage", "/app/storage"),
            ("worker", "cianita_storage", "/app/storage"),
            ("db", "cianita_pgdata", "/var/lib/postgresql/data"),
            ("redis", "cianita_redisdata", "/data"),
        ):
            mounts = services[name]["volumes"]
            require(len(mounts) == 1 and mounts[0].get("type") == "volume"
                    and mounts[0].get("source") == source and mounts[0].get("target") == target,
                    "Volume Compose inesperado; não prosseguir.")
            volume = config["volumes"][source]
            require(volume.get("name") == f"{project}_{source}" and not volume.get("external"),
                    "Volume externo ou namespace inesperado.")
        require(not any(services[n].get("ports") for n in ("db", "redis", "worker")),
                "Portas privadas não podem ser publicadas.")
        ports = services["app"].get("ports", [])
        require(len(ports) == 1 and ports[0].get("host_ip") == "127.0.0.1"
                and ports[0].get("target") == 8080,
                "A aplicação deve publicar apenas em loopback nesta alpha.")
    except (KeyError, TypeError, AttributeError):
        raise BootstrapError("Modelo Compose incompleto ou inválido.") from None


def check(root):
    validate_locks(root)
    validate_project_scope(root)
    key = read_key(root / ".env")
    try:
        config = json.loads(docker(root, "compose", "-p", PROJECT, "-f", "compose.yaml",
                                   "--env-file", ".env", "--profile", "workers",
                                   "config", "--format", "json"))
    except (ValueError, TypeError):
        raise BootstrapError("Modelo Compose inválido.") from None
    validate_config(config, key)
    print("Configuração e manifests/locks conferidos sem escrita. Valide a plataforma real no build e o estado no CLI cianita:bootstrap.")


def require_new_project(root):
    # Também detectar volumes antigos sem labels e containers parados.
    volumes = docker(root, "volume", "ls", "--format", "{{.Name}}").splitlines()
    labeled = docker(root, "volume", "ls", "--quiet",
                     "--filter", f"label=com.docker.compose.project={PROJECT}")
    containers = docker(root, "ps", "--all", "--quiet",
                        "--filter", f"label=com.docker.compose.project={PROJECT}")
    require(not any(name.startswith(f"{PROJECT}_") for name in volumes)
            and not labeled.strip() and not containers.strip(),
            "Recursos Compose existentes sem .env: recupere a configuração original.")
    storage = root / "storage"
    require(not storage.is_symlink() and not any(
        p.is_symlink() or (not p.is_dir() and p.name != ".gitignore")
        for p in storage.rglob("*")
    ), "Storage local não vazio: não gerar chave.")
    require(not any((root / "database").glob("*.sqlite*"))
            and not any((root / p).exists() or (root / p).is_symlink()
                        for p in ("backups", ".artifacts/backups")),
            "Banco local ou backups existentes: recupere a configuração original.")


def prepare(root):
    validate_locks(root)
    validate_project_scope(root)
    path = root / ".env"
    if path.exists() or path.is_symlink():
        check(root)
        print(".env existente preservado; nenhuma chave ou dado alterado.")
        return
    require(os.name == "posix", "Preparação automática exige permissões POSIX.")
    require_new_project(root)
    try:
        template = (root / ".env.example").read_text(encoding="utf-8")
    except (OSError, UnicodeError):
        raise BootstrapError("Template .env.example indisponível.") from None
    for name in ("APP_KEY", "DB_PASSWORD"):
        require(len(re.findall(rf"(?m)^{name}=$", template)) == 1,
                "Template de configuração inesperado.")
    key = "base64:" + base64.b64encode(secrets.token_bytes(32)).decode("ascii")
    password = secrets.token_hex(32)
    contents = re.sub(r"(?m)^APP_KEY=$", "APP_KEY=" + key, template)
    contents = re.sub(r"(?m)^DB_PASSWORD=$", "DB_PASSWORD=" + password, contents)
    # Publicação atômica sem substituição; mesmo se outro processo criar .env,
    # os bytes da configuração anterior não são modificados.
    fd, temporary = tempfile.mkstemp(prefix=".env.bootstrap-", dir=root)
    try:
        with os.fdopen(fd, "w", encoding="utf-8") as handle:
            os.fchmod(handle.fileno(), 0o600)
            handle.write(contents)
            handle.flush()
            os.fsync(handle.fileno())
        os.link(temporary, path)
        directory_fd = os.open(root, os.O_RDONLY | os.O_DIRECTORY)
        try:
            os.fsync(directory_fd)
        finally:
            os.close(directory_fd)
    except FileExistsError:
        raise BootstrapError(".env criado por outro processo; execute check, sem substituir.") from None
    except OSError:
        raise BootstrapError("Não foi possível publicar .env com segurança; preserve qualquer arquivo existente.") from None
    finally:
        Path(temporary).unlink(missing_ok=True)
    print(".env novo criado com permissões restritas; chave e senha não exibidas.")
    # Se a verificação falhar, manter a configuração recém-criada para diagnóstico.
    check(root)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("action", choices=("init", "check"))
    args = parser.parse_args()
    root = Path(__file__).resolve().parents[1]
    try:
        (prepare if args.action == "init" else check)(root)
    except (BootstrapError, OSError, UnicodeError) as error:
        # Nunca registrar exceções de bibliotecas contendo caminhos/segredos.
        print(str(error) if isinstance(error, BootstrapError)
              else "Falha de configuração ou filesystem; preserve os dados.", file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
