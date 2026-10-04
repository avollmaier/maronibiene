from pathlib import Path
import json,subprocess,concurrent.futures,xml.etree.ElementTree as E
r=Path(__file__).resolve().parents[1];rows=json.loads((r/'source/manifest.json').read_text())
def render(row):
 key=row['file'][:-4];p=r/'source'/f'{key}-text.svg';out=Path('/tmp')/(key+'-outlined.svg');subprocess.run(['inkscape',str(p),'--export-plain-svg','--export-text-to-path','--export-filename='+str(out)],check=True,capture_output=True);E.parse(out);(r/'screens'/row['file']).write_bytes(out.read_bytes());return key
with concurrent.futures.ThreadPoolExecutor(max_workers=3) as pool:
 for key in pool.map(render,rows):print(key,flush=True)
