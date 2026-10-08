<?php
/** Reviewed, reversible upgrade of known setup content in the owned shop. */
$local = 'local' === wp_get_environment_type() && 'kastaniengold_local' === DB_NAME && 'http://localhost:8080' === get_option( 'home' );
if ( ! $local && ! defined( 'KASTANIENGOLD_DEPLOY_INITIALIZING' ) && ! defined( 'KASTANIENGOLD_DEPLOY_UPGRADING' ) ) { WP_CLI::error( 'Unexpected live-fix target.' ); }
if ( get_option( 'kastaniengold_live_fixes_version' ) === '2026-10-08.2' ) { return; }
require_once __DIR__ . '/live-release-copy.php';
$replacements = kg_live_release_copy();
foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $page ) {
    $content = str_replace( array_keys( $replacements ), array_values( $replacements ), $page->post_content );
    if ( has_block( 'woocommerce/checkout', $page ) ) {
        $blocks = parse_blocks( $content );
        $terms = static function ( &$items ) use ( &$terms ) {
            foreach ( $items as &$block ) {
                if ( 'woocommerce/checkout-terms-block' === $block['blockName'] && empty( $block['attrs']['text'] ) ) {
                    $block['attrs']['text'] = kg_live_checkout_information();
                }
                if ( $block['innerBlocks'] ) { $terms( $block['innerBlocks'] ); }
            }
        };
        $terms( $blocks );
        $content = serialize_blocks( $blocks );
    }
    if ( $content !== $page->post_content ) {
        add_post_meta( $page->ID, '_kg_before_live_fixes_20261008', wp_slash( $page->post_content ), true );
        $result = wp_update_post( array( 'ID' => $page->ID, 'post_content' => wp_slash( $content ) ), true );
        if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
        $managed_hash = get_post_meta( $page->ID, 'kg_legal_managed_hash', true );
        if ( $managed_hash && hash_equals( $managed_hash, hash( 'sha256', $page->post_content ) ) ) { update_post_meta( $page->ID, 'kg_legal_managed_hash', hash( 'sha256', $content ) ); }
    }
}
$privacy = get_page_by_path( 'datenschutz', OBJECT, 'page' );
$existing_privacy = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );
if ( $privacy && 'publish' === $privacy->post_status && ( ! $existing_privacy || 'publish' !== $existing_privacy->post_status ) ) { update_option( 'wp_page_for_privacy_policy', $privacy->ID ); }
// Unpublish only the identifiable unedited installation example; preserve copies.
$sample = get_page_by_path( 'sample-page', OBJECT, 'page' );
$sample_text = $sample ? html_entity_decode( wp_strip_all_tags( $sample->post_content ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
$sample_text = strtr( $sample_text, array( '’' => "'", '‘' => "'", '“' => '"', '”' => '"', '…' => '...' ) );
if ( $sample && 'publish' === $sample->post_status && hash_equals( 'fe535939717fed5f665185be3836c326a88734fcad625ac299a953fdeceede83', hash( 'sha256', preg_replace( '/\s+/u', ' ', trim( $sample_text ) ) ) ) ) {
    add_post_meta( $sample->ID, '_kg_before_live_fixes_status', $sample->post_status, true );
    $result = wp_update_post( array( 'ID' => $sample->ID, 'post_status' => 'draft' ), true );
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
}
$seo = array(
    'versand-zahlung' => array( 'Lieferung nach Österreich und Deutschland. Versandkosten, Zahlungsarten und Hinweise zum Versand von Geschenkboxen bei Kastaniengold.', 'Lieferung in unterstützte EU-Länder. Versandkosten, Post-Laufzeiten, Zahlungsarten und Geschenkversand bei Kastaniengold.' ),
    'datenschutz' => array( 'Informationen zur Verarbeitung von Bestell-, Kontakt- und Anmeldedaten bei Kastaniengold. Diese Fassung ist vor Veröffentlichung fachlich zu prüfen.', 'Informationen zur Verarbeitung von Bestell-, Kontakt- und Anmeldedaten sowie zu Zahlungen und Hosting bei Kastaniengold.' ),
    'widerruf' => array( 'Informationen zum Rücktritt vom Onlinekauf und zur elektronischen Erklärung. Rechtstextentwurf zur Prüfung vor Veröffentlichung.', 'Informationen zum Widerruf beim Onlinekauf, zur Rücksendung und zur elektronischen Widerrufserklärung.' ),
);
foreach ( $seo as $slug => $copy ) {
    $page = get_page_by_path( $slug, OBJECT, 'page' );
    if ( $page && get_post_meta( $page->ID, '_genesis_description', true ) === $copy[0] ) {
        add_post_meta( $page->ID, '_kg_before_live_fixes_seo', $copy[0], true );
        update_post_meta( $page->ID, '_genesis_description', $copy[1] );
    }
}
if ( function_exists( 'tsf' ) ) { tsf()->sitemap()->cache()->clear_sitemap_caches(); }
if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
update_option( 'kastaniengold_live_fixes_version', '2026-10-08.2', false );
WP_CLI::success( 'Live copy, checkout information, privacy target and sample-page publication repaired; previous content saved.' );
