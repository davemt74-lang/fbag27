// Verify the camera result is presentation only. No browser or server required.
const fs=require('fs'),assert=require('node:assert/strict'),src=fs.readFileSync(process.argv[2],'utf8');
const part=(a,b)=>{const i=src.indexOf(a),j=src.indexOf(b,i+1);assert(i>=0&&j>i,'missing '+a);return src.slice(i,j)};
const THREE={};Function('exports','module','!'+part('function(t,e){"object"==typeof exports','const RoundedBoxGeometry='))(THREE,{});
const harness=Function('assert','THREE',part('// Distances in inches, time','const T=THREE,$=')+part('function createBagVision(){','// Track histories are estimates')+part('function zonePosition(s,i){','// A fixed board camera')+part('const courtPath22=(()=>{','const easeCamera=t=>')+`
 const vec=(...p)=>new THREE.Vector3(...p);
 const easeCamera=t=>{t=clamp(t,0,1);return t*t*(3-2*t)};
 const vision=createBagVision(),game={zs:[]};
 const release=vec(10.64,38.9,5.2),distance=180,ui={classList:{add(){}}},$=()=>ui,motionPreference={matches:false};
 const followStart=()=>{},followPose=()=>{},followBack=()=>false,trail={add(){},begin(){},land(){}};
 let chase=null,estimated=null,dirty=false,physicalStart=null;
 const project=(x,v)=>({x:(320+14*x)/640,y:(370-14*v)/440});
 let pins=TARGETS.map(t=>project(t[1],t[2])),geo=geometryFor(60);
 const setup=()=>{
   const frame=(x,y,blocked=false)=>{
     const data=new Uint8ClampedArray(640*440*4);data.fill(69);
     if(blocked)data.fill(210,0,640*150*4);
     if(x!=null){
       const p=project(x,y),u=Math.floor(p.x*640),v=Math.floor(p.y*440);
       for(let i=u-19;i<u+19;i++)for(let j=v-19;j<v+19;j++)data.set([222,39,42,255],(640*j+i)*4)
     }
     return {width:640,height:440,data}
   };
   const zones=pins.map(({x,y},i)=>({x,y,rx:(i<3?3.25:2.05)*14/640,ry:(i<3?2.15:1.6)*14/440}));
   assert(vision.calibrate(frame(null),zones,[[222,39,42]]));
   assert(vision.update(frame(null,0,true),100).blocked);
   return (x,y,t)=>vision.update(frame(x,y),t).tracks[0]
 };
 function check(q,z,immediate=false){
  const old=game.zs.slice();motionPreference.matches=immediate;
  assert(q&&courtPath22.show(old.length-1,q,0));
  if(immediate)assert.deepEqual(estimated.p.toArray(),q.b);
  else{
   assert(estimated.t<0);courtPath22.step(estimated,.19+estimated.air22);
   assert(estimated.p.distanceTo(vec(...q.c))<1e-6);
   courtPath22.step(estimated,.32);assert(estimated.p.distanceTo(vec(...q.b))<1e-6)
  }
  assert.deepEqual(game.zs,old);
  assert.equal(game.zs.at(-1),z)
 }
 const seen=setup();
 const approach=[[-2.8,24,1100],[-2.2,22,1135],[-1.6,20,1170],[-1,18.65,1205],[-.62,18.35,1240],[.4,18,1275]];
 const tracks=approach.map(a=>seen(...a));
 assert(tracks.every(t=>t.id===1&&!t.stable));
 for(const t of [1360,1460,1560,1660,1774])assert(!seen(.4,18,t).stable);
 const t=seen(.4,18,1775);
 assert(t.stable&&t.zone===2&&t.seen22===1775);
 game.zs=[2];
 const q=courtPath22.record(0,t,null);
 console.log('Segmented red bag result',q);
 assert(q.contact&&q.roll>0&&q.offset<-2&&q.b[0]>.3&&q.source==='track');check(q,2);
 const snapshot=courtPath22.publish(1);
 courtPath22.clear();courtPath22.load(snapshot,1);
 assert.deepEqual(courtPath22.point(0).toArray(),q.b);
 assert(!courtPath22.show(0,{...q,offset:1e9},0));
 assert(!courtPath22.show(0,{...q,c:[1,2,Infinity]},0));
 let count=0;
 for(const a of [46,60,72])for(const z of [-1,0,1,2,3,4])for(const who of [-8,null,7]){
   geo=geometryFor(a);game.zs=[z];
   const target=TARGETS[z]||['Floor',-9,-.3];
   const stable={seen22:3000,dwellMs:775,stable:true,zone:z,...project(target[1]+.65,target[2]+.35),trail:[]};
   const orig=who==null?null:vec(11,38,174);physicalStart=who==null?null:{point:orig,at:1380,index:0,side:who};
   const r=courtPath22.record(0,stable,orig);
   assert(r&&!r.contact&&r.roll===0&&r.lag===775);
   if(who==null)assert.equal(r.source,'center');
   else{assert.equal(r.source,'player');assert.equal(r.flight,845);assert.equal(r.offset,who)}
   if(z<0)assert.equal(r.b[1],.5);
   else assert(Math.abs(r.b[0]-target[1]-.65)<.02);
   check(r,z);check(r,z,true);count++;
 }
 game.zs=[1,2];const t1={...t,zone:1,...project(6.7,5.55)};
 courtPath22.record(0,t1);courtPath22.record(1,t);
 const p=courtPath22.point(1);courtPath22.correct(0,null);
 assert.equal(courtPath22.point(0),null);assert(courtPath22.point(1).distanceTo(p)<.001);
 courtPath22.clear(1);assert.equal(courtPath22.point(1),null);
 assert.equal(courtPath22.record(0,{...t1,stable:false}),null);
 pins=[];assert.equal(courtPath22.record(0,t1),null);
 console.log('PASS',count,'rest scenarios in normal and reduced motion, image tracking, pin loss, Undo, correction and malformed path rejection');
`)(assert,THREE);
