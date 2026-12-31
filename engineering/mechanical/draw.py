"""R23 vector sheet and full-scale profile reference. Run after cabinet.py."""
from pathlib import Path
from math import cos,sin,radians,tan,atan2,hypot
from xml.sax.saxutils import escape
import json,ezdxf
from ezdxf import units
from ezdxf.enums import TextEntityAlignment
base=Path(__file__).resolve().parent
s=json.loads((base/'unit.json').read_text())
lev=json.loads((base/'unit-level.json').read_text())
p={r['id']:r for r in s['parts']}
def verts(part):
 a=part['v'];return list(zip(a[0::3],a[1::3],a[2::3]))
def hull(pts):
 pts=sorted(set(tuple(q) for q in pts))
 def cp(o,a,b):return (a[0]-o[0])*(b[1]-o[1])-(a[1]-o[1])*(b[0]-o[0])
 a=[];b=[]
 for seq,li in [(pts,a),(reversed(pts),b)]:
  for q in seq:
   while len(li)>=2 and cp(li[-2],li[-1],q)<=0:li.pop()
   li.append(q)
 return a[:-1]+b[:-1]
def profile(id,alt=False):
 item=next(k for k in lev['parts'] if k['id']==id) if alt else p[id]
 return hull([(q[1],q[2]) for q in verts(item)])
def box2(id,side=False):
 pts=[(v[int(side)],v[2]) for v in verts(p[id])]
 return min(a for a,b in pts),min(b for a,b in pts),max(a for a,b in pts),max(b for a,b in pts)
def outline(r):
 a,b,c,d=r;return [(a,b),(c,b),(c,d),(a,d)]
def rbox(id):return outline(box2(id))
def center(id):
 y,z,yy,zz=box2(id,True)
 return ((y+yy)/2,(z+zz)/2)
ang=radians(60)
Y,Z=s['pivot'][1:]
def rotate(pt):
 y,z=pt; a=radians(12)
 return (Y+(y-Y)*cos(a)-(z-Z)*sin(a),Z+(z-Z)*cos(a)+(y-Y)*sin(a))
locks=[(Y,Z),center('M07R'),rotate(center('M07R'))]
cheek=[(0,0),(30,0),(30,80),(0,80),(0,54),(3,51),(10,47),(10,34),(4,25),(0,22)]
slate='#112936';teal='#00796f';mint='#b7eee5';gold='#fbbd32';pale='#e7efee';line='#9bacad';paper='#fafbf8';orange='#b46524';grey='#647a81'
buf=['<svg xmlns="http://www.w3.org/2000/svg" width="1800" height="1280" viewBox="0 0 1800 1280" role="img"><title>Fourbag R23 | Single unit general arrangement</title>']
def path(pts,fill='none',stroke=slate,w=2,closed=True,dash=''):
 dash=' stroke-dasharray="'+dash+'"' if dash else ''
 d='M '+' L '.join('%.2f %.2f'%q for q in pts)+(' Z' if closed else '')
 buf.append(f'<path d="{d}" fill="{fill}" stroke="{stroke}" stroke-width="{w}" stroke-linecap="round" stroke-linejoin="round"{dash}/>')
def rect(x,y,w,h,col,stroke='none',sw=1):path(outline((x,y,x+w,y+h)),col,stroke,sw)
def seg(x,y,xx,yy,c=slate,w=1,dash=''):path([(x,y),(xx,yy)],'none',c,w,False,dash)
def circle(x,y,r,c,stroke='none',w=1):buf.append(f'<circle cx="{x}" cy="{y}" r="{r}" fill="{c}" stroke="{stroke}" stroke-width="{w}"/>')
def label(x,y,t,fs=20,col=slate,bold=False,anchor='start',angle=0):
 buf.append(f'<text x="{x}" y="{y}" font-family="DejaVu Sans,sans-serif" font-weight="{700 if bold else 400}" font-size="{fs}" fill="{col}" text-anchor="{anchor}" transform="rotate({angle} {x} {y})">{escape(t)}</text>')
def centertext(x,y,t,fs=19,c=slate):label(x,y,t,fs,c,True,'middle')
def node(x,y,i):
 circle(x,y,15,teal,paper,2);centertext(x,y+5,str(i),15,'white')
def dimh(l,r,y,datum,lab):
 for x in [l,r]:
  seg(x,datum,x,y+10,line,1.5);seg(x-5,y+6,x+5,y-6,teal,2)
 seg(l,y,r,y,teal,1.5);centertext((l+r)/2,y-9,lab,17,teal)
