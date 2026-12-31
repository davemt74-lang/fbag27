"""Check the single-unit CAD export and its connection to the game and viewer."""
from pathlib import Path
import csv,json,re,gzip,xml.etree.ElementTree as ET
root=Path('engineering')
cad=root/'mechanical'
game=Path('index.html').read_text()
viewer=Path('cabinet.html').read_text()
for file in [cad/'Fourbag-R23-Layout.svg',root/'host/wiring.svg']:
    ET.parse(file)
assert 'unit23.render()' in game and 'unit23.bind()' in game and "locator=fourbagLocator(unit23.active)" in game
assert 'Verify each resting center.' in game and "unit23.active?'Fourbag.unit23.map.v1'" in game
assert 'id="unitRoles23"' in game and 'id="unitFill23"' in game
assert 'fourbag.unit/23' in Path('admin.html').read_text()
for alt in ('','-level'):
    base='Fourbag-R23'+alt
    mesh=json.loads((cad/('unit'+alt+'.json')).read_text())
    bom=list(csv.DictReader((cad/(base+'-BOM.csv')).open(encoding='utf-8-sig')))
    stats=json.loads((cad/(base+'-checks.json')).read_text())
    assert len(bom)==len(mesh['parts'])==stats['parts']==85
    assert {next(iter(r.values())) for r in bom}=={p['id'] for p in mesh['parts']}
    assert mesh['width']==36 and mesh['height']==80 and mesh['depth']==30
    assert stats['minimumFrameHeight']==1 and stats['shapeValidity'] and not stats['overlapCubicInches']
    assert [p['angle'] for p in stats['sweep']]==list(range(61,73))
    assert all(p['clearanceIn']>=1 and not p['overlapCubicInches'] for p in stats['sweep'])
    checks=stats['boardCamera']['checks']+stats['playerCamera']['checks']
    assert len(checks)==14 and not any(r['blockedBy'] for r in checks)
    shape=stats['STEP']
    assert shape['valid'] and shape['solids']==91 and shape['mmBounds'][3:]==[457.2,762,2032]
    step=gzip.decompress((cad/(base+'.step.gz')).read_bytes())
    assert step.startswith(b'ISO-10303-21;') and step.strip().endswith(b'END-ISO-10303-21;')
    if not alt:
        assert json.loads(re.search('const design=({.*?});',game).group(1))==mesh
    for p in mesh['parts']:
        assert max(p['f'])<len(p['v'])//3 and min(p['f'])>=0
        if not alt or p['group']=='Shelves':
            assert json.dumps(p['v'],separators=(',',':')) in viewer
    print('PASS',base,'STEP, 85 CAD items, 91 solids, 12 service positions, 14 optical checks and matching display geometry')
