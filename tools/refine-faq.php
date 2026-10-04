<?php
/** Known FAQ revision only; preserve backend edits, revisions and translations. */
if ( ! defined( 'KASTANIENGOLD_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) ) { WP_CLI::error( 'Unexpected FAQ target.' ); }
require_once __DIR__ . '/site-content.php';
$pages = get_option( 'kastaniengold_seed_pages', array() );
$page = isset( $pages['honig'] ) ? get_post( $pages['honig'] ) : null;
if ( ! $page ) { WP_CLI::error( 'Homepage missing.' ); }
$urls = array( 'geschichte' => get_permalink( $pages['geschichte'] ), 'geschenkbox' => get_permalink( wc_get_product_id_by_sku( 'KG-V5-geschenkbox' ) ) );
$content = $page->post_content;
foreach ( \Kastaniengold\Setup\home_faq_copy( $urls ) as $question => $answer ) {
    $replacement = '';
    foreach ( $answer['paragraphs'] as $paragraph ) { $replacement .= \Kastaniengold\Setup\p( $paragraph ); }
    $previous = \Kastaniengold\Setup\p( $answer['previous'] );
    if ( ! str_contains( $content, $previous ) && ! str_contains( $content, $replacement ) ) { WP_CLI::warning( 'Backend answer preserved; review manually: ' . $question ); }
    $content = str_replace( $previous, $replacement, $content );
}
if ( $content !== $page->post_content ) {
    add_post_meta( $page->ID, '_kg_home_before_faq_revision', wp_slash( $page->post_content ), true );
    $result = wp_update_post( array( 'ID' => $page->ID, 'post_content' => wp_slash( $content ) ), true );
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
}
WP_CLI::success( 'Known FAQ answers refined; custom content retained.' );
