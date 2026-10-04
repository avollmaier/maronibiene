<?php
/** Real WooCommerce/HPOS integration checks using isolated temporary fixtures only. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'http://localhost:8080' !== get_option( 'home' ) || 'db' !== DB_HOST ) {
    WP_CLI::error( 'Unexpected target; commerce tests refused.' );
}
if ( ! class_exists( 'WooCommerce' ) ) { WP_CLI::error( 'WooCommerce required.' ); }
function kg_assert( $condition, $label ) {
    if ( ! $condition ) { throw new RuntimeException( $label ); }
    WP_CLI::log( 'PASS: ' . $label );
}
$products = array();
$orders = array();
// Suppress test emails, independently of the local Mailpit safety net.
add_filter( 'pre_wp_mail', '__return_true' );
try {
    wc_load_cart();
    WC()->cart->empty_cart();
    foreach ( array( 'Jar A', 'Jar B', 'Set' ) as $index => $name ) {
        $product = new WC_Product_Simple();
        $product->set_name( 'KG temporary integration fixture: ' . $name );
        $product->set_status( 'publish' );
        $product->set_regular_price( 2 === $index ? '22.80' : '12.90' );
        $product->set_tax_status( 'none' );
        $product->set_manage_stock( 2 !== $index );
        if ( 2 !== $index ) { $product->set_stock_quantity( 7 ); }
        $product->set_weight( 2 === $index ? '1' : '0.5' );
        $product->save();
        $products[] = $product;
    }
    $set = $products[2];
    $set->update_meta_data( '_kastaniengold_bundle', 'yes' );
    $set->update_meta_data( '_kastaniengold_components', array( $products[0]->get_id() => 1, $products[1]->get_id() => 1 ) );
    $set->save();
    $parent = WC()->cart->add_to_cart( $set->get_id(), 2 );
    $single = WC()->cart->add_to_cart( $products[0]->get_id(), 1, 0, array(), array( '_kg_parent' => 'forged-browser-value' ) );
    kg_assert( $parent && $single && count( WC()->cart->get_cart() ) === 4, 'two sets plus one jar have native component lines' );
    kg_assert( WC()->cart->get_cart_contents_count() === 3, 'buyer-facing item count excludes internal components' );
    kg_assert( ! isset( WC()->cart->get_cart()[ $single ]['_kg_parent'] ), 'forged free component metadata removed' );
    kg_assert( abs( (float) WC()->cart->get_subtotal() - 58.50 ) < 0.001, 'server subtotal 58.50; components are not charged twice' );
    kg_assert( abs( (float) WC()->cart->get_cart()[ $single ]['data']->get_price() - 12.90 ) < 0.001, 'independent jar retains its configured price' );
    kg_assert( abs( WC()->cart->get_cart_contents_weight() - 2.5 ) < 0.001, 'set weight counted once' );
    $children = array_filter( WC()->cart->get_cart(), static fn( $item ) => isset( $item['_kg_parent'] ) );
    $child_key = array_key_first( $children );
    WC()->cart->set_quantity( $child_key, 6 );
    kg_assert( WC()->cart->get_cart()[ $child_key ]['quantity'] === 2, 'direct component quantity manipulation normalized' );
    WC()->cart->remove_cart_item( $child_key );
    kg_assert( isset( WC()->cart->get_cart()[ $child_key ] ), 'direct component removal cannot remove required stock demand' );
    WC()->cart->set_quantity( $parent, 3 );
    $demand = \Kastaniengold\Core\Bundles::demand( WC()->cart );
    kg_assert( $demand[ $products[0]->get_id() ] === 4 && $demand[ $products[1]->get_id() ] === 3, 'parent quantity synchronizes shared demand' );
    $error = new WP_Error();
    \Kastaniengold\Core\Bundles::errors( $error, WC()->cart );
    kg_assert( ! $error->has_errors(), 'valid mixed cart passes final stock validation' );
    kg_assert( ! \Kastaniengold\Core\Bundles::validate_add( true, $set->get_id(), 4 ), 'aggregate jars plus sets cannot exceed stock' );
    WC()->cart->set_quantity( $parent, 8 );
    $error = new WP_Error();
    do_action( 'woocommerce_store_api_cart_errors', $error, WC()->cart );
    kg_assert( $error->has_errors(), 'Store API detects excessive parent quantity before order creation' );
    WC()->cart->set_quantity( $parent, 2 );
    WC()->cart->remove_cart_item( $parent );
    kg_assert( count( WC()->cart->get_cart() ) === 1, 'removing set removes all components but preserves independent jar' );
    WC()->cart->restore_cart_item( $parent );
    kg_assert( count( WC()->cart->get_cart() ) === 4, 'restoring set restores stock components' );

    $order = wc_create_order();
    $orders[] = $order;
    $order->set_created_via( 'kastaniengold-local-test' );
    WC()->checkout()->create_order_line_items( $order, WC()->cart );
    $order->calculate_totals();
    $order->save();
    kg_assert( count( wc_get_order( $order->get_id() )->get_items() ) === 4, 'HPOS order contains actual jars for native stock handling' );
    $marked = array_filter( wc_get_order( $order->get_id() )->get_items(), static fn( $item ) => $item->get_meta( '_kastaniengold_parent_cart_key' ) );
    kg_assert( count( $marked ) === 2, 'HPOS component metadata survives CRUD roundtrip' );
    wc_reserve_stock_for_order( $order );
    kg_assert( wc_get_held_stock_quantity( $products[0] ) === 3, 'native reservation aggregates independent jar and two sets' );
    $competitor = wc_create_order();
    $orders[] = $competitor;
    $competitor->add_product( $products[0], 5 );
    $competitor->save();
    $rejected = false;
    try { wc_reserve_stock_for_order( $competitor ); } catch ( Exception $exception ) { $rejected = true; }
    kg_assert( $rejected, 'second order cannot reserve stock already held by first order' );
    $competitor->update_status( 'cancelled' );
    $order->update_status( 'on-hold' );
    kg_assert( wc_get_product( $products[0]->get_id() )->get_stock_quantity() === 4 && wc_get_product( $products[1]->get_id() )->get_stock_quantity() === 5, 'native stock reduction counts jars in sets exactly once' );
    wc_maybe_reduce_stock_levels( $order->get_id() );
    kg_assert( wc_get_product( $products[0]->get_id() )->get_stock_quantity() === 4, 'repeated stock reduction is idempotent' );
    $order->update_status( 'failed' );
    kg_assert( wc_get_product( $products[0]->get_id() )->get_stock_quantity() === 7, 'failed payment restores native jar stock' );
    $order->update_status( 'on-hold' );
    $order->update_status( 'cancelled' );
    kg_assert( wc_get_product( $products[0]->get_id() )->get_stock_quantity() === 7 && wc_get_product( $products[1]->get_id() )->get_stock_quantity() === 7, 'cancellation restores each component exactly once' );
    kg_assert( \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled(), 'integration checks ran with HPOS enabled' );

    $ids = array_map( static fn( $slug ) => wc_get_product_id_by_sku( 'KG-V5-' . $slug ), array( 'kastanienhonig', 'bluetenhonig', 'honigduo', 'geschenkbox' ) );
    $snapshot = static fn() => serialize( array( array_map( static fn( $id ) => wc_get_product( $id )->get_data(), $ids ), WC_Shipping_Zones::get_zones() ) );
    $before = $snapshot();
    require __DIR__ . '/seed-commerce.php';
    kg_assert( $before === $snapshot(), 'repeat commerce seed preserves product and shipping data' );
    WP_CLI::success( 'Commerce integration checks passed. No real payment provider tested.' );
} finally {
    if ( WC()->cart ) { WC()->cart->empty_cart(); }
    foreach ( $orders as $order ) {
        wc_release_stock_for_order( $order );
        $order->update_status( 'cancelled' );
        $order->delete( true );
    }
    foreach ( $products as $product ) { $product->delete( true ); }
}
