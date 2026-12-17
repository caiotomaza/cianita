#!/usr/bin/env python3
"""Ensaio real do CLI operacional em runners independentes; somente dados sintéticos."""
import hashlib
import http.cookiejar
import io
import json
import os
from pathlib import Path
import resource
import secrets
import shutil
import signal
import subprocess
import sys
import tarfile
import tempfile
import time
from unittest.mock import patch
import zipfile

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / "scripts"))
sys.path.insert(0, str(ROOT / "tests/probes"))
import backup as op
from backup_format import BackupError, inventory, save, sign, verify_manifest
from backup_schema import migration_digest, select_schema
from bootstrap import read_key
import backup_probe as lab
from smoke_http import Session

SOURCE = "cianita-backup-source"
TARGET = "cianita-restore-target"
PARTIAL = "cianita-restore-partial"
BAD_DUMP = "cianita-restore-invalid-dump"
PHASE = "preflight"


def check(condition, label):
    if not condition:
        raise RuntimeError(label)


def run(*args, data=None, timeout=300, expect=0, limit=False):
    def restrict_file_size():
        signal.signal(signal.SIGXFSZ, signal.SIG_IGN)
        resource.setrlimit(resource.RLIMIT_FSIZE, (1024, 1024))
    result = subprocess.run(args, cwd=ROOT, input=data, capture_output=True,
                            timeout=timeout, preexec_fn=restrict_file_size if limit else None)
    check(result.returncode == expect, f"Exit inesperado no ensaio ({result.returncode}).")
    return result.stdout, result.stderr


def cli(action, project, snapshot, key, work=None, failure=False, limit=False, receipt=None, plan_id=None):
    args = [sys.executable, "scripts/backup.py", action, "--project", project,
            "--snapshot", str(snapshot), "--key-file", str(key), "--exclusive-lab"]
    if work is not None:
        args += ["--work-dir", str(work)]
    if receipt is not None:
        args += ["--receipt", str(receipt)]
    if plan_id is not None:
        args += ["--plan-id", plan_id]
    def restrict():
        signal.signal(signal.SIGXFSZ, signal.SIG_IGN)
        resource.setrlimit(resource.RLIMIT_FSIZE, (1024, 1024))
    process = subprocess.run(args, cwd=ROOT, capture_output=True, timeout=600,
                             preexec_fn=restrict if limit else None)
    result = json.loads(process.stderr if process.returncode else process.stdout)
    print(json.dumps({k: result[k] for k in ("id", "utc", "commit", "action", "result", "seconds")}
                     | ({"phase": result["phase"], "message": result["message"]} if result["result"] == "blocked" else {})),
          flush=True)
    check(process.returncode == int(failure) and result["result"] == ("blocked" if failure else "ok"),
          "Estado CLI inesperado.")
    return result


def transfer_dir():
    folder = Path(os.environ["RUNNER_TEMP"]) / "cianita-backup-transfer"
    folder.mkdir(mode=0o700, exist_ok=True)
    return folder


def artifact_name(kind):
    return "backup-" + kind + "-" + os.environ["GITHUB_RUN_ID"] + "-" + os.environ["GITHUB_RUN_ATTEMPT"]


def producer_failed(kind, jobs):
    """Somente a tentativa atual; um produtor terminado sem sucesso não publicará o artefato."""
    producer = {
        "recipient": "backup-restore",
        "encrypted": "backup-capture",
        "post-recipient": "legacy-post-restore",
        "post-migration": "backup-restore",
    }[kind]
    matches = [job for job in jobs if job.get("name") == producer]
    check(len(matches) <= 1, "Produtor ambíguo na tentativa atual.")
    return bool(matches and matches[0].get("status") == "completed"
                and matches[0].get("conclusion") not in (None, "success"))


