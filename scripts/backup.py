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
import uuid

from backup_format import (BackupError, canonical, copy_snapshot, fsync_dir, create_manifest, create_tar, inventory,
                           private_directory, publish, read_secret, read_json, regular, require, save, unpack_private,
                           verify_manifest)
from backup_schema import migration_digest, schema_digest, schema_matches, select_schema
from bootstrap import BootstrapError, read_key, validate_config

ROOT = Path(__file__).resolve().parents[1]
IDENTIFIER = re.compile(r"[a-z_][a-z0-9_]*")
TABLES = {"users", "password_reset_tokens", "sessions", "cache", "cache_locks", "jobs",
          "job_batches", "failed_jobs", "vaults", "vault_user", "notes", "note_revisions",
          "migrations"}
IDENTITY_TABLES = TABLES | {"personal_spaces"}
GROUP_TABLES = IDENTITY_TABLES | {"knowledge_groups", "collective_spaces", "group_memberships", "group_invitations", "group_events"}
TREE_TABLES = GROUP_TABLES | {"folders"}
ACL_TABLES = TREE_TABLES | {"acl_grants"}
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


IDENTITY_CORE_QUERY = CORE_QUERY.replace(
    "SELECT id FROM users", "SELECT id,is_active,is_instance_admin,credential_epoch FROM users"
).replace(
    "'vaults',", "'spaces',(SELECT COALESCE(json_agg(t ORDER BY user_id),'[]'::json) FROM personal_spaces t),'vaults',"
)


GROUP_CORE_QUERY = IDENTITY_CORE_QUERY.replace(
    "SELECT id,owner_id FROM vaults", "SELECT id,owner_id,collective_space_id FROM vaults"
).replace("'vaults',", """'groups',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json) FROM (SELECT id,archived_at IS NOT NULL AS archived FROM knowledge_groups) t),
    'collective_spaces',(SELECT COALESCE(json_agg(t ORDER BY group_id),'[]'::json) FROM collective_spaces t),
    'group_memberships',(SELECT COALESCE(json_agg(t ORDER BY group_id,user_id),'[]'::json) FROM (SELECT group_id,user_id,role,membership_active FROM group_memberships) t),
    'group_invitations',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json) FROM (SELECT id,group_id,recipient_id,sender_id,state,resolved_at IS NOT NULL AS resolved FROM group_invitations) t),
    'group_events',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json) FROM (SELECT id,group_id,actor_id,target_id,invitation_id,action FROM group_events) t),
    'vaults',""")


TREE_CORE_QUERY = GROUP_CORE_QUERY.replace(
    "SELECT id,owner_id,collective_space_id FROM vaults", "SELECT id,owner_id,collective_space_id,tree_version FROM vaults"
).replace(
    "SELECT id,vault_id,version,revision_id,deleted_at", "SELECT id,vault_id,folder_id,version,revision_id,deleted_at"
).replace("'vaults',", """'folders',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json) FROM (SELECT id,vault_id,parent_id,name,name_key,version,archived_at IS NOT NULL AS archived FROM folders) t),'vaults',""")


