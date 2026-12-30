// Re-run exactly the same release against R21.3's sight and R22's probe.
// Check scored launch inputs and immutable prior resting centers as well.
const fs=require('fs'), assert=require('assert/strict');
const dir=process.argv[2]||'.';
function releaseHarness(process,require){
const fs=require('fs'),assert=require('assert'), path=process.argv[2]||'index.html';
const s=fs.readFileSync(path,'utf8');
const read=(a,b)=>{const i=s.indexOf(a),j=s.indexOf(b,i+1);if(i<0||j<0)throw Error(a+'..'+b);return s.slice(i,j)};
const THREE={};Function('exports','module','!'+read('function(t,e){"object"==typeof exports','const RoundedBoxGeometry='))(THREE,{});
const createThrower=Function('THREE',read('function createThrower(){','// Fourbag • square')+';return createThrower')(THREE);
const hand=createThrower().release;
const x=Function('THREE',read('// Distances in inches, time','const T=THREE,$=')+'\n'+read('function landingZones(items','function recordOutcome(')+'\n return {solveStep,geometryFor,spawn,landingZones,centerOf,DT,launch,grid,spin,unfold,clamp,previewShot}')(THREE);
const {solveStep,geometryFor,spawn,landingZones,centerOf,DT,launch,grid,spin,unfold,clamp,previewShot}=x;
const limitFromGame=Function(read("function bagLimit20(","function tick(dt){")+";return bagLimit20");
const bagLimit20=Function("DT",read("function bagLimit20(","function tick(dt){")+";return bagLimit20")(DT);
function shot({side=1,distance=15,angle=60,id=0,target=2,loft=39,dx=0,power=100,extra={},bags=[],observe=()=>{}}={}){
 const g=geometryFor(angle),from={x:hand.x*side,y:hand.y-.18,z:hand.z+distance*12};
 const initial={...launch(from,g.shelves[target],loft,dx,power),...extra};
 const b=spawn(initial,id); bags.push(b);
 let t=0;
 for(;t<2401&&!bags.every(b=>b.rest);t++){
  solveStep(bags,g);
  if(bagLimit20(t+1,b))break;
  observe(b,t*DT,g,bags)
 }
 const c=centerOf(b);
 if(!Number.isFinite(c.y))throw Error('Bad center')
 return {bags,t,rest:bags.every(b=>b.rest),zones:landingZones(bags,g.shelves),zone:landingZones(bags,g.shelves).at(-1),center:c,initial,b}
}
return {THREE,read,createThrower,hand,shot,geometryFor}
}
const make=d=>{
 const main=fs.readFileSync(d+'/index.html','utf8')
 const env=releaseHarness({argv:['','',d+'/index.html']},require)
 const {read,THREE}=env;
 const prefix=read('// Distances in inches, time','const T=THREE,$=');
 const probe=main.includes('function probe22(')?read(' function probe22(',' function instant21('):
 ` function probe22(x,resting,add,geo){let contact=false,rest=false;`+read('   // Same drag, spin, bank, gravity and timestep','   if(!contact||!Number.isFinite(dist))return clear21();')+'return {contact,rest}}';
 env.run=Function('THREE',prefix+probe+`
  return (initial,bodies,angle)=>{
   const board=geometryFor(angle),x={...initial},centers=bodies.map(centerOf),trace=[],original=JSON.stringify(bodies);
   const bag=spawn(initial,bodies.length);
   if(JSON.stringify(x)!==JSON.stringify(bag.air))throw Error('launch mismatch');
   const event=probe22(x,centers,()=>trace.push([x.x,x.y,x.z]),board);
   if(JSON.stringify(bodies)!==original)throw Error('preview mutated a resting bag');
   bodies.push(bag);
   let k=0;
   while(!bag.hit&&k++<1600)solveStep(bodies,board);
   return {event,trace,velocity:[x.vx,x.vy,x.vz],forecast:[x.x,x.y,x.z],contact:centerOf(bag)}
  }
 `)(THREE);
 return env
}
const a=make(process.argv[3]||'baseline'),b=make(dir);
let count=0,onBag=0;
for(const angle of [46,60,72]){
 const previous=a.shot({target:2,angle}).bags;
 for(const prior of [[],previous])for(const target of [0,1,2,3,4])for(const power of [0,85,100,120])for(const spin of [-1.6,0,1.6]){
   const from={x:a.hand.x,y:a.hand.y-.18,z:a.hand.z+180}
   const launch=Function('THREE',a.read('// Distances in inches, time','const T=THREE,$=')+'return launch')(a.THREE)
   const shot={...launch(from,a.geometryFor(angle).shelves[target],39,0,power),omega:spin,pitch:.03,bank:.1,roll17:.6,mobile:true}
   const baseline=a.run(shot,structuredClone(prior),angle),current=b.run(shot,structuredClone(prior),angle)
   assert.deepEqual(baseline,current)
   assert(current.event.contact);assert(current.forecast.every(Number.isFinite));
   if(current.event.rest)onBag++;
   count++
 }
}
console.log('PASS frozen launch & first-contact equivalence',count,'including previous bag probes',onBag)
