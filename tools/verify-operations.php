<?php
/** Local integration checks for shipping, legal pages, withdrawal and harvest booking. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME ) { WP_CLI::error( 'Local test only.' ); }
global $wpdb;
$assert = static function ( $condition, $message ) { if ( ! $condition ) { WP_CLI::error( 'FAIL: ' . $message ); } WP_CLI::log( 'PASS: ' . $message ); };

$assert( is_plugin_active( 'woocommerce-payments/woocommerce-payments.php' ), 'WooPayments plugin active' );
$assert( is_plugin_active( 'woocommerce-paypal-payments/woocommerce-paypal-payments.php' ), 'official PayPal Payments plugin active' );
$assert( ! array_diff( array( 'AT', 'DE' ), get_option( 'woocommerce_specific_ship_to_countries' ) ) && ! array_diff( get_option( 'woocommerce_specific_ship_to_countries' ), \Kastaniengold\Core\Post_Shipping::countries() ), 'configured EU shipping countries preserve merchant settings' );
$countries = array();
foreach ( WC_Shipping_Zones::get_zones() as $zone ) { foreach ( $zone['zone_locations'] as $location ) { if ( 'country' === $location->type ) { $countries[] = $location->code; } } }
$assert( in_array( 'AT', $countries, true ) && in_array( 'DE', $countries, true ), 'native WooCommerce zones cover AT and DE' );
foreach ( array( 'impressum', 'datenschutz', 'versand-zahlung', 'widerruf' ) as $slug ) { $assert( (bool) get_page_by_path( $slug, OBJECT, 'page' ), 'published policy page: ' . $slug ); }
foreach ( array( 'impressum', 'datenschutz', 'widerruf' ) as $slug ) { $assert( str_contains( get_page_by_path( $slug, OBJECT, 'page' )->post_content, 'mailto:alois.vollm@gmail.com' ), 'confirmed public contact present: ' . $slug ); }
$assert( shortcode_exists( 'kastaniengold_booking' ) && shortcode_exists( 'kastaniengold_withdrawal' ), 'booking and electronic withdrawal forms registered' );
$booking_type = get_post_type_object( 'kg_harvest_booking' );
$assert( 'manage_options' === $booking_type->cap->read_post && 'do_not_allow' === $booking_type->cap->create_posts, 'registration administration is restricted and manual creation disabled' );

$slot_id = wp_insert_post( array( 'post_type' => 'kg_harvest_slot', 'post_status' => 'publish', 'post_title' => 'Automatischer Prüftermin' ), true );
if ( is_wp_error( $slot_id ) ) { WP_CLI::error( $slot_id->get_error_message() ); }
register_shutdown_function( static function () use ( $slot_id ) {
    foreach ( get_posts( array( 'post_type' => 'kg_harvest_booking', 'post_status' => array( 'private', 'trash' ), 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => 'kg_harvest_slot_id', 'meta_value' => $slot_id ) ) as $id ) { wp_delete_post( $id, true ); }
    wp_delete_post( $slot_id, true );
} );
update_post_meta( $slot_id, 'kg_harvest_start', wp_date( 'Y-m-d\TH:i', time() + DAY_IN_SECONDS ) );
update_post_meta( $slot_id, 'kg_harvest_capacity', 2 );
update_post_meta( $slot_id, 'kg_harvest_location', 'Testtreffpunkt' );
$assert( \Kastaniengold\Core\harvest_slot_available( $slot_id, 2 ), 'future slot exposes exact capacity' );
$expected_start = \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', get_post_meta( $slot_id, 'kg_harvest_start', true ), wp_timezone() );
$assert( $expected_start->getTimestamp() === \Kastaniengold\Core\harvest_start_timestamp( $slot_id ), 'slot timestamp uses actual site timezone' );
$html = do_shortcode( '[kastaniengold_booking]' );
$assert( str_contains( $html, 'Automatischer Prüftermin' ) || str_contains( $html, 'Testtreffpunkt' ), 'booking form renders published slot' );
$data = array( 'people' => 2, 'name' => 'Prüfanmeldung', 'email' => 'booking@example.invalid', 'phone' => '', 'consent' => '1' );
// A separate database connection represents a simultaneous reservation request.
$other = new wpdb( DB_USER, DB_PASSWORD, DB_NAME, DB_HOST );
$lock = 'kg_harvest_' . md5( DB_NAME . ':' . $wpdb->prefix . ':' . $slot_id );
$assert( '1' === (string) $other->get_var( $other->prepare( 'SELECT GET_LOCK(%s, %d)', $lock, 1 ) ), 'second connection holds slot lock' );
try {
    $busy = \Kastaniengold\Core\create_harvest_booking( $slot_id, $data );
    $assert( is_wp_error( $busy ) && 'kg_booking_busy' === $busy->get_error_code(), 'simultaneous request cannot bypass slot lock' );
    $assert( 0 === \Kastaniengold\Core\harvest_reserved( $slot_id ), 'blocked request creates no reservation' );
} finally {
    $other->get_var( $other->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
    $other->close();
}
foreach ( array( -1, 0, 9, '1.5', 'abc' ) as $invalid ) {
    $assert( is_wp_error( \Kastaniengold\Core\create_harvest_booking( $slot_id, array_merge( $data, array( 'people' => $invalid ) ) ) ), 'invalid person count rejected: ' . $invalid );
}
$booking_id = \Kastaniengold\Core\create_harvest_booking( $slot_id, $data );
$assert( is_int( $booking_id ) && $booking_id > 0, 'actual reservation service creates private booking' );
update_post_meta( $slot_id, 'kg_harvest_capacity', 4 );
$duplicate = \Kastaniengold\Core\create_harvest_booking( $slot_id, $data );
$assert( is_wp_error( $duplicate ) && 'kg_booking_duplicate' === $duplicate->get_error_code(), 'repeat registration does not consume additional places' );
update_post_meta( $slot_id, 'kg_harvest_capacity', 2 );
$assert( ! \Kastaniengold\Core\harvest_slot_available( $slot_id ), 'full slot is no longer bookable' );
$assert( is_wp_error( \Kastaniengold\Core\create_harvest_booking( $slot_id, array_merge( $data, array( 'email' => 'second@example.invalid' ) ) ) ), 'second reservation cannot exceed capacity' );
$_GET['anmeldung'] = 'erhalten';
$assert( str_contains( do_shortcode( '[kastaniengold_booking]' ), 'kg-booking-success' ), 'confirmation remains visible after last places booked' );
unset( $_GET['anmeldung'] );
wp_trash_post( $booking_id );
$assert( \Kastaniengold\Core\harvest_slot_available( $slot_id, 2 ), 'cancelled registration releases capacity' );
wp_delete_post( $booking_id, true ); wp_delete_post( $slot_id, true );
WP_CLI::success( 'Operations checks passed; temporary slot and registration removed.' );
