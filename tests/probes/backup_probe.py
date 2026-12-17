#!/usr/bin/env python3
"""Ensaio de backup/restore do núcleo. Somente runner GitHub descartável."""
import hashlib
import io
import json
import os
from pathlib import Path, PurePosixPath
import secrets
import shutil
import subprocess
import sys
import tarfile
import tempfile
import time

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / "scripts"))
from smoke_http import Session, await_http, provision  # noqa: E402

TABLES = ("users", "password_reset_tokens", "sessions", "cache", "cache_locks",
          "jobs", "job_batches", "failed_jobs", "vaults", "vault_user", "notes",
          "note_revisions", "migrations", "personal_spaces", "knowledge_groups",
          "collective_spaces", "group_memberships", "group_invitations", "group_events", "folders", "acl_grants")
PORTS = {"source": 18080, "target": 18081, "failure": 18082}
PROJECTS = {}
PHASE = "preflight"


def check(condition, label):
    if not condition:
        raise RuntimeError(label)


def run(args, *, data=None, env=None, failure=False, timeout=90):
    result = subprocess.run(args, input=data, env=env, stdout=subprocess.PIPE,
                            stderr=subprocess.PIPE, timeout=timeout, cwd=ROOT)
    if (result.returncode != 0) != failure:
        # Nunca imprimir argv, saída do banco, dump, SQL ou credenciais.
        raise RuntimeError("Comando com exit code inesperado: " + str(result.returncode))
    return result.stdout


def env_for(kind):
    return {**os.environ, "CIANITA_PORT": str(PORTS[kind]),
            "COMPOSE_PROJECT_NAME": PROJECTS[kind]}


def compose(kind, *args, data=None, failure=False, timeout=90):
    return run(["docker", "compose", "-p", PROJECTS[kind], *args],
               env=env_for(kind), data=data, failure=failure, timeout=timeout)


def sql(kind, query):
    return compose(kind, "exec", "-T", "db", "sh", "-c",
                   'exec psql -X -qAt -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"',
                   data=query.encode()).decode().strip()


def pg(kind, executable, flags, data=None, failure=False):
    return compose(kind, "exec", "-T", "db", "sh", "-c",
                   'exec ' + executable + ' ' + flags + ' -U "$POSTGRES_USER" -d "$POSTGRES_DB"',
                   data=data, failure=failure)


def start_db(kind):
    compose(kind, "up", "-d", "--wait", "db", "redis", timeout=120)
    check(sql(kind, "select count(*) from pg_tables where schemaname='public';") == "0",
          "Destino não está vazio")


def app_run(kind, *args, data=None, failure=False, timeout=90):
    return compose(kind, "run", "--rm", "--no-deps", "-T", "app", *args,
                   data=data, failure=failure, timeout=timeout)


def start_app(kind):
    compose(kind, "up", "-d", "--no-deps", "app")
    await_http("http://127.0.0.1:" + str(PORTS[kind]))


