from pathlib import Path
import json,zipfile,re
from PIL import Image
r=Path(__file__).resolve().parents[1]
manifest=json.loads((r/'source/manifest.json').read_text())
keys={row['file'][:-4] for row in manifest}
assets=json.loads((r/'source/assets.json').read_text())
asset_names={p.stem:p.name for p in (r/'assets').iterdir() if p.suffix.lower() in ['.png','.jpg','.jpeg']}
target=r.parent/'Kastaniengold-Designpaket.zip'
allowed={'Kastaniengold-Figma-Import.svg','Kastaniengold-Vorschau.html','Kastaniengold-Designuebersicht.png','LIES-MICH.md','Design-Tokens.json'}
with zipfile.ZipFile(target,'w',zipfile.ZIP_DEFLATED,compresslevel=6) as z:
 for p in sorted(r.rglob('*')):
  if not p.is_file() or '__pycache__' in p.parts:continue
  rel=p.relative_to(r)
  if len(rel.parts)==1:
   if p.name not in allowed:continue
  elif rel.parts[0] in ['screens','previews']:
   if p.stem not in keys:continue
  elif rel.parts[0]=='source':
   if p.suffix!='.svg' and p.name not in ['shop-v4.css','shop-v4.js','build_shop_v4.py','dom-to-svg.js','export_views.cjs','outline_views.py','package_v4.py','build_archive.py','README-content.md','manifest.json','build_pdfs_v5.py','verify_v5.cjs']:continue
   if p.name.endswith('-text.svg') and p.name[:-9] not in keys:continue
  elif rel.parts[0] not in ['assets','fonts','packaging','ux','docs']:continue
  dest='Kastaniengold/'+str(rel)
  if rel.parts[0]=='source' and p.name.endswith('-text.svg'):
   text=p.read_text()
   for key,uri in assets.items():text=text.replace(uri,'../assets/'+asset_names[key])
   z.writestr(dest,text)
  else:z.write(p,dest)
with zipfile.ZipFile(target) as z:
 assert z.testzip() is None
 assert sum(n.startswith('Kastaniengold/screens/') for n in z.namelist())==22
 print('ZIP',len(z.namelist()),'files',round(target.stat().st_size/1024**2,2),'MiB')
