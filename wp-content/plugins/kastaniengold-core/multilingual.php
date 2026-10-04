<?php
/** Thin TranslatePress adapters for product names used outside ordinary HTML text nodes. */
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;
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
add_filter( 'wp_get_attachment_image_attributes', static function ( $attrs ) {
    if ( ! empty( $attrs['alt'] ) ) { $attrs['alt'] = translated_product_name( $attrs['alt'] ); }
    return $attrs;
} );
