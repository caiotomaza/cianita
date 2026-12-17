import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {stripTypeScriptTypes} from 'node:module';
import { logicalFilePath, fullLogicalFilePath, resolveLogicalFilePath } from '../../resources/js/features/workspace/logical-path.ts';
import { createNoticeTimer } from '../../resources/js/features/vaults/transient-notice.ts';

const vault = {id:7, name:'Cofre de teste'};
const folders = [
    {id:1, parent_id:null, name:'Protocolos', path:'Protocolos', archived:false, can_create:true},
    {id:2, parent_id:1, name:'Rede', path:'Protocolos/Rede', archived:false, can_create:true},
    {id:3, parent_id:null, name:'Vazia', path:'Vazia', archived:false, can_create:true},
    {id:4, parent_id:null, name:'Lixeira', path:'Lixeira', archived:true, can_create:false},
];
const notes = [
    {id:'note',vault_id:7,title:'Café e rede',folder_id:2},
    {id:'root',vault_id:7,title:'README',folder_id:null},
    {id:'pdf',vault_id:7,title:'Manual.pdf',folder_id:1,original_sha256:'synthetic'},
    {id:'other',vault_id:8,title:'Privada',folder_id:null},
    {id:'hidden',vault_id:7,title:'Oculta',folder_id:99},
    {id:'archived',vault_id:7,title:'Apagada',folder_id:4},
    {id:'slash',vault_id:7,title:'Pasta/Arquivo',folder_id:null},
];
const resolve = (input, list=notes, tree=folders) => resolveLogicalFilePath(input,vault,list,tree);

test('caminhos completos e relativos, Markdown, nomes com espaço/acentos e separadores Windows',()=>{
    const path = 'Protocolos/Rede/Café e rede.md';
    assert.equal(logicalFilePath(vault,notes[0],folders),path);
    assert.equal(fullLogicalFilePath(vault,notes[0],folders),'Cofre de teste/'+path);
    for(const input of [path,'Cofre de teste/'+path,'Cofre de teste\\Protocolos\\Rede\\Café e rede.md','Protocolos/Rede/Café e rede']) assert.equal(resolve(input),'note');
    assert.equal(resolve('README.md'),'root');
    assert.equal(resolve('Cofre de teste/README'),'root');
});
test('original conserva extensão; o caminho copiado resolve o mesmo ID',()=>{
    assert.equal(logicalFilePath(vault,notes[2],folders),'Protocolos/Manual.pdf');
    assert.equal(resolve('Protocolos/Manual.pdf'),'pdf');
    assert.equal(resolve('Protocolos/Manual'),null);
    assert.equal(resolve('Protocolos/Manual.pdf.md'),null);
});
test('pastas, raiz, destinos parciais, inexistentes, URLs e traversal não abrem',()=>{
    for(const input of ['', 'Cofre de teste','Protocolos','Protocolos/Rede','Cofre de teste/Vazia','Protocolos/','Protocolos/Rede/Não existe.md','Café e rede.md','protocolos/Rede/Café e rede.md','../README.md','Protocolos/../README.md','/README.md','\\\\server\\share\\README.md','C:\\README.md','https://example.test/README.md','Protocolos//Rede/Café e rede.md','README.md\0']) assert.equal(resolve(input),null,input);
});
test('não reconstrói caminho privado, arquivado, ausente ou título que não é segmento',()=>{
    for(const note of notes.slice(3)) assert.equal(logicalFilePath(vault,note,folders),null);
    for(const input of ['Privada.md','Oculta.md','Lixeira/Apagada.md','Pasta/Arquivo.md']) assert.equal(resolve(input),null);
});
test('colisão de arquivo, pasta ou prefixo não escolhe destino arbitrariamente',()=>{
    assert.equal(resolve('README.md',[...notes,{...notes[1],id:'duplicate'}]),null);
    assert.equal(resolve('README',[...notes], [...folders,{...folders[0],id:12,path:'README'}]),null);
    assert.equal(resolve('README.md',[...notes], [...folders,{...folders[0],id:13,path:'README.md'}]),null);
    assert.equal(resolve('Cofre de teste/README.md',[...notes,{...notes[1],id:'another',folder_id:14}], [...folders,{...folders[0],id:14,path:'Cofre de teste'}]),null);
});
test('aviso de caminho dura 5 s e callback antigo não remove o novo',()=>{
    const callbacks=[]; let dismissed=0;
    const timer=createNoticeTimer((fn,ms)=>{assert.equal(ms,5000);callbacks.push(fn);return callbacks.length;},()=>{},5000);
    timer.restart(()=>dismissed++);timer.restart(()=>dismissed++);
    callbacks[0]();assert.equal(dismissed,0);callbacks[1]();assert.equal(dismissed,1);
    timer.restart(()=>dismissed++);timer.clear();callbacks[2]();assert.equal(dismissed,1);
});
test('integração estrutural: leitores e editor usam barra e abertura existente; inválido não emite',()=>{
    const app=readFileSync(new URL('../../resources/js/App.vue',import.meta.url),'utf8');
    const bar=readFileSync(new URL('../../resources/js/components/LogicalPathBar.vue',import.meta.url),'utf8');
    assert.equal([...app.matchAll(/<LogicalPathBar[^>]+:navigate="navigateLogicalPath"/g)].length,2);
    assert.match(app,/async function selectNote[\s\S]*?!canDiscard\(\)[\s\S]*?await openNote\(id, mode\)/);
    assert.match(bar,/if \(result === 'invalid'\) \{[\s\S]*?timer\.restart\(dismiss\);\s*return;\s*\}/);
    assert.match(app,/if \(id === null\) return 'invalid';[\s\S]*?await selectNote\(id\)/);
    assert.match(bar,/event\.isComposing/);
    assert.match(bar,/role="alert"/);
});

