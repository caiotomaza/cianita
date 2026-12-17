"""CSS real + decorador/cópia reais, HTML e clipboard sintéticos. Não é E2E HTTP."""
from pathlib import Path
import html
import json
import subprocess
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[2]
css = '\n'.join((ROOT / 'resources/css' / line.split("'")[1]).read_text() for line in (ROOT / 'resources/css/app.css').read_text().splitlines() if line.startswith('@import'))
sfc = (ROOT / 'resources/js/components/RenderedNote.vue').read_text()
decorate = sfc[sfc.index('function decorateCode('):sfc.index('\nonMounted(decorateCode)')]
copy = sfc[sfc.index('async function copy('):sfc.index('\nfunction copyActive(')]
tsc = Path(subprocess.check_output(['which', 'tsc'], text=True).strip()).resolve().parents[1]
js = subprocess.check_output(['node','-e',"const ts=require(process.argv[1]);let s=require('fs').readFileSync(0,'utf8');process.stdout.write(ts.transpileModule(s,{compilerOptions:{target:ts.ScriptTarget.ES2022}}).outputText)",str(tsc)],input=(decorate+'\n'+copy).encode()).decode()
code = '  # Texto de laboratório\n\tindentação com espaços  \n' + 'Palavras de uma linha longa com espaços. ' * 22 + '\n' + 'A' * 800 + '\n' + ' ' * 160 + '\n' + ''.join(f'linha {i:02d}\n' for i in range(70))
escaped = html.escape(code)
markup = f'''<div class="workspace workspace-r3"><header class="library-chrome">Menu</header><aside class="library-sidebar"><div class="library-files"><div class="library-scroll">Arquivos</div></div></aside><main class="editor-pane"><div class="note-tabs">Abas</div><div class="editor editor--normal"><header class="editor-top">Ferramentas</header><div class="document-scroll"><div class="document-title-wrap"><input class="note-title" value="Nota sintética"></div><div class="document-region"><div class="editor-content"><section class="markdown-reading"><div class="markdown-rendered rendered-note"><span hidden><button id="prototype" class="icon-button md-copy-code" type="button" aria-label="Copiar código"><svg class="app-icon" viewBox="0 0 24 24"><path d="M8 8h12v13H8z"/></svg></button></span><div class="md-source-block"><p class="rendered-block-edit"><textarea class="rendered-block-input" rows="1">Parágrafo sintético para edição.</textarea></p></div><div class="md-source-content"><pre><code>{escaped}</code></pre><blockquote><pre><code>{escaped}</code></pre></blockquote></div><div class="md-code-block"><pre class="md-code-edit"><textarea class="rendered-block-input" rows="1">{escaped}</textarea></pre><button class="icon-button md-copy-code" type="button">C</button></div></div></section></div></div></div></div><footer class="status-bar">Status</footer></main></div>'''
checks = 0
measurements = []
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    for theme in ('light','dark'):
        for width in (320, 768, 1024, 1650, 1920):
            page = browser.new_page(viewport={'width':width,'height':800})
            page.set_content(f'<html data-theme="{theme}"><head><style>{css}</style></head><body class="cianita-app">{markup}</body></html>')
            page.evaluate('''script=>{const root={value:document.querySelector('.rendered-note')};const copyPrototype={value:document.querySelector('#prototype')};const copyStatus={value:''};window.copied=[];Object.defineProperty(navigator,'clipboard',{value:{writeText:async value=>window.copied.push(value)}});eval(script+'\\ndecorateCode();decorateCode();');}''',js)
            pre = page.locator('.md-source-content pre'); assert pre.count()==2; checks+=1
            for i in range(2):
                block=pre.nth(i)
                metrics=block.evaluate('''e=>({w:e.clientWidth,sw:e.scrollWidth,h:e.clientHeight,sh:e.scrollHeight,white:getComputedStyle(e).whiteSpace,max:getComputedStyle(e).maxHeight,code:e.firstElementChild.textContent,rect:e.getBoundingClientRect().toJSON()})''')
                assert metrics['sw']<=metrics['w']+1,metrics['sw']-metrics['w'];checks+=1
                assert metrics['sh']<=metrics['h']+1 and metrics['h']>448,metrics;checks+=1
                assert metrics['white']=='break-spaces' and metrics['max']=='none';checks+=1
                assert metrics['code']==code;checks+=1
                button=block.locator('..').locator('button');button.click();assert page.evaluate('copied.at(-1)')==code;checks+=1
            active=page.locator('.md-code-edit textarea');m=active.evaluate('e=>({w:e.clientWidth,sw:e.scrollWidth,h:e.clientHeight,sh:e.scrollHeight,value:e.value})');assert m['sw']<=m['w']+1 and m['sh']<=m['h']+1 and m['value']==code,m;checks+=3
            field=page.locator('.rendered-block-edit textarea');before=field.bounding_box();field.focus();after=field.bounding_box();assert abs(before['x']-after['x'])<.1 and abs(before['width']-after['width'])<.1;checks+=1
            gutter=page.locator('.rendered-block-edit').evaluate('''e=>{const s=getComputedStyle(e,'::before');return {offset:parseFloat(s.insetInlineStart),width:parseFloat(s.inlineSize),pointer:s.pointerEvents,content:s.content}}''');assert gutter['content']=='""' and gutter['offset']==-10 and gutter['width']==2 and gutter['pointer']=='none',gutter;checks+=1
            field.blur();assert page.locator('.rendered-block-edit').evaluate("e=>getComputedStyle(e,'::before').content")=='none';checks+=1
            geom=page.evaluate('''()=>{const d=document.querySelector('.document-scroll'), r=document.querySelector('.document-region'), t=document.querySelector('.document-title-wrap'), e=document.querySelector('.editor');const box=x=>x.getBoundingClientRect();const w=box(r).width;const tAligned=Math.abs(box(r).left-box(t).left)<.1&&Math.abs(w-box(t).width)<.1;e.style.setProperty('--read-width','72ch');const old=box(r).width;e.style.removeProperty('--read-width');return {width:w,old,titleAligned:tAligned,docWidth:d.clientWidth,docScrollWidth:d.scrollWidth,docScrollHeight:d.scrollHeight,docHeight:d.clientHeight,bodyHeight:document.body.scrollHeight,viewport:innerHeight,bodyWidth:document.body.scrollWidth}}''')
            assert geom['titleAligned'] and geom['docScrollWidth']<=geom['docWidth']+1 and geom['bodyWidth']<=width and geom['bodyHeight']==geom['viewport'] and geom['docScrollHeight']>geom['docHeight'],geom;checks+=5
            if width>=1650:
                assert abs(geom['width']/geom['old']-81/72)<.003,geom;checks+=1
                dims=page.evaluate('''()=>{const e=document.querySelector('.editor'),r=document.querySelector('.document-region');e.classList.replace('editor--normal','editor--compact');let small=r.getBoundingClientRect().width;e.classList.replace('editor--compact','editor--wide');let wide=r.getBoundingClientRect().width;return [small,wide]}''');assert dims[0]<geom['width']<dims[1],dims;checks+=1
            measurements.append({'theme':theme,'viewport':width,'r24_width':round(geom['width'],2),'r23_width_reference':round(geom['old'],2)})
            page.close()
    browser.close()
print(json.dumps({'scenarios':len(measurements),'checks':checks,'widths':measurements},ensure_ascii=False))
