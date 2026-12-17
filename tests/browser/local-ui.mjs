// Edge local com assets HTTP reais e respostas sintéticas. Nenhuma chamada de API chega à instância.
import fs from 'node:fs';
import { spawn, execFileSync } from 'node:child_process';
import path from 'node:path';
import assert from 'node:assert/strict';

const dir = path.resolve('.artifacts/evidencias');
const profile = fs.mkdtempSync(path.resolve('.artifacts/edge-ui-'));
const manifest = JSON.parse(execFileSync('docker', ['compose','-p','cianita','exec','-T','app','cat','public/build/manifest.json']));
const entry = manifest['resources/js/app.ts'];
const css = [manifest['resources/css/app.css'].file,...entry.css];
const html = '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="synthetic"><meta name="cianita-account" content="1"><meta name="cianita-admin" content="1"><meta name="cianita-name" content="Ana"><meta name="editor-style-nonce" content="MDEyMzQ1Njc4OWFiY2RlZg==">' +
    css.map(file => '<link rel="stylesheet" href="/build/'+file+'">').join('') +
    '<div id="app"></div><script type="module" src="/build/'+entry.file+'"></script>';
const edge = spawn('C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
    ['--headless=new','--disable-gpu','--no-first-run','--no-default-browser-check','--disable-background-networking','--user-data-dir='+profile,'--remote-debugging-port=0','about:blank'],
    { windowsHide:true, stdio:'ignore' });
