// Chrome/Chromium real via CDP, somente dados sintéticos em CI descartável.
import assert from 'node:assert/strict';
import { spawn, spawnSync } from 'node:child_process';
import { mkdir, mkdtemp, readFile, rm, writeFile } from 'node:fs/promises';
import { createHash } from 'node:crypto';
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
const evidenceDir = '.artifacts/evidencias/design-system';
const captures = [];
const measurements = [];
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
    await until(() => evaluate("!!document.querySelector('.theme-control select') && !document.querySelector('main[aria-busy=true]')"), 'aplicação pronta');
}
async function login(account, remember = true) {
    await send('Page.navigate', { url: base + '/login' });
    await until(() => evaluate("!!document.querySelector('#email')"), 'formulário de login');
    assert.equal(await evaluate('document.querySelector("#remember").checked'), true, 'Relembrar marcado no login novo');
    await evaluate('document.querySelector("#remember").checked=' + JSON.stringify(remember)
        + ';document.querySelector("#email").value=' + JSON.stringify(account.email)
        + ';document.querySelector("#password").value=' + JSON.stringify(account.password)
        + ';document.querySelector("form").requestSubmit();true');
    await ready();
    const { cookies } = await send('Network.getCookies', { urls: [base] });
    const session = cookies.find(cookie => cookie.name === 'cianita-session');
    assert.ok(session && session.httpOnly && session.sameSite === 'Lax', 'cookie de sessão protegido');
    assert.equal(session.session, !remember, 'persistência corresponde à escolha');
    if (remember) {
        assert.ok(session.expires > Date.now()/1000 && session.expires <= Date.now()/1000 + 30*86400 + 2,
            'prazo persistente limitado a 30 dias');
    }
}
async function click(selector) {
    await until(() => evaluate('Boolean(document.querySelector(' + JSON.stringify(selector) + ') && !document.querySelector(' + JSON.stringify(selector) + ').disabled)'), 'controle habilitado');
    await evaluate('(()=>{const el=document.querySelector(' + JSON.stringify(selector) + ');let p=el.parentElement;while(p){if(p.tagName==="DETAILS"&&!p.open)p.querySelector(":scope > summary").click();p=p.parentElement;}el.click();return true})()');
}
async function theme(value, resolved = value) {
    await evaluate('(()=>{const el=document.querySelector(".theme-control select");el.value=' + JSON.stringify(value) + ';el.dispatchEvent(new Event("change",{bubbles:true}));return true})()');
    await until(() => evaluate('document.documentElement.dataset.theme===' + JSON.stringify(resolved)), 'tema aplicado');
}
async function openHomeVault(name) {
    await until(() => evaluate('[...document.querySelectorAll(".home-vault-open")].some(x=>x.querySelector("span")?.textContent===' + JSON.stringify(name) + '&&!x.disabled)'), 'cofre na página inicial');
    await evaluate('[...document.querySelectorAll(".home-vault-open")].find(x=>x.querySelector("span")?.textContent===' + JSON.stringify(name) + ').click();true');
    await ready();
}
async function fixture() {
    const value = await evaluate('(async()=>{const csrf=document.querySelector("meta[name=csrf-token]").content;'
        + 'const post=async(url,body)=>{const r=await fetch(url,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json","X-CSRF-TOKEN":csrf},body:JSON.stringify(body)});if(!r.ok)throw Error();return (await r.json()).data};'
        + 'const v=await post("/api/vaults",{name:"Cofre de interface A"});'
        + 'await post("/api/vaults/"+v.id+"/notes",{title:"Café",body:"Conteúdo sintético"});'
        + 'await post("/api/vaults/"+v.id+"/notes",{title:"Redes",body:"Outro texto"});return v.id})()');
    assert.ok(Number.isInteger(value));
    await click('button[aria-label="Atualizar cofres"]');
    await ready();
    await openHomeVault('Cofre de interface A');
    await until(() => evaluate('document.querySelectorAll("nav[aria-label=Notas] [data-note-id]").length===2'), 'notas listadas');
}
function aclFixture(sql, expected) {
    const result = spawnSync('docker', ['compose', '-p', 'cianita', 'exec', '-T', 'db', 'sh', '-c',
        'exec psql -X -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -v owner="$1" -v member="$2"',
        'sh', credentials[0].email, credentials[1].email], { input: sql, encoding: 'utf8', timeout: 15000 });
    assert.equal(result.status, 0, 'mutação ACL da fixture');
    assert.ok(result.stdout.trim().endsWith(expected), 'exatamente uma concessão sintética alterada');
}

