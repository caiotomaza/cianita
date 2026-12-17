from pathlib import Path
from playwright.sync_api import sync_playwright
import tempfile, shutil, re, json, base64, os, sys
# Ensaio visual deliberadamente sem backend: dados fictícios, CSS e SVG da fonte.
# Requer Playwright Python e Chromium instalados no executor descartável.
root=Path(__file__).resolve().parents[2]
evidence=Path(sys.argv[1]).resolve() if len(sys.argv)>1 else root/'.artifacts/evidencias/design-local'
evidence.mkdir(parents=True,exist_ok=True)
with tempfile.TemporaryDirectory() as tmp:
    web=Path(tmp); shutil.copytree(root/'resources/css',web/'css'); shutil.copytree(root/'public/brand',web/'brand')
    login=(root/'resources/views/auth/login.blade.php').read_text(); login=re.sub(r"@vite\([^\n]+\)",'<link rel="stylesheet" href="/css/app.css">',login); login=login.replace('@csrf','').replace('{{ route(\'login\') }}','#').replace("{{ old('email') }}",'');login=re.sub(r"@error\('[^']+'\).*?@enderror",'',login,flags=re.S); 
    login=login.replace("@checked(in_array(old('remember', '1'), ['1', 1, true], true))", 'checked')
    for name,value in {'revisionLabel':'R36','environmentLabel':'Desenvolvimento','websiteUrl':'https://example.invalid/cianita-site','websiteLabel':'Site da Cianita','repositoryUrl':'https://example.invalid/cianita-repository'}.items():
        login=login.replace('{{ $'+name+' }}',value)
    (web/'login.html').write_text(login)
    icon_file=(root/'resources/js/components/AppIcon.vue').read_text(); icons=dict(re.findall(r"^    (\w+): '([^']+)',",icon_file,re.M));
    def icon(n):return f'<svg class="app-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{icons[n]}"/></svg>'
    def btn(text,name=None,attrs='',css='button-subtle'):return f'<button class="{css}" {attrs}>{icon(name) if name else ""}{text}</button>'
    def item(text,name,active=False,meta=''):return f'<button class="item{" active" if active else ""}" {"aria-current=page" if active else ""}>{icon(name)}<span class="item-label">{text}{f"<span class=item-meta>{meta}</span>" if meta else ""}</span></button>'
    header=f'<header class="workspace-toolbar"><span class="brand"><img src="/brand/cianita.svg" width="30" height="30" alt=""><span>Cianita</span></span><span class="header-divider"></span>{btn("Cofres","vault", "aria-expanded=true aria-controls=vault-panel")}{btn("Notas","note","aria-expanded=true aria-controls=notes-panel")}<label class="layout-control panel-width-control">{icon("settings")}<span>Largura dos painéis</span><select><option>Padrão</option></select></label></header>'
    nav=''.join(f'<a href="#">{icon(n)}<span>{t}</span></a>' for n,t in [('folder','Pastas e organização'),('share','Compartilhamentos'),('download','Exportar cofre Markdown (.zip)'),('archive','Notas arquivadas'),('users','Grupos e convites'),('share','Transferir titularidade'),('shield','Administração da instância')]);
    vault=f'<aside class="vault-sidebar" id="vault-panel"><div class="section-heading"><span>Biblioteca</span>{btn("", "plus", "aria-label=\"Criar cofre\" onclick=\"document.querySelector(\'dialog\').showModal()\"")}</div><p class="nav-caption">PESSOAL</p><nav class="items">{item("Estudos","vault",True)}{item("Projetos","vault")}{item("Pessoal","vault")}</nav><p class="nav-caption">COMPARTILHADOS</p><nav class="items">{item("Equipe TI","share",meta="Editor · Concessão")}</nav>{btn("Atualizar acessos","refresh",css="button-subtle refresh-access")}<div class="sidebar-bottom"><p class="nav-caption">ORGANIZAR</p>{nav}<div class="account-tools"><p class="nav-caption">PREFERÊNCIAS</p><label class="theme-control">Tema<select><option>Seguir sistema</option><option>Claro</option><option>Escuro</option></select></label></div><button class="logout">{icon("logout")} Sair da conta</button></div></aside>'
    notes=f'<aside class="notes-sidebar" id="notes-panel"><div class="section-heading"><span>Notas</span>{btn("","plus","aria-label=\"Nova nota\"")}</div><label class="filter-label">Filtrar títulos<input type="search" placeholder="Título da nota"></label><nav class="items">{item("Infraestrutura de rede","note",True)}{item("DNS interno","note")}{item("Checklist de atualização","note")}{item("Referências e documentação","note")}</nav><div class="note-tools"><label class="filter-label">Destino da nova nota<select><option>Raiz</option><option>Infraestrutura</option></select></label><details class="tool-disclosure"><summary>{icon("download")} Importar Markdown</summary><label class="filter-label">Arquivo .md<input type=file></label></details><details class="tool-disclosure"><summary>{icon("search")} Pesquisar conteúdo</summary><form class="content-search"><label class="filter-label">Pesquisar conteúdo<input type=search placeholder="Texto ou título"></label>{btn("Pesquisar")}</form></details></div></aside>'
    md='# Visão geral\n\nA infraestrutura de rede organiza os serviços locais e mantém os recursos disponíveis com segurança.\n\n## Configuração\n\n- Definir servidor DNS\n- Validar resolução de nomes\n- Verificar disponibilidade do gateway\n\n## Referências\n\n[[DNS interno]]\n\n> Manter as mudanças documentadas.'
    rendered='<h1>Visão geral</h1><p>A infraestrutura de rede organiza os serviços locais e mantém os recursos disponíveis com segurança.</p><h2>Configuração</h2><ul><li>Definir servidor DNS</li><li>Validar resolução de nomes</li><li>Verificar disponibilidade do gateway</li></ul><h2>Referências</h2><p>DNS interno</p><blockquote>Manter as mudanças documentadas.</blockquote>'
    tabs=f'<nav class="note-tabs"><div class="note-tab note-tab--active"><button aria-current="page">{icon("note")}<span>Infraestrutura de rede</span></button><button aria-label="Fechar nota">{icon("close")}</button></div><div class="note-tab"><button>{icon("note")}<span>DNS interno</span></button><button aria-label="Fechar nota">{icon("close")}</button></div></nav>'
    def editor(mode):
        modes=''.join(btn(t,n,f'aria-pressed={str(mode==m).lower()}') for m,t,n in [('source','Markdown','source'),('read','Leitura','read'),('split','Dividido','split')]);
        modes+=f'<a class="button-subtle" href="#">{icon("download")} Baixar .md salvo</a>'+btn('Referências','link')
        return f'<main class="editor-pane" id="editor-pane" tabindex="-1">{tabs}<div class="editor editor--normal {"editor--split" if mode=="split" else ""}"><div class="editor-top"><div class="breadcrumb">Estudos / Notas / Infraestrutura de rede</div><label class="layout-control reading-width-control">Largura de leitura<select><option>Padrão</option></select></label><div class="actions">{btn("Arquivar","archive")}{btn("Salvar","save",attrs="disabled",css="button-primary")}</div></div><input class="note-title" value="Infraestrutura de rede" aria-label="Título da nota"><div class="editor-subtitle">Markdown · Todas as alterações salvas · 12/12/2026, 19:00</div><nav class="editor-modes">{modes}</nav><div class="document-region"><div class="editor-content {"editor-content--split" if mode=="split" else ""}">{f"<textarea class=markdown-editor aria-label=Conteúdo>{md}</textarea>" if mode!="read" else ""}{f"<section class=markdown-reading><div class=markdown-rendered>{rendered}</div></section>" if mode!="source" else ""}</div></div></div><footer class="status-bar"><span role="status" class="status-success">Alterações salvas</span><span>Estudos</span></footer></main>'
    dialog='<dialog class="creation-dialog" aria-labelledby="creation-heading"><h2 id="creation-heading">Criar cofre</h2><p>Organize seu conhecimento em um novo cofre privado.</p><form class="login-form" method="dialog"><label for="creation-name">Nome do cofre</label><input id="creation-name" required maxlength="120" autofocus><div class="actions"><button class="button-subtle" formnovalidate value="cancel">Cancelar</button><button class="button-primary" value="create">Criar</button></div></form></dialog>'
    for mode in ['source','split','read']:
        (web/f'{mode}.html').write_text(f'<!doctype html><html lang=pt-BR><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1"><title>Ensaio visual sintético</title><link rel=stylesheet href=/css/app.css><body><div class="workspace workspace--panels-normal"><a class="skip-link" href="#editor-pane">Ir para o conteúdo</a>{header}{vault}{notes}{editor(mode)}{dialog}</div></body></html>')
    context_html='<aside class="note-context" id="note-context" aria-label="Referências da nota salva"><div class="context-heading"><h2>Referências</h2>'+btn('', 'close', 'aria-label="Fechar referências"')+'</div><p class="helper">Nota salva · versão 12</p><h3>Links de saída</h3><ul><li>'+btn('DNS interno','note')+'</li></ul><h3>Backlinks</h3><p class="helper">Nenhuma referência de entrada detectada.</p></aside>'
    context=(web/'source.html').read_text().replace('editor editor--normal ', 'editor editor--normal editor--context ').replace('class="document-region"','class="document-region document-region--context"').replace('</textarea></div></div></div>', '</textarea></div>'+context_html+'</div></div>')
    (web/'context.html').write_text(context)
    management=(root/'resources/views/partials/management-header.blade.php').read_text()
    (web/'management.html').write_text('<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/css/app.css"><body class="management-screen">'+management+'<main class="account-admin"><h1>Administração da instância</h1><p>Gerencie contas locais. O papel administrativo não concede acesso ao conteúdo dos cofres.</p><section><h2>Criar conta</h2><form class="login-form account-form"><label for="new-name">Nome</label><input id="new-name" autocomplete="off"><label for="new-email">E-mail</label><input id="new-email" type="email"><label for="new-password">Senha inicial</label><input id="new-password" type="password"><label for="new-confirm">Confirmar senha</label><input id="new-confirm" type="password"><button type="submit">Criar conta</button></form></section><section><h2>Contas</h2><article class="account-record"><h3>Administrador local</h3><p>Ativa · Administração da instância</p></article></section></main></body></html>')
    css='\n'.join((web/'css'/f).read_text() for f in ['tokens.css','foundation.css','refinement.css','auth-management.css'])
    logo='data:image/svg+xml;base64,'+base64.b64encode((web/'brand/cianita.svg').read_bytes()).decode()
    def load(page,mode):
        html=(web/f'{mode}.html').read_text()
        html=re.sub(r'<link rel="?stylesheet"? href="?/css/app.css"?>',lambda _: '<style>'+css+'</style>',html)
        html=html.replace('/brand/cianita.svg',logo)
        page.set_content(html,wait_until='load')
    results=[]
    with sync_playwright() as p:
        browser=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox']);print('Chromium',browser.version)
        for theme in ['light','dark']:
            page=browser.new_page(viewport={'width':1440,'height':900},color_scheme=theme,reduced_motion='reduce');
            for mode in ['login','source','split','read','context','management']:
                load(page,mode);page.evaluate('document.documentElement.dataset.theme='+json.dumps(theme));
                for w,h in [(1440,900),(1024,768),(768,1024),(375,812),(320,640)]:
                    page.set_viewport_size({'width':w,'height':h});page.wait_for_timeout(40)
                    m=page.evaluate('''() => ({width:innerWidth,scroll:document.documentElement.scrollWidth,asset:[...document.images].every(i=>i.complete&&i.naturalWidth>0),focus:getComputedStyle(document.documentElement).getPropertyValue('--focus-width').trim(),motion:getComputedStyle(document.documentElement).getPropertyValue('--duration-fast').trim()})''')
                    assert m['scroll']<=w+1,(theme,mode,w,m);assert m['asset'],(theme,mode);assert m['motion']=='0ms'
                    contrast=page.evaluate(r'''() => {
                        const rgb=s=>s.match(/[\d.]+/g).slice(0,3).map(Number);
                        const l=s=>rgb(s).map(v=>v/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4).reduce((a,v,i)=>a+v*[.2126,.7152,.0722][i],0);
                        const ratio=(a,b)=>(Math.max(l(a),l(b))+.05)/(Math.min(l(a),l(b))+.05);
                        const bg=e=>{for(let n=e;n;n=n.parentElement){let c=getComputedStyle(n).backgroundColor;if(c!=='rgba(0, 0, 0, 0)'&&c!=='transparent')return c;}return getComputedStyle(document.documentElement).backgroundColor;};
                        const els=[...document.querySelectorAll('button,input:not([type=hidden]),textarea,select,summary,.brand,.nav-caption,.helper,.item-meta,.breadcrumb,.editor-subtitle,.status-bar span,.login-card h1,.login-card p,.login-brand,.local-badge')].filter(e=>e.getClientRects().length&&getComputedStyle(e).visibility==='visible');
                        const pairs=els.map(e=>({el:e.tagName,cls:e.className,ratio:ratio(getComputedStyle(e).color,bg(e))}));
                        return pairs.sort((a,b)=>a.ratio-b.ratio)[0];
                    }''')
                    assert contrast['ratio']>=4.5,(theme,mode,w,contrast)
                    results.append({'theme':theme,'fixture':mode,'minimum_sampled_contrast':contrast['ratio'],**m})
                    if (w==1440 and mode in ['source','login','split','context','management']) or (w==375 and mode in ['source','login']):
                        if w == 375 and mode == 'source':
                            page.evaluate("document.querySelector('.workspace').classList.add('workspace--vault-hidden','workspace--notes-hidden'); document.querySelector('#vault-panel').hidden=true; document.querySelector('#notes-panel').hidden=true; for (const b of document.querySelectorAll('button[aria-controls]')) b.setAttribute('aria-expanded','false');")
                            assert page.evaluate('document.documentElement.scrollWidth<=innerWidth+1')
                        page.screenshot(path=str(evidence/f'{mode}-{theme}-{w}.png'),full_page=False)
                        if w == 375 and mode == 'source':
                            load(page,mode);page.evaluate('document.documentElement.dataset.theme='+json.dumps(theme))
            page.set_viewport_size({'width':1440,'height':900});load(page,'source');page.get_by_role('button',name='Criar cofre').click();assert page.locator('dialog').evaluate('(e)=>e.open');assert page.locator('#creation-name').evaluate('(e)=>document.activeElement===e');page.keyboard.press('Escape');assert not page.locator('dialog').evaluate('(e)=>e.open');assert page.get_by_role('button',name='Criar cofre').evaluate('(e)=>document.activeElement===e');page.close()
        browser.close()
    (evidence/'visual-results.json').write_text(json.dumps({'method':'Chromium, CSS e logo reais em HTML sintético; não Vue/Laravel em execução', 'cases':results,'native_dialog_escape_focus':True},ensure_ascii=False,indent=2)); print('PASS',len(results),'viewport/theme fixtures + native dialog Escape/focus for both themes')
