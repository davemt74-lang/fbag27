// Run with node impact_tests.js <candidate/index.html> <baseline/index.html>
const fs=require('fs'),assert=require('node:assert/strict');
const docs=process.argv.slice(2).map(p=>fs.readFileSync(p,'utf8'));
assert.equal(docs.length,2);
function part(src,a,b){let i=src.indexOf(a),j=src.indexOf(b,i+1);assert(i>=0&&j>i,a+' to '+b);return src.slice(i,j)}
const protectedRegions=[['// Distances in inches, time','const T=THREE,$='],['function landingZones(items','function recordOutcome('],['const Rules=(()=>{','let geo,shot,target='],['function bagLimit20(','function tick(dt){']];
for(const markers of protectedRegions)assert.equal(part(docs[0],...markers),part(docs[1],...markers),'Source changed '+markers[0]);
const THREE={};Function('exports','module','!'+part(docs[0],'function(t,e){"object"==typeof exports','const RoundedBoxGeometry='))(THREE,{});
const hand=Function('THREE',part(docs[0],'function createThrower(){','// Fourbag • square')+';return createThrower')(THREE)().release;
function engine(src,trace){
 const read=(a,b)=>part(src,a,b);
 return Function(protectedRegions.map(m=>read(...m)).join('\n')+'\n'+(trace?read('const impact22=(()=>{','function clearBags()'):'const impact22=null;')+`
 return function run({angle=60,power=100,target=2,dx=0,mobile=false,loft=39,side=1,distance=15,custom=null},prior=[]){
  const g=geometryFor(angle),items=structuredClone(prior),before=landingZones(items,g.shelves);
  const pos={x:${hand.x}*side,y:${hand.y}-.18,z:${hand.z}+distance*12};
  const shot=custom?{...custom}:{...launch(pos,g.shelves[target],loft,dx,power),...(mobile?{mobile:true,omega:0,pitch:0,bank:0}:{})};
  if(impact22)impact22.begin(items,g.shelves,before,shot);
  const active=spawn(shot,items.length);items.push(active);
  let steps=0,underside=false,edge=false;
  while(!bagLimit20(steps,active)&&!items.every(b=>b.rest)){
    solveStep(items,g);steps++;
    if(impact22)impact22.step(active);
    if(!underside&&active.nodes.some(n=>n.pen>0&&n.kind==='shelf'&&n.ny<-.65))underside=true;
    if(!edge&&active.nodes.some(n=>n.pen>0&&n.kind==='shelf'&&Math.abs(n.ny)<.9))edge=true
  }
  const forced=items.some(b=>!b.rest);
  items.forEach(b=>{b.rest=true;b.nodes.forEach(n=>{n.vx=n.vy=n.vz=0})});
  if(impact22)impact22.finish(items,g.shelves,steps,forced);
  const zones=landingZones(items,g.shelves),score=Rules.sum(zones),scoreTen=Rules.ten([zones]).total;
  const game=Rules.create('practice',[{}]);game.zs=before;
  if(!Rules.add(game,zones))throw Error('Rejected score');
  return {state:{items,steps,shot,before,zones,score,scoreTen,forced,edge,underside},impact:impact22?.result()}
 }
 `)()
}
const run=engine(docs[0],true),legacy=engine(docs[1],false);
let count=0,forced=0,cloth=0,off=0,stack=0,edge=0,under=0,changed=0;
const surfaces=new Set(),shelves=new Set(),angles=new Set();
function check(opt,items=[]){
 const baseline=legacy(opt,items),live=run(opt,items);
 const {state,impact:r}=live;
 const replay=run({angle:opt.angle,custom:state.shot},JSON.parse(JSON.stringify(items)));
 assert.deepEqual(state,baseline.state,'Original and instrumented results differ');
 assert.deepEqual(replay,live,'Exact repeat differs');
 assert.deepEqual(r.zones,state.zones);
 assert.deepEqual(r.before,state.before);
 assert.equal(r.forced,state.forced);
 assert.equal(r.firstZone,state.zones.at(-1));
 assert(Number.isFinite(r.slide)&&r.slide>=0&&Number.isFinite(r.rebound)&&r.rebound>=0);
 assert.equal(r.first!=null,state.items.at(-1).hit);
 if(r.first){
   assert(r.first.surfaces.includes(state.items.at(-1).surface));
   assert.equal(r.first.t,Math.round(state.items.at(-1).contactTime*1000)/1000);
   assert(['x','y','z','vx','vy','vz'].every(k=>Number.isFinite(r.first[k])));
   for(const kind of r.surfaces)surfaces.add(kind);
 }
 assert.equal(r.cloth,r.surfaces.includes('cloth'));
 if(r.firstZone>=0)shelves.add(r.firstZone);angles.add(opt.angle||60);
 if(r.forced)forced++;if(r.cloth)cloth++;if(state.underside)under++;if(state.edge)edge++;
 if(r.support.some(s=>s.startsWith('bag ')))stack++;
 if(r.changes.some(c=>c.from>=0&&c.to<0))off++;
 if(r.supportChanges.length)changed++;
 count++;
 return live;
}
for(const angle of [46,60,72]){
 for(const mobile of [false,true])for(const target of [0,1,2,3,4])check({angle,target,mobile});
 for(const [dx,power] of [[-5,98],[10,105],[-1,50],[0,95],[0,99],[3.25,101],[0,132],[0,0],[0,109]])check({angle,dx,power});
 for(const set of [[0,0,0,0],[2,2,2,2],[4,4,4,4],[3,4,1,0],[2,0,1,2]]){
   let items=[];
   for(const target of set){
     const result=check({angle,target},items);items=result.state.items;
     if(process.env.FB_VERBOSE)console.log([angle,set.join(''),...result.state.zones],result.impact.support,result.impact.changes)
   }
 }
}
for(const angle of [46,60,72]){
 const y=3+18*Math.sin(angle*Math.PI/180),z=-18*Math.cos(angle*Math.PI/180);
 const opt={angle,custom:{x:0,y:y-1.75,z:z+3.3,vx:0,vy:62,vz:-6,v:63,mobile:true,omega:0,pitch:0,bank:0}};
 const hit=check(opt);assert.equal(hit.state.underside,true);assert(hit.impact.surfaces.includes('shelf'));assert(hit.impact.shelfFaces.includes('underside'));
}
const wedge=Function(protectedRegions.map(m=>part(docs[0],...m)).join('\n')+part(docs[0],'const impact22=(()=>{','function clearBags()')+`
 return angle=>{
  const shelves=geometryFor(angle).shelves,s=shelves[2];
  const make=(height=0,contact=25)=>{
    const nodes=grid.map(({x,z,r},i)=>({x:x,y:s.y+height+r+(i<contact?0:1.3),z:s.z+z+3,vx:0,vy:0,vz:0,r}));
    return {air:null,nodes,hit:true,rest:true}
  };
  const bag=make(0,2),grazing=make(0,1),off=make(0,0),stack=make(.92),base=make();
  const zone=b=>landingZones([b],shelves)[0];
  const before=zone(bag);bag.rest=false;const unsettled=zone(bag);bag.rest=true;
  impact22.begin([base,stack],shelves,[2,2],{});
  const falling=make();falling.nodes.forEach(v=>v.y-=9);
  stack.nodes.forEach(v=>v.y-=9);
  impact22.finish([falling,stack,bag],shelves,1600,true);
  return {before,unsettled,rejected:[zone(grazing),zone(off)],result:impact22.result()}
 }`)();
for(const angle of [46,60,72]){
 const result=wedge(angle);
 assert.deepEqual([result.before,result.unsettled,...result.rejected],[2,-1,-1,-1]);
 assert.deepEqual(result.result.zones,[-1,-1,2]);
 assert.deepEqual(result.result.changes,[{bag:1,from:2,to:-1},{bag:2,from:2,to:-1}]);
 assert.equal(result.result.supportChanges[1].from,'bag 1');
 assert.equal(result.result.supportChanges[1].to,'off');
 assert.equal(result.result.forced,true)
}

console.log({count,forced,cloth,off,stack,changed,edge,under,surfaces,shelves,angles});

assert.equal(count,120);assert.equal(angles.size,3);assert.equal(shelves.size,5);assert.equal(surfaces.size,5);
assert(forced&&off&&stack&&changed&&cloth&&edge&&under===3);
console.log('PASS all candidate, baseline and exact replay comparisons, plus wedge and support tests');
