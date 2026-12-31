/* Run with node tests/cal222.js <install directory>. No browser or packages required. */
'use strict';
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const read=file=>fs.readFileSync(path.join(process.argv[2]||'.',file),'utf8');
const p=read('phone.html');
function section(a,b){
 const i=p.indexOf(a),j=p.indexOf(b,i+a.length);assert.ok(i>0&&j>i,a+' source missing');
 return p.slice(i,j)
}
const math=section('function visualScope222(','const visualRange222=');
const {visualSweep222:make,rangeSummary222:summary,visualBend222:bend,visualScope222:key}=Function(
 math+';return {visualSweep222,rangeSummary222,visualBend222,visualScope222}')();
assert.equal(summary([]),null);
assert.equal(summary([17,9,25]),null);
assert.equal(summary([30,31,Infinity]),null);
assert.equal(summary([30,35,90]).consistent,false);
assert.deepEqual(summary([37,35,36]),{median:36,spread:2,consistent:true});
for(const hz of [15,24,30,60,90,120])for(const peak of [20,23,32,43,54,63,87,98,115,139]){
 const s=make(),good=[];
 for(let i=0;i<3*3*hz;i++){
   const t=(i%(3*hz))/hz,v=t<.7||t>2?0:-peak*Math.sin((t-.7)*Math.PI/1.3);
   const r=s.feed(1000*i/hz,v);if(r?.angle)good.push(r.angle)
 }
 assert.equal(good.length,3);assert.ok(Math.abs(summary(good).median-peak)<=1)
}
for(const glitch of ['stale','short','absent','spike','gap','reverse','rushed']){
 const s=make();let shots=0;
 for(let i=0;i<90;i++){
   let t=i*30,y=(i<20||i>60)?0:-30*Math.sin(Math.PI*(i-20)/40);
   if(glitch==='stale')t=0;
   if(glitch==='short')y*=.4;
   if(glitch==='absent'&&i===35)y=null;
   if(glitch==='spike'&&i===35)y=22;
   if(glitch==='gap'&&i>35)t+=300;
   if(glitch==='reverse')y=-y;
   if(glitch==='rushed'){y=0;if(i>=20&&i<=28)y=-30*Math.sin(Math.PI*(i-20)/8)}
   if(s.feed(t,y)?.angle)shots++
 }
 assert.equal(shots,0,glitch)
}
const keys=[];
for(const user of ['saved.1','saved.2','guest.0','guest.1'])for(const hand of ['L','R'])for(const hold of [1,2])keys.push(key(user,hand,hold));
assert.equal(new Set(keys).size,16);
for(let x=-150;x<=160;x++)for(let median=16;median<=155;median++){
 const a=bend(x,0,median);
 assert.ok(Math.abs(a-x)<=8.00001);
 if(x>=0)assert.equal(a,x);
 if(x<159)assert.ok(a<bend(x+1,0,median));
}
console.log('PASS 180 sweeps, rejected bad readings, bounded visual mapping, separate player/hand/hold keys');

