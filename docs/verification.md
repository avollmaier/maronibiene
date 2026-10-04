# Tatsächlich ausgeführte Prüfungen

## 4. Oktober 2026 · Warenkorbanzeige und rahmenloser Mobilbutton

Theme **0.4.21**, Core unverändert. Vor Änderung **3/3** native Zählertests bestanden; das Positionsproblem war damit von einer ausgebliebenen Datenaktualisierung unterscheidbar. Zahl jetzt am eigenen Taschensymbol statt an der vollen Linkfläche befestigt. Transparente Öffnen-/Schließenbuttons ohne Rahmen/Schatten; Touch hinterlässt keinen Fokusrahmen, Tastatur behält einen sichtbaren braunen 2-px-Fokus.

Abschließender gezielter Browserlauf **10/10 bestanden (1,4 Minuten)**: Menü auf sieben Routen bei 320/390/768/900 px, echter mobiler Touch-Kontext, Escape/Fokus, Mengen 2/3/4/3, Reload, Seitenwechsel und leeren Warenkorb bei 320/390/900/1440 px, sowie Deutsch/English mit erhaltenem Warenkorb und Geschenktext. Zahl überlappt das Symbol, aber weder Beschriftung noch Bildschirmrand; kein horizontaler Überlauf. Visuelle Headerprüfung bei 320/390 px mit drei Artikeln, ohne verdeckende Warenkorbmeldung; Screenshots `.local/screens/cart-count-320.png` und `cart-count-390.png`. PHP- und Test-JavaScript-Syntax sowie `git diff --check` bestanden. Kein erneuter vollständiger Browserlauf und kein produktives Deployment; Initialversorgung/Datenbank unverändert.

## 4. Oktober 2026 · EU-Erstversorgung und einheitliches Mobilmenü

Theme **0.4.20/Core 0.5.15**. Isolierter Deploymentlauf `bash tools/verify-deployment.sh` erfolgreich: neue Datenbank mit 8/8/16/25 EUR, 50 Gläsern je Sorte, gemeinsamem Setbestand, aktuellen Kurz-/Langbeschreibungen, drei Postzonen und 27 EU-Ländern. Native Store-API-Prüfung akzeptiert alle 27 gültigen Beispieladressen bei unabhängiger Schweizer Rechnungsadresse; AT-/DE-Formatfehler, ausgeschlossene Länder und Gebiete werden zurückgewiesen. Endgültiger Checkout weist eine gesperrte Liefer-PLZ zurück. Mengen 2/3/6/7/12/13/25, Geschenkbox, gemischter Warenkorb, 10-kg-Grenze, ungültige Kapazitäten und leerer Warenkorb geprüft. Unterbrochene HPOS-Erstversorgung wird wiederaufgenommen; erneutes Deployment erhält Backendpreise, Bestand, Paketgebühren, Einstellungen und Bestellung. Log `.local/eu-deployment-verification.log`. Keine spätere automatische Commerce-Migration.

Vorheriger Integrationsversuch enthielt einen fehlerhaften stdin-Aufruf und führte den separaten Prüfschritt nicht aus; dieser Lauf zählt nicht als dessen Erfolg. Dateikopie und expliziter Abschlussmarker ergänzt. Der folgende Lauf deckte auf, dass WooCommerce beim partiellen Adressupdate den Zusatzfeldhook nicht aufruft; dokumentierten REST-Validierungsfilter ergänzt und anschließend alle genannten Assertions tatsächlich bestanden.

Browserlauf Header/Seiten **64/64 bestanden (1,8 Minuten)**: responsive Seiten, Bilder, Fehlerrouten, Filter, native Redaktion, automatisierte axe-Prüfungen und Menübedienung. Anschließend mit Original-Logo und identischer Menüpalette **13/13 bestanden (1,5 Minuten)**: Menü bei 320/390/768/900 px auf sieben Routen, Headergeometrie auf sechs Seiten und sechs Breiten, aktive Navigation, sowie native Backendpflege der sechs Paketparameter. Nach dem abschließenden Logoabstand-Abgleich zusätzlich **4/4 Menütests bestanden (33,8 Sekunden)**, einschließlich expliziter Prüfung, dass Logo und erste Linkzeile nicht überlappen. Die Einstellungsseite erzeugt keine zusätzlichen Fehler gegenüber der normalen WooCommerce-Versandseite; beim vorherigen Einstieg wurde ein bestehender nativer React-299-Fehler beobachtet, kein genereller fehlerfreier Administrationsbereich behauptet.

Lokale Bestands-/Buchungs-/Betriebsprüfung `tools/verify-operations.php` bestanden. PHP-Syntax von Navigation und Versandvalidierung sowie `git diff --check` bestanden. Standard-Packmodell ist berechnet, nicht an echten Kartons gemessen; siehe [Versandmodell](shipping.md). Kein Railway-Deployment, keine Änderung der produktiven Datenbank, kein Zahlungsvorgang. Lebensmittel-/Verpackungsabgleich, Steuern, Zahlung/Mail und fachliche Freischaltung bleiben offen. Die bestehende lokale Datenbank behält ihre vorherigen Preise und Versandzonen.

## 4. Oktober 2026 · Weiterleitung zum Installer

Auf Betreiberhinweis direkte read-only HTTPS-Prüfung: `/` antwortet **302** mit Location `https://kastaniengold-production.up.railway.app/wp-admin/install.php`, ohne Datenbankfehlermeldung im Antworttext. Separater GET auf den Installer endet nach 15 Sekunden im Timeout; weder erfolgreiches Formular noch Installation behauptet. Das ist ein neuer externer Zustand, nicht weiterhin pauschal HTTP 500. Tatsächliche Zieldatenbank/Tabellenpräfix weiterhin nicht einsehbar; leere Datenbank ist plausibel, aber nicht bewiesen.

Railway-/README-Übergabe ergänzt: Code-Deployment ist keine Inhaltsmigration; Ziel-/Präfixprüfung vor Neuinstallation, Staging-Übergabekopie, keine ungeprüfte Übernahme lokaler Testkonten/Bestellungen/Demo-Termine, Datenbank/Uploads gemeinsam und serialisierungssicherer URL-Abgleich. Kein Import/Installer-Submit/Reset, kein E-Mail-Versand und keine externe Mutation durchgeführt. Theme/Core unverändert, aktueller 123er-Lauf bleibt gültiger lokaler Teststand, keine externe Produktionsabnahme.

## 4. Oktober 2026 · Railway erreicht PHP, WordPress-Datenbankverbindung schlägt fehl

Erneute öffentliche Leseprüfung: `/railway-health.php` **200**, Text `ok`; sechs WordPress-Routen (`/`, `/geschichte/`, `/kastanien/`, `/en/`, `/cart/`, `/wp-json/`) jeweils **500**, HTML-Titel `Database Error`, „Error establishing a database connection“. Kein Installer ausgelöst und keine Daten verändert. Dies ersetzt den vorherigen aktuellen 502-Befund durch einen konkreteren Datenbank-Verbindungsbefund; der leichte Healthcheck ist kein Datenbank-/Shoptest.

Variablenvorlage korrigiert: Railway-eigenes `RAILWAY_PRIVATE_DOMAIN` statt unbelegt vorhandener `MARIADB_PRIVATE_DOMAIN`, Standard-MariaDB-Port 3306 explizit, Apache-/Healthcheck-Port 80 ergänzt. Service-/Variablennamen und alternative MySQL-Template-Namen erklärt. Offizielle Railway-Dokumentation bestätigt private Domain und Service-Referenzsyntax. Keine externe Konfiguration/Passwörter eingesehen oder geändert, kein Datenbankreset. Theme/Core unverändert; der vorangehende vollständige 123er-Lauf bleibt der aktuelle lokale Browserbeleg. Externe DNS-/TCP-/Authentifizierungsursache ohne verbundenen Verwaltungszugriff noch nicht abschließend bestimmbar.

## 4. Oktober 2026 · Gesamtlauf nach CI-Korrekturen und Railway-HTTP-Abgleich

Aktueller Stand Theme **0.4.17/Core 0.5.12**, saubere Arbeitskopie vor Beginn, anschließend nur Übergabedokumentation korrigiert. Vollständiger Browserlauf `PLAYWRIGHT_JSON_OUTPUT_NAME=.local/browser-full-0.5.12.json npm run test:browser -- --reporter=list,json`: **123/123 bestanden, 6,4 Minuten**, Exit 0. Dauerhaftes JSON: Start `2026-10-04T12:22:54.587Z`, Dauer 382789 ms, expected 123, skipped/unexpected/flaky jeweils 0. Einschließlich beider Editor-Einstiegsfälle, aller Sprach-/Cookieassertionen, 14 öffentlicher Texte/Metadaten ohne 2027-Ankündigung, responsiver Header/Footer/FAQ/Seiten, 200-%-Text, Geschenk-/Warenkorb-/Checkout-, Pack- und Widerrufsprüfungen. Aktuelle read-only Pluginprüfung bestanden: native Cart/Checkout und HPOS aktiv; Händler-Gateways weiterhin deaktiviert/unverfügbar. Kein externer CI-Erfolg daraus abgeleitet.

Neu gelieferter Betreiberlog bestätigt erfolgreichen Apache-Prefork-Start. Öffentliche HTTPS-GETs gegen `kastaniengold-production.up.railway.app/` und `/railway-health.php` liefern dagegen Railway **502**; Wiederholung des Healthchecks ebenfalls 502. Lokal Apache `*:80` bestätigt. Tatsächlicher Railway-Target-Port/Servicevariable nicht zugänglich; Portabweichung ist eine Hypothese, kein bewiesener Serverbefund. Konkreter Abgleich `PORT=80`/Domain-Target-Port 80 in [Railway-Anleitung](railway.md) ergänzt. Keine Produktionsvariablen geändert, kein Deployment gestartet, kein Datenbankzugriff und keine reale Zahlung. Öffentliche Erreichbarkeit bleibt ein belegter Restpunkt.

README-Footerbeschreibung und Versionsstand der Freischaltungscheckliste aktualisiert; öffentliche Inhalte unverändert. Gesamtziel weiterhin nicht als erreicht markiert: produktive Erreichbarkeit, Händler-Testereignisse, fachliche/rechtliche Abnahme und manuelle Zugänglichkeitsabnahme fehlen.

## 4. Oktober 2026 · Gemeldete GitHub-CI-Fehler

