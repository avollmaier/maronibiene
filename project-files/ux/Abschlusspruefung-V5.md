# Kastaniengold - Abschlussprüfung vor der Entwicklung

Version 5 · 28. September 2026

## Einschätzung

Der überarbeitete Entwurf ist eine belastbare Grundlage für die Entwicklung von Gestaltung, Seitenstruktur und den beiden Kaufwegen. Er ist kein veröffentlichungsfertiger Shop. Die fachlichen Angaben zu Produkten und Versand sind teilweise Vorschläge; echte Bestellungen, Zahlungen und E-Mails sind noch nicht angebunden. Die offenen Punkte unten gehören in die Umsetzung und in die Abnahme vor dem Verkaufsstart.

## Geschichte und Ton

Alois’ Kindheit mit Bienen ist jetzt der Ausgangspunkt. Danach folgen der Wunsch nach eigenen Völkern und einer Landwirtschaft, der gemeinsame Beginn 2026, der Lernprozess, die beiden Standorte und der geplante erste Honigverkauf 2027. Die Startseite zeigt eine Kurzfassung und führt über „Unsere Geschichte“ zur vollständigen Ansicht.

Die Geschichte ist auf Basis der persönlichen Angaben redaktionell ausformuliert. Es wurden keine konkreten Kindheitserlebnisse, Familienmitglieder, Auszeichnungen, Zertifikate oder langjährige Betriebserfahrung hinzuerfunden. Beschreibungen des Lernens und Beobachtens geben der Geschichte mehr Raum. Die Zahl der Bienenstöcke wird nicht als Verkaufsargument wiederholt.

## Sprachliche Korrekturen

| Bisher | Jetzt | Grund |
| --- | --- | --- |
| Ein Honig mit eigenem Charakter. | Kräftiger Geschmack mit einer herben Note; passende Verwendung auf Brot und zu Käse. | Hilft bei der Sortenwahl. |
| Zum Vergleichen, Teilen oder Behalten. | Zu Hause vergleichen, welcher Honig besser schmeckt. | Beschreibt den Nutzen des Duos. |
| Für jemanden, der dir wichtig ist. | Honig mit deinem Gruß. | Nennt die Geschenkoption direkt. |
| Ein Korb. Ein Herbsttag. Und selbst gesammelte Kastanien. | So sammelst du bei uns. | Führt klar zum Besuchsablauf. |
| Passt alles? | Deine Bestellung prüfen. | Der letzte Schritt ist eindeutig. |
| Von heute auf morgen waren die Bienen da. | Entscheidung und eigener Start 2026 im Zusammenhang erzählt. | Die Geschichte wirkt nachvollziehbarer. |

Kurze persönliche Formulierungen wie „Du schreibst die Karte. Wir packen den Honig ein.“ bleiben stehen: Sie erklären eine konkrete Leistung. Premiumwirkung entsteht hier durch die Gestaltung, die Personen und Orte sowie verständliche Produktangaben. Allgemeine Behauptungen wie „höchste Qualität“, „mit Leidenschaft“, „einzigartiger Genuss“ oder „Tradition trifft Innovation“ werden nicht ergänzt. Das gelieferte Logo einschließlich seiner Wortmarke bleibt unverändert.

## Korrekturen im Ablauf

- Produktfilter behalten nach dem Umschalten den Tastaturfokus.
- Das mobile Menü schließt beim Wechsel zur Produktauswahl.
- Mengen bleiben auch bei wiederholtem Hinzufügen auf 24 Stück je Produkt begrenzt. Das ist ein Prototyp-Limit, keine Aussage über den späteren Lagerbestand.
- Von der letzten Prüfansicht sind Produkte/Geschenkoptionen, Lieferadresse, Rechnungsdaten und Zahlung einzeln erreichbar.
- Die Geschenkoption benennt eine Karte und eine Lieferadresse pro Bestellung. Eine leere Karte ist ausdrücklich zum Selbstbeschriften vorgesehen.
- Eine Rechnungsadresse außerhalb Österreichs ist möglich, während die Lieferung im Entwurf auf Österreich begrenzt bleibt.
- Fehlermeldungen sind den Formularfeldern technisch zugeordnet. Österreichische Postleitzahlen werden als vier Ziffern geprüft.
- Nach dem Testabschluss werden persönliche Eingaben beim Einstieg in eine neue Bestellung zurückgesetzt.
- Zurückhaltende Hinweistexte wurden abgedunkelt, damit sie auch auf den sandfarbenen Flächen lesbar bleiben. Formularränder und der aktive Navigationseintrag sind deutlicher.
- Die Kernwerte für Typografie wurden im Token-Dokument an die verwendeten CSS-Werte angeglichen.

