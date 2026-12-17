import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {stripTypeScriptTypes} from 'node:module';
const app=readFileSync(new URL('../../resources/js/App.vue',import.meta.url),'utf8');
const code=stripTypeScriptTypes(app.slice(app.indexOf('async function changeNoteProtection('),app.indexOf('\nconst tabs = computed(')));
const ref=value=>({value});
class ApiFailure extends Error { constructor(status,message) {super(message);this.status=status;} }
function fixture({dirty=false,owned=true,fail=false}={}) {
    const state={currentNote:ref({id:'note',vault_id:3,version:5,body:'sintético'}),canManageProtection:ref(owned),busy:ref(false),dirty:ref(dirty),conflict:ref(false),suspendedDraft:ref(false),error:ref(''),references:ref({}),searchResults:ref([1]),message:ref(''),ApiFailure,uiError:String,isAccessLoss:s=>[401,403,404].includes(s)};
    const calls=[];
    Object.assign(state,{clearNote(){state.currentNote.value=null;calls.push('clear');},closeGraph(){calls.push('graph');},api:async(url,method,payload)=>{assert.equal(state.currentNote.value,null);calls.push({url,method,payload});if(fail)throw new ApiFailure(422,'inválido');return {data:{id:'note',vault_id:3,version:6,edit_locked:false,password_locked:true}};},openNote:async(id,mode)=>{calls.push({id,mode});},reportFailure:reason=>{calls.push(reason);}});
    const change=new Function(...Object.keys(state),code+'\nreturn changeNoteProtection;')(...Object.values(state));
    return {state,calls,change};
}
test('proteção limpa conteúdo e derivados antes de enviar e relê o estado confirmado',async()=>{
    const f=fixture();await f.change('password',true,'senha-sintética');
    assert.equal(f.calls[0],'clear');assert.equal(f.calls[1],'graph');
    assert.deepEqual(f.calls[2],{url:'/api/vaults/3/notes/note/protection',method:'POST',payload:{kind:'password',enabled:true,version:5,password:'senha-sintética'}});
    assert.deepEqual(f.calls[3],{id:'note',mode:'read'});assert.equal(f.state.references.value,null);assert.equal(f.state.searchResults.value,null);assert.equal(f.state.busy.value,false);
});
test('rascunho não salvo e falta de titularidade impedem a mutação',async()=>{
    for(const options of [{dirty:true},{owned:false}]) {const f=fixture(options);await f.change('edit',true);assert.equal(f.calls.length,0);assert.equal(f.state.currentNote.value.body,'sintético');}
});
test('senha recusada não declara sucesso; relê o estado do servidor',async()=>{
    const f=fixture({fail:true});await f.change('password',true,'incorreta');assert.match(f.state.error.value,/Senha incorreta/);assert.equal(f.state.message.value,'');assert.deepEqual(f.calls[3],{id:'note',mode:'read'});assert.equal(f.state.busy.value,false);
});
