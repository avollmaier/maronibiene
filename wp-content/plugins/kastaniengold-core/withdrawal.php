<?php
/** Electronic withdrawal submission with durable email confirmation. */
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
    register_post_type( 'kg_withdrawal', array(
        'labels' => array( 'name' => __( 'Rücktrittserklärungen', 'kastaniengold-core' ), 'singular_name' => __( 'Rücktrittserklärung', 'kastaniengold-core' ) ),
        'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-undo', 'supports' => array( 'title' ), 'map_meta_cap' => false,
        'capabilities' => array_merge( array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts' ), 'manage_options' ), array( 'create_posts' => 'do_not_allow' ) ),
    ) );
} );

function withdrawal_form(): string {
    $status = isset( $_GET['ruecktritt'] ) && is_string( $_GET['ruecktritt'] ) ? sanitize_key( wp_unslash( $_GET['ruecktritt'] ) ) : '';
    ob_start();
    if ( 'erhalten' === $status ) { echo '<p class="kg-booking-success" role="status">' . esc_html__( 'Deine Rücktrittserklärung ist eingelangt. Eine Kopie wurde an deine E-Mail-Adresse gesendet.', 'kastaniengold-core' ) . '</p>'; }
    if ( 'fehler' === $status ) { echo '<p class="kg-booking-error" role="alert">' . esc_html__( 'Bitte prüfe deine Angaben und sende das Formular erneut.', 'kastaniengold-core' ) . '</p>'; }
    if ( 'eingelangt' === $status ) { echo '<p class="kg-booking-success" role="status">' . esc_html__( 'Deine Rücktrittserklärung ist bereits eingelangt. Die Bestätigung wird gerade versendet.', 'kastaniengold-core' ) . '</p>'; }
    if ( 'begrenzt' === $status ) { echo '<p class="kg-booking-error" role="alert">' . esc_html__( 'Das Formular kann gerade keine weitere Erklärung annehmen. Bitte versuche es später oder sende deine Erklärung per E-Mail an alois.vollm@gmail.com. Alternativ erreichst du uns unter +43 664 163 66 88.', 'kastaniengold-core' ) . '</p>'; }
    if ( 'mailfehler' === $status ) { echo '<p class="kg-booking-error" role="alert">' . esc_html__( 'Deine Rücktrittserklärung ist gespeichert. Die Bestätigungsmail konnte nicht versendet werden. Bitte kontaktiere uns, damit du eine Kopie erhältst.', 'kastaniengold-core' ) . '</p>'; }
    ?>
    <form id="kg-withdrawal-form" class="kg-booking-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="kastaniengold_withdrawal"><?php wp_nonce_field( 'kg_withdrawal', 'kg_withdrawal_nonce' ); ?>
        <p class="kg-honeypot" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></p>
        <div class="kg-booking-row"><label><?php esc_html_e( 'Vor- und Nachname', 'kastaniengold-core' ); ?><input name="name" autocomplete="name" required maxlength="120"></label><label><?php esc_html_e( 'Bestellnummer', 'kastaniengold-core' ); ?><input name="order_number" required maxlength="120" aria-describedby="kg-withdrawal-order-help"></label></div>
        <p id="kg-withdrawal-order-help"><?php esc_html_e( 'Keine Bestellnummer zur Hand? Du kannst den Vertrag auch mit Rechnungsnummer, Bestelldatum oder den bestellten Artikeln beschreiben.', 'kastaniengold-core' ); ?></p>
        <label><?php esc_html_e( 'E-Mail-Adresse für die Eingangsbestätigung', 'kastaniengold-core' ); ?><input name="email" type="email" autocomplete="email" required maxlength="254"></label>
        <label><?php esc_html_e( 'Deine Erklärung', 'kastaniengold-core' ); ?><textarea name="message" rows="5" maxlength="1000" required aria-describedby="kg-withdrawal-help"><?php echo esc_textarea( __( 'Hiermit widerrufe ich den von mir abgeschlossenen Vertrag über den Kauf der in der genannten Bestellung enthaltenen Waren.', 'kastaniengold-core' ) ); ?></textarea></label>
        <p id="kg-withdrawal-help"><?php esc_html_e( 'Wenn du nur einen Teil der Bestellung widerrufen möchtest, nenne hier bitte die betroffenen Artikel und Mengen. Prüfe deine Angaben vor dem Absenden.', 'kastaniengold-core' ); ?></p>
        <button class="kg-button" type="submit"><?php esc_html_e( 'Widerruf bestätigen', 'kastaniengold-core' ); ?></button>
    </form><?php return ob_get_clean();
}
add_shortcode( 'kastaniengold_withdrawal', __NAMESPACE__ . '\\withdrawal_form' );

