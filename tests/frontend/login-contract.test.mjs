import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const read = path => readFileSync(new URL('../../' + path, import.meta.url), 'utf8');
const view = read('resources/views/auth/login.blade.php');
const css = read('resources/css/auth-management.css');
const product = read('config/cianita.php');

test('login oferece checkbox nativo, escolha inicial marcada e valor desmarcado explícito', () => {
    assert.match(view, /<input type="hidden" name="remember" value="0">/);
    assert.match(view, /<label for="remember" class="login-remember">\s*<input id="remember" type="checkbox" name="remember" value="1" aria-describedby="remember-help" @checked\(in_array\(old\('remember', '1'\), \['1', 1, true\], true\)\)>/);
    assert.match(view, /<span>Relembrar<\/span>/);
    assert.match(view, /id="remember-help"[^>]*>Até 30 dias neste dispositivo/);
    assert.doesNotMatch(view, /Contas são criadas pelo administrador da instância\.|Instância local/);
});

test('rodapé separado contém apenas dois links identificados, SVGs de 18px e sem ativos remotos', () => {
    const footer = view.match(/<footer class="login-links"[\s\S]*?<\/footer>/)?.[0];
    assert.ok(footer);
    assert.equal([...footer.matchAll(/<a /g)].length, 2);
    assert.match(footer, /href="\{\{ \$websiteUrl \}\}"/);
    assert.match(footer, /href="\{\{ \$repositoryUrl \}\}"/);
    assert.equal([...footer.matchAll(/target="_blank" rel="noopener noreferrer"/g)].length, 2);
    assert.equal([...footer.matchAll(/<svg class="app-icon" viewBox="0 0 24 24" width="18" height="18"[^>]*stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"/g)].length, 2);
    assert.doesNotMatch(footer, /<img|<script|<iframe/);
    assert.match(product, /'website_url' => 'https:\/\/caiotomaza\.github\.io\/projetos\/cianita\/'/);
    assert.match(product, /'repository_url' => 'https:\/\/github\.com\/caiotomaza\/cianita'/);
    assert.match(css, /\.login-links a:hover, \.login-links a:focus-visible \{ color: var\(--accent\)/);
    assert.match(css, /\.login-links a \{[^}]*width: var\(--action-height\); height: var\(--action-height\)/);
    assert.match(css, /grid-template-rows: minmax\(min-content, 1fr\) auto/);
});

test('informação exibida depende do marcador da imagem e do perfil efetivo', () => {
    assert.match(view, /\{\{ \$revisionLabel \}\} · \{\{ \$environmentLabel \}\}/);
    assert.match(product, /base_path\('VERSAO_LOCAL.txt'\)/);
    assert.match(read('Dockerfile'), /COPY composer\.json composer\.lock artisan LICENSE VERSAO_LOCAL\.txt \.\//);
    assert.match(read('.dockerignore'), /^!VERSAO_LOCAL\.txt$/m);
    assert.match(read('compose.local.yaml'), /CIANITA_LOCAL_LAB: "1"/);
    assert.match(read('app/Support/ProductIdentity.php'), /config\('cianita.local_lab'\) \? 'Desenvolvimento'/);
});