def wait_artifact(kind, expected_files, destination):
    """Artefato imutável do mesmo run; conferir digest do ZIP antes de extrair."""
    base = "/repos/" + os.environ["GITHUB_REPOSITORY"] + "/actions"
    endpoint = base + "/runs/" + os.environ["GITHUB_RUN_ID"] + "/artifacts?per_page=100"
    jobs_endpoint = (base + "/runs/" + os.environ["GITHUB_RUN_ID"] + "/attempts/"
                     + os.environ["GITHUB_RUN_ATTEMPT"] + "/jobs?per_page=100")
    deadline = time.monotonic() + 1800
    while time.monotonic() < deadline:
        try:
            raw, _ = run("gh", "api", endpoint, timeout=30)
        except (RuntimeError, subprocess.SubprocessError):
            time.sleep(5)
            continue
        matches = [a for a in json.loads(raw)["artifacts"] if a["name"] == artifact_name(kind)
                   and not a["expired"]]
        check(len(matches) <= 1, "Artefato ambíguo.")
        if matches:
            artifact = matches[0]
            try:
                zip_data, _ = run("gh", "api", base + "/artifacts/" + str(artifact["id"]) + "/zip", timeout=120)
            except (RuntimeError, subprocess.SubprocessError):
                time.sleep(5)
                continue
            check(artifact.get("digest") == "sha256:" + hashlib.sha256(zip_data).hexdigest(),
                  "Digest do artefato não confere.")
            with zipfile.ZipFile(io.BytesIO(zip_data)) as archive:
                check(sorted(archive.namelist()) == sorted(expected_files), "Transferência inesperada.")
                for name in expected_files:
                    save(destination / name, archive.read(name))
            print("Transferência autenticada no run e digest verificado: " + kind, flush=True)
            return
        # Consultar a tentativa exata somente se o artefato ainda não existe.
        # Se a API estiver indisponível, preservar o timeout e a validação normal.
        try:
            raw_jobs, _ = run("gh", "api", jobs_endpoint, timeout=30)
        except (RuntimeError, subprocess.SubprocessError):
            pass
        else:
            check(not producer_failed(kind, json.loads(raw_jobs)["jobs"]),
                  "Produtor do artefato terminou sem sucesso nesta tentativa: " + kind)
        time.sleep(5)
    raise RuntimeError("Timeout do intercâmbio entre runners.")


def boot_id():
    return Path("/proc/sys/kernel/random/boot_id").read_text().strip()


def key_setup():
    directory = transfer_dir()
    run("openssl", "req", "-x509", "-newkey", "rsa:3072", "-nodes",
        "-subj", "/CN=cianita-backup-ci", "-days", "1",
        "-keyout", str(directory / "recipient.key"), "-out", str(directory / "recipient.pem"))
    (directory / "recipient.key").chmod(0o600)


def cms_encrypt(source, dest, cert):
    run("openssl", "cms", "-encrypt", "-binary", "-aes-256-gcm", "-in", str(source),
        "-out", str(dest), "-outform", "DER", str(cert))


def cms_decrypt(source, dest, cert, key):
    run("openssl", "cms", "-decrypt", "-binary", "-inform", "DER", "-in", str(source),
        "-out", str(dest), "-recip", str(cert), "-inkey", str(key))


def pack(folder, name, output):
    with tarfile.open(output, "w") as tar:
        tar.add(folder, arcname=name, recursive=True)


def unpack(archive, root, name):
    with tarfile.open(archive, "r:") as tar:
        seen = set()
        for item in tar:
            path = Path(item.name)
            check(not path.is_absolute() and path.parts and path.parts[0] == name
                  and ".." not in path.parts and item.name not in seen
                  and (item.isdir() or item.isreg()), "Arquivo transferido inseguro.")
            seen.add(item.name)
            target = root / path
            if item.isdir():
                target.mkdir(mode=0o700, parents=True, exist_ok=True)
            else:
                target.parent.mkdir(mode=0o700, parents=True, exist_ok=True)
                with tar.extractfile(item) as src, target.open("xb") as dst:
                    shutil.copyfileobj(src, dst)
        check((root / name).is_dir(), "Pacote transferido ausente.")


def original_state():
    # Origem parada: comparar todos os metadados e bytes da árvore sintética.
    core, logical = lab.state("source")
    tree = lab.app_run("source", "tar", "-C", "/app/storage/app", "-cf", "-", "private")
    return core, logical, hashlib.sha256(tree).hexdigest()


