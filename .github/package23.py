"""Produce two separate, verified R23 downloads from the development checkout."""
from pathlib import Path
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED
import gzip,hashlib,re
public='install.php index.html phone.html accounts.php mysql.php phone.php live.php bag-art.php admin.html cabinet.html Start-Here.txt'.split()
engineering=Path('engineering')
def archive(label,files):
    target=Path('Fourbag-R23-'+label+'.zip')
    with ZipFile(target,'w') as z:
        for name,raw in sorted(files.items()):
            info=ZipInfo(name,(2026,12,30,23,45,0))
            info.external_attr=0o100644<<16
            z.writestr(info,raw,compress_type=ZIP_DEFLATED,compresslevel=6)
    with ZipFile(target) as z:
        assert z.testzip() is None and sorted(z.namelist())==sorted(files)
        assert all(z.read(name)==raw for name,raw in files.items())
    print(hashlib.sha256(target.read_bytes()).hexdigest()+'  '+str(target))
archive('Full-Install',{n:Path(n).read_bytes() for n in public})
viewer=Path('cabinet.html').read_text()
viewer,n=re.subn('<a id="adminLink".*?</header>', '<a id="adminLink" href="host/components.csv">Components</a><a href="host/wiring.svg">Wiring</a><a class="gold" href="mechanical/Fourbag-R23-Layout.svg">Drawing ↗</a></header>',viewer)
assert n==1
viewer=viewer.replace('Download the editable model, STEP assemblies, part list, dimensioned drawings and computer setup.','Open the mechanical and host folders alongside this viewer to inspect the designs and set up the computer.').replace('Engineering ZIP ↗','Get another copy ↗')
kit={'cabinet.html':viewer.encode()}
for p in engineering.rglob('*'):
    if not p.is_file() or any(x.startswith(('.','_')) for x in p.relative_to(engineering).parts):continue
    if p.suffix not in ('.md','.py','.json','.gz','.csv','.svg','.dxf'):continue
    name=p.relative_to(engineering).as_posix()
    if name.endswith('.step.gz'):
        kit[name[:-3]]=gzip.decompress(p.read_bytes())
    else:kit[name]=p.read_bytes()
assert sum(k.endswith('.step') for k in kit)==2
assert all(k in kit for k in ('host/README.md','host/components.csv','host/unit_host.py','host/wiring.svg','mechanical/Fourbag-R23-Layout.svg','mechanical/Fourbag-R23-Profiles.dxf','README.md','bench.csv'))
archive('Engineering',kit)
