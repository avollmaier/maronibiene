# Kastaniengold

WordPress and WooCommerce shop for Alois Vollmaier and Nina Waltl in southern Styria, based on the final V5 design of 28 September 2026. The website supports German and English, honey products, gifts and chestnut collection bookings. Public sales still require operational approval.

## Repository

- `wp-content/themes/kastaniengold/`: custom block theme, templates, local fonts and responsive styling.
- `wp-content/plugins/kastaniengold-core/`: shared bundle inventory, gift cards, product information, shipping, bookings, withdrawal requests and privacy integrations.
- `tools/`: local setup, content seeds, translations, verification and recovery tools.
- `tests/browser/`: Playwright tests for pages, administration and purchase flows.
- `deploy/`, `Dockerfile`, `railway.json`: Railway image and first-install bootstrap.
- `project-files/`: original V5 HTML preview, design tokens, CSS/JS, text/test JSON, images, fonts and packaging artwork. Historical prototype prices, dates and simulated transactions are not live shop settings. Product renders are packaging drafts.

This is the single project README. Duplicate reports, instructions, generated design exports, prototype export scripts and IDE metadata have been removed. Font licenses remain beside the fonts.

## Local setup

Requires Docker with Linux containers, Docker Compose and PowerShell 7. Node/npm are only needed for browser tests; there is no frontend build step.

```powershell
./tools/setup-local.ps1
```

The script creates local secrets in the ignored `.env`, starts the isolated `kastaniengold-local` stack and initializes only `kastaniengold_local`. Repeated setup preserves existing content and settings. The theme and core plugin are mounted directly from this repository.

Website: http://localhost:8080/ · Admin: http://localhost:8080/wp-admin/ · Mailpit: http://localhost:8025/

