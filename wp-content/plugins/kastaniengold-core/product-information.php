<?php
/** Product information is read from editable WooCommerce data, never sample prices. */
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_get_breadcrumb', static function ( $crumbs ) {
    if ( is_product() ) {
        $product = wc_get_product( get_queried_object_id() );
        if ( $product && $product->get_meta( '_kastaniengold_group' ) ) {
            return array( array( __( 'Honig', 'kastaniengold-core' ), home_url( '/#produkte' ) ), array( $product->get_name(), '' ) );
        }
    }
    return $crumbs;
} );

function unit_price_html( $product ): string {
    $weight = (float) $product->get_meta( '_kastaniengold_net_kg' );
    if ( $weight <= 0 || '' === $product->get_price() ) { return ''; }
    return wc_price( wc_get_price_to_display( $product ) / $weight ) . ' / kg';
}

add_action( 'woocommerce_single_product_summary', static function () {
    global $product;
    if ( ! $product->get_meta( '_kastaniengold_group' ) ) { return; }
    echo '<p class="kg-eyebrow">' . esc_html__( 'Kastaniengold · Südsteiermark', 'kastaniengold-core' ) . '</p>';
}, 4 );
add_action( 'woocommerce_single_product_summary', static function () {
    global $product;
    if ( ! $product->get_meta( '_kastaniengold_group' ) ) { return; }
    echo '<p class="kg-product-contents">' . esc_html( $product->get_meta( '_kastaniengold_contents' ) );
    $unit = unit_price_html( $product );
    if ( $unit ) { echo ' · ' . wp_kses_post( $unit ); }
    echo '</p>';
    echo '<div class="kg-product-description">' . wp_kses_post( wpautop( $product->get_description() ) ) . '</div>';
    echo '<h2 class="kg-contents-heading">' . esc_html__( 'Das bekommst du', 'kastaniengold-core' ) . '</h2><p>' . esc_html( $product->get_meta( '_kastaniengold_contents' ) ) . '</p>';
}, 11 );
add_action( 'wp', static function () {
    if ( ! is_product() ) { return; }
    $product = wc_get_product( get_queried_object_id() );
    if ( ! $product || ! $product->get_meta( '_kastaniengold_group' ) ) { return; }
    remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
    remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
    remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
    remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
    remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
} );
add_action( 'woocommerce_after_single_product_summary', static function () {
    global $product;
    if ( ! $product->get_meta( '_kastaniengold_group' ) ) { return; }
    echo '<section class="kg-faq kg-product-faq" aria-label="' . esc_attr__( 'Fragen zum Honig', 'kastaniengold-core' ) . '">';
    foreach ( array(
        __( 'Woher kommt der Honig?', 'kastaniengold-core' ) => __( 'Unsere Bienenstände liegen in den Bezirken Leibnitz und Deutschlandsberg in der Südsteiermark. Der Honig kommt von den Bienenvölkern, die wir selbst betreuen. Die Sortenbeschreibung beim jeweiligen Produkt hilft dir, zwischen kräftig-herbem Kastanienhonig und mild-blumigem Blütenhonig zu wählen.', 'kastaniengold-core' ),
        __( 'Was bedeutet der Grundpreis?', 'kastaniengold-core' ) => __( 'Der Preis pro Kilogramm hilft dir, unterschiedliche Füllmengen zu vergleichen. Bei einem Set zählt der gesamte Honiginhalt beider Gläser; Glas und Verpackung zählen nicht zur Honigfüllmenge. Du bezahlst den angegebenen Produktpreis für das Glas oder Set. Die Versandkosten kommen im Warenkorb und Checkout dazu.', 'kastaniengold-core' ),
    ) as $question => $answer ) {
        echo '<details><summary>' . esc_html( $question ) . '</summary><p>' . esc_html( $answer ) . '</p></details>';
    }
    echo '</section>';
}, 10 );

add_action( 'woocommerce_product_options_general_product_data', static function () {
    global $product_object;
    echo '<div class="options_group">';
    woocommerce_wp_text_input( array( 'id' => '_kastaniengold_net_kg', 'label' => __( 'Honig-Nettoinhalt (kg)', 'kastaniengold-core' ), 'type' => 'number', 'custom_attributes' => array( 'step' => '0.001', 'min' => '0' ), 'description' => __( 'Für den berechneten Grundpreis; ohne Glas und Verpackung.', 'kastaniengold-core' ), 'desc_tip' => true ) );
    woocommerce_wp_checkbox( array( 'id' => '_kastaniengold_bundle', 'label' => __( 'Set mit gemeinsamem Glasbestand', 'kastaniengold-core' ), 'description' => __( 'Set selbst nicht lagerverwalten. Bestand ausschließlich bei den enthaltenen Gläsern führen.', 'kastaniengold-core' ) ) );
    $components = $product_object ? $product_object->get_meta( '_kastaniengold_components' ) : array();
    $entries = array();
    foreach ( is_array( $components ) ? $components : array() as $id => $quantity ) { $entries[] = $id . ':' . $quantity; }
    woocommerce_wp_text_input( array( 'id' => '_kastaniengold_components_input', 'label' => __( 'Set-Bestandteile', 'kastaniengold-core' ), 'value' => implode( ', ', $entries ), 'description' => __( 'Produkt-ID:Anzahl, getrennt mit Komma. Nur einfache, lagerverwaltete Gläser ohne Rückstand. Beispiel: 100:1, 101:1.', 'kastaniengold-core' ), 'desc_tip' => true ) );
    echo '</div>';
} );
add_action( 'woocommerce_admin_process_product_object', static function ( $product ) {
    if ( ! current_user_can( 'edit_post', $product->get_id() ) ) { return; }
    if ( isset( $_POST['_kastaniengold_net_kg'] ) && is_string( $_POST['_kastaniengold_net_kg'] ) ) {
        $product->update_meta_data( '_kastaniengold_net_kg', max( 0, (float) wc_format_decimal( wp_unslash( $_POST['_kastaniengold_net_kg'] ) ) ) );
    }
    $enabled = isset( $_POST['_kastaniengold_bundle'] );
    $components = array();
    $valid = true;
    $input = isset( $_POST['_kastaniengold_components_input'] ) && is_string( $_POST['_kastaniengold_components_input'] ) ? wp_unslash( $_POST['_kastaniengold_components_input'] ) : '';
    foreach ( array_filter( array_map( 'trim', explode( ',', $input ) ) ) as $entry ) {
        if ( ! preg_match( '/^(\d+):([1-9]\d*)$/', $entry, $matches ) ) { $valid = false; break; }
        $child = wc_get_product( (int) $matches[1] );
        if ( ! $child || $child->get_id() === $product->get_id() || ! $child->is_type( 'simple' ) || Bundles::is_bundle( $child ) || ! $child->managing_stock() || $child->is_virtual() || $child->backorders_allowed() ) { $valid = false; break; }
        $components[ $child->get_id() ] = ( $components[ $child->get_id() ] ?? 0 ) + (int) $matches[2];
    }
    if ( $enabled && ( ! $valid || ! $components || $product->get_manage_stock() ) ) {
        \WC_Admin_Meta_Boxes::add_error( __( 'Set-Konfiguration nicht übernommen: gültige lagerverwaltete Einzelgläser angeben und eigene Lagerverwaltung des Sets ausschalten.', 'kastaniengold-core' ) );
        return;
    }
    $product->update_meta_data( '_kastaniengold_bundle', $enabled ? 'yes' : 'no' );
    $product->update_meta_data( '_kastaniengold_components', $enabled ? $components : array() );
} );
