# AGENTS.md – Kastaniengold

## Auftrag und Geltungsbereich

Erstelle die Website von Kastaniengold mit WordPress und WooCommerce. Grundlage ist der finale Design- und Textstand V5 vom 28. September 2026. Setze die Gestaltung, Inhalte und Kaufwege als wartbaren, echten Shop um.

Diese Datei gehört ins Stammverzeichnis des Entwicklungsprojekts und gilt für dessen gesamte Umsetzung. Beachte ergänzende `AGENTS.md` in Unterverzeichnissen für deren jeweiligen Bereich. Aktuelle ausdrückliche Vorgaben der Auftraggeber haben Vorrang. Dokumentiere fachliche Änderungen an dieser Grundlage.

Arbeite selbstständig an autorisierten, reversiblen Entwicklungsschritten. Frage nur nach, wenn eine fehlende Entscheidung den nächsten Schritt tatsächlich verhindert. Offene Preise oder Betreiberangaben verhindern die Entwicklung auf einer Testumgebung nicht; sie verhindern die Freischaltung der betroffenen Funktion.

## 1. Vor dem ersten Änderungsschritt

1. Prüfe Repository, Arbeitsstand, vorhandene Anweisungen, README, Theme, Plugins, Paketdateien und Entwicklungsumgebung. Erhalte bestehende Änderungen anderer Personen.
2. Ermittle die tatsächlich eingesetzten Versionen und verfügbaren Build-, Lint- und Testbefehle. Erfinde keine Befehle, Skripte oder vorhandenen Abhängigkeiten.
3. Lies das V5-Designpaket und die Abschlussprüfung. Suche bekannte Dateien zuerst nach ihrem Namen. Lege das Paket bei einem neuen Projekt vorzugsweise unter `docs/design/kastaniengold/` ab.
4. Halte Umsetzungsentscheidungen und offene fachliche Angaben kurz in der Projektdokumentation fest. Kennzeichne Entwurfsdaten ausdrücklich als solche.
5. Entwickle zunächst lokal oder auf Staging. Prüfe vor Datenbank- oder WP-CLI-Befehlen, welche Umgebung und Datenbank angesprochen werden.

### Verbindliche Referenzen

Die Pfade in dieser Tabelle sind relativ zum Designpaket, nicht zwingend zum Repository.

| Datei | Verwendung |
| --- | --- |
| `Kastaniengold-Vorschau.html` | Visuelle V5-Referenz und Interaktionsentwurf |
| `Design-Tokens.json` | Farben, Schriftgrößen, Abstände, Layout und Themen |
| `source/shop-v4.css` | Verwendete responsive und komponentenspezifische Gestaltung; trotz Dateiname Bestandteil von V5 |
| `ux/Texte-V5.md` und `ux/Texte-V5.json` | Finale redaktionelle Texte |
| `ux/User-Flow-und-Produktkonzept.md` | Seitenstruktur und Kaufwege |
| `ux/Abschlusspruefung-V5.md` | Festlegungen, geprüfte Abläufe und offene Angaben |
| `assets/`, `fonts/`, `packaging/` | Originalmaterial, Schriften und Verpackungsentwürfe |
| `Kastaniengold-Figma-Import.svg` und Ansichten im Paket | Ergänzende visuelle Referenzen |

Die ältere Online-Figma-Datei ist kein Ersatz für V5. Die SVG-Importe enthalten Text als Pfade und sind keine nativen Figma-Komponenten. Übernimm Texte aus den Textexporten. Bei widersprüchlichen Referenzen haben die V5-Abschlussprüfung und V5-Texte fachlich Vorrang; für responsive Gestaltung ziehe Tokens und CSS gemeinsam heran. Melde verbleibende Widersprüche.

Die HTML-Datei ist eine Vorschau: Ihre lokale Zustandsverwaltung, eingebetteten Bilder, Beispielpreise und simulierte Bestellung werden nicht unverändert zur Shoparchitektur.

## 2. Marke, Inhalte und Sprache

