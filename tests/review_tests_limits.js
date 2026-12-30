const fs=require('fs'),assert=require('node:assert/strict'),dir=process.argv[2]||'.'
const src=fs.readFileSync(dir+'/index.html','utf8'),ph=fs.readFileSync(dir+'/phone.html','utf8')
const slice=(s,a,b)=>{const i=s.indexOf(a),j=s.indexOf(b,i+a.length);assert(i>=0&&j>i,a);return s.slice(i,j)}
const P=(a,b)=>slice(ph,a,b),H=(a,b)=>slice(src,a,b);
const basics='const clamp=(v,a,b)=>Math.min(b,Math.max(v,a)),num=x=>Number.isFinite(x)?x:0,round=x=>Math.round(x*100)/100;'
const phoneMath=Function(P('const stanceMath211=', 'function panel211')+'return stanceMath211')()
const hostMath=Function(H('const stanceMath211=','const line211=')+'return stanceMath211')()
const board=Function('m','state','player','calibration',P(' const current=()=>state?.player===player&&!calibration()', ' const bar=$(\'quickLine212\')')+'return onBoard')
const releaseAt=Function('motionMode','sampleAge','lag','duration','epoch','sign','degree','nextSample','later','step','prior','attempt',basics+P('function noteLift22','async function release')+
 P('async function release','grip.onpointerdown')+`
const dispatch=10000,lift=dispatch-lag,start=lift-duration,t0=lag<175?lift:dispatch;
const perf={timeOrigin:performance.timeOrigin};
const h={id:1,start,nonce:"123",cal:0,moved:start,samples:[],headings18:[],screen22:degree,lock:{x:0,y:18},motionTrack:[],trace:[]},pressed=h;
const now=()=>dispatch,calibration=()=>0,state={nonce:h.nonce},valid=()=>true,sensorTime=t0-sampleAge,
  attitudeHistory17=[[sensorTime,{bank:4,pitch:2,yaw:1,rate:5}]],screenAngle211=()=>degree,
  lateralSign211=sign,centerBias211=null,handset211={onBoard:p=>p},sight=(x,y)=>({x,y}),
  attachTrace=()=>{},track=()=>{},plot=()=>{},show=()=>{},followMotion=()=>{},render=()=>{},schedule=()=>{},say=()=>{},
  confirmation22={start:()=>123,clear:()=>{}},call=async(op,d)=>({ok:true}),
  estimate=(h,t)=>result={aimData:{x:0,y:18,ms:t-start,mode:'motion'},a:h.liftAngles17},
  abortGrip=txt=>{if(txt)err=txt};
let result=null,err='',swingAbort=null,reviewUntil=0,posting=false,sent='',pollTimer,serial=0,following=null;
if(later)attitudeHistory17.push([t0+2,{bank:later,pitch:99,yaw:46,rate:1000}]);
return release(1,epoch?perf.timeOrigin+lift:lift).then(()=>({err,result}))
`)
const band=Function(basics+H('function releaseBand19(', 'function drawBand19(')+'return releaseBand19')()
const width=Function(basics+H(' function bandWidth19(', ' function measure(s)')+'return bandWidth19')()
const releaseGuide=Function(basics+P('function releaseBand19(', 'function drawBand19(')+'return releaseBand19')()
const testDirection=Function('zero','ori','sign','angle','motionMode',basics+
 P('function basis20','function plane20')+P('function screenAngle211','function releaseBand19')+
 P('function screenAxes(','function motion(e)')+
 P('function limitAim','function nearest')+P('function lateral211','// Calibration and gameplay')+`
 const lateralSign211=sign,screen={orientation:{angle,type:angle%180?'landscape-primary':'portrait-primary'}},window={orientation:angle},
 angularAt=1000,angular=0,frozen202=false,gripHealth16={result:()=>({})}, nearest=p=>2,
 sight=(x,y)=>limitAim(x,y),strokeReading=()=>({bank:0,front:2,yaw:10,stroke:{speed:1},loft:39,spin:0});
 const h={base:{bank:0,pitch:0,yaw:0},lock:{x:0,y:13.25},x:5,y:3,sx:0,sy:0,rangeX:10,rangeY:10,start:0,moves:[{x:0,y:0,t:900}]};
 return estimate(h,1000).aimData
`)
let total=0,axis=0,windows=0,count=0;
for(const hand of ['left','right'])for(const x of [-18,-6,0,6,18])for(const feet of [8,10,15,20,25])for(const turn of [-10.5,-8,-4,0,4,8,10.5])for(const angle of [46,60,72]){
 const stance={x,turn},onBoard=board(phoneMath,{player:1,feet,angle,line211:stance},1,()=>false)
 const face=hostMath.face(stance,feet,angle)
 assert.equal(face,phoneMath.face(stance,feet,angle))
 assert(Math.abs(hostMath.aim({x,turn:face},feet,angle,0,18))<.04)
 let prev=-Infinity
 for(const a of [-8,0,8]){
   const d=hostMath.aim(stance,feet,angle,a,18),p=onBoard({x:a,y:18})
   assert(Math.abs(d-p.x)<1e-9);assert.equal(p.y,18);assert(d>prev);prev=d;total++
 }
 for(const orientation of [0,90,180,270])for(const mode of [true,false]){
   const zero={a:0,b:0,g:0,t:0},ori={a:-3,b:0,g:0,t:1000}
   const r=testDirection(zero,ori,1,orientation,mode),l=testDirection(zero,ori,-1,orientation,mode)
   assert(Math.abs(r.x)>0)
   if(mode){assert.equal(r.y,13.25);assert.equal(l.y,13.25);assert.equal(r.x,-l.x);assert(r.x>0)}
   else assert.deepEqual(r,l)
   assert(Math.abs(onBoard(r).x-hostMath.aim(stance,feet,angle,r.x,r.y))<1e-9)
   axis++
 }
}
console.log('PASS phone/court scope projections',total,'direction and reversal samples',axis)
for(const strokeMs of [20,180,340,430,610,1200]){
 const w=width({strokeMs});assert.equal(w,Math.min(48,Math.max(22,Math.round(.095*strokeMs))))
 for(const ms of [-w-1,-w,0,w,w+1]){
   const args=[{velocity:1,brake:.05,travel:.6},{speed:2},ms,w];
   assert.deepEqual(band(...args),releaseGuide(...args))
   assert.equal(band(...args).state,ms< -w?'drive':ms>w?'late':'open')
   windows++
 }
}
console.log('PASS release windows',windows)
;(async()=>{
for(const age of [599,600,601])for(const lag of [0,174,175])for(const hold of [149,150,600])for(const epoch of [false,true]){
 const r=await releaseAt(true,age,lag,hold,epoch,1,0,0,999)
 if(hold+(lag>=175?lag:0)<150){assert.match(r.err,/longer/)}
 else if(age===601)assert.match(r.err,/No swing/)
 else {
  assert(r.result,JSON.stringify({age,lag,hold,epoch,r}))
  assert.equal(r.result.observation22[7],lag>=175?-1:lag)
  assert.equal(r.result.observation22[8],age)
  assert.equal(r.result.a.bank,4)
  assert.equal(r.result.a.rate,0)
  assert.equal(r.result.aimData.ms,hold+(lag>=175?lag:0))
 }
 count++
}
console.log('PASS hold, lift, dispatch and sample boundary tests',count)
})().catch(e=>{console.error(e);process.exit(1)})
