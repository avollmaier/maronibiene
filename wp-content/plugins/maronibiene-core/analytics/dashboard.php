<?php
/** Restricted WooCommerce visit report. All dates in the UI use the shop timezone. */
namespace Maronibiene\Core\Analytics;

defined( 'ABSPATH' ) || exit;

const REPORT_SLUG = 'mb-visits';
const PAGE_SIZE = 20;
const WINDOWS = array( 1 => '24 Stunden', 7 => '7 Tage', 30 => '30 Tage' );
const SEGMENTS = array(
    'all' => 'Alle Besuche', 'live' => 'Jetzt aktiv', 'open' => 'Ohne Bestellung beendet',
    'ordered' => 'Mit Bestellung', 'paid' => 'Bezahlt', 'booked' => 'Sammeltage',
);

add_action( 'admin_menu', static function () {
    $screen = add_submenu_page( 'woocommerce', 'Besucher & Kaufverlauf', 'Besucher & Kaufverlauf', 'manage_woocommerce', REPORT_SLUG, __NAMESPACE__ . '\\screen' );
    if ( ! $screen ) { return; }
    add_action( 'load-' . $screen, static function () {
        wp_enqueue_style( 'mb-report', plugins_url( 'dashboard.css', __FILE__ ), array(), '0.7.0' );
        wp_enqueue_script( 'mb-report', plugins_url( 'dashboard.js', __FILE__ ), array(), '0.6.0', true );
    } );
}, 60 );

function filters( array $input ): array {
    $days = (int) ( $input['days'] ?? 7 );
    $segment = is_string( $input['segment'] ?? null ) ? $input['segment'] : '';
    $source = is_string( $input['source'] ?? null ) ? $input['source'] : '';
    return array(
        'days' => isset( WINDOWS[ $days ] ) ? $days : 7,
        'segment' => isset( SEGMENTS[ $segment ] ) ? $segment : 'all',
        'source' => preg_match( '/\A[a-z0-9._-]{1,64}\z/', $source ) ? $source : '',
        'pg' => max( 1, (int) ( $input['pg'] ?? 1 ) ),
    );
}

function report_link( array $options ): string {
    return esc_url( add_query_arg( array( 'page' => REPORT_SLUG ) + $options, admin_url( 'admin.php' ) ) );
}

function screen(): void {
    if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( 'Zugriff verweigert.' ); }
    $options = filters( $_GET );
    ?>
    <div class="wrap mb-report">
        <header class="mb-head">
            <div><h1>Besucher &amp; Kaufverlauf</h1>
            <p>Besuche mit Einwilligung · Zeitangaben in <?php echo esc_html( wp_timezone_string() ); ?> · <a href="<?php echo sales_link(); ?>">Alle Umsätze &amp; Produkte</a></p></div>
            <nav aria-label="Zeitraum">
                <?php foreach ( WINDOWS as $key => $label ) : ?>
                    <a href="<?php echo report_link( array( 'days' => $key, 'pg' => 1 ) + $options ); ?>" <?php echo $options['days'] === $key ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $label ); ?></a>
                <?php endforeach; ?>
            </nav>
        </header>
        <?php if ( ! ready() ) { echo '<p>Die Statistiktabellen konnten noch nicht eingerichtet werden. Bitte Datenbankrechte prüfen.</p></div>'; return; } ?>
        <div class="mb-refresh"><button type="button" class="button" id="mb-update">Aktualisieren</button>
            <label><input id="mb-auto" type="checkbox" checked> Alle 15 Sekunden</label>
            <span id="mb-status" role="status">Stand <?php echo esc_html( wp_date( 'H:i:s' ) ); ?></span>
            <button type="button" class="button" id="mb-builder-toggle" aria-expanded="false" aria-controls="mb-builder">Kampagnenlink erstellen</button>
        </div>
        <?php campaign_builder(); ?>
        <div id="mb-data" data-nonce="<?php echo esc_attr( wp_create_nonce( REPORT_SLUG ) ); ?>">
            <?php report( $options ); ?>
        </div>
        <p>Das Besuchsland ist eine Schätzung, etwa bei VPN-Nutzung kann es abweichen. <a href="https://db-ip.com/" rel="noreferrer">IP Geolocation by DB-IP</a> · <a href="https://creativecommons.org/licenses/by/4.0/" rel="noreferrer">CC BY 4.0</a></p>
    </div>
    <?php
}

