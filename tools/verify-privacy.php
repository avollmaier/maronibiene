<?php
/** Exercise real privacy callbacks with isolated synthetic records and HPOS. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME ) { WP_CLI::error( 'Local test only.' ); }
$assert = static function ( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } WP_CLI::log( 'PASS: ' . $message ); };
$ids = array(); $order = null;
$email = 'privacy-' . strtolower( wp_generate_password( 12, false ) ) . '@example.invalid';
try {
    for ( $index = 0; $index < 57; ++$index ) {
        $type = 0 === $index % 2 ? 'kg_harvest_booking' : 'kg_withdrawal';
        $prefix = 'kg_harvest_booking' === $type ? 'kg_harvest_' : 'kg_withdrawal_';
        $meta = array( $prefix . 'email' => $email, $prefix . 'name' => 'Privacy Prüfname', $prefix . 'message' => 'Synthetischer Klartext 🌰' );
        if ( $index < 55 ) { $meta['kg_privacy_erasure_approved'] = 'yes'; }
        $id = wp_insert_post( array( 'post_type' => $type, 'post_status' => $index > 53 ? 'trash' : 'private', 'post_title' => 'Privacy fixture', 'meta_input' => $meta ), true );
        if ( is_wp_error( $id ) ) { throw new RuntimeException( 'Fixture failed.' ); } $ids[] = $id;
    }
    $other = wp_insert_post( array( 'post_type' => 'kg_withdrawal', 'post_status' => 'private', 'post_title' => 'Other privacy fixture', 'meta_input' => array( 'kg_withdrawal_email' => 'other@example.invalid', 'kg_privacy_erasure_approved' => 'yes' ) ), true );
    if ( is_wp_error( $other ) ) { throw new RuntimeException( 'Other fixture failed.' ); } $ids[] = $other;
    $exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
    $erasers = apply_filters( 'wp_privacy_personal_data_erasers', array() );
    $assert( isset( $exporters['kastaniengold-records'], $erasers['kastaniengold-records'] ), 'custom callbacks registered with WordPress privacy tools' );
    $original_post = $_POST;
    $original_user = get_current_user_id();
    try {
        wp_set_current_user( 0 );
        $_POST = array( 'kg_privacy_erasure_nonce' => wp_create_nonce( 'kg_privacy_erasure_' . $ids[55] ), 'kg_privacy_erasure_approved' => 'yes' );
        wp_update_post( array( 'ID' => $ids[55], 'post_title' => 'Privacy fixture' ) );
        $assert( '' === get_post_meta( $ids[55], 'kg_privacy_erasure_approved', true ), 'valid nonce alone cannot grant erasure approval' );
        $admin = get_user_by( 'login', 'kastaniengold-local' );
        $assert( $admin instanceof WP_User, 'isolated test administrator exists' );
        wp_set_current_user( $admin->ID );
        $_POST['kg_privacy_erasure_nonce'] = 'invalid-fixture-nonce';
        wp_update_post( array( 'ID' => $ids[55], 'post_title' => 'Privacy fixture' ) );
        $assert( '' === get_post_meta( $ids[55], 'kg_privacy_erasure_approved', true ), 'administrator without valid nonce cannot approve erasure' );
        $_POST['kg_privacy_erasure_nonce'] = wp_create_nonce( 'kg_privacy_erasure_' . $ids[55] );
        wp_update_post( array( 'ID' => $ids[55], 'post_title' => 'Privacy fixture' ) );
        $assert( 'yes' === get_post_meta( $ids[55], 'kg_privacy_erasure_approved', true ), 'administrator with valid nonce can approve erasure' );
        unset( $_POST['kg_privacy_erasure_approved'] );
        wp_update_post( array( 'ID' => $ids[55], 'post_title' => 'Privacy fixture' ) );
        $assert( '' === get_post_meta( $ids[55], 'kg_privacy_erasure_approved', true ), 'administrator can revoke unused erasure approval' );
    } finally { $_POST = $original_post; wp_set_current_user( $original_user ); }
    $first = call_user_func( $exporters['kastaniengold-records']['callback'], $email, 1 );
    $second = call_user_func( $exporters['kastaniengold-records']['callback'], $email, 2 );
    $assert( 50 === count( $first['data'] ) && ! $first['done'] && 7 === count( $second['data'] ) && $second['done'], 'export pagination covers private and trash records without skipping' );
    $assert( 57 === count( array_unique( array_column( array_merge( $first['data'], $second['data'] ), 'item_id' ) ) ), 'export has stable unique identifiers' );
    $assert( array() === \Kastaniengold\Core\export_personal_records( 'invalid' )['data'], 'invalid email exports nothing' );
    $erase1 = call_user_func( $erasers['kastaniengold-records']['callback'], $email, 1 );
    $assert( $erase1['items_removed'] && ! $erase1['done'] && $erase1['items_retained'], 'first erase batch removes only approvals and reports review-required records' );
    $erase2 = call_user_func( $erasers['kastaniengold-records']['callback'], $email, 2 );
    $assert( $erase2['items_removed'] && $erase2['done'], 'second erase batch drains remaining approvals without offset skip' );
    $assert( 2 === count( \Kastaniengold\Core\export_personal_records( $email )['data'] ), 'unapproved records remain available for review' );
    $assert( (bool) get_post( $other ), 'another person record never erased' );
    $repeat = \Kastaniengold\Core\erase_personal_records( $email );
    $assert( ! $repeat['items_removed'] && $repeat['done'], 'repeat erasure terminates safely when only retained records remain' );
    if ( class_exists( 'WC_Order' ) ) {
        $order = wc_create_order();
        if ( is_wp_error( $order ) ) { throw new RuntimeException( 'Order fixture failed.' ); }
        $order->set_billing_email( $email );
        $order->update_meta_data( \Kastaniengold\Core\Gifts::ORDER_KEY, array( 'mode' => 'friend', 'card' => true, 'message' => 'Synthetische Karte 🌰', 'sender' => 'Prüfabsender' ) );
        $order->update_meta_data( '_wc_other/kastaniengold/sender', 'Prüfabsender' ); $order->save();
        $export = WC_Privacy_Exporters::order_data_exporter( $email, 1 );
        $assert( str_contains( wp_json_encode( $export, JSON_UNESCAPED_UNICODE ), 'Synthetische Karte 🌰' ), 'native WooCommerce HPOS exporter includes gift text' );
        $allow = static function ( $enabled, $candidate ) use ( $order ) { return $candidate->get_id() === $order->get_id() ? true : $enabled; };
        add_filter( 'woocommerce_privacy_erase_order_personal_data', $allow, 100, 2 );
        try { WC_Privacy_Erasers::order_data_eraser( $email, 1 ); }
        finally { remove_filter( 'woocommerce_privacy_erase_order_personal_data', $allow, 100 ); }
        $fresh = wc_get_order( $order->get_id() );
        $assert( '' === $fresh->get_meta( \Kastaniengold\Core\Gifts::ORDER_KEY ) && '' === $fresh->get_meta( '_wc_other/kastaniengold/sender' ), 'native WooCommerce HPOS erasure removes custom gift metadata' );
    }
    WP_CLI::success( 'Privacy checks passed; synthetic records/order removed.' );
} finally {
    foreach ( $ids as $id ) { if ( get_post( $id ) ) { wp_delete_post( $id, true ); } }
    if ( $order instanceof WC_Order ) { $order->delete( true ); }
}
