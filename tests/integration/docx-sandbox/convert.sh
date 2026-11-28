#!/bin/sh
# Somente o harness de CI fornece argv fixo; stdin contém fixture sintética.
set -eu
umask 077
[ "$(id -u)" = 1000 ]
[ ! -e /app/.env ] && [ ! -e /app/storage ] && [ ! -e /var/run/docker.sock ]
[ ! -e /var/lib/postgresql/data ] && [ -z "${APP_KEY+x}" ] && [ -z "${DB_PASSWORD+x}" ]
# Teste de egress no mesmo contêiner, antes de abrir qualquer documento.
node -e "const a=require('node:assert/strict');const n=require('node:net');a.deepEqual(Object.keys(require('node:os').networkInterfaces()),['lo']);const s=n.connect({host:'192.0.2.1',port:80});s.setTimeout(1000);s.on('connect',()=>process.exit(1));s.on('timeout',()=>process.exit(1));s.on('error',e=>a.ok(['ENETUNREACH','EHOSTUNREACH'].includes(e.code)));"
mkdir /tmp/home /tmp/profile /tmp/profile/user /tmp/input /tmp/output
cat > /tmp/profile/user/registrymodifications.xcu <<'EOF'
<?xml version="1.0" encoding="UTF-8"?>
<oor:items xmlns:oor="http://openoffice.org/2001/registry">
<item oor:path="/org.openoffice.Office.Common/Security/Scripting"><prop oor:name="MacroSecurityLevel" oor:op="fuse"><value>3</value></prop><prop oor:name="DisableMacrosExecution" oor:op="fuse"><value>true</value></prop></item>
</oor:items>
EOF
# Entrada só por stdin, sem path fornecido pelo documento.
head -c 1048577 > /tmp/input/original.docx
[ "$(wc -c < /tmp/input/original.docx)" -le 1048576 ]
[ -s /tmp/input/original.docx ]
before="$(sha256sum /tmp/input/original.docx)"
chmod 400 /tmp/input/original.docx
"$@" >/tmp/converter.log 2>&1
[ "$(sha256sum /tmp/input/original.docx)" = "$before" ]
[ -f /tmp/output/original.pdf ] && [ ! -L /tmp/output/original.pdf ]
[ "$(wc -c < /tmp/output/original.pdf)" -le 4194304 ]
# Conferir fidelidade amostral dentro do mesmo ambiente; stdout exclusivamente PDF.
pdfinfo /tmp/output/original.pdf >/tmp/info
grep -Eq '^Pages:[[:space:]]+1$' /tmp/info
grep -Eq '^Encrypted:[[:space:]]+no' /tmp/info
pdftotext /tmp/output/original.pdf /tmp/text
grep -Fq 'Cianita DOCX' /tmp/text
grep -Fq 'Tabela A' /tmp/text
grep -Fq 'Tabela B' /tmp/text
pdfimages -list /tmp/output/original.pdf > /tmp/images
grep -Eq '^[[:space:]]+1[[:space:]]+[0-9]+[[:space:]]+image' /tmp/images
cat /tmp/output/original.pdf
