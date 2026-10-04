from pathlib import Path
import json,xml.etree.ElementTree as E,re,subprocess,zipfile
r=Path(__file__).resolve().parents[1];ns='http://www.w3.org/2000/svg';xl='http://www.w3.org/1999/xlink';E.register_namespace('',ns);E.register_namespace('xlink',xl)
rows=json.loads((r/'source/manifest.json').read_text());by={row['file'][:-4]:row for row in rows}
positions={}
def pair(base,x,y):
 positions[base+'-desktop']=(x,y);positions[base+'-mobil']=(x+1540,y)
y1=180;pair('01-honig-startseite',100,y1);positions['10-designsystem-desktop']=(2200,y1);positions['11-user-flow-desktop']=(3740,y1);pair('03-geschenk-gestalten',5380,y1)
y2=y1+max(by[k]['height'] for k in positions)+220
for i,base in enumerate(['02-kastanienhonig','04-warenkorb','05-adresse-zahlung','06-bestellung-pruefen']):pair(base,100+i*2080,y2)
y3=y2+max(by[k]['height'] for k in positions if positions[k][1]==y2)+220
for i,base in enumerate(['09-kastanien-sammeln','07-abschluss','08-leerer-warenkorb','12-unsere-geschichte']):pair(base,100+i*2080,y3)
W=8460;H=y3+max(by[k]['height'] for k in positions if positions[k][1]==y3)+140

def add(root,key,x,y,label=True):
 row=by[key]
 if label:
  t=E.SubElement(root,'{'+ns+'}text',x=str(x),y=str(y-26),fill='#5D3A21',attrib={'font-family':'DM Sans','font-size':'18'});t.text=row['name']+' · '+str(row['width'])+' × '+str(row['height'])
 src=E.parse(r/'screens'/row['file']).getroot();idmap={el.get('id'):key+'-'+el.get('id') for el in src.iter() if el.get('id')}
 for el in src.iter():
  for k,v in list(el.attrib.items()):
   if k=='id':el.set(k,idmap[v])
   elif v.startswith('#') and v[1:] in idmap:el.set(k,'#'+idmap[v[1:]])
   elif 'url(#' in v:el.set(k,re.sub(r'url\(#([^)]*)\)',lambda m:'url(#'+idmap.get(m[1],m[1])+')',v))
 g=E.SubElement(root,'{'+ns+'}g',id=key,transform=f'translate({x} {y})')
 for el in src:g.append(el)
root=E.Element('{'+ns+'}svg',width=str(W),height=str(H),viewBox=f'0 0 {W} {H}')
E.SubElement(root,'{'+ns+'}rect',width=str(W),height=str(H),fill='#DDD7CD')
t=E.SubElement(root,'{'+ns+'}text',x='100',y='75',fill='#22150B',attrib={'font-family':'Libre Caslon Display','font-size':'45'});t.text='KASTANIENGOLD / HONIGSHOP + GESCHENKE / DESIGN 05'
for key,(x,y) in positions.items():add(root,key,x,y)
tmp=Path('/tmp/kg-master-v4.svg');E.ElementTree(root).write(tmp,encoding='utf-8',xml_declaration=True)
out=Path('/tmp/kg-master-v4-outlined.svg');subprocess.run(['inkscape',str(tmp),'--export-plain-svg','--export-text-to-path','--export-filename='+str(out)],check=True,capture_output=True);E.parse(out);(r/'Kastaniengold-Figma-Import.svg').write_bytes(out.read_bytes())
# Readable overview of three main routes, with the mobile honey landing between them.
keys=['01-honig-startseite-desktop','01-honig-startseite-mobil','03-geschenk-gestalten-desktop','09-kastanien-sammeln-desktop'];xs=[80,1620,2110,3650];ow=5170;oh=180+max(by[k]['height'] for k in keys)+80
ov=E.Element('{'+ns+'}svg',width=str(ow),height=str(oh),viewBox=f'0 0 {ow} {oh}');E.SubElement(ov,'{'+ns+'}rect',width=str(ow),height=str(oh),fill='#DDD7CD')
for key,x in zip(keys,xs):add(ov,key,x,180)
p=Path('/tmp/kg-overview-v4.svg');E.ElementTree(ov).write(p,encoding='utf-8',xml_declaration=True)
subprocess.run(['inkscape',str(p),'--export-type=png','--export-width=2200','--export-filename=/tmp/kg-overview-v4.png'],check=True,capture_output=True)
from PIL import Image
Image.open('/tmp/kg-overview-v4.png').load();(r/'Kastaniengold-Designuebersicht.png').write_bytes(Path('/tmp/kg-overview-v4.png').read_bytes())
tokens=json.loads((r/'Design-Tokens.json').read_text());tokens['version']='5.0';tokens['typography']['display'].update(size=76,lineHeight=82);tokens['typography']['displayMobile'].update(size=49,lineHeight=53);tokens['behavior']={'landingPage':'honig','honeySalesStart':2027,'chestnuts':'self-collection information; brown theme; no online sales or founder story','gifting':{'recipient':'self or friend; self by default','greetingCard':'optional; one per order; proposed free','messageMaxLength':240,'billing':'separate from recipient when sending to friend'},'checkout':'guest checkout; visible shipping and total; edit before final review','demo':'no orders, payments, email or persistent personal data'};tokens['logo']={'source':'assets/logo-original.png','unchanged':True};tokens['products']=[{'id':'kastanie','name':'Kastanienhonig','grams':500,'proposedPriceEUR':12.9},{'id':'bluete','name':'Blütenhonig','grams':500,'proposedPriceEUR':9.9},{'id':'duo','name':'Honigduo','grams':1000,'proposedPriceEUR':22.8},{'id':'geschenk','name':'Geschenkbox','grams':1000,'proposedPriceEUR':26.8}];(r/'Design-Tokens.json').write_text(json.dumps(tokens,ensure_ascii=False,indent=2));(r/'LIES-MICH.md').write_text((r/'source/README-content.md').read_text())
print('Master',round((r/'Kastaniengold-Figma-Import.svg').stat().st_size/1024**2,2),'MiB; views',len(rows))
