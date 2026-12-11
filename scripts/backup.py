#!/usr/bin/env python3
"""Backup/restore offline do núcleo Cianita em Compose, restrito a laboratório pré-alpha."""
import argparse
import contextlib
import datetime
import hashlib
import hmac
import json
import os
from pathlib import Path
import re
import secrets
import shutil
import subprocess
import sys
import tempfile
import time

from backup_format import (BackupError, canonical, copy_snapshot, create_manifest, create_tar, inventory,
                           private_directory, publish, read_secret, require, save, unpack_private,
                           verify_manifest)
from backup_schema import migration_digest, schema_digest, schema_matches, select_schema
from bootstrap import BootstrapError, read_key, validate_config

ROOT = Path(__file__).resolve().parents[1]
PROJECT_NAME = re.compile(r"cianita(?:-[a-z0-9][a-z0-9-]{0,50})?")
IDENTIFIER = re.compile(r"[a-z_][a-z0-9_]*")
TABLES = {"users", "password_reset_tokens", "sessions", "cache", "cache_locks", "jobs",
          "job_batches", "failed_jobs", "vaults", "vault_user", "notes", "note_revisions",
          "migrations"}
PHASE = "preflight"
CORE_QUERY = """SELECT json_build_object(
    'migrations',(SELECT json_agg(migration ORDER BY migration) FROM migrations),
    'users',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json) FROM (SELECT id FROM users) t),
    'vaults',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json) FROM (SELECT id,owner_id FROM vaults) t),
    'members',(SELECT COALESCE(json_agg(t ORDER BY vault_id,user_id),'[]'::json)
      FROM (SELECT vault_id,user_id,role FROM vault_user) t),
    'notes',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json)
      FROM (SELECT id,vault_id,version,revision_id,deleted_at IS NOT NULL AS archived FROM notes) t),
    'revisions',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json)
      FROM (SELECT id,note_id,vault_id,version,base_version,operation,status,sha256,actor_id,authorization_epoch,request_id,abort_reason FROM note_revisions) t));"""


def phase(name):
    global PHASE
    PHASE = name


def run(args, *, data=None, input_file=None, output_file=None, timeout=300, expect=0):
    """Nunca emitir argv, stdout/stderr privados nem mensagens de subprocess."""
    try:
        result = subprocess.run(args, cwd=ROOT, input=data, stdin=input_file,
                                stdout=output_file if output_file is not None else subprocess.PIPE,
                                stderr=subprocess.PIPE, timeout=timeout, check=False)
    except (OSError, subprocess.SubprocessError):
        raise BackupError("Falha ou timeout de operação externa.") from None
    require(result.returncode == expect, f"Comando externo rejeitado na fase atual (exit {result.returncode}).")
    return result.stdout


def text(args, **kwargs):
    return run(args, **kwargs).decode("utf-8").strip()


def git_commit():
    commit = text(["git", "rev-parse", "HEAD"])
    require(re.fullmatch(r"[0-9a-f]{40}", commit)
            and not text(["git", "status", "--porcelain", "--untracked-files=all"]),
            "Checkout deve estar limpo e versionado.")
    return commit