test('navegação consulta projeção nova, não transmite caminho nem abre destino ausente',async()=>{
    const app=readFileSync(new URL('../../resources/js/App.vue',import.meta.url),'utf8');
    const code=stripTypeScriptTypes(app.slice(app.indexOf('async function navigateLogicalPath('),app.indexOf('// Movimento dentro do cofre')));
    const ref=value=>({value});
    const calls=[],opened=[];
    const context={currentVault:ref(vault),currentVaultId:ref(7),currentNote:ref(notes[1]),busy:ref(false),loginRequired:ref(false),notes:ref(notes),folders:ref(folders),expandedFolders:ref([]),createFolders:ref([]),createFolder:ref(null),canCreateRoot:ref(true),retainExpandedFolders:()=>[],resolveLogicalFilePath,ApiFailure:Error,uiError:String,reportFailure:reason=>{throw reason;},
        api:async url=>{calls.push(url);return {data:url.endsWith('/notes')?notes.filter(n=>n.id!=='note'):{vault_id:7,vault_name:vault.name,folders}};},
        selectNote:async id=>{opened.push(id);context.currentNote.value=notes.find(n=>n.id===id);}};
    const navigate=new Function(...Object.keys(context),code+'\nreturn navigateLogicalPath;')(...Object.values(context));
    assert.equal(await navigate('Protocolos/Rede/Café e rede.md'),'invalid');
    assert.equal(context.currentNote.value.id,'root');assert.deepEqual(opened,[]);assert.equal(context.busy.value,false);
    assert.equal(await navigate('Protocolos/Manual.pdf'),'opened');assert.deepEqual(opened,['pdf']);
    assert.deepEqual([...new Set(calls)],['/api/vaults/7/notes','/api/vaults/7/folders']);
});

test('perda de acesso ou nova proteção da nota atual tem precedência sobre aviso transitório', async()=>{
    const app=readFileSync(new URL('../../resources/js/App.vue',import.meta.url),'utf8');
    const code=stripTypeScriptTypes(app.slice(app.indexOf('async function navigateLogicalPath('),app.indexOf('// Movimento dentro do cofre')));
    class Failure extends Error {constructor(status){super(String(status));this.status=status;}}
    for(const [visible,status] of [[notes.filter(n=>n.id!=='root'),403],[notes.map(n=>n.id==='root'?{...n,password_locked:true}:n),423]]){
        const ref=value=>({value});const failures=[],opened=[];
        const context={currentVault:ref(vault),currentVaultId:ref(7),currentNote:ref(notes[1]),busy:ref(false),loginRequired:ref(false),ApiFailure:Failure,uiError:String,reportFailure:reason=>failures.push(reason.status),api:async url=>({data:url.endsWith('/notes')?visible:{vault_id:7,vault_name:vault.name,folders}}),selectNote:async id=>opened.push(id)};
        const navigate=new Function(...Object.keys(context),code+'\nreturn navigateLogicalPath;')(...Object.values(context));
        assert.equal(await navigate('README.md'),'cancelled');assert.deepEqual(failures,[status]);assert.deepEqual(opened,[]);assert.equal(context.busy.value,false);
    }
});
