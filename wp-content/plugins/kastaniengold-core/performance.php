<?php
/** Purge anonymous catalogue pages when merchant data changes. */
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;
function purge_catalogue_page_cache(): void {
    if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
}
foreach ( array( 'woocommerce_update_product', 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock', 'woocommerce_product_set_stock_status' ) as $hook ) {
    add_action( $hook, __NAMESPACE__ . '\\purge_catalogue_page_cache' );
}
