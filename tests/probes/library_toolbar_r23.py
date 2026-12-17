"""Geometria com markup derivado do SFC e CSS real; não é E2E Vue/HTTP."""
from pathlib import Path
import re
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[2]
css = '\n'.join((ROOT / 'resources/css' / line.split("'")[1]).read_text()
                for line in (ROOT / 'resources/css/app.css').read_text().splitlines() if line.startswith('@import'))
sfc = (ROOT / 'resources/js/App.vue').read_text()
header = re.search(r'<header v-if="!isHome" class="library-chrome".*?</header>', sfc, re.S).group()
paths = dict(re.findall(r"^    (\w+): '([^']+)',", (ROOT/'resources/js/components/AppIcon.vue').read_text(), re.M))
assert re.findall(r'@click="([^"]+)"', header) == ['goHome', "showLibrary('files')", "showLibrary('search')", 'openGraph()', 'toggleLibrary']

def fixture(mode, size):
    text = header
    if mode == 'hidden':
        text = re.sub(r'<div v-if="libraryOpen \|\| graphOpen" class="library-chrome-tools">.*?</div>', '', text, flags=re.S)
    text = re.sub(r' (?:v-if|:[\w-]+|@click)="[^"]*"', '', text)
    text = text.replace('<AppButton ', '<button type="button" ').replace('</AppButton>', '</button>')
    text = re.sub(r'<AppIcon name="(\w+)"\s*/>', lambda m: f'<svg class="app-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="{paths[m[1]]}"/></svg>', text)
    classes = 'workspace workspace-r3 workspace--panels-' + size
    if mode != 'open': classes += ' workspace--library-hidden'
    if mode == 'graph': classes += ' workspace--graph'
    aside = '<aside class="library-sidebar"><div class="library-actions"><button class="icon-button">A</button></div></aside>' if mode == 'open' else ''
    return f'<div class="{classes}">{text}{aside}<main class="editor-pane"><div class="note-tabs"><button class="note-tab">Nota</button></div></main></div>'

count = checks = 0
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path='/usr/bin/chromium', args=['--no-sandbox'])
    for coarse in (False, True):
        page = browser.new_page(has_touch=coarse, device_scale_factor=2 if coarse else 1)
        for theme in ('light', 'dark'):
            for width in (320, 768, 896, 897, 1200, 1201, 1920):
                page.set_viewport_size({'width': width, 'height': 800})
                for mode, size in [('open','compact'),('open','normal'),('open','wide'),('hidden','normal'),('graph','normal')]:
                    page.set_content(f'<html data-theme="{theme}"><head><meta name="viewport" content="width=device-width, initial-scale=1"><style>{css}</style></head><body>{fixture(mode,size)}</body></html>')
                    m = page.evaluate('''() => {const rect = e => {const b=e.getBoundingClientRect();return {l:b.left,r:b.right,t:b.top,b:b.bottom,w:b.width,h:b.height}};const h=document.querySelector('.library-chrome');return {header:rect(h),buttons:[...h.querySelectorAll('button')].map(e=>({label:e.getAttribute('aria-label'),...rect(e)})),icons:[...h.querySelectorAll('svg')].map(rect),group:h.querySelector('.library-chrome-tools')?rect(h.querySelector('.library-chrome-tools')):null,editor:rect(document.querySelector('.editor-pane')),tab:rect(document.querySelector('.note-tab')),actions:document.querySelector('.library-actions')?rect(document.querySelector('.library-actions')):null,coarse:matchMedia('(pointer: coarse)').matches,scroll:document.documentElement.scrollWidth}}''')
                    label = (coarse,theme,width,mode,size,m)
                    bs = m['buttons']; h = m['header']; target = 44 if coarse or width <= 896 else 30
                    assert m['coarse'] == coarse, label
                    assert [b['label'] for b in bs] == (['Página inicial','Alternar biblioteca'] if mode=='hidden' else ['Página inicial','Explorador','Pesquisar','Mapa mental','Alternar biblioteca']), label
                    assert all(abs(b['w']-target)<.1 and abs(b['h']-target)<.1 for b in bs), label
                    assert all(b['l']>=h['l'] and b['r']<=h['r'] and b['t']>=h['t'] and b['b']<=h['b'] for b in bs), label
                    assert all(a['r']<=b['l'] for a,b in zip(bs,bs[1:])), label
                    assert abs(bs[0]['l']-h['l']-8) <= .1, label
                    assert all(abs(i['w']-18)<.1 and abs(i['h']-18)<.1 for i in m['icons']), label
                    assert m['scroll'] <= width, label
                    gaps=[b['l']-a['r'] for a,b in zip(bs,bs[1:])]
                    assert all(abs(g-2)<.1 for g in gaps), label
                    assert abs(bs[0]['l']-m['actions']['l']-8)<.1 if mode=='open' else True, label
                    checks += 2
                    if width>896:
                        assert (m['tab']['l'] if mode=='graph' else m['editor']['l']) >= h['r']-.1, label
                        checks += 1
                    count += 1; checks += 8
        page.close()
    browser.close()
print(f'{count} cenários; {checks} asserções geométricas aprovadas.')
