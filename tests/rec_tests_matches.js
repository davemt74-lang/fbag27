const fs=require('node:fs'), assert=require('node:assert/strict');
let src=fs.readFileSync(process.argv[2]||'index.html','utf8');
const baseline=fs.readFileSync(process.argv[3]||'baseline/index.html','utf8');
function part(a,b,s=src){const i=s.indexOf(a),j=s.indexOf(b,i+1);assert(i>=0&&j>i);return s.slice(i,j)}
const rule=part('const Rules=(()=>{','let geo,shot,target=');
assert.equal(rule,part('const Rules=(()=>{','let geo,shot,target=',baseline));
let sessions=0, certs=0, scores=0, handed=0, seen=0;
const court=Function('assert',rule+'\n'+`
let game;const $=()=>({open:false,close(){}}),scoreKey='court';
const mem=new Map(),storage={getItem:k=>mem.get(k),setItem:(k,v)=>mem.set(k,v),removeItem:k=>mem.delete(k)};
const profiles={save:()=>({match:'test'}),courtStore:()=>storage}, control='phone',watching=false, inMatch=true;
const feedback22=id=>({drop:false,wrist:10,loft:40,speed:25,energy:82,spin:240,cue:'Confirmed.'});
`+part("const lifecycle22=(()=>{","function remember(){")+`
return {Rules,life:lifecycle22,set:g=>game=g,mem}
`)(assert);
const {Rules,life,mem}=court;
// Use the court's actual profile completion and visitor projection functions
// with in-memory queues. Database writes and identity flows are tested separately.
const summarize=Function('game','Rules','assert',`
 const current={match:'match-fixture',ids:game.people.map((p,i)=>i%2?'':'player'+i)};
 const watching=false,study=false,writes=[],jobs=[],storeQueue=()=>{},flush=()=>{},active=()=>current;
 const enqueue=(i,op,{result})=>jobs.push({i,op,result});
 `+part(" function result(i,{match,id,mode,place,...result})"," if(hostedAccounts&&!watching){")+`
 const travel={visitor:i=>i%2===1,result};
 `+part(" function complete(){\n   if(watching||study||!game.winners||!current.match"," function restoreBindings(v)")+`
 complete();
 if(game.type==='practice'||!game.winners)return writes.length+jobs.length;
 assert.equal(writes.length+jobs.length,game.people.length);
 for(const [i,p] of game.people.entries()){
   const item=i%2?jobs.find(x=>x.i===i):writes.find(x=>x.id===current.ids[i]);
   assert.equal(item.op,i%2?'commitResult':'result');
   assert.equal(item.result.bags,p.rows.flat().concat(p.fill||[]).length);
   assert.equal(item.result.score,Rules.info(game).totals[i]);
   const outcome=game.people.length===1?'solo':game.winners.length>1?'tie':game.winners.includes(i)?'win':'loss';
   assert.equal(item.result.outcome,outcome);
 }
 return writes.length+jobs.length
`);
assert.equal(summarize({...Rules.create('practice',[{},{}]),winners:[0]},Rules,assert),0);
let attempts=0,completed=0,retired=0,setup=0;
for(let count=1;count<=4;count++){
 for(let label of ['ten','spare','high','astro1','astro4']){
  const name=label.startsWith('astro')?'astro':label==='spare'?'ten':label;
  const g=Rules.create(name,Array.from({length:count},(_,i)=>({name:'Player '+i,hand:i%2?'left':'right'})),label==='astro4'?4:1);
  court.set(g);life.reset();setup++;
  let bag=0, misses=0;
  while(!g.winners&&bag<300){
    const i=g.i;
    const prev=g.log.length,b=g.zs.length+1;
    const values=label==='ten'?(g.fill?[4,2]:[0,1,2,3]):label==='spare'?(g.fill?[0]:[0,1,2,-1]):label==='high'?[3,4,3,4]:
      g.challenge?Array(4).fill(-1):g.log.length===0?Array(4).fill(-1):[2,1,2,3];
    const id=(++attempts).toString(16).padStart(24,'0');
    assert(life.begin(id,false));assert.equal(life.id(),id);
    assert.equal(life.forSeat(i).phase,'accepted');
    assert(!life.begin(id,false));retired++;
    assert.equal(g.log.length,prev);
    const zones=g.zs.concat(values[b-1]);assert(Rules.add(g,zones));
    life.settle(zones);
    const rec=life.forSeat(i);
    assert.equal(rec.phase,'settled');assert.equal(rec.bag,b);assert.equal(rec.player,i);assert.equal(rec.zone,values[b-1]);assert.equal(rec.score,Rules.info(g).totals[i]);assert.equal(rec.feedback.wrist,10);
    assert(!life.begin(id,false));retired++;
    life.saved();assert.equal(mem.size,0);
    assert(life.receipts().every((q,j)=>!q||q.player===j));
    for(let j=0;j<count;j++)if(i!==j)assert.notEqual(life.forSeat(j)?.id,id);
    assert.equal(g.log.length,prev);
    const previous=JSON.parse(JSON.stringify(life.state()));life.restore(previous);
    assert.deepEqual(rec,life.forSeat(i));assert(!life.blocked);
    assert(!life.begin(id,false));retired++;
    assert.equal(g.people[i].hand,i%2?'left':'right');
    if(Rules.info(g).ready){
      assert(Rules.advance(g));assert.equal(g.log.length,prev+1);
      assert(!Rules.advance(g));assert.equal(g.log.length,prev+1);
      handed++;
    }
    bag++;
  }
  assert(g.winners);
  if(name==='ten'){
   assert.deepEqual(g.winners,Array.from({length:count},(_,i)=>i));
   for(const player of g.people){assert.equal(player.rows.length,10);assert.equal(player.fill.length,label==='ten'?2:1)}
  }else if(name==='high'){
   assert.deepEqual(g.winners,[0]);assert.equal(g.people[0].rows.at(-1).length,2);
   assert.equal(Rules.info(g).totals[0],36);
  }else{
   assert(g.people.filter(p=>p.letters===5).length===Math.max(1,count-1));
   assert(g.log.some(row=>row.zs.every(v=>v===-1)&&!row.match));
  }
  completed++;scores+=summarize(g,Rules,assert);
 }
}
assert(!Rules.highWin([35,34],0));assert(Rules.highWin([36,34],0));
console.log({completed,attempts,handed,retired,playerScorelines:scores});
