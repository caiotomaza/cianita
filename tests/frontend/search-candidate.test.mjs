import test from 'node:test';
import assert from 'node:assert/strict';
import { createSearchCandidate } from '../../resources/js/experimental/search-candidate.ts';

const hit = { id: '9e81d3a1-8c68-43bc-bd62-f5af1069be1b', vault_id: 1, version: 1, title: 'Café', snippet: 'Texto <b>literal</b>' };

test('candidate accepts a scoped result and literal suggestions without persisting or interpreting markup', () => {
    const state = createSearchCandidate();
    const ticket = state.begin(1, 1, [1, 1]);
    assert.deepEqual(ticket.vaults, [1]);
    assert.equal(state.accept(ticket, { total: 2, hits: [hit] }), true);
    assert.equal(state.acceptSuggestions(ticket, ['Café']), true);
    assert.deepEqual(state.snapshot(), { result: { total: 2, hits: [hit] }, suggestions: ['Café'] });
});

test('older requests cannot replace a new scope, count or autocomplete', () => {
    const state = createSearchCandidate();
    const old = state.begin(1, 1, [1]);
    const next = state.begin(1, 2, [2]);
    assert.equal(state.accept(old, { total: 1, hits: [hit] }), false);
    assert.equal(state.acceptSuggestions(old, ['Privado']), false);
    assert.equal(state.accept(next, { total: 0, hits: [] }), true);
    assert.deepEqual(state.snapshot(), { result: { total: 0, hits: [] }, suggestions: [] });
});

test('observed revocation clears results, totals and suggestions and rejects late responses', () => {
    const state = createSearchCandidate();
    const ticket = state.begin(1, 1, [1]);
    state.accept(ticket, { total: 1, hits: [hit] });
    state.acceptSuggestions(ticket, ['Café']);
    state.revoke();
    assert.deepEqual(state.snapshot(), { result: null, suggestions: [] });
    assert.equal(state.accept(ticket, { total: 1, hits: [hit] }), false);
    assert.equal(state.acceptSuggestions(ticket, ['Café']), false);
});

test('invalid scopes and cross-vault results fail closed', () => {
    const state = createSearchCandidate();
    assert.equal(state.begin(1, 1, []), null);
    assert.equal(state.begin(1, 1, [0]), null);
    const ticket = state.begin(1, 1, [2]);
    assert.equal(state.accept(ticket, { total: 1, hits: [hit] }), false);
    assert.deepEqual(state.snapshot(), { result: null, suggestions: [] });
});

test('rejects malformed totals and page bounds', () => {
    const state = createSearchCandidate();
    let ticket = state.begin(1, 1, [1]);
    assert.equal(state.accept(ticket, { total: 0, hits: [hit] }), false);
    ticket = state.begin(1, 1, [1]);
    assert.equal(state.accept(ticket, { total: 21, hits: Array(21).fill(hit) }), false);
    ticket = state.begin(1, 1, [1]);
    assert.equal(state.acceptSuggestions(ticket, Array(11).fill('cafe')), false);
});