Betreiber lieferte die vollständigen Assertionen: externe Anfrage an `s.w.org`, deutsches `<html lang="de">` statt regionalem `de-AT`, fehlender starr als „Einstellungen“ gesuchter Editorbutton und generische `ERR_NETWORK_CHANGED`-Konsolenmeldungen. Keine falsche Gleichsetzung mit einem lokal zuvor grünen Lauf. Direkter Zugriff auf die Workflow-Liste des nun vorhandenen Repositorys über die GitHub-Verbindung antwortete 404; die externe Ursachenanalyse basiert daher auf den gelieferten Logs und den tatsächlichen WordPress-/Pluginquellen, nicht auf angeblich heruntergeladenen CI-Artefakten.

Theme **0.4.17**, Core **0.5.12**: native Emoji-CDN-Fallbacks für öffentliche Seiten/Embeds/Feeds/E-Mails entfernt; Unicode bleibt erhalten. WordPress-Ressourcenhinweis auf `s.w.org` entfernt. Regionale deutsche HTML-Kennung bei tatsächlicher Locale `de_AT` ergänzt, andere Sprachen/Richtungsattribute erhalten. CLI-Probe mit absichtlich generischer `html_lang_attribute`-Übersetzung bestätigt weiterhin `lang="de-AT"`; Emoji-Detektions-/Mailfilter sind ausgehängt. Keine Cookie-/Netzwerkassertion abgeschwächt und kein Fehler ignoriert.

Editor-Test verwendet die tatsächlichen WordPress-i18n-Labels einschließlich Kontextübersetzung des Settings-Buttons statt eines fest angenommenen deutschen Katalogwerts. Den optionalen Ersteinstiegsdialog über seine sichtbare UI schließen. Zusätzlich echten Guide mit ausschließlich speicherinterner `core/preferences`-Persistenz getestet; gespeicherte Administratorpräferenzen werden nicht dafür verändert. **11/11** betroffene Cookie-/Animations-/Sprachprüfungen bestanden (**1,2 Minuten**), anschließend neuer Ersteinstiegsfall separat **1/1** (**11,1 Sekunden**). PHP-/JS-Syntax geprüft. Konsolenfehler bleiben Fehler und erhalten nun zusätzlich Host/Pfad ohne Queryparameter; `ERR_NETWORK_CHANGED` wird nicht pauschal als harmlos eingestuft.

Unmittelbar vor diesen CI-Korrekturen vollständiger Lauf für Theme 0.4.16/Core 0.5.11: **122/122 bestanden, 6,8 Minuten**, dauerhaftes JSON `.local/browser-full-0.5.11.json`: expected 122, skipped/unexpected/flaky jeweils 0. Dieser vollständige Lauf ist historisch und nicht als vollständige 123er-Prüfung der späteren CI-Korrektur umgedeutet. CI speichert ab jetzt zusätzlich einen maschinenlesbaren Bericht im ohnehin geschützten Testartefakt. Externer neuer GitHub-Lauf noch nicht geprüft; kein automatischer Push/Rerun/Deployment vorgenommen.

Aktuelle Pluginprüfung mit Core 0.5.12/native Cart/Checkout/HPOS bestanden, Händler-Gateways weiterhin deaktiviert/unverbunden. Beide POTs und englische Kataloge aktualisiert. Image `7c2e9411ca65ec133bafcc2b1186a6907a17a3b79bdad65e63c11e25801b6824` gebaut. Pakete `.local/dist/ci-2026-10-04/` erfolgreich geprüft, 31 Theme-/34 Core-Dateien bytegleich. Theme-ZIP SHA256 `56e479561d9f3ba6b29cf3a982e6c637c727473a0f69c73d62c4160208748d02`; Core-ZIP `f28c87ea4a9fc561f7a2a7ff7289b628408573720b4a8851bc2ad35699afc850`. Kein neues Plugin installiert und keine fremde Core-Datei verändert.

## 4. Oktober 2026 · Beschreibungen in strukturierten Suchmaschinendaten

Theme **0.4.16**, Core **0.5.11**. Zwei dünne Filter übersetzen vorhandene WebSite-/Produktbeschreibungen; native JSON-LD-Generatoren und sämtliche Kauf-/Angebotswerte bleiben zuständig. Wörterbuch **347** Einträge. Ersttest für native Produktbeschreibung reproduzierte den deutschen Text auf englischer URL und schlug fehl. Danach gezielt **7/7** Browserprüfungen bestanden (**42,5 Sekunden**): zwölf URLs mit WebSite-/Browser-/Social-Metadaten, alle vier Produkte mit unveränderten Preisen/Währungen/Spezifikationen/Verfügbarkeit/SKU und erneut identischer deutscher Beschreibung, gefüllter Warenkorb/Checkout ohne private Grußtexte im Kopfbereich, native Store-API-Mengen/Entfernen/Reload, Produkt-Zugänglichkeit und Gast-Cookie-/Netzwerkprüfung. Kein vollständiger 122er-Lauf daraus abgeleitet.

PHP-/JS-Syntax und aktuelle native Plugin-/HPOS-Verdrahtung geprüft, Übersetzungskataloge neu erzeugt. Deployment-Image `8c613e892c8812c7fe4273e005b157bbabcfc315fde93ebf37d0b33330d6111e` gebaut; eigener geänderter PHP-Code im Image syntaxgeprüft. `bash tools/verify-image-apache.sh` erneut in beiden Startfällen bestanden. Temporäre eigene Testcontainer entfernt; keine Shopdatenbank/-Volumes gelöscht. Neues Core-ZIP `.local/dist/schema-2026-10-04/kastaniengold-core-0.5.11.zip` mit **34 Dateien bytegleich**, SHA256 `49e1396d958a540a49cc17c90b3f15942a17eec7e73d967673551c26c614cdcf`. Theme unverändert, letztes Theme-ZIP bleibt gültig. Railway selbst nicht erreicht/verändert. Keine echte Anbieterzahlung oder Produktionsfreigabe.

## 4. Oktober 2026 · Apache-Startfehler und englische Metadaten

Gemeldeter Deployment-Log: `AH00534: More than one MPM loaded`. Lokal gebautes unverändertes Image hatte genau ein Prefork-Modul und `Syntax OK`; der Fehler war dort zunächst nicht reproduzierbar. Neue Startabsicherung im eigenen Image deaktiviert Event/Worker, aktiviert Prefork und prüft die Konfiguration, bevor der originale WordPress-Entrypoint ausgeführt wird. Railway-Startbefehl in `railway.json` festgelegt, Docker-Kontext und CI ergänzt. Keine externe Railway-Konfiguration eingesehen oder verändert; nicht behauptet, der dort laufende Service sei bereits repariert.

Neues Image `3b0f83b4056038cf0267b476c3eaf7a2eaf7864bea949ac3c1144cc716f50d8e` gebaut. `bash tools/verify-image-apache.sh` bestanden: normaler Start und absichtlich doppelt aktiviertes MPM. Der zweite Test reproduziert zunächst exakt die Fehlermeldung, danach korrigiert der reguläre Wrapper sie; beide PHP-Healthchecks antworten `ok`, genau ein Prefork-Modul geladen, Apache-Syntaxprüfung erfolgreich. Nur eigene kurzlebige Testcontainer entfernt, keine Shopdatenbank oder Volumes verändert. Der erste Testversuch verwendete irrtümlich den datenbankabhängigen Installer und erhielt HTTP 500; nicht als bestandener Starttest gezählt. Danach den eigenständigen vorhandenen PHP-Healthcheck verwendet. Shell- und Railway-JSON-Syntax geprüft.

Vor dieser Deploymentänderung: Theme **0.4.16**, Core **0.5.10**, [englische Browser-/SEO-Metadaten](seo-language-2026-10-04.md) über vorhandene TSF-/TranslatePress-Filter integriert. Neue zwei gezielte Browserprüfungen bestanden. Gesamtsuite mit **121 Tests** gestartet; Prozess danach beendet, `.local/browser-results/.last-run.json` bestätigt `status: passed` und keine fehlgeschlagenen Tests. Terminal-Abschlusssummary nach der Kontextfortsetzung nicht mehr abrufbar; keine Laufzeit daraus behauptet. Keine Theme-/Core-Laufzeitänderung seit diesem Lauf, anschließend nur Container-Startabsicherung/CI/Dokumentation geändert.

Eigene Theme-/Core-PHP-Dateien im SEO-Image und alle PHP-Tools syntaxgeprüft. Pluginprüfung bestätigt Core 0.5.10, native Cart/Checkout und HPOS; Anbieter weiter deaktiviert/unverbunden. 346 Wörterbucheinträge und neu kompilierte eigene Kataloge. Wiederholte SEO-Migration erfolgreich. ZIPs `.local/dist/seo-2026-10-04/` mit 31 Theme-/34 Core-Dateien bytegleich: Theme SHA256 `36ef3357895ca7bb95c56d2726c0bd0eea827b7afb4721d5839df0a3a41bae9b`, Core `8d5383eabd115f4792b8246eb16ec5d92da64f9b6ebfbfde4e670e74542f6914`. Diese ZIPs enthalten Theme/Core, nicht die spätere Apache-Startänderung im Dockerfile.

Offen: tatsächliches Railway-Redeploy und dessen Betriebsabnahme, englische WebSite-/Produktbeschreibungen in JSON-LD, Sitemap-Abnahme sowie unveränderte fachliche, rechtliche, Zahlungs- und manuelle Zugänglichkeitsfreigaben. Kein Produktionsabschluss.

## 4. Oktober 2026 · Alle FAQ-Antworten und reduzierte Über-uns-Seite

Theme **0.4.16**, Core **0.5.9**. Fachliche Änderungen gegenüber dem unmittelbar vorigen Stand: [FAQ-/Inhaltsrevision](faq-revision-2026-10-04.md).

