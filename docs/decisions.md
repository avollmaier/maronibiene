# Umsetzungsentscheidungen

## 4. Oktober 2026 · Mobiler Warenkorbzähler und rahmenloser Burger

Theme 0.4.21: Betreiber meldet einen fehlenden mobilen Zähler und den hellen Rahmen um den Menübutton. Der Zählerstand aktualisierte sich in der lokalen nativen Warenkorbprüfung bereits korrekt; seine absolute Position war jedoch an die volle, mobil rechtsbündige Linkfläche gebunden. Ein eigener dekorativer Symbolbereich bindet die Zahl jetzt direkt an die Tasche, unabhängig von der Linkbreite. Text und Live-Status bleiben getrennt, WooCommerce bleibt die Datenquelle. Keine Aussage über einen untersuchten produktiven Warenkorbzustand.

Öffnen-/Schließenbutton haben transparente Fläche, keinen Rand und keinen Schatten. Nach Touch-Bedienung bleibt kein Fokusrahmen stehen; bei Tastaturbedienung ist ein brauner 2-px-Fokus sichtbar. Zielgröße bleibt mindestens 48 px. Die gemeinsame Navigation gilt weiterhin für alle Seiten; keine Initialversorgung oder Shopdaten geändert.

## 4. Oktober 2026 – Erstpreise und mobiles Menü

Theme 0.4.20: Auf ausdrücklichen Betreiberauftrag entfallen die zusätzlichen mobilen Honig-/Kastanien-Tabs aus dem gemeinsamen Header. Alle Templates verwenden denselben Header und denselben nativen Menüdialog mit Original-Logo, Libre Caslon Display, cremefarbener Fläche und vier großen Linkzeilen. Auch auf der Kastanienseite bleibt die Menüpalette gleich; der Seiteninhalt behält sein Kastanienthema. Warenkorb und Sprachwahl bleiben direkt erreichbar. Keine fünf seitenabhängigen Menüvarianten. Die Prüfansicht bei 390 px wurde visuell kontrolliert; Logo und Linkliste erhalten einen getrennten Bereich.