- Kastaniengold gehört zu Alois Vollmaier und Nina Waltl in der Südsteiermark.
- Alois ist mit Bienen aufgewachsen und wollte schon lange eigene Bienen und eine Landwirtschaft. Der gemeinsame Beginn war 2026.
- Die Bienenstände liegen in Hörmsdorf und Altenbach. In Altenbach liegt eine rund ein Hektar große Kastanienfläche direkt beim Bienenstand.
- Honig ist die Startseite und der Schwerpunkt des Shops. Produkte stehen vor der kurzen Geschichte. Die ausführliche Geschichte erhält eine eigene Seite.
- Kastanien bekommen eine braune Informationsseite zum Selbersammeln, ohne Onlineverkauf und ohne Wiederholung der Gründungsgeschichte. Verwende „Kastanien sammeln“, nicht „Kastanien pflücken“.
- Schreibe auf Deutsch mit österreichischem Sprachgefühl, direkter Du-Ansprache und verständlichen Handlungsaufforderungen. Nutze deutsche Preis- und Zahlenformate.
- Übernimm die V5-Texte als Ausgangspunkt. Änderungen sollen einen konkreten Informations- oder Bedienungsbedarf lösen.
- Keine KI-Floskeln wie „Tradition trifft Innovation“, „mit Leidenschaft“, „einzigartiger Genuss“, „höchste Qualität“ oder „Entdecke die Magie“. Beschreibe Geschmack, Inhalt, Herkunft und Ablauf konkret.
- Erfinde keine Kindheitserlebnisse, Familienmitglieder, Zertifikate, Auszeichnungen, Rezensionen, langjährige Betriebserfahrung oder Verknappung. Keine unbelegten Bio-, Gesundheits- oder Reinheitsversprechen.
- Die Nähe zu Kastanienbäumen belegt keine ausschließliche Herkunft des Honigs von diesen Bäumen. Sortenbezeichnung und Geschmackstexte müssen zum tatsächlichen Honig passen.

## 3. Technische Architektur

### WordPress

- Bei einem neuen Projekt: eigenes schlankes Block-Theme `kastaniengold` mit `theme.json`, Templates, Template Parts und wiederverwendbaren Patterns. Nutze native Blöcke, wo sie die Anforderungen erfüllen.
- Bei einem vorhandenen Projekt: prüfe zuerst dessen Architektur. Migriere ein funktionierendes Theme nicht ohne konkreten Nutzen; Änderungen an Fremd-Themes erfolgen updatefest, etwa in einem Child-Theme.
- Kein zusätzlicher Page Builder als Standard und kein generisches Shop-Template anstelle des V5-Designs.
- Trenne Gestaltung von Geschäftslogik. Geschenkfunktion, Verkaufsfreigabe und fachliche Erweiterungen gehören in ein eigenes Plugin `kastaniengold-core`, nicht ausschließlich in `functions.php`.
- Nutze WordPress-APIs für Inhalte, Einstellungen, Medien und Asset-Laden. Registriere eigene Blöcke über `block.json`, wenn native Blöcke nicht ausreichen.
- Seiteninhalte, Produktangaben und Sammeltage müssen im Backend bearbeitbar sein. Preise, Bestand und Versand werden nicht in Templates hartcodiert.
- Verwende gepflegte, miteinander kompatible stabile WordPress-, WooCommerce- und PHP-Versionen. Halte die konkret geprüften Versionen in README und CI fest. Prüfe offizielle Dokumentation vor versionsabhängigen Implementierungen.
- Keine Änderungen an WordPress-/WooCommerce-Core, Fremd-Plugins oder generierten Vendor-Dateien. Halte zusätzliche Plugins sparsam und begründe ihren Zweck. Prüfe Wartung, Lizenz, Checkout- und HPOS-Kompatibilität.

### WooCommerce

