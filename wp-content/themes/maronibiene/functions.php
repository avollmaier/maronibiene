<?php
/** Presentation assets only. Business rules belong to maronibiene-core. */
defined( 'ABSPATH' ) || exit;
// Operator request: omit WordPress' additional skip-to-content link.
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_block_template_skip_link' );
remove_action( 'wp_footer', 'the_block_template_skip_link' );
// Some de_AT core catalogues return the generic "de" HTML language label.
// Preserve every other language/direction attribute and expose our actual region.
add_filter( 'language_attributes', static function ( $attributes ) {
    return 'de_AT' === determine_locale() ? preg_replace( '/\b(lang|xml:lang)="de"/', '$1="de-AT"', $attributes ) : $attributes;
}, 20 );
add_action( 'after_setup_theme', static function () {
    load_theme_textdomain( 'maronibiene', get_template_directory() . '/languages' );
    add_theme_support( 'editor-styles' );
    add_editor_style( 'style.css' );
    add_editor_style( 'assets/site.css' );
    add_editor_style( 'assets/auftritt.css' );
    add_theme_support( 'woocommerce' );
    add_theme_support( 'custom-logo' );
    add_theme_support( 'wc-product-gallery-lightbox' );
} );
add_action( 'wp_enqueue_scripts', static function () {
    wp_enqueue_style( 'maronibiene', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
    wp_enqueue_style( 'maronibiene-site', get_theme_file_uri( 'assets/site.css' ), array( 'maronibiene' ), wp_get_theme()->get( 'Version' ) );
    wp_enqueue_style( 'maronibiene-auftritt', get_theme_file_uri( 'assets/auftritt.css' ), array( 'maronibiene-site' ), wp_get_theme()->get( 'Version' ) );
    $dependencies = wp_script_is( 'wc-blocks-data-store', 'registered' ) ? array( 'wc-blocks-data-store', 'wp-data', 'wp-i18n' ) : array();
    wp_enqueue_script( 'maronibiene-site', get_theme_file_uri( 'assets/site.js' ), $dependencies, wp_get_theme()->get( 'Version' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
    wp_set_script_translations( 'maronibiene-site', 'maronibiene', get_template_directory() . '/languages' );
} );
/** One navigation state for the shared header and assistive technology. */
function maronibiene_navigation_section(): string {
    if ( is_page_template( 'kastanien' ) ) { return 'chestnuts'; }
    $pages = get_option( 'maronibiene_seed_pages', array() );
    if ( is_page( $pages['geschichte'] ?? 'geschichte' ) ) { return 'story'; }
    if ( is_singular( 'product' ) && function_exists( 'wc_get_product' ) ) {
        $product = wc_get_product( get_queried_object_id() );
        return $product && 'yes' === $product->get_meta( '_maronibiene_gift_box' ) ? 'gift' : 'honey';
    }
    if ( is_front_page() ) { return 'home'; }
    if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) { return 'honey'; }
    return '';
}
add_filter( 'body_class', static function ( $classes ) {
    if ( is_page_template( 'kastanien' ) ) { $classes[] = 'kg-chestnut'; }
    if ( is_front_page() ) { $classes[] = 'kg-home'; }
    $section = maronibiene_navigation_section();
    if ( $section ) { $classes[] = 'kg-nav-section-' . $section; }
    return $classes;
} );
add_filter( 'render_block_core/navigation-link', static function ( $html, $block ) {
    $classes = explode( ' ', $block['attrs']['className'] ?? '' );
    $sections = array( 'home', 'honey', 'chestnuts', 'gift', 'story', 'collect' );
    foreach ( $sections as $section ) {
        if ( ! in_array( 'kg-nav-' . $section, $classes, true ) ) { continue; }
        $processor = new WP_HTML_Tag_Processor( $html );
        if ( $processor->next_tag( 'a' ) ) {
            $processor->remove_attribute( 'aria-current' );
            if ( $section === maronibiene_navigation_section() ) { $processor->set_attribute( 'aria-current', 'page' ); }
        }
        return $processor->get_updated_html();
    }
    return $html;
}, 10, 2 );
add_filter( 'render_block_core/paragraph', static function ( $html, $block ) {
    $classes = explode( ' ', $block['attrs']['className'] ?? '' );
    foreach ( array( 'honey', 'chestnuts' ) as $section ) {
        if ( ! in_array( 'kg-mobile-' . $section, $classes, true ) ) { continue; }
        $processor = new WP_HTML_Tag_Processor( $html );
        if ( $processor->next_tag( 'a' ) ) {
            $processor->remove_attribute( 'aria-current' );
            if ( $section === maronibiene_navigation_section() ) { $processor->set_attribute( 'aria-current', 'page' ); }
        }
        return $processor->get_updated_html();
    }
    return $html;
}, 10, 2 );
// The packaging photos keep their media IDs. Refresh cached renditions after a new export.
function maronibiene_packaging_revision( int $id ): int {
    if ( $id && $id === (int) get_option( 'site_icon' ) ) {
        return (int) ( wp_get_attachment_metadata( $id )['filesize'] ?? 0 );
    }
    $media = (array) get_option( 'maronibiene_seed_media', array() );
    $key = array_search( $id, array_map( 'intval', $media ), true );
    if ( ! in_array( $key, array( 'ernte', 'bluetenhonig-produkt', 'kastanienhonig-produkt', 'honigduo-produkt', 'geschenkbox-produkt' ), true ) ) { return 0; }
    return (int) ( wp_get_attachment_metadata( $id )['filesize'] ?? 0 );
}
add_filter( 'wp_get_attachment_image_src', static function ( $image, $id ) {
    $revision = maronibiene_packaging_revision( (int) $id );
    if ( $image && $revision ) { $image[0] = add_query_arg( 'ver', $revision, $image[0] ); }
    return $image;
}, 10, 2 );
add_filter( 'wp_calculate_image_srcset', static function ( $sources, $size, $src, $metadata, $id ) {
    $revision = maronibiene_packaging_revision( (int) $id );
    if ( ! $revision ) { return $sources; }
    foreach ( $sources as $width => $source ) {
        $sources[ $width ]['url'] = add_query_arg( 'ver', $revision, $source['url'] );
    }
    return $sources;
}, 10, 5 );
// Serve the vector artwork for the bundled logo, respecting Site Editor replacements.
add_filter( 'wp_get_attachment_image_attributes', static function ( $attrs, $attachment ) {
    $media = get_option( 'maronibiene_seed_media', array() );
    if ( (int) ( $media['logo-original'] ?? 0 ) !== $attachment->ID ) { return $attrs; }
    unset( $attrs['srcset'], $attrs['sizes'] );
    $attrs['src'] = add_query_arg( 'ver', wp_get_theme()->get( 'Version' ), get_theme_file_uri( 'assets/wortmarke.svg' ) );
    return $attrs;
}, 20, 2 );
add_filter( 'render_block_core/navigation', static function ( $html, $block ) {
    if ( ! str_contains( $block['attrs']['className'] ?? '', 'kg-navigation' ) ) { return $html; }
    $logo_id = (int) get_theme_mod( 'custom_logo' );
    if ( ! $logo_id ) { return $html; }
    $logo = '<div class="kg-menu-brand" aria-hidden="true">' . wp_get_attachment_image( $logo_id, 'full', false, array( 'alt' => '', 'loading' => 'eager' ) ) . '</div>';
    return preg_replace_callback( '/(<div\b[^>]*class="[^"]*\bwp-block-navigation__responsive-dialog\b[^"]*"[^>]*>)/', static fn( $match ) => $match[1] . $logo, $html, 1 ) ?? $html;
}, 10, 2 );
add_filter( 'render_block_core/image', static function ( $html, $block ) {
    $id = (int) ( $block['attrs']['id'] ?? 0 );
    $metadata = $id ? wp_get_attachment_metadata( $id ) : false;
    if ( $metadata ) {
        $hero = str_contains( $block['attrs']['className'] ?? '', 'kg-hero-image' );
        $processor = new WP_HTML_Tag_Processor( $html );
        if ( $processor->next_tag( 'img' ) ) {
            $src = $processor->get_attribute( 'src' );
            $revision = maronibiene_packaging_revision( $id );
            if ( $revision && is_string( $src ) ) { $processor->set_attribute( 'src', add_query_arg( 'ver', $revision, $src ) ); }
            if ( ! $processor->get_attribute( 'width' ) ) { $processor->set_attribute( 'width', $metadata['width'] ); }
            if ( ! $processor->get_attribute( 'height' ) ) { $processor->set_attribute( 'height', $metadata['height'] ); }
            $processor->set_attribute( 'loading', $hero ? 'eager' : 'lazy' );
            $processor->set_attribute( 'decoding', 'async' );
            $alt = $processor->get_attribute( 'alt' );
            if ( is_string( $alt ) && '' !== $alt && function_exists( 'trp_translate' ) ) {
                $processor->set_attribute( 'alt', html_entity_decode( wp_strip_all_tags( trp_translate( esc_html( $alt ), null, false ) ), ENT_QUOTES, 'UTF-8' ) );
            }
            if ( $hero ) { $processor->set_attribute( 'fetchpriority', 'high' ); }
            $srcset = wp_get_attachment_image_srcset( $id, $block['attrs']['sizeSlug'] ?? 'full' );
            if ( $srcset && ! $processor->get_attribute( 'srcset' ) ) { $processor->set_attribute( 'srcset', $srcset ); }
            if ( ! $processor->get_attribute( 'sizes' ) ) {
                // Both covers span the viewport on mobile. Allow for object-fit: cover on tablets.
                $sizes = $hero
                    ? '(max-width: 760px) 100vw, (max-width: 1100px) 768px, (max-width: 1800px) 66vw, 1190px'
                    : '(max-width: 760px) calc(100vw - 48px), (max-width: 1260px) 45vw, 570px';
                $processor->set_attribute( 'sizes', $sizes );
            }
        }
        return $processor->get_updated_html();
    }
    return $html;
}, 10, 2 );
add_filter( 'render_block_data', static function ( $block ) {
    if ( 'core/navigation' === $block['blockName'] && str_contains( $block['attrs']['className'] ?? '', 'kg-navigation' ) && 'Hauptnavigation' === ( $block['attrs']['ariaLabel'] ?? '' ) ) {
        $block['attrs']['ariaLabel'] = __( 'Hauptnavigation', 'maronibiene' );
    }
    if ( 'core/navigation' === $block['blockName'] && empty( $block['attrs']['ref'] ) && str_contains( $block['attrs']['className'] ?? '', 'kg-navigation' ) ) {
        $navigation = get_theme_mod( 'maronibiene_navigation' );
        if ( $navigation ) { $block['attrs']['ref'] = (int) $navigation; }
    }
    return $block;
} );
// The shop has one explicit cart link. Disable automatic account/mini-cart additions
// to this theme's header through the supported WordPress Block Hooks API.
add_filter( 'hooked_block_types', static function ( $types, $position, $anchor, $context ) {
    if ( $context instanceof WP_Block_Template && 'maronibiene' === $context->theme && 'header' === $context->area ) {
        return array_values( array_diff( $types, array( 'woocommerce/customer-account', 'woocommerce/mini-cart' ) ) );
    }
    return $types;
}, 100, 4 );
