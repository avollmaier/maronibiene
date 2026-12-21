<?php
/** Native editable SEO fields, exact known revisions only. No indexing/publication. */
if ( ! defined( 'MARONIBIENE_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'maronibiene_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) ) { WP_CLI::error( 'Unexpected SEO target.' ); }
$copy = array(
    'geschichte' => array( 'Unsere Imkerei und die Edelkastanien', 'Seit 2026 betreuen wir gemeinsam Bienen in der Südsteiermark. Wie wir unsere Völker wesensgemäß halten und wo die Edelkastanien dazugehören.' ),
    'impressum' => array( 'Impressum', 'Betreiber und Kontakt von „Die Maronibiene“ in der Südsteiermark: Anschrift, Telefon und E-Mail-Adresse.' ),
    'datenschutz' => array( 'Datenschutz', 'Informationen zur Verarbeitung von Bestell-, Kontakt- und Anmeldedaten sowie zu Zahlungen und Hosting bei „Die Maronibiene“.' ),
    'widerruf' => array( 'Widerruf und Rücktritt', 'Informationen zum Widerruf beim Onlinekauf, zur Rücksendung und zur elektronischen Widerrufserklärung.' ),
    'versand-zahlung' => array( 'Versand und Zahlung', 'Lieferung in unterstützte EU-Länder. Versandkosten, Post-Laufzeiten, Zahlungsarten und Geschenkversand bei „Die Maronibiene“.' ),
    'cart' => array( 'Dein Warenkorb', 'Artikel und Mengen prüfen, Geschenkangaben bearbeiten und Versandkosten vor dem Bestellen ansehen.' ),
    'checkout' => array( 'Adresse, Zahlung und Prüfung', 'Lieferadresse, Rechnungsdaten und Geschenkangaben kontrollieren. Den Gesamtpreis vor dem verbindlichen Bestellabschluss prüfen.' ),
);
$previous = array(
    '_genesis_title' => 'Unsere Imkerei in der Südsteiermark',
    '_genesis_description' => 'Wir halten Bienen in den Bezirken Leibnitz und Deutschlandsberg. Warum uns das Bienenvolk als Ganzes interessiert und wie wir 2026 angefangen haben.',
);
foreach ( $copy as $slug => $data ) {
    $page = get_page_by_path( $slug, OBJECT, 'page' );
    if ( ! $page ) { WP_CLI::error( 'SEO page missing: ' . $slug ); }
    foreach ( array( '_genesis_title' => $data[0], '_genesis_description' => $data[1] ) as $key => $value ) {
        $current = get_post_meta( $page->ID, $key, true );
        if ( '' !== $current && ! ( 'geschichte' === $slug && $previous[ $key ] === $current ) ) { continue; }
        add_post_meta( $page->ID, '_kg_seo_before_language_revision_' . $key, $current, true );
        update_post_meta( $page->ID, $key, $value );
    }
}
$settings = get_option( 'autodescription-site-settings', array() );
if ( empty( $settings['homepage_title_tagline'] ) ) {
    $settings['homepage_title_tagline'] = 'Die Maronibiene';
    update_option( 'autodescription-site-settings', $settings );
}
if ( function_exists( 'tsf' ) ) { tsf()->sitemap()->cache()->clear_sitemap_caches(); }
WP_CLI::success( 'Editable SEO copy refined; language-neutral homepage branding and custom fields preserved.' );
