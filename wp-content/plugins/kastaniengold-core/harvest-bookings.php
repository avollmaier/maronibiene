<?php
/** Editable chestnut harvest dates and privacy-conscious registrations. */
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
    register_post_type( 'kg_harvest_slot', array(
        'labels' => array( 'name' => __( 'Sammeltage', 'kastaniengold-core' ), 'singular_name' => __( 'Sammeltag', 'kastaniengold-core' ), 'add_new_item' => __( 'Sammeltag anlegen', 'kastaniengold-core' ), 'edit_item' => __( 'Sammeltag bearbeiten', 'kastaniengold-core' ) ),
        'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-calendar-alt', 'supports' => array( 'title', 'editor' ), 'map_meta_cap' => true,
    ) );
    register_post_type( 'kg_harvest_booking', array(
        'labels' => array( 'name' => __( 'Anmeldungen', 'kastaniengold-core' ), 'singular_name' => __( 'Anmeldung', 'kastaniengold-core' ) ),
        'public' => false, 'show_ui' => true, 'show_in_menu' => 'edit.php?post_type=kg_harvest_slot', 'supports' => array( 'title' ), 'map_meta_cap' => false,
        'capabilities' => array_merge( array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts' ), 'manage_options' ), array( 'create_posts' => 'do_not_allow' ) ),
    ) );
    foreach ( array( 'kg_harvest_start' => 'string', 'kg_harvest_capacity' => 'integer', 'kg_harvest_location' => 'string' ) as $key => $type ) {
        register_post_meta( 'kg_harvest_slot', $key, array( 'type' => $type, 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'integer' === $type ? 'absint' : 'sanitize_text_field', 'auth_callback' => static fn() => current_user_can( 'edit_posts' ) ) );
    }
} );

add_action( 'add_meta_boxes_kg_harvest_slot', static function () {
    add_meta_box( 'kg-harvest-details', __( 'Termin und Plätze', 'kastaniengold-core' ), static function ( $post ) {
        wp_nonce_field( 'kg_harvest_slot', 'kg_harvest_slot_nonce' );
        echo '<p><label for="kg_harvest_start">' . esc_html__( 'Beginn', 'kastaniengold-core' ) . '</label><br><input class="widefat" id="kg_harvest_start" name="kg_harvest_start" type="datetime-local" value="' . esc_attr( (string) get_post_meta( $post->ID, 'kg_harvest_start', true ) ) . '"></p>';
        echo '<p><label for="kg_harvest_capacity">' . esc_html__( 'Maximale Personenzahl', 'kastaniengold-core' ) . '</label><br><input id="kg_harvest_capacity" name="kg_harvest_capacity" type="number" min="1" value="' . esc_attr( (string) get_post_meta( $post->ID, 'kg_harvest_capacity', true ) ) . '"></p>';
        echo '<p><label for="kg_harvest_location">' . esc_html__( 'Treffpunkt', 'kastaniengold-core' ) . '</label><br><input class="widefat" id="kg_harvest_location" name="kg_harvest_location" value="' . esc_attr( (string) get_post_meta( $post->ID, 'kg_harvest_location', true ) ) . '"></p>';
        echo '<p>' . esc_html__( 'Nur veröffentlichte zukünftige Termine mit freien Plätzen erscheinen im Formular.', 'kastaniengold-core' ) . '</p>';
    } );
} );
add_action( 'save_post_kg_harvest_slot', static function ( $id ) {
    if ( ! isset( $_POST['kg_harvest_slot_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kg_harvest_slot_nonce'] ) ), 'kg_harvest_slot' ) || ! current_user_can( 'edit_post', $id ) ) { return; }
    foreach ( array( 'kg_harvest_start', 'kg_harvest_location' ) as $key ) { update_post_meta( $id, $key, isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '' ); }
    update_post_meta( $id, 'kg_harvest_capacity', isset( $_POST['kg_harvest_capacity'] ) ? max( 1, absint( $_POST['kg_harvest_capacity'] ) ) : 1 );
} );

