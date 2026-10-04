# Railway-Bereitstellung

Railway führt die lokale `compose.yaml` nicht als Produktionsstack aus. Die Umsetzung verwendet deshalb den versionierten `Dockerfile` für WordPress und einen getrennten MariaDB-Service. Grundlage sind die Railway-Vorgaben für Dockerfile-Deployments, private Service-Netze und persistente Volumes.

## Dienste

1. Neues Railway-Projekt und zuerst eine getrennte Staging-Umgebung anlegen.
2. MariaDB-Service aus einem gepflegten Image/Template anlegen und ein Volume auf `/var/lib/mysql` einhängen.
3. Dieses Repository als WordPress-Service verbinden. Railway erkennt `Dockerfile` und `railway.json`.
4. Ein Volume ausschließlich auf `/var/www/html/wp-content/uploads` einhängen. Theme und eigene Plugins kommen unveränderlich aus dem Image; Uploads bleiben über Deployments erhalten.
5. Variablen nach `deploy/railway-variables.example` als Railway-Referenzen setzen. Salts pro Umgebung zufällig erzeugen und niemals in Git speichern.
6. Eine separate Railway-Staging-Domain erzeugen. Produktionsdomain ist `kastaniengold.at`; erst nach Abnahme verbinden und HTTPS abwarten. Keine lokale URL auf die Produktionsdomain umstellen.
7. `WP_ENVIRONMENT_TYPE=staging` verwenden. Produktion erst nach vollständiger Staging-Abnahme auf `production` umstellen.

## Apache-Start: `More than one MPM loaded`

Dieser Fehler bedeutet, dass die Apache-Konfiguration mehrere MPMs aktiviert. Das Image verwendet mod_php mit `mpm_prefork`. Der eigene Startwrapper deaktiviert die konkurrierenden Paketmodule `mpm_event`/`mpm_worker`, aktiviert Prefork und prüft die Apache-Konfiguration vor dem Start. Danach läuft weiterhin der originale WordPress-Entrypoint; Initialisierung und Umgebungsvariablen bleiben erhalten. Benutzerdefinierte Apache-Konfigurationsdateien werden nicht pauschal überschrieben.

`railway.json` legt den Startbefehl auf `/usr/local/bin/kastaniengold-entrypoint apache2-foreground` fest. Nach Übernahme dieser Änderung ist ein **neuer Build/Redeploy desselben Quellstands** erforderlich; ein Restart des alten Images enthält die Korrektur nicht. Root Directory muss das Verzeichnis mit `Dockerfile` und `railway.json` sein. Keine zusätzlichen Apache-Konfigurationen oder Volumes unter `/etc/apache2` einhängen. Ein weiterhin auftretender Konfigurationsfehler muss anhand der tatsächlichen Deployment-Konfiguration geprüft werden; lokale Tests belegen nicht, welches Image Railway bisher ausgeführt hat.

Lokaler Regressionstest: `bash tools/verify-image-apache.sh kastaniengold-railway:test`. Er startet zwei eigene kurzlebige Container ohne Shopdatenbank: normal und mit absichtlich zusätzlich geladenem Event-MPM. Der zweite reproduziert zuerst die Fehlermeldung und prüft danach den regulären Startwrapper, genau ein aktives Prefork-Modul und den PHP-Healthcheck. Nur diese Testcontainer werden anschließend entfernt. CI führt denselben Test vor dem Image-Export aus.

## GitHub-Build und Freigabe

`.github/workflows/build.yml` prüft jeden Push/PR und baut nach erfolgreichen Tests Theme-/Plugin-ZIPs und das vollständige Docker-Image als GitHub-Artefakt. Das Image enthält WordPress 7.1.2/PHP 8.3, WooCommerce 11.1.2, WooPayments 11.1.0, WooCommerce PayPal Payments 4.1.3, The SEO Framework 5.1.4, Blocks Animation 3.2.7 sowie eigenen Code. WordPress de_AT und WooCommerce de_DE inklusive JavaScript-Übersetzungen sind im Image enthalten und bleiben bei Redeploy erhalten. Keine automatische Aktivierung oder Kontoverknüpfung der Zahlungsanbieter.

Beim verbundenen Railway-Service [„Wait for CI“](https://docs.railway.com/deployments/github-autodeploys) aktivieren. Railway baut danach das Dockerfile desselben geprüften Commits. GitHub braucht dafür weder Railway-Token noch reale Zahlungszugänge. Lokale Mailfänger und Seeds sind nicht Teil des Images. Die tatsächliche GitHub-/Railway-Verknüpfung und der erste externe Lauf bleiben bis zur Einrichtung des Repositorys offen.

## Erstinstallation und Updates

- WordPress-Installer nur gegen die ausdrücklich geprüfte leere Staging-Datenbank öffnen.
- Theme `kastaniengold`, `kastaniengold-core`, WooCommerce, WooPayments, WooCommerce PayPal Payments, The SEO Framework und Blocks Animation 3.2.7 aktivieren. Animationsauswahl bleibt in den nativen Inhaltsblöcken; keine Effekte auf Header oder Checkout setzen.
- SEO-Titel, Beschreibungen, Social-Bilder und Website-Icon im Backend für die endgültige Domain pflegen. Lokale Seeds und Test-Sammeltage nicht produktiv ausführen. Indexierung erst nach Freigabe aktivieren; `/sitemap.xml`, Canonical-URLs und robots-Metadaten prüfen.
- WooPayments und PayPal zunächst ausschließlich mit deren Test-/Sandbox-Onboarding verbinden. Zugangsdaten gehören in die Anbieter-/Railway-Konfiguration, nicht in Git.
- Der Betreiber verbindet PayPal selbst (`alois.vollm@gmail.com`). Die Kontaktadresse ist kein Client-ID-/Secret-Ersatz. Karten und Klarna über WooPayments separat verbinden und im Testmodus prüfen; bloße Plugin-Aktivierung aktiviert keine Zahlungsart.
- Vor jedem Update Datenbank und Upload-Volume sichern. Plugin-/Core-Updates zuerst in Staging testen und erst danach dasselbe Image für Produktion bauen.

## Persistenz und Betrieb

Railway-Volumes sind erst zur Laufzeit verfügbar. Deshalb liegen Core, Theme und Plugins im Image; nur `uploads` und MariaDB sind beschreibbare persistente Daten. Keine Plugin-Installation im Produktions-Backend als regulären Deploymentweg verwenden. Cache/CDN müssen Warenkorb, Checkout, Konto, Store API und Bestellbestätigungen ausnehmen.

Nach jedem Deployment: Healthcheck, Startseite, Store API, Warenkorb, Gast-Checkout, Testzahlung, Webhook, Mailzustellung und geschützte Packansicht prüfen. Staging und Produktion erhalten getrennte Datenbanken, Volumes, Domains, Mail- und Zahlungszugänge.

Für einen direkten Deployment-Abgleich wurde der verfügbare Railway-Connector gefunden und angeboten; er ist **noch nicht installiert/verbunden**. Daher wurden keine Railway-Logs, Umgebungsvariablen, Dienste oder Deployments darüber gelesen oder verändert. Die lokalen Image-/MPM-Prüfungen ersetzen diese Betriebsprüfung nicht. Kein fremder Hosting-Anbieter als Ersatz vorgeschlagen und keine kostenpflichtige Verbindung eingerichtet.
