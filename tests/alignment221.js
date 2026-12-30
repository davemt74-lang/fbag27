// Run against the court, controller and previous R22 court.
const fs=require('node:fs'),assert=require('node:assert/strict');
const [index,phone,old]=process.argv.slice(2).map(file=>fs.readFileSync(file,'utf8'));
function part(s,a,b){
  const i=s.indexOf(a),j=s.indexOf(b,i+a.length);
  assert.ok(i>=0&&j>i,a+' to '+b);
  return s.slice(i,j);
}
const embedded=i=>Buffer.from(i.match(/const data=atob\('([^']+)'\)/)[1],'base64').toString();
for(const p of [phone,embedded(index)]){
  assert(p.includes('initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=no'));
  assert(p.includes('lockControllerScale221();'));
  for(const [a,b] of [['const stanceMath211=', 'function panel211('],['function profileAim211','function center()'],['function strokeReading(', 'function submitSample('],['async function release(', 'grip.onpointerdown']]){
    assert.equal(part(p,a,b),part(embedded(old),a,b));
  }
}
assert.equal(part(index,'const line211=','let renderer;'),part(old,'const line211=','let renderer;'));
const body=part(phone,'const stanceMath211=', 'function panel211(')+
           part(phone,'const handset211=', 'const attitudeHistory17=');
const env=`
const state={player:0,feet:15,angle:60,line211:{x:0,turn:0}},player=0;
const closed=false,online=true,pressed=false,following=false,asking=false,posting=false,lateralSign211=1;
const valid=()=>true,calibration=()=>false,now=()=>100,arena=()=>{},panel211=()=>{};
const clamp=(x,l,h)=>Math.min(h,Math.max(l,x)),round=x=>Math.round(100*x)/100,num=x=>Number.isFinite(x)?x:0;
const field={},$=id=>field[id]??={dataset:{},attrs:{},classList:{toggle(){},contains(){return false}},
  setAttribute(n,v){this.attrs[n]=String(v)},getAttribute(n){return this.attrs[n]},toggleAttribute(n,v){this.attrs[n]=v}};
const text=(id,v)=>$(id).textContent=v,show=(id,v)=>$(id).hidden=!v;
const rangeSize202={feet:15,angle:60,w:352,h:550,bw:125,bh:125,bt:83,line:500,ceiling:68};
let reviewUntil=0;
const idleSight=()=>({x:0,y:18});
`+part(phone,'const shelves=','const match=location.hash')+part(phone,'const project=','// The controller shares')+body+`
const sync=()=>{handset211.sync();range202.sync()};
sync();
plot('releaseMark',{x:-10,y:6},{power:92});show('sight',false);show('releaseMark',true);
reviewUntil=1900;
assert.equal(range202.reset(),true);
assert.equal($('field').dataset.swing,'release');
state.line211={x:3,turn:0};sync();
assert.equal($('field').dataset.swing,'idle');
assert.equal($('sight').hidden,false);
assert.equal($('releaseMark').hidden,true);
assert.equal(reviewUntil,0);
assert.equal($('stepValue212').textContent,'3″ R');
assert.equal($('aimError202').textContent,'3.0″ right');
assert.equal($('project202').attrs.d,'');
const x=n=>+$('axis221').attrs[n];
assert(x('x1')>176&&x('x2')>176);
for(const step of [-18,-12,-6,0,6,12,18]){
  const turn=stanceMath211.face({x:step},15,60);
  state.line211={x:step,turn};sync();
  assert(Math.abs(x('x1')-(176+352*.477*step/44))<.02);
  assert(Math.abs(x('x2')-176)<.15);
  assert.equal($('aimError202').textContent,'On center');
}
for(const side of [-1,1]){
  state.line211={x:side*18,turn:side*10.5};sync();
  assert.equal($('field').attrs['data-edge'],true);
  assert.equal($('aimZone202').textContent,'Off board');
  assert.equal($('edge221').attrs.d.includes('l8 -6'),side<0);
}
state.line211={x:0,turn:0};sync();
assert.equal($('field').attrs['data-edge'],false);
assert.equal($('edge221').attrs.d,'');
assert.equal(x('x1'),176);assert.equal(x('x2'),176);
`;
Function('assert',env)(assert);
console.log('PASS release pin, confirmed stance, origin, face center, off-screen direction, reset, zoom and protected throw inputs');

// Run the actual preview conversion and fixed-length arm rig, including
// the old normalized reach ceiling. No release frame consumes this value.
for(const p of [phone,embedded(index)]){
  assert.equal(part(p,'function basis20(', 'let quietSignal20='),part(embedded(old),'function basis20(', 'let quietSignal20='));
  const code=`
    const clamp=(x,a,b)=>Math.min(b,Math.max(a,x)),round=x=>Math.round(100*x)/100,num=x=>Number.isFinite(x)?x:0;
    const delta=(a,b)=>((a-b+540)%360)-180;
    const frozen202=false;
    let zero,ori;
  `+part(p,'function basis20(', 'let quietSignal20=')+part(p,'function displayArc221(', 'function sendSwing(')+part(p,' function side221(', ' function select(kind){')+`
    const point=b=>({a:135,b,g:0,t:1});
    zero=plane20(point(-90),1);
    const at=b=>{ori=point(b);return displayArc221({pitch:b+90},100)};
    assert.equal(readyAngle221(point(-88)),null);
    assert.equal(readyAngle221(point(180)),null);
    assert.equal(readyAngle221(null),null);
    assert.equal(readyAngle221(point(-12)),78);
    zero.ready221=78;
    assert.equal(at(-12),90);
    assert.equal(at(-90),0);
    for(let i=1;i<=90;i++)assert.equal(at(-90-i),-i);
    zero=plane20(point(-10),2);
    assert.equal(at(-90),0);
    assert.equal(at(-165),-75);
    zero=null;
    assert.equal(at(-90),0);
    assert.equal(at(0),90);
    ori=null;assert.equal(displayArc221({pitch:0},100),null);
  `;
  Function('assert',code)(assert);
}
const THREE={};
Function('exports','module','!'+part(index,'function(t,e){"object"==typeof exports','const RoundedBoxGeometry='))(THREE,{});
const create=src=>Function('THREE',part(src,'function createThrower(){','// Fourbag • square')+';return createThrower()')(THREE);
const rig=create(index),base=create(old);
for(const handed of ['left','right']){
  rig.setAppearance('male',0,handed);
  base.setAppearance('male',0,handed);
  let clock=0,last=0;
  for(const deg of [0,-10,-25,-43,-55,-65,-80,-90,0,90]){
    for(let j=0;j<9;j++)rig.swing(Math.max(-1,Math.min(1,deg/43)),0,0,clock+=.03,0,0,{style17:{},anchor20:1,arc221:deg,velocity:0});
    const arm=rig.arm20(),v=arm.wrist.clone().sub(arm.shoulder);
    assert(Math.abs(arm.shoulder.distanceTo(arm.elbow)+arm.elbow.distanceTo(arm.wrist)-arm.length)<1e-5);
    const angle=Math.atan2(-v.z,-v.y)*180/Math.PI;
    if(deg<0)assert(angle<last-2,handed+' '+deg+' to '+angle);
    if(!deg)assert(Math.abs(angle)<2);
    if(deg===90)assert(arm.flex>83&&arm.flex<99);
    last=angle;
  }
  for(const reach of [-1,-.6,0,.5,1]){
    const motion={anchor20:1,style17:{},velocity:3,reach,roll:.3,twist:.1,drive18:.5,peak17:.9,energy:84};
    for(const body of [rig,base]){
      body.swing(reach,.3,.1,0,0,0,motion);
    }
    assert.deepEqual(rig.hand.toArray(),base.hand.toArray());
    for(const body of [rig,base])body.release17(motion,0,0);
    assert.deepEqual(rig.hand.toArray(),base.hand.toArray());
  }
}
console.log('PASS ready reference, optional pose, fixed limb lengths, continued backswing, relaxed return, both hands and exact launch positions');
