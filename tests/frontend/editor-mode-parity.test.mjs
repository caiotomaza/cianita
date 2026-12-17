import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {stripTypeScriptTypes} from 'node:module';
import {editMarkdown} from '../../resources/js/features/workspace/markdown-edit.ts';
import {textareaSelection, replaceSpan} from '../../resources/js/features/workspace/rendered-edit.ts';
import {touchesLiteralSource, lineOffset} from '../../resources/js/features/workspace/continuous-editor.ts';

// Real functions extracted from App.vue; fake refs/transport only. Not Vue/browser E2E.
const app = readFileSync(new URL('../../resources/js/App.vue', import.meta.url),'utf8');
function extract(start, next) {
    return app.slice(app.indexOf(start),app.indexOf(next,app.indexOf(start)+start.length));
}
const code = stripTypeScriptTypes([
    extract('function openEditorMenu(', '\nfunction openReadingMenu('),
    extract('function validMenuEdit(', '\nasync function searchMenuSelection('),
    extract('function applyFormat(', '\nasync function clipboardAction('),
    extract('async function refreshEditedPreview(', '\nasync function searchContent(')
].join('\n'));
const ref=value=>({value});
function fixture(mode='source', kind='edit', body='antes\r\ntexto 😀\r\nfim') {
    const calls=[];
    const state={currentNote:ref({id:'note',version:3}),currentVaultId:ref(1),draftBody:ref(body),canEdit:ref(true),busy:ref(false),conflict:ref(false),loginRequired:ref(false),previewMode:ref(mode),menu:ref({kind}),formatAvailable:ref(true),selection:ref({start:7,end:15,note:'note',version:3,vault:1,body,read:''}),message:ref(''),error:ref(''),useContinuous:ref(false),activeLine:ref(null),literalMenu:ref(false),editorField:ref({selectionStart:6,selectionEnd:14,readOnly:false,getBoundingClientRect:()=>({left:0,top:0})}),MouseEvent:class {},liveField:()=>null,lineOffset,textareaSelection,touchesLiteralSource,editMarkdown,closeContextMenu(){state.menu.value=null;},rememberLive(offset){calls.push(['undo',offset]);},focusEditor(a,b){calls.push(['focus',a,b]);},commitRenderedMenu(text){state.draftBody.value=text;calls.push(['rendered',text]);},positionMenu(x,y,kind){calls.push(['menu',kind]);},async loadPreview(...args){calls.push(['preview',...args]);},reportFailure(error){throw error;}};
    const functions=new Function(...Object.keys(state),code+'\nreturn {openEditorMenu,validMenuEdit,applyFormat,refreshEditedPreview};')(...Object.values(state));
    return {state,calls,...functions};
}
test('Origem mapeia seleção DOM LF para bytes CRLF e ambos os painéis usam a mesma transformação',()=>{
    const body='antes\r\ntexto 😀\r\nfim';
    const source=fixture('source','edit',body);
    source.openEditorMenu({});
    assert.equal(source.state.selection.value.start,7);
    assert.equal(source.state.selection.value.end,15);
    assert.equal(body.slice(7,15),'texto 😀');
    source.applyFormat('bold');
    for(const mode of ['read','split']) {
        const rendered=fixture(mode,'rendered',body);
        rendered.applyFormat('bold');
        assert.equal(rendered.state.draftBody.value,source.state.draftBody.value);
        assert.equal(rendered.state.previewMode.value,mode);
    }
    assert.equal(source.state.draftBody.value,'antes\r\n**texto 😀**\r\nfim');
});
test('seleção não autoriza mutação após versão, cofre, rascunho, ACL ou sessão divergente',()=>{
    for(const mutate of [s=>s.currentNote.value.version++,s=>s.currentVaultId.value=2,s=>s.draftBody.value+='!',s=>s.canEdit.value=false,s=>s.loginRequired.value=true,s=>s.conflict.value=true]) {
        const f=fixture();mutate(f.state);const before=f.state.draftBody.value;
        assert.equal(f.validMenuEdit(f.state.selection.value),false);
        f.applyFormat('bold');assert.equal(f.state.draftBody.value,before);
    }
});
test('atualizar edição interpretada mantém modo dividido e recusa conflito',async()=>{
    for(const mode of ['read','split','source']) {
        const f=fixture(mode);await f.refreshEditedPreview();
        assert.deepEqual(f.calls,mode==='source'?[]:[['preview',mode,true,true]]);
        assert.equal(f.state.busy.value,false);
        f.state.conflict.value=true;const count=f.calls.length;
        await f.refreshEditedPreview();assert.equal(f.calls.length,count);
    }
});
test('entrada textarea preserva fonte original quando não houve edição e mantém finais vizinhos',()=>{
    const body='a\r\ntexto\nb\rfinal';
    const span={start:0,end:body.length};
    assert.equal(replaceSpan(body,span,'a\ntexto\nb\nfinal'),body);
    assert.equal(replaceSpan(body,span,'a\ntexto!\nb\nfinal'),'a\r\ntexto!\nb\rfinal');
});

// Structural regression: the surrounding v-if already narrows the mode.
// The full vue-tsc build remains the authoritative compilation gate.
test('painel interpretado usa a guarda de modo externa sem comparação redundante e mantém bloqueios',()=>{
    const section=app.match(/<section v-if="previewMode !== 'source'" class="markdown-reading"[\s\S]*?<\/section>/)?.[0];
    assert.ok(section);
    const rendered=section.match(/<RenderedNote\b[^\n]*\/>/)?.[0];
    assert.ok(rendered);
    assert.equal(rendered.match(/:editable="([^"]+)"/)?.[1],'canEdit && !readingOnly && !conflict');
});
