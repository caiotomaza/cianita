"""Laboratório CI: parser real em contêiner descartável, sem acesso ao app."""
import hashlib
import json
import os
import pathlib
import shutil
import subprocess
import tempfile
import uuid

FLAGS = [
    "--network", "none", "--read-only", "--user", "1000:1000", "--cap-drop", "ALL",
    "--security-opt", "no-new-privileges", "--pids-limit", "32", "--memory", "256m",
    "--memory-swap", "256m", "--cpus", "1", "--tmpfs", "/tmp:rw,noexec,nosuid,nodev,size=8388608,mode=1777",
    "--log-driver", "none",
]


def run(args, timeout=30, data=None, expected=0):
    result = subprocess.run(args, input=data, capture_output=True, timeout=timeout)
    if result.returncode != expected:
        raise RuntimeError(f"Etapa de laboratório falhou: {args[0]}, exit={result.returncode}, esperado={expected}")
    return result.stdout


def container(image, data, expected):
    name = "cianita-xlsx-probe-" + uuid.uuid4().hex
    run(["docker", "create", "-i", "--name", name, *FLAGS, image])
    try:
        info = json.loads(run(["docker", "inspect", name]))[0]
        h = info["HostConfig"]
        assert h["NetworkMode"] == "none" and h["ReadonlyRootfs"] and not h["Privileged"] and not h["Binds"]
        assert all(m["Type"] == "tmpfs" and m["Destination"] == "/tmp" for m in info["Mounts"])
        assert set(h["Tmpfs"]) == {"/tmp"} and h["PidsLimit"] == 32 and h["Memory"] == 256 * 1024 * 1024
        assert h["NanoCpus"] == 1000000000
        try:
            output = run(["docker", "start", "-a", "-i", name], timeout=20, data=data, expected=expected)
        except subprocess.TimeoutExpired:
            run(["docker", "kill", name])
            assert run(["docker", "wait", name]).strip() == b"137"
            raise RuntimeError("Parser excedeu timeout; contêiner encerrado")
        state = json.loads(run(["docker", "inspect", name]))[0]["State"]
        assert not state["Running"] and state["ExitCode"] == expected
        return output
    finally:
        run(["docker", "rm", "-f", name])


def main():
    if os.environ.get("CI") != "true":
        raise SystemExit("Laboratório descartável de CI obrigatório.")
    with tempfile.TemporaryDirectory(prefix="cianita-xlsx-") as tmp:
        root = pathlib.Path(tmp)
        context = root / "context"
        context.mkdir()
        for name in ("Dockerfile", "read.php"):
            shutil.copyfile("tests/probes/xlsx-sandbox/" + name, context / name)
        for source in (
            "app/Support/Experimental/Knowledge/LogicalTree.php",
            "app/Support/Experimental/Documents/OoxmlInventoryCandidate.php",
            "app/Support/Experimental/Documents/XlsxPackageCandidate.php",
        ):
            shutil.copyfile(source, context / pathlib.Path(source).name)
        image = "cianita-xlsx-probe:" + uuid.uuid4().hex
        subprocess.run(["docker", "build", "--tag", image, str(context)], check=True, timeout=300)
        try:
            image_id = run(["docker", "image", "inspect", "--format", "{{.Id}}", image]).decode().strip()
            version = run(["docker", "run", "--rm", "--network", "none", "--entrypoint", "php", image_id, "--version"]).decode().splitlines()[0]
            print("Imagem:", image_id, "Parser xlsx-grid-v1:", version, flush=True)
            for kind in ("normal", "macro", "xxe", "remote", "dde", "bomb", "large", "traversal"):
                path = root / (kind + ".xlsx")
                run(["php", "tests/probes/xlsx_fixture_probe.php", kind, str(path)])
                data = path.read_bytes()
                digest = hashlib.sha256(data).hexdigest()
                output = container(image_id, data, 0 if kind == "normal" else 1)
                assert hashlib.sha256(path.read_bytes()).hexdigest() == digest
                if kind == "normal":
                    result = json.loads(output)
                    assert result["sha256"] == digest
                    assert [sheet["name"] for sheet in result["sheets"]] == ["Vendas", "Resumo"]
                    for secret in (b"OCULTO_SENTINELA", b"VERY_HIDDEN_SENTINELA", b"UNUSED_SENTINELA", b"SUM(B1:B2)", b"B1+1"):
                        assert secret not in output
                    envelope = {"format": "xlsx", "original_hash": digest, "source_hash": digest,
                                "payload": result, "approved": True, "expected": "ready",
                                "contains": ["cafe", "resumo visivel", "12345678901234567890"],
                                "excludes": ["oculto_sentinela", "very_hidden_sentinela", "unused_sentinela",
                                             "sum(b1:b2)", "b1+1", "#div/0!"]}
                    run(["php", "tests/probes/document_text_probe.php"], data=json.dumps(envelope).encode())
                    print("APROVADO: texto extraído da projeção XLSX real, sem abas ocultas ou fórmulas.", flush=True)
                    (root / "projection.json").write_bytes(output)
                else:
                    assert output == b""
            print("APROVADO: parser real em Docker sem rede, 7 pacotes hostis recusados, somente abas visíveis e hashes originais preservados.", flush=True)
            subprocess.run(["node", "tests/browser/xlsx-probe.mjs", str(root / "projection.json")], check=True, timeout=90)
        finally:
            run(["docker", "image", "rm", image])


if __name__ == "__main__":
    main()
