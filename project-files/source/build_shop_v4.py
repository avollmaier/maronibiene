from pathlib import Path
from PIL import Image
import base64,json,io
r=Path(__file__).resolve().parents[1]
assets={}
for p in (r/'assets').iterdir():
 if p.suffix.lower() not in ['.png','.jpg','.jpeg']:continue
 if p.stem=='logo-original':data=p.read_bytes();mime='image/png'
 else:
  im=Image.open(p).convert('RGB');im.thumbnail((1500,1500));buf=io.BytesIO();im.save(buf,format='JPEG',quality=92,optimize=True);data=buf.getvalue();mime='image/jpeg'
 assets[p.stem]='data:'+mime+';base64,'+base64.b64encode(data).decode()
fonts=''
for name,file,weight in [('Libre Caslon Display','LibreCaslonDisplay-Regular.ttf','400'),('DM Sans','DMSans-Regular.ttf','400'),('DM Sans','DMSans-Medium.ttf','500')]:
 data=base64.b64encode((r/'fonts'/file).read_bytes()).decode();fonts+=f"@font-face{{font-family:'{name}';font-style:normal;font-weight:{weight};src:url(data:font/ttf;base64,{data}) format('truetype');font-display:swap}}"
css=fonts+(r/'source/shop-v4.css').read_text()
js=(r/'source/shop-v4.js').read_text().replace('__ASSETS__',json.dumps(assets))
html='''<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="Kastaniengold: Honig und Geschenkboxen von Alois und Nina aus der Südsteiermark. Shopentwurf für 2027."><title>Kastaniengold · Shopentwurf 2027</title><style>'''+css+'''</style></head><body><a class="skip" href="#main">Zum Inhalt</a><div class="preview-bar"><span>SHOPENTWURF V5 · Geplanter Verkaufsstart 2027. Preise und Versand als Vorschlag.<br>Keine echte Bestellung oder Datenspeicherung.</span><label><span>Ansicht</span><select id="view" aria-label="Designansicht"><option value="home">Honig-Startseite</option><option value="product">Produktdetail</option><option value="gift">Geschenk gestalten</option><option value="cart">Warenkorb</option><option value="checkout">Adresse & Zahlung</option><option value="review">Bestellung prüfen</option><option value="success">Abschluss</option><option value="empty">Leerer Warenkorb</option><option value="about">Unsere Geschichte</option><option value="kastanien">Kastanien sammeln</option><option value="system">Designsystem</option><option value="flow">User Flow</option></select></label></div><div id="site"></div><dialog id="dialog"><button id="dialog-close" class="dialog-close" aria-label="Schließen">×</button><div id="dialog-body"></div></dialog><div id="toast" class="toast" role="status" hidden></div><script>'''+js+'''</script></body></html>'''
(r/'Kastaniengold-Vorschau.html').write_text(html)
(r/'source/assets.json').write_text(json.dumps(assets))
print('Shop V5',len(html),'characters')
