import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, readdirSync, existsSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
const root = fileURLToPath(new URL('../../', import.meta.url));
const read = p => readFileSync(join(root, p), 'utf8');

test('identidade visual local está disponível no build Docker e nas telas', () => {
    assert.doesNotMatch(read('resources/js/App.vue'), /\ssrc="\/brand\/cianita\.svg"/);
    assert.match(read('public/brand/cianita.svg'), /viewBox="0 0 32 32"/);
    assert.match(read('.dockerignore'), /^!public\/brand\/cianita\.svg$/m);
    for (const p of ['resources/js/App.vue', 'resources/views/auth/login.blade.php', 'resources/views/partials/management-header.blade.php', 'resources/views/app.blade.php']) {
        assert.ok(read(p).includes('/brand/cianita.svg'), p);
        assert.ok(!read(p).includes('>◆<'), p);
    }
});

test('componentes usam apenas ícones definidos localmente', () => {
    const icons = read('resources/js/components/AppIcon.vue');
    const available = new Set([...icons.matchAll(/^    (\w+): '/gm)].map(m => m[1]));
    const files = ['resources/js/App.vue', ...readdirSync(join(root, 'resources/js/components')).filter(f => f.endsWith('.vue')).map(f => 'resources/js/components/' + f)];
    for (const path of files) {
        for (const match of read(path).matchAll(/<AppIcon name="(\w+)"/g)) assert.ok(available.has(match[1]), path + ': ' + match[1]);
    }
});

test('entrada CSS importa camadas locais, com suporte ao movimento reduzido', () => {
    const imports = [...read('resources/css/app.css').matchAll(/@import '\.\/(.*?)';/g)].map(m => m[1]);
    assert.deepEqual(imports, ['tokens.css', 'foundation.css', 'refinement.css', 'auth-management.css', 'workspace.css', 'home-and-menus.css', 'personal-space.css', 'interaction-r6.css', 'import-feedback.css', 'settings.css']);
    for (const file of imports) {
        assert.ok(existsSync(join(root, 'resources/css', file)));
        assert.doesNotMatch(read('resources/css/' + file), /url\(\s*['"]?https?:/i);
    }
    assert.match(read('resources/css/refinement.css'), /prefers-reduced-motion: reduce/);
    assert.match(read('resources/css/auth-management.css'), /prefers-reduced-motion: reduce/);
});
