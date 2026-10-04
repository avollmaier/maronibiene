<?php
/** WordPress privacy tools for custom records; WooCommerce owns order privacy. */
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;

function privacy_record_types(): array {
    return array( 'kg_harvest_booking' => 'kg_harvest_', 'kg_withdrawal' => 'kg_withdrawal_' );
}

function privacy_record_query( string $email, int $page = 1, bool $approved = false ): \WP_Query {
    $meta = array( 'relation' => 'OR' );
    foreach ( privacy_record_types() as $prefix ) { $meta[] = array( 'key' => $prefix . 'email', 'value' => $email ); }
    if ( $approved ) { $meta = array( 'relation' => 'AND', $meta, array( 'key' => 'kg_privacy_erasure_approved', 'value' => 'yes' ) ); }
    return new \WP_Query( array( 'post_type' => array_keys( privacy_record_types() ), 'post_status' => array( 'private', 'publish', 'draft', 'pending', 'trash' ), 'posts_per_page' => 50, 'paged' => max( 1, $page ), 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids', 'meta_query' => $meta ) );
}

function export_personal_records( string $email, int $page = 1 ): array {
    if ( ! is_email( $email ) ) { return array( 'data' => array(), 'done' => true ); }
    $query = privacy_record_query( $email, $page );
    $items = array();
    $labels = array(
        'name' => __( 'Name', 'kastaniengold-core' ), 'email' => __( 'E-Mail-Adresse', 'kastaniengold-core' ), 'phone' => __( 'Telefon', 'kastaniengold-core' ), 'people' => __( 'Personen', 'kastaniengold-core' ), 'slot_id' => __( 'Termin-ID', 'kastaniengold-core' ),
        'order_number' => __( 'Vertragsreferenz', 'kastaniengold-core' ), 'message' => __( 'Erklärung', 'kastaniengold-core' ), 'received_utc' => __( 'Eingang (UTC)', 'kastaniengold-core' ), 'receipt_copy' => __( 'Eingangsbestätigung', 'kastaniengold-core' ), 'customer_mail' => __( 'Bestätigungsmail', 'kastaniengold-core' ), 'participant_mail' => __( 'Bestätigungsmail', 'kastaniengold-core' ), 'admin_mail' => __( 'Betreibermail', 'kastaniengold-core' ), 'order_matched' => __( 'Bestellzuordnung', 'kastaniengold-core' ),
    );
    foreach ( $query->posts as $id ) {
        $post = get_post( $id );
        $prefix = privacy_record_types()[ $post->post_type ];
        $data = array( array( 'name' => __( 'Bezeichnung', 'kastaniengold-core' ), 'value' => $post->post_title ), array( 'name' => __( 'Erstellt (UTC)', 'kastaniengold-core' ), 'value' => $post->post_date_gmt ), array( 'name' => __( 'Status', 'kastaniengold-core' ), 'value' => $post->post_status ) );
        $data[] = array( 'name' => __( 'Löschfreigabe', 'kastaniengold-core' ), 'value' => 'yes' === get_post_meta( $id, 'kg_privacy_erasure_approved', true ) ? __( 'Ja', 'kastaniengold-core' ) : __( 'Nein', 'kastaniengold-core' ) );
        foreach ( $labels as $key => $label ) {
            $value = get_post_meta( $id, $prefix . $key, true );
            if ( '' !== $value ) { $data[] = array( 'name' => $label, 'value' => (string) $value ); }
        }
        $items[] = array( 'group_id' => $post->post_type, 'group_label' => 'kg_harvest_booking' === $post->post_type ? __( 'Sammeltag-Anmeldungen', 'kastaniengold-core' ) : __( 'Rücktrittserklärungen', 'kastaniengold-core' ), 'item_id' => 'kastaniengold-record-' . $id, 'data' => $data );
    }
    return array( 'data' => $items, 'done' => $page >= (int) $query->max_num_pages );
}

function erase_personal_records( string $email, int $page = 1 ): array {
    $result = array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true );
    if ( ! is_email( $email ) ) { return $result; }
    // Always drain the first eligible batch: deleting rows must not shift offsets.
    $query = privacy_record_query( $email, 1, true );
    foreach ( $query->posts as $id ) {
        if ( wp_delete_post( $id, true ) ) { $result['items_removed'] = true; }
        else { $result['items_retained'] = true; $result['messages'][] = __( 'Ein freigegebener Datensatz konnte nicht gelöscht werden. Bitte manuell prüfen.', 'kastaniengold-core' ); }
    }
    $remaining = privacy_record_query( $email );
    $eligible = privacy_record_query( $email, 1, true );
    $unapproved = $remaining->found_posts > $eligible->found_posts;
    $result['items_retained'] = $result['items_retained'] || $unapproved;
    if ( $unapproved ) { $result['messages'][] = __( 'Verbleibende Anmeldungen oder Rücktrittserklärungen benötigen eine Prüfung und Löschfreigabe im jeweiligen Datensatz. Aufbewahrungspflichten und laufende Termine beachten.', 'kastaniengold-core' ); }
    // Failed removals stop safely instead of retrying indefinitely in AJAX.
    $result['done'] = 0 === (int) $eligible->found_posts || ! $result['items_removed'];
    return $result;
}

add_filter( 'wp_privacy_personal_data_exporters', static function ( $exporters ) {
    $exporters['kastaniengold-records'] = array( 'exporter_friendly_name' => __( 'Kastaniengold-Anmeldungen und Rücktritt', 'kastaniengold-core' ), 'callback' => __NAMESPACE__ . '\\export_personal_records' );
    return $exporters;
} );
add_filter( 'wp_privacy_personal_data_erasers', static function ( $erasers ) {
    $erasers['kastaniengold-records'] = array( 'eraser_friendly_name' => __( 'Kastaniengold-Anmeldungen und Rücktritt', 'kastaniengold-core' ), 'callback' => __NAMESPACE__ . '\\erase_personal_records' );
    return $erasers;
} );

add_action( 'add_meta_boxes', static function () {
    foreach ( array_keys( privacy_record_types() ) as $type ) {
        add_meta_box( 'kg-privacy-erasure', __( 'Datenschutz: Löschfreigabe', 'kastaniengold-core' ), static function ( $post ) {
            if ( ! current_user_can( 'manage_options' ) ) { return; }
            wp_nonce_field( 'kg_privacy_erasure_' . $post->ID, 'kg_privacy_erasure_nonce' );
            echo '<label><input type="checkbox" name="kg_privacy_erasure_approved" value="yes" ' . checked( get_post_meta( $post->ID, 'kg_privacy_erasure_approved', true ), 'yes', false ) . '> ' . esc_html__( 'Diesen Datensatz nach Prüfung zur endgültigen Löschung über WordPress freigeben.', 'kastaniengold-core' ) . '</label><p>' . esc_html__( 'Die Freigabe löscht noch nichts. Eine ausgeführte Löschanfrage entfernt auch Titel, Kontaktdaten und Kopie dauerhaft. Bei einer Anmeldung werden die reservierten Plätze frei. Erst laufende Vorgänge und Aufbewahrungspflichten prüfen.', 'kastaniengold-core' ) . '</p>';
        }, $type, 'side' );
    }
} );
add_action( 'save_post', static function ( $id, $post ) {
    if ( ! isset( privacy_record_types()[ $post->post_type ] ) || ! current_user_can( 'manage_options' ) || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! isset( $_POST['kg_privacy_erasure_nonce'] ) || ! is_string( $_POST['kg_privacy_erasure_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kg_privacy_erasure_nonce'] ) ), 'kg_privacy_erasure_' . $id ) ) { return; }
    if ( isset( $_POST['kg_privacy_erasure_approved'] ) && 'yes' === $_POST['kg_privacy_erasure_approved'] ) { update_post_meta( $id, 'kg_privacy_erasure_approved', 'yes' ); }
    else { delete_post_meta( $id, 'kg_privacy_erasure_approved' ); }
}, 10, 2 );

