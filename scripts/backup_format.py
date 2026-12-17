"""Formato autenticado de backup do núcleo; sem acesso a Docker ou banco."""
import ctypes
import hashlib
import hmac
import json
import os
from pathlib import Path, PurePosixPath
import re
import shutil
import stat
import tarfile

FORMAT = 3
CHUNK = 1024 * 1024
HEX64 = re.compile(r"[0-9a-f]{64}")
HEX40 = re.compile(r"[0-9a-f]{40}")
HEX32 = re.compile(r"[0-9a-f]{32}")


class BackupError(Exception):
    """Mensagens fixas, sem nomes privados, payloads ou segredos."""


def require(condition, message):
    if not condition:
        raise BackupError(message)


def canonical(value):
    return json.dumps(value, sort_keys=True, separators=(",", ":"), ensure_ascii=True,
                      allow_nan=False).encode("ascii")


def unique_pairs(pairs):
    result = {}
    for key, value in pairs:
        require(key not in result, "JSON com chaves duplicadas.")
        result[key] = value
    return result


def read_json(path):
    return json.loads(path.read_bytes(), object_pairs_hook=unique_pairs,
                      parse_constant=lambda _: (_ for _ in ()).throw(BackupError("JSON não finito.")))


def private_directory(path):
    require(path.is_absolute() and path.resolve() == path,
            "Diretório deve ser absoluto, canônico e sem links.")
    info = path.lstat()
    require(stat.S_ISDIR(info.st_mode) and info.st_uid == os.geteuid()
            and info.st_mode & 0o077 == 0, "Diretório deve ser privado e pertencer ao operador.")
    return path


def regular(path):
    info = path.lstat()
    require(stat.S_ISREG(info.st_mode) and info.st_nlink == 1
            and info.st_uid == os.geteuid() and info.st_mode & 0o077 == 0,
            "Objeto não regular ou com links.")
    return info


def read_secret(path):
    require(path.is_absolute() and path.resolve() == path, "Caminho de chave inseguro.")
    info = regular(path)
    require(info.st_uid == os.geteuid() and info.st_mode & 0o077 == 0
            and info.st_size == 32, "Chave de backup deve ter 32 bytes e permissão restrita.")
    with path.open("rb") as handle:
        key = handle.read(33)
    require(len(key) == 32, "Chave de backup inválida.")
    return key


def save(path, data):
    with path.open("xb") as out:
        out.write(data)
        out.flush()
        os.fsync(out.fileno())


def copy_file(source, target):
    regular(source)
    with source.open("rb") as src, target.open("xb") as dst:
        shutil.copyfileobj(src, dst, CHUNK)
        dst.flush()
        os.fsync(dst.fileno())


def sha256(path):
    regular(path)
    digest = hashlib.sha256()
    with path.open("rb") as handle:
        for chunk in iter(lambda: handle.read(CHUNK), b""):
            digest.update(chunk)
    return digest.hexdigest()


def valid_relative(name):
    if not isinstance(name, str) or not name or "\\" in name or ":" in name:
        return False
    try:
        name.encode("utf-8", errors="strict")
    except UnicodeError:
        return False
    path = PurePosixPath(name)
    return (not path.is_absolute() and str(path) == name
            and path.parts and path.parts[0] == "private"
            and all(part not in ("", ".", "..") and not part.endswith((".", " ")) for part in path.parts)
            and all(ord(c) >= 32 and ord(c) != 127 for c in name))


def unpack_private(archive, destination):
    """Extrai apenas arquivos regulares/diretórios para staging próprio e vazio."""
    seen = set()
    with tarfile.open(archive, mode="r:") as tar:
        for item in tar:
            name = item.name
            require(valid_relative(name) and name not in seen
                    and (item.isdir() or (item.isreg() and not item.issparse())),
                    "Entrada de arquivo privado insegura.")
            seen.add(name)
            target = destination.joinpath(*PurePosixPath(name).parts)
            if item.isdir():
                target.mkdir(mode=0o700, parents=True, exist_ok=True)
            else:
                target.parent.mkdir(mode=0o700, parents=True, exist_ok=True)
                with tar.extractfile(item) as src, target.open("xb") as dst:
                    shutil.copyfileobj(src, dst, CHUNK)
                    dst.flush()
                    os.fsync(dst.fileno())
                require(target.stat().st_size == item.size, "Arquivo privado truncado.")
    require("private" in seen and (destination / "private").is_dir(),
            "Raiz privada ausente.")


def inventory(root):
    """Inventário de bytes e diretórios (inclusive vazios), nunca segue symlinks."""
    require((root / "private").is_dir() and not (root / "private").is_symlink(),
            "Raiz privada ausente ou insegura.")
    private_directory(root / "private")
    entries = [{"path": "database.dump", "size": regular(root / "database.dump").st_size,
                "sha256": sha256(root / "database.dump")}]
    require(entries[0]["size"] > 0, "Dump vazio.")
    directories = ["private"]
    def fail(error):
        raise BackupError("Diretório privado ilegível.") from None

    for directory, dirs, files in os.walk(root / "private", followlinks=False, onerror=fail):
        for name in sorted(dirs):
            path = Path(directory) / name
            relative = path.relative_to(root).as_posix()
            require(stat.S_ISDIR(path.lstat().st_mode) and valid_relative(relative)
                    and path.stat().st_uid == os.geteuid() and path.stat().st_mode & 0o077 == 0,
                    "Diretório privado inseguro.")
            directories.append(relative)
        for name in sorted(files):
            path = Path(directory) / name
            relative = path.relative_to(root).as_posix()
            require(valid_relative(relative), "Caminho privado inválido.")
            info = regular(path)
            entries.append({"path": relative, "size": info.st_size, "sha256": sha256(path)})
    return sorted(entries, key=lambda x: x["path"]), sorted(directories)