Local administrator: `kastaniengold-local`; password: `ADMIN_PASSWORD` in `.env`. Mail is captured locally. Keep `.env`, backups and customer data out of Git. Stop with `docker compose stop`; resume with `docker compose up -d --wait`. Preserve the named volumes.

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
docker build -t kastaniengold-railway:test .
bash tools/verify-image-apache.sh kastaniengold-railway:test
bash tools/verify-deployment.sh kastaniengold-railway:test
bash tools/verify-media-repair.sh
bash tools/verify-restore.sh --checkout
```

Deployment and restoration checks create separate temporary stacks. Restore checks require free ports 8091 and 8026, preserve private backup evidence under `.local/restore-*`, and test a synthetic bank-transfer checkout rather than a real payment provider.

Verification on 8 October 2026 passed all **133 browser tests**, including responsive layouts, 200% text enlargement, German/English content, WCAG checks, cart/gifts and withdrawal flows. The Docker deployment verifier passed fresh installation, the existing-shop content upgrade, EU shipping/package checks, media recovery, resumed setup and preservation of merchant edits, prices, stock and HPOS orders. The checkout adapter corrects the native email autocomplete and initial express-wallet selection; provider processing remains native. Actual provider transactions/webhooks, production mail delivery and a full manual screenreader review remain unverified.

The live-content upgrade runs once for a completed deployment owned by the bootstrap. It replaces only known setup passages, saves previous content, preserves custom edits and translations, links checkout information and unpublishes the unchanged WordPress example. Subsequent starts do not reseed the shop. FAQ and shipping copy describe supported EU destinations and link to the Post's official country transit information.

## Content and shop settings

Edit pages and products in WordPress; navigation and templates use the Site Editor. Honey is the homepage; `/geschichte/` contains the story; `/kastanien/` uses the brown collection theme without chestnut sales. Keep the original logo unchanged, use local DM Sans/Libre Caslon Display, and maintain concrete Austrian German copy without invented product claims. TranslatePress provides English; The SEO Framework manages metadata and `/sitemap.xml`. Indexing stays disabled until public approval.

WooCommerce owns prices, tax, shipping, sessions, orders and payment status. Cart and checkout use native blocks, with gift extensions through the Store API and order CRUD/HPOS. Business rules belong in the core plugin. Do not edit WordPress, WooCommerce or third-party plugin code.

Initial product settings commissioned on 4 October 2026: **EUR 8 per 500 g jar**, **EUR 16 per duo**, **EUR 25 per gift box**, and **50 jars per honey variety**. Duos and gift boxes consume the same underlying jar inventory. These defaults apply to first installation; redeployments preserve merchant changes and do not refill stock.

Initial tax configuration records the operator-confirmed agricultural flat-rate treatment, consumer-only sales, EU cross-border consumer turnover below EUR 10,000 net in both relevant years, and no destination taxation/OSS election. It seeds 10% Austrian VAT with gross prices and shop-base taxation. Reassess settings if those conditions change. Currency is EUR, locale de_AT, timezone Europe/Vienna.

### Shipping

The custom Post parcel method supports 27 EU countries with known excluded territories and country-specific postcode validation; billing countries are independent. Rates are editable per WooCommerce shipping zone. Common capacities and weights are under **WooCommerce → Settings → Shipping → Kastaniengold · Post-Paketstufen**.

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

## Railway deployment

Use a separate MariaDB service with a volume at `/var/lib/mysql`, and this repository's Dockerfile for WordPress. Mount the WordPress persistent volume **only at `/var/www/html/wp-content/uploads`**. Runtime theme/plugins come from the image; cache files are disposable. Use separate staging and production databases, domains, secrets, mail and payment accounts.

Configure [deploy/railway-variables.example](deploy/railway-variables.example) with the actual database service references and independent salts. Apache and the public domain target port must both use **80**. Set `WP_ENVIRONMENT_TYPE=staging`; protect staging and capture its mail. Enable Railway's **Wait for CI** and deploy the tested commit. Keep the configured entrypoint; it enforces a single Prefork MPM. Root directory must contain `Dockerfile` and `railway.json`.

Automatic setup defaults to `KG_AUTO_SETUP=1`. It initializes an empty target database, rejects a nonempty unrelated database and resumes interrupted installations marked as its own. URL comes from `RAILWAY_PUBLIC_DOMAIN`, overridden by `KG_SITE_URL`. Completed installations preserve content, orders, prices, inventory and settings; only targeted schema/media repair runs where applicable. Known missing original import images/thumbnails are restored at existing paths without replacing attachment IDs or edited images.

Set `KG_ADMIN_USER`, `KG_ADMIN_EMAIL` and a secret `KG_ADMIN_PASSWORD` of at least 16 characters before first startup. Without a supplied password, a private generated password is stored at `/var/lib/kastaniengold/initial-admin-password`; retrieve it through an authorized service shell and save it securely before container replacement. Existing user passwords remain unchanged on redeploy. `KG_AUTO_SETUP=0` disables automatic setup; `KG_PAGE_CACHE=0` disables automatic anonymous page-cache setup.

After deployment verify `/railway-health.php`, actual pages, product images, Store API, cart, guest checkout, payment events, mail and protected packing views. Diagnose database errors using actual private host, port, credentials and grants; changing initialization variables does not change passwords in an existing SQL volume. Repair through a new build/redeploy rather than resetting data. Repository cleanup does not verify the external Railway service.

Anonymous homepage/story caching excludes sessions, forms, cart, checkout, orders and API traffic. Preserve these exclusions in any CDN or hosting cache. Install/update production plugins through the image, not as an unmanaged backend deployment.

## Backup, updates and release

Before updates, back up the database and uploads together and store secrets separately. Test the exact versions on staging, run relevant integration/browser checks, then review actual payment and mail status. Restore into a separate verified database first; validate URLs, permissions, media and checkout before replacing a live instance.

Example local backup (Bash):

```bash
mkdir -p .local
docker compose exec -T db sh -c 'mariadb-dump -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > .local/database.sql
docker compose exec -T wordpress tar -czf /tmp/kastaniengold-uploads.tar.gz -C /var/www/html/wp-content uploads
docker compose cp wordpress:/tmp/kastaniengold-uploads.tar.gz .local/uploads.tar.gz
```

Confirmed public operator details: Alois Vollmaier, farmer; Kohlberg 29, 8455 Oberhaag, Austria; alois.vollm@gmail.com; +43 664 163 66 88. The return address is the same, with return costs borne by the buyer. Confirm any further required business identifiers and final legal wording.

Before public sales, approve actual honey varieties, taste, net contents, origin/food labeling, packaging/photos, stock, prices/base-price treatment, taxes, delivery times, packing/cards/invoices, retention and legal/privacy/withdrawal information. WooPayments and PayPal are selected but require operator onboarding and test-mode verification of success, pending, cancellation, failure and repeated signed events. Confirm transactional mail delivery and sender authentication. Publish collection dates only after confirmation. Enable the final domain `kastaniengold.at`, HTTPS and indexing after acceptance. Public deployment and real payments require an explicit operational release; technical checks alone do not mean the shop is sales-ready.
