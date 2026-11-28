// Chrome/Chromium real via CDP, somente dados sintéticos em CI descartável.
import assert from 'node:assert/strict';
import { spawn, spawnSync } from 'node:child_process';
import { mkdtemp, readFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';

// Usar a mesma origem de APP_URL do Compose, inclusive para assets e redirects.
const base = 'http://localhost:8080';
if (process.env.CIANITA_SMOKE_LAB !== '1' || process.env.CI !== 'true') {
    throw new Error('Laboratório descartável obrigatório.');
}
const credentials = JSON.parse(await readFile('/dev/stdin', 'utf8'));
const executable = ['google-chrome', 'chromium', 'chromium-browser'].find(name =>
    spawnSync('which', [name], { stdio: 'ignore' }).status === 0);
assert.ok(executable, 'Chrome/Chromium obrigatório no runner');
const profile = await mkdtemp(join(tmpdir(), 'cianita-browser-'));
const browser = spawn(executable, [
    '--headless=new', '--no-sandbox', '--disable-dev-shm-usage',
    '--disable-background-networking', '--disable-component-update', '--no-first-run',
    '--no-default-browser-check', '--remote-debugging-port=0',
    '--host-resolver-rules=MAP localhost 127.0.0.1, MAP * ~NOTFOUND, EXCLUDE 127.0.0.1',
    '--user-data-dir=' + profile, 'about:blank',
], { stdio: 'ignore', detached: true });
const exited = new Promise(resolve => browser.once('exit', resolve));
let ws;
let seq = 0;
const pending = new Map();
const external = [];
let jsErrors = 0;
let networkFailures = 0;
let documentStatus = null;
async function until(fn, label, timeout = 15000) {
    const deadline = Date.now() + timeout;
    do {
        try {
            const value = await fn();
            if (value) return value;
        } catch { /* navegação pode invalidar contexto momentaneamente */ }
        await delay(100);
    } while (Date.now() < deadline);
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
    const result = await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
    if (result.exceptionDetails) throw new Error('Avaliação no navegador falhou.');
    return result.result.value;
}
async function ready() {
    await until(() => evaluate("!!document.querySelector('select') && !document.querySelector('main[aria-busy=true]')"), 'aplicação pronta');
}
async function login(account) {
    await send('Page.navigate', { url: base + '/login' });
    await until(() => evaluate("!!document.querySelector('#email')"), 'formulário de login');
    await evaluate('document.querySelector("#email").value=' + JSON.stringify(account.email)
        + ';document.querySelector("#password").value=' + JSON.stringify(account.password)
        + ';document.querySelector("form").requestSubmit();true');
    await ready();
}
async function click(selector) {
    await until(() => evaluate('Boolean(document.querySelector(' + JSON.stringify(selector) + ') && !document.querySelector(' + JSON.stringify(selector) + ').disabled)'), 'controle habilitado');
    await evaluate('document.querySelector(' + JSON.stringify(selector) + ').click();true');
}
async function theme(value, resolved = value) {
    await evaluate('(()=>{const el=document.querySelector("select");el.value=' + JSON.stringify(value) + ';el.dispatchEvent(new Event("change",{bubbles:true}));return true})()');
    await until(() => evaluate('document.documentElement.dataset.theme===' + JSON.stringify(resolved)), 'tema aplicado');
}
async function fixture() {
    const value = await evaluate('(async()=>{const csrf=document.querySelector("meta[name=csrf-token]").content;'
        + 'const post=async(url,body)=>{const r=await fetch(url,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json","X-CSRF-TOKEN":csrf},body:JSON.stringify(body)});if(!r.ok)throw Error();return (await r.json()).data};'
        + 'const v=await post("/api/vaults",{name:"Cofre de interface A"});'
        + 'await post("/api/vaults/"+v.id+"/notes",{title:"Café",body:"Conteúdo sintético"});'
        + 'await post("/api/vaults/"+v.id+"/notes",{title:"Redes",body:"Outro texto"});return v.id})()');
    assert.ok(Number.isInteger(value));
    await click('.vault-sidebar > .button-subtle');
    await ready();
    await until(() => evaluate('document.querySelectorAll("nav[aria-label=Notas] button").length===2'), 'notas listadas');
}
async function contrast() {
    const ratio = await evaluate('(()=>{const cs=getComputedStyle(document.documentElement);'
        + 'const lum=x=>{const n=x.trim().replace("#","");const a=n.length===3?n.split("").map(c=>c+c):n.match(/../g);'
        + 'const rgb=a.map(c=>parseInt(c,16)/255).map(c=>c<=.04045?c/12.92:((c+.055)/1.055)**2.4);return .2126*rgb[0]+.7152*rgb[1]+.0722*rgb[2]};'
        + 'return [["--text","--bg"],["--muted","--panel"],["--muted","--panel-alt"],["--primary-text","--primary"],["--active-text","--active"],["--error","--bg"]]'
        + '.map(([a,b])=>{const x=lum(cs.getPropertyValue(a)),y=lum(cs.getPropertyValue(b));return (Math.max(x,y)+.05)/(Math.min(x,y)+.05)})})()');
    assert.ok(ratio.every(value => value >= 4.5), 'pares de texto selecionados com contraste mínimo 4,5:1');
}
try {
    const devtools = await until(async () => (await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).trim().split('\n'), 'Chrome inicializado');
    const list = await (await fetch('http://127.0.0.1:' + devtools[0] + '/json/list')).json();
    ws = new WebSocket(list.find(t => t.type === 'page').webSocketDebuggerUrl);
    await new Promise((resolve, reject) => {
        ws.addEventListener('open', resolve, { once: true });
        ws.addEventListener('error', reject, { once: true });
    });
    ws.addEventListener('message', event => {
        const message = JSON.parse(event.data);
        if (message.id) {
            const entry = pending.get(message.id);
            if (!entry) return;
            pending.delete(message.id);
            clearTimeout(entry.timer);
            if (message.error) entry.reject(new Error('Operação CDP recusada.'));
            else entry.resolve(message.result);
        } else if (message.method === 'Runtime.exceptionThrown') {
            jsErrors++;
        } else if (message.method === 'Network.responseReceived' && message.params.type === 'Document') {
            documentStatus = message.params.response.status;
        } else if (message.method === 'Network.loadingFailed') {
            networkFailures++;
        } else if (message.method === 'Fetch.requestPaused') {
            const event = message.params;
            const local = new URL(event.request.url).origin === base;
            if (!local) external.push('recurso externo');
            void send(local ? 'Fetch.continueRequest' : 'Fetch.failRequest',
                local ? { requestId: event.requestId } : { requestId: event.requestId, errorReason: 'BlockedByClient' }).catch(() => {});
        }
    });
    await send('Page.enable');
    await send('Runtime.enable');
    await send('Network.enable');
    await send('Emulation.setDeviceMetricsOverride', { width: 1280, height: 800, deviceScaleFactor: 1, mobile: false });
    await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: 'light' }] });
    await send('Fetch.enable', { patterns: [{ urlPattern: 'http*://*', requestStage: 'Request' }] });
    await login(credentials[0]);
    await theme('light'); await contrast();
    await theme('dark'); await contrast();
    await theme('system', 'light');
    await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: 'dark' }] });
    await until(() => evaluate('document.documentElement.dataset.theme==="dark"'), 'mudança do sistema');
    await theme('dark');
    await fixture();
    await click('nav[aria-label="Notas"] button:first-child');
    await until(() => evaluate('!!document.querySelector("textarea")'), 'nota carregada');
    await click('nav[aria-label="Notas"] button:last-child');
    await until(() => evaluate('document.querySelectorAll(".note-tab").length===2'), 'duas abas reais');
    await click('.note-tab:first-child button:first-child');
    await until(() => evaluate('document.querySelector(".note-title")?.value==="Café"'), 'retorno à primeira aba');
    await evaluate('(()=>{const el=document.querySelector("input[type=search]");el.value="Redes";el.dispatchEvent(new Event("input",{bubbles:true}));return true})()');
    await until(() => evaluate('document.querySelectorAll("nav[aria-label=Notas] button").length===1'), 'filtro local');
    await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
    await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
    assert.ok(await evaluate('document.activeElement!==document.body'), 'foco navegável por teclado');
    for (const width of [390, 320]) {
        await send('Emulation.setDeviceMetricsOverride', { width, height: 844, deviceScaleFactor: 1, mobile: true });
        assert.ok(await evaluate('document.documentElement.scrollWidth<=innerWidth+1 && !!document.querySelector("textarea") && !!document.querySelector("select")'), 'layout móvel');
    }
    await send('Emulation.setDeviceMetricsOverride', { width: 1280, height: 800, deviceScaleFactor: 1, mobile: false });
    await click('.logout');
    await until(() => evaluate('!!document.querySelector("#email")'), 'logout');
    await login(credentials[0]);
    assert.equal(await evaluate('document.querySelector("select").value'), 'dark');
    await click('.logout');
    await until(() => evaluate('!!document.querySelector("#email")'), 'segundo logout');
    await login(credentials[1]);
    assert.equal(await evaluate('document.querySelector("select").value'), 'system');
    assert.equal(await evaluate('document.body.textContent.includes("Cofre de interface A")'), false);
    await theme('light');
    assert.equal(external.length, 0, 'nenhuma requisição HTTP externa da aplicação');
    console.log('APROVADO: navegador real, login e novo login, três temas, preferência separada por conta, abas, filtro, teclado, contraste de pares selecionados, 390/320px e recursos locais.');
} catch (error) {
    // Registrar a falha do ensaio antes da limpeza, sem HTML ou credenciais.
    console.error('FALHA no ensaio: ' + (error instanceof Error ? error.message : 'erro inesperado'));
    if (ws?.readyState === WebSocket.OPEN) {
        try {
            const state = await evaluate('({origin:location.origin, path:location.pathname, ready:document.readyState, login:!!document.querySelector("#email"), shell:!!document.querySelector("#app"), mounted:!!document.querySelector("select"), busy:!!document.querySelector("main[aria-busy=true]")})');
            console.error('Diagnóstico redigido: ' + JSON.stringify({state, documentStatus, jsErrors, networkFailures, blocked:external.length}));
        } catch { console.error('Contexto do navegador indisponível para diagnóstico.'); }
    }
    throw error;
} finally {
    if (ws?.readyState === WebSocket.OPEN) {
        await Promise.race([send('Browser.close').catch(() => {}), delay(1000)]);
    }
    ws?.close();
    // Chrome possui subprocessos; sinalizar exclusivamente o grupo isolado criado acima.
    const stopGroup = (signal) => {
        if (!Number.isInteger(browser.pid) || browser.pid < 1) return;
        try { process.kill(-browser.pid, signal); }
        catch (error) { if (error.code !== 'ESRCH') throw error; }
    };
    stopGroup('SIGTERM');
    await Promise.race([exited, delay(3000)]);
    stopGroup('SIGKILL');
    await Promise.race([exited, delay(1000)]);
    await rm(profile, { recursive: true, force: true, maxRetries: 8, retryDelay: 250 });
}
