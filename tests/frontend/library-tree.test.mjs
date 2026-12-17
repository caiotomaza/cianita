import test from 'node:test';
import assert from 'node:assert/strict';
import { libraryRows, libraryBreadcrumb, retainExpandedFolders } from '../../resources/js/features/workspace/library-tree.ts';
const folders = [
    { id: 1, parent_id: null, name: 'Projetos', path: 'Projetos', archived: false, can_create: true },
    { id: 2, parent_id: 1, name: 'Rede', path: 'Projetos/Rede', archived: false, can_create: true },
    { id: 3, parent_id: 999, name: 'Compartilhada', path: 'Compartilhada', archived: false, can_create: false },
    { id: 4, parent_id: null, name: 'Arquivo', path: 'Arquivo', archived: true, can_create: false },
];
const notes = [
    { id: 'a', vault_id: 7, title: 'DNS', folder_id: 2 },
    { id: 'b', vault_id: 7, title: 'README', folder_id: null },
    { id: 'c', vault_id: 7, title: 'Café', folder_id: 3 },
    { id: 'private', vault_id: 8, title: 'Privada', folder_id: 2 },
];
const keys = rows => rows.map(row => row.key);
test('árvore separa cofre, hierarquia, pastas arquivadas e itens autorizados', () => {
    const rows = libraryRows(7, folders, notes, [1,2,3], '');
    assert.deepEqual(keys(rows), ['folder-3', 'note-c', 'folder-1', 'folder-2', 'note-a', 'note-b']);
    assert.equal(rows.find(r => r.key === 'note-a').depth, 2);
    assert.ok(!rows.some(r => r.key.includes('private') || r.key === 'folder-4'));
    assert.deepEqual(libraryRows(null, folders, notes, [], ''), []);
});
test('recolher pasta esconde descendentes; filtro revela caminho permitido temporariamente', () => {
    assert.deepEqual(keys(libraryRows(7, folders, notes, [3], '')), ['folder-3', 'note-c', 'folder-1', 'note-b']);
    assert.deepEqual(keys(libraryRows(7, folders, notes, [1, 2], 'DNS')), ['folder-1', 'folder-2', 'note-a']);
    assert.deepEqual(keys(libraryRows(7, folders, notes, [], 'CAFE\u0301')), ['folder-3', 'note-c']);
});
test('breadcrumb usa só caminho entregue pelo servidor, nunca ancestral ausente', () => {
    assert.deepEqual(libraryBreadcrumb({id:7,name:'Cofre'}, notes[2], folders), ['Cofre','Compartilhada','Café']);
    assert.deepEqual(libraryBreadcrumb({id:7,name:'Cofre'}, notes[0], []), ['Cofre','DNS']);
    assert.deepEqual(libraryBreadcrumb({id:7,name:'Cofre'}, notes[3], folders), []);
});
test('ciclo ou autorreferência não trava exploração nem revela nome de ancestral inexistente', () => {
    const invalid = [{...folders[0], parent_id: 2}, {...folders[1], parent_id: 1}, {...folders[2], parent_id: 3}];
    assert.deepEqual(keys(libraryRows(7, invalid, notes, [], '')), ['note-b']);
});

test('cofre novo inicia recolhido; abertura manual, atualização e filtro não expandem pastas novas', () => {
    const initial=libraryRows(7,folders,notes,[],'');
    assert.deepEqual(keys(initial), ['folder-3','folder-1','note-b']);
    assert.ok(initial.filter(r=>r.kind==='folder').every(r=>!r.expanded));
    assert.deepEqual(keys(libraryRows(7,folders,notes,[1],'')),['folder-3','folder-1','folder-2','note-b']);
    const expanded=retainExpandedFolders(folders,[1,1,4,999]);
    assert.deepEqual(expanded,[1]);
    assert.deepEqual(keys(libraryRows(7,folders,notes,expanded,'DNS')),['folder-1','folder-2','note-a']);
    assert.deepEqual(keys(libraryRows(7,folders,notes,expanded,'')),['folder-3','folder-1','folder-2','note-b']);
});
