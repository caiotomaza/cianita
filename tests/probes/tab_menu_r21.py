"""Geometria sintética com CSS real e SVG local, sem montar Vue/HTTP."""
from pathlib import Path
import re
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[2]
css = '\n'.join((ROOT/'resources/css'/line.split("'")[1]).read_text() for line in (ROOT/'resources/css/app.css').read_text().splitlines() if line.startswith('@import'))
icons = dict(re.findall(r"^    (\w+): '([^']+)',", (ROOT/'resources/js/components/AppIcon.vue').read_text(), re.M))
def icon(name):
    return f'<svg class="app-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="{icons[name]}"/></svg>'

def fixture(n, mode):
    tabs = ''.join(f'<div class="note-tab"><button><span>Nota sintética {i}</span></button><button>{icon("close")}</button></div>' for i in range(n))
    if mode == 'graph': tabs += '<div class="note-tab graph-tab"><button>Mapa mental</button><button>'+icon('close')+'</button></div>'
    classes = 'workspace workspace-r3' + (' workspace--graph' if mode=='graph' else ' workspace--library-hidden' if mode=='hidden' else '')
    return f'<div class="{classes}"><header class="library-chrome"></header><main class="editor-pane"><nav class="note-tabs"><div class="note-tab-list">{tabs}<button class="icon-button tab-add">{icon("plus")}</button></div><button class="icon-button tab-menu-trigger">{icon("dots")}</button></nav></main></div>'

checks = cases = 0
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    for touch in (False,True):
        page=browser.new_page(has_touch=touch)
        for width in (320, 768, 897, 1280, 1920):
            page.set_viewport_size({'width':width,'height':800})
            for theme in ('light','dark'):
                for n in (1,50):
                    for mode in ('normal','hidden','graph'):
                        page.set_content(f'<html data-theme="{theme}"><head><meta name="viewport" content="width=device-width, initial-scale=1"><style>{css}</style></head><body>{fixture(n,mode)}</body></html>')
                        values=page.evaluate('''() => {const nav=document.querySelector('.note-tabs'), list=document.querySelector('.note-tab-list'), btn=document.querySelector('.tab-menu-trigger'), rect=e=>e.getBoundingClientRect().toJSON(); const before=rect(btn);list.scrollLeft=list.scrollWidth;return {nav:rect(nav),list:rect(list),btn:before,after:rect(btn),icon:rect(btn.querySelector('svg')),scroll:list.scrollWidth,client:list.clientWidth,page:document.documentElement.scrollWidth};}''')
                        v=values; label=(touch,width,theme,n,mode,v)
                        assert v['btn']['left']>=v['list']['right']-.1 and v['btn']['right']<=v['nav']['right']+.1, label
                        assert v['btn']['top']>=v['nav']['top']-.1 and v['btn']['bottom']<=v['nav']['bottom']+.1, label
                        assert v['btn']==v['after'], label
                        assert abs(v['icon']['width']-18)<.1 and abs(v['icon']['height']-18)<.1, label
                        assert v['btn']['width']>= (44 if touch or width<=896 else 30)-.1, label
                        assert v['page']<=width, label
                        checks+=6
                        if n==50:
                            assert v['scroll']>v['client'],label
                            checks+=1
                        cases+=1
        page.close()
    browser.close()
print(f'{cases} cenários; {checks} verificações geométricas aprovadas.')