function harvest_reserved( int $slot_id ): int {
    $ids = get_posts( array( 'post_type' => 'kg_harvest_booking', 'post_status' => 'private', 'posts_per_page' => -1, 'fields' => 'ids', 'cache_results' => false, 'meta_key' => 'kg_harvest_slot_id', 'meta_value' => $slot_id ) );
    return array_sum( array_map( static fn( $id ) => (int) get_post_meta( $id, 'kg_harvest_people', true ), $ids ) );
}
function harvest_start_timestamp( int $slot_id ): int {
    $value = (string) get_post_meta( $slot_id, 'kg_harvest_start', true );
    $date = \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $value, wp_timezone() );
    return $date && $date->format( 'Y-m-d\TH:i' ) === $value ? $date->getTimestamp() : 0;
}
function harvest_slot_available( int $slot_id, int $people = 1 ): bool {
    $slot = get_post( $slot_id ); $start = harvest_start_timestamp( $slot_id ); $capacity = (int) get_post_meta( $slot_id, 'kg_harvest_capacity', true );
    return $people >= 1 && $people <= 8 && $slot && 'kg_harvest_slot' === $slot->post_type && 'publish' === $slot->post_status && $start > time() && '' !== trim( (string) get_post_meta( $slot_id, 'kg_harvest_location', true ) ) && harvest_reserved( $slot_id ) + $people <= $capacity;
}
/** Serialize capacity checks and reservations across database connections. */
function create_harvest_booking( int $slot_id, array $data ) {
    global $wpdb;
    $people = filter_var( $data['people'] ?? null, FILTER_VALIDATE_INT );
    $name = sanitize_text_field( $data['name'] ?? '' );
    $email = sanitize_email( $data['email'] ?? '' );
    $phone = sanitize_text_field( $data['phone'] ?? '' );
    if ( false === $people || $people < 1 || $people > 8 || '' === $name || mb_strlen( $name ) > 120 || mb_strlen( $phone ) > 40 || ! is_email( $email ) || '1' !== (string) ( $data['consent'] ?? '' ) ) {
        return new \WP_Error( 'kg_booking_invalid', __( 'Bitte prüfe deine Angaben.', 'kastaniengold-core' ) );
    }
    $lock = 'kg_harvest_' . md5( DB_NAME . ':' . $wpdb->prefix . ':' . $slot_id );
    if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', $lock, 3 ) ) ) {
        return new \WP_Error( 'kg_booking_busy', __( 'Der Termin wird gerade geprüft. Bitte versuche es noch einmal.', 'kastaniengold-core' ) );
    }
    try {
        clean_post_cache( $slot_id );
        if ( ! harvest_slot_available( $slot_id, $people ) ) {
            return new \WP_Error( 'kg_booking_full', __( 'Für diesen Termin sind nicht genügend Plätze frei.', 'kastaniengold-core' ) );
        }
        // An exact repeat must not consume the same family's places twice.
        $existing = get_posts( array( 'post_type' => 'kg_harvest_booking', 'post_status' => 'private', 'posts_per_page' => 1, 'fields' => 'ids', 'cache_results' => false, 'meta_query' => array( array( 'key' => 'kg_harvest_slot_id', 'value' => $slot_id ), array( 'key' => 'kg_harvest_email', 'value' => $email ) ) ) );
        if ( $existing ) {
            return new \WP_Error( 'kg_booking_duplicate', __( 'Unter dieser E-Mail-Adresse liegt bereits eine Anmeldung für diesen Termin vor. Für Änderungen ruf uns bitte an.', 'kastaniengold-core' ) );
        }
        $id = wp_insert_post( array( 'post_type' => 'kg_harvest_booking', 'post_status' => 'private', 'post_title' => $name . ' · ' . get_the_title( $slot_id ), 'meta_input' => array( 'kg_harvest_slot_id' => $slot_id, 'kg_harvest_people' => $people, 'kg_harvest_name' => $name, 'kg_harvest_email' => $email, 'kg_harvest_phone' => $phone ) ), true );
        return $id;
    } finally {
        $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
    }
}
function harvest_booking_form(): string {
    $upcoming = array_filter( get_posts( array( 'post_type' => 'kg_harvest_slot', 'post_status' => 'publish', 'posts_per_page' => -1, 'meta_key' => 'kg_harvest_start', 'orderby' => 'meta_value', 'order' => 'ASC' ) ), static fn( $slot ) => harvest_start_timestamp( $slot->ID ) > time() && trim( (string) get_post_meta( $slot->ID, 'kg_harvest_location', true ) ) !== '' && (int) get_post_meta( $slot->ID, 'kg_harvest_capacity', true ) > 0 );
    $slots = array_filter( $upcoming, static fn( $slot ) => harvest_slot_available( $slot->ID ) );
    $status = isset( $_GET['anmeldung'] ) ? sanitize_key( wp_unslash( $_GET['anmeldung'] ) ) : '';
    ob_start();
    if ( 'erhalten' === $status ) { echo '<p class="kg-booking-success" role="status">' . esc_html__( 'Danke. Deine Anmeldung ist bei uns eingelangt. Die Bestätigung ist per E-Mail unterwegs.', 'kastaniengold-core' ) . '</p>'; }
    if ( 'fehler' === $status ) { echo '<p class="kg-booking-error" role="alert">' . esc_html__( 'Bitte prüfe deine Angaben und versuche es noch einmal.', 'kastaniengold-core' ) . '</p>'; }
    if ( 'mailfehler' === $status ) { echo '<p class="kg-booking-error" role="alert">' . esc_html__( 'Dein Platz ist vorgemerkt, aber die Bestätigungsmail konnte nicht versendet werden. Bitte ruf uns an. Melde dich nicht erneut an.', 'kastaniengold-core' ) . '</p>'; }
    if ( $upcoming ) {
        echo '<div class="kg-harvest-dates">';
        foreach ( $upcoming as $slot ) {
            $free = max( 0, (int) get_post_meta( $slot->ID, 'kg_harvest_capacity', true ) - harvest_reserved( $slot->ID ) );
            echo '<article class="kg-harvest-date"><p class="kg-eyebrow"><time datetime="' . esc_attr( wp_date( DATE_ATOM, harvest_start_timestamp( $slot->ID ) ) ) . '">' . esc_html( wp_date( 'l, j. F Y · H:i', harvest_start_timestamp( $slot->ID ) ) ) . ' Uhr</time></p><h4>' . esc_html( $slot->post_title ) . '</h4><p>' . esc_html( get_post_meta( $slot->ID, 'kg_harvest_location', true ) ) . '</p>';
            if ( $slot->post_content ) { echo '<div class="kg-harvest-details">' . wp_kses_post( wpautop( $slot->post_content ) ) . '</div>'; }
            /* translators: %d: Number of available places for this collection day. */
            echo '<p class="kg-harvest-availability">' . ( $free ? esc_html( sprintf( _n( '%d Platz frei', '%d Plätze frei', $free, 'kastaniengold-core' ), $free ) ) : esc_html__( 'Ausgebucht', 'kastaniengold-core' ) ) . '</p>';
            if ( $free ) { echo '<a class="kg-button kg-harvest-select" href="#kg-harvest-registration" data-kg-slot="' . esc_attr( (string) $slot->ID ) . '">' . esc_html__( 'Für diesen Termin anmelden', 'kastaniengold-core' ) . '</a>'; }
            echo '</article>';
        }
        echo '</div>';
    }
    if ( ! $slots ) { echo '<p class="kg-booking-empty">' . esc_html__( 'Derzeit gibt es keine buchbaren Sammeltage. Neue Termine erscheinen hier, sobald sie feststehen.', 'kastaniengold-core' ) . '</p>'; return ob_get_clean(); }
    ?>
    <form id="kg-harvest-registration" class="kg-booking-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="kastaniengold_harvest_booking"><?php wp_nonce_field( 'kg_harvest_booking', 'kg_harvest_nonce' ); ?>
        <p class="kg-honeypot" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></p>
        <div class="kg-booking-field"><label for="kg-harvest-slot"><?php esc_html_e( 'Sammeltag', 'kastaniengold-core' ); ?></label><select id="kg-harvest-slot" name="slot_id" required><option value=""><?php esc_html_e( 'Termin auswählen', 'kastaniengold-core' ); ?></option><?php foreach ( $slots as $slot ) : ?><option value="<?php echo esc_attr( (string) $slot->ID ); ?>"><?php echo esc_html( wp_date( 'l, j. F Y · H:i', harvest_start_timestamp( $slot->ID ) ) . ' Uhr · ' . get_post_meta( $slot->ID, 'kg_harvest_location', true ) ); ?></option><?php endforeach; ?></select></div>
        <div class="kg-booking-row"><label><?php esc_html_e( 'Vor- und Nachname', 'kastaniengold-core' ); ?><input name="name" autocomplete="name" required maxlength="120"></label><label><?php esc_html_e( 'Personen', 'kastaniengold-core' ); ?><input name="people" type="number" min="1" max="8" value="1" required></label></div>
        <div class="kg-booking-row"><label><?php esc_html_e( 'E-Mail-Adresse', 'kastaniengold-core' ); ?><input name="email" type="email" autocomplete="email" required></label><label><?php esc_html_e( 'Telefon (optional)', 'kastaniengold-core' ); ?><input name="phone" type="tel" autocomplete="tel" maxlength="40"></label></div>
        <label class="kg-booking-consent"><input name="consent" type="checkbox" value="1" required><span><?php esc_html_e( 'Ich bin einverstanden, dass meine Angaben zur Organisation dieses Sammeltags verarbeitet werden.', 'kastaniengold-core' ); ?> <a href="<?php echo esc_url( home_url( '/datenschutz/' ) ); ?>"><?php esc_html_e( 'Datenschutz', 'kastaniengold-core' ); ?></a></span></label>
        <button class="kg-button" type="submit"><?php esc_html_e( 'Platz verbindlich anfragen', 'kastaniengold-core' ); ?></button>
    </form><?php return ob_get_clean();
}
add_shortcode( 'kastaniengold_booking', __NAMESPACE__ . '\\harvest_booking_form' );

