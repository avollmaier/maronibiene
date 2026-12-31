<?php
/** First-party shop visits. Consent and visit IDs are never embedded in cached HTML. */
namespace Maronibiene\Core\Analytics;

defined( 'ABSPATH' ) || exit;

const CHOICE = 'yes-v1';
const LIFETIME = 30 * MINUTE_IN_SECONDS;
const RETENTION = 30 * DAY_IN_SECONDS;
const PAGES = array(
    'home' => 'Startseite', 'product' => 'Produkt', 'cart' => 'Warenkorb',
    'checkout' => 'Kasse', 'confirmation' => 'Bestellbestätigung', 'harvest' => 'Kastanien',
    'story' => 'Über uns', 'shipping' => 'Versand & Zahlung', 'privacy' => 'Datenschutz',
    'imprint' => 'Impressum', 'withdrawal' => 'Widerruf', 'shop' => 'Sortiment', 'other' => 'Weitere Seite',
);
const ACTIONS = array(
    'catalog' => 'Sortiment angesehen', 'sets' => 'Geschenke angesehen',
    'filter_jars' => 'Einzelgläser gefiltert', 'filter_sets' => 'Sets gefiltert',
    'card' => 'Grußkarte ausgewählt', 'dates' => 'Sammeltage angesehen',
    'date_selected' => 'Sammeltag gewählt', 'registration' => 'Anmeldung begonnen',
    'faq' => 'Frage geöffnet', 'email' => 'E-Mail-Link', 'call' => 'Telefon-Link',
    'contact' => 'Kontaktangaben', 'address' => 'Adresse', 'delivery' => 'Lieferoptionen',
    'payment' => 'Zahlungsart', 'submit' => 'Bestellversuch', 'validation' => 'Hinweis an der Kasse',
);
const SHOP_EVENTS = array(
    'add' => 'Zum Warenkorb hinzugefügt', 'remove' => 'Aus Warenkorb entfernt',
    'quantity' => 'Menge geändert', 'ordered' => 'Bestellung aufgegeben', 'paid' => 'Bezahlt',
    'sold' => 'Gekauft', 'failed' => 'Zahlung fehlgeschlagen', 'cancelled' => 'Storniert', 'booked' => 'Sammeltag angefragt',
);

function ready(): bool {
    return '2' === get_option( 'mb_visits_schema' );
}

// Also runs on upgrades of existing shops, where activation hooks do not run.
function install(): void {
    global $wpdb;
    if ( wp_installing() || ready() ) { return; }
    $collation = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( "CREATE TABLE {$wpdb->prefix}mb_visits (
        visit char(64) NOT NULL,
        started bigint unsigned NOT NULL,
        seen bigint unsigned NOT NULL,
        entry varchar(24) NOT NULL,
        source varchar(64) NOT NULL,
        medium varchar(40) NOT NULL,
        campaign varchar(48) NOT NULL,
        creative varchar(48) NOT NULL DEFAULT '',
        country char(2) NOT NULL,
        device varchar(12) NOT NULL,
        lang char(2) NOT NULL,
        PRIMARY KEY  (visit),
        KEY started (started),
        KEY seen (seen)
    ) $collation" );
    dbDelta( "CREATE TABLE {$wpdb->prefix}mb_events (
        id bigint unsigned NOT NULL AUTO_INCREMENT,
        visit char(64) NOT NULL,
        happened bigint unsigned NOT NULL,
        kind varchar(24) NOT NULL,
        product bigint unsigned NOT NULL DEFAULT 0,
        cents bigint unsigned NOT NULL DEFAULT 0,
        order_ref char(64) DEFAULT NULL,
        PRIMARY KEY  (id),
        KEY history (visit,id),
        UNIQUE KEY mb_order_kind (order_ref,kind)
    ) $collation" );
    if ( $wpdb->get_var( "SHOW COLUMNS FROM {$wpdb->prefix}mb_visits LIKE 'creative'" )
        && $wpdb->get_var( "SHOW COLUMNS FROM {$wpdb->prefix}mb_events LIKE 'cents'" ) ) {
        update_option( 'mb_visits_schema', '2', true );
    }
}
add_action( 'init', __NAMESPACE__ . '\\install', 20 );