class Instance:
    def __init__(self, project, commit, app_key):
        require(PROJECT_NAME.fullmatch(project), "Nome de projeto não suportado.")
        require(os.environ.get("COMPOSE_PROJECT_NAME", project) in ("", project)
                and not any(os.environ.get(k) for k in
                            ("COMPOSE_FILE", "COMPOSE_ENV_FILES", "COMPOSE_DISABLE_ENV_FILE")),
                "Overrides Compose não suportados.")
        require(not any((ROOT / name).exists() or (ROOT / name).is_symlink()
                        for name in ("compose.override.yaml", "compose.override.yml",
                                     "docker-compose.override.yaml", "docker-compose.override.yml")),
                "Override Compose presente.")
        context_name = text(["docker", "context", "show"])
        context = json.loads(run(["docker", "context", "inspect", context_name]))[0]
        endpoint = os.environ.get("DOCKER_HOST") or context["Endpoints"]["docker"]["Host"]
        require(endpoint.startswith("unix://"), "Backup exige daemon Docker Linux local.")
        self.docker_root = Path(text(["docker", "info", "--format", "{{.DockerRootDir}}"])).resolve()
        self.project = project
        self.commit = commit
        self.app_key = app_key
        self.storage = project + "_cianita_storage"
        self.prefix = ["docker", "compose", "-p", project, "-f", "compose.yaml",
                       "--env-file", ".env", "--profile", "workers"]
        self.config = json.loads(self.compose("config", "--format", "json"))
        validate_config(self.config, app_key, project)
        require(all(volume.get("driver", "local") == "local" and not volume.get("driver_opts")
                    for volume in self.config["volumes"].values()),
                "Volumes com driver ou opções externos não suportados.")
        env = self.config["services"]["app"]["environment"]
        require(str(env.get("REDIS_DB", "0")) == "0"
                and str(env.get("REDIS_CACHE_DB", "1")) == "1",
                "Namespace Redis fora do contrato.")
        image = json.loads(run(["docker", "image", "inspect", self.config["services"]["app"]["image"]]))[0]
        labels = image["Config"].get("Labels") or {}
        require(labels.get("org.cianita.storage-guard") == "1"
                and labels.get("org.cianita.source-sha") == commit,
                "Imagem sem protocolo/commit esperado; construa o checkout exato.")
        self.image = image["Id"]
        self.guard = None
        self.guard_id = None

    def require_external(self, *paths):
        require(all(not p.is_relative_to(self.docker_root) for p in paths),
                "Snapshot, staging e segredos devem ficar fora da área Docker.")
        names = set(text(["docker", "volume", "ls", "--format", "{{.Name}}"]).splitlines())
        for suffix in ("cianita_storage", "cianita_pgdata", "cianita_redisdata"):
            name = self.project + "_" + suffix
            if name in names:
                volume = json.loads(run(["docker", "volume", "inspect", name]))[0]
                require(volume["Driver"] == "local" and not volume.get("Options"),
                        "Volume efetivo fora do contrato local.")
                mount = Path(volume["Mountpoint"])
                require(all(not p.is_relative_to(mount) for p in paths),
                        "Caminho de recuperação sobre volume primário.")

    def compose(self, *args, **kwargs):
        return run([*self.prefix, *args], **kwargs)

    def docker_ids(self, filter_value, all_containers=False):
        return set(text(["docker", "ps", "-aq" if all_containers else "-q",
                         "--no-trunc", "--filter", filter_value]).split())

    def project_ids(self, all_containers=False):
        return self.docker_ids("label=com.docker.compose.project=" + self.project, all_containers)

    def inspect(self, container):
        return json.loads(run(["docker", "inspect", container]))[0]

    def new_project(self):
        volumes = text(["docker", "volume", "ls", "--format", "{{.Name}}"]).splitlines()
        networks = text(["docker", "network", "ls", "--format", "{{.Name}}"]).splitlines()
        labels = text(["docker", "volume", "ls", "-q", "--filter",
                       "label=com.docker.compose.project=" + self.project])
        require(not self.project_ids(True) and not labels
                and not any(v.startswith(self.project + "_") for v in volumes + networks),
                "Projeto/volumes de restauração já existentes.")

    def stop_writers(self):
        # Não permitir backup sobre runtime antigo sem o guard de storage.
        writers = []
        for container in self.project_ids(True):
            info = self.inspect(container)
            service = info["Config"]["Labels"].get("com.docker.compose.service")
            if service in ("app", "worker"):
                writers.append(container)
                actual_env = dict(item.split("=", 1) for item in info["Config"]["Env"] if "=" in item)
                expected_env = self.config["services"][service]["environment"]
                keys = ("APP_KEY", "DB_CONNECTION", "DB_HOST", "DB_PORT", "DB_DATABASE",
                        "DB_USERNAME", "DB_PASSWORD", "DB_URL", "REDIS_HOST", "REDIS_PORT",
                        "REDIS_URL", "REDIS_DB", "REDIS_CACHE_DB", "FILESYSTEM_DISK")
                require(all((actual_env.get(k) or "") == (expected_env.get(k) or "") for k in keys),
                        "Configuração efetiva do escritor difere da configuração de captura.")
                require(info["Image"] == self.image
                        and info["Config"]["Entrypoint"] == ["/usr/local/bin/cianita-storage-guard"],
                        "Runtime existente sem guard/commit esperado.")
        self.compose("stop", "-t", "90", "app", "worker", timeout=150)
        require(all(self.inspect(c)["State"]["ExitCode"] != 137 for c in writers),
                "Escritor encerrado à força; inspecione journal antes de capturar.")
        active = [self.inspect(c)["Config"]["Labels"].get("com.docker.compose.service")
                  for c in self.project_ids()]
        require(sorted(active) == ["db", "redis"], "Escritores ou serviços inesperados ativos.")
        require(not self.docker_ids("volume=" + self.storage), "Outro processo monta o storage.")

    @contextlib.contextmanager
    def exclusive(self, operation):
        self.guard = self.project + "-backup-" + secrets.token_hex(6)
        started = False
        try:
            self.compose("run", "--rm", "-d", "--no-deps", "--name", self.guard,
                         "--entrypoint", "/usr/local/bin/cianita-backup-guard", "app", operation)
            started = True
            for _ in range(40):
                try:
                    self.exec("test", "-f", "/tmp/cianita-backup-ready", timeout=10)
                    break
                except BackupError:
                    time.sleep(0.25)
            else:
                raise BackupError("Lock exclusivo não confirmado.")
            self.guard_id = self.inspect(self.guard)["Id"]
            self.assert_quiescent()
            yield
        finally:
            if started:
                # Não reiniciar origem nem abrir destino automaticamente.
                try:
                    remaining = self.docker_ids("name=^/" + self.guard + "$", True)
                    if remaining:
                        run(["docker", "stop", "--time", "10", self.guard], timeout=30)
                except BackupError:
                    raise BackupError("Liberação do lock incerta; inspecione o projeto sem reiniciar serviços.") from None

    def exec(self, *args, **kwargs):
        require(self.guard is not None, "Guard de backup ausente.")
        return run(["docker", "exec", "-i", self.guard, *args], **kwargs)

    def pg(self, executable, flags, **kwargs):
        # Flags e executáveis são constantes internas, sem entrada do operador.
        return self.compose("exec", "-T", "db", "sh", "-c",
                            'exec ' + executable + ' ' + flags
                            + ' -U "$POSTGRES_USER" -d "$POSTGRES_DB"', **kwargs)

    def sql(self, query):
        return self.pg("psql", "-X -qAt -v ON_ERROR_STOP=1", data=query.encode()).decode().strip()

    def assert_quiescent(self, queues=True):
        info = self.inspect(self.guard)
        require(info["State"]["Running"] and info["Id"] == self.guard_id
                and self.docker_ids("volume=" + self.storage) == {self.guard_id},
                "Lock ou exclusividade do volume perdida.")
        ids = self.project_ids()
        services = {c: self.inspect(c)["Config"]["Labels"].get("com.docker.compose.service")
                    for c in ids}
        require(set(services.values()) == {"app", "db", "redis"} and len(ids) == 3,
                "Serviço concorrente ou inesperado.")
        expected_mounts = {"app": ("cianita_storage", "/app/storage"),
                           "db": ("cianita_pgdata", "/var/lib/postgresql/data"),
                           "redis": ("cianita_redisdata", "/data")}
        for cid, service in services.items():
            inspected = self.inspect(cid)
            source, target = expected_mounts[service]
            require(any(m.get("Type") == "volume" and m.get("Name") == self.project + "_" + source
                        and m.get("Destination") == target for m in inspected["Mounts"]),
                    "Mount efetivo não corresponde ao projeto.")
            require(not inspected["HostConfig"].get("PortBindings"), "Serviço de recuperação publicado.")
            if service == "db":
                actual_env = dict(item.split("=", 1) for item in inspected["Config"]["Env"] if "=" in item)
                required_env = self.config["services"]["db"]["environment"]
                require(all(actual_env.get(k) == required_env[k] for k in
                            ("POSTGRES_DB", "POSTGRES_USER", "POSTGRES_PASSWORD")),
                        "Configuração PostgreSQL efetiva divergente.")
        network = json.loads(run(["docker", "network", "inspect", self.project + "_backend"]))[0]
        require(network["Internal"] is True and set(network["Containers"]) == ids,
                "Rede de banco não exclusiva.")
        require(self.sql("""SELECT count(*) FROM pg_stat_activity
                    WHERE datname=current_database() AND backend_type='client backend'
                    AND pid<>pg_backend_pid();""") == "0", "Conexão PostgreSQL concorrente.")
        if queues:
            keys = self.compose("exec", "-T", "redis", "redis-cli", "-n", "0",
                                "--scan", "--pattern", "*queues:*")
            require(not keys.strip(), "Fila Redis não drenada.")

    def schema(self, expected):
        require(self.sql("SHOW server_version_num;").startswith("17"), "Major PostgreSQL incompatível.")
        actual = schema_digest(self.pg("pg_dump", "--schema-only --no-owner --no-privileges"))
        require(schema_matches(actual, expected), "Esquema PostgreSQL não suportado.")

    def state(self, schema):
        self.assert_quiescent()
        self.schema(schema)
        tables = self.sql("SELECT tablename FROM pg_tables WHERE schemaname='public' ORDER BY tablename;").splitlines()
        require(schema["contract_version"] in (3, 4) and set(tables) == TABLES,
                "Inventário de tabelas sem contrato suportado.")
        require(self.sql("SELECT count(*) FROM jobs;") == "0", "Fila PostgreSQL não drenada.")
        digest = hashlib.sha256()
        # Saída fica em arquivo temporário protegido e não vai para logs.
        with tempfile.TemporaryFile() as output:
            for table in tables:
                require(IDENTIFIER.fullmatch(table), "Identificador de tabela desconhecido.")
                output.seek(0)
                output.truncate()
                query = f'COPY (SELECT row_to_json(t)::text FROM public."{table}" t ORDER BY row_to_json(t)::text COLLATE "C") TO STDOUT;'
                self.pg("psql", "-X -qAt -v ON_ERROR_STOP=1", data=query.encode(), output_file=output)
                output.seek(0)
                digest.update(table.encode() + b"\0")
                for chunk in iter(lambda: output.read(1024 * 1024), b""):
                    digest.update(chunk)
                digest.update(b"\0")
        for seq in self.sql("SELECT sequencename FROM pg_sequences WHERE schemaname='public' ORDER BY sequencename;").splitlines():
            require(IDENTIFIER.fullmatch(seq), "Sequência desconhecida.")
            value = self.sql(f'SELECT last_value,is_called FROM public."{seq}";')
            digest.update(seq.encode() + b"\0" + value.encode() + b"\0")
        core = json.loads(self.sql(CORE_QUERY))
        return core, digest.hexdigest()

    def contract(self, staging, state, manifest=None, *, legacy_plan=False):
        core, logical = state
        args = {"commit": self.commit, "postgres": 17, "entries": inventory(staging)[0],
                "core": core, "logical_sha256": logical}
        if manifest is not None:
            args["manifest"] = manifest
        if legacy_plan:
            require(manifest is not None, "Planejamento exige contrato autenticado.")
            args["legacy_plan"] = True
        response = self.exec("php", "/app/scripts/backup_contract.php",
                             data=json.dumps(args).encode())
        return json.loads(response) if manifest is None or legacy_plan else response

    def read_tree(self, destination):
        archive = destination / "storage.capture.tar"
        with archive.open("xb") as output:
            self.exec("tar", "-C", "/app/storage/app", "-cf", "-", "private", output_file=output)
            output.flush()
            os.fsync(output.fileno())
        digest = hashlib.sha256()
        with archive.open("rb") as source:
            for chunk in iter(lambda: source.read(1024 * 1024), b""):
                digest.update(chunk)
        unpack_private(archive, destination)
        archive.unlink()
        return digest.hexdigest()

    def tree_digest(self):
        digest = hashlib.sha256()
        with tempfile.TemporaryFile() as output:
            self.exec("tar", "-C", "/app/storage/app", "-cf", "-", "private", output_file=output)
            output.seek(0)
            for chunk in iter(lambda: output.read(1024 * 1024), b""):
                digest.update(chunk)
        return digest.hexdigest()

    def dump(self, path):
        with path.open("xb") as output:
            self.pg("pg_dump", "-Fc --no-owner --no-privileges", output_file=output)
            output.flush()
            os.fsync(output.fileno())
        with path.open("rb") as source:
            self.compose("exec", "-T", "db", "pg_restore", "--list",
                         input_file=source, output_file=subprocess.DEVNULL)

    def restore_dump(self, path):
        with path.open("rb") as source:
            self.compose("exec", "-T", "db", "pg_restore", "--list",
                         input_file=source, output_file=subprocess.DEVNULL)
        with path.open("rb") as source:
            self.pg("pg_restore", "--single-transaction --exit-on-error --no-owner --no-privileges",
                    input_file=source)

    def complete_restore(self):
        self.exec("sh", "-c", 'set -eu; test -f /app/storage/.cianita-restore-incomplete; '
                  'rm /app/storage/.cianita-restore-incomplete; sync -f /app/storage')


