"""Actual RenderedNote script/template in a local Vue runtime, synthetic preview transport (not Vite/HTTP)."""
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
const initial='Primeiro parágrafo de teste. '+ 'Texto longo de laboratório. '.repeat(45)+'\\n\\n| Item | Valor |\\n| --- | --- |\\n| A | 12 |\\n\\n```sh\\necho teste\\n```\\n\\nFinal';
const source=ref(initial), editable=ref(true), busy=ref(false), editing=ref(false), finishes=ref(0);
const esc=s=>s.replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;');
function render(){const lines=source.value.split('\\n');return [{html:'<p>'+esc(lines[0])+'</p>',range:{start:1,end:1}},{html:'<div class="md-table-scroll"><table><thead><tr><th>Item</th><th>Valor</th></tr></thead><tbody><tr><td>A</td><td>'+esc(lines[4].split('|')[2].trim())+'</td></tr></tbody></table></div>',range:{start:3,end:5}},{html:'<pre><code>'+esc(lines[7])+'\\n</code></pre>',range:{start:7,end:9}},{html:'<p>'+esc(lines[10])+'</p>',range:{start:11,end:11}}, {html:'<div style="height:1800px">Fim sintético</div>',range:null}];}
const blocks=ref(render());window.state={source,editable,busy,editing,finishes,blocks,initial};window.copied=[];Object.defineProperty(navigator,'clipboard',{value:{writeText:async value=>window.copied.push(value)}});
function refresh(){finishes.value++;busy.value=true;setTimeout(()=>{blocks.value=render();busy.value=false},80);}
Vue.createApp({components:{RenderedNote},setup(){return {source,editable,busy,editing,blocks,refresh}},template:`<div class="workspace workspace-r3"><header class="library-chrome"><button class="icon-button">A</button></header><aside class="library-sidebar"><div class="library-files"><div class="library-actions"><button class="icon-button">B</button></div><div class="library-scroll"><div v-for="i in 100" :key="i" class="tree-row">Nota {{i}}</div></div></div><footer class="library-footer">Cofre</footer></aside><main class="editor-pane"><div class="note-tabs">Abas</div><div class="editor"><header class="editor-top">Manual</header><div class="document-scroll"><div class="document-title-wrap"><input class="note-title" value="Nota sintética"></div><div class="document-region"><RenderedNote html="" :blocks="blocks" :source="source" :editable="editable" :busy="busy" :spellcheck="false" @change="source=$event" @editing="editing=$event" @finish="refresh"/></div></div></div><footer class="status-bar">Status</footer></main></div>`}).mount('#app');
'''
checks=0
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    for theme in ('dark','light'):
        for width in (320,768,896,897,1440,1920):
            page=browser.new_page(viewport={'width':width,'height':800}); errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
            page.set_content(f'<html data-theme="{theme}"><head><style>{css}</style></head><body class="cianita-app"><div id="app"></div></body></html>')
            page.add_script_tag(path=sys.argv[1]);page.add_script_tag(content=setup);page.wait_for_selector('.md-source-content')
            m=page.evaluate('''()=>{const d=document.querySelector('.document-scroll'), l=document.querySelector('.library-scroll');d.scrollTop=1e6;l.scrollTop=1e6;window.scrollTo(0,1e6);return {root:document.documentElement.scrollHeight,body:document.body.scrollHeight,viewport:innerHeight,scrollY,doc:d.scrollTop,lib:l.scrollTop,footer:document.querySelector('.status-bar').getBoundingClientRect().bottom}}''')
            assert m['root']==m['body']==m['viewport'] and m['scrollY']==0 and m['doc']>0 and m['lib']>0 and m['footer']<=800.1,m;checks+=6
            page.evaluate("document.querySelector('.document-scroll').scrollTop=0")
            # Keyboard activation also avoids click-on-text selection differences.
            page.locator('.md-source-content').first.focus();page.keyboard.press('Enter')
            field=page.locator('.rendered-block-input');field.wait_for();assert field.count()==1;checks+=1
            info=field.evaluate('e=>({height:e.clientHeight,scroll:e.scrollHeight,border:getComputedStyle(e).borderTopWidth,resize:getComputedStyle(e).resize,bg:getComputedStyle(e).backgroundColor})')
            assert info['height']>=info['scroll']-1 and info['border']=='0px' and info['resize']=='none' and info['bg']=='rgba(0, 0, 0, 0)',info;checks+=4
            assert page.locator('.md-edit-block').count()==0 and page.get_by_role('button',name=re.compile('Concluir')).count()==0;checks+=2
            initial=page.evaluate('state.initial');replacement=initial.split('\n')[0].replace('Primeiro','Alterado');field.fill(replacement);page.keyboard.press('Control+Enter');page.wait_for_function('state.finishes.value===1 && !state.busy.value');assert page.evaluate('state.source.value')==initial.replace('Primeiro','Alterado');checks+=1
            # cell editing is in-flow, restores untouched delimiters, copy stays code-only
            page.locator('td').last.click();cell=page.locator('.md-cell-input');cell.wait_for();cell.fill('42');page.keyboard.press('Enter');page.wait_for_function('state.finishes.value===2 && !state.busy.value');assert page.locator('td').last.inner_text()=='42';checks+=1
            page.locator('.md-code-block pre').click();code=page.get_by_role('textbox',name='Editar código');code.wait_for();code.fill('echo novo');page.locator('.md-code-block .md-copy-code').click();assert page.evaluate('copied.at(-1)')=='echo novo\n';checks+=1
            page.locator('.note-title').click();page.wait_for_function('state.finishes.value===3 && !state.busy.value');assert page.evaluate('state.source.value').endswith('```sh\necho novo\n```\n\nFinal');checks+=1
            page.evaluate('state.editable.value=false');page.locator('.md-source-content').first.click();assert page.locator('.rendered-block-input').count()==0;checks+=1
            assert not errors,errors;checks+=1
            page.close()
    browser.close()
print(f'12 cenários; {checks} verificações de edição, cópia, bloqueio e rolagem (Vue local, transporte sintético).')
