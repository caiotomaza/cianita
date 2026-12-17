import test from 'node:test';
import assert from 'node:assert/strict';
import { editMarkdown } from '../../resources/js/features/workspace/markdown-edit.ts';

test('formata somente a seleção e mantém posição editável', () => {
    const result = editMarkdown('abc texto xyz', 4, 9, 'bold');
    assert.deepEqual(result, {text:'abc **texto** xyz',start:6,end:11});
    assert.equal(editMarkdown(result.text,4,13,'bold').text,'abc texto xyz');
    assert.equal(editMarkdown(result.text,result.start,result.end,'bold').text,'abc texto xyz');
    assert.equal(editMarkdown('abc',0,3,'italic').text,'_abc_');
});
test('parágrafo, título, lista e citação atuam sobre linhas selecionadas', () => {
    const text = 'antes\nlinha 1\nlinha 2\ndepois';
    assert.equal(editMarkdown(text,6,21,'task').text,'antes\n- [ ] linha 1\n- [ ] linha 2\ndepois');
    assert.equal(editMarkdown('## Título',3,7,'h3').text,'### Título');
    assert.equal(editMarkdown('- [ ] Tarefa',6,12,'paragraph').text,'Tarefa');
    assert.equal(editMarkdown('Texto',0,5,'quote').text,'> Texto');
});
test('links e blocos são inseridos como Markdown literal', () => {
    assert.equal(editMarkdown('nota',0,4,'link').text,'[[nota]]');
    const external=editMarkdown('nota',0,4,'external');
    assert.equal(external.text.slice(external.start,external.end),'https://exemplo.com');
    assert.equal(editMarkdown('x',0,1,'codeblock').text,'```\nx\n```');
    assert.equal(editMarkdown('x',0,1,'mathblock').text,'$$\nx\n$$');
    assert.match(editMarkdown('a|b',0,3,'table').text,/a\\\|b/);
});
test('seleção vazia, limites e remoção explícita de marcação', () => {
    assert.deepEqual(editMarkdown('',0,0,'bold'),{text:'**texto**',start:2,end:7});
    assert.equal(editMarkdown('**ab**',-1,99,'clear').text,'ab');
});

test('transformações preservam CRLF, CR e finais mistos inclusive em várias linhas', () => {
    const source = 'Antes\r\nlinha 😀\r\nsegunda\nterceira\rDepois';
    const start=source.indexOf('linha'), end=source.indexOf('\rDepois');
    assert.equal(editMarkdown(source,start,end,'bullet').text,'Antes\r\n- linha 😀\r\n- segunda\n- terceira\rDepois');
    assert.equal(editMarkdown(source,start,start+8,'bold').text,'Antes\r\n**linha 😀**\r\nsegunda\nterceira\rDepois');
    assert.equal(editMarkdown('antes\r\nx',7,8,'codeblock').text,'antes\r\n```\r\nx\r\n```');
    assert.equal(editMarkdown('a\r\nb\r\nc',3,6,'h2').text,'a\r\n## b\r\nc');
});
