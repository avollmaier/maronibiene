<?php
/**
 * Plugin Name: Die Maronibiene Core
 * Description: Produkte, Geschenkboxen und Kastaniensammeltage für Die Maronibiene.
 * Version: 0.7.0
 * Requires at least: 7.1
 * Requires PHP: 8.3
 * Requires Plugins: woocommerce
 * Text Domain: maronibiene-core
 */
namespace Maronibiene\Core;
defined( 'ABSPATH' ) || exit;
// Declared after actual local Store API, HPOS, stock and gift integration checks.
add_action( 'before_woocommerce_init', static function () {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
    }
} );
require_once __DIR__ . '/harvest-bookings.php';
require_once __DIR__ . '/submission-budget.php';
require_once __DIR__ . '/withdrawal.php';
require_once __DIR__ . '/privacy.php';
require_once __DIR__ . '/performance.php';
require_once __DIR__ . '/multilingual.php';
require_once __DIR__ . '/checkout-compat.php';
// Personalised cards and addresses must never enter a translation dictionary.
add_filter( 'trp_no_translate_selectors', static function ( $selectors ) {
    return array_merge( $selectors, array(
        '.kg-card-preview', '.woocommerce-customer-details', '.wc-block-components-address-card',
        // These live regions are already translated locally. Replacing their text moves the submit button on blur.
        '.kg-gift-count', '.kg-gift-status', '#mb-choice', '.mb-preference',
    ) );
} );
add_action( 'init', static function () { load_plugin_textdomain( 'maronibiene-core', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' ); }, -1 );

add_action( 'plugins_loaded', static function () {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', static function () {
            if ( current_user_can( 'activate_plugins' ) ) {
                echo '<div class="notice notice-warning"><p>' . esc_html__( 'Maronibiene Core benötigt WooCommerce für die Shopfunktionen.', 'maronibiene-core' ) . '</p></div>';
            }
        } );
        return;
    }
    require_once __DIR__ . '/product-fields.php';
    require_once __DIR__ . '/bundles.php';
    require_once __DIR__ . '/post-shipping.php';
    require_once __DIR__ . '/product-information.php';
    require_once __DIR__ . '/gifts.php';
    require_once __DIR__ . '/legal-documents.php';
    require_once __DIR__ . '/analytics/visits.php';
} );

add_action( 'init', static function () {
    register_block_type( __DIR__ . '/blocks/product-grid' );
} );

// WooCommerce 11.1.2 has no de_AT language pack. Use its maintained German
// translation while keeping the site locale, dates and country set to Austria.
add_action( 'init', static function () {
    if ( 'de_AT' === determine_locale() && ! is_readable( WP_LANG_DIR . '/plugins/woocommerce-de_AT.mo' ) && is_readable( WP_LANG_DIR . '/plugins/woocommerce-de_DE.mo' ) ) {
        load_textdomain( 'woocommerce', WP_LANG_DIR . '/plugins/woocommerce-de_DE.mo' );
    }
}, 0 );
add_filter( 'load_script_translation_file', static function ( $file, $handle, $domain ) {
    if ( 'woocommerce' === $domain && 'de_AT' === determine_locale() && is_string( $file ) ) {
        $fallback = str_replace( 'de_AT', 'de_DE', $file );
        if ( is_readable( $fallback ) ) { return $fallback; }
    }
    return $file;
}, 10, 3 );
