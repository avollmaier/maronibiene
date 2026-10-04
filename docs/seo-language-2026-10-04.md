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
