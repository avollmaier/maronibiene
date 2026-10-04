<?php
/** Mechanical compilation of our own PHP and JavaScript translation catalogues. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) { WP_CLI::error( 'Unexpected translation compilation target.' ); }
require_once ABSPATH . WPINC . '/pomo/po.php';
require_once ABSPATH . WPINC . '/pomo/mo.php';
$map = json_decode( file_get_contents( __DIR__ . '/english-translations.json' ), true, 512, JSON_THROW_ON_ERROR );
$catalogues = array(
    'kastaniengold' => array( get_theme_root() . '/kastaniengold/languages', array( 'kastaniengold-site' ) ),
    'kastaniengold-core' => array( WP_PLUGIN_DIR . '/kastaniengold-core/languages', array( 'kastaniengold-gift-options', 'kastaniengold-checkout-card' ) ),
);
foreach ( $catalogues as $domain => $config ) {
    $pot = new PO();
    if ( ! $pot->import_from_file( $config[0] . '/' . $domain . '.pot' ) ) { WP_CLI::error( 'POT missing: ' . $domain ); }
    $po = new PO();
    $po->set_headers( array( 'Language' => 'en_US', 'Content-Type' => 'text/plain; charset=UTF-8', 'Plural-Forms' => 'nplurals=2; plural=(n != 1);', 'X-Domain' => $domain ) );
    foreach ( $pot->entries as $entry ) {
        if ( ! isset( $map[ $entry->singular ] ) ) { continue; }
        $entry->translations = array( $map[ $entry->singular ] );
        if ( $entry->is_plural ) {
            $entry->translations[] = $map[ $entry->plural ] ?? $map[ $entry->singular ];
            if ( '%d Artikel' === $entry->singular ) { $entry->translations = array( '%d item', '%d items' ); }
        }
        $po->add_entry( $entry );
    }
    if ( ! $po->export_to_file( $config[0] . '/en_US.po' ) ) { WP_CLI::error( 'PO compilation failed.' ); }
    $mo = new MO();
    $mo->set_headers( $po->headers );
    $mo->entries = $po->entries;
    $mo_name = 'kastaniengold-core' === $domain ? $domain . '-en_US' : 'en_US';
    if ( ! $mo->export_to_file( $config[0] . '/' . $mo_name . '.mo' ) ) { WP_CLI::error( 'MO compilation failed.' ); }
    $messages = array( '' => array( 'domain' => $domain, 'lang' => 'en_US', 'plural-forms' => 'nplurals=2; plural=(n != 1);' ) );
    foreach ( $po->entries as $entry ) { $messages[ $entry->singular ] = $entry->translations; }
    foreach ( $config[1] as $handle ) {
        $json = wp_json_encode( array( 'domain' => $domain, 'locale_data' => array( 'messages' => $messages ) ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
        if ( false === file_put_contents( $config[0] . '/' . $domain . '-en_US-' . $handle . '.json', $json . "\n" ) ) { WP_CLI::error( 'JavaScript catalogue compilation failed.' ); }
    }
    WP_CLI::success( $domain . ': ' . count( $po->entries ) . ' English gettext entries compiled.' );
}
