# Die Maronibiene auf Railway

Das Projekt baut das WordPress-Image aus dem Dockerfile im Stammverzeichnis. Die vorgesehenen Dienste heißen `shop` und `MariaDB`. Staging und Produktion verwenden jeweils eine eigene leere Datenbank, eigene Volumes und eigene Zugangsdaten. Die folgenden Schritte stellen den Betrieb in einer neuen Umgebung dar. Die lokale Vorschau auf Port 8098 bleibt getrennt.

## Den gestarteten Stand erkennen

Für den Dienst `shop` die Quelle `avollmaier/maronibiene`, den Branch `main` und das Stammverzeichnis des Repositorys prüfen. Bei einem Start über GitHub enthält die erste Meldung des Entrypoints `Die Maronibiene | Git commit` und die [von Railway übermittelte Commit-Kennung](https://docs.railway.com/variables/reference). Diese Kennung mit dem gewünschten Commit vergleichen. Ohne Git-Kennung erscheint `Die Maronibiene | WordPress starting`.

Bei einer frischen Einrichtung muss das Protokoll `Switched to 'Die Maronibiene' theme.` und `Die Maronibiene setup: complete` enthalten. Bei einem Neustart einer eingerichteten Installation meldet das Skript `existing installation preserved`. Bei einem anderen Theme zuerst den ausgewählten Dienst, die Umgebung, den Commit und die Protokolle des aktiven und des letzten fehlgeschlagenen Deployments vergleichen.

Bei `This database belongs to another installation` hat der Schutz für fremde Shopdaten gegriffen. Dann die Datenbankverbindung und das Upload-Volume des neuen Dienstes prüfen. Bestehende Datenbanken und Volumes des anderen Shops unangetastet lassen.

## Weg 1 · Infrastrukturvorlage

Die [Railway-Vorlage](railway/railway.ts) beschreibt beide Dienste und zwei Volumes in der EU-Region Amsterdam. Sie verwendet das getestete MariaDB-Image, verbindet WordPress über das private Netzwerk mit MariaDB und lässt für beide Dienste individuelle Geheimnisse erzeugen. Ihre lokale Prüfung benötigt Node.js 22.18 oder neuer und läuft ohne Railway-Zugang.

```bash
npm ci --prefix deploy/railway --ignore-scripts --no-audit --no-fund
npm test --prefix deploy/railway
```

Für ein neues, ausschließlich für den Shop bestimmtes Railway-Projekt die aktuelle Railway CLI verwenden. Vor einem Abgleich die gewählte Umgebung prüfen. Die Staging-Umgebung sollte den Namen `staging` tragen. Die Umgebung `production` bekommt die Domain `www.maroni-biene.at` und die dauerhafte Website-Adresse.

```bash
railway login
railway link
railway status
railway config plan --file deploy/railway/railway.ts
```

Der [Railway-Plan](https://docs.railway.com/infrastructure-as-code) zeigt die vorgesehenen Änderungen. Die Vorlage verwaltet ein ganzes Projekt. Wenn der Plan fremde Ressourcen ändern oder entfernen würde, die Auswahl kontrollieren. Für die tatsächliche Einrichtung nach Freigabe dient `railway config apply --file deploy/railway/railway.ts`. Die Konfiguration enthält keine GitHub-Adresse. Die geprüfte Quelle wird am Dienst `shop` verknüpft, nachdem Domain und Administratorzugang vorbereitet sind. So kann zuerst die Datenbank starten.

## Weg 2 · Dashboard

Für eine manuelle Einrichtung gelten dieselben Parameter wie in der [Infrastrukturvorlage](railway/railway.ts). Die erste Installation übernimmt [Dienstvariablen](railway-variables.example). Die Datei enthält ausschließlich Referenzen und kommentierte Felder für geheime Werte.

1. `MariaDB` mit dem in der Vorlage festgelegten Image und einem [Volume](https://docs.railway.com/volumes/reference) unter `/var/lib/mysql` anlegen. Für `MARIADB_DATABASE` und `MARIADB_USER` jeweils `maronibiene` setzen. Unabhängige Geheimnisse für `MARIADB_PASSWORD` und `MARIADB_ROOT_PASSWORD` hinterlegen. Der Datenbankdienst benötigt keine öffentliche Domain und keinen öffentlichen TCP-Port.
2. Für `shop` das Volume ausschließlich unter `/var/www/html/wp-content/uploads` einbinden. So werden Theme und Erweiterungen aus jedem neuen Image geladen. Einen Prozess mit einer Replik verwenden.
3. Die [Variablen](https://docs.railway.com/variables) aus der Beispieldatei hinterlegen. Acht verschiedene WordPress-Schlüssel und Salts erzeugen und dauerhaft speichern. Den Datenbankdienst bei abweichendem Namen in den Variablenreferenzen anpassen.
4. Als Build-Verzeichnis den Ordner mit `Dockerfile` und als Builder Dockerfile angeben. Der Start erfolgt über den im Image enthaltenen Einstiegspunkt. Den [Healthcheck](https://docs.railway.com/deployments/healthchecks) auf `/railway-health.php` mit 300 Sekunden Wartezeit setzen. Zielport und `PORT` sind jeweils 80. Die Neustartregel lautet `ON_FAILURE` mit höchstens fünf Wiederholungen.

## Vor dem ersten Start

- **Staging** benötigt eine erzeugte Railway-Domain für `shop`, einen Zugriffsschutz, eine Test-Mailbox und Testzugänge für Zahlungsanbieter. `WP_ENVIRONMENT_TYPE=staging` und `KG_SEARCH_INDEX=0` belassen. Die Indexierungssperre ersetzt keinen Zugriffsschutz.
- **Produktion** benötigt die Domain `www.maroni-biene.at`, die von Railway angezeigten DNS-Einträge und gültiges HTTPS. Vor dem Anlegen der WordPress-Tabellen `KG_SITE_URL=https://www.maroni-biene.at` und `WP_ENVIRONMENT_TYPE=production` setzen. Die Basisdomain auf die www-Adresse weiterleiten. Spätere Änderungen von `KG_SITE_URL` schreiben keine bestehenden WordPress-Inhalte oder URLs um.
- **Zugang** über `KG_ADMIN_USER`, `KG_ADMIN_EMAIL` und ein eigenes `KG_ADMIN_PASSWORD` mit mindestens 16 Zeichen im Dienst `shop` einrichten. Die Infrastrukturvorlage lässt diese Variablen im Dashboard. Ohne Passwort hinterlegt der erste Start ein zufällig erzeugtes Passwort unter `/var/lib/maronibiene/initial-admin-password`. Dieses vor einem Containerwechsel über die autorisierte Shell sichern. Bei Folgestarts bleiben die Zugangsdaten in der WordPress-Datenbank erhalten.
- **Quelle** auf das neu eingerichtete Repository und den geprüften Commit legen. Der Ordner mit dem Dockerfile enthält die neuen Grafiken, das Theme und das Shop-Plugin. Die GitHub-Tests veröffentlichen nichts. Bei GitHub-Anbindung lässt sich die Freigabe an erfolgreich abgeschlossene Tests koppeln.

## Prüfung und Indexierung

1. `/railway-health.php` muss HTTP 200 und `ok` zurückgeben. Die Startseite und die englische Fassung unter `/en/` sowie Kastanienseite, Geschichte, alle vier Produkte, Warenkorb und Kasse prüfen. Für die Produktdaten `/wp-json/wc/store/v1/products` kontrollieren.
2. Vor dem Verkaufsstart Zahlungsabläufe und Benachrichtigungen mit Testdaten prüfen. Zahlungsanbieter werden beim Start nicht aktiviert. Backups der Datenbank und der Uploads gemeinsam anlegen und die Wiederherstellung getrennt testen.
3. Zur Freigabe für Suchmaschinen im Dienst `shop` ausdrücklich `KG_SEARCH_INDEX=1` setzen und erneut bereitstellen. Der [Startprozess](search-visibility.php) prüft bei jedem regulären Start, ob die Umgebung `production` ist und ob `KG_SITE_URL` sowie beide WordPress-Adressen exakt `https://www.maroni-biene.at` ergeben. Bei fehlender Freigabe oder abweichender Adresse bleibt die Indexierung deaktiviert. Zur Rücknahme `KG_SEARCH_INDEX=0` setzen und neu bereitstellen.
4. Nach der Freigabe `/robots.txt`, `/sitemap.xml`, die kanonischen URLs sowie die Suchmaschinenangaben auf Produkt- und Übersichtsseiten prüfen. Warenkorb und Kasse bleiben von der Indexierung ausgenommen.

## Folgeversionen und Rücknahme

Der Startprozess erkennt die eigene Datenbank anhand der Tabelle `maronibiene_deploy_bootstrap` mit dem gewählten WordPress-Präfix. Er verweigert die automatische Einrichtung in einer fremden Datenbank. Er kann unterbrochene Ersteinrichtungen fortsetzen und fehlende Mediendateien an den bekannten Pfaden nachliefern. Bestellungen, Lagerbestände und individuell bearbeitete Texte bleiben erhalten.

Beim Wechsel zu B-07 prüft [die Medienaktualisierung](../tools/repair-seed-media.php) die bisherigen Standardbilder anhand von Medien-ID, Originalpfad und SHA-256-Prüfsumme. Sie aktualisiert die unveränderten Vorlagen für Logo, Website-Icon, Titelbild und die vier Produktbilder einschließlich ihrer WordPress-Bildgrößen. Die Bildzuordnungen bleiben bestehen. Eigene Fotos oder abweichende Exporte behalten ihren bisherigen Stand. Der automatische Start benötigt dafür keine zusätzliche Railway-Variable.

Vor einem Update den geprüften Image-Stand, SQL-Backup sowie Upload-Backup gemeinsam sichern. Bei einem reinen Codefehler das vorherige Image einsetzen. Bei geänderten Daten zunächst eine getrennte Wiederherstellung aus dem zusammengehörigen Backup prüfen. Keine Rücksicherung über neu eingegangene Bestellungen durchführen.

`KG_PAGE_CACHE=0` schaltet die Einrichtung des Seiten-Caches aus. `KG_AUTO_SETUP=0` überspringt die gesamte Einrichtung einschließlich Sichtbarkeitsprüfung und ist für isolierte Apache-Tests gedacht.
