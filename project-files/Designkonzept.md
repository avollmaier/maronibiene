# Die Maronibiene

![Logo, Schriften, Farben, Rundumetiketten und Honiggläser der Maronibiene](Markenblatt.png)

## Vorgabe für weitere Entwürfe

Die Maronibiene ist die Imkerei von Alois Vollmaier und Nina Waltl in der Südsteiermark. In Altenbach stehen die Bienen neben den Edelkastanien. Im Sommer besuchen sie die Blüten. Im Herbst kommen Menschen zum Sammeln. Diese beiden Jahreszeiten gehören zur selben Marke. Die Startseite nennt beide Angebote mit „Honig & Kastanien“.

Die Gestaltung beginnt beim Glas. Die Website übernimmt die warme, leicht gesprenkelte Papierfläche, die schmalen Druckbuchstaben und die feinen Wabenlinien des Etiketts. Fotografien stehen groß und ohne schwere Rahmen. Beim Erzählen über die Imkerei haben die eigenen Aufnahmen von Nina, Alois und den Bienen Vorrang.

## Farben

| Farbton | Wert | Verwendung |
| --- | --- | --- |
| Naturpapier | `#F4EAD8` | Logo mit Papiergrund, Rundumetiketten, große Abschnitte und Fußbereich |
| Papierweiß | `#FDFAF3` | Produktübersicht, Leseflächen und dezente Übergänge |
| Steingrau | `#E3DFD9` | Gemeinsamer Hintergrund der Produktfotos im Shop |
| Druckbraun | `#30251D` | Logo, Waben, Titel, Navigation und Text auf Honiggold |
| Honiggold | `#EFAC2B` | Bienenkörper, Druckfarbe des Siegels, ausgewählter Menüpunkt und wichtigste Shopaktion |
| Weizengelb | `#E4B975` | Matter Papierton für Band und Siegelkopf in den Produktansichten |
| Kastanienbraun | `#744127` | Herkunftszeilen, kaufmännisches Und und Aktionen auf der Kastanienseite |

Das Rot `#C92F32` bleibt im Markenauftritt der österreichischen Fahne vorbehalten. Für Mengeneingaben und Formulare kommt ein helles Cremeweiß zum Einsatz. Weitere Abstufungen für Hinweise, Trennlinien und Interaktionen stehen in den [Gestaltungswerten](Design-Tokens.json). Die Palette im WordPress-Editor steht in [theme.json](../wp-content/themes/maronibiene/theme.json).

## Schriften

**Maronibiene Block B Facetten** ist die eigens gezeichnete, schmale Versalschrift der Marke. Sie trägt den Namen, die Herkunftszeile, die Sorten, die Hauptnavigation und kurze Überschriften. Das symmetrische, kantige Maroni-O erscheint im Namen und im großen Startseitentitel. Beide Innenflächen einschließlich des Bodens bleiben transparent. Die übrigen O sind schmal und rechteckig mit leicht gerundeten Ecken. Im Theme heißt die Schriftfamilie weiterhin „Maronibiene Block“. Die CSS-Einstellung `font-feature-settings: "ss01"` aktiviert das Maroni-O. Die Titel bleiben auswählbarer Text.

**Source Sans 3** übernimmt Fließtext, Preise, Produktbeschreibungen, Schaltflächen, Fragen und Formulare. Fließtext steht üblicherweise in 16–18 px und Gewicht 400, kurze Aktionen in Gewicht 650. Auf kleinen Flächen hat die Lesbarkeit Vorrang. Beide Schriften laden lokal.

## Logo und Etikett

