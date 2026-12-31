<?php
/** Restore missing files and refresh unmodified packaging for existing installations. */
if ( 'cli' !== PHP_SAPI || ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit( 1 ); }
global $wpdb;
$marker = $wpdb->prefix . 'maronibiene_deploy_bootstrap';
if ( ! in_array( $wpdb->get_var( "SELECT state FROM `$marker` WHERE id = 1" ), array( 'pending', 'complete' ), true ) ) { WP_CLI::error( 'Not a deployment-owned installation.' ); }
require_once dirname( __DIR__ ) . '/tools/repair-seed-media.php';
add_filter( 'wp_image_editors', static fn() => array( 'WP_Image_Editor_GD' ) );
\Maronibiene\Setup\repair_seed_media( dirname( __DIR__ ) . '/assets' );
