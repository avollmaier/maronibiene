<?php
/** Only the deployment-owned installation may run this known content upgrade. */
if ( 'cli' !== PHP_SAPI || ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit( 1 ); }
global $wpdb;
$marker = $wpdb->prefix . 'maronibiene_deploy_bootstrap';
if ( 'complete' !== $wpdb->get_var( "SELECT state FROM `$marker` WHERE id = 1" ) ) { WP_CLI::error( 'Not an owned completed deployment.' ); }
if ( get_option( 'maronibiene_live_fixes_version' ) === '2026-10-08.2' && get_option( 'maronibiene_live_translations_version' ) === '2026-10-08.2' ) { return; }
define( 'MARONIBIENE_DEPLOY_UPGRADING', true );
require_once dirname( __DIR__ ) . '/tools/apply-live-fixes.php';
require dirname( __DIR__ ) . '/tools/seed-translations.php';
update_option( 'maronibiene_live_translations_version', '2026-10-08.2', false );
if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
