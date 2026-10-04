<?php
/** Only new deployment setup or the explicitly identified local test shop. */
if ( ! defined( 'KASTANIENGOLD_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) ) {
    WP_CLI::error( 'Unexpected initial shipping target.' );
}
if ( ! class_exists( 'WooCommerce' ) ) { WP_CLI::error( 'WooCommerce required.' ); }
if ( get_option( 'kastaniengold_initial_shipping_seeded' ) ) { return; }
// Existing zones belong to the merchant; never add competing rates on a rerun.
if ( WC_Shipping_Zones::get_zones() || WC_Shipping_Zones::get_zone( 0 )->get_shipping_methods() ) {
    WP_CLI::warning( 'Existing shipping zones preserved; initial rates not imported.' );
    update_option( 'kastaniengold_initial_shipping_seeded', 'existing-preserved', false );
    return;
}
// All zones and the completion marker commit together, so a interrupted setup
// can safely retry without mistaking half-created zones for merchant settings.
wc_transaction_query( 'start' );
$rates = require __DIR__ . '/initial-shipping.php';
if ( ! get_option( 'woocommerce_kastaniengold_post_settings' ) ) { update_option( 'woocommerce_kastaniengold_post_settings', \Kastaniengold\Core\Post_Shipping::defaults(), false ); }
foreach ( $rates as $group => $rate ) {
    $zone = new WC_Shipping_Zone();
    $zone->set_zone_name( $rate['name'] );
    $zone->set_zone_order( 'AT' === $group ? 1 : ( 'DE' === $group ? 2 : 3 ) );
    foreach ( $rate['countries'] as $country ) { $zone->add_location( $country, 'country' ); }
    $zone->save();
    $instance = $zone->add_shipping_method( 'kastaniengold_post' );
    if ( ! $instance ) { WP_CLI::error( 'Unable to add initial flat rate.' ); }
    update_option( 'woocommerce_kastaniengold_post_' . $instance . '_settings', array(
        'title' => 'Österreichische Post',
        'tax_status' => 'taxable',
        'prices_include_tax' => 'yes', // Approved public Post tariffs are gross prices.
        'pm45' => $rate['pm45'], 'pm70' => $rate['pm70'], 'pm120' => $rate['pm120'],
    ) );
}
update_option( 'woocommerce_ship_to_countries', 'specific' );
update_option( 'woocommerce_specific_ship_to_countries', \Kastaniengold\Core\Post_Shipping::countries() );
update_option( 'kastaniengold_initial_shipping_seeded', 'post-pm45-2026-10-04', false );
wc_transaction_query( 'commit' );
WP_CLI::success( 'Initial Post-based EU parcel tiers configured; no postage purchased.' );