def fixture(kind):
    old_env = os.environ.copy()
    try:
        os.environ.update(env_for(kind))
        accounts = [(f"backup-{name}@example.invalid", secrets.token_urlsafe(24))
                    for name in ("owner", "viewer", "revoked")]
        for email, password in accounts:
            provision(email, "Conta sintética", password)
    finally:
        os.environ.clear()
        os.environ.update(old_env)
    base = "http://127.0.0.1:" + str(PORTS[kind])
    owner = Session(base).login(*accounts[0])
    vault = owner.api("POST", "/api/vaults", {"name": "Cofre sintético"}, expected=201)
    vid = int(vault["id"])
    note = owner.api("POST", f"/api/vaults/{vid}/notes",
                     {"title": "Nota", "body": "Primeira revisão"}, expected=201)
    path = f"/api/vaults/{vid}/notes/{note['id']}"
    owner.api("PUT", path, {"title": "Nota", "body": "Segunda revisão", "version": 1})
    archived = owner.api("POST", f"/api/vaults/{vid}/notes",
                         {"title": "Arquivo", "body": "Arquivada"}, expected=201)
    archive_path = f"/api/vaults/{vid}/notes/{archived['id']}"
    folders = f"/api/vaults/{vid}/folders"
    root = owner.api("POST", folders, {"folder_name": "Café", "parent_id": None, "tree_version": 0}, expected=201)
    child = owner.api("POST", folders, {"folder_name": "Arquivo", "parent_id": root["id"], "tree_version": 1}, expected=201)
    owner.api("POST", folders + f"/notes/{archived['id']}/move", {"parent_id": child["id"], "tree_version": 2, "version": 1, "confirm": True})
    owner.api("DELETE", archive_path, {"version": 2})
    owner.api("POST", folders + f"/{child['id']}/actions/archive", {"tree_version": 3, "version": 1})
    legacy_id = "00000000-0000-4000-8000-000000000019"
    sql(kind, f"""
        INSERT INTO vault_user(vault_id,user_id,role)
          SELECT {vid},id,'viewer' FROM users WHERE email IN
          ('backup-viewer@example.invalid','backup-revoked@example.invalid');
        INSERT INTO notes(id,vault_id,title,version,created_at,updated_at)
          VALUES ('{legacy_id}',{vid},'Legado sintético',1,now(),now());
    """)
    # Arquivo legado e blob opaco: não representam tabela de documentos inexistente.
    compose(kind, "exec", "-T", "app", "sh", "-c",
            f"mkdir -p storage/app/private/vaults/{vid}/notes storage/app/private/opaque; "
            f"printf legado > storage/app/private/vaults/{vid}/notes/{legacy_id}.md; "
            "printf original-sintetico > storage/app/private/opaque/original.bin")
    viewer = Session(base).login(*accounts[1])
    revoked = Session(base).login(*accounts[2])
    check(viewer.api("GET", path)["body"] == "Segunda revisão", "Viewer original")
    revoked.api("GET", path)
    sql(kind, f"""DELETE FROM vault_user WHERE vault_id={vid}
         AND user_id=(SELECT id FROM users WHERE email='backup-revoked@example.invalid');""")
    revoked.api("GET", path, expected=403)
    group = owner.api("POST", "/api/groups", {"name": "Grupo sintético"}, expected=201)["id"]
    endpoint = f"/api/groups/{group}"
    owner.api("POST", endpoint + "/actions/invite", {"email": accounts[2][0]})
    invitation = owner.api("GET", endpoint)["invitations"][0]["id"]
    revoked.api("POST", endpoint + "/actions/respond", {"invitation_id": invitation, "decision": "accept"})
    owner.api("POST", endpoint + "/actions/associate", {"vault_id": vid})
    verify_groups(owner, viewer, revoked, path)
    sql(kind, f"""INSERT INTO acl_grants(vault_id,folder_id,user_id,issuer_id,role,created_at,updated_at)
        SELECT {vid},{root['id']},u.id,o.id,'editor',now(),now() FROM users u CROSS JOIN users o
        WHERE u.email='backup-viewer@example.invalid' AND o.email='backup-owner@example.invalid';""")
    return accounts, path, archive_path, f"/api/vaults/{vid}/notes/{legacy_id}", owner


def verify_groups(owner, viewer, member, path):
    groups = owner.api("GET", "/api/groups")
    check(len(groups) == 1 and groups[0]["role"] == "owner", "Titularidade coletiva divergente")
    endpoint = f"/api/groups/{groups[0]['id']}"
    check(len(owner.api("GET", endpoint)["vaults"]) == 1, "Associação coletiva ausente")
    check(member.api("GET", endpoint)["role"] == "member"
          and member.api("GET", endpoint)["vaults"] == [], "Papel de grupo vazou cofre")
    viewer.api("GET", endpoint, expected=404)
    member.api("GET", path, expected=403)
    folders = "/".join(path.split("/")[:4]) + "/folders"
    check([f["path"] for f in owner.api("GET", folders)["folders"]] == ["Café", "Café/Arquivo"], "Árvore restaurada divergente")
    check([f["path"] for f in viewer.api("GET", folders)["folders"]] == ["Café"], "Pasta arquivada exposta")
    member.api("GET", folders, expected=403)


