<?php
/** Read/remove only declarations created by the local HTTP integration test. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME ) { WP_CLI::error( 'Local test only.' ); }
$action = $args[0] ?? '';
$reference = $args[1] ?? '';
if ( ! in_array( $action, array( 'inspect', 'delete' ), true ) || ! preg_match( '/^KG-HTTP-[a-f0-9]{20}$/', $reference ) ) { WP_CLI::error( 'Invalid fixture arguments.' ); }
$ids = get_posts( array( 'post_type' => 'kg_withdrawal', 'post_status' => 'private', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => 'kg_withdrawal_order_number', 'meta_value' => $reference ) );
$records = array();
foreach ( $ids as $id ) {
    if ( 'http-withdrawal@example.invalid' !== get_post_meta( $id, 'kg_withdrawal_email', true ) ) { WP_CLI::error( 'Unexpected fixture owner.' ); }
    if ( 'delete' === $action ) { wp_delete_post( $id, true ); } else {
        $records[] = array( 'status' => get_post_status( $id ), 'mail' => get_post_meta( $id, 'kg_withdrawal_customer_mail', true ), 'copy' => get_post_meta( $id, 'kg_withdrawal_receipt_copy', true ) );
    }
}
echo wp_json_encode( $records );
