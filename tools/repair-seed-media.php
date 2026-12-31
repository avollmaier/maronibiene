<?php
/** Restore seed files and update known packaging artwork without replacing media records. */
namespace Maronibiene\Setup;

// Exact WordPress GD exports from the two earlier releases. An editor can
// replace an image in place, so the attachment ID and path alone are not enough.
const PREVIOUS_ARTWORK = array(
    'logo-original' => array( '8810f433f349af2716f0ccc2aa334e5d379e443be4201af724940346774c4e7e' ),
    'bienenzeichen' => array( '911531723325f729ea8505fcd535b81134d0b08e65e4d6360b3f1f608ab9fbe9' ),
    'ernte' => array(
        'b1f6f769e8cf516cb5a85aba070f8cf76f428edce5e4cbbc9e6e13d413dc44f0',
        'f0e5aadb24c58324ff503e9cde57fb0f89ed7109214d227a7a883f0eb482aa11',
    ),
    'bluetenhonig-produkt' => array(
        'cf2eea8e4b4d74b59cdcfb8192475cb97c6c035b16243963cffea08a450b03e8',
        '30f65298689bdf798dae1dcff7c299b8c08f44fe66f3e37bc458550e4aaca7ea',
    ),
    'kastanienhonig-produkt' => array(
        'c83443daf4b0cec92f3b2940c40ac0cf884a91404e2e6bbcabe4482cf7ec8777',
        '40d68152169385194e5115da195375f94cbeea53d17fc8af9e74d1c45343ff29',
    ),
    'honigduo-produkt' => array(
        '226647c78406ff9c7a5f099b30b9785221ff5da92d1f7deec0e33aff8c26ca1b',
        'b25da3d16373a2b4359cd78054b25341f2aa094444947fc47603df2685e8c709',
    ),
    'geschenkbox-produkt' => array(
        '853a90cddc853688a833d9656871f528a66463650f60711aa732c7b25ef3b24a',
        '7e2ca7df9d4e4b063930a9f27e4c5db9c7035ebc31e0f71a984700799f2f6e79',
    ),
);

function render_seed_image( string $source, string $file, string $key ): void {
    if ( 'logo-original' === $key ) {
        if ( ! copy( $source, $file ) ) { \WP_CLI::error( 'Cannot restore original logo.' ); }
        return;
    }
    $editor = wp_get_image_editor( $source );
    if ( is_wp_error( $editor ) ) { \WP_CLI::error( $editor->get_error_message() ); }
    $icon = 'bienenzeichen' === $key;
    $limit = $icon ? 512 : 1600;
    $dimensions = $editor->get_size();
    if ( max( $dimensions['width'], $dimensions['height'] ) > $limit ) {
        $resized = $editor->resize( $limit, $limit, false );
        if ( is_wp_error( $resized ) ) { \WP_CLI::error( $resized->get_error_message() ); }
    }
    if ( ! $icon ) { $editor->set_quality( 85 ); }
    $saved = $editor->save( $file, $icon ? 'image/png' : 'image/webp' );
    if ( is_wp_error( $saved ) ) { \WP_CLI::error( $saved->get_error_message() ); }
}

function repair_seed_media( string $assets ): void {
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $uploads = wp_upload_dir();
    if ( $uploads['error'] ) { \WP_CLI::error( $uploads['error'] ); }
    $media = get_option( 'maronibiene_seed_media', array() );
    $media['bienenzeichen'] = (int) get_option( 'site_icon' );
    $updated = false;
    foreach ( array( 'logo-original.png', 'ernte.png', 'honigduo-produkt.png', 'geschenkbox-produkt.png', 'kastanienhonig-produkt.png', 'bluetenhonig-produkt.png', 'kastanien.png', 'alois.jpg', 'nina.jpg', 'bienenwabe.jpg', 'bienenzeichen.png' ) as $source_name ) {
        $key = pathinfo( $source_name, PATHINFO_FILENAME );
        $id = (int) ( $media[ $key ] ?? 0 );
        if ( ! $id || 'attachment' !== get_post_type( $id ) ) { continue; }
        $relative = get_post_meta( $id, '_wp_attached_file', true );
        // Preserve operator replacements and edited images. Only original seed paths qualify.
        $expected = match ( $key ) {
            'logo-original' => $source_name,
            'bienenzeichen' => 'maronibiene-site-icon.png',
            default => $key . '.webp',
        };
        if ( ! is_string( $relative ) || ! preg_match( '#^[0-9]{4}/[0-9]{2}/' . preg_quote( $expected, '#' ) . '$#', $relative ) ) { continue; }
        $file = trailingslashit( $uploads['basedir'] ) . $relative;
        $metadata = wp_get_attachment_metadata( $id );
        $missing = ! is_file( $file ) || empty( $metadata );
        foreach ( $metadata['sizes'] ?? array() as $size ) {
            if ( ! is_file( dirname( $file ) . '/' . wp_basename( $size['file'] ) ) ) { $missing = true; }
        }
        $replace = isset( PREVIOUS_ARTWORK[ $key ] ) && is_file( $file )
            && in_array( hash_file( 'sha256', $file ), PREVIOUS_ARTWORK[ $key ], true );
        if ( ! $missing && ! $replace ) { continue; }
        if ( 'bienenzeichen' === $key ) {
            foreach ( array( 32, 180, 192, 270 ) as $size ) { add_image_size( 'kg-icon-' . $size, $size, $size, true ); }
        }
        if ( $replace || ! is_file( $file ) ) {
            if ( ! wp_mkdir_p( dirname( $file ) ) ) { \WP_CLI::error( 'Cannot prepare seed media directory: ' . $key ); }
            $temp = dirname( $file ) . '/mb-' . wp_generate_uuid4() . '-' . $expected;
            render_seed_image( $assets . '/' . $source_name, $temp, $key );
            if ( ! wp_getimagesize( $temp ) || ! rename( $temp, $file ) ) {
                wp_delete_file( $temp );
                \WP_CLI::error( 'Cannot publish seed image: ' . $key );
            }
            $updated = true;
        }
        // Metadata alone cannot prove files exist. Regenerate the affected attachment.
        $generated = wp_generate_attachment_metadata( $id, $file );
        if ( empty( $generated['width'] ) ) { \WP_CLI::error( 'Cannot regenerate seed media: ' . $key ); }
        wp_update_attachment_metadata( $id, $generated );
        foreach ( $generated['sizes'] ?? array() as $size ) {
            if ( ! is_file( dirname( $file ) . '/' . wp_basename( $size['file'] ) ) ) { \WP_CLI::error( 'Missing regenerated seed image: ' . $key ); }
        }
        \WP_CLI::log( ( $replace ? 'Updated packaging artwork: ' : 'Restored seed media files: ' ) . $key );
    }
    if ( $updated && function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
}
