# Navigation, Sprache und gemeinsame Seiten · 4. Oktober 2026

Stand dieser Übergabe: Theme 0.4.15, Core 0.5.8. Spätere Änderungen, einschließlich Entfernung der unteren Über-uns-Blöcke, stehen in der [FAQ-/Inhaltsrevision](faq-revision-2026-10-04.md). Ausdrückliche Änderungen gegenüber V5: gemeinsame Navigation für Honig und Kastanien, Geschichte für beide Betriebszweige, keine wiederholte Herkunftszeile unter dem Footer-Logo, kompakter zweisprachiger Header. Das Original-Logo bleibt als Datei unverändert.

## Umsetzung

- Kleine runde goldene Warenkorbmarke am Taschenicon. Native WooCommerce Cart Store Subscription aktualisiert die Anzahl nach Plus/Minus, Entfernung und Navigation. Interne Bundle-Bestandteile zählen nicht als zusätzliche Kundenartikel.
- Gemeinsame Links Honig, Kastanien, Geschenke und Über uns auf allen Seiten. Header blendet sich dezent über einen Transform mit 320 ms aus; Aufwärtsscrollen und Tastaturfokus zeigen ihn wieder. Bei reduzierter Bewegung kein Ausblenden.
- Native Erfolgsmeldung bleibt funktional und fokussierbar, ist aber cremefarben mit schmalem Goldakzent statt großflächig grün. Fehler- und Warnmeldungen bleiben unverändert.
- Footer: Logo, zwei klar gegliederte Linkgruppen, einfache Rücktrittsverknüpfung und rechtliche Links. Deutsch/English sind im Footerabschluss und Header eingebunden; der native schwebende TranslatePress-Schalter ist deaktiviert.
- Über uns umfasst Bienen und Edelkastanien, mit einer vorhandenen optimierten Kastanienaufnahme aus dem Originalmaterial. Kein fremdes Beispielbild mit ungeklärten Bildrechten importiert. Alle Inhaltsblöcke bleiben im Backend editierbar.
- Impressum: Betreiber und Kontakt nebeneinander, darunter einheitliche Abschnitte mit feinen Trennlinien; mobile einspaltig. Die Migration gruppiert bestehende native Blöcke und sichert die alte Fassung in `_kg_imprint_before_layout`. Keine Betreiber- oder Rechtsangaben durch den Gestaltungsauftrag verändert.

## Englisch und Pluginbetrieb

[TranslatePress](https://wordpress.org/plugins/translatepress-multilingual/) 3.3.7 installiert, aktiviert und mit offiziellen strikten Prüfsummen überprüft. Deutsch (Österreich) ist Standard; Englisch liegt unter `/en/`. Kein externer automatischer Übersetzungsdienst verbunden und keine kostenpflichtige Lizenz gebucht. 309 redaktionelle Zeichenfolgen als initialer Wörterbuchstand; Backend-Bearbeitungen vorhandener Übersetzungen werden vom Seed erhalten. Eigene PHP-/JS-Kataloge ergänzen dynamische Geschenk- und Mengenanzeigen. Das ist kein separater Warenkorb oder Checkout.

Sprachlinks verwenden den [nativen Custom-Switcher](https://translatepress.com/docs/developers/custom-language-switcher/). Eigene Bildattribute und WooCommerce-Produktbezeichnungen nutzen die [dokumentierte Übersetzungsfunktion](https://translatepress.com/docs/translation-function/). Geschenktexte und persönliche Adressansichten sind von der Inhaltsübersetzung ausgenommen. Der native Warenkorb, die Geschenkangaben und die Sprache bleiben beim Wechsel erhalten.

Neue bzw. geänderte Inhalte anschließend im visuellen TranslatePress-Editor übersetzen. Der Seed übersetzt nicht automatisch später angelegte Produkte oder neue Termine. Premium-SEO-Funktionen und die vollständige fachliche Freigabe englischer Rechtsinformationen sind nicht Bestandteil der kostenlosen Integration. Die Rechte-/Datenschutzseiten bleiben prüfpflichtige Entwürfe.

Unverbundene PayPal-Standard-Expressflächen lösten zuvor fehlgeschlagene Client-Token-Anfragen aus. In der lokalen Vorschau sind diese über die native Plugin-Einstellungs-API deaktiviert, nicht durch Änderung des Fremdplugins. Nach Händler-Onboarding gewünschte Flächen gezielt aktivieren und im Sandboxmodus einschließlich Datenschutz erneut prüfen.

## Rechtstexte und Cookies

Für österreichische Rechtstexte kommt ein betreuter Dienst wie die [IT-Recht-Kanzlei mit Österreich-Paket](https://www.it-recht-kanzlei.de/Service/rechtstexte_fuer_oesterreich.php) und WordPress-/WooCommerce-Schnittstelle infrage. Kein kostenpflichtiger Vertrag abgeschlossen und keine Anbietertexte erfunden. Die Schnittstelle ersetzt weder richtige Betreiberangaben noch die Prüfung der tatsächlich verwendeten Shopabläufe.

Einwilligungsverwaltung ist beispielsweise mit [Complianz](https://complianz.io/help/wordpress/configuration/wordpress-gdpr-solution/) möglich. Noch kein zusätzlicher pauschaler Banner aktiviert. Ein Banner ist nicht allein wegen eines Warenkorbs erforderlich; die [österreichische Datenschutzbehörde](https://dsb.gv.at/faqs/datenschutz-cookies) unterscheidet notwendige Cookies von einwilligungspflichtigen Diensten.

Die konkrete Prüfung fand WooCommerce-Sourcebuster-Cookies für Besuchszuordnung. Diese optionale Funktion wurde über die [offiziell dokumentierte Einstellung](https://woocommerce.com/document/order-attribution-tracking/) `woocommerce_feature_order_attribution_enabled=no` deaktiviert. Ein einmaliger lokaler Konfigurationsmarker erhält spätere bewusste Backend-Entscheidungen. Vor Aktivierung externer Analyse, eingebetteter Medien oder produktiver Zahlungsdienste Cookie- und Netzwerkprüfung wiederholen und erforderliche Einwilligungsblockierung konfigurieren. Keine allgemeine Rechtssicherheitszusage.

## Abnahmegrenzen

Die tatsächlich ausgeführten Prüfungen und Ergebnisse stehen in `verification.md`. Händlerkonten, reale Zahlungen/Webhooks, endgültige Lebensmittel-/Steuerdaten, produktiver Mailversand und fachlich freigegebene Rechtstexte bleiben Voraussetzungen vor öffentlichem Verkauf. Lokale Tests sind keine Produktions- oder Rechtsfreigabe.
