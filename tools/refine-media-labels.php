<?php
/** Replace only known filename-based media labels; retain authored backend descriptions. */
if ( ! defined( 'KASTANIENGOLD_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) ) { WP_CLI::error( 'Unexpected media target.' ); }
require_once __DIR__ . '/media-labels.php';
$media = get_option( 'kastaniengold_seed_media', array() );
$updated = 0;
foreach ( \Kastaniengold\Setup\media_labels() as $key => $label ) {
    if ( empty( $media[ $key ] ) || 'attachment' !== get_post_type( $media[ $key ] ) ) { continue; }
    $current = get_post_meta( $media[ $key ], '_wp_attachment_image_alt', true );
    if ( $current !== str_replace( '-', ' ', $key ) ) { continue; }
    add_post_meta( $media[ $key ], '_kg_image_alt_before_refinement', $current, true );
    update_post_meta( $media[ $key ], '_wp_attachment_image_alt', $label );
    ++$updated;
}
WP_CLI::success( $updated . ' filename-based image labels replaced; authored alternatives preserved.' );