Core 0.5.15: Der WooCommerce-Zusatzfeldhook validiert die endgültige Lieferadresse, wird jedoch beim partiellen `cart/update-customer` nicht ausgeführt. Gemeinsame Länder-/Gebietsvalidierung deshalb zusätzlich am dokumentierten WordPress-Filter [rest_request_before_callbacks](https://developer.wordpress.org/reference/hooks/rest_request_before_callbacks/) für die zwei Store-API-Routen. Native Länder-/PLZ-Prüfung und Berechnung bleiben bei WooCommerce. Rechnungsadresse bleibt unabhängig. Integrationstest prüft tatsächlich alle 27 Länder, gesperrte Gebiete und abschließenden Checkout; ein Abschlussmarker verhindert einen fälschlich grünen, nicht vollständig ausgeführten Test.

Weitere ausdrückliche Aufträge erweitern die einmalige Erstversorgung auf 27 EU-Länder und mengenabhängige PM-45/70/120-Tarife. Das eigene Core-Plugin verwendet die native Shipping Method API und den nativen Block-/Store-API-Adressvalidierungshook. Standardkapazitäten werden auf Betreiberwunsch berechnet statt behauptet gemessen: 2/6/12 Plätze, 0,75 kg pro Platz und 0,75 kg Verpackung je Paket; Geschenkbox vier Plätze. Mehrpakete, gemeinsame Warenkörbe und das 10-kg-Limit werden serverseitig berücksichtigt. Details und Postquellen in [shipping.md](shipping.md). Keine Commerce-Migration für abgeschlossene Shops. Erstprodukte erhalten direkt aktuelle Kurz- und Langbeschreibungen; die lokale Preis-/Bestandsanlage überschreibt diese nicht mehr mit alten Texten. Fachliche Produktprüfung bleibt erforderlich.

Ausdrücklicher Betreiberauftrag ersetzt die V5-Beispielpreise für neue Installationen: Blüten- und Kastanienhonig jeweils 16,00 EUR/kg, bei den bestehenden 500-g-Gläsern jeweils 8,00 EUR. Das Duo enthält 1 kg und kostet ohne Rabatt 16,00 EUR. Die Geschenkbox kostet auf abschließenden Auftrag 25,00 EUR; die optionale Karte bleibt kostenlos. Gemeinsame Preisvorgabe in `tools/initial-prices.php`, Übernahme über WooCommerce-CRUD beim lokalen Produkt-Erstaufbau und automatischen Deployment. Backend-Änderungen und abgeschlossene Installationen bleiben erhalten. Späterer Auftrag legt den Anfangsbestand auf 50 Gläser je Sorte fest. Die einmalige Erstversorgung konfiguriert alle 27 unterstützten EU-Länder und PM 45/70/120 auf Basis der Online-Paketmarke ([Quelle](https://www.post.at/p/a/paketmarke), geprüft 4. Oktober 2026). PM 45 ist die ausdrücklich gewählte kleinste Stufe; größere Bestellungen steigen automatisch auf bzw. werden in mehrere Pakete geteilt. Kartonmaße/Mehrpakete und Steuerbehandlung bleiben zu bestätigen. Keine automatischen Etikettenbuchungen. Produkt-/Versandmarker schützen eine Wiederaufnahme des unterbrochenen Erstaufbaus; abgeschlossene Installationen werden bei späterem Deploy ausdrücklich nicht ergänzt. Der frühere 49er-Schritt bleibt historische lokale Migration und entfällt im Setup. V5-Originalexporte bleiben als historische Referenz unverändert.

Theme 0.4.19: Der Header-Transform schränkte den nativen festen Menüdialog auf die Headerhöhe ein. Bei geöffnetem Menü entfällt der Transform; der Dialog füllt den Bildschirm und scrollt bei kleinen Höhen. Vier linksbündige, breite Navigationszeilen, hervorgehobener aktiver Bereich und klar umrandete Öffnen-/Schließenbuttons. WordPress steuert weiterhin Dialog, Fokus, Escape und Tastatur; die vorhandene Schließfunktion nach Linkauswahl bleibt bestehen.

## 4. Oktober 2026 · Warenkorbmeldung und 49 Gläser je Sorte

Die zusätzliche ausdrückliche Vorgabe entfernt den öffentlichen Produkt-Testkasten sowie die Verfügbarkeitsformulierung „lokaler Testbestand“. Interne fachliche Prüfangabe bleibt bestehen; vorhandene Preise, Steuerkonfiguration und Bilder unverändert. Dies erklärt unbestätigte Produkt-/Verpackungsangaben nicht automatisch für freigegeben. Core 0.5.6.

Je 49 Gläser Kastanienhonig und Blütenhonig über WooCommerce-CRUD übernommen, Lagerverwaltung aktiv und keine Rückstände. Duo/Geschenkbox behalten die bisherigen gemeinsamen Komponenten, keinen separaten Bestand. Ein einmaliger lokaler Migrationsmarker verhindert erneutes Auffüllen bei Setup-Wiederholung; vorherige Stückzahlen sind intern gespeichert. Allgemeiner Erstimport verwendet ebenfalls 49, überschreibt aber vorhandene Lagerdaten weiterhin nicht.

Die native WooCommerce-Erfolgsmeldung hatte einen 48-px-Link neben nicht vertikal zentriertem Text. Theme-CSS zentriert Symbol, Text und Aktion; mobil darf die Aktion darunter umbrechen. Keine DOM-Umschreibung oder Template-Kopie, Fokus und echter Warenkorblink bleiben erhalten. Geometrie und Linkfunktion werden in vier Breiten geprüft.

## 4. Oktober 2026 · Animationsplugin eingebaut

Nach dem ausdrücklichen Installationsauftrag ist Blocks Animation 3.2.7 lokal aktiv. GPL-3.0-or-later, offizielle Prüfsummen, keine kostenpflichtige Lizenz oder externe Kontoverbindung. Die Plugin-Management-Anleitung führt hier zur direkten WordPress-Integration und einer einzigen Animationslösung, nicht zu mehreren konkurrierenden Bibliotheken. Alternatives AOS/Otter-Paket und Page Builder bleiben weg.

Theme 0.4.12. Ausschließlich Geschenkbild und beide Porträts auf Honig sowie beide Porträts auf Geschichte erhalten native Plugin-Klassen für einmaliges Fade In / Faster. Keine Animation auf Header/Hero/Kauf-UI und keine eigene Scroll-Engine. Eine kleine CSS-Zugänglichkeitsregel sichert sichtbare Bilder bei Skriptausfall sowie bewegungsfreie Reduced-Motion-/Druckansicht. Die Engine-/CSS-Dateien stammen unverändert aus dem Fremdplugin; keine Vendor-/Core-Datei geändert.

Animationen bleiben pro Bild unter Block → Einstellungen → Animations bearbeitbar. Lokale Migration überprüft Umgebung, Host, Datenbank und URL, sichert vorherigen Inhalt und ergänzt nur bekannte klassenlose Bilder. Bereits angepasste Editor-Klassen und Texte werden bewahrt; wiederholte Migration bytegleich. Setup, Dockerimage und Komponentenprüfung enthalten dieselbe feste Pluginversion. Keine Produktionsmigration oder Veröffentlichung; Händleranbindung und fachliche Freigabe bleiben getrennte Aufgaben.

## 4. Oktober 2026 · Eindeutige Header-Markierung und Animationsrecherche

Theme 0.4.11 beseitigt konkurrierende aktive Menüregeln. Eine serverseitige Zuordnung bestimmt Honig, Kastanien, Geschenke oder Geschichte; WooCommerce-Geschenkprodukte werden anhand des bestehenden Produktmerkmals erkannt, nicht anhand eines hartcodierten Slugs. Die Hauptnavigation bekommt genau eine `aria-current`-Markierung, auf Seiten ohne zugehörigen Haupttab keine. Kastanien bleibt beim Sprung zu „Selber sammeln“ der einzige aktive Haupttab; fragmentbasierte WordPress-Menüklassen erzeugen keine zweite Linie mehr. Die mobilen Honig-/Kastanien-Verknüpfungen verwenden dieselbe Zuordnung und markieren auf Geschichte/Geschenkbox nicht mehr irreführend Honig. Hover und Fokus erzeugen keinen zusätzlichen Unterstrich; sichtbare Fokusrahmen bleiben erhalten.

Neue Browserprüfungen kontrollieren Desktop/Mobil, wechselnde Seiten, Produktzuordnung, Abschnittssprung, Zurück/Vorwärts, Reload und Hover. Gemeinsame Header-Geometrie bleibt unverändert. PHP-/JS-Syntax bestanden; erster Headerlauf 8/8 bestanden, vollständige Suite nach zusätzlicher Hover-Absicherung separat protokolliert.

Auf ausdrücklichen Auftrag drei WordPress-Animationsplugins anhand ihrer offiziellen Einträge verglichen. Empfehlung: zunächst Blocks Animation in isolierter Umgebung prüfen; kein Plugin installiert, keine neue individuelle Animationsengine gebaut. Details und Kompatibilitätsvorbehalte: [Recherche](animation-plugins.md). Das frühere R3-Paket bleibt der historische geprüfte Stand 0.4.10, nicht der aktuelle Headerstand.

## 3. Oktober 2026 · Wiederaufnahme und vergrößerter Checkout-Text

Nach ausdrücklichem „continue“ die vorhandene lokale Umgebung ohne Datenreset gestartet. Theme 0.4.10 erweitert die Textverdopplungsprüfung auf gefüllten Warenkorb und Checkout bei 320/390/1440 px. Der Geschenk-Speicherbutton darf umbrechen; mobile Warenkorbpositionen zeigen den Gesamtpreis unter den Produktangaben statt in einer bei großer Schrift zu schmalen rechten Spalte. Native WooCommerce-Daten und Interaktionen bleiben unverändert.

Native Auswahlfelder erhalten sichtbare Beschriftungen oberhalb der Auswahl, damit mehrzeilige Geschenklabels keine Werte überdecken. Eingabehöhen und Abstände wachsen in em mit der Schrift; Checkbox- und Eingabelabels verwenden relative Zeilenhöhen statt überlappender fester Zeilen. Ausschließlich Theme-CSS, keine Manipulation interner Checkout-DOM-Strukturen. Zusätzliche Browserassertionen prüfen getrennte Auswahlbeschriftungen und nicht überlappende Checkboxzeilen; die befüllte Vorname-Ansicht bei 200 % wurde zusätzlich visuell geprüft.

Für den bekannten nativen E-Mail-Autocomplete-Befund weiterhin kein belegter sicherer Erweiterungspunkt: Die aktuelle offizielle [WooCommerce-Hookübersicht](https://developer.woocommerce.com/docs/block-development/reference/hooks/hook-alternatives/) erklärt klassische Feld-Hooks im Block-Checkout ausdrücklich für nicht unterstützt. Die [Additional Checkout Fields API](https://developer.woocommerce.com/docs/block-development/extensible-blocks/cart-and-checkout-blocks/additional-checkout-fields/) betrifft zusätzliche Felder, nicht das native Kontaktfeld. Kein Core-Patch, keine konkurrierende E-Mail-Eingabe und keine ungeprüfte Behebung behauptet.

## 3. Oktober 2026 · Letzter Inhaltsabgleich und Checkout-Tastatur

Die statischen WooCommerce-Warenkorbblöcke enthielten noch englische Überschriften. Die lokale Checkout-Migration übersetzt ausschließlich die drei exakten Installationsüberschriften, erhält den restlichen Blockbaum und sichert den alten Inhalt in privatem Meta. Individualisierte Überschriften bleiben unverändert. Beide unveränderten englischen WordPress-Installationsbeispiele werden nur bei passendem Titel, Slug und vollständigem normalisierten Inhaltshash auf Entwurf gesetzt. Kein Löschen, kein Zurücksetzen bearbeiteter Inhalte. Statusrücknahme über den Editor bleibt möglich.

Der danach byteidentifizierte native leere Warenkorb wird mit editierbaren Absatz-/Button-Blöcken an V5 angeglichen: kurze Erklärung und „Honig auswählen“ statt Standard-Symbol und erneutem Produktkatalog. Der gefüllte Warenkorb bleibt unverändert; ein selbst bearbeiteter leerer Zustand wird nicht ersetzt. Native Editorvalidierung umfasst jetzt auch Warenkorb und Checkout.

Der gezielte öffentliche Textabgleich umfasst alle vier Produkte, Haupt-/Service-/Rechtsseiten, Warenkorb, Shop und Konto sowie deren Titel/Social-Metadaten. Original-V5-Dateien bleiben historische Referenzen und enthalten weiterhin die ausdrücklich aufgehobene Jahresankündigung; sie werden nicht als laufende Website ausgeliefert.

Checkout-Fokus übersteuert nun die dünnere native Checkbox-Outline mit der gemeinsamen 3-px-Markierung. Reine Tastaturprüfung umfasst E-Mail-Fehler mit aria-errormessage, Korrektur, getrennte Rechnung und Deutschland-Auswahl ohne Änderung des österreichischen Lieferlandes. Native Autocomplete-Ausnahme und manuelle Screenreader-Abnahme bleiben separat offen. Blütenhonig und Honigduo sind jetzt ebenfalls in allen vier Layoutbreiten Teil der Suite.

## 3. Oktober 2026 · Einheitliche Header und vollständige Bestellprobe

Die letzte ausdrückliche Vorgabe vereinheitlicht **alle** Seiten-Header: unverändertes Original-Signet mit Kastaniengold-Wortmarke, ohne kleinen Claim. Frühere nur auf die Startseite beschränkte Entscheidungen unten sind damit überholt. Gemeinsame Höhe, Linkausrichtung und Mobilmenü bis einschließlich 900 px; bei vergrößertem Text darf der Warenkorblink umbrechen. Footer und originales Bild bleiben unverändert.

Eine vollständige Bestellung in einer isolierten Wiederherstellung deckte einen tatsächlich verlorenen Karten-Absender auf. Die Geschenkoberfläche initialisiert nun die nativen Additional Fields einmalig über den öffentlichen Checkout-Store aus der Sitzung; bewusstes späteres Leeren bleibt möglich. Native Order-Confirmation-Blöcke erhalten ein eigenes schlankes Theme-Template. Geschenkdetails erscheinen nur innerhalb der bereits durch WooCommerce autorisierten Bestellinformation; ungültiger Schlüssel und abgelaufene Gastfreigabe geben sie nicht frei. Kein kopierter WooCommerce-PHP-Override.

Die neue Wiederherstellungsprobe sichert Datenbank und vollständiges wp-content, importiert in eine eigene leere Datenbank und vergleicht Inhalts-/Upload-/HPOS-Fingerprints einschließlich einer eigens erzeugten und anschließend entfernten Testbestellung. Native Test-Vorkasse wird ausschließlich in der Kopie aktiviert. Sie beweist Checkout, offene Zahlungsanzeige, Bestellmail, Adressen und Bestand, **keine** Anbieterzahlung. Alle vier offiziellen Fremd-Plugins bestehen den strikten Prüfsummenvergleich; Händlerkonten bleiben unverbunden.

Das native Produktfeld „Noch nicht fachlich freigegeben“ macht den vorhandenen Entwurfsstatus bearbeitbar. Es ersetzt keine Händlerverknüpfung oder fachliche Freischaltungsentscheidung. Bestätigte Ziel-Domain: kastaniengold.at; PayPal-Kontakt: alois.vollm@gmail.com. Verbindung durch den Betreiber, keine Hinterlegung von Zugangsdaten im Code.

## 3. Oktober 2026 · Wortmarke und Hinweis auf der Startseite

Auf erneuten ausdrücklichen Wunsch zeigt der Startseiten-Header das Original-Signet **mit** Kastaniengold-Wortmarke, ohne „Natur. Rein. Wertvoll.“. Eine lokale CSS-Beschneidung lässt Bilddatei, Footer und andere Seiten unverändert; das Browser-Icon bleibt das quadratische Signet. Der Absatz „Gläser und Verpackungen sind Entwürfe …“ entfällt im Startseiten-Produktbereich, sowohl in neuen Seeds als auch über die exakte bestehende Textmigration. Interne Entwurfsdaten und Freischaltungsprüfungen bleiben bestehen.

Verdoppelte Textgröße deckte mobile Überläufe bei langen Überschriften, schmalen Produktkurztexten und Footertexten auf. Silbentrennung und ein Notumbruch verhindern seitliche Überläufe, ohne Text auszublenden oder die Schrift zu verkleinern. Neue Tastaturprüfungen prüfen den nativen Sprunglink sowie Öffnen, Tab-Fokusbegrenzung und Escape-Rückkehr im Mobilmenü.

## 3. Oktober 2026 · Sammeltage, SEO, Signet und gemeinsame Geschichte

Der nicht sichtbare vorhandene Sammeltag 56 hatte den Beginn `2026-01-10T04:12` und lag in der Vergangenheit. Seine Daten wurden erhalten. Auf ausdrücklichen Auftrag wurde ein separater, als nicht stattfindender lokaler Test markierter Termin am 10. Oktober 2026 um 10 Uhr mit zwölf Testplätzen angelegt. Öffentliches Ankündigen eines echten Termins bleibt von bestätigten Daten abhängig.

Zukünftige gültige veröffentlichte Termine erscheinen als Karten mit Treffpunkt, Beschreibung und freien Plätzen. Ausgebuchte Termine bleiben sichtbar. Nur freie Termine sind im Anmeldeformular auswählbar; die native serverseitige Platzprüfung bleibt maßgeblich. Backend-Spalten erklären ausgeblendete Termine. Ein HTTP-/Browsertest prüft Anzeige, Auswahl, tatsächliche Anmeldung, Mailannahme und Ausgebuchtzustand mit einem eigenen temporären Termin, der anschließend entfernt wird.

The SEO Framework 5.1.4 übernimmt SEO statt einer selbst entwickelten Meta-/Sitemapverwaltung: editierbare Metadaten, Canonical, Social-Vorschaubilder, strukturierte Websitedaten und Sitemap. Kostenlos, GPLv3, ohne zusätzliches Tracking eingerichtet. Geprüft: offizielle [Pluginbeschreibung](https://wordpress.org/plugins/autodescription/) und tatsächlich installierter API-/Cache-Code. Zahlungsanbieter bleiben die bereits eingerichteten offiziellen Plugins. Die bestehende, bereits geprüfte Termin-/Kapazitätslogik wird in diesem Schritt verbessert; keine konkurrierende Buchungsverwaltung eingeführt.

Das native WordPress-Website-Icon ist eine separate 512-px-Ableitung des Original-Signets; Originalbild und Wordmark bleiben unverändert. Auf Wunsch nutzt ausschließlich der Startseiten-Header das Signet ohne kleine Wortmarke/Claim. Navigation/Warenkorb teilen 48 px Linkhöhe und 14 px Textzeilenhöhe; eine separat positionierte aktive Linie beeinflusst deren Textausrichtung nicht. Animation beschränkt sich auf Farbwechsel und 2,5 % Bildvergrößerung bei Hover/Fokus; reduzierte Bewegung schaltet sie aus.

Die letzte redaktionelle Vorgabe ersetzt den personenbezogenen Einstieg durch die gemeinsame Wir-Perspektive und wesensgemäße Haltung als Maßstab. Keine wiederholten Alois-Sätze in der Geschichte; Namen stehen nur bei den Bildern bzw. der Betreiberidentität. Die Bestätigung dieser Ausrichtung ist eine inhaltliche Betreiberangabe, kein neues Zertifikat oder Qualitätsversprechen.

## 3. Oktober 2026 · Texte und Kartenlayout

Die ausdrückliche Rückmeldung zu kontextlosen Namenszeilen wird umgesetzt: Der Hero benennt die Imkerei; der Geschichtsabschnitt führt Alois Vollmaier und Nina Waltl mit ihrem gemeinsamen Beginn und ihren Bienenständen im Fließtext ein. Porträtnamen bleiben Bildbeschriftungen. Doppelte Ortsangaben und ausgeschmückte Arbeitsdetails wurden gekürzt. Der Versand-FAQ nennt den sichtbaren Ablauf statt den Namen der Shopsoftware.

Produktkurztexte sind kürzer; flexibles Kartenlayout richtet Preis-/Aktionsbereiche innerhalb jeder Reihe aus. Größere mobile Inhalts- und Bildbeschriftungen verbessern die Lesbarkeit. Farben, Bildmaterial, Schriften und Seitenstruktur folgen weiterhin V5. Theme-Version 0.4.4 verhindert veraltete CSS-Auslieferung nach Updates.

Die neue lokale Migration `refine-copy.php` ersetzt ausschließlich exakt bekannte Textpassagen und Kurzbeschreibungen. Sie erhält zusätzliche Blöcke und Backend-Änderungen und sichert die alten Seiteninhalte in geschütztem Post-Meta. Keine Änderung an Preisen, Beständen, Bestellungen oder Zahlungskonfiguration.

## 30. September 2026 · Schritt 1: Umgebung und Architektur

Neues Repository ohne bisherigen WordPress-Code und ohne Commit. Bestehende IDE-Dateien und deren vorgemerkte Änderungen bleiben erhalten.

Das vollständige V5-Paket bleibt an seinem vorhandenen Ort `project-files/`. Es wird nicht dupliziert oder verschoben; dieser Pfad ist die verbindliche Designquelle. Gelesen: AGENTS.md, Tokens, V5-Abschlussprüfung, User Flow, Texte V5, Quell-CSS und Bildhinweise. Die HTML-Datei dient als Vorschau; ihre Bestellverwaltung wird nicht übernommen.

Eigenes Block-Theme `kastaniengold`, eigenes Plugin `kastaniengold-core`, native WordPress-Blöcke und später WooCommerce Cart-/Checkout-Blöcke. Kein Page Builder und zunächst kein zusätzlicher JavaScript-Build. Lokale Schriftdateien samt OFL-Lizenzen stammen unverändert aus dem Paket. Das erste Theme ist eine technische Startansicht; es ist noch keine Umsetzung der vollständigen V5-Seiten.

Lokale Docker-Compose-Umgebung mit ausschließlich an Loopback gebundenem Webserver und Mailpit. Datenbank ohne veröffentlichten Port, eigene benannte Volumes unter `kastaniengold-local`. Mailpit fängt WordPress-Testmails ab. Zugangsdaten werden beim ersten lokalen Start zufällig erzeugt und in der ignorierten `.env` gespeichert. Keine Produktivverbindung.

Zielversionen nach Prüfung offizieller Quellen: WordPress 7.1.2, WooCommerce 11.1.2, PHP 8.3. Tatsächlich installierte Patchstände und Prüfungen siehe `verification.md`. Quellen: [WordPress-Releases](https://wordpress.org/news/category/releases/), [WooCommerce Plugin-Version und Voraussetzungen](https://wordpress.org/plugins/woocommerce/), [theme.json-Dokumentation](https://developer.wordpress.org/themes/global-settings-and-styles/).

Alle vier Container-Images sind nach erfolgreichem Download zusätzlich über ihren SHA-256-Digest festgelegt. Updates werden dadurch bewusst nach erneuter Prüfung durchgeführt; auch PHP bleibt beim geprüften Patchstand.

Verkauf in dieser ersten Phase vollständig geschlossen. Keine administrative Freischaltung und kein Kalenderautomatismus. Plugin blockiert Kaufbarkeit, klassisches Hinzufügen/Checkout und schreibende Store-API-Aufrufe für Hinzufügen und Checkout. Eine kontrollierte Testfreigabe samt Produktfreigaben wird in Schritt 3 implementiert und gesondert geprüft. Keine HPOS-Kompatibilitätsdeklaration vor Prüfung der späteren Geschenk-/Bestelllogik.

Initialkonfiguration nur einmal auf der ausdrücklich geprüften lokalen Datenbank: Deutsch für Österreich, EUR, Europe/Vienna, Gastbestellung, HPOS, Lieferland Österreich, Rechnungsland frei. Keine Steuern, Versandpreise, Produkte oder Zahlungsanbieter als verbindliche Konfiguration. Wiederholtes Setup erhält Backend-Änderungen; vorhandene Installation wird nicht neu angelegt.

## 30. September 2026 · Schritt 2: V5-Seiten und geänderte Verkaufsanforderung

Ausdrückliche neue Vorgabe: „kaufsperre brauchen wir nicht“. Sie ersetzt die bisherige Vorgabe zur technischen Vorverkaufssperre. Sämtliche eigenen Kaufbarkeits-, Warenkorb-, Checkout- und Store-API-Sperren wurden entfernt. Auch WooCommerce Coming Soon ist in der lokalen Umgebung deaktiviert. Die Integrationsprüfungen prüfen jetzt, dass keine eigene Sperre mehr eingreift. Die oben beschriebene Sperre ist damit historischer Stand von Schritt 1.

Honig-Startseite, Geschichte und Kastanienseite sind gespeicherte, native und im Backend bearbeitbare WordPress-Blöcke. Header/Footer bestehen aus Template Parts und Patterns; Navigation ist ein bearbeitbares `wp_navigation`-Dokument. Kastanien nutzt eine eigene Seitenvorlage mit ausschließlich seitenbezogenen braunen Farben. Mobilmenü verwendet WordPress' eigene Dialog-, Fokus- und Tastatursteuerung. Der Header unterbindet die automatisch von WooCommerce eingefügten Account-/Mini-Cart-Blöcke über die Block Hooks API, weil V5 einen einzigen expliziten Warenkorb-Link vorsieht.

Für echte Produkt-URLs wurden vier minimale WooCommerce-Produktvorschauen vorgezogen. Ihre Bilder, Kurztexte und Inhaltsangaben sind editierbar; zusätzliche redaktionelle Angaben stehen im Bereich „Produktdaten → Allgemein“. Preise, steuerliche Angaben, Bestand und Set-Bestandslogik folgen in Schritt 3. Produktkarten lesen Daten ausschließlich aus WooCommerce. Der eigene dynamische Block `kastaniengold/product-grid` ist nötig für die V5-Karten und Filter; er verwendet `block.json`, keine parallele Produktverwaltung. Filter haben echte URLs und funktionieren ohne JavaScript; mit JavaScript bleiben Fokus und Browserhistorie erhalten.

Medienimport verwendet native WordPress-APIs, WebP mit Qualität 85, maximal 1600 px und WordPress-Bildgrößen/srcset. Das Original-Logo wurde unverändert importiert. Hero-Bilder laden sofort; weitere Bilder laden bedarfsgerecht mit reservierten Abmessungen. Das CLI-Image hat keinen Imagick-PNG-Decoder; der Import nutzt dessen vorhandenen GD-Editor. Ein durch unseren Symbolbildimport entstandener Konflikt mit dem Seitenslug `kastanien` wurde einmalig auf den eigenen Datensätzen behoben.

Lokal ist `WP_DEVELOPMENT_MODE=theme` gesetzt, damit neue Patterns ohne veralteten WordPress-Pattern-Cache geladen werden. Der Import leert zusätzlich den Theme-Pattern-Cache. Diese Entwicklungsoption gehört nicht in die Produktivkonfiguration.

WooCommerce 11.1.2 bietet kein Sprachpaket `de_AT`. Das verfügbare und gepflegte `de_DE`-Paket dient ausschließlich für WooCommerce als Fallback; WordPress-Locale `de_AT`, österreichische Schreibweise in eigenen Texten, EUR und Europe/Vienna bleiben bestehen.

Keine Demo-Vormerkung für Erntetermine und keine erfundenen Rechtsseiten. Footer kennzeichnet die lokale Entwicklung und noch ausstehende Betreiber-/Rechtstexte. FAQ beschreibt unbestätigte Geschenk- und Versandbedingungen als geplant. Karten-CTA heißt bis zur implementierten Geschenkfunktion „Geschenkbox ansehen“; konkrete Sorten-/Verpackungsangaben bleiben ausdrücklich Entwurfsdaten. Der Satz „Im Kastanienhonig treffen sich beide“ wurde entfernt, damit die Geschichte keine noch unbestätigte Sorte als feststehend beschreibt.

Der wiederholbare Import erzeugt nur fehlende Datensätze. Bereits befüllte Seiten, vorhandene Preise und nachträgliche Backend-Änderungen werden nicht überschrieben. Standard-Shopseiten werden mit der WooCommerce-eigenen Anlagefunktion erstellt, sofern sie fehlen. Cart und Checkout verwenden deren native Blöcke; ihre V5-Gestaltung und Kaufabläufe werden in Schritt 4 umgesetzt. Produktdetailseiten nutzen vorläufig WooCommerce-Standardblöcke/-Markup mit Theme-Stilen; ihre vollständige V5-Gestaltung gehört zum Produktschritt.

## 30. September 2026 · Schritt 3: Produktdaten und gemeinsamer Bestand

Keine zusätzliche Kaufsperre. Lokale Produktmigration ist auf Umgebung `local`, Datenbank `kastaniengold_local`, Host `db` und URL `http://localhost:8080` begrenzt. Sie initialisiert die V5-Beispielpreise, 4,90 EUR Österreich-Versand und künstlich 60 Gläser pro Sorte, ausdrücklich keine bestätigte Erntemenge. Bestehende Preise/Lagerverwaltung und Versandzonen bleiben erhalten. Steuerfreie Testberechnung ist keine steuerliche Betriebsentscheidung. Österreichisches Zahlenformat ersetzt nur unveränderte WooCommerce-Standardwerte.

Produktseiten behalten WooCommerce-eigene Formulare und Produkt-Markup über dessen `legacy-template`-Block bei. Das ist die tatsächlich ausgelieferte WooCommerce-11.1.2-Standardvorlage für Einzelprodukte; keine PHP-Template-Kopie und kein klassischer Checkout. Eigenes Block-Template und Styles setzen die V5-Aufteilung, Bildgröße, Typografie und Seitenränder um. Beschreibung, Inhalt, Preis, Nettoinhalt und Set-Bestandteile sind im Backend editierbar. Grundpreise entstehen aus dem konfigurierten Preis und Honig-Nettoinhalt; für Geschenkbox/Verpackungsanteil bleibt die fachlich korrekte Grundpreisbehandlung vor Veröffentlichung zu bestätigen.

Eigene überschaubare Set-Erweiterung statt einer kostenpflichtigen Bundle-Abhängigkeit: bepreiste, nicht separat lagerverwaltete Set-Position plus native Nullpreis-Glaspositionen. Komponenten besitzen denselben Produkt-/Bestandsdatensatz wie einzeln verkaufte Gläser. Synchronisierung koppelt Mengen und entfernt verwaiste Bestandteile; direkte Änderungen an Komponenten werden normalisiert. Nur einfache physische Lagerprodukte ohne Rückstände unterstützt, keine rekursiven Sets. Bestellung, Reservierung, Lagerabzug und Rückbuchung gehören vollständig WooCommerce; keine eigenen Bestands-Tabellen oder direkten HPOS-Datenbankzugriffe.

Die internen Glaspositionen werden über die dokumentierte Store-API-Endpoint-Erweiterung und den Checkout-Filter `cartItemClass` in Cart-/Checkout-Blöcken ausgeblendet. In Bestellverwaltung und Lagermechanismen bleiben sie echte Positionen. Kaufpreise entstehen serverseitig aus den Produkten; fremde freie-Komponenten-Metadaten werden entfernt. Versandgewicht und sichtbare Artikelzahl zählen die Komponenten nicht doppelt. Teilrückerstattungen benötigen die tatsächlich zurückgebuchten Glaspositionen; reine Set-Positionen haben bewusst keinen eigenen Bestand.

Die Bestandslogik wurde mit HPOS und nativen konkurrierenden Reservierungen sowie Rückbuchung bei Storno/fehlgeschlagenem Status geprüft. Keine pauschale HPOS-Kompatibilitätsdeklaration für das gesamte Plugin vor Implementierung und Prüfung der Geschenkfunktion. Keine Zahlungsintegration oder reale Zahlung durch diesen Schritt.

Technische Referenzen: [Store-API-Endpunkte erweitern](https://developer.woocommerce.com/docs/apis/store-api/extending-store-api/available-endpoints-to-extend/), [Cart-Item-Filter](https://developer.woocommerce.com/docs/block-development/extensible-blocks/cart-and-checkout-blocks/filters-in-cart-and-checkout/cart-line-items/). Zusätzlich installierten WooCommerce-11.1.2-Code für CartController, OrderController, ReserveStock und native Status-/Bestands-Hooks geprüft.

### Fachliche Präzisierungen für die nächsten Schritte

- Die frühere jahresbezogene Ankündigung des ersten Verkaufs wurde auf ausdrücklichen Auftrag vollständig aus den öffentlichen Inhalten entfernt. Der Beginn der Imkerei im Jahr 2026 bleibt als biografische Angabe bestehen.
- Kostenlose Karte und 4,90 EUR Versand sind Entwurfsangaben; keine verbindlichen öffentlichen Leistungsversprechen vor Bestätigung.
- V5 enthält den fehlerhaften Satz „Leere Karte zum Selbstbeschriften bleibt sie zum Selbstbeschriften leer.“ Geplante Korrektur: „Eine Karte pro Bestellung. Ohne Nachricht bleibt sie zum Selbstbeschriften leer.“
- „Im Kastanienhonig treffen sich beide“ und Geschmacks-/Sortenangaben vor Verkaufsfreigabe am tatsächlichen Honig prüfen; keine ausschließliche Herkunft aus der Kastanienfläche zusichern.
- Der dreiansichtige Demo-Checkout wird nicht kopiert. Die konkrete Übertragung von Prüfansicht und Änderungen in den Checkout-Block wird vor Schritt 4 dokumentiert.

## Umsetzungsfolge

### Schritt 4 · Geschenkmodell und native Checkout-Erweiterung

Ein einziges versioniertes Datenmodell `kastaniengold_gift` in der WooCommerce-Sitzung und `_kastaniengold_gift` in der Bestellung hält Modus, Kartenwahl, Nachricht und Absender. Produktangaben verändern nicht die Warenkorb-Positionsidentität: auch unterschiedliche Kartentexte erzeugen keine konkurrierenden Karten pro Bestellung. Die Additional Checkout Fields API speichert Modus/Karte/Absender mit `location=order`; die mehrzeilige Nachricht nutzt einen eigenen Checkout-Innenblock und dokumentierte Store-API-Erweiterungen. Die Skriptintegration erfolgt vor dem Checkout-Start über `IntegrationInterface`, nicht durch nachträgliches Manipulieren des WooCommerce-DOM.

WooCommerce 11.1.2 legt beim Bearbeiten des Checkouts noch keine Bestellung an. Der dokumentierte Draft-Hook synchronisiert deshalb die eigenen Sitzungsdaten; erst der native Abschluss schreibt den HPOS-Snapshot. Temporär von WooCommerce auf dem Kundenobjekt zwischengespeicherte eigene Order-Felder werden gezielt entfernt, damit keine alte Karte in die nächste Bestellung gelangt. WooCommerce bleibt allein für Preise, Adressen, Bestellung, Zahlung und Bestand verantwortlich.

Der Freund-Modus behält die native Rechnungsadressauswahl bei und erklärt ausdrücklich das Abwählen der gleichen Adresse. Kein Zugriff auf private Store-Actions und keine automatische DOM-Umschaltung. Ein Komfortschritt zur automatischen getrennten Rechnungsadresse ist noch offen; die getrennten Adressen funktionieren serverseitig und wurden mit Österreich-Lieferung/Deutschland-Rechnung geprüft.

Die Pack-/Kartenansicht verwendet `wc_get_order()`, Order-Metadaten, Bestellberechtigung und bestellbezogene Nonce. Keine Preise und keine Zusage „keine Rechnung im Geschenk“, bevor der Packprozess feststeht. Lokaler Integrationstest verwendet einen nur im Prüflauf aktivierten nativen Überweisungs-Gateway; kein gewählter Anbieter und keine echte Zahlung.

Offener WooCommerce-11.1.2-Zugänglichkeitsbefund: das Kontaktfeld rendert `autocomplete="section-contact contact email"`; axe meldet den ungültigen Token `contact`. Kein Core-Patch und keine DOM-Manipulation. Browserprüfungen erwarten ausschließlich diesen konkreten Befund am E-Mail-Feld und schlagen bei zusätzlichen Befunden fehl. Vor Abnahme durch kompatibles WooCommerce-Update oder dokumentierten Erweiterungspunkt beheben.

Referenzen: [Additional Checkout Fields](https://developer.woocommerce.com/docs/block-development/extensible-blocks/cart-and-checkout-blocks/additional-checkout-fields/), [Cart Update API](https://developer.woocommerce.com/docs/apis/store-api/extending-store-api/extend-store-api-update-cart/), [Checkout-Erweiterungsdaten](https://developer.woocommerce.com/docs/apis/store-api/extending-store-api/extend-store-api-add-custom-fields/). Verhalten zusätzlich im tatsächlich installierten WooCommerce-Code geprüft.

Schritt 4 verwendet einen durchgängigen WooCommerce-Checkout-Block statt drei separater Demo-Ansichten. Warenkorb/Geschenkoptionen bleiben eine eigene Seite; Adresse, Rechnung, Zahlung und Bestellübersicht liegen gemeinsam im Checkout und bleiben vor der verbindlichen Aktion änderbar. Mehrzeilige Nachricht wird als eigener registrierter Checkout-Innenblock an die Store API übergeben; Modus, Kartenwahl und Absender verwenden die Additional Checkout Fields API mit `location=order`. Ein namespaced Bestell-Snapshot hält die Packansicht konsistent mit den nativen Feldern. Keine zweite Bestellverwaltung, kein Zugriff auf interne Checkout-DOM-Strukturen.

1. Umgebung und Architektur mit nachvollziehbaren Prüfungen.
2. V5-Theme und editierbare Inhalte: Honig-Startseite, Geschichte, Kastanien, Navigation, 404 und responsive Darstellung.
3. WooCommerce-Produktdaten als gekennzeichnete Testdaten, vollständige Produktansichten und gemeinsame Bestandsstrategie für Einzelgläser und Sets. Keine zusätzliche Kaufsperre gemäß neuer Vorgabe.
4. Warenkorb, Geschenkfunktion, Gast-Checkout, HPOS und geschützte Packansicht.
5. Ausgewählter Zahlungsanbieter im Testmodus, Mails und Status-/Bestandsprüfungen.
6. Gestalterische, fachliche und technische Abnahme; Veröffentlichung nur mit eigenem Auftrag.

## Sammeltag-Anmeldung: belastbare Platzvergabe

Pro Termin werden Verfügbarkeitsprüfung und Anlegen der privaten Anmeldung unter derselben benannten Datenbanksperre ausgeführt. Der Sperrname enthält Datenbank, Tabellenpräfix und Termin-ID; Fehler/Timeout lehnen die Anfrage ab. Grundlage: [MariaDB GET_LOCK](https://mariadb.com/docs/server/reference/sql-functions/secondary-functions/miscellaneous-functions/get_lock). Terminangaben werden über [WordPress wp_timezone](https://developer.wordpress.org/reference/functions/wp_timezone/) interpretiert, nicht über die Serverzeitzone. Keine Zahlung und kein Kastanien-Warenkorb.

1–8 Personen, serverseitige Längen-/Formatprüfung, eine aktive Anmeldung je Termin/E-Mail. Buchungsdaten nur für Administratoren; keine manuelle Neuanlage über das Backend. Der Papierkorb dient vorläufig als Storno. Wiederherstellen und nachträgliche Kapazitätsänderungen brauchen weiterhin eine Prüfung durch den Betreiber. Mailannahme und Mailfehler werden gespeichert; Zustellnachweis, Wiederholungsversand und bestätigter Aufbewahrungsprozess bleiben vor öffentlicher Freigabe offen.

## Elektronische Rücktrittsfunktion

Der globale, hervorgehobene Link „Vertrag widerrufen“ öffnet ein öffentliches Formular; „Widerruf bestätigen“ ist die finale Absendeaktion. Grundlage ist die [WKO-Anleitung zu § 13a FAGG](https://www.wko.at/internetrecht/e-commerce-widerrufsbutton-webshop), geprüft am 1. Oktober 2026. Freitext erlaubt einen Teilwiderruf und andere Vertragsreferenzen; Kontologin und erfolgreiche automatische Bestellzuordnung sind keine Eingangsvoraussetzung.

Die private Erklärung enthält Klartext, UTC-Eingangszeit und eine gespeicherte Bestätigungskopie mit Ortszeit und Zeitzonenoffset. Mailfehler ändern den Erklärungseingang nicht. Kein automatisches Storno oder Refund: Bearbeitung über WooCommerce nach Prüfung. Administratorzugriff und serverseitige Unicode-Längenprüfung sind implementiert. Eine Annahme durch `wp_mail` beweist keine Zustellung; produktiver Mailtransport und vollständige Belehrung/Musterformular bleiben Freigabepunkte. Es wird keine umfassende Rechtskonformität behauptet.

## Datenschutzanfragen für eigene Datensätze

Die nativen WordPress-Werkzeuge übernehmen Anfrage, Identitätsbestätigung und administrative Durchführung. Core ergänzt Export und Löschung für private Sammeltag-Anmeldungen und Rücktrittserklärungen, einschließlich Papierkorb. Export erfolgt in stabilen 50er-Seiten; die Löschung arbeitet jeweils die ersten 50 freigegebenen Einträge ab, damit gelöschte Zeilen keine späteren Datensätze überspringen.

Eine Löschfreigabe benötigt Administratorrechte und eine datensatzbezogene Nonce; sie kann vor Ausführung widerrufen werden. Ohne Freigabe bleiben Datensätze mit einer verständlichen Meldung erhalten. Die Freigabe ersetzt weder die Prüfung von Aufbewahrungspflichten noch die begründete Bearbeitung eines Löschbegehrens. Das endgültige Löschen einer Anmeldung gibt deren Plätze frei. Keine erfundene Aufbewahrungsfrist oder automatische Löschung nach dem Termin.

Geschenktexte ergänzen den nativen WooCommerce-Bestellexport und werden bei dessen autorisierter Anonymisierung über Order-CRUD entfernt. Core umgeht die WooCommerce-Freigabe nicht. Mailkopien, Dienstleister und Backups bleiben Teil des gesonderten betrieblichen Prozesses; Angaben über weitere Personen im Geschenktext benötigen gegebenenfalls eine manuelle Zuordnung.

## 4. Oktober 2026 – Automatischer Deployment-Erstaufbau

Betreiber verlangt Einrichtung ohne manuelles WordPress-Installationsformular. Deshalb löst eine leere Railway-Datenbank jetzt eine automatische Erstinstallation einschließlich V5-Inhalten und Originalbildern aus. Datenbankweite Sperre und eigene Setup-Markierung schützen vor parallelem Aufbau; vorhandene Installationen, Backend-Daten und Bestellungen bleiben erhalten. Ein falscher Präfix in einer nicht leeren Datenbank wird abgewiesen. Lokale Testdaten werden nicht übertragen. Preise, realer Bestand, Zahlungsanbieter und Verkaufsfreigabe werden dadurch nicht bestätigt. Details und Prüfablauf in `docs/railway.md`.

## 4. Oktober 2026 – Skip-Link und Performance

Auf aktuellen Betreiberauftrag wird der zusätzliche WordPress-Link „Zum Inhalt springen“ über die dafür vorgesehenen Core-Hooks entfernt. Dies ist eine ausdrückliche Abweichung vom bisherigen Bedienungsstand. Tastaturfokus und semantisches `main` bleiben erhalten.

Statische Dateien antworten öffentlich schnell, während WordPress-HTML und REST langsam beginnen. Kein ungeprüfter Wechsel auf Nginx. Stattdessen gezielter Seitencache mit gepflegtem WP Super Cache 3.1.4 (GPLv2+), ausschließlich für anonyme Honig-/Geschichteseiten einschließlich Englisch, sowie statische Cacheheader/Kompression und OPcache-Reserve. Alle anderen URLs, Cookies und Query-Strings werden ausgeschlossen. Produkt-/Bestandsänderungen verwerfen den Seitencache über dessen native API. Cache-Dateien sind temporär; keine personenbezogenen Bestellseiten werden zwischengespeichert.
