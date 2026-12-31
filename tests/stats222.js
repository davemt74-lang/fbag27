// node tests/stats222.js /path/to/installation
// Execute the functions from both installed controllers using a small DOM.
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const dir=process.argv[2]||'.',read=k=>fs.readFileSync(path.join(dir,k),'utf8');
const court=read('index.html'),phone=read('phone.html'),php=read('phone.php');
const local=Buffer.from(court.match(/const data=atob\('([^']+)'\);/)[1],'base64').toString();
function part(s,a,b){
 const i=s.indexOf(a),j=s.indexOf(b,i+a.length);
 assert.ok(i>=0&&j>i,a);return s.slice(i,j)
}
const measure=Function('BAG_MASS',part(court,'function statsReading222(','const phoneSwing=')+'return statsReading222')(4*.028349523125);
const motion={band:{state:'open'},timingMs:-17,speed:3.28,wrist:831,momentum:.62,efficiency:92};
const m=measure(80,motion,300);
assert.equal(m.energy,64);assert.equal(m.wristRate,831);assert.equal(m.timing,-17);
assert.equal(m.band,'open');assert.equal(m.arm,3.28);assert.equal(m.efficiency,92);
assert.equal(m.momentum,62);assert.ok(Math.abs(m.joules-4*.028349523125*7.62**2/2)<1e-9);
assert.equal(measure(0,null,0).joules,0);
assert.equal(measure(155,motion,300).energy,240);
assert.ok(Object.values(measure(null,null,null)).every(x=>x===null));
assert.ok(Object.values(measure(-Infinity,{timingMs:221,wrist:2400,momentum:2,speed:13,efficiency:NaN},-10)).every(x=>x===null));
const receipt={id:'a'.repeat(24),player:0,phase:'accepted',bag:1,zone:null,score:null,feedback:null,launch222:m};
const settled={...receipt,phase:'settled',zone:2,score:2,feedback:{drop:false,wrist:8,speed:17,loft:39,spin:72,cue:'Nice throw',energy:64}};
const canceled={...receipt,phase:'canceled',launch222:undefined};
class Node {
 constructor(){this.nodes=[];this.value='';this.hidden=false}
 set textContent(s){this.value=s}
 get textContent(){return this.value+this.nodes.map(n=>typeof n==='string'?n:n.textContent).join(' ')}
 setAttribute(){} append(x){this.nodes.push(x)}
 replaceChildren(){this.nodes=[];this.value=''}
}
function store(){const kv={};return {getItem:k=>kv[k],setItem:(k,v)=>kv[k]=v,removeItem:k=>delete kv[k]}}
for(const src of [phone,local]){
 const elements={},$=id=>elements[id]??=new Node(),posted=[];
 const test={
   player:0,online:true,practice:null,pressed:{nonce:'abc',start:984},closed:false,now:()=>1150,
   state:{nonce:'abc',bag:1},room:'test',match:['','test'],pref:'guest.0',
   submitted:false,valid:()=>true,calibration:()=>false,
   $,text:(id,v)=>$(id).textContent=v,say:()=>{},schedule:()=>{},queueMicrotask:f=>f(),addEventListener:()=>{},
   document:{body:$('body'),createElement:()=>new Node(),createTextNode:x=>x,addEventListener(){},hidden:false},
   localStorage:store(),sessionStorage:store(),
   clearTimeout:()=>{},setTimeout:(f,ms)=>{if(ms===5500)test.confirmationTimer=f},
   preferences22:{ref:()=>test.pref},anchorGuide20:{active:()=>false},crypto:{getRandomValues:arr=>arr.fill(170)},
   showShot22:r=>{posted.push(r);stats222.confirm(r);postShot22.draw(r,test.pref)}
 };
 const {stats222,postShot22,confirmation22}=require('node:vm').runInNewContext(
   part(src,'const confirmation22=','const preferences22=')+'\n;({stats222,postShot22,confirmation22})',test);
 const toast=$('body').nodes[0],pref=test.pref,q={...receipt.launch222,stamp:1100,practice:false,phase:'Drive'};
 stats222.draw(q);
 assert.equal($('energy222').textContent,'64%');assert.equal($('wrist222').textContent,'831°/s');
 assert.equal($('timing222').textContent,'-17 ms');assert.equal($('phase222').textContent,'Drive');
 for(const bad of [{stamp:1151},{stamp:1099},{practice:true,stamp:1110}]){
   stats222.draw({...q,...bad,energy:99});assert.equal($('energy222').textContent,'64%')
 }
 test.now=()=>1950;stats222.draw();assert.equal($('energy222').textContent,'—');
 test.pressed=null;test.practice={nonce:'abc',start:1950,practice:true};stats222.draw({...q,stamp:1950,practice:true});
 assert.match($('phase222').textContent,/Practice/);test.practice=null;
 confirmation22.start();stats222.draw();assert.match($('phase222').textContent,/Pending/);
 const send=r=>confirmation22.poll({receipt22:r});
 for(const bad of [{player:1},{id:'f'.repeat(24)},{bag:2}])send({...settled,...bad});
 assert.equal(posted.length,0);assert.ok(confirmation22.blocked);
 send(receipt);stats222.draw();assert.ok(toast.hidden);assert.equal($('energy222').textContent,'64%');
 send(settled);send(settled);assert.equal(posted.length,1);assert.ok(!toast.hidden);
 assert.match(toast.textContent,/831°\/s/);assert.match(toast.textContent,/-17ms/);
 assert.match(toast.textContent,/8°/);assert.match(toast.textContent,/Nice throw/);
 test.confirmationTimer();assert.ok(toast.hidden);
 stats222.details();assert.ok(!$('last222').hidden);assert.match($('lastStats222').textContent,/Momentum/);
 assert.match($('lastStats222').textContent,/3.3m\/s/);assert.match($('lastStats222').textContent,/92%/);
 for(const stats of [true,false])for(const coach of [true,false]){
   postShot22.save(pref,{stats,coach});postShot22.draw(settled,pref);stats222.details();
   assert.equal(toast.textContent.includes('831°/s'),stats);
   assert.equal(toast.textContent.includes('Nice throw'),coach);
   assert.equal($('last222').hidden,!stats);
   test.pressed={start:1950,nonce:'abc'};stats222.draw({...q,stamp:1950});
   assert.equal($('live222').hidden,!stats);test.pressed=null
 }
 postShot22.save(pref,{stats:true,coach:false});
 postShot22.draw({...settled,launch222:null},pref);
 assert.match(toast.textContent,/64%/);assert.match(toast.textContent,/—/);assert.ok(!toast.textContent.includes('null'));
 send(canceled);stats222.details();assert.ok($('last222').hidden&&toast.hidden);
 stats222.confirm(settled);test.pref='saved.2';stats222.reconcile(settled);
 stats222.details();assert.ok($('last222').hidden)
}
assert.ok(court.includes('delete state.preview222')&&php.includes("unset($status['state']->preview222"));
assert.ok(court.includes('lifecycle22.reading222(current)'));
assert.equal(part(phone,'const stats222=','const preferences22='),part(local,'const stats222=','const preferences22='));
assert.ok(local.includes('parent.localFourbagGrip')&&court.includes('window.lastLocal222'));
console.log('PASS launch and live values, readings with gaps, stale previews, invalid receipts, duplicate suppression, private Last shot, expiry, undo, seat change, legacy, all four switch combinations on both controller builds.');
