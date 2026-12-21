<?php
/** Editorial product fields for the catalogue, using WooCommerce's product form. */
namespace Maronibiene\Core;
defined( 'ABSPATH' ) || exit;
add_action( 'woocommerce_product_options_general_product_data', static function () {
    echo '<div class="options_group">';
    woocommerce_wp_text_input( array( 'id' => '_maronibiene_tag', 'label' => __( 'Maronibiene: Bildhinweis', 'maronibiene-core' ) ) );
    woocommerce_wp_text_input( array( 'id' => '_maronibiene_contents', 'label' => __( 'Maronibiene: Inhalt', 'maronibiene-core' ), 'description' => __( 'Zum Beispiel: 1 Glas · 500 g', 'maronibiene-core' ), 'desc_tip' => true ) );
    woocommerce_wp_select( array( 'id' => '_maronibiene_group', 'label' => __( 'Maronibiene: Produktgruppe', 'maronibiene-core' ), 'options' => array( '' => __( 'Nicht in der Startauswahl', 'maronibiene-core' ), 'einzelglaeser' => __( 'Einzelgläser', 'maronibiene-core' ), 'sets' => __( 'Duos & Geschenke', 'maronibiene-core' ) ) ) );
    woocommerce_wp_checkbox( array( 'id' => '_maronibiene_design_draft', 'label' => __( 'Noch nicht fachlich freigegeben', 'maronibiene-core' ), 'description' => __( 'Interne Prüfangabe für Produktdaten, Preis, Verpackung und Kennzeichnung. Kein öffentlicher Testhinweis und keine Zahlungsfreischaltung.', 'maronibiene-core' ) ) );
    echo '</div>';
} );
add_action( 'woocommerce_admin_process_product_object', static function ( $product ) {
    // WooCommerce verifies its product-save nonce before invoking this hook.
    if ( ! current_user_can( 'edit_post', $product->get_id() ) ) { return; }
    $product->update_meta_data( '_maronibiene_design_draft', isset( $_POST['_maronibiene_design_draft'] ) ? 'yes' : 'no' );
    foreach ( array( '_maronibiene_tag', '_maronibiene_contents', '_maronibiene_group' ) as $key ) {
        if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) { continue; }
        $value = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
        if ( '_maronibiene_group' === $key && ! in_array( $value, array( '', 'einzelglaeser', 'sets' ), true ) ) { continue; }
        $product->update_meta_data( $key, $value );
    }
} );
