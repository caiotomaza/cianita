"""CSS real, componentes de propriedades/SVG e fixtures sintéticas; sem Vite ou Laravel."""
from pathlib import Path
import json, re, sys, subprocess, tempfile
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[2]
vue_runtime = Path(sys.argv[1])
evidence = Path(sys.argv[2]); evidence.mkdir(parents=True, exist_ok=True)
css = '\n'.join((ROOT / 'resources/css' / line.split("'")[1]).read_text() for line in (ROOT / 'resources/css/app.css').read_text().splitlines() if line.startswith('@import'))
icon_file = (ROOT / 'resources/js/components/AppIcon.vue').read_text()
icon_paths = dict(re.findall(r"^    (\w+): '([^']+)',", icon_file, re.M))
def template(path):
    return (ROOT / path).read_text().split('</script>',1)[1].strip().removeprefix('<template>').removesuffix('</template>').strip()
with tempfile.TemporaryDirectory() as tmp:
    subprocess.run(['tsc','--target','ES2022','--module','ES2022','--outDir',tmp,str(ROOT/'resources/js/features/workspace/note-properties.ts'),str(ROOT/'resources/js/features/workspace/wiki-preview.ts')],check=True)
    functions = '\n'.join((Path(tmp)/f).read_text().replace('export function ', 'function ') for f in ('note-properties.js','wiki-preview.js'))
setup = functions + '''
const AppIcon = {props:['name'],setup(){return {paths:''' + json.dumps(icon_paths) + '''}},template:''' + json.dumps(template('resources/js/components/AppIcon.vue')) + '''};
const NoteProperties = {components:{AppIcon},props:['frontmatter'],setup(props){return {rows:Vue.computed(()=>propertyRows(props.frontmatter.properties??{}))}},template:''' + json.dumps(template('resources/js/components/NoteProperties.vue')) + '''};
const frontmatter={properties:{tipo:'referência',classificacao:'laboratório',revisado_em:'2026-12-07',tags:['redes','laboratório'],fontes:['A, B','C 12:34','<img src=x onerror=alert(1)>']},raw:null};
const preview=`<h1>Manual de laboratório</h1><aside class="md-callout md-callout--warning"><div class="md-callout-heading"><svg class="app-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 3 22 21H2Z M12 9v5 M12 17h.01"/></svg><div>Confira os pré-requisitos antes de continuar.</div></div><p>Exemplo sintético de conteúdo do aviso.</p></aside><div class="md-table-scroll"><table><thead><tr><th>Item</th><th>Identificador</th><th>Descrição</th></tr></thead><tbody><tr><td>Equipamento de teste</td><td>ABC1234567890</td><td>Material sintético para verificação de leitura.</td></tr><tr><td>Servidor</td><td>TESTE-01</td><td>Ambiente isolado.</td></tr></tbody></table></div><p>Consulte [[Rede|manual de rede]].</p><hr><p>[[Outra nota]]</p>`;
const reading=wikiPreview(preview,[{kind:'wiki',destination:'Rede'},{kind:'wiki',destination:'Outra nota'}]);
Vue.createApp({components:{AppIcon,NoteProperties},setup(){return {frontmatter,reading}},template:`<div class="workspace workspace-r3"><header class="library-chrome"><button class="icon-button" aria-label="Pesquisa"><AppIcon name="search"/></button></header><aside class="library-sidebar"><div class="library-files"><nav class="file-tree"><button class="tree-row folder-row"><AppIcon name="chevron"/> Pasta</button><button class="tree-row file-row"><AppIcon name="note"/> Manual</button></nav></div></aside><main class="editor-pane"><div class="editor"><header class="editor-top"><span class="breadcrumb">Cofre / Manual</span><button class="icon-button" aria-label="Leitura"><AppIcon name="read"/></button></header><div class="document-scroll"><div class="document-title-wrap"><input class="note-title" readonly value="Manual de laboratório"/></div><div class="document-region"><div class="editor-content"><section class="markdown-reading"><NoteProperties :frontmatter="frontmatter"/><div class="markdown-rendered" v-html="reading"></div></section></div></div></div></div></main></div>`}).mount('#app');
'''
checks=0
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    for scale in (1,2):
        page=browser.new_page(viewport={'width':1440,'height':900},device_scale_factor=scale)
        page.set_content(f'<html><head><style>{css}</style></head><body><div id="app"></div></body></html>')
        page.add_script_tag(path=str(vue_runtime)); page.add_script_tag(content=setup)
        page.wait_for_selector('.note-property-row')
        for theme in ('dark','light'):
            page.evaluate('(theme)=>document.documentElement.dataset.theme=theme', theme)
            for width in (320, 375, 768, 1024, 1440, 1920):
                page.set_viewport_size({'width':width,'height':900})
                result=page.evaluate('''() => { const box=s=>document.querySelector(s).getBoundingClientRect();const icons=[...document.querySelectorAll('.app-icon')].map(e=>{const b=e.getBoundingClientRect();return [b.width,b.height]});return {icons,scroll:document.documentElement.scrollWidth, title:box('.document-title-wrap').left, properties:box('.note-properties').left, content:box('.markdown-rendered').left, table:box('table').width, tableScroll:box('.md-table-scroll').width, date:document.querySelector('time').textContent, links:[...document.querySelectorAll('.wiki-note-link')].map(e=>e.textContent), injected:!!document.querySelector('.note-properties img'), rows:document.querySelectorAll('.note-property-row').length, headerAlign:getComputedStyle(document.querySelector('th')).textAlign, density:box('.editor-top button').width}}''')
                assert all(abs(w-h)<.1 and 12<=w<=20 for w,h in result['icons']),result;checks+=1
                assert result['scroll']<=width,result;checks+=1
                assert abs(result['title']-result['properties'])<=1 and abs(result['title']-result['content'])<=1,result;checks+=1
                assert result['date']=='07/12/2026' and result['rows']==5,result;checks+=1
                assert result['links']==['manual de rede','Outra nota'] and not result['injected'],result;checks+=1
                assert result['density']>=24 and result['headerAlign'] in ('start','left'),result;checks+=1
                if width==1440 and scale==1: page.screenshot(path=str(evidence/f'leitura-{theme}-1440.png'))
                print(theme,width,'DPR',scale,json.dumps(result,ensure_ascii=False),flush=True)
        page.close()
    browser.close()
print(f'24 cenários, {checks} verificações aprovadas; Vue local + CSS e HTML de prévia sintético; sem backend.')