def dimv(x,t,b,datum,lab):
 for y in [t,b]:
  seg(datum,y,x-8,y,line,1.5);seg(x-5,y+6,x+5,y-6,teal,2)
 seg(x,t,x,b,teal,1.5);label(x-9,(t+b)/2,lab,17,teal,True,'middle',-90)
rect(0,0,1800,1280,paper);rect(0,0,1800,120,slate)
for j in range(4):path([(47+j*16,82),(55+j*16,82),(77+j*16,36),(69+j*16,36)],gold,'none')
label(143,66,'FOURBAG   /   SINGLE GAME UNIT',38,'white',True)
label(145,96,'R23     •     CABINET ASSEMBLY     /     DIMENSIONAL STUDY',17,mint,True)
label(1747,61,'GENERAL ARRANGEMENT',24,'white',True,'end')
label(1747,94,'01     /     INCHES     /     DO NOT SCALE',17,gold,True,'end')
for x,t in [(111,'01    FRONT'),(682,'02    SIDE SECTION'),(1174,'03    TARGET LAYOUT')]:
 label(x,173,t,22,teal,True)
seg(1115,160,1115,1140,line,1.2)
scale=10.5
def front(x,z):return (301+x*scale,1070-z*scale)
def side(y,z):return (690+y*scale,1070-z*scale)
def fp(q,*args,**kwargs):path([front(*v) for v in q],*args,**kwargs)
def sp(q,*args,**kwargs):path([side(*v) for v in q],*args,**kwargs)
def fbar(x1,x2,z1,z2,c):fp(outline((x1,z1,x2,z2)),c,slate,1)
for sign in [-1,1]:
 fbar(min(sign*18,sign*17.25),max(sign*18,sign*17.25),0,80,slate)
fbar(-17.25,17.25,0,54,pale)
fp(rbox('C09'),'#d5e4e2',grey,1)
for j in range(4):
 x=-4.68+2.072*j
 fp([(x,36.8),(x+1.19,36.8),(x+3.15,42.61),(x+1.96,42.61)],'#b6cfcb','none')
fp(rbox('C08'),'#cedbda',slate,1)
fp(rbox('D07'),slate,slate,1)
fp(rbox('D03'),'#234854',line,1.5)
centertext(301,368,'24 in  /  16:9',18,'white')
centertext(301,392,'DISPLAY',14,mint)
for k in (-1,1):
 circle(*front(14.4*k,65.5),15,slate,line,1.5)
 for j in range(-2,3):
  seg(*front(k*14.4-.96,65.5+j*.39),*front(k*14.4+.96,65.5+j*.39),line,1)
fp(rbox('V03'),'#05131a',grey,1.5)
circle(*front(0,76),5,teal,mint,1)
fp(rbox('V01'),slate,grey,1);fp(rbox('V02'),teal,slate,1)
for a in ['V5L','V5R']:fp(rbox(a),grey,slate,1)
for k in ['B03L','B03R']:fp(rbox(k),'#344d59',slate,1)
def face(x,r):return front(x,2.875+r*sin(ang))
path([face(*q) for q in [(-12,0),(12,0),(12,24),(-12,24)]],slate)
for a,b,c,d in [(0,0,0,8.59),(-.12,8.445,11.84,13.93),(.12,8.445,-11.84,13.93),(9,12.625,-.072,23.79),(-9,12.625,.072,23.79)]:
 seg(*face(a,b),*face(c,d),gold,6.5)
for i in range(1,6):
 fp(rbox('S'+str(i)),mint if i<4 else gold,'#81999a',1.3)
 z=box2('S'+str(i))[1]
 for k in ['L','R']:
  x,z0,x2,z2=box2(f'G{i}'+k);seg(*front(x,z0),*front(x,z),grey,2)
dimv(70,230,1070,111,'80.00')
dimh(112,490,1128,1074,'36.00')
dimh(175,427,773,811,'24.00')
for xx,z,n,dy in [(2,76,1,0),(11,65.5,2,0),(2,52.2,3,2),(12,8,4,5)]:
 x,y=front(xx,z);seg(x+2,y,531,y+dy,teal,1.5);node(544,y+dy,n)
# Section view. Omit right cheek skin to show the two locked positions.
sp(cheek,'none',line,1.8,True,'7 5')
for k in ['C03','C04','C05','C06','C07','C08','C09','C11','E01']:
 sp(profile(k),pale,slate,1.5)