ACL_CORE_QUERY = TREE_CORE_QUERY.replace("'vaults',", """'acl_grants',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json) FROM (SELECT id,vault_id,folder_id,user_id,group_id,issuer_id,delegated_from_id,role,allow_import,allow_export,allow_share,revoked_at IS NOT NULL AS revoked FROM acl_grants) t),'vaults',""")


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
        require(project == "cianita", "Somente a stack local cianita é autorizada.")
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
                       "--env-file", ".env", "--profile", "workers", "--profile", "maintenance"]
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
            if service in ("app", "worker", "scheduler"):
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
        self.compose("stop", "-t", "90", "app", "worker", "scheduler", timeout=150)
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

    def state(self, schema, baseline_plan=None):
        self.assert_quiescent()
        self.schema(schema)
        tables = self.sql("SELECT tablename FROM pg_tables WHERE schemaname='public' ORDER BY tablename;").splitlines()
        expected_tables = {3: TABLES, 4: TABLES, 5: IDENTITY_TABLES, 6: GROUP_TABLES, 7: TREE_TABLES, 8: ACL_TABLES}
        require(schema["contract_version"] in expected_tables and set(tables) == expected_tables[schema["contract_version"]],
                "Inventário de tabelas sem contrato suportado.")
        require(self.sql("SELECT count(*) FROM jobs;") == "0", "Fila PostgreSQL não drenada.")
        digest = hashlib.sha256()
        # Saída fica em arquivo temporário protegido e não vai para logs.
        with tempfile.TemporaryFile() as output:
            for table in tables:
                require(IDENTIFIER.fullmatch(table), "Identificador de tabela desconhecido.")
                output.seek(0)
                output.truncate()
                expression = "row_to_json(t)::text"
                where = ""
                if baseline_plan and table in ("notes", "note_revisions"):
                    field = "note_id" if table == "notes" else "revision_id"
                    ids = [str(uuid.UUID(item[field])) for item in baseline_plan]
                    quoted = ",".join("'" + value + "'" for value in ids)
                    if table == "notes":
                        expression = ("CASE WHEN t.id IN (" + quoted
                                      + ") THEN row_to_json(json_populate_record(t,json_build_object('revision_id',NULL)))::text"
                                      + " ELSE row_to_json(t)::text END")
                    else:
                        where = " WHERE t.id NOT IN (" + quoted + ")"
                query = f'COPY (SELECT {expression} FROM public."{table}" t{where} ORDER BY ({expression}) COLLATE "C") TO STDOUT;'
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
        queries = {5: IDENTITY_CORE_QUERY, 6: GROUP_CORE_QUERY, 7: TREE_CORE_QUERY, 8: ACL_CORE_QUERY}
        core = json.loads(self.sql(queries.get(schema["contract_version"], CORE_QUERY)))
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
                                       instance.commit, schema, captured_at, contract, dirs, boot_identity())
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


def boot_identity():
    value = Path("/proc/sys/kernel/random/boot_id").read_text().strip()
    return uuid.UUID(value).hex


def proof_sign(key, domain, body):
    return hmac.new(key, domain.encode("ascii") + b"\\0" + canonical(body), hashlib.sha256).hexdigest()


def authenticated_file(path, key, domain):
    regular(path)
    data = read_json(path)
    require(isinstance(data, dict), "Registro autenticado inválido.")
    signature = data.pop("authentication", None)
    require(isinstance(signature, str) and hmac.compare_digest(signature, proof_sign(key, domain, data)),
            "Registro autenticado rejeitado.")
    return data


def write_authenticated(path, key, domain, body):
    # Publicação atômica sem substituição; crash antes do rename não cria
    # checkpoint truncado com nome final. Preservar temporário de crash.
    temporary = path.parent / (".proof-" + secrets.token_hex(16))
    try:
        save(temporary, canonical({**body, "authentication": proof_sign(key, domain, body)}))
        publish(temporary, path)
    finally:
        if temporary.exists():
            temporary.unlink()


def restore_proof(manifest, instance, state):
    return {"version": 1, "snapshot_authentication": manifest["authentication"],
            "commit": instance.commit, "source_project": manifest["source_project"],
            "source_boot": manifest.get("source_boot"), "target_project": instance.project,
            "target_boot": boot_identity(), "restored_logical_sha256": state[1]}


def expected_point(instance, original, receipt, key, require_restore):
    source = original["source_project"] == instance.project
    if receipt is None:
        require(source and not require_restore, "Operação exige comprovante autenticado de restore independente.")
        return original["contract"]["logical_sha256"]
    proof = authenticated_file(receipt, key, "cianita/legacy-restore/v1")
    require(set(proof) == {"version", "snapshot_authentication", "commit", "source_project", "source_boot",
                           "target_project", "target_boot", "restored_logical_sha256"}
            and proof["version"] == 1 and proof["commit"] == instance.commit
            and proof["snapshot_authentication"] == original["authentication"]
            and proof["source_project"] == original["source_project"]
            and proof["source_boot"] == original.get("source_boot")
            and isinstance(proof["source_boot"], str) and isinstance(proof["target_boot"], str)
            and re.fullmatch(r"[0-9a-f]{32}", proof["source_boot"])
            and re.fullmatch(r"[0-9a-f]{32}", proof["target_boot"])
            and proof["source_boot"] != proof["target_boot"]
            and proof["source_project"] != proof["target_project"]
            and isinstance(proof["restored_logical_sha256"], str)
            and re.fullmatch(r"[0-9a-f]{64}", proof["restored_logical_sha256"]),
            "Comprovante não corresponde ao snapshot restaurado em ambiente independente.")
    if source:
        require(boot_identity() != proof["target_boot"], "Origem e restore não são independentes.")
        return original["contract"]["logical_sha256"]
    require(instance.project == proof["target_project"] and boot_identity() == proof["target_boot"],
            "Destino restaurado não corresponde ao comprovante.")
    return proof["restored_logical_sha256"]