def key_proof(key, snapshot_id, app_key):
    return hmac.new(key, b"cianita/app-key/v3\0" + snapshot_id.encode("ascii")
                    + b"\0" + app_key.encode("utf-8"), hashlib.sha256).hexdigest()


def sign(key, body):
    return hmac.new(key, b"cianita/backup/v3\0" + canonical(body),
                    hashlib.sha256).hexdigest()


def create_manifest(key, app_key, snapshot_id, project, commit, schema, captured_at,
                    contract, directories, source_boot=None):
    body = {"format_version": FORMAT, "state": "complete", "snapshot_id": snapshot_id,
            "source_project": project, "source_commit": commit, "schema": schema,
            "captured_at": captured_at, "app_key_proof": key_proof(key, snapshot_id, app_key),
            "contract": contract, "directories": directories}
    if source_boot is not None:
        body["source_boot"] = source_boot
    return {**body, "authentication": sign(key, body)}


def verify_manifest(root, key, app_key, commit, schema):
    require(set(p.name for p in root.iterdir()) == {"database.dump", "private", "manifest.json"},
            "Snapshot incompleto ou com entradas adicionais.")
    regular(root / "manifest.json")
    manifest = read_json(root / "manifest.json")
    require(isinstance(manifest, dict) and set(manifest) - {"source_boot"} == {
        "format_version", "state", "snapshot_id", "source_project", "source_commit",
        "schema", "captured_at", "app_key_proof", "contract", "directories", "authentication"
    }, "Manifesto inválido.")
    body = dict(manifest)
    authentication = body.pop("authentication")
    require(isinstance(authentication, str) and HEX64.fullmatch(authentication)
            and hmac.compare_digest(authentication, sign(key, body)),
            "Autenticação do manifesto rejeitada.")
    if "source_boot" in manifest:
        require(isinstance(manifest["source_boot"], str) and re.fullmatch(r"[0-9a-f]{32}", manifest["source_boot"]),
                "Identidade de boot inválida.")
    snapshot_id = manifest["snapshot_id"]
    require(manifest["format_version"] == FORMAT and manifest["state"] == "complete"
            and isinstance(snapshot_id, str) and HEX32.fullmatch(snapshot_id)
            and manifest["source_commit"] == commit and HEX40.fullmatch(commit)
            and manifest["schema"] == schema, "Versão ou esquema de backup não suportado.")
    proof = manifest["app_key_proof"]
    require(isinstance(proof, str) and hmac.compare_digest(proof, key_proof(key, snapshot_id, app_key)),
            "APP_KEY não corresponde ao ponto de recuperação.")
    entries, directories = inventory(root)
    contract = manifest["contract"]
    require(isinstance(contract, dict) and contract.get("format_version") == schema["contract_version"]
            and contract.get("state") == "complete"
            and isinstance(contract.get("inventory"), dict)
            and contract["inventory"].get("source_commit") == commit
            and contract["inventory"].get("postgres_major") == 17
            and contract["inventory"].get("entries") == entries
            and manifest["directories"] == directories,
            "Inventário ou contrato de recuperação divergente.")
    return manifest


def copy_snapshot(source, target):
    """Copia snapshot não confiável para staging restrito; revalidar após copiar."""
    require(set(p.name for p in source.iterdir()) == {"database.dump", "private", "manifest.json"},
            "Snapshot incompleto ou com entradas adicionais.")
    entries, directories = inventory(source)
    for name in directories:
        (target / name).mkdir(mode=0o700, parents=True, exist_ok=True)
    for entry in entries:
        copy_file(source / entry["path"], target / entry["path"])
    copy_file(source / "manifest.json", target / "manifest.json")


def create_tar(root, output):
    with output.open("xb") as handle:
        with tarfile.open(fileobj=handle, mode="w:") as tar:
            tar.add(root / "private", arcname="private", recursive=True)
        handle.flush()
        os.fsync(handle.fileno())


def fsync_dir(path):
    fd = os.open(path, os.O_RDONLY | os.O_DIRECTORY)
    try:
        os.fsync(fd)
    finally:
        os.close(fd)


def publish(staging, target):
    """Linux renameat2(RENAME_NOREPLACE), sem fallback que sobrescreva destino."""
    for directory, _, _ in os.walk(staging, topdown=False):
        fsync_dir(Path(directory))
    rename = getattr(ctypes.CDLL(None, use_errno=True), "renameat2", None)
    require(rename is not None, "Publicação exclusiva não suportada pelo sistema.")
    rename.argtypes = (ctypes.c_int, ctypes.c_char_p, ctypes.c_int, ctypes.c_char_p, ctypes.c_uint)
    rename.restype = ctypes.c_int
    if rename(-100, os.fsencode(staging), -100, os.fsencode(target), 1) != 0:
        raise BackupError("Publicação exclusiva falhou; nenhum destino será substituído.")
    fsync_dir(target.parent)
