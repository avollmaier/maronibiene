<?php
/** Local browser fixture. Deletes only orders explicitly marked as this tool's fixture. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) { WP_CLI::error( 'Unexpected fixture target.' ); }
if ( 'delete' === ( $args[0] ?? '' ) ) {
    $order = wc_get_order( absint( $args[1] ?? 0 ) );
    if ( ! $order || 'yes' !== $order->get_meta( '_kastaniengold_pack_test_fixture' ) ) { WP_CLI::error( 'Refusing to delete an unrelated order.' ); }
    $order->delete( true );
    WP_CLI::success( 'Temporary pack fixture removed.' );
    return;
}
if ( 'create' !== ( $args[0] ?? '' ) ) { WP_CLI::error( 'Use create or delete ID.' ); }
$order = wc_create_order();
$order->set_created_via( 'kastaniengold-local-pack-test' );
$order->set_shipping_first_name( 'Sophie' );
$order->set_shipping_last_name( 'Beispiel' );
$order->set_shipping_address_1( 'Testweg 8' );
$order->set_shipping_postcode( '8010' );
$order->set_shipping_city( 'Graz' );
$order->set_shipping_country( 'AT' );
$order->update_meta_data( '_kastaniengold_pack_test_fixture', 'yes' );
$order->update_meta_data( \Kastaniengold\Core\Gifts::ORDER_KEY, array( 'version' => 1, 'mode' => 'friend', 'card' => true, 'message' => 'Danke <script>alert(1)</script> 🌰', 'sender' => 'Alex & Nina' ) );
$order->add_product( wc_get_product( wc_get_product_id_by_sku( 'KG-V5-geschenkbox' ) ), 2 );
$order->save();
WP_CLI::line( (string) $order->get_id() );