function prune(): void {
    global $wpdb;
    if ( ! ready() ) { return; }
    // A withdrawn visit keeps just a short-lived block against requests still in flight.
    $result = $wpdb->query( $wpdb->prepare(
        "DELETE v,e FROM {$wpdb->prefix}mb_visits v LEFT JOIN {$wpdb->prefix}mb_events e ON e.visit=v.visit
         WHERE (v.started>0 AND v.started<%d) OR (v.started=0 AND v.seen<%d)",
        time() - RETENTION, time() - LIFETIME
    ) );
    if ( false !== $result ) { update_option( 'mb_visits_pruned', time(), true ); }
}
add_action( 'mb_visits_prune', __NAMESPACE__ . '\\prune' );
add_action( 'init', static function () {
    if ( ready() && ! wp_next_scheduled( 'mb_visits_prune' ) ) {
        wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'mb_visits_prune' );
    }
}, 21 );

function digest( $token ): string {
    return is_string( $token ) && preg_match( '/\A[a-f0-9]{32}\z/', $token ) ? hash( 'sha256', $token ) : '';
}

function current_visit(): string {
    if ( CHOICE !== ( $_COOKIE['mb_stats'] ?? '' ) || ! ready() || current_user_can( 'manage_woocommerce' ) ) { return ''; }
    return digest( $_COOKIE['mb_visit'] ?? '' );
}

function clean_tag( $value, int $length ): string {
    if ( ! is_string( $value ) || strlen( $value ) > $length || ! preg_match( '/\A[a-z][a-z0-9_-]*\z/', $value ) || preg_match( '/[0-9]{6}/', $value ) ) {
        return '';
    }
    return $value;
}

function source_name( array $data ): string {
    $source = clean_tag( $data['source'] ?? '', 40 );
    if ( $source ) { return $source; }
    $host = $data['referrer'] ?? '';
    if ( ! is_string( $host ) || strlen( $host ) > 64 || ! preg_match( '/\A[a-z0-9-]+(?:\.[a-z0-9-]+)?\.[a-z]{2,16}\z/', $host ) ) {
        return 'direct';
    }
    $domain = explode( '.', $host )[0];
    $known = array( 'google', 'bing', 'duckduckgo', 'ecosia', 'instagram', 'facebook', 'pinterest', 'linkedin', 'tiktok', 'youtube', 'chatgpt', 'whatsapp' );
    return in_array( $domain, $known, true ) ? $domain : $host;
}

function country(): string {
    // Use only the local database, never an external IP lookup or store default.
    if ( ! class_exists( '\WC_Geolocation' ) ) { return ''; }
    $ip = \WC_Geolocation::get_ip_address();
    if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) { return ''; }
    $code = \WC_Geolocation::geolocate_ip( $ip, false, false )['country'] ?? '';
    return preg_match( '/\A[A-Z]{2}\z/', $code ) ? $code : '';
}

function start_visit( string $visit, array $data ): bool {
    global $wpdb;
    $table = $wpdb->prefix . 'mb_visits';
    $now = time();
    $started = $wpdb->get_var( $wpdb->prepare( "SELECT started FROM $table WHERE visit=%s", $visit ) );
    if ( null !== $started ) { return (int) $started > $now - RETENTION; }
    if ( ! isset( PAGES[ $data['kind'] ] ) ) { return false; }
    // Keep retention working even if a host disables the WordPress cron loopback.
    if ( (int) get_option( 'mb_visits_pruned' ) < $now - HOUR_IN_SECONDS ) { prune(); }
    // Bound public writes independently of visitor IPs (the shop sits behind a proxy).
    if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE started>%d", $now - 60 ) ) >= 300 ) { return false; }
    $device = in_array( $data['device'] ?? '', array( 'phone', 'tablet', 'desktop' ), true ) ? $data['device'] : 'other';
    return false !== $wpdb->query( $wpdb->prepare(
        "INSERT INTO $table (visit,started,seen,entry,source,medium,campaign,creative,country,device,lang)
         VALUES (%s,%d,%d,%s,%s,%s,%s,%s,%s,%s,%s) ON DUPLICATE KEY UPDATE visit=visit",
        $visit, $now, $now, $data['kind'], source_name( $data ), clean_tag( $data['medium'] ?? '', 40 ),
        clean_tag( $data['campaign'] ?? '', 48 ), clean_tag( $data['creative'] ?? '', 48 ),
        country(), $device, ( $data['lang'] ?? '' ) === 'en' ? 'en' : 'de'
    ) );
}

