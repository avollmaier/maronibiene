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

## Automatische Erstinstallation und Updates

Auf ausdrücklichen Betreiberauftrag vom 4. Oktober 2026 richtet das Image eine **leere Ziel-Datenbank automatisch ein**. Der bisherige Ablauf kopierte lediglich WordPress-Dateien und `wp-config.php`; die öffentliche Startseite leitete deshalb nach `/wp-admin/install.php` weiter. Die Apache-Meldungen „Syntax OK“, „Complete!“ und „resuming normal operations“ sind erfolgreiche Startmeldungen; stderr lässt Railway sie teilweise als „error“ anzeigen. `ServerName localhost` beseitigt AH00558. Ein CLI-Request-Kontext vor `wp-load.php` verhindert die gemeldete Warnung wegen fehlendem `HTTP_HOST`.

Beim Start bereitet das originale `docker-ensure-installed.sh` die Dateien vor. Danach wartet der Bootstrap bis zu 60 Sekunden auf den privaten SQL-Dienst und hält eine datenbankweite Sperre. Vor der Erstinstallation prüft er **alle Tabellen** der adressierten Datenbank: Eine nicht leere Datenbank ohne passende WordPress-Installation wird abgewiesen, etwa bei falschem Tabellenpräfix. Eine vorhandene Installation bleibt unverändert. Die Automatik setzt weder Datenbanken noch Volumes zurück.

Bei leerer Datenbank wird zuerst eine eigene Setup-Markierung angelegt. WordPress, Theme, WooCommerce/Core, SEO, Animationen und TranslatePress werden automatisch eingerichtet. Der geprüfte Inhaltsgenerator liefert Honig-, Geschichte-, Kastanien-, Produkt-, Rechtsentwurf-, Warenkorb- und Checkoutseiten sowie Originalbilder, Grußkartenblöcke und englische Übersetzungen. Sprache de_AT, EUR, Europe/Vienna und HPOS sind voreingestellt. Die URL stammt automatisch aus `RAILWAY_PUBLIC_DOMAIN`; bei einer eigenen Domain ist `KG_SITE_URL` die explizite Alternative. PHP-CLI setzt den benötigten HTTP-Kontext vor dem Laden von WordPress.

Keine lokale Datenbankkopie, Testbestellungen, Testkunden, Demo-Sammeltage oder lokalen Mailtransporte werden importiert. Preise, Erntebestand, Versandtarife und Zahlungszugänge bleiben unbestätigte Betriebsangaben; automatisch angelegte Produkte erhalten keine Beispielpreise und keine verkaufbare Lagerfüllung. Zahlungsplugins sind im Image enthalten, aber werden nicht automatisch aktiviert oder verbunden. Suchmaschinenindexierung bleibt ausgeschaltet. Die Technik richtet den Auftritt ein; sie erklärt ihn nicht für verkaufsbereit.

WooCommerce erstellt seine Bestelltabellen erst nach vollständiger Plugin-Initialisierung. Der Erstaufbau entfernt gezielt die Browser-Onboarding-Weiterleitung von TranslatePress 3.3.7, ohne dessen eigentliche Aktivierung zu umgehen. Externe Update-/Onboarding-Anfragen sind nur während des CLI-Aufbaus blockiert, da die benötigten Pakete bereits im Image liegen. Medien werden unter dem Apache-Benutzer angelegt, damit spätere Uploads im Backend funktionieren.

Die Markierung wechselt erst nach allen erfolgreichen Schritten auf `complete`. Ein unterbrochener eigener Erstaufbau wird beim nächsten Start fortgesetzt; importierte Medien und Seiten werden wiedererkannt. Nach abgeschlossenem Aufbau führt ein Redeployment **keine Seeds mehr aus** und bewahrt Preise, Bestand, Backend-Inhalte, Einstellungen, Benutzer und Bestellungen. Falls der frühere eigene Bootstrap bereits abgeschlossen war, aber HPOS-Tabellen fehlen, ergänzt der nächste Start ausschließlich diese über den nativen WooCommerce-Schemaaufbau. Inhalte und vorhandene Bestellungen werden dabei nicht neu importiert. Eine bereits anderweitig installierte WordPress-Site wird ebenfalls bewahrt; dafür bleiben ausdrücklich geprüfte Migrationen erforderlich.

`KG_AUTO_SETUP=1` ist der Standard. `KG_AUTO_SETUP=0` deaktiviert den Erstaufbau für ausdrücklich manuell verwaltete Installationen und reine Apache-Tests. Ohne erreichbare Datenbank bzw. gültige Domain bricht die automatische Einrichtung mit einer verständlichen Meldung ab. Apache startet erst nach erfolgreicher Einrichtung. `/railway-health.php` prüft anschließend auch die Datenbank und installierte WordPress-Site; eine funktionierende PHP-Datei allein gilt nicht mehr als bereit. Railway hat dafür 300 Sekunden Startzeit.

