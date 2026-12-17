import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { sourceSpan, replaceSpan, tableCellSpan, escapeCell, fencedCodeSpan } from '../../resources/js/features/workspace/rendered-edit.ts';
const root = path => readFileSync(new URL('../../'+path,import.meta.url),'utf8');
test('edição de trecho mantém YAML, Unicode, CRLF e linhas adjacentes',()=>{
    const source='---\r\ntipo: teste\r\n---\r\n\r\n# Título 😀\r\n\r\n**Texto**\r\n\r\n```sh\r\necho ok\r\n```\r\n';
    const span=sourceSpan(source,{start:7,end:7});
    assert.equal(source.slice(span.start,span.end),'**Texto**');
    assert.equal(replaceSpan(source,span,'**Alterado**'),source.replace('**Texto**','**Alterado**'));
    assert.equal(replaceSpan(source,sourceSpan(source,{start:9,end:11}),'```sh\necho ok\n```'),source);
});
test('preserva BOM, final sem newline e recusa intervalos fora da fonte',()=>{
    const source='\uFEFFabc\r\nxyz';
    assert.equal(replaceSpan(source,sourceSpan(source,{start:1,end:1}),'ABC'),'\uFEFFABC\r\nxyz');
    assert.equal(sourceSpan(source,{start:3,end:3}),null);
    assert.equal(sourceSpan(source,{start:2,end:1}),null);
    assert.throws(()=>replaceSpan(source,{start:-1,end:3},'x'),RangeError);
});
test('preserva quebras mistas não modificadas e trecho antes/depois',()=>{
    const source='prefixo\r\na\r\nb\nc\r\nsufixo';
    const span=sourceSpan(source,{start:2,end:4});
    assert.equal(replaceSpan(source,span,'a\nB\nc'),'prefixo\r\na\r\nB\nc\r\nsufixo');
    assert.equal(replaceSpan(source,span,'a\nb\nc'),source);
});
test('edição de célula preserva delimitadores, cabeçalhos, alinhamento e escapes',()=>{
    const source='# A\r\n\r\n| Item | Valor |\r\n| :--- | ---: |\r\n| A | x\\|y |\r\n| B |  12  |\r\n\r\nFim';
    const range={start:3,end:6};
    const cell=tableCellSpan(source,range,2,1,2);
    assert.equal(source.slice(cell.start,cell.end),'12');
    assert.equal(replaceSpan(source,cell,'42'),source.replace('  12  ','  42  '));
    const escaped=tableCellSpan(source,range,1,1,2);
    assert.equal(source.slice(escaped.start,escaped.end),'x\\|y');
    assert.equal(escapeCell('a||b\nc\\|d'),'a\\|\\|b c\\|d');
    assert.equal(tableCellSpan(source,range,4,0,2),null);
    assert.equal(tableCellSpan(source,{start:2,end:6},0,1,2),null);
    assert.equal(tableCellSpan(source,range,1,0,3),null);
});
test('rendered editor binds the authorized draft, not contenteditable HTML; copy is app-owned',()=>{
    const app=root('resources/js/App.vue'), component=root('resources/js/components/RenderedNote.vue');
    const readingSection=app.match(/<section v-if="previewMode !== 'source'" class="markdown-reading"[\s\S]*?<\/section>/)?.[0];
    assert.ok(readingSection);
    assert.match(readingSection,/<RenderedNote\b[^\n]*:editable="canEdit && !readingOnly && !conflict"/);
    assert.match(app,/@change="value=>\{if\(canEdit&&!busy&&blockEditing\)draftBody=value\}"/);
    assert.match(component,/emit\('change', replaceSpan\(edit.original, edit.span, value\)\)/);
    assert.doesNotMatch(component,/contenteditable|innerHTML\s*=/);
    assert.match(component,/querySelectorAll<HTMLElement>\('\.md-source-content pre > code'\)/);
    assert.match(component,/navigator.clipboard.writeText\(value\)/);
    assert.match(component,/AppIcon name="copy"/);
});
test('ZIP uses multipart and new route has separate rate budget; no base64 of whole archive',()=>{
    const app=root('resources/js/App.vue');
    assert.match(app,/form\.append\('archive', job\.file, job\.file\.name\)/);
    assert.doesNotMatch(app,/encodeFile\(job\.file\)|encodeFile\(files\[0\]\)/);
    assert.match(root('routes/web.php'),/throttle:3,1,cianita-import-plan:/);
    assert.match(root('app/Support/Experimental/Portability/PortableVaultCandidate.php'),/getStreamIndex\(\$index\)/);
});

