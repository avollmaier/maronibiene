<?php
/** Confirmed private-customer agricultural VAT; deployment-owned first setup only. */
if ( 'cli' !== PHP_SAPI || ! defined( 'WP_CLI' ) || ! WP_CLI || ! defined( 'KASTANIENGOLD_DEPLOY_INITIALIZING' ) ) { exit( 1 ); }
if ( get_option( 'kastaniengold_initial_tax_seeded' ) ) { return; }
// Never replace an existing merchant tax configuration, including on resume.
$existing_rates = array();
foreach ( array_merge( array( '' ), WC_Tax::get_tax_class_slugs() ) as $tax_class ) {
    $existing_rates = array_merge( $existing_rates, WC_Tax::get_rates_for_tax_class( $tax_class ) );
}
if ( $existing_rates || 'yes' === get_option( 'woocommerce_calc_taxes' ) ) {
    update_option( 'kastaniengold_initial_tax_seeded', 'existing-preserved', false );
    WP_CLI::warning( 'Existing tax configuration preserved.' );
    return;
}
// A stopped first setup must not leave a rate without its matching options.
wc_transaction_query( 'start' );
$rate = WC_Tax::_insert_tax_rate( array(
    'tax_rate_country' => 'AT', 'tax_rate_state' => '', 'tax_rate' => '10.0000',
    'tax_rate_name' => 'Umsatzsteuer', 'tax_rate_priority' => 1,
    'tax_rate_compound' => 0, 'tax_rate_shipping' => 1, 'tax_rate_order' => 0, 'tax_rate_class' => '',
) );
if ( ! $rate ) { WP_CLI::error( 'Unable to create initial VAT rate.' ); }
foreach ( array(
    'woocommerce_default_country' => 'AT',
    'woocommerce_calc_taxes' => 'yes', 'woocommerce_prices_include_tax' => 'yes',
    'woocommerce_tax_based_on' => 'base', 'woocommerce_shipping_tax_class' => '',
    'woocommerce_tax_display_shop' => 'incl', 'woocommerce_tax_display_cart' => 'incl',
) as $key => $value ) { update_option( $key, $value ); }
update_option( 'kastaniengold_initial_tax_seeded', 'agricultural-private-2026-10-04', false );
wc_transaction_query( 'commit' );
WC_Cache_Helper::invalidate_cache_group( 'taxes' );
WP_CLI::success( 'Initial 10% agricultural VAT configured; approved product prices include VAT.' );
