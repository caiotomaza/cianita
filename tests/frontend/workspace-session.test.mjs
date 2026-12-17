import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {stripTypeScriptTypes} from 'node:module';
import {normalizeSession, authorizedSession, compatiblePosition, readWorkspaceSession, writeWorkspaceSession, forgetWorkspaceSession} from '../../resources/js/features/workspace/workspace-session.ts';
import {libraryRows} from '../../resources/js/features/workspace/library-tree.ts';
const a='00000000-0000-4000-8000-000000000001', b='00000000-0000-4000-8000-000000000002', c='00000000-0000-4000-8000-000000000003';
const folder=(id,parent_id=null)=>({id,parent_id,name:'Pasta '+id,path:'Pasta '+id,archived:false,can_create:true});
const folders=[folder(1),folder(2,1),{...folder(3),archived:true}];
const notes=[{id:a,vault_id:7,title:'A',folder_id:1},{id:b,vault_id:7,title:'B',folder_id:2},{id:c,vault_id:8,title:'C',folder_id:1}];
const position={version:4,mode:'split',continuous:false,top:320,block:2,offset:-12,editorTop:90,selectionStart:5,selectionEnd:10};
const snapshot={expanded:[1,2,3,999],tabs:[a,b,c,a],active:b,libraryTop:41,graphTab:true,position};
function storage(){const map=new Map();return {map,getItem:key=>map.get(key)??null,setItem:(key,value)=>map.set(key,value),removeItem:key=>map.delete(key)};}
test('primeira abertura e armazenamento malformado não expandem nem abrem nota',()=>{
    const s=storage();assert.deepEqual(readWorkspaceSession(s,'1',7),normalizeSession(null));
    s.setItem('cianita.workspace.v1.1.7','{');assert.deepEqual(readWorkspaceSession(s,'1',7),normalizeSession(null));
    assert.equal(normalizeSession({tabs:[a],active:b,position}).position,null);
});
test('separa conta/cofre, não guarda texto, títulos ou outros campos e tolera storage indisponível',()=>{
    const s=storage();writeWorkspaceSession(s,'1',7,{...snapshot,body:'segredo-sintético',title:'nome'});
    assert.deepEqual(readWorkspaceSession(s,'1',7),normalizeSession(snapshot));
    assert.equal([...s.map.values()][0].includes('segredo-sintético'),false);assert.equal([...s.map.values()][0].includes('title'),false);
    assert.deepEqual(readWorkspaceSession(s,'2',7),normalizeSession(null));assert.deepEqual(readWorkspaceSession(s,'1',8),normalizeSession(null));
    forgetWorkspaceSession(s,'1',7);assert.equal(s.map.size,0);
    assert.doesNotThrow(()=>writeWorkspaceSession({setItem(){throw Error('quota')}},'1',7,snapshot));
});
test('revalida pastas e abas e nunca escolhe automaticamente arquivo diferente',()=>{
    const state=authorizedSession(normalizeSession(snapshot),7,folders,notes);
    assert.deepEqual(state.expanded,[1,2]);assert.deepEqual(state.tabs,[a,b]);assert.equal(state.active,b);
    const revoked=authorizedSession(state,7,folders,[notes[0]]);assert.deepEqual(revoked.tabs,[a]);assert.equal(revoked.active,null);assert.equal(revoked.position,null);
    assert.ok(!libraryRows(7,folders,notes,[], '').some(row=>row.kind==='note'));
});
test('posição só é aplicada à versão e apresentação compatíveis',()=>{
    assert.equal(compatiblePosition(position,4,'split',false),position);
    assert.equal(compatiblePosition(position,5,'split',false),null);
    assert.equal(compatiblePosition(position,4,'read',false),null);
    assert.equal(compatiblePosition({...position,mode:'source',continuous:true},4,'source',false),null);
    const malformed=normalizeSession({...snapshot,position:{...position,top:-1,block:-5,offset:Infinity,selectionStart:-1}}).position;
    assert.equal(malformed.top,0);assert.equal(malformed.block,null);assert.equal(malformed.offset,0);assert.equal(malformed.selectionStart,0);
});
const app=readFileSync(new URL('../../resources/js/App.vue',import.meta.url),'utf8');
const code=stripTypeScriptTypes(app.slice(app.indexOf('async function openVault('),app.indexOf('\nasync function selectVault(')));
const ref=value=>({value});
function delayed(){let resolve,reject;const promise=new Promise((a,b)=>{resolve=a;reject=b;});return {promise,resolve,reject};}
function fixture(saved){
    const listing=delayed(),tree=delayed(),calls=[];const state={currentVaultId:ref(null),notes:ref([]),folders:ref([]),expandedFolders:ref([]),tabIds:ref([]),graphTabOpen:ref(false),createFolders:ref([]),createFolder:ref(null),canCreateRoot:ref(true),libraryView:ref('files'),libraryOpen:ref(true),libraryScroll:ref({scrollTop:0}),continuousEnabled:ref(true),defaultMode:ref('read'),currentNote:ref(null),previewMode:ref('split'),useContinuous:ref(false),preview:ref({}),loginRequired:ref(false),requestLifetime:{signal:{aborted:false}},accountId:'1',workspaceStorage:()=>null,readWorkspaceSession:()=>normalizeSession(saved),forgetWorkspaceSession(){calls.push('forget');},authorizedSession,compatiblePosition,clearContext(){state.currentVaultId.value=null;state.notes.value=[];state.folders.value=[];},api:url=>url.endsWith('/notes')?listing.promise:tree.promise,ApiFailure:class extends Error{constructor(status){super(String(status));this.status=status;}},uiError:String,isAccessLoss:status=>[401,403,404].includes(status),nextTick:async()=>{},async openNote(id,mode){calls.push(['open',id,mode]);state.currentNote.value={id,version:4};},restoreWorkspacePosition(p){calls.push(['position',p]);}};
    return {state,listing,tree,calls,open:new Function(...Object.keys(state),code+'\nreturn openVault;')(...Object.values(state))};
}
const tick=()=>new Promise(resolve=>setImmediate(resolve));
for(const first of ['listing','tree']) test(`abertura assíncrona (${first} primeiro) não publica árvore incompleta`,async()=>{
    const f=fixture(snapshot),done=f.open(7);const payload={listing:{data:notes},tree:{data:{vault_id:7,folders}}};
    f[first].resolve(payload[first]);await tick();assert.equal(f.state.currentVaultId.value,null);assert.deepEqual(f.state.notes.value,[]);assert.deepEqual(f.state.folders.value,[]);
    const second=first==='listing'?'tree':'listing';f[second].resolve(payload[second]);await done;
    assert.equal(f.state.currentVaultId.value,7);assert.deepEqual(f.state.expandedFolders.value,[1,2]);assert.deepEqual(f.state.tabIds.value,[a,b]);assert.deepEqual(f.calls,[['open',b,'split'],['position',position]]);assert.equal(f.state.libraryScroll.value.scrollTop,41);
});
test('falha de ACL na abertura não publica árvore ou nota e remove preferência local',async()=>{
    const f=fixture(snapshot),done=f.open(7);f.listing.resolve({data:notes});f.tree.reject(new f.state.ApiFailure(403));await assert.rejects(done,/403/);assert.equal(f.state.currentVaultId.value,null);assert.deepEqual(f.calls,['forget']);
});
test('cofre novo não abre notas ou subpastas por padrão',async()=>{
    const f=fixture(null),done=f.open(7);f.listing.resolve({data:notes});f.tree.resolve({data:{vault_id:7,folders}});await done;assert.deepEqual(f.state.expandedFolders.value,[]);assert.deepEqual(f.state.tabIds.value,[]);assert.deepEqual(f.calls,[]);
});
