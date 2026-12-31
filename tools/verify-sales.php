<?php
/** Synthetic orders in a disposable deployment database only. */
use function Maronibiene\Core\Analytics\{country, country_from_file, sales_orders, sales_summary, sales_period};
use const Maronibiene\Core\Analytics\COUNTRY_BASE;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! (
    ( 'kg_deploy_test' === DB_NAME && 'https://deploy-test.example.invalid' === get_option( 'home' ) ) ||
    ( 'mb_tracking_test' === DB_NAME && 'http://localhost:8097' === get_option( 'home' ) )
) ) { exit( 1 ); }
require_once WP_PLUGIN_DIR . '/maronibiene-core/analytics/sales-data.php';
add_filter( 'pre_wp_mail', '__return_true' );
$assert = static function ( $condition, $message ) {
    if ( ! $condition ) { WP_CLI::error( $message ); }
};
$assert( 'AT' === country_from_file( COUNTRY_BASE, '194.232.104.150' ), 'Bundled country lookup failed.' );
$assert( country_from_file( COUNTRY_BASE, '2001:4860:4860::8888' ) && wp_next_scheduled( 'mb_country_refresh' ), 'IPv6 lookup or refresh missing.' );
$_SERVER['HTTP_X_REAL_IP'] = '127.0.0.1';
$assert( '' === country(), 'Local address should not be attributed.' );
$assert( ! sales_period( array( 'from' => '2025-02-29', 'to' => '2025-03-01' ) ), 'Invalid dates accepted.' );
list( $from, $to ) = sales_period( array( 'days' => 7 ) );
$honey = wc_get_product_id_by_sku( 'MB-kastanienhonig' );
$duo = wc_get_product_id_by_sku( 'MB-honigduo' );
$place = static function ( $date, $buyer, $items, $country = 'AT', $paid = true ) {
    $order = wc_create_order();
    $order->set_currency( 'EUR' );
    $order->set_billing_email( $buyer . '@example.invalid' );
    $order->set_shipping_country( $country );
    foreach ( $items as $item ) {
        list( $id, $quantity, $value ) = $item;
        $line = new WC_Order_Item_Product();
        $line->set_product( wc_get_product( $id ) );
        $line->set_quantity( $quantity );
        $line->set_subtotal( $value );
        $line->set_total( $value );
        if ( ! empty( $item[3] ) ) { $line->add_meta_data( '_maronibiene_parent_cart_key', 'test-parent' ); }
        $order->add_item( $line );
    }
    $order->calculate_totals( false );
    if ( $paid ) {
        $order->set_status( 'processing' );
        $order->set_date_paid( $date->getTimestamp() );
    }
    $order->save();
    return $order;
};
$place( $from, 'first', array( array( $honey, 2, 16 ) ) );
$place( $from->modify( '+2 days' ), 'first', array( array( $honey, 1, 8 ), array( $duo, 1, 16 ), array( $honey, 1, 0, true ) ) );
$partial = $place( $to, 'second', array( array( $honey, 4, 32 ) ), 'DE' );
$refunded = $place( $to, 'third', array( array( $honey, 2, 16 ) ) );
$place( $to, 'unpaid', array( array( $honey, 2, 16 ) ), 'AT', false );
$place( $from->modify( '-1 second' ), 'previous', array( array( $honey, 1, 8 ) ) );
$partial_back = wc_create_refund( array(
    'order_id' => $partial->get_id(), 'amount' => 8, 'refund_payment' => false,
    'line_items' => array( array_key_first( $partial->get_items() ) => array( 'qty' => 1, 'refund_total' => '8' ) ),
) );
$full_back = wc_create_refund( array( 'order_id' => $refunded->get_id(), 'amount' => 16, 'refund_payment' => false ) );
$assert( ! is_wp_error( $partial_back ) && ! is_wp_error( $full_back ), 'Test refunds failed.' );
$report = sales_summary( sales_orders( $from, $to ), 'Y-m-d' );
$assert( 6400 === $report['sales'] && 2400 === $report['refunds'], 'Sales or refunds inconsistent.' );
$assert( 3 === $report['orders'] && 7 === $report['units'] && 2 === $report['buyers'] && 1 === $report['returning'], 'Order, bundle or buyer counts inconsistent.' );
$assert( 6 === $report['products'][ $honey ]['units'] && 2 === $report['products'][ $honey ]['buyers'] && 4800 === $report['products'][ $honey ]['sales'], 'Average units or product value inconsistent.' );
$assert( 2400 === $report['countries']['DE']['sales'] && array_sum( $report['timeline'] ) === 6400, 'Country or daily breakdown inconsistent.' );
WP_CLI::success( 'Local GeoIP, date boundaries, paid sales, repeat guests, bundles and refunds verified.' );
