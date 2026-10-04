<?php
/** Local-only, repeatable opt-in for the official Blocks Animation plugin. */
if ( ! defined( 'KASTANIENGOLD_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) ) {
    WP_CLI::error( 'Unexpected animation migration target.' );
}
if ( ! defined( 'BLOCKS_ANIMATION_PATH' ) ) { WP_CLI::error( 'Activate Blocks Animation first.' ); }
$pages = get_option( 'kastaniengold_seed_pages', array() );
$media = get_option( 'kastaniengold_seed_media', array() );
$motion = 'kg-subtle-motion animated fadeIn faster';
foreach ( array( 'honig' => array( 'geschenkbox-produkt', 'alois', 'nina' ), 'geschichte' => array( 'alois', 'nina' ) ) as $slug => $keys ) {
    $post = isset( $pages[ $slug ] ) ? get_post( $pages[ $slug ] ) : null;
    if ( ! $post || 'page' !== $post->post_type ) { WP_CLI::error( 'Missing managed page: ' . $slug ); }
    $ids = array();
    foreach ( $keys as $key ) {
        if ( empty( $media[ $key ] ) ) { WP_CLI::error( 'Missing managed image: ' . $key ); }
        $ids[] = (int) $media[ $key ];
    }
    $changed = false;
    $update = static function ( array $blocks ) use ( &$update, &$changed, $ids, $motion ): array {
        foreach ( $blocks as &$block ) {
            if ( ! empty( $block['innerBlocks'] ) ) { $block['innerBlocks'] = $update( $block['innerBlocks'] ); }
            if ( 'core/image' !== $block['blockName'] || ! in_array( (int) ( $block['attrs']['id'] ?? 0 ), $ids, true ) ) { continue; }
            // Existing custom classes or user-chosen effects remain under editor control.
            if ( ! empty( $block['attrs']['className'] ) ) { continue; }
            $processor = new WP_HTML_Tag_Processor( $block['innerHTML'] );
            if ( ! $processor->next_tag( 'figure' ) ) { continue; }
            $processor->set_attribute( 'class', trim( (string) $processor->get_attribute( 'class' ) . ' ' . $motion ) );
            $block['attrs']['className'] = $motion;
            $block['innerHTML'] = $processor->get_updated_html();
            $block['innerContent'] = array( $block['innerHTML'] );
            $changed = true;
        }
        unset( $block );
        return $blocks;
    };
    $blocks = $update( parse_blocks( $post->post_content ) );
    if ( ! $changed ) { continue; }
    if ( ! metadata_exists( 'post', $post->ID, '_kg_content_before_animation' ) ) {
        add_post_meta( $post->ID, '_kg_content_before_animation', wp_slash( $post->post_content ), true );
    }
    $result = wp_update_post( array( 'ID' => $post->ID, 'post_content' => wp_slash( serialize_blocks( $blocks ) ) ), true );
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
    WP_CLI::log( 'Enabled subtle image animations: ' . $slug );
}
WP_CLI::success( 'Animation choices saved; custom content preserved.' );
