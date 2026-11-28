"""Ensaio externo independente, somente com fixtures sintéticas em CI."""
import base64
import hashlib
import json
import os
import pathlib
import subprocess
import tempfile
import zipfile

if os.environ.get("CI") != "true" or os.environ.get("CIANITA_PORTABILITY_LAB") != "1":
    raise SystemExit("Ambiente de laboratório obrigatório")

expected = {
    "Redes/Café.md": b"---\r\ntags: [rede]\r\n---\r\n[[Outra]]\r\n![foto](../foto.png)  \r\n",
    "Outra.md": b"",
    "foto.png": base64.b64decode(
        "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aH2sAAAAASUVORK5CYII="
    ),
    "Vazia/": b"",
}
manifest_name = "cianita-manifest.json"
with tempfile.TemporaryDirectory(prefix="cianita-portability-") as tmp:
    source = pathlib.Path(tmp) / "export.zip"
    external = pathlib.Path(tmp) / "external.zip"
    command = ["php", "tests/integration/portability_probe.php"]
    subprocess.run(command + ["write", str(source)], check=True)
    with zipfile.ZipFile(source) as archive:
        assert archive.testzip() is None
        assert sorted(archive.namelist()) == sorted([*expected, manifest_name])
        manifest = json.loads(archive.read(manifest_name))
        assert manifest["format_version"] == 1
        assert len(manifest["entries"]) == len(expected)
        for entry in manifest["entries"]:
            name = entry["path"] + ("/" if entry["kind"] == "directory" else "")
            content = archive.read(name)
            assert content == expected[name]
            assert entry["size"] == len(content)
            assert entry["sha256"] == hashlib.sha256(content).hexdigest()
        assert {e["path"] for e in manifest["entries"]} == {n.rstrip("/") for n in expected}
        with zipfile.ZipFile(external, "w", compression=zipfile.ZIP_STORED) as repacked:
            for name in reversed(list(expected)):
                repacked.writestr(name, archive.read(name))
            repacked.writestr(manifest_name, archive.read(manifest_name))
    subprocess.run(command + ["verify", str(external)], check=True)
print("ZIP externo: 4 entradas, caminhos e SHA-256 conferidos; reempacotamento verificado.")
