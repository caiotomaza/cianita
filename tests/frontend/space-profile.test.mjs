import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {stripTypeScriptTypes} from 'node:module';

const read = path => readFileSync(new URL('../../' + path, import.meta.url), 'utf8');
const app = read('resources/js/App.vue');
const component = read('resources/js/components/SpaceProfileMenu.vue');
const css = read('resources/css/personal-space.css');
const header = app.match(/<header class="space-header">[\s\S]*?<\/header>/)[0];
const sidebar = app.match(/<aside id="space-sidebar"[\s\S]*?<\/aside>/)[0];

test('Meu espaço: cabeçalho preserva marca, filtro e controle mobile, sem atalhos da conta', () => {
    assert.match(header, /space-brand/);
    assert.match(header, /v-model="spaceSearch"/);
    assert.match(header, /aria-controls="space-sidebar"/);
    assert.doesNotMatch(header, /space-header-tools|openSettings|openHelp|space-avatar/);
    assert.doesNotMatch(sidebar, /cofre\(s\) próprio\(s\)|Consultar armazenamento|space-storage-shortcut/);
    assert.match(sidebar, /<SpaceProfileMenu :name="accountName" :initials="accountInitials" :avatar-url="hasAvatar \? avatarUrl : null"/);
    assert.match(app, /id:'storage',label:'Armazenamento'/);
});

test('perfil usa fonte autorizada, fallback e ações reais; mantém POST, CSRF e guardas de logout', () => {
    assert.match(app, /const avatarUrl=computed\(\(\)=>'\/profile\/avatar\?v='\+avatarRevision.value\)/);
    assert.match(sidebar, /@avatar-error="hasAvatar=false" @settings="openSettings\(\)" @help="openHelp\(\)" @logout="submitLogout"/);
    assert.match(sidebar, /:logout-disabled="busy \|\| importActive"/);
    assert.match(sidebar, /:settings-disabled="managementBusy \|\| busy \|\| loginRequired"/);
    assert.match(component, /<span class="space-avatar" aria-hidden="true">\{\{ initials \}\}<img v-if="avatarUrl" :src="avatarUrl" alt=""/);
    assert.match(component, /<form action="\/logout" method="post" @submit="logout">\s*<input type="hidden" name="_token" :value="csrfToken"/);
    const labels = [...component.matchAll(/<AppIcon name="(settings|help|logout)"\/> ([^<]+)/g)].map(m => m[2]);
    assert.deepEqual(labels, ['Configurações', 'Ajuda e feedback', 'Sair']);
    assert.doesNotMatch(component, /Baixar aplicativo móvel|v-html|localStorage/);
});

