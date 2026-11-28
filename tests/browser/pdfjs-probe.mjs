// Chrome real, origem efêmera sem dados da aplicação; somente fixtures sintéticas.
import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { spawn, spawnSync } from 'node:child_process';
import { createServer } from 'node:http';
import { mkdtemp, readFile, rm } from 'node:fs/promises';
import { join } from 'node:path';
import { tmpdir } from 'node:os';
import { setTimeout as delay } from 'node:timers/promises';

const [root, version] = process.argv.slice(2);
assert.equal(process.env.CI, 'true');
assert.match(version, /^\d+\.\d+\.\d+$/);
const csp = "default-src 'none'; script-src 'self'; worker-src 'self' blob:; connect-src 'self'; img-src 'self' blob: data:; style-src 'self'; font-src 'self' blob: data:; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'";
const headers = { 'Content-Security-Policy': csp, 'Cache-Control': 'no-store', 'X-Content-Type-Options': 'nosniff' };
const client = await readFile(new URL('./pdfjs-lab-client.mjs', import.meta.url));
const converted = await readFile(join(root, 'fixtures/converted.pdf')).then(() => true, error => { if (error.code === 'ENOENT') return false; throw error; });
const server = createServer(async (req, res) => {
    try {
        if (req.method !== 'GET') { res.writeHead(405, headers).end(); return; }
        if (req.url === '/') {
            res.writeHead(200, { ...headers, 'Content-Type': 'text/html; charset=utf-8' });
            res.end('<!doctype html><html lang="pt-BR"><title>Laboratório PDF</title><body data-version="' + version + '" data-converted="' + (converted ? 'yes' : 'no') + '" data-result="pending"><script type="module" src="/lab.mjs"></script></body></html>');
            return;
        }
        if (req.url === '/lab.mjs') {
            res.writeHead(200, { ...headers, 'Content-Type': 'text/javascript' }).end(client);
            return;
        }
        const url = req.url ?? '';
        if (!/^\/(?:build\/[A-Za-z0-9_.-]+\.mjs|standard_fonts\/[A-Za-z0-9_.-]+\.(?:pfb|ttf)|fixtures\/(?:normal|scanned|active|encrypted|invalid|converted)\.pdf)$/.test(url)) {
            res.writeHead(404, headers).end(); return;
        }
        const data = await readFile(join(root, url.slice(1)));
        res.writeHead(200, { ...headers, 'Content-Type': url.endsWith('.mjs') ? 'text/javascript' : url.endsWith('.pdf') ? 'application/pdf' : 'application/octet-stream' }).end(data);
    } catch {
        res.writeHead(404, headers).end();
    }
});
await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
const base = 'http://127.0.0.1:' + server.address().port;
const executable = ['google-chrome', 'chromium', 'chromium-browser'].find(name => spawnSync('which', [name], { stdio: 'ignore' }).status === 0);
assert.ok(executable, 'Navegador obrigatório');
const profile = await mkdtemp(join(tmpdir(), 'cianita-pdf-browser-'));
const browser = spawn(executable, [
    '--headless=new', '--no-sandbox', '--disable-dev-shm-usage',
    '--disable-background-networking', '--disable-component-update', '--no-first-run',
    '--no-default-browser-check', '--remote-debugging-port=0',
    '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1',
    '--user-data-dir=' + profile, 'about:blank',
], { stdio: 'ignore', detached: true });
const exited = new Promise(resolve => browser.once('exit', resolve));
let ws;
let seq = 0;
const pending = new Map();
let external = 0;
let dialogs = 0;
let protocolError = false;
async function until(fn, label, timeout = 20000) {
    const deadline = Date.now() + timeout;
    while (Date.now() < deadline) {
        try { const value = await fn(); if (value) return value; } catch { /* contexto ainda indisponível */ }
        await delay(100);
    }
    throw new Error('Tempo excedido: ' + label);
}
function send(method, params = {}) {
    return new Promise((resolve, reject) => {
        const id = ++seq;
        const timer = setTimeout(() => { pending.delete(id); reject(new Error('CDP: ' + method)); }, 10000);
        pending.set(id, { resolve, reject, timer });
        ws.send(JSON.stringify({ id, method, params }));
    });
}
async function evaluate(expression) {
    const response = await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
    if (response.exceptionDetails) throw new Error('Avaliação falhou.');
    return response.result.value;
}
try {
    const port = await until(async () => Number((await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).split('\n')[0]), 'CDP');
    const target = await until(async () => (await (await fetch('http://127.0.0.1:' + port + '/json/list')).json()).find(x => x.type === 'page'), 'aba');
    ws = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((resolve, reject) => {
        ws.addEventListener('open', resolve, { once: true });
        ws.addEventListener('error', reject, { once: true });
    });
    ws.addEventListener('message', event => {
        const message = JSON.parse(event.data);
        if (message.id) {
            const item = pending.get(message.id);
            if (!item) return;
            clearTimeout(item.timer);
            pending.delete(message.id);
            if (message.error) item.reject(new Error('CDP recusou operação'));
            else item.resolve(message.result);
        } else if (message.method === 'Network.requestWillBeSent') {
            const url = message.params.request.url;
            if (/^https?:/i.test(url) && new URL(url).origin !== base) external++;
        } else if (message.method === 'Fetch.requestPaused') {
            const { request, requestId } = message.params;
            let local = false;
            try { local = new URL(request.url).origin === base; } catch { /* negar */ }
            if (!local) external++;
            const action = local ? send('Fetch.continueRequest', { requestId }) : send('Fetch.failRequest', { requestId, errorReason: 'BlockedByClient' });
            action.catch(() => { protocolError = true; });
        } else if (message.method === 'Page.javascriptDialogOpening') {
            dialogs++;
            send('Page.handleJavaScriptDialog', { accept: false }).catch(() => { protocolError = true; });
        }
    });
    await send('Page.enable');
    await send('Network.enable');
    await send('Fetch.enable', { patterns: [{ urlPattern: 'http*' }] });
    await send('Page.navigate', { url: base + '/' });
    const result = await until(async () => {
        const v = await evaluate('document.body?.dataset.result');
        return v === 'pass' || v === 'fail' ? v : null;
    }, 'renderização PDF', 45000);
    if (result !== 'pass') {
        const stage = await evaluate('document.body.dataset.stage');
        throw new Error('Fixture falhou: ' + stage);
    }
    assert.equal(external, 0, 'Tentativa de rede externa detectada');
    assert.equal(dialogs, 0, 'Ação JavaScript executada');
    assert.equal(protocolError, false);
    const extracted = await evaluate('globalThis.documentTextLab');
    for (const name of ['normal', 'scanned', 'active', ...(converted ? ['converted'] : [])]) {
        const sourceHash = createHash('sha256').update(await readFile(join(root, 'fixtures/' + name + '.pdf'))).digest('hex');
        const originalHash = name === 'converted' ? process.env.CIANITA_DOCUMENT_ORIGINAL_SHA256 : sourceHash;
        assert.match(originalHash ?? '', /^[0-9a-f]{64}$/);
        const input = {
            format: name === 'converted' ? 'docx' : 'pdf', original_hash: originalHash, source_hash: sourceHash,
            payload: extracted[name], approved: name !== 'active', expected: name === 'scanned' ? 'no_text' : 'ready',
            contains: name === 'converted' ? ['cianita docx', 'tabela a', 'tabela b'] : name === 'normal' ? ['cianita probe'] : [],
            excludes: [],
        };
        const probe = spawnSync('php', ['tests/integration/document_text_probe.php'], { input: JSON.stringify(input), timeout: 15000, maxBuffer: 4096 });
        assert.equal(probe.status, 0, 'Projeção de texto sintético recusada');
    }
    console.log('APROVADO: projeção de texto PDF/DOCX quando presente, imagem sem OCR e fixture ativa sem indexação.');
    console.log('APROVADO: PDF.js real em Chrome, texto, zoom, imagem sem OCR, ações inertes, criptografado/inválido recusados e zero requisições externas observadas.');
} finally {
    ws?.close();
    for (const item of pending.values()) { clearTimeout(item.timer); item.reject(new Error('CDP encerrado')); }
    try { process.kill(-browser.pid, 'SIGKILL'); } catch { /* encerrado */ }
    await Promise.race([exited, delay(3000)]);
    server.closeAllConnections();
    await new Promise(resolve => server.close(resolve));
    await rm(profile, { recursive: true, force: true });
}