- WooCommerce verwaltet Produkte, Warenkorb, Kundensitzung, Bestellungen, Preise, Steuern, Versand und Zahlstatus. Entwickle keine parallele Bestell- oder Zahlungsverwaltung.
- Nutze bei einer neuen Umsetzung Cart- und Checkout-Blöcke sowie dokumentierte Erweiterungspunkte. Prüfe, ob gewählte Erweiterungen und Zahlungsanbieter diese unterstützen.
- Prüfe jeden Hook auf Unterstützung im verwendeten Checkout. Ein Hook aus dem klassischen Checkout ist kein Nachweis für die Funktion im Checkout-Block.
- Nutze für passende Zusatzfelder die Additional Checkout Fields API. Bestellbezogene Geschenkfelder gehören zur Bestellung, nicht dauerhaft ins Kundenadressbuch.
- Prüfe unterstützte Feldtypen der eingesetzten Version. Benötigt die mehrzeilige Grußkarte eine eigene Oberfläche, verwende dokumentierte Block-/Store-API-Erweiterungen mit serverseitiger Validierung. Keine DOM-Manipulation gegen interne Blockstrukturen.
- Setze einen durchgängigen Checkout um. Vermeide zwei konkurrierende Abläufe. Übertrage Prüfansicht und Änderungsmöglichkeiten aus V5 auf den unterstützten WooCommerce-Ablauf; dokumentiere eine notwendige Abweichung, bevor sie umgesetzt wird.
- Nutze WooCommerce-CRUD für Bestellungen, beispielsweise `wc_get_order()` und die Metadatenmethoden des Order-Objekts. Keine direkten Zugriffe auf `wp_posts` oder `wp_postmeta` für Bestelldaten.
- Prüfe Geschenkfunktion, Bestellverwaltung und Erweiterungen mit aktiviertem HPOS. Deklariere Kompatibilität erst nach entsprechender Prüfung.
- Verbindliche Summen entstehen auf dem Server aus der Shopkonfiguration. Übernimm keine vom Browser übermittelten Preise, Versandkosten oder Gesamtsummen als Wahrheit.
- Verwende WooCommerce-Bestands- und Rundungsmechanismen. Das Vorschau-Limit von 24 Stück ist keine Lagerbestandsregel für den echten Shop.

### Vorgeschlagene Struktur bei einem neuen Repository

Passe die Struktur an vorhandenes Hosting und Tooling an; führe nicht allein wegen dieses Vorschlags einen neuen Build-Stack ein.

```text
AGENTS.md
README.md
docs/design/kastaniengold/
docs/decisions.md
docs/launch-checklist.md
wp-content/themes/kastaniengold/
wp-content/plugins/kastaniengold-core/
tests/
```

## 4. Gestaltung und Bedienung

- Setze V5 präzise um: Produktdarstellung, Bildgrößen, Typografie, Abstände, Navigation und mobile Anordnung gehören zur Gestaltung.
- Verwende das Original-Logo unverändert. Schriften: Libre Caslon Display für Überschriften, DM Sans für Fließtext und Bedienelemente; lokal bereitstellen und Lizenzen erhalten.
- Honigthema: Hintergrund `#F2EBDD`, Oberfläche `#FFFCF5`, Abschnitt `#EBDFC9`, Text `#22150B`, Sekundärtext `#5D3A21`, zurückhaltender Text `#685C4E`, Aktion `#CB963E`.
- Kastanienthema: Hintergrund `#EFE5DA`, Oberfläche `#FBF6EF`, Abschnitt `#DDC7B3`, Text `#2D1B13`, Sekundärtext `#65402C`, zurückhaltender Text `#655244`, Aktion `#75452D`.
- Übernimm weitere Werte aus `Design-Tokens.json`. Die Themen gelten gezielt je Seitenbereich; ein Wechsel zur Kastanienseite färbt nicht den Honig-Checkout um.
- Maximaler Inhaltsbereich 1200 px; mobile Seitenränder als Referenz 24 px bei 390 px, 18 px bei 320 px. Primäre Bedienelemente sind mindestens 48 px hoch. Prüfe dazwischen fließende Layouts.
- Nutze echte URLs, semantische Links und Buttons. Direktaufruf, Neuladen sowie Browser-Zurück/Vorwärts müssen funktionieren.
- Formulare erhalten sichtbare Labels, passende Autocomplete-Werte, verständliche Fehler und programmgesteuerte Fehlerzuordnung. Fokus bleibt sichtbar und nachvollziehbar.
- Navigation, Produktfilter, Warenkorb und Checkout sind mit Tastatur bedienbar. Mobile Menüs schließen nach Auswahl; Filter verlieren nicht unnötig den Fokus.
- Prüfe WCAG 2.2 AA als Qualitätsziel, insbesondere Kontrast, Fokus, Vergrößerung und Screenreader-Bedienung. Behaupte keine vollständige Konformität ohne entsprechende Prüfung.
- Optimierte separate Bilder mit passenden Größen, `srcset`, sinnvollen Alternativtexten und reservierten Abmessungen. Dekorative Bilder erhalten leere Alternativtexte. Kein Lazy Loading für das wesentliche Startbild; Bilder unterhalb des sichtbaren Bereichs bedarfsgerecht laden.
- Die generierten Produktbilder sind Verpackungsentwürfe. Vor Veröffentlichung mit realen Gläsern, Deckeln, Etiketten und Füllmengen abgleichen. Frontetiketten im Paket sind keine vollständige Lebensmittelkennzeichnung.

