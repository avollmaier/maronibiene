<?php
/** Local editorial draft. Source: FAGG Annex I, NOR40279264, effective 2026-10-01. */
function kg_withdrawal_policy_content(): string {
    $contact = 'Alois Vollmaier, Kohlberg 29, 8455 Oberhaag, Österreich; Telefon: +43 664 163 66 88; E-Mail: <a href="mailto:alois.vollm@gmail.com">alois.vollm@gmail.com</a>';
    $html = kg_h( 'Widerruf und Rücktritt', 1 );
    $html .= kg_p( '<strong>Entwurf für die lokale Testumgebung.</strong> Vor Veröffentlichung zusammen mit den tatsächlichen Produkt-, Versand- und Zahlungsabläufen prüfen. Dieser Text betrifft den Onlinekauf von Waren, nicht die Anmeldung zu einem Sammeltag.' );
    $html .= kg_h( 'Dein Widerrufsrecht' );
    $html .= kg_p( 'Wenn du als Verbraucher Waren online bestellst, kannst du den Kaufvertrag innerhalb von 14 Tagen widerrufen. Eine Begründung ist nicht erforderlich.' );
    $html .= kg_h( 'Wann die Frist beginnt' );
    $html .= kg_p( 'Bei einer Lieferung in einer Sendung beginnt die Frist, sobald du die Ware erhalten hast. Hat eine von dir benannte Person die Sendung entgegengenommen, zählt deren Empfang; der Zusteller zählt nicht als diese Person.' );
    $html .= kg_p( 'Werden mehrere Artikel einer gemeinsamen Bestellung getrennt geliefert, ist der Empfang des letzten Artikels maßgeblich. Wird eine Ware in mehreren Teilen oder Teilsendungen geliefert, zählt der Empfang des letzten Teils bzw. der letzten Teilsendung.' );
    $html .= kg_h( 'So erklärst du den Widerruf' );
    $html .= kg_p( 'Teile uns eindeutig mit, dass du den Vertrag widerrufst. Du kannst dafür einen Brief oder eine E-Mail an den folgenden Kontakt senden. Eine besondere Formulierung, eine Begründung oder eine vorherige Zustimmung von uns ist nicht erforderlich.' );
    $html .= kg_p( $contact );
    $html .= kg_p( 'Du kannst auch das unten stehende Musterformular verwenden. Seine Verwendung ist freiwillig. Für die Einhaltung der Widerrufsfrist genügt es, wenn du deine Erklärung vor Ablauf der Frist absendest.' );
    $html .= kg_h( 'Online widerrufen' );
    $html .= kg_p( 'Die Funktion <a href="' . esc_url( home_url( '/widerruf/#elektronischer-widerruf' ) ) . '">Vertrag widerrufen</a> steht ohne Kundenkonto zur Verfügung. Trage deine Angaben ein und sende sie mit „Widerruf bestätigen“ ab. Du kannst im Freitext auch einzelne Artikel und Mengen nennen, wenn dein Widerruf nur einen Teil der Bestellung betrifft.' );
    $html .= kg_p( 'Nach dem Eingang schicken wir dir unverzüglich eine E-Mail mit deiner Erklärung sowie Eingangsdatum und Uhrzeit. Die Bestätigung dokumentiert den Eingang; sie ist keine Bestätigung einer bereits ausgeführten Erstattung. Eine fehlende automatische Bestellzuordnung verhindert die Übermittlung nicht.' );
    $html .= kg_h( 'Erstattung' );
    $html .= kg_p( 'Bei einem vollständigen Widerruf erstatten wir deine Zahlungen einschließlich der Kosten unserer günstigsten angebotenen Standardlieferung. Mehrkosten für eine von dir gewählte teurere Lieferart gehören nicht dazu. Die Erstattung erfolgt ohne unnötige Verzögerung, spätestens 14 Tage nach Eingang deiner Erklärung.' );
    $html .= kg_p( 'Wir verwenden das Zahlungsmittel deiner ursprünglichen Zahlung. Ein anderes Zahlungsmittel kommt nur nach ausdrücklicher Vereinbarung und ohne zusätzliche Kosten für dich infrage. Für die Rückzahlung selbst berechnen wir keine Gebühren.' );
    $html .= kg_p( 'Sofern wir nicht selbst die Abholung anbieten, dürfen wir mit der Rückzahlung warten, bis die Ware bei uns eingetroffen ist oder du ihre Rücksendung nachgewiesen hast. Entscheidend ist das frühere dieser beiden Ereignisse.' );
    $html .= kg_h( 'Rücksendung und Wertverlust' );
    $html .= kg_p( 'Sende oder übergib die Ware ohne unnötige Verzögerung, spätestens innerhalb von 14 Tagen nach deiner Widerrufserklärung. Rechtzeitiges Absenden innerhalb dieser Frist genügt.' );
    $html .= kg_p( 'Rücksendeadresse: Alois Vollmaier, Kohlberg 29, 8455 Oberhaag, Österreich.' );
    $html .= kg_p( 'Du trägst die unmittelbaren Kosten der Rücksendung der Waren.' );
    $html .= kg_p( 'Für einen Wertverlust musst du nur aufkommen, wenn du mit der Ware mehr getan hast, als zur Prüfung ihrer Beschaffenheit, Eigenschaften und Funktionsweise nötig war. Gesetzliche Gewährleistungsrechte bleiben davon unberührt.' );
    $html .= kg_h( 'Hinweis zu Honig und Grußkarte' );
    $html .= kg_p( 'Wir schließen das Widerrufsrecht hier nicht pauschal für Lebensmittel oder Geschenkbestellungen aus. Ob eine gesetzliche Ausnahme für ein konkretes Produkt greift, muss anhand des tatsächlichen Produkts und seiner Verpackung geprüft werden. Ein Grußtext führt in diesem Entwurf nicht zum Ausschluss für die gesamte Geschenkbox.' );
    $html .= '<!-- wp:heading {"level":2,"anchor":"elektronischer-widerruf"} --><h2 class="wp-block-heading" id="elektronischer-widerruf">Elektronische Erklärung</h2><!-- /wp:heading -->';
    $html .= '<!-- wp:shortcode -->[kastaniengold_withdrawal]<!-- /wp:shortcode -->';
    $html .= '<!-- wp:group {"className":"kg-withdrawal-model","layout":{"type":"default"}} --><div class="wp-block-group kg-withdrawal-model">';
    $html .= kg_h( 'Muster-Widerrufsformular' );
    // Official statutory form wording; only the required operator fields filled.
    $html .= kg_p( '(Wenn Sie den Vertrag widerrufen wollen, dann füllen Sie bitte dieses Formular aus und senden Sie es zurück)' );
    $html .= kg_p( '– An Alois Vollmaier, Kohlberg 29, 8455 Oberhaag, Österreich, E-Mail: alois.vollm@gmail.com:' );
    $html .= kg_p( '– Hiermit widerrufe(n) ich/wir (*) den von mir/uns (*) abgeschlossenen Vertrag über den Kauf der folgenden Waren (*)/die Erbringung der folgenden Dienstleistung (*)' );
    $html .= kg_p( '________________________________________________' );
    foreach ( array( 'Bestellt am (*)/erhalten am (*)', 'Name des/der Verbraucher(s)', 'Anschrift des/der Verbraucher(s)', 'Unterschrift des/der Verbraucher(s) (nur bei Mitteilung auf Papier)', 'Datum' ) as $label ) {
        $html .= kg_p( '– ' . $label ) . kg_p( '________________________________________________' );
    }
    $html .= kg_p( '(*) Unzutreffendes streichen.' );
    $html .= '</div><!-- /wp:group -->';
    $html .= kg_p( 'Du kannst dieses Formular mit der Druckfunktion deines Browsers ausdrucken oder den Text in deine E-Mail übernehmen. Für einen elektronischen Widerruf ist keine handschriftliche Unterschrift erforderlich.' );
    return $html;
}