test('CSS determina eixo da área principal, 50% no desktop, 100% no mobile e perfil fixado abaixo da navegação', () => {
    assert.match(css, /\.space-shell \{[^}]*grid-template-columns:var\(--space-sidebar-width\) minmax\(0,1fr\)/);
    assert.match(css, /\.space-header \{[^}]*grid-template-columns:var\(--space-sidebar-width\) minmax\(0,1fr\)[^}]*padding:var\(--space-8\) var\(--space-panel-margin\) var\(--space-8\) 0/);
    assert.match(css, /\.space-search \{ grid-column:2; justify-self:center; width:50%/);
    assert.match(css, /@media\(max-width:48rem\) \{[^\n]*\.space-search \{grid-column:1\/-1;width:100%/);
    assert.match(css, /\.space-sidebar-nav \{[^}]*flex:1; min-height:0; overflow:auto/);
    assert.match(css, /\.space-profile-actions \{[^}]*bottom:calc\(100% \+ var\(--space-4\)\)/);
});

const code = stripTypeScriptTypes(component.slice(component.indexOf('function close('), component.indexOf('</script>')));
class FakeNode {}
function fixture() {
    const callbacks = new Map(), emitted = [], focused = [];
    const root = new FakeNode(), inside = new FakeNode(), outside = new FakeNode();
    root.contains = node => node === inside || node === root;
    const state = {
        open:{value:false}, root:{value:root},
        trigger:{value:{focus:()=>focused.push('trigger')}},
        panel:{value:{querySelector:selector=>{
            assert.equal(selector,'button:not(:disabled)');
            return {focus:()=>focused.push('action')};
        }}},
        nextTick:async()=>{}, Node:FakeNode,
        document:{addEventListener:(type,callback,capture)=>{assert.equal(capture,true);callbacks.set(type,callback);},removeEventListener:(type,callback,capture)=>{assert.equal(capture,true);assert.equal(callbacks.get(type),callback);callbacks.delete(type);}},
        onMounted: fn=>fn(), onUnmounted: fn=>{state.unmount=fn;},
        emit:(type,event)=>{emitted.push(type);if(type==='logout'&&state.blockLogout)event.preventDefault();},
    };
    const actions = new Function(...Object.keys(state),code+'\nreturn {toggle,close,closeOnEscape,focusOutside,pointerOutside,activate,logout};')(...Object.values(state));
    return {state,actions,inside,outside,callbacks,emitted,focused};
}

test('abertura, alternância e Escape restauram foco, sem interceptar tecla quando fechado', async () => {
    const f=fixture();let prevented=0,stopped=0;
    const esc={preventDefault(){prevented++;},stopPropagation(){stopped++;}};
    f.actions.closeOnEscape(esc);
    assert.equal(prevented,0);
    await f.actions.toggle();
    assert.equal(f.state.open.value,true);assert.deepEqual(f.focused,['action']);
    f.actions.closeOnEscape(esc);
    assert.equal(f.state.open.value,false);assert.deepEqual(f.focused,['action','trigger']);
    assert.equal(prevented,1);assert.equal(stopped,1);
    await f.actions.toggle();await f.actions.toggle();
    assert.equal(f.state.open.value,false);
});

test('clique/foco externos fecham sem roubar foco e listeners são removidos', async () => {
    const f=fixture();await f.actions.toggle();
    f.callbacks.get('pointerdown')({target:f.inside});assert.equal(f.state.open.value,true);
    f.callbacks.get('pointerdown')({target:f.outside});assert.equal(f.state.open.value,false);
    assert.deepEqual(f.focused,['action']);
    await f.actions.toggle();f.actions.focusOutside({relatedTarget:f.inside});assert.equal(f.state.open.value,true);
    f.actions.focusOutside({relatedTarget:f.outside});assert.equal(f.state.open.value,false);
    f.state.unmount();assert.equal(f.callbacks.size,0);
});

test('configurações/ajuda emitem apenas a ação selecionada; logout bloqueado não fecha o menu', async () => {
    const f=fixture();
    await f.actions.toggle();f.actions.activate('settings');assert.equal(f.state.open.value,false);
    await f.actions.toggle();f.actions.activate('help');assert.equal(f.state.open.value,false);
    await f.actions.toggle();f.state.blockLogout=true;
    const ev={defaultPrevented:false,preventDefault(){this.defaultPrevented=true;}};
    f.actions.logout(ev);assert.equal(ev.defaultPrevented,true);assert.equal(f.state.open.value,true);
    f.state.blockLogout=false;ev.defaultPrevented=false;f.actions.logout(ev);
    assert.equal(f.state.open.value,false);assert.deepEqual(f.emitted,['settings','help','logout','logout']);
});

test('Sobre e Ajuda exibem a revisão do marcador da aplicação sem versões fixas obsoletas', () => {
    assert.match(read('resources/views/app.blade.php'), /name="cianita-revision" content="\{\{ \\App\\Support\\ProductIdentity::presentation\(\)\['revisionLabel'\] \}\}"/);
    assert.match(app, /meta\[name="cianita-revision"\]/);
    assert.doesNotMatch(app, /Revisão local r25|Revisão local r33/);
});
