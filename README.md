# Kastaniengold

WordPress-/WooCommerce-Umsetzung nach [AGENTS.md](AGENTS.md) und dem finalen [V5-Paket](project-files/source/README-content.md). V5-Hauptseiten, Produktansichten, lokale Testpreise, gemeinsamer Bestand für Gläser/Sets, Geschenkangaben, HPOS, Packansicht, EU-Versand mit Paketstufen, Sammeltag-Anmeldung und elektronische Rücktrittserklärung sind umgesetzt. WooPayments und WooCommerce PayPal Payments sind in der lokalen Umgebung installiert; Kontoverknüpfung bleibt bis zu den Händlerzugängen im Testzustand. Railway-Deployment und Rechtstextentwürfe sind vorbereitet. Öffentlicher Kontakt: alois.vollm@gmail.com. Reale Produkt-/Steuerdaten, Anbieter-Onboarding und Staging-Abnahme bleiben vor Veröffentlichung offen.

## Lokal einrichten

Aktuelle Revision: Theme 0.4.21/Core 0.5.15, [CI-Korrekturen für Emoji-CDN, regionale Sprachkennung und nativen Editor](docs/verification.md). [Englische Browser-/SEO-Metadaten einschließlich WebSite-/Produktbeschreibungen in JSON-LD](docs/seo-language-2026-10-04.md) sind enthalten. Vorherige Inhaltsrevision: [FAQ-Antworten, reduzierte Über-uns-Seite und Bildbeschreibungen](docs/faq-revision-2026-10-04.md). UI-/Spracherweiterung: [Navigation, Deutsch/English, Impressum und Cookie-Prüfung](docs/ui-language-2026-10-04.md). TranslatePress 3.3.7 ergänzt die vorhandenen Plugins; Sprachauswahl im Header und Footer, kein schwebender Übersetzungskasten.

Voraussetzungen für das Setup-Skript: Docker mit Linux-Containern, Docker Compose und PowerShell 7. Frühere Windows-Prüfung: Docker 29.4.3, Compose 5.1.4, Node 24.19.0, npm 11.17.0. Abschließende Linux-Prüfung: Podman 5.8.7 mit Compose 5.5.1, Node 22.22.2 und npm 11.3.0; PowerShell-Setup dort nicht erneut ausgeführt. PHP und WP-CLI laufen in Containern; Node/npm werden nur für Browserprüfungen benötigt.

```powershell
./tools/setup-local.ps1
```

Das Skript erzeugt bei Bedarf zufällige lokale Zugangsdaten in `.env`, startet ausschließlich das eigene Compose-Projekt und initialisiert nur dessen Datenbank `kastaniengold_local`. Es installiert WordPress 7.1.2 und WooCommerce 11.1.2, aktiviert Theme/Plugin, setzt einmalig österreichische Shop-Grundeinstellungen und importiert V5-Seiten sowie Medien. Wiederholte Aufrufe erhalten Inhalte und Einstellungen. WooCommerce wird nur installiert, falls noch nicht vorhanden; abweichende Versionen vor Updates prüfen.

Website: http://localhost:8080/ · Backend: http://localhost:8080/wp-admin/ · Testpostfach: http://localhost:8025/

Benutzer `kastaniengold-local`; Passwort als `ADMIN_PASSWORD` in der lokal ignorierten `.env`. Diese Datei nicht weitergeben oder committen. Die Umgebung ist nicht für öffentliche Bereitstellung gedacht.

```powershell
docker compose stop
docker compose up -d --wait
```

Das erhält Datenbank, Medien und Plugins in benannten Volumes. Keine Befehle mit `down -v` oder Datenbank-Reset verwenden.

## Entwicklung und Prüfungen

Eigener Code liegt unter `wp-content/themes/kastaniengold/` und `wp-content/plugins/kastaniengold-core/`; er ist direkt in die lokale Installation eingebunden. Geschäftslogik gehört ins Plugin. Das lokale Mail-MU-Plugin unter `tools/` ist ausschließlich Teil der Entwicklungsumgebung.

Kein Frontend-Build erforderlich. Theme-PHP, Block-Templates, `theme.json`, CSS und kleine Skripte werden direkt geladen. npm-Abhängigkeiten dienen ausschließlich den Browserprüfungen: Playwright 1.63.0 und axe-core/playwright 4.13.0.

