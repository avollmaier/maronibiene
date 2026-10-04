# Abschlussabgleich mit Auftrag, AGENTS.md und V5

## Erneuter Blockierungsabgleich · fehlende externe Erstübernahme

Nach Wiederaufnahme und drei aufeinanderfolgenden Runden zum fehlenden externen Verwaltungszugriff bleibt die Freigabe an derselben Zugriffs-/Übernahmegrenze hängen. Neuester read-only GET bestätigt **302 nach `/wp-admin/install.php`**, nicht den früheren Datenbank-HTTP-500-Stand. Kein Railway-Verwaltungstool verfügbar. Datenbankname, Tabellenpräfix, vorhandene Inhalte und Upload-Persistenz deshalb extern nicht geprüft; keine Erstübernahme autorisiert durchgeführt. Sichere öffentliche Diagnose und die konkrete Übergabeanleitung sind abgeschlossen. Lokale 123er-Suite bleibt bestanden; nicht als Nachweis für einen veröffentlichten Shop umgedeutet.

Weitere Umsetzung für die Produktionsabnahme erneut **blockiert**, bis die Zielinstallation geprüft und der vorbereitete Inhalt übernommen werden kann bzw. geeigneter Railway-Zugriff verfügbar ist. Nicht aufgrund Schwierigkeit oder eines wartenden Jobs blockiert: aktuell kein bestätigter laufender Migrationsprozess. Keine automatische Installer-Ausführung, kein pauschaler Import und keine erneuten Rückfragen.

## Blockierungsabgleich · nach drei aufeinanderfolgenden Zielrunden

Die Datenbank-Verbindungsblockade wurde in der ersten Runde mit Vorlagenkorrektur, danach erneut und nun zum dritten Mal direkt öffentlich geprüft: PHP-Healthcheck 200/`ok`, WordPress-Startseite 500 mit Datenbank-Verbindungsfehler. Keine verfügbare Railway-Verwaltung, kein Railway-CLI, keine autorisierte Möglichkeit, die tatsächlichen DNS-/SQL-/Zugangseinstellungen zu prüfen oder zu korrigieren. Sichere öffentliche Leseprüfungen und lokale Konfigurationskorrektur ausgeschöpft; kein weiterer gleichartiger lokaler Test behebt die externe Verbindung.

Vorherige Runde: **kein Fortschritt**, nur unveränderte Blockade bestätigt; kein lebender Prozess/Job, auf den verifiziert gewartet wird. Gesamtziel nicht erreicht. Weitere Freigabe **blockiert**, bis externe Verbindung korrigiert oder ein passender Verwaltungszugriff verfügbar ist. Händler-/Fachdaten-/Rechts- und manuelle Abnahme bleiben zusätzlich offen. Keine Rückfrage, keine Zugangsdaten angefordert, kein Reset, kein Deployment und keine reale Zahlung. Aktueller lokaler 123/123-Testnachweis und alle implementierten Inhalts-/UI-/CI-Korrekturen bleiben erhalten.

## Fortsetzung · konkreter Datenbank-Restbefund

Vorige Runde war Fortschritt: vollständige aktuelle 123er-Suite und erstmals direkter externer HTTP-Befund. Erneute Prüfung zeigt veränderten externen Zustand: PHP-Healthcheck jetzt 200/`ok`, alle sechs geprüften WordPress-Routen 500/Database Error. In der Railway-Vorlage einen belegten falschen Plattformvariablennamen korrigiert und Apache-Port ergänzt; tatsächliche externe Verbindung bleibt unbewiesen. Keine Produktivdaten geändert oder zurückgesetzt. Auftrag weiterhin nicht insgesamt abgeschlossen; externe Datenbankverbindung und die bereits dokumentierten Freischaltungspunkte benötigen externe Zustandsänderung bzw. Zugriff.

## Fortsetzung · vollständiger aktueller Testlauf und externe Adresse

Vorige Fortsetzung lieferte neue Betreiberbelege für erfolgreichen Apache-Start, keine Shop-Erreichbarkeit. Diese Runde bringt stärkere Gesamtevidenz: **123/123** aktuelle Browserprüfungen für Theme 0.4.17/Core 0.5.12 bestanden, maschinenlesbares JSON mit null übersprungenen/fehlgeschlagenen/flaky Tests gespeichert. Veraltete Übergabehinweise korrigiert. Keine zusätzlichen Text-/Designänderungen ohne belegten Restfehler vorgenommen.