def capture_job():
    global PHASE
    lab.PROJECTS["source"] = SOURCE
    lab.PORTS["source"] = 18080
    transfer = transfer_dir()
    with tempfile.TemporaryDirectory(prefix="cianita-source-") as temporary:
        root = Path(temporary)
        snapshots = root / "snapshots"
        snapshots.mkdir()
        context = root / "context"
        context.mkdir()
        key_path = context / "backup.key"
        key = secrets.token_bytes(32)
        save(key_path, key)
        commit = op.git_commit()
        app_key = read_key(ROOT / ".env")
        schema = select_schema(migration_digest(ROOT / "database/migrations"))
        PHASE = "fixture-db-redis"
        lab.start_db("source")
        PHASE = "fixture-migrations"
        lab.app_run("source", "php", "artisan", "migrate", "--force")
        PHASE = "fixture-http-start"
        lab.start_app("source")
        PHASE = "fixture-http-accounts-notes"
        accounts, path, archived, legacy, owner = lab.fixture("source")
        PHASE = "fixture-identity"
        # Fixture de identidade sem senha utilizável; não pertence a cofre.
        lab.sql("source", "INSERT INTO users(name,email,password,is_active,is_instance_admin,credential_epoch) VALUES ('Fixture desativada','backup-disabled@example.invalid','not-a-password-hash',false,false,7);")
        lab.sql("source", "UPDATE users SET is_instance_admin=true WHERE email='backup-revoked@example.invalid';")
        check(lab.sql("source", "SELECT count(*) FROM users u JOIN personal_spaces s ON s.user_id=u.id WHERE NOT u.is_active AND u.credential_epoch=7;") == "1", "Fixture de identidade incompleta.")
        PHASE = "fixture-lock"
        # O lock do servidor deve sobreviver ao exec do FrankenPHP.
        lab.compose("source", "run", "--rm", "--no-deps", "-T", "--entrypoint",
                    "/usr/local/bin/cianita-backup-guard", "app", "capture", failure=True, timeout=20)
        print("Lock exclusivo recusado com servidor HTTP ativo.", flush=True)
        lab.compose("source", "stop", "app")
        PHASE = "fixture-inventory"
        before = original_state()
        instance = op.Instance(SOURCE, commit, app_key)
        PHASE = "concurrency"
        with instance.exclusive("capture"):
            lab.app_run("source", "php", "-r", 'file_put_contents("/app/storage/app/private/forbidden", "x");',
                        failure=True, timeout=20)
            lab.compose("source", "--profile", "workers", "run", "--rm", "--no-deps",
                        "-T", "worker", "php", "artisan", "queue:work", "--once", failure=True, timeout=20)
        check(original_state() == before, "Concorrência alterou origem.")
        print("Escritores CLI/worker recusados pelo lock exclusivo.", flush=True)
        PHASE = "negative-source"
        # Dump falha de verdade no PostgreSQL; injeção somente no ensaio.
        original_pg = op.Instance.pg
        def failed_dump(self, executable, flags, **kwargs):
            if executable == "pg_dump" and "-Fc" in flags:
                return original_pg(self, executable, "--cianita-invalid-option", **kwargs)
            return original_pg(self, executable, flags, **kwargs)
        with patch.object(op.Instance, "pg", failed_dump):
            try:
                op.capture(instance, snapshots / "failed-dump", key, app_key, schema)
            except BackupError:
                pass
            else:
                raise RuntimeError("Falha de dump não bloqueou captura.")
        check(not (snapshots / "failed-dump").exists() and original_state() == before,
              "Falha de dump alterou origem ou publicou snapshot.")
        cli("capture", SOURCE, snapshots / "limited", key_path, failure=True, limit=True)
        check(not (snapshots / "limited").exists() and original_state() == before,
              "Limite de arquivo alterou origem ou publicou snapshot.")
        lab.app_run("source", "ln", "-s", "/etc/passwd", "/app/storage/app/private/unsafe-link")
        cli("capture", SOURCE, snapshots / "unsafe", key_path, failure=True)
        lab.app_run("source", "test", "-L", "/app/storage/app/private/unsafe-link")
        lab.app_run("source", "unlink", "/app/storage/app/private/unsafe-link")
        # Rejeição de expansão desconhecida do esquema, não aprender estado da origem.
        lab.sql("source", "CREATE TABLE backup_lab_unknown (id bigint);")
        cli("capture", SOURCE, snapshots / "unknown-schema", key_path, failure=True)
        lab.sql("source", "DROP TABLE backup_lab_unknown;")
        revision = lab.sql("source", "SELECT id FROM note_revisions ORDER BY id LIMIT 1;")
        lab.sql("source", f"UPDATE note_revisions SET status='prepared' WHERE id='{revision}';")
        cli("capture", SOURCE, snapshots / "prepared", key_path, failure=True)
        lab.sql("source", f"UPDATE note_revisions SET status='committed' WHERE id='{revision}';")
        check(not any((snapshots / p).exists() for p in ("unsafe", "unknown-schema", "prepared")),
              "Snapshot inelegível publicado.")
        # A remoção da fixture symlink altera mtime do diretório; não comparar tar bruto aqui.
        check(lab.state("source") == before[:2], "Falhas alteraram metadados originais.")
        # Estado terminal preservado, sem ponteiro publicado e sem arquivo obrigatório.
        lab.sql("source", """INSERT INTO notes(id,vault_id,title,version,created_at,updated_at)
            SELECT '00000000-0000-4000-8000-000000000031',id,'Criacao abortada',0,now(),now() FROM vaults LIMIT 1;
            INSERT INTO note_revisions(id,note_id,vault_id,operation,base_version,version,title,sha256,status,abort_reason,created_at,updated_at)
            SELECT '00000000-0000-4000-8000-000000000032',id,vault_id,'create',0,1,'Criacao abortada',repeat('a',64),'aborted','unknown_actor',now(),now()
            FROM notes WHERE id='00000000-0000-4000-8000-000000000031';""")
        archived_legacy_id = "00000000-0000-4000-8000-000000000041"
        vault_id = int(legacy.split("/")[3])
        legacy_id = legacy.rsplit("/", 1)[1]
        lab.sql("source", f"""UPDATE notes SET version=17 WHERE id='{legacy_id}';
            INSERT INTO notes(id,vault_id,title,version,created_at,updated_at,deleted_at)
            VALUES ('{archived_legacy_id}',{vault_id},'Legado arquivado',2147483646,now(),now(),now());""")
        lab.app_run("source", "sh", "-c",
                    f"printf '# Ação\\r\\ncafé 🧪\\r\\n' > /app/storage/app/private/vaults/{vault_id}/notes/{archived_legacy_id}.md")
        before = original_state()
        PHASE = "capture"
        snapshot = snapshots / "snapshot"
        capture_result = cli("capture", SOURCE, snapshot, key_path)
        check(original_state() == before, "Captura alterou dados originais.")
        cli("verify", SOURCE, snapshot, key_path)
        manifest_bytes = (snapshot / "manifest.json").read_bytes()
        plan = cli("plan-legacy", SOURCE, snapshot, key_path, root)["legacy_plan"]
        check(plan["mode"] == "dry_run" and plan["apply_available"] is False
              and plan["counts"] == {"active_candidates": 1, "archived_candidates": 1,
                                     "already_versioned": 2, "version_zero_excluded": 1, "blocked": 0},
              "Inventário de legado divergente.")
        repeated = cli("plan-legacy", SOURCE, snapshot, key_path, root)["legacy_plan"]
        check(plan == repeated and original_state() == before
              and (snapshot / "manifest.json").read_bytes() == manifest_bytes,
              "Dry-run ou reexecução alterou origem/snapshot.")
        print("Dry-run autenticado de legado e reexecução sem mutação: OK.", flush=True)
        cli("capture", SOURCE, snapshot, key_path, failure=True)
        check((snapshot / "manifest.json").read_bytes() == manifest_bytes, "Reexecução sobrescreveu snapshot.")
        manifest = verify_manifest(snapshot, key, app_key, commit, schema)
        print("Captura, autenticação e reexecução: OK; arquivos=" +
              str(len(manifest["contract"]["inventory"]["entries"])), flush=True)
        # Replays antigos devem ser invalidados. Material somente sintético, em pacote separado cifrado.
        cookies = []
        for cookie in owner.cookies:
            fields = dict(vars(cookie))
            fields["rest"] = fields.pop("_rest")
            cookies.append(fields)
        fixture = {"boot": boot_id(), "runner": os.environ["RUNNER_NAME"], "commit": commit,
                   "accounts": accounts, "path": path, "archived": archived, "legacy": legacy,
                   "legacy_archived_id": archived_legacy_id,
                   "cookies": cookies, "token": owner.token, "capture_seconds": capture_result["seconds"]}
        save(context / "fixture.json", json.dumps(fixture).encode())
        save(context / "env", (ROOT / ".env").read_bytes())
        # Uma escrita posterior deliberadamente não pertence ao ponto capturado.
        lab.start_app("source")
        owner.api("PUT", path, {"title": "Após ponto", "body": "Posterior", "version": 2})
        check(owner.api("GET", path)["body"] == "Posterior", "Fixture posterior ausente.")
        lab.compose("source", "stop", "app")
        later = original_state()
        cli("plan-legacy", SOURCE, snapshot, key_path, root, failure=True)
        check(original_state() == later, "Dry-run com snapshot desatualizado alterou a origem.")
        PHASE = "transfer"
        wait_artifact("recipient", ["recipient.pem"], transfer)
        pack(snapshot, "snapshot", root / "snapshot.tar")
        pack(context, "context", root / "fixture.tar")
        cms_encrypt(root / "snapshot.tar", transfer / "snapshot.cms", transfer / "recipient.pem")
        cms_encrypt(root / "fixture.tar", transfer / "fixture.cms", transfer / "recipient.pem")
        print("Pacotes sintéticos cifrados AES-256-GCM; configuração separada do snapshot.", flush=True)


