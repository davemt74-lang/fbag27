// Project and validate a public turn from a deliberately overpopulated local model.
const fs=require('fs'),assert=require('node:assert/strict');
const s=fs.readFileSync(process.argv[2]||'index.html','utf8');
function cut(a,b,p=0){const i=s.indexOf(a,p),j=s.indexOf(b,i+1);assert(i>=0&&j>i);return s.slice(i,j)}
const hidden='test-local-private',canary={private22:hidden};
const host=Function('canary',`
const control='phone',feet=15,angle=60,bodies=[],cloneData=q=>JSON.parse(JSON.stringify(q)),
 history={start:'[]',gesture:false,target:2},relay={physical:null},$=()=>({checked:false});
let serial=0,liveShot;
`+cut('const Rules=(()=>{','let geo,shot,target=')+
cut('const stanceMath211=(()=>{','const line211=(()=>{')+
cut('const courtscape=(()=>{',' const title=v=>v?',s.indexOf('const courtscape=(()=>{'))+`return {clean}})();
const swing17=(()=>{`+cut(' function publicLaunch(s){',' let pickup=null;')+`return {publicLaunch,verify}})();
const game=Rules.create('astro',[{name:'Terry',sex:'female',hand:'left',kit:{wear:'jersey',build:'lean',color:'sky',...canary},line211:{x:-6,turn:2,...canary},...canary},{name:'Casey',sex:'male'}]);
Object.assign(game,{...canary,rehearsal:{type:'astro',astroSize:1,...canary},challenge:{setter:1,zs:[2],queue:[],...canary},venue:{name:'Court A',theme:'classic',venue:'Gym',brand:{mark:'HQ',accent:'sky',...canary},...canary}});
`+cut(' function snapshot(kind){',' function publish(kind,swing')+cut(' function verify(s){\n   const g=s?.g;',' function trackMove(phase)')+`
return {view:(kind,shot)=>{liveShot=shot;return snapshot(kind)},verify}
`)(canary);
const pose={reach:.1,roll:.2,twist:0,energy:87,velocity:1,peak17:.2,drive18:.5,...canary};
const sample={x:2,y:30,z:180,vx:1,vy:100,vz:-100,v:150,omega:3,pitch:0,bank:.3,releaseAt:.02,loft:38,tumble17:2,roll17:1,yaw17:.1,lead:.09,mobile:true,entry:pose,releaseGrip:pose,...canary};
let count=0;
for(const kind of ['idle','next','pass','review','state','throw']){
 for(const shot of [sample,{...sample,motion17:pose},{...sample,mobile:undefined,entry:undefined}]) {
  const v=host.view(kind,shot);assert(!JSON.stringify(v).includes(hidden));
  assert(host.verify(v));assert.deepEqual(v.g.people[0].kit,{wear:'jersey',build:'lean',color:'sky'});
  assert.deepEqual(v.g.people[0].line211,{x:-6,turn:2});
  assert.deepEqual(v.g.challenge,{setter:1,zs:[2],queue:[]});
  assert.deepEqual(v.g.rehearsal,{type:'astro',astroSize:1});
  assert.equal(v.g.venue.brand.mark,'HQ');assert.equal(v.g.people[0].name,'Terry');
  if(kind==='throw')assert.equal(v.launch.initial.vy,100);
  count++;
 }
}
console.log('PASS '+count+' spectator snapshots preserve public metadata and reject private canaries')