def capture(instance, target, key, app_key, schema):
    instance.require_external(target)
    require(not target.exists() and not target.is_symlink(), "Snapshot de destino já existe.")
    staging = Path(tempfile.mkdtemp(prefix=".partial-", dir=target.parent))
    try:
        phase("drain")
        instance.stop_writers()
        with instance.exclusive("capture"):
            phase("capture")
            captured_at = datetime.datetime.now(datetime.timezone.utc).isoformat()
            instance.exec("php", "artisan", "cianita:bootstrap")
            instance.exec("sh", "-c", 'test ! -L /app/storage/app/public && '
                          '(test ! -e /app/storage/app/public || '
                          '(test -d /app/storage/app/public && test -z "$(find /app/storage/app/public -mindepth 1 -print -quit)"))')
            before = instance.state(schema)
            source_tree = instance.read_tree(staging)
            instance.dump(staging / "database.dump")
            require(instance.state(schema) == before and instance.tree_digest() == source_tree,
                    "Estado lógico ou árvore de origem mudou durante captura.")
            contract = instance.contract(staging, before)
            _, dirs = inventory(staging)
            manifest = create_manifest(key, app_key, secrets.token_hex(16), instance.project,
                                       instance.commit, schema, captured_at, contract, dirs)
            save(staging / "manifest.json", json.dumps(manifest, ensure_ascii=True).encode())
            phase("verify")
            verify_manifest(staging, key, app_key, instance.commit, schema)
            instance.contract(staging, before, contract)
            instance.assert_quiescent()
            phase("publish")
            publish(staging, target)
    finally:
        # Somente staging criado por esta execução; jamais snapshot publicado/origem.
        if staging.exists():
            shutil.rmtree(staging)


