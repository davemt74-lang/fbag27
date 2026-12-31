"""Run with CHROMIUM=/path/to/chromium FBPHP=/path/to/php python tests/browser23.py <install-dir-or-zip> chromium."""
from pathlib import Path
base=Path(__file__).resolve().parent/'phone_viewport.py'
if not base.exists():base=Path(__file__).resolve().parent.parent/'base23'/'tests'/'phone_viewport.py'
s=base.read_text()
s=s.replace("    f.goto(link);", """    f.add_init_script('''window.pulses=[];Object.defineProperty(navigator,'vibrate',{configurable:true,value:n=>{pulses.push(n);return true}})''')
    f.goto(link);""")
s=s.replace("    f.tap('#myPlayer');f.tap('label[for=stats22]');assert not f.is_checked('#stats22')", """    f.tap('#myPlayer');f.tap('label[for=stats22]');assert not f.is_checked('#stats22')
    assert not f.is_checked('#pulse23')
    f.tap('label[for=pulse23]');assert f.is_checked('#pulse23')
    assert f.is_checked('#coach22') and not f.is_checked('#stats22')
    f.tap('label[for=stats22]');assert f.is_checked('#stats22')
    print('PASS settings independent and pulse off by default')""")
s=s.replace("        print('PASS Chromium native touch Grip held, moved and released exactly one bag')", """        print('PASS Chromium native touch Grip held, moved and released exactly one bag')
        f.wait_for_function('()=>pulses.length===1');assert f.evaluate('pulses')==[25]
        f.wait_for_selector('#grip:enabled')
        dispatch(cdp,'Start',(x,y));f.wait_for_timeout(350);dispatch(cdp,'End')
        host.wait_for_function('()=>running||game.zs.length===2')
        host.evaluate('()=>{for(let k=0;k<60&&running;k++)tick(.23);render()}')
        f.wait_for_function('()=>pulses.length===2');assert f.evaluate('pulses')==[25,25]
        f.tap('#myPlayer');f.tap('#last222 summary')
        assert f.locator('.recent23 tr').count()==3
        assert 'This turn' in f.inner_text('#lastStats222')
        assert f.eval_on_selector('#preferences22','el=>el.scrollWidth<=el.clientWidth+1')
        print('PASS two confirmed throws, two independent pulse requests, two history rows, no horizontal overflow')
        f.tap('#prefClose22')
        host.click('#learnLab20')
        host.wait_for_selector('#learn20Dialog[open]')
        host.evaluate('''()=>{
           const group={ready:true,data:[0,1,2].map(i=>({strokeMs:315+i*10,peakBack:.55+i*.03,timingMs:6+i*5}))};
           rhythm23.panel(group,true,()=>group)
        }''')
        host.click('#rhythmApply23')
        assert host.inner_text('#rhythmStatus23')=='In use'
        assert host.inner_text('#rhythmStroke23')=='325 ms'
        host.click('#rhythmClear23')
        assert host.evaluate('!rhythm23.current()')
        print('PASS synthetic matching set rendered, approved and cleared via controls')""")
exec(s)
