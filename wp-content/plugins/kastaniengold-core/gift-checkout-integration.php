<?php
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;

final class GiftCheckoutIntegration implements \Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface {
    public function get_name() { return 'kastaniengold-gift'; }
    public function initialize() {
        wp_register_script( 'kastaniengold-checkout-card', plugins_url( 'blocks/gift-message/frontend.js', __FILE__ ), array( 'wc-blocks-checkout', 'wc-blocks-data-store', 'wp-element', 'wp-data', 'wp-i18n' ), '0.5.5', true );
        wp_set_script_translations( 'kastaniengold-checkout-card', 'kastaniengold-core', __DIR__ . '/languages' );
    }
    public function get_script_handles() { return array( 'kastaniengold-checkout-card' ); }
    public function get_editor_script_handles() { return array(); }
    public function get_script_data() { return array(); }
}