Mit der nun bekannten Railway-Adresse direkte, nicht mutierende HTTPS-Prüfungen ausgeführt: Startseite und PHP-Healthcheck antworten **502**. Der vorige fehlende externe HTTP-Nachweis ist damit durch einen konkreten Restbefund ersetzt. Apache-Port 80 lokal belegt; Railway-Konfigurationsabgleich dokumentiert, aber ohne Verwaltungszugriff weder tatsächliche Portabweichung bewiesen noch dort behoben. Anbieter/Fachdaten/manuelle Abnahme weiterhin offen. Kein Gesamtabschluss und keine erneuten Rückfragen.

## Fortsetzung · externe CI-Assertionen

Die aktuelle 122er-Suite für 0.4.16/0.5.11 ist vollständig bestanden und per JSON belegt. Anschließend lieferte der Betreiber konkrete Fehler aus einer frischen GitHub-Umgebung. Sie haben Vorrang vor der Annahme, ein lokaler grüner Lauf belege jeden Erstaufbau. Externen Emoji-Fallback, regionale HTML-Kennung und hart angenommenes Editor-i18n-Label in 0.4.17/0.5.12 korrigiert. Elf betroffene Tests und ein neuer native-Ersteinstiegsfall lokal bestanden. Kein externer grüner Lauf behauptet; GitHub-Workflow-Liste über verfügbare Verbindung nicht zugänglich (404). Kein Retry als Ersatz für Korrekturen und keine Netzwerkassertion entfernt. Details in der Prüfchronik.

## Fortsetzung · strukturierte Beschreibungen

Vorige Runde: tatsächlicher Fortschritt durch Apache-Startabsicherung. Den anschließend offen festgehaltenen JSON-LD-Befund jetzt in Core 0.5.11 korrigiert. Regressionstest vor der Korrektur fehlgeschlagen, anschließend **7/7** gezielte Sprach-/Commerce-/Cookieprüfungen bestanden. Allgemeine Website-Beschreibung auf zwölf englischen URLs und Beschreibungen aller vier Produkte geprüft; Preise, Währung, Angebotsdaten und Verfügbarkeit stimmen mit deutschen Ausgaben überein. Keine Backend-Texte überschrieben, keine Rezensionen erfunden, kein neuer Generator. Image neu gebaut und beide MPM-Startfälle erneut bestanden.

Der letzte vollständige 121er-Lauf gehört zu Core 0.5.10; für die zwei zusätzlichen Beschreibungsfilter wurde die betroffene Oberfläche gezielt geprüft, kein vollständiger 122er-Lauf behauptet. Sitemap-/externe Suchmaschinenabnahme, tatsächliches Railway-Redeploy, Händlerverbindungen, fachliche/rechtliche Freigaben und manuelle Zugänglichkeitsabnahme bleiben offen. Kein Zielabschluss allein aufgrund der lokalen Tests.

## Fortsetzung · englische Metadaten und gemeldeter Apache-Startfehler

Konkreter Fortschritt: englische Browser-/Social-Titel und Beschreibungen mit bestehenden Plugins integriert und überprüft, aktuelle Core-Version 0.5.10. Gefüllter Checkout hält Grußtexte aus Metadaten heraus. Vollständiger 121er-Lauf laut Abschlussmarker bestanden. Nachfolgend auf ausdrückliche Fehlermeldung des Betreibers Container-Start gegen konkurrierende MPMs abgesichert; gemeldeten Fehler in temporärem Container reproduziert und Behebung mit PHP-HTTP-Healthcheck nachgewiesen. Externes Railway-Image/Deployment nicht zugänglich und nicht als repariert behauptet.

Neuer direkter Restbefund: allgemeine WebSite- und WooCommerce-Produktbeschreibung im JSON-LD bleiben englischen URLs zufolge deutsch. Die Internationalisierung ist daher noch nicht insgesamt abgeschlossen. [Aktueller Prüfstand](verification.md) hält Belege und Grenzen fest. Kein vollständiger Zielabschluss, keine Rückfragen und keine reale Zahlung.

## Fortgesetzter Abschlusscheck · 4. Oktober 2026, FAQ-/Inhaltsrevision

Vorherige Zielrunde: **Fortschritt**, mit nativem Live-Warenkorbzählwerk, Sprachintegration, reduziertem Footer und einheitlichem Impressum. Aktuelle Anweisungen und Arbeitsstand erneut geprüft. Die früheren R3-/0.4.12-Nachweise sind historische Prüfstände, keine Beweise für jeden späteren Inhaltseingriff.