const wait = n => new Promise(r => setTimeout(r,n));
let ws;
try {
    for(let i=0;i<100&&!fs.existsSync(profile+'/DevToolsActivePort');i++) await wait(100);
    const port=fs.readFileSync(profile+'/DevToolsActivePort','utf8').split('\n')[0].trim();
    const tabs=await (await fetch('http://127.0.0.1:'+port+'/json')).json();
    ws=new WebSocket(tabs.find(t=>t.type==='page').webSocketDebuggerUrl);
    await new Promise(r=>ws.onopen=r);
    let id=0;
    const pending=new Map(), errors=[];
    function call(method,params={}) {
        return new Promise((resolve,reject)=>{
            pending.set(++id,{resolve,reject});
            ws.send(JSON.stringify({id,method,params}));
        });
    }
    ws.onmessage=e=>{
        const {id,method,params,result,error}=JSON.parse(e.data);
        if(id) {
            const p=pending.get(id);
            pending.delete(id);
            if(error) p.reject(Error(error.message)); else p.resolve(result);
        } else if(method==='Fetch.requestPaused') {
            const requestId=params.requestId;
            const url=new URL(params.request.url);
            if(url.pathname==='/ui-fixture') void call('Fetch.fulfillRequest',{requestId,responseCode:200,responseHeaders:[{name:'Content-Type',value:'text/html; charset=utf-8'}],body:Buffer.from(html).toString('base64')});
            else if(url.origin==='http://127.0.0.1:8080' && url.pathname.startsWith('/build/')) void call('Fetch.continueRequest',{requestId});
            else void call('Fetch.failRequest',{requestId,errorReason:'BlockedByClient'});
        } else if(method==='Runtime.exceptionThrown') errors.push(params.exceptionDetails.exception?.description);
    };
    await call('Runtime.enable');
    await call('Page.enable');
    await call('Network.setCacheDisabled',{cacheDisabled:true});
    await call('Fetch.enable',{patterns:[{urlPattern:'*'}]});
    function fixtures(){
        const vault={id:1,name:'Projetos',owner_id:1,can_edit:true,access_role:'owner',access_origin:'owned'};
        const user={id:1,name:'Ana Lima',username:'ana.lima',is_active:true,is_instance_admin:true,storage_limit_bytes:10737418240,storage_used_bytes:500000,last_login_at:'2026-12-17T15:30:00Z'};
        const rows=[{operation:'a',name:'Pesquisa.zip',direction:'Upload',status:'done',processed:140,total:140,size:1382024},
            {operation:'b',name:'Arquivo.zip',direction:'Download',status:'done',processed:2,total:2,size:1500000000},
            {operation:'c',name:'Notas.zip',direction:'Upload',status:'cancelled',processed:35,total:100,size:500000}];
        window.fetch=async url=>{
            let data=url.endsWith('/vaults')?[vault]:url.endsWith('/transfers')?rows:[];
            if(url.endsWith('/cancel')) window.cancelled=true;
            return new Response(JSON.stringify(url.endsWith('/directory')?{users:[user,{...user,id:2,name:'Bia Souza',username:'bia',storage_limit_bytes:0,is_instance_admin:false}],groups:[],members:[]}:{data}),{headers:{'Content-Type':'application/json','X-Cianita-Account':'1'}});
        };
        XMLHttpRequest.prototype.send=function(){ this.upload.onprogress?.({lengthComputable:true,loaded:74,total:100}); };
        XMLHttpRequest.prototype.abort=function(){this.onabort?.();};
        window.$=s=>document.querySelector(s);
        window.all=s=>Array.from(document.querySelectorAll(s));
        window.dims=e=>[e.offsetLeft,e.offsetWidth,e.offsetHeight,e.scrollWidth];
        window.nav=()=>all('.space-nav button');
        window.openNav=()=>{if(!nav()[0].offsetHeight) $('.space-mobile-nav').click();};
    }
    await call('Page.addScriptToEvaluateOnNewDocument',{source:'('+fixtures.toString()+')()'});
    async function run(fn){
        const a=await call('Runtime.evaluate',{expression:'('+fn.toString()+')()',awaitPromise:true,returnByValue:true});
        if(a.exceptionDetails)throw Error(a.exceptionDetails.exception?.description);
        return a.result.value;
    }
    const shot=async name=>fs.writeFileSync(path.join(dir,name+'.png'),Buffer.from((await call('Page.captureScreenshot')).data,'base64'));
    for(const width of process.argv.slice(2).map(Number).concat(process.argv.length===2?[1360,1024,390]:[])){
        for(const theme of ['light','dark']){
            const key='r42-'+width+'-'+theme;
            await call('Emulation.setDeviceMetricsOverride',{width,height:820,deviceScaleFactor:1,mobile:width<768});
            await call('Page.navigate',{url:'http://127.0.0.1:8080/ui-fixture?'+key});
            await wait(550);
            await run(()=>document.querySelector('[aria-label="Lista"]').click());
            await run(theme==='dark'?()=>document.documentElement.dataset.theme='dark':()=>document.documentElement.dataset.theme='light');
            await wait(180);
            const home=await run(()=>({row:dims($('.space-item')),head:dims($('.space-table-header')),filter:dims($('.space-filters'))}));
            await shot(key+'-home');
            const navData=await run(async()=>{
                const tick=()=>new Promise(r=>setTimeout(r,60));
                const result=[];
                for(let i=0;i<6;i++){
                    openNav(); await tick();
                    const item=nav().at(-1); item.focus();
                    result.push([nav()[0].offsetHeight,item.offsetHeight,item.lastElementChild.offsetHeight,item.getBoundingClientRect().right,$('.space-sidebar').getBoundingClientRect().right]);
                    (i%2?nav()[0]:item).click(); await tick();
                }
                openNav();await tick();nav().at(-1).click();
                return result;
            });
            await wait(220);
            const transfers=await run(()=>({row:dims($('.transfers article')),head:dims($('.transfers .space-table-header')),filter:dims($('.space-filters')),text:$('.transfers').innerText,progress:all('.transfer-progress span').map(dims),overflow:document.body.scrollWidth-innerWidth}));
            console.log(key,JSON.stringify({home,nav:navData.slice(0,2),transfers}));
            await shot(key+'-transfers');
            const actions=await run(async()=>{
                const tick=()=>new Promise(r=>setTimeout(r,80));
                const select=$('.space-filters select');
                const orders=[];
                for(const value of ['name','type','size','progress']){
                    select.value=value;select.dispatchEvent(new Event('change'));await tick();
                    const names=()=>all('.transfers article button.space-item-name').map(e=>e.innerText);
                    const first=names();$('.space-filters button').click();await tick();
                    orders.push([first,names()]);$('.space-filters button').click();await tick();
                }
                const row=$('.transfers article');row.focus();
                row.dispatchEvent(new KeyboardEvent('keydown',{key:'ArrowDown',bubbles:true}));await tick();
                const moved=document.activeElement===row.nextElementSibling;
                row.dispatchEvent(new MouseEvent('contextmenu',{bubbles:true,clientX:180,clientY:180}));await tick();
                const menu=document.body.innerText.includes('Copiar nome');
                document.activeElement.dispatchEvent(new KeyboardEvent('keydown',{key:'Escape',bubbles:true}));await tick();
                $('.space-selection button')?.click();await tick();
                openNav();await tick();nav()[0].click();await tick();
                const input=$('input[accept*=".zip"]'),dt=new DataTransfer();
                dt.items.add(new File(['synthetic'],'Teste.zip',{type:'application/zip'}));
                input.files=dt.files;input.dispatchEvent(new Event('change'));await tick();
                openNav();await tick();nav().at(-1).click();await tick();
                const cancel=$('[aria-label="Cancelar Teste.zip"]');
                cancel?.click();await tick();
                return {orders,moved,menu,cancel:!!cancel && !!window.cancelled};
            });
            console.log(JSON.stringify(actions));
            await run(async()=>{
                openNav();await new Promise(r=>setTimeout(r,100));
                $('.space-profile-trigger').click();await new Promise(r=>setTimeout(r,100));
                all('.space-profile-actions button').find(e=>e.innerText.includes('Configurações')).click();
                await new Promise(r=>setTimeout(r,120));
                all('dialog button').find(e=>e.textContent.trim()==='Contas').click();
            });
            await wait(300);
            const accounts=await run(()=>({headers:all('.account-list th').map(dims),cells:all('.account-list tbody tr:first-child td').map(dims),text:$('.account-list')?.innerText,tools:dims($('.directory-toolbar .identity-tools')),scroll:dims($('.directory-scroll'))}));
            console.log(JSON.stringify(accounts));await shot(key+'-accounts');
            assert.equal(home.row[2],transfers.row[2]);
            assert.equal(accounts.cells.length,7);
            assert.deepEqual(accounts.headers.map(x=>x.slice(0,2)),accounts.cells.map(x=>x.slice(0,2)));
        }
    }
    assert.deepEqual(errors,[]);
}finally{ws?.close();edge.kill();}
