<?php
/** Native site icon and editable SEO fields on first installation. */
if ( ! defined( 'MARONIBIENE_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'maronibiene_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) ) { WP_CLI::error( 'Unexpected target.' ); }
if ( ! is_plugin_active( 'autodescription/autodescription.php' ) ) { WP_CLI::error( 'The SEO Framework required.' ); }
if ( ! function_exists( 'wc_get_page_id' ) ) { WP_CLI::error( 'WooCommerce required.' ); }
require_once ABSPATH . 'wp-admin/includes/image.php';
$media = get_option( 'maronibiene_seed_media', array() );
if ( ! get_option( 'site_icon' ) ) {
    $source = ( defined( 'MARONIBIENE_SEED_ASSETS' ) ? MARONIBIENE_SEED_ASSETS : '/project/design/assets' ) . '/bienenzeichen.png';
    if ( ! is_file( $source ) ) { WP_CLI::error( 'Site icon source missing.' ); }
    add_filter( 'wp_image_editors', static fn() => array( 'WP_Image_Editor_GD' ) );
    $editor = wp_get_image_editor( $source );
    if ( is_wp_error( $editor ) ) { WP_CLI::error( $editor->get_error_message() ); }
    $result = $editor->resize( 512, 512 );
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
    $upload = wp_upload_dir();
    $result = $editor->save( $upload['path'] . '/maronibiene-site-icon.png', 'image/png' );
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
    $id = wp_insert_attachment( array( 'post_title' => 'Die Maronibiene Website-Icon', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), $result['path'], 0, true );
    if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
    foreach ( array( 32, 180, 192, 270 ) as $size ) { add_image_size( 'kg-icon-' . $size, $size, $size, true ); }
    wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $result['path'] ) );
    update_post_meta( $id, '_wp_attachment_context', 'site-icon' );
    update_option( 'site_icon', $id );
    WP_CLI::log( 'Native WordPress site icon configured.' );
}
$pages = get_option( 'maronibiene_seed_pages', array() );
$copy = array(
    'honig' => array( 'Honig und Edelkastanien aus der Südsteiermark', 'Entdecke Blütenhonig und Kastanienhonig aus unserer Imkerei. Im Herbst kannst du in Altenbach selbst Edelkastanien sammeln.', 'ernte' ),
    'geschichte' => array( 'Unsere Imkerei in der Südsteiermark', 'Wir halten Bienen in den Bezirken Leibnitz und Deutschlandsberg. Warum uns das Bienenvolk als Ganzes interessiert und wie wir 2026 angefangen haben.', 'alois' ),
    'kastanien' => array( 'Kastanien selber sammeln in Altenbach', 'Sammle im Herbst Maroni in Altenbach in der Südsteiermark. Hier findest du die Sammeltage, den Treffpunkt und Tipps für deinen Besuch.', 'kastanien' ),
);
foreach ( $copy as $slug => $data ) {
    if ( empty( $pages[ $slug ] ) ) { continue; }
    foreach ( array( '_genesis_title' => $data[0], '_genesis_description' => $data[1], '_social_image_url' => wp_get_attachment_url( $media[ $data[2] ] ), '_social_image_id' => $media[ $data[2] ] ) as $key => $value ) {
        add_post_meta( $pages[ $slug ], $key, $value, true );
    }
}
// Set distinct search snippets without changing product names in the cart.
// The SEO Framework uses the current featured image for social previews.
$products = array(
    'kastanienhonig' => array( 'Kastanienhonig aus der Südsteiermark · 500 g', 'Kräftig und leicht herb schmeckt unser Kastanienhonig aus der Südsteiermark. Bestelle das 500-g-Glas direkt aus unserer Imkerei.', ),
    'bluetenhonig' => array( 'Blütenhonig aus der Südsteiermark · 500 g', 'Milder Blütenhonig aus der Südsteiermark im 500-g-Glas. Seine blumige Note passt zum Frühstück aufs Brot oder ins Joghurt.', ),
    'honigduo' => array( 'Honigduo mit Blütenhonig und Kastanienhonig', 'Probiere beide Honigsorten aus unserer Imkerei in der Südsteiermark. Im Duo bekommst du je 500 g milden Blütenhonig und herben Kastanienhonig.', ),
    'geschenkbox' => array( 'Honig-Geschenkbox mit optionaler Grußkarte', 'Verschenke Blütenhonig und Kastanienhonig aus der Südsteiermark in zwei Gläsern zu je 500 g. Auf Wunsch legen wir deine persönliche Grußkarte bei.', ),
);
foreach ( $products as $slug => [ $title, $description ] ) {
    $id = wc_get_product_id_by_sku( 'MB-' . $slug );
    if ( ! $id ) { WP_CLI::error( 'Missing product for search metadata: ' . $slug ); }
    add_post_meta( $id, '_genesis_title', $title, true );
    add_post_meta( $id, '_genesis_description', $description, true );
}
$settings = get_option( 'autodescription-site-settings', array() );
if ( ! get_option( 'kg_search_seeded' ) ) {
    foreach ( array( 'homepage_title' => $copy['honig'][0], 'homepage_description' => $copy['honig'][1], 'knowledge_name' => 'Die Maronibiene', 'knowledge_logo_url' => wp_get_attachment_url( $media['logo-original'] ), 'knowledge_logo_id' => $media['logo-original'], 'homepage_social_image_url' => wp_get_attachment_url( $media['ernte'] ), 'homepage_social_image_id' => $media['ernte'] ) as $key => $value ) {
        if ( empty( $settings[ $key ] ) ) { $settings[ $key ] = $value; }
    }
    update_option( 'autodescription-site-settings', $settings );
    update_option( 'kg_search_seeded', 1 );
}
foreach ( array( wc_get_page_id( 'cart' ), wc_get_page_id( 'checkout' ), wc_get_page_id( 'myaccount' ) ) as $id ) {
    if ( $id > 0 && ! metadata_exists( 'post', $id, '_genesis_noindex' ) ) { update_post_meta( $id, '_genesis_noindex', 1 ); }
}
// The two untouched English installation examples are not shop content. Exact
// hashes are from WP 7.1.2 wp_install_defaults(); normalize only the admin URL.
// An edited page/post never matches. Drafting is reversible; do not delete it.
foreach ( array(
    'sample-page' => array( 'page', 'Sample Page', 'b4d37d2385505f19b3f148b87aa58f42a0e3f73fdfbbeba05c2e74336e8e61aa' ),
    'hello-world' => array( 'post', 'Hello world!', '01a4f5d1bb06f7b58aa738268df2413b42b0aac6c5acf483268836d388d7ebdc' ),
) as $slug => $example ) {
    $post = get_page_by_path( $slug, OBJECT, $example[0] );
    if ( $post && 'publish' === $post->post_status && $example[1] === $post->post_title && hash_equals( $example[2], hash( 'sha256', str_replace( admin_url(), '{ADMIN_URL}', $post->post_content ) ) ) ) {
        add_post_meta( $post->ID, '_maronibiene_installation_status_backup', $post->post_status, true );
        $result = wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'draft' ), true );
        if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
    }
}
// Local test data must stay private. Railway's bootstrap owns its own switch.
if ( ! defined( 'MARONIBIENE_DEPLOY_INITIALIZING' ) ) { update_option( 'blog_public', 0 ); }
// Programmatic metadata updates bypass the plugin's editor cache invalidation.
tsf()->sitemap()->cache()->clear_sitemap_caches();
WP_CLI::success( 'Icon and editable search metadata configured for the site and four products.' );