test('código editável preserva as cercas, linguagem e quebras de linha',()=>{
    const source='Antes\r\n\r\n```sh\r\necho A\r\necho B\r\n```\r\nDepois';
    const span=fencedCodeSpan(source,sourceSpan(source,{start:3,end:6}));
    assert.equal(source.slice(span.start,span.end),'echo A\r\necho B');
    assert.equal(replaceSpan(source,span,'echo C\necho B'),source.replace('echo A','echo C'));
    assert.equal(fencedCodeSpan('```sh\nsem fechamento',{start:0,end:20}),null);
    assert.equal(fencedCodeSpan('```sh\n```',{start:0,end:9}),null);
});
test('leitura não usa lápis, botões concluir ou editor com scrollbar interno',()=>{
    const component=root('resources/js/components/RenderedNote.vue'), css=root('resources/css/workspace.css');
    assert.doesNotMatch(component,/md-edit-block|Concluir trecho|Concluir célula|Concluir edição/);
    assert.match(component,/@blur="finishOnBlur"/);
    assert.match(css,/\.rendered-block-input \{[^}]*field-sizing: content;[^}]*resize: none;[^}]*overflow: hidden;/);
    assert.match(css,/body\.cianita-app \{[^}]*overflow: hidden/);
});

test('seleção literal mapeia offsets sem confundir entidades, links ou repetições', async()=>{
    const {literalSelection,textareaSelection}=await import('../../resources/js/features/workspace/rendered-edit.ts');
    const source='Antes\r\n# Título 😀\r\nDepois';
    const span=sourceSpan(source,{start:2,end:2});
    const selection=literalSelection(source,span,'Título 😀',0,6);
    assert.equal(source.slice(selection.start,selection.end),'Título');
    assert.equal(literalSelection('**x** x',{start:0,end:7},'x',0,1),null);
    assert.equal(literalSelection('[x](x)',{start:0,end:6},'x',0,1),null);
    assert.equal(literalSelection('&amp;',{start:0,end:5},'&',0,1),null);
    assert.deepEqual(textareaSelection('a\r\nb',{start:0,end:4},2,3),{start:3,end:4});
    assert.equal(textareaSelection('a',{start:0,end:1},1,2),null);
});
test('recolhimento de título termina no próximo título de nível igual ou superior; cerca não vira título',async()=>{
    const {headingSections}=await import('../../resources/js/features/workspace/rendered-edit.ts');
    const blocks=['<h1>Topo</h1>','<h2>Primeiro</h2>','<pre><code># texto</code></pre>','<h3>Filho</h3>','<p>Filho</p>','<h2>Segundo</h2>','<p>Segundo</p>','<h1>Outro</h1>'].map(html=>({html,range:null}));
    const before=JSON.stringify(blocks);
    const keys=headingSections(blocks,new Set());
    assert.equal(keys[2].key,null);
    const folded=headingSections(blocks,new Set([keys[1].key]));
    assert.deepEqual(folded.map(b=>b.hidden),[false,false,true,true,true,false,false,false]);
    assert.deepEqual(headingSections(blocks,new Set([keys[0].key])).map(b=>b.hidden),[false,true,true,true,true,true,true,false]);
    assert.equal(JSON.stringify(blocks),before);
});
test('Leitura compartilha o menu editorial, sem abrir Origem; acesso limitado não habilita edição',()=>{
    const app=root('resources/js/App.vue'), component=root('resources/js/components/RenderedNote.vue');
    assert.match(app,/menu.kind === 'edit' \|\| menu.kind === 'rendered'/);
    assert.doesNotMatch(app,/Copiar seleção/);
    assert.match(app,/commitRenderedMenu\(result.text\)/);
    assert.match(component,/emit\('menu',event,span,visible\)/);
    assert.match(component,/v-show="!sections\[index\]\?\.hidden"/);
    assert.match(app,/confirmed.body !== body/);
    assert.match(app,/currentVault.value\?\.access_origin === 'owned'/);
});
