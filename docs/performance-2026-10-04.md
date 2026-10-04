# Performance und Deployment · 4. Oktober 2026

## Befund

Die öffentliche Railway-CSS-Datei lieferte HTTP 200 nach 0,35 Sekunden (erstes Byte nach 0,29 Sekunden, 36.598 Bytes). Zwei Startseitenmessungen erhielten innerhalb von 15 Sekunden keine Antwort. Der REST-Einstieg begann erst nach 13,07 Sekunden mit HTTP 200; sein großer JSON-Download war nach 15 Sekunden noch nicht vollständig. Diese Stichproben sprechen für eine Verzögerung im dynamischen WordPress/PHP-/SQL-Pfad; sie beweisen keine bestimmte Datenbank- oder Hostingursache.

Der separate lokale Testshop benötigte warm ohne Seitencache 0,68 Sekunden bis zum ersten HTML-Byte. Seine CLI-Initialisierung benötigte 1,66 Sekunden; 88 SQL-Abfragen beanspruchten zusammen 0,026 Sekunden. Das sind lokale Werte, keine Messung der Railway-Datenbank. Dort sind Service-Regionen, SQL-Latenz, CPU/RAM, externe Plugin-Anfragen und tatsächliche Auslastung noch nicht eingesehen. Ein Wechsel von Apache auf Nginx wurde deshalb nicht vorgenommen.

## Umsetzung

- WP Super Cache **3.1.4**, GPLv2+, aus dem offiziellen WordPress-Paket. Simple-Modus verwendet das originale Cache-Drop-in, ohne Änderungen am Fremd-Plugin oder an WooCommerce. Die zusätzliche Abhängigkeit dient ausschließlich der Vermeidung wiederholter WordPress-/SQL-Arbeit bei anonymen Informationsseiten. [Plugin und Wartungsstand](https://wordpress.org/plugins/wp-super-cache/).
- Positive URL-Freigabe nur für `/`, `/en/`, `/geschichte/` und `/en/geschichte/`. Andere URLs werden ausgeschlossen, auch wenn Warenkorb-/Checkout-Slugs später im Backend geändert werden. Alle Cookie-Anfragen und Query-Strings umgehen den Cache. Keine Warenkorb-, Checkout-, Bestell-, Konto-, REST-, Rechtsformular- oder Sammeltag-Seiten im Cache. [WooCommerce-Vorgaben](https://developer.woocommerce.com/docs/best-practices/performance/configuring-caching-plugins/).
- Cache-Laufzeit 300 Sekunden, keine Auslieferung abgelaufener Dateien. Produkt-, Preis- und Bestandsänderungen leeren den Cache über die native Plugin-API; Inhaltsänderungen nutzen dessen eigene Löschfunktion. Cache-Dateien liegen temporär unter `wp-content/cache`, nicht im Upload-Volume. Ein neuer Container erzeugt seinen Cache neu.
- Das Docker-Image richtet den Cache nach erfolgreichem WordPress-Aufbau selbst ein. Die Serverkonfiguration ist versioniert und wird beim Containerstart aus dem offiziellen Konfigurationsmuster erzeugt; individuelle Änderungen an dieser Cache-Datei sind kein persistenter Backend-Konfigurationsweg. `KG_PAGE_CACHE=0` lässt die Einrichtung bei neuen Containern aus. Ein fremdes vorhandenes Cache-Drop-in wird nicht überschrieben.
- CSS/JavaScript und Bilder erhalten gezielte Browser-Cacheheader, Schriften längere Ablaufzeiten. HTML und JSON erhalten keine pauschalen statischen Ablaufzeiten. Apache komprimiert geeignete Textantworten. PHP OPcache erhält 192 MB, 16 MB internierte Strings und 20.000 Dateieinträge als Reserve; Zeitstempelprüfung bleibt aktiv.
- „Zum Inhalt springen“ wurde auf ausdrücklichen Betreiberauftrag über die dafür vorgesehenen WordPress-Hooks entfernt. Sichtbarer Tastaturfokus, Header-Navigation und semantischer Hauptinhalt bleiben vorhanden. Theme 0.4.18/Core 0.5.13.

## Ausgeführt

Das vollständige Docker-Image wurde lokal gebaut. `bash tools/verify-deployment.sh` bestand mit einem eigenen leeren MariaDB-Teststack: automatische Installation, Originalmedien mit Webserver-Dateirechten, Seiten/Sprachen/Store API, echte HPOS-Tabellen, gezielte Reparatur der früher fehlenden Bestelltabelle, Wiederaufnahme des Erstaufbaus, Containerwechsel mit neuem Dateisystem, Erhalt von Backend-Änderungen und einer HPOS-Testbestellung, Abweisung eines falschen Präfixes und fehlschlagender Healthcheck bei abgeschalteter Datenbank.

Cache-Tests bestanden: `X-WP-Super-Cache` bei der anonymen Startseite; keine Cache-Treffer bei Warenkorb, Checkout, REST, Query-String oder WooCommerce-Cookie. Nach Preisänderung war der erste Abruf ungecacht und enthielt den neuen Preis 17,23. Der entfernte Skip-Link war auch im ausgelieferten HTML nicht mehr vorhanden.

Separate Messung desselben optimierten Testshops: erster Startseitenabruf **2,298 Sekunden** bis zum ersten Byte, unmittelbarer Cache-Treffer **0,001755 Sekunden**. Der Cache-Treffer wurde anhand des Plugin-Headers bestätigt. Das sind lokale Einzelmessungen ohne Internet-Latenz; daraus folgt keine entsprechende garantierte öffentliche Antwortzeit. Die CSS-Antwort wurde gzip-komprimiert mit 7.847 statt 36.598 Bytes und `Cache-Control: max-age=604800` ausgeliefert. Der Healthcheck lieferte weiterhin ausschließlich `ok`.

`bash tools/verify-image-apache.sh` bestand für normalen Start und absichtlich konkurrierendes MPM. PHP-Lint der eigenen Deployment-/Theme-/Plugin-Dateien, Shell-/JS-Syntax und `git diff --check` bestanden. Zwei gezielte Playwright-Prüfungen bestanden: Header-Tastaturfokus ohne Skip-Link sowie Öffnen, Fokusführung und Schließen des mobilen Menüs. Die temporären Teststacks wurden entfernt.

Die Tests sind in CI aufgenommen; ein externer GitHub-/Railway-Lauf wurde hier nicht ausgelöst. Öffentliche Nachmessung nach dem neuen Build, reale Gateway-Zahlungen, Mailzustellung und eine erneute vollständige visuelle Abnahme wurden in diesem Änderungsschritt nicht durchgeführt. Erste uncached Aufrufe sowie Checkout/API müssen auf Railway zusätzlich anhand der tatsächlichen PHP-/SQL- und Service-Konfiguration geprüft werden.
