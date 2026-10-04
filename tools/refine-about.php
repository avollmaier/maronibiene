<?php
/** Shared about intro; remove the two explicitly rejected lower sections. */
if ( ! defined( 'KASTANIENGOLD_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) ) { WP_CLI::error( 'Unexpected about-page target.' ); }
require_once __DIR__ . '/site-content.php';
$pages = get_option( 'kastaniengold_seed_pages', array() );
$page = isset( $pages['geschichte'] ) ? get_post( $pages['geschichte'] ) : null;
if ( ! $page ) { WP_CLI::error( 'About page missing.' ); }
$content = strtr( $page->post_content, array(
    'UNSERE GESCHICHTE' => 'ÜBER KASTANIENGOLD',
    'Warum wir<br>Bienen halten.' => 'Bienen, Honig<br>und Edelkastanien.',
    'Seit 2026 halten wir gemeinsam Bienen in den Bezirken Leibnitz und Deutschlandsberg. Was uns schon lange beschäftigt: wie ein Bienenvolk zusammenlebt und was es braucht.' => 'Seit 2026 halten wir gemeinsam Bienen in den Bezirken Leibnitz und Deutschlandsberg. In Altenbach gehört eine Edelkastanienfläche zu unserer Landwirtschaft. Um beides kümmern wir uns gemeinsam.',
) );
$removed = 0;
$blocks = array_filter( parse_blocks( $content ), static function ( $block ) use ( &$removed ) {
    $html = serialize_block( $block );
    $classes = explode( ' ', $block['attrs']['className'] ?? '' );
    $chestnuts = in_array( 'kg-about-chestnuts', $classes, true ) && 'unsere-kastanien' === ( $block['attrs']['anchor'] ?? '' );
    $places = in_array( 'kg-band', $classes, true ) && str_contains( $html, 'UNSERE BIENENSTÄNDE' ) && str_contains( $html, 'Hörmsdorf' );
    if ( $chestnuts || $places ) { ++$removed; return false; }
    return true;
} );
$content = serialize_blocks( array_values( $blocks ) );
if ( $content !== $page->post_content ) {
    if ( ! metadata_exists( 'post', $page->ID, '_kg_about_before_removed_sections' ) ) { add_post_meta( $page->ID, '_kg_about_before_removed_sections', wp_slash( $page->post_content ), true ); }
    $result = wp_update_post( array( 'ID' => $page->ID, 'post_content' => wp_slash( $content ) ), true );
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
}
WP_CLI::success( $removed . ' rejected lower about sections removed; main story preserved.' );