async function contrast(label) {
    const results = await evaluate(`(()=>{
        const root=getComputedStyle(document.documentElement);
        const rgb=s=>{
            s=s.trim();
            if(s.startsWith('#'))return s.slice(1).match(/../g).map(c=>parseInt(c,16));
            return s.match(/[\\d.]+/g).slice(0,3).map(Number);
        };
        const lum=s=>{const a=rgb(s).map(v=>v/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4);
            return .2126*a[0]+.7152*a[1]+.0722*a[2]};
        const ratio=(a,b)=>{const x=lum(a),y=lum(b);return (Math.max(x,y)+.05)/(Math.min(x,y)+.05)};
        const token=name=>root.getPropertyValue('--'+name);
        const surfaces=['bg','panel','panel-alt','active','input'];
        const text=[], nontext=[];
        for(const fg of ['text','muted','accent','active-text','success','warning','error'])
            for(const bg of surfaces)text.push(ratio(token(fg),token(bg)));
        for(const fg of ['border','focus'])for(const bg of surfaces)nontext.push(ratio(token(fg),token(bg)));
        for(const bg of ['primary','primary-hover']){
            text.push(ratio(token('primary-text'),token(bg)));
            for(const s of surfaces)nontext.push(ratio(token(bg),token(s)));
        }
        const background=el=>{
            for(let p=el;p;p=p.parentElement){
                const bg=getComputedStyle(p).backgroundColor;
                if(bg!=='rgba(0, 0, 0, 0)' && bg!=='transparent')return bg;
            }
            return root.backgroundColor;
        };
        const visible=el=>el.getClientRects().length>0;
        const actual=[...document.querySelectorAll('button,input:not([type=hidden]),textarea,select,.section-heading,.helper,.breadcrumb,.editor-subtitle,.status-bar span,.login-card h1,.login-card p,.brand')]
            .filter(visible).map(el=>({tag:el.tagName,classes:el.className,ratio:ratio(getComputedStyle(el).color,background(el))}));
        const borders=[...document.querySelectorAll('.login-form input,.theme-control select,.filter-label input,.layout-control select,.button-subtle:not(.icon-button),.library-filter')]
            .filter(el=>visible(el)&&!el.matches('.note-menu-content .button-subtle')).map(el=>ratio(getComputedStyle(el).borderTopColor,background(el.parentElement)));
        return {text:Math.min(...text),nontext:Math.min(...nontext),actual:Math.min(...actual.map(x=>x.ratio)),worst:actual.sort((a,b)=>a.ratio-b.ratio)[0]??null,border:borders.length?Math.min(...borders):null};
    })()`);
    assert.ok(results.text >= 4.5 && results.nontext >= 3, 'contraste dos tokens: ' + label);
    assert.ok(results.actual >= 4.5 && (results.border === null || results.border >= 3), 'contraste renderizado: ' + label + ' ' + JSON.stringify(results));
    measurements.push({ label, contrast: results });
    console.log('Contraste ' + label + ': ' + JSON.stringify(results));
}
async function viewport(width, height, mobile = false) {
    await send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile });
    await until(() => evaluate('innerWidth===' + width), 'viewport ' + width);
    assert.ok(await evaluate('document.documentElement.scrollWidth<=innerWidth+1'), 'sem overflow horizontal em ' + width + 'x' + height);
}
async function capture(name) {
    const image = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
    const bytes = Buffer.from(image.data, 'base64');
    assert.ok(bytes.length > 100 && bytes.subarray(1,4).toString() === 'PNG');
    await mkdir(evidenceDir, { recursive: true });
    await writeFile(join(evidenceDir, name + '.png'), bytes);
    const hash = createHash('sha256').update(bytes).digest('hex');
    captures.push({ name, bytes: bytes.length, sha256: hash });
    console.log('Captura sintética ' + name + ': ' + hash);
}
async function panel(name, open) {
    const selector = 'button[aria-controls="' + name + '-panel"]';
    const expected = String(open);
    if (await evaluate('document.querySelector(' + JSON.stringify(selector) + ').getAttribute("aria-expanded")') !== expected) await click(selector);
    await until(() => evaluate('document.querySelector(' + JSON.stringify(selector) + ').getAttribute("aria-expanded")===' + JSON.stringify(expected)
        + ' && Boolean(document.getElementById(' + JSON.stringify(name + '-panel') + ').getClientRects().length)===' + expected), 'painel ' + name);
}
async function keyboardDisclosure() {
    const selector = 'button[aria-controls="vault-panel"]';
    await panel('vault', true);
    // Teclado real: focar o skip link, avançar até o controle nativo.
    await evaluate('document.querySelector(".skip-link").focus();true');
    await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
    await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
    assert.ok(await evaluate('document.activeElement.matches(' + JSON.stringify(selector) + ') && getComputedStyle(document.activeElement).outlineStyle==="solid" && parseFloat(getComputedStyle(document.activeElement).outlineWidth)>=2'), 'foco visível no controle');
    await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13, nativeVirtualKeyCode: 13, text: '\r', unmodifiedText: '\r' });
    await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13, nativeVirtualKeyCode: 13 });
    await until(() => evaluate('document.querySelector(' + JSON.stringify(selector) + ').getAttribute("aria-expanded")==="false" && !document.querySelector("#vault-panel").getClientRects().length'), 'recolhido por teclado');
    assert.ok(await evaluate('document.activeElement.matches(' + JSON.stringify(selector) + ')'), 'foco permanece no acionador');
    // Espaço reabre o mesmo botão pela ativação nativa, sem .click() programático.
    await send('Input.dispatchKeyEvent', { type: 'keyDown', key: ' ', code: 'Space', windowsVirtualKeyCode: 32, nativeVirtualKeyCode: 32, text: ' ', unmodifiedText: ' ' });
    await send('Input.dispatchKeyEvent', { type: 'keyUp', key: ' ', code: 'Space', windowsVirtualKeyCode: 32, nativeVirtualKeyCode: 32 });
    await until(() => evaluate('document.querySelector(' + JSON.stringify(selector) + ').getAttribute("aria-expanded")==="true" && !!document.querySelector("#vault-panel").getClientRects().length'), 'reaberto por Espaço');
    assert.ok(await evaluate('document.activeElement.matches(' + JSON.stringify(selector) + ')'), 'foco após Espaço');
}
async function touchPanel(name, open) {
    const selector = 'button[aria-controls="' + name + '-panel"]';
    const point = await evaluate('(()=>{const el=document.querySelector(' + JSON.stringify(selector) + ');el.scrollIntoView({block:"center"});const r=el.getBoundingClientRect();return {x:r.left+r.width/2,y:r.top+r.height/2}})()');
    await send('Emulation.setTouchEmulationEnabled', { enabled: true, maxTouchPoints: 1 });
    try {
        await send('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [point] });
        await send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
        const expected = String(open);
        await until(() => evaluate('document.querySelector(' + JSON.stringify(selector) + ').getAttribute("aria-expanded")===' + JSON.stringify(expected) + ' && Boolean(document.getElementById(' + JSON.stringify(name + '-panel') + ').getClientRects().length)===' + expected), 'acionamento por toque ' + name);
    } finally {
        await send('Emulation.setTouchEmulationEnabled', { enabled: false });
    }
}

try {
    const devtools = await until(async () => (await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).trim().split('\n'), 'Chrome inicializado', 30000);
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
    // Login sem credenciais na tela, antes da autenticação.
    await send('Page.navigate', { url: base + '/login' });
    await until(() => evaluate('!!document.querySelector("#email") && document.readyState==="complete"'), 'login inicial');
    assert.ok(await evaluate('document.querySelector("#remember").checked && document.querySelectorAll(".login-links a").length === 2'), 'escolha marcada e dois links');
    assert.equal(await evaluate('document.querySelector(".login-links a").href'), 'https://caiotomaza.github.io/projetos/cianita/');
    assert.equal(await evaluate('document.querySelector(".login-links a:last-child").href'), 'https://github.com/caiotomaza/cianita');
    await contrast('login-claro');
    await capture('login-claro-1280');
    await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: 'dark' }] });
    await contrast('login-escuro');
    await viewport(320, 640, true);
    await capture('login-escuro-320');
    await viewport(1280, 800);
    await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: 'light' }] });
    const loginStarted = performance.now();
    await login(credentials[0]);
    measurements.push({label:'login-laboratorio', durationMs: Math.round(performance.now()-loginStarted)});
    await click('a[href="/admin/accounts"]');
    await until(() => evaluate('!!document.querySelector("#admin-main")'), 'administração separada');
    await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
    await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
    assert.ok(await evaluate('document.activeElement!==document.body'), 'teclado na administração');
    await viewport(320,640,true);
    assert.ok(await evaluate('document.documentElement.scrollWidth<=innerWidth+1'), 'administração reflow');
    await evaluate('document.querySelector("#new-name").value="Conta de administração sintética";document.querySelector("#new-email").value="admin-fixture@example.invalid";document.querySelector("#new-password").value="senha-sintetica-ci";document.querySelector("#new-confirm").value="senha-sintetica-ci";document.querySelector(".account-form").requestSubmit();true');
    await until(() => evaluate('document.querySelector("[role=status]")?.textContent.includes("Conta criada")'), 'criação administrativa');
    await evaluate('document.querySelector("#new-name").value="Duplicada";document.querySelector("#new-email").value="admin-fixture@example.invalid";document.querySelector("#new-password").value="senha-sintetica-ci";document.querySelector("#new-confirm").value="senha-sintetica-ci";document.querySelector(".account-form").requestSubmit();true');
    await until(() => evaluate('document.querySelector("[role=alert]")?.textContent.includes("E-mail já utilizado")'), 'erro de duplicidade');
    await evaluate('(()=>{const record=[...document.querySelectorAll(".account-record")].find(x=>x.textContent.includes("Conta de administração sintética"));record.querySelector("form[action$=deactivate]").requestSubmit();return true})()');
    await until(() => evaluate('document.querySelector("[role=status]")?.textContent.includes("Conta desativada")'), 'desativação administrativa');
    await evaluate('(()=>{const record=[...document.querySelectorAll(".account-record")].find(x=>x.textContent.includes("Conta de administração sintética"));record.querySelector("form[action$=reactivate]").requestSubmit();return true})()');
    await until(() => evaluate('document.querySelector("[role=status]")?.textContent.includes("Conta reativada")'), 'reativação administrativa');
    await click('a[href="/"]');
    await ready();
    await viewport(1280,800);
    await click('a[href="/groups"]');
    await until(() => evaluate('!!document.querySelector("#groups-main")'), 'gestão de grupos');
    await evaluate('document.querySelector("#group-name").value="Grupo de interface";document.querySelector("#group-name").form.requestSubmit();true');
    await until(() => evaluate('document.querySelector("#selected-group")?.textContent==="Grupo de interface"'), 'grupo criado no navegador');
    await evaluate('document.querySelector("#group-email").value=' + JSON.stringify(credentials[1].email)
        + ';document.querySelector("#group-email").form.requestSubmit();true');
    await until(() => evaluate('document.querySelector("[role=status]")?.textContent.includes("Operação concluída")'), 'convite criado no navegador');
    await click('a[href="/"]');
    await ready();
    await theme('light'); await contrast('workspace-claro');
    await theme('dark'); await contrast('workspace-escuro');
    await theme('system', 'light');
    await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: 'dark' }] });
    await until(() => evaluate('document.documentElement.dataset.theme==="dark"'), 'mudança do sistema');
    await theme('dark');
    await fixture();
    await keyboardDisclosure();
    await click('a[href$="/folders"]');
    await until(() => evaluate('!!document.querySelector("#folders-main")'), 'organização por pasta');
    await evaluate('document.querySelector("#folder-name").value="Pasta sintética";document.querySelector("#folder-name").form.requestSubmit();true');
    await until(() => evaluate('document.querySelector("[role=status]")?.textContent.includes("Pasta criada")'), 'pasta criada');
    await evaluate('(()=>{const input=document.querySelector("input[id^=rename-]");input.value="Pasta renomeada";input.form.requestSubmit();return true})()');
    await until(() => evaluate('!!document.querySelector("#folder-preview")'), 'prévia de renomeação');
    await click('#folder-preview button');
    await until(() => evaluate('!!document.querySelector("#folders-main") && document.querySelector("[data-folder-id] h3")?.textContent.includes("Pasta renomeada")'), 'renomeação confirmada');
    await click('a[href="/"]');
    await ready();
    await openHomeVault('Cofre de interface A');
    await until(() => evaluate('document.querySelectorAll("nav[aria-label=Notas] [data-note-id]").length===2'), 'notas do cofre');
    const openStarted = performance.now();
    await click('nav[aria-label="Notas"] [data-note-id]');
    await until(() => evaluate('!!document.querySelector(".markdown-rendered") && !document.querySelector("main[aria-busy=true]")'), 'nota carregada em leitura');
    await click('button[aria-label="Editar Markdown"]');
    await until(() => evaluate('!!document.querySelector("textarea")'), 'modo fonte');
    measurements.push({label:'abrir-nota-laboratorio',durationMs:Math.round(performance.now()-openStarted)});
    await contrast('nota-escura');
    await viewport(1440, 900);
    const normalWidth = await evaluate('document.querySelector("#vault-panel").getBoundingClientRect().width');
    await evaluate('(()=>{const el=document.querySelector(".panel-width-control select");el.value="wide";el.dispatchEvent(new Event("change",{bubbles:true}));return true})()');
    await until(() => evaluate('document.querySelector("#vault-panel").getBoundingClientRect().width>' + normalWidth), 'largura de painel ajustável');
    await evaluate('(()=>{const el=document.querySelector(".panel-width-control select");el.value="normal";el.dispatchEvent(new Event("change",{bubbles:true}));return true})()');
    await evaluate('(()=>{const el=document.querySelector(".reading-width-control select");el.value="wide";el.dispatchEvent(new Event("change",{bubbles:true}));return true})()');
    await until(() => evaluate('getComputedStyle(document.querySelector(".editor")).getPropertyValue("--read-width").trim()==="88ch"'), 'largura de leitura ajustável');
    await evaluate('(()=>{const el=document.querySelector(".reading-width-control select");el.value="normal";el.dispatchEvent(new Event("change",{bubbles:true}));return true})()');
    await capture('workspace-escuro-1440');
    await theme('light'); await contrast('nota-clara');
    await capture('workspace-claro-1440');
    await theme('dark');
    assert.ok(await evaluate('document.querySelector(".editor-top .button-primary").disabled'), 'salvar desabilitado sem alterações');
    await evaluate('(()=>{const el=document.querySelector("textarea");el.value="Texto sintético atualizado";el.dispatchEvent(new Event("input",{bubbles:true}));return true})()');
    await until(() => evaluate('!document.querySelector(".editor-top .button-primary").disabled && document.querySelector(".status-warning")?.textContent.includes("não salvas")'), 'rascunho não salvo');
    const saveStarted = performance.now();
    await click('.editor-top .button-primary');
    await until(() => evaluate('document.querySelector(".status-success")?.textContent==="Alterações salvas" && document.querySelector(".editor-top .button-primary").disabled'), 'salvamento confirmado');
    await click('button[aria-label="Histórico de versões"]');
    await until(() => evaluate('document.querySelectorAll(".history-list button").length===2'), 'duas revisões de conteúdo reais');
    await click('.history-list button:last-child');
    await until(() => evaluate('document.querySelector(".history-preview pre")?.textContent==="Conteúdo sintético"'), 'versão histórica preservada');
    await click('button[aria-label="Fechar histórico"]');
    measurements.push({label:'salvar-nota-laboratorio',durationMs:Math.round(performance.now()-saveStarted)});
    await click('nav[aria-label="Notas"] [data-note-id]:last-child');
    await until(() => evaluate('document.querySelectorAll(".note-tab").length===2'), 'duas abas reais');
    await click('.note-tab:first-child button:first-child');
    await until(() => evaluate('document.querySelector(".note-title")?.value==="Café" && !document.querySelector("main[aria-busy=true]")'), 'retorno à primeira aba');
    await click('button[aria-label="Editar Markdown"]');
    await click('button[aria-label="Filtrar arquivos"]');
    await evaluate('(()=>{const el=document.querySelector("#library-filter input");el.value="Redes";el.dispatchEvent(new Event("input",{bubbles:true}));return true})()');
    await until(() => evaluate('document.querySelectorAll("nav[aria-label=Notas] [data-note-id]").length===1'), 'filtro local');
    await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
    await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
    assert.ok(await evaluate('document.activeElement!==document.body'), 'foco navegável por teclado');
    for (const [width,height] of [[1440,900],[1024,768],[768,1024],[375,812],[320,640],[812,375],[640,320]]) {
        await viewport(width,height,width<=896);
        assert.ok(await evaluate('!!document.querySelector("textarea") && !!document.querySelector(".theme-control select")'), 'layout mantém controles');
    }
    await viewport(375,812,true);
    await panel('vault',false);
    assert.ok(await evaluate('document.querySelector("textarea").getBoundingClientRect().width>300 && document.querySelector("button[aria-controls=vault-panel]").getBoundingClientRect().height>=44'), 'editor e alvo tátil em mobile');
    await evaluate('window.scrollTo(0,0);true');
    await capture('workspace-escuro-375');
    await touchPanel('vault',true);
    await click('button[aria-label="Pesquisar"]');
    assert.ok(await evaluate('!document.querySelector("#notes-panel").getClientRects().length && !!document.querySelector(".library-search").getClientRects().length'), 'pesquisa substitui a árvore no mesmo painel');
    await click('button[aria-label="Explorador"]');
    await touchPanel('vault',false);
    await viewport(320,640,true);
    await capture('workspace-escuro-320');
    // Reflow em 320/640 CSS px: equivalente geométrico; não é zoom real da interface do navegador.
    // Escalonamento de texto no documento a 200%, separado da ampliação do navegador.
    await viewport(640,480,true);
    await evaluate('document.documentElement.style.fontSize="200%";true');
    assert.ok(await evaluate('document.documentElement.scrollWidth<=innerWidth+1 && parseFloat(getComputedStyle(document.querySelector("textarea")).fontSize)>=32'), 'texto 200% e reflow');
    await evaluate('document.documentElement.style.removeProperty("font-size");true');
    await viewport(1280,800);
    await panel('vault',true);
    // Criar a nota em descendente de ancestral privado antes de compartilhar.
    await evaluate('(async()=>{const v=(await (await fetch("/api/vaults")).json()).data.find(v=>v.name==="Cofre de interface A");const csrf=document.querySelector("meta[name=csrf-token]").content;const tree=(await (await fetch("/api/vaults/"+v.id+"/folders")).json()).data;const parent=tree.folders.find(f=>f.name==="Pasta renomeada");const post=async(url,body)=>{const r=await fetch(url,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json","X-CSRF-TOKEN":csrf},body:JSON.stringify(body)});if(!r.ok)throw Error();return (await r.json()).data};const shared=await post("/api/vaults/"+v.id+"/folders",{folder_name:"Compartilhada no navegador",parent_id:parent.id,tree_version:tree.tree_version});await post("/api/vaults/"+v.id+"/notes",{title:"Nota da subárvore",body:"Conteúdo autorizado",folder_id:shared.id});return true})()');
    await click('.logout');
    await until(() => evaluate('!!document.querySelector("#email")'), 'logout');
    await login(credentials[0]);
    assert.equal(await evaluate('document.querySelector(".theme-control select").value'), 'dark');
    assert.ok(await evaluate('!!document.querySelector(".vault-home") && !document.querySelector(".note-title")'), 'login retorna aos cofres');
    await click('.logout');
    await until(() => evaluate('!!document.querySelector("#email")'), 'segundo logout');
    await viewport(375,812,true);
    await login(credentials[1], false);
    assert.equal(await evaluate('document.querySelector(".theme-control select").value'), 'system');
    assert.ok(await evaluate('!!document.querySelector(".vault-home") && !document.querySelector("#vault-panel")'), 'mobile inicia na página de cofres');
    assert.equal(await evaluate('document.body.textContent.includes("Cofre de interface A")'), false);
    assert.equal(await evaluate('!!document.querySelector(' + JSON.stringify('a[href="/admin/accounts"]') + ')'), false, 'usuário comum sem link administrativo');
    const deniedAdmin = await evaluate('(async()=> (await fetch("/admin/accounts",{headers:{Accept:"application/json"}})).status)()');
    assert.equal(deniedAdmin,403,'usuário comum negado pelo servidor');
    await theme('light');
    assert.equal(external.length, 0, 'nenhuma requisição HTTP externa da aplicação');
    await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
    assert.equal(await evaluate('getComputedStyle(document.documentElement).getPropertyValue("--duration-fast").trim()'), '0ms');
    const assets = await evaluate('(()=>{const e=performance.getEntriesByType("resource").filter(x=>new URL(x.name).pathname.startsWith("/build/assets/"));return {count:e.length,decodedBytes:e.reduce((s,x)=>s+x.decodedBodySize,0),transferBytes:e.reduce((s,x)=>s+x.transferSize,0)}})()');
    assert.ok(assets.count > 0 && assets.decodedBytes > 0, 'medida de assets versionados');
    measurements.push({label:'assets-navegacao-laboratorio',...assets});
    await click('a[href="/groups"]');
    await until(() => evaluate('!!document.querySelector("button[name=decision][value=accept]")'), 'convite individual recebido');
    await click('button[name=decision][value=accept]');
    await until(() => evaluate('!!document.querySelector("#my-groups") && [...document.querySelectorAll("a")].some(x=>x.textContent==="Grupo de interface")'), 'aceite de convite');
    await click('section[aria-labelledby="my-groups"] a');
    await until(() => evaluate('document.querySelector("#selected-group")?.textContent==="Grupo de interface"'), 'grupo acessível ao membro');
    assert.ok(await evaluate('document.body.textContent.includes("Nenhum cofre acessível neste espaço.")'), 'grupo sem acesso implícito');
    await click('a[href="/"]');
    await ready();
    aclFixture(`INSERT INTO acl_grants(vault_id,folder_id,user_id,issuer_id,role,created_at,updated_at)
        SELECT v.id,f.id,u.id,o.id,'viewer',now(),now()
        FROM vaults v JOIN folders f ON f.vault_id=v.id JOIN users o ON o.id=v.owner_id CROSS JOIN users u
        WHERE v.name='Cofre de interface A' AND f.name='Compartilhada no navegador' AND o.email=:'owner' AND u.email=:'member';`, 'INSERT 0 1');
    await click('button[aria-label="Atualizar cofres"]');
    await ready();
    await viewport(1280,800);
    await click('.home-group[aria-label="Compartilhados comigo"] .home-vault-open');
    await until(() => evaluate('document.querySelectorAll("nav[aria-label=Notas] [data-note-id]").length===1 && document.querySelector("nav[aria-label=Notas] [data-note-id]").textContent==="Nota da subárvore"'), 'entrada granular');
    assert.equal(await evaluate('document.body.textContent.includes("Cofre de interface A") || document.body.textContent.includes("Pasta renomeada") || document.body.textContent.includes("Redes")'),false,'ancestral e irmãos ocultos');
    await click('nav[aria-label="Notas"] [data-note-id]');
    await until(() => evaluate('!!document.querySelector(".markdown-rendered") && !document.querySelector("main[aria-busy=true]")'), 'leitura granular');
    await click('button[aria-label="Editar Markdown"]');
    await until(() => evaluate('document.querySelector("textarea")?.value==="Conteúdo autorizado" && document.querySelector("textarea").readOnly'), 'leitura autorizada sem escrita');
    await click('a[href$="/folders"]');
    await until(() => evaluate('!!document.querySelector("#folders-main")'), 'árvore compartilhada');
    assert.equal(await evaluate('document.body.textContent.includes("Pasta renomeada") || document.body.textContent.includes("Cofre de interface A")'),false,'breadcrumb privado oculto');
    await click('a[href="/"]');
    await ready();
    aclFixture(`UPDATE acl_grants SET revoked_at=now(),updated_at=now()
        WHERE revoked_at IS NULL AND user_id=(SELECT id FROM users WHERE email=:'member')
          AND issuer_id=(SELECT id FROM users WHERE email=:'owner');`, 'UPDATE 1');
    await click('button[aria-label="Atualizar cofres"]');
    await ready();
    await until(() => evaluate('!document.querySelector(".home-vault-open") && !document.querySelector("textarea")'), 'revogação remove contexto');
    console.log('APROVADO: entrada de subárvore, ancestral e irmãos ocultos, leitor sem edição e revogação no navegador.');
    await mkdir(evidenceDir,{recursive:true});
    const manifestPath = join(evidenceDir, 'manifesto.json');
    const manifest = { timestamp:new Date().toISOString(), sha:process.env.GITHUB_SHA??null, run:process.env.GITHUB_RUN_ID??null, browser:await send('Browser.getVersion'), captures, measurements };
    await writeFile(manifestPath, JSON.stringify(manifest, null, 2) + '\n');
    const persisted = JSON.parse(await readFile(manifestPath, 'utf8'));
    assert.deepEqual(persisted, manifest, 'manifesto JSON válido e íntegro');
    for (const capture of persisted.captures) {
        const bytes = await readFile(join(evidenceDir, capture.name + '.png'));
        assert.equal(bytes.length, capture.bytes, 'tamanho da captura');
        assert.equal(createHash('sha256').update(bytes).digest('hex'), capture.sha256, 'SHA-256 da captura');
    }
    console.log('Manifesto JSON validado e SHA-256 conferido para ' + persisted.captures.length + ' capturas.');
    console.log('Medições sintéticas (sem metas de campo): ' + JSON.stringify(measurements));
    console.log('APROVADO: navegador real, login, três temas, preferência por conta, abas, filtro, teclado, foco, contraste de tokens e elementos, salvamento, painéis, viewports e recursos locais.');
} catch (error) {
    // Registrar a falha do ensaio antes da limpeza, sem HTML ou credenciais.
    console.error('FALHA no ensaio: ' + (error instanceof Error ? error.message : 'erro inesperado'));
    if (ws?.readyState === WebSocket.OPEN) {
        try {
            const state = await evaluate('({origin:location.origin, path:location.pathname, ready:document.readyState, login:!!document.querySelector("#email"), shell:!!document.querySelector("#app"), mounted:!!document.querySelector(".theme-control select"), busy:!!document.querySelector("main[aria-busy=true]")})');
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