- Alle fünf Homepage- und beide gemeinsamen Produkt-FAQ-Antworten überarbeitet; native Details-Blöcke und vorhandene Kaufwege erhalten. Neue Prüfungen öffnen jede Frage per Tastatur, prüfen die zwei Antwortabsätze, konkrete Geschenk-/Versandhinweise, echte Links und deren HTTP-Ziele in beiden Sprachen bei vier Breiten. Alle vier Produktseiten erhalten die verständliche Grundpreiserklärung und eine englische Regionsbezeichnung.
- Beide im letzten Screenshot beanstandeten unteren Über-uns-Abschnitte entfernt, nicht nur ausgeblendet. Revisionskopie gespeichert. Erneute Migration entfernt **0** weitere Blöcke und stellt nichts wieder her. Gemeinsame Hauptgeschichte bleibt erhalten.
- Acht dateinamenbasierte Medienalternativtexte korrigiert; erneuter Lauf verändert **0** weitere Anhänge. Alle aktuellen Hauptseiten-/Produktbilder haben englische Beschreibungen. Keine Mediendatei gelöscht.
- Erste gezielte Prüfung: **12/13** bestanden; letzte Assertion war beim gestarteten Lauf noch fälschlich klein geschrieben (`wesensgemäße` statt tatsächlichem `Wesensgemäße`). Test vor dem abschließenden Lauf korrigiert. Anschließend **119/119** in der vollständigen Browser-Suite bestanden (**6,2 Minuten**), einschließlich nativer Blockvalidität für sechs Seiten, Geschenk/Checkout, Mengenänderungen, Tastatur, Sprachwechsel, Cookie-Grundeinstellung und weiterem 2027-Text-/Metadatenabgleich.
- PHP-Syntax aller eigenen Theme-/Plugin-/Tool-Dateien und geänderte JS-/JSON-Syntax bestanden. Übersetzungskataloge neu erzeugt; **334** initiale englische Wörterbucheinträge. Pluginverdrahtung und HPOS erneut geprüft, keine verbundene Anbieterzahlung behauptet.
- Railway-Image neu gebaut und PHP im Image geprüft: `2d7b05cd6f841672afb8534c2c936eff6512d6ae746915a2861c36bbab3a8860`. ZIPs unter `.local/dist/faq-2026-10-04/` fehlerfrei entpackbar und **31 Theme-/34 Core-Dateien byteidentisch** zur Arbeitskopie. Theme SHA256 `1bb97dfa18d3ce01ae01c7880e5902aede6036604162abee43904e56a2a08236`; Core SHA256 `a3725d496b3891cc153abc3d5edd7f8f98dce50653335e0b16e9baa3598c8e32`.

Wiederherstellung nach Ende der Browser-Suite bestanden. Erste Sicherung unter `.local/restore-oWOpDi/`: Inhalts-/HPOS-/Medien-/Einstellungsfingerprints einschließlich **334 englischer Wörterbucheinträge** identisch; sechs deutsche HTTP-Seiten und vollständiger nativer Testabschluss bestanden. Ein anschließend separat gestarteter Englisch-HTTP-Probeaufruf traf bereits auf den planmäßig entfernten Klon (`ERR_CONNECTION_RESET`), kein erfolgreicher Test daraus abgeleitet. Die drei englischen Routen wurden daraufhin in den regulären Wiederherstellungsverifier **vor** der Bereinigung aufgenommen.

Erweiterter Wiederherstellungslauf unter `.local/restore-NQVvf7/` ebenfalls vollständig bestanden: **neun** HTTP-Routen, darunter englische Startseite, Geschichte und Geschenkbox, übersetzte Bildbeschreibungen und FAQ-Verknüpfung zum neuen Ursprung. Native Bestellung **667** mit **58,50 EUR**, österreichischer Liefer-/deutscher Rechnungsadresse, Grußtext und Absender in HPOS, lokaler Mailkopie, unbezahlt/offener Vorkasse; Neuladen ohne Doppelbestellung und Storno mit genau einmaliger Bestandsrückbuchung. Keine Anbieterzahlung. Quelle laut erneutem Fingerprint unverändert; nur eigens erzeugte Fixture-Bestellung und temporäre Klon-Volumes entfernt. Sicherungen bleiben privat lokal erhalten.

Noch keine abgeschlossene Produktionsfreigabe; englische SEO-/Browser-Titel sind ein belegter verbleibender Umsetzungspunkt, zusätzlich zu den externen/fachlichen Abnahmegrenzen.

## 4. Oktober 2026 · Gemeinsame Navigation, Sprache und Impressum

Theme **0.4.15**, Core **0.5.8**, TranslatePress **3.3.7**. Umsetzung und Betriebsgrenzen: [UI-/Sprachstand](ui-language-2026-10-04.md).

- Installiertes TranslatePress mit offiziellen strikten Prüfsummen geprüft. Native Deutsch-/English-URLs, dynamische Geschenkfelder und Produktattribute integriert. Persönliche Geschenktexte bleiben unverändert. Anfangs fehlten Originaltabellen beim Wörterbuchimport; die Initialisierung und native Referenzreparatur wurden korrigiert. Nachprüfung: **0** Wörterbuchzeilen mit fehlender Original-ID; erneuter Seed fügt **0** Übersetzungen hinzu und erhält bestehende Einträge.
- Englische Bildbeschreibung der neuen Kastaniensektion war zunächst noch deutsch; die dokumentierte native Übersetzungsfunktion korrigiert dies. Alle sieben Sprach-/Scrollprüfungen anschließend bestanden.
- Impressum vor Gestaltung gesichert. Normalisierter Volltext vor/nach Blockgruppierung identisch; erneute Migration ohne Änderung. Darstellungen bei 320/390/768/1440 px in beiden Sprachen geprüft und visuell kontrolliert. Footer ohne wiederholte Betreiber-/Herkunftszeilen; Sprache im Footerabschluss statt schwebendem Kasten.
- Optionales WooCommerce-Sourcebuster-Tracking deaktiviert. Frischer Gastlauf Startseite → Produkt → englischer Warenkorb → englischer Checkout bestanden: keine `sbjs_*`-Cookies, keine externen HTTP-/HTTPS-Anfragen, kein JavaScript-Laufzeitfehler; nativer Warenkorb bleibt funktional. Aussage gilt für diesen lokalen Lauf ohne verbundene Zahlungsanbieter, nicht pauschal für Produktion.
- Vollständiger Lauf: **112/113** bestanden (5,5 Minuten). Ein alter Test erwartete die anschließend ausdrücklich entfernte Herkunftszeile im Footer. Diese Anforderung wurde im Test korrigiert; kein Wiederherstellen des unerwünschten Textes. Abschließend **27/27** gezielte Prüfungen (2,3 Minuten) für Sprachen, Impressum/Footer, Hinweisgestaltung, Cookie-Grundeinstellung, UI und native Live-Mengenänderungen bestanden; darin auch der zuvor veraltete Test. Somit sind alle 114 aktuell unterschiedlichen Browsertests durch den Gesamt-/Ergänzungslauf abgedeckt, nicht als einzelner neuer 114er-Gesamtlauf behauptet.
- Erweiterte echte WordPress-Editorprüfung: **1/1** bestanden; alle sechs Seiten einschließlich umgruppiertem Impressum enthalten valide native Blöcke. Fundament, Commerce/Bestandsstrategie und Geschenk/Store-API/HPOS anschließend erneut bestanden. Fehlgeschlagene Zahlung und Storno stellen Bestand exakt einmal wieder her; Unicode-Grenze, Adresstrennung und Löschung alter Geschenkangaben geprüft. Katalogbestand nach Tests weiterhin **49 je Einzelglas**.
- Eigenes PHP, JS und JSON ohne Syntaxfehler. Pluginverdrahtung, HPOS und native Cart-/Checkout-Blöcke geprüft. Anbieter registriert, aber Konten unverbunden und Zahlungsarten deaktiviert; keine echte Anbietertransaktion bestätigt.
- Neues Railway-Image erfolgreich gebaut: `b41889fd9ea97cea8267250bc184489149fd2267a37056fa599bfca8102e2991`. Image-PHP einschließlich Healthcheck geprüft; CSS und beide aktiven MO-Kataloge stimmen per SHA256 mit der Arbeitskopie überein. Podman ignoriert weiterhin den OCI-Docker-HEALTHCHECK; Railway nutzt den eigenen konfigurierten HTTP-Pfad.
- Neue installierbare ZIPs unter `.local/dist/ui-language-2026-10-04/`, beide `unzip -t` erfolgreich. Theme SHA256 `2102e33e7b9d89a3b1b1018957acc967dcbbbcf680de650093e3665bf5d6bc18`; Core SHA256 `108260ce8a28231ae13807109af20c08a25684784c20da68ec0eeb866a35bd41`.

Keine neue öffentliche Veröffentlichung, keine echten Kundenmails oder Zahlungen. Produktionszugänge, fachliche Produkt-/Steuerdaten, Rechtstextfreigabe, englische SEO-Premiumfunktionen, manueller Screenreader-Test und der bekannte native WooCommerce-E-Mail-Autocomplete-Befund bleiben offen. Lokales PowerShell-Neuaufbauskript und echter GitHub-/Railway-Lauf nicht hier ausgeführt.

## 4. Oktober 2026 · Produktmeldung, Testhinweis und Eröffnungsbestand

Theme **0.4.12**, Core **0.5.6**. Öffentlicher Testkasten und lokaler Testbestand-Text entfernt, interne Prüfangabe erhalten. Beide echten Katalog-Einzelgläser haben über WooCommerce-CRUD **49 Stück**, Lagerverwaltung und keine Rückstände. Preise 12,90/9,90 EUR unverändert; Duo/Geschenkbox besitzen weiterhin keinen eigenen Bestand und enthalten je ein Glas beider Sorten. Wiederholte Bestandsmigration geprüft: Stückzahlen, Preise und Komponenten unverändert.

Neue Meldungsprüfung in 320/390/768/1440 px **4/4 bestanden**: keine Überläufe, mindestens 48-px-Aktion, Text/Link/Symbol am Desktop zentriert, mobiler Link unter dem Text und echter Sprung in den befüllten Warenkorb. Ein erster Testlauf traf zwei native Lade-Skeleton-Zeilen; die Assertion wartet nun gezielt auf genau eine tatsächlich geladene Kastanienhonig-Zeile, statt das Lade-Markup als Artikel zu behandeln. Geometrie hatte bereits bestanden. Desktopaufnahme visuell geprüft.

Vollständige Regression nach Produkt-/Bestandsänderung **90/90 bestanden** (2,9 Minuten). Anschließend ausschließlich die mobile Symbolposition an die erste Textzeile angepasst und die Screenshot-Aufnahme auf die fertige native Galeriedarstellung warten lassen; nochmals **4/4 Meldungsprüfungen bestanden** (18,1 Sekunden), einschließlich dieser zusätzlichen Geometrieassertion. Keine pauschale Deaktivierung nativer Galerieskripte.

