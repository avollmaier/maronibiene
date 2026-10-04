<?php
/** Explicit local draft commerce migration; each owned product is initialized only once. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'http://localhost:8080' !== get_option( 'home' ) || 'db' !== DB_HOST ) {
    WP_CLI::error( 'Unexpected environment/database/site. Draft commerce import refused.' );
}
if ( ! class_exists( 'WooCommerce' ) ) { WP_CLI::error( 'WooCommerce required.' ); }
if ( ! get_option( 'kastaniengold_number_format_seeded' ) ) {
    foreach ( array( 'woocommerce_currency_pos' => array( 'left', 'right_space' ), 'woocommerce_price_decimal_sep' => array( '.', ',' ), 'woocommerce_price_thousand_sep' => array( ',', '.' ) ) as $option => $values ) {
        if ( $values[0] === get_option( $option ) ) { update_option( $option, $values[1] ); }
    }
    update_option( 'kastaniengold_number_format_seeded', 1 );
}
$ids = array();
foreach ( array( 'kastanienhonig', 'bluetenhonig', 'honigduo', 'geschenkbox' ) as $slug ) {
    $ids[ $slug ] = wc_get_product_id_by_sku( 'KG-V5-' . $slug );
    if ( ! $ids[ $slug ] ) { WP_CLI::error( 'Run seed-site.php first.' ); }
}
$net_kg = array( 'kastanienhonig' => '0.5', 'bluetenhonig' => '0.5', 'honigduo' => '1', 'geschenkbox' => '1' );
$initial_prices = require __DIR__ . '/initial-prices.php';
foreach ( $net_kg as $slug => $weight ) {
    $product = wc_get_product( $ids[ $slug ] );
    if ( $product->get_meta( '_kastaniengold_commerce_seeded' ) ) { continue; }
    // Never replace a price or inventory already edited in the backend.
    if ( '' !== $product->get_price() || $product->managing_stock() ) {
        WP_CLI::warning( 'Existing commerce data preserved; configure manually: ' . $slug );
        continue;
    }
    $product->set_regular_price( $initial_prices[ $slug ] );
    $product->set_tax_status( 'none' ); // Local arithmetic fixture, not a tax determination.
    $product->update_meta_data( '_kastaniengold_net_kg', $weight );
    if ( in_array( $slug, array( 'kastanienhonig', 'bluetenhonig' ), true ) ) {
        $product->set_manage_stock( true );
        $product->set_stock_quantity( 50 ); // Latest operator request; later stock is never reset.
        $product->set_backorders( 'no' );
    } else {
        $product->set_manage_stock( false );
        $product->update_meta_data( '_kastaniengold_bundle', 'yes' );
        $product->update_meta_data( '_kastaniengold_components', array( $ids['kastanienhonig'] => 1, $ids['bluetenhonig'] => 1 ) );
    }
    $product->update_meta_data( '_kastaniengold_commerce_seeded', 'v5-local-draft' );
    $product->save();
}
require __DIR__ . '/seed-initial-shipping.php';
WP_CLI::success( 'Initial prices, shared-stock sets and AT/DE shipping calculator initialized. No payment provider enabled.' );
