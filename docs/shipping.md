# Post-Versand und Erstversorgung

Stand 4. Oktober 2026. Nur einmalige Erstversorgung einer leeren Shopdatenbank; abgeschlossene Installationen erhalten bei Redeploy keine Ergänzungen. Die vorhandene lokale Installation behält ihre bisherigen Tarife.

## Tarife

Online-Paketmarke Standard, inklusive Maut, keine Express- oder Offline-Paketmarke. [Post-Preistabelle](https://www.post.at/p/a/paketmarke), [AGB ab 1. Juli 2026](https://assets.post.at/-/media/Dokumente/De/AGB/AGB-Paketmarke-bf_01072026.pdf). Kein Postkonto, kein automatischer Etikettenkauf, keine Live-Abfrage.

| Liefergebiet | PM 45 | PM 70 | PM 120 |
| --- | --- | --- | --- |
| Österreich | 5,21 EUR | 7,83 EUR | 10,47 EUR |
| Deutschland | 12,62 EUR | 18,90 EUR | 25,18 EUR |
| Übrige unterstützte EU-Länder | 16,54 EUR | 22,87 EUR | 29,21 EUR |

Übrige Länder: Belgien, Bulgarien, Dänemark, Estland, Finnland, Frankreich, Griechenland, Irland, Italien, Kroatien, Lettland, Litauen, Luxemburg, Malta, Niederlande, Polen, Portugal, Rumänien, Schweden, Slowakei, Slowenien, Spanien, Tschechien, Ungarn, Zypern. Zusammen mit AT/DE: 27 Länder. Drei native WooCommerce-Zonen; übrige Welt ohne Versandmethode. Rechnungsadressen bleiben unabhängig von dieser Lieferliste zulässig.

Die Postleistungen sind laut Quelle im Universaldienst umsatzsteuerfrei. Daraus wird keine steuerliche Behandlung der Shop-Versandleistung abgeleitet: Die Versandmethode bleibt steuerlich konfigurierbar; der Händler muss seine Steuerkonfiguration bestätigen.

## Paketkapazität: ausdrücklich beauftragte Standardannahmen

Die Post legt längste + kürzeste Paketseite auf höchstens 45/70/120 cm und das Gewicht auf höchstens 10 kg je Paket fest. Sie veröffentlicht keine „Honiggläser je Karton“-Werte.

Als Referenz für ein typisches 500-g-Glas: TO82, rund 8,5 cm Durchmesser, 9,5 cm Höhe und 245 g Versandgewicht des leeren Glases samt Deckel ([Anbieterangaben](https://www.imkereibedarf-ascheberg.de/Honigernte/Glaeser-und-Deckel/TO-Glaeser)). Mit Honig auf 0,75 kg je Platz aufgerundet. Das ist eine Annahme für Kastaniengold, keine Messung des tatsächlichen Glases. Die folgenden Kartons sind Modellwerte für äußere Maße, mit Platz für Trennstege und Polsterung:

| Stufe | Beispielkarton | Längste + kürzeste Seite | Glasplätze |
| --- | --- | --- | --- |
| PM 45 | 30 × 20 × 15 cm | 45 cm | 2 |
| PM 70 | 40 × 30 × 25 cm | 65 cm | 6 |
| PM 120 | 60 × 40 × 30 cm | 90 cm | 12 |

Karton und Polsterung: konservativ 0,75 kg je Paket. Größte Modellfüllung: 12 × 0,75 + 0,75 = 9,75 kg. Die tatsächlich gekauften Außenkartons, Polsterung, Gläser und Geschenkboxen müssen geprüft werden; die Werte sind keine Freigabe der Bruchsicherheit.

- Einzelglas: ein Platz. Duo: zwei Plätze, zusammenbleibend.
- Geschenkbox: vier Plätze als konservativer Verpackungsaufschlag. Eine Box bleibt in einem Paket. Die reservierten Gewichtsplätze überschätzen ihr tatsächliches Honiggewicht bewusst.
- Alle Artikel eines Warenkorbs werden gemeinsam berücksichtigt. Interne Set-Komponenten zählen nicht ein zweites Mal.
- Größere Einheiten werden zuerst in Pakete verteilt. Je Paket wird anschließend die kleinste ausreichende Stufe berechnet. Über zwölf Plätze bzw. über das konfigurierte Gewichtsmaximum entstehen mehrere Pakete; die Summe der Paketpreise wird als eine native WooCommerce-Versandposition ausgegeben.
- Beispiel AT: 1–2 Gläser 5,21 EUR, 3–6 Gläser 7,83 EUR, 7–12 Gläser 10,47 EUR, 13 Gläser PM120 + PM45 = 15,68 EUR. Eine Geschenkbox PM70, Geschenkbox + drei Gläser PM120.
- Keine Behauptung einer optimalen 3D-Packung oder des billigsten kombinatorischen Tarifs. Das Modell priorisiert nachvollziehbares Packen und zusammenbleibende Sets.
- Unbekannte Verpackungen, negative Tarife oder ungültige Kapazitäten erzeugen keine erfundenen Versandangebote.

## Im Backend ändern

Gemeinsame Grenzen/Gewichte: **WooCommerce → Einstellungen → Versand → Kastaniengold · Post-Paketstufen**, direkt `/wp-admin/admin.php?page=wc-settings&tab=shipping&section=kastaniengold_post`. Kapazitäten müssen positiv und aufsteigend sein. Ein erhöhtes Bruttogewicht senkt die tatsächliche Paketkapazität automatisch anhand der 10-kg-Grenze.

Tarife/Steuerstatus: **Versand → Versandzonen → jeweilige Zone → Kastaniengold · Post-Paketstufen bearbeiten**. Pro Zone PM45/PM70/PM120 anpassen. Native WooCommerce-Einstellungs- und Berechtigungsverwaltung, keine eigene Administrations-REST-Route.

## Adressprüfung

WooCommerce prüft Postleitzahlen länderspezifisch, etwa AT vierstellig, DE fünfstellig, NL alphanumerisch und PL/SE mit deren Formaten. Keine globale österreichische Regel. Der dokumentierte Block-/Store-API-Hook `woocommerce_blocks_validate_location_address_fields` prüft zusätzlich die **Lieferadresse** und gibt Fehler über die native Validierung zurück. Beim partiellen `cart/update-customer` läuft dieser Zusatzfeldhook nicht; deshalb prüft die gemeinsame Regel zusätzlich über den dokumentierten WordPress-Filter [rest_request_before_callbacks](https://developer.wordpress.org/reference/hooks/rest_request_before_callbacks/) die beiden Store-API-Routen vor dem Callback. Rechnungsadresse wird nicht auf die Lieferländer eingeschränkt.

Die Post schließt Überseegebiete und alle Gebiete außerhalb des EU-Zoll-/Steuergebiets aus. Länder mit eigenen ISO-Codes wie AX, GL, FO, GP, RE, GF, GG und JE stehen nicht in der Lieferliste. Zusätzlich werden erfasste Sondergebiete innerhalb regulärer Ländercodes anhand der Liefer-PLZ ausgeschlossen: ES 35/38/51/52, FR 97/98, FI 22, DE 27498/78266, IT 23041/22061, GR 63086. Dort werden auch bei direkten Warenkorbanfragen keine Versandraten ausgegeben.

Gebietseinstufung: [EU-Kommission](https://taxation-customs.ec.europa.eu/taxation/vat/vat-directive/how-does-vat-work/territorial-scope_en). Zusätzliche Referenzen: [Posti zu Åland](https://www.posti.fi/en/for-businesses/customer-support/instructions/sending-to-aland), [Posti-Zonenliste](https://www.posti.fi/express-parcel-deliveryzones), [Helgoland-Postamt](https://www.helgoland.de/adressen/post/). PLZ-Prüfung verifiziert das Format und bekannte Bereiche, keine reale Straßenexistenz oder geografische Echtheit einer absichtlich falsch bezeichneten Adresse. Neue Gebietsausnahmen müssen nach Post-/Länderänderungen gepflegt werden.

## Betrieb

Vor Freischaltung: tatsächliche Packmaße/-gewichte, Glasbruchschutz, Steuerbehandlung, Lieferzeiten, Produktkennzeichnung, Zahlungsanbieter und Mailzustellung bestätigen. Erstprodukte erhalten aktuelle redaktionelle Beschreibungen; dies bestätigt weder die reale Ernte noch eine vollständige Lebensmittelkennzeichnung.
