<?php
/** Integration checks only in the disposable deployment database. */
if ( 'staging' !== wp_get_environment_type() || 'kg_deploy_test' !== DB_NAME || 'https://deploy-test.example.invalid' !== get_option( 'home' ) ) { WP_CLI::error( 'Isolated deployment test only.' ); }
use Kastaniengold\Core\Post_Shipping;
$assert = static function ( $condition, $message ) { if ( ! $condition ) { WP_CLI::error( $message ); } WP_CLI::log( 'PASS: ' . $message ); };
$api = static function ( $data, $route = 'cart/update-customer' ) {
    $request = new WP_REST_Request( 'POST', '/wc/store/v1/' . $route );
    $request->set_header( 'Nonce', wp_create_nonce( 'wc_store_api' ) );
    $request->set_header( 'Content-Type', 'application/json' );
    $request->set_body( wp_json_encode( $data ) );
    return rest_do_request( $request );
};
$postcodes = array( 'AT'=>'8455','DE'=>'10115','BE'=>'1000','BG'=>'1000','DK'=>'1050','EE'=>'10111','FI'=>'00100','FR'=>'75001','GR'=>'10558','IE'=>'D02 X285','IT'=>'00100','HR'=>'10000','LV'=>'LV-1050','LT'=>'01100','LU'=>'1111','MT'=>'VLT 1117','NL'=>'1012 AB','PL'=>'00-001','PT'=>'1000-001','RO'=>'010011','SE'=>'111 22','SK'=>'811 01','SI'=>'1000','ES'=>'28001','CZ'=>'110 00','HU'=>'1051','CY'=>'1000' );
$address = array( 'first_name'=>'Test','last_name'=>'Beispiel','address_1'=>'Teststraße 1','address_2'=>'','city'=>'Teststadt','state'=>'','country'=>'AT','postcode'=>'8455','phone'=>'' );
try {
    wc_load_cart();
    WC()->cart->empty_cart();
    $jar = wc_get_product_id_by_sku( 'KG-V5-kastanienhonig' );
    WC()->cart->add_to_cart( $jar, 1 );
    foreach ( $postcodes as $country => $postcode ) {
        $shipping = array_merge( $address, array( 'country'=>$country, 'postcode'=>$postcode ) );
        // A Swiss billing address must not be treated as the shipping destination.
        $billing = array_merge( $address, array( 'country'=>'CH', 'postcode'=>'8001', 'email'=>'buyer@example.invalid' ) );
        $response = $api( array( 'shipping_address'=>$shipping,'billing_address'=>$billing ) );
        $assert( 200 === $response->get_status(), 'Store API accepts ' . $country . ': ' . wp_json_encode( $response->get_data()['message'] ?? '' ) );
        $expected = 'AT' === $country ? 5.21 : ( 'DE' === $country ? 12.62 : 16.54 );
        $assert( abs( (float) round( WC()->cart->get_shipping_total() + WC()->cart->get_shipping_tax(), 2 ) - $expected ) < 0.001, 'Server tariff ' . $country );
    }
    foreach ( array( array('AT','12345'),array('DE','1234'),array('ES','35001'),array('ES','38001'),array('ES','51001'),array('FR','97100'),array('FI','22100'),array('DE','27498'),array('DE','78266'),array('IT','23041'),array('IT','22061'),array('GR','63086'),array('CH','8001'),array('GB','SW1A 1AA'),array('AX','22100') ) as $invalid ) {
        $response = $api( array( 'shipping_address'=>array_merge( $address, array( 'country'=>$invalid[0], 'postcode'=>$invalid[1] ) ) ) );
        $assert( $response->get_status() >= 400, 'Store API rejects shipping ' . implode( '/', $invalid ) );
    }
    $api( array( 'shipping_address'=>$address ) );
    $blocked = $api( array( 'shipping_address'=>array_merge($address,array('country'=>'DE','postcode'=>'27498')), 'billing_address'=>array_merge($address,array('email'=>'buyer@example.invalid')), 'payment_method'=>'bacs' ), 'checkout' );
    $assert( $blocked->get_status() >= 400 && str_contains(wp_json_encode($blocked->get_data()),'Postleitzahl'), 'Final Store API checkout rejects an excluded shipping territory' );
    $api( array( 'shipping_address'=>$address ) );
    WC()->cart->empty_cart();
    foreach ( array( 2=>5.21,3=>7.83,6=>7.83,7=>10.47,12=>10.47,13=>15.68,25=>26.15 ) as $quantity=>$cost ) {
        WC()->cart->empty_cart();
        WC()->cart->add_to_cart( $jar, $quantity );
        WC()->cart->calculate_totals();
        $assert( abs( (float) round( WC()->cart->get_shipping_total() + WC()->cart->get_shipping_tax(), 2 ) - $cost ) < 0.001, 'Native tier/multiple packages for ' . $quantity . ' jars' );
    }
    WC()->cart->empty_cart();
    WC()->cart->add_to_cart( wc_get_product_id_by_sku( 'KG-V5-geschenkbox' ), 1 );
    WC()->cart->calculate_totals();
    $assert( abs( (float) round( WC()->cart->get_shipping_total() + WC()->cart->get_shipping_tax(), 2 ) - 7.83 ) < 0.001, 'Gift box reserves four spaces, no double-counted components' );
    WC()->cart->add_to_cart( $jar, 3 );
    WC()->cart->calculate_totals();
    $assert( abs( (float) round( WC()->cart->get_shipping_total() + WC()->cart->get_shipping_tax(), 2 ) - 10.47 ) < 0.001, 'Mixed box/jars moves to PM120' );
    $model = Post_Shipping::defaults();
    $model['jar_kg'] = '1.6';
    $plan = Post_Shipping::plan( array(1=>7), $model, Post_Shipping::tariffs()['AT'] );
    $assert( count($plan) === 2 && max(array_column($plan,'units')) <= 5, 'Gross-weight limit splits parcels' );
    $model['capacity45']='7';
    $assert( ! Post_Shipping::plan(array(1=>1),$model,Post_Shipping::tariffs()['AT']), 'Invalid descending capacities do not yield invented rates' );
    WC()->cart->empty_cart();
    WC()->cart->calculate_totals();
    $assert( 0.0 === (float) round( WC()->cart->get_shipping_total() + WC()->cart->get_shipping_tax(), 2 ), 'Empty cart has no shipping' );
    foreach ( array('kastanienhonig','bluetenhonig','honigduo','geschenkbox') as $slug ) {
        $product = wc_get_product(wc_get_product_id_by_sku('KG-V5-'.$slug));
        $assert( ! str_contains($product->get_short_description(),'unserem Sortiment') && strlen($product->get_description()) > 80, 'Initial editorial product copy: '.$slug );
    }
    update_option('kg_post_shipping_verified',true,false);
    WP_CLI::success('EU Store API validation, billing separation, package tiers, mixed sets, weight limits and initial product copy verified.');
} finally { WC()->cart->empty_cart(); }