function campaign_builder(): void {
    $destinations = array( home_url( '/' ) => 'Startseite', home_url( '/kastanien/' ) => 'Kastanien' );
    foreach ( wc_get_products( array( 'status' => 'publish', 'visibility' => 'visible', 'limit' => 50 ) ) as $product ) {
        $destinations[ $product->get_permalink() ] = $product->get_name();
    }
    ?>
    <section id="mb-builder" hidden>
        <h2>Kampagnenlink erstellen</h2>
        <p>Verwende pro Anzeige ein eigenes Motiv, zum Beispiel „story“ oder „feed“. Keine Namen oder persönlichen Kennungen eingeben. Der Link wird nur hier im Browser erstellt.</p>
        <form>
            <div class="mb-fields">
                <label>Zielseite<select id="mb-destination">
                    <?php foreach ( $destinations as $url => $name ) : ?>
                        <option value="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $name ); ?></option>
                    <?php endforeach; ?>
                </select></label>
                <?php foreach ( array(
                    'source' => array( 'Quelle', 'instagram' ), 'medium' => array( 'Medium', 'social' ),
                    'campaign' => array( 'Kampagne', 'fruehling' ), 'content' => array( 'Motiv (optional)', 'story' ),
                ) as $key => list( $label, $example ) ) : ?>
                    <label><?php echo esc_html( $label ); ?>
                        <input type="text" name="utm_<?php echo esc_attr( $key ); ?>" <?php echo 'content' !== $key ? 'required' : ''; ?>
                            pattern="(?!.*[0-9]{6})[a-zA-Z][a-zA-Z0-9_\-]*" maxlength="40" autocomplete="off"
                            title="Mit einem Buchstaben beginnen. Erlaubt sind A–Z, Ziffern, Bindestrich und Unterstrich. Höchstens fünf Ziffern in Folge."
                            placeholder="<?php echo esc_attr( $example ); ?>">
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="mb-copy"><input readonly type="text" aria-label="Kampagnenlink" placeholder="Quelle, Medium und Kampagne ausfüllen">
                <button type="submit" class="button button-primary">Link kopieren</button></div>
            <small role="status"></small>
        </form>
    </section>
    <?php
}

add_action( 'wp_ajax_mb_visits', static function () {
    check_ajax_referer( REPORT_SLUG );
    if ( ! current_user_can( 'manage_woocommerce' ) || ! ready() ) { wp_send_json_error( null, 403 ); }
    ob_start();
    report( filters( $_POST ) );
    wp_send_json_success( array( 'html' => ob_get_clean(), 'time' => wp_date( 'H:i:s' ) ) );
} );

function label_source( string $name ): string {
    return 'direct' === $name ? 'Direkt / unbekannt' : ucfirst( $name );
}

function campaign_label( $row ): string {
    return implode( ' · ', array_filter( array( $row->medium, $row->campaign, $row->creative ) ) );
}

function euros( $cents ): string {
    return number_format_i18n( (int) $cents / 100, 2 ) . ' €';
}

function step_label( $event ): string {
    $label = PAGES[ $event->kind ] ?? ACTIONS[ $event->kind ] ?? SHOP_EVENTS[ $event->kind ] ?? 'Seite';
    if ( $event->product ) {
        $product = get_post( (int) $event->product );
        if ( $product && 'publish' === $product->post_status && 'product' === $product->post_type ) {
            $label .= ' · ' . $product->post_title;
        }
    }
    if ( ! empty( $event->cents ) ) { $label .= ' · ' . euros( $event->cents ); }
    return $label;
}

