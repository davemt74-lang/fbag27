"""Fourbag R23 concept assembly. Run with Python >=3.10 and CadQuery 2.7.
Edit the inch dimensions below, regenerate, and read the verification output.
Fixed physical cabinet only. Not a collision model or production drawing.
"""
import argparse, json, math, csv, os, gzip, pathlib, shutil
import cadquery as cq
from math import sin,cos,atan2,radians,degrees
from pathlib import Path
from OCP.BRepBndLib import BRepBndLib
from OCP.Bnd import Bnd_Box
P=argparse.ArgumentParser()
P.add_argument('--level',action='store_true',help='Alternate, level landing shelves at the same panel marks')
P.add_argument('--output',type=Path,default=Path(__file__).resolve().parent)
P.add_argument('--fast',action='store_true',help='Skip STEP round-trip and clash tests')
opt=P.parse_args()
base=opt.output
base.mkdir(parents=True,exist_ok=True)
U=25.4
W,D,H,T=36,30,80,.75
A=radians(60); travel=12
F=6; datum=1+3.75*cos(A)
R=2.5; pinR=21; tubeD=-2.25
PIV=(0,F+R*cos(A)-tubeD*sin(A),datum+R*sin(A)+tubeD*cos(A))
targets=[('Lower left',-6.7,5.55,6,5.5),('Lower right',6.7,5.55,6,5.5),
         ('Center shelf',0,18,6.5,6),('Upper left',-8,20.6,2.65,3),('Upper right',8,20.6,2.65,3)]
cams=[('Board',(0,3.5,51),(0,12,13)),('Player',(0,.7,76),(0,-174,38))]
screen=[0,.94,65.5]
sx=24*16/math.hypot(16,9);sz=sx*9/16
NAVY='#1b3041'; DEEP='#101c29'; GRAPH='#304656'; STEEL='#94a9b4'; DARK='#17252e'
TEAL='#32d9c0'; BLACK='#0e171d'; BLUE='#254d61'; YELLOW='#ffc940'; WHITE='#e8eeef'
CAB='Cabinet'; MNT='Mounts'; CMP='Computer'; BRD='Board'; SH='Shelves'; CM='Cameras'; DSP='Display'; WIR='Wiring'
def box(x,y,z,w,d,h):return cq.Solid.makeBox(w,d,h,(x-w/2,y-d/2,z-h/2))
def slab(x1,x2,y1,y2,z1,z2):return box((x1+x2)/2,(y1+y2)/2,(z1+z2)/2,x2-x1,y2-y1,z2-z1)
def cyl(x,y,z,r,L,axis='x'):
 a={'x':(1,0,0),'y':(0,1,0),'z':(0,0,1)}[axis]
 return cq.Solid.makeCylinder(r,L,tuple(q-L*b/2 for q,b in zip((x,y,z),a)),a)
def extr(poly,vec):
 loop=cq.Wire.makePolygon([cq.Vector(*p) for p in poly],close=True)
 return cq.Solid.extrudeLinear(loop,[],vec)
def side(x,points,thick):return extr([(x-thick/2,y,z) for y,z in points],(thick,0,0))
def cadpanel(shape):return shape.rotate((0,0,0),(1,0,0),60).translate((0,F,datum))
def loc(x,r,t=0):return (x,F+r*cos(A)-t*sin(A),datum+r*sin(A)+t*cos(A))
def panel(x,r,t,w,h,d):return cadpanel(box(x,r,t,w,h,d))
def pinpt(h,theta=60):return (PIV[1]+(h-R)*cos(radians(theta)),PIV[2]+(h-R)*sin(radians(theta)))
def combine(objects):return cq.Compound.makeCompound(objects)
def length(*values):return ' × '.join(f'{v:.4f}'.rstrip('0').rstrip('.') for v in values)
parts=[]
def add(group,tag,n,shape,color,stock,note='',alpha=None,move=False):
 assert tag not in {p['id'] for p in parts}
 assert shape.isValid(),tag
 rec={'id':tag,'name':n,'group':group,'color':color,'shape':shape,'stock':stock,'note':note,'cradle':move}
 if alpha:rec['alpha']=alpha
 parts.append(rec)
 return shape