## 5. Sortiment und Verkaufsphasen

Die folgenden Werte sind ausschließlich V5-Entwurfsdaten für lokale Entwicklung und gekennzeichnete Testdaten:

| Produkt | Vorgeschlagener Inhalt | Beispielpreis |
| --- | --- | --- |
| Kastanienhonig | 1 Glas, 500 g | 12,90 EUR |
| Blütenhonig | 1 Glas, 500 g | 9,90 EUR |
| Honigduo | Je 1 Glas beider Sorten, 2 × 500 g | 22,80 EUR |
| Geschenkbox | Honigduo und Geschenkbox | 26,80 EUR |

Versandentwurf: Österreich, 4,90 EUR pro Bestellung. Das Duo enthält im Entwurf keinen Rabatt. Bewirb es nicht als Preisersparnis.

- Die frühere Vorverkaufsankündigung mit Jahreszahl ist auf ausdrücklichen Auftrag entfernt. Die lokale Testumgebung erlaubt vollständige Testkäufe; eine öffentliche Verkaufsfreigabe bleibt eine bewusste Betriebsentscheidung nach bestätigter Ernte, Produktdaten und Abnahme.
- Verfügbarkeit, Ausverkauf und Verkaufsfreigabe müssen klar erkennbar und im Backend steuerbar sein. Bestand erneut vor Bestellabschluss prüfen.
- Definiere für Duo und Geschenkbox eine gemeinsame Bestandsstrategie mit den enthaltenen Gläsern. Einzelgläser und Sets dürfen denselben Bestand nicht unabhängig mehrfach verkaufen. Wähle dafür eine geprüfte Bundle-Lösung oder eine nachvollziehbare WooCommerce-Erweiterung; prüfe Rückbuchung bei Storno und fehlgeschlagener Zahlung.
- Benachrichtigungen nur anbieten, wenn Einwilligung, Speicherung und E-Mail-Versand tatsächlich funktionieren. Keine scheinbar erfolgreiche Demo-Anmeldung im veröffentlichten Shop.
- Kastanien bleiben ohne Warenkorb. Sammeltage erst mit bestätigtem Termin, Ort, Bedingungen und gegebenenfalls funktionierender Anmeldung veröffentlichen.

## 6. Kaufweg und Geschenkfunktion

### Gemeinsame Anforderungen

- Gastbestellung ermöglichen. Kein Konto, Newsletter oder Zusatzprodukt als Pflicht.
- Warenkorb über Navigation und Neuladen erhalten. Sitzungsverhalten und Ablauf dokumentieren. Änderungen an Preisen oder Verfügbarkeit beim Checkout verständlich anzeigen.
- Menge ändern und Artikel entfernen; leerer Warenkorb zeigt keine berechneten Versandkosten. Produktmerkmale, Menge, Versand, Steuern und Gesamtpreis nachvollziehbar ausgeben.
- Liefergebiet und Rechnungsland getrennt behandeln. Lieferung ist im Entwurf auf Österreich begrenzt; eine ausländische Rechnungsadresse bleibt zulässig. Vierstellige PLZ-Prüfung nur für österreichische Adressen anwenden, sonst die jeweiligen Länderregeln.
- Vor dem verbindlichen Abschluss lassen sich Warenkorb/Geschenkoptionen, Lieferadresse, Rechnungsdaten und Zahlung kontrollieren und ändern, ohne Eingaben zu verlieren.
- Wesentliche Produktangaben und endgültigen Gesamtpreis unmittelbar vor der Bestellaktion zeigen. Für die echte Bestellaktion ist „Zahlungspflichtig bestellen“ vorgesehen; aktuelle rechtliche Anforderungen vor Freischaltung prüfen.