function record( string $visit, string $kind, int $product = 0, string $order_ref = '', int $cents = 0 ): void {
    global $wpdb;
    if ( ! $visit ) { return; }
    $visits = $wpdb->prefix . 'mb_visits';
    $events = $wpdb->prefix . 'mb_events';
    $now = time();
    $background = $order_ref && 'ordered' !== $kind;
    if ( ! $background ) {
        $wpdb->query( $wpdb->prepare(
            "UPDATE $visits SET seen=GREATEST(seen,%d) WHERE visit=%s AND started>0 AND seen>=%d",
            $now, $visit, $now - LIFETIME
        ) );
    }
    if ( 'pulse' === $kind ) { return; }
    // A payment callback can arrive more than once, long after the tab was closed.
    $wpdb->query( $wpdb->prepare(
        "INSERT INTO $events (visit,happened,kind,product,order_ref,cents)
         SELECT visit,%d,%s,%d,NULLIF(%s,''),%d FROM $visits WHERE visit=%s AND started>=%d AND seen>=%d
         ON DUPLICATE KEY UPDATE id=id",
        $now, $kind, $product, $order_ref, $cents, $visit, $now - RETENTION, $background ? 0 : $now - LIFETIME
    ) );
}

function withdraw( string $visit ): void {
    global $wpdb;
    if ( ! $visit ) { return; }
    $table = $wpdb->prefix . 'mb_visits';
    // The first page request may still be in flight when consent is withdrawn.
    // Reserve its key before it can create a fresh row. Limit new tombstones.
    $known = $wpdb->get_var( $wpdb->prepare( "SELECT visit FROM $table WHERE visit=%s", $visit ) );
    if ( ! $known && (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE started=0 AND seen>%d", time() - 60 ) ) >= 300 ) { return; }
    $wpdb->query( $wpdb->prepare(
        "INSERT INTO $table (visit,started,seen,entry,source,medium,campaign,country,device,lang)
         VALUES (%s,0,%d,'','','','','','','')
         ON DUPLICATE KEY UPDATE started=0,seen=%d,entry='',source='',medium='',campaign='',creative='',country='',device='',lang=''",
        $visit, time(), time()
    ) );
    $wpdb->delete( $wpdb->prefix . 'mb_events', array( 'visit' => $visit ) );
}

function receive( \WP_REST_Request $request ) {
    global $wpdb;
    $data = $request->get_json_params();
    $kind = $data['kind'] ?? null;
    if ( ! is_string( $kind ) || ! ready() ) { return new \WP_Error( 'invalid_event', '', array( 'status' => 400 ) ); }
    if ( 'withdraw' === $kind ) {
        withdraw( digest( $data['token'] ?? '' ) );
        return new \WP_REST_Response( null, 204 );
    }
    $visit = current_visit();
    if ( ! $visit || ! ( isset( PAGES[ $kind ] ) || isset( ACTIONS[ $kind ] ) || 'pulse' === $kind ) ) {
        return new \WP_Error( 'event_denied', '', array( 'status' => 403 ) );
    }
    if ( start_visit( $visit, $data ) ) {
        $product = 0;
        if ( 'product' === $kind && is_int( $data['product'] ?? null ) && $data['product'] > 0 ) {
            $post = get_post( $data['product'] );
            if ( $post && 'product' === $post->post_type && 'publish' === $post->post_status ) { $product = $post->ID; }
        }
        if ( 'pulse' === $kind || (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}mb_events WHERE visit=%s", $visit
        ) ) < 250 ) { record( $visit, $kind, $product ); }
    }
    return new \WP_REST_Response( null, 204 );
}

add_action( 'rest_api_init', static function () {
    register_rest_route( 'maronibiene/v1', '/visit', array(
        'methods' => 'POST',
        'permission_callback' => static function ( \WP_REST_Request $request ) {
            $origin = untrailingslashit( $request->get_header( 'origin' ) ?? '' );
            $site = untrailingslashit( get_option( 'home' ) );
            return $origin === $site && $request->is_json_content_type() && strlen( $request->get_body() ) <= 768;
        },
        'callback' => __NAMESPACE__ . '\\receive',
    ) );
} );

require_once __DIR__ . '/commerce.php';
require_once __DIR__ . '/consent.php';
if ( is_admin() ) { require_once __DIR__ . '/dashboard.php'; }
