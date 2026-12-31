<?php
/** Only WooCommerce can confirm cart mutations, orders and payments. */
namespace Maronibiene\Core\Analytics;

defined( 'ABSPATH' ) || exit;

add_action( 'woocommerce_add_to_cart', static function ( $key, $id, $quantity, $variation, $attributes, $data ) {
    if ( ! isset( $data['_kg_parent'] ) ) { record( current_visit(), 'add', (int) $id ); }
}, 30, 6 );

add_action( 'woocommerce_remove_cart_item', static function ( $key, $cart ) {
    $item = $cart->cart_contents[ $key ] ?? null;
    if ( $item && ! isset( $item['_kg_parent'] ) ) { record( current_visit(), 'remove', (int) $item['product_id'] ); }
}, 10, 2 );

add_action( 'woocommerce_after_cart_item_quantity_update', static function ( $key, $quantity, $previous, $cart ) {
    $item = $cart->cart_contents[ $key ] ?? null;
    if ( $item && ! isset( $item['_kg_parent'] ) && (int) $quantity !== (int) $previous ) {
        record( current_visit(), 'quantity', (int) $item['product_id'] );
    }
}, 10, 4 );

add_action( 'maronibiene_harvest_registered', static function () {
    record( current_visit(), 'booked' );
} );

function order_placed( \WC_Order $order ): void {
    $visit = current_visit();
    if ( ! $visit || ! $order->get_order_key() ) { return; }
    record( $visit, 'ordered', 0, hash( 'sha256', $order->get_order_key() ) );
    if ( $order->is_paid() ) { order_result( $order, 'paid' ); }
}
add_action( 'woocommerce_store_api_checkout_order_processed', __NAMESPACE__ . '\\order_placed' );
add_action( 'woocommerce_checkout_order_processed', static function ( $id, $data, $order ) {
    order_placed( $order );
}, 10, 3 );

function order_result( \WC_Order $order, string $kind ): void {
    global $wpdb;
    if ( ! ready() || ! $order->get_order_key() ) { return; }
    $ref = hash( 'sha256', $order->get_order_key() );
    $visit = $wpdb->get_var( $wpdb->prepare(
        "SELECT visit FROM {$wpdb->prefix}mb_events WHERE order_ref=%s AND kind='ordered'", $ref
    ) );
    if ( ! $visit ) { return; }
    $cents = 0;
    if ( 'paid' === $kind ) {
        if ( 'EUR' === $order->get_currency() ) { $cents = (int) round( (float) $order->get_total() * 100 ); }
        foreach ( $order->get_items() as $item ) {
            if ( $item->get_meta( '_maronibiene_parent_cart_key' ) ) { continue; }
            $id = $item->get_product_id();
            if ( $id ) { record( $visit, 'sold', $id, hash( 'sha256', $ref . ':' . $id ) ); }
        }
    }
    record( $visit, $kind, 0, $ref, $cents );
}

add_action( 'woocommerce_order_status_changed', static function ( $id, $old, $new, $order ) {
    if ( $order->is_paid() ) {
        order_result( $order, 'paid' );
    } elseif ( in_array( $new, array( 'failed', 'cancelled' ), true ) ) {
        order_result( $order, $new );
    }
}, 10, 4 );
add_action( 'woocommerce_payment_complete', static function ( $id ) {
    $order = wc_get_order( $id );
    if ( $order instanceof \WC_Order ) { order_result( $order, 'paid' ); }
} );
