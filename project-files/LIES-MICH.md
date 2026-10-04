# Kastaniengold · Honigshop & Geschenke

Version 5 · 28. September 2026

## Neu in dieser Fassung

Die Geschichte beginnt mit Alois’ Kindheit mit Bienen und erzählt ausführlicher vom Start 2026, vom Lernen am Bienenstand und vom geplanten Honigverkauf 2027. Die Startseite zeigt eine Kurzfassung; „Über uns“ öffnet die neue vollständige Geschichte. Die Shoptexte nennen Produkt, Geschmack und Verwendung, ohne austauschbare Qualitätsversprechen.

Außerdem: direkte Änderungsmöglichkeiten in der Bestellprüfung, verständliche Kartenoption, einheitliches Mengenlimit, zugeordnete Formularfehler, erhaltener Tastaturfokus bei Filtern und ausländische Rechnungsadressen bei Lieferung nach Österreich.

Honig steht im Mittelpunkt. Vier vorgeschlagene Produkte: Kastanienhonig, Blütenhonig, Honigduo und Geschenkbox. Neue Produktbilder zeigen einheitliche Gläser mit dem gelieferten Kastaniengold-Logo. Geschenkbestellungen unterstützen im Prototyp eine optionale Grußkarte und eine separate Empfängeradresse.

Kastanien bleiben eine braune Seite ohne Onlineverkauf. Das Angebot heißt jetzt „Kastanien selber sammeln“ und erklärt den geplanten Besuch in Altenbach. Termine und Bedingungen bleiben offen.

## Öffnen und ausprobieren

`Kastaniengold-Vorschau.html` im Browser öffnen. Sie funktioniert eigenständig und ohne Internet. Die obere Leiste kennzeichnet den Shopentwurf 2027 und wechselt zwischen Ansichten. Auf dem Smartphone passt sich das Layout an.

Der tatsächliche Ablauf lässt sich durchklicken: Honig auswählen oder Geschenk gestalten → Warenkorb → Adresse & Zahlung → Prüfung → Abschluss. Die Vorschau nimmt keine Bestellung auf, verarbeitet keine Zahlung und speichert keine personenbezogenen Daten. Eingaben bleiben nur im geöffneten Browserfenster. Auch die Vormerkung für Erntetermine ist eine lokale Demo.

## In Figma importieren

`Kastaniengold-Figma-Import.svg` in eine Figma-Design-Datei ziehen. Die gemeinsame Importfläche enthält 22 Ansichten: zehn Seiten/Zustände jeweils für Desktop und Mobil sowie Designsystem und User Flow. Einzelansichten liegen unter `screens`.

Vektorformen und Fotos sind eingebettet. Text ist für die stabile Darstellung in Pfade umgewandelt. Originale mit Textelementen stehen in `source/*-text.svg`. Beim Import entstehen keine nativen Figma-Komponenten, Auto-Layout-Regeln, Variablenbindungen oder Prototyp-Verknüpfungen. Die klickbare Interaktion ist in der HTML-Vorschau enthalten.

Die vorhandene Online-Figma-Datei wurde in diesem Arbeitsschritt nicht verändert. Aktueller Stand dieser Fassung: HTML-Vorschau, SVG-Import, Einzelansichten und Übergabeunterlagen. Ein früher gemeldetes Figma-Limit wurde hier nicht erneut geprüft.

## Dateien

- `Kastaniengold-Vorschau.html`: responsive und klickbare Vorschau.
- `Kastaniengold-Figma-Import.svg`: gemeinsame Importfläche.
- `Kastaniengold-Designuebersicht.png`: visuelle Übersicht.
- `screens` / `previews`: einzelne SVG- und PNG-Ansichten.
- `assets`: geliefertes Original-Logo, eigene Fotos und Produktrenderings.
- `packaging`: Frontetiketten als SVG-Gestaltungsentwürfe.
- `ux/Abschlusspruefung-V5.md`: Ergebnis, Korrekturen und offene Aufgaben vor Veröffentlichung.
- `ux/Texte-V5.md`: vollständige Texte aus der aktuellen Vorschau.
- `ux/User-Flow-und-Produktkonzept.md`: Ablauf, Sortiment, Geschenklogik und offene Entscheidungen.
- `Design-Tokens.json`: Farben, Typografie, Raster und Komponentenregeln.
- `source`: HTML/CSS/JavaScript-Quellen, Textexporte und Generatoren.
- `fonts`: Schriftdateien und Lizenzen.

## Produkte und Bilder

Sorten, 500-g-Gläser, Preise und Verpackungen sind Vorschläge für 2027. Die tatsächliche Ernte bestimmt das Sortiment. Kastanienhonig 12,90 €, Blütenhonig 9,90 €, Honigduo 22,80 €, Geschenkbox 26,80 €, Versand Österreich 4,90 €: reine Designpreise, nicht kalkuliert oder bestätigt.

Die vier neuen Produktbilder wurden mit der integrierten Bildgenerierung auf Grundlage des gelieferten Logos erstellt. Sie sind Verpackungsentwürfe, keine Fotos bereits verkaufter Produkte. Die Originaldatei des Logos bleibt unverändert erhalten. Die Frontetiketten sind keine fertig geprüften Druckdaten oder vollständigen Lebensmittelkennzeichnungen.

Die früher gelieferten Fotos und Motive bleiben im Paket. Das Kastanienmotiv ist ein Symbolbild, keine Aufnahme der tatsächlichen Ernte oder Fläche. Bildherkunft und Prompts sind in `assets/Produktrenderings-Hinweis.md` dokumentiert.

## Technische Grundlage

Die Quelldateien heißen aus Kompatibilitätsgründen weiterhin `shop-v4.*`; ihr Inhalt entspricht Version 5.

Die Vorschau verwendet semantisches HTML, responsives CSS und lokale JavaScript-Zustände. Die Importansichten wurden aus derselben gerenderten Oberfläche exportiert. Schriften: Libre Caslon Display und DM Sans. Desktop: 1440 px, Mobil: 390 px. Farben und Abstände folgen dem bisherigen Kastaniengold-Designsystem.

Die gestalterische Ausgangsreferenz bleibt:
https://dribbble.com/shots/27724259-Pure-From-the-Hive-Premium-Honey-Brand