- **Entwurf B-07** gilt für alle neuen Anwendungen. Im [Logo auf Papier](packaging/Die-Maronibiene.svg) stehen die Biene und das Maroni-O auf derselben Mittelachse. Die spiegelgleichen Flügel und der Körper haben eine gemeinsame Außenkontur. Der Korpus misst 44 × 50 Zeichnungseinheiten, mit gerader Unterkante, abgeschrägten Ecken und drei goldenen Feldern. Bei Größenänderungen das gesamte [Bienenzeichen](../wp-content/themes/maronibiene/assets/bienenzeichen.svg) proportional skalieren.
- Für andere Hintergründe gibt es ein [freigestelltes SVG](packaging/Die-Maronibiene-freigestellt.svg) und für die Titelleiste eine [Querfassung](../wp-content/themes/maronibiene/assets/wortmarke.svg). Die Pfade der Wortmarke enthalten die auf die Maroni abgestimmten Buchstabenabstände.
- Das Papier bleibt durch die Flügel der Biene, die Illustration am Hain und die Mitte der österreichischen Fahne sichtbar. Die beiden roten Balken stehen vor „Qualitätshonig aus Österreich“. Beim Ursprungsland genügt die Textzeile.
- Um jedes Glas läuft **ein Papierband**. Die beiden Vorlagen für [Blütenhonig](packaging/Rundum-Bluetenhonig.svg) und [Kastanienhonig](packaging/Rundum-Kastanienhonig.svg) messen je 266 × 42 mm. Bei einem angenommenen Umfang von 263 mm bleiben 3 mm Überlappung. Vor dem Auflagendruck mit einem Muster am Originalglas prüfen.
- Vorne steht die Biene mittig über der Wortmarke. Die Herkunftszeile sitzt direkt darunter. Unter der 0,5 mm starken Linie steht allein die Sorte in kräftiger Blockschrift. Bei 3.325 × 525 Zeichnungseinheiten beträgt die Höhe der Wortmarke 68, die der Herkunftszeile 39 und die der Sorte 44,8 Einheiten.
- Auf der anderen Seite des Bandes stehen Familie Vollmaier, Kohlberg 29, 8455 Oberhaag, www.maroni-biene.at, Ursprungsland, Lagerhinweis und die gleich starke freie Stempellinie für das Mindesthaltbarkeitsdatum. Dezente Waben führen die Zeichnung um das Glas weiter.
- Der Metalldeckel ist satiniert goldfarben mit feinen Bürstspuren und weichen Reflexen. In den Renderings liegt ein gedämpft weizengelbes, mattes Papiersiegel über dem Metall. Der Streifen beginnt **genau mittig über der Biene** an der Oberkante des Papierbands und läuft senkrecht über den Deckelrand zum runden Siegel. Diese Achse gilt für jedes Glas einzeln, auch bei Duo und Box. Der Streifen ist 16 mm breit, der Siegelkopf misst 42 mm im Durchmesser und die gesamte Stanzform 104 mm in der Länge. Die runde Fläche trägt Sorte, Biene und 500 g. [Siegel Blütenhonig](packaging/Siegel-Bluetenhonig.svg) und [Siegel Kastanienhonig](packaging/Siegel-Kastanienhonig.svg) bestimmen die Druckfarbe und die Kontur. Die SVG-Druckvorlagen behalten `#EFAC2B`. Die Produktbilder verwenden für das Siegel einen eigenen Ton. Die übrigen gelben Elemente behalten ihre Markenfarbe.
- Die Grußkarte, die Flugspur auf der Website und das Browser-Icon übernehmen das Bienenzeichen vom Band. Die Papierstruktur bleibt unter den Flügeln sichtbar.

## Übergänge und Bilder

Die Kante unter der Titelleiste ist dieselbe leicht unregelmäßige Papierkante wie unter dem Titelbild. Sie kehrt am Kastanienabschnitt und am Fuß der Seite wieder. Kleine Listen, Fragen und Formulare nutzen gerade, dünne Linien. Die Körnung liegt auf den Papierflächen und wird hinter Fließtext deutlich reduziert.

**Titelbild.** Die [Ernteszene](assets/ernte.png) zeigt Honig und Edelkastanien zusammen. Auf breiten Bildschirmen läuft das Motiv beidseitig ins Naturpapier aus.

