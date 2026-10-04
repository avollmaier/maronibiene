from pathlib import Path
import re,json,math,subprocess,xml.etree.ElementTree as ET
from io import BytesIO
from PIL import Image as PILImage
import numpy as np
import html as htmlmod
from reportlab.lib import colors
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.enums import TA_LEFT
from reportlab.lib.pagesizes import A4,landscape
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import SimpleDocTemplate,Paragraph,Spacer,PageBreak,Table,TableStyle,KeepTogether,Image
from reportlab.pdfgen import canvas
from reportlab.lib.utils import ImageReader
from xml.sax.saxutils import escape

r=Path(__file__).resolve().parents[1];base=r.parent;out=r/'docs';out.mkdir(parents=True,exist_ok=True)
pdfmetrics.registerFont(TTFont('DM',str(r/'fonts/DMSans-Regular.ttf')))
pdfmetrics.registerFont(TTFont('DM-Medium',str(r/'fonts/DMSans-Medium.ttf')))
pdfmetrics.registerFont(TTFont('Caslon',str(r/'fonts/LibreCaslonDisplay-Regular.ttf')))
pdfmetrics.registerFontFamily('DM',normal='DM',bold='DM-Medium',italic='DM',boldItalic='DM-Medium')
ink=colors.HexColor('#22150B');muted=colors.HexColor('#756858');gold=colors.HexColor('#A8752B');line=colors.HexColor('#D7C8B1');cream=colors.HexColor('#F2EBDD')
styles={
 'body':ParagraphStyle('body',fontName='DM',fontSize=10.5,leading=15.5,textColor=ink,spaceAfter=10),
 'small':ParagraphStyle('small',fontName='DM',fontSize=8.5,leading=12,textColor=muted,spaceAfter=7),
 'h1':ParagraphStyle('h1',fontName='Caslon',fontSize=31,leading=33,textColor=ink,spaceBefore=10,spaceAfter=18,keepWithNext=True),
 'h2':ParagraphStyle('h2',fontName='Caslon',fontSize=21,leading=25,textColor=ink,spaceBefore=16,spaceAfter=10,keepWithNext=True),
 'h3':ParagraphStyle('h3',fontName='DM-Medium',fontSize=11,leading=15,textColor=ink,spaceBefore=13,spaceAfter=8,keepWithNext=True),
 'cell':ParagraphStyle('cell',fontName='DM',fontSize=9,leading=12.8,textColor=ink,spaceAfter=0),
 'bullet':ParagraphStyle('bullet',fontName='DM',fontSize=10,leading=14.5,textColor=ink,leftIndent=12,firstLineIndent=-10,spaceAfter=7),
}
def safe(t):
 t=t.replace('—','-').replace('–','-').replace('\u2011','-')
 t=escape(t)
 t=re.sub(r'\[([^]]+)\]\((https?://[^)]+)\)',r'<link href="\2" color="#805521">\1</link>',t)
 t=re.sub(r'`([^`]+)`',r'\1',t)
 return t.replace('\n','<br/>')
def P(t,k='body'):return Paragraph(safe(t),styles[k])
def report_footer(c,d):
 W,H=A4;c.setStrokeColor(line);c.line(44,35,W-44,35);c.setFillColor(muted);c.setFont('DM',8);c.drawString(44,22,'Kastaniengold | Texte & Abschlussprüfung | V5 | 28.09.2026');c.drawRightString(W-44,22,str(d.page))
def table(rows):
 cols=len(rows[0]);widths=[125,190,192] if cols==3 else [103,404]
 t=Table([[P(cell,'cell') for cell in row] for row in rows],colWidths=widths,repeatRows=1,hAlign='LEFT')
 t.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,0),cream),('VALIGN',(0,0),(-1,-1),'TOP'),('LINEBELOW',(0,0),(-1,0),.6,line),('LINEBELOW',(0,1),(-1,-1),.25,line),('LEFTPADDING',(0,0),(-1,-1),8),('RIGHTPADDING',(0,0),(-1,-1),8),('TOPPADDING',(0,0),(-1,-1),8),('BOTTOMPADDING',(0,0),(-1,-1),8)]));return t