def verify_acl_scope(owner, viewer, path):
    vault = "/".join(path.split("/")[:4])
    folders = owner.api("GET", vault + "/folders")["folders"]
    root = next(f["id"] for f in folders if f["path"] == "Café")
    viewer.api("POST", vault + "/notes", {"title": "Raiz proibida"}, expected=403)
    scoped = viewer.api("POST", vault + "/notes", {"title": "Grant restaurado", "body": "Escopo restaurado", "folder_id": root}, expected=201)
    scoped_path = vault + "/notes/" + scoped["id"]
    check(viewer.api("GET", scoped_path)["body"] == "Escopo restaurado", "Grant de pasta não restaurado")
    viewer.api("DELETE", scoped_path, {"version": 1})


def quiescent(kind):
    # Projetos exclusivos e sem publicação DB/Redis; não é fencing de host de produção.
    compose(kind, "stop", "app")
    active = compose(kind, "ps", "--status", "running", "--services").decode().split()
    check(set(active) == {"db", "redis"}, "Escritores ainda ativos")
    check(sql(kind, """SELECT count(*) FROM pg_stat_activity WHERE datname=current_database()
          AND backend_type='client backend' AND pid<>pg_backend_pid();""") == "0",
          "Conexão concorrente")
    check(sql(kind, "SELECT count(*) FROM jobs;") == "0", "Fila DB não drenada")
    # Redis novo, sem worker; nenhuma fila do namespace Laravel pode permanecer.
    keys = compose(kind, "exec", "-T", "redis", "redis-cli", "--scan", "--pattern", "*queues:*")
    check(not keys.strip(), "Fila Redis não drenada")


def state(kind):
    tables = sql(kind, "SELECT tablename FROM pg_tables WHERE schemaname='public' ORDER BY tablename;").splitlines()
    check(set(tables) == set(TABLES), "Esquema desconhecido")
    # Comparação dos dados de todas as tabelas, incluindo sessões, antes da invalidação.
    digest = hashlib.sha256()
    for table in TABLES:
        content = sql(kind, f"SELECT COALESCE(json_agg(t ORDER BY row_to_json(t)::text),'[]'::json) FROM {table} t;")
        digest.update(table.encode() + b"\0" + content.encode() + b"\0")
    seq = sql(kind, """SELECT COALESCE(json_agg(s ORDER BY sequencename),'[]'::json)
       FROM (SELECT sequencename,last_value FROM pg_sequences WHERE schemaname='public') s;""")
    digest.update(seq.encode())
    core = json.loads(sql(kind, """SELECT json_build_object(
        'migrations',(SELECT json_agg(migration ORDER BY migration) FROM migrations),
        'users',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json) FROM (SELECT id,is_active,is_instance_admin,credential_epoch FROM users) t),
        'spaces',(SELECT COALESCE(json_agg(t ORDER BY user_id),'[]'::json) FROM personal_spaces t),
        'groups',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json) FROM (SELECT id,archived_at IS NOT NULL AS archived FROM knowledge_groups) t),
        'collective_spaces',(SELECT COALESCE(json_agg(t ORDER BY group_id),'[]'::json) FROM collective_spaces t),
        'group_memberships',(SELECT COALESCE(json_agg(t ORDER BY group_id,user_id),'[]'::json) FROM (SELECT group_id,user_id,role,membership_active FROM group_memberships) t),
        'group_invitations',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json) FROM (SELECT id,group_id,recipient_id,sender_id,state,resolved_at IS NOT NULL AS resolved FROM group_invitations) t),
        'group_events',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json) FROM (SELECT id,group_id,actor_id,target_id,invitation_id,action FROM group_events) t),
        'acl_grants',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json) FROM (SELECT id,vault_id,folder_id,user_id,group_id,issuer_id,delegated_from_id,role,allow_import,allow_export,allow_share,revoked_at IS NOT NULL AS revoked FROM acl_grants) t),
        'folders',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json) FROM (SELECT id,vault_id,parent_id,name,name_key,version,archived_at IS NOT NULL AS archived FROM folders) t),
        'vaults',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json) FROM (SELECT id,owner_id,collective_space_id,tree_version FROM vaults) t),
        'members',(SELECT COALESCE(json_agg(t ORDER BY vault_id,user_id),'[]'::json)
          FROM (SELECT vault_id,user_id,role FROM vault_user) t),
        'notes',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json)
          FROM (SELECT id,vault_id,folder_id,version,revision_id,deleted_at IS NOT NULL AS archived FROM notes) t),
        'revisions',(SELECT COALESCE(json_agg(t ORDER BY id),'[]'::json)
          FROM (SELECT id,note_id,vault_id,version,base_version,operation,status,sha256,actor_id,authorization_epoch,request_id,abort_reason FROM note_revisions) t));"""))
    return core, digest.hexdigest()


