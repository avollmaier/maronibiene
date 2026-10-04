<?php
/** Editorial product fields for the V5 catalogue, using WooCommerce's product form. */
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;
add_action( 'woocommerce_product_options_general_product_data', static function () {
    echo '<div class="options_group">';
    woocommerce_wp_text_input( array( 'id' => '_kastaniengold_tag', 'label' => __( 'Kastaniengold: Bildhinweis', 'kastaniengold-core' ) ) );
    woocommerce_wp_text_input( array( 'id' => '_kastaniengold_contents', 'label' => __( 'Kastaniengold: Inhalt', 'kastaniengold-core' ), 'description' => __( 'Zum Beispiel: 1 Glas · 500 g', 'kastaniengold-core' ), 'desc_tip' => true ) );
    woocommerce_wp_select( array( 'id' => '_kastaniengold_group', 'label' => __( 'Kastaniengold: Produktgruppe', 'kastaniengold-core' ), 'options' => array( '' => __( 'Nicht in der Startauswahl', 'kastaniengold-core' ), 'einzelglaeser' => __( 'Einzelgläser', 'kastaniengold-core' ), 'sets' => __( 'Duos & Geschenke', 'kastaniengold-core' ) ) ) );
    woocommerce_wp_checkbox( array( 'id' => '_kastaniengold_design_draft', 'label' => __( 'Noch nicht fachlich freigegeben', 'kastaniengold-core' ), 'description' => __( 'Interne Prüfangabe für Produktdaten, Preis, Verpackung und Kennzeichnung. Kein öffentlicher Testhinweis und keine Zahlungsfreischaltung.', 'kastaniengold-core' ) ) );
    echo '</div>';
} );
add_action( 'woocommerce_admin_process_product_object', static function ( $product ) {
    // WooCommerce verifies its product-save nonce before invoking this hook.
    if ( ! current_user_can( 'edit_post', $product->get_id() ) ) { return; }
    $product->update_meta_data( '_kastaniengold_design_draft', isset( $_POST['_kastaniengold_design_draft'] ) ? 'yes' : 'no' );
    foreach ( array( '_kastaniengold_tag', '_kastaniengold_contents', '_kastaniengold_group' ) as $key ) {
        if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) { continue; }
        $value = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
        if ( '_kastaniengold_group' === $key && ! in_array( $value, array( '', 'einzelglaeser', 'sets' ), true ) ) { continue; }
        $product->update_meta_data( $key, $value );
    }
} );