### Geschenkbox

- Auswahl „Für mich“ ist Standard; Alternative „An einen Freund“. Die normale Bestellung bleibt ohne Geschenkzwang möglich.
- Eine Lieferadresse und höchstens eine Grußkarte pro Bestellung, auch bei mehreren Geschenkboxen. Für unterschiedliche Empfänger sind getrennte Bestellungen erforderlich; erkläre das vor dem Abschluss.
- Karte ist optional und im Entwurf kostenlos. Nachricht maximal 240 Zeichen; serverseitig Unicode-tauglich prüfen. Optionaler Absender. Eine leere gewählte Karte bedeutet „zum Selbstbeschriften“.
- Beim Abwählen der Karte werden Nachricht und Absender aus der aktiven Bestellung entfernt. Beim Entfernen aller Geschenkboxen verbleiben keine unpassenden Geschenkangaben. Änderungen vor Abschluss müssen in der Bestellung ankommen.
- Geschenkmodus, Kartenwahl, Nachricht und Absender während des Kaufwegs erhalten und als Bestellangaben speichern. Definiere dafür ein konsistentes Datenmodell mit Namensraum.
- Geschenktext ist Klartext: kein ausführbares HTML und kein unkontrolliertes HTML in E-Mails oder Druckansichten.
- Im Freund-Modus gehört die Lieferadresse zum Empfänger, die Rechnungsadresse zum Käufer. Bestellbestätigung und Rechnung gehen an die E-Mail-Adresse des Käufers.
- Mache Geschenkangaben in der WooCommerce-Bestellverwaltung und einer verwendbaren Pack-/Kartenansicht sichtbar. Sichere die Druckansicht gegen unberechtigten Zugriff.
- Versprich „keine Rechnung im Geschenk“ erst, wenn Packprozess und eingesetzte Rechnungs-/Versandplugins das sicherstellen. Online sichtbare Produktpreise werden dadurch nicht versteckt.

## 7. Zahlung, E-Mails und Datenschutz

- Zahlungsanbieter erst nach Auswahl integrieren. Nutze eine gepflegte offizielle bzw. vom Anbieter unterstützte WooCommerce-Erweiterung; keine eigene Verarbeitung von Kartendaten.
- Lokal und auf Staging ausschließlich Testmodus und Testdaten. Fange E-Mails in einem Testpostfach ab; versende keine echten Bestellmails aus automatisierten Tests.
- Eine Rückleitung vom Zahlungsanbieter oder ein Frontend-Klick beweist keinen Zahlungserfolg. WooCommerce-Status und bestätigte Anbieterereignisse sind maßgeblich.
- Prüfe erfolgreiche, ausstehende, abgebrochene und fehlgeschlagene Zahlungen. Wiederholte Klicks, Rückleitungen und Webhooks dürfen keine Doppelbestellung, Doppelbelastung oder doppelte Bestandsreduktion verursachen.
- Nutze die Authentifizierung und Signaturprüfung der gewählten Integration. Umgehe deren Status- und Bestandsverwaltung nicht durch pauschale „bezahlt“-Hooks.
- Bestätigungsseiten und E-Mails müssen den tatsächlichen Status erklären. Offene Zahlung heißt nicht „bezahlt“. Bestellinformationen sind nur für berechtigte Personen erreichbar.
- Richte einen belastbaren Mailversand ein und prüfe Zustellung, Absender und Inhalte auf Staging. Keine sensiblen Daten in Debug-Ausgaben oder öffentlichen Logs.
- Keine Zahlungsdaten, Zugangsdaten oder echten Kundendaten in Git, Beispieldaten oder Screenshots. Konfigurationsvorlagen enthalten nur Platzhalter; Geheimnisse kommen aus der jeweiligen Umgebung.
- Speichere nur notwendige Daten. Geschenktexte sind personenbezogene Bestellinformationen und keine Marketingdaten. Lege Aufbewahrung und Umgang mit Export-/Löschanfragen passend zum Betrieb fest.
- Kein ungefragtes Tracking, keine externen Schriftabrufe und kein pauschaler Cookie-Banner als Ersatz für eine Prüfung der tatsächlich eingesetzten Dienste.

