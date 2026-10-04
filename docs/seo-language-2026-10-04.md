# Sprachbezogene Titel und Beschreibungen · 4. Oktober 2026

Theme 0.4.16, Core 0.5.10. Die englischen URLs hatten bereits englische Inhalte und native Sprachverweise, aber noch deutsche Browser-/Social-Titel und Beschreibungen. Dieser konkrete Restbefund wird mit den vorhandenen Plugins behoben, nicht mit einer zweiten SEO-Implementierung.

## Umsetzung

- The SEO Framework 5.1.4 erzeugt weiterhin Titel, Beschreibungen, Social-Metadaten und kanonische URLs. Vier dokumentierte Textfilter reichen deren Inhalte an die vorhandene TranslatePress-Übersetzung weiter. Übersetzung erfolgt vor der nativen Längenbegrenzung; Backend-Werte bleiben deutsch und bearbeitbar.
- Die Startseite verwendet den Markennamen als Titelzusatz statt einer zweiten Herkunftszeile. „Über uns“ nennt Bienen und Edelkastanien auch im Seitentitel. Die ausdrücklich entfernten unteren Abschnitte bleiben entfernt.
- Rechtliche Seiten, Versand, Warenkorb und Checkout erhalten verständliche, statische Beschreibungen in nativen SEO-Feldern. Die Entwurfs-/Prüfhinweise für Rechtstexte bleiben erhalten. Private Geschenktexte werden nicht als Suchmaschinenbeschreibung verwendet.
- `tools/refine-seo-copy.php` darf nur auf der exakt geprüften lokalen Umgebung laufen. Es ergänzt leere Felder oder ersetzt zwei bekannte frühere Geschichte-Werte. Individuelle Backend-Fassungen werden nicht überschrieben; frühere Werte werden gesichert. Das lokale Einrichtungsskript enthält diesen Schritt.
- Zwölf Wörterbucheinträge ergänzt, insgesamt 346. Bestehende Übersetzungen bleiben erhalten. Eigene gettext-Kataloge neu kompiliert.

## Prüfungen und Grenzen

Neue Browserprüfungen: zwölf englische URLs mit Browser-, Open-Graph- und Twitter-Titeln/Beschreibungen, passenden kanonischen URLs und nativen Deutsch-/English-Sprachverweisen. Zusätzlich gefüllter englischer Warenkorb und Checkout mit unverändertem privatem Grußtext, der nicht in die Metadaten gelangt. Deutsche Startseiten-/Geschichtstitel separat geprüft. Beide Prüfungen bestanden.

Lokales `noindex` bleibt unverändert. Keine öffentliche Indexierungsfreigabe, kein neues Plugin und keine kostenpflichtige SEO-Erweiterung. Vollständige mehrsprachige Sitemap-/Schema-Abnahme ist damit nicht behauptet; ebenso wenig Rechts-, Anbieterzahlungs- oder Produktionsfreigabe. Der abschließende Gesamtlauf wird in der Prüfchronik separat protokolliert.

Zusätzlicher direkter JSON-LD-Abgleich: WebPage-Titel/-Beschreibung und Produktnamen sind englisch. Die allgemeine WebSite-Beschreibung und die WooCommerce-Produktbeschreibung sind noch deutsch; dafür ist eine eigene gezielte Integration/Prüfung offen. Keine pauschale Behauptung vollständig englischer strukturierter Daten. Das native WooCommerce-Preisgültigkeitsdatum `2027-12-31` ist keine Verkaufsankündigung „erst 2027 erhältlich“ und wird nicht als solcher Textbefund umgedeutet.

Verwendete Erweiterungspunkte: [The SEO Framework – Filterreferenz](https://kb.theseoframework.com/kb/filter-reference-for-the-seo-framework/) und [TranslatePress – Übersetzungsfunktion](https://translatepress.com/docs/translation-function/). Fremd-Plugin-Dateien bleiben unverändert.

## Ergänzung: strukturierte Daten, Core 0.5.11

Den oben festgehaltenen JSON-LD-Befund korrigiert. `woocommerce_structured_data_product` übersetzt ausschließlich das vorhandene Beschreibungsfeld; `the_seo_framework_schema_graph_data` ausschließlich die Beschreibung von WebSite-Entitäten. Preise, Verfügbarkeit, SKU, Angebotsdaten, URLs, Rezensionen und Organisation bleiben unangetastet. Ein zusätzlicher allgemeiner Herkunftssatz ergänzt das Wörterbuch auf 347 Einträge; die originalen deutschen Backend-Daten bleiben erhalten.

Neue Produktprüfung zunächst erwartungsgemäß fehlgeschlagen: englische Metabeschreibung, aber deutsche JSON-LD-Beschreibung. Nach der Korrektur JSON-LD aller vier Produkte mit englischen Metabeschreibungen verglichen und Preis-/Währungs-/Verfügbarkeits-/Spezifikationsdaten mit deutschen Seiten identisch nachgewiesen. Erneuter deutscher Aufruf hat dieselbe ursprüngliche Beschreibung. Bestehende Metadatenprüfung kontrolliert jetzt zusätzlich die englische WebSite-Beschreibung auf zwölf URLs. Native Generatoren weiterhin verwendet, kein eigener Schema-Graph gebaut. Der frühere Restbefund ist damit behoben; mehrsprachige Sitemap-/externe Suchmaschinenabnahme bleibt offen.

Erweiterungspunkte anhand [WooCommerce Structured Data](https://github.com/woocommerce/woocommerce/wiki/Structured-data-for-products) und [TSF-Graph-Dokumentation](https://kb.theseoframework.com/kb/structured-data-supported-by-the-seo-framework/) sowie der tatsächlich installierten Pluginquellen geprüft.

## Sitemap-Abgleich

Aktueller HTTP-Abgleich: `/sitemap.xml` antwortet 200, `X-Robots-Tag: noindex`, enthält zwölf deutsche URLs und keine englischen Alternativen. `/en/sitemap.xml` antwortet 404; eine separate Sitemap pro Sprache ist nicht grundsätzlich erforderlich, aber englische URLs fehlen auch in der gemeinsamen Sitemap. Native `hreflang`-Verweise auf den Seiten bleiben vorhanden.

Die [offizielle TranslatePress-Dokumentation](https://translatepress.com/docs/addons/seo-pack/) ordnet die automatische mehrsprachige Sitemap dem SEO-Pack zu. Das vorhandene kostenlose Plugin wurde nicht kostenpflichtig erweitert; keine Lizenz gekauft und keine andere Übersetzungsarchitektur eingeführt. Damit ist diese Funktion noch nicht abgenommen. Indexierung bleibt bis zur fachlichen Freigabe deaktiviert. Diese Feststellung betrifft den lokalen Stand, nicht einen eingesehenen Railway-Service.
