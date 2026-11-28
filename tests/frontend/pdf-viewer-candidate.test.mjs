import test from 'node:test';
import assert from 'node:assert/strict';
import { PdfViewerCandidate, embeddedPdfAction, pdfFailure } from '../../resources/js/experimental/pdf-viewer-candidate.ts';

const hash = 'a'.repeat(64);
const scope = { account: '7', vault: 1, document: '9e81d3a1-8c68-43bc-bd62-f5af1069be1b',
    version: 1, originalHash: hash, representationHash: hash, generation: 3, representation: 'original' };
const context = { scope, bytes: 100, authorized: true, committed: true, active: true,
    policyApproved: true, sandboxVerified: true };
const limits = { maxBytes: 100, maxPages: 3, minZoom: 50, maxZoom: 200,
    maxPixels: 40000, maxRangeBytes: 20, maxTextChars: 100 };
function ready(text = true) {
    const viewer = new PdfViewerCandidate();
    const ticket = viewer.open(context, limits);
    assert.ok(ticket);
    assert.equal(viewer.complete(ticket, context, 3, text), true);
    return { viewer, ticket };
}

test('abre apenas representação aprovada e vinculada ao original', () => {
    for (const flag of ['authorized', 'committed', 'active', 'policyApproved', 'sandboxVerified']) {
        const v = new PdfViewerCandidate();
        assert.equal(v.open({ ...context, [flag]: false }, limits), null);
        assert.equal(v.phase, 'revoked');
    }
    const v = new PdfViewerCandidate();
    assert.equal(v.open({ ...context, scope: { ...scope, representationHash: 'b'.repeat(64) } }, limits), null);
    assert.ok(v.open({ ...context, scope: { ...scope, representation: 'derived', representationHash: 'b'.repeat(64) } }, limits));
    assert.equal(v.open({ ...context, bytes: 101 }, limits), null);
    assert.equal(v.phase, 'unsupported');
});

test('navegação e zoom respeitam páginas e pixels', () => {
    const { viewer, ticket } = ready();
    assert.deepEqual(viewer.view(ticket, context), { page: 1, pages: 3, zoom: 100, textAvailable: true });
    assert.equal(viewer.navigate(ticket, context, 3), true);
    for (const page of [0, 4, 1.5, NaN]) assert.equal(viewer.navigate(ticket, context, page), false);
    assert.equal(viewer.zoom(ticket, context, 200, 100, 100), true);
    assert.equal(viewer.zoom(ticket, context, 200, 101, 100), false);
    assert.equal(viewer.zoom(ticket, context, 201, 1, 1), false);
    assert.equal(viewer.zoom(ticket, context, 49, 1, 1), false);
    assert.equal(viewer.zoom(ticket, context, 100, Infinity, 1), false);
    assert.equal(viewer.view(ticket, context).zoom, 200);
});

test('Range limitado e autorizado novamente, sem URL', () => {
    const v = new PdfViewerCandidate();
    const t = v.open(context, limits);
    assert.equal(v.range(t, context, 80, 99), 'bytes=80-99');
    for (const [a, b] of [[0, 20], [-1, 0], [99, 100], [20, 19], [1.1, 2], [0, Infinity]]) {
        assert.equal(v.range(t, context, a, b), null);
    }
    assert.equal(v.range(t, { ...context, authorized: false }, 0, 1), null);
    assert.equal(v.phase, 'revoked');
    assert.equal(v.range(t, context, 0, 1), null);
});

test('troca de escopo e resposta obsoleta não publicam metadados', () => {
    const v = new PdfViewerCandidate();
    const a = v.open(context, limits);
    const next = { ...context, scope: { ...scope, version: 2 } };
    const b = v.open(next, limits);
    assert.equal(v.complete(a, context, 1, true), false);
    assert.equal(v.fail(a, 403), false);
    assert.equal(v.phase, 'loading');
    assert.equal(v.complete(b, next, 3, true), true);
    assert.equal(v.view(b, { ...next, scope: { ...next.scope, generation: 4 } }), null);
    assert.equal(v.phase, 'revoked');
});

test('versão, conta, hash, cofre e representação devem coincidir', () => {
    for (const change of [{ account: '8' }, { vault: 2 }, { version: 2 }, { originalHash: 'b'.repeat(64), representationHash: 'b'.repeat(64) },
        { representation: 'derived' }, { document: '9e81d3a1-8c68-43bc-bd62-f5af1069be1c' }]) {
        const { viewer, ticket } = ready();
        assert.equal(viewer.view(ticket, { ...context, scope: { ...scope, ...change } }), null);
        assert.equal(viewer.phase, 'revoked');
    }
});

test('texto ausente não inventa OCR; busca literal não avalia HTML', () => {
    const { viewer, ticket } = ready();
    assert.equal(viewer.find(ticket, context, 1, 'Café <script>', '<script>'), 5);
    assert.equal(viewer.find(ticket, context, 1, 'Café', 'café'), -1);
    assert.equal(viewer.find(ticket, context, 2, 'Café', 'Café'), null);
    assert.equal(viewer.find(ticket, context, 1, 'x'.repeat(101), 'x'), null);
    const scanned = ready(false);
    assert.equal(scanned.viewer.find(scanned.ticket, context, 1, '', 'texto'), null);
});

test('nega ações incorporadas e classifica erros por mensagens fixas PT-BR', () => {
    for (const action of ['javascript:alert(1)', 'https://example.invalid', 'file:///etc/passwd',
        'data:text/html,x', { kind: 'GoTo', page: 1 }, { kind: 'Launch' }, { kind: 'URI' }, null]) {
        assert.equal(embeddedPdfAction(action), null);
    }
    assert.equal(pdfFailure('PasswordException').kind, 'encrypted');
    assert.equal(pdfFailure('InvalidPDFException').kind, 'invalid');
    assert.equal(pdfFailure(403).kind, 'access');
    assert.equal(pdfFailure('segredo em stderr').message.includes('segredo'), false);
    const { viewer, ticket } = ready();
    assert.equal(viewer.fail(ticket, 'PasswordException'), true);
    assert.equal(viewer.phase, 'unsupported');
    assert.equal(viewer.view(ticket, context), null);
});

test('metadados excessivos ou inválidos nunca entram em ready', () => {
    for (const pages of [0, 4, NaN, Infinity, 1.5]) {
        const v = new PdfViewerCandidate();
        const t = v.open(context, limits);
        assert.equal(v.complete(t, context, pages, true), false);
        assert.equal(v.phase, 'unsupported');
    }
    const v = new PdfViewerCandidate();
    assert.equal(v.open(context, { ...limits, maxPixels: -1 }), null);
});
