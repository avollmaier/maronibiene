<?php
/** Shared, cache-safe storefront markup and the privacy statement in both shop languages. */
namespace Maronibiene\Core\Analytics;

defined( 'ABSPATH' ) || exit;

function page_kind(): string {
    if ( is_order_received_page() ) { return 'confirmation'; }
    if ( is_checkout() ) { return 'checkout'; }
    if ( is_cart() ) { return 'cart'; }
    if ( is_product() ) { return 'product'; }
    if ( is_front_page() ) { return 'home'; }
    if ( is_shop() || is_product_taxonomy() ) { return 'shop'; }
    $pages = array(
        'kastanien' => 'harvest', 'geschichte' => 'story', 'impressum' => 'imprint',
        'datenschutz' => 'privacy', 'versand-zahlung' => 'shipping', 'widerruf' => 'withdrawal',
    );
    $ids = array_merge( (array) get_option( 'maronibiene_seed_pages' ), (array) get_option( 'maronibiene_legal_pages' ) );
    foreach ( $pages as $slug => $kind ) {
        if ( is_page( $ids[ $slug ] ?? $slug ) ) { return $kind; }
    }
    return 'other';
}

function english(): bool {
    return str_starts_with( determine_locale(), 'en' );
}

add_action( 'wp_enqueue_scripts', static function () {
    if ( ! ready() || current_user_can( 'manage_woocommerce' ) || is_preview() || is_customize_preview() ) { return; }
    wp_enqueue_style( 'mb-visit', plugins_url( 'consent.css', __FILE__ ), array(), '0.6.0' );
    if ( file_exists( get_theme_file_path( 'assets/papier.webp' ) ) ) {
        wp_add_inline_style( 'mb-visit', '.mb-consent{--mb-paper:url("' . esc_url_raw( get_theme_file_uri( 'assets/papier.webp' ) ) . '")}' );
    }
    wp_enqueue_script( 'mb-visit', plugins_url( 'visit.js', __FILE__ ), array(), '0.6.0', true );
} );

add_action( 'wp_footer', static function () {
    if ( ! wp_script_is( 'mb-visit', 'enqueued' ) ) { return; }
    $en = english();
    $kind = page_kind();
    $privacy = get_option( 'maronibiene_legal_pages' )['datenschutz'] ?? 0;
    $link = $privacy ? get_permalink( $privacy ) : home_url( '/datenschutz/' );
    if ( $en && function_exists( 'trp_translate' ) ) {
        $link = \TRP_Translate_Press::get_trp_instance()->get_component( 'url_converter' )->get_url_for_language( 'en_US', $link, '' );
    }
    ?>
    <div id="mb-choice" data-no-translation hidden
        data-url="<?php echo esc_url( wp_make_link_relative( get_rest_url( null, 'maronibiene/v1/visit' ) ) ); ?>"
        data-page="<?php echo esc_attr( $kind ); ?>" data-product="<?php echo 'product' === $kind ? (int) get_queried_object_id() : 0; ?>">
        <section aria-labelledby="mb-choice-title" class="mb-consent" hidden>
            <h2 id="mb-choice-title"><?php echo $en ? 'Shop statistics' : 'Shop-Statistik'; ?></h2>
            <p><?php echo $en
                ? 'May we use a cookie to measure how our campaigns perform? We store your visit, including the source, clicks, registration and order value, under a random ID for 30 days. You can withdraw consent in the footer.'
                : 'Dürfen wir per Cookie messen, wie gut unsere Werbung wirkt? Wir speichern deinen Besuch mit Herkunft, Klicks, Anmeldung und Bestellwert 30 Tage unter einer Zufallskennung. Widerruf im Fußbereich.'; ?>
                <a href="<?php echo esc_url( $link . '#shop-statistik' ); ?>"><?php echo $en ? 'Privacy details' : 'Mehr zum Datenschutz'; ?></a>
            </p>
            <div class="mb-options">
                <button type="button" data-choice="no"><?php echo $en ? 'Decline' : 'Ablehnen'; ?></button>
                <button type="button" data-choice="yes"><?php echo $en ? 'Allow' : 'Zulassen'; ?></button>
            </div>
        </section>
        <button type="button" data-no-translation class="mb-preference"
            data-revoke="<?php echo $en ? 'Withdraw statistics consent' : 'Statistik widerrufen'; ?>"
            data-open="<?php echo $en ? 'Cookie settings' : 'Cookie-Einstellungen'; ?>"></button>
    </div>
    <?php
}, 15 );