```powershell
./tools/verify-local.ps1
docker compose run --rm -T cli core version
docker compose run --rm -T cli plugin list
docker compose exec -T wordpress php --version
docker compose run --rm -T cli eval-file /project/tools/verify-import.php
docker compose run --rm -T cli eval-file /project/tools/verify-commerce.php
docker compose run --rm -T cli eval-file /project/tools/verify-gifts.php
docker compose run --rm -T cli eval-file /project/tools/verify-operations.php
docker compose run --rm -T cli eval-file /project/tools/verify-withdrawal.php
docker compose run --rm -T cli eval-file /project/tools/verify-legal.php
docker compose run --rm -T cli eval-file /project/tools/verify-privacy.php
docker compose run --rm -T cli eval-file /project/tools/verify-plugins.php
docker compose run --rm -T cli eval-file /project/tools/verify-product-editor.php
npm ci --no-audit --no-fund
npm run test:browser
```

Browserprüfungen verwenden unter Windows die vorhandene Edge-Installation. Alternativ `KG_BROWSER_PATH` auf ein Chromium-Executable setzen. Unter Linux `npx playwright install --with-deps chromium` ausführen. Screenshots liegen im ignorierten Ordner `.local/screens/`.

Prüfungen: PHP-Syntax, aktive Komponenten, österreichische Grundeinstellungen, HPOS, entfernte Kaufsperre, echtes HTTP und lokale Testmail. Importprüfung erhält bestehende Inhalte und prüft die unveränderten Logo-Bytes. Browserprüfungen decken Layout, Navigation, Filter, Editor, automatische WCAG-Regeln und tatsächliche Store-API-Warenkörbe ab. `verify-commerce.php` erzeugt ausschließlich temporäre Testprodukte und HPOS-Bestellungen, unterdrückt E-Mails und entfernt diese Testdatensätze im Anschluss. Ausgeführte und ausstehende Prüfungen stehen in [docs/verification.md](docs/verification.md).

## GitHub Actions: Tests und Build

[Die Pipeline](.github/workflows/build.yml) läuft bei Push, Pull Request und manuell unter „Actions“. Sie erstellt einen isolierten lokalen Shop mit den oben festgelegten Versionen, WooPayments 11.1.0 und WooCommerce PayPal Payments 4.1.3. PHP-/JS-/JSON-Syntax, Import, Bestand, Geschenkfunktion, HPOS, Betriebsfunktionen und Playwright werden geprüft. E-Mails bleiben im lokalen Mailpit; es werden keine Händlerzugänge benötigt.

Nach erfolgreichen Tests werden Theme und Core-Plugin als installierbare ZIP-Dateien sowie das vollständige Railway-Docker-Image als komprimiertes `docker save`-Archiv inklusive SHA256-Prüfsummen gebaut. Diese stehen 14 Tage als `shop-build-<commit>` unter dem Workflow-Lauf bereit. Laden des Images: `docker load -i kastaniengold-image.tar.gz`. Browsernachweise bleiben sieben Tage verfügbar. Der Docker-Build-Kontext enthält nur eigenen Laufzeitcode und den Healthcheck, keine `.env`, Testdaten oder Designarchive.

