<?php
/** Apply the operator's 49-jar opening stock once, only to the known local shop. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) {
    WP_CLI::error( 'Unexpected stock update target.' );
}
if ( ! class_exists( 'WooCommerce' ) ) { WP_CLI::error( 'WooCommerce required.' ); }
if ( get_option( 'kastaniengold_stock_49_applied' ) ) {
    WP_CLI::success( 'Opening stock already applied; current stock preserved.' );
    return;
}
$stock_products = array();
foreach ( array( 'kastanienhonig', 'bluetenhonig' ) as $slug ) {
    $product = wc_get_product( wc_get_product_id_by_sku( 'KG-V5-' . $slug ) );
    if ( ! $product || ! $product->is_type( 'simple' ) || 'yes' === $product->get_meta( '_kastaniengold_bundle' ) ) {
        WP_CLI::error( 'Unexpected jar product: ' . $slug );
    }
    $stock_products[ $slug ] = $product;
}
$previous_stock = array();
foreach ( $stock_products as $slug => $product ) {
    $previous_stock[ $slug ] = $product->get_stock_quantity();
    $product->set_manage_stock( true );
    $product->set_backorders( 'no' );
    $product->set_stock_quantity( 49 );
    $product->set_stock_status( 'instock' );
    $product->save();
    WP_CLI::log( $slug . ': 49 jars; sets continue to share this inventory.' );
}
update_option( 'kastaniengold_stock_49_applied', array( 'applied_at' => current_time( 'mysql', true ), 'previous' => $previous_stock ), false );
WP_CLI::success( 'Requested opening stock applied once. No prices, orders or payments changed.' );
