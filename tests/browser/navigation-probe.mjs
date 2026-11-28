// Chrome real com fonte sintética; sem servidor da aplicação ou dados privados.
import assert from 'node:assert/strict';
import { spawn, spawnSync } from 'node:child_process';
import { createServer } from 'node:http';
import { mkdtemp, readFile, rm } from 'node:fs/promises';
import { join } from 'node:path';
import { tmpdir } from 'node:os';
import { setTimeout as delay } from 'node:timers/promises';

assert.equal(process.env.CI, 'true');
const build = await mkdtemp(join(tmpdir(), 'cianita-navigation-'));
const compile = spawnSync('node_modules/.bin/tsc', ['resources/js/experimental/navigation-candidate.ts', '--target', 'ES2022', '--module', 'ES2022', '--strict', '--skipLibCheck', '--outDir', build], { stdio: 'inherit' });
assert.equal(compile.status, 0);
const grid = await readFile(join(build, 'navigation-candidate.js'));
const client = await readFile(new URL('./navigation-lab-client.mjs', import.meta.url));
const csp = "default-src 'none'; script-src 'self'; connect-src 'self'; style-src 'self'; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'";
const headers = { 'Content-Security-Policy': csp, 'Cache-Control': 'no-store', 'X-Content-Type-Options': 'nosniff' };
const server = createServer((req, res) => {
    const assets = {
        '/': ['text/html; charset=utf-8', '<!doctype html><html lang="pt-BR"><head><meta name="viewport" content="width=device-width, initial-scale=1"><title>Laboratório de navegação</title></head><body><main></main><script type="module" src="/lab.mjs"></script></body></html>'],
        '/lab.mjs': ['text/javascript', client],
        '/grid.js': ['text/javascript', grid],
    };
    const asset = req.method === 'GET' && Object.hasOwn(assets, req.url) ? assets[req.url] : null;
    if (!asset) { res.writeHead(404, headers).end(); return; }
    res.writeHead(200, { ...headers, 'Content-Type': asset[0] }).end(asset[1]);
});
await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
const base = 'http://127.0.0.1:' + server.address().port;
const executable = ['google-chrome', 'chromium', 'chromium-browser'].find(name => spawnSync('which', [name], { stdio: 'ignore' }).status === 0);
assert.ok(executable, 'Navegador obrigatório');
const profile = await mkdtemp(join(tmpdir(), 'cianita-navigation-browser-'));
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
    await send('Page.bringToFront');
    await send('Emulation.setFocusEmulationEnabled', { enabled: true });
    await send('Network.enable');
    await send('Fetch.enable', { patterns: [{ urlPattern: 'http*' }] });
    await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
    await send('Page.navigate', { url: base + '/' });
    await until(() => evaluate('document.querySelectorAll("section").length===3'), 'navegação');
    assert.equal(await evaluate('document.querySelector("button").textContent'), 'Origem <img src=x onerror=alert(1)>');
    assert.equal(await evaluate('document.querySelectorAll("img,iframe,object,embed,a").length'), 0);
    assert.equal(await evaluate('document.querySelectorAll("section")[0].querySelector("ul").children.length'), 64);
    assert.equal(await evaluate('document.querySelectorAll("section")[1].textContent.includes("Título inicial")'), true);
    assert.equal(await evaluate('document.documentElement.scrollWidth <= 390'), true);
    await evaluate('document.querySelector("button").focus();true');
    assert.equal(await evaluate('document.activeElement===document.querySelector("button") && document.activeElement.matches(":focus-visible")'), true);
    await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9, nativeVirtualKeyCode: 9 });
    await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9, nativeVirtualKeyCode: 9 });
    assert.equal(await evaluate('document.activeElement.textContent'), 'Destino');
    async function space() {
        await send('Input.dispatchKeyEvent', { type: 'keyDown', key: ' ', code: 'Space', text: ' ', unmodifiedText: ' ', windowsVirtualKeyCode: 32, nativeVirtualKeyCode: 32 });
        await send('Input.dispatchKeyEvent', { type: 'keyUp', key: ' ', code: 'Space', windowsVirtualKeyCode: 32, nativeVirtualKeyCode: 32 });
    }
    await space();
    await until(() => evaluate('document.querySelectorAll("section")[1].textContent.includes("Título destino")'), 'seleção por teclado');
    await evaluate('document.querySelector("[data-control=favorite]").focus();true');
    await space();
    await until(() => evaluate('document.querySelector("[data-control=favorite]").getAttribute("aria-pressed")==="true"'), 'favorito');
    assert.equal(await evaluate('document.querySelectorAll("section")[2].textContent.includes("Destino")'), true);
    await evaluate('document.querySelector("[data-control=favorite]").focus();window.revoke();true');
    assert.equal(await evaluate('document.querySelectorAll("section,button").length'), 0);
    assert.equal(await evaluate('document.querySelector("main").textContent'), 'Navegação indisponível.');
    assert.equal(await evaluate('document.activeElement.getAttribute("role")'), 'status');
    assert.equal(await evaluate('window.delayed()'), false);
    assert.equal(await evaluate('document.querySelectorAll("section,button").length'), 0);
    assert.equal(external, 0);
    assert.equal(dialogs, 0);
    assert.equal(protocolError, false);
    console.log('APROVADO: navegação em Chrome 390px, 64 nós, texto inerte, foco/Tab/Space, seleção, favorito e limpeza por revogação sintética.');
} finally {
    ws?.close();
    for (const item of pending.values()) { clearTimeout(item.timer); item.reject(new Error('CDP encerrado')); }
    try { process.kill(-browser.pid, 'SIGKILL'); } catch { /* encerrado */ }
    await Promise.race([exited, delay(3000)]);
    server.closeAllConnections();
    await new Promise(resolve => server.close(resolve));
    await rm(profile, { recursive: true, force: true });
    await rm(build, { recursive: true, force: true });
}
