import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const read = path => readFileSync(new URL('../../' + path, import.meta.url), 'utf8');
test('document reader uses escaped text and no editor or generated HTML', () => {
    const reader = read('resources/js/components/DocumentReader.vue');
    assert.doesNotMatch(reader, /v-html|contenteditable|<textarea/);
    assert.match(reader, /\{\{ cell \}\}/);
    assert.match(reader, /Baixar original/);
    assert.match(read('resources/js/App.vue'), /v-else-if="currentNote\?\.original_sha256"/);
});
test('folder importer sends original bytes by multipart, without old fixed size check', () => {
    const app = read('resources/js/App.vue');
    assert.match(app, /form\.append\('file', entry\.file, entry\.file\.name\)/);
    assert.match(app, /kind:'folder-plan'/);
    assert.doesNotMatch(app, /file\.size > 1000000|f\.size > 1000000/);
    assert.match(read('.dockerignore'), /^!docker\/99-cianita-import\.ini$/m);
});