add_filter( 'manage_kg_harvest_slot_posts_columns', static function ( $columns ) {
    $columns['kg_start'] = __( 'Beginn (Wien)', 'kastaniengold-core' );
    $columns['kg_display'] = __( 'Anzeige auf der Website', 'kastaniengold-core' );
    return $columns;
} );
add_action( 'manage_kg_harvest_slot_posts_custom_column', static function ( $column, $id ) {
    $start = harvest_start_timestamp( $id );
    if ( 'kg_start' === $column ) { echo esc_html( $start ? wp_date( 'd.m.Y H:i', $start ) : __( 'Datum fehlt oder ist ungültig', 'kastaniengold-core' ) ); }
    if ( 'kg_display' !== $column ) { return; }
    if ( 'publish' !== get_post_status( $id ) ) { $reason = __( 'Nicht veröffentlicht', 'kastaniengold-core' ); }
    elseif ( ! $start ) { $reason = __( 'Beginn fehlt oder ist ungültig', 'kastaniengold-core' ); }
    elseif ( $start <= time() ) { $reason = __( 'Vergangener Termin', 'kastaniengold-core' ); }
    elseif ( ! trim( (string) get_post_meta( $id, 'kg_harvest_location', true ) ) ) { $reason = __( 'Treffpunkt fehlt', 'kastaniengold-core' ); }
    elseif ( (int) get_post_meta( $id, 'kg_harvest_capacity', true ) < 1 ) { $reason = __( 'Personenzahl fehlt', 'kastaniengold-core' ); }
    else { $reason = harvest_slot_available( $id ) ? __( 'Sichtbar und buchbar', 'kastaniengold-core' ) : __( 'Sichtbar · ausgebucht', 'kastaniengold-core' ); }
    echo esc_html( $reason );
}, 10, 2 );

