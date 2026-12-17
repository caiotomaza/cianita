"""CSS e SVG reais em DOM sintético; não executa Vue, upload nem backend."""
from pathlib import Path
import re
import sys
from playwright.sync_api import sync_playwright
ROOT = Path(__file__).resolve().parents[2]
CSS = '\n'.join((ROOT / 'resources/css' / line.split("'")[1]).read_text() for line in (ROOT / 'resources/css/app.css').read_text().splitlines() if line.startswith('@import'))
source = (ROOT / 'resources/js/components/AppIcon.vue').read_text()
paths = dict(re.findall(r"^    (\w+): '([^']+)',",source,re.M))
svg = source.split('<template>',1)[1].split('</template>',1)[0].strip()
def icon(name): return svg.replace(':d="paths[name]"',f'd="{paths[name]}"')
html = f'''<div class="workspace workspace-r3 workspace-home"><main class="space-shell" tabindex="-1">
<header class="space-header"><button class="space-mobile-nav icon-button" aria-label="Navegação">{icon('panel')}</button><a class="space-brand"><span>Cianita</span></a><label class="space-search">{icon('search')}<input aria-label="Pesquisar" placeholder="Pesquisar no espaço"></label></header>
<aside class="space-sidebar space-sidebar--open"><div class="space-sidebar-nav">Meu espaço</div><div class="space-profile"><button class="space-profile-trigger" aria-expanded="true"><span class="space-avatar">CS</span><span class="space-profile-name">Conta sintética</span>{icon('dots')}</button><div class="space-profile-actions"><button aria-label="Configurações">{icon('settings')} Configurações</button><button>{icon('help')} Ajuda e feedback</button><button>{icon('logout')} Sair</button></div></div></aside><section class="space-main"><div class="space-heading"><h1>Meu espaço</h1></div><button id="normal" class="button-subtle">Renomear cofre</button>
<div class="space-toast"><span role="status">Cofre enviado à lixeira.</span><button class="button-subtle">Desfazer</button><button class="button-subtle icon-button" aria-label="Fechar aviso">{icon('close')}</button></div></section>
<div class="import-drop-target" aria-hidden="true"><div>{icon('upload')}<strong>Solte pastas ou ZIPs para importar</strong><span>Meu espaço · novos cofres privados</span></div></div>
<aside class="import-panel" aria-label="Fila de importações"><header><strong role="status">Importando 3 de 4 itens</strong><button class="button-subtle icon-button" aria-label="Minimizar">{icon('down')}</button></header><div id="import-details"><div class="import-panel-summary"><span>Continue usando Meu espaço.</span><button class="button-subtle">Parar fila</button></div><ul class="import-panel-list">'''+''.join(f'<li>{icon("check" if i==0 else "upload")}<div class="import-row-body"><strong>Arquivo de exemplo {i}.zip</strong><span>{"Confirmado" if i==0 else "Validando e gravando no servidor…"}</span><progress value="40" max="100" aria-label="Arquivos processados"></progress></div></li>' for i in range(4))+'''</ul></div></aside></main></div>'''
metrics = '''() => {const box=s=>document.querySelector(s).getBoundingClientRect().toJSON(), style=s=>getComputedStyle(document.querySelector(s));return {toast:box('.space-toast'), panel:box('.import-panel'), main:box('.space-main'), drop:box('.import-drop-target'), header:box('.space-header'), toastColor:style('.space-toast').color, toastBg:style('.space-toast').backgroundColor, actionColor:style('.space-toast .button-subtle').color, pointer:style('.import-drop-target').pointerEvents, scroll:document.documentElement.scrollWidth, viewport:innerWidth, height:innerHeight, icons:[...document.querySelectorAll('.space-toast svg,.import-panel svg,.import-drop-target svg')].map(e=>[e.getBoundingClientRect().width,e.getBoundingClientRect().height,e.getAttribute('stroke-width')])}}'''
def luminance(color):
    c=[int(v)/255 for v in re.findall(r'\d+',color)[:3]]
    return sum(w*(x/12.92 if x<=.04045 else ((x+.055)/1.055)**2.4) for w,x in zip((.2126,.7152,.0722),c))
def contrast(a,b):
    lo,hi=sorted([luminance(a),luminance(b)])
    return (hi+.05)/(lo+.05)
count=0
out=Path(sys.argv[1]);out.mkdir(parents=True,exist_ok=True)
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    print('Chromium',browser.version)
    for theme in ('light','dark','system'):
        for width,height in ((320,600),(390,844),(768,768),(1440,900)):
            for dpr in (1,1.5,2):
                page=browser.new_page(viewport={'width':width,'height':height},device_scale_factor=dpr,color_scheme='dark')
                attr='' if theme=='system' else f' data-theme="{theme}"'
                page.set_content(f'<html{attr}><head><style>{CSS}</style></head><body>{html}</body></html>')
                m=page.evaluate(metrics)
                assert abs((m['toast']['left']+m['toast']['right'])/2-width/2)<1,m
                assert m['toast']['left']>=0 and m['toast']['right']<=width and m['toast']['top']>=0,m
                assert m['panel']['left']>=0 and m['panel']['right']<=width and m['panel']['bottom']<=height and m['panel']['top']>=0,m
                assert all(abs(m['main'][k]-m['drop'][k])<=1 for k in ('left','right','top','bottom')),m
                assert m['pointer']=='none' and m['scroll']<=width,m
                assert contrast(m['toastColor'],m['toastBg'])>=4.5 and contrast(m['actionColor'],m['toastBg'])>=4.5,m
                assert all(abs(w-18)<.1 and abs(h-18)<.1 and stroke=='2' for w,h,stroke in m['icons']),m
                # O destaque não captura cliques. Controle de configurações não é coberto pelo painel.
                page.get_by_role('button',name='Configurações').click(timeout=1500)
                if width in (320,1440) and dpr==1 and theme in ('light','dark'): page.screenshot(path=str(out/f'{theme}-{width}.png'))
                page.close();count+=1
    browser.close()
print(f'{count} combinações tema/viewport/DPR: centralização, limites, overlay, contraste, SVG e acesso a configurações aprovados.')
