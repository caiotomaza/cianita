"""Ensaio sintético dos SVG/CSS reais e do componente NoteGraph com Vue local.
Não é Vite, Laravel, PostgreSQL ou teste de dados de usuário.
Uso: python tests/probes/icons_graph_r13.py <vue.global.js> <diretório de saída>
"""
from pathlib import Path
import json, re, subprocess, sys, tempfile
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[2]
vue = Path(sys.argv[1])
out = Path(sys.argv[2]); out.mkdir(parents=True, exist_ok=True)
css = '\n'.join((ROOT / 'resources/css' / x.split("'")[1]).read_text() for x in (ROOT / 'resources/css/app.css').read_text().splitlines() if x.startswith('@import'))
icon = (ROOT/'resources/js/components/AppIcon.vue').read_text()
paths = dict(re.findall(r"^    (\w+): '([^']+)',", icon, re.M))
def template(s):
    return s.split('</script>', 1)[1].strip().removeprefix('<template>').removesuffix('</template>').strip()
graph = (ROOT/'resources/js/components/NoteGraph.vue').read_text()
setup = graph.split('<script setup lang="ts">',1)[1].split('</script>',1)[0]
setup = re.sub(r'^import .*\n|^const (?:props|emit) = define.*\n', '', setup, flags=re.M)
source = (ROOT/'resources/js/features/workspace/note-graph.ts').read_text().replace('export function ', 'function ') + '\n' + setup
with tempfile.TemporaryDirectory() as tmp:
    src = Path(tmp)/'source.ts'; src.write_text(source)
    # transpile only, as Vue/Vite dependencies are unavailable. The pure modules are typechecked separately.
    ts = subprocess.run(['node','-e', "const ts=require(process.argv[1]); const fs=require('fs'); process.stdout.write(ts.transpileModule(fs.readFileSync(process.argv[2],'utf8'),{compilerOptions:{target:ts.ScriptTarget.ES2022,module:ts.ModuleKind.ESNext}}).outputText)",str(Path(subprocess.check_output(['npm','root','-g'],text=True).strip())/'typescript'),str(src)],check=True,capture_output=True,text=True).stdout
