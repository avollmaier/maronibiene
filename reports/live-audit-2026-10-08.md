# Live-Prüfung Kastaniengold – 8. Oktober 2026

Geprüfte Website: https://kastaniengold-production.up.railway.app/

Die öffentlich erreichbare Website lädt und die wesentlichen Navigations- und Warenkorbfunktionen arbeiten. Die Prüfung hat jedoch mehrere offene Veröffentlichungs- und Checkout-Probleme gefunden. Eine uneingeschränkte Verkaufsfreigabe lässt sich mit diesem Stand nicht bestätigen.

## Umfang und Belege

- 29 URL-Varianten in Deutsch und Englisch im Chromium-Browser, jeweils bei 390 und 1440 Pixel Breite: Startseite, Geschichte, Kastanien, alle vier Produkte, Warenkorb, Versand/Zahlung, Widerruf, Impressum, Datenschutz, Shop und WordPress-Beispielseite. `/en` und `/en/` sind hierbei zwei Varianten derselben Seite.
- Zusätzlich 320 Pixel auf Startseite, Kastanienseite, Geschenkbox und Widerruf.
- 177 eindeutige interne Link- und Asset-Adressen aus den Seiten: alle bei der HTTP-Prüfung erreichbar, keine Antworten ab HTTP 400.
- Bilder wurden in den sichtbaren Bereich gescrollt und dekodiert. Keine defekten sichtbaren Bilder und keine horizontalen Seitenüberläufe in den geprüften Ansichten. Keine JavaScript-Laufzeitfehler erfasst.
- Automatische WCAG-A/AA-Prüfungen mit axe auf den Seiten; die zunächst gemeldeten fehlenden Linknamen auf englischen Produktseiten und im leeren englischen Warenkorb wurden nach vollständiger Initialisierung erneut geprüft und nicht reproduziert. Sie sind keine bestätigten Fehler.
- Mobiles Menü öffnet und schließt mit Escape. Produktfilter zeigen jeweils die beiden Einzelgläser bzw. die beiden Sets.
- Geschenkbox in einem separaten Gastwarenkorb: eine sichtbare Position, 25,00 Euro Produktpreis, 7,83 Euro AT-Versand, 32,83 Euro Gesamtpreis. Die beiden enthaltenen Honiggläser werden in der Store API korrekt als kostenlose Komponenten geführt. Die kurzzeitig doppelt sichtbaren Zeilen beim Laden sind nach Initialisierung verschwunden.
- Store-API-Adressänderungen im Gastwarenkorb: AT und DE erfolgreich; US wird mit HTTP 400 und „Bitte wähle ein unterstütztes EU-Lieferland.“ abgelehnt. DE-Gesamtsumme für eine Geschenkbox: 43,90 Euro.
- HTTP leitet auf HTTPS weiter. Nicht vorhandene Testadresse liefert HTTP 404 mit eigener Fehlerseite. robots.txt ist erreichbar und erlaubt öffentliche Inhalte; die Sitemap ist erreichbar.

Die Live-Prüfung hat keine Bestellung abgeschickt, keine Zahlung ausgelöst, keine Kundenkonten angelegt und keine Nachrichten oder Formularerklärungen versendet. Am veröffentlichten Shop wurden keine Inhalte oder Einstellungen geändert. Testadressen wurden ausschließlich in den separaten Gastwarenkörben verwendet.

## Bestätigte Befunde

| Priorität | Befund | Nachweis und Konsequenz | Nächster Schritt |
|---|---|---|---|
| Hoch | Reguläre Zahlungssektion im Checkout ist leer | `/checkout/` und `/en/checkout/`: Überschrift „Zahlungsoptionen“ ohne auswählbare Methode. Auch nach acht Sekunden Wartezeit leer. Die Store API meldet PayPal, Google Pay und Apple Pay; PayPal-/Google-Pay-Expressbuttons sind sichtbar. Eine allgemeine Behauptung, dass überhaupt keine Zahlung möglich sei, wäre daher nicht belegt. Visa/Mastercard/Klarna über WooPayments sind im geprüften Flow nicht angeboten. | PayPal-Blockintegration und WooPayments-Freigabe im produktiven Konto prüfen; regulären Checkout und Express-Zahlung getrennt mit einer abgestimmten Testtransaktion abnehmen. |
| Hoch | Lieferzeit und Veröffentlichungstexte sind noch Entwürfe | `/versand-zahlung/`: „Die belastbare Bearbeitungs- und Lieferzeit wird vor Verkaufsfreigabe ergänzt.“ Außerdem wird der Beileger-/Rechnungsprozess erst „vor Veröffentlichung“ abgenommen. `/impressum/`: Ergänzung der Streitbeilegungsangaben „vor Veröffentlichung“. `/datenschutz/`: Kontaktdaten, Anbietervereinbarungen und Fristen sind noch abschließend zu prüfen; Hostingregion und Aufbewahrung werden erst mit dem produktiven Konto festgelegt. Englisch enthält dieselben offenen Aussagen. | Tatsächliche Betriebsangaben und Lieferzeit festlegen und beide Sprachfassungen finalisieren. Der Befund ist die sichtbar unvollständige Fassung; eine rechtliche Vollprüfung wurde damit nicht durchgeführt. |
| Mittel | Checkout nennt AGB und Datenschutzerklärung ohne Links | Der Zustimmungstext enthält „Allgemeine Geschäftsbedingungen“ und „Datenschutzerklärung“, aber `.wc-block-checkout__terms a` enthält keine Links. Datenschutz ist über den Footer erreichbar; im untersuchten Flow ist keine AGB-Seite verlinkt. | Verbindliche Dokumentziele festlegen und die Checkout-Verknüpfungen konfigurieren. |
| Mittel | Lieferländerauswahl bietet zunächst weltweite Ziele an | `#shipping-country` enthält 251 Optionen, obwohl Versand/Zahlung EU-Lieferung beschreibt. USA lassen sich im Formular auswählen, werden aber durch die Store API korrekt abgelehnt. Es wurde kein Versand- oder Checkout-Bypass nachgewiesen. | Versandländerauswahl auf die tatsächlich unterstützten Länder beschränken; ausländische Rechnungsadressen separat zulassen. |
| Mittel | Zwei automatische WCAG-Verstöße im Checkout | E-Mail-Feld `#email`: `autocomplete-valid`, ungültiges/leeres Autocomplete-Attribut. Zustimmungstext `.wc-block-checkout__terms > .wc-block-components-checkbox__label`: `color-contrast`, Verhältnis 4,39:1 statt mindestens 4,5:1 bei 13 px Text. | E-Mail-Autocomplete korrigieren und Textfarbe dunkler setzen; axe nach vollständigem Laden erneut ausführen. |
| Mittel | WordPress-Beispielseite ist öffentlich und in der Sitemap | `/sample-page/` und `/en/sample-page/` antworten mit HTTP 200 und zeigen den unveränderten englischen WordPress-Beispieltext. Die deutsche URL ist in `/sitemap.xml` enthalten. Keine H1 auf beiden Seiten. | Beispielseite auf Entwurf setzen oder gezielt entfernen und Sitemap danach erneut prüfen. |
| Niedrig | Fehlerhafte englische Überschrift | `/en/kastanien/` zeigt sichtbar „Why we“ gefolgt von „The name Kastaniengold.“. Dies ergibt keine zusammenhängende englische Überschrift. | Beide Textfragmente gemeinsam übersetzen, z. B. „Why we are called Kastaniengold.“ |