L=W/2-T
print('Building fixed case and service module',flush=True)
# Open front, no base beneath the swinging frame. Angled cheeks flare toward the floor.
side_yz=[(0,0),(D,0),(D,H),(0,H),(0,54),(3,51),(10,47),(10,34),(4,25),(0,22)]
for hand,sign in [('L',-1),('R',1)]:
 x=sign*(L+T/2)
 g=side(x,side_yz,T).cut(box(sign*(L+.375),.025,66.625,.33,.05,24.25))
 if sign>0:g=g.cut(cyl(x,26,58,0.5625,1.5))
 for q in [pinpt(R),pinpt(pinR),pinpt(pinR,72)]:
  g=g.cut(cyl(x,*q,.215,1.5))
 # Front-illuminated guides on the inner wings are outside the cradle sweep.
 add(CAB,'C01'+hand,hand+' profile cheek',g,NAVY,'30 × 80 × 0.75 ply','Contour per DXF. Three pin ports Ø0.430. Reinforcement TBD.'+(' Extra Ø1.125 feed port 26 back and 58 high.' if sign>0 else '')+'')
 add(CAB,'C02'+hand,'Edge inlay '+hand,box(sign*(L+.375),.025,66.625,.33,.05,24.25),YELLOW,'0.33 × 24.25 × 0.05','Decorative strip on top face',move=False)
add(CAB,'C03','Roof',slab(-L,L,0,D,79.25,80),GRAPH,'34.5 × 30 × 0.75 ply')
add(CAB,'C04','Rear spine',slab(-L,L,22.5,23.25,0,54),DEEP,'34.5 × 54 × 0.75 ply')
add(CAB,'C05','Back closeout',slab(-L,L,29.25,30,0,54),NAVY,'34.5 × 54 × 0.75 ply')
add(CAB,'C06','Rear floor stretcher',slab(-L,L,23.25,29.25,0,T),GRAPH,'34.5 × 6 × 0.75 ply')
add(CAB,'C07','Head floor',slab(-L,L,0,30,54,54.75).cut(cyl(0,2.4,54.375,.435,1.2,'z')),NAVY,'34.5 × 30 × 0.75 ply','Board camera lead Ø0.870 with bushing')
# Rear infill slopes into the top edge of the board. 1/8 in gap to swinging panel.
yt,zt=loc(0,24)[1:]
add(CAB,'C08','Upper deflector',side(0,[(yt+.125,zt+.375),(22.5,zt+3),(22.5,zt+2.75),(yt+.125,zt+.125)],2*L),GRAPH,'34.5 wide / miter ends','Transition to vertical spine. Confirm deflection and retrieval on prototype.')
# Subtle graphic inlays. Both are non-structural layers on the impact lining.
add(CAB,'C09','Impact pad',slab(-L,L,22.125,22.5,27,53.95),NAVY,'34.5 × 26.95 × 0.375 foam','Test impact, rebound and color contrast before production')
def mark(x,z,s,y):
 b=[extr([(x+(w+i*1.48)*s,y,z+t*s) for w,t in [(0,0),(.85,0),(2.25,4.15),(1.4,4.15)]],(0,.012,0)) for i in range(4)]
 return combine(b)
add(CAB,'C10','Four slashes',mark(-4.68,36.8,1.4,22.113),GRAPH,'Printed graphic','Low contrast mark')
# Ventilated rear-hinged service cover, inside side panels, clear of the electronics.
hatch=slab(-16.7,17,29.25,30,54.875,79.125)
for z in [57,76]:
 for x in [-11,-7,-3,1,5,9]:
  for i in [-.72,-.24,.24,.72]:
   hatch=hatch.cut(box(x,29.625,z+i,3,1,.22))
