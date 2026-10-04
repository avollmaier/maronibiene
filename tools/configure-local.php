<?php
/** One-time local defaults; subsequent runs preserve backend edits. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'http://localhost:8080' !== get_option( 'home' ) ) {
    WP_CLI::error( 'Unexpected environment/database/site. Aborted.' );
}
// Replace only WordPress' known English defaults; keep merchant-customized formats.
// No marketing attribution by default. Subsequent explicit backend choices are retained.
if ( ! get_option( 'kastaniengold_attribution_default_configured' ) ) {
    update_option( 'woocommerce_feature_order_attribution_enabled', 'no' );
    update_option( 'kastaniengold_attribution_default_configured', 1 );
}
if ( 'F j, Y' === get_option( 'date_format' ) ) { update_option( 'date_format', 'j. F Y' ); }
if ( 'g:i a' === get_option( 'time_format' ) ) { update_option( 'time_format', 'H:i' ); }
if ( get_option( 'kastaniengold_local_configured' ) ) {
    WP_CLI::success( 'Existing configuration preserved.' );
    return;
}
update_option( 'timezone_string', 'Europe/Vienna' );
update_option( 'blog_public', 0 );
update_option( 'woocommerce_currency', 'EUR' );
update_option( 'woocommerce_default_country', 'AT' );
update_option( 'woocommerce_allowed_countries', 'all' );
update_option( 'woocommerce_ship_to_countries', 'specific' );
update_option( 'woocommerce_specific_ship_to_countries', array( 'AT', 'DE' ) );
update_option( 'woocommerce_enable_guest_checkout', 'yes' );
update_option( 'woocommerce_enable_signup_and_login_from_checkout', 'no' );
update_option( 'woocommerce_custom_orders_table_enabled', 'yes' );
update_option( 'woocommerce_store_address', '' );
update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();
update_option( 'kastaniengold_local_configured', 1 );
WP_CLI::success( 'Local Austrian defaults configured.' );