PHP-Syntax aller eigenen Theme-/Plugin-/Tool-Dateien, JS-Syntax, erneute aktive Komponentenprüfung und native Commerce-/HPOS-Integration bestanden. Letztere prüft Reservierung, gemischte Einzelglas-/Set-Mengen, Überbuchung, manipulierte Bestandteile, genau einmalige Reduktion und Rückbuchung bei Fehler/Storno. Eigene temporäre Commerce-Datensätze anschließend entfernt; Katalogbestand unverändert.

Image mit letztem CSS gebaut (`f96ca0ac5e3dee4f6eb8af516d0eafd80be5aee8597dd855c6aba96b76077251`); Podman-OCI weist wie zuvor auf den ignorierten OCI-HEALTHCHECK hin, Railway verwendet seinen gesonderten Healthcheck. ZIPs unter `.local/dist/animations-2026-10-04/`, keine Geheimnisse oder Datenbanksicherung darin. Theme-/Core-Archivbytes separat gegen 27/28 Quellfiles geprüft, geänderte Laufzeitdateien im Image ebenfalls bytegleich, Core-POT aktualisiert. Desktop und fertige mobile Produktansicht visuell geprüft. Keine Produktionsfreischaltung; ursprüngliche V5-Quelldaten und historische Pakete bleiben unverändert.

Abschließende isolierte Wiederherstellungs-/Bestellprobe **bestanden**, `bash tools/verify-restore.sh --checkout`, private Sicherung `.local/restore-GOcWM3/`. Inhalte, HPOS-Bestellung, Uploadbytes, Shopkonfiguration und HTTP-Seiten stimmen überein; aktive Plugins einschließlich Blocks Animation im Klon geprüft. Nativer Offline-Testkauf mit zwei temporären Geschenkboxen, AT-Lieferung/DE-Rechnung, Karte/Absender und 58,50 EUR. Mailpit-Eingang, Reload ohne Doppelbestellung und zweimaliges Storno mit genau einmaliger Bestandsrückbuchung bestanden. Ausschließlich eigener isolierter Stack samt Volumes und eigene temporäre Quellbestellung entfernt; Sicherung bleibt erhalten, übrige Quelldaten und 49er-Katalogbestand unverändert. Keine echte Anbieterzahlung.

## 4. Oktober 2026 · Blocks Animation eingebaut

Blocks Animation **3.2.7** lokal installiert, offizielle Prüfsummen mit `--strict` bestanden und aktiviert. PHP-/JS-/CSS-Quellcode sowie GPL-3.0-or-later-Lizenz geprüft; Fremdcode unverändert. Theme **0.4.12**, zunächst Core 0.5.5, mit anschließender Produktkorrektur **0.5.6**. Native Animationsklassen für fünf Bildplatzierungen, wiederholte Migration erhält Seiten bytegleich und bewahrt Editorentscheidungen. Aktive Versionsprüfung mit HPOS und nativen Cart-/Checkout-Blöcken bestanden; registrierte Händler-Gateways bleiben ohne Verbindung deaktiviert.

Animationsprüfungen **3/3 bestanden**, vollständiger Lauf vor der nachträglichen Meldungs-/Bestandsänderung **86/86 bestanden** (2,8 Minuten). Nach zusätzlicher Prüfung nativer Blockvalidität und Druckansicht erneut **3/3 bestanden**. Geprüft: echtes Plugin-Editorpanel samt gewählter Geschwindigkeit, keine ungültigen Blöcke, 500-ms-Fade genau einmal, kein Wiederholen beim Zurückscrollen, ausschließlich lokale Pluginressourcen, kein Engine-Skript in Produkt/Kastanien/Warenkorb/Checkout, sichtbare Bilder ohne JavaScript, bei Skriptabbruch, Reduced Motion und Print.

Die ersten Editorprüfungen scheiterten am geschlossenen bzw. auf „Inhalt“ stehenden neuen WordPress-Einstellungsbereich, nicht am Pluginfilter: Filter geladen, keine JavaScript-Ausnahmen. Tatsächlichen Block-Reiter „Einstellungen“ geöffnet, Panelbedienung anschließend bestanden. Die Engine lässt `fadeIn` nach Abschluss im Klassennamen stehen; Dauer 0 und genau ein gemessenes Animationstart-Ereignis belegen den Abschluss, statt fälschlich `animationName=none` vorauszusetzen.

Deployment-Image mit Plugin gebaut und enthaltene Plugin-/eigene PHP-Dateien geprüft; Theme-ZIP bytegleich mit 27 Quellfiles geprüft. Nachträgliche Meldungs-/Bestandsänderungen werden darunter separat abschließend protokolliert. PowerShell-Komplettsetup und GitHub/Railway-Ausführung hier mangels PowerShell/Remote nicht ausgeführt. Keine reale Zahlung oder Produktionsveröffentlichung; nativer WooCommerce-E-Mail-Autocomplete-Befund und fachliche Freischaltung bleiben offen.

Ein erster zusätzlicher Wiederherstellungslauf wurde sicher vor Zielstart abgebrochen: `tar` meldete während paralleler Browseraktivität „file changed as we read it“. Temporäre eigene Quellbestellung entfernt; unvollständige private Sicherung `.local/restore-q4pbZv/` erhalten, nicht als geprüfte Wiederherstellung verwendbar. Keine Quelldatenbank ersetzt und keine bestehende Bestellung gelöscht. Wiederholung nach Abschluss der Browseraktivität erfolgreich, siehe jüngsten Prüfabschnitt oben.

## 4. Oktober 2026 · Konsistente Navigationsmarkierung

Theme **0.4.11**. Konkurrierende WordPress-/Seitenthema-Regeln durch eine serverseitige Bereichszuordnung und gemeinsame `aria-current`-Markierung ersetzt. Mobil wird Honig auf Geschichte/Geschenkbox nicht mehr fälschlich markiert; Kastanien und der Abschnittslink „Selber sammeln“ erzeugen nicht zwei aktive Haupttabs. Kein zusätzlicher Hover-Unterstrich, Fokusrahmen bleibt sichtbar.

Gezielte Headerprüfung zunächst **8/8 bestanden**, vollständiger abschließender Browserlauf nach Hover-Absicherung **83/83 bestanden** (2,7 Minuten). Die zwei zusätzlichen Prüfungen umfassen 390/1440 px, acht aufeinanderfolgende Seiten-/Abschnittswechsel, Produktzuordnung, genau eine aktive Hauptnavigation oder keine auf Warenkorb, transparente Linien an inaktiven Links, mobile Zuordnung, Hover, Browser-Zurück/Vorwärts und Reload. Bisherige Header-Geometrieprüfungen in sechs Breiten sowie Checkout-, Textvergrößerungs- und Zugänglichkeitsprüfungen weiterhin bestanden. Theme-PHP und neuer JS-Test ohne Syntaxfehler; POT aktualisiert.

Geschichtsheader und normale Kastanienansicht zusätzlich visuell geprüft. Bei einer isolierten Sticky-Header-Aufnahme während des Abschnittssprungs entstand zunächst eine leere Screenshotfläche; diese Aufnahme gilt nicht als visueller Nachweis. Die reguläre Seitenaufnahme und die laufenden Sichtbarkeits-/Zustandsprüfungen wurden getrennt herangezogen.

Animationsplugin-Recherche anhand offizieller WordPress-Einträge abgeschlossen, [Vergleich](animation-plugins.md). Keine Erweiterung installiert oder aktiviert, keine WooCommerce-/HPOS-Kompatibilität eines noch nicht eingebauten Animationsplugins behauptet. Keine Anbieterzahlung, kein Deployment; früherer R3-Release bleibt unverändert als historischer Stand erhalten.

## 3. Oktober 2026 · Wiederaufnahme, Warenkorb und Checkout bei 200 % Text

Theme **0.4.10**, Core **0.5.5**. Vollständige abschließende Chromium-Suite nach den folgenden CSS-Korrekturen: **81/81 bestanden** (2,5 Minuten). Drei zusätzliche Textvergrößerungsprüfungen für gefüllten Warenkorb und Checkout bei 320/390/1440 px; bestehende Normalgrößen-, Header-, Geschenk-, SEO-, Sammeltag-, Tastatur- und Zugänglichkeitsprüfungen weiterhin bestanden.

Zunächst reale Überläufe am Geschenk-Speicherbutton bei 320 px und nativen Warenkorb bei 390 px gefunden. Buttonumbruch und mobile Preiszeile korrigiert. Die erste gezielte Zwischenprüfung bestand 7/8; nach der Warenkorrektur 8/8. Visuelle Kontrolle fand zusätzlich überlagerte native Auswahlbeschriftungen und zu enge Checkboxzeilen bei Textverdopplung. Auswahlbeschriftungen in den normalen Fluss gesetzt, Eingaben mit der Schrift skalieren lassen und relative Zeilenhöhen ergänzt. Die finale Suite prüft auch fehlende Label-/Wertüberlagerung und nicht überlappende Checkboxzeilen. Befülltes Vorname-Feld und Grußkartencheckbox bei 320 px/200 % separat visuell geprüft; Eingabewert liegt nachweislich unter der Beschriftung.

Vorhandene lokale Container mit unveränderten Daten neu gestartet, kein Reset oder Produktimport. Neuer Browser-Test ohne JS-Syntaxfehler, Theme-POT aktualisiert. Deployment-Image mit Theme 0.4.10 gebaut; enthaltene Version, deutsche Sprachdateien und sämtliche eigenen PHP-Dateien darin geprüft. Kein Deployment. Bekannter nativer E-Mail-Autocomplete-Befund bleibt nach Prüfung der offiziellen Erweiterungsdokumentation ausdrücklich offen; keine Core-/DOM-Umgehung. Händlerverbindungen, echte Anbieterzahlungen und übrige Freischaltungspunkte bleiben unbewiesen.

Isolierte Wiederherstellungs-/Bestellprobe erneut bestanden: `bash tools/verify-restore.sh --checkout`, private Sicherung `.local/restore-e7kBFe/`. Inhalte, Uploadbytes, HPOS-Bestellung und Quellenfingerprints stimmen überein. Nativer Offline-Testabschluss mit zwei Geschenkboxen, AT-Lieferung/DE-Rechnung, Karte/Absender und 58,50 EUR; Mailpit-Eingang, Reload und zweimaliges Storno ohne doppelte Bestandsrückbuchung geprüft. Eigene temporäre Quellbestellung und ausschließlich der isolierte Teststack samt Volumes entfernt; Sicherung bleibt erhalten, bestehende Quelldaten unverändert. Keine Anbieterzahlung. Anschließend noch die rein optische vertikale Dropdown-Pfeilposition korrigiert und in die Textvergrößerungsassertion aufgenommen.

