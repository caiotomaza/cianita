"""Executes the real DOM decorator/copy functions with synthetic markup and clipboard transport; not a Vue build."""
from pathlib import Path
import subprocess,re,json
from playwright.sync_api import sync_playwright
root=Path(__file__).resolve().parents[2]
css='\n'.join((root/'resources/css'/line.split("'")[1]).read_text() for line in (root/'resources/css/app.css').read_text().splitlines() if line.startswith('@import'))
sfc=(root/'resources/js/components/RenderedNote.vue').read_text()
decorate=sfc[sfc.index('function decorateCode('):sfc.index('\nonMounted(decorateCode)')]
copy=sfc[sfc.index('async function copy('):sfc.index('\nfunction clickBlock(')]
js=subprocess.check_output(['node','-e',"const ts=require('/opt/nvm/versions/node/v22.16.0/lib/node_modules/typescript');let s=require('fs').readFileSync(0,'utf8');process.stdout.write(ts.transpileModule(s,{compilerOptions:{target:ts.ScriptTarget.ES2022}}).outputText);"],input=(decorate+'\n'+copy).encode()).decode()
icon=re.search(r"^    copy: '([^']+)',",(root/'resources/js/components/AppIcon.vue').read_text(),re.M).group(1)
markup=f'''<main class="workspace-r3"><div class="markdown-rendered rendered-note" style="max-width:720px;margin:12px"><span hidden><button id="prototype" type="button" class="icon-button md-copy-code" aria-label="Copiar código"><svg class="app-icon" viewBox="0 0 24 24"><path d="{icon}"/></svg></button></span><div class="md-source-content"><pre><code>echo a\necho b\n</code></pre><blockquote><pre><code>printf '&lt;safe&gt;'\n</code></pre></blockquote></div></div></main>'''
checks=0
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    for theme in ['light','dark']:
        for width in [320,768,1920]:
            page=browser.new_page(viewport={'width':width,'height':800})
            page.set_content(f'<html data-theme="{theme}"><style>{css}</style><body>{markup}</body></html>')
            page.evaluate(r'''(script)=>{const root={value:document.querySelector('.rendered-note')};const copyPrototype={value:document.querySelector('#prototype')};const copyStatus={value:''};window.copied=[];Object.defineProperty(navigator,'clipboard',{value:{writeText:async value=>{window.copied.push(value)}}});eval(script+'\ndecorateCode();decorateCode();');}''',js)
            buttons=page.locator('.md-code-block > .md-copy-code');assert buttons.count()==2;checks+=1
            for idx,expected in enumerate(['echo a\necho b\n',"printf '<safe>'\n"]):
                button=buttons.nth(idx); box=button.bounding_box();pre=page.locator('.md-code-block > pre').nth(idx).bounding_box()
                assert box['x']>=pre['x'] and box['x']+box['width']<=pre['x']+pre['width']+1;checks+=1
                assert abs(box['y']-pre['y']-4)<=1;checks+=1
                assert box['x']+box['width']<=width;checks+=1
                button.click();assert page.evaluate('window.copied.at(-1)')==expected;checks+=1
            page.close()
    browser.close()
print(f'6 cenários; {checks} verificações de cópia/posição aprovadas (transporte clipboard simulado).')
