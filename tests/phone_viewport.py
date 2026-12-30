"""Fourbag R22.1 mobile controller regression. Pass an unpacked build or the install ZIP."""
from contextlib import contextmanager
from pathlib import Path
import os, shutil, socket, subprocess, sys, tempfile, time
from zipfile import ZipFile
from playwright.sync_api import sync_playwright

@contextmanager
def serve(src):
    with tempfile.TemporaryDirectory() as tmp:
        web=Path(tmp)/'public_html'
        if src.is_dir():
            web.mkdir()
            for name in ['phone.html','index.html','live.php','phone.php','accounts.php','mysql.php','bag-art.php']:
                shutil.copy2(src/name,web/name)
        else:
            with ZipFile(src) as z:z.extractall(web)
        with socket.socket() as sock:
            sock.bind(('127.0.0.1',0))
            port=sock.getsockname()[1]
        address='127.0.0.1:'+str(port)
        php=os.getenv('FBPHP') or 'php'
        env=dict(os.environ,FOURBAG_PRIVATE_DIR=tmp,FOURBAG_ACCOUNT_DIR=str(Path(tmp)/'.fourbag-private'))
        p=subprocess.Popen([php,'-S',address,'-t',str(web)],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
        try:
            for _ in range(100):
                try:
                    with socket.create_connection(('127.0.0.1',port),timeout=.2):break
                except OSError:time.sleep(.06)
            else:raise RuntimeError('Local PHP server failed to start')
            yield 'http://'+address+'/'
        finally:p.terminate();p.wait(timeout=10)

def scale(f):
    info=f.evaluate("""()=>({scale:visualViewport.scale, vw:visualViewport.width, width:innerWidth,
      x:window.scrollX,y:window.scrollY,ox:visualViewport.offsetLeft,oy:visualViewport.offsetTop})""")
    assert abs(info['scale']-1)<.005 and abs(info['vw']-info['width'])<1,info
    assert all(abs(info[k])<=1 for k in ('x','y','ox','oy')),info

def layout(f,w,h):
    f.set_viewport_size({'width':w,'height':h})
    f.wait_for_function("size=>innerWidth===size[0]&&innerHeight===size[1]",arg=[w,h])
    f.wait_for_timeout(160)
    scale(f)
    rect=f.evaluate("""()=>['main','#grip','#align211','#quickLine212','#myPlayer'].map(sel=>{
      const q=document.querySelector(sel).getBoundingClientRect();return [sel,q.left,q.top,q.right,q.bottom]
    })""")
    for name,l,t,r,b in rect:
        assert -1<=l<r<=w+1 and -1<=t<b<=h+1,(w,h,name,rect)
    assert rect[3][4]<=rect[1][2]+2 or rect[3][3]<=rect[1][1]+2 or rect[1][3]<=rect[3][1]+2,(w,h,rect)

def dispatch(cdp,kind,*points):
    cdp.send('Input.dispatchTouchEvent',{'type':'touch'+kind,'touchPoints':[dict(x=x,y=y,id=i+1) for i,(x,y) in enumerate(points)]})

def pinch(cdp,f):
    dispatch(cdp,'Start',(170,220),(220,220))
    for j in range(1,8):
        dispatch(cdp,'Move',(170-16*j,220),(220+16*j,220))
        f.wait_for_timeout(18)
    dispatch(cdp,'End');f.wait_for_timeout(220)

def pan_sheet(cdp,f):
    sel='#stanceDialog211'
    f.eval_on_selector(sel,'q=>q.scrollTop=0')
    dispatch(cdp,'Start',(310,297))
    for j in range(1,8):
        dispatch(cdp,'Move',(310,297-22*j))
        f.wait_for_timeout(30)
    dispatch(cdp,'End')
    f.wait_for_function("()=>document.getElementById('stanceDialog211').scrollTop>0",timeout=4000)
    scale(f)

def verify(fe,browser,host,url):
    f=browser.new_page(viewport={'width':390,'height':844},device_scale_factor=2,has_touch=True,is_mobile=True,reduced_motion='reduce')
    f.add_init_script('Object.defineProperty(window,"RTCPeerConnection",{value:undefined})')
    faults=[]
    f.on('pageerror',lambda e:faults.append(str(e)[:140]))
    f.set_default_timeout(30000)
    host.goto(url,timeout=120000)
    host.wait_for_function("()=>typeof accounts!=='undefined'&&accounts.ready")
    host.click('#labStart20');host.click('#startmatch')
    if not host.input_value('#pairLink'):host.click('#createPhones')
    host.wait_for_function("()=>!!$('pairLink').value")
    link=host.input_value('#pairLink')
    print('HOST waiting for',fe)
    # A fresh test server has no database. Supply the signed-out status only,
    # so the production phone renders its real login form before guest join.
    f.route('**/accounts.php',lambda route:route.fulfill(json={'ok':True,'csrf':'preview','setup':False,'registration':True,'user':None}) if route.request.post_data_json['op']=='status' else route.continue_())
    f.goto(link);f.wait_for_selector('#joinGuest')
    meta=f.locator('meta[name=viewport]').get_attribute('content')
    for s in ['width=device-width','initial-scale=1','minimum-scale=1','maximum-scale=1','user-scalable=no','viewport-fit=cover']:
        assert s in meta,meta
    f.tap('#joinUsername');f.fill('#joinUsername','Test');f.wait_for_timeout(160)
    scale(f)
    smallest=f.evaluate("""()=>{
      const div=document.createElement('div');div.className='joinStyle';
      div.innerHTML='<div class="kitFields"><select><option>Option</option></select></div>';
      document.getElementById('joinBody').appendChild(div);
      const size=Math.min(...[...document.querySelectorAll('#joinPanel input,#joinPanel select')].map(i=>parseFloat(getComputedStyle(i).fontSize)));
      div.remove();return size
    }""")
    assert smallest>=16,smallest
    f.tap('#joinGuest');f.wait_for_selector('#grip:enabled');scale(f)
    cdp=f.context.new_cdp_session(f) if fe=='chromium' else None
    print('PASS',fe,'form input, 16px kit select and guest pairing')
    if cdp:
        pinch(cdp,f);scale(f)
        print('PASS Chromium true two-contact spread held scale 1')
    report=f.evaluate("""()=>{
      const trigger=(name,n=1,ctrlKey=false)=>{
        const e=new Event(name,{cancelable:true,bubbles:true});
        Object.defineProperty(e,'touches',{value:Array(n)});
        Object.defineProperty(e,'ctrlKey',{value:ctrlKey});
        return !document.querySelector('main').dispatchEvent(e)
      };
      return Object.fromEntries([
       ...['gesturestart','gesturechange','gestureend','dblclick'].map(x=>[x,trigger(x)]),
       ['pinchStart',trigger('touchstart',2)],['pinchMove',trigger('touchmove',2)],
       ['trackpad',trigger('wheel',1,true)],['singleStart',!trigger('touchstart')],['singleMove',!trigger('touchmove')],
       ['normalWheel',!trigger('wheel')]])
    }""")
    assert all(report.values()),report
    print('PASS',fe,'gesture guards and ordinary finger input',len(report))
    for wh in [(320,568),(568,320),(844,390),(414,896),(390,844)]:
        layout(f,*wh)
    print('PASS',fe,'portrait and landscape scale and control bounds')
    f.tap('#align211')
    f.wait_for_selector('#stanceDialog211[open]')
    scale(f)
    box=f.locator('#moreStep211').bounding_box()
    for _ in range(2):f.touchscreen.tap(box['x']+15,box['y']+18)
    f.wait_for_timeout(240)
    assert f.input_value('#step211')=='6',f.input_value('#step211')
    scale(f)
    f.set_viewport_size({'width':568,'height':320})
    f.wait_for_timeout(200)
    assert f.eval_on_selector('#stanceDialog211','q=>q.scrollHeight>q.clientHeight'),fe
    if cdp:pan_sheet(cdp,f)
    f.tap('#applyLine211')
    host.wait_for_function('()=>line211.state().x===6')
    f.wait_for_selector('#grip:enabled');scale(f)
    layout(f,390,844)
    print('PASS',fe,'repeated Step accepted twice, scrollable alignment and Apply')
    f.tap('#myPlayer');f.tap('label[for=stats22]');assert not f.is_checked('#stats22')
    f.tap('#prefClose22');scale(f)
    if cdp:
        g=f.locator('#grip').bounding_box()
        x,y=g['x']+g['width']/2,g['y']+g['height']/2
        dispatch(cdp,'Start',(x,y))
        f.wait_for_function("()=>document.getElementById('grip').getAttribute('aria-pressed')==='true'")
        dispatch(cdp,'Move',(x+10,y-8));f.wait_for_timeout(340);dispatch(cdp,'End')
        host.wait_for_function('()=>running||game.zs.length===1')
        host.evaluate('()=>{for(let k=0;k<60&&running;k++)tick(.23);render()}')
        host.wait_for_function('()=>!running&&game.zs.length===1')
        f.wait_for_selector('#toast22:visible');scale(f)
        print('PASS Chromium native touch Grip held, moved and released exactly one bag')
    assert not faults,faults
    f.close()

if __name__=='__main__':
    with serve(Path(sys.argv[1]) if len(sys.argv)>1 else Path('.')) as url,sync_playwright() as t:
        chromium=os.getenv('CHROMIUM') or None
        b=t.chromium.launch(executable_path=chromium,args=['--no-sandbox','--disable-dev-shm-usage','--enable-unsafe-swiftshader'])
        try:
            for engine in sys.argv[2:] or ['chromium','webkit']:
                with b.new_context(viewport={'width':1240,'height':820},device_scale_factor=.5,reduced_motion='reduce') as context:
                    h=context.new_page();h.set_default_timeout(45000)
                    h.add_init_script('window.manual=true; Object.defineProperty(window,"RTCPeerConnection",{value:undefined})')
                    wk=t.webkit.launch() if engine=='webkit' else b
                    try:verify(engine,wk,h,url)
                    finally:
                        if wk!=b:wk.close()
        finally:b.close()
