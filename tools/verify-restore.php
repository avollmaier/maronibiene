<?php
/** Read-only fingerprints for the local backup/recovery rehearsal. */
$source = 'local' === wp_get_environment_type() && 'kastaniengold_local' === DB_NAME && 'http://localhost:8080' === get_option( 'home' );
$target = 'staging' === wp_get_environment_type() && 'kastaniengold_restore' === DB_NAME && 'http://localhost:8091' === get_option( 'home' );
if ( 'db' !== DB_HOST || ( ! $source && ! $target ) ) { WP_CLI::error( 'Unexpected recovery target.' ); }
if ( ! function_exists( 'wc_get_orders' ) ) { WP_CLI::error( 'WooCommerce required.' ); }
$normalize = static function ( $value ) use ( &$normalize ) {
    if ( is_string( $value ) ) { return str_replace( get_option( 'home' ), '__KG_ORIGIN__', $value ); }
    if ( is_array( $value ) ) {
        foreach ( $value as $key => $item ) { $value[ $key ] = $normalize( $item ); }
    }
    return $value;
};
$records = array();
$types = array( 'page', 'product', 'attachment', 'wp_navigation', 'kg_harvest_slot', 'kg_harvest_booking', 'kg_withdrawal' );
$ids = get_posts( array( 'post_type' => $types, 'post_status' => array_keys( get_post_stati() ), 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) );
foreach ( $ids as $id ) {
    $post = get_post( $id )->to_array();
    // GUIDs are deliberately not changed when moving WordPress to a new origin.
    unset( $post['guid'] );
    $records[ $id ] = array( $post, get_post_meta( $id ) );
}
$orders = array();
for ( $page = 1; ; ++$page ) {
    $batch = wc_get_orders( array( 'limit' => 100, 'page' => $page, 'orderby' => 'ID', 'order' => 'ASC', 'type' => array( 'shop_order', 'shop_order_refund' ) ) );
    foreach ( $batch as $order ) { $orders[ $order->get_id() ] = $order->get_data(); }
    if ( count( $batch ) < 100 ) { break; }
}
$uploads = wp_get_upload_dir()['basedir'];
$files = array();
if ( is_dir( $uploads ) ) {
    foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $uploads, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
        if ( $file->isFile() ) { $files[ substr( $file->getPathname(), strlen( $uploads ) + 1 ) ] = hash_file( 'sha256', $file->getPathname() ); }
    }
}
ksort( $files );
$settings = array();
foreach ( array( 'kastaniengold_seed_pages', 'kastaniengold_seed_media', 'woocommerce_currency', 'woocommerce_custom_orders_table_enabled', 'woocommerce_allowed_countries', 'woocommerce_specific_allowed_countries', 'site_icon', 'autodescription-site-settings', 'trp_settings', 'trp_language_switcher_settings', 'woocommerce_feature_order_attribution_enabled' ) as $name ) { $settings[ $name ] = get_option( $name ); }
$dictionary = array();
if ( class_exists( 'TRP_Translate_Press' ) ) {
    $map = json_decode( file_get_contents( __DIR__ . '/english-translations.json' ), true, 512, JSON_THROW_ON_ERROR );
    $query = TRP_Translate_Press::get_trp_instance()->get_component( 'query' );
    foreach ( $query->get_existing_translations( array_keys( $map ), 'en_US' ) as $original => $row ) {
        $dictionary[ $normalize( $original ) ] = $normalize( (array) $row );
    }
    ksort( $dictionary );
}
echo wp_json_encode( array(
    'wordpress' => get_bloginfo( 'version' ),
    'woocommerce' => WC_VERSION,
    'content_records' => count( $records ),
    'content_hash' => hash( 'sha256', wp_json_encode( $normalize( $records ) ) ),
    'orders' => count( $orders ),
    'order_hash' => hash( 'sha256', wp_json_encode( $normalize( $orders ) ) ),
    'upload_files' => count( $files ),
    'upload_hash' => hash( 'sha256', wp_json_encode( $files ) ),
    'settings_hash' => hash( 'sha256', wp_json_encode( $normalize( $settings ) ) ),
    'english_seed_entries' => count( $dictionary ),
    'english_seed_hash' => hash( 'sha256', wp_json_encode( $dictionary ) ),
), JSON_PRETTY_PRINT ) . "\n";
