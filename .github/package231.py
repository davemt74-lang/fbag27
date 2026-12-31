from pathlib import Path
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED
import hashlib
names='install.php index.html phone.html accounts.php mysql.php phone.php live.php bag-art.php admin.html cabinet.html Start-Here.txt'.split()
path=Path('Fourbag-R23.1-Full-Install.zip')
with ZipFile(path,'w') as z:
 for name in sorted(names):
  info=ZipInfo(name,(2026,12,30,23,50,0))
  info.external_attr=0o100644<<16
  z.writestr(info,Path(name).read_bytes(),compress_type=ZIP_DEFLATED,compresslevel=6)
with ZipFile(path) as z:
 assert z.testzip() is None and len(z.namelist())==11
 assert all(z.read(n)==Path(n).read_bytes() for n in names)
print(hashlib.sha256(path.read_bytes()).hexdigest()+'  '+str(path))
