<?php
/** Isolated local HTTP booking fixture, never changes existing dates. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST ) { WP_CLI::error( 'Local fixture only.' ); }
$action = $args[0] ?? '';
$id = (int) ( $args[1] ?? 0 );
if ( 'create' === $action ) {
    $id = wp_insert_post( array( 'post_type' => 'kg_harvest_slot', 'post_status' => 'publish', 'post_title' => 'HTTP-Test Sammeltag', 'post_content' => 'Temporärer automatischer Prüftermin.', 'meta_input' => array( '_kg_http_test' => 'yes', 'kg_harvest_start' => wp_date( 'Y-m-d\TH:i', time() + 3 * DAY_IN_SECONDS ), 'kg_harvest_capacity' => 2, 'kg_harvest_location' => 'HTTP-Testtreffpunkt' ) ), true );
    if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
    echo wp_json_encode( $id ); return;
}
if ( ! $id || 'yes' !== get_post_meta( $id, '_kg_http_test', true ) || 'kg_harvest_slot' !== get_post_type( $id ) ) { WP_CLI::error( 'Unowned fixture refused.' ); }
$bookings = get_posts( array( 'post_type' => 'kg_harvest_booking', 'post_status' => 'private', 'numberposts' => -1, 'meta_key' => 'kg_harvest_slot_id', 'meta_value' => $id ) );
if ( 'inspect' === $action ) {
    echo wp_json_encode( array_map( static fn( $booking ) => array( 'people' => (int) get_post_meta( $booking->ID, 'kg_harvest_people', true ), 'status' => $booking->post_status, 'mail' => get_post_meta( $booking->ID, 'kg_harvest_participant_mail', true ) ), $bookings ) ); return;
}
if ( 'delete' === $action ) {
    foreach ( $bookings as $booking ) { wp_delete_post( $booking->ID, true ); }
    wp_delete_post( $id, true ); echo 'true'; return;
}
WP_CLI::error( 'Unknown fixture action.' );