story=[Image(str(r/'assets/logo-original.png'),width=118,height=88,kind='proportional'),Spacer(1,12),P('Die Geschichte und die Texte.\nDer Stand vor der Entwicklung.','h1'),P('Version 5 | 28. September 2026','small'),P('Die Texte sind im Entwurf überarbeitet. Honig und Geschenksets bleiben im Vordergrund. Eure ausführliche Geschichte bekommt eine eigene Ansicht; die Startseite führt mit einer kurzen Fassung dorthin.'),P('Die Gestaltung und die zentralen Kaufwege sind für die Entwicklung vorbereitet. Vor dem echten Verkauf fehlen noch verbindliche Produktdaten, Preise, Lieferbedingungen und die technische Bestellabwicklung.'),P('Was sich geändert hat','h2')]
for t in ['Alois’ Kindheit mit Bienen, sein langjähriger Wunsch und euer gemeinsamer Beginn 2026 bilden den roten Faden.','Der Lernprozess und die Arbeit am Bienenvolk bekommen mehr Raum. Hörmsdorf, Altenbach und die Kastanienfläche bleiben konkret benannt.','Produkt- und Geschenktexte erklären Geschmack, Inhalt und den nächsten Schritt. Austauschbare Werbesätze wurden ersetzt.','22 Ansichten und 48 Layoutprüfungen; beide Kaufwege mit Mengen, Karte, Adressen und Formularfehlern geprüft.']:
 story.append(P('• '+t,'bullet'))
story += [P('In diesem Dokument','h2'),P('1. Die vollständige Geschichte\n2. Produkttexte\n3. Sprachliche Änderungen und Prüfung\n4. Aufgaben und offene Angaben für die Entwicklung'),PageBreak(),P('Unsere Geschichte','h1')]
js=(r/'source/shop-v4.js').read_text();html=re.search(r'function about\(\)\{return `(.*?)`\}',js,re.S).group(1)
plain=lambda t:htmlmod.unescape(re.sub('<[^>]+>',' ',t))
story.append(P(plain(re.search(r'<h1>(.*?)</h1>',html).group(1)),'h2'))
story.append(P(plain(re.search(r'<p class="lead">(.*?)</p>',html).group(1))))
block=re.search(r'<div class="story-copy">(.*?)</div>',html,re.S).group(1)
for tag,t in re.findall(r'<(h2|p)>(.*?)</(?:h2|p)>',block,re.S):
 story.append(P(plain(t),'h2' if tag=='h2' else 'body'))
story += [PageBreak(),P('Die Produkttexte','h1'),P('Die Sorten und Geschmackstexte sind für das geplante Sortiment formuliert. Mit der tatsächlichen Ernte und Abfüllung abgleichen. Alle Preise und Mengen bleiben Entwurfswerte.','small')]
source=js.split('const state=')[0].replace('__ASSETS__','{}')+';JSON.stringify(products)'
data=json.loads(subprocess.check_output(['node','-e','process.stdout.write(require("vm").runInNewContext('+json.dumps(source)+'))'],text=True))
for p in data:
 story.extend([P(p['name'],'h2'),P(p['taste'],'h3'),P(p['body']),P('Inhalt: '+p['contents'],'small'),P('Produktkarte: '+p['short'],'small')])
story += [PageBreak(),P('Abschlussprüfung','h1')]
md=(r/'ux/Abschlusspruefung-V5.md').read_text().splitlines();i=0
while i<len(md):
 l=md[i].strip()
 if not l or l.startswith('# ') or l.startswith('Version 5'):i+=1;continue
 if l.startswith('## '):
  title=l[3:]
  if title in ['Sprachliche Korrekturen','Festlegungen für die Entwicklung']:story.append(PageBreak())
  story.append(P(title,'h2'));i+=1;continue
 if l.startswith('|'):
  rows=[]
  while i<len(md) and md[i].strip().startswith('|'):
   cells=[x.strip() for x in md[i].strip().strip('|').split('|')]
   if not all(re.fullmatch(r'[: -]+',x) for x in cells):rows.append(cells)
   i+=1
  story += [table(rows),Spacer(1,12)];continue
 if l.startswith('- '):story.append(P('• '+l[2:],'bullet'))
 else:story.append(P(l))
 i+=1
