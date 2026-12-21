<?php
/** File-only repair for installations owned by our deployment bootstrap. */
if ( 'cli' !== PHP_SAPI || ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit( 1 ); }
global $wpdb;
$marker = $wpdb->prefix . 'maronibiene_deploy_bootstrap';
if ( ! in_array( $wpdb->get_var( "SELECT state FROM `$marker` WHERE id = 1" ), array( 'pending', 'complete' ), true ) ) { WP_CLI::error( 'Not a deployment-owned installation.' ); }
require_once dirname( __DIR__ ) . '/tools/repair-seed-media.php';
\Maronibiene\Setup\repair_seed_media( dirname( __DIR__ ) . '/assets' );