## Weitere Beobachtungen

- Die Kastanienseite zeigt auf Deutsch und Englisch korrekt an, dass derzeit keine buchbaren Sammeltage vorhanden sind. Damit konnte kein realer Reservierungsvorgang geprüft werden. Das ist ohne veröffentlichte Termine kein nachgewiesener Softwarefehler.
- Die Sitemap enthält die deutschen Inhalts-/Produktseiten, aber keine englischen URL-Einträge. Die geprüften Sprachseiten haben passende Canonical-URLs und Sprachverweise. Die englische Sitemap-Abdeckung sollte für die gewünschte Suchmaschinenstrategie geprüft werden; fehlende englische Sitemap-Einträge beweisen keine fehlende Indexierbarkeit.
- `/shop/` und `/en/shop/` zeigen zusätzlich zur gestalteten Startseite den normalen WooCommerce-Produktkatalog. Alle vier Produkte sind dort verfügbar; es ist zu entscheiden, ob dieser zusätzliche Einstieg gewünscht ist.
- Die Produktpreise und Verfügbarkeiten sind öffentlich konsistent: beide Einzelgläser 8,00 Euro, Duo 16,00 Euro, Geschenkbox 25,00 Euro; alle vier Produkte kaufbar und auf Lager. Damit ist ein sichtbarer Kaufpfad vorhanden, obwohl Veröffentlichungstexte noch von einer späteren Verkaufsfreigabe sprechen.

## Grenzen der Verifikation

Ein tatsächlicher Abschluss mit PayPal, Karte oder Klarna, Zahlungswebhooks, Bestellbestätigung und Mailzustellung, Rechnung/Beileger, Rückerstattung sowie Versandabwicklung wurden nicht ausgeführt. Ohne eine abgestimmte Transaktion und Zugriff auf die Betreiberkonten sind diese Funktionen nicht als erfolgreich geprüft anzusehen. Die leere reguläre Zahlungssektion muss vor einer solchen Abnahme geklärt werden.

Admin-Konfiguration, Serverprotokolle, Backups/Wiederherstellung und interne Sicherheitsprüfungen gehören nicht zur hier belegten öffentlichen Browserprüfung. Automatische WCAG-Prüfungen ersetzen keine vollständige manuelle Screenreaderprüfung. Der Bericht bestätigt die genannten Befunde und Prüfungen, keine absolute Fehlerfreiheit.

## Lokale Prüfartefakte

- `.local/live-audit.json`: Seiten, Ansichten, JavaScript-Fehler und erste axe-Ergebnisse.
- `.local/live-functional.json`: Menü/Filter, sichtbare Inhaltstexte, Checkout und WCAG-Befunde.
- `.local/live-confirm.json`: erneut geprüfter Warenkorb, Zahlungs-DOM, Länderoptionen und 320-Pixel-Ansichten.
- `.local/live-settled.json`: nachgeladene englische axe-Prüfungen sowie AT/DE/US-Store-API-Prüfung.
- `.local/live-links.json`: 177 interne HTTP-Ziele.
- `.local/live-sitemap.xml`: öffentlich ausgelieferte Sitemap.
- `.local/screens/live-*.png`: Desktop-/Mobilansichten, insbesondere `live-checkout-390.png` und `live-_en_kastanien_-390.png`.

Die Artefakte liegen im ignorierten Arbeitsverzeichnis `.local/`; der Bericht kann unabhängig davon gelesen werden. Abgebrochene Bildanfragen während Navigation/Viewportwechsel wurden nicht als defekte Bilder gewertet, wenn die anschließend sichtbare Bilddatei erfolgreich dekodiert wurde.
