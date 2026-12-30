const fs=require('node:fs'),assert=require('node:assert/strict');
const src=fs.readFileSync(process.argv[2]||'index.html','utf8');
function part(a,b){const i=src.indexOf(a),j=src.indexOf(b,i+1);assert(i>=0&&j>i);return src.slice(i,j)}
const body=part('const Rules=(()=>{','let geo,shot,target=')+`
const game=Rules.create('practice',[{name:'Player'}]);
const ui={},$=id=>ui[id]??={open:false,showModal(){this.open=true},close(){this.open=false}};
const scoreKey='test',events=[],queueMicrotask=cb=>events.push(cb),drain=()=>{while(events.length)events.shift()()};
const receipts=[],showLocalShot22=r=>receipts.push(r),feedback22=id=>{throw Error('diagnostics unavailable')};
let disabled=false,running=false,control='phone',watching=false,handoff=null,inMatch=true,match='A';
const mem=new Map(),store={getItem:k=>mem.get(k),removeItem:k=>mem.delete(k),setItem:(k,v)=>{if(disabled)throw Error('quota');mem.set(k,v)}};
const profiles={save:()=>({match}),courtStore:()=>store};
const refresh=()=>{},remember=()=>disabled?lifecycle22.failed():lifecycle22.saved();
`+part('const lifecycle22=(()=>{','function remember(){')+`
const L=lifecycle22, first='a'.repeat(24),second='b'.repeat(24),third='c'.repeat(24);
const prompt=$('recovery22');
L.restore();assert(!L.blocked);
disabled=true;
assert(!L.begin(first,false));drain();
assert(prompt.open&&L.blocked&&!L.flying);
$('resolve22').onclick();drain();assert(prompt.open&&L.blocked);
$('volatile22').onclick();drain();assert(!prompt.open&&!L.blocked);
assert(L.begin(first,false));assert(!L.begin(first,false));Rules.add(game,[2]);L.settle(game.zs);remember();drain();
assert.equal(L.forSeat(0).feedback,null);assert.equal(L.forSeat(0).phase,'settled');
disabled=false;remember();assert(!L.blocked);
const prior=structuredClone(L.state());assert(L.begin(second,false));
assert(L.flying);assert.equal(mem.size,1);
L.restore(structuredClone(prior));assert(L.blocked);assert.equal(L.forSeat(0).phase,'unresolved');
L.announce();assert(prompt.open&&$('volatile22').hidden);
const repeat=structuredClone(L.state());L.restore(repeat);assert(L.blocked);
$('resolve22').onclick();assert(!L.blocked);assert.equal(L.forSeat(0).phase,'canceled');assert(!L.begin(second,false));
assert(L.begin(third,true));assert.equal(L.forSeat(0),null);Rules.add(game,[2,3]);L.settle(game.zs);remember();drain();
assert.equal(receipts.length,1);assert.equal(receipts[0].zone,3);assert.equal(L.forSeat(0),null);assert.equal(mem.size,0);
assert(L.begin('d'.repeat(24),false));match='B';L.restore();assert(!L.blocked);
console.log('PASS quota before acceptance, failed retry, explicit volatile mode, recorder failure, repeated interruption, canceled duplicate, local-only result and different-match isolation');
`;
Function('assert',body)(assert);
