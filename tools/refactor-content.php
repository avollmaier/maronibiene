<?php
/** One-time local migration for the final editorial pass. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'http://localhost:8080' !== get_option( 'home' ) || 'db' !== DB_HOST ) {
    WP_CLI::error( 'Unexpected environment/database/site. Content migration refused.' );
}
if ( ! class_exists( 'WooCommerce' ) ) { WP_CLI::error( 'WooCommerce required.' ); }
if ( 'v4' === get_option( 'kastaniengold_content_refactor' ) ) {
    WP_CLI::success( 'Final editorial content is already current.' );
    return;
}

require_once __DIR__ . '/site-content.php';
$media = get_option( 'kastaniengold_seed_media', array() );
$pages = get_option( 'kastaniengold_seed_pages', array() );
$required_media = array( 'honigduo-produkt', 'geschenkbox-produkt', 'kastanien', 'alois', 'nina', 'bienenwabe' );
foreach ( $required_media as $key ) {
    if ( empty( $media[ $key ] ) || ! get_post( $media[ $key ] ) ) { WP_CLI::error( 'Missing managed media: ' . $key ); }
}
foreach ( array( 'honig', 'geschichte', 'kastanien' ) as $slug ) {
    if ( empty( $pages[ $slug ] ) || ! get_post( $pages[ $slug ] ) ) { WP_CLI::error( 'Missing managed page: ' . $slug ); }
}

$urls = array(
    'honig' => home_url( '/' ),
    'geschichte' => get_permalink( $pages['geschichte'] ),
    'kastanien' => get_permalink( $pages['kastanien'] ),
);
foreach ( array( 'kastanienhonig', 'bluetenhonig', 'honigduo', 'geschenkbox' ) as $slug ) {
    $id = wc_get_product_id_by_sku( 'KG-V5-' . $slug );
    if ( ! $id ) { WP_CLI::error( 'Missing managed product: ' . $slug ); }
    $urls[ $slug ] = get_permalink( $id );
}

$content = array(
    'honig' => \Kastaniengold\Setup\home( $media, $urls ),
    'geschichte' => \Kastaniengold\Setup\story( $media, $urls ),
    'kastanien' => \Kastaniengold\Setup\chestnuts( $media, $urls ),
);
foreach ( $content as $slug => $blocks ) {
    $result = wp_update_post( array( 'ID' => $pages[ $slug ], 'post_content' => $blocks ), true );
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
    update_post_meta( $pages[ $slug ], '_kastaniengold_seeded', 'v5-final-copy' );
}

$products = array(
    'kastanienhonig' => array( 'Kräftig und herb – für Brot, Käse oder alle, denen milder Honig zu zurückhaltend ist.', 'Kastanienhonig bringt eine kräftige, herbe Note mit. Probier ihn auf Butterbrot oder zu gereiftem Käse.', 'Kräftig &amp; herb' ),
    'bluetenhonig' => array( 'Mild und blumig – unkompliziert zum Frühstück, im Joghurt oder auf dem Butterbrot.', 'Blütenhonig schmeckt mild und blumig. Damit passt er gut zum Frühstück, ins Joghurt und überall dorthin, wo der Honig nicht alles andere überdecken soll.', 'Mild &amp; blumig' ),
    'honigduo' => array( 'Ein kräftiger und ein milder Honig – zwei Gläser zum direkten Vergleichen.', 'Ein Glas Kastanienhonig und ein Glas Blütenhonig. Öffne beide am selben Tisch und probier, welcher besser zu Brot, Joghurt oder Käse passt. Das Duo kostet so viel wie beide Einzelgläser zusammen.', 'Beide Sorten' ),
    'geschenkbox' => array( 'Kastanienhonig und Blütenhonig gemeinsam verpackt – auf Wunsch mit deiner Grußkarte.', 'Zwei unterschiedliche Honige in einer Geschenkbox. Ergänze eine Nachricht mit bis zu 240 Zeichen und schick die Box direkt an einen Freund oder zuerst zu dir. Ohne Text liegt die gewählte Karte leer zum Selbstbeschriften bei.', 'Mit Grußkarte' ),
);
foreach ( $products as $slug => $copy ) {
    $product = wc_get_product( wc_get_product_id_by_sku( 'KG-V5-' . $slug ) );
    $product->set_short_description( $copy[0] );
    $product->set_description( $copy[1] );
    $product->update_meta_data( '_kastaniengold_tag', $copy[2] );
    $product->save();
}

update_option( 'kastaniengold_content_refactor', 'v4' );
WP_CLI::success( 'Final editorial content migrated on managed local pages and products.' );