**Produktfotos.** Beide Einzelgläser, das Honigduo und die Geschenkbox stehen auf demselben hellen, warmen Steingrau. Die glatte Fotofläche hebt sich vom gesprenkelten Papierweiß der Website ab. Der Referenzwert gilt für die freie Fläche am Bildrand. Lichtverlauf und ein weicher Schatten am Glasboden geben dem Motiv Tiefe. Die Einzelgläser haben im quadratischen Ausschnitt dieselbe Größe und Standlinie. Deckel und Glasboden sind vollständig sichtbar. Beim Duo bleiben beide Etiketten lesbar.

Die integrierte Bildgenerierung liefert die [Vorlagen mit unbedruckten Papierbändern](Bildprompts.md). Für alle sieben Gläser übernimmt [produktansichten.cjs](packaging/produktansichten.cjs) die Schrift, die Zeichnungen und die Fasern direkt aus den beiden Bandvorlagen. [siegel.cjs](packaging/siegel.cjs) übernimmt den Aufdruck aus dem passenden Deckelsiegel und passt die [Papierstruktur](packaging/Fotomuster/Siegelpapier.png) an Deckelrand, Unterkante, Glashals und Schulter an. Jedes Glas erhält einen eigenen Ausschnitt des weizengelben Papiers. Das Band liegt glatt an. Ein weicher Lichtsaum an der Deckelkante und ein schmaler Schatten am Glashals folgen der Form und Beleuchtung des jeweiligen Glases. Das Skript passt den Aufdruck an die Krümmung und die sichtbare Fläche jedes Glases an. Die fertigen Bilder zeigen die geplante Verpackung, bis eigene Fotos vorliegen.

**Kastanienseite.** Auf der [Seite zum Selbersammeln](Vorschau/Kastanien.jpg) geht das Foto der Schale weich ins Naturpapier über. Kastanienbraun betont die erste Titelzeile und den direkten Weg zu den Sammeltagen. Drei goldene Waben nummerieren die Schritte. Der Erntekalender liegt auf einem eigenen Papierbogen mit gerissenen Kanten. Solange keine Sammeltage buchbar sind, ergänzt eine [Maroni-Zeichnung](../wp-content/themes/maronibiene/assets/maroni.svg) den Hinweis. Auf dem [Handy](Vorschau/Kastanien-Mobil.jpg) rückt sie unter den Text. Sobald Termine vorliegen, gehört ihnen die ganze Breite.

## Text und Pflege

Kunden werden mit „du“ angesprochen. Die Texte nennen Ort, Honigsorte und konkrete Möglichkeiten zum Einkauf oder Sammeln. Für die Kastanien führt der Weg zu den Sammeltagen in Altenbach. Neue Angebote oder Termine werden erst mit den Angaben des Betriebs ergänzt.

Für neue Schrift- und Verpackungsexporte liegen die Zeichnungen in [schrift.py](packaging/schrift.py) und [etiketten.py](packaging/etiketten.py). Die fertigen SVGs enthalten Pfade. Ihre Darstellung benötigt keine installierte Schrift. Die Website läuft ohne Build-Schritt. Für einen Neusatz werden Python 3, FontTools mit WOFF-Unterstützung, rsvg-convert und ImageMagick gebraucht. Für Bildexporte kommen Node.js, die Playwright-Abhängigkeiten des Projekts und Chromium dazu.

```bash
python3 project-files/packaging/schrift.py
python3 project-files/packaging/etiketten.py
node project-files/packaging/produktansichten.cjs
node project-files/packaging/markenblatt.cjs
```

Das [Markenblatt](Markenblatt.png) zeigt die beiden SVG-Originale zusammen mit den Produktansichten. Das [Erzeugungsskript](packaging/markenblatt.cjs) liest die lokalen Schriften, Farbwerte und Bilddateien bei jedem Export neu ein. Für eine Vorschau der Bilder und des Markenblatts kann man an den jeweiligen Node-Befehl `--preview` anhängen. Die Ergebnisse liegen dann in `.local/produktansichten/` bzw. `.local/Markenblatt.png`. Das Markenblatt liest stets die freigegebenen Fotos aus `project-files/assets/`. Der Export ändert keine bestehenden WordPress-Mediathekseinträge.
