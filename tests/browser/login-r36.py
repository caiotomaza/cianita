"""Regressão visual estática da tela real de login, sem Laravel ou credenciais reais."""
from pathlib import Path
import base64
import json
import re
import sys
from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[2]
evidence = Path(sys.argv[1]) if len(sys.argv) > 1 else root / '.artifacts/evidencias/login-r36'
evidence.mkdir(parents=True, exist_ok=True)
html = (root / 'resources/views/auth/login.blade.php').read_text()
css_files = re.findall(r"@import './([^']+)';", (root / 'resources/css/app.css').read_text())
css = '\n'.join((root / 'resources/css' / name).read_text() for name in css_files)
html = re.sub(r'@vite\([^\n]+\)', lambda _: '<style>' + css + '</style>', html)
html = re.sub(r"@error\('[^']+'\).*?@enderror", '', html, flags=re.S)
html = html.replace('@csrf', '').replace("{{ route('login') }}", '#').replace("{{ old('email') }}", '')
checked_expression = "@checked(in_array(old('remember', '1'), ['1', 1, true], true))"
assert checked_expression in html
html = html.replace(checked_expression, 'checked')
for name, value in {'revisionLabel': 'R36', 'environmentLabel': 'Desenvolvimento', 'websiteUrl': 'https://example.invalid/site', 'websiteLabel': 'Site da Cianita', 'repositoryUrl': 'https://example.invalid/repo'}.items():
    html = html.replace('{{ $'+name+' }}', value)
logo = base64.b64encode((root / 'public/brand/cianita.svg').read_bytes()).decode()
html = html.replace('/brand/cianita.svg', 'data:image/svg+xml;base64,' + logo)
assert '{{' not in html and '@checked' not in html
results = []
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path='/usr/bin/chromium', args=['--no-sandbox'])
    print('Chromium', browser.version)
    for theme in ['light', 'dark']:
        for width, height in [(1440, 900), (653, 779), (375, 812), (320, 640), (568, 320)]:
            page = browser.new_page(viewport={'width': width, 'height': height}, color_scheme=theme, reduced_motion='reduce')
            page.route('**/*', lambda route: route.abort())
            page.set_content(html)
            box = page.locator('#remember')
            assert box.is_checked()
            assert page.locator('.login-foot').inner_text().strip() == 'R36 · Desenvolvimento'
            assert page.get_by_role('link', name='Site da Cianita (nova aba)').count() == 1
            assert page.get_by_role('link', name='Repositório da Cianita no GitHub (nova aba)').count() == 1
            data = page.evaluate("""() => {
                const bounds = e => e.getBoundingClientRect().toJSON();
                const footer = document.querySelector('.login-links'), card = document.querySelector('.login-card');
                const icons = [...footer.querySelectorAll('svg')].map(e => ({...bounds(e), stroke:getComputedStyle(e).strokeWidth}));
                return {width:document.documentElement.scrollWidth, card:bounds(card), footer:bounds(footer), icons, checkbox:bounds(document.querySelector('#remember')),
                    links:[...footer.querySelectorAll('a')].map(e=>({ ...bounds(e), target:e.target, rel:e.rel, href:e.href })), scrollHeight:document.documentElement.scrollHeight};
            }""")
            assert data['width'] <= width, (theme, width, data)
            assert data['footer']['top'] >= data['card']['bottom'], (theme, width, data)
            assert abs(data['footer']['left'] + data['footer']['width']/2 - width/2) <= 1
            assert data['footer']['bottom'] <= data['scrollHeight'] + 1
            for icon in data['icons']:
                assert icon['width'] == icon['height'] == 18 and icon['stroke'] == '2px', icon
            assert data['checkbox']['width'] == data['checkbox']['height'] == 18
            for link in data['links']:
                assert link['width'] >= 44 and link['height'] >= 44 and link['target'] == '_blank'
                assert 'noopener' in link['rel'] and 'noreferrer' in link['rel']
            box.focus()
            page.keyboard.press('Space')
            assert not box.is_checked()
            assert page.locator('form').evaluate("(form)=>new FormData(form).getAll('remember')") == ['0']
            page.locator('.login-remember').click()
            assert box.is_checked()
            assert page.locator('form').evaluate("(form)=>new FormData(form).getAll('remember')") == ['0', '1']
            link = page.locator('.login-links a').first
            before = link.evaluate('(e)=>getComputedStyle(e).backgroundColor')
            link.hover()
            assert link.evaluate('(e)=>getComputedStyle(e).backgroundColor') != before
            if width in [653,375]:
                page.mouse.move(0,0)
                page.evaluate('window.scrollTo(0,0)')
                page.screenshot(path=str(evidence / f'login-{theme}-{width}.png'), full_page=True)
            results.append({'theme':theme, 'width':width, 'height':height, 'checked_and_unchecked': True, 'svg_and_footer':True, 'hover': True})
            page.close()
    browser.close()
(evidence / 'login-r36-visual.json').write_text(json.dumps(results, indent=2))
print('PASS', len(results), 'casos de layout, teclado, formulário e SVG')