report=out/'Kastaniengold-Texte-und-Abschlusspruefung.pdf'
SimpleDocTemplate(str(report),pagesize=A4,rightMargin=44,leftMargin=44,topMargin=38,bottomMargin=50,title='Kastaniengold - Texte und Abschlussprüfung V5',author='Kastaniengold').build(story,onFirstPage=report_footer,onLaterPages=report_footer)

# Readable A4 tiles of all current screens. Breaks avoid text baselines in the SVG.
rows=json.loads((r/'source/manifest.json').read_text());M=34;TOP=64;BOTTOM=35;GAP=18
def bands_for(key,im,maxh):
 xml=ET.parse(r/'source'/(key+'-text.svg')).getroot()
 occupied=np.zeros(im.height+1,dtype=bool)
 for e in xml.iter():
  if e.tag.endswith('}rect'):
   try:ry=float(e.get('y','0'));rh=float(e.get('height','0'));rw=float(e.get('width','0'))
   except ValueError:continue
   if 20<=rh<=80 and rw>70:occupied[max(0,math.floor(ry-4)):min(im.height,math.ceil(ry+rh+4))]=True
  if e.tag.endswith('}text'):
   try:y=float(e.get('y','0'));sz=float(e.get('font-size','16').replace('px',''))
   except ValueError:continue
   a=max(0,math.floor(y-sz-5));b=min(im.height,math.ceil(y+max(sz*.35+5,58 if sz>=28 else 0)));occupied[a:b]=True
 arr=np.asarray(im.convert('RGB'),dtype=np.int16);act=(np.max(np.abs(arr[:,1:]-arr[:,:-1]),axis=2)>28).sum(axis=1)
 start=0;cuts=[]
 while im.height-start>maxh:
  target=start+maxh
  if im.height-target<maxh*.20:target=start+math.ceil((im.height-start)/2)
  lo=start+int(maxh*.48)
  possible=[y for y in range(lo,target+1) if not occupied[y]]
  if not possible:possible=[y for y in range(start+20,target+1) if not occupied[y]]
  if not possible:raise ValueError('No safe text break '+key)
  end=max(possible,key=lambda y:y-min(act[y]/im.width,1)*80)
  cuts.append((start,end));start=end
 cuts.append((start,im.height));return cuts
scenes=[]
for row in rows:
 key=row['file'][:-4];im=PILImage.open(r/'previews'/(key+'.png')).convert('RGB');mobile=key.endswith('mobil');W,H=A4 if mobile else landscape(A4);original_cw=(W-2*M-GAP)/2 if mobile else W-2*M
 choices=[]
 for factor in ([1,.97,.94,.91,.88,.85] if mobile else [1,.98,.96,.94,.92]):
  testcw=original_cw*factor;testscale=testcw/im.width;testmaxh=math.floor((H-TOP-BOTTOM-20)/testscale);testbands=bands_for(key,im,testmaxh);choices.append((math.ceil(len(testbands)/(2 if mobile else 1)),-factor,testcw,testscale,testbands))
 _,_,cw,scale,bands=min(choices,key=lambda x:(x[0],x[1]))
 scenes.append(dict(key=key,name=row['name'],im=im,mobile=mobile,W=W,H=H,cw=cw,scale=scale,bands=bands,pages=math.ceil(len(bands)/(2 if mobile else 1))))
num=3
for sc in scenes:sc['start']=num;num+=sc['pages']
total=num-1;outprint=out/'Kastaniengold-Druckversion-A4.pdf';c=canvas.Canvas(str(outprint),pagesize=A4,pageCompression=1);c.setTitle('Kastaniengold - Design V5 - Druckversion A4');c.setAuthor('Kastaniengold')
def txt(x,y,t,size=10,font='DM',color=ink):c.setFont(font,size);c.setFillColor(color);c.drawString(x,y,t)
def foot(W,n):
 c.setStrokeColor(line);c.line(M,27,W-M,27);txt(M,16,'Kastaniengold | Design V5 | 28.09.2026',8,color=muted);c.drawRightString(W-M,16,f'{n} / {total}')
def drawpara(t,y):
 p=P(t);w,h=p.wrap(A4[0]-2*M,700);p.drawOn(c,M,y-h);return y-h-10
def jpeg(im):
 b=BytesIO();im.save(b,'JPEG',quality=93,optimize=True,subsampling=0);b.seek(0);return ImageReader(b)
