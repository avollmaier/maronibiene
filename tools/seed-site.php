<?php
/** Repeatable local-only import. Existing content, products and media are preserved. */
if ( ! defined( 'KASTANIENGOLD_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'http://localhost:8080' !== get_option( 'home' ) ) ) {
    WP_CLI::error( 'Unexpected target environment/database/site.' );
}
if ( ! class_exists( 'WooCommerce' ) ) { WP_CLI::error( 'WooCommerce is required.' ); }
wp_get_theme()->delete_pattern_cache();
if ( ! get_option( 'kastaniengold_purchase_gate_removed' ) ) {
    // Explicit user instruction also removes WooCommerce's default Coming Soon mode.
    update_option( 'woocommerce_coming_soon', 'no' );
    update_option( 'woocommerce_store_pages_only', 'no' );
    update_option( 'kastaniengold_purchase_gate_removed', 1 );
}
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once __DIR__ . '/site-content.php';
// The pinned CLI image has GD with PNG/WebP support, but no Imagick PNG delegate.
add_filter( 'wp_image_editors', static function () { return array( 'WP_Image_Editor_GD' ); } );

require_once __DIR__ . '/repair-seed-media.php';
\Kastaniengold\Setup\repair_seed_media( defined( 'KASTANIENGOLD_SEED_ASSETS' ) ? KASTANIENGOLD_SEED_ASSETS : '/project/design/assets' );
$media = get_option( 'kastaniengold_seed_media', array() );
foreach ( array( 'logo-original.png', 'honigduo-produkt.png', 'geschenkbox-produkt.png', 'kastanienhonig-produkt.png', 'bluetenhonig-produkt.png', 'kastanien.png', 'alois.jpg', 'nina.jpg', 'bienenwabe.jpg' ) as $file ) {
    $key = pathinfo( $file, PATHINFO_FILENAME );
    if ( isset( $media[ $key ] ) && get_post( $media[ $key ] ) ) { continue; }
    $source = ( defined( 'KASTANIENGOLD_SEED_ASSETS' ) ? KASTANIENGOLD_SEED_ASSETS : '/project/design/assets' ) . '/' . $file;
    $temp = wp_tempnam( $file );
    if ( ! copy( $source, $temp ) ) { WP_CLI::error( 'Image source unavailable: ' . $file ); }
    $name = $file;
    if ( 'logo-original' !== $key ) {
        $editor = wp_get_image_editor( $temp );
        if ( is_wp_error( $editor ) ) { WP_CLI::error( $editor->get_error_message() ); }
        $editor->resize( 1600, 1600, false );
        $editor->set_quality( 85 );
        $optimized = $editor->save( $temp . '.webp', 'image/webp' );
        if ( is_wp_error( $optimized ) ) { WP_CLI::error( $optimized->get_error_message() ); }
        wp_delete_file( $temp );
        $temp = $optimized['path'];
        $name = $key . '.webp';
    }
    $id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $temp ), 0, $key );
    if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
    require_once __DIR__ . '/media-labels.php';
    $labels = \Kastaniengold\Setup\media_labels();
    update_post_meta( $id, '_wp_attachment_image_alt', $labels[ $key ] ?? str_replace( '-', ' ', $key ) );
    $media[ $key ] = $id;
    update_option( 'kastaniengold_seed_media', $media );
    WP_CLI::log( 'Imported media: ' . $key );
}
if ( ! get_theme_mod( 'custom_logo' ) ) { set_theme_mod( 'custom_logo', $media['logo-original'] ); }
// Attachment slugs share the URL namespace with pages. Our own symbol image
// must not occupy the intended /kastanien/ page URL.
if ( 'kastanien' === get_post_field( 'post_name', $media['kastanien'] ) ) {
    wp_update_post( array( 'ID' => $media['kastanien'], 'post_name' => 'kastanien-symbolbild' ) );
}

// Minimum WooCommerce records supply genuine product URLs and editable data.
// Prices, stock, taxes, shipping and bundle logic belong to the next step.
$products = array(
    array( 'kastanienhonig', 'Kastanienhonig', 'Kräftig und herb. Passt auf Butterbrot und zu gereiftem Käse.', 'Einzelglas', '1 Glas · 500 g', 'einzelglaeser', 'kastanienhonig-produkt', '0.5' ),
    array( 'bluetenhonig', 'Blütenhonig', 'Mild und blumig. Fürs Frühstück und ins Joghurt.', 'Einzelglas', '1 Glas · 500 g', 'einzelglaeser', 'bluetenhonig-produkt', '0.5' ),
    array( 'honigduo', 'Honigduo', 'Je ein Glas Kastanienhonig und Blütenhonig zum Vergleichen.', 'Zwei Gläser', '2 × 500 g', 'sets', 'honigduo-produkt', '1' ),
    array( 'geschenkbox', 'Geschenkbox', 'Beide Sorten in der Geschenkbox. Grußkarte auf Wunsch.', 'Zum Verschenken', '2 × 500 g + Box', 'sets', 'geschenkbox-produkt', '1' ),
);
$descriptions = array(
    'kastanienhonig' => 'Kastanienhonig bringt eine kräftige, herbe Note mit. Probier ihn auf Butterbrot oder zu gereiftem Käse.',
    'bluetenhonig' => 'Blütenhonig schmeckt mild und blumig. Damit passt er gut zum Frühstück, ins Joghurt und überall dorthin, wo der Honig nicht alles andere überdecken soll.',
    'honigduo' => 'Ein 500-g-Glas Kastanienhonig und ein 500-g-Glas Blütenhonig. So kannst du zu Hause vergleichen, welcher Honig dir besser schmeckt. Das Duo enthält insgesamt 1 kg Honig.',
    'geschenkbox' => 'Ein 500-g-Glas Kastanienhonig und ein 500-g-Glas Blütenhonig in der Geschenkbox. Eine kostenlose Grußkarte kommt auf Wunsch dazu. Du kannst eine Nachricht mit bis zu 240 Zeichen und einen Absender angeben oder eine leere Karte zum Selbstbeschriften wählen. Pro Bestellung gibt es eine Lieferadresse und höchstens eine Karte; für verschiedene Empfänger bitte getrennt bestellen.',
);
$urls = array();
foreach ( $products as $index => $data ) {
    $id = wc_get_product_id_by_sku( 'KG-V5-' . $data[0] );
    if ( ! $id ) {
        $existing = get_page_by_path( $data[0], OBJECT, 'product' );
        if ( $existing ) { WP_CLI::error( 'Product slug already used: ' . $data[0] ); }
        $product = new WC_Product_Simple();
        $product->set_name( $data[1] );
        $product->set_slug( $data[0] );
        $product->set_sku( 'KG-V5-' . $data[0] );
        $product->set_status( 'publish' );
        $product->set_short_description( $data[2] );
        $product->set_description( $descriptions[ $data[0] ] );
        $product->set_image_id( $media[ $data[6] ] );
        $product->set_weight( $data[7] );
        $product->set_menu_order( $index );
        $product->update_meta_data( '_kastaniengold_tag', $data[3] );
        $product->update_meta_data( '_kastaniengold_contents', $data[4] );
        $product->update_meta_data( '_kastaniengold_group', $data[5] );
        $product->update_meta_data( '_kastaniengold_design_draft', 'yes' );
        $id = $product->save();
        WP_CLI::log( 'Created product preview: ' . $data[1] );
    }
    $urls[ $data[0] ] = get_permalink( $id );
}

