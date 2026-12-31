<?php
/** Merchant-only WooCommerce sales report. All dates in the shop's time zone. */
namespace Maronibiene\Core\Analytics;
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/sales-data.php';

const SALES_SLUG = 'mb-sales';
add_action( 'admin_menu', static function () {
    $screen = add_submenu_page( 'woocommerce', 'Umsatz & Produkte', 'Umsatz & Produkte', 'manage_woocommerce', SALES_SLUG, __NAMESPACE__ . '\\sales_screen' );
    if ( ! $screen ) { return; }
    add_action( 'load-' . $screen, static function () {
        wp_enqueue_style( 'mb-report', plugins_url( 'dashboard.css', __FILE__ ), array(), '0.7.0' );
        wp_enqueue_style( 'mb-sales', plugins_url( 'sales.css', __FILE__ ), array( 'mb-report' ), '0.7.0' );
    } );
}, 60 );

function sales_link( array $params = array() ): string {
    return esc_url( add_query_arg( array( 'page' => SALES_SLUG ) + $params, admin_url( 'admin.php' ) ) );
}

function ratio( $value, $count ): string {
    return $count ? number_format_i18n( $value / $count, 2 ) : '–';
}

function sales_trend( int $amount, int $before ): string {
    if ( ! $before ) { return $amount ? 'Neu im Zeitraum' : '–'; }
    $change = 100 * ( $amount - $before ) / $before;
    return ( $change > 0 ? '+' : '' ) . number_format_i18n( $change, 1 ) . ' %';
}

function chart( array $timeline, \DateTimeImmutable $from, \DateTimeImmutable $to, string $interval ): void {
    $monthly = 'Y-m' === $interval;
    $start = $monthly ? $from->modify( 'first day of this month' ) : $from;
    $bars = array();
    for ( $date = $start; $date <= $to; $date = $date->modify( $monthly ? '+1 month' : '+1 day' ) ) {
        $label = $date->format( $monthly ? 'm.Y' : 'd.m.Y' );
        $bars[ $label ] = $timeline[ $date->format( $interval ) ] ?? 0;
    }
    $max = max( 1, max( $bars ) );
    ?>
    <section class="mb-chart">
        <h2>Umsatz pro <?php echo $monthly ? 'Monat' : 'Tag'; ?></h2>
        <?php if ( ! $timeline ) { echo '<p>Keine bezahlten Bestellungen in diesem Zeitraum.</p></section>'; return; } ?>
        <p>Höchstwert · <?php echo esc_html( array_search( max( $bars ), $bars, true ) . ' · ' . euros( max( $bars ) ) ); ?></p>
        <div class="mb-plot" role="list" aria-label="Umsatzverlauf">
            <?php foreach ( $bars as $label => $amount ) : ?>
                <div role="listitem" tabindex="0" aria-label="<?php echo esc_attr( $label . ' · ' . euros( $amount ) ); ?>">
                    <i style="height:<?php echo esc_attr( round( $amount * 100 / $max, 2 ) ); ?>%"><?php if ( $amount && count( $bars ) <= 12 ) : ?><b><?php echo esc_html( euros( $amount ) ); ?></b><?php endif; ?></i>
                    <span><?php echo esc_html( $label ); ?><br><?php echo esc_html( euros( $amount ) ); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="mb-axis"><b><?php echo esc_html( array_key_first( $bars ) ); ?></b><b><?php echo esc_html( array_key_last( $bars ) ); ?></b></div>
    </section>
    <?php
}

