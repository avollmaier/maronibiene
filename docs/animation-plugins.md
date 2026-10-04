# Animationserweiterungen · Recherche 4. Oktober 2026

## Umgesetzt nach ausdrücklichem Installationsauftrag

Blocks Animation **3.2.7** ist lokal installiert und aktiv, mit offiziellen WordPress.org-Prüfsummen geprüft. Lizenz GPL-3.0-or-later; keine kostenpflichtige Funktion oder Kontoverbindung benötigt. Dieselbe feste Version ist in lokalem Setup und Dockerfile enthalten. Kein AOS, zusätzliches Otter-Paket oder weiterer Page Builder installiert.

Fünf native Bildblöcke auf Startseite/Geschichte verwenden einmalig Fade In / Faster (500 ms). Keine Animation auf Hero, Header, Produkt, Kastanien, Warenkorb oder Checkout. Engine und CSS werden lokal ausgeliefert. Die zusätzliche Theme-Regel macht ausgewählte Bilder bei Skriptausfall sichtbar und deaktiviert Effekte bei reduzierter Bewegung und beim Drucken. Keine eigene Scroll-Animationsengine.

Die echte lokale Laufzeit mit WordPress 7.1.2 ist geprüft: Plugin-Editorfilter geladen, keine JavaScript-Ausnahme, Animationseinstellungen unter Bild → Block → Einstellungen → Animations erreichbar und gewählte Geschwindigkeit korrekt. Frontend-Einblenden erfolgt einmal, nicht bei erneutem Scrollen. Bilder bleiben ohne JavaScript, bei blockiertem Plugin-Skript und Reduced Motion sichtbar. Die Integration liest/schreibt keine Bestellinformationen; sie ersetzt keine HPOS-/Zahlungsanbieterprüfung. Details und vollständige Regressionstests in [verification.md](verification.md).

## Historischer Recherchestand vor Installation

Auftrag zunächst: passende Plugins suchen, damit dezente Animationen im Backend pflegbar sind. Zu diesem Zeitpunkt noch keine Installation oder Aktivierung, kein Page-Builder-Wechsel und keine Zahlung. Die Plugin-Management-Anleitung verweist bei bereits verfügbaren Recherchemitteln auf den direkten Weg; für WordPress-Erweiterungen deshalb offizielle Pluginverzeichnisse genutzt, keine Codex-App-Verbindung erforderlich.

## Erste Wahl: Blocks Animation

[Offizieller Eintrag](https://wordpress.org/plugins/blocks-animation/), Anbieter Hardeep Asrani/Themeisle, dort aktuell Version 3.2.7, 90.000+ Installationen und zuletzt vor vier Tagen aktualisiert. Ergänzt Animationseinstellungen für Gutenberg-Blöcke in deren Seitenleiste; kein vollständiger zusätzlicher Page Builder erforderlich. Derzeit als bis WordPress 7.0.6 getestet angegeben, während unser Shop 7.1.2 verwendet: tatsächliche lokale Prüfung vor Einbau erforderlich. Offiziell verlinkter Quellcode: [Otter Blocks](https://github.com/Codeinwp/otter-blocks).

Geplanter kleiner Einsatz: einmaliges kurzes Einblenden ausgewählter Bilder/Abschnitte unterhalb des sichtbaren Startbereichs. Kein animierter Header, kein Parallax, keine Dauerschleifen, keine Effekte auf Preisen, Warenkorb oder Checkout. Vor Aktivierung prüfen: Reduced Motion, sichtbare Inhalte ohne JavaScript, keine externen Abrufe, Ressourcenbedarf, Editorvalidität und WooCommerce-Abläufe. Noch keine Laufzeit-, Lizenzdatei- oder HPOS-Kompatibilitätsprüfung des heruntergeladenen Plugins durchgeführt; Empfehlung ist keine Installationsfreigabe.

## Verglichene Alternativen

- [Animate Any Block](https://wordpress.org/plugins/lbc-animate-any-block/): AOS lokal gebündelt, laut Anbieter ohne jQuery und externe CDN-Aufrufe; blockweise steuerbar. Version 1.1, 40+ Installationen, keine Rezensionen, getestet bis 7.0.6. Technisch passend, aber wesentlich weniger Nutzungserfahrung als Blocks Animation. Anbieterbehauptungen nicht als eigene Laufzeitmessung übernehmen.
- [Ani-Mate Gutenberg Animation Extension](https://wordpress.org/plugins/ani-mate-animation-extension/): AOS-Einstellungen für native Inhaltsblöcke. Version 1.1.0, 100+ Installationen, letzte Aktualisierung vor acht Monaten und nur bis 6.9.9 getestet; nicht erste Wahl für die vorhandene Laufzeit.

Nur eine Animationslösung einsetzen. Bereits vorhandene native WooCommerce-Galerie, Menüs und SEO-Framework weiterverwenden; Animationen ersetzen weder Layoutkorrekturen noch fachliche Shopfreigaben. Keine ungeprüfte Cache-/Minifizierungs-Erweiterung mit Eingriffen in personalisierten Checkout empfohlen.
