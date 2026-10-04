<?php
/** Explicit local draft commerce migration; each owned product is initialized only once. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'http://localhost:8080' !== get_option( 'home' ) || 'db' !== DB_HOST ) {
    WP_CLI::error( 'Unexpected environment/database/site. Draft commerce import refused.' );
}
if ( ! class_exists( 'WooCommerce' ) ) { WP_CLI::error( 'WooCommerce required.' ); }
if ( ! get_option( 'kastaniengold_number_format_seeded' ) ) {
    foreach ( array( 'woocommerce_currency_pos' => array( 'left', 'right_space' ), 'woocommerce_price_decimal_sep' => array( '.', ',' ), 'woocommerce_price_thousand_sep' => array( ',', '.' ) ) as $option => $values ) {
        if ( $values[0] === get_option( $option ) ) { update_option( $option, $values[1] ); }
    }
    update_option( 'kastaniengold_number_format_seeded', 1 );
}
$ids = array();
foreach ( array( 'kastanienhonig', 'bluetenhonig', 'honigduo', 'geschenkbox' ) as $slug ) {
    $ids[ $slug ] = wc_get_product_id_by_sku( 'KG-V5-' . $slug );
    if ( ! $ids[ $slug ] ) { WP_CLI::error( 'Run seed-site.php first.' ); }
}
$drafts = array(
    'kastanienhonig' => array( '12.90', '0.5', 'Kastanienhonig hat einen kräftigen Geschmack mit einer herben Note. Er passt aufs Butterbrot und zu gereiftem Käse. Wenn du Honig weniger mild magst, ist das deine Sorte.' ),
    'bluetenhonig' => array( '9.90', '0.5', 'Blütenhonig ist mild und blumig. Er passt zum Frühstück, ins Joghurt und aufs Butterbrot.' ),
    'honigduo' => array( '22.80', '1', 'Ein Glas Kastanienhonig und ein Glas Blütenhonig. So kannst du zu Hause vergleichen, welcher Honig dir besser schmeckt.' ),
    'geschenkbox' => array( '26.80', '1', 'Zwei 500-g-Gläser in der Geschenkbox. Deinen Gruß legen wir auf Wunsch dazu. Geschenkbox und Kartenablauf sind noch Entwurfsdaten.' ),
);
foreach ( $drafts as $slug => $data ) {
    $product = wc_get_product( $ids[ $slug ] );
    if ( $product->get_meta( '_kastaniengold_commerce_seeded' ) ) { continue; }
    // Never replace a price or inventory already edited in the backend.
    if ( '' !== $product->get_price() || $product->managing_stock() ) {
        WP_CLI::warning( 'Existing commerce data preserved; configure manually: ' . $slug );
        continue;
    }
    $product->set_regular_price( $data[0] );
    $product->set_tax_status( 'none' ); // Local arithmetic fixture, not a tax determination.
    $product->update_meta_data( '_kastaniengold_net_kg', $data[1] );
    $product->set_description( $data[2] );
    if ( in_array( $slug, array( 'kastanienhonig', 'bluetenhonig' ), true ) ) {
        $product->set_manage_stock( true );
        $product->set_stock_quantity( 49 ); // Operator request, 4 October 2026; later stock is never reset.
        $product->set_backorders( 'no' );
    } else {
        $product->set_manage_stock( false );
        $product->update_meta_data( '_kastaniengold_bundle', 'yes' );
        $product->update_meta_data( '_kastaniengold_components', array( $ids['kastanienhonig'] => 1, $ids['bluetenhonig'] => 1 ) );
    }
    $product->update_meta_data( '_kastaniengold_commerce_seeded', 'v5-local-draft' );
    $product->save();
}
if ( 'v2' !== get_option( 'kastaniengold_shipping_draft_seeded' ) ) {
    $zones = WC_Shipping_Zones::get_zones();
    $countries = array();
    foreach ( $zones as $existing_zone ) { foreach ( $existing_zone['zone_locations'] as $location ) { if ( 'country' === $location->type ) { $countries[] = $location->code; } } }
    if ( ! in_array( 'AT', $countries, true ) ) {
        $zone = new WC_Shipping_Zone();
        $zone->set_zone_name( 'Österreich · lokaler Versandentwurf' );
        $zone->set_zone_order( 1 );
        $zone->add_location( 'AT', 'country' );
        $zone->save();
        $instance = $zone->add_shipping_method( 'flat_rate' );
        update_option( 'woocommerce_flat_rate_' . $instance . '_settings', array( 'title' => 'Versand · Österreich (Test)', 'tax_status' => 'none', 'cost' => '4.90' ) );
    }
    if ( ! in_array( 'DE', $countries, true ) ) {
        $zone = new WC_Shipping_Zone();
        $zone->set_zone_name( 'Deutschland · lokaler Versandentwurf' );
        $zone->set_zone_order( 2 );
        $zone->add_location( 'DE', 'country' );
        $zone->save();
        $instance = $zone->add_shipping_method( 'flat_rate' );
        update_option( 'woocommerce_flat_rate_' . $instance . '_settings', array( 'title' => 'Versand · Deutschland (Test)', 'tax_status' => 'none', 'cost' => '8.90' ) );
    }
    update_option( 'woocommerce_specific_ship_to_countries', array( 'AT', 'DE' ) );
    update_option( 'kastaniengold_shipping_draft_seeded', 'v2' );
}
WP_CLI::success( 'Local draft prices, shared-stock sets and AT/DE shipping calculator initialized. No payment provider enabled.' );