ts = re.sub(r'(?m)^export \{\};?\s*$', '', ts)
print('Transpilação concluída', flush=True)
js = '''const AppIcon={props:['name'],setup(){return {paths:''' + json.dumps(paths) + '''}},template:''' + json.dumps(template(icon)) + '''};
const NoteGraph={components:{AppIcon},props:['data','busy'],emits:['open','refresh','close'],setup(props,{emit}){const {computed,ref,watch}=Vue;''' + ts + '''
return {query,isolated,labels,scale,canvas,graph,nodes,lines,viewBox,zoom,reset,start,move,end,emit};},template:''' + json.dumps(template(graph)) + '''};
const icons=Object.keys(''' + json.dumps(paths) + ''');
const notes=Array.from({length:282},(_,i)=>({id:String(i),title:'Nota sintética '+i}));
const fixture={available:true,partial:false,nodes:notes,edges:notes.slice(1).map((n,i)=>({source:String(i),target:n.id}))};
Vue.createApp({components:{AppIcon,NoteGraph},setup(){const {ref}=Vue;const view=ref('icons');const selected=ref('');const data=ref(fixture);return {icons,view,selected,data}},template:`<div><div v-if="view==='icons'" class="space-shell"><header class="space-header"><span>Cianita</span><label class="space-search"><AppIcon name="search"/><input placeholder="Pesquisar"/></label><div class="space-header-tools"><button class="icon-button" aria-label="Ajuda"><AppIcon name="help"/></button><button class="icon-button" aria-label="Configurações"><AppIcon name="settings"/></button></div></header><aside class="space-sidebar space-sidebar--open"><nav class="space-nav"><button><AppIcon name="folder"/> Meu espaço</button></nav></aside><section class="space-main"><div class="space-heading"><h1>Meu espaço</h1><div class="space-view-tools"><button class="icon-button"><AppIcon name="refresh"/></button><div class="space-toggle"><button><AppIcon name="list"/></button><button><AppIcon name="grid"/></button></div></div></div><div class="workspace-r3" style="height:auto"><div class="library-actions"><button v-for="name in ['panel','folder','search','graph','home','edit','folderPlus','collapse','refresh','upload','filter']" class="icon-button"><AppIcon :name="name"/></button></div><div class="file-tree"><button class="tree-row folder-row"><AppIcon name="chevron"/> Pasta</button><button class="tree-row file-row"><AppIcon name="note"/> Nota</button></div></div><div class="help-rows"><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(44px,1fr));gap:8px;"><div v-for="name in icons" :title="name" style="display:grid;place-items:center;min-height:36px"><AppIcon :name="name"/></div></div></div><button id="show-graph" @click="view='graph'">Mapa</button></section></div><div v-else style="height:100vh;display:flex;flex-direction:column"><NoteGraph :data="data" :busy="false" @open="selected=$event"/><output id="selected">{{selected}}</output><button id="partial" @click="data={...data,partial:true}">Parcial</button></div></div>`}).mount('#app');'''
checks=0
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    for dpr in (1,2):
        page=browser.new_page(viewport={'width':1440,'height':900},device_scale_factor=dpr)
        errors=[]; page.on('pageerror',lambda e:(errors.append(str(e)),print('PAGEERROR',str(e),flush=True)))
        page.set_content(f'<html><head><style>{css}</style></head><body><div id="app"></div></body></html>')
        page.add_script_tag(path=str(vue));page.add_script_tag(content=js)
        page.wait_for_selector('.help-rows .app-icon',timeout=8000)
        for theme in ('dark','light'):
            page.evaluate('(theme)=>document.documentElement.dataset.theme=theme',theme)
            for width in (320,768,1440,1920):
                page.set_viewport_size({'width':width,'height':900})
                result=page.evaluate('''()=>[...document.querySelectorAll('.app-icon')].map(e=>{const b=e.getBoundingClientRect(),p=e.querySelector('path').getBBox(),s=getComputedStyle(e);return {size:[b.width,b.height],path:[p.x,p.y,p.width,p.height],d:e.querySelector('path').getAttribute('d'),stroke:s.strokeWidth,view:e.getAttribute('viewBox')}})''')
                assert result and all(x['view']=='0 0 24 24' for x in result),result; checks+=1
                assert all(abs(x['size'][0]-18)<.1 and abs(x['size'][1]-18)<.1 for x in result),result;checks+=1
                assert all(x['stroke']=='2px' for x in result),result;checks+=1
                bad=[x for x in result if x['path'][0]<1-0.01 or x['path'][1]<1-0.01 or x['path'][0]+x['path'][2]>23.01 or x['path'][1]+x['path'][3]>23.01]
                assert not bad,bad;checks+=1
                print(f'icons {theme} {width}px DPR {dpr}: {len(result)} instâncias, 4 verificações',flush=True)
                if width==1440 and dpr==1: page.screenshot(path=str(out/f'icons-{theme}.png'))
        page.set_viewport_size({'width':1440,'height':900})
        page.locator('#show-graph').evaluate('(e)=>e.click()')
        page.wait_for_selector('.graph-node',state='attached',timeout=5000)
        print('graph nodes attached',flush=True)
        assert page.locator('.graph-node').count()==282;checks+=1
        assert page.locator('.graph-edge').count()==281;checks+=1
        assert page.locator('.graph-node text').count()==0;checks+=1
        assert page.evaluate('''()=>{const [x,y,w,h]=document.querySelector('.graph-canvas>svg').getAttribute('viewBox').split(' ').map(Number);return [...document.querySelectorAll('.graph-node')].every(n=>{const t=n.transform.baseVal.getItem(0).matrix;return t.e>x&&t.e<x+w&&t.f>y&&t.f<y+h})}''');checks+=1
        page.locator('.graph-node[data-node-id="281"]').focus(timeout=3000);page.keyboard.press('Enter')
        print('graph keyboard',flush=True)
        assert page.locator('#selected').text_content()=='281';checks+=1
        before=page.locator('.graph-canvas>svg').get_attribute('viewBox')
        page.get_by_role('button',name='Aumentar zoom').click(timeout=3000)
        assert page.locator('.graph-canvas>svg').get_attribute('viewBox')!=before;checks+=1
        page.get_by_role('button',name='Enquadrar todas as notas').click(timeout=3000)
        assert page.locator('.graph-canvas>svg').get_attribute('viewBox')==before;checks+=1
        page.locator('#partial').click(timeout=3000);page.wait_for_selector('.graph-partial',timeout=3000)
        assert page.locator('.graph-node').count()==282;checks+=1
        assert not errors,errors;checks+=1
        if dpr==1: page.screenshot(path=str(out/'graph-282.png'))
        print(f'graph 282 nós, 281 conexões, enquadramento, teclado, zoom, estado parcial; DPR {dpr}',flush=True)
        page.close()
    browser.close()
print(f'{checks} verificações aprovadas. Ensaio de componentes com dados sintéticos; sem API real.')
