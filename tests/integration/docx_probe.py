"""Corpus sintético DOCX; conversão isolada sem dados ou serviços da Cianita."""
import base64
import hashlib
import json
import os
import pathlib
import subprocess
import tempfile
import uuid
import zipfile

REL = "http://schemas.openxmlformats.org/package/2006/relationships"
R = "http://schemas.openxmlformats.org/officeDocument/2006/relationships"
W = "http://schemas.openxmlformats.org/wordprocessingml/2006/main"
CT = "http://schemas.openxmlformats.org/package/2006/content-types"
PNG = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aH2sAAAAASUVORK5CYII=")
FLAGS = [
    "--network", "none", "--read-only", "--user", "1000:1000",
    "--cap-drop", "ALL", "--security-opt", "no-new-privileges",
    "--pids-limit", "64", "--memory", "768m", "--memory-swap", "768m",
    "--cpus", "1", "--tmpfs", "/tmp:rw,noexec,nosuid,nodev,size=67108864,mode=1777",
    "--log-driver", "none",
]


def run(args, timeout=30, data=None):
    # Nunca propagar stderr de conversores ou conteúdo do arquivo ao log.
    result = subprocess.run(args, input=data, capture_output=True, timeout=timeout)
    if result.returncode:
        raise RuntimeError(f"Etapa de laboratório falhou: {args[0]}, exit={result.returncode}")
    return result.stdout


def php(*args):
    return subprocess.run(["php", "tests/integration/docx_package_probe.php", *map(str, args)],
                          capture_output=True, timeout=15)


def package(path, changes=None):
    drawing = '''<w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0">
    <wp:extent cx="914400" cy="914400"/><wp:docPr id="1" name="Imagem"/>
    <a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic>
    <pic:nvPicPr><pic:cNvPr id="0" name="pixel.png"/><pic:cNvPicPr/></pic:nvPicPr>
    <pic:blipFill><a:blip r:embed="rId1"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>
    <pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="914400" cy="914400"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>
    </pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r>'''
    document = f'''<w:document xmlns:w="{W}" xmlns:r="{R}"
    xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"
    xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"
    xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"><w:body>
    <w:p><w:r><w:rPr><w:rFonts w:ascii="Liberation Sans" w:hAnsi="Liberation Sans"/><w:b/><w:sz w:val="28"/></w:rPr><w:t>Cianita DOCX</w:t></w:r></w:p>
    <w:tbl><w:tblPr><w:tblW w:w="6000" w:type="dxa"/></w:tblPr><w:tblGrid><w:gridCol w:w="3000"/><w:gridCol w:w="3000"/></w:tblGrid>
    <w:tr><w:tc><w:tcPr><w:tcW w:w="3000" w:type="dxa"/></w:tcPr><w:p><w:r><w:t>Tabela A</w:t></w:r></w:p></w:tc>
    <w:tc><w:tcPr><w:tcW w:w="3000" w:type="dxa"/></w:tcPr><w:p><w:r><w:t>Tabela B</w:t></w:r></w:p></w:tc></w:tr></w:tbl>
    <w:p>{drawing}</w:p><w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="720" w:footer="720" w:gutter="0"/></w:sectPr>
    </w:body></w:document>'''
    types = f'<Types xmlns="{CT}"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>'
    rels = f'<Relationships xmlns="{REL}"><Relationship Id="rId1" Type="{R}/officeDocument" Target="word/document.xml"/></Relationships>'
    images = f'<Relationships xmlns="{REL}"><Relationship Id="rId1" Type="{R}/image" Target="media/pixel.png"/></Relationships>'
    parts = {"[Content_Types].xml": types, "_rels/.rels": rels, "word/document.xml": document,
             "word/_rels/document.xml.rels": images, "word/media/pixel.png": PNG}
    if changes:
        changes(parts)
    with zipfile.ZipFile(path, "w", compression=zipfile.ZIP_DEFLATED) as z:
        for name, value in parts.items():
            z.writestr(name, value)


