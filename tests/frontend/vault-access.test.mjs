import test from 'node:test';
import assert from 'node:assert/strict';
import { deniedEditor, groupVisibleVaults, isVisibleVault, mayEdit, refreshedSelection, isAccessLoss } from '../../resources/js/features/vaults/vault-access.ts';

const owned = { id: 1, name: 'Próprio', owner_id: 1, access_origin: 'owned', access_role: 'owner', can_edit: true };
const shared = { id: 2, name: 'Compartilhado', owner_id: 2, access_origin: 'direct', access_role: 'viewer', can_edit: false };
const editor = { ...shared, id: 3, access_role: 'editor', can_edit: true };

test('separa acessos descritos pelo servidor', () => {
    assert.deepEqual(groupVisibleVaults([shared, owned, editor]), { owned: [owned], shared: [shared, editor] });
});
test('papel desconhecido, origem não suportada e flags incoerentes não aparecem', () => {
    for (const vault of [
        { ...shared, access_role: 'admin' },
        { ...shared, access_origin: 'inherited' },
        { ...shared, can_edit: true },
        { ...editor, can_edit: false },
        { ...owned, access_role: 'viewer' },
        { ...owned, id: 0 },
        { ...owned, id: '1' },
        { ...owned, can_edit: undefined },
    ]) {
        assert.equal(isVisibleVault(vault), false);
        assert.equal(mayEdit(vault), false);
        assert.deepEqual(groupVisibleVaults([vault]), { owned: [], shared: [] });
    }
});
test('somente proprietário e editor válidos habilitam edição', () => {
    assert.equal(mayEdit(owned), true);
    assert.equal(mayEdit(editor), true);
    assert.equal(mayEdit(shared), false);
    assert.equal(mayEdit(null), false);
});
test('atualização preserva seleção ainda visível e rebaixa edição', () => {
    const downgraded = { ...editor, access_role: 'viewer', can_edit: false };
    assert.equal(refreshedSelection([owned, downgraded], editor.id), editor.id);
    assert.equal(mayEdit(downgraded), false);
});
test('revogação não seleciona outro cofre implicitamente', () => {
    assert.equal(refreshedSelection([owned], shared.id), null);
    assert.equal(refreshedSelection([], shared.id), null);
    assert.equal(refreshedSelection([{ ...shared, access_role: 'admin' }], shared.id), null);
});
test('carga inicial escolhe primeiro acesso reconhecido ou nenhum', () => {
    assert.equal(refreshedSelection([{ ...shared, access_role: 'admin' }, owned], null), owned.id);
    assert.equal(refreshedSelection([], null), null);
});
test('negação encerra contexto; conflito e indisponibilidade não são negação', () => {
    for (const status of [401, 403, 404]) assert.equal(isAccessLoss(status), true);
    for (const status of [0, 409, 419, 422, 429, 500, 503]) assert.equal(isAccessLoss(status), false);
});
test('negação oculta nota e preserva apenas rascunho sujo em memória', () => {
    assert.deepEqual(deniedEditor(false, 'Original', 'Corpo'), {
        note: null, suspended: false, title: '', body: '',
    });
    const suspended = deniedEditor(true, 'Editado', 'Rascunho');
    assert.deepEqual(suspended, { note: null, suspended: true, title: 'Editado', body: 'Rascunho' });
    assert.deepEqual(deniedEditor(suspended.suspended, suspended.title, suspended.body), suspended);
});