for k in ['D01','D02','D04','V01','V03','V6L','V5L','V02','V04','E02','E04','E05','W01']:
 sp(profile(k),mint if k.startswith(('V','E')) else '#acc2c6',slate,1.3)
for k in ['B01','B02L']:
 sp(profile(k),slate if k=='B01' else '#b6c8ca',slate,1.25)
 sp([rotate(pt) for pt in profile(k)],'none',orange,1.6,True,'5 4')
for i in [1,3,4]:
 sp(profile('G'+str(i)+'L'),pale,slate,1.4)
 sp(profile('S'+str(i)),gold,slate,1.8)
 sp([rotate(pt) for pt in profile('S'+str(i))],'none',orange,1.25,True,'5 4')
for j,q in enumerate(locks):circle(*side(*q),5,teal if j<2 else orange,paper,1)
for y,z in [(6,2.875),(18,23.66)]:seg(*side(3.5,51),*side(y,z),teal,1.5,'5 4')
seg(*side(3.5,51),*side(12,13),teal,1,'2 4')
seg(*side(.7,76),*side(-6,74.54),teal,2)
label(620,304,'Player',15,teal,True)
label(857,279,'Exhaust',15,grey,True,'middle')
seg(*side(-2,0),*side(32,0),slate,1.5)
dimh(690,1005,1128,1074,'30.00')

label(848,475,'HEAD BAY',14,grey,True,'middle')
for x,y,n in [(23,63,5),(29.95,73,6),(17,20,7),(Y,Z,8)]:
 a,b=side(x,y);seg(a,b,1058,b,teal,1.5);node(1073,b,n)
label(867,706,'CAMERA',14,teal,True,'middle')
label(867,726,'SIGHTLINES',14,teal,True,'middle')
seg(808,541,820,541,orange,2,'6 4')
label(826,547,'72° service',15,orange,True)
seg(808,570,820,570,slate,2)
label(826,576,'60° play',15,slate,True)
# Right margin of the sheet.
label(1174,212,'Center marks on the 24 × 24 in board face',19,slate)
columns=[1174,1375,1472,1568,1662]
rect(1174,236,573,43,slate)
for i,title in enumerate(['SHELF','X','UP','SPAN','DEPTH']):
 label(columns[i]+6,264,title,15,'white',True)
for i,row in enumerate([('Lower left','−6.70','5.55','6.00','5.50'),('Lower right','6.70','5.55','6.00','5.50'),('Center','0.00','18.00','6.50','6.00'),('Upper left','−8.00','20.60','2.65','3.00'),('Upper right','8.00','20.60','2.65','3.00')]):
 if i%2==0:rect(1174,279+i*43,573,43,pale)
 for j,t in enumerate(row):label(columns[j]+6,307+i*43,t,17,slate,j==0)
label(1174,527,'X is measured from the vertical centerline.',17,grey)
label(1174,553,'UP follows the board from the lower playing edge.',17,grey)
label(1174,579,'Primary shelves are square to the board face.',17,teal,True)
label(1174,605,'The alternate STEP uses level landing plates.',17,grey)
seg(1174,631,1747,631,line,1.3)
label(1174,672,'04    COMPONENT KEY',22,teal,True)
for i,txt in enumerate(['Player camera · lens 76.00 above floor','24 in display · center 65.50 above floor','Board camera · lens 51.00 above floor','Manual retrieval · 1.00 under lowest frame','Removable computer tray · USB and LV power','Rear hatch · upper exhaust, lower intake','Upper locking pin · play and service ports','Square pivot bar · axis 9.199 back, 3.915 high']):
 y=718+i*47;node(1190,y-6,i+1);label(1220,y,txt,17,slate)
label(1174,1111,'Front face datum · 6.00 back, 2.875 above floor',17,teal,True)
seg(48,1168,1750,1168,slate,2)
label(52,1213,'CONCEPT ONLY',21,slate,True)
label(277,1213,'Test stability, pin retention, guards, optical coverage and thermal performance before fabrication.',19,slate)
label(52,1250,'FOURBAG   /   R23',15,teal,True)
label(277,1250,'STEP in millimeters    •    Profile DXF in inches    •    Screen, computer and peripheral housings are space reservations.',16,grey)
buf.append('</svg>')
(base/'Fourbag-R23-Layout.svg').write_text('\n'.join(buf))
# DXF profile reference, full scale in decimal inches.
doc=ezdxf.new('R2010',setup=True,units=units.IN)
doc.header['$MEASUREMENT']=0
doc.header['$INSUNITS']=1
m=doc.modelspace()
for name,color in [('OUTLINE',7),('PINPORT',1),('REFERENCE',8),('HARDWARE',4),('DIM',3),('MARKS',2),('TEXT',7)]:
 doc.layers.add(name,color=color)