function handle_harvest_booking(): void {
    $return = wp_get_referer() ?: home_url( '/kastanien/' );
    $fail = static function () use ( $return ) { wp_safe_redirect( add_query_arg( 'anmeldung', 'fehler', $return ) . '#erntetermine' ); exit; };
    if ( ! isset( $_POST['kg_harvest_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kg_harvest_nonce'] ) ), 'kg_harvest_booking' ) || ! empty( $_POST['website'] ) ) { $fail(); }
    foreach ( array( 'name', 'email', 'phone', 'slot_id', 'people', 'consent' ) as $field ) { if ( isset( $_POST[ $field ] ) && ! is_scalar( $_POST[ $field ] ) ) { $fail(); } }
    $slot_id = isset( $_POST['slot_id'] ) ? absint( $_POST['slot_id'] ) : 0; $people = isset( $_POST['people'] ) && is_scalar( $_POST['people'] ) ? filter_var( $_POST['people'], FILTER_VALIDATE_INT ) : false;
    $name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : ''; $email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : ''; $phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
    $consent = isset( $_POST['consent'] ) && is_scalar( $_POST['consent'] ) ? (string) $_POST['consent'] : '';
    $id = create_harvest_booking( $slot_id, compact( 'people', 'name', 'email', 'phone', 'consent' ) );
    if ( is_wp_error( $id ) || ! $id ) { $fail(); }
    $when = wp_date( 'l, j. F Y · H:i', harvest_start_timestamp( $slot_id ) ) . ' Uhr'; $location = get_post_meta( $slot_id, 'kg_harvest_location', true );
    /* translators: 1: participant name, 2: number of people, 3: date/time, 4: meeting point. */
    $participant_mail = wp_mail( $email, __( 'Deine Anmeldung zum Kastaniensammeln', 'kastaniengold-core' ), sprintf( __( "Hallo %1\$s,\n\nwir haben deine Anmeldung für %2\$d Person(en) am %3\$s erhalten. Treffpunkt: %4\$s.\n\nWir melden uns, falls sich wetterbedingt etwas ändert.\n\nAlois & Nina", 'kastaniengold-core' ), $name, $people, $when, $location ) );
    $admin_mail = wp_mail( get_option( 'admin_email' ), __( 'Neue Sammeltag-Anmeldung', 'kastaniengold-core' ), $name . "\n" . $email . "\n" . $phone . "\n" . $people . ' · ' . $when );
    update_post_meta( $id, 'kg_harvest_participant_mail', $participant_mail ? 'sent' : 'failed' );
    update_post_meta( $id, 'kg_harvest_admin_mail', $admin_mail ? 'sent' : 'failed' );
    wp_safe_redirect( add_query_arg( 'anmeldung', $participant_mail ? 'erhalten' : 'mailfehler', $return ) . '#erntetermine' ); exit;
}
add_action( 'admin_post_nopriv_kastaniengold_harvest_booking', __NAMESPACE__ . '\\handle_harvest_booking' );
add_action( 'admin_post_kastaniengold_harvest_booking', __NAMESPACE__ . '\\handle_harvest_booking' );

