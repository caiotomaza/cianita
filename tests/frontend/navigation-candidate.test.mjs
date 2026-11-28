import test from 'node:test';
import assert from 'node:assert/strict';
import { createNavigationCandidate } from '../../resources/js/experimental/navigation-candidate.ts';

const a = '00000000-0000-4000-8000-000000000001';
const b = '00000000-0000-4000-8000-000000000002';
const hidden = '00000000-0000-4000-8000-000000000003';
const view = () => ({
    vault_id: 7, selected: a,
    nodes: [{ id: a, title: 'A <img src=x>', version: 1 }, { id: b, title: 'B', version: 2 }],
    edges: [{ from: a, to: b }], outline: [{ ordinal: 0, level: 1, text: 'Título' }], favorites: [b],
});

test('projection copies only allowed fields and preserves literal titles', () => {
    const state = createNavigationCandidate();
    const ticket = state.begin(1, 7, 1);
    const incoming = view();
    incoming.nodes[0].private = 'ignored';
    assert.equal(state.accept(ticket, incoming), true);
    assert.deepEqual(state.snapshot(), view());
    incoming.nodes[0].title = 'changed';
    assert.equal(state.snapshot().nodes[0].title, 'A <img src=x>');
});

test('private endpoints, selected note and favorites fail closed', () => {
    const state = createNavigationCandidate();
    for (const change of [{ edges: [{ from: a, to: hidden }] }, { selected: hidden }, { favorites: [hidden] },
        { vault_id: 8 }, { nodes: [view().nodes[0], view().nodes[0]] }, { outline: [{ ordinal: 1, level: 7, text: 'bad' }] }]) {
        const ticket = state.begin(1, 7, 1);
        assert.equal(state.accept(ticket, { ...view(), ...change }), false);
        assert.equal(state.snapshot(), null);
    }
});

test('account change, revocation and late response cannot restore a private view', () => {
    const state = createNavigationCandidate();
    const old = state.begin(1, 7, 1);
    assert.equal(state.accept(old, view()), true);
    const next = state.begin(2, 7, 2);
    assert.equal(state.snapshot(), null);
    assert.equal(state.accept(old, view()), false);
    assert.equal(state.accept(next, { ...view(), favorites: [] }), true);
    state.revoke();
    assert.equal(state.snapshot(), null);
    assert.equal(state.accept(next, view()), false);
});

test('rejects oversized corpus and invalid scope without a partial graph', () => {
    const state = createNavigationCandidate();
    assert.equal(state.begin(0, 7, 1), null);
    let ticket = state.begin(1, 7, 1);
    assert.equal(state.accept(ticket, { ...view(), nodes: Array(65).fill(view().nodes[0]) }), false);
    ticket = state.begin(1, 7, 1);
    assert.equal(state.accept(ticket, { ...view(), edges: Array(513).fill(view().edges[0]) }), false);
    ticket = state.begin(1, 7, 1);
    assert.equal(state.accept(ticket, { ...view(), outline: Array(129).fill(view().outline[0]) }), false);
});
