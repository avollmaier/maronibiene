<?php
/** Remove only the exact old managed collecting shortcut; retain custom navigation. */
if ( ! defined( 'KASTANIENGOLD_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) ) {
    WP_CLI::error( 'Unexpected navigation update target.' );
}
$nav = get_post( (int) get_theme_mod( 'kastaniengold_navigation' ) );
$nav_pages = get_option( 'kastaniengold_seed_pages', array() );
if ( ! $nav || 'wp_navigation' !== $nav->post_type || empty( $nav_pages['kastanien'] ) ) { WP_CLI::error( 'Managed navigation missing.' ); }
$nav_blocks = parse_blocks( $nav->post_content );
$nav_updated = array();
$nav_changed = false;
foreach ( $nav_blocks as $nav_block ) {
    $attrs = $nav_block['attrs'];
    if ( 'core/navigation-link' === $nav_block['blockName'] && 'kg-nav-collect' === ( $attrs['className'] ?? '' ) && 'Selber sammeln' === ( $attrs['label'] ?? '' ) && get_permalink( $nav_pages['kastanien'] ) . '#selber-sammeln' === ( $attrs['url'] ?? '' ) ) {
        $nav_changed = true;
        continue;
    }
    $nav_updated[] = $nav_block;
}
if ( ! $nav_changed ) { WP_CLI::success( 'Shared navigation already current; custom links preserved.' ); return; }
if ( ! metadata_exists( 'post', $nav->ID, '_kg_navigation_before_shared' ) ) { add_post_meta( $nav->ID, '_kg_navigation_before_shared', wp_slash( $nav->post_content ), true ); }
$nav_result = wp_update_post( array( 'ID' => $nav->ID, 'post_content' => wp_slash( serialize_blocks( $nav_updated ) ) ), true );
if ( is_wp_error( $nav_result ) ) { WP_CLI::error( $nav_result->get_error_message() ); }
WP_CLI::success( 'Shared main navigation saved. Collecting remains a local chestnut-page action.' );