def restore_job():
    global PHASE
    transfer = transfer_dir()
    lab.PROJECTS.update(target=TARGET, partial=PARTIAL, invalid=BAD_DUMP)
    lab.PORTS.update(target=18081, partial=18082, invalid=18083)
    PHASE = "transfer"
    with tempfile.TemporaryDirectory(prefix="cianita-target-") as temporary:
        root = Path(temporary)
        wait_artifact("encrypted", ["fixture.cms", "snapshot.cms"], transfer)
        for name in ("fixture", "snapshot"):
            cms_decrypt(transfer / (name + ".cms"), root / (name + ".tar"),
                        transfer / "recipient.pem", transfer / "recipient.key")
        unpack(root / "fixture.tar", root, "context")
        snapshots = root / "snapshots"
        snapshots.mkdir()
        unpack(root / "snapshot.tar", snapshots, "snapshot")
        context = root / "context"
        snapshot = snapshots / "snapshot"
        key_path = context / "backup.key"
        key = key_path.read_bytes()
        fixture = json.loads((context / "fixture.json").read_text())
        commit = op.git_commit()
        check(fixture["commit"] == commit and fixture["boot"] != boot_id()
              and fixture["runner"] and os.environ["RUNNER_NAME"], "Independência não demonstrada.")
        print("Runner/boot independentes confirmados.", flush=True)
        save(ROOT / ".env", (context / "env").read_bytes())
        app_key = read_key(ROOT / ".env")
        schema = select_schema(migration_digest(ROOT / "database/migrations"))
        PHASE = "build"
        run("docker", "compose", "build", "--build-arg", "CIANITA_SOURCE_SHA=" + commit, "app", timeout=900)
        PHASE = "negative-target"
        cli("verify", TARGET, snapshot, key_path)
        cli("restore", TARGET, snapshot, key_path, snapshot / "private", failure=True)
        cli("verify", TARGET, snapshot, key_path)
        op.Instance(TARGET, commit, app_key).new_project()
        env_original = (ROOT / ".env").read_bytes()
        # Chave diferente, somente na configuração sintética deste runner.
        (ROOT / ".env").write_bytes(env_original.replace(app_key.encode(), b"x" * 32))
        cli("restore", TARGET, snapshot, key_path, root, failure=True)
        (ROOT / ".env").write_bytes(env_original)
        op.Instance(TARGET, commit, app_key).new_project()
        damaged = snapshots / "damaged"
        shutil.copytree(snapshot, damaged)
        (damaged / "database.dump").write_bytes(b"corrompido")
        cli("restore", TARGET, damaged, key_path, root, failure=True)
        op.Instance(TARGET, commit, app_key).new_project()
        # Alteração de assinatura com bytes válidos.
        signature = snapshots / "signature"
        shutil.copytree(snapshot, signature)
        altered = json.loads((signature / "manifest.json").read_text())
        altered["authentication"] = "0" * 64
        (signature / "manifest.json").write_text(json.dumps(altered))
        cli("restore", TARGET, signature, key_path, root, failure=True)
        op.Instance(TARGET, commit, app_key).new_project()
        # Dump inválido mas autenticado com chave sintética, para chegar a pg_restore real.
        manifest = json.loads((damaged / "manifest.json").read_text())
        manifest["contract"]["inventory"]["entries"] = inventory(damaged)[0]
        manifest.pop("authentication")
        manifest["authentication"] = sign(key, manifest)
        (damaged / "manifest.json").write_text(json.dumps(manifest))
        result = cli("restore", BAD_DUMP, damaged, key_path, root, failure=True)
        check(result["phase"] == "restore-db", "Dump inválido não chegou ao restaurador.")
        lab.app_run("invalid", "php", "artisan", "cianita:ready", failure=True)
        # Falha real de tar após commit do pg_restore, marcador deve sobreviver.
        instance = op.Instance(PARTIAL, commit, app_key)
        original_exec = op.Instance.exec
        def fail_tar(self, *args, **kwargs):
            if args[:1] == ("tar",) and "-xf" in args:
                return original_exec(self, *args, data=b"invalid-tar")
            return original_exec(self, *args, **kwargs)
        with patch.object(op.Instance, "exec", fail_tar):
            try:
                op.restore(instance, snapshot, root, key, app_key, schema)
            except BackupError:
                pass
            else:
                raise RuntimeError("Falha de storage não bloqueou restore.")
        check(lab.sql("partial", "SELECT count(*) FROM notes;") != "0", "Falha não ocorreu após restore DB.")
        lab.app_run("partial", "php", "artisan", "cianita:ready", failure=True)
        cli("restore", PARTIAL, snapshot, key_path, root, failure=True)
        print("APP_KEY incorreta, checksum, assinatura, dump inválido e restore parcial bloqueados.", flush=True)
        PHASE = "restore"
        receipt = root / "restore-receipt.json"
        recovered = cli("restore", TARGET, snapshot, key_path, root, receipt=receipt)
        cli("restore", TARGET, snapshot, key_path, root, failure=True)
        PHASE = "legacy-migration"
        legacy_id = fixture["legacy"].rsplit("/", 1)[1]
        original_metadata = lab.sql("target", f"SELECT row_to_json(n)::text FROM notes n WHERE id='{legacy_id}';")
        plan = cli("plan-legacy", TARGET, snapshot, key_path, root, receipt=receipt)["legacy_plan"]
        check(plan["apply_available"] is True and plan["counts"]["active_candidates"] == 1
              and plan["counts"]["archived_candidates"] == 1, "Plano restaurado divergente.")
        cli("apply-legacy", TARGET, snapshot, key_path, root, failure=True, plan_id=plan["plan_id"])
        cli("apply-legacy", TARGET, snapshot, key_path, root, failure=True, receipt=receipt, plan_id="0" * 64)
        # Falha após cópia real, dentro da transação PostgreSQL.
        instance = op.Instance(TARGET, commit, app_key)
        original_exec = op.Instance.exec
        def fail_full_tmpfs(self, *args, **kwargs):
            if args == ("php", "/app/scripts/migrate_legacy.php"):
                # /dev/shm é tmpfs privado do guard; não preencher volume da origem.
                return original_exec(self, "php", "-r", r"""
                    require '/app/vendor/autoload.php';
                    $app = require '/app/bootstrap/app.php';
                    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
                    $data = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
                    $root = '/dev/shm/cianita-legacy-full';
                    $source = rtrim(\Illuminate\Support\Facades\Storage::disk('local')->path(''), '/');
                    if (!mkdir($root, 0700) || disk_total_space($root) > 134217728) { exit(21); }
                    foreach ($data['candidates'] as $item) {
                        $relative = 'vaults/'.$item['vault_id'].'/notes/'.$item['note_id'].'.md';
                        if (!is_dir(dirname($root.'/'.$relative)) && !mkdir(dirname($root.'/'.$relative), 0700, true)) { exit(21); }
                        if (!copy($source.'/'.$relative, $root.'/'.$relative)) { exit(21); }
                    }
                    $filler = fopen($root.'/filler', 'xb');
                    $chunk = str_repeat('x', 1048576);
                    for ($i = 0; $i < 130; $i++) {
                        if (@fwrite($filler, $chunk) !== strlen($chunk)) { break; }
                    }
                    fclose($filler);
                    if (disk_free_space($root) != 0) { exit(21); }
                    config(['filesystems.disks.local.root' => $root]);
                    \Illuminate\Support\Facades\Storage::forgetDisk('local');
                    try {
                        (new \App\Services\Notes\LegacyMigrationService)->apply($data['candidates']);
                    } catch (\RuntimeException) {
                        exit(24);
                    }
                    exit(0);
                """, **kwargs)
            return original_exec(self, *args, **kwargs)
        with patch.object(op.Instance, "exec", fail_full_tmpfs):
            try:
                op.apply_legacy(instance, snapshot, root, key, app_key, schema, receipt, plan["plan_id"])
            except BackupError as error:
                check("exit 24" in str(error), "ENOSPC não chegou ao serviço de migração.")
            else:
                raise RuntimeError("Filesystem cheio não interrompeu publicação.")
        check(lab.sql("target", "SELECT count(*) FROM note_revisions WHERE operation='baseline';") == "0"
              and lab.sql("target", f"SELECT row_to_json(n)::text FROM notes n WHERE id='{legacy_id}';") == original_metadata,
              "ENOSPC alterou metadados.")
        print("ENOSPC real em tmpfs limitado, sem preencher volume original: OK.", flush=True)
        def fail_after_copy(self, *args, **kwargs):
            if args == ("php", "/app/scripts/migrate_legacy.php"):
                return original_exec(self, "php", "-r", r"""
                    require '/app/vendor/autoload.php';
                    $app = require '/app/bootstrap/app.php';
                    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
                    $data = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
                    try {
                        (new \App\Services\Notes\LegacyMigrationService(function () {
                            throw new \RuntimeException('checkpoint sintetico');
                        }))->apply($data['candidates']);
                    } catch (\Throwable) { exit(23); }
                    exit(0);
                """, **kwargs)
            return original_exec(self, *args, **kwargs)
        with patch.object(op.Instance, "exec", fail_after_copy):
            try:
                op.apply_legacy(instance, snapshot, root, key, app_key, schema, receipt, plan["plan_id"])
            except BackupError as error:
                check("exit 23" in str(error), "Falha após cópia não chegou ao checkpoint.")
            else:
                raise RuntimeError("Falha de cópia não interrompeu publicação.")
        check(lab.sql("target", "SELECT count(*) FROM note_revisions WHERE operation='baseline';") == "0"
              and lab.sql("target", f"SELECT row_to_json(n)::text FROM notes n WHERE id='{legacy_id}';") == original_metadata,
              "Falha alterou metadados legados.")
        lab.app_run("target", "php", "artisan", "cianita:ready", failure=True)
        applied = cli("apply-legacy", TARGET, snapshot, key_path, root, receipt=receipt, plan_id=plan["plan_id"])
        check(applied["legacy_plan"]["migrated"] == 2, "Contagem da aplicação divergente.")
        again = cli("apply-legacy", TARGET, snapshot, key_path, root, receipt=receipt, plan_id=plan["plan_id"])
        check(again["legacy_plan"] == applied["legacy_plan"]
              and lab.sql("target", "SELECT count(*) FROM note_revisions WHERE operation='baseline';") == "2",
              "Reexecução duplicou baselines.")
        check(lab.sql("target", f"SELECT row_to_json(json_populate_record(n,json_build_object('revision_id',NULL)))::text FROM notes n WHERE id='{legacy_id}';") == original_metadata,
              "Migração alterou metadados.")
        print("Migração: restore autenticado, falha após cópia, rollback PG, bloqueio e retomada: OK.", flush=True)
        lab.start_app("target")
        base = "http://127.0.0.1:" + str(lab.PORTS["target"])
        replay = Session(base)
        replay.token = fixture["token"]
        for cookie in fixture["cookies"]:
            replay.cookies.set_cookie(http.cookiejar.Cookie(**cookie))
        replay.api("GET", "/api/vaults", expected=401)
        check(lab.sql("target", "SELECT count(*) FROM note_revisions WHERE status=\x27aborted\x27;") == "1", "Aborto nao preservado no restore.")
        owner, viewer, revoked = [Session(base).login(*account) for account in fixture["accounts"]]
        path = fixture["path"]
        check(owner.api("GET", path)["body"] == "Segunda revisão", "Ponto recuperado divergente.")
        check(owner.api("GET", fixture["legacy"])["body"] == "legado", "Legado ausente.")
        owner.api("GET", fixture["legacy"].rsplit("/", 1)[0] + "/" + fixture["legacy_archived_id"], expected=404)
        check(viewer.api("GET", fixture["legacy"])["body"] == "legado", "ACL legado divergente.")
        revoked.api("GET", fixture["legacy"], expected=403)
        owner.api("PUT", fixture["legacy"], {"title": "Legado editado", "body": "Após migração", "version": 17})
        check(owner.api("GET", fixture["legacy"])["body"] == "Após migração", "Edição após migração falhou.")
        owner.api("GET", fixture["archived"], expected=404)
        owner.api("GET", path.rsplit("/", 1)[0] + "/00000000-0000-4000-8000-000000000031", expected=404)
        check(viewer.api("GET", path)["body"] == "Segunda revisão", "ACL viewer divergente.")
        viewer.api("PUT", path, {"title": "Não", "body": "Não", "version": 2}, expected=403)
        revoked.api("GET", path, expected=403)
        owner.api("PUT", path, {"title": "Recuperado", "body": "Terceira", "version": 2})
        check(owner.api("GET", path)["body"] == "Terceira", "Escrita após restore falhou.")
        verify_manifest(snapshot, key, app_key, commit, schema)
        PHASE = "post-migration-capture"
        post = snapshots / "post"
        cli("capture", TARGET, post, key_path)
        cli("verify", TARGET, post, key_path)
        post_context = root / "post-context"
        post_context.mkdir()
        save(post_context / "backup.key", key)
        save(post_context / "env", (ROOT / ".env").read_bytes())
        save(post_context / "fixture.json", json.dumps({"boot": boot_id(), "commit": commit,
             "accounts": fixture["accounts"], "legacy": fixture["legacy"],
             "legacy_archived_id": fixture["legacy_archived_id"]}).encode())
        wait_artifact("post-recipient", ["recipient.pem"], root)
        pack(post, "snapshot", root / "post-snapshot.tar")
        pack(post_context, "context", root / "post-fixture.tar")
        cms_encrypt(root / "post-snapshot.tar", transfer / "post-snapshot.cms", root / "recipient.pem")
        cms_encrypt(root / "post-fixture.tar", transfer / "post-fixture.cms", root / "recipient.pem")
        print(json.dumps({"result": "APROVADO", "capture_seconds": fixture["capture_seconds"],
                          "restore_seconds": recovered["seconds"], "divergences_at_snapshot": 0,
                          "later_fixture_writes_excluded": 1, "independent_runner": True}), flush=True)