/** Accept declarations without making order matching a prerequisite. */
function receive_withdrawal( array $data ) {
    foreach ( array( 'name', 'email', 'order_number', 'message' ) as $field ) {
        if ( ! isset( $data[ $field ] ) || ! is_string( $data[ $field ] ) ) { return new \WP_Error( 'kg_withdrawal_invalid' ); }
    }
    $name = sanitize_text_field( $data['name'] );
    $email = sanitize_email( $data['email'] );
    $order_number = sanitize_text_field( $data['order_number'] );
    $message = sanitize_textarea_field( $data['message'] );
    if ( '' === $name || mb_strlen( $name ) > 120 || ! is_email( $email ) || strlen( $email ) > 254 || '' === $order_number || mb_strlen( $order_number ) > 120 || '' === $message || mb_strlen( $message ) > 1000 ) {
        return new \WP_Error( 'kg_withdrawal_invalid' );
    }
    global $wpdb;
    $fingerprint = hash_hmac( 'sha256', wp_json_encode( array( $name, strtolower( $email ), $order_number, $message ) ), wp_salt( 'nonce' ) );
    $replay_key = 'kg_wr_' . $fingerprint;
    $lock = 'kg_withdrawal_' . md5( DB_NAME . ':' . $wpdb->prefix );
    if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', $lock, 0 ) ) ) { return new \WP_Error( 'kg_withdrawal_busy' ); }
    try {
        $existing = (int) get_transient( $replay_key );
        if ( $existing && 'kg_withdrawal' === get_post_type( $existing ) && 'private' === get_post_status( $existing ) ) {
            $state = get_post_meta( $existing, 'kg_withdrawal_customer_mail', true );
            return array( 'id' => $existing, 'sent' => 'sent' === $state, 'pending' => '' === $state );
        }
        if ( ! reserve_withdrawal_budget( withdrawal_budget_keys( $email ) ) ) { return new \WP_Error( 'kg_withdrawal_limited' ); }
        $order = function_exists( 'wc_get_order' ) && ctype_digit( $order_number ) ? wc_get_order( (int) $order_number ) : false;
        $matches = $order && hash_equals( strtolower( (string) $order->get_billing_email() ), strtolower( $email ) );
        $received = time();
        /* translators: 1: contract reference, 2: customer name. */
        $id = wp_insert_post( array( 'post_type' => 'kg_withdrawal', 'post_status' => 'private', 'post_title' => sprintf( __( 'Bestellung %1$s · %2$s', 'kastaniengold-core' ), $order_number, $name ), 'meta_input' => array( 'kg_withdrawal_name' => $name, 'kg_withdrawal_email' => $email, 'kg_withdrawal_order_number' => $order_number, 'kg_withdrawal_message' => $message, 'kg_withdrawal_order_matched' => $matches ? 'yes' : 'no', 'kg_withdrawal_received_utc' => gmdate( 'Y-m-d\TH:i:s\Z', $received ) ) ), true );
        if ( is_wp_error( $id ) || ! $id ) { return is_wp_error( $id ) ? $id : new \WP_Error( 'kg_withdrawal_storage' ); }
        /* translators: 1: received date/time with UTC offset, 2: contract reference, 3: customer name, 4: email, 5: statement, 6: receipt ID. */
        $copy = sprintf( __( "Rücktrittserklärung vom %1\$s\nBestellung: %2\$s\nName: %3\$s\nE-Mail: %4\$s\n\n%5\$s\n\nEingangs-ID: %6\$d", 'kastaniengold-core' ), wp_date( 'd.m.Y H:i:s P', $received ), $order_number, $name, $email, $message, $id );
        update_post_meta( $id, 'kg_withdrawal_receipt_copy', $copy );
        if ( ! set_transient( $replay_key, $id, DAY_IN_SECONDS ) ) {
            // Fail closed: retain the legal receipt, but do not dispatch unbounded mail.
            update_post_meta( $id, 'kg_withdrawal_customer_mail', 'failed' );
            return array( 'id' => $id, 'sent' => false );
        }
    } finally { $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) ); }
    // SMTP is outside the admission lock; counters and receipt already exist.
    $sent = wp_mail( $email, __( 'Eingangsbestätigung deiner Rücktrittserklärung', 'kastaniengold-core' ), $copy );
    $admin_sent = wp_mail( get_option( 'admin_email' ), __( 'Neue elektronische Rücktrittserklärung', 'kastaniengold-core' ), $copy );
    update_post_meta( $id, 'kg_withdrawal_customer_mail', $sent ? 'sent' : 'failed' );
    update_post_meta( $id, 'kg_withdrawal_admin_mail', $admin_sent ? 'sent' : 'failed' );
    return array( 'id' => $id, 'sent' => $sent );
}