add(CAB,'C11','Hinged rear service cover',hatch,GRAPH,'33.7 × 24.25 × 0.75 ply','Two 24-slot vent banks. Guard vents against ingress. Latch on right from front.')
for i,z in enumerate([60,74]):
 add(MNT,'H0'+str(i+1),'Concealed hinge axle '+str(i+1),cyl(-16.976,29.76,z,.21,3,'z'),STEEL,'Ø0.42 × 3','Rear hinge envelope only. Select hinge throw after door prototype.')
add(MNT,'H03','Service cam latch',cyl(15.6,29.13,66.5,.55,.24,'y'),STEEL,'Ø1.1 × 0.24','Inside envelope, lock key details TBD')
# Fixed-head display, speakers and controller.
guard=slab(-L,L,.12,.37,54.75,79.25)
for sign in [-1,1]:
 for i in [-2,-1,0,1,2]:
  guard=guard.cut(box(sign*14.4,.245,65.5+i*.39,2.25-.22*abs(i),.45,.15))
guard=guard.cut(box(0,.245,76.08,1.6,.45,1.35))
add(DSP,'D01','Protective screen',guard,'#93cad0','34.5 × 24.5 × 0.25 polycarbonate','Vented shield. Check touch-through, lens port and impact protection against actual hardware.',.14)
add(DSP,'D02','Display body',box(0,1.945,65.5,22.1,1.97,13.25),BLACK,'22.1 × 13.25 × 1.97','24 in 16:9 nominal. Replace placeholder with vendor model and hole spacing.')
add(DSP,'D03','Active display 24 in',box(0,.95,65.5,sx,.02,sz),BLUE,length(sx,sz,.02),'Active plane y=0.94')
add(DSP,'D04','Display rail',box(0,3.43,65.5,2*L,1,3),GRAPH,'34.5 × 3 × 1','Screen mount envelope. Verify selected display fasteners.')
mask=slab(-L,L,.52,.77,54.75,79.25)
mask=mask.cut(box(0,.645,65.5,21.15,.5,12.15)).cut(box(0,.645,76,4.5,.5,2.25))
for k,s in [('L',-1),('R',1)]:
 mask=mask.cut(cyl(s*14.4,.645,65.5,1.5,.55,'y'))
 add(DSP,'D05'+k,k+' speaker',cyl(s*14.4,1.82,65.5,1.46,2.1,'y'),DARK,'Ø2.92 × 2.1','Driver envelope. Audio board and isolators TBD.')
 add(DSP,'D06'+k,k+' speaker surround',cyl(s*14.4,.585,65.5,1.48,.15,'y').cut(cyl(s*14.4,.585,65.5,1.34,.25,'y')),STEEL,'OD 2.96 · ID 2.68 · depth 0.15','Decorative ring')
add(DSP,'D07','Front mask',mask,NAVY,'34.5 × 24.5 × 0.25 sheet','Apertures for player lens, screen and speakers')
add(DSP,'D08','Brand tabs',mark(-14.35,74,.81,.508),YELLOW,'Printed graphic')
add(DSP,'D09','Status window',box(0,.485,56.4,9,.07,.18),TEAL,'9 × 0.18 × 0.07','Reserved indicator diffuser')
# Both camera modules fit the same 90 × 36 × 40 mm allocation, plus lens.
for j,(label,eye,tgt) in enumerate(cams):
 y,z=tgt[1]-eye[1],tgt[2]-eye[2]
 th=degrees(atan2(-z,-y))
 def moved(s):return s.rotate((0,0,0),(1,0,0),th).translate(eye)
 add(CM,'V0'+str(1+2*j),label+' camera',moved(box(0,.25+20/U,0,90/U,40/U,36/U)),BLACK,'90 × 36 × 40 mm','UVC envelope. Optical axis is local −Y.')
 add(CM,'V0'+str(2+2*j),label+' lens',moved(cyl(0,.125,0,.39,.25,'y')),TEAL,'Ø0.78 × 0.25','Lens center XYZ '+length(*eye))
