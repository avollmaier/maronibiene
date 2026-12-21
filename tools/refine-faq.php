<?php
/** Known FAQ revision only; preserve backend edits, revisions and translations. */
if ( ! defined( 'MARONIBIENE_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'maronibiene_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) ) { WP_CLI::error( 'Unexpected FAQ target.' ); }
require_once __DIR__ . '/site-content.php';
$pages = get_option( 'maronibiene_seed_pages', array() );
$page = isset( $pages['honig'] ) ? get_post( $pages['honig'] ) : null;
if ( ! $page ) { WP_CLI::error( 'Homepage missing.' ); }
$urls = array( 'geschichte' => get_permalink( $pages['geschichte'] ), 'geschenkbox' => get_permalink( wc_get_product_id_by_sku( 'MB-geschenkbox' ) ) );
$content = $page->post_content;
foreach ( \Maronibiene\Setup\home_faq_copy( $urls ) as $question => $answer ) {
    $replacement = '';
    foreach ( $answer['paragraphs'] as $paragraph ) { $replacement .= \Maronibiene\Setup\p( $paragraph ); }
    $previous = \Maronibiene\Setup\p( $answer['previous'] );
    if ( ! str_contains( $content, $previous ) && ! str_contains( $content, $replacement ) ) { WP_CLI::warning( 'Backend answer preserved; review manually: ' . $question ); }
    $content = str_replace( $previous, $replacement, $content );
}
if ( $content !== $page->post_content ) {
    add_post_meta( $page->ID, '_kg_home_before_faq_revision', wp_slash( $page->post_content ), true );
    $result = wp_update_post( array( 'ID' => $page->ID, 'post_content' => wp_slash( $content ) ), true );
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
}
WP_CLI::success( 'Known FAQ answers refined; custom content retained.' );