## Durchgeführte Prüfung

48 Layoutprüfungen: zwölf Ansichten jeweils bei 320, 390, 768 und 1440 Pixeln. Keine seitlichen Überläufe oder fehlenden Bilder festgestellt. Keine JavaScript-Fehler in den geprüften Abläufen.

- Einzelglas: Preis und Versand 17,80 EUR.
- Leere Pflichtfelder verhindern Weitergehen; Fehlermeldungen zugeordnet.
- Gastbestellung für sich selbst, E-Mail- und PLZ-Fehler, Zahlungsauswahl.
- Prüfansicht: Änderungen erreichbar; Abschluss bleibt eindeutig eine Demo.
- Geschenk: zwei Boxen, 58,50 EUR, Karte, Absender, Empfänger und ausländische Rechnungsadresse bleiben erhalten.
- HTML in der Grußkarte erscheint als Text; keine Ausführung.
- Karte abwählen entfernt sie aus der Prüfansicht.
- Mengenlimit gilt auch beim wiederholten Hinzufügen.
- Leerer Warenkorb ohne Versandkosten; Mobilmenü schließt bei Navigation.
- Produktfilter mit erhaltenem Tastaturfokus.
- Kastanien: braunes Thema, keine Verkaufsfunktion und keine Gründungsgeschichte.
- Erntetermin-Vormerkung bleibt lokale Demo.

Desktop- und Mobilansichten wurden zusätzlich visuell geprüft.

## Festlegungen für die Entwicklung

| Thema | Umsetzung und Abnahmekriterium |
| --- | --- |
| Vor Verkaufsstart | Honig bleibt Startseite. Produkte als Vorschau; keine echte Bestellung möglich. Text: „Unser erster Honigverkauf ist für 2027 geplant.“ Eine Benachrichtigung nur anbieten, wenn Anmeldung und E-Mail-Versand angebunden sind. |
| Verkaufsstart | Je Produkt einen Verfügbarkeitsstatus vorsehen. Kauf erst aktivieren, wenn Sorte, Preis, Inhalt, Lieferzeit und Lagerbestand bestätigt sind. Bei ausverkauftem Honig klarer Status statt weiterhin aktiver Kaufaktion. |
| Preise | Produktpreise, Versand, Steuern und Summen aus der verbindlichen Shopkonfiguration berechnen. Clientwerte nicht als Bestellgrundlage übernehmen. Die Beispielpreise sind nicht kalkuliert. |
| Sortiment | Die Ernte bestimmt die verfügbaren Sorten. „Kastanienhonig“ und Geschmacksangaben vor Freischaltung anhand des tatsächlichen Produkts bestätigen. Die Nähe zur Kastanienfläche ist keine Zusicherung, dass der Honig ausschließlich von diesen Bäumen stammt. |
| Geschenk | Eine Lieferadresse und eine Karte pro Bestellung. Nachricht und Absender in den Verpackungsprozess übernehmen. Bestellbestätigung und Rechnung gehen an den Käufer. Ob eine Papier-Rechnung im Geschenk entfällt, muss der Versandprozess sicherstellen. |
| Navigation | Echte URLs, Browser-Zurück/Vorwärts und direkte Links zu Produkten und Geschichte umsetzen. Die aktuelle Datei ist eine lokale Zustandsvorschau. |
| Warenkorb | Nach Navigation erhalten; Speicherung und Gültigkeitsdauer festlegen. Preis- und Bestandsänderungen beim Checkout verständlich anzeigen. |
| Zahlung | Anbieter auswählen. Erfolgreiche, ausstehende, abgebrochene und fehlgeschlagene Zahlungen sowie Schutz vor Doppelbestellungen umsetzen. Bestätigung nur nach dem jeweils tatsächlich erreichten Bestellstatus. |
| Bestellabschluss | Die Demo-Aktion „Vorschau abschließen“ durch die echte Bestellaktion ersetzen. Wesentliche Produktmerkmale und Gesamtpreis unmittelbar davor anzeigen. Kein alleiniger Schluss aus einem Klick auf Zahlungserfolg. |
| Kastanien | Braune Informationsseite ohne Onlineverkauf und ohne Gründungsgeschichte. Sammeltage erst mit bestätigtem Datum, Ort, Preis/Bedingungen und Anmeldung veröffentlichen. |
| Recht und Service | Betreiber-/Kontaktdaten, Datenschutz, Versand- und Rücktrittsinformationen sowie erforderliche Produktangaben ergänzen und prüfen. Die derzeitigen Dialoge sind Platzhalter. Eine elektronische Rücktrittsfunktion für den Shop einplanen. |
| Bilder und Etiketten | Produktrenderings sind Verpackungsentwürfe. Vor Veröffentlichung mit tatsächlichem Glas, Deckel, Etikett und Füllmenge abgleichen. Original-Logo für finale Etiketten nutzen; vollständige Kennzeichnung separat ausarbeiten. |
| Zugänglichkeit | Tastatur, Screenreader, Fokusführung, Kontrast, Vergrößerung und mobile Bedienung im fertigen Shop abnehmen. Die Prototypprüfung ist keine vollständige Konformitätsprüfung. |
| Leistung | Für den echten Shop separate optimierte Bilder, Schriftdateien und bedarfsgerechtes Laden einsetzen. Das eigenständige HTML enthält die Bilder eingebettet und dient der Designprüfung. |