# U-cradle plates on each side mount the housings. Plate centerline through local optic axis.
for j,(label,eye,tgt) in enumerate(cams):
 y,z=tgt[1]-eye[1],tgt[2]-eye[2]
 angle=atan2(-z,-y)
 cy=eye[1]+cos(angle);cz=eye[2]+sin(angle)
 for k,s in [('L',-1),('R',1)]:
  add(CM,'V'+str(5+j)+k,label+' mount '+k,slab(s*(90/U/2+.075)-.075,s*(90/U/2+.075)+.075,cy-.44,cy+.44,cz-.3,54 if j==0 else 79.25),STEEL,length(.15,.88,(54 if j==0 else 79.25)-cz+.3),'Pair of adjustable camera ears. Fastener holes pending camera selection.')
print('Placing electronics',flush=True)
# Rear service tray, low voltage only. No exposed mains system.
add(CMP,'E01','Removable electronics tray',slab(-L,L,17,29,61,61.25),STEEL,'34.5 × 12 × 0.25','Slidable mounting envelope. Confirm actual heat dissipation and grounding.')
add(CMP,'E02','Interchangeable host',box(-5,23,61.25+30/U,150/U,150/U,60/U),TEAL,'150 × 150 × 60 mm','Largest envelope. 120 × 95 × 55 mm Pi case fits inside. Fit one platform only.')
add(CMP,'E03','Powered USB hub',box(3,23,61.25+.68,5,2.6,1.36),GRAPH,'5 × 2.6 × 1.36','Two cameras plus local service')
add(CMP,'E04','Low voltage distribution',box(10,23,62.25,5.5,4,2),YELLOW,'5.5 × 4 × 2','Isolated, certified external DC supply. Select a compatible power tree after load tests.')
add(CMP,'E05','Fan reservation',cyl(1,28.66,76,1.57,1.18,'y'),BLACK,'Ø3.14 × 1.18','Rear exhaust reference. Size against actual temperature and pressure loss.')
add(WIR,'W01','Signal raceway',box(-12,13.04,61.85,1.15,17.6,1.2),BLUE,'17.6 × 1.15 × 1.2','USB and video. Leave a bend loop at each end.')
add(WIR,'W02','DC raceway',box(13.5,13.04,61.85,1.15,17.6,1.2),YELLOW,'17.6 × 1.15 × 1.2','Separate low-voltage feed. Final strain relief after selection.')
add(WIR,'W03','Service harness',box(0,18.2,61.74,22,.8,.98),DEEP,'22 × 0.8 × 0.98','Header loom. Reserve slack for tray removal.')
print('Building suspended cradle',flush=True)
add(BRD,'B01','Game face',panel(0,12,-.375,24,24,.75),NAVY,'24 × 24 × 0.75 ply','Front lower datum y=6 z=2.875; 60° playing angle',move=True)
for k,s in [('L',-1),('R',1)]:
 stile=box(s*11.75,12,-2.25,.5,24,3)
 for h in [R,pinR]:stile=stile.cut(cyl(s*11.75,h,-2.25,.215,1))
 add(BRD,'B02'+k,k+' frame stile',cadpanel(stile),GRAPH,'24 × 3 × 0.5','Through holes Ø0.430 at 2.5 and 21, centered on 3 inch face',move=True)
 add(BRD,'B03'+k,k+' sloped infill wing',panel(s*(12+2.5625),12,-.25,5.125,24,.5),DEEP,'5.125 × 24 × 0.5 ply','Removable wing. 1/8 in clearance to fixed side.',move=True)
 add(BRD,'B04'+k,k+' wing edge guide',panel(s*16.6,12,.009,.13,22,.018),GRAPH,'22 × 0.13','Printed inlay',move=True)
for k,h in [('B',.25),('T',23.75)]:
 add(BRD,'B05'+k,'Back frame rail '+k,panel(0,h,-2.25,23,.5,3),GRAPH,'23 × 3 × 0.5','Between stiles',move=True)
