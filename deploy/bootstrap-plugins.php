<?php
/** Activate bundled plugins using native APIs without browser-only onboarding. */
if ( 'cli' !== PHP_SAPI || ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit( 1 ); }
global $wpdb;
$marker = $wpdb->prefix . 'maronibiene_deploy_bootstrap';
if ( 'pending' !== $wpdb->get_var( "SELECT state FROM `$marker` WHERE id = 1" ) ) { WP_CLI::error( 'Not an owned initial deployment.' ); }
require_once ABSPATH . 'wp-admin/includes/plugin.php';
// TranslatePress 3.3.7 redirects and exits even under WP-CLI. Remove only its
// browser onboarding callback after inclusion; retain actual activation hooks.
add_action( 'activated_plugin', static function () {
    remove_action( 'activated_plugin', 'trp_plugin_activation_redirect' );
}, 0 );
add_filter( 'pre_wp_mail', '__return_true' );
foreach ( array(
    'woocommerce/woocommerce.php', 'maronibiene-core/maronibiene-core.php',
    'autodescription/autodescription.php', 'blocks-animation/blocks-animation.php',
    'translatepress-multilingual/index.php',
) as $plugin ) {
    if ( is_plugin_active( $plugin ) ) { continue; }
    $result = activate_plugin( $plugin );
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
    WP_CLI::log( 'Activated: ' . $plugin );
}
