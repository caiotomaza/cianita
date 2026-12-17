"""Regressão da interface Vue real, apenas em laboratório descartável.
CIANITA_SMOKE_LAB=1 python tests/browser/space-profile-r37.py CAMINHO_EVIDENCIAS
Recebe JSON {"email":"...","password":"..."} de uma conta sintética via stdin.
Não escreve credenciais nas evidências; não executa contra produção.
"""
import json
import os
from pathlib import Path
import sys
from playwright.sync_api import sync_playwright, expect

if os.environ.get('CIANITA_SMOKE_LAB') != '1':
    raise SystemExit('Laboratório descartável obrigatório.')
credentials = json.load(sys.stdin)
output = Path(sys.argv[1]).resolve()
output.mkdir(parents=True, exist_ok=True)
base = 'http://localhost:8080'
with sync_playwright() as p:
    browser = p.chromium.launch(
        executable_path=os.environ.get('CHROMIUM_PATH', '/usr/bin/chromium'),
        args=['--no-sandbox', '--disable-background-networking'],
    )
    page = browser.new_page(viewport={'width': 1440, 'height': 900})
    page.route('**/*', lambda route: route.continue_() if route.request.url.startswith(base + '/') else route.abort())
    page.goto(base + '/login')
    page.locator('#email').fill(credentials['email'])
    page.locator('#password').fill(credentials['password'])
    page.locator('form').first.evaluate('(form) => form.requestSubmit()')
    expect(page.locator('.space-main')).to_be_visible()
    expect(page.locator('.space-shell')).to_have_attribute('aria-busy', 'false')
    trigger = page.locator('.space-profile-trigger')
    panel = page.locator('#space-profile-actions')
    nav = page.locator('.space-mobile-nav')
    cases = []
    for theme in ('dark', 'light'):
        page.evaluate('(theme) => document.documentElement.dataset.theme = theme', theme)
        for width, height in ((1920, 900), (1440, 900), (1041, 720), (1040, 720), (769, 640), (768, 640), (390, 844), (320, 480)):
            page.set_viewport_size({'width': width, 'height': height})
            mobile = width <= 768
            if mobile and not page.locator('.space-sidebar').is_visible():
                nav.click()
            expect(trigger).to_be_visible()
            expect(panel).to_be_hidden()
            expect(page.locator('.space-header .space-avatar')).to_have_count(0)
            expect(page.locator('.space-sidebar')).not_to_contain_text('Consultar armazenamento')
            page.screenshot(path=str(output / f'{theme}-{width}-closed.png'))
            trigger.focus()
            page.keyboard.press('Enter')
            expect(trigger).to_have_attribute('aria-expanded', 'true')
            expect(panel).to_be_visible()
            expect(panel.get_by_role('button', name='Configurações')).to_be_focused()
            assert [v.strip() for v in panel.get_by_role('button').all_text_contents()] == ['Configurações', 'Ajuda e feedback', 'Sair']
            geometry = page.evaluate('''() => {
                const b = s => document.querySelector(s).getBoundingClientRect().toJSON();
                return {search:b('.space-search'), main:b('.space-main'), sidebar:b('.space-sidebar'),
                  profile:b('.space-profile-trigger'), popup:b('.space-profile-actions'),
                  scrollWidth:document.documentElement.scrollWidth, viewport:innerWidth, height:innerHeight};
            }''')
            search, main, sidebar, profile, popup = (geometry[x] for x in ('search','main','sidebar','profile','popup'))
            assert abs(search['width'] - main['width'] * (1 if mobile else .5)) <= 1, geometry
            assert abs((search['left'] + search['right']) / 2 - (main['left'] + main['right']) / 2) <= 1, geometry
            assert sidebar['top'] <= popup['top'] <= popup['bottom'] <= profile['top'], geometry
            assert sidebar['left'] <= popup['left'] < popup['right'] <= sidebar['right'], geometry
            assert 0 <= height-profile['bottom'] <= 24, geometry
            assert geometry['scrollWidth'] <= width, geometry
            page.screenshot(path=str(output / f'{theme}-{width}-open.png'))
            page.keyboard.press('Escape')
            expect(panel).to_be_hidden()
            expect(trigger).to_be_focused()
            trigger.click()
            page.locator('.space-brand').click()
            expect(panel).to_be_hidden()
            cases.append({'theme':theme,'width':width,'height':height,'geometry':geometry})
    page.set_viewport_size({'width':1440,'height':900})
    trigger.click()
    panel.get_by_role('button', name='Configurações').click()
    expect(page.locator('.preferences-dialog')).to_be_visible()
    expect(page.locator('.preferences-content h3').first).to_have_text('Geral')
    page.locator('.preferences-dialog').get_by_role('button', name='Fechar configurações').click()
    expect(page.locator('.preferences-dialog')).to_be_hidden()
    expect(trigger).to_be_focused()
    trigger.click()
    panel.get_by_role('button', name='Ajuda e feedback').click()
    expect(page.locator('.help-dialog')).to_be_visible()
    page.locator('.help-dialog').get_by_role('button', name='Fechar ajuda').click()
    expect(page.locator('.help-dialog')).to_be_hidden()
    page.locator('.space-nav').get_by_role('button', name='Armazenamento').click()
    expect(page.locator('.space-main h1')).to_have_text('Armazenamento')
    expect(page.locator('.space-search input')).to_be_disabled()
    page.locator('.space-nav').get_by_role('button', name='Meu espaço').click()
    expect(page.locator('.space-search input')).to_be_enabled()
    expect(page.locator('.space-shell')).to_have_attribute('aria-busy', 'false')
    trigger.click()
    with page.expect_request(lambda r: r.url == base+'/logout' and r.method == 'POST'):
        panel.get_by_role('button', name='Sair', exact=True).click()
    expect(page.locator('#email')).to_be_visible()
    browser.close()
    (output/'results.json').write_text(json.dumps({'method':'Vue e Laravel reais em laboratório','cases':cases,'settings':True,'help':True,'storage':True,'logoutPost':True}, indent=2), encoding='utf-8')
    print(f'PASS: {len(cases)} cenários e navegação real de perfil, armazenamento e logout.')