$pages = get_option( 'kastaniengold_seed_pages', array() );
foreach ( array( 'honig' => 'Honig', 'geschichte' => 'Unsere Geschichte', 'kastanien' => 'Kastanien selber sammeln' ) as $slug => $title ) {
    if ( ! isset( $pages[ $slug ] ) || ! get_post( $pages[ $slug ] ) ) {
        $existing = get_page_by_path( $slug, OBJECT, array( 'page' ) );
        if ( $existing ) { WP_CLI::error( 'Page slug already used; refusing overwrite: ' . $slug ); }
        $id = wp_insert_post( array( 'post_type' => 'page', 'post_title' => $title, 'post_name' => $slug, 'post_status' => 'draft' ), true );
        if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
        $pages[ $slug ] = $id;
        update_option( 'kastaniengold_seed_pages', $pages );
    }
    $urls[ $slug ] = home_url( '/' . $slug . '/' );
}
$urls['honig'] = home_url( '/' );
foreach ( $pages as $slug => $id ) {
    if ( get_post_meta( $id, '_kastaniengold_seeded', true ) ) { continue; }
    $content = 'honig' === $slug ? \Kastaniengold\Setup\home( $media, $urls ) : ( 'geschichte' === $slug ? \Kastaniengold\Setup\story( $media, $urls ) : \Kastaniengold\Setup\chestnuts( $media, $urls ) );
    $result = wp_update_post( array( 'ID' => $id, 'post_content' => $content, 'post_status' => 'publish' ), true );
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
    update_post_meta( $id, '_kastaniengold_seeded', 'v5-step2' );
    if ( 'kastanien' === $slug ) { update_post_meta( $id, '_wp_page_template', 'kastanien' ); }
}
if ( ! get_option( 'kastaniengold_chestnut_slug_corrected' ) ) {
    $id = $pages['kastanien'];
    if ( 'kastanien-2' === get_post_field( 'post_name', $id ) && 'v5-step2' === get_post_meta( $id, '_kastaniengold_seeded', true ) ) {
        wp_update_post( array( 'ID' => $id, 'post_name' => 'kastanien' ) );
    }
    update_option( 'kastaniengold_chestnut_slug_corrected', 1 );
}
if ( ! get_option( 'kastaniengold_site_seeded' ) ) {
    update_option( 'blogname', 'Kastaniengold' );
    update_option( 'blogdescription', 'Honig und Edelkastanien aus der Südsteiermark' );
    update_option( 'show_on_front', 'page' );
    update_option( 'page_on_front', $pages['honig'] );
    update_option( 'woocommerce_weight_unit', 'kg' );
    update_option( 'kastaniengold_site_seeded', 1 );
}

if ( ! get_theme_mod( 'kastaniengold_navigation' ) ) {
    $nav = '';
    foreach ( array( array( 'Honig', home_url( '/#produkte' ), 'kg-nav-honey' ), array( 'Kastanien', $urls['kastanien'], 'kg-nav-chestnuts' ), array( 'Geschenke', $urls['geschenkbox'], 'kg-nav-gift' ), array( 'Über uns', $urls['geschichte'], 'kg-nav-story' ) ) as $link ) {
        $nav .= \Kastaniengold\Setup\block( 'navigation-link', '', array( 'label' => $link[0], 'url' => $link[1], 'kind' => 'custom', 'className' => $link[2] ), true );
    }
    $id = wp_insert_post( array( 'post_type' => 'wp_navigation', 'post_title' => 'Kastaniengold Hauptnavigation', 'post_status' => 'publish', 'post_content' => $nav ), true );
    if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
    set_theme_mod( 'kastaniengold_navigation', $id );
}
flush_rewrite_rules();
// Native WooCommerce creates missing shop/cart/checkout/account pages only.
WC_Install::create_pages();
flush_rewrite_rules();
WP_CLI::success( 'V5 content imported. Existing backend edits preserved. No prices, stock or payment provider configured.' );
