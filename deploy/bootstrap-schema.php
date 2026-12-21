<?php
/** Native, additive schema installation for a shop owned by this bootstrap. */
if ( 'cli' !== PHP_SAPI || ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit( 1 ); }
global $wpdb;
$marker = $wpdb->prefix . 'maronibiene_deploy_bootstrap';
if ( ! in_array( $wpdb->get_var( "SELECT state FROM `$marker` WHERE id = 1" ), array( 'pending', 'complete' ), true ) ) { WP_CLI::error( 'Not a deployment-owned installation.' ); }
if ( ! class_exists( 'WC_Install' ) ) { WP_CLI::error( 'WooCommerce must be active before schema installation.' ); }
// Run after a fresh process has loaded all plugins and WooCommerce initialized
// its feature controller. Writing the HPOS option before activation is too early.
WC_Install::maybe_enable_hpos();
WC_Install::create_tables();
$tables = $wpdb->get_col( 'SHOW TABLES' );
foreach ( array( 'wc_orders', 'wc_order_addresses', 'wc_order_operational_data', 'wc_orders_meta' ) as $table ) {
    if ( ! in_array( $wpdb->prefix . $table, $tables, true ) ) { WP_CLI::error( 'WooCommerce order table missing: ' . $table ); }
}
WP_CLI::success( 'WooCommerce HPOS tables verified.' );
