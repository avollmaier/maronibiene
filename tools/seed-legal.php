<?php
/** Local legal-page drafts based on supplied operator facts; professional review remains required. */
if ( ! defined( 'KASTANIENGOLD_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'http://localhost:8080' !== get_option( 'home' ) ) ) { WP_CLI::error( 'Unexpected target.' ); }

require_once __DIR__ . '/legal-layout.php';
require_once __DIR__ . '/live-release-copy.php';
function kg_legal_blocks( string $html, bool $imprint = false ): string { $classes = 'kg-wrap kg-legal kg-section' . ( $imprint ? ' kg-imprint' : '' ); return '<!-- wp:group {"className":"' . $classes . '","layout":{"type":"default"}} --><div class="wp-block-group ' . $classes . '">' . ( $imprint ? kg_imprint_sections( $html ) : $html ) . '</div><!-- /wp:group -->'; }
function kg_h( string $text, int $level = 2 ): string { return '<!-- wp:heading {"level":' . $level . '} --><h' . $level . ' class="wp-block-heading">' . esc_html( $text ) . '</h' . $level . '><!-- /wp:heading -->'; }
function kg_p( string $html ): string { return '<!-- wp:paragraph --><p>' . wp_kses_post( $html ) . '</p><!-- /wp:paragraph -->'; }

$pages = array(
    'impressum' => array( 'Impressum', kg_h( 'Impressum', 1 ) . kg_h( 'Diensteanbieter' ) . kg_p( 'Alois Vollmaier<br>Kohlberg 29<br>8455 Oberhaag<br>Österreich' ) . kg_p( 'Telefon: <a href="tel:+436641636688">+43 664 163 66 88</a><br>Tätigkeit: Landwirtschaft' ) . kg_h( 'Kontakt' ) . kg_p( '<strong>Die verpflichtende öffentliche E-Mail-Adresse muss vor Veröffentlichung ergänzt werden.</strong>' ) . kg_h( 'Inhalt und Gestaltung' ) . kg_p( 'Verantwortlich für den Inhalt: Alois Vollmaier, Anschrift wie oben. Fotos, Texte und Produktdarstellungen dürfen ohne Zustimmung nicht weiterverwendet werden.' ) . kg_h( 'Streitbeilegung' ) . kg_p( 'Die frühere EU-Plattform zur Online-Streitbeilegung wurde am 20. Juli 2025 eingestellt. Eine Teilnahme an einem alternativen Streitbeilegungsverfahren wird vor Veröffentlichung anhand der konkreten betrieblichen Verpflichtungen ergänzt.' ) ),
    'datenschutz' => array( 'Datenschutz', kg_h( 'Datenschutzerklärung', 1 ) . kg_p( 'Diese Fassung beschreibt die im Shop technisch vorgesehenen Verarbeitungen. Kontaktdaten, Anbietervereinbarungen und Aufbewahrungsfristen sind vor Veröffentlichung abschließend zu prüfen.' ) . kg_h( 'Verantwortlicher' ) . kg_p( 'Alois Vollmaier, Kohlberg 29, 8455 Oberhaag, Österreich. Telefon: +43 664 163 66 88. Die Datenschutz-E-Mail-Adresse ist noch zu ergänzen.' ) . kg_h( 'Bestellungen und Kundenkonto' ) . kg_p( 'Wir verarbeiten Kontakt-, Liefer-, Rechnungs-, Bestell- und Zahlungsstatusdaten, um Bestellungen anzunehmen, zu liefern, abzurechnen und gesetzliche Pflichten zu erfüllen. Gastbestellungen sind möglich. Geschenktexte werden ausschließlich für die Bestellung und Kartenabwicklung verwendet.' ) . kg_h( 'Zahlungen' ) . kg_p( 'Für Kartenzahlungen und Klarna ist WooPayments vorgesehen; PayPal wird über WooCommerce PayPal Payments angeboten. Dabei werden erforderliche Bestell-, Kontakt-, Geräte- und Zahlungsdaten an die jeweiligen Zahlungsdienstleister übermittelt. Kartendaten werden nicht auf unserem Server verarbeitet.' ) . kg_h( 'Sammeltag-Anmeldung' ) . kg_p( 'Name, E-Mail-Adresse, optionale Telefonnummer, Termin und Personenzahl werden zur Organisation des gewählten Sammeltags verarbeitet. Die Daten werden nach Abschluss und Klärung offener Vorgänge gelöscht, sofern keine gesetzliche Pflicht entgegensteht.' ) . kg_h( 'Hosting und Protokolle' ) . kg_p( 'Als Hostingplattform ist Railway vorgesehen. Serverprotokolle können IP-Adresse, Zeitpunkt, angeforderte Adresse, Browserangaben und Fehlerstatus enthalten. Aufbewahrung, Region und Auftragsverarbeitung werden mit dem produktiven Railway-Konto festgelegt.' ) . kg_h( 'Cookies' ) . kg_p( 'WordPress und WooCommerce setzen technisch erforderliche Cookies für Warenkorb, Sitzung, Checkout, Anmeldung und Sicherheit. Nicht erforderliches Tracking wird nicht ohne vorherige Einwilligung aktiviert.' ) . kg_h( 'Deine Rechte' ) . kg_p( 'Du kannst – abhängig von den gesetzlichen Voraussetzungen – Auskunft, Berichtigung, Löschung, Einschränkung, Datenübertragbarkeit oder Widerspruch verlangen und eine Einwilligung widerrufen. Außerdem besteht ein Beschwerderecht bei der Österreichischen Datenschutzbehörde.' ) ),
    'versand-zahlung' => array( 'Versand und Zahlung', kg_h( 'Versand und Zahlung', 1 ) . kg_h( 'Liefergebiet' ) . kg_p( 'Wir liefern in die von der Post-Paketmarke unterstützten EU-Länder. Ausgeschlossen sind Überseegebiete und Gebiete außerhalb des EU-Zoll- oder Steuergebiets. Die Lieferadresse wählst du im Warenkorb bzw. Checkout; der Versand-Rechner zeigt die für das Zielland geltenden Kosten vor dem verbindlichen Abschluss.' ) . kg_h( 'Versandkosten' ) . kg_p( 'Wir versenden mit der Österreichischen Post. Die Versandkosten richten sich nach Lieferland, Menge und benötigten Paketstufen. Bei größeren Bestellungen werden mehrere Pakete berechnet. Die aktuellen Versandkosten siehst du im Warenkorb und Checkout vor dem verbindlichen Abschluss.' ) . kg_h( 'Lieferzeit' ) . kg_p( '<strong>Die belastbare Bearbeitungs- und Lieferzeit wird vor Verkaufsfreigabe ergänzt.</strong> Bei einer Änderung oder Nichtverfügbarkeit informieren wir dich über die bei der Bestellung angegebene E-Mail-Adresse.' ) . kg_h( 'Zahlungsarten' ) . kg_p( 'Vorgesehen sind Visa, Mastercard und Klarna über WooPayments sowie PayPal über WooCommerce PayPal Payments. Welche Zahlungsart verfügbar ist, kann von Rechnungsland, Warenkorbwert und Freigabe durch den Zahlungsanbieter abhängen.' ) . kg_h( 'Geschenkbox' ) . kg_p( 'Eine Bestellung hat eine Lieferadresse und höchstens eine Grußkarte. Für verschiedene Empfänger sind getrennte Bestellungen erforderlich. Die Bestellbestätigung und Rechnung gehen an den Käufer; der konkrete Beileger- und Rechnungsprozess wird vor Veröffentlichung betrieblich abgenommen.' ) ),
    'widerruf' => array( 'Widerruf und Rücktritt', kg_h( 'Widerruf und Rücktritt', 1 ) . kg_p( '<strong>Rechtstext-Entwurf zur fachlichen Prüfung:</strong> Verbraucher können einen Fernabsatzvertrag grundsätzlich binnen 14 Tagen ohne Angabe von Gründen widerrufen. Fristbeginn, Rücksendekosten, Ausnahmen und Erstattungsweg müssen vor Veröffentlichung anhand des tatsächlichen Sortiments und Ablaufs bestätigt werden.' ) . kg_h( 'Elektronische Erklärung' ) . kg_p( 'Mit dem folgenden Formular kannst du eine eindeutige Rücktrittserklärung übermitteln. Nach dem Absenden erhältst du eine Kopie mit Eingangs-ID an die angegebene E-Mail-Adresse. Alternativ kann die Erklärung über die noch zu ergänzende öffentliche Kontakt-E-Mail oder postalisch an Alois Vollmaier, Kohlberg 29, 8455 Oberhaag gesendet werden.' ) . '<!-- wp:shortcode --><div class="wp-block-shortcode">[kastaniengold_withdrawal]</div><!-- /wp:shortcode -->' . kg_h( 'Musterformulierung' ) . kg_p( 'Hiermit widerrufe ich den von mir abgeschlossenen Vertrag über den Kauf der bestellten Waren. Bitte gib Bestellnummer, Namen und die E-Mail-Adresse der Bestellung an.' ) ),
);
$ids = get_option( 'kastaniengold_legal_pages', array() );
$previous_content = array( 'widerruf' => $pages['widerruf'][1], 'datenschutz' => $pages['datenschutz'][1] );
require_once __DIR__ . '/legal-withdrawal-content.php';
$pages['widerruf'][1] = kg_withdrawal_policy_content();
$pages['datenschutz'][1] .= kg_h( 'Auskunft und Löschanfragen' ) . kg_p( 'Für eine Auskunft, Berichtigung oder Löschanfrage schreib bitte an <a href="mailto:alois.vollm@gmail.com">alois.vollm@gmail.com</a>. Ein Kundenkonto ist dafür nicht erforderlich. Wir prüfen deine Berechtigung, damit personenbezogene Angaben nicht an unberechtigte Personen gelangen.' ) . kg_p( 'WordPress unterstützt die Auskunft über deine Sammeltag-Anmeldungen und elektronischen Rücktrittserklärungen anhand deiner E-Mail-Adresse. Auch gespeicherte Bestell- und Geschenkangaben werden über WooCommerce berücksichtigt. Dazu gehören gegebenenfalls der Grußkartentext und der Kartenabsender.' ) . kg_p( 'Vor einer Löschung prüfen wir offene Vorgänge und gesetzliche Aufbewahrungspflichten. Wenn wir bestimmte Daten noch aufbewahren müssen, erläutern wir dir den Grund. Eine technische Löschfreigabe im Backend ersetzt diese Prüfung nicht. Es gibt derzeit keine automatische Löschung allein durch das Ende eines Sammeltags.' );
$contact_link = '<a href="mailto:alois.vollm@gmail.com">alois.vollm@gmail.com</a>';
$contact_replacements = array(
    '<strong>Die verpflichtende öffentliche E-Mail-Adresse muss vor Veröffentlichung ergänzt werden.</strong>' => 'E-Mail: ' . $contact_link,
    'Die Datenschutz-E-Mail-Adresse ist noch zu ergänzen.' => 'E-Mail: ' . $contact_link . '.',
    'über die noch zu ergänzende öffentliche Kontakt-E-Mail' => 'per E-Mail an ' . $contact_link,
);
foreach ( $pages as $slug => $data ) {
    $data[1] = str_replace( array_keys( $contact_replacements ), array_values( $contact_replacements ), $data[1] );
    $release_copy = kg_live_release_copy();
    $data[1] = str_replace( array_keys( $release_copy ), array_values( $release_copy ), $data[1] );
    $page = get_page_by_path( $slug, OBJECT, 'page' );
    if ( ! $page ) { $id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $data[0], 'post_content' => kg_legal_blocks( $data[1], 'impressum' === $slug ) ), true ); if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); } $ids[ $slug ] = $id; }
    else {
        // Replace only our exact previous placeholders; preserve other edits.
        $content = str_replace( array_keys( $contact_replacements ), array_values( $contact_replacements ), $page->post_content );
        if ( isset( $previous_content[ $slug ] ) ) {
            $previous = kg_legal_blocks( str_replace( array_keys( $contact_replacements ), array_values( $contact_replacements ), $previous_content[ $slug ] ) );
            $managed_hash = get_post_meta( $page->ID, 'kg_legal_managed_hash', true );
            if ( $content === $previous || ( $managed_hash && hash_equals( $managed_hash, hash( 'sha256', $page->post_content ) ) ) ) {
                $content = kg_legal_blocks( $data[1] );
            } elseif ( $content !== kg_legal_blocks( $data[1] ) ) {
                WP_CLI::warning( $slug . ' page edited in backend; preserve content and review new draft manually.' );
            }
        }
        if ( $content !== $page->post_content ) {
            $updated = wp_update_post( array( 'ID' => $page->ID, 'post_content' => $content ), true );
            if ( is_wp_error( $updated ) ) { WP_CLI::error( $updated->get_error_message() ); }
        }
    }
    if ( isset( $previous_content[ $slug ] ) ) {
        $current = get_page_by_path( $slug, OBJECT, 'page' );
        if ( $current && $current->post_content === kg_legal_blocks( $data[1] ) ) { update_post_meta( $current->ID, 'kg_legal_managed_hash', hash( 'sha256', $current->post_content ) ); }
    }
}
update_option( 'kastaniengold_legal_pages', $ids );
WP_CLI::success( 'Legal drafts seeded; confirmed public email replaces only prior exact placeholders.' );
