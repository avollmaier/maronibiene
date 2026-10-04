<?php
/** Reversible local layout migration; all current backend wording is preserved. */
if ( ! defined( 'KASTANIENGOLD_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) ) { WP_CLI::error( 'Unexpected imprint target.' ); }
require_once __DIR__ . '/legal-layout.php';
$page = get_page_by_path( 'impressum', OBJECT, 'page' );
if ( ! $page ) { WP_CLI::error( 'Imprint page missing.' ); }
if ( str_contains( $page->post_content, 'kg-imprint-grid' ) ) { WP_CLI::success( 'Imprint layout already applied.' ); return; }
$blocks = parse_blocks( $page->post_content );
foreach ( $blocks as &$block ) {
    if ( 'core/group' !== $block['blockName'] || ! str_contains( $block['attrs']['className'] ?? '', 'kg-legal' ) ) { continue; }
    $block['attrs']['className'] .= ' kg-imprint';
    $block['innerHTML'] = str_replace( 'kg-legal kg-section', 'kg-legal kg-section kg-imprint', $block['innerHTML'] );
    $block['innerContent'] = array_map( static fn( $part ) => is_string( $part ) ? str_replace( 'kg-legal kg-section', 'kg-legal kg-section kg-imprint', $part ) : $part, $block['innerContent'] );
    $inner = kg_imprint_sections( serialize_blocks( $block['innerBlocks'] ) );
    $block['innerBlocks'] = parse_blocks( $inner );
    // A group owns exactly one wrapper around its new, editable inner blocks.
    $block['innerContent'] = array( '<div class="wp-block-group ' . esc_attr( $block['attrs']['className'] ) . '">', ...array_fill( 0, count( $block['innerBlocks'] ), null ), '</div>' );
}
unset( $block );
$content = serialize_blocks( $blocks );
if ( ! str_contains( $content, 'kg-imprint-grid' ) ) { WP_CLI::error( 'Unrecognized imprint structure; no changes made.' ); }
add_post_meta( $page->ID, '_kg_imprint_before_layout', wp_slash( $page->post_content ), true );
$result = wp_update_post( array( 'ID' => $page->ID, 'post_content' => wp_slash( $content ) ), true );
if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
WP_CLI::success( 'Imprint grouped consistently; all existing legal wording retained.' );