def snapshot_tree(instance, snapshot, staging):
    tree = instance.read_tree(staging)
    shutil.copyfile(snapshot / "database.dump", staging / "database.dump")
    return tree


def migration_candidates(instance, core, original):
    files = {item["path"]: item for item in original["contract"]["inventory"]["entries"]}
    result = []
    for note in core["notes"]:
        if note["version"] == 0 or note["revision_id"] is not None:
            continue
        note_id = str(uuid.UUID(note["id"]))
        vault_id = int(note["vault_id"])
        revision_id = str(uuid.uuid5(uuid.UUID(original["snapshot_id"]), note_id))
        legacy = f"private/vaults/{vault_id}/notes/{note_id}.md"
        target = f"private/vaults/{vault_id}/notes/{note_id}/revisions/{revision_id}.md"
        require(legacy in files and target not in files and target not in original["directories"],
                "Objeto de baseline ambíguo.")
        row = instance.sql("SELECT row_to_json(n)::text FROM notes n WHERE id='" + note_id + "';")
        require(bool(row), "Metadado de nota ausente.")
        vault = instance.sql("SELECT authorization_epoch FROM vaults WHERE id=" + str(vault_id) + ";")
        require(vault.isdecimal(), "Epoch de cofre inválido.")
        result.append({"note_id": note_id, "vault_id": vault_id, "version": note["version"],
                       "archived": note["archived"], "revision_id": revision_id,
                       "sha256": files[legacy]["sha256"], "size": files[legacy]["size"],
                       "metadata_sha256": hashlib.sha256(row.encode()).hexdigest(), "epoch": int(vault)})
    return result


def migration_plan(instance, snapshot, work, key, app_key, schema, original, expected):
    with tempfile.TemporaryDirectory(prefix="legacy-plan-", dir=work) as temp:
        staging = Path(temp)
        phase("inventory-legacy")
        before = instance.state(schema)
        require(before[1] == expected, "Estado lógico da origem não corresponde ao ponto autorizado.")
        source_tree = snapshot_tree(instance, snapshot, staging)
        require(inventory(staging) == inventory(snapshot), "Árvore da origem não corresponde ao snapshot.")
        # No destino restaurado, somente sessões/tokens/cache foram invalidados pelo restore.
        summary = instance.contract(staging, (before[0], original["contract"]["logical_sha256"]),
                                    original["contract"], legacy_plan=True)
        candidates = migration_candidates(instance, before[0], original) if summary["blocked"] == 0 else []
        require(instance.state(schema) == before and instance.tree_digest() == source_tree,
                "Estado da origem mudou durante o planejamento.")
        require(verify_manifest(snapshot, key, app_key, instance.commit, schema) == original,
                "Snapshot mudou durante o planejamento.")
        instance.assert_quiescent()
        plan = {"version": 1, "project": instance.project, "snapshot_authentication": original["authentication"],
                "expected_logical_sha256": expected, "summary": summary, "candidates": candidates}
        plan_id = proof_sign(key, "cianita/legacy-plan/v1", plan)
        return plan_id, plan


def plan_legacy(instance, snapshot, work, key, app_key, schema, receipt=None):
    instance.require_external(snapshot, work)
    phase("verify-before-plan")
    original = verify_manifest(snapshot, key, app_key, instance.commit, schema)
    expected = expected_point(instance, original, receipt, key, False)
    phase("drain")
    instance.stop_writers()
    with instance.exclusive("capture"):
        plan_id, plan = migration_plan(instance, snapshot, work, key, app_key, schema, original, expected)
        return {"mode": "dry_run", "apply_available": plan["summary"]["blocked"] == 0 and receipt is not None,
                "plan_id": plan_id, "counts": plan["summary"]}