def post_restore_job():
    global PHASE
    transfer = transfer_dir()
    project = "cianita-restore-post-migration"
    lab.PROJECTS["post"] = project
    lab.PORTS["post"] = 18084
    PHASE = "post-transfer"
    with tempfile.TemporaryDirectory(prefix="cianita-post-") as temporary:
        root = Path(temporary)
        wait_artifact("post-migration", ["post-snapshot.cms", "post-fixture.cms"], transfer)
        for name in ("post-snapshot", "post-fixture"):
            cms_decrypt(transfer / (name + ".cms"), root / (name + ".tar"),
                        transfer / "recipient.pem", transfer / "recipient.key")
        unpack(root / "post-fixture.tar", root, "context")
        snapshots = root / "snapshots"
        snapshots.mkdir()
        unpack(root / "post-snapshot.tar", snapshots, "snapshot")
        context = root / "context"
        snapshot = snapshots / "snapshot"
        fixture = json.loads((context / "fixture.json").read_text())
        commit = op.git_commit()
        check(fixture["commit"] == commit and fixture["boot"] != boot_id(),
              "Restore pós-migração não independente.")
        save(ROOT / ".env", (context / "env").read_bytes())
        run("docker", "compose", "build", "--build-arg", "CIANITA_SOURCE_SHA=" + commit, "app", timeout=900)
        PHASE = "post-restore"
        cli("restore", project, snapshot, context / "backup.key", root)
        check(lab.sql("post", "SELECT count(*) FROM note_revisions WHERE operation='baseline';") == "2",
              "Baselines ausentes na restauração.")
        lab.start_app("post")
        base = "http://127.0.0.1:" + str(lab.PORTS["post"])
        owner, viewer, revoked = [Session(base).login(*account) for account in fixture["accounts"]]
        path = fixture["legacy"]
        check(owner.api("GET", path)["body"] == "Após migração"
              and viewer.api("GET", path)["body"] == "Após migração", "Edição restaurada divergente.")
        revoked.api("GET", path, expected=403)
        lab.verify_groups(owner, viewer, revoked, path)
        lab.verify_acl_scope(owner, viewer, path)
        owner.api("GET", path.rsplit("/", 1)[0] + "/" + fixture["legacy_archived_id"], expected=404)
        print("APROVADO: backup → restore independente → migração → edição → backup → restore independente.", flush=True)