Diese neue Pfeilprüfung fand zunächst in allen drei Breiten noch die native zusätzliche `translateY(-50%)`-Verschiebung. Sie beim Theme-Override aufgehoben; separate Messung bei 100 % und 200 % zeigt exakt zentrierte Pfeile. Der abschließende vollständige Lauf oben erfolgt nach dieser letzten Korrektur. Release-R3-Pakete enthalten Theme 0.4.10, Core 0.5.5 und vollständige Quellen ohne lokale Zugangsdaten, Datenbanken oder private Sicherungen; Archivintegrität und Quelldatei-Bytes geprüft.

## 3. Oktober 2026 · V5-Abschlussabgleich, Systemtexte und vollständiges Sortiment

Theme **0.4.9**; abschließender vollständiger Chromium-Lauf nach sämtlichen folgenden Änderungen: **78/78 bestanden** (2,3 Minuten). Alle vier Produkte bei 320/390/768/1440 px statt nur Kastanienhonig/Geschenkbox; drei zusätzliche Prüfungen für öffentliche Texte, leeren Warenkorb und Checkout-Tastatur. Native Editorvalidität jetzt für fünf Seiten einschließlich Warenkorb und Checkout bestanden.

14 öffentlich erreichbare Haupt-/Produkt-/Service-/Rechts-/Konto-/Shopseiten einschließlich Titel- und Social-Metadaten auf 2027-Verkaufsankündigung und benannte generische Floskeln geprüft: keine Treffer. Hero und ausführlicher Geschichtstext führen die Wir-Perspektive; Namen stehen weiterhin sinnvoll bei Porträts/Betreiberangaben. Historische V5-Referenzen nicht überschrieben.

Die leere Warenkorbansicht war noch englisch und zeigte den generischen WooCommerce-Zustand. Exakt bekannte Überschriften übersetzt und nur der vollständig byteidentifizierte unveränderte leere Standardblock durch native Absatz-/Button-Blöcke nach V5 ersetzt. Kein Änderungsschritt am gefüllten Warenkorb. Nachweis: kurzer deutscher Text, echte Rücknavigation, mindestens 48 px Aktion, kein berechneter Versand und kein Überlauf in vier Breiten. Finale 390-px-Ansicht visuell geprüft. Zwei Wiederholungen der Migration erhalten Inhalts-/Meta-Snapshot unverändert.

Unveränderte WordPress-Beispielseite/-Beitrag anhand Titel, Slug und vollständigem normalisierten Inhaltshash rücknehmbar auf Entwurf gesetzt. Beide direkten Gast-URLs liefern 404, Inhalte bleiben im Backend erhalten. Wiederholte Checkout-/SEO-Seeds erhalten sämtliche Inhaltsdatensätze und Metadaten. Der V5-Import bleibt wiederholbar und erhält die Original-Logo-Bytes.

Reine Checkout-Tastaturprüfung bestanden: Tab-Fokus, sichtbare 3-px-Markierung einschließlich nativer Checkbox, fehlerhafte E-Mail mit sichtbarer aria-errormessage-Zuordnung, Korrektur ohne Eingabeverlust, getrennte Rechnungsadresse und Deutschland per nativer Tastaturauswahl; Lieferland bleibt Österreich. Im ersten Test war nur „d“ erwartungsgemäß Dänemark; vollständiges „deu“ entspricht der beabsichtigten Deutschland-Auswahl. Ein Test zum neuen Warenkorblink berücksichtigte zunächst den CSS-Pfeil im zugänglichen Namen nicht; Locator präzisiert, kein fehlender Link.

Geänderte PHP-/JS-Dateien ohne Syntaxfehler. Theme-POT aktualisiert, Deployment-Image mit 0.4.9 gebaut und Sprachdateien/Version/PHP-Syntax erneut geprüft. Kein Deployment und keine Anbieterzahlung. Der native WooCommerce-Autocomplete-Befund und die im [Gesamtabgleich](completion-audit.md) ausdrücklich nicht belegten Betriebs-/Staging-/manuellen Abnahmen bleiben offen.

## 3. Oktober 2026 · Abschließender Release-Kandidat

Theme **0.4.8**, Core **0.5.5**. Vollständiger abschließender Chromium-Lauf: **67/67 bestanden** (2,1 Minuten). Darin sechs neue Headerprüfungen bei 320/390/768/900/1024/1440 px über sechs Seiten: identische Bildquelle und Logogröße, gemeinsame Höhe, ausgerichtete Desktoplinks, mobiles Öffnen/Escape/Fokusrückgabe, keine horizontalen Überläufe. Der erste Vollständigkeitslauf fand noch einen Headerüberlauf bei 200 % Schrift auf 320 px; flexibler Warenkorblink und schmale Abstände korrigiert, anschließend 11/11 gezielte und 67/67 vollständige Prüfungen bestanden. Finale Header-Screenshots bei 390/1440 px visuell angesehen.

Alle zehn PHP-Prüfskripte `foundation`, `import`, `commerce`, `gifts`, `operations`, `withdrawal`, `legal`, `privacy`, `plugins`, `product-editor` bestanden. Sämtliche eigenen Theme-/Plugin-/Tool-PHP-Dateien ohne Syntaxfehler; JS-/CJS-Dateien, JSON-Dateien und Bash-Syntax geprüft. Core lädt auch ohne WooCommerce ohne fatalen Fehler. POT-Kataloge neu erzeugt. Linux-Ausführung: Podman 5.8.7, Compose 5.5.1, Node 22.22.2, npm 11.3.0, PHP 8.3.35; ältere Tabellen unten dokumentieren frühere Umgebungen.

Offizielle Plugin-Prüfsummen streng bestanden: WooCommerce 11.1.2, WooPayments 11.1.0, PayPal Payments 4.1.3, The SEO Framework 5.1.4. WordPress-Core-Prüfsummen bestanden mit dem erwarteten zusätzlichen Docker-Konfigurationsfile. Native Cart-/Checkout-Blöcke und HPOS aktiv; Zahlungs-Gateways registriert, **nicht** verbunden/aktiv/verfügbar. Kein echter Anbieter-Testabschluss, Webhook, Karten- oder PayPal-Zahlung geprüft.

`bash tools/verify-restore.sh --checkout` bestanden. Eine vollständige private Sicherung in einer isolierten leeren Datenbank wiederhergestellt; 36 Inhaltsdatensätze, 96 Upload-Dateien und eine eigens erzeugte HPOS-Testbestellung stimmen über Fingerprints überein. Quellenfingerprints nach der Probe unverändert; eigene Quell-Testbestellung und temporärer Stack samt Volumes anschließend entfernt. Private Nachweise: `.local/restore-RwRJib/`; diese gehören nicht ins Release.

Vollständiger nativer Browser-Testkauf in dieser separaten Kopie bestanden: zwei Geschenkboxen, eine Karte samt Unicode-Nachricht und Absender, AT-Lieferung/DE-Rechnung, 58,50 EUR, native Test-Vorkasse **offen/unbezahlt**, gespeicherte HPOS-/Rechtsangaben und lokale Mailpit-Bestätigung. Reload ohne weitere Bestellung/Bestandsreduktion; zweimaliges Storno bucht den Glasbestand genau einmal zurück. Bestellbestätigung bei 320/390/768/1440 px ohne Überlauf, eine Hauptüberschrift. Ungültiger Bestellschlüssel und nach Ablauf der Gastfreigabe fehlende E-Mail-Verifikation geben Geschenkdetails nicht preis.

Die Bestellprobe fand zuvor einen wirklich verlorenen Absender: einmalige Initialisierung der nativen Checkout-Felder korrigiert; Browserprüfung umfasst Erhalt nach Reload und bewusstes Leeren. Ein zweiter Test erwartete irrtümlich die Entfernung statt das korrekte Verbergen eines leeren Warenkorbformulars; nur die Testassertion korrigiert.

Deployment-Image einschließlich österreichischer WordPress- und deutscher WooCommerce-Sprachdateien gebaut und separat auf enthaltene Plugins, Theme-Version und PHP-Syntax geprüft. Kein öffentliches Deployment. GitHub Actions nicht ausgeführt, kein Remote vorhanden. Externes Staging, produktive Mailzustellung, Händler-Onboarding und echte Zahlungsereignisse, manuelle Screenreader-/Zoomabnahme sowie fachliche Produkt-/Rechtsabnahme bleiben offen. Der dokumentierte native Checkout-Autocomplete-Befund ist weiterhin eine gezielte Ausnahme, keine vollständige WCAG-Konformität.

## 3. Oktober 2026 · Wortmarke, Textvergrößerung und Tastatur

Der gewünschte Startseitenabsatz entfernt und die exakte lokale Textmigration zweimal ausgeführt: beim zweiten Lauf keine weitere Inhaltsänderung. Startseiten-Header zeigt das unveränderte Originalbild als Signet mit Wortmarke, ohne kleinen Claim; Desktop- und Mobilansichten visuell geprüft. Favicon und Footer bleiben unverändert. Theme 0.4.6; geänderte PHP-Dateien und neuer JS-Test ohne Syntaxfehler. Deployment-Testimage neu gebaut und Theme-PHP-Syntax darin bestanden; kein Deployment.

Neue Prüfungen verdoppeln ausschließlich die berechnete Textgröße bei 320/390/1440 px auf Startseite, Geschichte, Kastanien und Geschenkbox. Dabei gefundene Überläufe in Überschriften, Produktkurztexten und Footertexten durch Silbentrennung/Notumbruch korrigiert. Dies ist eine gezielte Textvergrößerungsprüfung, kein behaupteter manueller Browser-Zoom- oder Screenreader-Test.

Reine Tastaturprüfung bestanden: Sprunglink ist sichtbar fokussiert und springt an den Inhalt; nächster Tab erreicht die erste Inhaltsaktion. Mobilmenü wird per Tab/Enter geöffnet, zwölf Tab-Schritte bleiben sichtbar innerhalb des Dialogs, Escape schließt und gibt den Fokus zurück. Native Fragmentnavigation setzt den sequenziellen Fokusstart, ohne das nicht-interaktive Main-Element selbst zu fokussieren.

