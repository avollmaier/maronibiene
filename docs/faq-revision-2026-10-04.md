# FAQ- und Inhaltsrevision · 4. Oktober 2026

Theme 0.4.16, Core 0.5.9. Spätere ausdrückliche Nutzeraufträge haben gegenüber früheren Inhaltsständen Vorrang.

## Änderungen

- Alle fünf Homepage-Antworten überarbeitet: eigene Bienenvölker und Herkunft; Empfänger-/Käuferadressen; eigene Kontakt-E-Mail; optionale Karte mit 240 Zeichen; eine Karte/Lieferadresse pro Bestellung; Inhalt der Geschenkbox; Lieferländer und Anzeige der endgültigen Versandkosten. Keine erfundenen Lieferzeiten, Rabatte oder Zusicherung eines bestimmten Rechnungsbeilegers.
- Antworten in zwei kurze Absätze geteilt. Relevante Links führen zu Geschenkbox, Über uns und Versand/Zahlung. Öffnungszustand und Tastaturverhalten bleiben beim nativen WordPress-Details-Block. Antworten haben begrenzte Zeilenlänge und einheitliche Absatzabstände.
- Beide Produktfragen überarbeitet. Die zweite erklärt jetzt den Grundpreis pro Kilogramm und die Abgrenzung von Honigmenge, Glas, Verpackung und Versand statt nur auf andere Angaben zu verweisen. Keine Preise oder Versandgebühren im FAQ hartcodiert.
- Gemäß neuestem Screenshot beide unteren Über-uns-Blöcke entfernt: „Hörmsdorf und Altenbach“ sowie Kastanienbild/Text/Button. Die gemeinsame Beschreibung von Bienen und Edelkastanien bleibt in Einleitung und Hauptgeschichte erhalten. Neue Imports und erneutes Setup stellen die entfernten Abschnitte nicht wieder her.
- Acht dateinamenbasierte Bildbeschreibungen durch verständliche deutsche Alternativtexte ersetzt. Englische Beschreibungen für alle aktuell verwendeten Hauptseiten-/Produktbilder ergänzt, ebenso die Produkt-FAQ-Regionsbezeichnung.

## Pflege und Wiederherstellung

Homepage-FAQ bleiben native, im Seiteneditor editierbare Blöcke. `tools/faq-copy.php` ist die Erstimport-Grundlage; `refine-faq.php` ersetzt nur bekannte bisherige Antworten. Eigene spätere Backend-Änderungen bleiben erhalten. Produkt-FAQ sind gemeinsame, übersetzbare Hilfetexte im Core-Plugin.

Vorherige Homepage in `_kg_home_before_faq_revision`, vorherige Geschichte in `_kg_about_before_removed_sections` und alte Medienbeschreibungen in `_kg_image_alt_before_refinement` gesichert. Keine Bilddateien oder Mediathek-Anhänge gelöscht; die Kastanienaufnahme bleibt auf der Kastanienseite verwendbar. Keine Bestands-, Preis-, Versand- oder Zahlungsänderung durch diese Revision.

334 initiale englische Wörterbucheinträge. Korrigierte eigene englische Linkanschlüsse werden nur ersetzt, wenn exakt die bekannte erste Übersetzung gespeichert ist; vom Betreiber anders formulierte Übersetzungen bleiben erhalten. Neue spätere Inhalte weiterhin im TranslatePress-Editor pflegen.

## Verifikation und offene Punkte

Prüfergebnisse stehen in `verification.md`. FAQ-Aufklappen mit Tastatur, alle Antworttexte, Links und responsive Darstellung sowie Hauptseiten-/Produkt-Alternativtexte in Englisch werden gezielt geprüft. Der echte WordPress-Editor prüft weiterhin die Blockvalidität.

Die UI-Übersetzung ist nicht mit vollständiger internationalisierter SEO gleichzusetzen: der aktuelle HTML-Titel der englischen Seiten ist teilweise noch deutsch. Dies wurde im laufenden Abschlussaudit festgestellt und bleibt ein konkreter weiterer Umsetzungspunkt. Keine kostenpflichtigen Übersetzungsdienste gebucht. Händler-Onboarding, echte Anbieterereignisse und fachliche Produktionsfreigaben bleiben separat offen.
