// Usage: node tests/gameplay23.js . <folder containing the R22.2 index.html>
// Extract production blocks from the candidate, including both controllers.
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const [dir,old]=process.argv.slice(2);
const read=(root,p)=>fs.readFileSync(path.join(root,p),'utf8');
const court=read(dir,'index.html'),prior=read(old,'index.html');
const embedded=s=>Buffer.from(s.match(/const data=atob\('([^']+)'\)/)[1],'base64').toString();
function block(s,a,b){
 const i=s.indexOf(a),j=s.indexOf(b,i+a.length);
 assert(i>=0&&j>i,a+' until '+b);return s.slice(i,j)
}
for(const [a,b] of [
 ['function launch(from,b,loft,dx,power){','function aimPoint(g,a){'],
 [' function solve(s,figure=player){','function statsReading222('],
 [' function take(shot,trace,age18=0,source=null){',' function launchPose(s,t,trace){'],
 [' function releaseShot(s,nonce,local=false,age18=0,attempt22',' async function post(data){'],
 [' function carry211(power){','const throwLab20=(()=>{']
])assert.equal(block(court,a,b),block(prior,a,b),a);
console.log('PASS unchanged power curves, body sampling, release, throw lead, launch, contacts and flight');
class Element{
 constructor(){this.nodes=[];this.hidden=false}
 append(e){this.nodes.push(e)}
}
const ui={},$=k=>ui[k]??=new Element(),game={people:[{hand:'right'},{hand:'right'}],i:0};
const rhythm=Function('game','$',block(court,'const rhythm23=','const motionView222=')+'return rhythm23')(game,$);
const group={ready:true,data:[0,1,2].map(i=>({strokeMs:[285,305,323][i],peakBack:[.44,.56,.49][i],timingMs:[-10,4,0][i]}))};
assert(!rhythm.sample({...group,ready:false}));
assert(!rhythm.sample({...group,data:group.data.slice(0,2)}));
assert(!rhythm.sample({...group,data:[...group.data.slice(0,2),{...group.data[0],strokeMs:NaN}]}));
const unchanged=JSON.stringify(group),before=JSON.stringify(game);
rhythm.panel(group,true,()=>group);
assert(!$('rhythm23').hidden&&!rhythm.current());
const stale=$('rhythmApply23').onclick;game.i=1;stale();assert(!rhythm.current());
game.i=0;stale();
const v=rhythm.current();
assert.equal(v.stroke,305);assert.equal(v.range,49);assert.equal(v.offset,0);assert.equal(v.spread,38);
assert(Object.isFrozen(v));assert.equal(unchanged,JSON.stringify(group));assert.equal(before,JSON.stringify(game));
const m={};rhythm.capture(m);assert.equal(JSON.stringify(m),'{}');assert.equal(rhythm.clip(m),v);
game.i=1;assert(!rhythm.current());game.i=0;game.people[0].hand='left';assert(!rhythm.current());
game.people[0].hand='right';$('rhythmClear23').onclick();assert(!rhythm.current());assert.equal(rhythm.clip(m),v);
console.log('PASS median movement signature, missing-data rejection, explicit approval, stale action, seat and hand separation, clear, private replay retention');
const limit=(n,lo,hi)=>Math.max(lo,Math.min(hi,n)),easePhase=q=>{const t=limit(q,0,1);return t*t*(3-2*t)};
const bounded17=(v,a,b,def=0)=>Number.isFinite(v)?limit(v,a,b):def;
const {body23,follow23}=Function('easePhase','bounded17','limit',block(court,'  function body23(','  let floor222=null;')+'return {body23,follow23}')(easePhase,bounded17,limit);
const blank=()=>Array(19).fill(0);
for(const hz of [30,60,120]){
 let state,a;const settings={signature:v};
 for(let i=0;i<hz;i++){
   a=blank();state=body23(a,settings,i?1:0,0,state,1/hz,0);
   if(i===1)assert(state.hip>state.chest&&state.chest>state.free);
   assert(a.slice(8,15).every(x=>x===0));
 }
 assert(a[3]>0&&a[5]<0&&a[15]>0);const still=a.slice();
 for(let i=0;i<hz;i++){a=blank();state=body23(a,settings,1,0,state,1/hz,0)}
 assert(a.every((x,i)=>Math.abs(x-still[i])<.0001));
 a=blank();body23(a,settings,.8,0,state,1/hz,1);
 assert.deepEqual(a,blank());
 for(const [t,drive,vel] of [[0,1,3],[.25,0,3],[.25,1,0],[1.45,1,3]]){
   a=blank();follow23(a,t,{},drive,vel,v);assert.deepEqual(a,blank())
 }
 const beforeFollow=blank(),afterFollow=blank();
 follow23(beforeFollow,.12,{},1,3,v);follow23(afterFollow,.12,{},1,3,null);
 assert.notDeepEqual(beforeFollow,afterFollow);assert(beforeFollow[5]>0&&beforeFollow[15]<0);
}
console.log('PASS 30, 60 and 120 Hz weight transfer, stable hold, camera authority, learned follow-through, neutral drop, no launch offset');
const clamp=limit;game.zs=[];game.log=[];game.type='practice';
const track=Function('game','player','clamp','performance','$',block(court,'const motionView222=','const phoneSwing=')+'return motionView222')(game,null,clamp,{now:()=>0},$);
let sampleTime=0;
function preview(deg,d,v,a,age=0) {
 sampleTime+=20;
 const p={arc221:deg,flow19:{velocity:0,brake:0},view222:[10*deg,d,200,5,v,a],practice:true,power:0,stamp:sampleTime};
 track.receive(p,age,sampleTime);
 return track.frame(.02,age,true,1)
}
for(let j=1;j<=20;j++)preview(90,-45*j,-30,-250);
let posture;
for(let j=0;j<160;j++)posture=preview(90,-900,0,0);
assert(posture.pull>.95);assert.equal(track.phase,7);
for(let deg=89;deg>=35;deg--)posture=preview(deg,-900,0,0);
assert(posture.pull<.005);assert.equal(game.zs.length,0);
console.log('PASS sustained level carry, 3.2 s hold, 1 degree per sample return, no release');
const {compare,phone}=Function(block(court,'const TARGETS=[','function geometryFor(angle)')+block(court,'const shotEvidence22=(()=>{','function feedback22(id)')+'return shotEvidence22;')();
const row=(zone,t,x=0)=>({player:0,hand:'right',mode22:'practice',feet:15,angle:60,zone,firstZone21:zone,quality22:{hz:55,gap:28},v:250,strength:88,omega:0,loft:39,
 summary17:{band:{state:'open'},brake:.1,thumbLag:15},target22:{zone:2,source:'inferred'},review22:{group:'same'},
 impact22:{first:{surfaces:zone<0?['floor']:['shelf'],z:22},surfaces:zone<0?['floor']:['shelf'],changes:[]},
 a:{x,mode:'motion'},insight:{timing:t,style:'Realistic',stroke:365}});
const hits=[row(2,-3),row(2,5),row(2,2)],misses=[row(-1,42),row(-1,40),row(-1,43)],all=[...hits,...misses],last=misses.at(-1);
const tip=compare(last,all).cue;
assert.match(tip,/3 misses/);assert.match(tip,/sooner/);assert.equal(phone(last,all).cue,tip);
for(const event of [row(-1,-40),row(-1,5),{...misses[0],hand:'left'},{...misses[0],player:2},{...misses[0],quality22:null}]){
 const trial=compare(last,[...hits,event,...misses.slice(1)]);assert(!trial.cue.includes('Same pattern'))
}
for(const [delta,dir] of [[-3,'right'],[2,'left']]){
 const rows=[...hits,...[1,2,3].map(()=>row(-1,6,delta))];
 assert(compare(rows.at(-1),rows).cue.includes('slightly '+dir))
}
console.log('PASS repeat patterns, conflicting/weak evidence exclusion, aim direction and private court/phone cue parity');
for(const src of [read(dir,'phone.html'),embedded(court)]){
 for(const [a,b] of [['function strokeReading(','function submitSample('],['async function release(','grip.onpointerdown']]){
   assert.equal(block(src,a,b),block(embedded(prior),a,b))
 }
 const calls=[],timers=[],browser={vibrate:ms=>calls.push(ms)},doc={hidden:false,createElement:()=>new Element(),addEventListener(){}};
 const status={stats:true};
 const pulse=Function('document','navigator','$','setTimeout','clearTimeout','addEventListener','postShot22','pressed','closed','online',
   block(src,'const pulse23=','const preferences22=')+'return pulse23')(doc,browser,$,(f,t)=>timers.push([f,t]),()=>{},()=>{},{prefs:()=>status,signed:n=>String(n)},false,false,true);
 const receipt=(i,p='settled')=>({id:'attempt'+i,player:0,bag:i,phase:p,launch222:{energy:74,timing:4,wristRate:15}});
 const notify=(r,k='a')=>pulse.confirm(r,0,k);
 notify(receipt(1));assert.equal(calls.length,0);
 pulse.set('a',true);notify(receipt(1));notify(receipt(2,'accepted'));notify({...receipt(2),player:1});
 assert.equal(calls.length,0);notify(receipt(2));notify(receipt(2));assert.deepEqual(calls,[25]);
 assert(!$('edge23').hidden);assert.equal(timers.at(-1)[1],530);
 const output=new Element();pulse.history(output,receipt(2),'a',false);assert.equal(output.nodes[0].nodes.length,4);
 status.stats=false;const empty=new Element();pulse.history(empty,receipt(2),'a',false);assert.equal(empty.nodes.length,0);
 timers.at(-1)[0]();assert($('edge23').hidden);doc.hidden=true;notify(receipt(3));assert.equal(calls.length,1);
 doc.hidden=false;notify(receipt(4),'b');assert.equal(calls.length,1);
 delete browser.vibrate;pulse.set('b',true);notify(receipt(1),'b');assert(!$('edge23').hidden);pulse.clear();assert($('edge23').hidden);
}
console.log('PASS both controllers, unchanged throw math, pulse opt-in, exactly once, stale/hidden suppression, turn history and visual fallback');
