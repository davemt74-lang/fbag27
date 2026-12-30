// Run with Node and a path to the candidate index.html.
const fs=require('node:fs'),assert=require('node:assert/strict');
const src=fs.readFileSync(process.argv[2]||'index.html','utf8');
const slice=(a,b)=>{const i=src.indexOf(a),j=src.indexOf(b,i);assert(i>0&&j>i,a);return src.slice(i,j)};
const evidence=Function(slice('const TARGETS=[','function geometryFor(angle)')+slice('const Rules=(()=>{','let geo,shot,target=')+slice('const shotEvidence22=(()=>{','function feedback22(id)')+'return shotEvidence22;')();
const make=(z,over={})=>({
 player:0,hand:'right',feet:15,angle:60,turn:1,bag:1,mode22:'practice',target:2,
 attempt22:'b'.repeat(24),quality22:{hz:44,gap:31},v:z<0?199:268,loft:38,omega:2,strength:85,
 review22:{group:'Classic|Right|Standard|centered',settings:{easy:false}},
 target22:{source:'inferred',zone:2},zone:z,firstZone21:z,summary17:{band:{state:'open'},brake:.1,thumbLag:5},
 a:{mode:'motion',x:.1,y:18,bank:-9},insight:{timing:12,style:'Realistic'},
 impact22:{first:{surfaces:z<0?['floor']:['shelf'],z:z<0?27:-6},surfaces:z<0?['floor']:['shelf'],changes:[]},...over
});
const rows=[2,2,2,-1,-1,-1].map(z=>make(z));
const original=JSON.stringify(rows);
const end=rows.at(-1);
const {compare,summary,phone}=evidence;
for(let n=1;n<=6;n++){
 const q=compare(rows[n-1],rows.slice(0,n));
 assert.equal(q.ready,n===6);assert.equal(q.cue.includes('mph'),n===6);
}
const dropped=make(-1,{v:0,strength:0,summary17:{drop20:true}}),hit=rows[0];
assert.equal(compare(hit,[dropped,hit]).miss.length,0);
assert.equal(compare(dropped,rows).ready,false);
assert(!compare(hit,[dropped,hit]).cue.includes('mph'));
assert.equal(summary(dropped).energyPct,0);
const damaged=make(2,{zone:-1});
assert.equal(compare(damaged,[damaged]).hit.length,1);
assert.equal(summary(damaged).firstPoints,1);
assert.equal(summary(damaged).latestPoints,0);
assert.match(compare(damaged,[damaged]).cue,/Landed on center/);
const other=make(1);
assert.equal(compare(other,[other]).reason,'other');
assert.equal(compare(other,[other]).hit.length,0);
assert.equal(compare(other,[other]).miss.length,0);
const required=make(2,{target22:{source:'required',zone:1}});
assert.equal(compare(required,[...rows,required]).reason,'other');
assert.equal(compare(required,[...rows,required]).group.length,0);
for(const over of [{player:1},{feet:12},{hand:'left'},{angle:62},{mode22:'ten'},
 {target22:{source:'required',zone:2}},{review22:{group:'Easy'}},{review22:{group:'trim'}},{review22:{group:'advanced'}},
 {insight:{style:'Assisted'}},{a:{mode:'touch'}},{review22:null}]){
 const r=make(2,over);assert.equal(compare(end,[r]).group.length,0);
}
for(const [over,reason] of [
 [{quality22:{hz:19,gap:10}},'signal'],[{quality22:{hz:59,gap:121}},'signal'],[{quality22:null},'missing'],
 [{impact22:{...end.impact22,cloth:true}},'collision'],[{impact22:{...end.impact22,forced:true}},'limit'],
 [{impact22:{...end.impact22,surfaces:['wood','floor']}},'board'],[{summary17:{brake:.53}},'brake'],
 [{summary17:{band:{state:'back'}}},'reverse'],[{v:0},'drop'],[{a:{mode:'touch'}},'touch']]){
 const r=make(-1,over),v=compare(r,[...rows,r]);assert.equal(v.reason,reason);assert(!v.ready);
 assert(!v.cue.includes('mph'));assert.equal(v.group.length,reason==='touch'?0:6,reason);
}
assert.equal(compare(end,Array(6).fill(rows).flat()).group.length,12);
assert.equal(phone(end,rows).energy,72);
assert.equal(phone(end,rows).wrist,-9);
assert.equal(phone(make(2,{a:{mode:'touch'}}),[]).wrist,null);
assert.equal(JSON.stringify(rows),original);
assert(!JSON.stringify(summary({...hit,profileId:'private',nonce:'private',name:'private',trace:'private'})).includes('private'));
assert.equal(summary({}),null);
console.log('PASS coach thresholds, mixed settings, 10 exclusions, first rest, revised score, wrist roll, squared energy, private export and immutability');
