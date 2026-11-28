"""Laboratório descartável PDF.js com distribuição oficial fixada por SHA-256."""
import hashlib
import os
import pathlib
import stat
import struct
import sys
import subprocess
import tempfile
import zipfile

VERSION = "6.5.438"
DIGEST = "fcbe9ba21d9911843e3502adc178a7f549a524a4055f887bedc942e5490c6ba1"
URL = f"https://github.com/mozilla/pdf.js/releases/download/v{VERSION}/pdfjs-{VERSION}-dist.zip"
PADDING = bytes.fromhex("28bf4e5e4e758a4164004e56fffa01082e2e00b6d0683e802f0ca9fe6453697a")


def rc4(key, data):
    # Somente para criar fixture PDF R2 sintética; não usar para criptografia da aplicação.
    state = list(range(256))
    j = 0
    for i in range(256):
        j = (j + state[i] + key[i % len(key)]) % 256
        state[i], state[j] = state[j], state[i]
    i = j = 0
    result = bytearray()
    for value in data:
        i = (i + 1) % 256
        j = (j + state[i]) % 256
        state[i], state[j] = state[j], state[i]
        result.append(value ^ state[(state[i] + state[j]) % 256])
    return bytes(result)


def stream(data, extra=b""):
    return b"<< /Length " + str(len(data)).encode() + b" " + extra + b" >>\nstream\n" + data + b"\nendstream"


def pdf(objects, trailer=b""):
    result = bytearray(b"%PDF-1.4\n%\xe2\xe3\xcf\xd3\n")
    offsets = [0]
    for i, value in enumerate(objects, 1):
        offsets.append(len(result))
        result.extend(f"{i} 0 obj\n".encode() + value + b"\nendobj\n")
    xref = len(result)
    result.extend(f"xref\n0 {len(offsets)}\n0000000000 65535 f \n".encode())
    for offset in offsets[1:]:
        result.extend(f"{offset:010d} 00000 n \n".encode())
    result.extend(f"trailer\n<< /Size {len(offsets)} /Root 1 0 R ".encode() + trailer
                  + f" >>\nstartxref\n{xref}\n%%EOF\n".encode())
    return bytes(result)


def fixtures(root):
    directory = root / "fixtures"
    directory.mkdir()
    catalog = b"<< /Type /Catalog /Pages 2 0 R >>"
    pages = b"<< /Type /Pages /Kids [3 0 R] /Count 1 >>"
    page = (b"<< /Type /Page /Parent 2 0 R /MediaBox [0 0 120 120] /Contents 4 0 R "
            b"/Resources << /Font << /F1 5 0 R >> >> >>")
    font = b"<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>"
    content = b"BT /F1 12 Tf 10 60 Td (Cianita probe) Tj ET"
    normal = [catalog, pages, page, stream(content), font]
    (directory / "normal.pdf").write_bytes(pdf(normal))
    image_page = (b"<< /Type /Page /Parent 2 0 R /MediaBox [0 0 120 120] /Contents 4 0 R "
                  b"/Resources << /XObject << /Im0 5 0 R >> >> >>")
    image = stream(b"\xff\x00\x00", b"/Type /XObject /Subtype /Image /Width 1 /Height 1 /ColorSpace /DeviceRGB /BitsPerComponent 8")
    (directory / "scanned.pdf").write_bytes(pdf([catalog, pages, image_page, stream(b"q 100 0 0 100 10 10 cm /Im0 Do Q"), image]))
    active = list(normal)
    active[0] = b"<< /Type /Catalog /Pages 2 0 R /OpenAction << /S /JavaScript /JS (app.alert\\(\"probe\"\\)) >> >>"
    active[2] = page[:-2] + b" /Annots [6 0 R] >>"
    active.append(b"<< /Type /Annot /Subtype /Link /Rect [5 5 50 20] /A << /S /URI /URI (https://example.invalid/cianita-probe) >> >>")
    (directory / "active.pdf").write_bytes(pdf(active))
    (directory / "invalid.pdf").write_bytes(b"%PDF-1.4\nnot a document\n%%EOF\n")
    file_id = hashlib.md5(b"cianita-pdf-probe-fixture").digest()
    user = (b"probe-password" + PADDING)[:32]
    owner = (b"probe-owner" + PADDING)[:32]
    o_value = rc4(hashlib.md5(owner).digest()[:5], user)
    permissions = -4
    key = hashlib.md5(user + o_value + struct.pack("<i", permissions) + file_id).digest()[:5]
    u_value = rc4(key, PADDING)
    object_key = hashlib.md5(key + b"\x04\x00\x00\x00\x00").digest()[:10]
    encrypted = list(normal)
    encrypted[3] = stream(rc4(object_key, content))
    encrypted.append(f"<< /Filter /Standard /V 1 /R 2 /Length 40 /O <{o_value.hex()}> /U <{u_value.hex()}> /P {permissions} >>".encode())
    trailer = f"/Encrypt 6 0 R /ID [<{file_id.hex()}> <{file_id.hex()}>]".encode()
    (directory / "encrypted.pdf").write_bytes(pdf(encrypted, trailer))
    return {p.name: hashlib.sha256(p.read_bytes()).hexdigest() for p in directory.iterdir()}


def main():
    if os.environ.get("CI") != "true":
        raise SystemExit("Laboratório descartável de CI obrigatório.")
    with tempfile.TemporaryDirectory(prefix="cianita-pdf-probe-") as temporary:
        root = pathlib.Path(temporary)
        archive = root / "release.zip"
        subprocess.run(["curl", "--fail", "--location", "--silent", "--show-error",
                        "--max-time", "90", "--max-filesize", "8000000", "--output", str(archive), URL], check=True)
        if hashlib.sha256(archive.read_bytes()).hexdigest() != DIGEST:
            raise SystemExit("Digest da distribuição divergente.")
        # Somente distribuição verificada, sem extrair paths arbitrários ou links.
        with zipfile.ZipFile(archive) as z:
            entries = z.infolist()
            if len(entries) > 5000 or sum(i.file_size for i in entries) > 64 * 1024 * 1024:
                raise SystemExit("Distribuição excede limites do laboratório.")
            for entry in entries:
                path = pathlib.PurePosixPath(entry.filename)
                if path.is_absolute() or ".." in path.parts or "\\" in entry.filename or stat.S_ISLNK(entry.external_attr >> 16):
                    raise SystemExit("Entrada inválida na distribuição.")
                if path.parts and path.parts[0] in {"build", "standard_fonts", "cmaps"}:
                    z.extract(entry, root)
        if not (root / "build/pdf.mjs").is_file() or not (root / "build/pdf.worker.mjs").is_file():
            raise SystemExit("Distribuição não contém módulos esperados.")
        hashes = fixtures(root)
        if len(sys.argv) == 2:
            converted = pathlib.Path(sys.argv[1]).read_bytes()
            if len(converted) > 4 * 1024 * 1024:
                raise SystemExit("Derivado excede limite do laboratório.")
            (root / "fixtures" / "converted.pdf").write_bytes(converted)
            hashes["converted.pdf"] = hashlib.sha256(converted).hexdigest()
        subprocess.run(["node", "tests/browser/pdfjs-probe.mjs", str(root), VERSION], check=True, timeout=100)
        if hashes != {p.name: hashlib.sha256(p.read_bytes()).hexdigest() for p in (root / "fixtures").iterdir()}:
            raise SystemExit("Fixture original alterada.")
        print("APROVADO: distribuição PDF.js fixada por SHA-256 e originais sintéticos preservados.")


if __name__ == "__main__":
    main()
