import test from 'node:test';
import assert from 'node:assert/strict';
import {canUseContinuous,describeLines,lineOffset,linePosition,moveLine,replaceLine,touchesLiteralSource} from '../../resources/js/features/workspace/continuous-editor.ts';

test('linha movida preserva fonte, linhas vazias, indentação e caracteres Unicode',()=>{
 const source='# Título\n\n  café 📝\n- item\n';
 const moved=moveLine(source,2,-1);assert.equal(moved.text,'# Título\n  café 📝\n\n- item\n');assert.equal(moved.line,1);
 assert.equal(moveLine(moved.text,1,1).text,source);assert.equal(moveLine(source,0,-1).text,source);assert.equal(moveLine(source,4,1).text,source);
});
test('colagem e divisão preservam as linhas adjacentes e a quebra final',()=>{
 const source='antes\nmeio\ndepois\n';const result=replaceLine(source,1,'# Cabeçalho\ncorpo');
 assert.deepEqual(result,{text:'antes\n# Cabeçalho\ncorpo\ndepois\n',offset:6});assert.equal(replaceLine(source,9,'erro').text,source);
 assert.equal(replaceLine('',0,'x').text,'x');
});
test('posições UTF-16 são reversíveis inclusive em linhas vazias e emoji',()=>{
 const source='📝\n\ntexto\n';for(let i=0;i<=source.length;i++){const p=linePosition(source,i);assert.equal(lineOffset(source,p.line)+p.column,i);}
});
test('títulos são decorados sem mutar o Markdown e cercas/frontmatter permanecem literais',()=>{
 const source='---\ntitle: Teste\n---\n# Título\n```md\n# Literal\n```\n> Citação\n- item\n<script>alert(1)</script>';
 const rows=describeLines(source);assert.equal(rows.map(x=>x.raw).join('\n'),source);assert.deepEqual(rows.map(x=>x.kind),['literal','literal','literal','h1','literal','literal','literal','quote','text','text']);assert.equal(rows[3].label,'Título');assert.equal(rows.at(-1).label,'<script>alert(1)</script>');
});
test('documentos grandes e quebras CRLF mantêm edição de origem integral',()=>{
 assert.ok(canUseContinuous(''));assert.ok(canUseContinuous('a\n'.repeat(999)));assert.ok(!canUseContinuous('a\n'.repeat(1000)));assert.ok(!canUseContinuous('a\r\nb'));assert.ok(!canUseContinuous('x'.repeat(200001)));
});

test('formatação de fonte não interpreta YAML nem código literal',()=>{
 const source='---\r\ntitle: A\r\n---\r\ntexto 😀\r\n```md\r\n# literal\r\n```\r\nfim';
 assert.equal(touchesLiteralSource(source,source.indexOf('title'),source.indexOf('title')+5),true);
 assert.equal(touchesLiteralSource(source,source.indexOf('texto'),source.indexOf('texto')+8),false);
 assert.equal(touchesLiteralSource(source,source.indexOf('literal'),source.length),true);
 assert.equal(touchesLiteralSource(source,source.indexOf('fim'),source.length),false);
});