add_action( 'add_meta_boxes_kg_harvest_booking', static function () {
    add_meta_box( 'kg-harvest-registration', __( 'Anmeldedaten', 'kastaniengold-core' ), static function ( $post ) {
        if ( ! current_user_can( 'edit_post', $post->ID ) ) { return; }
        $labels = array( 'name' => __( 'Name', 'kastaniengold-core' ), 'email' => __( 'E-Mail-Adresse', 'kastaniengold-core' ), 'phone' => __( 'Telefon', 'kastaniengold-core' ), 'people' => __( 'Personen', 'kastaniengold-core' ), 'participant_mail' => __( 'Bestätigungsmail', 'kastaniengold-core' ), 'admin_mail' => __( 'Betreibermail', 'kastaniengold-core' ) );
        echo '<dl>';
        foreach ( $labels as $key => $label ) { echo '<dt><strong>' . esc_html( $label ) . '</strong></dt><dd>' . esc_html( (string) get_post_meta( $post->ID, 'kg_harvest_' . $key, true ) ) . '</dd>'; }
        echo '</dl><p>' . esc_html__( 'Eine Anmeldung im Papierkorb gibt ihre Plätze frei. Wiederherstellen nur nach Prüfung der freien Plätze.', 'kastaniengold-core' ) . '</p>';
    } );
} );
