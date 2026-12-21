<?php
/** Restore missing files of known seed attachments without replacing media records. */
namespace Maronibiene\Setup;

function repair_seed_media( string $assets ): void {
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $uploads = wp_upload_dir();
    if ( $uploads['error'] ) { \WP_CLI::error( $uploads['error'] ); }
    $media = get_option( 'maronibiene_seed_media', array() );
    foreach ( array( 'logo-original.png', 'ernte.png', 'honigduo-produkt.png', 'geschenkbox-produkt.png', 'kastanienhonig-produkt.png', 'bluetenhonig-produkt.png', 'kastanien.png', 'alois.jpg', 'nina.jpg', 'bienenwabe.jpg' ) as $source_name ) {
        $key = pathinfo( $source_name, PATHINFO_FILENAME );
        $id = (int) ( $media[ $key ] ?? 0 );
        if ( ! $id || 'attachment' !== get_post_type( $id ) ) { continue; }
        $relative = get_post_meta( $id, '_wp_attached_file', true );
        // Preserve operator replacements and edited images. Only original seed paths qualify.
        $expected = 'logo-original' === $key ? $source_name : $key . '.webp';
        if ( ! is_string( $relative ) || ! preg_match( '#^[0-9]{4}/[0-9]{2}/' . preg_quote( $expected, '#' ) . '$#', $relative ) ) { continue; }
        $file = trailingslashit( $uploads['basedir'] ) . $relative;
        $metadata = wp_get_attachment_metadata( $id );
        $missing = ! is_file( $file ) || empty( $metadata );
        foreach ( $metadata['sizes'] ?? array() as $size ) {
            if ( ! is_file( dirname( $file ) . '/' . wp_basename( $size['file'] ) ) ) { $missing = true; }
        }
        if ( ! $missing ) { continue; }
        if ( ! is_file( $file ) ) {
            if ( ! wp_mkdir_p( dirname( $file ) ) ) { \WP_CLI::error( 'Cannot prepare seed media directory: ' . $key ); }
            $source = $assets . '/' . $source_name;
            if ( 'logo-original' === $key ) {
                if ( ! copy( $source, $file ) ) { \WP_CLI::error( 'Cannot restore original logo.' ); }
            } else {
                $editor = wp_get_image_editor( $source );
                if ( is_wp_error( $editor ) ) { \WP_CLI::error( $editor->get_error_message() ); }
                $dimensions = $editor->get_size();
                if ( $dimensions['width'] > 1600 || $dimensions['height'] > 1600 ) {
                    $resized = $editor->resize( 1600, 1600, false );
                    if ( is_wp_error( $resized ) ) { \WP_CLI::error( $resized->get_error_message() ); }
                }
                $editor->set_quality( 85 );
                $saved = $editor->save( $file, 'image/webp' );
                if ( is_wp_error( $saved ) ) { \WP_CLI::error( $saved->get_error_message() ); }
            }
        }
        // Metadata alone cannot prove files exist. Regenerate the affected attachment.
        $generated = wp_generate_attachment_metadata( $id, $file );
        if ( empty( $generated['width'] ) ) { \WP_CLI::error( 'Cannot regenerate seed media: ' . $key ); }
        wp_update_attachment_metadata( $id, $generated );
        foreach ( $generated['sizes'] ?? array() as $size ) {
            if ( ! is_file( dirname( $file ) . '/' . wp_basename( $size['file'] ) ) ) { \WP_CLI::error( 'Missing regenerated seed image: ' . $key ); }
        }
        \WP_CLI::log( 'Restored seed media files: ' . $key );
    }
}
