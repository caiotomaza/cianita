import { test } from 'node:test';
import assert from 'node:assert/strict';
import { normalizeSpacePreferences, toggleStar, recordVisit, filterSpaceVaults, readSpacePreferences, writeSpacePreferences } from '../../resources/js/features/vaults/space-preferences.ts';
const own = { id: 1, name: 'Estudos', owner_id: 1, can_edit: true, access_origin: 'owned', access_role: 'owner' };
const shared = { id: 2, name: 'Equipe', owner_id: null, can_edit: false, access_origin: 'subtree', access_role: 'viewer' };
const invalid = { id: 3, name: 'Não autorizado', can_edit: true, access_origin: 'subtree', access_role: 'viewer' };
test('seções exibem somente cofres autorizados; favorito obsoleto não revela cofre', () => {
    const p = normalizeSpacePreferences({ starred: [2,3,99], recent: [{id:99,at:4},{id:1,at:2}] });
    const list = [own, shared, invalid];
    assert.deepEqual(filterSpaceVaults(list, 'personal', p, '', 'name'), [own]);
    assert.deepEqual(filterSpaceVaults(list, 'shared', p, '', 'name'), [shared]);
    assert.deepEqual(filterSpaceVaults(list, 'starred', p, '', 'name'), [shared]);
    assert.deepEqual(filterSpaceVaults(list, 'recent', p, '', 'name'), [own]);
    assert.deepEqual(filterSpaceVaults(list, 'trash', p, '', 'name'), []);
    assert.deepEqual(filterSpaceVaults(list, 'personal', p, 'estUDOS', 'name'), [own]);
});
test('preferências inválidas e duplicadas são normalizadas e limitadas', () => {
    const p = normalizeSpacePreferences({layout:'invalid',starred:[1,1,-1,'2'],recent:[{id:2,at:8},{id:2,at:4},null,{id:0,at:2}]});
    assert.deepEqual(p,{layout:'list',starred:[1],recent:[{id:2,at:8}]});
    assert.equal(normalizeSpacePreferences({starred:Array.from({length:300},(_,i)=>i+1)}).starred.length,256);
});
test('toggle e recentes mantêm ordenação sem duplicar', () => {
    let p = normalizeSpacePreferences(null);
    p=toggleStar(p,1); assert.deepEqual(p.starred,[1]);p=toggleStar(p,1);assert.deepEqual(p.starred,[]);
    p=recordVisit(recordVisit(recordVisit(p,1,1),2,2),1,3);
    assert.deepEqual(p.recent,[{id:1,at:3},{id:2,at:2}]);
    assert.deepEqual(filterSpaceVaults([own,shared],'recent',p,'','name'),[own,shared]);
});
test('preferências persistidas não atravessam identificadores de conta', () => {
    const old = globalThis.localStorage;
    const memory = new Map();
    Object.defineProperty(globalThis,'localStorage',{configurable:true,value:{getItem:k=>memory.get(k)??null,setItem:(k,v)=>memory.set(k,v)}});
    try {
        writeSpacePreferences('1',normalizeSpacePreferences({layout:'grid',starred:[1]}));
        assert.deepEqual(readSpacePreferences('1').starred,[1]);
        assert.deepEqual(readSpacePreferences('2').starred,[]);
        writeSpacePreferences('',normalizeSpacePreferences({starred:[2]}));assert.equal(memory.size,1);
    } finally {Object.defineProperty(globalThis,'localStorage',{configurable:true,value:old});}
});
