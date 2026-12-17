"""Real Vue RenderedNote and App menu handlers/template; synthetic preview and clipboard transports."""
from pathlib import Path
import re, json, subprocess, sys, tempfile
from playwright.sync_api import sync_playwright
ROOT = Path(__file__).resolve().parents[2]
css = '\n'.join((ROOT/'resources/css'/line.split("'")[1]).read_text() for line in (ROOT/'resources/css/app.css').read_text().splitlines() if line.startswith('@import'))
sfc = (ROOT/'resources/js/components/RenderedNote.vue').read_text()
script, template = sfc.split('</script>',1)
script = re.sub(r'^import .*\n', '', script.replace('<script setup lang="ts">\n',''), flags=re.M)
script = re.sub(r'^const (props|emit) = define.*\n', '', script, flags=re.M)
template = template.strip().removeprefix('<template>').removesuffix('</template>').strip()
paths = dict(re.findall(r"^    (\w+): '([^']+)',", (ROOT/'resources/js/components/AppIcon.vue').read_text(), re.M))
with tempfile.TemporaryDirectory() as tmp:
    subprocess.run(['tsc','--target','ES2022','--module','ES2022','--strict','--outDir',tmp,str(ROOT/'resources/js/features/workspace/rendered-edit.ts')],check=True)
    helpers=(Path(tmp)/'rendered-edit.js').read_text().replace('export function ', 'function ')
script = subprocess.check_output(['node','-e',"const ts=require(process.argv[1]);let s=require('fs').readFileSync(0,'utf8');const r=ts.transpileModule(s,{compilerOptions:{target:ts.ScriptTarget.ES2022},reportDiagnostics:true});if(r.diagnostics.length){console.error(r.diagnostics);process.exit(1)}process.stdout.write(r.outputText)",str(Path(subprocess.check_output(['which','tsc'],text=True).strip()).resolve().parents[1])],input=script.encode()).decode()
setup = helpers + '''
const {computed,ref,watch,nextTick,onBeforeUnmount,onMounted,onUpdated}=Vue;
const AppIcon={props:['name'],setup(){return {paths:''' + json.dumps(paths) + '''}},template:'<svg class="app-icon" viewBox="0 0 24 24"><path :d="paths[name]"/></svg>'};
const RenderedNote={components:{AppIcon},props:['html','blocks','source','editable','busy','spellcheck','menuOpen'],emits:['change','editing','finish','follow','menu'],setup(props,{emit}){''' + script + '''
return {active,collapsed,sections,toggleSection,root,copyStatus,copyPrototype,cellTarget,finishing,start,update,finish,finishOnBlur,contextMenu,copyActive,clickBlock};},template:''' + json.dumps(template) + '''};
'''
app = (ROOT/'resources/js/App.vue').read_text()
menu_script = app[app.index('const contextMenu = ref<'):app.index('function closeOutside(')]
# These unrelated handlers are declarations referencing unused app services; the fixture stubs the ones used.
menu_script = subprocess.check_output(['node','-e',"const ts=require(process.argv[1]);let s=require('fs').readFileSync(0,'utf8');const r=ts.transpileModule(s,{compilerOptions:{target:ts.ScriptTarget.ES2022},reportDiagnostics:true});if(r.diagnostics.length){console.error(r.diagnostics);process.exit(1)}process.stdout.write(r.outputText)",str(Path(subprocess.check_output(['which','tsc'],text=True).strip()).resolve().parents[1])],input=menu_script.encode()).decode()
with tempfile.TemporaryDirectory() as tmp:
    subprocess.run(['tsc','--target','ES2022','--module','ES2022','--strict','--outDir',tmp,str(ROOT/'resources/js/features/workspace/markdown-edit.ts')],check=True)
    setup += (Path(tmp)/'markdown-edit.js').read_text().replace('export function ','function ')