## Noch von Alois und Nina festzulegen

1. Tatsächliche Sorten, Glasgröße und Sortiment nach der Ernte.
2. Kalkulierte Produktpreise, Umsatzsteuerbehandlung und Versandkosten.
3. Lieferbeginn und belastbare Lieferzeit; Liefergebiet bestätigen.
4. Endgültige Geschenkbox, kostenlose Karte, Ablauf für Druck/Handschrift und Versand.
5. Betreiber-/Kontaktdaten, Zahlungsanbieter und Bestellabwicklung.
6. Sammeltage, Anmeldung und Bedingungen für Altenbach.

Diese Entscheidungen verhindern den Beginn der Entwicklung nicht. Sie müssen aber vor Freischaltung der jeweiligen Funktion umgesetzt sein.

## Quellen für konkrete Übergabepunkte

Recherchestand 28.09.2026; keine vollständige Rechts- oder Etikettenprüfung.

- [WKO: Bestell-Button im Webshop](https://www.wko.at/internetrecht/der-bestell-buton-im-webshop): eindeutige zahlungspflichtige Bestellaktion, wesentliche Angaben unmittelbar davor und elektronische Rücktrittsfunktion. Empfohlene Beschriftung der echten Bestellaktion: „Zahlungspflichtig bestellen“.
- [BMLUK: Herkunft des Honigs](https://www.bmluk.gv.at/service/presse/lebensmittel/2026/totschnig-puenktlich-zum-sonntagsfruehstueck-kommt-die-herkunft-des-honigs-auf-den-tisch.html): das Ursprungsland muss auf dem Honigetikett klar angegeben werden. „Südsteiermark“ ersetzt die vollständige Kennzeichnungsprüfung nicht.

## Umfang und Grenzen

22 exportierte Ansichten: zehn Seiten/Zustände für Desktop und Mobil sowie Designsystem und Kaufablauf. Die neue Geschichte gehört zu beiden Formaten. Die SVG-Importe enthalten Text als Pfade; editierbare Textexporte liegen zusätzlich im Paket. Es entstehen dadurch keine nativen Figma-Komponenten oder Auto-Layout-Verknüpfungen. Die Online-Figma-Datei wurde in diesem Schritt nicht aktualisiert.

Die Browserprüfung bezieht sich auf die lokale Vorschau in Chromium, nicht auf ein produktives Backend, reale Zahlungen oder den Versand. Kein Umsatzversprechen und keine vollständige Browser-/Geräte- oder Barrierefreiheitszertifizierung.
