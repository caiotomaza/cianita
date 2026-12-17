import { test } from 'node:test';
import assert from 'node:assert/strict';
import { AUTOSAVE_INTERVAL, shouldAutosave, committedDraft } from '../../resources/js/features/workspace/autosave.ts';
const ready={dirty:true,editable:true,busy:false,conflict:false,paused:false,available:true,modal:false,title:'Nota'};
test('autosave verifica a cada cinco segundos apenas rascunho alterado e autorizado',()=>{
 assert.equal(AUTOSAVE_INTERVAL,5000);assert.equal(shouldAutosave(ready),true);
 for(const k of ['dirty','editable','available'])assert.equal(shouldAutosave({...ready,[k]:false}),false,k);
 for(const k of ['busy','conflict','paused','modal'])assert.equal(shouldAutosave({...ready,[k]:true}),false,k);
 assert.equal(shouldAutosave({...ready,title:'  '}),false);
});
test('confirma snapshot enviado sem perder texto ou título digitados durante a gravação',()=>{
 assert.deepEqual(committedDraft({title:' A ',body:'x'},{title:' A ',body:'xy'},'A'),{title:'A',body:'xy'});
 assert.deepEqual(committedDraft({title:'A',body:'x'},{title:'B',body:'y'},'A'),{title:'B',body:'y'});
});
