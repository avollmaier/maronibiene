<?php
/** Configure the official cache engine only after WordPress is installed. */
if ( 'cli' !== PHP_SAPI ) { exit( 1 ); }
$content = '/var/www/html/wp-content';
$plugin = $content . '/plugins/wp-super-cache';
$advanced = $content . '/advanced-cache.php';
if ( is_file( $advanced ) && ! str_contains( file_get_contents( $advanced ), 'WP SUPER CACHE' ) ) {
    fwrite( STDERR, "Die Maronibiene cache: another cache drop-in exists; preserved. Set KG_PAGE_CACHE=0 to keep that engine.\n" );
    exit( 1 );
}
// Use the upstream drop-in and configuration sample, without editing vendors.
if ( ! copy( $plugin . '/advanced-cache.php', $advanced ) ) { exit( 1 ); }
$config = file_get_contents( $plugin . '/wp-cache-config-sample.php' );
$config = preg_replace( '/\?>\s*$/', '', $config );
$config .= "\n" . <<<'CONFIG'
$cache_enabled = true;
$super_cache_enabled = true;
$cache_max_time = 300;
$cache_compression = 0;
$wp_cache_not_logged_in = 1;
$wp_cache_anon_only = 1;
$wp_cache_no_cache_for_get = 1;
$wp_cache_clear_on_post_edit = 1;
$wp_cache_refresh_single_only = 0;
$wp_cache_mfunc_enabled = 0;
$wp_cache_mod_rewrite = 0;
$cache_rebuild_files = 0;
$wpsc_served_header = true;
// Positive allowlist: only the homepage/story and their English equivalents.
// Every other URL bypasses the cache, including future renamed checkout pages.
$cache_rejected_uri = array('^(?!/(?:en/?)?$|/(?:en/)?geschichte/?$)');
$wpsc_rejected_cookies = array('woocommerce_', 'wp_woocommerce_session_', 'wordpress_', 'wp-postpass_');
CONFIG;
if ( false === file_put_contents( $content . '/wp-cache-config.php', $config ) ) { exit( 1 ); }
if ( ! is_dir( $content . '/cache' ) && ! mkdir( $content . '/cache', 0755 ) ) { exit( 1 ); }
foreach ( array( $advanced, $content . '/wp-cache-config.php', $content . '/cache' ) as $path ) { chown( $path, 'www-data' ); chgrp( $path, 'www-data' ); }
$process = proc_open(
    array( '/usr/sbin/runuser', '-u', 'www-data', '--', PHP_BINARY, '/usr/local/bin/wp', '--path=/var/www/html', '--exec=define("WP_HTTP_BLOCK_EXTERNAL", true);', 'plugin', 'activate', 'wp-super-cache' ),
    array( 0 => array( 'file', '/dev/null', 'r' ), 1 => STDOUT, 2 => STDERR ), $pipes
);
if ( ! is_resource( $process ) || 0 !== proc_close( $process ) ) { exit( 1 ); }
echo "Die Maronibiene cache: anonymous information pages enabled; cookies, query strings, cart, checkout, orders, REST and forms bypass the cache.\n";