# A square torque bar with integral bored end blocks shares a single axis with the trunnions.
tube=box(0,R,-2.25,23,1,1).cut(box(0,R,-2.25,23.4,.79,.79))
add(MNT,'M01','Square pivot bar',cadpanel(tube),STEEL,'1 × 1 × 0.105 wall × 23 steel tube','Torque bar, verify load and bushing fit',move=True)
for k,s in [('L',-1),('R',1)]:
 add(MNT,'M02'+k,k+' pivot insert',cadpanel(box(10.85*s,R,-2.25,1.3,.786,.786).cut(cyl(10.85*s,R,-2.25,.20,1.4))),GRAPH,'0.786 × 0.786 × 1.3','Bar receiver. Nominal tapped/retained socket Ø0.4. Retention detail TBD.',move=True)
 add(MNT,'M03'+k,k+' lock block',cadpanel(box(10.95*s,pinR,-2.25,1.1,1.75,1.75).cut(cyl(10.95*s,pinR,-2.25,.2,1.2))),STEEL,'1.1 × 1.75 × 1.75','Reinforce the upper lock sockets',move=True)
 for j,h in enumerate([R,pinR]):
  y,z=pinpt(h)
  pin='pivot' if j==0 else 'service lock'
  add(MNT,'M'+str(4+j*3).zfill(2)+k,k+' '+pin+' bushing',cyl(14.5625*s,y,z,.625,5.125).cut(cyl(14.5625*s,y,z,.211,5.25)),STEEL,'OD 1.25 × ID 0.422 × 5.125','Between frame and side, provision 1/8 in shim stack',move=True)
  add(MNT,'M'+str(5+j*3).zfill(2)+k,k+' '+pin+' shaft',cyl(14.09375*s,y,z,.1875,7.3125),GRAPH,'Ø0.375 × 7.3125','Removable lock pin for upper pair. Lower pair captive. Retainers TBD.',move=j==0)
  add(MNT,'M'+str(6+j*3).zfill(2)+k,k+' '+pin+' button',cyl(17.875*s,y,z,.2075,.25),YELLOW if j else STEEL,'Ø0.415 × 0.25','Flush pin end. Housing and retention still to be engineered.',move=j==0)
# Registration art follows Fourbag R22.2, clipped to the 24 inch face.
stripes=[(0,0,0,8.59)]
for s in [-1,1]:stripes +=[(-.12*s,8.445,11.84*s,13.93),(9*s,12.625,-.072*s,23.79)]
graphic=None
for x,r,xx,rr in stripes:
 a=degrees(atan2(rr-r,xx-x));l=math.hypot(rr-r,xx-x)
 strip=box(0,0,.004,l,.75,.008).rotate((0,0,0),(0,0,1),a).translate(((x+xx)/2,(r+rr)/2,0))
 graphic=strip if graphic is None else graphic.fuse(strip)
graphic=graphic.intersect(box(0,12,0,24,24,.1)).clean()
add(BRD,'B06','Yellow registration marks',cadpanel(graphic),YELLOW,'0.75 wide print','Validate camera map against yellow ink. Graphic thickness shown only for visibility.',move=True)
# Front faces of shelves accept both normal and alternate horizontal target layouts.
plate_list=[];shelf_points=[]
for i,(name,x,h,w,d) in enumerate(targets):
 t=.1875 if i>2 else .25
 y,z=loc(0,h)[1:]
 def basis(q,p):
  # q measures projection from the upper joint, p is positive down across the heel.
  if opt.level:return y-q,z-p
  return y-q*sin(A)-p*cos(A),z+q*cos(A)-p*sin(A)
 def fromface(p):return p/math.tan(A) if opt.level else 0
 plate=side(x,[basis(0,0),basis(d,0),basis(d,t),basis(fromface(t),t)],w)
 plate_list.append(plate)
 shelf_points.append([x,*basis(d/2,0)])
 add(SH,'S'+str(i+1),name+' landing plate',plate,YELLOW if i>2 else STEEL,length(w,d,t),'Rising 30°, square to face.' if not opt.level else 'Level alternative; rear bevel at 60°.',move=True)
 for k,s in [('L',-1),('R',1)]:
  deep=min(d*.64,2.2)
  cheek=side(x+s*(w/2-.49),[basis(fromface(t),t),basis(d*.76,t),basis(fromface(deep)+.28,deep),basis(fromface(deep),deep)],.14)
  add(SH,'G'+str(i+1)+k,k+' '+name+' gusset',cheek,GRAPH,'0.14 plate / DXF profile','Pair under plate. Test effective landing area, then detail fixings.',move=True)

