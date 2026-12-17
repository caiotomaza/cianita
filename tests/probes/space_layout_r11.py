"""Ensaio de CSS real com DOM sintético; não carrega Vue nem Laravel."""
from pathlib import Path
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[2]
css = '\n'.join((ROOT / 'resources/css' / line.split("'")[1]).read_text()
                for line in (ROOT / 'resources/css/app.css').read_text().splitlines()
                if line.startswith('@import'))
html = '''<div class="workspace workspace-r3 workspace-home"><main class="space-shell">
<header class="space-header"><button class="space-mobile-nav icon-button" aria-label="Navegação">☰</button><a class="space-brand"><img width="30" height="30" alt=""><span>Cianita</span></a>
<label class="space-search"><svg class="app-icon" viewBox="0 0 24 24"><circle cx="10" cy="10" r="6"/></svg><input type="search" placeholder="Pesquisar no espaço"></label>
</header>
<aside class="space-sidebar">Meu espaço</aside><section class="space-main"><div class="space-heading"><h1>Lixeira</h1></div>
<div class="home-notice space-notification"><span>Importação incompleta: verifique os arquivos. Mensagem longa para verificar quebra de linha e alinhamento do controle de encerramento.</span><button class="icon-button" aria-label="Fechar aviso">X</button></div>
<div class="space-retention trash-retention"><span>Os itens podem ser restaurados durante 30 dias.</span><button>Esvaziar lixeira</button></div>
<div class="space-data-scroll"><table class="space-data-table trash-table"><thead><tr><th>Nome</th><th>Proprietário</th><th>Enviado à lixeira</th><th>Tamanho</th><th>Local original</th><th>Ações</th></tr></thead><tbody><tr><td>Arquivo</td><td>Eu</td><td>13/12/2026</td><td>—</td><td>Cofre / Origem</td><td>...</td></tr></tbody></table></div>
</section></main></div>'''
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path='/usr/bin/chromium', args=['--no-sandbox'])
    for theme in ('light', 'dark'):
        for width in (320, 480, 768, 769, 1024, 1040, 1041, 1440, 1536, 1920):
            page = browser.new_page(viewport={'width':width, 'height':900})
            page.set_content(f'<html data-theme="{theme}"><head><style>{css}</style></head><body>{html}</body></html>')
            m = page.evaluate('''() => {const box = s=>document.querySelector(s).getBoundingClientRect(); return {search:box('.space-search').left, searchRight:box('.space-search').right, panel:box('.space-main').left, panelRight:box('.space-main').right, heading:box('.space-heading').left, scroll:document.documentElement.scrollWidth, close:box('.space-notification button').bottom, banner:box('.space-notification').bottom, noticeRight:box('.space-notification').right, closeRight:box('.space-notification button').right}}''')
            print(theme,width,m,flush=True)
            assert abs((m['search']+m['searchRight'])/2-(m['panel']+m['panelRight'])/2) <= 1, (theme,width,m)
            assert abs((m['searchRight']-m['search'])-(m['panelRight']-m['panel'])*(1 if width<=768 else .5)) <= 1, (theme,width,m)
            assert m['panel'] <= m['search'] <= m['searchRight'] <= m['panelRight']+1, (theme,width,m)
            assert m['heading'] > m['panel'], (theme,width,m)
            assert m['scroll'] <= width, (theme,width,m)
            assert 0 <= m['banner']-m['close'] <= 16, (theme,width,m)
            assert 0 <= m['noticeRight']-m['closeRight'] <= 16, (theme,width,m)
            page.close()
    browser.close()
print('20 combinações de viewport/tema; 140 asserções geométricas aprovadas.')
