<?php
/** Native order rehearsal using fixtures in the disposable clone ONLY. */
if ( 'staging' !== wp_get_environment_type() || 'kastaniengold_restore' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8091' !== get_option( 'home' ) ) { WP_CLI::error( 'Unexpected target; order rehearsal refused.' ); }
if ( ! function_exists( 'wc_get_orders' ) ) { WP_CLI::error( 'WooCommerce required.' ); }
$action = $args[0] ?? '';
if ( 'setup' === $action ) {
    if ( get_option( 'kg_checkout_rehearsal' ) ) { WP_CLI::error( 'Rehearsal already initialized.' ); }
    $ids = array();
    foreach ( array( 'Glas A', 'Glas B', 'Checkout-Testbox' ) as $index => $name ) {
        $product = new WC_Product_Simple();
        $product->set_name( 'KG ' . $name );
        $product->set_status( 'publish' );
        $product->set_regular_price( 2 === $index ? '26.80' : '12.90' );
        $product->set_tax_status( 'none' );
        $product->set_manage_stock( 2 !== $index );
        if ( 2 !== $index ) { $product->set_stock_quantity( 7 ); }
        $product->set_weight( 2 === $index ? '1' : '0.5' );
        $product->update_meta_data( '_kg_rehearsal', 'yes' );
        $product->save();
        $ids[] = $product->get_id();
        if ( 2 === $index ) {
            $product->update_meta_data( '_kastaniengold_bundle', 'yes' );
            $product->update_meta_data( '_kastaniengold_components', array( $ids[0] => 1, $ids[1] => 1 ) );
            $product->update_meta_data( '_kastaniengold_gift_box', 'yes' );
            $product->save();
        }
    }
    // Native transfer proves order completion, NOT card/PayPal payment.
    update_option( 'woocommerce_bacs_settings', array( 'enabled' => 'yes', 'title' => 'Lokale Test-Vorkasse (keine Zahlung)', 'description' => 'Isolierter Test ohne Bankverbindung und ohne Zahlung.' ) );
    update_option( 'kg_checkout_rehearsal', $ids );
    echo wp_json_encode( array( 'path' => wp_make_link_relative( get_permalink( $ids[2] ) ), 'products' => $ids ) );
    return;
}
$ids = get_option( 'kg_checkout_rehearsal' );
if ( ! is_array( $ids ) || count( $ids ) !== 3 ) { WP_CLI::error( 'Fixture missing.' ); }
$orders = wc_get_orders( array( 'billing_email' => 'checkout-rehearsal@example.invalid', 'limit' => -1 ) );
if ( 'inspect' === $action ) {
    $data = array();
    foreach ( $orders as $order ) {
        $data[] = array(
            'id' => $order->get_id(), 'status' => $order->get_status(), 'paid' => $order->is_paid(),
            'total' => $order->get_total(), 'payment_method' => $order->get_payment_method(),
            'billing_country' => $order->get_billing_country(), 'shipping_country' => $order->get_shipping_country(),
            'billing_name' => $order->get_billing_first_name(), 'shipping_name' => $order->get_shipping_first_name(),
            'gift' => \Kastaniengold\Core\Gifts::order_data( $order ),
            'legal_snapshot' => is_array( $order->get_meta( '_kastaniengold_legal_documents' ) ),
            'hpos' => \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled(),
        );
    }
    echo wp_json_encode( array( 'orders' => $data, 'stock' => array( wc_get_product( $ids[0] )->get_stock_quantity(), wc_get_product( $ids[1] )->get_stock_quantity() ) ) );
    return;
}
if ( 'expire' === $action ) {
    if ( 1 !== count( $orders ) ) { WP_CLI::error( 'Expected exactly one test order.' ); }
    $orders[0]->set_date_created( time() - DAY_IN_SECONDS );
    $orders[0]->save();
    echo wp_json_encode( array( 'expired' => true ) );
    return;
}
if ( 'cancel' === $action ) {
    if ( 1 !== count( $orders ) ) { WP_CLI::error( 'Expected exactly one test order.' ); }
    $orders[0]->update_status( 'cancelled', 'Isolated checkout rehearsal cancelled; no payment received.' );
    echo wp_json_encode( array( 'stock' => array( wc_get_product( $ids[0] )->get_stock_quantity(), wc_get_product( $ids[1] )->get_stock_quantity() ), 'status' => $orders[0]->get_status() ) );
    return;
}
WP_CLI::error( 'Unknown rehearsal action.' );
