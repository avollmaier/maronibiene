# Die Maronibiene

WordPress- und WooCommerce-Shop von Alois Vollmaier und Nina Waltl. Die Startseite stellt Honig und die Kastaniensammeltage in Altenbach vor. Die neue Installation verwendet eigene WordPress-Bezeichner, Medien und Datenbanktabellen.

## Lokale Vorschau

[Website öffnen](http://localhost:8098/) · [Farb- und Schriftkonzept](project-files/Designkonzept.md) · [Gestaltungswerte](project-files/Design-Tokens.json) · [Grafikvorlagen](project-files/packaging/)

```bash
docker build -t localhost/maronibiene-railway:preview .
docker compose -f compose.preview.yaml up -d --wait --pull never
```

Die Vorschau verwendet eigene Datenbank- und Upload-Volumes und bindet nur an 127.0.0.1. Die Dateien werden schreibgeschützt eingebunden. Zum Anhalten dient `docker compose -f compose.preview.yaml stop`. Das reguläre Testsystem nutzt den alternativen Port 8080. Die [Railway-Anleitung](deploy/Railway.md) beschreibt den separaten Produktionsaufbau.

## Repository

- `wp-content/themes/maronibiene/`: custom block theme, templates, local fonts and responsive styling.
- `wp-content/plugins/maronibiene-core/`: shared bundle inventory, gift cards, product information, shipping, bookings, withdrawal requests and privacy integrations.
- `tools/`: local setup, content seeds, translations, verification and recovery tools.
- `tests/browser/`: Playwright tests for pages, administration and purchase flows.
- `deploy/`, `Dockerfile`, `railway.json`: Railway image and first-install bootstrap.
- `project-files/` contains the design system, images, type specimens and SVG artwork.

The fonts are served locally. Source Sans 3 includes its license in the font directory.

## Local setup

Requires Docker with Linux containers, Docker Compose and PowerShell 7. Node/npm are only needed for browser tests; there is no frontend build step.

```powershell
./tools/setup-local.ps1
```

The script creates local secrets in the ignored `.env`, starts the isolated `maronibiene-local` stack and initializes only `maronibiene_local`. Repeated setup preserves existing content and settings. The theme and core plugin are mounted directly from this repository.

Website: http://localhost:8080/ · Admin: http://localhost:8080/wp-admin/ · Mailpit: http://localhost:8025/

Local administrator: `maronibiene-local`; password: `ADMIN_PASSWORD` in `.env`. Mail is captured locally. Keep `.env`, backups and customer data out of Git. Stop with `docker compose stop`; resume with `docker compose up -d --wait`. Preserve the named volumes.

Versions pinned in setup, Docker and CI: WordPress **7.1.2**, PHP **8.3**, MariaDB **11.4.13**, WooCommerce **11.1.2**, WooPayments **11.1.0**, WooCommerce PayPal Payments **4.1.3**, The SEO Framework **5.1.4**, Blocks Animation **3.2.7**, TranslatePress **3.3.7**, WP Super Cache **3.1.4**. Browser tooling: Playwright **1.63.0**, axe-core/playwright **4.13.0**. Check actual installed versions before updates; setup preserves already installed WooCommerce versions.

## Checks and build

Run database checks only against the isolated local shop. They create temporary synthetic records; payments and mail remain in test mode.

```powershell
./tools/verify-local.ps1
docker compose run --rm -T cli core version
docker compose run --rm -T cli plugin list
docker compose run --rm -T cli eval-file /project/tools/verify-import.php
docker compose run --rm -T cli eval-file /project/tools/verify-commerce.php
docker compose run --rm -T cli eval-file /project/tools/verify-gifts.php
docker compose run --rm -T cli eval-file /project/tools/verify-operations.php
npm ci --no-audit --no-fund
npm run test:browser
```

On Linux, install Chromium with `npx playwright install --with-deps chromium`. On Windows, tests use Edge; `KG_BROWSER_PATH` overrides the browser executable. Results and screenshots are stored under `.local/`.

[GitHub Actions](.github/workflows/build.yml) also checks withdrawal, legal snapshots, privacy, plugins, product editing, PHP/JS/JSON syntax and browser flows. After tests pass, it builds installable theme/plugin ZIPs and a compressed Docker image with SHA256 checksums. Build artifacts expire after 14 days, browser evidence after seven. The workflow does not publish or deploy.

```bash
docker build -t maronibiene-railway:test .
bash tools/verify-image-apache.sh maronibiene-railway:test
bash tools/verify-deployment.sh maronibiene-railway:test
bash tools/verify-media-repair.sh
bash tools/verify-restore.sh --checkout
```

Deployment and restoration checks create separate temporary stacks. Restore checks require free ports 8091 and 8026, preserve private backup evidence under `.local/restore-*`, and test a synthetic bank-transfer checkout rather than a real payment provider.

The automated tests cover responsive layouts, text enlargement, German and English content, accessibility, cart, gifts and withdrawal flows. Provider transactions, production mail delivery and a manual screen reader review require separate verification.

The live-content upgrade runs once for a completed deployment owned by the bootstrap. It replaces only known setup passages, saves previous content, preserves custom edits and translations, links checkout information and unpublishes the unchanged WordPress example. Subsequent starts do not reseed the shop. FAQ and shipping copy describe supported EU destinations and link to the Post's official country transit information.

## Content and shop settings

Edit pages and products in WordPress; navigation and templates use the Site Editor. Honey is the homepage; `/geschichte/` contains the story; `/kastanien/` uses the brown collection theme without chestnut sales. Use the approved Maronibiene vector artwork and local Maronibiene Block and Source Sans 3 fonts. Keep the Austrian German copy concrete and factual. TranslatePress provides English; The SEO Framework manages metadata and `/sitemap.xml`. Indexing stays disabled until public approval.

WooCommerce owns prices, tax, shipping, sessions, orders and payment status. Cart and checkout use native blocks, with gift extensions through the Store API and order CRUD/HPOS. Business rules belong in the core plugin. Do not edit WordPress, WooCommerce or third-party plugin code.

Initial product settings commissioned on 4 October 2026: **EUR 8 per 500 g jar**, **EUR 16 per duo**, **EUR 25 per gift box**, and **50 jars per honey variety**. Duos and gift boxes consume the same underlying jar inventory. These defaults apply to first installation; redeployments preserve merchant changes and do not refill stock.

Initial tax configuration records the operator-confirmed agricultural flat-rate treatment, consumer-only sales, EU cross-border consumer turnover below EUR 10,000 net in both relevant years, and no destination taxation/OSS election. It seeds 10% Austrian VAT with gross prices and shop-base taxation. Reassess settings if those conditions change. Currency is EUR, locale de_AT, timezone Europe/Vienna.

### Shipping

The custom Post parcel method supports 27 EU countries with known excluded territories and country-specific postcode validation; billing countries are independent. Rates are editable per WooCommerce shipping zone. Common capacities and weights are under **WooCommerce → Settings → Shipping → Maronibiene · Post-Paketstufen**.

| Destination | PM45 | PM70 | PM120 |
| --- | --- | --- | --- |
| Austria | EUR 5.21 | EUR 7.83 | EUR 10.47 |
| Germany | EUR 12.62 | EUR 18.90 | EUR 25.18 |
| Other supported EU countries | EUR 16.54 | EUR 22.87 | EUR 29.21 |

Initial packing assumptions: 2/6/12 jar slots, 0.75 kg per slot plus 0.75 kg packaging, maximum 10 kg per parcel; duo uses two slots and a gift box four. Sets stay together and larger orders split into parcels. These are commissioned model values, requiring measurement of actual packaging. Rates are stored defaults, not live Post quotes or label purchases; review tariff changes and shop shipping-tax treatment.

### Gifts, bookings and service

Enable the gift-box option in product data. Default recipient mode is self; friend mode uses the recipient delivery address and buyer billing/email details. Customers use the native separate billing-address control. Each order has one delivery address and at most one optional free card, with up to 240 Unicode characters and an optional sender. A blank selected card is for handwriting. Removing the card or all gift boxes clears active gift data. Orders expose an authenticated, uncached packing/card view. Invoice omission requires a confirmed packing process.

Publish chestnut collection dates only with confirmed time, capacity, location and conditions. Bookings reserve capacity under a database lock, allow 1–8 people and prevent duplicate active email/date bookings. Failed notification mail requires follow-up; transport acceptance does not prove delivery.

Withdrawal requests are stored privately and send confirmation copies; they do not automatically change payment/order status or issue refunds. Legal text snapshots are attached to orders and customer emails. Privacy export/erasure uses WordPress tools and WooCommerce order APIs; custom booking/withdrawal deletion requires administrative release. Confirm retention and handling of mail, backups and provider copies before operation.

### Shop-Statistik und Kampagnen

Unter **WooCommerce → Besucher & Kaufverlauf** sehen Personen mit der Berechtigung `manage_woocommerce` einzelne eingewilligte Besuche. Die Ansicht aktualisiert sich alle 15 Sekunden. Eigene Shop-Admin-Aufrufe bleiben außen vor. Mit „Kampagnenlink erstellen“ lassen sich Links zu Produkten, Startseite und Kastanien erzeugen. Die Links enthalten ausschließlich gemeinsame Kampagnenbegriffe, keine Kunden- oder Empfängerkennungen.

Beispiel für einen Instagram-Beitrag

```text
https://maronibiene.at/?utm_source=instagram&utm_medium=social&utm_campaign=fruehling&utm_content=feed
```

Die erste gemessene Seite eines Besuchs liefert Quelle, Medium, Kampagne und Motiv. Ohne UTM-Quelle verwenden wir die verweisende Domain, sofern der Browser sie übermittelt. Direktaufrufe und fehlende Quellen erscheinen zusammen. Die Geräteklasse basiert auf der Fensterbreite. Für das geschätzte Besuchsland nutzt der Shop nach Einwilligung die lokale Datenbank [IP Geolocation by DB-IP](https://db-ip.com/), [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Er sendet keine IP-Adressen an DB-IP. Der tägliche WordPress-Cronjob `mb_country_refresh` lädt eine neue Monatsausgabe bei Verfügbarkeit. Bei Ausfall bleibt die letzte funktionierende Datei oder die mitgelieferte Ausgabe verfügbar. Es sind keine zusätzlichen Railway-Variablen und kein Lizenzschlüssel nötig.

Die Kennzahlen zählen Besuche pro Schritt. Ein im Warenkorb gestarteter Besuch braucht beispielsweise keinen Produktaufruf. Ein bezahlter Betrag zählt einmal je Bestellung und enthält Versand, vor Erstattungen. Die Zuordnung erfolgt zum ursprünglichen Besuch, auch wenn WooCommerce die Zahlung später bestätigt. Die Ansicht eignet sich zum Kampagnenvergleich. Verbindliche Bestellzahlen und Erstattungen stehen weiterhin in WooCommerce.

Die Website merkt sich eine Entscheidung 180 Tage in `mb_stats`. Erst eine Zustimmung aktiviert `mb_visit` für 30 Minuten ab der letzten Aktivität. Ein Widerruf in der Fußzeile beendet die Messung und fordert die Entfernung des aktuellen Besuchs an. Alle Besuchsdaten werden nach 30 Tagen durch das stündliche Ereignis `mb_visits_prune` oder beim nächsten neuen Besuch bereinigt. Das Plugin richtet `mb_visits` und `mb_events` mit dem WordPress-Tabellenpräfix automatisch ein. Die deutsche und englische Datenschutzerklärung erhalten den Abschnitt „Shop-Statistik“ beim Anzeigen.

### Umsatz und Produkte

Unter **WooCommerce → Umsatz & Produkte** stehen die Gesamtverkäufe mit frei wählbarem Zeitraum und dem gleich langen Vorzeitraum. Maßgeblich ist der Zahlungstag in der Zeitzone des Shops. Der Gesamtumsatz enthält Steuern und Versand nach Rabatten und Erstattungen. Erstattungen mindern den ursprünglichen Zahlungszeitraum. Die Produktzeilen schließen Versand aus und berücksichtigen Erstattungen, die einer Position zugeordnet wurden. Ein Set zählt einmal. Die Kaufstatistik verwendet nur WooCommerce-Bestellungen, unabhängig von der Besuchsstatistik.

Für den Durchschnitt je Käufer zählen gleiche Rechnungs-E-Mail-Adressen pro Zeitraum einmal. Die Berechnung verwendet temporäre Hashwerte. Käuferkennungen und Kontaktangaben erscheinen nicht im Bericht. Die verlinkten WooCommerce-Standardberichte können durch abweichende Status-, Datums- und Erstattungseinstellungen andere Ergebnisse zeigen.

## Railway deployment

Follow the [deployment guide](deploy/Railway.md). The [Railway infrastructure file](deploy/railway/railway.ts) defines the database, shop, volumes and production domain. [Dashboard variables](deploy/railway-variables.example) are available for manual setup. The first deployment requires a dedicated, empty database and a separate uploads volume. Search indexing is enabled only with the explicit production release switch described in the guide.

Anonymous homepage and story caching excludes sessions, forms, cart, checkout, orders and API traffic. Preserve these exclusions in any CDN or hosting cache. Update production plugins through the image.

## Backup, updates and release

Before updates, back up the database and uploads together and store secrets separately. Test the exact versions on staging, run relevant integration/browser checks, then review actual payment and mail status. Restore into a separate verified database first; validate URLs, permissions, media and checkout before replacing a live instance.

Example local backup (Bash):

```bash
mkdir -p .local
docker compose exec -T db sh -c 'mariadb-dump -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > .local/database.sql
docker compose exec -T wordpress tar -czf /tmp/maronibiene-uploads.tar.gz -C /var/www/html/wp-content uploads
docker compose cp wordpress:/tmp/maronibiene-uploads.tar.gz .local/uploads.tar.gz
```

Confirmed public operator details: Alois Vollmaier, farmer; Kohlberg 29, 8455 Oberhaag, Austria; alois.vollm@gmail.com; +43 664 163 66 88. The return address is the same, with return costs borne by the buyer. Confirm any further required business identifiers and final legal wording.

Before public sales, approve actual honey varieties, taste, net contents, origin/food labeling, packaging/photos, stock, prices/base-price treatment, taxes, delivery times, packing/cards/invoices, retention and legal/privacy/withdrawal information. WooPayments and PayPal are selected but require operator onboarding and test-mode verification of success, pending, cancellation, failure and repeated signed events. Confirm transactional mail delivery and sender authentication. Publish collection dates only after confirmation. Enable the final domain `www.maroni-biene.at`, HTTPS and indexing after acceptance. Public deployment and real payments require an explicit operational release; technical checks alone do not mean the shop is sales-ready.