def plan_legacy(instance, snapshot, work, key, app_key, schema):
    """Inventário operacional offline. Não publica revisão nem altera metadados."""
    instance.require_external(snapshot, work)
    phase("verify-before-plan")
    original = verify_manifest(snapshot, key, app_key, instance.commit, schema)
    require(original["source_project"] == instance.project,
            "Planejamento exige snapshot da própria origem.")
    phase("drain")
    instance.stop_writers()
    with instance.exclusive("capture"):
        with tempfile.TemporaryDirectory(prefix="legacy-plan-", dir=work) as temp:
            staging = Path(temp)
            phase("inventory-legacy")
            before = instance.state(schema)
            source_tree = instance.read_tree(staging)
            # O dump é apenas referência de inventário; não é executado.
            shutil.copyfile(snapshot / "database.dump", staging / "database.dump")
            require(inventory(staging) == inventory(snapshot),
                    "Árvore da origem não corresponde ao snapshot.")
            summary = instance.contract(staging, before, original["contract"], legacy_plan=True)
            require(instance.state(schema) == before and instance.tree_digest() == source_tree,
                    "Estado da origem mudou durante o planejamento.")
            require(verify_manifest(snapshot, key, app_key, instance.commit, schema) == original,
                    "Snapshot mudou durante o planejamento.")
            instance.assert_quiescent()
            # Identificador determinístico do relatório, não credencial para aplicação.
            plan_id = hmac.new(key, b"cianita/legacy-plan/v1\\0" + canonical({
                "snapshot_authentication": original["authentication"], "summary": summary
            }), hashlib.sha256).hexdigest()
            return {"mode": "dry_run", "apply_available": False,
                    "plan_id": plan_id, "counts": summary}