Abschließende vollständige Chromium-Suite nach diesen Änderungen: **61/61 bestanden** (1,8 Minuten), einschließlich sämtlicher bisherigen Kauf-/Geschenk-/Pack-/Widerruf-/Sammeltagprüfungen und der fünf neuen Text-/Tastaturprüfungen. Bekannte gezielt dokumentierte native Checkout-Autocomplete-Ausnahme bleibt bestehen; keine vollständige WCAG-Konformitätsbehauptung.

## 3. Oktober 2026 · Sammeltag-Anzeige, SEO und Header

Alle eigenen PHP-Dateien im WordPress-Container ohne Syntaxfehler; neue JS-Datei und Browserprüfung mit `node --check` geprüft. Betriebsprüfungen bestanden: getrennte Reservierungsverbindungen, Kapazität, Doppelanmeldung, Storno-Freigabe und Wiener Datumsinterpretation. Wiederholbarer Import erhält Seiten/Produkte/Medien; Original-Logo bleibt byteidentisch.

The SEO Framework 5.1.4 lokal installiert/aktiviert. Titel/Beschreibungen, Canonical, Social-Bilder, natives Browser-Icon und lokale Noindex-Metadaten im echten HTTP geprüft. Sitemap enthält Honig, Geschichte, Kastanien und Produkte; Warenkorb/Checkout/Konto und unveränderte WordPress-Beispielinhalte ausgeschlossen. Eine zunächst veraltete Sitemap wurde durch die installierte Plugin-Cache-API neu erzeugt.

Der neue Sammeltag-HTTP-Test bestanden: sichtbare Karte, Terminwahl, Anmeldung für zwei Personen, private Speicherung und Mailpit-Eingang, anschließend sichtbarer Ausgebuchtzustand ohne weitere Auswahl. Ausschließlich der dafür erzeugte temporäre Prüftermin und seine Anmeldung wurden entfernt. Der ausdrücklich gewünschte separate lokale Demo-Sammeltag bleibt erhalten.

Erster vollständiger Browserlauf: 55/56 bestanden, Anmeldungstest fand eine ungenaue Select-Beschriftung. Diese korrigiert, gezielt 2/2 bestanden. Zweiter vollständiger Lauf: 55/56 bestanden, einzige Abweichung war der oben beschriebene Sitemap-Cache. Nach Cache-/Headerkorrektur **46/46 betroffene Browserprüfungen bestanden** (1,2 Minuten): Haupt-/Produkt-/Rechtsseiten bei allen vier Breiten, Navigation/Editor, WCAG-Regeln, Sammeltag-HTTP, SEO/Icon/Sitemap und reduzierte Bewegung. Die zehn übrigen Commerce-/Geschenk-/Checkout-/Pack-/Widerrufprüfungen bestanden im unmittelbar vorherigen Lauf; keine Aussage über eine erneute vollständige 56er-Suite nach der letzten Headerkorrektur.

Headerpositionen bei 1440 px im Browser gemessen: alle fünf sichtbaren Textlinks beginnen bei y=32 px, besitzen 48 px Höhe und identische 14 px Zeilenhöhe. Homepage-Signet 72 × 72 px; mobile Größe 54 × 54 px. Neue Desktop-Startseite und mobile Kastanienseite samt Testtermin/Formular visuell geprüft. Bekannter nativer Checkout-Autocomplete-Befund und übrige Betriebs-/Stagingabnahmen bleiben offen.

Aktualisiertes Railway-Testimage erfolgreich gebaut; enthaltenes SEO-Plugin sowie PHP-Syntax von Headerfilter und Terminbuchung im Image geprüft. Kein Deployment ausgeführt. Podman weist weiterhin darauf hin, dass sein OCI-Format den Docker-HEALTHCHECK nicht übernimmt; der separate Railway-Healthcheck bleibt konfiguriert.

## 3. Oktober 2026 · Text- und UI-Überarbeitung

Lokale Textmigration erfolgreich: Startseite und Geschichte führen die Personen im Zusammenhang ein; Produktkurztexte sind gestrafft. Erneute Migration ohne weitere Änderungsmeldungen. Wiederholbarer Import bestanden: Seiten, Produktdaten und Medien bleiben erhalten, Original-Logo byteidentisch.

**54/54 Browserprüfungen bestanden** (Chromium, 1,6 Minuten). Startseite, Geschichte, Kastanien, Produktseiten und Rechtstextseiten bei 320/390/768/1440 px; Warenkorb und Checkout mit Geschenk bei denselben Breiten; native Editorvalidität, Menü/Filter, WCAG-Regeln, HPOS-Packansicht und Gast-Widerruf mit lokalen Testmails. Die dokumentierte Ausnahme am nativen Checkout-E-Mail-Autocomplete bleibt weiterhin offen; die Suite beweist keine vollständige WCAG-Konformität.

Neue Startseiten-Screenshots bei 390/1440 px und Geschichtsansicht bei 390 px visuell geprüft: kontextlose Namenszeilen entfernt, doppelte Ortszeile im Hero entfernt, Karten-/Aktionsbereiche ausgerichtet und mobile Beschriftungen vergrößert. PHP-Syntax der neuen Migration bestanden. Öffentliche verwaltete Seiten-/Produktinhalte zusätzlich auf `2027` geprüft; keine Jahresankündigung enthalten. Archivierte V5-Referenzen bleiben unverändert.

Noch offen sind die im Freischaltungsdokument genannten Betriebsangaben, Anbieter-Onboarding/-Testereignisse, produktive Mailzustellung, Staging/Wiederherstellung und manuelle Screenreader-/Zoomabnahme. Kein Deployment und keine öffentliche Verkaufsfreigabe in diesem Schritt.

Aktueller Stand: abschließender lokaler Text-/UI-Durchgang nach Schritt 4. Prüfverlauf unten chronologisch; die eigene Kaufsperre und WooCommerce Coming Soon wurden auf Wunsch entfernt.

30. September 2026 · Schritt 1 · lokale Docker-Umgebung, keine Produktion.

## Laufzeit

| Komponente | Installierter Stand |
| --- | --- |
| WordPress | 7.1.2 |
| WooCommerce | 11.1.2 |
| PHP Web-/Lint-Container | 8.3.35 |
| MariaDB | 11.4.13 |
| Mailpit Image | v1.27.10 |
| Docker Engine | 29.4.3 |
| Docker Compose | 5.1.4 |

## Bestanden

- Compose startet eigene Datenbank, WordPress und Mailpit; Website nur auf 127.0.0.1:8080, Testpostfach auf 127.0.0.1:8025.
- Alle sieben PHP-Dateien bestehen `php -l`.
- Beide PowerShell-Skripte bestehen die Parserprüfung.
- `theme.json` ist gültiges JSON; WordPress erkennt das aktive Kastaniengold-Theme als Block-Theme.
- Deutsch für Österreich installiert, EUR, Europe/Vienna, Österreich als Liefergebiet, ausländische Rechnungsadressen zugelassen; HPOS aktiviert.
- Core-Plugin lädt auch bei übersprungenem WooCommerce ohne fatalen Fehler.
- Kaufsperre über Kaufbarkeitsfilter, klassisches Hinzufügen und Checkout-Validierung geprüft.
- Store-API-Guard blockiert schreibendes Hinzufügen, Checkout und Checkout mit Bestell-ID.
- Echte HTTP-POSTs auf `/wp-json/wc/store/v1/cart/add-item` und `/wp-json/wc/store/v1/checkout` liefern 403 mit `kastaniengold_sales_closed`.
- GET-Warenkorb wird vom eigenen Guard nicht blockiert.
- Startseite liefert HTTP 200 und enthält den vorgesehenen Honig-Titel.
- `wp_mail()` über lokales SMTP wird von Mailpit akzeptiert; ausschließlich synthetische Testdaten.
- Eingang der Testmail über die Mailpit-API geprüft; Empfänger `test@example.invalid`.
- Keine PHP-Warnungen im abschließenden Prüflauf. Beim ersten Setup gefundene doppelte WP_DEBUG-Definition und CLI-Cache-Berechtigung korrigiert; ungültigen localhost-Absender durch eine lokale Testadresse ersetzt.
- `.env` ist durch Git ausgeschlossen; bestehende vorgemerkte IDE-Dateien erhalten.
- Erneutes Setup mit festgelegten Image-Digests erfolgreich: bestehende Installation und Konfiguration erhalten, anschließender vollständiger Fundamentprüflauf bestanden. Bereits aktive Komponenten melden erwartete CLI-Hinweise.

Prüfskript: `tools/verify-local.ps1`. Die Tests erzeugen keine Produkte oder Bestellungen.

## Stand nach Schritt 1: noch nicht ausgeführt

- CI-Workflow auf GitHub; Datei ist vorbereitet, Repository wurde nicht gepusht.
- PHP Coding Standards (kein PHPCS installiert), vollständiger Theme-Schema-Lint.
- Visuelle Browserprüfung, responsive V5-Abnahme, Tastatur- und Screenreader-Prüfung: vollständige Seiten noch nicht umgesetzt.
- Tatsächlicher Warenkorb, Produktbestand, Sets, Geschenke, Checkout-Felder, HPOS-Bestellmetadaten und Packansicht.
- Kontrollierte Testfreigabe und produktbezogene Verkaufsfreigaben.
- Zahlungsintegration und Status-/Webhook-Prüfungen.
- E-Mail-Zustellung auf Staging, Rechnung und Verpackungsprozess.
- Backup-/Wiederherstellungsprobe, Staging und Produktionsfreischaltung.

Die erfolgreichen Fundamentprüfungen sind keine Shop-, Rechts- oder vollständige HPOS-Kompatibilitätsabnahme.

## Schritt 2 · V5-Seiten und entfernte Kaufsperre

Die Kaufsperrentests oben dokumentieren den historischen Stand von Schritt 1. Auf ausdrücklichen Wunsch wurden diese Sperren entfernt. Der aktuelle Fundamenttest prüft die entfernten Einschränkungen und deaktivierten WooCommerce-Coming-Soon-Modus.

Durchgeführt:

Abschließender Browserdurchlauf: **27 Tests bestanden** in Chromium/Edge, einschließlich der mobilen Tabs und gerenderter Produktvorschau im WordPress-Block-Editor. Fundament- und Importprüfungen bestanden.

