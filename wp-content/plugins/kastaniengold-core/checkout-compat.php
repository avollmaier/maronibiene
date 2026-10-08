<?php
/** Narrow adapters for native checkout initialization, fields and country choices. */
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;

// The provider has no de_AT catalogue for these checkout strings.
add_filter( 'gettext_woocommerce-paypal-payments', static function ( $translated, $original ) {
    if ( 'de_AT' !== determine_locale() ) { return $translated; }
    return array(
        'Pay via PayPal.' => 'Mit PayPal bezahlen.',
        'Proceed to PayPal' => 'Weiter zu PayPal',
        'Clicking "Proceed to PayPal" will redirect you to PayPal to complete your purchase.' => 'Mit „Weiter zu PayPal“ wirst du zu PayPal weitergeleitet, um deinen Einkauf abzuschließen.',
    )[ $original ] ?? $translated;
}, 10, 2 );
add_filter( 'woocommerce_paypal_payments_gateway_description', static function ( $description ) {
    return 'de_AT' === determine_locale() && 'Pay via PayPal.' === $description ? 'Mit PayPal bezahlen.' : $description;
} );

add_action( 'wp_enqueue_scripts', static function () {
    if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) { return; }
    wp_enqueue_script( 'kastaniengold-checkout-compat', plugins_url( 'checkout-compat.js', __FILE__ ), array( 'wp-data', 'wc-blocks-data-store' ), '0.5.19', true );
    $allowed = array_values( array_intersect( Post_Shipping::countries(), array_keys( WC()->countries->get_shipping_countries() ) ) );
    wp_add_inline_script( 'kastaniengold-checkout-compat', 'window.kastaniengoldCheckout = ' . wp_json_encode( array( 'shippingCountries' => $allowed ) ) . ';', 'before' );
} );
