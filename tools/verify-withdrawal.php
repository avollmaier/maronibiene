<?php
/** Exercise receipt persistence and mail outcomes on the isolated local site. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME ) { WP_CLI::error( 'Local test only.' ); }
$ids = array();
$orders = array();
$assert = static function ( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } WP_CLI::log( 'PASS: ' . $message ); };
$capture = array();
$mail = static function ( $result, $attributes ) use ( &$capture ) { $capture[] = $attributes; return true; };
add_filter( 'pre_wp_mail', $mail, 100, 2 );
try {
    $_SERVER['REMOTE_ADDR'] = 'kg-withdrawal-test-' . wp_generate_uuid4();
    $data = array( 'name' => 'Lokaler Prüfname', 'email' => 'withdrawal-' . wp_generate_uuid4() . '@example.invalid', 'order_number' => 'Rechnung TEST-42', 'message' => "Ich widerrufe nur Artikel A, 1 Stück.\n<script>kein HTML</script>" );
    foreach ( array( array( 'message' => str_repeat( 'ä', 1001 ) ), array( 'name' => str_repeat( 'a', 121 ) ), array( 'email' => 'invalid' ), array( 'order_number' => '' ), array( 'name' => array( 'not scalar' ) ) ) as $invalid ) {
        $assert( is_wp_error( \Kastaniengold\Core\receive_withdrawal( array_merge( $data, $invalid ) ) ), 'invalid declaration rejected without receipt' );
    }
    $receipt = \Kastaniengold\Core\receive_withdrawal( $data );
    $assert( is_array( $receipt ), 'contract reference accepted without matching WooCommerce order' );
    $ids[] = $receipt['id'];
    $assert( 'private' === get_post_status( $receipt['id'] ), 'declaration stored privately' );
    $assert( 'no' === get_post_meta( $receipt['id'], 'kg_withdrawal_order_matched', true ), 'unmatched contract flagged for manual review' );
    $copy = get_post_meta( $receipt['id'], 'kg_withdrawal_receipt_copy', true );
    $assert( str_contains( $copy, 'Artikel A, 1 Stück' ) && ! str_contains( $copy, '<script>' ), 'partial withdrawal and safe plain text retained' );
    $assert( preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', get_post_meta( $receipt['id'], 'kg_withdrawal_received_utc', true ) ), 'UTC receipt timestamp persisted' );
    $assert( 2 === count( $capture ) && $copy === $capture[0]['message'] && $copy === $capture[1]['message'], 'customer and operator receive same complete receipt' );
    $repeated = \Kastaniengold\Core\receive_withdrawal( $data );
    $assert( $repeated['id'] === $receipt['id'] && 2 === count( $capture ), 'exact replay reuses receipt without additional storage or mail' );
    $assert( str_contains( $copy, 'Eingangs-ID: ' . $receipt['id'] ), 'confirmation includes receipt identifier' );
    if ( function_exists( 'wc_create_order' ) ) {
        $order = wc_create_order();
        if ( is_wp_error( $order ) ) { throw new RuntimeException( 'Could not create synthetic order' ); }
        $orders[] = $order;
        $order->set_billing_email( $data['email'] );
        $order->save();
        $before = $order->get_status();
        $matched = \Kastaniengold\Core\receive_withdrawal( array_merge( $data, array( 'order_number' => (string) $order->get_id() ) ) );
        $assert( is_array( $matched ), 'declaration accepts actual HPOS order reference' );
        $ids[] = $matched['id'];
        $assert( 'yes' === get_post_meta( $matched['id'], 'kg_withdrawal_order_matched', true ), 'HPOS billing email supports internal matching' );
        $assert( $before === wc_get_order( $order->get_id() )->get_status(), 'declaration never cancels or refunds order automatically' );
    }
    remove_filter( 'pre_wp_mail', $mail, 100 );
    $failure = static fn() => false;
    add_filter( 'pre_wp_mail', $failure, 100 );
    try {
        $failed = \Kastaniengold\Core\receive_withdrawal( array_merge( $data, array( 'email' => 'mail-failure-' . wp_generate_uuid4() . '@example.invalid' ) ) );
        $assert( is_array( $failed ), 'mail failure does not discard received declaration' );
        $ids[] = $failed['id'];
        $assert( false === $failed['sent'] && 'failed' === get_post_meta( $failed['id'], 'kg_withdrawal_customer_mail', true ), 'mail failure tracked without false success' );
        $_GET['ruecktritt'] = 'mailfehler';
        $assert( str_contains( do_shortcode( '[kastaniengold_withdrawal]' ), 'ist gespeichert' ), 'mail failure notice distinguishes storage from sending' );
        unset( $_GET['ruecktritt'] );
    } finally { remove_filter( 'pre_wp_mail', $failure, 100 ); }
    $type = get_post_type_object( 'kg_withdrawal' );
    $assert( 'manage_options' === $type->cap->read_post, 'receipt access restricted to administrators' );
    WP_CLI::success( 'Withdrawal checks passed. No real email or payment; test receipts removed.' );
} finally {
    remove_filter( 'pre_wp_mail', $mail, 100 );
    foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
    foreach ( $orders as $order ) { $order->delete( true ); }
}