def migration_inventory(instance, snapshot, work, original, candidates):
    """Aceita somente objetos determinísticos do plano, sem descartar bytes desconhecidos."""
    allowed = {}
    allowed_dirs = set()
    for item in candidates:
        target = f'private/vaults/{item["vault_id"]}/notes/{item["note_id"]}/revisions/{item["revision_id"]}.md'
        allowed[target] = {"path": target, "size": item["size"], "sha256": item["sha256"]}
        allowed_dirs.update(str(p) for p in Path(target).parents if str(p) != ".")
    with tempfile.TemporaryDirectory(prefix="legacy-check-", dir=work) as temp:
        staging = Path(temp)
        snapshot_tree(instance, snapshot, staging)
        entries, dirs = inventory(staging)
        base = [item for item in entries if item["path"] not in allowed]
        additions = [item for item in entries if item["path"] in allowed]
        require(base == original["contract"]["inventory"]["entries"]
                and all(allowed[item["path"]] == item for item in additions)
                and set(original["directories"]).issubset(dirs)
                and set(dirs) - set(original["directories"]) <= allowed_dirs,
                "Árvore divergente do plano; preservar originais e investigar.")
        return len(additions)


def migration_marker(instance, plan_id, remove=False):
    # O guard exclusivo permanece ativo durante criação, validação e remoção.
    marker = "/app/storage/.cianita-migration-incomplete"
    if remove:
        instance.exec("sh", "-c", 'set -eu; test ! -L "$1"; test "$(cat "$1")" = "$2"; rm "$1"; sync -f /app/storage',
                      "cianita", marker, plan_id)
    else:
        instance.exec("sh", "-c", 'set -eu; umask 077; test ! -L "$1"; '
                      'if [ ! -e "$1" ]; then (set -C; printf "%s" "$2" > "$1"); sync -f /app/storage; fi; '
                      'test -f "$1"; test "$(cat "$1")" = "$2"',
                      "cianita", marker, plan_id)


def apply_legacy(instance, snapshot, work, key, app_key, schema, receipt, plan_id):
    require(isinstance(plan_id, str) and re.fullmatch(r"[0-9a-f]{64}", plan_id),
            "Aplicação exige identificador exato do dry-run.")
    require(schema["contract_version"] in (4, 5, 6, 7, 8), "Aplicação exige schema de baseline registrado.")
    original = verify_manifest(snapshot, key, app_key, instance.commit, schema)
    expected = expected_point(instance, original, receipt, key, True)
    checkpoint = work / ("legacy-" + plan_id + ".json")
    phase("drain")
    instance.stop_writers()
    with instance.exclusive("migrate"):
        phase("checkpoint")
        if checkpoint.exists() or checkpoint.is_symlink():
            plan = authenticated_file(checkpoint, key, "cianita/legacy-checkpoint/v1")
        else:
            calculated, plan = migration_plan(instance, snapshot, work, key, app_key, schema, original, expected)
            require(hmac.compare_digest(calculated, plan_id), "Plano mudou; executar novo dry-run.")
            require(plan["summary"]["blocked"] == 0, "Candidato ambíguo; aplicação recusada.")
            write_authenticated(checkpoint, key, "cianita/legacy-checkpoint/v1", plan)
        require(proof_sign(key, "cianita/legacy-plan/v1", plan) == plan_id
                and plan["project"] == instance.project
                and plan["snapshot_authentication"] == original["authentication"]
                and plan["expected_logical_sha256"] == expected and plan["summary"]["blocked"] == 0,
                "Checkpoint não corresponde ao ponto autorizado.")
        candidates = plan["candidates"]
        if not candidates:
            instance.exec("test", "!", "-e", "/app/storage/.cianita-migration-incomplete")
            require(instance.state(schema)[1] == expected, "Estado lógico divergente.")
            return {"mode": "apply", "plan_id": plan_id, "migrated": 0}
        # Digest lógico normalizado permite retomada após commit incerto; nada
        # além dos ponteiros/revisões exatos do plano pode ter mudado.
        phase("revalidate")
        current = instance.state(schema, candidates)
        require(current[1] == expected, "Metadados ou autorização mudaram; aplicação recusada.")
        migration_inventory(instance, snapshot, work, original, candidates)
        require(verify_manifest(snapshot, key, app_key, instance.commit, schema) == original,
                "Snapshot mudou após planejamento.")
        instance.assert_quiescent()
        migration_marker(instance, plan_id)
        phase("publish-baselines")
        instance.exec("php", "/app/scripts/migrate_legacy.php",
                      data=canonical({"plan_id": plan_id, "candidates": candidates}), timeout=600)
        phase("validate-migrated")
        require(instance.state(schema, candidates)[1] == expected,
                "Estado lógico após migração diverge do plano.")
        require(migration_inventory(instance, snapshot, work, original, candidates) == len(candidates),
                "Objetos de baseline incompletos.")
        instance.exec("php", "artisan", "notes:reconcile")
        with tempfile.TemporaryDirectory(prefix="legacy-validated-", dir=work) as temp:
            staging = Path(temp)
            snapshot_tree(instance, snapshot, staging)
            instance.contract(staging, instance.state(schema))
        require(verify_manifest(snapshot, key, app_key, instance.commit, schema) == original,
                "Snapshot mudou durante migração.")
        instance.assert_quiescent()
        migration_marker(instance, plan_id, remove=True)
        return {"mode": "apply", "plan_id": plan_id, "migrated": len(candidates)}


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
        phase("target-preflight")
        instance.new_project()
        phase("target-db-redis")
        instance.compose("up", "-d", "--wait", "db", "redis", timeout=180)
        phase("target-lock")
        with instance.exclusive("restore"):
            # Guard persistente já impede abrir HTTP mesmo se o processo cair.
            phase("target-bootstrap")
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
            return restore_proof(manifest, instance, instance.state(schema))


