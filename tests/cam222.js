// Run with node tests/cam222.js /path/to/install. All coordinates are synthetic.
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const src=fs.readFileSync(path.join(process.argv[2]||'.','index.html'),'utf8');
function part(a,b) {
  const i=src.indexOf(a),j=src.indexOf(b,i+1);assert(i>=0&&j>i,a);return src.slice(i,j)
}
const THREE={};
Function('exports','module','!'+part('function(t,e){"object"==typeof exports','const RoundedBoxGeometry='))(THREE,{});
const sources=part('// Distances in inches, time','const T=THREE,$=')+
  part('function zonePosition(s,i){','// A fixed board camera')+
  part('const courtPath22=(()=>{','const easeCamera=t=>')+
  part('function illustrateLanding(i,from,path22=', 'function stepIllustration(dt){')+
  part(' const realFeed222=(()=>{',' let visionAt22=0;');
function run() {
 const vec=(...xyz)=>new THREE.Vector3(...xyz),distance=180,release=vec(10.64,38.9,5.2);
 const easeCamera=t=>{t=clamp(t,0,1);return t*t*(3-2*t)};
 const game={zs:[]},geo=geometryFor(60),motionPreference={matches:false};
 const el={classList:{add(){}}},$=()=>el,noop=()=>{},followStart=noop,followPose=noop,followBack=()=>false;
 let estimated=null,chase=null,physicalStart=null,dirty=false,reveals=0;
 const stopVisual=()=>{estimated=null},refresh=()=>{reveals++};
 const trail={add:noop,land:noop,begin:noop,clear:noop};
 const project=(x,y,t)=>({x:(320+14*x)/640,y:(370-14*y)/440,t});
 const pins=TARGETS.map(q=>project(q[1],q[2]));
 const origin=vec(10.64,38.72,185.2);
 function sample(mark,idx=0) {
   const height=TARGETS[2][2],hit=idx*9000+3000;
   const points=[-210,-168,-126,-84,-42,0].map((t,k)=>
      project(t*(-mark-origin.x)/950+Math.sin(2*k+idx)*.016,height-.052*t,hit+t));
   return {id:idx,zone:2,stable:true,reliable:true,moved:true,seen22:hit+620,dwellMs:500,
     ...project(.46,height-.15,hit+120),trail:points}
 }
 function prime(t,o=null) {
   game.zs=[];courtPath22.clear();
   courtPath22.prepare(0,{...t,stable:false,seen22:t.seen22-110,dwellMs:390},o);
   assert(!courtPath22.point(0));assert.deepEqual(game.zs,[]);
   game.zs=[2]
 }
 let trials=0,correct=0,high=0,contactError=[],stanceError=[];
 for(const mark of [-12,0,12])for(let i=0;i<10;i++)for(const dual of [false,true]){
   const t=sample(mark,i),o=dual?origin:null;
   const exact=mark+Math.sin(i)*.5;
   const x=.5-exact*.2/16;
   const landmarks={11:{x:x+.1,y:.3,visibility:1},12:{x:x-.1,y:.3,visibility:1},
     23:{x:x+.08,y:.5,visibility:1},24:{x:x-.08,y:.5,visibility:1}};
   const side=courtPath22.side(landmarks);
   assert(Number.isFinite(side)&&Math.abs(side-exact)<1e-6);
   const occluded={...landmarks,23:{...landmarks[23],visibility:.2}};
   assert.equal(courtPath22.side(occluded),null);
   const incomplete={...landmarks,11:{...landmarks[11],y:NaN}};
   assert.equal(courtPath22.side(incomplete),null);
   physicalStart=dual?{index:0,side,point:o,at:t.seen22-620-950}:null;
   prime(t,o);
   const q=courtPath22.record(0,t,o),info=courtPath22.evidence(q);
   assert(q.contact&&q.roll===120&&q.lag===620&&info.prepared);
   assert.equal(q.source,dual?'player':'track');
   assert.equal(info.confidence,dual?'high':'medium');
   assert(Math.abs(q.offset-mark)<3,JSON.stringify(q));
   if(info.confidence==='high'){high++;stanceError.push(Math.abs(q.offset-mark))}
   contactError.push(Math.abs(q.lag-620));
   const prior=reveals;
   illustrateLanding(0,o,q,.28);
   assert(estimated.t>0&&estimated.pending222);
   assert.equal(courtPath22.visible(game).zs.length,0);
   assert.deepEqual(game.zs,[2]);
   assert(!el.textContent.includes(TARGETS[2][0]));
   const left=estimated.air22-estimated.t;
   courtPath22.step(estimated,left-.001);assert(estimated.pending222);
   courtPath22.step(estimated,.001);
   assert(!estimated.pending222&&reveals===prior+1);
   assert.equal(courtPath22.visible(game),game);
   assert(el.textContent.includes(TARGETS[2][0]));
   assert(estimated.p.distanceTo(vec(...q.c))<1e-6);
   courtPath22.step(estimated,.25);
   assert.deepEqual(estimated.p.toArray(),q.b);
   assert.deepEqual(game.zs,[2]);
   trials++;correct++;
 }
 const median=a=>a.sort((a,b)=>a-b)[a.length>>1];
 console.log('Synthetic throws',correct+'/'+trials,'high-confidence starts',high,
   'median high-confidence stance error (in)',median(stanceError).toFixed(2),
   'median contact error (ms)',median(contactError));
 const t=sample(-12);
 physicalStart=null;
 prime(t);
 const q=courtPath22.record(0,t,null);
 const stationary=a=>{assert(estimated.static22&&!estimated.pending222);assert.deepEqual(estimated.p.toArray(),a.b)};
 illustrateLanding(0,null,q,1.2);stationary(q);
 motionPreference.matches=true;illustrateLanding(0,null,q);stationary(q);
 motionPreference.matches=false;illustrateLanding(0,null,q);
 motionPreference.matches=true;courtPath22.step(estimated,.001);stationary(q);
 motionPreference.matches=false;
 for(const track of [{...t,trail:[]},{...t,reliable:false},{...t,edge:true},{...t,trail:t.trail.slice(0,2)}]){
    const p=courtPath22.record(0,track,null);
    assert.equal(courtPath22.evidence(p).confidence,'low');
    illustrateLanding(0,null,p);stationary(p)
 }
 physicalStart={index:0,side:17,point:origin,at:t.seen22-1570};
 const conflict=courtPath22.record(0,t,origin);
 assert.equal(courtPath22.evidence(conflict).reason,'conflict');
 illustrateLanding(0,origin,conflict);stationary(conflict);
 physicalStart=null;
 prime(t);courtPath22.remap();
 assert.equal(courtPath22.evidence(courtPath22.record(0,t,null)).prepared,false);
 prime(t);const changed=courtPath22.record(0,{...t,x:t.x+.015},null);
 assert.equal(courtPath22.evidence(changed).prepared,false);
 assert.notDeepEqual(changed.b,q.b);
 prime(t);assert.equal(courtPath22.record(0,{...t,stable:false},null),null);
 assert.equal(courtPath22.record(0,{...t,zone:1},null),null);
 illustrateLanding(0,null,null);assert(estimated.static22&&el.textContent.includes('Zone only'));
 console.log('PASS stationary, contradictory, occluded, changed and remapped evidence, zone only, stale and reduced motion');

 const relay={physical:null};
 let serial=1;
 function snapshot(q,now,kind='state'){
   relay.physical=q?{path22:q,from:null,i:0}:null;
   const s={kind,serial:serial++,g:{type:'practice',zs:game.zs.slice(),i:0,frame:0,round:1},real:true,
     rest22:courtPath22.publish(game.zs.length),feet:15,angle:60,...(relay.physical&&{physical:structuredClone(relay.physical)})};
   s.cameraAge=now-realFeed222.write(s,5,now);
   s.camera222.ageMs=s.cameraAge;
   return s
 }
 game.zs=[];
 const incoming=snapshot(null,0,'incoming');
 assert(realFeed222.read(incoming,0));
 game.zs=[2];const first=snapshot(courtPath22.record(0,t,null),500);
 const repeated=snapshot(null,580);
 assert.deepEqual(first.physical,repeated.physical);assert.equal(repeated.cameraAge,80);
 assert.deepEqual(Object.keys(first.camera222).sort(),['map','rev','turn','seat','bag','event','ageMs'].sort());
 assert.deepEqual(Object.keys(first.camera222.event).sort(),['id','zone','reason','confidence'].sort());
 // Missed the first host publish. The next packet keeps the same event and age.
 const replay=realFeed222.read(repeated,.12);
 assert.equal(replay.age,.2);assert.equal(replay.report.confidence,'medium');
 assert.equal(realFeed222.read(first,.15),null);
 const again=snapshot(null,710);
 assert.equal(realFeed222.read(again,.05),null);
 const old=snapshot(null,1460);assert(!old.physical&&realFeed222.read(old,0).skip);
 courtPath22.correct(0,null);
 const correction=snapshot(null,1470);
 assert(!correction.physical&&realFeed222.read(correction,0).skip);
 const outdated={...first,serial:serial++};
 assert.equal(realFeed222.read(outdated,0),null);
 for(const mutate of [
   s=>s.camera222.seat++,s=>s.camera222.bag++,s=>s.camera222.event.zone++,
   s=>s.camera222.ageMs=1000,s=>s.physical.path22.b[0]+=1,s=>s.camera222.event.confidence='high'
 ]){
   const s=snapshot(courtPath22.record(0,t,null),1600+serial*500);
   mutate(s);assert(realFeed222.read(s,0).skip)
 }
 assert.deepEqual(realFeed222.read({real:true,physical:first.physical},.02),{age:.02});
 assert.deepEqual(realFeed222.read({real:false},.01),{age:.01});
 console.log('PASS camera relay continuity, deduplication, event age, map and revision checks, expired events, corrections, legacy and digital snapshots')
}
Function('assert','THREE',sources+'\n'+run.toString().slice(run.toString().indexOf('{')+1,-1))(assert,THREE);