## 8. Sicherheit und Wartbarkeit

- Validiere Eingaben fachlich, bereinige sie bei Übernahme und escape Ausgaben passend zum Kontext. Clientvalidierung ergänzt die serverseitige Prüfung.
- Administrationsaktionen benötigen passende Berechtigungsprüfungen und Schutz gegen ungewollte Anfragen. Nonces ersetzen keine Berechtigungsprüfung. REST-Routen erhalten geeignete `permission_callback`-Regeln.
- Nutze native Daten-APIs. Falls eigenes SQL erforderlich ist, verwende vorbereitete Abfragen; keine unkontrollierte Verkettung von Eingaben.
- Prüfe im eigenen Plugin die WooCommerce-Abhängigkeit. Deaktiviertes WooCommerce darf keine fatalen Fehler auslösen.
- Nutze WordPress Coding Standards, eindeutige Namespaces/Präfixe und übersetzbare UI-Texte mit passenden Textdomains. Halte Funktionen klein und Geschäftsregeln an einer zentralen Stelle.
- Template-Overrides nur bei tatsächlichem Bedarf. Dokumentiere Herkunft und Version; prüfe sie nach WooCommerce-Updates. Keine umfangreiche Kopie fremder Templates ohne Änderungsbedarf.
- Seeds und Migrationen müssen wiederholbar sein, ohne Bestellungen oder nachträgliche Backend-Änderungen zu überschreiben. Keine Datenbank-Resets, pauschalen Löschungen oder Produktimporte auf Produktion ohne ausdrücklichen Auftrag und geeignete Sicherung.
- Bestehende Autorisierung für Entwicklung nicht erneut abfragen. Produktivveröffentlichung, reale Zahlungen, kostenpflichtige Buchungen und irreversible Änderungen benötigen einen entsprechenden Auftrag. Bereite vorher eine konkrete, prüfbare Umsetzung vor.

## 9. Offene Angaben und Freischaltung

Führe diese Punkte als offene Entscheidungen, statt Werte oder Rechtsinhalte zu erfinden:

- Tatsächliche Honigsorten, Geschmack, Inhalt, Verpackung und verfügbare Menge nach der Ernte.
- Kalkulierte Produktpreise, steuerliche Behandlung, Grundpreisangaben und Versandkosten.
- Liefergebiet, Lieferbeginn und belastbare Lieferzeiten.
- Endgültige Geschenkbox, kostenlose Karte und Ablauf für Druck oder Handschrift.
- Betreiber-/Kontaktdaten, Zahlungsanbieter, Rechnungserstellung und Versandprozess.
- Impressum, Datenschutz, Versandinformationen, Rücktritts-/Widerrufsinformationen und weitere erforderliche Shopangaben. Die einschlägige elektronische Rücktrittsfunktion aus der V5-Übergabe anhand aktueller Anforderungen prüfen und umsetzen.
- Vollständige Lebensmittelkennzeichnung und online erforderliche Produktinformationen einschließlich Herkunft. Regionale Erzählung ersetzt die Kennzeichnung nicht.
- Termine und Bedingungen für das Kastaniensammeln sowie eine gegebenenfalls benötigte Anmeldung.

Eine öffentliche Verkaufsfreigabe erfolgt erst, wenn die betroffenen Angaben und Funktionen bestätigt sind. Behaupte nicht allein aufgrund einer technischen Prüfung, der Shop sei rechtssicher.

## 10. Umsetzung und Abnahme

