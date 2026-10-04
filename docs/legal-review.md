# Rechtstexte: Quellen und Freigabestatus

Stand: 1. Oktober 2026. Technische Umsetzung und redaktionelle Quellenprüfung sind keine verbindliche Rechtsberatung oder Freigabe sämtlicher Betriebsabläufe.

## Bestätigte Angaben

Alois Vollmaier, Landwirt, Kohlberg 29, 8455 Oberhaag, Österreich. Telefon +43 664 163 66 88, Kontakt und Widerruf: alois.vollm@gmail.com. Lieferung AT/DE. Unmittelbare Rücksendekosten bei Widerruf trägt der Käufer; Rücksendungen gehen an die oben genannte Adresse. Diese beiden Retourenentscheidungen wurden ausdrücklich bestätigt.

## Widerruf und Musterformular

Der erste RIS-Treffer `NOR40245439` ist seit 30. September 2026 außer Kraft und wurde nicht als aktuelle Grundlage verwendet. Maßgeblich ist [FAGG Anhang I, NOR40279264](https://www.ris.bka.gv.at/NormDokument.wxe?Abfrage=Bundesnormen&Anlage=1&Artikel=&Gesetzesnummer=20008847&Paragraf=&Uebergangsrecht=), gültig seit 1. Oktober 2026. Das amtliche Musterformular ist mit den vorgesehenen Betreiberfeldern und Schreiblinien eingebunden; sein Erklärungstext bleibt erhalten.

Die Belehrung ist eigenständig formuliert, keine Behauptung unveränderter Verwendung der gesetzlichen Musterbelehrung. Sie behandelt Fristbeginn bei gemeinsamer/getrennter Lieferung, eindeutige Erklärung und Fristwahrung, elektronische Erklärung, Erstattung/Standardlieferkosten/Zahlungsmittel, Zurückbehaltungsrecht, Rücksendefrist, bestätigte Retourenkosten/-adresse und Wertverlust. Quellen: [WKO Warenkauf B2C](https://www.wko.at/internetrecht/ruecktrittsrecht-bei-warenkauf-im-internet), [FAGG § 14](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40245433/NOR40245433.html) und die genannte aktuelle Anlage.

Kein pauschaler Ausschluss für Lebensmittel, geöffneten Honig oder jede Geschenkbox. Konkrete Ausnahmen werden nicht aus dem bloßen Produkttyp abgeleitet; tatsächliche Verpackung und Personalisierung sind gesondert zu beurteilen. Die Sammeltag-Anmeldung ist kein Warenverkauf und fällt nicht unter diese Belehrung.

Die [Online-Rücktrittsfunktion](https://www.wko.at/internetrecht/e-commerce-widerrufsbutton-webshop) ist technisch implementiert und lokal getestet. Der Eingang ändert keine Bestellung oder Zahlung automatisch. Produktive Bestätigungszustellung und Betreiber-Nachbearbeitung bleiben vor Veröffentlichung abzunehmen.

## Weitere verbleibende Prüfungen

- Impressum: tatsächliche Register-/UID-/Kammer- oder Aufsichtsangaben, falls einschlägig, bestätigen; keine Nummern erfinden.
- Datenschutz: Railway-Region und Auftragsverarbeitung, konkrete Zahlungsdienstleister-Verträge, Mailanbieter, Empfänger/Übermittlungen, Aufbewahrungsfristen und betriebliche Lösch-/Auskunftsprozesse festlegen. Aktuelle Kurzfassung ist noch kein vollständiger produktiver Art.-13-Text.
- Versand/Zahlung: kalkulierte Versandpreise, Steuerbehandlung, Lieferzeiten und Händler-Onboarding fehlen. Testtarife dürfen nicht als verbindliche Betriebskosten freigegeben werden.
- Vertragsschluss/AGB: tatsächliche Annahme-, Zahlungs- und Bestätigungsabläufe müssen zuerst feststehen. Keine erfundene Zusage über Annahme oder sofortige Zahlung.
- Vollständige Lebensmittelangaben und reale Produktmerkmale sind unabhängig von dieser Belehrung zu bestätigen.
- Belehrung/Musterformular und Versandinformationen werden beim Store-API-Abschluss als unveränderliche Order-CRUD-Kopie gespeichert und vollständig in die Kundenbestätigung eingebunden. Die Kopie wird auch bei späteren Seitenänderungen nicht ausgetauscht. Native HTML-/Textbestätigung und HPOS werden lokal geprüft; tatsächliche Anbieterbestätigung, produktive Zustellung und endgültig freigegebene Texte bleiben erforderlich.

## Pflege und Migration

`tools/legal-withdrawal-content.php` erzeugt den lokal importierten Inhalt. `seed-legal.php` ersetzt eine bestehende Widerrufsseite nur, wenn ihr Inhalt exakt dem früheren eigenen Entwurf oder einem unveränderten verwalteten Inhaltshash entspricht. Andernfalls bleibt die Backend-Bearbeitung erhalten und das Skript meldet den Prüfbedarf. Seeds sind ausschließlich für die geprüfte lokale Datenbank autorisiert, nicht für Produktion.

Die Datenschutzseite ergänzt den tatsächlich implementierten WordPress-Auskunfts-/Löschprozess. Dieselbe geschützte Migration gilt für diesen Zusatz. Technische Export-/Löschfunktionen sind vorhanden; Fristen, Rechtsgrundlagen und Auftragsverarbeitung müssen weiterhin anhand des tatsächlichen Betriebs ergänzt werden. Ein technischer Freigabeschalter ist keine rechtliche Entscheidung über das Löschbegehren.