- PHP-Lint für sämtliche eigenen PHP-Dateien, keine Syntaxfehler.
- JavaScript-Syntaxprüfung für Theme, Block-Editor/-Frontend und Browserprüfungen.
- Erneuter Import: alle bestehenden Seiten, Produkte, Navigation und Medien samt Metadaten bleiben identisch. Import legt keine Bestellung an.
- Original-Logo bytegenau über SHA-256 mit V5 verglichen.
- Echte WooCommerce-Produktseiten und native Cart-/Checkout-Seiten vorhanden. Noch keine Preis-/Bestands-/Geschenk- oder Zahlungsprüfung.
- Layout- und Bildprüfungen der Hauptseiten sowie Kastanienhonig/Geschenkbox bei 320, 390, 768 und 1440 px, einschließlich JavaScript-Fehlern und horizontalen Überläufen.
- Produktfilter mit Tastaturfokus, Neuladen, Zurück/Vorwärts und deaktiviertem JavaScript geprüft.
- Mobilmenü: Auswahl schließt das Menü; Escape schließt und führt den Fokus zurück.
- Kastanienseite braun, Honigseite nach Wechsel wieder honigfarben; keine Demo-Anmeldung oder wiederholte Gründungsgeschichte.
- 404 liefert HTTP 404 und einen funktionierenden Link zur Startseite.
- Automatische axe-Prüfungen der drei Hauptseiten mit WCAG-2.2-AA-Regeln. Diese ersetzen keine vollständige Konformitäts- oder Screenreaderprüfung.
- Native Blöcke im echten WordPress-Editor geprüft; Inhalte bleiben bearbeitbar.
- Desktop-/Mobil-Screenshots mit V5 visuell verglichen. Screenshots unter `.local/screens/`; keine Kundendaten.

Noch ausstehend: vollständige V5-Produktdetailansichten, alle Warenkorb-/Checkout-Ansichten, manuelle Screenreaderprüfung, Vergrößerung und gesamte Shop-Abnahme. CI ist erweitert, aber noch nicht auf GitHub ausgeführt. PHP Coding Standards und vollständiger Theme-Schema-Lint bleiben offen.

## Schritt 3 · Produktansichten und gemeinsame Glasbestände

Abschließender Browserdurchlauf: **30 Tests bestanden** (54,5 Sekunden). Haupt- und Produktseiten bei 320, 390, 768 und 1440 px geprüft; mobile Produktseitenränder zusätzlich explizit geprüft. Desktop-/Mobil-Produktansichten visuell kontrolliert.

Lokal ausgeführt:

- PHP-Lint für alle 21 eigenen PHP-Dateien sowie JavaScript-Syntaxprüfung der neuen Warenkorb- und Testskripte bestanden.
- Fundamentprüfung einschließlich WooCommerce-Abhängigkeit, entfernter Kaufsperre und Testmail bestanden.
- Wiederholter Seitenimport erhält sämtliche vorhandenen Inhalte, Produktdaten und Medien; Original-Logo byteidentisch.
- Wiederholter Commerce-Import erhält Produktpreise, Bestände und Versandzonen.
- 24 fachliche Integrationsprüfungen mit temporären, anschließend entfernten Testprodukten/-bestellungen: zwei Sets plus Einzelglas, korrekte Summe und Gewicht, Artikelanzahl ohne interne Bestandteile, Manipulationsschutz, Mengenänderung, Entfernen/Wiederherstellen, aggregierter Bestand, HPOS-CRUD-Roundtrip und Komponenten-Metadaten.
- Native WooCommerce-Reservierung aggregiert Einzelglas und enthaltene Set-Gläser. Zweite Bestellung kann bereits reservierten Bestand nicht erneut reservieren.
- Native Lagerreduktion ist bei Wiederholung idempotent; Status „failed“ und „cancelled“ buchen den Glasbestand vollständig zurück. Testmails dieser Bestandsprüfungen sind unabhängig von Mailpit unterdrückt.
- Tatsächliche Store-API-HTTP-Aufrufe: Geschenkbox hinzufügen, clientseitige Preis-/Metadaten-Manipulation ohne Einfluss auf verbindliche Preise, Komponenten-Änderung normalisiert, Neuladen mit bestehendem Warenkorb, Entfernen des Sets ohne verwaiste Gläser und leerer Warenkorb ohne Versandberechnung.
- Automatische WCAG-Regelprüfung zusätzlich auf Kastanienhonig- und Geschenkbox-Produktseiten; doppelter Hauptbereich in der ersten Vorlagenfassung behoben.

Kein echter Zahlungsanbieter, keine realen Zahlungsereignisse und keine Staging-Zustellung getestet. Set-Lagerprüfung ist keine Freigabe der noch fehlenden Geschenkfunktion. Geschenkgestaltung, Packansicht, vollständiger V5-Warenkorb-/Checkout-Aufbau und Checkout-Bestellungen mit Adresse/Zahlung folgen in Schritt 4. Produkt-/Preis-/Grundpreis- und Steuerangaben bleiben Entwurfsdaten und fachlich offen.

## Schritt 4 · Geschenkangaben, Checkout und Packansicht

Lokal ausgeführt:

- Fundamentprüfung einschließlich PHP-Syntax, deaktiviertem Coming Soon, entfernter Kaufsperre, WooCommerce-Abhängigkeit und Mailpit bestanden. JavaScript-Syntaxprüfung aller eigenen Skripte bestanden.
- Erneute gemeinsame Bestandsprüfung: sämtliche 24 Integrationsprüfungen bestanden; temporäre Produkte/Bestellungen entfernt.
- 36 Geschenk-Integrationsprüfungen bestanden: echte Cart-/Checkout-Store-API, 240 Unicode-Codepunkte einschließlich Emoji, 241 abgelehnt, ungültiger Modus, Klartext, mehrere Boxen/eine Karte, leere Karte, Abwählen, entfernte Box und keine alte Karte in neuer Bestellung.
- Native Checkout-Bestellung mit nur im Prüflauf aktiviertem Überweisungs-Gateway erzeugt; Status „on-hold“, nicht bezahlt. Keine reale Zahlung, kein persistenter Zahlungsanbieter. Österreichische Empfängeradresse und deutsche Käufer-/Rechnungsadresse samt Käufer-E-Mail korrekt in HPOS gespeichert. Snapshotänderungen nach diesem Abschluss zusätzlich über den öffentlichen Order-Update-Hook und CRUD geprüft, nicht als zweite HTTP-Bestellung ausgegeben.
- Angemeldeter synthetischer Kunde: echte Checkout-Draft-API hält Karte in WooCommerce-Sitzung; Modus/Karte/Absender bleiben in allen drei nativen Meta-Gruppen vom Kundenprofil fern. Kunde, Testprodukt und Bestellung anschließend entfernt; Testmails unterdrückt.
- Browserprüfung des echten Produktformulars → Warenkorb → Checkout: Freund-Modus, zwei Boxen, Textänderungen/Neuladen, Kartenwahl und Löschen des Absenders bestanden. Native asynchrone Synchronisierung erhält im Test bis zu 15 Sekunden; ein anfänglicher 5-Sekunden-Prüflauf war zu kurz.
- HPOS-Backend und Packansicht im Browser geprüft: korrekte Menge/Adresse/Text, sichere HTML-Ausgabe, keine ausführbaren Scripts, Nonce und Gastzugriff liefern 403; `no-store` gesetzt. Ausschließlich eigene markierte temporäre Pack-Testbestellung entfernt.
- Warenkorb und Checkout bei 320, 390, 768 und 1440 px ohne horizontale Überläufe geprüft. 320-px-Warenkorb nutzt eine angepasste native Grid-Aufteilung statt Abschneiden von Preis/Produktdaten. Karten-Klickfläche vergrößert. Screenshots unter `.local/screens/` visuell geprüft.
- Automatische WCAG-Regelprüfungen melden auf Cart keine Verstöße. Im Checkout bleibt genau der dokumentierte WooCommerce-11.1.2-Befund `autocomplete-valid` am nativen E-Mail-Feld. Kein pauschales Ausschalten der Regel; weitere Verstöße lassen den Test scheitern. Dies ist ausdrücklich keine bestandene vollständige Checkout-Zugänglichkeitsabnahme.

Offen: ausgewählter Zahlungsanbieter, echte Zahlungs-/Webhook-Szenarien, Staging-Mailzustellung, Rechnung/Packprozess, Datenschutzprozesse, abschließende Tastatur-/Screenreader-/Zoomprüfung, native Order-Confirmation-Seite und umfassende Fachabnahme. Komfortable automatische Adresstrennung im Freund-Modus benötigt einen dokumentierten Erweiterungspunkt; aktuell bleibt die klar erklärte native Auswahl erhalten. Rechtstexte/Produktdaten werden nicht erfunden. Die öffentlichen jahresbezogenen Verfügbarkeitshinweise wurden auf ausdrücklichen Auftrag entfernt; Original-V5-Referenzen bleiben unverändert erhalten.

## Abschließender Text- und UI-Durchgang

- Seiten- und Produkttexte konkretisiert: Standorte, herber/milder Charakter, Einsatz der beiden Sorten, Inhalt des Duos, Grußkartenablauf und der tatsächliche Beginn 2026 stehen nun im Vordergrund. Allgemeine Sortimentssätze wurden ersetzt; unbestätigte Produktmerkmale bleiben als Entwurfsdaten gekennzeichnet.
- Sämtliche öffentlichen jahresbezogenen Verkaufshinweise entfernt. Die unveränderten V5-Quelldateien unter `project-files/` bleiben als historische Referenz erhalten.
- Lokale Compose-Mounts für SELinux-/Podman-Systeme mit passenden Labels versehen und den CLI-Entrypoint an die dokumentierten Befehle angeglichen.
- PHP-Lint aller eigenen Theme-, Plugin- und Setup-Dateien bestanden.
- Fundament-, Import-, Commerce- und Geschenkprüfungen vollständig bestanden, einschließlich Store API, HPOS, Bestand, Storno/Fehler-Rückbuchung, Unicode-Grenze und geschützter Packansicht.
- Abschließender Chromium-Lauf: **36 von 36 Browserprüfungen bestanden**. Geprüft wurden Haupt-, Geschichte-, Kastanien- und Produktseiten sowie Warenkorb und Checkout bei 320, 390, 768 und 1440 px, Navigation, Filter, Browserhistorie, JavaScript-Fehler, Überläufe, Bilder und automatisierte WCAG-Regeln. Der bereits dokumentierte native WooCommerce-Autocomplete-Befund bleibt im Checkout gezielt sichtbar.