def read_tree(kind, target):
    target.mkdir(mode=0o700)
    data = app_run(kind, "tar", "-C", "/app/storage/app", "-cf", "-", "private")
    check(len(data) <= 32 * 1024 * 1024, "Limite de fixture")
    seen = set()
    with tarfile.open(fileobj=io.BytesIO(data), mode="r:") as archive:
        for member in archive:
            raw = member.name
            path = PurePosixPath(raw)
            check(raw not in seen and not path.is_absolute() and raw == str(path)
                  and path.parts[0] == "private" and ".." not in path.parts
                  and (member.isdir() or member.isreg()), "Entrada de storage insegura")
            seen.add(raw)
            dest = target.joinpath(*path.parts)
            if member.isdir():
                dest.mkdir(mode=0o700, parents=True, exist_ok=True)
            else:
                dest.parent.mkdir(mode=0o700, parents=True, exist_ok=True)
                with dest.open("xb") as out:
                    shutil.copyfileobj(archive.extractfile(member), out)
                    out.flush()
                    os.fsync(out.fileno())
    check((target / "private").is_dir(), "Storage ausente")


def inventory(root):
    entries = []
    for path in sorted(root.rglob("*")):
        check(not path.is_symlink(), "Link não permitido")
        if path.is_dir():
            continue
        relative = path.relative_to(root).as_posix()
        if relative == "manifest.json":
            continue
        check(path.is_file() and path.stat().st_nlink == 1, "Objeto não regular")
        body = path.read_bytes()
        entries.append({"path": relative, "size": len(body), "sha256": hashlib.sha256(body).hexdigest()})
    return entries


def contract(root, core, logical, manifest=None, failure=False):
    args = {"commit": run(["git", "rev-parse", "HEAD"]).decode().strip(),
            "postgres": 17, "entries": inventory(root), "core": core, "logical_sha256": logical}
    if manifest is not None:
        args["manifest"] = manifest
    result = run(["php", str(ROOT / "tests/probes/backup_contract.php")],
                 data=json.dumps(args).encode(), failure=failure)
    return json.loads(result) if manifest is None and not failure else result


def tree_tar(root):
    out = io.BytesIO()
    with tarfile.open(fileobj=out, mode="w") as archive:
        archive.add(root / "private", arcname="private")
    return out.getvalue()


def fsync_dir(path):
    fd = os.open(path, os.O_RDONLY | os.O_DIRECTORY)
    try:
        os.fsync(fd)
    finally:
        os.close(fd)


def save(path, content):
    with path.open("xb") as out:
        out.write(content)
        out.flush()
        os.fsync(out.fileno())


def main():
    raise SystemExit("BLOQUEADO: este ensaio exige projetos paralelos. Não executar na stack permanente.")


