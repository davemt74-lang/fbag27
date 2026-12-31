// Run with node tests/visual222.js . <directory containing R22.1 index.html>.
const fs=require('node:fs'),assert=require('node:assert/strict');
const [html,old]=process.argv.slice(2,4).map(d=>fs.readFileSync(d+'/index.html','utf8'));
function part(s,a,b){const i=s.indexOf(a),j=s.indexOf(b,i+a.length);assert(i>=0&&j>i,a);return s.slice(i,j)}
const THREE={};
Function('exports','module','!'+part(html,'function(t,e){"object"==typeof exports','const RoundedBoxGeometry='))(THREE,{});
function make(s){
 // Inspect actual toe anchors in this process only.
 const src=part(s,'function createThrower(){','// Fourbag • square')
   .replace('const shoeRow=s=>','group.userData[side]=base.toArray();const shoeRow=s=>');
 return Function('THREE',src+';return createThrower()')(THREE)
}
const near=(n,m,tol=1e-6)=>assert(Math.abs(n-m)<tol,n+' vs '+m);
const same=(a,b)=>{assert.equal(a.length,b.length);a.forEach((v,i)=>near(v,b[i]))};
const clamp=(x,a,b)=>Math.min(b,Math.max(a,x));
const game={type:'practice',i:0,people:[{hand:'right'},{hand:'left'}],log:[],zs:[]};
const player=make(html),prior=make(old),replay=make(html);
let clock=0;
const tracker=Function('game','player','clamp','performance','$',part(html,'const motionView222=','const phoneSwing=')+'return motionView222')(game,player,clamp,{now:()=>clock*1000},()=>null);
const angle=a=>Math.atan2(a.shoulder.z-a.wrist.z,a.shoulder.y-a.wrist.y)*180/Math.PI;
assert.equal(tracker.review("sweep"),null);assert.equal(tracker.review("shot"),null);
let launches=0;
for(const side of ['left','right'])for(const mode of ['standing','stepping','compact','pendulum'])for(const height of [55,69,78]){
 const style17={mode,stride:mode==='stepping'?.65:0};
 tracker.clear();
 game.people[0].hand=side;
 for(const rig of [player,prior,replay]){
   rig.reset19();rig.setAppearance(side==='left'?'female':'male',0,side);rig.setSize(height,height+1);rig.setStyle17(style17)
 }
 const sample=(arc,d=0,v=0,level=0,acc=0,grip=false,speed=0,age=0)=>{
   clock+=.02;const now=clock*1000;
   const view222=[10*arc,d,level,5,v,acc],reach=clamp(arc/43,-1,1);
   const flow19={travel:reach,velocity:speed,brake:0,load:0,confidence:.9,wrist:0,phase:0};
   const p={view222,stamp:Math.round(now),arc221:arc,flow19,practice:!grip,power:65};
   assert(tracker.valid(p));
   assert(!tracker.valid({...p,view222:[...view222,1]}));
   assert(!tracker.valid({...p,view222:[0,0,0,Infinity,0,0]}));
   const before=JSON.stringify(p);tracker.receive(p,age,now);
   assert.equal(JSON.stringify(p),before);
   const visual222=tracker.frame(.02,age,true,1);
   const drive={style17,anchor20:1,arc221:arc,velocity:speed,recover19:1,flow19,peak17:.97,drive18:.64,energy:65};
   prior.swing(reach,0,0,clock,0,0,drive);
   player.swing(reach,0,0,clock,0,0,{...drive,visual222});
   tracker.record(now);
   assert.deepEqual(prior.view19().contact,player.view19().contact);
   const a=player.arm20();
   near(a.elbow.distanceTo(a.shoulder)+a.wrist.distanceTo(a.elbow),a.length);
   const entry=player.entry17(),pose=entry.__pose19;
   assert(pose.display222);
   return {entry,pose,arm:angle(a),flex:a.flex,feet:JSON.stringify(player.group.userData),pull:visual222.pull}
 };
 const hold=(arc,n=12)=>{let state;for(let j=0;j<n;j++)state=sample(arc);return state};
 const down=hold(0);near(down.arm,0,1);
 const ready=hold(90);assert(ready.flex>83&&ready.flex<99);
 assert.equal(ready.feet,down.feet);near(ready.pose.angle20[3],down.pose.angle20[3]);
 const flick=sample(92,-340,-65,16,-520);near(flick.pull,0);near(flick.pose.step19,0);
 let carry;
 for(let j=1;j<=18;j++)carry=sample(90,-42*j,-65,Math.min(20*j,240),-355);
 assert(carry.pull>.7);assert(ready.arm-carry.arm>30);assert.equal(carry.feet,down.feet);
 const grip=sample(90,-756,0,160,0,true);
 near(grip.arm,carry.arm,3);
 for(let i=0;i<16;i++)sample(90,-756,0,160,0,true);
 const pause=sample(90,-756,0,160,0,true);
 for(let i=0;i<18;i++)near(sample(90,-756,0,160,0,true).arm,pause.arm,1);
 const release=sample(90,-420,92,160,245,true,2);
 assert(release.pull<pause.pull);assert.equal(tracker.phase,3);
 tracker.stop(true,false);player.reset19();prior.reset19();
 const mid=hold(-43),end=hold(-80);
 assert(mid.arm-end.arm>=30);
 assert(end.pose.angle20[3]>mid.pose.angle20[3]);
 assert(end.pose.angle20[5]<mid.pose.angle20[5]);
 assert(end.pose.angle20[15]>mid.pose.angle20[15]);
 assert.equal(mid.feet,end.feet);
 const still=hold(-80,20);near(still.arm,end.arm,.1);assert.equal(tracker.phase,7);
 const start=sample(-72,0,0,0,0,true,1);assert.equal(tracker.phase,3);
 sample(-64,0,0,0,0,true,1,.35);assert.equal(tracker.phase,0);
 for(let j=-56;j<=0;j+=4)sample(j,0,0,0,0,true,2);
 const last=player.entry17(),hand=player.hand.toArray();
 const m={style17,anchor20:1,reach:.52,velocity:3.4,energy:85,roll:.11,twist:.04,drive18:.65,peak17:.86,flow19:{...last.__pose19.flow19}};
 const m0=structuredClone(m);
 for(const r of [-1,-.5,0,.18,.52]){
   for(const [body,m1] of [[player,m],[prior,m0]])body.swing(r,.11,.04,clock,0,0,m1);
   same(player.hand.toArray(),prior.hand.toArray());launches++
 }
 player.approach17(last,m,0,clock);same(player.hand.toArray(),hand);
 for(let i=1;i<=8;i++)player.approach17(last,m,i/8,clock);
 prior.release17(m0,0,clock);same(player.hand.toArray(),prior.hand.toArray());
 const timing={phaseMs:-17,route:'direct'},row={review22:{timing}};
 tracker.stop(true,true);tracker.bind(row,{lead:.032,entry:last,motion17:m});
 const saved=tracker.review('shot');assert(saved&&saved.frames.length<=285);
 assert(!/nonce|secret|angle20|pose19|cameraFrame|stamp|skeleton|profileId/.test(JSON.stringify(saved)));
 assert.equal(saved.release.bridgeMs,32);assert(saved.frames.some(r=>r.age>=350));
 assert.equal(saved.release.timingMs,-17);
 tracker.launched(clock*1000,timing);clock+=.036;tracker.rendered();near(timing.firstRenderMs,36);
 clock+=.06;tracker.rendered();near(timing.firstRenderMs,36);
 assert(tracker.play(replay,m,-.032,clock));same(replay.hand.toArray(),hand);
 assert(tracker.play(replay,m,-.072,clock));
 assert(!tracker.play(replay,m,0,clock));assert(!tracker.play(replay,{},-.05,clock));
 assert.equal(tracker.summary(row).frames,saved.frames.length);
 for(const hz of [30,60]){
   let first=null,prev=null;
   for(let t=-.265;t<-.04;t+=1/hz){
     assert(tracker.play(replay,m,t,clock));
     const w=angle(replay.arm20());
     if(prev!==null)assert(w>=prev-.5);
     first??=w;prev=w
   }
   assert(prev-first>28)
 }
 game.i=1;assert(!tracker.review('shot'));assert(!tracker.summary(row));game.i=0;
 tracker.retention(false);sample(-45,0,0,0,0,true);
 assert(!tracker.review('sweep'));tracker.retention(true);
}
console.log('PASS 24 rig configurations, 2 hands, 3 heights, 4 styles, fixed lengths and feet, level carry, flick, hold, Grip, dropout, release bridge, replay, export and seat isolation.');
console.log('PASS',launches,'baseline hand positions, unchanged solver foot history and exact release endpoint.');