Neuer konkreter Befund: englische Hauptseiten hatten noch deutsche bzw. dateinamenbasierte Bildbeschreibungen und eine deutsche Produkt-FAQ-Regionsbezeichnung. In der [Revision 0.4.16/0.5.9](faq-revision-2026-10-04.md) korrigiert. Alle FAQ-Antworten auf ausdrücklichen Folgeauftrag verbessert; die beiden unteren Über-uns-Blöcke nach neuestem Screenshot entfernt. Keine ausgedachten Betriebs- oder Rechtsangaben ergänzt. Wiederholte Migrationen erhalten den neuen Zustand und spätere Backend-Bearbeitungen.

Ein weiterer belegter Restpunkt ist die teilweise noch deutsche SEO-/Browser-Titelausgabe unter englischen URLs. Die vollständige Internationalisierung ist daher **nicht abschließend belegt**. Händlerkonten, echte Anbieter-Testereignisse, externe Betriebsabnahme, fachliche Daten und manuelle Zugänglichkeitsabnahme bleiben unverändert offen. Ziel nicht als abgeschlossen markiert und keine Rückfragen gestellt.

## Erneute Prüfung · 4. Oktober 2026

Die vorherige Zielrunde brachte tatsächlichen Fortschritt: neue CSS-Korrekturen, drei zusätzliche Textvergrößerungsprüfungen, vollständiger 81/81-Lauf, isolierte Bestellung/Wiederherstellung und bytegeprüfte R3-Pakete. Keine abgeschlossene Produktionsfreigabe daraus abgeleitet.

Aktuellen Quellstand, AGENTS.md, V5-Abschlussprüfung und Versand-Freischaltungsblatt erneut gelesen. Die zwischenzeitlich gestoppten lokalen Dienste ohne Datenreset wieder gestartet; WordPress, Datenbank und Mailpit sind erreichbar. Gezielte neue HTTP-/Browserprüfung der 14 öffentlichen Seiten einschließlich Titel/Social-Metadaten bestanden: keine 2027-Verkaufsankündigung oder benannten generischen Floskeln. Hero und Geschichte führen weiterhin die Wir-Perspektive und wesensgemäße Haltung; Namen stehen bei den Personenporträts. Kein weiterer redaktioneller Eingriff ohne konkreten Befund.

Aktuelle Pluginprüfung erneut bestanden: WooCommerce, WooPayments, PayPal Payments, SEO Framework und Core aktiv; native Cart/Checkout-Blöcke und HPOS vorhanden. Alle drei vorgesehenen Zahlungs-Gateways registriert, aber weiterhin deaktiviert und nicht verfügbar. Der Quellenhinweis auf Österreich/Deutschland entspricht dem dokumentierten aktuellen Versandentwurf; kein unbelegtes Lieferland ergänzt oder entfernt.

Weiterhin nicht bewiesen: verbundene Händlerkonten und echte Anbieter-Testereignisse, produktive Infrastruktur/Mailzustellung, bestätigte Produkt-/Rechtsdaten und vollständige manuelle Zugänglichkeitsabnahme einschließlich des bekannten nativen Autocomplete-Befunds. Keine zusätzliche Frage, keine reale Zahlung, kein öffentliches Deployment und keine Freigabe von Entwurfsdaten. R3 bleibt das am 3. Oktober geprüfte Installations-/Quellpaket; diese neue Auditnotiz ist eine spätere Dokumentationsänderung, kein neuer Runtime-Release.

## Abgleich · 3. Oktober 2026

Stand: 3. Oktober 2026. Vorherige Zielrunde: **Fortschritt** durch Header-/Checkout-Korrektur, komplette native Bestellung, Wiederherstellungsnachweis und geprüfte Installationspakete. Dieser Abgleich setzt Erfolg nicht mit einer grünen Testsuite gleich.

Nach ausdrücklicher Wiederaufnahme zusätzliche Warenkorb-/Checkout-Fehler bei 200 % Text korrigiert. Theme 0.4.10, vollständige Suite 81/81 bestanden; Eingabe- und Checkboxdetails zusätzlich visuell geprüft. Externe Freischaltungspunkte bleiben unverändert offen.

## Anforderungen und Belegumfang

