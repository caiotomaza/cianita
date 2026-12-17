"""Ensaio destrutivo apenas em instância de teste vazia, isolada e descartável."""
import os, sys, secrets
if os.getenv('CIANITA_SMOKE_LAB') != '1':
    raise SystemExit('Use apenas um laboratório vazio com CIANITA_SMOKE_LAB=1.')
from playwright.sync_api import sync_playwright
pw=sync_playwright().start()
browser=pw.chromium.launch(executable_path=os.getenv('CIANITA_CHROMIUM'),args=['--disable-dev-shm-usage','--disable-background-networking'])
port = int(os.getenv('CIANITA_TEST_PORT','8080'))
base=f'http://127.0.0.1:{port}'
def page():
 p=browser.new_page(viewport={'width':1300,'height':850},color_scheme='dark')
 p.route('**/*',lambda r:r.continue_() if r.request.url.startswith(base+'/') else r.abort())
 p.set_default_timeout(9000)
 p.on('pageerror',lambda e:errors.append('javascript'))
 p.on('response',lambda r:errors.append(r.status) if r.status>=400 else None)
 return p
errors=[]
p=page()
def fill(p,sel,x):p.locator(sel).fill(x)
def click(p,name):p.get_by_role('button',name=name,exact=True).click()
def login(p,user,pwd):
 p.goto(base+'/login')
 fill(p,'#login',user);fill(p,'#password',pwd);click(p,'Entrar')
def panel(p,title):
 p.locator('.space-profile-trigger').click()
 click(p,title)
def codes(p):
 p.locator('.recovery-list').wait_for()
 values=p.locator('.recovery-list code').all_text_contents()
 assert len(set(values))==6 and all(len(x)==6 for x in values)
 click(p,'Fechar')
 return values
pwd=secrets.token_hex(16)
try:
 p.goto(base+'/inicializacao')
 if p.url.endswith('inicializacao'):
  for k,v in dict(name='Teste Admin',username='contateste',email='teste@example.invalid',password=pwd,password_confirmation=pwd).items():fill(p,'[name="'+k+'"]',v)
  click(p,'Criar conta e entrar')
 else:raise RuntimeError('Exige banco de teste vazio.')
 p.locator('.space-profile-trigger').wait_for()
 if p.locator('meta[name="cianita-admin"]').get_attribute('content')!='1':raise Exception('role')
 p.wait_for_timeout(450)
 codes(p)
 panel(p,'Configurações')
 click(p,'Aparência')
 assert p.locator('input[name="appearance-theme"]').first.is_checked()
 p.emulate_media(color_scheme='light')
 p.locator('html[data-theme=light]').wait_for()
 p.get_by_text('Escuro',exact=True).click()
 p.locator('html[data-theme=dark]').wait_for()
 click(p,'Contas')
 p.locator('.account-list tbody tr').first.wait_for()
 assert p.locator('.account-list tbody tr').count()==1
 print('setup login theme admin ok')
 user='usuario'+secrets.token_hex(3)
 email=user+'@example.invalid'
 click(p,'Nova conta')
 box=p.locator('.identity-box[open]')
 for k,v in enumerate(['Comum '+user,user,email]):box.locator('input').nth(k).fill(v)
 click(p,'Criar conta')
 initial=p.locator('.temporary').inner_text()
 click(p,'Fechar conta')
 row=p.locator('.account-list tr').filter(has_text=user)
 row.click()
 p.locator('.space-selection').wait_for()
 row.dblclick()
 assert box.locator('input[type="password"]').count()==0
 click(p,'Fechar conta')
 click(p,'Grupos')
 fill(p,'[aria-label="Nome do novo grupo"]','Grupo '+user)
 click(p,'Criar grupo')
 p.get_by_text('Grupo criado.',exact=True).first.wait_for()
 selector=p.locator('[aria-label="Adicionar participante"]')
 opt=selector.locator('option').filter(has_text=user).first
 selector.select_option(value=opt.get_attribute('value'))
 click(p,'Adicionar')
 p.locator('[aria-label="Ações de Comum '+user+'"]').select_option('admin')
 p.get_by_text('Administrador',exact=True).first.wait_for()
 print('create and edit group ok')
 click(p,'E-mail')
 assert p.locator('.mail-config input[type=email]').last.input_value()=='caiotomazas@proton.me'
 click(p,'Fechar configurações')
 panel(p,'Ajuda e feedback')
 p.get_by_text('Ajuda para administradores').wait_for()
 click(p,'Feedback')
 assert p.locator('a[href^="mailto:"]').get_attribute('href').startswith('mailto:caiotomazas@proton.me')
 click(p,'Fechar ajuda')
 b=page()
 login(b,user,initial)
 def change(old,new):
  b.get_by_text('Alterar senha',exact=True).first.wait_for()
  for idx,value in enumerate([old,new,new]): b.locator('.identity-box[open] input').nth(idx).fill(value)
  click(b,'Salvar')
 bpass='Senha-sintetica-222'
 change(initial,bpass)
 first=codes(b)
 panel(b,'Configurações')
 assert [x.strip() for x in b.locator('.preferences-layout nav button').all_text_contents()]==['Conta','Aparência']
 click(b,'Fechar configurações')
 panel(b,'Ajuda e feedback')
 assert b.get_by_text('Ajuda para administradores').count()==0
 click(b,'Fechar ajuda')
 print('member activation and restrictions ok')
 panel(p,'Configurações')
 click(p,'Contas')
 def request(kind):
  row.dblclick()
  assert box.locator('input[type=email]').input_value()==email
  click(box,kind)
  assert email in box.inner_text()
  click(p,'Confirmar')
  box.locator('[role=status]').wait_for()
  click(p,'Fechar conta')
 request('Solicitar novos códigos')
 b.set_default_timeout(21000)
 second=codes(b)
 b.set_default_timeout(9000)
 assert not set(first).intersection(second)
 request('Solicitar troca de senha')
 b.reload()
 change(bpass,'Senha-sintetica-333')
 b.locator('.space-profile-trigger').wait_for()
 panel(b,'Configurações')
 click(b,'Sair da conta')
 b.locator('a[href="/recuperar"]').click()
 for k,v in dict(email=email,code=second[0],password='Nova-sintetica-444',password_confirmation='Nova-sintetica-444').items():fill(b,'[name="'+k+'"]',v)
 click(b,'Salvar nova senha')
 b.locator('#login').wait_for()
 login(b,email,'Nova-sintetica-444')
 b.locator('.space-profile-trigger').wait_for()
 p.set_viewport_size({'width':390,'height':844})
 p.wait_for_timeout(300)
 assert p.locator('.preferences-content').evaluate('el=>el.scrollWidth <= el.clientWidth + 1')
 assert p.locator('.directory-toolbar .identity-tools').evaluate('el=>el.scrollWidth <= el.clientWidth + 1')
 if os.getenv('CIANITA_SCREENSHOT'): p.screenshot(path=os.environ['CIANITA_SCREENSHOT'])
 assert not errors, errors
 print('reset revoke recovery relogin ok')
except Exception as e:
 print('Falha no ensaio:',type(e).__name__, 'linha', __import__('traceback').extract_tb(e.__traceback__)[0].lineno);sys.exit(1)
finally:
 browser.close();pw.stop()
