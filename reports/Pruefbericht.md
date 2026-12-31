# Die Maronibiene · Lokale Prüfung

## Entwurf B-07 vom 31. Dezember 2026

Das [Markenblatt](../project-files/Markenblatt.png) zeigt das neue Zeichen, die Schrift und die Verpackung. Die vier SVG-Exporte für Naturpapier, transparenten Hintergrund, Querformat und Bienenzeichen ergeben pixelgenau die freigegebenen Ansichten. Die 55 Glyphen der Webschrift stimmen in ihren Konturen mit dem Entwurf überein.

Die lokale WordPress-Vorschau hat sieben Standarddateien und 57 abgeleitete Bildgrößen erhalten. Die Medien-IDs und alle vier Produktzuordnungen blieben erhalten. Ein zweiter Durchlauf erzeugte keine weiteren Änderungen. Ein eigenes Bild mit identischem Pfad blieb im isolierten Test unverändert.

Alle 26 Tests in `brand.spec.cjs`, `header.spec.cjs`, `harvest-seo.spec.cjs` und `gifts.spec.cjs` waren erfolgreich. Die Prüfung umfasst die gemeinsamen SVG-Konturen, Ansichten von 320 bis 2.500 Pixeln, das Website-Icon und die Geschenkbox bis zur Kasse.

Die A4-Druckprobe enthält zwei Banderolen mit je 266 × 42 mm und zwei Siegel mit je 42 × 104 mm bei 635 ppi. Der Glasumfang von 263 mm bleibt ein Mustermaß. Die separate 360°-Ansicht bleibt im bisherigen Stand.

## Frühere Prüfung vom 21. Dezember 2026

### Website und Bildmaterial

Die Website ist in der [lokalen Vorschau](http://localhost:8098/) installiert. Die Produktionsdomain ist für die Bereitstellung vorbereitet. Die beiden Umgebungen verwenden getrennte Daten.

- [Startseite](../project-files/Vorschau/Startseite.jpg), [Mobilansicht](../project-files/Vorschau/Mobil.jpg) und [Sortiment](../project-files/Vorschau/Sortiment.jpg) zeigen die im Shop ausgelieferten Bilder. Die [Kastanienseite](../project-files/Vorschau/Kastanien.jpg) hat eine eigene Fotostrecke und die gleichen Papierkanten.
- Beim Titelbild und den vier Produktmotiven wurden die fünf Originalbilder in der Mediathek und jeweils acht Bildgrößen aktualisiert. Die Zuordnung zu den vorhandenen Produkten blieb erhalten.
- Die sieben Siegelbänder haben jeweils einen eigenen Papierausschnitt. Sanfte Lichtverläufe am Deckel und Glashals ersetzen die wiederholten Knicke.
- Der Test in [brand.spec.cjs](../tests/browser/brand.spec.cjs) liest die Farben an beiden Seiten des Deckels und auf der Mittelachse der Biene aus den geladenen WebP-Dateien. Alle sieben Gläser zeigen die goldenen Deckel und den mittigen, weizengelben Papierstreifen. Die Siegel in den Renderings haben einen eigenen Farbwert. Die Druckdaten bleiben unverändert. Die Grußkarte verwendet die Biene aus der Etikettendatei.
- Die [statischen Verpackungsansichten](../project-files/Vorschau/Familie-Waben-500g/Ansichten.png) sind aktualisiert. Die separate 360°-Ansicht bleibt im bisherigen Stand und ist vom Shop und der Auslieferung getrennt. Das [Markenblatt](../project-files/Markenblatt.png) hält die Gestaltung fest.
- Die Glasbilder sind Renderings. Die Maße der Druckvorlagen beruhen auf einem angenommenen Umfang von 263 mm. Vor einer Druckauflage muss das Papiermuster am verwendeten Glas geprüft werden.

### Lokale Prüfungen

Alle 65 Browsertests der unten genannten vier Testdateien waren erfolgreich. Eine getrennte Neuinstallation aktivierte das Theme „Die Maronibiene“ und importierte 403 englische Übersetzungen. Die Prüfungen für die Plugins einschließlich `maronibiene-core` in Version `0.5.19` und für den Produkteditor waren erfolgreich.

Die Prüfung der deutschen und englischen Seiten umfasste 26 Aufrufe einschließlich Weiterleitungen bei leerem Warenkorb. Dazu kamen die drei Endpunkte für robots.txt, Sitemap und den WooCommerce-Produktkatalog. Alle Aufrufe endeten mit HTTP 200. Der frühere Markenname und veraltete Deckelbeschreibungen wurden in den geprüften Antworten nicht gefunden.

Die Sichtprüfung umfasste Smartphone, Tablet, Desktop und breite Bildschirme von 320 bis 2.500 Pixeln. Die Browsertests prüfen unter anderem Papierkanten, Schriften, Navigation, Seitenbreite, Bilder, Tastaturbedienung, Geschenknachrichten sowie Titel, Sprachverweise, Canonical-URLs, Vorschaudaten und Produktinformationen in JSON-LD. Für die Schlussprüfung der ausgetauschten Bilder und ihrer Einbindung dient folgender Testlauf.

```bash
npm run test:preview -- brand.spec.cjs seo-languages.spec.cjs site.spec.cjs gifts.spec.cjs --workers=3
```

### Betrieb

Das Docker-Image wurde lokal gebaut. Der Healthcheck der Vorschau antwortete mit `ok`. Die Infrastrukturvorlage wurde für Staging und Produktion mit dem Railway-SDK lokal geprüft. Der Installationstest benutzt eigene temporäre Container und prüft unter anderem die Ersteinrichtung, die Wiederherstellung fehlender Bilder und den Erhalt der Shopdaten bei einem erneuten Start.

Vor dem öffentlichen Verkauf sind die produktiven Zugänge, DNS und HTTPS, Zahlungsanbieter, Mailversand und die Sicherungen in der Zielumgebung einzurichten und zu testen. Die Suchfreigabe bleibt bis zur Aktivierung auf `https://www.maroni-biene.at` deaktiviert. Details stehen in der [Anleitung für Railway](../deploy/Railway.md).
