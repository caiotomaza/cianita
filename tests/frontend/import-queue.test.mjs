import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { appendImportRows, importRowProgress, collectDirectoryEntries, collectDroppedDirectory, createImportPanelTimers, droppedJobs, folderJobs, importPlanWait, makeImportRows, runImportQueue, zipJob } from '../../resources/js/features/vaults/import-queue.ts';
const zip = name => new File(['abc'], name, {type:'application/zip'});
const relative = (path) => Object.assign(new File(['note'],path.split('/').at(-1)), {webkitRelativePath:path});
test('ZIP múltiplo: nome original na fila, nome lógico sem extensão e formato inválido discriminado', () => {
    const jobs = [zip('A.zip'),zip('B.ZIP'),zip('C.md')].map(zipJob);
    assert.deepEqual(jobs.map(j=>[j.name,j.kind]),[['A','zip'],['B','zip'],['C.md','invalid']]);
    assert.deepEqual(makeImportRows(jobs).map(r=>[r.name,r.status,r.total]),[['A.zip','queued',null],['B.ZIP','queued',null],['C.md','queued',null]]);
});
test('fallback separa raízes e mantém caminhos, exclui .obsidian e avisa sobre vazios', async () => {
    const jobs=folderJobs([relative('A/P/a.md'),relative('B/b.pdf'),relative('A/.obsidian/settings.json')]);
    assert.deepEqual(jobs.map(j=>j.name),['A','B']);
    assert.ok(jobs.every(j=>j.incompleteTree));
    assert.deepEqual((await jobs[0].collect()).map(e=>[e.path,e.kind]),[['P','directory'],['P/a.md','file']]);
    assert.deepEqual((await jobs[1].collect()).map(e=>e.path),['b.pdf']);
});
test('seleção direta preserva diretório vazio', async () => {
    const root={name:'A',kind:'directory',async *values(){yield {name:'Vazio',kind:'directory',async *values(){}};yield {name:'.obsidian',kind:'directory',async *values(){throw Error('não ler');}};yield {name:'a.md',kind:'file',getFile:async()=>relative('A/a.md')};}};
    assert.deepEqual((await collectDirectoryEntries(root)).map(e=>[e.path,e.kind]),[['Vazio','directory'],['a.md','file']]);
});
test('arrastar diretório lê todos os lotes (mais de 100 entradas), preserva vazio e não lê configuração', async () => {
    const dir=(name, batches)=>({name,isDirectory:true,createReader(){let index=0;return {readEntries(ok){ok(batches[index++]??[]);}};}});
    const file=i=>({name:`f${i}.md`,isFile:true,file(ok){ok(new File(['x'],this.name));}});
    const root=dir('A',[Array.from({length:100},(_,i)=>file(i)),[file(100),dir('Vazio',[]),dir('.obsidian',[])]]);
    const entries=await collectDroppedDirectory(root);
    assert.equal(entries.length,102);
    assert.ok(entries.some(e=>e.path==='Vazio'&&e.kind==='directory'));
    assert.ok(entries.some(e=>e.path==='f100.md'));
    const jobs=droppedJobs({items:[{kind:'file',webkitGetAsEntry:()=>root},{kind:'file',webkitGetAsEntry:()=>null,getAsFile:()=>zip('B.zip')},{kind:'string'}],files:[]});
    assert.deepEqual(jobs.map(j=>[j.name,j.kind]),[['A','folder'],['B','zip']]);
    assert.equal((await jobs[0].collect()).length,102);
});
test('fila sequencial mantém estado em andamento e só inicia próximo após confirmação', async () => {
    const jobs=[zip('A.zip'),zip('B.zip')].map(zipJob), rows=makeImportRows(jobs); let release;
    const gate=new Promise(resolve=>{release=resolve});const seen=[];
    const execution=runImportQueue(jobs,rows,()=>false,async(job,row)=>{seen.push(job.name);if(job.name==='A')await gate;row.status='done';return true;});
    assert.deepEqual(seen,['A']);assert.deepEqual(rows.map(r=>r.status),['running','queued']);
    release();await execution;assert.deepEqual(seen,['A','B']);assert.ok(rows.every(r=>r.status==='done'));
});
test('parar ou resposta incerta nunca inicia próximos itens', async () => {
    const jobs=[zip('A.zip'),zip('B.zip'),zip('C.zip')].map(zipJob);
    for (const stop of [true,false]) {
        const rows=makeImportRows(jobs);let calls=0;let stopped=false;
        await runImportQueue(jobs,rows,()=>stopped,async(_job,row)=>{calls++;row.status=stop?'done':'failed';stopped=stop;return stop;});
        assert.equal(calls,1);assert.deepEqual(rows.map(r=>r.status),[stop?'done':'failed','cancelled','cancelled']);
    }
});
test('rate budget local não enfraquece o limite de três planos por minuto', () => {
    const starts=[0,1000,2000];assert.equal(importPlanWait(starts,3000),58000);assert.equal(importPlanWait(starts,61000),0);assert.deepEqual(starts,[1000,2000]);
});
test('painel conclui: minimiza em 5 s e fecha 15 s depois; callback antigo não fecha nova fila', () => {
    let serial=0;const callbacks=new Map();const events=[];
    const timer=createImportPanelTimers((fn,ms)=>{callbacks.set(++serial,{fn,ms});return serial;},id=>callbacks.delete(id));
    timer.complete(()=>events.push('min'),()=>events.push('hide'));assert.equal(callbacks.get(1).ms,5000);callbacks.get(1).fn();assert.deepEqual(events,['min']);assert.equal(callbacks.get(2).ms,15000);callbacks.get(2).fn();assert.deepEqual(events,['min','hide']);
    timer.complete(()=>events.push('old'),()=>events.push('old-hide'));const old=callbacks.get(3).fn;timer.clear();old();assert.deepEqual(events,['min','hide']);
});
test('integração estrutural: importação não usa bloqueio global durante transporte; protege sessão, progresso e operações existentes', () => {
    const app=readFileSync(new URL('../../resources/js/App.vue',import.meta.url),'utf8');
    const execute=app.slice(app.indexOf('async function executeImport('),app.indexOf('async function startImportBatch('));
    const picker=app.slice(app.indexOf('async function chooseFolderImport('),app.indexOf('function isFileDrag('));
    assert.doesNotMatch(execute,/busy\.value\s*=|window\.confirm/);assert.doesNotMatch(picker,/window\.confirm|window\.prompt/);
    assert.match(app,/return uploadImport<T>/);assert.match(app,/X-Cianita-Account/);assert.match(app,/row\.confirmed\+\+/);assert.match(app,/importVisibleIds/);
    assert.match(app,/await api\('\/api\/vaults\/'\+id\+'\/restore','POST'\)/);assert.match(app,/v-if="!importAlert && undoAvailable"/);assert.match(app,/@drop="dropImport"/);assert.match(app,/ref="zipUpload" type="file" multiple/);
    assert.match(app,/if \(importActive\.value\) \{ showImportAlert/);
});


test('nova seleção mantém histórico e executa somente as novas linhas, inclusive nomes repetidos', async () => {
    const jobs = [zip('A.zip')].map(zipJob);
    const rows = makeImportRows(jobs);
    rows[0].status = 'done'; rows[0].detail = '1 arquivo confirmado';
    const next = [zip('A.zip'), zip('B.zip')].map(zipJob);
    const batch = appendImportRows(rows, next);
    const seen = [];
    await runImportQueue(next, batch, () => false, async (job,row) => {
        seen.push(job.name); row.status = 'done'; return true;
    });
    assert.deepEqual(seen,['A','B']);
    assert.deepEqual(rows.map(row=>[row.name,row.status]),[['A.zip','done'],['A.zip','done'],['B.zip','done']]);
    assert.equal(rows[0].detail,'1 arquivo confirmado');
    assert.equal(rows[1],batch[0]);
});
test('falhas anteriores permanecem e uma nova falha não modifica itens de outro lote', async () => {
    const rows = makeImportRows([zipJob(zip('Anterior.zip'))]);
    rows[0].status = 'failed'; rows[0].detail = 'Falha anterior';
    const jobs = [zip('A.zip'),zip('B.zip')].map(zipJob);
    const batch = appendImportRows(rows,jobs);
    await runImportQueue(jobs,batch,()=>false,async(_job,row)=>{row.status='failed';return false;});
    assert.deepEqual(rows.map(r=>r.status),['failed','failed','cancelled']);
    assert.equal(rows[0].detail,'Falha anterior');
    assert.equal(rows.every(row=>row.status==='done'),false);
});
test('pasta: percentual global monotônico, sem caminho, independente dos eventos por arquivo', () => {
    const row=makeImportRows([{name:'Pasta',kind:'folder',collect:async()=>[]}])[0];
    row.status='running'; row.total=282;
    let last=0;
    for(let processed=0;processed<=282;processed++) {
        row.processed=processed; row.confirmed=Math.max(0,processed-1);
        for(const transfer of [null,0,25,100]) {
            row.transfer=transfer;
            row.detail=transfer===null?'Validando e gravando no servidor…':'Enviando 12/282 · Pasta/Muito/Longo/arquivo.png';
            const progress=importRowProgress(row);
            assert.equal(progress.text,`Enviando ${Math.min(99,Math.floor(100*processed/282))}%`);
            assert.equal(progress.max,100); assert.ok(progress.value>=last && progress.value<100);
            last=progress.value;
        }
    }
    row.status='failed';row.detail='281/282 confirmados; 1 recusado.';
    assert.equal(importRowProgress(row).text,row.detail);
    row.status='done';row.confirmed=282;row.detail='282 arquivo(s) confirmados.';
    assert.equal(importRowProgress(row).value,282);
});
test('ZIP: bytes reais durante envio, processamento indeterminado antes da confirmação', () => {
    const row=makeImportRows([zipJob(zip('A.zip'))])[0];row.status='running';row.detail='Enviando…';
    assert.equal(importRowProgress(row).value,undefined);
    row.transfer=45;assert.equal(importRowProgress(row).text,'Enviando 45%');
    row.transfer=100;assert.equal(importRowProgress(row).text,'Enviando 100%');assert.equal(row.status,'running');
    row.transfer=null;row.detail='Validando e gravando no servidor…';
    assert.equal(importRowProgress(row).value,undefined);assert.equal(importRowProgress(row).text,row.detail);
});
test('nova seleção durante janela de fechamento invalida também o callback de ocultação', () => {
    let serial=0;const callbacks=new Map();const events=[];
    const timer=createImportPanelTimers((fn,ms)=>{callbacks.set(++serial,{fn,ms});return serial;},id=>callbacks.delete(id));
    timer.complete(()=>events.push('old-min'),()=>events.push('old-hide'));callbacks.get(1).fn();
    const stale=callbacks.get(2).fn;timer.clear();
    timer.complete(()=>events.push('new-min'),()=>events.push('new-hide'));stale();
    assert.deepEqual(events,['old-min']);assert.equal(callbacks.get(3).ms,5000);callbacks.get(3).fn();
    assert.equal(callbacks.get(4).ms,15000);callbacks.get(4).fn();assert.deepEqual(events,['old-min','new-min','new-hide']);
});
test('App integra histórico, temporizadores e apresentação de progresso sem caminho por arquivo',()=>{
    const app=readFileSync(new URL('../../resources/js/App.vue',import.meta.url),'utf8');
    const panel=readFileSync(new URL('../../resources/js/components/TransferList.vue',import.meta.url),'utf8');
    assert.match(app,/const batchRows = appendImportRows\(importRows.value, jobs\)/);
    assert.match(app,/runImportQueue\(jobs, batchRows,/);
    assert.match(app,/importPanelTimers.clear\(\); dismissImportAlert\(\); resetImportDrag\(\)/);
    assert.match(app,/for \(const row of batchRows\) if \(controllers.has\(row.operation!\)\) finishTransfer\(row\)/);
    assert.match(app,/initialWrites.get\(id\).*persistTransfer\(row\)/);
    assert.doesNotMatch(app,/<ImportPanel/);
    assert.match(app,/importRows.value = \[\]/);
    assert.doesNotMatch(app,/row\.detail = `Enviando[^`]*entry\.path/);
    assert.match(panel,/<progress/);assert.match(panel,/percent\(row\)/);
    assert.doesNotMatch(panel,/\{\{\s*row\.detail|entry\.path/);
});
test('lote paralelo aguarda ativos, limita a três e interrompe a distribuição após falha', async () => {
    const jobs = ['A','B','C','D','E'].map(name => zipJob(zip(name+'.zip')));
    const rows = makeImportRows(jobs);
    let finish;
    const wait = new Promise(resolve => {finish = resolve});
    let finished = false;
    const batch = runImportQueue(jobs,rows,()=>false,async(job,row)=>{
        if (job.name==='A') {row.status='failed'; return false;}
        await wait;
        row.status='done';
        return true;
    }, 3).then(()=>{finished=true;});
    await Promise.resolve();
    assert.equal(finished,false);
    assert.deepEqual(rows.map(r=>r.status),['failed','running','running','queued','queued']);
    finish();
    await batch;
    assert.deepEqual(rows.map(r=>r.status),['failed','done','done','cancelled','cancelled']);
});
