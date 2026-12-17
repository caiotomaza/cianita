import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';
import { browserTabTitle } from '../../resources/js/features/vaults/vault-access.ts';

const owned = { id: 1, name: 'Estudos & Redes', owner_id: 1, access_origin: 'owned', access_role: 'owner', can_edit: true };
const shared = { id: 2, name: 'Documentação', owner_id: 2, access_origin: 'direct', access_role: 'viewer', can_edit: false };

test('título acompanha o cofre aberto, não a seleção ou a nota', () => {
    assert.equal(browserTabTitle(null, false), 'Cianita');
    assert.equal(browserTabTitle(owned, false), 'Estudos & Redes');
    assert.equal(browserTabTitle(shared, false), 'Documentação');
    assert.equal(browserTabTitle({...owned, name: 'Novo nome'}, false), 'Novo nome');
    assert.equal(browserTabTitle(null, false), 'Cianita');
});
test('sessão expirada, cofre invisível ou nome inválido usam a marca', () => {
    assert.equal(browserTabTitle(owned, true), 'Cianita');
    assert.equal(browserTabTitle({...owned, access_role: 'viewer'}, false), 'Cianita');
    assert.equal(browserTabTitle({...owned, name: '  '}, false), 'Cianita');
    assert.equal(browserTabTitle({...owned, name: null}, false), 'Cianita');
});
test('nomes autorizados são atribuídos como texto, sem interpretação de HTML', () => {
    assert.equal(browserTabTitle({...owned, name: '<b>Teste</b>'}, false), '<b>Teste</b>');
    const app = readFileSync(new URL('../../resources/js/App.vue', import.meta.url), 'utf8');
    assert.match(app, /watch\(\(\) => browserTabTitle\(currentVault\.value, loginRequired\.value\), title => \{\s*document\.title = title;\s*\}, \{ immediate: true, flush: 'sync' \}\)/);
    assert.match(app, /const currentVault = computed\(\(\) => vaults\.value\.find\(\(v\) => v\.id === currentVaultId\.value && isVisibleVault\(v\)\) \?\? null\);/);
    assert.match(app, /onUnmounted\(\(\) => \{\s*document\.title = browserTabTitle\(null, false\);/);
});
test('páginas Blade iniciam com Cianita, inclusive antes do JavaScript', () => {
    const base = new URL('../../resources/views/', import.meta.url);
    let pages = 0;
    for (const f of readdirSync(base, { recursive: true })) {
        if (!f.endsWith('.blade.php')) continue;
        const html = readFileSync(new URL(f, base), 'utf8');
        for (const title of html.matchAll(/<title>(.*?)<\/title>/g)) {
            assert.equal(title[1], 'Cianita', f);
            pages++;
        }
    }
    assert.equal(pages, 11);
});