def restore(instance, snapshot, work, key, app_key, schema):
    instance.require_external(snapshot, work)
    require(not work.is_relative_to(snapshot), "Staging não pode ficar dentro do snapshot.")
    phase("verify-before-restore")
    original = verify_manifest(snapshot, key, app_key, instance.commit, schema)
    require(original["source_project"] != instance.project and instance.project.startswith("cianita-restore-"),
            "Destino deve ser projeto de restore novo e distinto.")
    instance.new_project()
    with tempfile.TemporaryDirectory(prefix="restore-", dir=work) as temp:
        staging = Path(temp) / "snapshot"
        staging.mkdir(mode=0o700)
        copy_snapshot(snapshot, staging)
        manifest = verify_manifest(staging, key, app_key, instance.commit, schema)
        require(manifest == original, "Snapshot mudou durante preparação.")
        archive = Path(temp) / "restore.tar"
        create_tar(staging, archive)
        phase("target-init")
        instance.new_project()
        instance.compose("up", "-d", "--wait", "db", "redis", timeout=180)
        with instance.exclusive("restore"):
            # Guard persistente já impede abrir HTTP mesmo se o processo cair.
            instance.exec("php", "artisan", "cianita:bootstrap", "--initial")
            phase("restore-db")
            instance.restore_dump(staging / "database.dump")
            phase("restore-fs")
            with archive.open("rb") as source:
                instance.exec("tar", "-C", "/app/storage/app", "-xf", "-", input_file=source)
            phase("validate-restored")
            restored = Path(temp) / "verified"
            restored.mkdir(mode=0o700)
            instance.read_tree(restored)
            shutil.copyfile(staging / "database.dump", restored / "database.dump")
            require(inventory(restored) == inventory(staging), "Storage restaurado divergente.")
            state = instance.state(schema)
            instance.contract(restored, state, manifest["contract"])
            instance.exec("php", "artisan", "notes:reconcile")
            instance.exec("php", "artisan", "cianita:ready")
            # Somente destino verificado; invalidar sessões/tokens/caches antigos.
            instance.sql("BEGIN; DELETE FROM sessions; DELETE FROM password_reset_tokens; "
                         "DELETE FROM cache; DELETE FROM cache_locks; COMMIT;")
            instance.assert_quiescent()
            phase("release-target")
            instance.complete_restore()