add_filter( 'woocommerce_privacy_export_order_personal_data', static function ( $data, $order ) {
    if ( ! class_exists( Gifts::class ) ) { return $data; }
    $gift = Gifts::order_data( $order );
    if ( array_key_exists( 'card', $gift ) ) { $data[] = array( 'name' => __( 'Grußkarte gewählt', 'kastaniengold-core' ), 'value' => $gift['card'] ? __( 'Ja', 'kastaniengold-core' ) : __( 'Nein', 'kastaniengold-core' ) ); }
    foreach ( array( 'message' => __( 'Grußkartentext', 'kastaniengold-core' ), 'sender' => __( 'Kartenabsender', 'kastaniengold-core' ), 'mode' => __( 'Geschenkmodus', 'kastaniengold-core' ) ) as $key => $label ) {
        if ( ! empty( $gift[ $key ] ) ) { $data[] = array( 'name' => $label, 'value' => (string) $gift[ $key ] ); }
    }
    return $data;
}, 10, 2 );
add_action( 'woocommerce_privacy_before_remove_order_personal_data', static function ( $order ) {
    if ( ! class_exists( Gifts::class ) ) { return; }
    $order->delete_meta_data( Gifts::ORDER_KEY );
    foreach ( array( 'mode', 'card', 'sender' ) as $key ) { $order->delete_meta_data( '_wc_other/kastaniengold/' . $key ); }
    // WooCommerce saves the same CRUD object after its native anonymization.
} );