Die Pipeline veröffentlicht und deployt nicht automatisch. Railway kann das Repository anhand des Dockerfiles bauen; vor einem Deployment den grünen Workflow desselben Commits prüfen. In Railway [„Wait for CI“](https://docs.railway.com/deployments/github-autodeploys) aktivieren, damit fehlgeschlagene Workflows das automatische Deployment verhindern. Push-Läufe werden nicht durch neuere Commits abgebrochen. Railway-Zugangsdaten und reale Zahlungszugänge gehören nicht in GitHub-Testläufe. Der erste echte GitHub-Lauf ist erst nach Push des Repositorys prüfbar.

## Inhalte und Produktpflege

### Dezente Animationen

Blocks Animation **3.2.7** ergänzt die Animationseinstellungen im nativen Block-Editor. Lokal aktiviert; Setup und Dockerfile enthalten dieselbe feste Version. Keine zusätzliche AOS-/Otter-/Page-Builder-Erweiterung installieren. Die Plugin-Management-Anleitung wurde für Auswahl und Integration verwendet; es bleibt bei einer einzigen Animationslösung.

Auf der Startseite sind Geschenkbild und beide Porträts, auf der Geschichte nur die beiden Porträts animiert: **Fade In / Faster**, einmalig etwa 500 ms, ohne Verzögerung, Bewegung oder Schleife. Zum Ändern Seite im Backend bearbeiten, Bild auswählen und in der Block-Seitenleiste **Einstellungen → Animations** öffnen (nicht den Reiter „Inhalt“). „None“ entfernt den Effekt. Hero, Header, Preise, Produkte und Checkout werden nicht animiert. Die kleine Theme-Regel `kg-subtle-motion` gewährleistet sichtbare Bilder bei Skriptfehlern und deaktiviert Effekte bei reduzierter Bewegung/Print; die Animation selbst stammt vom Plugin.

`tools/seed-animations.php` ist nur für die bestätigte lokale Datenbank gedacht. Es ergänzt bekannte bisher klassenlose Bildblöcke, sichert den vorherigen Seiteninhalt in privatem Meta und erhält Texte sowie bereits angepasste Klassen. Wiederholungen überschreiben keine Editorentscheidungen. Auf Produktion nicht ungeprüft ausführen; dort Effekte im Editor bewusst auswählen. Plugin- und Theme-Updates mit den Animations-/Editor-/Checkout-Tests prüfen.

### SEO und Website-Icon

The SEO Framework 5.1.4 verwaltet Seitentitel, Meta-Beschreibungen, Canonical-URLs, Open-Graph-/Social-Vorschaudaten und die XML-Sitemap unter `/sitemap.xml`. Das lokale Setup installiert das kostenlose Plugin und setzt bearbeitbare Angaben für Honig, Geschichte und Kastanien. Eigene spätere Metadaten bleiben erhalten. WooCommerce liefert weiterhin seine nativen Produkt-/Angebotsdaten; keine erfundenen Bewertungen oder Zertifikate.

Das Website-Icon ist eine separate quadratische Ableitung des Original-Signets. WordPress liefert die Browser-/Apple-Icons aus; die originale Logo-Datei bleibt unverändert. Alle Seiten-Header zeigen einheitlich Signet und Kastaniengold-Wortmarke ohne kleinen Claim: nur dieser Bereich wird per CSS beschnitten. Der Footer verwendet das vollständige Logo. Das Icon kann unter „Einstellungen → Allgemein → Website-Icon“ gewechselt werden. Bis einschließlich 900 px verwendet der Header das native Mobilmenü, um gedrängte Tablet-Navigation zu vermeiden.

Lokal bleibt „Suchmaschinen davon abhalten, diese Website zu indexieren“ eingeschaltet. Vor der öffentlichen Freigabe zuerst echte Produktdaten, endgültige Domain und HTTPS abnehmen, dann Indexierung bewusst aktivieren und Sitemap/robots prüfen. Search Console und Bing Webmaster Tools erst für die bestätigte Domain einrichten; keine Suchmaschinenübermittlung aus lokalen Tests.

### Geschenkangaben und Checkout

Beim Produkt unter „Produktdaten → Allgemein“ die Option „Geschenkbox mit optionaler Grußkarte“ setzen. Sie aktiviert „Für mich/An einen Freund“, eine optionale Karte, Nachricht (240 Unicode-Zeichen) und Absender. Pro Bestellung gibt es höchstens eine Karte und eine Lieferadresse. Ohne Nachricht bleibt eine gewählte Karte zum Selbstbeschriften leer. Abwählen oder Entfernen aller Geschenkboxen löscht die aktiven Geschenkangaben.

Warenkorb und Checkout verwenden native WooCommerce-Blöcke. `seed-checkout.php` ergänzt die eigenen Geschenkblöcke einmalig und erhält vorhandene Seiteninhalte. Auf der lokalen Umgebung führt `setup-local.ps1` diesen Schritt aus. Checkout speichert die Angaben in der WooCommerce-Sitzung und beim Abschluss per Order-CRUD in HPOS; kein Kundenadressbuch für Geschenktexte. Nachricht und Absender sind Klartext. Der Freund-Modus erklärt die getrennten Empfänger-/Käuferdaten; die native Auswahl „Gleiche Adresse für die Rechnung“ muss gegebenenfalls abgewählt werden.

Der leere Warenkorb zeigt eine kurze Erklärung und „Honig auswählen“ nach V5. Die lokale Migration ersetzt nur den exakt erkannten unveränderten Standardzustand und erhält Händleränderungen. Unveränderte WordPress-Installationsbeispiele werden wiederherstellbar auf Entwurf gesetzt; eigene Inhalte bleiben erhalten.

Unter „WooCommerce → Bestellungen“ stehen die Geschenkangaben bei der Lieferadresse. „Packliste und Grußkarte öffnen“ liefert eine druckbare Ansicht ohne Preise. Nur berechtigte Mitarbeitende erhalten Zugriff; Bestellberechtigung und Nonce werden geprüft, die Antwort darf nicht gecacht werden. Der tatsächliche Rechnungs-/Packprozess ist gesondert festzulegen. Geschenktexte sind personenbezogene Bestelldaten; Aufbewahrung, Datenexport und Löschprozess vor Betrieb bestätigen.

`verify-gifts.php` prüft echte Store-API-Aufrufe, Unicode-Grenzen, native Checkout-Bestellung und HPOS mit temporären lokalen Testdaten. Eine Überweisungs-Testinstanz wird nur innerhalb dieses Prüflaufs aktiviert; es gibt keine reale Zahlung und keine persistente Aktivierung eines Zahlungsanbieters. Testdaten werden anschließend entfernt, E-Mails unterdrückt. Die Packansicht-Prüfung erzeugt und entfernt ausschließlich eine ausdrücklich markierte lokale Testbestellung.

### Datenschutzanfragen im Backend

Unter „Werkzeuge → Personenbezogene Daten exportieren/löschen“ die E-Mail-Adresse der anfragenden Person verwenden und deren Berechtigung über den WordPress-Prozess prüfen. Eigene Anmeldungen und Rücktrittserklärungen werden inklusive Papierkorb in 50er-Paketen exportiert. Geschenktexte und Absender ergänzen den nativen WooCommerce-Bestellexport mit HPOS.

Vor Löschung laufende Vorgänge und Aufbewahrungspflichten prüfen. Bei einer Anmeldung bzw. Rücktrittserklärung die Option „Datenschutz: Löschfreigabe“ setzen und speichern. Erst die anschließend ausgeführte WordPress-Löschanfrage entfernt freigegebene Datensätze endgültig, einschließlich Titel und Kopien; eine gelöschte Anmeldung gibt ihre Plätze frei. Nicht freigegebene Datensätze bleiben mit einer Meldung erhalten. Keine automatische zeitgesteuerte Löschung. Bestell-Anonymisierung und deren Freigabe bleiben unter WooCommerce-Verwaltung; dabei entfernt Core auch seine Geschenkmetadaten. Kopien im Mailpostfach, Backups und bei Dienstleistern müssen zusätzlich im betrieblichen Prozess berücksichtigt werden.

### Elektronischer Widerruf

Der Footer-Link „Vertrag widerrufen“ steht als schlichter Service-Link statt als hervorgehobener Kaufbutton und öffnet das Formular ohne Anmeldung. Endgültiges Absenden erfolgt mit „Widerruf bestätigen“. Auch Teilwiderrufe und eine Vertragsbeschreibung statt Bestellnummer sind möglich. Eine erfolgreiche automatische Bestellzuordnung ist keine Voraussetzung für den Eingang.

Unter „Rücktrittserklärungen“ sehen Administratoren den gespeicherten Klartext, Eingangs-ID/-zeit und Mailstatus. Eine Erklärung verändert keinen WooCommerce-Zahlungs- oder Bestellstatus; Prüfung und Erstattung erfolgen über WooCommerce. Bei Mailfehler bleibt die Erklärung erhalten, die Seite weist auf den fehlgeschlagenen Versand hin. Die gespeicherte Kopie muss dann durch den Betreiber nachgesendet werden. Die vollständige lokale Belehrung samt gesetzlichem Musterformular verwendet die bestätigte Retourenadresse und Käufer-Kostentragung. Beim Checkout werden diese Texte und Versandinformationen unveränderlich in HPOS gespeichert und vollständig in Kundenmails eingebunden. Quellen und offene fachliche Prüfungen: [Rechtstextprüfung](docs/legal-review.md). SMTP-Zustellung, endgültige Texte und Aufbewahrungsprozess bleiben vor öffentlicher Freigabe erforderlich.

### Seiten und Produkte

Honig-Startseite (`/`), Geschichte (`/geschichte/`) und Kastanienseite (`/kastanien/`) unter „Seiten“ bearbeiten. Die Kastanienseite verwendet die Vorlage „Kastanien · braunes Thema“. Sammeltage unter „Sammeltage“ im Backend pflegen; der Buchungs-Shortcode im Seitenbereich „Die nächsten Erntetermine“ zeigt die veröffentlichten zukünftigen Termine. Menü und Footer unter „Design → Editor“ bearbeiten; das Menü heißt „Kastaniengold Hauptnavigation“.

Konkrete Sammeltage unter „Sammeltage“ anlegen, Beginn, Kapazität und Treffpunkt ausfüllen und erst nach Bestätigung veröffentlichen. Nur zukünftige Termine mit freien Plätzen erscheinen im Formular. Anmeldungen liegen im Untermenü „Anmeldungen“ und werden zusätzlich an die WordPress-Adminadresse gesendet; Teilnehmer erhalten eine Eingangsbestätigung. Daten nach Abschluss des Termins gemäß dem bestätigten Datenschutzprozess löschen.

Zukünftige veröffentlichte Sammeltage erscheinen zusätzlich als Karten mit Beschreibung, Treffpunkt und freien Plätzen. Ausgebuchte Termine bleiben sichtbar, können aber nicht ausgewählt werden. Die Backend-Spalten „Beginn (Wien)“ und „Anzeige auf der Website“ erklären fehlende Anzeigen, etwa vergangener Termin oder fehlender Treffpunkt. Der auf Wunsch angelegte lokale Testtermin ist ausdrücklich als nicht stattfindender Test gekennzeichnet. `tools/seed-harvest-demo.php` legt ihn nur lokal und nur einmal an; er ist kein automatischer Bestandteil öffentlicher Deployments.

Die Platzvergabe ist pro Termin durch eine MariaDB-Datenbanksperre geschützt; bei belegter Sperre wird keine Anmeldung gespeichert. Pro E-Mail-Adresse und Termin gibt es höchstens eine aktive Anmeldung, für 1–8 Personen. Datum/Uhrzeit beziehen sich auf die WordPress-Zeitzone `Europe/Vienna`. Personen- und Kontaktdaten sowie der technische Mailstatus sind nur für Administratoren im Backend sichtbar. `sent` bedeutet vom Mailtransport angenommen, nicht nachgewiesene Zustellung. Fehlgeschlagene Mails erfordern Nachbearbeitung; es gibt noch keinen automatischen Wiederholungsversand. Eine Anmeldung im Papierkorb gibt Plätze frei; vor Wiederherstellung die Kapazität prüfen. Keine automatische Datenlöschung ohne bestätigten Aufbewahrungsprozess.

Vier WooCommerce-Produkte sind als gekennzeichnete lokale Entwürfe angelegt. Namen, Bilder, Beschreibung und Kurztexte unter „Produkte“ bearbeiten; V5-Bildhinweise, Inhaltszeile, Filtergruppe, Nettoinhalt und Set-Konfiguration unter „Produktdaten → Allgemein“. Grundpreis wird aus WooCommerce-Preis und Nettoinhalt berechnet. Preise, Bestand, Steuern und Versand gehören ins Backend, nicht in Templates.

„Noch nicht fachlich freigegeben“ bleibt eine interne Prüfangabe im nativen Produkteditor. Der öffentliche Testkasten und „lokaler Testbestand“ wurden auf ausdrücklichen Auftrag entfernt. Erst nach Bestätigung der tatsächlichen Daten abwählen. Die Auswahl verändert weder Preise noch Bestand und ersetzt keine Zahlungs-/Shopfreigabe.

`tools/initial-prices.php` enthält die am 4. Oktober 2026 beauftragten Erstpreise: **8,00 EUR je 500-g-Glas Blüten-/Kastanienhonig (16,00 EUR/kg), 16,00 EUR Honigduo und 25,00 EUR Geschenkbox**. Die automatische Erstinstallation auf Railway sowie `seed-commerce.php` für neue lokale Produkte übernehmen diese Preise über WooCommerce. Bestehende Installationen und Backend-Preise bleiben erhalten; ein Redeploy ist keine Preismigration. Die einmalige Erstversorgung legt auf ausdrücklichen Auftrag **50 Gläser je Sorte** an; Duo/Geschenkbox verbrauchen denselben Glasbestand. Die Versandmethode **Kastaniengold · Post-Paketstufen** berechnet alle 27 unterstützten EU-Länder mit den drei Post-Tarifen PM 45/70/120: Österreich **5,21 / 7,83 / 10,47 EUR**, Deutschland **12,62 / 18,90 / 25,18 EUR**, übrige EU **16,54 / 22,87 / 29,21 EUR**, inklusive Maut. Quelle und technische/fachliche Annahmen: [Versandkonzept](docs/shipping.md). Preise je Zone unter **WooCommerce → Einstellungen → Versand → Versandzonen**, gemeinsame Paketkapazitäten unter **Versand → Kastaniengold · Post-Paketstufen**. Direkter Backendpfad: `/wp-admin/admin.php?page=wc-settings&tab=shipping&section=kastaniengold_post`. Anfangswerte: 2/6/12 Glasplätze, Geschenkbox vier Plätze, Glasplatz 0,75 kg und Karton/Polsterung 0,75 kg. Größere Bestellungen werden auf mehrere Pakete verteilt; eine Geschenkbox bleibt zusammen. Standardannahmen auf ausdrücklichen Auftrag, vor Verkaufsstart mit tatsächlicher Verpackung abgleichen. Länderspezifische PLZ-Regeln kommen aus WooCommerce; nicht unterstützte Länder und erkannte Zoll-/Steuerausschlussgebiete werden für die Lieferung gesperrt. Rechnungsland bleibt frei. Kein automatischer Postetikettenkauf. Der frühere lokale 49er-Migrationsschritt wird vom Setup nicht mehr ausgeführt. Eine vorhandene Installation wird bei Redeploy nicht ergänzt oder aufgefüllt.

Duo und Geschenkbox selbst **nicht lagerverwalten**. Bei Einzelgläsern Lagerverwaltung aktivieren und Rückstände ausschalten. Set-Bestandteile als `Produkt-ID:Anzahl` eintragen, etwa `100:1, 101:1`. Nur einfache, physische, lagerverwaltete Produkte sind unterstützt, keine verschachtelten Sets oder Varianten. Im Warenkorb entstehen interne Nullpreis-Positionen für die Gläser. WooCommerce reserviert, reduziert und erstattet deren gemeinsamen Bestand; Käufer sehen die bepreiste Set-Position. In der Bestellverwaltung bleiben Bestandteile für die Abwicklung sichtbar. Teilrückerstattungen müssen die tatsächlich zurückkommenden Glaspositionen erfassen; kein automatisches Restocking allein der Set-Position.

Das Setup importiert die gelieferten Bilder als optimierte WebP-Medien, erhält das Original-Logo und legt native Seitenblöcke an. Zum erneuten Import nur fehlender Inhalte:

```powershell
docker compose run --rm -T cli eval-file /project/tools/seed-site.php
docker compose run --rm -T cli eval-file /project/tools/seed-commerce.php
```

Bestehende Seiten und Produkte werden nicht überschrieben. V5-Originale verbleiben unter `project-files/`. Nachträgliche inhaltliche Änderungen direkt im Backend vornehmen; Änderungen am Importgenerator ändern bereits importierte Seiten absichtlich nicht. Bei geplanter Inhaltsmigration bestehende Bearbeitungen zuvor prüfen.

`refine-copy.php` aktualisiert ausschließlich bekannte Textpassagen der lokalen Honig-/Geschichteseiten und die unveränderten Produktkurztexte. Andere Backend-Bearbeitungen bleiben erhalten. Die ursprünglichen Seiteninhalte liegen zusätzlich im geschützten Post-Metafeld `_kg_copy_before_refinement`; WordPress-Revisionen bleiben verfügbar. Der Schritt ist wiederholbar und Teil des lokalen Setups.

WooCommerce 11.1.2 hat kein de_AT-Sprachpaket. Setup installiert de_DE als WooCommerce-Fallback; die WordPress-Locale bleibt de_AT.

## Staging, Betrieb und Updates

Staging ist noch nicht eingerichtet. Die Railway-Struktur steht in [docs/railway.md](docs/railway.md); `Dockerfile`, `railway.json`, Healthcheck und Variablenvorlage sind versioniert. Staging erhält eigene Datenbank, Upload-Volume, Domain, Zugangsschutz und Mailfänger. Keine echten Kundendaten übernehmen. Zahlungsintegration dort ausschließlich im Testmodus verbinden. Das lokale Compose-Setup und seine Zugangsdaten nicht produktiv einsetzen.

Das Railway-Image enthält WordPress, die dokumentierten Plugins sowie die freigegebenen Inhaltsgeneratoren und Originalbilder. WP Super Cache 3.1.4 beschleunigt ausschließlich anonyme Start-/Geschichteseiten (Deutsch und Englisch); Warenkorb, Checkout, Bestellungen, Formulare, Sitzungen und API-Aufrufe bleiben dynamisch. Details und Messgrenzen in [Performance](docs/performance-2026-10-04.md). Bei leerer Ziel-Datenbank erfolgt die Einrichtung automatisch; bereits eingerichtete Shops bleiben erhalten. `tools/local-mail.php` und Test-Fixtures werden nicht deployt. Core-Plugin zusammen mit WooCommerce betreiben. Geschenkfunktion, Checkout-Store-API, HPOS-Speicherung und Packansicht sind lokal geprüft; Staging, gewählter Zahlungsanbieter und reale Betriebsabläufe bleiben eigene Freigabeschritte.

Vor Updates Datenbank und Uploads sichern, genaue Versionen protokollieren und zunächst auf Staging prüfen. Danach passende Geschäftsregel-/Integrationstests und relevante Browserabläufe ausführen. Keine kopierten WooCommerce-PHP-Templates; eigene Block-Templates gestalten Produkt, Warenkorb, Checkout und Bestellbestätigung. Die Bestellbestätigung verwendet die nativen Status-, Summen-, Adress- und Zusatzinformationsblöcke (geprüft mit WooCommerce 11.1.2); deren Berechtigungs- und Statuslogik bleibt unverändert.

## Sicherung und Wiederherstellung

Railway richtet eine leere Datenbank beim ersten Start automatisch mit den versionierten Seiten und Originalbildern ein. Wiederholte Deployments erhalten Backend-Änderungen und Bestellungen. Vorhandene fremde Installationen werden nicht überschrieben. Betrieb, optionale Administratorvariablen und die gezielte Übernahme zusätzlicher vorhandener Inhalte: [Railway-Erstinstallation](docs/railway.md#automatische-erstinstallation-und-updates). Lokale Testbackups nicht ungeprüft produktiv importieren.

Lokale Sicherung in den ignorierten Ordner `.local`:

```powershell
New-Item -ItemType Directory -Force .local
docker compose exec -T db sh -c 'mariadb-dump -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > .local/database.sql
docker compose exec -T wordpress tar -czf /tmp/kastaniengold-uploads.tar.gz -C /var/www/html/wp-content uploads
docker compose cp wordpress:/tmp/kastaniengold-uploads.tar.gz .local/uploads.tar.gz
```

Upload-Sicherung erst nach Anlage des Upload-Verzeichnisses. Sicherungen können personenbezogene Daten enthalten und gehören nicht in Git. `.env` getrennt sicher aufbewahren. Zur Wiederherstellung eine separate lokale/Staging-Instanz anlegen, deren Ziel-Datenbank prüfen, SQL dort importieren und Uploads zurückspielen; anschließend URLs, Zugriff und Testabläufe prüfen. Kein Import in eine bestehende Datenbank ohne ausdrückliche Zielprüfung und Sicherung.

Die tatsächlich geprüfte Linux-/CI-Wiederherstellungsprobe lässt sich mit `bash tools/verify-restore.sh --checkout` wiederholen. Sie erstellt eine private Sicherung von Datenbank und vollständigem `wp-content`, startet einen eindeutig benannten separaten Compose-Stack mit `kastaniengold_restore`, migriert ausschließlich dort die URLs auf `127.0.0.1:8091` und vergleicht Inhalts-/Bestell-/Medien-/Konfigurationsfingerprints. Danach prüft sie den vollständigen nativen Checkout mit einer **nur in der Kopie** aktivierten Test-Vorkasse: Geschenkkarte, getrennte Adressen, HPOS, Mailpit, Bestandsreduktion, Reload und Storno. Das ist kein Visa-/Klarna-/PayPal-Test. Abschließend wird nur der eigene temporäre Stack samt Volumes entfernt. Private Sicherungen und JSON-Nachweise bleiben unter `.local/restore-*`; weder diese noch lokale Zugangsdaten gehören ins Release. Port 8091 und 8026 müssen frei sein. Ein externes Railway-Staging ist dadurch noch nicht abgenommen.

Entscheidungen: [docs/decisions.md](docs/decisions.md). Offene Betreiber-/Produktangaben und Freischaltung: [docs/launch-checklist.md](docs/launch-checklist.md). Ausfüllbare Übergabe für die Produktionsdaten: [docs/production-inputs.md](docs/production-inputs.md).
