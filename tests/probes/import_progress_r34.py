"""Geometria real no Chromium com CSS do projeto e textos do módulo TS.
DOM sintético: não executa Vue nem transferência HTTP.
"""
from pathlib import Path
import json
import subprocess
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[2]
CSS = '\n'.join((ROOT / 'resources/css' / line.split("'")[1]).read_text() for line in (ROOT / 'resources/css/app.css').read_text().splitlines() if line.startswith('@import'))
source = '''import { importRowProgress } from './resources/js/features/vaults/import-queue.ts';
const row = {name:'Cofre sintético',status:'running',total:282,confirmed:0,processed:0,detail:'',transfer:null};
const states=[];
for(let i=0;i<282;i++) { row.processed=i; row.detail='Enviando '+i+'/282 · '+ 'diretorio/'.repeat(i%15)+'arquivo.md'; row.transfer=i%101; states.push(importRowProgress(row)); }
console.log(JSON.stringify(states));'''
states = json.loads(subprocess.check_output(['node', '--experimental-strip-types', '--input-type=module', '-e', source], cwd=ROOT, text=True))
html = '''<aside class="import-panel"><header><strong>Importando 1 de 2 itens</strong><button class="button-subtle icon-button">⌄</button></header><div id="import-details"><div class="import-panel-summary"><span>Continue usando Meu espaço.</span><button class="button-subtle">Parar fila</button></div><ul class="import-panel-list"><li><svg class="import-state done" width="18" height="18"></svg><div class="import-row-body"><strong>Anterior.zip</strong><span>1 arquivo confirmado.</span><progress value="1" max="1"></progress></div></li><li><svg class="import-state running" width="18" height="18"></svg><div class="import-row-body"><strong>Cofre sintético</strong><span id="status">Enviando 0%</span><progress id="progress" value="0" max="100"></progress></div></li></ul></div></aside>'''
check = '''states=>{const panel=document.querySelector('.import-panel'), label=document.querySelector('#status'), bar=document.querySelector('#progress'); const box=()=>[panel.offsetWidth,panel.offsetHeight,label.offsetHeight,bar.offsetHeight]; const initial=box().join(','); for(const state of states){label.textContent=state.text;bar.value=state.value;bar.max=state.max;if(box().join(',')!==initial)throw Error('Geometria mudou '+state.text);if(label.textContent.includes('/'))throw Error('Caminho exibido');}return initial;}'''
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path='/usr/bin/chromium', args=['--no-sandbox'])
    count = 0
    for theme in ('light','dark','system'):
        for width,height in ((320,600),(390,844),(768,768),(1440,900)):
            for dpr in (1,1.5,2):
                page = browser.new_page(viewport={'width':width,'height':height},device_scale_factor=dpr,color_scheme='dark')
                attr = '' if theme=='system' else f' data-theme="{theme}"'
                page.set_content(f'<html{attr}><head><style>{CSS}</style></head><body>{html}</body></html>')
                page.evaluate(check, states)
                page.close(); count += 1
    print(f'Chromium {browser.version}: {count} combinações, {len(states)} atualizações em cada; dimensões estáveis.')
    browser.close()
