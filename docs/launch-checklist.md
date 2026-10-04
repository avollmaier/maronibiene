# Offene Angaben und Freischaltung

Aktualisierte Abnahme: vollständiger aktueller Lauf für Theme 0.4.17/Core 0.5.12 **123/123 bestanden**, JSON-Nachweis in der Prüfchronik. Railway-PHP-Healthcheck inzwischen 200/`ok`, geprüfte WordPress-Routen weiterhin 500 wegen fehlgeschlagener Datenbankverbindung. Vorlagenkorrektur und konkrete Verbindungshinweise in [Railway](railway.md); tatsächliche externe Variablen und SQL-Verbindung nicht abgenommen. Die folgenden älteren Einzelprüfstände sind keine Produktionsfreigabe.

Entwicklungsstand: lokaler Shop mit V5-Hauptseiten, Produktansichten, gemeinsamem Glasbestand, Geschenk-Checkout, HPOS, Packansicht, Terminbuchung, elektronischem Widerruf und Datenschutzwerkzeugen. Aktueller Stand Theme 0.4.17/Core 0.5.12: gemeinsame Navigation, dezente Bewegung, TranslatePress 3.3.7, Live-Warenkorbmarke, reduzierter Footer, einheitliches Impressum, überarbeitete FAQ, englische Browser-/Social-/JSON-LD-Beschreibungen, regionale deutsche HTML-Kennung und entfernte externe Emoji-CDN-Aufrufe. Die zwei zuletzt beanstandeten Über-uns-Blöcke sind entfernt. Vollständige Suite des vorigen Stands mit **122 Browserprüfungen** bestanden; die CI-Korrekturen zusätzlich gezielt geprüft, siehe Prüfchronik. Apache-MPM-Startabsicherung zusätzlich isoliert geprüft. Der neue Betreiberlog bestätigt erfolgreichen Apache-Start, aber noch keine Datenbank-/Shop-Erreichbarkeit oder vollständige Railway-Betriebsabnahme. Je 49 Gläser als Eröffnungsbestand übernommen. Anbieter-Onboarding, fachliche Angaben und öffentliche Freischaltung bleiben offen. Technische Kaufsperre auf ausdrücklichen Wunsch entfernt.

- [ ] Sorten, Geschmack, Herkunft, Füllmengen, reale Verpackung und Erntemengen bestätigen.
- [ ] Produktpreise, Steuerbehandlung, Grundpreise und Versandkosten kalkulieren.
- [ ] Liefergebiet, Lieferbeginn und Lieferzeit bestätigen.
- [ ] Geschenkbox, kostenlose Karte und Pack-/Druckprozess bestätigen.
- [x] Gemeinsame Lagerbestände für Sets/Einzelgläser implementieren und native Rückbuchung bei Storno/Fehler lokal mit HPOS prüfen. Reale Bestände und Abwicklung noch abnehmen.
- [x] Ausdrücklich vorgegebenen Eröffnungsbestand von 49 Gläsern je Sorte lokal übernehmen; keine unabhängigen zusätzlichen Setbestände und kein Auffüllen bei Setup-Wiederholung.
- [ ] Betreiber-/Kontaktdaten ergänzen.
- [x] WooPayments und offizielle PayPal-Integration ausgewählt und lokal installiert; Visa/Mastercard/Klarna vorgesehen.
- [ ] Händler-Onboarding und echte Anbieter-Testabläufe/Webhooks abnehmen.
- [ ] Rechnungserstellung und Versandprozess festlegen; Umgang mit Rechnung im Geschenk prüfen.
- [ ] Impressum, Datenschutz, Versand-, Rücktritts-/Widerrufsinformationen fachlich prüfen.
- [x] Elektronische Rücktrittsfunktion technisch umsetzen und lokal über HTTP, HPOS und Mailfehlerprüfungen testen.
- [ ] Vollständige Belehrung/Musterformular und produktive Bestätigungszustellung abnehmen.
- [ ] Vollständige Lebensmittelkennzeichnung und online erforderliche Informationen prüfen.
- [ ] Datenschutzprozesse, Aufbewahrung, Export-/Löschanfragen festlegen.
- [ ] Sammeltage, Ort, Bedingungen und gegebenenfalls Anmeldung bestätigen.
- [ ] Backend, Geschenkfunktion, HPOS, Preis/Bestand, Zahlungen, Mails und personalisierte Cache-Ausnahmen abnehmen.
- [x] Geschenkmodell lokal mit echter Store API und HPOS prüfen: eine Karte, 240 Unicode-Zeichen, leere Karte, Abwählen, entfernte Box und neue Bestellung ohne alte Nachricht.
- [x] Packansicht gegen Gäste/ungültige Nonce absichern und HTML-Ausgabe prüfen.
- [ ] Zugänglichkeitsbefund des nativen WooCommerce-E-Mail-Autocomplete-Feldes beheben (siehe Entscheidungen); gesamte Checkout-Abnahme durchführen.
- [ ] Getrennte Rechnungsadresse im Freund-Modus zusätzlich mit Tastatur und angemeldetem Kunden prüfen; komfortable automatische Trennung nur mit dokumentierter API.
- [x] V5-Seiten, Produkte, Warenkorb und Checkout bei 320, 390, 768 und 1440 px automatisiert auf Bilder, Überläufe, JavaScript-Fehler und definierte WCAG-Regeln prüfen; aktuelle Screenshots visuell kontrollieren.
- [x] Deutsch-/English-Sprachwechsel, native Geschenk-/Warenkorbdaten, übersetzte FAQ und aktuelle Bildbeschreibungen lokal prüfen.
- [x] Englische Browser-/Social-Titel und Beschreibungen sowie Canonical-/Sprachverweise lokal integrieren und prüfen (Core 0.5.10).
- [x] Englische WebSite-/Produktbeschreibungen in JSON-LD integrieren; zwölf Seiten/all vier Produkte sowie unveränderte native Angebotsdaten lokal prüfen (Core 0.5.11).
- [ ] Vollständige mehrsprachige Sitemap-Ausgabe und externe Suchmaschinenabnahme prüfen.
- [x] Apache-Start im Deployment-Image absichern; gemeldeten MPM-Konflikt lokal reproduzieren und Behebung per PHP-Healthcheck prüfen.
- [ ] Neues Image auf Railway übernehmen und dort Start/Healthcheck/Betrieb prüfen; lokaler Container-Test ersetzt das nicht.
- [ ] Tastatur, Fokus, Vergrößerung, Kontrast und gezielten Screenreader-Test durchführen.
- [x] Sprunglink und Mobilmenü mit reiner Tastatur sowie doppelte Textgröße auf den vier Haupt-/Geschenkseiten bei 320/390/1440 px automatisiert prüfen. Dies ersetzt nicht die übrige manuelle Zugänglichkeitsabnahme.
- [ ] Wiederherstellung auf Staging testen.
- [x] Lokale separate Wiederherstellung einschließlich HPOS-Testbestellung, Medienfingerprints und vollständigem nativen Testkauf prüfen. Keine Abnahme eines externen Stagings.
- [ ] Pflichtangaben auch für einen reinen Vorverkaufsauftritt vervollständigen.
- [ ] Fachliche und technische Shop-Abnahme abschließen; Veröffentlichung gesondert beauftragen. Keine zusätzliche technische Kaufsperre gemäß aktueller Vorgabe.
