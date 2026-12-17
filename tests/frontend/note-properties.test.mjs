import test from 'node:test';
import assert from 'node:assert/strict';
import { propertyRows } from '../../resources/js/features/workspace/note-properties.ts';

test('propriedades: ordem, listas e datas sem alteração do original', () => {
    const input = { tipo:'referência', revisado_em:'2026-12-07', tags:['rede','teste'], fontes:['A, B','C 12:34'] };
    const before = JSON.stringify(input);
    const rows = propertyRows(input);
    assert.deepEqual(rows.map(row=>row.key),Object.keys(input));
    assert.equal(rows[0].icon,'text');
    assert.equal(rows[1].text,'07/12/2026');
    assert.equal(rows[1].icon,'calendar');
    assert.equal(rows[2].icon,'tag');
    assert.equal(rows[3].icon,'list');
    assert.deepEqual(rows[3].values,['A, B','C 12:34']);
    assert.equal(JSON.stringify(input),before);
});
test('data inválida permanece literal e lista vazia não vira texto',()=>{
    const [date,list,html] = propertyRows({data:'2026-02-31',tags:[],texto:'<img onerror=alert(1)>'});
    assert.equal(date.date,null); assert.equal(date.text,'2026-02-31');
    assert.deepEqual(list.values,[]); assert.equal(html.text,'<img onerror=alert(1)>');
});

test('campos de texto usam linhas, não o símbolo de parágrafo', () => {
    assert.deepEqual(propertyRows({ tipo: 'referência', classificacao: 'interno' }).map(row => row.icon), ['text', 'text']);
});
