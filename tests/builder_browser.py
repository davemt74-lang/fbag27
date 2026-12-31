from playwright.sync_api import sync_playwright
from admin23 import test_site
from pathlib import Path
import os,json,sys,csv
root=Path(sys.argv[1]).resolve()
def exercise(page,url,pw=None):
 errs=[];page.on('pageerror',lambda e:(errs.append(str(e)),print('Error',str(e)[:180])))
 page.on('console',lambda m: print(m.text[:150]) if m.type=='error' else None)
 page.set_default_timeout(10000)
 click=page.click
 def job(k):click(f'[data-job="{k}"]')
 def tab(k):click(f'[data-tab="{k}"]')
 def wait(x):
  for step in range(100):
   if page.evaluate(x):return
   page.wait_for_timeout(60)
  raise AssertionError(x)
 def txt(k):return page.inner_text(k)
 page.goto(url)
 if pw:
  page.wait_for_selector('#login:visible');assert not page.locator('#gb').count()
  page.fill('input[name=username]','House');page.fill('input[name=password]',pw);click('#login button')
  page.wait_for_selector('nav [data-nav=builder]');click('nav [data-nav=builder]')
 page.wait_for_selector('#bcad')
 cad=page.frame_locator('#bcad')
 cad.locator('[data-view=Front]').wait_for()
 page.wait_for_timeout(520)
 prefix='online' if pw else 'offline'
 def shot(key,w=1460,h=1024):
  page.set_viewport_size(dict(width=w,height=h));page.wait_for_timeout(200)
  page.screenshot(path=prefix+key+'.png')
  assert page.evaluate('document.body.scrollWidth<=innerWidth'),[key,w,page.evaluate('document.body.scrollWidth')]
 shot('main')
 assert txt('#btotal .amount')=='$4,397.68'
 job('set:host:pi');assert txt('#btotal .amount')=='$4,309.03'
 job('set:display:touch');assert txt('#btotal .amount')=='$4,849.30'
 job('set:host:pc');assert txt('#btotal .amount')=='$4,937.95'
 job('set:display:ir');job('set:shelf:level')
 page.wait_for_timeout(160)
 assert cad.locator('#shelf').input_value()=='level'
 page.select_option('#cadsel','E02')
 cad.locator('#title23').get_by_text('Interchangeable host').wait_for(state='attached')
 job('isolate');page.wait_for_timeout(120);assert 'Isolated' in cad.locator('#mode').inner_text()
 job('set:host:pi');page.wait_for_timeout(180);assert 'Isolated' not in cad.locator('#mode').inner_text()
 job('set:host:pc');job('match');assert page.locator('#blines tr').count()>=2
 click('#rowPC1 summary');click('#rowPC1 [data-job="part:E02"]')
 job('expand');page.keyboard.press('Escape')
 for diagram in ('layout','cuts','wiring'):
  if diagram!='layout':tab('study')
  page.locator(f'[data-job="sheet:{diagram}"]').filter(visible=True).first.click()
  wait("document.querySelector('#sheet24 img')?.naturalWidth>1200")
  click('#sheetZoom');click('#sheet24 button[autofocus]')
 print('PASS four configurations, CAD bridge, selection and three drawings')
 tab('parts');shot('parts')
 page.fill('#psearch','B0468');assert page.locator('#blines tr').count()==2
 page.fill('#rowCAM1 [data-kind=price]','44.99');assert txt('#lineCAM1')=='$44.99'
 job('undo:CAM1');job('clear');assert txt('#partTotal')=='$2,061.07'
 job('add');page.fill('[data-extra=extra0]','=item <img src=x>');page.fill('[data-line=extra0][data-kind=price]','22.25');page.fill('[data-line=extra0][data-kind=qty]','2')
 assert txt('#partTotal')=='$2,105.57'
 with page.expect_download() as down:job('csv')
 with open(down.value.path(),encoding='utf-8-sig') as fd: rows=list(csv.reader(fd))
 assert len(rows)==52 and rows[-8][7].startswith("'="), [len(rows), rows[-8][:9]]
 tab('cost');shot('cost')
 page.fill('[data-cost=laborHours]','0');page.fill('[data-cost=tax]','0');page.fill('[data-cost=reserve]','0');page.fill('[data-cost=freight]','0')
 assert txt('#total23')=='$2,105.57'
 page.fill('#bnotes','check clearance and <b>fit</b>')
 page.fill('#bname','Cabinet <i>demo</i>')
 if pw:
  page.route('**/accounts.php',lambda route:route.abort(),times=1)
  page.evaluate("document.dispatchEvent(new Event('visibilitychange'))")
  page.wait_for_selector('#retry:visible')
  assert not page.locator('#gb').count()
  click('#retry');page.wait_for_selector('#gb')
  assert 'unsaved changes' in txt('#bstatus') and txt('#btotal .amount')=='$2,105.57'
  tab('cost');print('PASS private draft recovery after transient network loss')
 job('save');wait("document.querySelector('#bstatus').innerText.includes('Saved revision 1')")
 page.fill('[data-cost=freight]','85');job('save')
 wait("document.querySelector('#bstatus').innerText.includes('Saved revision 2')")
 page.reload();page.wait_for_selector('#gb');tab('library')
 assert 'Cabinet <i>demo</i>' in txt('#bpage')
 assert not page.locator('#bpage b i').count()
 page.fill('#bpage input','1');click('[data-job^="load:"]')
 wait("document.querySelector('#bstatus').innerText.includes('Opened revision 1')")
 assert txt('#btotal .amount')=='$2,105.57'
 job('copy');wait("document.querySelector('#bstatus').innerText.includes('Saved revision 1')")
 tab('library');assert page.locator('.gbhistory').count()==2
 print('PASS cost overrides, custom items, CSV formula escaping, two revisions, restore and copy')
 job('new')
 for pane in ['design','parts','study','library','cost']:
  tab(pane)
  for width in [1024,820,390,320]:
   shot(pane+str(width),width,855)
 tab('design');page.set_viewport_size({'width':1400,'height':900})
 if pw:
  click('nav [data-nav=cabinet]');page.wait_for_selector('#scan')
  click('nav [data-nav=builder]');page.wait_for_selector('#gb')
  click('#logout');page.wait_for_selector('#login:visible')
  assert not page.locator('#gb').count()
 assert not errs,errs
 print('PASS 320–1460 width regression and session controls',prefix)
with sync_playwright() as p:
 b=p.chromium.launch(executable_path=os.getenv('CHROMIUM') or None,args=['--no-sandbox','--enable-unsafe-swiftshader','--disable-dev-shm-usage'])
 with test_site(root) as (url,pw,process):
  page=b.new_page()
  try: exercise(page,url+'admin.html',pw)
  except:
   print(page.locator('body').inner_text()[:600]);page.screenshot(path='bad.png');raise
  page.close()
 if len(sys.argv)>2:
  page=b.new_page();page.context.set_offline(True)
  exercise(page,Path(sys.argv[2]).resolve().as_uri())
 b.close()
