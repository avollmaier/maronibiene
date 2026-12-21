<?php
/** Apply the explicit release switch after the site's normal plugins have loaded. */
if ( 'cli' !== PHP_SAPI || ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit( 1 ); }
global $wpdb;
$marker = $wpdb->prefix . 'maronibiene_deploy_bootstrap';
if ( ! in_array( $wpdb->get_var( "SELECT state FROM `$marker` WHERE id = 1" ), array( 'pending', 'complete' ), true ) ) {
    WP_CLI::error( 'Missing deployment marker. Search visibility preserved.' );
}

$request_indexing = '1' === getenv( 'KG_SEARCH_INDEX' );
$allowed = $request_indexing
    && 'production' === getenv( 'WP_ENVIRONMENT_TYPE' )
    && 'production' === wp_get_environment_type()
    && 'https://www.maroni-biene.at' === untrailingslashit( (string) getenv( 'KG_SITE_URL' ) )
    && 'https://www.maroni-biene.at' === untrailingslashit( get_option( 'home' ) )
    && 'https://www.maroni-biene.at' === untrailingslashit( get_option( 'siteurl' ) );

if ( $request_indexing && ! $allowed ) {
    WP_CLI::warning( 'Indexing requires production and the canonical HTTPS origin for KG_SITE_URL, home and siteurl.' );
}
$target = $allowed ? '1' : '0';
if ( $target !== (string) get_option( 'blog_public' ) ) {
    update_option( 'blog_public', $target );
    if ( $target !== (string) get_option( 'blog_public' ) ) { WP_CLI::error( 'Failed to update search visibility.' ); }
    if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
}
WP_CLI::log( 'Die Maronibiene search indexing is ' . ( $allowed ? 'enabled.' : 'disabled.' ) );