function sales_screen(): void {
    if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( 'Zugriff verweigert.' ); }
    $period = sales_period( $_GET );
    if ( ! $period ) {
        echo '<div class="notice notice-error"><p>Bitte einen gültigen Zeitraum bis einschließlich heute auswählen. Angezeigt werden die letzten 30 Tage.</p></div>';
        $period = sales_period( array() );
    }
    list( $from, $to, $days ) = $period;
    $previous = $from->modify( "-$days days" );
    $end = $from->modify( '-1 day' );
    $interval = $days > 60 ? 'Y-m' : 'Y-m-d';
    $now = sales_summary( sales_orders( $from, $to ), $interval );
    $before = sales_summary( sales_orders( $previous, $end ), $interval );
    $today = current_datetime()->format( 'Y-m-d' );
    $countries = WC()->countries->get_countries();
    $metrics = array(
        'Gesamtumsatz' => 'sales', 'Bestellungen' => 'orders', 'Stück' => 'units', 'Käufer' => 'buyers',
        'Ø Bestellwert' => 'average', 'Ø Stück pro Kauf' => 'pieces',
    );
    // Keep products that sold only in the comparison period visible.
    foreach ( array_diff_key( $before['products'], $now['products'] ) as $key => $row ) {
        $now['products'][ $key ] = array( 'name' => $row['name'], 'units' => 0, 'orders' => 0, 'buyers' => 0, 'known_units' => 0, 'sales' => 0 );
    }
    ?>
    <div class="wrap mb-report mb-sales">
        <header class="mb-head">
            <div><h1>Umsatz &amp; Produkte</h1>
            <p>Bezahlte Bestellungen im Shop · <?php echo esc_html( wp_timezone_string() ); ?> · <a href="<?php echo report_link( array() ); ?>">Besucher &amp; Kaufverlauf</a></p></div>
            <nav aria-label="Zeitraum">
                <?php foreach ( array( 1, 7, 30, 90, 365 ) as $number ) : ?>
                    <a href="<?php echo sales_link( array( 'days' => $number ) ); ?>" <?php echo $days === $number && $to->format( 'Y-m-d' ) === $today ? 'aria-current="true"' : ''; ?>><?php echo 1 === $number ? 'Heute' : (int) $number . ' Tage'; ?></a>
                <?php endforeach; ?>
            </nav>
        </header>
        <form class="mb-dates" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" method="get">
            <input type="hidden" name="page" value="mb-sales">
            <label>Von <input type="date" name="from" required min="2000-01-01" max="<?php echo esc_attr( $today ); ?>" value="<?php echo esc_attr( $from->format( 'Y-m-d' ) ); ?>"></label>
            <label>Bis <input type="date" name="to" required min="2000-01-01" max="<?php echo esc_attr( $today ); ?>" value="<?php echo esc_attr( $to->format( 'Y-m-d' ) ); ?>"></label>
            <button type="submit" class="button button-primary">Auswerten</button>
            <span>Vergleich mit <?php echo esc_html( $previous->format( 'd.m.Y' ) . ' – ' . $end->format( 'd.m.Y' ) ); ?></span>
        </form>
        <div class="mb-metrics">
            <?php foreach ( $metrics as $title => $key ) :
                $value = $now[ $key ];
                $formatted = in_array( $key, array( 'sales', 'average' ), true ) ? euros( $value ) : ( 'pieces' === $key ? number_format_i18n( $value / 100, 2 ) : number_format_i18n( $value ) ); ?>
                <div><span><?php echo esc_html( $title ); ?></span><strong><?php echo esc_html( $formatted ); ?></strong><small><?php echo esc_html( sales_trend( $value, $before[ $key ] ) ); ?></small></div>
            <?php endforeach; ?>
        </div>
        <?php chart( $now['timeline'], $from, $to, $interval ); ?>
        <section>
            <h2>Verkäufe pro Produkt</h2>
            <p>Wie viele Stück kauft ein Käufer dieser Sorte im gewählten Zeitraum? Jedes Set zählt als ein Stück. Der Produktumsatz enthält die Steuer und schließt Versand aus.</p>
            <?php if ( $now['products'] ) : ?>
                <div class="mb-sources mb-products"><table>
                    <thead><tr><th>Produkt</th><th>Stück</th><th>Käufe</th><th>Käufer</th><th>Ø Stück / Käufer</th><th>Ø Stück / Kauf</th><th>Umsatz</th><th>Zum Vorzeitraum</th></tr></thead>
                    <tbody>
                    <?php foreach ( $now['products'] as $key => $row ) : ?>
                        <tr><td><?php echo esc_html( $row['name'] ); ?></td><td data-label="Stück"><?php echo (int) $row['units']; ?></td>
                            <td data-label="Käufe"><?php echo (int) $row['orders']; ?></td><td data-label="Käufer"><?php echo (int) $row['buyers']; ?></td>
                            <td data-label="Ø Stück / Käufer"><b><?php echo esc_html( ratio( $row['known_units'], $row['buyers'] ) ); ?></b></td>
                            <td data-label="Ø Stück / Kauf"><?php echo esc_html( ratio( $row['units'], $row['orders'] ) ); ?></td>
                            <td data-label="Umsatz"><?php echo esc_html( euros( $row['sales'] ) ); ?></td>
                            <td data-label="Zum Vorzeitraum"><?php echo esc_html( sales_trend( $row['sales'], $before['products'][ $key ]['sales'] ?? 0 ) ); ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php else : ?><p>Für diesen Zeitraum liegen keine Produktverkäufe vor.</p><?php endif; ?>
            <?php if ( $now['unassigned'] ) { echo '<p>Erstattungen ohne Produktzuordnung von ' . esc_html( euros( $now['unassigned'] ) ) . ' sind nur im Gesamtumsatz abgezogen.</p>'; } ?>
        </section>
        <div class="mb-insights">
            <section><h2>Kaufverhalten und Beträge</h2>
                <div class="mb-sources"><table><tbody>
                <?php foreach ( array(
                    'Mehrfachkäufer im Zeitraum' => $now['returning'] . ' von ' . $now['buyers'],
                    'Ø Bestellungen pro Käufer' => ratio( $now['orders'] - $now['unknown'], $now['buyers'] ),
                    'Ø Umsatz pro Käufer' => $now['buyers'] ? euros( round( $now['known_sales'] / $now['buyers'] ) ) : '–',
                    'Ø Umsatz pro Kalendertag' => euros( round( $now['sales'] / $days ) ),
                    'Versand im Gesamtumsatz' => euros( $now['shipping'] ),
                    'Gewährte Rabatte' => euros( $now['discounts'] ),
                    'Erstattungen' => euros( $now['refunds'] ),
                ) as $name => $amount ) : ?>
                    <tr><td><?php echo esc_html( $name ); ?></td><td><?php echo esc_html( $amount ); ?></td></tr>
                <?php endforeach; ?>
                </tbody></table></div>
            </section>
            <section><h2>Umsatz nach Lieferland</h2><p>Bei fehlendem Lieferland zählt das Rechnungsland.</p>
                <div class="mb-sources"><table><thead><tr><th>Land</th><th>Bestellungen</th><th>Umsatz</th></tr></thead><tbody>
                <?php foreach ( $now['countries'] as $code => $row ) : ?>
                    <tr><td><?php echo esc_html( $countries[ $code ] ?? 'Unbekannt' ); ?></td><td><?php echo (int) $row['orders']; ?></td><td><?php echo esc_html( euros( $row['sales'] ) ); ?></td></tr>
                <?php endforeach; ?>
                </tbody></table></div>
            </section>
        </div>
        <section>
            <h2>Grundlage der Auswertung</h2>
            <p>Alle bezahlten EUR-Bestellungen nach Zahlungsdatum, unabhängig von der Besuchsstatistik. Gesamtumsatz inklusive Steuern und Versand nach Rabatten und Erstattungen. Erstattungen reduzieren den ursprünglichen Zahlungszeitraum. Vollständig erstattete Bestellungen zählen nur bei den Erstattungen.</p>
            <p>Die gleiche Rechnungs-E-Mail zählt einmal pro Zeitraum, auch bei Gastkäufen. Fehlt sie, zählt das Kundenkonto. Käufe ohne beide Angaben fehlen in den Käuferdurchschnitten. Der Bericht speichert keine eigenen Kundenprofile.</p>
            <?php if ( $now['other_currency'] ) { echo '<p>Bestellungen in anderen Währungen außerhalb der Auswertung · ' . (int) $now['other_currency'] . '</p>'; } ?>
            <?php if ( 'yes' === get_option( 'woocommerce_analytics_enabled', 'yes' ) && current_user_can( 'view_woocommerce_reports' ) ) : ?>
                <nav aria-label="Weitere WooCommerce-Berichte"><b>WooCommerce Analytics</b>
                <?php foreach ( array( 'revenue' => 'Umsatz', 'products' => 'Produkte', 'orders' => 'Bestellungen', 'coupons' => 'Gutscheine', 'stock' => 'Lager' ) as $slug => $name ) : ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-admin&path=/analytics/' . $slug ) ); ?>"><?php echo esc_html( $name ); ?></a>
                <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </section>
    </div>
    <?php
}