Arbeite in überprüfbaren Schritten: Umgebung und Architektur, Theme und Inhalte, Produktdaten, Warenkorb, Geschenkfunktion und Checkout, Zahlung/Mails, anschließend Abnahme. Richte Sprache für Österreich, EUR und die Zeitzone `Europe/Vienna` passend zum Betrieb ein.

Prüfe den echten WordPress-/WooCommerce-Shop neu. Die V5-Prüfung der HTML-Vorschau ist kein Backend- oder Zahlungstest.

| Bereich | Mindestprüfung |
| --- | --- |
| Gestaltung | Startseite, Produkt, Geschenkbox, Geschichte, Kastanien, Warenkorb und Checkout bei 320, 390, 768 und 1440 px; keine Überläufe oder fehlenden Bilder |
| Navigation | Direkte URLs, Neuladen, Zurück/Vorwärts, Mobilmenü, Produktfilter und verständliche 404-Seite |
| Verkaufsfreigabe | Testkäufe funktionieren lokal; öffentliche Freigabe, Verfügbarkeit und direkte API-Aufrufe entsprechen der jeweiligen Betriebsphase |
| Eigenkauf | Gastbestellung, Mengenänderung, Entfernen, leere Pflichtfelder, ungültige E-Mail, vollständige Prüfansicht |
| Geschenk | Für mich/Freund, mehrere Boxen mit einer Karte, 240-Zeichen-Grenze, leere Karte, Abwählen, entfernte Box, Empfängeradresse und ausländische Rechnungsadresse |
| Daten | Warenkorb nach Neuladen, Geschenkangaben in HPOS-Bestellung und Packansicht, keine Übernahme einer alten Karte in eine neue Bestellung |
| Berechnung | Versand, konfigurierte Steuern, Grundpreis, Bestand bei Einzelglas und Set, geänderte Verfügbarkeit; keine Manipulation durch Clientpreise |
| Zahlung | Erfolg, offen, Abbruch, Fehler, erneuter Klick und wiederholtes Anbieterereignis; Status, Bestand und Mails jeweils korrekt |
| Zugänglichkeit | Tastatur, sichtbarer Fokus, Fehlerzuordnung, Kontrast, Vergrößerung und gezielter Screenreader-Test |
| Technik | Relevanter PHP-/JS-Lint, vorhandene Tests, keine neuen Konsolenfehler oder PHP-Warnungen; Cache trennt Warenkorb und personalisierte Bestellseiten |

Nutze automatisierte Tests vor allem für Geschäftsregeln und Integrationsrisiken: Verkaufsfreigabe, Geschenkvalidierung, Preis-/Bestandsprüfung und Zahlungsstatus. Prüfe Darstellung und reale Kaufabläufe zusätzlich im Browser. Erzeuge keine Tests, die nur triviale Implementierungsdetails nachbilden.

Liefere zum Abschluss den nachvollziehbaren Code, Einrichtungsschritte, tatsächlich ausgeführte Prüfungen, offene Punkte und Hinweise für Betrieb/Updates. README muss lokale Einrichtung, Build, Staging, Konfiguration, Produktpflege und Wiederherstellung erklären. Dokumentiere nicht ausgeführte Prüfungen ausdrücklich. Melde „verkaufsbereit“ erst nach abgeschlossener fachlicher und technischer Freischaltungsprüfung.

## Offizielle technische Referenzen

Beim Erstellen dieser Datei am 30. September 2026 herangezogen. Prüfe bei der Umsetzung die Dokumentation zur konkret eingesetzten Version; diese Links sind keine Versionsfestlegung.

- WordPress: [Global Settings and Styles / theme.json](https://developer.wordpress.org/themes/global-settings-and-styles/)
- WordPress: [Security APIs](https://developer.wordpress.org/apis/security/)
- WooCommerce: [Additional checkout fields](https://developer.woocommerce.com/docs/block-development/extensible-blocks/cart-and-checkout-blocks/additional-checkout-fields/)
- WooCommerce: [HPOS extension recipe book](https://developer.woocommerce.com/docs/features/orders/high-performance-order-storage/recipe-book/)