Nicht ausgeführt bzw. weiterhin offen: manueller Screenreader- und 200-%-Zoom-Durchgang, Staging/echte Mailzustellung, ausgewählter Zahlungsanbieter samt Webhooks, Rechnung/Packprozess, Rechtstexte, reale Lebensmittel-/Produktdaten und Produktionsfreigabe.

## Vollständiger Widerrufsentwurf und Vertragskopie – 1. Oktober 2026

Aktuelle amtliche Anlage NOR40279264 (gültig ab heute) geprüft; frühere Fassung NOR40245439 nicht als aktuelle Grundlage verwendet. Erweiterte Belehrung und amtliches Musterformular lokal eingespielt, bestätigte Käufer-Kostentragung und Retourenadresse übernommen. Import bewahrt abweichende Backend-Inhalte mittels Vergleich gegen bekannten Altentwurf/verwalteten Hash. Wiederholter Seed ausgeführt. Quellen und fachliche Restpunkte in `docs/legal-review.md`.

Widerrufsseite bei 320/390/768/1440 px plus Rechtsnavigation und automatische WCAG-Regeln: 5/5 bestanden. Native Store-API-Geschenkprüfung bestanden einschließlich neuem HPOS-Rechtstextsnapshot. Snapshot-/E-Mailprüfung bestanden: spätere Änderung einer temporären Quellseite bleibt ohne Einfluss, Klartext ohne Formular/Shortcode, vollständige Kopie in tatsächlichem WooCommerce-HTML-/Textbestätigungstemplate, unveränderter Zahl-/Bestellstatus. Temporäre Seite und Bestellung entfernt. Neue Verifikation in CI integriert; keine echten Mails oder Zahlungen aus diesen CLI-Prüfungen.

Druckansicht des Musterformulars zusätzlich im Browser geprüft: Formulartext sichtbar, elektronischer Absende-Button ausgeblendet. 5/5 gezielte Browserprüfungen nach Druck-CSS bestanden. PHP-Lint aller eigenen Plugin-/Tool-Dateien, Laden ohne WooCommerce, JS-Syntax und actionlint bestanden. Versionsstände 0.4.2/0.5.2 und POT-Kataloge aktualisiert. Vollständige 54er-Suite und neues Railway-Image nach diesen Änderungen noch nicht erneut gebaut/geprüft.

## Weiterentwicklung elektronischer Widerruf – 1. Oktober 2026

Serverseitige Unicode-Längen-/Formatprüfung, private Speicherung, Teilwiderruf, andere Vertragsreferenz, UTC-Eingangszeit und identische Bestätigungskopie an Verbraucher/Betreiber geprüft. Simulierter Mailfehler erhält die Erklärung und wird sichtbar gespeichert; keine falsche Versandbestätigung. Zuordnung einer temporären HPOS-Bestellung getestet, ohne Status-/Zahlungsänderung. Dieselbe Prüfung auch bei nicht geladenem WooCommerce bestanden. Temporäre Erklärungen und Testbestellung anschließend gelöscht; keine echte Zahlung.

Zusätzlicher Browser-HTTP-Test bestanden: ungültige Nonce erzeugt keinen Eingang; tatsächlicher Gast-POST legt genau eine private Erklärung an und sendet beide Bestätigungen an das lokale Mailpit. Testeingang anschließend gelöscht; synthetische Testmails bleiben im lokalen Postfach. Diese Prüfung wird künftig von GitHub Actions ausgeführt. PHP-/JS-Syntax und actionlint bestanden, Übersetzungskataloge aktualisiert. Rechtstexte/Musterformular und produktiver Mailtransport bleiben Freigabepunkte.

Im ersten vollständigen Lauf bestanden 52/53 vorhandene Prüfungen. Der neue Link hatte wegen des CSS-Pfeils einen zusätzlichen zugänglichen Namensbestandteil; ein expliziter zugänglicher Name korrigiert dies. Packansicht mit sprachabhängigem `lang` separat erneut bestanden. Theme/Plugin-Versionen für die Auslieferung auf 0.4.1/0.5.1 angehoben.

Abschließende vollständige Suite: **54/54 bestanden** (1,4 Minuten), einschließlich Gast-Widerruf mit Mailpit. Die vom Betreiber bestätigte öffentliche Adresse `alois.vollm@gmail.com` wurde anschließend gezielt in Impressum, Datenschutz und Widerruf ergänzt. Seed ersetzt nur die exakten bisherigen Platzhalter; kein Überschreiben anderer Backend-Bearbeitungen, keine Änderung des Testmail-Empfängers.

Nach der Kontaktänderung weitere **13/13 Browserprüfungen** für die drei Rechtstextseiten bei allen vier Breiten und die Formularnavigation bestanden. Kontakt-/Buchungsverifikation sowie wiederholter Seed und PHP-Syntax ebenfalls bestanden.

## Weiterentwicklung Terminbuchung – 1. Oktober 2026

Platzvergabe mit zwei unabhängigen MariaDB-Verbindungen geprüft: eine gehaltene Terminsperre verhindert die zweite Anmeldung ohne Datensatz; nach Freigabe funktioniert die Anmeldung. Serverprüfung für negative, null, zu hohe, gebrochene und nichtnumerische Personenzahl bestanden. Doppelanmeldung, voller Termin, Storno-Freigabe, Wiener Datumsinterpretation und sichtbare Bestätigung nach Belegung der letzten Plätze geprüft. PHP-Syntax bestanden; gezielte Browserprüfung für Rechtsnavigation/Buchungs-Leerzustand bestanden. Übersetzungskatalog aktualisiert.

Die vollständigen 53 Browsertests wurden nach diesen Änderungen nicht erneut ausgeführt. Mailfehler-/Backenddarstellung sind implementiert, aber noch nicht als vollständiger HTTP-/Zustellungstest abgenommen. Nach dem ersten fehlgeschlagenen Sperrtest verbliebene eigene künstliche Testdatensätze 74/75 wurden gezielt entfernt; Prüfskript bereinigt neue Testdaten nun auch bei Abbruch. Keine echten Anmeldungen oder Termine verändert.

## GitHub-Actions-Pipeline – 1. Oktober 2026

- Workflow `build.yml` neu angelegt: Push, PR und manueller Lauf; nur lesender GitHub-Token, auf Commit-SHAs fixierte Actions, keine echten Zahlungszugänge. Tests vor Paket-/Image-Build, keine Veröffentlichung oder Produktionsinstallation.
- Workflow mit actionlint 1.7.12 ohne Befund geprüft (ShellCheck deaktiviert, separat nicht ausgeführt). Dependabot-YAML und eigene JS-/JSON-Syntax geprüft.
- Theme-/Plugin-ZIPs lokal erstellt und mit `unzip -t` geprüft.
- Railway-Docker-Build erfolgreich; WooCommerce neu ins Image aufgenommen, Basisimage mit Digest fixiert, Build-Kontext auf Laufzeitdateien begrenzt. Eigene PHP-Dateien und Healthcheck im gebauten Image ohne Syntaxfehler.
- Fundament, wiederholbarer Import, Commerce/Bestand, Geschenk/HPOS und Betriebsprüfungen bestanden. Core lädt auch ohne WooCommerce.
- Vollständige Browser-Suite nach Start des zuvor gestoppten lokalen Webservers: **53 von 53 bestanden** (Chromium, 1,5 Minuten). Erster Versuch scheiterte an `ERR_CONNECTION_REFUSED`, nicht an einer fachlichen Testassertion.
- PowerShell fehlt auf diesem Linux-Rechner: vollständiger Neuaufbau über `setup-local.ps1` hier nicht ausgeführt. Die PHP-/WP-CLI-Prüfungen liefen gegen die vorhandene isolierte lokale Installation. Frischer Aufbau auf Ubuntu-GitHub-Runner sowie Artefakt-Upload bleiben bis zum ersten GitHub-Lauf unbewiesen.
- Kein Git-Remote hinterlegt; weder gepusht noch auf GitHub/Railway ausgeführt.

## Datenschutzwerkzeuge – 1. Oktober 2026

Core 0.5.3 registriert Export-/Lösch-Callbacks für Anmeldungen und Rücktrittserklärungen. Prüfung mit 57 eigenen synthetischen Datensätzen plus einem fremden Testdatensatz bestanden: 50/7 Exportseiten, stabile IDs, Papierkorbeinträge, 50/5 freigegebene Löschungen ohne Offset-Überspringen, Erhalt nicht freigegebener bzw. anderer Personen zugeordneter Datensätze, wiederholte Löschung ohne Endlosschleife. Alle erzeugten Datensätze wurden anschließend entfernt.

Berechtigungsprüfung bestanden: gültige Nonce ohne Administratorrecht sowie Administratorrecht ohne gültige Nonce erlauben keine Freigabe; gültige Administratorfreigabe und Widerruf funktionieren. Native WooCommerce-HPOS-Export-/Lösch-Callbacks für eine eigene synthetische Bestellung bestanden; Geschenktext enthalten bzw. nach nativer Anonymisierung entfernt. Kein dauerhaftes Aktivieren der Bestell-Löschung. Prüfung eigener Datensätze auch ohne geladenes WooCommerce bestanden.

Datenschutzseiten bei 320/390/768/1440 px: 4/4 bestanden. Lokale geschützte Rechtstextmigration ausgeführt. PHP-Lint aller eigenen Theme-/Plugin-/Tool-Dateien bestanden. Railway-Image mit aktuellem Laufzeitcode neu gebaut. Vollständiger WordPress-Anfrage-/Bestätigungs-/Downloadablauf im Backend ist noch nicht durch einen Browsertest abgenommen; produktive Identitätsprüfung, Retention, Dienstleister, Mailkopien und Backups bleiben Betriebsaufgaben.

Abschließende vollständige Browser-Suite nach diesen Änderungen: **54/54 bestanden** (1,5 Minuten). Übersetzungskatalog auf Core 0.5.3 aktualisiert; erster Erzeugungsversuch hatte einen falschen, schreibgeschützten Zielpfad und wurde auf den tatsächlich eingebundenen Plugin-Pfad korrigiert. Image-PHP-Syntax einschließlich Datenschutz und Healthcheck bestanden. Image nach Katalogerzeugung nochmals erfolgreich gebaut. Lokale Podman-OCI-Ausgabe übernimmt den Docker-HEALTHCHECK nicht; Railway prüft den separat in `railway.json` konfigurierten Healthcheck-Pfad. Keine produktive Railway-Abnahme durchgeführt.
