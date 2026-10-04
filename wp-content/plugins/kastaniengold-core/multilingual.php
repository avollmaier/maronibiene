<?php
/** Thin TranslatePress adapters for text outside ordinary HTML text nodes. */
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;
// Native Unicode emoji avoid WordPress' external s.w.org fallback image CDN.
// Keep text intact in pages, feeds and mail; do not depend on local font coverage.
add_action( 'init', static function () {
    remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
    remove_action( 'embed_head', 'print_emoji_detection_script' );
    remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
    remove_action( 'wp_print_styles', 'print_emoji_styles' );
    remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
    remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
    remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
} );
add_filter( 'wp_resource_hints', static function ( $urls ) {
    return array_values( array_filter( $urls, static function ( $url ) {
        $href = is_array( $url ) ? ( $url['href'] ?? '' ) : $url;
        return 's.w.org' !== wp_parse_url( $href, PHP_URL_HOST );
    } ) );
} );
function translated_product_name( string $name ): string {
    if ( is_admin() || 'en_US' !== determine_locale() || ! function_exists( 'trp_translate' ) ) { return $name; }
    return html_entity_decode( wp_strip_all_tags( trp_translate( esc_html( $name ), null, false ) ), ENT_QUOTES, 'UTF-8' );
}
add_filter( 'woocommerce_product_get_name', __NAMESPACE__ . '\\translated_product_name' );
add_filter( 'woocommerce_product_variation_get_name', __NAMESPACE__ . '\\translated_product_name' );
// TSF owns metadata generation, sanitization, canonical URLs and branding.
// Translate only the text at its documented extension points, before truncation.
foreach ( array( 'the_seo_framework_title_from_custom_field', 'the_seo_framework_title_from_generation', 'the_seo_framework_custom_field_description', 'the_seo_framework_description_excerpt' ) as $hook ) {
    add_filter( $hook, __NAMESPACE__ . '\\translated_product_name' );
}
// Keep native schema generators and all commercial values intact. Translate
// only descriptive text, not URLs, reviews, SKU, amounts or availability.
add_filter( 'woocommerce_structured_data_product', static function ( $markup ) {
    if ( isset( $markup['description'] ) && is_string( $markup['description'] ) ) {
        $markup['description'] = translated_product_name( $markup['description'] );
    }
    return $markup;
} );
add_filter( 'the_seo_framework_schema_graph_data', static function ( $graph ) {
    foreach ( $graph as &$entity ) {
        if ( in_array( 'WebSite', (array) ( $entity['@type'] ?? array() ), true ) && isset( $entity['description'] ) && is_string( $entity['description'] ) ) {
            $entity['description'] = translated_product_name( $entity['description'] );
        }
    }
    unset( $entity );
    return $graph;
} );
add_filter( 'wp_get_attachment_image_attributes', static function ( $attrs ) {
    if ( ! empty( $attrs['alt'] ) ) { $attrs['alt'] = translated_product_name( $attrs['alt'] ); }
    return $attrs;
} );
