// Run from repository root. Exercise the arithmetic and data embedded in production.
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict'),crypto=require('node:crypto');
const get=n=>fs.readFileSync(path.join(process.argv[2]||'.',n),'utf8');
const html=get('admin.html'),script=html.split('<script>')[1].split('</script>')[0];
new Function(script);
assert(html.includes("script-src 'sha256-"+crypto.createHash('sha256').update(script).digest('base64')+"'"));
assert(html.includes("frame-src 'self'"));
const blob=script.split(' const rows=')[1];
const cat=JSON.parse(blob.split(',cad=')[0]),cad=JSON.parse(blob.split(',cad=')[1].split(',offline=')[0]);
const tools=Function(script.slice(script.indexOf('function budgetTools(rows)'),script.indexOf('const builder=(()=>'))+';return budgetTools;')()(cat);
assert.deepEqual(cat,JSON.parse(get('engineering/builder/catalog.json')));
assert.equal(cad.length,85);
assert.equal(new Set(cat.map(r=>r.id)).size,46);
let expected=[
 ['pc','ir',206107,259768,439768],
 ['pi','ir',198658,250903,430903],
 ['pc','touch',251508,313795,493795],
 ['pi','touch',244059,304930,484930]
];
for(const [host,display,base,diy,total] of expected){
 for(const shelf of ['square','level']){
  let c={...tools.def(),host,display,shelf},x=tools.estimate(c);
  assert.equal(x.parts,base);assert.equal(x.diy,diy);assert.equal(x.total,total);
  assert.equal(x.listed+x.allow+x.quoted,x.parts);
  assert.equal(x.items.length,display==='ir'?43:42);
  assert.equal(x.items.filter(r=>r.group==='Cameras'&&r.basis==='Listed').length,2);
  assert.equal(Object.values(x.groups).reduce((n,v)=>n+v,0),base);
  assert.deepEqual(new Set(x.items.flatMap(r=>r.cad.split(' ').filter(Boolean))),new Set(cad.map(r=>r[0])));
  for(const r of x.items)assert(r.basis==='Listed'?r.source.startsWith('https://'):r.basis==='Allowance');
  assert.equal(tools.estimate(c,{laborHours:0,tax:0,freight:0,reserve:0}).total,base);
  c.prices.CAM1=100;c.qty.CAM2=0;c.extras=[{name:'test',price:2.25,qty:3}];
  x=tools.estimate(c);assert.equal(x.parts,base-7998+10000+675);
  assert.equal(x.excluded,1);assert.equal(x.quoted,10675)
 }
}
console.log('PASS 4 equipment choices × 2 shelf layouts, 85 CAD IDs per configuration, 46 catalog entries, price arithmetic, quantity changes, overrides, custom parts, CSP and sources.');