// Drive the actual phone range panel. Stop at the sensor boundary, use a fake
// timer and persistent storage, and preserve the neutral/Ready and trim fields.
function controller(owner,disk=new Map()){
 const nodes=new Map();
 let left=true,clock=0,angle=-90,timer=null;
 const node=()=>({hidden:true,dataset:{},classList:{contains:()=>left,toggle(){}},focus(){},setAttribute(){},open:true});
 const $=name=>{if(!nodes.has(name))nodes.set(name,node());return nodes.get(name)};
 $('rangeBegin222').hidden=false;$('samples222').children=[node(),node(),node()];
 const initial={basis20:[0,0,0,0,0,0,0,-1,0],anchor20:1,tilt20:-Math.PI/2,ready221:78,trim20:{x:2.5,y:4.5}};
 const setup=section('function basis20(','function relative20(')+
   section('function visualScope222(','const anchorGuide20=')+
   section('function displayArc221(','function sendSwing(');
 const script=`
  const poseDemo221={stop(){}},anchorGuide20={resetDisplay(){}},document={hidden:false};
  const text=(id,msg)=>$(id).textContent=msg,show=(id,status)=>$(id).hidden=!status;
  const state={lab222:true,ready:true,player:0},player=0,online=true,motionMode=true;
  const calibration=()=>false,closed=false,frozen202=false,num=x=>x||0,clamp=(x,a,b)=>Math.max(a,Math.min(b,x)),round=x=>Math.round(x*100)/100;
  const pocket={prefKey22:owner},delta=(a,b)=>((a-b+540)%360)-180;
  let ori={t:0,b:-90,g:0,a:0},lastPoll=0,hostSeen=0;
  const localStorage={getItem:k=>disk.get(k),setItem:(k,v)=>disk.set(k,v),removeItem:k=>disk.delete(k)};
  ${setup}
  visualRange222.sync();
  return {scope:visualRange222,state,zero,ori,setTime(t){lastPoll=hostSeen=t},arc:raw=>displayArc221({},now(),raw)}
 `;
 const c=Function('$','owner','disk','zero','now','setInterval','clearInterval',script)($,owner,disk,initial,()=>clock,fn=>timer=fn,()=>{timer=null});
 const click=id=>{const el=$(id+'222');assert.equal(el.hidden,false,id+' is hidden');el.onclick()};
 const frame=(v)=>{clock+=32;c.setTime(clock);c.ori.b=v;c.ori.t=clock;timer?.()};
 function sweeps(amplitudes){
   click('rangeBegin');
   for(const a of amplitudes){
     for(let i=0;i<20;i++)frame(-90);
     for(let i=0;i<=36;i++)frame(-90-a*Math.sin(i*Math.PI/36))
   }
 }
 return {...c,$,click,frame,sweeps,hand(v){left=v;c.scope.sync()}}
}
for(const owner of ['guest.0','saved.1']){
 const disk=new Map(),a=controller(owner,disk),before=JSON.stringify(a.zero);
 a.click('openRange');a.sweeps([32,56,38]);assert.ok(a.$('applyRange222').hidden);
 a.sweeps([34,36,35]);assert.equal(disk.size,0);
 a.click('applyRange');assert.equal(disk.size,owner==='saved.1'?1:0);
 assert.ok(a.scope.map(-35,a.zero)<-35);
 a.frame(-12);assert.equal(a.arc(true),78);assert.equal(a.arc(false),90);
 a.frame(-125);assert.equal(a.arc(true),-35);assert.ok(a.arc(false)<-35);
 a.frame(-90);assert.equal(a.arc(false),0);
 assert.equal(JSON.stringify(a.zero),before);
 a.click('rangeClear');assert.equal(disk.size,0);assert.equal(a.scope.map(-35,a.zero),-35);
 a.click('rangeUndo');assert.ok(a.scope.map(-35,a.zero)<-35);
 a.hand(false);assert.equal(a.scope.map(-35,a.zero),-35);a.hand(true);
 a.zero.anchor20=2;a.scope.sync();assert.equal(a.scope.map(-35,a.zero),-35);
 a.zero.anchor20=1;a.scope.sync();assert.ok(a.scope.map(-35,a.zero)<-35);
 a.scope.handoff();a.scope.sync();
 assert.equal(a.scope.map(-35,a.zero)<-35,owner==='saved.1');
 const next=controller(owner,disk);assert.equal(next.scope.map(-35,next.zero)<-35,owner==='saved.1');
 const other=controller('saved.2',disk);assert.equal(other.scope.map(-35,other.zero),-35);
 next.state.lab222=false;next.scope.refresh();assert.ok(next.$('openRange222').hidden)
}
assert.ok(!/\b(?:post|fetch|call|sendSwing|center|release|estimate|submitSample)\(/.test(section('function visualScope222(','const anchorGuide20=')));
assert.ok(read('phone.php').includes('$s->lab222!==true'));
assert.ok(read('index.html').includes("game.type==='practice'&&!game.rehearsal?{lab222:true}"));
console.log('PASS review, retry, consent, undo, clear, player and hand isolation, guests, unchanged neutral, trim and raw angles');

// Exercise the actual resume routine with controlled permissions, stream ages,
// ownership and orientation. A lost reference cannot silently become a pose.
async function resumeCheck(mode){
 const resume=section('async function resumeMotion202(){','function turnOffSensors(){');
 const snapshot={anchor20:1,basis20:[0,0,0,0,0,0,0,-1,0],ready221:78,trim20:{x:2,y:3}};
 const body=`
 let resume202={streams:[['devicemotion',true,()=>{}]],zero:snapshot,centerBias211:{x:2},owner222:'A:L',setting:mode==='setting',screen:0};
 let asking=false,motionMode=false,closed=false,sensorAttempt=0,sensorTime=990,zero=null,centerBias211=null;
 const document={hidden:false},pocket={active:false},requiredMode=()=>'',permission=()=>{},render=()=>{},addEventListener=()=>{};
 let permission202,guide=false,forgot=false,reason='',synced=false;
 const ori=mode==='lost'?null:{t:mode==='stale'?1:996,b:-90,g:0},now=()=>1000;
 const screenAngle211=()=>mode==='rotated'?90:0;
 const visualRange222={identity:()=>mode==='hand'?'A:R':mode==='owner'?'B:L':'A:L',sync(){synced=true}};
 const anchorGuide20={show(){guide=true},forget(){forgot=true}};
 const text=(id,msg)=>reason=msg,turnOffSensors=()=>{throw Error('unexpected resume failure')};
 const center=()=>{zero=ori},say=()=>{},reveal=()=>{},setTimeout=f=>f();
 ${resume}
 return resumeMotion202().then(()=>({restored:zero===snapshot,guide,forgot,reason,synced,bias:centerBias211?.x}));
 `;
 const result=await Function('snapshot','mode',body)(snapshot,mode);
 const good=mode==='valid'||mode==='setting';
 assert.equal(result.restored,good);
 assert.equal(result.guide,mode!=='valid');
 assert.equal(result.forgot,!good);
 assert.equal(result.synced,true);
 assert.equal(result.bias,good?2:undefined);
 if(!good)assert.match(result.reason,/fresh starting pose/)
}
Promise.all(['valid','setting','stale','lost','rotated','hand','owner'].map(resumeCheck))
 .then(()=>console.log('PASS resume, interrupted capture, lost reference, stale stream, phone rotation, switching hands and player handoff'))
 .catch(error=>{console.error(error);process.exitCode=1});