def main():
    os.umask(0o077)
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("action", choices=("capture", "verify", "restore", "plan-legacy", "apply-legacy"))
    parser.add_argument("--project", choices=["cianita"], default="cianita")
    parser.add_argument("--snapshot", type=Path, required=True)
    parser.add_argument("--key-file", type=Path, required=True)
    parser.add_argument("--work-dir", type=Path)
    parser.add_argument("--receipt", type=Path)
    parser.add_argument("--plan-id")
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
        require(args.plan_id is None or args.action == "apply-legacy", "Plano só é aceito em aplicação explícita.")
        if args.receipt is not None:
            require(args.action in ("restore", "plan-legacy", "apply-legacy"), "Comprovante fora de escopo.")
            private_directory(args.receipt.parent)
            require(args.receipt.is_absolute() and args.receipt.resolve() == args.receipt
                    and not args.receipt.is_relative_to(ROOT)
                    and args.receipt != args.key_file and not args.receipt.is_relative_to(args.snapshot),
                    "Caminho de comprovante inseguro.")
            if args.action == "restore":
                require(not args.receipt.exists() and not args.receipt.is_symlink(), "Comprovante de destino já existe.")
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
                if args.receipt is not None:
                    instance.require_external(args.receipt)
                if args.action == "plan-legacy":
                    report = plan_legacy(instance, args.snapshot, args.work_dir, key, app_key, schema, args.receipt)
                    require(report["counts"]["blocked"] == 0,
                            "Há candidatos legados bloqueados; não aplicar alterações.")
                elif args.action == "apply-legacy":
                    report = apply_legacy(instance, args.snapshot, args.work_dir, key, app_key, schema, args.receipt, args.plan_id)
                else:
                    if args.receipt is not None:
                        original = verify_manifest(args.snapshot, key, app_key, commit, schema)
                        require(original.get("source_boot") is not None and original["source_boot"] != boot_identity(),
                                "Comprovante exige restore em boot distinto; destino não criado.")
                    proof = restore(instance, args.snapshot, args.work_dir, key, app_key, schema)
                    if args.receipt is not None:
                        require(proof["source_boot"] is not None and proof["source_boot"] != proof["target_boot"],
                                "Restore concluído, mas independência não demonstrada; comprovante não emitido.")
                        write_authenticated(args.receipt, key, "cianita/legacy-restore/v1", proof)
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