def main():
    os.umask(0o077)
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("action", choices=("capture", "verify", "restore", "plan-legacy"))
    parser.add_argument("--project", default="cianita")
    parser.add_argument("--snapshot", type=Path, required=True)
    parser.add_argument("--key-file", type=Path, required=True)
    parser.add_argument("--work-dir", type=Path)
    parser.add_argument("--exclusive-lab", action="store_true",
                        help="Confirma ambiente descartável, operador exclusivo e dados sintéticos.")
    args = parser.parse_args()
    start = time.monotonic()
    operation = datetime.datetime.now(datetime.timezone.utc).strftime("%Y-%m-%d_%H-%M-%S") + "__" + args.action + "__backup_" + secrets.token_hex(4)
    commit = "unknown"
    report = None
    try:
        require(args.exclusive_lab, "Somente laboratório descartável autorizado nesta fase.")
        require(sys.platform.startswith("linux"), "Operação exige Linux e publicação exclusiva.")
        commit = git_commit()
        schema = select_schema(migration_digest(ROOT / "database/migrations"))
        app_key = read_key(ROOT / ".env")
        key = read_secret(args.key_file)
        private_directory(args.snapshot.parent)
        require(args.snapshot.is_absolute() and args.snapshot.resolve() == args.snapshot
                and not args.key_file.is_relative_to(args.snapshot.parent)
                and not args.key_file.is_relative_to(ROOT)
                and (not args.snapshot.is_relative_to(ROOT)
                     or args.snapshot.is_relative_to(ROOT / ".artifacts/backups")),
                "Destino de backup ou canal de segredo inseguros.")
        if args.action == "capture":
            instance = Instance(args.project, commit, app_key)
            instance.require_external(args.snapshot, args.key_file)
            capture(instance, args.snapshot, key, app_key, schema)
        else:
            private_directory(args.snapshot)
            if args.action == "verify":
                verify_manifest(args.snapshot, key, app_key, commit, schema)
            else:
                require(args.work_dir is not None, "Restore ou planejamento exige staging privado explícito.")
                private_directory(args.work_dir)
                require(not args.work_dir.is_relative_to(args.snapshot)
                        and (not args.work_dir.is_relative_to(ROOT)
                             or args.work_dir.is_relative_to(ROOT / ".artifacts")),
                        "Staging deve ser separado do snapshot e das fontes.")
                instance = Instance(args.project, commit, app_key)
                instance.require_external(args.snapshot, args.work_dir, args.key_file)
                if args.action == "plan-legacy":
                    report = plan_legacy(instance, args.snapshot, args.work_dir, key, app_key, schema)
                    require(report["counts"]["blocked"] == 0,
                            "Há candidatos legados bloqueados; não aplicar alterações.")
                else:
                    restore(instance, args.snapshot, args.work_dir, key, app_key, schema)
        print(json.dumps({"id": operation, "utc": datetime.datetime.now(datetime.timezone.utc).isoformat(),
                          "commit": commit, "action": args.action, "result": "ok",
                          "seconds": round(time.monotonic() - start, 3),
                          **({"legacy_plan": report} if report is not None else {})}))
        return 0
    except Exception as error:
        message = str(error) if isinstance(error, (BackupError, BootstrapError)) else "Falha de I/O ou contrato; preserve os dados."
        print(json.dumps({"id": operation, "utc": datetime.datetime.now(datetime.timezone.utc).isoformat(),
                          "commit": commit, "action": args.action, "result": "blocked", "phase": PHASE,
                          "message": message, "seconds": round(time.monotonic() - start, 3),
                          **({"legacy_plan": report} if report is not None else {})}), file=sys.stderr)
        return 1


if __name__ == "__main__":
    raise SystemExit(main())