menu_template = app[app.index('<div v-if="menu" ref="contextMenu"'):app.index('<template v-else-if="menu.kind===\'tabs\'">')].strip()+'</div>'
setup += '''
const code='linha de laboratório com espaços '.repeat(20)+'\\n'+'X'.repeat(260)+'\\n'+Array.from({length:30},(_,i)=>'linha '+i).join('\\n');
const initial='# Manual\\n\\nTexto selecionável para teste.\\n\\n## Primeiro\\n\\n```text\\n'+code+'\\n```\\n\\n### Filho\\n\\nTexto filho.\\n\\n## Segundo\\n\\nTexto segundo.';
const draftBody=ref(initial),canEdit=ref(true),busy=ref(false),blockEditing=ref(false),conflict=ref(false),readingOnly=ref(false),loginRequired=ref(false),previewMode=ref('read'),currentNote=ref({id:'a',folder_id:null}),currentVault=ref({access_origin:'owned'}),currentVaultId=ref(1),canCreateRoot=ref(true),createFolders=ref([]),notes=ref([]),error=ref(''),message=ref(''),searchTerm=ref('');
let pendingImport=null,pendingCreate=null, searched='', clipboard='';
const esc=s=>s.replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;');
function render(){const lines=draftBody.value.split('\\n');const result=[];for(let i=0;i<lines.length;i++){const line=lines[i];if(!line)continue;let start=i;let match=/^(#{1,6}) (.*)$/.exec(line);let html;if(match)html='<h'+match[1].length+'>'+esc(match[2])+'</h'+match[1].length+'>';else if(line.startsWith('```')){const data=[];while(++i<lines.length&&!lines[i].startsWith('```'))data.push(lines[i]);html='<pre><code>'+esc(data.join('\\n'))+'\\n</code></pre>';}else html='<p>'+esc(line).replace(/\\*\\*(.*?)\\*\\*/g,'<strong>$1</strong>')+'</p>';result.push({html,range:{start:start+1,end:i+1}});}return result;}
const blocks=ref(render());
async function refreshEditedPreview(){busy.value=true;await new Promise(r=>setTimeout(r,25));blocks.value=render();busy.value=false;}
function showLibrary(){} async function searchContent(){searched=searchTerm.value;}
function rememberLive(){}function focusEditor(){throw Error('origem inesperada')};
async function askCreationName(){return 'Seleção sintética'}
let newBody='', failReadback=false;
class ApiFailure extends Error{constructor(status,message){super(message);this.status=status;}}
async function api(url,method,payload){if(method==='POST'){newBody=payload.body;return {data:{id:'b',vault_id:1,title:payload.title,folder_id:null}};}return {data:{id:'b',vault_id:1,title:'Seleção sintética',folder_id:null,body:failReadback?'divergente':newBody}};}
function reportFailure(reason){error.value=reason.message;}
if (!crypto.randomUUID) Object.defineProperty(crypto,'randomUUID',{value:()=> '00000000-0000-4000-8000-000000000001'});
Object.defineProperty(navigator,'clipboard',{value:{writeText:async v=>clipboard=v,readText:async()=>clipboard}});
''' + menu_script + '''
window.state={draftBody,canEdit,busy,blockEditing,blocks,initial,code,selection,menu,previewMode,error,get clipboard(){return clipboard},get searched(){return searched},get newBody(){return newBody},failReadback:()=>failReadback=true,setClipboard:v=>clipboard=v};
Vue.createApp({components:{RenderedNote,AppIcon},setup(){return {draftBody,canEdit,busy,blockEditing,blocks,refreshEditedPreview,openReadingMenu,contextMenu,menu,selection,menuGroups,submenu,viewportWidth,viewportHeight,formatAvailable,clipboardAvailable,menuText,canExtractSelection,formatIcon,applyFormat,clipboardAction,menuKey,searchMenuSelection,extractMenuSelection}},template:`<div class="workspace workspace-r3"><div class="editor-pane"><div class="document-scroll"><div class="document-region"><RenderedNote html="" :blocks="blocks" :source="draftBody" :editable="canEdit" :busy="busy" :spellcheck="false" :menu-open="!!menu" @change="draftBody=$event" @editing="blockEditing=$event" @finish="refreshEditedPreview" @menu="openReadingMenu"/></div></div></div></div>`+''' + json.dumps(menu_template) + '''}).mount('#app');
'''
checks=0
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    for theme in ('dark','light'):
        for width in (320,768,1440,1920):
            page=browser.new_page(viewport={'width':width,'height':850}); page.set_default_timeout(4500); errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
            page.set_content(f'<html data-theme="{theme}"><head><style>{css}</style></head><body class="cianita-app"><div id="app"></div></body></html>')
            page.add_script_tag(path=sys.argv[1]);page.add_script_tag(content=setup);page.wait_for_selector('.md-source-content')
            assert page.locator('.md-heading-fold').count()==4;checks+=1
            fold=page.locator('.md-heading-fold').nth(1);fold.click();assert fold.get_attribute('aria-expanded')=='false';checks+=1
            assert not page.locator('.md-code-block pre').is_visible() and not page.get_by_text('Texto filho.',exact=True).is_visible() and page.get_by_text('Texto segundo.',exact=True).is_visible();checks+=3
            fold.click();assert page.locator('.md-code-block pre').is_visible() and page.evaluate('state.draftBody.value===state.initial');checks+=2
            # Browser selection maps to exact Markdown positions; the real App menu performs transformation.
            paragraph=page.get_by_text('Texto selecionável para teste.',exact=True)
            paragraph.evaluate('e=>{const r=document.createRange();r.setStart(e.firstChild,6);r.setEnd(e.firstChild,18);getSelection().removeAllRanges();getSelection().addRange(r);e.dispatchEvent(new MouseEvent("contextmenu",{bubbles:true,cancelable:true,clientX:150,clientY:150}));}')
            menu=page.locator('.context-menu');menu.wait_for();assert page.evaluate('state.selection.value.read')=='selecionável';checks+=1
            assert menu.get_by_role('button',name='Formatar',exact=True).is_enabled() and menu.get_by_role('button',name='Parágrafo',exact=True).is_enabled();checks+=2
            menu.get_by_role('button',name='Formatar',exact=True).click();menu.get_by_role('button',name='Negrito',exact=True).click();page.wait_for_function('!state.busy.value && state.draftBody.value.includes("**selecionável**")');assert page.evaluate('state.previewMode.value')=='read';checks+=2
            # Long code has identical box dimensions before and after activation; no internal scroll.
            page.evaluate('getSelection().removeAllRanges()');pre=page.locator('.md-code-block pre');before=pre.evaluate('e=>({w:e.getBoundingClientRect().width,h:e.getBoundingClientRect().height,font:getComputedStyle(e.firstElementChild).fontSize})');pre.click(position={'x':60,'y':30});field=page.get_by_role('textbox',name='Editar código');field.wait_for();after=page.locator('.md-code-edit').evaluate('e=>({w:e.getBoundingClientRect().width,h:e.getBoundingClientRect().height,font:getComputedStyle(e.firstElementChild).fontSize})');assert abs(after['w']-before['w'])<=1 and abs(after['h']-before['h'])<=1 and before['font']==after['font'],(before,after);checks+=3
            assert field.evaluate('e=>e.scrollWidth<=e.clientWidth+1 && e.scrollHeight<=e.clientHeight+1');checks+=1
            page.locator('.md-code-block .md-copy-code').click();assert page.evaluate('state.clipboard===state.code+"\\n"');checks+=1
            page.keyboard.press('Control+Enter');page.wait_for_function('!state.busy.value');page.evaluate('state.canEdit.value=false');paragraph=page.locator('.md-source-content p').first
            paragraph.evaluate('e=>{getSelection().removeAllRanges();const r=document.createRange();r.selectNodeContents(e);getSelection().addRange(r);e.dispatchEvent(new MouseEvent("contextmenu",{bubbles:true,cancelable:true,clientX:150,clientY:150}));}');menu.wait_for();assert menu.get_by_role('button',name='Copiar',exact=True).is_enabled() and menu.get_by_role('button',name='Formatar',exact=True).count()==0;checks+=2
            assert not errors,errors;checks+=1
            if width == 1440:
                page.evaluate('state.canEdit.value=true; getSelection().removeAllRanges();')
                page.keyboard.press('Escape'); page.wait_for_function('!state.menu.value')
                def select_text(locator, start, end):
                    locator.evaluate('''(e, bounds)=>{let r=document.createRange();r.setStart(e.firstChild,bounds[0]);r.setEnd(e.firstChild,bounds[1]);getSelection().removeAllRanges();getSelection().addRange(r);e.dispatchEvent(new MouseEvent('contextmenu',{bubbles:true,cancelable:true,clientX:250,clientY:150}));}''',[start,end])
                    menu.wait_for()
                second=page.get_by_text('Texto segundo.',exact=True)
                select_text(second,0,5)
                menu.get_by_role('button',name='Parágrafo',exact=True).click();menu.get_by_role('button',name='Título 3',exact=True).click()
                page.wait_for_function('!state.busy.value && state.draftBody.value.includes("### Texto segundo.")');assert page.get_by_role('heading',name='Texto segundo.').count()==1;checks+=1
                select_text(page.get_by_role('heading',name='Texto segundo.'),0,5)
                menu.get_by_role('button',name='Buscar por',exact=False).click();assert page.evaluate('state.searched')=='Texto';checks+=1
                select_text(page.get_by_text('Texto filho.',exact=True),0,5)
                menu.get_by_role('button',name='Copiar',exact=True).click();assert page.evaluate('state.clipboard')=='Texto';checks+=1
                page.evaluate('state.setClipboard("Novo")');select_text(page.get_by_text('Texto filho.',exact=True),0,5)
                menu.get_by_role('button',name='Colar como texto simples',exact=True).click();page.wait_for_function('!state.busy.value && state.draftBody.value.includes("Novo filho.")');checks+=1
                # Test the actual extraction handler using a deterministic create/readback response.
                before=page.evaluate('state.draftBody.value');page.evaluate('state.failReadback()');select_text(page.get_by_text('Novo filho.',exact=True),0,4)
                menu.get_by_role('button',name='Extrair seleção atual…',exact=True).click();page.wait_for_function('!state.busy.value && state.error.value.includes("não foi confirmado")');assert page.evaluate('state.draftBody.value')==before;checks+=1
                assert not errors,errors;checks+=1
            page.close()
    browser.close()
print(f'8 cenários; {checks} verificações reais de componente/menu/colapso/código; transporte sintético.')
