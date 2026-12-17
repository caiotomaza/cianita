"""Ensaio de CSS em Chromium, fixture sintética; não executa Laravel ou Vue."""
from pathlib import Path
from playwright.sync_api import sync_playwright
import base64, io, os
from PIL import Image

root = Path(__file__).resolve().parents[2]
css = '\n'.join((root / 'resources/css' / line.split("'")[1]).read_text()
                for line in (root / 'resources/css/app.css').read_text().splitlines() if line.startswith('@import'))
image = Image.new('RGB', (1200, 600), '#46779b')
buffer = io.BytesIO()
image.save(buffer, format='PNG')
encoded = base64.b64encode(buffer.getvalue()).decode()
checks = 0
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.environ.get('CHROMIUM', '/usr/bin/chromium'), args=['--no-sandbox'])
    for width in (320, 768, 1440, 1920):
        for theme in ('light', 'dark'):
            page = browser.new_page(viewport={'width': width, 'height': 900})
            page.set_content(f'''<html data-theme="{theme}"><head><style>{css}</style></head><body><main class="workspace-r3" style="display:block;width:100%"><article class="markdown-rendered" style="width:min(72ch,100%)"><aside class="md-callout md-callout--info"><p>Imagem sintética</p><img class="md-embedded-image" alt="Figura" src="data:image/png;base64,{encoded}"></aside><p><img class="md-embedded-image" alt="Figura" src="data:image/png;base64,{encoded}"></p></article></main></body></html>''')
            page.wait_for_function("[...document.images].every(i=>i.complete&&i.naturalWidth===1200)")
            results = page.evaluate("""[...document.images].map(i=>({w:i.getBoundingClientRect().width,h:i.getBoundingClientRect().height,p:i.parentElement.clientWidth}))""")
            for r in results:
                assert r['w'] > 0 and r['w'] <= r['p'] + 0.1, (width, theme, r)
                assert abs(r['w'] / r['h'] - 2) < 0.02, (width, theme, r)
                checks += 2
            page.close()
    browser.close()
print(f'{checks} verificações CSS aprovadas em Chromium; HTML/imagens sintéticos')
