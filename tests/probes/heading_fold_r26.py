"""Probe real stylesheet and fold control geometry; synthetic DOM, not a Vite build.
Run: python tests/probes/heading_fold_r26.py (Playwright + Chromium).
The r25 component probe independently exercises the actual Vue disclosure logic.
"""
from pathlib import Path
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[2]
CSS = '\n'.join((ROOT / 'resources/css' / line.split("'")[1]).read_text()
                for line in (ROOT / 'resources/css/app.css').read_text().splitlines()
                if line.startswith('@import'))
HTML = '''<div class="workspace-r3"><div class="document-scroll"><div class="document-region">
<div class="markdown-rendered rendered-note">
<div class="md-source-block"><button class="md-heading-fold icon-button" aria-expanded="true" aria-label="Recolher seção"><svg class="app-icon md-fold-open" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></svg></button><div class="md-source-content"><h2>Seção sintética</h2></div></div>
<div class="md-source-block"><div class="md-source-content"><p>Texto sintético.</p></div></div>
</div></div></div></div>'''
checks = 0
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path='/usr/bin/chromium', args=['--no-sandbox'])
    for theme in ('dark', 'light'):
        for width in (320, 768, 1440, 1920):
            for touch in (False, True):
                page = browser.new_page(viewport={'width': width, 'height': 850}, has_touch=touch, reduced_motion='reduce')
                page.set_default_timeout(3000)
                page.set_content(f'<html data-theme="{theme}"><head><style>{CSS}</style></head><body class="cianita-app">{HTML}</body></html>')
                btn = page.locator('.md-heading-fold')
                title = page.locator('h2')
                region = page.locator('.md-source-block').first
                opacity = lambda: btn.evaluate('e=>Number(getComputedStyle(e).opacity)')
                box = title.bounding_box()
                assert box and btn.bounding_box(); checks += 1
                assert btn.evaluate('e=>e.getBoundingClientRect().width>=24 && e.getBoundingClientRect().height>=24'); checks += 1
                assert btn.locator('svg').evaluate('e=>e.getBoundingClientRect().width===18 && e.getBoundingClientRect().height===18'); checks += 1
                # Initial idle state is evaluated away from the title and its target.
                page.mouse.move(width-1, 849)
                assert opacity() == (1 if touch else 0), (theme,width,touch,opacity(),page.evaluate('matchMedia("(hover: hover) and (pointer: fine) and (not (any-pointer: coarse))").matches')); checks += 1
                if not touch:
                    title.hover(); assert opacity() == 1; checks += 1
                    btn.hover(); assert opacity() == 1; checks += 1
                    page.mouse.move(width-1,849); assert opacity() == 0; checks += 1
                    page.keyboard.press('Tab'); assert btn.evaluate('e=>e===document.activeElement && e.matches(":focus-visible")') and opacity()==1; checks += 1
                    # Native click remains possible after reveal; actual Vue state is covered by r25 probe.
                    btn.evaluate('e=>e.addEventListener("click",()=>e.setAttribute("aria-expanded",e.getAttribute("aria-expanded")==="true"?"false":"true"))')
                    page.keyboard.press('Enter'); assert btn.get_attribute('aria-expanded')=='false'; checks += 1
                    page.keyboard.press('Space'); assert btn.get_attribute('aria-expanded')=='true'; checks += 1
                    btn.evaluate('e=>e.blur()'); assert opacity()==0; checks += 1
                else:
                    assert btn.is_enabled() and opacity()==1; checks += 1
                assert title.bounding_box()==box; checks += 1
                assert page.locator('.md-heading-fold').count()==1; checks += 1
                page.close()
    browser.close()
print(f'16 cenários de CSS/DOM sintético (8 mouse, 8 toque); {checks} verificações aprovadas.')