def nd(q):return [round(float(t),5) for t in q]
def bbox(shape):
 b=Bnd_Box();BRepBndLib.AddOptimal_s(shape.wrapped,b,False,False)
 return list(b.Get())
def model():
 attrs={'units':'in','origin':'front center at floor. X right, Y rearward, Z up','play':60,'service':72,
 'width':W,'depth':D,'height':H,'face':[0,F,round(datum,6)],'pivot':nd(PIV),
 'servicePins':['M08L','M08R','M09L','M09R'],'screen':screen,'active':[round(sx,5),round(sz,5)],
 'cameras':[{'name':label,'lens':eye,'aim':target} for label,eye,target in cams],
 'targetTopCenters':[nd(x) for x in shelf_points],'shelfPitch':0 if opt.level else 30,'parts':[]}
 for p in parts:
  shape=p['shape']
  vertices,faces=shape.tessellate(.015,.27)
  vs=[round(float(v),5) for point in vertices for v in point.toTuple()]
  fs=[v for tri in faces for v in tri]
  attrs['parts'].append({**{k:p[k] for k in ['id','name','group','color','cradle','alpha'] if k in p},'v':vs,'f':fs})
 return attrs
suffix='-level' if opt.level else ''
dname='Fourbag-R23'+suffix
(base/('unit'+suffix+'.json')).write_text(json.dumps(model(),separators=(',',':'),ensure_ascii=False),encoding='utf8')
with open(base/(dname+'-BOM.csv'),'w',newline='',encoding='utf-8-sig') as f:
 out=csv.writer(f);out.writerow(['Part','Group','Description','Qty','Stock or envelope (in unless marked mm)','Notes'])
 for p in parts:out.writerow([p['id'],p['group'],p['name'],1,p['stock'],p['note']])
print('Generated mesh and BOM',len(parts),'parts',flush=True)
if opt.fast:quit()

def detect(parts,service=False):
 shapes=[p['shape'] for p in parts]
 bb=[bbox(s) for s in shapes];hits=[]
 for i,s in enumerate(shapes):
  for j in range(i):
   if service and parts[i]['cradle']==parts[j]['cradle']:continue
   if all(min(bb[i][a+3],bb[j][a+3])-max(bb[i][a],bb[j][a])>1e-6 for a in range(3)):
    v=s.intersect(shapes[j]).Volume()
    if v>1e-6:hits.append([parts[i]['id'],parts[j]['id'],round(v,7)])
 return hits
