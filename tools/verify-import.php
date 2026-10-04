<?php
/** A repeat import must preserve every existing page, product and media record. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME ) {
    WP_CLI::error( 'Unexpected database/environment.' );
}
$snapshot = static function () {
    $ids = get_posts( array( 'post_type' => array( 'page', 'product', 'attachment', 'wp_navigation' ), 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) );
    $records = array();
    foreach ( $ids as $id ) {
        $records[ $id ] = array( get_post( $id )->to_array(), get_post_meta( $id ) );
    }
    return hash( 'sha256', serialize( $records ) );
};
$before = $snapshot();
require __DIR__ . '/seed-site.php';
if ( $before !== $snapshot() ) { WP_CLI::error( 'Repeat import changed existing data.' ); }
$media = get_option( 'kastaniengold_seed_media' );
$original = wp_get_original_image_path( $media['logo-original'] );
if ( hash_file( 'sha256', '/project/design/assets/logo-original.png' ) !== hash_file( 'sha256', $original ) ) { WP_CLI::error( 'Logo differs from original.' ); }
WP_CLI::success( 'Repeat import preserved all existing content, product data and media. Logo matches original bytes.' );