function handle_withdrawal(): void {
    $return = wp_get_referer() ?: home_url( '/widerruf/' );
    $fail = static function () use ( $return ) { wp_safe_redirect( add_query_arg( 'ruecktritt', 'fehler', $return ) ); exit; };
    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['kg_withdrawal_nonce'] ) || ! is_string( $_POST['kg_withdrawal_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kg_withdrawal_nonce'] ) ), 'kg_withdrawal' ) || ! empty( $_POST['website'] ) ) { $fail(); }
    $result = receive_withdrawal( wp_unslash( $_POST ) );
    if ( is_wp_error( $result ) ) {
        if ( in_array( $result->get_error_code(), array( 'kg_withdrawal_busy', 'kg_withdrawal_limited' ), true ) ) { wp_safe_redirect( add_query_arg( 'ruecktritt', 'begrenzt', $return ) ); exit; }
        $fail();
    }
    wp_safe_redirect( add_query_arg( 'ruecktritt', ! empty( $result['pending'] ) ? 'eingelangt' : ( $result['sent'] ? 'erhalten' : 'mailfehler' ), $return ) ); exit;
}
add_action( 'admin_post_nopriv_kastaniengold_withdrawal', __NAMESPACE__ . '\\handle_withdrawal' );
add_action( 'admin_post_kastaniengold_withdrawal', __NAMESPACE__ . '\\handle_withdrawal' );

add_action( 'add_meta_boxes_kg_withdrawal', static function () {
    add_meta_box( 'kg-withdrawal-receipt', __( 'Erklärung und Eingangsbestätigung', 'kastaniengold-core' ), static function ( $post ) {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        echo '<pre style="white-space:pre-wrap;overflow-wrap:anywhere">' . esc_html( (string) get_post_meta( $post->ID, 'kg_withdrawal_receipt_copy', true ) ) . '</pre>';
        foreach ( array( 'customer_mail' => __( 'Bestätigungsmail', 'kastaniengold-core' ), 'admin_mail' => __( 'Betreibermail', 'kastaniengold-core' ), 'order_matched' => __( 'Automatische Bestellzuordnung', 'kastaniengold-core' ) ) as $key => $label ) {
            echo '<p>' . esc_html( $label ) . ': ' . esc_html( (string) get_post_meta( $post->ID, 'kg_withdrawal_' . $key, true ) ) . '</p>';
        }
        echo '<p>' . esc_html__( 'Der Eingang verändert weder Zahlung noch Bestellstatus. Rücktritt und Erstattung werden nach Prüfung über WooCommerce bearbeitet.', 'kastaniengold-core' ) . '</p>';
    } );
} );