### Backend-Zugang

Optional vor dem ersten Start `KG_ADMIN_USER`, `KG_ADMIN_EMAIL` und ein mindestens 16 Zeichen langes `KG_ADMIN_PASSWORD` als geheime Servicevariablen setzen. Standardbenutzer ist `kastaniengold`, die bereits bestätigte Betreiberadresse ist `alois.vollm@gmail.com`. Ohne Passwortvariable wird ein zufälliges 64-stelliges Passwort erzeugt und ausschließlich unter `/var/lib/kastaniengold/initial-admin-password` mit privaten Dateirechten im laufenden Container gespeichert. Es steht weder im Webroot noch im Log. Über eine berechtigte Railway-Shell auslesen und im Backend ändern. Diese Datei ist **kein persistentes Backup** und wird bei einem späteren Containerwechsel nicht wiederhergestellt; das Passwort in der Datenbank bleibt dennoch bestehen. Bei verlorenem Erstpasswort lässt sich der Zugang über die berechtigte Service-Shell mit dem enthaltenen WP-CLI zurücksetzen. Bestehende Benutzerpasswörter werden bei Redeploy niemals geändert. Automatische Installation und Inhaltsaufbau versenden keine echten E-Mails.

### Prüfung und Updates

`bash tools/verify-deployment.sh [image]` erstellt einen separaten, eindeutig benannten Teststack mit leerer MariaDB und entfernt nur diesen wieder. Er prüft den Erstaufbau, Domainübernahme, Medien, Geschenkcheckout, HPOS, fehlende Verkaufs-/Zahlungsfreigabe, Wiederaufnahme eines unterbrochenen eigenen Aufbaus, Erhalt von Backend-Änderungen und einer HPOS-Testbestellung beim Containerwechsel sowie Reparatur der früher fehlenden HPOS-Tabelle, Abweisung eines falschen Präfixes und einen fehlschlagenden Healthcheck bei ausgefallener Datenbank. HTTP-Antworten der Hauptseiten, Englisch und der Store API sowie ein Start ohne PHP-/SQL-/Weiterleitungswarnungen werden ebenfalls geprüft. CI führt ihn für das gebaute Image aus.

Vor Updates Datenbank und Uploads sichern und denselben Stand zuerst auf Staging prüfen. WooPayments/PayPal ausschließlich mit bestätigten Händlerzugängen und zunächst im Testmodus verbinden. Reale Zustellung, Zahlung, Webhooks und öffentliche Verkaufsfreigabe bleiben gesonderte Betriebsprüfungen. Ohne verbundenen Railway-Verwaltungszugriff werden externe Variablen und Deployments hier nicht verändert.

## Persistenz und Betrieb

Für den automatischen anonymen Seitencache, Ausnahmen, Messwerte und Betriebsgrenzen siehe [Performance-Prüfung](performance-2026-10-04.md). WP Super Cache 3.1.4 ist im Image enthalten; Cache-Dateien sind temporär und werden nicht zwischen Containern übertragen. Warenkorb, Checkout, Bestellseiten und API bleiben dynamisch.

Railway-Volumes sind erst zur Laufzeit verfügbar. Deshalb liegen Core, Theme und Plugins im Image; nur `uploads` und MariaDB sind beschreibbare persistente Daten. Keine Plugin-Installation im Produktions-Backend als regulären Deploymentweg verwenden. Cache/CDN müssen Warenkorb, Checkout, Konto, Store API und Bestellbestätigungen ausnehmen.

Nach jedem Deployment: Healthcheck, Startseite, Store API, Warenkorb, Gast-Checkout, Testzahlung, Webhook, Mailzustellung und geschützte Packansicht prüfen. Staging und Produktion erhalten getrennte Datenbanken, Volumes, Domains, Mail- und Zahlungszugänge.

Für einen direkten Deployment-Abgleich wurde der verfügbare Railway-Connector gefunden und angeboten; er ist **noch nicht installiert/verbunden**. Daher wurden keine Railway-Logs, Umgebungsvariablen, Dienste oder Deployments darüber gelesen oder verändert. Die lokalen Image-/MPM-Prüfungen ersetzen diese Betriebsprüfung nicht. Kein fremder Hosting-Anbieter als Ersatz vorgeschlagen und keine kostenpflichtige Verbindung eingerichtet.
