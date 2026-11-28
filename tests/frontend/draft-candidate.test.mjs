import test from 'node:test';
import assert from 'node:assert/strict';
import { DraftCandidate } from '../../resources/js/experimental/draft-candidate.ts';

const scope = { account: '7', vault: 1, note: '9e81d3a1-8c68-43bc-bd62-f5af1069be1b' };
const base = { scope, version: 1, title: 'Café', body: '---\r\nnome: Café\r\n---\r\n\r\n😀\r\n ' };
const local = { title: 'Cafe\u0301', body: base.body + '\r\nMinha edição\n' };
function draft() {
    const d = new DraftCandidate();
    assert.equal(d.open(base, true), true);
    assert.equal(d.edit(local), true);
    return d;
}

test('salvar confirma somente versão e texto exatos; não normaliza fonte', () => {
    const d = draft();
    const t = d.beginSave();
    assert.equal(t.version, 1);
    assert.deepEqual(t.text, local);
    assert.equal(d.edit({ title: '', body: '' }), false);
    assert.equal(d.close(true), false);
    assert.equal(d.complete(t, { ...base, ...local, version: 2 }), true);
    assert.equal(d.phase, 'clean');
    assert.deepEqual(d.local, local);
});

test('409 conserva rascunho, exige comparação e rebase manual na nova versão', () => {
    const d = draft();
    assert.equal(d.fail(d.beginSave(), 409), true);
    assert.deepEqual(d.local, local);
    assert.equal(d.beginSave(), null);
    assert.equal(d.open({ ...base, version: 2 }, true), false);
    assert.equal(d.close(), false);
    const remote = { ...base, body: 'Outra edição', version: 2 };
    assert.equal(d.complete(d.beginCompare(), remote), true);
    assert.deepEqual(d.remote, remote);
    assert.deepEqual(d.local, local);
    const merged = { title: local.title, body: remote.body + '\n' + local.body };
    assert.equal(d.rebase(merged), true);
    assert.equal(d.beginSave().version, 2);
    assert.deepEqual(d.local, merged);
});

test('409 com mesma versão não permite forçar publicação de journal pendente', () => {
    const d = draft();
    d.fail(d.beginSave(), 409);
    assert.equal(d.complete(d.beginCompare(), base), false);
    assert.equal(d.phase, 'uncertain');
    assert.equal(d.rebase(local), false);
    assert.equal(d.beginSave(), null);
    assert.deepEqual(d.local, local);
});

test('503, rede e resposta divergente não confirmam nem descartam', () => {
    for (const status of [503, 0, 500]) {
        const d = draft();
        assert.equal(d.fail(d.beginSave(), status), true);
        assert.equal(d.phase, 'uncertain');
        assert.deepEqual(d.local, local);
        assert.equal(d.beginSave(), null);
    }
    const d = draft();
    assert.equal(d.complete(d.beginSave(), { ...base, version: 2 }), false);
    assert.equal(d.phase, 'uncertain');
    assert.deepEqual(d.local, local);
});

test('respostas atrasadas ou duplicadas não alteram outra sessão', () => {
    const d = draft();
    const old = d.beginSave();
    d.revoke();
    const other = { ...base, scope: { ...scope, account: '8' } };
    assert.equal(d.open(other, true), true);
    d.edit(local);
    const current = d.beginSave();
    assert.equal(d.complete(old, { ...base, ...local, version: 2 }), false);
    assert.equal(d.fail(old, 401), false);
    assert.equal(d.phase, 'saving');
    assert.equal(d.complete(current, { ...other, ...local, version: 2 }), true);
    assert.equal(d.complete(current, { ...other, version: 3 }), false);
});

test('perda de acesso e divergência de escopo limpam referências internas', () => {
    for (const status of [401, 403, 404, 419]) {
        const d = draft();
        d.fail(d.beginSave(), status);
        assert.equal(d.local, null);
        assert.equal(d.remote, null);
        assert.equal(d.beginSave(), null);
    }
    for (const changed of [{ account: '8' }, { vault: 2 }, { note: '00000000-0000-0000-0000-000000000000' }]) {
        const d = draft();
        assert.equal(d.complete(d.beginSave(), { ...base, ...local, version: 2, scope: { ...scope, ...changed } }), false);
        assert.equal(d.local, null);
    }
});

test('leitor não edita nem salva; contexto inválido é rejeitado', () => {
    const d = new DraftCandidate();
    assert.equal(d.open({ ...base, version: 0 }, true), false);
    assert.equal(d.open({ ...base, scope: { ...scope, account: '' } }, true), false);
    assert.equal(d.open(base, false), true);
    assert.equal(d.edit(local), false);
    assert.equal(d.beginSave(), null);
    assert.equal(d.beginCompare(), null);
    assert.equal(d.rebase(local), false);
});

test('descarte explícito e escolha remota limpam estado sujo', () => {
    const d = draft();
    assert.equal(d.close(), false);
    assert.equal(d.close(true), true);
    assert.equal(d.local, null);
    const other = draft();
    other.fail(other.beginSave(), 409);
    const remote = { ...base, version: 2 };
    other.complete(other.beginCompare(), remote);
    assert.equal(other.rebase(remote), true);
    assert.equal(other.phase, 'clean');
    assert.equal(other.beginSave(), null);
});

test('tickets inexistentes e dados malformados são rejeitados sem aplicar estado', () => {
    const d = new DraftCandidate();
    assert.equal(d.open(null, true), false);
    assert.equal(d.open({ ...base, scope: null }, true), false);
    assert.equal(d.open(base, true), true);
    assert.equal(d.fail(null, 403), false);
    assert.equal(d.complete(null, base), false);
    assert.equal(d.edit(null), false);
    assert.equal(d.edit(local), true);
    assert.equal(d.complete(d.beginSave(), null), false);
    assert.deepEqual(d.local, local);
    assert.equal(d.phase, 'uncertain');
    assert.equal(d.complete(d.beginCompare(), { ...base, version: NaN }), false);
    assert.deepEqual(d.local, local);
});

test('422 de validação anterior à escrita permite corrigir o rascunho', () => {
    const d = draft();
    assert.equal(d.fail(d.beginSave(), 422), true);
    assert.equal(d.phase, 'dirty');
    assert.deepEqual(d.local, local);
    assert.equal(d.edit({ ...local, title: 'Corrigido' }), true);
    assert.equal(d.beginSave().version, 1);
});
