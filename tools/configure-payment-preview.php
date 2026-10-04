<?php
/** Only silence unconnected local PayPal express surfaces through the provider's settings API. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) { WP_CLI::error( 'Unexpected payment-preview target.' ); }
if ( get_option( 'kastaniengold_payment_preview_configured' ) ) { WP_CLI::success( 'Local payment preview already configured; later settings preserved.' ); return; }
if ( ! class_exists( '\WooCommerce\PayPalCommerce\PPCP' ) ) { WP_CLI::error( 'Official PayPal plugin missing.' ); }
$container = \WooCommerce\PayPalCommerce\PPCP::container();
$provider = $container->get( 'settings.settings-provider' );
if ( $provider->merchant_connected() || $provider->client_id() ) { WP_CLI::error( 'Merchant configured; do not modify payment settings.' ); }
$styling = $container->get( 'settings.data.styling' );
foreach ( array( 'cart', 'classic_checkout', 'express_checkout', 'mini_cart', 'product' ) as $location ) {
    $getter = 'get_' . $location;
    $setter = 'set_' . $location;
    $value = $styling->$getter();
    $value->enabled = false;
    $styling->$setter( $value );
}
$styling->save();
$messages = $container->get( 'settings.data.paylater-messaging-settings' );
$messages->set_messaging_enabled( false );
$messages->save();
update_option( 'kastaniengold_payment_preview_configured', 1 );
WP_CLI::success( 'Unconnected local PayPal express buttons and promotional messaging disabled. Enable intended surfaces after sandbox onboarding.' );
