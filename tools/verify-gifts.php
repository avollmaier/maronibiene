<?php
/** Real Store API gift/HPOS checks. Temporary local fixture, no real payment or email. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) { WP_CLI::error( 'Unexpected target. Gift tests refused.' ); }
add_filter( 'pre_wp_mail', '__return_true' );
$product = null;
$order = null;
$customer_id = 0;
$assert = static function ( $condition, $label ) {
    if ( ! $condition ) { throw new RuntimeException( $label ); }
    WP_CLI::log( 'PASS: ' . $label );
};
$api = static function ( $method, $route, $data = array() ) {
    $request = new WP_REST_Request( $method, '/wc/store/v1/' . $route );
    $request->set_header( 'Nonce', wp_create_nonce( 'wc_store_api' ) );
    $request->set_header( 'Content-Type', 'application/json' );
    $request->set_body( wp_json_encode( $data ) );
    return rest_do_request( $request );
};
try {
    wc_load_cart();
    WC()->cart->empty_cart();
    $product = new WC_Product_Simple();
    $product->set_name( 'KG temporary gift integration fixture' );
    $product->set_status( 'publish' );
    $product->set_regular_price( '26.80' );
    $product->set_tax_status( 'none' );
    $product->update_meta_data( '_kastaniengold_gift_box', 'yes' );
    $product->save();
    WC()->cart->add_to_cart( $product->get_id(), 2 );
    $response = $api( 'POST', 'cart/extensions', array( 'namespace' => 'kastaniengold-gift', 'data' => array( 'mode' => 'friend', 'card' => true, 'message' => str_repeat( '😀', 240 ), 'sender' => 'Alex' ) ) );
    $assert( 200 === $response->get_status(), 'real Store API accepts 240 Unicode code points' );
    $gift = (array) $response->get_data()['extensions']->{'kastaniengold-gift'};
    $assert( true === $gift['has_box'] && 240 === mb_strlen( $gift['message'] ), 'two boxes share one canonical greeting' );
    $invalid = $api( 'POST', 'cart/extensions', array( 'namespace' => 'kastaniengold-gift', 'data' => array( 'mode' => 'friend', 'card' => true, 'message' => str_repeat( '😀', 241 ) ) ) );
    $assert( 400 === $invalid->get_status(), '241 Unicode code points rejected server-side' );
    $assert( 240 === mb_strlen( \Kastaniengold\Core\Gifts::session()['message'] ), 'rejected edit does not overwrite valid session' );
    $invalid = $api( 'POST', 'cart/extensions', array( 'namespace' => 'kastaniengold-gift', 'data' => array( 'mode' => 'invalid', 'card' => true ) ) );
    $assert( 400 === $invalid->get_status(), 'invalid gift mode rejected' );
    $response = $api( 'POST', 'cart/extensions', array( 'namespace' => 'kastaniengold-gift', 'data' => array( 'mode' => 'friend', 'card' => true, 'message' => '<b>Danke</b> fürs Helfen! 🌰', 'sender' => '<i>Alex</i>' ) ) );
    $assert( 'Danke fürs Helfen! 🌰' === \Kastaniengold\Core\Gifts::session()['message'], 'gift message is sanitized plain text' );
    $assert( 'Alex' === \Kastaniengold\Core\Gifts::session()['sender'], 'sender is sanitized plain text' );

    $address = array( 'first_name' => 'Sophie', 'last_name' => 'Beispiel', 'address_1' => 'Testweg 8', 'address_2' => '', 'city' => 'Graz', 'state' => '', 'postcode' => '8010', 'country' => 'AT', 'phone' => '' );
    $billing = array_merge( $address, array( 'first_name' => 'Alex', 'city' => 'Berlin', 'postcode' => '10115', 'country' => 'DE', 'email' => 'buyer@example.invalid' ) );
    $body = array( 'shipping_address' => $address, 'billing_address' => $billing, 'additional_fields' => array( 'kastaniengold/mode' => 'friend', 'kastaniengold/card' => true, 'kastaniengold/sender' => 'Alex' ), 'extensions' => array( 'kastaniengold-gift' => array( 'message' => 'Danke fürs Helfen! 🌰' ) ) );
    $response = $api( 'PUT', 'checkout', $body );
    $assert( 200 === $response->get_status(), 'actual Checkout API updates draft without a payment provider' );
    $assert( 0 === $response->get_data()['order_id'], 'native deferred draft does not prematurely create an order' );
    // Runtime-only native BACS fixture, never written to gateway settings or enabled in the UI.
    $bacs = WC()->payment_gateways()->payment_gateways()['bacs'];
    $bacs->enabled = 'yes';
    $body['payment_method'] = 'bacs';
    $response = $api( 'POST', 'checkout', $body );
    $assert( 200 === $response->get_status(), 'real order creation uses native offline gateway in this test request only' );
    $order = wc_get_order( $response->get_data()['order_id'] );
    $assert( $order && 'on-hold' === $order->get_status() && ! $order->is_paid(), 'open native transfer order is not marked paid' );
    $assert( 'DE' === $order->get_billing_country() && 'AT' === $order->get_shipping_country() && 'buyer@example.invalid' === $order->get_billing_email(), 'foreign buyer billing and Austrian recipient shipping remain separate' );
    $gift = \Kastaniengold\Core\Gifts::order_data( $order );
    $assert( 'friend' === $gift['mode'] && true === $gift['card'] && 'Danke fürs Helfen! 🌰' === $gift['message'], 'gift snapshot survives HPOS CRUD roundtrip' );
    $legal = $order->get_meta( '_kastaniengold_legal_documents', true );
    $assert( is_array( $legal ) && isset( $legal['documents']['widerruf'] ), 'real Store API checkout captures applicable legal documents in HPOS' );
    $assert( true === \Kastaniengold\Core\Gifts::fields()->get_field_from_object( 'kastaniengold/card', $order, 'other' ), 'native additional order field matches snapshot' );
    $assert( '' === WC()->customer->get_meta( '_wc_other/kastaniengold/sender' ) && '' === WC()->customer->get_meta( '_wc_shipping/kastaniengold/sender' ), 'gift fields not left in native customer metadata cache/address book' );
    ob_start();
    \Kastaniengold\Core\Gifts::display( $order );
    $html = ob_get_clean();
    $assert( str_contains( $html, 'Danke fürs Helfen!' ) && ! str_contains( $html, '<script' ), 'order/email display contains safe gift text' );

    // Modify the snapshot through the same public order-update action. The placed
    // order above proves its HPOS persistence; no second payment is processed.
    WC()->cart->add_to_cart( $product->get_id(), 2 );
    $body['additional_fields']['kastaniengold/card'] = false;
    $request = new WP_REST_Request( 'POST', '/wc/store/v1/checkout' );
    foreach ( $body as $key => $value ) { $request->set_param( $key, $value ); }
    do_action( 'woocommerce_store_api_checkout_update_order_from_request', $order, $request );
    $order->save();
    $order = wc_get_order( $order->get_id() );
    $gift = \Kastaniengold\Core\Gifts::order_data( $order );
    $assert( false === $gift['card'] && '' === $gift['message'] && '' === $gift['sender'], 'deselection removes active message and sender from order' );
    $assert( '' === \Kastaniengold\Core\Gifts::fields()->get_field_from_object( 'kastaniengold/sender', $order, 'other' ), 'native sender metadata cleared with card' );
    $body['additional_fields']['kastaniengold/card'] = true;
    $body['additional_fields']['kastaniengold/sender'] = '';
    $body['extensions']['kastaniengold-gift']['message'] = '';
    foreach ( $body as $key => $value ) { $request->set_param( $key, $value ); }
    do_action( 'woocommerce_store_api_checkout_update_order_from_request', $order, $request );
    $order->save();
    ob_start(); \Kastaniengold\Core\Gifts::display( $order ); $html = ob_get_clean();
    $assert( str_contains( $html, 'Leere Karte zum Selbstbeschriften' ), 'selected empty card is explicitly for self-writing' );
    $body['extensions']['kastaniengold-gift']['message'] = str_repeat( 'a', 241 );
    $response = $api( 'PUT', 'checkout', $body );
    $assert( 400 === $response->get_status(), 'Checkout API independently rejects overlong greeting' );
    WC()->cart->empty_cart();
    $assert( \Kastaniengold\Core\Gifts::defaults() === \Kastaniengold\Core\Gifts::session(), 'removed last box clears gift session' );
    $request = new WP_REST_Request();
    \Kastaniengold\Core\Gifts::checkout( $order, $request );
    $order->save();
    $assert( array() === \Kastaniengold\Core\Gifts::order_data( wc_get_order( $order->get_id() ) ), 'removed box clears stale gift draft order metadata' );
    WC()->cart->add_to_cart( $product->get_id() );
    $assert( '' === \Kastaniengold\Core\Gifts::session()['message'], 'new cart cannot inherit old card' );
    $customer = new WC_Customer();
    $customer->set_username( 'kg-gift-fixture-' . wp_generate_password( 10, false ) );
    $customer->set_email( 'gift-fixture-' . wp_generate_password( 10, false ) . '@example.invalid' );
    $customer->set_password( wp_generate_password( 32, true ) );
    $customer_id = $customer->save();
    wp_set_current_user( $customer_id );
    WC()->customer = new WC_Customer( $customer_id, true );
    $body['extensions']['kastaniengold-gift']['message'] = 'Nur für diese Bestellung';
    $body['additional_fields']['kastaniengold/sender'] = 'Testkäufer';
    $response = $api( 'PUT', 'checkout', $body );
    $assert( 200 === $response->get_status(), 'logged-in customer can edit gift through real Checkout API' );
    $assert( 'Nur für diese Bestellung' === \Kastaniengold\Core\Gifts::session()['message'], 'logged-in card remains in WooCommerce session' );
    foreach ( array( 'mode', 'card', 'sender' ) as $field ) {
        foreach ( array( 'other', 'shipping', 'billing' ) as $group ) {
            $assert( '' === get_user_meta( $customer_id, '_wc_' . $group . '/kastaniengold/' . $field, true ), 'logged-in gift field absent from customer metadata: ' . $group . '/' . $field );
        }
    }
    WC()->cart->empty_cart();
    $assert( \Kastaniengold\Core\Gifts::defaults() === \Kastaniengold\Core\Gifts::session(), 'logged-in next order cannot inherit greeting' );
    $assert( \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled(), 'gift tests executed with HPOS' );
    WP_CLI::success( 'Gift Store API / HPOS checks passed. No real payment processed; gateway enabled in this test request only.' );
} finally {
    if ( WC()->cart ) { WC()->cart->empty_cart(); }
    if ( $order ) { wc_release_stock_for_order( $order ); $order->delete( true ); }
    if ( $product ) { $product->delete( true ); }
    if ( $customer_id ) { wp_set_current_user( 0 ); require_once ABSPATH . 'wp-admin/includes/user.php'; wp_delete_user( $customer_id ); }
}