W,H=A4;c.bookmarkPage('cover');c.addOutlineEntry('Designstand und Druckhinweise','cover',0,False);c.drawImage(str(r/'assets/logo-original.png'),M,H-160,width=160,height=120,mask='auto',preserveAspectRatio=True)
txt(M,H-206,'Kastaniengold',38,'Caslon');txt(M,H-246,'Shopdesign vor der Entwicklung',25,'Caslon');txt(M,H-278,'Version 5 | 22 Ansichten | 28. September 2026',11,color=gold)
y=H-322
for t in ['Honigshop, Geschenkgestaltung, Warenkorb, Checkout, Kastanienseite und die neue ausführliche Geschichte von Alois und Nina. Die Texte und Ansichten entsprechen der überarbeiteten Vorschau.','Die Entwicklung kann auf diesem Entwurf aufbauen. Produktdaten, Preise, Lieferzeiten, Zahlungsabwicklung und Pflichtangaben bleiben vor dem Verkaufsstart zu bestätigen.','Drucken: A4, automatische Ausrichtung, tatsächliche Größe. Desktopansichten stehen im Querformat. Mobile Ansichten sind in zwei fortlaufende Spalten im Hochformat aufgeteilt.','Eine gut lesbare Textfassung und die genaue Abschlussprüfung findest du in „Kastaniengold-Texte-und-Abschlusspruefung.pdf“.']:y=drawpara(t,y)
foot(W,1);c.showPage();c.setPageSize(A4);c.bookmarkPage('index');c.addOutlineEntry('Inhalt','index',0,False);txt(M,H-55,'Alle Ansichten',30,'Caslon');y=H-92
for i,sc in enumerate(scenes):
 end=sc['start']+sc['pages']-1;pr=str(sc['start']) if end==sc['start'] else f'{sc["start"]}-{end}'
 txt(M,y,f'{i+1:02d}  '+sc['name'].replace('mobil','Mobil').replace('desktop','Desktop'),9.5);c.setFont('DM',9.5);c.drawRightString(W-M,y,pr);c.linkRect('',f'scene-{i}',(M,y-4,W-M,y+12),relative=0,thickness=0);y-=25
foot(W,2);c.showPage();current=3;pagination=[]
for i,sc in enumerate(scenes):
 W,H=sc['W'],sc['H'];per=2 if sc['mobile'] else 1;c.setPageSize((W,H));c.bookmarkPage(f'scene-{i}');c.addOutlineEntry(sc['name'],f'scene-{i}',0,False)
 for group in range(sc['pages']):
  c.setPageSize((W,H));txt(M,H-26,sc['name'],13,'Caslon');txt(M,H-43,f'Ansicht {i+1:02d} / 22 | Blatt {group+1} / {sc["pages"]}',8,color=muted)
  for col in range(per):
   k=group*per+col
   if k>=len(sc['bands']):break
   start,end=sc['bands'][k];tile=sc['im'].crop((0,start,sc['im'].width,end));height=tile.height*sc['scale'];x=(W-(2*sc['cw']+GAP))/2+col*(sc['cw']+GAP) if per==2 else (W-sc['cw'])/2;txt(x,H-TOP,f'Ausschnitt {k+1} / {len(sc["bands"])}',7.5,color=muted);c.drawImage(jpeg(tile),x,H-TOP-10-height,width=sc['cw'],height=height)
   c.setStrokeColor(line);c.setLineWidth(.4);c.rect(x,H-TOP-10-height,sc['cw'],height,fill=0,stroke=1)
   if end<sc['im'].height:txt(x,max(BOTTOM-5,H-TOP-10-height-12),'Fortsetzung rechts' if per==2 and col==0 else 'Fortsetzung auf der nächsten Seite',7,color=muted)
   pagination.append({'view':sc['key'],'page':current,'start':start,'end':end,'height':sc['im'].height})
  foot(W,current);c.showPage();current+=1
c.save();(out/'pagination.json').write_text(json.dumps(pagination,indent=2));print(json.dumps({'report':str(report),'print':str(outprint),'printPages':total,'reportMB':round(report.stat().st_size/1e6,2),'printMB':round(outprint.stat().st_size/1e6,2)}))
