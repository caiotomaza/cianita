import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {stripTypeScriptTypes} from 'node:module';

const app = readFileSync(new URL('../../resources/js/App.vue', import.meta.url), 'utf8');
const section = (from,to) => app.slice(app.indexOf(from),app.indexOf(to,app.indexOf(from)));
const code = stripTypeScriptTypes(section('async function closeAllNoteTabs(', '\nfunction pageRestored(') + '\n' + section('function canDiscard(', '\nasync function loadVaults(') + '\n' + section('function clearNote(', '\nfunction clearContext('));
const ref = value => ({value});
function fixture({dirty=false,confirmed=true,graph=false,busy=false,home=false,empty=false,suspended=false,opening=false,rendering=false,saving=false}={}) {
    const calls=[];
    const state={busy:ref(busy),savingNote:ref(saving),openingNote:ref(opening),previewLoading:ref(rendering),isHome:ref(home),tabs:ref(empty?[]:[{id:'a'},{id:'b'}]),tabIds:ref(empty?[]:['a','b']),dirty:ref(dirty),suspendedDraft:ref(suspended),currentNote:ref({id:'a',body:'original'}),draftBody:ref(dirty?'rascunho':'original'),draftTitle:ref('Nota'),preview:ref({html:'<p>original</p>'}),previewFailed:ref(false),previewMode:ref('read'),conflict:ref(dirty),remoteNote:ref({id:'a'}),references:ref({links:[]}),activeLine:ref(0),lineUndo:[{}],lineRedo:[{}],autosavePaused:ref(true),history:ref([{}]),historySelection:ref({}),historyMore:ref(true),historyDialog:ref({open:true,close(){calls.push('history-close');}}),error:ref('erro'),message:ref('anterior'),graphOpen:ref(graph),graphTabOpen:ref(graph),graphData:ref(graph?{nodes:[{}]}:null),notes:ref([{id:'a'},{id:'b'}]),currentVaultId:ref(1),expandedFolders:ref([3]),window:{confirm(){calls.push('confirm');return confirmed;}},closeContextMenu(focus){calls.push(focus?'menu-focus':'menu-close');},nextTick:async()=>{},document:{getElementById(id){assert.equal(id,'editor-pane');return {focus(){calls.push('editor-focus');}};}}};
    return {state,calls,close:new Function(...Object.keys(state),code+'\nreturn closeAllNoteTabs;')(...Object.values(state))};
}
test('fechar todas limpa abas, fonte, rascunho, histórico e derivados sem tocar o cofre ou os arquivos',async()=>{
    const f=fixture(); const s=f.state; const notes=s.notes.value;
    await f.close(); assert.deepEqual(s.tabIds.value,[]); assert.equal(s.currentNote.value,null); assert.equal(s.draftBody.value,''); assert.equal(s.draftTitle.value,''); assert.equal(s.preview.value,null); assert.equal(s.references.value,null); assert.deepEqual(s.history.value,[]); assert.equal(s.historySelection.value,null); assert.equal(s.conflict.value,false); assert.equal(s.remoteNote.value,null); assert.equal(s.notes.value,notes); assert.equal(s.currentVaultId.value,1); assert.deepEqual(s.expandedFolders.value,[3]); assert.deepEqual(f.calls,['menu-close','history-close','editor-focus']);
});
test('cancelar descarte preserva todas as abas e o rascunho, inclusive conflito',async()=>{
    const f=fixture({dirty:true,confirmed:false}); await f.close(); assert.deepEqual(f.state.tabIds.value,['a','b']); assert.equal(f.state.draftBody.value,'rascunho'); assert.equal(f.state.conflict.value,true); assert.deepEqual(f.calls,['confirm','menu-focus']);
});
test('confirmar descarte fecha todas com uma única confirmação',async()=>{
    const f=fixture({dirty:true});await f.close(); assert.deepEqual(f.state.tabIds.value,[]); assert.equal(f.state.draftBody.value,''); assert.equal(f.calls.filter(c=>c==='confirm').length,1);
});
test('rascunho suspenso não é descartado sem confirmação',async()=>{
    const f=fixture({suspended:true,confirmed:false});await f.close(); assert.equal(f.state.suspendedDraft.value,true); assert.deepEqual(f.calls,['confirm','menu-focus']);
});
test('operação concorrente, carregamento, ausência de abas ou Meu espaço não fecham nada',async()=>{
    for(const options of [{busy:true},{saving:true},{opening:true},{rendering:true},{empty:true},{home:true}]) {const f=fixture(options); const before=f.state.tabIds.value;await f.close();assert.equal(f.state.tabIds.value,before);assert.deepEqual(f.calls,[]);}
});
test('mapa mental ativo e sua topologia permanecem abertos',async()=>{
    const f=fixture({graph:true});const graph=f.state.graphData.value;await f.close();assert.equal(f.state.graphOpen.value,true);assert.equal(f.state.graphTabOpen.value,true);assert.equal(f.state.graphData.value,graph);assert.deepEqual(f.state.tabIds.value,[]);
});
test('menu coletivo separado da rolagem e ligado à ação real',()=>{
    assert.match(app,/<nav class="note-tabs"[^>]*@contextmenu.prevent="openTabsMenu"/);assert.match(app,/<\/div>\s*<button ref="tabsMenuTrigger"[^>]*@click.stop="openTabsMenu"/);assert.match(app,/menu.kind==='tabs'[^\n]*@click="closeAllNoteTabs"[^\n]*Fechar todas as abas/);
});