def historical_multistack_probe():
    global PHASE
    check(os.environ.get("CI") == "true" and os.environ.get("GITHUB_ACTIONS") == "true"
          and os.environ.get("CIANITA_BACKUP_LAB") == "1", "Somente CI descartável")
    os.umask(0o077)
    suffix = secrets.token_hex(5)
    PROJECTS.update({kind: f"cianita-bkp-{kind}-{suffix}" for kind in PORTS})
    check((ROOT / ".env").stat().st_mode & 0o077 == 0, "Configuração não protegida")
    start = time.monotonic()
    with tempfile.TemporaryDirectory(prefix="cianita-backup-") as tmp:
        root = Path(tmp)
        try:
            PHASE = "fixture-db-redis"
            start_db("source")
            PHASE = "fixture-migrations"
            app_run("source", "php", "artisan", "migrate", "--force")
            PHASE = "fixture-http"
            start_app("source")
            accounts, path, archive_path, legacy, old_session = fixture("source")
            PHASE = "capture"
            quiescent("source")
            point = time.monotonic()
            core, logical = state("source")
            partial = root / "snapshot.partial"
            read_tree("source", partial)
            dump = pg("source", "pg_dump", "-Fc --no-owner --no-privileges")
            save(partial / "database.dump", dump)
            compose(
                "source", "exec", "-T", "db", "pg_restore", "--list", data=dump)
            check(state("source") == (core, logical), "Ponto lógico mudou")
            check(core["revisions"] and core["members"], "Fixture incompleta")
            manifest = contract(partial, core, logical)
            check(manifest["types"] == {"dump": 1, "legacy": 1, "revision": 3, "opaque": 1},
                  "Tipos de inventário inesperados")
            save(partial / "manifest.json", json.dumps(manifest).encode())
            contract(partial, core, logical, manifest)
            # Sem publicação de pasta incompleta; fsync dos diretórios locais.
            for folder in sorted((p for p in partial.rglob("*") if p.is_dir()), reverse=True):
                fsync_dir(folder)
            fsync_dir(partial)
            snapshot = root / "snapshot"
            partial.rename(snapshot)
            fsync_dir(root)
            print(f"Captura pareada: OK; segundos observados={time.monotonic()-point:.3f}", flush=True)

            PHASE = "negative"
            damaged = root / "damaged"
            shutil.copytree(snapshot, damaged)
            (damaged / "database.dump").unlink()
            contract(damaged, core, logical, manifest, failure=True)
            shutil.copyfile(snapshot / "database.dump", damaged / "database.dump")
            original = damaged / "private/opaque/original.bin"
            original.write_bytes(b"corrompido")
            contract(damaged, core, logical, manifest, failure=True)
            compose("source", "exec", "-T", "db", "pg_restore", "--list",
                    data=b"dump invalido", failure=True)
            contract(snapshot, core, logical, manifest)
            start_db("failure")
            sql("failure", "CREATE TABLE users (id bigint PRIMARY KEY);")
            pg("failure", "pg_restore", "--single-transaction --exit-on-error --no-owner --no-privileges",
               dump, failure=True)
            check(sql("failure", "SELECT tablename FROM pg_tables WHERE schemaname='public';") == "users",
                  "Restore parcial não revertido")
            print("Dump ausente/inválido, objeto corrompido e restore transacional falho: OK", flush=True)

            PHASE = "restore"
            restore_start = time.monotonic()
            # Origem continua parada; destino tem volumes e Redis distintos.
            start_db("target")
            contract(snapshot, core, logical, manifest)
            pg("target", "pg_restore", "--single-transaction --exit-on-error --no-owner --no-privileges", dump)
            app_run("target", "tar", "-C", "/app/storage/app", "-xf", "-", data=tree_tar(snapshot))
            restored = root / "restored"
            read_tree("target", restored)
            shutil.copyfile(snapshot / "database.dump", restored / "database.dump")
            target_core, target_hash = state("target")
            contract(restored, target_core, target_hash, manifest)
            check((target_core, target_hash) == (core, logical), "DB restaurado divergente")
            app_run("target", "php", "artisan", "notes:reconcile")
            app_run("target", "php", "artisan", "cianita:ready")
            # Falha real de migration Laravel/PG em cópia restaurada, sem tráfego.
            PHASE = "migration"
            fixture_path = ROOT / "tests/probes/fixtures/2099_01_01_000000_fail_backup_lab.php"
            compose("target", "run", "--rm", "--no-deps", "-T", "-v",
                    str(fixture_path) + ":/tmp/2099_01_01_000000_fail_backup_lab.php:ro",
                    "app", "php", "artisan", "migrate", "--realpath",
                    "--path=/tmp/2099_01_01_000000_fail_backup_lab.php", "--force", failure=True)
            check(state("target") == (core, logical), "Migration falha alterou dados")
            check(sql("target", """SELECT count(*) FROM information_schema.columns
                   WHERE table_name='notes' AND column_name='backup_lab_failure';""") == "0",
                  "DDL não revertido")
            app_run("target", "php", "artisan", "migrate", "--force")
            check(state("target") == (core, logical), "Migration sem pendências alterou dados")
            print("Migration Laravel/PG falha com rollback DDL e dados intactos: OK", flush=True)

            PHASE = "http"
            # Restaurar sessões antigas reabriria acessos; invalidar somente no destino sintético.
            sql("target", "DELETE FROM sessions; DELETE FROM cache; DELETE FROM cache_locks;")
            start_app("target")
            base = "http://127.0.0.1:" + str(PORTS["target"])
            replay = old_session.replay()
            replay.base = base
            replay.api("GET", "/api/vaults", expected=401)
            owner, viewer, revoked = [Session(base).login(*account) for account in accounts]
            check(owner.api("GET", path)["body"] == "Segunda revisão", "Conteúdo atual")
            check(owner.api("GET", legacy)["body"] == "legado", "Conteúdo legado")
            owner.api("GET", archive_path, expected=404)
            check(viewer.api("GET", path)["body"] == "Segunda revisão", "ACL viewer")
            viewer.api("PUT", path, {"title": "Não", "body": "Não", "version": 2}, expected=403)
            revoked.api("GET", path, expected=403)
            verify_groups(owner, viewer, revoked, path)
            verify_acl_scope(owner, viewer, path)
            owner.api("PUT", path, {"title": "Após restore", "body": "Terceira", "version": 2})
            check(owner.api("GET", path)["body"] == "Terceira", "Escrita após restore")
            # Mudança de papel confirmada no banco, mantendo a sessão HTTP original.
            # Não é endpoint de gestão de membros (ainda inexistente).
            vid = int(path.split("/")[3])
            own_vault = viewer.api("POST", "/api/vaults", {"name": "Outro cofre sintético"}, expected=201)
            foreign_path = f"/api/vaults/{own_vault['id']}/notes/{path.rsplit('/', 1)[-1]}"
            viewer.api("GET", foreign_path, expected=404)
            viewer.api("PUT", foreign_path, {"title": "Não", "body": "Não", "version": 3}, expected=404)
            sql("target", f"""UPDATE vault_user SET role='editor' WHERE vault_id={vid}
                AND user_id=(SELECT id FROM users WHERE email='backup-viewer@example.invalid');""")
            viewer.api("PUT", path, {"title": "Editor", "body": "Quarta", "version": 3})
            check(owner.api("GET", path)["body"] == "Quarta", "Edição autorizada")
            sql("target", f"""UPDATE vault_user SET role='viewer' WHERE vault_id={vid}
                AND user_id=(SELECT id FROM users WHERE email='backup-viewer@example.invalid');""")
            viewer.api("PUT", path, {"title": "Não", "body": "Não", "version": 4}, expected=403)
            viewer.api("DELETE", path, {"version": 4}, expected=403)
            viewer.api("POST", archive_path + "/restore", {"version": 2}, expected=403)
            check(viewer.api("GET", path)["body"] == "Quarta", "Leitura após downgrade")
            sql("target", f"""DELETE FROM vault_user WHERE vault_id={vid}
                AND user_id=(SELECT id FROM users WHERE email='backup-viewer@example.invalid');""")
            # Revogar a origem direta preserva a concessão independente.
            viewer.api("GET", path, expected=404)
            viewer.api("PUT", path, {"title": "Não", "body": "Não", "version": 4}, expected=404)
            check(any(v["id"] == vid and v["access_origin"] == "subtree" for v in viewer.api("GET", "/api/vaults")), "Origem parcial divergente")
            sql("target", f"""UPDATE acl_grants SET revoked_at=now(),updated_at=now() WHERE vault_id={vid}
                AND user_id=(SELECT id FROM users WHERE email='backup-viewer@example.invalid');""")
            viewer.api("GET", path, expected=403)
            viewer.api("PUT", path, {"title": "Não", "body": "Não", "version": 4}, expected=403)
            check(owner.api("GET", path)["body"] == "Quarta", "Integridade após revogação")
            print("Papéis reais após restore, UUID cruzado, downgrade e revogação HTTP: OK", flush=True)
            contract(snapshot, core, logical, manifest)
            print(f"Restore, hashes, ACL/revogação, login e escrita: OK; segundos observados={time.monotonic()-restore_start:.3f}", flush=True)
            print(f"Ensaio completo: OK; segundos observados={time.monotonic()-start:.3f}", flush=True)
        finally:
            for kind in reversed(tuple(PROJECTS)):
                # Nunca remover volumes; runner descartável é a fronteira do ensaio.
                compose(kind, "down", timeout=90)


if __name__ == "__main__":
    try:
        main()
    except Exception:
        print("Ensaio de backup falhou na fase: " + PHASE, file=sys.stderr)
        sys.exit(1)
