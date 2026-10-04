<?php
/** Read-only plugin wiring audit; deliberately never exports credentials/settings. */
$local = 'local' === wp_get_environment_type() && 'kastaniengold_local' === DB_NAME && 'http://localhost:8080' === get_option( 'home' );
$restore = 'staging' === wp_get_environment_type() && 'kastaniengold_restore' === DB_NAME && 'http://localhost:8091' === get_option( 'home' );
if ( 'db' !== DB_HOST || ( ! $local && ! $restore ) ) { WP_CLI::error( 'Unexpected audit environment.' ); }
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$expected = array(
    'woocommerce/woocommerce.php' => '11.1.2',
    'woocommerce-payments/woocommerce-payments.php' => '11.1.0',
    'woocommerce-paypal-payments/woocommerce-paypal-payments.php' => '4.1.3',
    'autodescription/autodescription.php' => '5.1.4',
    'blocks-animation/blocks-animation.php' => '3.2.7',
    'kastaniengold-core/kastaniengold-core.php' => '0.5.10',
    'translatepress-multilingual/index.php' => '3.3.7',
);
$report = array();
foreach ( $expected as $file => $version ) {
    if ( ! is_plugin_active( $file ) ) { WP_CLI::error( 'Required plugin inactive: ' . $file ); }
    $data = get_plugin_data( WP_PLUGIN_DIR . '/' . $file, false, false );
    if ( $data['Version'] !== $version ) { WP_CLI::error( 'Version differs from verified baseline: ' . $file ); }
    if ( $data['RequiresPHP'] && version_compare( PHP_VERSION, $data['RequiresPHP'], '<' ) ) { WP_CLI::error( 'PHP requirement not met: ' . $file ); }
    if ( $data['RequiresWP'] && version_compare( get_bloginfo( 'version' ), $data['RequiresWP'], '<' ) ) { WP_CLI::error( 'WordPress requirement not met: ' . $file ); }
    $report[ $file ] = array( 'version' => $version, 'active' => true );
}
foreach ( array( 'kastaniengold-core/kastaniengold-core.php', 'woocommerce-payments/woocommerce-payments.php', 'woocommerce-paypal-payments/woocommerce-paypal-payments.php' ) as $file ) {
    $features = \Automattic\WooCommerce\Utilities\FeaturesUtil::get_compatible_features_for_plugin( $file );
    if ( ! in_array( 'custom_order_tables', $features['compatible'], true ) ) { WP_CLI::error( 'HPOS compatibility not declared: ' . $file ); }
    $report[ $file ]['hpos_declared'] = true;
    $report[ $file ]['checkout_blocks_declared'] = in_array( 'cart_checkout_blocks', $features['compatible'], true );
}
foreach ( array( 'cart', 'checkout' ) as $type ) {
    if ( ! has_block( 'woocommerce/' . $type, wc_get_page_id( $type ) ) ) { WP_CLI::error( 'Native WooCommerce block missing: ' . $type ); }
}
$gateways = WC()->payment_gateways()->payment_gateways();
foreach ( array( 'woocommerce_payments', 'woocommerce_payments_klarna', 'ppcp-gateway' ) as $id ) {
    if ( ! isset( $gateways[ $id ] ) ) { WP_CLI::error( 'Official payment gateway not registered: ' . $id ); }
}
$registry = \Automattic\WooCommerce\Blocks\Package::container()->get( \Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry::class );
if ( ! $registry->get_all_registered() ) { $registry->initialize(); }
if ( ! $registry->is_registered( 'ppcp-gateway' ) ) { WP_CLI::error( 'PayPal Checkout Block integration missing.' ); }
$payments = array();
foreach ( array( 'woocommerce_payments', 'woocommerce_payments_klarna', 'ppcp-gateway' ) as $id ) {
    $payments[ $id ] = array( 'registered' => true, 'enabled' => 'yes' === $gateways[ $id ]->enabled, 'available' => $gateways[ $id ]->is_available() );
}
echo wp_json_encode( array( 'plugins' => $report, 'native_cart_checkout' => true, 'hpos_enabled' => \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled(), 'payment_gateways' => $payments, 'provider_transactions_verified' => false, 'note' => 'Registration/compatibility are not merchant onboarding or a successful provider payment.' ), JSON_PRETTY_PRINT ) . "\n";
