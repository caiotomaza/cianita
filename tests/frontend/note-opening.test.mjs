import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {stripTypeScriptTypes} from 'node:module';

// Exercita as funções reais de App.vue com transporte controlado; não simula sucesso do Laravel.
const app = readFileSync(new URL('../../resources/js/App.vue', import.meta.url), 'utf8');
function extract(start, next) {
    return app.slice(app.indexOf(`async function ${start}(`), app.indexOf(`\nasync function ${next}(`));
}
const code = stripTypeScriptTypes(extract('openNote', 'selectNote') + '\n' + extract('loadPreview', 'showPreview'));
const ref = value => ({value});
class ApiFailure extends Error { constructor(status) { super(String(status)); this.status = status; } }
function deferred() { let resolve, reject; const promise = new Promise((a,b)=>{resolve=a;reject=b;}); return {promise,resolve,reject}; }
function fixture(body='# Nota **sintética**', original=false) {
    const note = {id:'new',vault_id:1,version:2,title:'Nova',body,original_sha256:original?'hash':null};
    const get=deferred(), render=deferred(), calls=[];
    const state={notes:ref([]),references:ref(null),currentVaultId:ref(1),currentNote:ref({id:'old',vault_id:1,version:1}),draftBody:ref('# Anterior'),draftTitle:ref('Anterior'),previewMode:ref('source'),preview:ref({html:'old'}),openingNote:ref(false),previewLoading:ref(false),previewFailed:ref(false),defaultMode:ref('read'),canEdit:ref(true),tabIds:ref([]),conflict:ref(false),autosavePaused:ref(false),remoteNote:ref(null),activeLine:ref(null),message:ref(''),lineUndo:[],lineRedo:[],closeContextMenu(){},clearHistory(){},hideGraph(){},openTabId:(ids,id)=>[...ids,id],ApiFailure,uiError:String,api:(url,method,payload)=>{calls.push({url,method,payload});return method==='POST'?render.promise:get.promise;}};
    const {openNote,loadPreview}=new Function(...Object.keys(state),code+'\nreturn {openNote,loadPreview};')(...Object.values(state));
    return {state,note,get,render,calls,openNote,loadPreview};
}
const tick=()=>new Promise(resolve=>setImmediate(resolve));
for(const [label,body] of [['normal','# Nota **sintética**'],['vazia',''],['acima do antigo teto de 64 KiB','x'.repeat(65537)]]) {
    test(`abertura ${label}: origem não aparece enquanto GET e interpretação estão pendentes`,async()=>{
        const f=fixture(body), s=f.state, done=f.openNote('new');
        assert.equal(s.openingNote.value,true);
        f.get.resolve({data:f.note}); await tick();
        assert.equal(s.previewMode.value,'read'); assert.equal(s.openingNote.value,true); assert.equal(s.previewLoading.value,true); assert.equal(s.preview.value,null); assert.equal(f.calls.length,2);
        assert.deepEqual(f.calls[1].payload,{});
        f.render.resolve({data:{version:2,html:'<p>Interpretado</p>'}}); await done; assert.equal(s.preview.value.html,'<p>Interpretado</p>');
        assert.equal(s.openingNote.value,false); assert.equal(s.previewLoading.value,false); assert.equal(s.previewMode.value,'read'); assert.equal(s.draftBody.value,body);
    });
}
test('orçamento dinâmico recusado permanece em leitura, sem fallback',async()=>{
    const f=fixture('x'.repeat(300000)),done=f.openNote('new');f.get.resolve({data:f.note});await tick();f.render.reject(new ApiFailure(413));await done;assert.equal(f.state.previewMode.value,'read');assert.equal(f.state.previewFailed.value,true);assert.equal(f.state.preview.value,null);
});
test('origem escolhida explicitamente e leitor de originais não solicitam preview',async()=>{
    for(const original of [false,true]) {const f=fixture('arquivo',original);const done=f.openNote('new',original?'read':'source');f.get.resolve({data:f.note});await done;assert.equal(f.calls.length,1);assert.equal(f.state.previewMode.value,original?'read':'source');assert.equal(f.state.openingNote.value,false);}
});
test('falha de rede mantém leitura, permite tratamento externo e encerra carregamento',async()=>{
    const f=fixture(),done=f.openNote('new');f.get.resolve({data:f.note});await tick();f.render.reject(new Error('rede'));await assert.rejects(done,/rede/);assert.equal(f.state.previewMode.value,'read');assert.equal(f.state.previewFailed.value,true);assert.equal(f.state.openingNote.value,false);assert.equal(f.state.previewLoading.value,false);
});
test('versão divergente gera conflito; rascunho alterado não recebe HTML obsoleto',async()=>{
    for(const stale of [false,true]) {const f=fixture();const s=f.state;s.currentNote.value=f.note;s.draftBody.value=f.note.body;const done=f.loadPreview('read',true);assert.equal(s.previewMode.value,'read');assert.equal(s.previewLoading.value,true);if(stale)s.draftBody.value='alterado';f.render.resolve({data:{version:stale?2:3,html:'<p>Obsoleto</p>'}});if(stale)await done;else {await assert.rejects(done,/409/);assert.equal(s.conflict.value,true);}assert.equal(s.preview.value,null);assert.equal(s.previewLoading.value,false);}
});
test('template prioriza carregamento e só monta edição fora do modo leitura',()=>{
    assert.match(app,/<div v-if="openingNote"[^>]*role="status"[^>]*>Carregando nota…<\/div>\s*<NoteGraph v-else-if="graphOpen"/);
    assert.match(app,/const useContinuous=computed\(\(\)=>continuousEnabled\.value&&previewMode\.value==='source'/);
    assert.match(app,/<RawEditor v-else-if="previewMode !== 'read'"/);
    assert.match(app,/<div v-if="previewLoading && !preview"[^>]*>Preparando leitura…/);
    assert.match(app,/v-else-if="!preview"[^>]*>[\s\S]*?previewFailed \? 'Não foi possível preparar a leitura/);
});

test('nota protegida abre sem prévia, origem ou corpo antigo', async()=>{
    const f=fixture(''); f.note.password_locked=true; f.note.can_edit=false;
    const done=f.openNote('new','source'); f.get.resolve({data:f.note}); await done;
    assert.equal(f.calls.length,1); assert.equal(f.state.previewMode.value,'read');
    assert.equal(f.state.draftBody.value,''); assert.equal(f.state.preview.value,null);
    assert.equal(f.state.currentNote.value.password_locked,true);
    await f.loadPreview('read',true); assert.equal(f.calls.length,1);
});
test('bloqueio de edição força leitura mesmo quando origem foi solicitada', async()=>{
    const f=fixture(); f.note.edit_locked=true; f.note.can_edit=false;
    const done=f.openNote('new','source'); f.get.resolve({data:f.note}); await tick();
    assert.equal(f.state.previewMode.value,'read'); assert.deepEqual(f.calls[1].payload,{});
    f.render.resolve({data:{version:2,html:'<p>Leitura</p>'}}); await done;
    await f.loadPreview('split',true); assert.equal(f.calls.length,2);
});

test('atualização após trecho mantém prévia durante espera, mas limpa quando há falha',async()=>{
    const f=fixture();const s=f.state;s.currentNote.value=f.note;s.draftBody.value=f.note.body;
    s.preview.value={version:2,html:'<p>Anterior</p>'};
    const done=f.loadPreview('read',true,true);assert.equal(s.preview.value.html,'<p>Anterior</p>');
    f.render.reject(new Error('falha'));await assert.rejects(done,/falha/);
    assert.equal(s.preview.value,null);assert.equal(s.previewFailed.value,true);
});

test('retomada do modo Dividido carrega prévia antes de mostrar o documento',async()=>{
    const f=fixture(),s=f.state,done=f.openNote('new','split');
    f.get.resolve({data:f.note});await tick();
    assert.equal(s.previewMode.value,'split');assert.equal(s.openingNote.value,true);assert.equal(s.previewLoading.value,true);
    f.render.resolve({data:{version:2,html:'<p>Interpretado</p>'}});await done;
    assert.equal(s.previewMode.value,'split');assert.equal(s.openingNote.value,false);assert.equal(s.preview.value.html,'<p>Interpretado</p>');
});
