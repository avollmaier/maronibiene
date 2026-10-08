<?php
/** Shared editorial source for the editable homepage FAQ; no prices or shipping fees. */
namespace Kastaniengold\Setup;

function home_faq_copy( array $urls ): array {
    $gift = esc_url( $urls['geschenkbox'] );
    $story = esc_url( $urls['geschichte'] );
    $shipping = esc_url( home_url( '/versand-zahlung/' ) );
    return array(
        'Wo stehen eure Bienen?' => array(
            'previous' => 'Unsere Bienenstände liegen in den Bezirken Leibnitz und Deutschlandsberg in der Südsteiermark.',
            'paragraphs' => array(
                'Unsere Bienenstände liegen in den Bezirken Leibnitz und Deutschlandsberg in der Südsteiermark. Der Honig kommt von den Bienenvölkern, die wir selbst betreuen.',
                'Wie wir mit den Bienen arbeiten und wie die Kastanienfläche dazugehört, erzählen wir dir unter <a href="' . $story . '">Über uns</a>.',
            ),
        ),
        'Kann ich Honig an einen Freund schicken lassen?' => array(
            'previous' => 'Ja. Wähle bei der Geschenkbox „An einen Freund“ und trage die Lieferadresse des Empfängers ein. Rechnungsdaten und Bestellbestätigung bleiben bei dir. Für mehrere Empfänger brauchst du getrennte Bestellungen.',
            'paragraphs' => array(
                'Ja. Wähle bei der <a href="' . $gift . '">Geschenkbox</a> „An einen Freund“. Im Checkout gibst du die Lieferadresse des Empfängers an. Deaktiviere „Gleiche Adresse als Rechnungsadresse verwenden“, damit du deine eigenen Rechnungsdaten eintragen kannst.',
                'Als Kontakt-E-Mail verwendest du deine eigene Adresse: Dorthin geht die Bestellbestätigung. Pro Bestellung ist eine Lieferadresse möglich. Für mehrere Empfänger bestellst du getrennt.',
            ),
        ),
        'Kann ich eine Nachricht dazulegen?' => array(
            'previous' => 'Ja. Für die optionale Grußkarte hast du 240 Zeichen und kannst einen Absender ergänzen. Eine ausgewählte Karte ohne Nachricht kommt leer zum Selbstbeschriften mit. Pro Bestellung gibt es eine Karte und eine Lieferadresse.',
            'paragraphs' => array(
                'Bei der Geschenkbox kannst du eine Grußkarte auswählen und bis zu 240 Zeichen schreiben. Den Absender ergänzt du auf Wunsch. Wenn du eine Karte auswählst, aber keine Nachricht eingibst, legen wir sie leer zum Selbstbeschriften dazu.',
                'Auch bei mehreren Geschenkboxen gilt: eine Karte pro Bestellung. Nachricht und Absender kannst du im Warenkorb oder Checkout noch ändern. Ohne ausgewählte Karte wird kein Gruß beigelegt.',
            ),
        ),
        'Was steckt in der Geschenkbox?' => array(
            'previous' => 'Je ein Glas Kastanienhonig und Blütenhonig, zusammen verpackt. Inhalt, Füllmenge und Preis stehen vor dem Hinzufügen zum Warenkorb direkt auf der Produktseite.',
            'paragraphs' => array(
                'In der Box liegen ein Glas Kastanienhonig und ein Glas Blütenhonig. Du verschenkst damit beide Sorten gemeinsam: den kräftig-herben und den mild-blumigen Honig.',
                'Eine Grußkarte kommt nur dazu, wenn du sie auswählst. Füllmenge und aktueller Preis stehen bei der <a href="' . $gift . '">Geschenkbox</a>. Wenn du nur die beiden Gläser möchtest, wähle das Honigduo.',
            ),
        ),
        'Wohin wird geliefert?' => array(
            'previous' => 'Wir liefern nach Österreich und Deutschland. Die Versandkosten siehst du im Warenkorb, sobald du das Lieferland auswählst. Du kannst eine andere Rechnungsadresse angeben.',
            'paragraphs' => array(
                'Wir liefern mit der Österreichischen Post in die unterstützten EU-Länder – zu dir oder direkt an den Empfänger deines Geschenks. Überseegebiete und Gebiete außerhalb des EU-Zoll- oder Steuergebiets sind ausgeschlossen. Wähle im Warenkorb das Lieferland aus, damit du die passenden Versandkosten siehst.',
                'Vor dem Bestellen zeigt der Checkout den Gesamtpreis einschließlich Versand. Weitere Angaben findest du unter <a href="' . $shipping . '">Versand &amp; Zahlung</a>. Eine abweichende Rechnungsadresse ändert das Lieferland nicht.',
            ),
        ),
    );
}
