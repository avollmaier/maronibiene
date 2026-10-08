<?php
/** Runs only for a first installation owned by the deployment bootstrap. */
if ( 'cli' !== PHP_SAPI || ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit( 1 ); }
global $wpdb;
$marker = $wpdb->prefix . 'kg_deploy_bootstrap';
if ( 'pending' !== $wpdb->get_var( "SELECT state FROM `$marker` WHERE id = 1" ) ) { WP_CLI::error( 'Not an owned initial deployment.' ); }
define( 'KASTANIENGOLD_DEPLOY_INITIALIZING', true );
define( 'KASTANIENGOLD_SEED_ASSETS', dirname( __DIR__ ) . '/assets' );
add_filter( 'pre_wp_mail', '__return_true' );
require __DIR__ . '/bootstrap-schema.php';
foreach ( array(
    'seed-site', 'refine-copy', 'refine-navigation', 'refine-about', 'refine-faq', 'refine-media-labels',
    'seed-legal', 'refine-imprint', 'seed-checkout', 'seed-search-branding', 'refine-seo-copy',
    'seed-animations', 'configure-languages', 'apply-live-fixes', 'seed-translations',
) as $script ) {
    // Isolate the top-level variables of each existing content initializer.
    ( static function ( string $name ): void { require dirname( __DIR__ ) . '/tools/' . $name . '.php'; } )( $script );
}
// Operator-approved opening prices/stock; no payment activation or collection dates.
// Products remain editable drafts of the assortment until the operator confirms the data.
$initial_prices = require dirname( __DIR__ ) . '/tools/initial-prices.php';
$ids = array();
foreach ( array( 'kastanienhonig', 'bluetenhonig', 'honigduo', 'geschenkbox' ) as $slug ) { $ids[ $slug ] = wc_get_product_id_by_sku( 'KG-V5-' . $slug ); }
foreach ( $ids as $slug => $id ) {
    $product = wc_get_product( $id );
    // Resuming an interrupted initial setup must preserve any entered prices.
    if ( isset( $initial_prices[ $slug ] ) && '' === $product->get_regular_price() && '' === $product->get_price() ) {
        $product->set_regular_price( $initial_prices[ $slug ] );
    }
    if ( ! $product->get_meta( '_kastaniengold_initial_stock_seeded' ) ) {
        if ( in_array( $slug, array( 'honigduo', 'geschenkbox' ), true ) ) {
            $product->set_manage_stock( false );
            $product->update_meta_data( '_kastaniengold_bundle', 'yes' );
            $product->update_meta_data( '_kastaniengold_components', array( $ids['kastanienhonig'] => 1, $ids['bluetenhonig'] => 1 ) );
        } elseif ( ! $product->managing_stock() && null === $product->get_stock_quantity() ) {
            $product->set_manage_stock( true );
            $product->set_stock_quantity( 50 );
            $product->set_backorders( 'no' );
            $product->set_stock_status( 'instock' );
        }
        $product->update_meta_data( '_kastaniengold_initial_stock_seeded', '2026-10-04' );
    }
    $product->update_meta_data( '_kastaniengold_net_kg', in_array( $slug, array( 'honigduo', 'geschenkbox' ), true ) ? '1' : '0.5' );
    $product->save();
}
require dirname( __DIR__ ) . '/tools/seed-initial-tax.php';
flush_rewrite_rules();
require dirname( __DIR__ ) . '/tools/seed-initial-shipping.php';
WP_CLI::success( 'Initial deployment content completed. No test orders, customers or demo dates imported.' );
