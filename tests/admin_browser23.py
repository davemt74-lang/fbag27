from admin23 import test_site
from playwright.sync_api import sync_playwright
from pathlib import Path
import os,sys
with test_site(sys.argv[1]) as (url,pw,p),sync_playwright() as tool:
 b=tool.chromium.launch(executable_path=os.getenv('CHROMIUM') or None,args=['--no-sandbox','--disable-dev-shm-usage','--enable-unsafe-swiftshader'])
 try:
  h=b.new_page(viewport={'width':1440,'height':900})
  errors=[]
  h.on('pageerror',lambda e:(errors.append(e),print('ERR',str(e)[:200])))
  h.on('console',lambda e:print('console',e.text[:180]) if e.type=='error' else None)
  h.set_default_timeout(8500)
  click=h.click;wait=h.wait_for_function;ev=h.evaluate
  def wait(q):
   for i in range(160):
    if ev(q):return
    h.wait_for_timeout(60)
   raise AssertionError(q)
  h.goto(url+'admin.html');h.wait_for_selector('#login:visible')
  h.fill('input[name=username]','House');h.fill('input[name=password]',pw);click('#login button')
  h.wait_for_selector('.metrics')
  def check():
   for width,height in [(1440,900),(1024,720),(820,730),(390,844),(320,568)]:
    h.set_viewport_size({'width':width,'height':height})
    assert ev("document.documentElement.scrollWidth<=innerWidth"),[width,ev('document.documentElement.scrollWidth')]
    if width in (1440,390):h.screenshot(path=ev('state.section')+str(width)+'.png',full_page=True)
   h.set_viewport_size({'width':1440,'height':900})
  check();click('tr[data-row="0"]');assert 'Bags thrown' in h.inner_text('#field');click('#no');print('PASS home and game detail')
  click('nav [data-nav=accounts]');h.wait_for_selector('#search');check()
  click('[data-action=next]');wait("data?.page===1")
  h.fill('#search','Player11');wait('data?.count===1')
  click('tr[data-row="0"]');h.wait_for_selector('[data-action=grant]')
  click('[data-action=suspend]');click('#yes');wait('data.account?.suspended===true')
  click('[data-action=suspend]');click('#yes');wait('data.account?.suspended===false')
  click('[data-action=recovery]');click('#yes');h.wait_for_selector('code');click('#no');assert not h.locator('code').count()
  click('[data-action=grant]');h.fill('#credits','2');click('#yes');h.wait_for_selector('#notice.done');print('PASS account access',h.inner_text('#notice'))
  click('nav [data-nav=players]');wait("!data?.account&&data?.items?.length===12");check()
  h.fill('#search','smith');wait('data?.count===1');assert h.inner_text('.table td:first-child').startswith('<b>Smith</b>');assert not h.locator('.table td:first-child b').count()
  click('tr[data-row="0"]');wait('data?.player?.stats?.games===9');check()
  h.select_option('#filter','astro');wait('data?.count===3');print('PASS detail, XSS labels, mode search')
  click('nav [data-nav=cabinet]');h.wait_for_selector('#scan');check()
  import json
  report={'schema':'fourbag.unit/23','machine':'Raspberry Pi 5 Model B','measured':'2026-12-30T17:15:00+00:00','memoryGiB':7.8,'availableGiB':50.1,'cpuC':64.8,'piFlags':65537,'usbVideo':2,'displays':1,'browser':True}
  def load_report():
   h.set_input_files('#hostFile',dict(name='bench.json',mimeType='application/json',buffer=json.dumps(report).encode()))
  load_report();h.wait_for_selector('#clearHost:visible');assert '0x10001' in h.inner_text('#hostStatus');check()
  click('#clearHost');assert not h.is_visible('#hostResults')
  report['machine']='<b>untrusted</b>';load_report();wait("document.querySelector('#hostStatus').textContent.includes('not recognized')")
  assert not h.locator('#hostStatus b').count()
  print('PASS hardware report, clear, bad input')
  ev("""()=>{
   window.tracks=[];window.canvases=[];
   navigator.mediaDevices.getUserMedia=async opts=>{
     const i=opts.video?.deviceId?.exact==='B'?2:1;
     const c=document.createElement("canvas");c.width=320;c.height=200;canvases.push(c);
     const ctx=c.getContext('2d');setInterval(()=>{ctx.fillStyle='rgb('+Math.floor(Math.random()*256)+',40,60)';ctx.fillRect(0,0,320,200)},45);
     const stream=c.captureStream(22);tracks.push(stream.getVideoTracks()[0]);return stream
   };
   navigator.mediaDevices.enumerateDevices=async()=>['A','B'].map(id=>({kind:'videoinput',deviceId:id,label:'Device '+id}))
  }""")
  click('#scan');h.wait_for_selector('#runTest:enabled')
  h.select_option('#source1','A');assert h.is_disabled('#runTest')
  h.select_option('#source1','B');click('#runTest');wait("document.querySelector('#sensorNote').innerText.includes('delivered')")
  print('PASS dual simulated cameras',h.inner_text('#fps0'),h.inner_text('#fps1'))
  click('nav [data-nav=settings]');h.wait_for_selector('[data-action=registration]');assert ev("tracks.every(t=>t.readyState==='ended')")
  click('[data-action=registration]');click('#yes');wait('data?.registration===false')
  print('PASS stop streams, registration')
  h.set_default_timeout(45000);click('a[href*="account-tools"]');h.wait_for_selector('#deskAdmin23:visible')
  print('PASS existing admin tool link')
  assert not errors,errors
 except:
  print(h.locator('body').inner_text()[:950])
  h.screenshot(path='error.png')
  raise
 finally:b.close()
