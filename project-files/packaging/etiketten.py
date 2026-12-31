"""Export the logo family from the two approved wraparound SVGs.

The print artwork is authoritative. The website and its image fallbacks share
the exact same paths, including the open wings and the two red flag stripes.
No external typeface or raster background is required.
"""
import json
from pathlib import Path
from subprocess import run
from xml.etree import ElementTree as ET

PROJECT = Path(__file__).resolve().parents[1]
MEDIA = PROJECT / "assets"
TOKENS = json.loads((PROJECT / "Design-Tokens.json").read_text())
LOGO = TOKENS["logo"]
HEADER = PROJECT / LOGO["header"]
NS = "http://www.w3.org/2000/svg"
ET.register_namespace("", NS)


def xml(node):
    return ET.tostring(node, encoding="unicode")


def svg(width, height, content, title):
    ink = TOKENS["colors"]["ink"]
    return (f'<svg xmlns="{NS}" width="{width}" height="{height}" '
            f'viewBox="0 0 {width} {height}" fill="{ink}">'
            f'<title>Die Maronibiene · {title}</title>{content}</svg>\n')


def render(source, width, destination):
    run(["rsvg-convert", "-w", str(width), str(source), "-o", str(destination)], check=True)


def build():
    plates = [ET.parse(PROJECT / file).getroot()
              for file in TOKENS["frontLabel"]["masters"].values()]
    marks = [p.find('./{*}g[@id="marke"]/{*}g[@filter="url(#druck)"]') for p in plates]
    if not marks or any(m is None or xml(m) != xml(marks[0]) for m in marks):
        raise ValueError("Die Sorten haben keine einheitliche Wortmarke.")

    mark, plate = marks[0], plates[0]
    bee, name = mark
    symbol = bee[0]
    chestnut = name[0].find('./{*}g/{*}path[@fill-rule="evenodd"]')
    # The outline and both transparent wing panels form a single compound path.
    # Do not silently export a different logo on the cap.
    for file in TOKENS["frontLabel"]["masters"].values():
        seal = ET.parse(PROJECT / file.replace("Rundum-", "Siegel-")).getroot()
        stamp = seal.find('.//{*}g[@id="stempel"]')
        if (stamp is None or chestnut is None
                or not any(xml(g).strip() == xml(symbol).strip() for g in stamp.iterfind('.//{*}g'))
                or not any(p.get("d") == chestnut.get("d") for p in stamp.iterfind('.//{*}path'))):
            raise ValueError(f"Siegel und Rundumetikett unterscheiden sich: {file}")
    subtitle = LOGO["subtitle"]
    stacked = f'<g transform="translate(-250 -15)">{xml(bee)}{xml(name)}</g>'
    (PROJECT / LOGO["transparent"]).write_text(svg(700, 350, stacked, subtitle))

    # Crop the same fibres, stock and ink grain as the wraparound label.
    layers = []
    for node in plate:
        if node.get("id") == "waben":
            break
        if node.tag.rsplit("}", 1)[1] in ("defs", "rect", "g"):
            layers.append(xml(node))
    paper = "".join(layers)
    printable = f'<g transform="translate(60 67.5) scale(1.1) translate(-250 -15)">{xml(mark)}</g>'
    (PROJECT / LOGO["source"]).write_text(svg(890, 520, paper + printable, subtitle))

    # Align the horizontal lockup around a shared optical centre.
    bee.set("transform", "translate(100 15) scale(1.65) translate(-60 0)")
    name.set("transform", "translate(558 94)")
    HEADER.write_text(svg(910, 182, xml(bee) + xml(name), subtitle))
    icon = PROJECT / LOGO["icon"]
    bee.set("transform", "translate(0 13.5)")
    icon.write_text(svg(120, 120, xml(bee), "Biene"))
    flight = HEADER.with_name("bienenflug.svg")
    trail = ET.parse(flight).getroot()
    group = trail.find('./{*}g')
    group[:] = [symbol]
    group.set("transform", "translate(190 26) rotate(34) scale(.401) translate(-60 -46.5)")
    flight.write_text(xml(trail) + "\n")
    render(HEADER, 1456, MEDIA / "logo-original.png")
    render(icon, 1024, MEDIA / "bienenzeichen.png")


if __name__ == "__main__":
    build()