def main():
    raise SystemExit("BLOQUEADO: este ensaio exige projetos paralelos. Não executar na stack permanente.")


def historical_multistack_probe():
    check(os.environ.get("CI") == "true" and os.environ.get("GITHUB_ACTIONS") == "true"
          and os.environ.get("CIANITA_BACKUP_LAB") == "1", "Somente CI descartável.")
    os.umask(0o077)
    action = sys.argv[1]
    if action == "recipient":
        key_setup()
        return
    failed = False
    try:
        {"capture": capture_job, "restore": restore_job, "post-restore": post_restore_job}[action]()
    except BaseException:
        failed = True
        raise
    finally:
        # Se a transferência falhou antes de .env, não há projeto criado.
        if (ROOT / ".env").is_file():
            for kind in reversed(tuple(lab.PROJECTS)):
                try:
                    lab.compose(kind, "down", timeout=90)
                except (RuntimeError, subprocess.SubprocessError):
                    if not failed:
                        raise
                    print("Limpeza do projeto sintético falhou; preservada a falha primária.", file=sys.stderr)
        # Runner descartável; remover apenas chaves/configuração sintética local da transferência.
        if action in ("restore", "post-restore"):
            (ROOT / ".env").unlink(missing_ok=True)
            (transfer_dir() / "recipient.key").unlink(missing_ok=True)


if __name__ == "__main__":
    try:
        main()
    except Exception as error:
        # Não emitir traceback, parâmetros, corpo, credenciais ou nomes privados.
        detail = str(error) if isinstance(error, (RuntimeError, BackupError)) else type(error).__name__
        print("Ensaio operacional falhou na fase: " + PHASE + " (" + detail + ")", file=sys.stderr)
        sys.exit(1)
