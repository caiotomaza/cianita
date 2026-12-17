"""Ensaio de CSS/SVG reais em Chromium com DOM sintético, sem Vue ou API.
Uso: python -B tests/probes/space_toggle_r32.py <diretório-evidências> [executável Chromium]
Requer Playwright Python e Chromium já disponíveis no laboratório.
"""
from pathlib import Path
import re
import sys
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[2]
OUT = Path(sys.argv[1]); OUT.mkdir(parents=True, exist_ok=True)
CSS = '\n'.join((ROOT / 'resources/css' / line.split("'")[1]).read_text()
                for line in (ROOT / 'resources/css/app.css').read_text().splitlines()
                if line.startswith('@import'))
source = (ROOT / 'resources/js/components/AppIcon.vue').read_text()
paths = dict(re.findall(r"^    (\w+): '([^']+)',", source, re.M))
svg = source.split('<template>', 1)[1].split('</template>', 1)[0].strip()
def icon(name):
    return svg.replace(':d="paths[name]"', f'd="{paths[name]}"')
html = f'''<div class="workspace workspace-r3 workspace-home"><main class="space-shell">
<section class="space-main"><div class="space-heading"><h1>Meu espaço</h1>
<div class="space-view-tools"><button class="icon-button button-subtle" aria-label="Atualizar">{icon('refresh')}</button>
<div class="space-toggle" role="group" aria-label="Visualização">
<button type="button" aria-pressed="true" aria-label="Lista">{icon('list')}</button>
<button type="button" aria-pressed="false" aria-label="Grade">{icon('grid')}</button></div></div></div></section></main></div>'''
metrics = '''() => {const group=document.querySelector('.space-toggle'), buttons=[...group.children];
const b=e=>e.getBoundingClientRect().toJSON();
return {group:b(group),surface:getComputedStyle(group.closest('.space-main')).backgroundColor,scroll:document.documentElement.scrollWidth,viewport:innerWidth,
buttons:buttons.map(e=>{const s=getComputedStyle(e),svg=e.querySelector('svg'),i=getComputedStyle(svg);return {
rect:b(e), icon:b(svg), stroke:i.strokeWidth,viewBox:svg.getAttribute('viewBox'),
border:[s.borderTopWidth,s.borderRightWidth,s.borderBottomWidth,s.borderLeftWidth],
colors:[s.borderTopColor,s.borderRightColor,s.borderBottomColor,s.borderLeftColor],
radius:[s.borderTopLeftRadius,s.borderTopRightRadius,s.borderBottomRightRadius,s.borderBottomLeftRadius],
background:s.backgroundColor,focus:s.outlineStyle,focusWidth:s.outlineWidth,offset:s.outlineOffset};})}}'''
def luminance(color):
    channels = [float(x) for x in re.findall(r'[\d.]+', color)][:3]
    if not color.startswith('color(srgb'):
        channels = [x / 255 for x in channels]
    return sum(w * (x / 12.92 if x <= .04045 else ((x + .055) / 1.055) ** 2.4)
               for w,x in zip((.2126,.7152,.0722),channels))

def contrast(a,b):
    lo,hi=sorted((luminance(a),luminance(b)))
    return (hi+.05)/(lo+.05)

count = 0
minimum_contrast = float('inf')
with sync_playwright() as p:
    options = {'args':['--no-sandbox']}
    if len(sys.argv)>2: options['executable_path']=sys.argv[2]
    browser = p.chromium.launch(**options)
    print('Chromium:', browser.version)
    for theme in ('light','dark','system'):
        for dpr in (1,1.25,1.5,2):
            for width,touch in ((320,False),(768,False),(1440,False),(1440,True)):
                page=browser.new_page(viewport={'width':width,'height':500},device_scale_factor=dpr,
                                      has_touch=touch, color_scheme='dark')
                attr='' if theme=='system' else f' data-theme="{theme}"'
                page.set_content(f'<html{attr}><head><style>{CSS}</style></head><body>{html}</body></html>')
                a,b=page.evaluate(metrics)['buttons']
                for selected in (0,1):
                    # Estado controlado da fixture, não simula o código Vue de persistência.
                    page.locator('.space-toggle button').evaluate_all('(els, selected)=>els.forEach((e,i)=>e.setAttribute("aria-pressed", String(i===selected)))',selected)
                    m=page.evaluate(metrics); a,b=m['buttons']; r=m['group']
                    assert a['border']==['1px']*4 and b['border']==['1px','1px','1px','0px'], m
                    assert len(set(a['colors']+b['colors']))==1,m
                    assert a['radius']==['6px','0px','0px','6px'] and b['radius']==['0px','6px','6px','0px'],m
                    assert abs(a['rect']['right']-b['rect']['left'])<0.01 and abs(a['rect']['width']-b['rect']['width'])<0.01,m
                    assert a['rect']['height']==b['rect']['height'] and r['width']==90,m
                    assert a['rect']['height'] >= (44 if touch or width<=896 else 34),m
                    assert all(x['icon']['width']==x['icon']['height']==18 and x['stroke']=='2px' and x['viewBox']=='0 0 24 24' for x in (a,b)),m
                    assert a['background']!=b['background'],m
                    ratio = min(contrast(a['colors'][0], m['surface']), contrast(a['colors'][0], (a,b)[selected]['background']))
                    assert ratio >= 3, m
                    minimum_contrast = min(minimum_contrast, ratio)
                    assert m['scroll']<=m['viewport'],m
                    assert r['right']<=width,m
                    if width==1440 and not touch and theme!='system' and dpr in (1,2):
                        page.locator('.space-view-tools').screenshot(path=str(OUT/f'{theme}-dpr{dpr}-selected{selected}.png'))
                    count+=1
                # A navegação por teclado alcança cada botão e exibe foco interno.
                page.keyboard.press('Tab'); page.keyboard.press('Tab')
                assert page.evaluate('document.activeElement.getAttribute("aria-label")')=='Lista'
                assert page.evaluate(metrics)['buttons'][0]['focus']=='solid'
                page.keyboard.press('Tab')
                assert page.evaluate('document.activeElement.getAttribute("aria-label")')=='Grade'
                f=page.evaluate(metrics)['buttons'][1]; assert f['focus']=='solid' and f['focusWidth']=='3px' and f['offset']=='-4px',f
                page.close()
    page=browser.new_page(viewport={'width':320,'height':500},forced_colors='active')
    page.set_content(f'<html><head><style>{CSS}</style></head><body>{html}</body></html>')
    a,b=page.evaluate(metrics)['buttons']; assert a['background']!=b['background'],(a,b)
    page.locator('.space-view-tools').screenshot(path=str(OUT/'forced-colors.png'))
    page.close(); browser.close()
print(f'Contraste mínimo da borda nas superfícies ensaiadas: {minimum_contrast:.3f}:1')
print(f'{count} combinações de tema/DPR/viewport/estado, 48 sequências de foco e 1 ensaio forced-colors aprovados.')
