<?php
/** Thin TranslatePress adapters for text outside ordinary HTML text nodes. */
namespace Maronibiene\Core;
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
// WooCommerce continues to own offers, reviews and availability. Use the same
// editable description in search results and product JSON-LD.
add_filter( 'woocommerce_structured_data_product', static function ( $markup, $product ) {
    if ( $product->get_meta( '_maronibiene_group' ) ) {
        $description = get_post_meta( $product->get_id(), '_genesis_description', true );
        if ( is_string( $description ) && '' !== trim( $description ) ) {
            $markup['description'] = wp_strip_all_tags( $description );
        }
        if ( empty( $markup['brand'] ) ) {
            $markup['brand'] = array( '@type' => 'Brand', 'name' => get_bloginfo( 'name' ) );
        }
        if ( in_array( $product->get_sku(), array( 'MB-kastanienhonig', 'MB-bluetenhonig' ), true ) ) {
            $markup['countryOfOrigin'] = array( '@type' => 'Country', 'name' => translated_product_name( 'Österreich' ) );
        }
        $net = (float) $product->get_meta( '_maronibiene_net_kg' );
        if ( $net > 0 && empty( $markup['additionalProperty'] ) ) {
            $markup['additionalProperty'] = array( array(
                '@type' => 'PropertyValue', 'name' => translated_product_name( 'Honigfüllmenge' ),
                'value' => $net, 'unitCode' => 'KGM',
            ) );
        }
    }
    if ( isset( $markup['description'] ) && is_string( $markup['description'] ) ) {
        $markup['description'] = translated_product_name( $markup['description'] );
    }
    return $markup;
}, 10, 2 );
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
// Social previews read raw attachment metadata rather than the HTML img tag.
function translated_social_images( array $images ): array {
    foreach ( $images as $key => $image ) {
        if ( ! empty( $image['alt'] ) ) {
            $images[ $key ]['alt'] = translated_product_name( $image['alt'] );
        }
    }
    return $images;
}
add_filter( 'the_seo_framework_custom_image_details', __NAMESPACE__ . '\\translated_social_images' );
add_filter( 'the_seo_framework_generated_image_details', __NAMESPACE__ . '\\translated_social_images' );

// Free TranslatePress exposes language URLs but does not add them to TSF's
// optimized sitemap. Reuse both plugins' native URL and indexability rules.
add_filter( 'the_seo_framework_sitemap_additional_urls', static function ( $urls ) {
    if ( ! class_exists( 'TRP_Translate_Press' ) || ! class_exists( '\The_SEO_Framework\Sitemap\Utils' ) || ! function_exists( 'wc_get_page_id' ) ) { return $urls; }
    $settings = get_option( 'trp_settings', array() );
    $languages = array_diff( $settings['publish-languages'] ?? array(), array( $settings['default-language'] ?? 'de_AT' ) );
    if ( ! $languages ) { return $urls; }
    $converter = \TRP_Translate_Press::get_trp_instance()->get_component( 'url_converter' );
    $excluded = array_filter( array( wc_get_page_id( 'cart' ), wc_get_page_id( 'checkout' ), wc_get_page_id( 'myaccount' ) ), static fn( $id ) => $id > 0 );
    // The static front page is special. Its base URL has no post slug and
    // TranslatePress can leave that bare root unchanged during sitemap output.
    $front = (int) get_option( 'page_on_front' );
    if ( $front && 'page' === get_option( 'show_on_front' ) && 'publish' === get_post_status( $front )
        && ! get_post_field( 'post_password', $front ) && \The_SEO_Framework\Sitemap\Utils::is_post_included_in_sitemap( $front ) ) {
        $excluded[] = $front;
        foreach ( $languages as $language ) {
            $slug = $settings['url-slugs'][ $language ] ?? '';
            if ( $slug ) { $urls[ home_url( '/' . $slug . '/' ) ] = array( 'lastmod' => get_post_field( 'post_modified_gmt', $front ) ); }
        }
    }
    foreach ( get_posts( array( 'post_type' => array( 'page', 'product' ), 'post_status' => 'publish', 'has_password' => false, 'numberposts' => -1, 'post__not_in' => $excluded ) ) as $post ) {
        if ( ! \The_SEO_Framework\Sitemap\Utils::is_post_included_in_sitemap( $post->ID ) ) { continue; }
        $permalink = get_permalink( $post );
        foreach ( $languages as $language ) {
            $url = $converter->get_url_for_language( $language, $permalink, '' );
            if ( $url && $url !== $permalink ) { $urls[ $url ] = array( 'lastmod' => $post->post_modified_gmt ); }
        }
    }
    return $urls;
} );
