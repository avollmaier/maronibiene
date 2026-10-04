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

### Öffentliche Erreichbarkeit und Port

Am 4. Oktober hat der Betreiber die Domain `kastaniengold-production.up.railway.app` und Logs mit erfolgreichem Prefork-Start geliefert. Direkte HTTPS-GETs auf `/` und `/railway-health.php` liefern trotzdem Railway HTTP 502 „Application failed to respond“; auch ein zweiter Healthcheck-Aufruf bestätigt dies. Das beweist fehlende öffentliche Erreichbarkeit, nicht einen Datenbankfehler. Die `ServerName`-Warnung allein verhindert den Apache-Start nicht.

Das Image verwendet die unveränderte Apache-Portkonfiguration des offiziellen WordPress-Images, intern **80**; `apache2ctl -S` bestätigt lokal `*:80`. Bei diesem Image in Railway sowohl die Servicevariable **`PORT=80`** für Healthchecks als auch den **Target Port 80** unter Settings → Networking für die Domain verwenden. Apache liest die automatisch injizierte `PORT`-Variable nicht als Konfiguration. Eine Portabweichung ist eine plausible Ursache des 502, aber mangels Zugriff auf die tatsächlichen Railway-Einstellungen noch nicht bestätigt oder dort korrigiert. [Railway: 502-Diagnose](https://docs.railway.com/networking/troubleshooting/application-failed-to-respond), [Healthcheck-Port](https://docs.railway.com/deployments/healthchecks).

Nach Konfigurationsabgleich muss zuerst `/railway-health.php` mit HTTP 200/`ok` erreichbar sein. Erst danach Datenbank, Installer/Shop und Kaufwege prüfen. Keine Produktionsinstallation, Datenmigration oder Zahlungsverbindung aus diesen öffentlichen Leseprüfungen abgeleitet.

### Datenbankverbindung nach erfolgreichem Healthcheck

Spätere erneute HTTP-Prüfung am 4. Oktober: Healthcheck jetzt **200/`ok`**, Startseite, Geschichte, Kastanien, englische Startseite, Warenkorb und REST-Einstieg dagegen **500/Database Error**, jeweils mit „Error establishing a database connection“. Die frühere 502-Beobachtung bleibt historisch; aktuell erreicht der Proxy PHP, WordPress erreicht seine Datenbank jedoch nicht. Der leichte Healthcheck prüft bewusst keine Datenbank und ist deshalb kein Shop-Readiness-Nachweis.

In der Variablenvorlage einen konkreten Fehler korrigiert: `MARIADB_PRIVATE_DOMAIN` ist keine von Railway bereitgestellte Variable. Für einen Dienst namens `MariaDB` mit Standardport 3306 lautet der Host `${{MariaDB.RAILWAY_PRIVATE_DOMAIN}}:3306`. Tatsächlichen Dienstnamen und privaten SQL-Port verwenden; keine öffentliche HTTP-Domain und keinen Proxy-Port mit dem privaten Host kombinieren. Die Vorlage ergänzt außerdem `PORT=80`. [Railway-Variablenreferenz](https://docs.railway.com/variables/reference).

`WORDPRESS_DB_NAME`, `WORDPRESS_DB_USER` und `WORDPRESS_DB_PASSWORD` müssen auf tatsächlich vorhandene Variablen desselben laufenden Datenbankdiensts zeigen. Die Vorlage setzt ein offizielles MariaDB-Image mit `MARIADB_DATABASE`, `MARIADB_USER`, `MARIADB_PASSWORD` voraus; beim Railway-MySQL-Template stattdessen dessen `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD` referenzieren. Beide Dienste müssen im selben Projekt und derselben Umgebung liegen. Anschließend Berechtigung des gewählten Benutzers für diese Datenbank und den Datenbank-Startlog prüfen. Ein bereits initialisiertes persistentes SQL-Volume ändert Benutzer/Passwörter nicht allein durch neue Initialisierungsvariablen; keinen Reset oder Volume-Löschung als Reparatur verwenden. Tatsächliche Variablen, DNS-/SQL-Erreichbarkeit und Login wurden extern nicht eingesehen/getestet, deshalb keine dieser möglichen Ursachen als abschließend bewiesen dargestellt.

`.github/workflows/build.yml` prüft jeden Push/PR und baut nach erfolgreichen Tests Theme-/Plugin-ZIPs und das vollständige Docker-Image als GitHub-Artefakt. Das Image enthält WordPress 7.1.2/PHP 8.3, WooCommerce 11.1.2, WooPayments 11.1.0, WooCommerce PayPal Payments 4.1.3, The SEO Framework 5.1.4, Blocks Animation 3.2.7 sowie eigenen Code. WordPress de_AT und WooCommerce de_DE inklusive JavaScript-Übersetzungen sind im Image enthalten und bleiben bei Redeploy erhalten. Keine automatische Aktivierung oder Kontoverknüpfung der Zahlungsanbieter.

Beim verbundenen Railway-Service [„Wait for CI“](https://docs.railway.com/deployments/github-autodeploys) aktivieren. Railway baut danach das Dockerfile desselben geprüften Commits. GitHub braucht dafür weder Railway-Token noch reale Zahlungszugänge. Lokale Mailfänger und Seeds sind nicht Teil des Images. Die tatsächliche GitHub-/Railway-Verknüpfung und der erste externe Lauf bleiben bis zur Einrichtung des Repositorys offen.

## Erstinstallation und Updates

### Warum `/wp-admin/install.php` erscheint

Neuester öffentlicher Befund: `/` leitet mit **HTTP 302** nach `/wp-admin/install.php` weiter. Ein separater GET auf den Installer läuft in einen Timeout; seine Oberfläche wurde daher nicht als erfolgreich geprüft behauptet. WordPress erkennt in der adressierten Datenbank unter dem konfigurierten Tabellenpräfix keine bestehende Installation. Das ist kein Beleg dafür, dass die gewünschte Datenbank leer ist: falscher Datenbankname, falsches Präfix oder verlorene/nicht eingehängte Persistenz sind ebenfalls zu prüfen. Der vorherige HTTP-500-Verbindungsbefund ist ein früherer Zustand, nicht die aktuelle Antwort auf `/`.

Das Docker-Image überträgt Quellcode, aber nicht den lokalen Datenbankinhalt oder das Upload-Volume. Eine neue WordPress-Installation allein erzeugt deshalb nicht die fertigen Kastaniengold-Seiten, Produkte, Übersetzungen und Shop-Einstellungen. Den Installer nicht als Reparatur abschließen, bevor die Ziel-Datenbank eindeutig geprüft wurde.

Für die Übernahme des fertigen Auftritts gilt:

1. Tatsächlichen Datenbankdienst, Umgebung, Datenbankname und Tabellenpräfix rein lesend abgleichen. Vorhandene Tabellen/Bestellungen und das persistente SQL-Volume prüfen. Keine Datenbank oder Volumes löschen und keinen Import über bestehende Inhalte ausführen.
2. Bei vorhandener Installation zuerst die richtige Datenbank/den passenden Präfix verbinden. Die Installation nicht nochmals anlegen.
3. Bei bestätigter leerer Ziel-Datenbank zuerst eine separate Staging-Kopie für die Migration vorbereiten. Lokale Backups unter `.local/restore-*` enthalten ausdrücklich Test-/Fixture-Daten und lokale Zugänge; **nicht ungeprüft als Produktionspaket importieren**. Testkonten, Testbestellungen/Anmeldungen/Sitzungen und Demo-Sammeltage in der separaten Übergabekopie überprüfen und nur nach eindeutigem Ziel-/Datensatzabgleich bereinigen. Echte Bestellungen und Benutzer erhalten; niemals pauschal alle Daten löschen. Zahlungen deaktiviert halten, E-Mails abfangen und Indexierung ausschalten.
4. Datenbank und Uploads gemeinsam sichern/übertragen; Theme und Plugins aus dem geprüften Image verwenden. In der Zielkopie URLs serialisierungssicher mit nativen WP-CLI-Werkzeugen erst im Dry Run abgleichen; GUIDs nicht pauschal umschreiben. Erst nach Zielprüfung anwenden. Kein textuelles Suchen/Ersetzen im SQL-Dump.
5. Individuelle Administratorzugänge und Umgebungsschlüssel verwenden. Den Mailpit-/localhost-Mailtransport nicht als Produktionszustellung übernehmen; Anbieter, Mail, Cache-Ausnahmen, HTTPS und Rückleitungen separat konfigurieren. Native Backend-Einstellungen für Preise, Bestand und Geschenkfunktion kontrollieren. Das produktive Upload-Volume muss die übertragenen Bilder enthalten.
6. Dieselben öffentlichen Seiten, Deutsch/English, Bilddateien, HPOS, Warenkorb, Geschenkfelder und Checkout auf Staging tatsächlich prüfen. Anbieter-Sandbox-Zahlungen und produktive Mailzustellung gesondert abnehmen. Erst danach den bestätigten Stand veröffentlichen. Der lokale Restore-Test ist ein Wiederherstellungsnachweis, kein bereits ausgeführter Railway-Import.

Ohne verbundenen Railway-Verwaltungs-/Datenbankzugriff wurden diese externen Schritte noch nicht durchgeführt. Keine automatische Erstinstallation oder pauschale lokale Seed-Ausführung bei Containerstarts: das würde vorhandene Händlerdaten gefährden und einen unbestätigten Shop erzeugen.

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