def measure():
 overlap=detect(parts)
 print('Clashes',overlap,flush=True)
 report={'variant':'level' if opt.level else 'normal','parts':len(parts),'shapeValidity':True,'overlapCubicInches':overlap}
 report['boardGeometry']={'tiltDeg':60,'lipFromFloor':round(datum,5),'targetCenters':list(map(nd,shelf_points)),'pitchFromHorizontalDeg':0 if opt.level else 30,'pivot':nd(PIV)}
 allparts=combine([p['shape'] for p in parts]);report['box']=nd(bbox(allparts))
 low=min(bbox(p['shape'])[2] for p in parts if p['cradle'])
 assert abs(low-1)<1e-5
 report['minimumFrameHeight']=round(low,5)
 report['sweep']=[]
 # Analyze the kinematics after removing upper pins. Check discrete steps and exact lower bound.
 pp=(1,*PIV[1:])
 for step in range(1,travel+1):
  pose=[dict(p,shape=p['shape'].rotate(PIV,pp,step)) if p['cradle'] else p for p in parts if not p['id'].startswith(('M08','M09'))]
  upright=[p['shape'] for p in pose if p['cradle']]
  low=min(bbox(s)[2] for s in upright)
  assert low>=1-1e-6
  found=detect(pose,True)
  print('Service at',60+step,round(low,5),found,flush=True)
  report['sweep'].append({'angle':60+step,'clearanceIn':round(low,5),'overlapCubicInches':found})
 # Test whether sight lines from the optical center to all marks meet intervening solids.
 # Transparent glass and the camera's own body are excluded.
 def rays(j,samples):
  name,eye,target=cams[j]
  d=cq.Vector(*target)-cq.Vector(*eye);n=d.normalized();right=cq.Vector(1,0,0);up=n.cross(right)
  results=[]
  for label,end in samples:
   diff=cq.Vector(*end)-cq.Vector(*eye);depth=diff.dot(n)
   assert depth>0
   ax=degrees(atan2(diff.dot(right),depth));ay=degrees(atan2(diff.dot(up),depth))
   blockers=[]
   edge=cq.Edge.makeLine(cq.Vector(*eye)+diff.normalized()*.01,cq.Vector(*end)-diff.normalized()*.05)
   for p in parts:
    if p['id'] in ('D01','B06','C10') or p['group']==CM:continue
    if p['shape'].intersect(edge).Edges():blockers.append(p['id'])
   results.append({'point':label,'target':nd(end),'axisOffsetsDeg':nd((ax,ay)),'blockedBy':blockers})
  return {'camera':name,'lens':eye,'lookAt':target,'minHFOV':round(2*max(abs(q['axisOffsetsDeg'][0]) for q in results),2),'minVFOV':round(2*max(abs(q['axisOffsetsDeg'][1]) for q in results),2),'checks':results}
 points=[('corner '+str((x,h)),loc(x,h)) for x in [-12,12] for h in [0,24]]
 points +=[(target[0],shelf_points[i]) for i,target in enumerate(targets)]
 points +=[('Floor center',(0,2,.01))]
 report['boardCamera']=rays(0,points)
 pts=[('Player '+str(x)+' in / '+str(z)+' in',(x,-174,z)) for z in [0,76] for x in [-27,27]]
 report['playerCamera']=rays(1,pts)
 print('Optics',[(key,[(q['point'],q['blockedBy']) for q in report[key]['checks'] if q['blockedBy']]) for key in ('boardCamera','playerCamera')],flush=True)
 return report
report=measure()
(base/(dname+'-checks.json')).write_text(json.dumps(report,indent=2)+'\n')
if report['overlapCubicInches'] or any(p['overlapCubicInches'] for p in report['sweep']):raise SystemExit('Resolve clashes before exporting.')
for k in ('boardCamera','playerCamera'):
 assert not any(q['blockedBy'] for q in report[k]['checks'])
 print(k,'minimum HFOV/VFOV',report[k]['minHFOV'],report[k]['minVFOV'])
assy=cq.Assembly(name=dname)
for p in parts:
 shape=p['shape'].scale(U)
 color=cq.Color(*(int(p['color'][j:j+2],16)/255 for j in (1,3,5)),p.get('alpha',1))
 assy.add(shape,name=p['id']+' '+p['name'],color=color)
dest=base/(dname+'.step')
assy.export(str(dest),mode='default')
s=cq.importers.importStep(str(dest)).val()
print('Round trip',len(s.Solids()),bbox(s),flush=True)
assert s.isValid()
assert all(abs(a-b*U)<.005 for a,b in zip(bbox(s),report['box']))
report['STEP']={'mmBounds':nd(bbox(s)),'solids':len(s.Solids()),'valid':True}
(base/(dname+'-checks.json')).write_text(json.dumps(report,indent=2)+'\n')
with gzip.open(str(dest)+'.gz','wb') as f:f.write(dest.read_bytes())
