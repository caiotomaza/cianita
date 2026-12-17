import test from 'node:test';
import assert from 'node:assert/strict';
import { normalizeTheme, themeKey, loadTheme, saveTheme, resolveTheme } from '../../resources/js/features/preferences/theme-preference.ts';
import { accountMatches, filterNoteTitles, openTabId, visibleTabs, noteBreadcrumb, formatUpdatedAt, uiError, initialPanels, togglePanel, workspaceStatus } from '../../resources/js/features/workspace/workspace-ui.ts';

test('temas válidos, fallback seguro e preferência do sistema', () => {
    for (const v of [null, '', 'LIGHT', 'unknown', {}, undefined]) assert.equal(normalizeTheme(v), 'system');
    assert.equal(normalizeTheme('light'), 'light');
    assert.equal(normalizeTheme('dark'), 'dark');
    assert.equal(resolveTheme('system', true), 'dark');
    assert.equal(resolveTheme('system', false), 'light');
    assert.equal(resolveTheme('light', true), 'light');
    assert.equal(resolveTheme('dark', false), 'dark');
});
test('preferência local persiste somente por conta e não armazena conteúdo', () => {
    const data = new Map();
    const storage = { getItem: key => data.get(key) ?? null, setItem: (key, value) => data.set(key, value) };
    assert.equal(saveTheme(storage, '7', 'dark'), true);
    assert.equal(loadTheme(storage, '7'), 'dark');
    assert.equal(loadTheme(storage, '8'), 'system');
    assert.equal(saveTheme(storage, '8', 'light'), true);
    assert.deepEqual([...data], [['cianita.theme.v1.7', 'dark'], ['cianita.theme.v1.8', 'light']]);
    for (const id of ['', '0', '-1', '7/8', 'email@example.test']) {
        assert.equal(themeKey(id), null);
        assert.equal(saveTheme(storage, id, 'dark'), false);
        assert.equal(loadTheme(storage, id), 'system');
    }
});
test('storage indisponível ou corrompido não impede edição', () => {
    const storage = { getItem: () => { throw new Error(); }, setItem: () => { throw new Error(); } };
    assert.equal(loadTheme(storage, '7'), 'system');
    assert.equal(saveTheme(storage, '7', 'light'), false);
    assert.equal(loadTheme(null, '7'), 'system');
    assert.equal(saveTheme(null, '7', 'light'), false);
    assert.equal(loadTheme({ getItem: () => '<script>', setItem: () => {} }, '7'), 'system');
});
test('resposta de outra conta, contexto ausente ou inválido não é aceita', () => {
    assert.equal(accountMatches('7', '7'), true);
    for (const received of ['8', '', null, '07', '7 ']) assert.equal(accountMatches('7', received), false);
    assert.equal(accountMatches('', ''), false);
    assert.equal(accountMatches('0', '0'), false);
});
const notes = [
    { id: 'a', vault_id: 7, title: 'Café' },
    { id: 'b', vault_id: 7, title: 'Redes' },
    { id: 'c', vault_id: 8, title: 'Privado' },
];
test('filtro local usa apenas títulos do cofre ativo e não altera Unicode original', () => {
    assert.deepEqual(filterNoteTitles(7, notes, '  CAFE\u0301 '), [notes[0]]);
    assert.deepEqual(filterNoteTitles(7, notes, ''), notes.slice(0, 2));
    assert.deepEqual(filterNoteTitles(7, notes, 'Privado'), []);
    assert.deepEqual(filterNoteTitles(null, notes, ''), []);
    assert.equal(notes[0].title, 'Café');
});
test('abas não duplicam, não recuperam metadados de outro cofre ou revogados', () => {
    assert.deepEqual(openTabId(['a'], 'a'), ['a']);
    assert.deepEqual(openTabId(['a'], 'b'), ['a', 'b']);
    assert.deepEqual(visibleTabs(7, notes, ['b', 'a', 'b', 'c', 'missing']), [notes[1], notes[0]]);
    assert.deepEqual(visibleTabs(7, [notes[1]], ['a', 'b']), [notes[1]]);
    assert.deepEqual(visibleTabs(null, notes, ['a']), []);
});
test('breadcrumb não inventa ancestral nem mistura escopo', () => {
    assert.deepEqual(noteBreadcrumb({ id: 7, name: 'Cofre' }, notes[0]), ['Cofre', 'Notas', 'Café']);
    assert.deepEqual(noteBreadcrumb({ id: 7, name: 'Cofre' }, notes[2]), []);
    assert.deepEqual(noteBreadcrumb(null, notes[0]), []);
    assert.deepEqual(noteBreadcrumb({ id: 7, name: 'Cofre' }, null), []);
});
test('data PT-BR usa fuso local e fallback para valor inválido', () => {
    const instant = new Date(2026, 10, 28, 13, 5);
    assert.match(formatUpdatedAt(instant.toISOString()), /28\/11\/2026.*13:05/);
    assert.equal(formatUpdatedAt('invalid'), 'Data indisponível');
});
test('mensagens de HTTP são estáveis, neutras e não revelam detalhes', () => {
    assert.equal(uiError(401), uiError(419));
    assert.equal(uiError(403), uiError(404));
    assert.match(uiError(409), /rascunho/);
    assert.match(uiError(422), /campos/);
    assert.match(uiError(429), /tentativas/);
    assert.match(uiError(503), /indisponível/);
    assert.equal(uiError(500), uiError(0));
});

test('painéis iniciam recolhidos em viewport estreito e não alteram estado anterior', () => {
    assert.deepEqual(initialPanels(true), { vault: false, notes: false });
    const desktop = initialPanels(false);
    assert.deepEqual(togglePanel(desktop, 'vault', false), { vault: false, notes: true });
    assert.deepEqual(desktop, { vault: true, notes: true });
    const mobile = initialPanels(true);
    const vault = togglePanel(mobile, 'vault', true);
    assert.deepEqual(vault, { vault: true, notes: false });
    const notes = togglePanel(vault, 'notes', true);
    assert.deepEqual(notes, { vault: false, notes: true });
    assert.deepEqual(togglePanel(notes, 'notes', true), mobile);
});
test('status nunca indica salvamento anterior como sucesso de rascunho ou erro atual', () => {
    assert.deepEqual(workspaceStatus(true, '', true, false, 'Alterações salvas'), { label: 'Carregando…', tone: '' });
    assert.deepEqual(workspaceStatus(false, uiError(409), true, false, 'Alterações salvas'), { label: uiError(409), tone: 'status-error' });
    assert.deepEqual(workspaceStatus(false, '', true, false, 'Alterações salvas'), { label: 'Alterações não salvas', tone: 'status-warning' });
    assert.deepEqual(workspaceStatus(false, '', false, true, 'Pronto'), { label: 'Rascunho oculto; recuperação indisponível.', tone: 'status-warning' });
    assert.deepEqual(workspaceStatus(false, '', false, false, 'Alterações salvas'), { label: 'Alterações salvas', tone: 'status-success' });
    assert.deepEqual(workspaceStatus(false, '', false, false, 'Nota carregada'), { label: 'Nota carregada', tone: '' });
});