| Anforderung | Autoritativer Beleg | Einordnung |
| --- | --- | --- |
| Echter WordPress-/WooCommerce-Shop statt HTML-Simulation | Aktive Plugins, native Cart/Checkout, HPOS und vollständige isolierte Browserbestellung | Lokal belegt; externe Händlerfreigabe fehlt |
| V5-Marke, Seitenstruktur, lokale Schriften, Themen, Bilder | Theme/Tokens, byteidentisches Originalbild, Haupt-/Produktseiten und vier Layoutbreiten im Browser | Lokal geprüft; spätere Logo-/Textvorgaben haben dokumentiert Vorrang |
| 2027-Verkaufsankündigung überall aus der Website entfernen | Gerenderte Texte und Titel/Social-Metadaten auf 14 öffentlichen Seiten; eigener Code ohne aktive Jahresankündigung | Für laufende öffentliche Shopseiten belegt; historische V5-Referenzen archiviert |
| Natürlichere gemeinsame Geschichte, keine kontextlosen Namenszeilen | Gerenderter Hero ohne Personen-Aufzählung; Wir-Geschichte und wesensgemäße Haltung; Namen bei Porträts/Betreiberinformationen | Haupt-/Geschichtsseiten geprüft, keine erfundenen Erlebnisse |
| Konsistente Header, Karten, responsive Gestaltung und dezente Bewegung | Sechs Headerbreiten, vier Seitenbreiten, Textverdopplung, Screenshots, reduzierte Bewegung | Automatisiert und gezielt visuell geprüft; keine visuelle Perfektionsbehauptung auf allen Geräten |
| Editierbare Inhalte, echte URLs, Warenkorb nach Reload und Bestandsstrategie | Wiederholbarer Import, Editor-/Navigationstests, Store-API-/HPOS-Integration, Sets und Storno | Lokal belegt |
| Geschenke: eine Karte, Unicode-Grenze, Abwählen/Entfernen, Absender, getrennte Adressen | Integrationsprüfungen, nativer Testabschluss, Packansicht, Browser-/Tastaturprüfungen | Lokal belegt; realer Druck-/Packprozess fehlt |
| Gast-Eigenkauf, Pflichtfelder und ungültige Eingaben | Store-API-/Checkout-Prüfungen und sichtbare native E-Mail-Fehler | Lokal geprüft; Anbieterzahlung fehlt |
| Sammeltage | HTTP-Anmeldung, Kapazitätsprüfung, Mailpit, Backend | Lokaler ausdrücklich markierter Demo-Termin; keine bestätigten realen Termine |
| Pluginverwendung und Anbieterintegration | Vier offizielle Prüfsummen, native Block-/Gateway-Registrierung und HPOS | Einbau geprüft; Konten unverbunden, Erfolg/Abbruch/Fehler/Webhooks nicht belegt |
| Zahlungserfolg nicht aus Klick ableiten, offene Bestellung erklären | Native Test-Vorkasse bleibt on-hold/unbezahlt, Reload ohne Doppelanlage | Offline-Szenario belegt; keine Übertragung auf Visa/Klarna/PayPal |
| Recht, echte Produkte, Kennzeichnung, Preise, Steuer, Versand, Datenschutzfristen | Backend-Entwurfsstatus und offene Freischaltungsdokumentation | Betriebsangaben nicht abschließend bestätigt; keine rechtssichere Freigabe |
| Mails | Lokale Mailpit-Bestätigung und Fehlerbehandlung | Transportannahme geprüft, produktive Zustellung nicht belegt |
| Zugänglichkeit | Automatische WCAG-Regeln, Tastatur, Fehlerzuordnung, Fokus, doppelte Schrift | Teilprüfung; nativer Autocomplete-Befund und manueller Screenreader-/Zoomtest offen |
| Wiederherstellung, Staging, Deployment und Übergabe | Lokaler Restore mit positiver HPOS-Bestellung/Medienvergleich; Docker-Build, ZIP-Prüfung, README | Lokal belegt; externes Staging und öffentliches Deployment fehlen |

## Keine abgeschlossene Produktionsfreigabe

Offene Händlerverbindungen, echte Anbieterereignisse, bestätigte Produkt-/Rechtsdaten, externe Infrastruktur und manuelle Zugänglichkeitsabnahme verhindern die Aussage „vollständig fertig und verkaufsbereit“. Sie werden nicht durch erfundene Angaben, einen Fake-Gateway oder einen angeblichen Zahlungserfolg ersetzt.

Der Nutzer hat Rückfragen ausgeschlossen und übernimmt die PayPal-Verbindung selbst. Deshalb keine erneute Zugangsdaten- oder Entscheidungsabfrage. Ziel-Domain kastaniengold.at und angegebener PayPal-Kontakt sind dokumentiert, aber keine verbundenen Dienste. Das Ziel bleibt bis zu hinreichender Gesamtbeweisführung offen.
