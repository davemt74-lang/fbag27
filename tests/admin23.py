"""Run python3 tests/admin23.py . with PHP in PATH or set FBPHP."""
import json,hashlib,sys,tempfile,subprocess,urllib.request,urllib.error,http.cookiejar,os,time,socket,secrets
from contextlib import contextmanager
from pathlib import Path

@contextmanager
def test_site(root):
 root=Path(root).resolve()
 with tempfile.TemporaryDirectory() as td:
  private=Path(td)/'accounts'
  private.mkdir(mode=0o700)
  php=os.getenv('FBPHP','php')
  password=secrets.token_hex(10)
  hashed=subprocess.check_output([php,'-r','echo password_hash($argv[1],PASSWORD_DEFAULT);',password],text=True)
  now=int(time.time());db={'users':{},'registration':True,'site':hashlib.sha256(str(root).encode()).hexdigest()}
  for i in range(15):
   uid='%032x'%(i+1000);pid='%032x'%(i+3000)
   u={'id':uid,'username':'House' if not i else 'Player'+str(i),'admin':not i,'suspended':i==14,'epoch':1,'created':now-43200*i,'lastLogin':now-887*i,'password':hashed}
   db['users'][uid]=u
   if not i:continue
   history=[dict(at=now-3600*(i+j),mode=['ten','astro','high'][j%3],score=i+j,outcome='win' if j%3==0 else 'loss',bags=20,hits=11,bonus=3,spares=1,strikes=1,match='%032x'%(4000+i+j),id=pid,place='private_place') for j in range(9)]
   player=dict(id=pid,name=('<b>Smith</b>' if i==1 else 'Player '+str(i)),hand='left' if i%2 else 'right',archived=i==14,body={'height':64},cal={'secret':'hidden_calibration'},stats=dict(games=9,wins=3,bags=180,hits=99,bonus=27),history=history,recorded={h['match']:True for h in history})
   (private/('players-'+uid+'.json')).write_text(json.dumps({pid:player}))
  (private/'accounts.json').write_text(json.dumps(db))
  with socket.socket() as s:
   s.bind(('127.0.0.1',0));port=s.getsockname()[1]
  host=f'127.0.0.1:{port}';url='http://'+host+'/'
  with open(Path(td)/'log','w+') as log:
   proc=subprocess.Popen([php,'-S',host,'-t',str(root)],env=dict(os.environ,FOURBAG_ACCOUNT_DIR=str(private)),stdout=log,stderr=log)
   try:
    for _ in range(80):
     if proc.poll() is not None:raise RuntimeError('Test server startup failed')
     try:
      with socket.create_connection(('127.0.0.1',port),timeout=.1):break
     except OSError:time.sleep(.05)
    yield url,password,private
   except Exception:
    log.seek(0);print(log.read()[-900:]);raise
   finally:
    proc.terminate();proc.wait(timeout=5)

def run(root):
 with test_site(root) as (url,password,private):
  csrf=''
  client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
  def req(op,*,status=200,bad=False,**data):
   nonlocal csrf
   p=urllib.request.Request(url+'accounts.php',headers={'Origin':url[:-1],'Content-Type':'application/json','X-Fourbag-CSRF':'wrong' if bad else csrf},data=json.dumps(dict(op=op,**data)).encode())
   try:r=client.open(p,timeout=8)
   except urllib.error.HTTPError as e:r=e
   with r:b=r.read().decode();j=json.loads(b)
   assert r.code==status,(status,r.code,b[:120])
   assert 'no-store' in r.headers['Cache-Control']
   assert not any(k in b for k in ('hidden_calibration','private_place','"password"','"recovery"','"body"','"recorded"','"match"','"epoch"','"cal"'))
   csrf=j.get('csrf',csrf);return j
  def desk(section='home',**kw):
   return req('adminDesk23',**dict(dict(section=section,page=0,query='',filter='',account='',player=''),**kw))
  req('status');desk(status=401);req('login',username='Player1',password=password);desk(status=403);req('logout')
  req('login',username='House',password=password);desk(bad=True,status=403)
  d=desk()
  assert d['totals']==dict(accounts=15,suspended=1,players=13,archived=1,results=126,bags=2520,hits=1386)
  assert d['engine']=='Files' and len(d['items'])==7 and d['items'][0]['name']=='<b>Smith</b>'
  assert len(desk('accounts',page=1)['items'])==3
  assert desk('accounts',filter='suspended')['count']==1
  assert desk('players',filter='archived')['count']==1
  q=desk('players',query='sMitH');assert q['count']==1
  p=q['items'][0];assert p['hand']=='left'
  assert desk('players',account=p['account'])['count']==1
  assert desk('results',account=p['account'],player=p['id'],filter='astro')['count']==3
  assert desk('results',filter='high')['count']==42
  desk('results',player=p['id'],account='%032x'%1000,status=404)
  desk('results',query=[],status=400);desk('results',page=-1,status=400);desk('accounts',filter='ten',status=400)
  req('registration',enabled=False);assert desk()['registration']==False
  req('suspend',id=p['account'],suspended=True);assert desk('accounts',filter='suspended')['count']==2
  req('suspend',id=p['account'],suspended=False);assert desk('accounts',filter='suspended')['count']==1
  req('suspend',id='%032x'%1000,suspended=True,status=403)
  grant=dict(id=p['account'],count=3,requestId=secrets.token_hex(16))
  assert req('bagGrant',**grant)['remaining']==req('bagGrant',**grant)['remaining']==6
  assert len(req('resetPassword',id=p['account'])['code'])==24
  desk();req('logout');desk(status=401)
  print('PASS administrator gate, CSRF, bounded paging, totals, filters, player lookup, minimal returned fields, access changes, recovery and idempotent design grant')
if __name__=='__main__':run(sys.argv[1] if len(sys.argv)>1 else '.')