def poly(pts,layer='OUTLINE',off=(0,0)):
 m.add_lwpolyline([(x+off[0],y+off[1]) for x,y in pts],close=True,dxfattribs={'layer':layer})
def note(x,y,t,h=.9):
 m.add_text(t,height=h,dxfattribs={'layer':'TEXT'}).set_placement((x,y))
def dim(base,p1,p2,angle=0):
 q=m.add_linear_dim(base,p1,p2,angle=angle,dimstyle='EZDXF',override={'dimtxt':.8,'dimasz':.6,'dimdec':4,'dimgap':.22,'dimexe':.36,'dimexo':.2},dxfattribs={'layer':'DIM'})
 q.render()
note(0,92,'FOURBAG   /   R23   /   1 : 1 INCH PROFILES',1.7)
note(0,89,'REFERENCE GEOMETRY ONLY   /   Verify joints, hole pattern and tolerances before fabrication.',.85)
for j in [0,1]:
 x=j*44
 poly(cheek,off=(x,0))
 for y,z in locks:m.add_circle((x+y,z),.215,dxfattribs={'layer':'PINPORT'})
 if j:m.add_circle((x+26,58),.5625,dxfattribs={'layer':'HARDWARE'})
 note(x,83,('C01L' if not j else 'C01R')+'   /   0.75 housing cheek')
 dim((x,-3),(x,0),(x+30,0))
 dim((x+33,0),(x+30,0),(x+30,80),90)
 for y,z in locks:note(x+2,z+1.45 if z<21 else z+2.55,'(%.4f, %.4f)'%(y,z),.56)
note(0,-7,'Cheek coordinates from front bottom. Three pin holes diameter 0.430, plus right side feed diameter 1.125.')
note(0,-10,'Front yellow inlay is a 0.330 wide x 24.250 long x 0.050 deep recess in the leading edge. See STEP.')
x=90
poly(outline((x,56,x+24,80)))
for j in range(1,6):
 xmin,zmin,xmax,zmax=box2('S'+str(j));r=(max(q[2] for q in verts(p['S'+str(j)])) - 2.875 - [5.5,5.5,6,3,3][j-1]*.5)/sin(ang)
 y=56+r
 m.add_line((x+12+xmin,y),(x+12+xmax,y),dxfattribs={'layer':'HARDWARE'})
for a,b,c,d in [(0,0,0,8.59),(-.12,8.445,11.84,13.93),(.12,8.445,-11.84,13.93),(9,12.625,-.072,23.79),(-9,12.625,.072,23.79)]:
 m.add_lwpolyline([(x+12+a,56+b),(x+12+c,56+d)],dxfattribs={'layer':'MARKS','const_width':.75})
note(x,83,'B01   /   0.75 playing panel')
dim((x,53),(x,56),(x+24,56))
dim((x+27,56),(x+24,56),(x+24,80),90)
note(x,49,'Yellow = line art, clip to face.',.7)
note(x,47,'Cyan = top of shelf joint.',.7)
for j,alt in enumerate([False,True]):
 off=(86+j*39,0)
 note(off[0],31,'LEVEL TRIAL' if alt else 'NORMAL TO FACE')
 for id in ['B01','B02L','S1','G1L','S3','G3L','S4','G4L']:
  poly(profile(id,alt),'OUTLINE' if id.startswith('B') else 'HARDWARE',off)
 poly([rotate(q) for q in profile('B01')],'REFERENCE',off)
 for y,z in locks:m.add_circle((off[0]+y,z),.215,dxfattribs={'layer':'PINPORT'})
 note(off[0],-3,'Projected side view.',.7)
note(86,-7,'Gussets 0.14 thick, two per target. Model envelopes omit fastener holes.')
note(86,-10,'Bottom face datum (6, 2.875), 60 deg play, 72 deg supported service position.')
from ezdxf import zoom
zoom.extents(m)
path2=base/'Fourbag-R23-Profiles.dxf'
doc.saveas(path2)
read=ezdxf.readfile(path2);audit=read.audit();assert not audit.errors
print('DXF',len(read.modelspace()),'entities,',read.header['$INSUNITS'],'inch, zero errors')