add_filter( 'the_content', static function ( $content ) {
    if ( is_admin() || ! in_the_loop() || ! is_main_query() || ! is_page( get_option( 'maronibiene_legal_pages' )['datenschutz'] ?? 'datenschutz' ) ) { return $content; }
    $text = english() ? array(
        'Optional shop statistics',
        'With your consent (Art. 6(1)(a) GDPR), we measure which campaigns bring people to the shop and where they stop. We see individual visits in real time under a random ID. This includes the referring domain or campaign tags, device category, language, times of activity, pages, products, clicks on contact links and FAQs, cart changes, checkout steps, order and payment status, order value and picking day requests. The shop uses a local copy of DB-IP Country Lite to estimate the country from the IP address. This lookup sends no visitor IP address to DB-IP.',
        'We store the statistics in our shop database on Railway for 30 days. A hashed order reference lets us match payment updates. We keep no IP addresses, names, form entries, card messages or payment details in these statistics. The visit cookie (mb_visit) expires after 30 minutes of inactivity. The preference cookie (mb_stats) remembers your choice for 180 days.',
        'You can shop with either choice. Use the footer to withdraw consent at any time. This stops further tracking and requests removal of the current visit. Earlier processing remains lawful.',
    ) : array(
        'Freiwillige Shop-Statistik',
        'Mit deiner Einwilligung (Art. 6 Abs. 1 lit. a DSGVO) werten wir aus, welche Werbung dich zu uns führt und an welchen Stellen Besuche enden. Wir sehen einzelne Besuche unter einer Zufallskennung in Echtzeit. Dazu gehören die verweisende Domain oder Kampagnenkennungen, Geräteklasse, Sprache, Aktivitätszeiten, Seiten, Produkte, Klicks auf Kontaktlinks und häufige Fragen, Warenkorbänderungen, Schritte an der Kasse, Bestell- und Zahlungsstatus, Bestellwert und Sammeltag-Anfragen. Der Shop schätzt das Land anhand der IP-Adresse mit einer lokalen Kopie von DB-IP Country Lite. Dabei wird keine Besucher-IP an DB-IP übermittelt.',
        'Die Statistik liegt 30 Tage in unserer Shop-Datenbank auf Railway. Über einen Hash des Bestellschlüssels ordnen wir spätere Zahlungsbestätigungen zu. Die Statistik speichert keine IP-Adressen, Namen, Formulareingaben, Grußtexte oder Zahlungsdetails. Das Besuchs-Cookie (mb_visit) läuft nach 30 Minuten Inaktivität ab. Das Cookie mb_stats merkt sich deine Entscheidung 180 Tage.',
        'Du kannst unabhängig von deiner Wahl einkaufen. Im Fußbereich kannst du die Einwilligung jederzeit widerrufen. Das stoppt die Erfassung und fordert die Löschung des aktuellen Besuchs an. Die Rechtmäßigkeit der bisherigen Verarbeitung bleibt davon unberührt.',
    );
    $title = array_shift( $text );
    $extra = '<section data-no-translation id="shop-statistik"><h2>' . esc_html( $title ) . '</h2>';
    foreach ( $text as $paragraph ) { $extra .= '<p>' . esc_html( $paragraph ) . '</p>'; }
    return $content . $extra . '</section>';
}, 25 );