function report( array $options ): void {
    global $wpdb;
    $now = time();
    $start = $now - DAY_IN_SECONDS * $options['days'];
    $live = $now - 120;
    $idle = $now - LIFETIME;
    $visits = $wpdb->prefix . 'mb_visits';
    $events = $wpdb->prefix . 'mb_events';
    $where = $wpdb->prepare( 'v.started >= %d', $start );
    if ( $options['source'] ) { $where .= $wpdb->prepare( ' AND v.source=%s', $options['source'] ); }

    // One row per visit, even after repeat views, changes to bundles and payment retries.
    $summary = "SELECT v.visit, v.seen, v.source, v.medium, v.campaign, v.creative,
        MAX(e.kind='product') AS product_view, MAX(e.kind='add') AS added,
        MAX(e.kind='checkout') AS checkout, MAX(e.kind='ordered') AS ordered,
        MAX(e.kind='paid') AS paid, MAX(e.kind='booked') AS booked, SUM(e.cents) AS revenue,
        MAX(IF(e.kind IN ('add','cart','checkout','contact','address','payment','delivery','validation','submit','remove','quantity'),e.id,NULL)) AS exit_id
        FROM $visits v INNER JOIN $events e ON e.visit=v.visit WHERE $where
        GROUP BY v.visit, v.seen, v.source, v.medium, v.campaign, v.creative";
    $abandoned = "seen<$idle AND (added=1 OR checkout=1) AND ordered=0";
    $totals = $wpdb->get_row( "SELECT COUNT(*) AS visits, SUM(seen>=$live) AS active, SUM(product_view) AS products,
        SUM(added) AS carts, SUM(checkout) AS checkouts, SUM(ordered) AS orders, SUM(paid) AS payments,
        SUM(booked) AS bookings, SUM(revenue) AS revenue, SUM($abandoned) AS abandoned FROM ($summary) AS totals" );
    if ( ! $totals ) { echo '<p>Der Bericht ist vorübergehend nicht verfügbar.</p>'; return; }
    $count = (int) $totals->visits;
    $metrics = array(
        'Jetzt aktiv' => $totals->active, 'Besuche' => $count, 'Mit Bestellung' => $totals->orders,
        'Mit Zahlung' => $totals->payments, 'Abgebrochen' => $totals->abandoned, 'Sammeltag angefragt' => $totals->bookings,
    );
    if ( $options['source'] ) {
        echo '<p>Quelle <strong>' . esc_html( label_source( $options['source'] ) ) . '</strong> · <a href="' . report_link( array( 'source' => '', 'pg' => 1 ) + $options ) . '">Alle Quellen anzeigen</a></p>';
    }
    echo '<div class="mb-metrics">';
    foreach ( $metrics as $label => $amount ) {
        echo '<div><span>' . esc_html( $label ) . '</span><strong>' . esc_html( number_format_i18n( (int) $amount ) ) . '</strong></div>';
    }
    echo '</div>';
    if ( ! $count ) {
        echo '<section><h2>Noch keine Besuche im Zeitraum</h2><p>Die erste Sitzung erscheint, sobald ein Gast der Statistik zustimmt. Eigene Aufrufe als Shop-Administrator zählen nicht mit.</p></section>';
        return;
    }
    $stages = array(
        'Besuch' => $count, 'Produkt angesehen' => $totals->products, 'In den Warenkorb' => $totals->carts,
        'Kasse geöffnet' => $totals->checkouts, 'Bestellung aufgegeben' => $totals->orders, 'Bezahlt' => $totals->payments,
    );
    $sources = $wpdb->get_results( "SELECT source, medium, campaign, creative, COUNT(*) AS visits, SUM(paid) AS payments, SUM(revenue) AS revenue
        FROM ($summary) AS channels GROUP BY source,medium,campaign,creative ORDER BY revenue DESC,visits DESC,source LIMIT 100" );
    ?>
    <div class="mb-insights">
        <section><h2>Kaufverlauf</h2><p>Anteil aller Besuche je Schritt. Ein Einstieg ist an jeder Stelle möglich.</p>
            <?php foreach ( $stages as $name => $amount ) :
                $share = 100 * (int) $amount / $count; ?>
                <div class="mb-stage"><span><?php echo esc_html( $name ); ?></span>
                    <div class="mb-track"><i style="width:<?php echo esc_attr( round( $share, 2 ) ); ?>%"></i></div>
                    <b><?php echo (int) $amount; ?></b><span><?php echo esc_html( number_format_i18n( $share, 1 ) ); ?> %</span>
                </div>
            <?php endforeach; ?>
        </section>
        <section><h2>Herkunft · <?php echo esc_html( euros( $totals->revenue ) ); ?></h2>
            <p>Bis zu 100 Kampagnen nach Umsatz. Bezahlte Beträge inklusive Versand, vor Erstattungen. Ein Klick filtert nach Quelle.</p>
            <div class="mb-sources"><table><thead><tr><th>Quelle / Kampagne</th><th>Besuche</th><th>Bezahlt</th><th>Umsatz</th></tr></thead><tbody>
            <?php foreach ( $sources as $row ) : ?>
                <tr><td><a href="<?php echo report_link( array( 'source' => $row->source, 'pg' => 1 ) + $options ); ?>"><?php echo esc_html( label_source( $row->source ) ); ?></a>
                    <small><?php echo esc_html( campaign_label( $row ) ); ?></small></td>
                    <td><?php echo (int) $row->visits; ?></td><td><?php echo (int) $row->payments; ?>
                        <small><?php echo esc_html( number_format_i18n( 100 * $row->payments / $row->visits, 1 ) ); ?> %</small></td>
                    <td><?php echo esc_html( euros( $row->revenue ) ); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        </section>
    </div>
    <?php
    $segments = array( 'all' => '1=1', 'live' => "seen>=$live", 'open' => $abandoned, 'ordered' => 'ordered=1', 'paid' => 'paid=1', 'booked' => 'booked=1' );
    $sizes = array( 'all' => $count, 'live' => $totals->active, 'open' => $totals->abandoned, 'ordered' => $totals->orders, 'paid' => $totals->payments, 'booked' => $totals->bookings );
    $filter = $segments[ $options['segment'] ];
    $pages = max( 1, (int) ceil( $sizes[ $options['segment'] ] / PAGE_SIZE ) );
    $index = min( $options['pg'], $pages );
    $offset = ( $index - 1 ) * PAGE_SIZE;
    $rows = $wpdb->get_results( $wpdb->prepare(
        "SELECT v.* FROM $visits v INNER JOIN (SELECT visit FROM ($summary) AS segments WHERE $filter) selected
         ON v.visit=selected.visit ORDER BY v.seen DESC,v.visit LIMIT %d OFFSET %d", PAGE_SIZE, $offset
    ) );
    $timeline = array();
    if ( $rows ) {
        $params = implode( ',', array_fill( 0, count( $rows ), '%s' ) );
        $history = $wpdb->get_results( $wpdb->prepare(
            "SELECT visit,happened,kind,product,cents FROM $events WHERE visit IN ($params) ORDER BY id", array_column( $rows, 'visit' )
        ) );
        foreach ( $history as $event ) { $timeline[ $event->visit ][] = $event; }
    }
    ?>
    <section class="mb-sessions"><h2>Einzelne Besuche</h2>
        <p>Aktive Besuche haben in den letzten zwei Minuten ein Signal gesendet. Ein gefüllter Warenkorb oder ein Kassenaufruf ohne Bestellung zählt nach 30 Minuten Inaktivität als Abbruch. Öffne eine Zeile für den genauen Verlauf.</p>
        <nav aria-label="Besuche filtern">
            <?php foreach ( SEGMENTS as $key => $label ) : ?>
                <a href="<?php echo report_link( array( 'segment' => $key, 'pg' => 1 ) + $options ); ?>" <?php echo $options['segment'] === $key ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $label ); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if ( ! $rows ) { echo '<p>Keine passenden Besuche.</p>'; } ?>
        <?php foreach ( $rows as $row ) :
            $history = $timeline[ $row->visit ] ?? array();
            if ( ! $history ) { continue; }
            $id = strtoupper( substr( $row->visit, 0, 8 ) );
            $device = array( 'phone' => 'Mobil', 'tablet' => 'Tablet', 'desktop' => 'Desktop' )[ $row->device ] ?? 'Sonstige';
            $meta = array( $device, 'Sprache ' . strtoupper( $row->lang ) );
            $meta[] = WC()->countries->get_countries()[ $row->country ] ?? 'Land unbekannt';
            $active = $row->seen >= $live;
            ?>
            <details data-visit="<?php echo esc_attr( $id ); ?>">
                <summary>
                    <span><b><?php echo esc_html( $id ); ?></b><small><?php echo esc_html( implode( ' · ', $meta ) ); ?></small></span>
                    <span><?php echo esc_html( label_source( $row->source ) ); ?><small><?php echo esc_html( campaign_label( $row ) ); ?></small></span>
                    <span><?php echo esc_html( step_label( end( $history ) ) ); ?><small>Einstieg · <?php echo esc_html( PAGES[ $row->entry ] ?? 'Weitere Seite' ); ?></small></span>
                    <span class="<?php echo $active ? 'mb-active' : ''; ?>"><?php echo $active ? 'Aktiv' : 'Zuletzt'; ?><small><?php echo esc_html( wp_date( 'd.m. H:i:s', $row->seen ) ); ?></small></span>
                </summary>
                <ol>
                    <?php foreach ( $history as $step ) : ?>
                        <li><time><?php echo esc_html( wp_date( 'd.m. H:i:s', $step->happened ) ); ?></time><?php echo esc_html( step_label( $step ) ); ?></li>
                    <?php endforeach; ?>
                </ol>
            </details>
        <?php endforeach; ?>
        <?php if ( $pages > 1 ) : ?>
            <nav aria-label="Seiten">
                <?php if ( $index > 1 ) : ?><a href="<?php echo report_link( array( 'pg' => $index - 1 ) + $options ); ?>">Zurück</a><?php endif; ?>
                <span>Seite <?php echo (int) $index; ?> von <?php echo (int) $pages; ?></span>
                <?php if ( $index < $pages ) : ?><a href="<?php echo report_link( array( 'pg' => $index + 1 ) + $options ); ?>">Weiter</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
    <?php
    $products = $wpdb->get_results( "SELECT e.product, COUNT(DISTINCT IF(e.kind='product',e.visit,NULL)) AS views,
            COUNT(DISTINCT IF(e.kind='add',e.visit,NULL)) AS adds, COUNT(DISTINCT IF(e.kind='sold',e.visit,NULL)) AS sales
        FROM $visits v INNER JOIN $events e ON e.visit=v.visit
        WHERE $where AND e.product>0 AND e.kind IN ('product','add','sold')
        GROUP BY e.product ORDER BY views DESC,adds DESC,sales DESC LIMIT 20" );
    $exits = $totals->abandoned ? $wpdb->get_results( "SELECT e.kind, COUNT(*) AS exits
        FROM ($summary) AS s INNER JOIN $events e ON s.exit_id=e.id WHERE $abandoned GROUP BY e.kind ORDER BY exits DESC" ) : array();
    ?>
    <div class="mb-insights">
        <section><h2>Produktinteresse</h2>
            <p>Besuche pro Produkt und Schritt. Ein Set zählt als ein Produkt, auch wenn es mehrere Gläser enthält.</p>
            <?php if ( ! $products ) { echo '<p>Noch keine Produktaufrufe oder Warenkorbzugänge.</p>'; } else { ?>
                <div class="mb-sources"><table><thead><tr><th>Produkt</th><th>Detailseite</th><th>Im Korb</th><th>Bezahlt</th></tr></thead><tbody>
                <?php foreach ( $products as $item ) : ?>
                    <tr><td><?php echo esc_html( get_the_title( (int) $item->product ) ?: 'Entferntes Produkt' ); ?></td>
                        <td><?php echo (int) $item->views; ?></td><td><?php echo (int) $item->adds; ?></td><td><?php echo (int) $item->sales; ?></td></tr>
                <?php endforeach; ?>
                </tbody></table></div>
            <?php } ?>
        </section>
        <section><h2>Wo bricht der Kauf ab?</h2>
            <p>Letzter Schritt im Warenkorb oder an der Kasse bei Besuchen ohne Bestellung nach 30 Minuten Inaktivität.</p>
            <?php if ( ! $exits ) { echo '<p>Keine abgebrochenen Käufe im Zeitraum.</p>'; } ?>
            <?php foreach ( $exits as $step ) :
                $share = 100 * $step->exits / $totals->abandoned; ?>
                <div class="mb-stage"><span><?php echo esc_html( ( PAGES + ACTIONS + SHOP_EVENTS )[ $step->kind ] ); ?></span>
                    <div class="mb-track"><i style="width:<?php echo esc_attr( round( $share, 2 ) ); ?>%"></i></div>
                    <b><?php echo (int) $step->exits; ?></b><span><?php echo esc_html( number_format_i18n( $share, 1 ) ); ?> %</span>
                </div>
            <?php endforeach; ?>
        </section>
    </div>
    <?php
    $by_country = $wpdb->get_results( "SELECT v.country, COUNT(*) AS visits, SUM(s.paid) AS payments, SUM(s.revenue) AS revenue
        FROM ($summary) AS s JOIN $visits v ON s.visit=v.visit GROUP BY v.country ORDER BY visits DESC, revenue DESC" );
    $names = WC()->countries->get_countries();
    ?>
    <section><h2>Besuche nach Land</h2>
        <p>Geschätzter Standort beim ersten gemessenen Aufruf. Umsatz nur aus Besuchen mit Einwilligung, inklusive Versand und vor Erstattungen.</p>
        <div class="mb-sources"><table><thead><tr><th>Besuchsland</th><th>Besuche</th><th>Bezahlt</th><th>Kaufquote</th><th>Umsatz</th></tr></thead><tbody>
        <?php foreach ( $by_country as $row ) : ?>
            <tr><td><?php echo esc_html( $names[ $row->country ] ?? 'Unbekannt' ); ?></td>
                <td><?php echo (int) $row->visits; ?></td><td><?php echo (int) $row->payments; ?></td>
                <td><?php echo esc_html( number_format_i18n( 100 * $row->payments / $row->visits, 1 ) ); ?> %</td>
                <td><?php echo esc_html( euros( $row->revenue ) ); ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>
    <?php
}
