<?php
/** Run with WP-CLI against the isolated local installation only. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME ) {
    WP_CLI::error( 'Only the isolated local database may be tested.' );
}
$assert = static function ( $condition, $message ) {
    if ( ! $condition ) {
        WP_CLI::error( $message );
    }
    WP_CLI::log( 'PASS: ' . $message );
};
$assert( class_exists( 'WooCommerce' ), 'WooCommerce loaded' );
$assert( wp_get_theme()->is_block_theme(), 'Block theme active' );
$assert( 'kastaniengold' === get_stylesheet(), 'Kastaniengold theme active' );
$assert( 'Europe/Vienna' === get_option( 'timezone_string' ), 'Vienna timezone' );
$assert( 'EUR' === get_option( 'woocommerce_currency' ), 'EUR currency' );
$assert( ! array_diff( array( 'AT', 'DE' ), get_option( 'woocommerce_specific_ship_to_countries' ) ) && ! array_diff( get_option( 'woocommerce_specific_ship_to_countries' ), \Kastaniengold\Core\Post_Shipping::countries() ), 'Configured EU shipping countries with AT/DE' );
$assert( 'all' === get_option( 'woocommerce_allowed_countries' ), 'Foreign billing country allowed' );
$assert( 'yes' === get_option( 'woocommerce_custom_orders_table_enabled' ), 'HPOS enabled' );
$assert( 'no' === get_option( 'woocommerce_coming_soon' ), 'WooCommerce Coming Soon disabled as requested' );
$product = new WC_Product_Simple();
$product->set_status( 'publish' );
$product->set_regular_price( '12.90' );
$product->set_price( '12.90' );
$assert( true === apply_filters( 'woocommerce_is_purchasable', true, $product ), 'No custom purchase gate' );
$assert( true === apply_filters( 'woocommerce_variation_is_purchasable', true, $product ), 'No custom variation gate' );
foreach ( array( '/wc/store/v1/cart/add-item', '/wc/store/v1/checkout', '/wc/store/v1/checkout/123' ) as $route ) {
    $request = new WP_REST_Request( 'POST', $route );
    $result  = apply_filters( 'rest_pre_dispatch', null, rest_get_server(), $request );
    $assert( null === $result, 'No custom Store API restriction: ' . $route );
}
$request = new WP_REST_Request( 'GET', '/wc/store/v1/cart' );
$assert( null === apply_filters( 'rest_pre_dispatch', null, rest_get_server(), $request ), 'Read-only cart API remains available' );
$assert( wp_mail( 'test@example.invalid', 'Kastaniengold local mail test', 'Lokaler Zustelltest ohne Kundendaten.' ), 'Test email accepted by local Mailpit' );
WP_CLI::success( 'Foundation verified. No order or product created.' );
