<?php
/** One explicitly marked HPOS fixture so backup verification includes an order. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) { WP_CLI::error( 'Unexpected fixture target.' ); }
add_filter( 'pre_wp_mail', '__return_true' );
$action = $args[0] ?? '';
if ( 'create' === $action ) {
    $order = wc_create_order();
    if ( is_wp_error( $order ) ) { WP_CLI::error( $order->get_error_message() ); }
    $order->set_created_via( 'kastaniengold-restore-fixture' );
    $order->set_billing_email( 'restore-order@example.invalid' );
    $order->set_billing_first_name( 'Restore-Test' );
    $order->set_currency( 'EUR' );
    $order->set_total( '2.80' );
    $order->update_meta_data( '_kg_restore_fixture', 'yes' );
    $order->update_meta_data( '_kastaniengold_gift', array( 'version' => 1, 'mode' => 'self', 'card' => true, 'message' => 'Wiederherstellung 🌰', 'sender' => 'Test' ) );
    $order->save();
    echo $order->get_id();
    return;
}
if ( 'delete' === $action ) {
    $order = wc_get_order( absint( $args[1] ?? 0 ) );
    if ( ! $order || 'yes' !== $order->get_meta( '_kg_restore_fixture' ) || 'kastaniengold-restore-fixture' !== $order->get_created_via() ) { WP_CLI::error( 'Not our restore fixture; deletion refused.' ); }
    $order->delete( true );
    return;
}
WP_CLI::error( 'Unknown fixture action.' );