def container(image, argv, data, timeout):
    name = "cianita-docx-probe-" + uuid.uuid4().hex
    run(["docker", "create", "-i", "--name", name, *FLAGS, image, *argv])
    try:
        info = json.loads(run(["docker", "inspect", name]))[0]
        host = info["HostConfig"]
        assert host["NetworkMode"] == "none" and host["ReadonlyRootfs"]
        assert not host["Privileged"] and not host["Binds"]
        assert all(m["Type"] == "tmpfs" and m["Destination"] == "/tmp" for m in info["Mounts"])
        assert set(host["Tmpfs"]) == {"/tmp"}
        assert host["PidsLimit"] == 64 and host["Memory"] == 768 * 1024 * 1024
        assert host["NanoCpus"] == 1000000000
        try:
            output = run(["docker", "start", "-a", "-i", name], timeout=timeout, data=data)
        except subprocess.TimeoutExpired:
            run(["docker", "kill", name])
            assert run(["docker", "wait", name]).strip() == b"137"
            assert not json.loads(run(["docker", "inspect", name]))[0]["State"]["Running"]
            return None
        assert not json.loads(run(["docker", "inspect", name]))[0]["State"]["Running"]
        assert json.loads(run(["docker", "inspect", name]))[0]["State"]["ExitCode"] == 0
        return output
    finally:
        run(["docker", "rm", "-f", name])


def main():
    if os.environ.get("CI") != "true":
        raise SystemExit("Laboratório descartável de CI obrigatório.")
    with tempfile.TemporaryDirectory(prefix="cianita-docx-") as tmp:
        root = pathlib.Path(tmp)
        original = root / "original.docx"
        package(original)
        initial = hashlib.sha256(original.read_bytes()).hexdigest()
        result = php("inspect", original)
        assert result.returncode == 0, "DOCX benigno recusado"
        assert json.loads(result.stdout)["sha256"] == initial
        mutations = {
            "macro": lambda p: p.update({"word/vbaProject.bin": b"synthetic"}),
            "xxe": lambda p: p.update({"word/document.xml": '<!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]>' + p["word/document.xml"]}),
            "external": lambda p: p.update({"word/_rels/document.xml.rels": p["word/_rels/document.xml.rels"].replace('Target="media/pixel.png"', 'Target="https://example.invalid/" TargetMode="External"')}),
            "dde": lambda p: p.update({"word/document.xml": p["word/document.xml"].replace("<w:t>Cianita DOCX</w:t>", "<w:instrText>DDE synthetic</w:instrText>")}),
            "bomb": lambda p: p.update({"word/document.xml": p["word/document.xml"].replace("Cianita DOCX", "A" * (3 * 1024 * 1024))}),
            "traversal": lambda p: p.update({"../outside.xml": "<x/>"}),
            "disguised": lambda p: p.update({"word/media/pixel.png": b"MZ\x00\x01"}),
        }
        for kind, mutate in mutations.items():
            hostile = root / (kind + ".docx")
            package(hostile, mutate)
            before = hashlib.sha256(hostile.read_bytes()).hexdigest()
            assert php("inspect", hostile).returncode == 1, "Fixture hostil não recusada: " + kind
            assert hashlib.sha256(hostile.read_bytes()).hexdigest() == before
        print("APROVADO: pacote real benigno; 7 fixtures hostis recusadas antes de conversão.", flush=True)
        image = "cianita-docx-probe:" + uuid.uuid4().hex
        # Rede somente no build de imagem descartável, pacotes Debian autenticados.
        subprocess.run(["docker", "build", "--tag", image, "tests/integration/docx-sandbox"], check=True, timeout=300)
        try:
            # Identidade efetiva do laboratório; não implica pinagem dos pacotes apt.
            image_id = run(["docker", "image", "inspect", "--format", "{{.Id}}", image]).decode().strip()
            version = run(["docker", "run", "--rm", "--network", "none", "--entrypoint", "/usr/bin/libreoffice", image_id, "--version"]).decode().strip()
            print("Imagem de laboratório:", image_id, "Renderer:", version, flush=True)
            argv = json.loads(php("argv").stdout)
            data = original.read_bytes()
            output = container(image_id, argv, data, 45)
            assert output is not None, "Conversão benigna excedeu timeout"
            derived = root / "converted.pdf"
            derived.write_bytes(output)
            result = php("output", derived, 1)
            assert result.returncode == 0 and json.loads(result.stdout)["sha256"] == hashlib.sha256(output).hexdigest()
            assert hashlib.sha256(original.read_bytes()).hexdigest() == initial
            print("APROVADO: LibreOffice sem rede, texto/tabela/imagem, uma página, PDF candidato e hash original.", flush=True)
            # Exercitar timeout real do executor com processo sintético, não documento hostil.
            timed_out = container(image_id, ["/bin/sh", "-c", "sleep 60 & wait"], data, 5)
            assert timed_out is None, "Timeout não observado"
            print("APROVADO: timeout encerra contêiner descartável e descendentes.", flush=True)
            subprocess.run(["python3", "tests/integration/pdfjs_probe.py", str(derived)], check=True, timeout=180,
                           env={**os.environ, "CIANITA_DOCUMENT_ORIGINAL_SHA256": initial})
        finally:
            run(["docker", "image", "rm", image])


if __name__ == "__main__":
    main()
