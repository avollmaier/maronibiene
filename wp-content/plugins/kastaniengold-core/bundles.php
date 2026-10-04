<?php
/** Sets use actual zero-priced component lines; WooCommerce owns stock and reservations. */
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;

final class Bundles {
    private static bool $syncing = false;

    public static function is_bundle( $product ): bool {
        return $product && 'yes' === $product->get_meta( '_kastaniengold_bundle' );
    }

    /** Only simple, physical, independently stock-managed jars; no recursive sets. */
    public static function components( $product ): array {
        if ( ! self::is_bundle( $product ) ) { return array(); }
        $components = $product->get_meta( '_kastaniengold_components' );
        if ( ! is_array( $components ) || ! $components || $product->managing_stock() ) { return array(); }
        foreach ( $components as $id => $quantity ) {
            $child = wc_get_product( $id );
            if ( ! $child || ! $child->is_type( 'simple' ) || self::is_bundle( $child ) || ! $child->managing_stock() || $child->is_virtual() || $child->backorders_allowed() || $quantity < 1 || (int) $quantity != $quantity ) {
                return array();
            }
        }
        return $components;
    }

    public static function available( $product ): bool {
        $components = self::components( $product );
        if ( ! $components ) { return false; }
        foreach ( $components as $id => $quantity ) {
            $child = wc_get_product( $id );
            if ( ! $child->is_purchasable() || ! $child->is_in_stock() || ! $child->has_enough_stock( $quantity ) ) { return false; }
        }
        return true;
    }

    /** Logical demand counts parents and singles, never their internal child lines twice. */
    public static function demand( $cart ): array {
        $demand = array();
        foreach ( $cart->get_cart() as $item ) {
            if ( isset( $item['_kg_parent'] ) ) { continue; }
            $parts = self::is_bundle( $item['data'] ) ? self::components( $item['data'] ) : array( $item['product_id'] => 1 );
            foreach ( $parts as $id => $quantity ) {
                $demand[ $id ] = ( $demand[ $id ] ?? 0 ) + $quantity * $item['quantity'];
            }
        }
        return $demand;
    }

    public static function validate_add( $passed, $id, $quantity ) {
        if ( self::$syncing || ! $passed ) { return $passed; }
        $product = wc_get_product( $id );
        if ( ! self::is_bundle( $product ) ) { return $passed; }
        if ( ! self::available( $product ) ) {
            wc_add_notice( __( 'Dieses Set ist derzeit nicht verfügbar. Bitte wähle verfügbare Einzelgläser.', 'kastaniengold-core' ), 'error' );
            return false;
        }
        $demand = self::demand( WC()->cart );
        foreach ( self::components( $product ) as $child_id => $units ) {
            if ( ! wc_get_product( $child_id )->has_enough_stock( ( $demand[ $child_id ] ?? 0 ) + $units * $quantity ) ) {
                wc_add_notice( __( 'Für diese Menge reichen die verfügbaren Gläser nicht aus. Bitte reduziere die Menge.', 'kastaniengold-core' ), 'error' );
                return false;
            }
        }
        return true;
    }

    public static function clean_item_data( $data ) {
        // Public add-item requests cannot turn an ordinary jar into a free component.
        if ( ! self::$syncing ) { unset( $data['_kg_parent'] ); }
        return $data;
    }

    public static function sync( $cart = null ): void {
        if ( self::$syncing ) { return; }
        $cart = $cart instanceof \WC_Cart ? $cart : WC()->cart;
        if ( ! $cart ) { return; }
        self::$syncing = true;
        try {
            $expected = array();
            foreach ( $cart->get_cart() as $key => $item ) {
                if ( isset( $item['_kg_parent'] ) || ! self::is_bundle( $item['data'] ) ) { continue; }
                foreach ( self::components( $item['data'] ) as $id => $quantity ) {
                    $expected[ $key . ':' . $id ] = array( $key, $id, $item['quantity'] * $quantity );
                }
            }
            foreach ( $cart->get_cart() as $key => $item ) {
                if ( ! isset( $item['_kg_parent'] ) ) { continue; }
                $identity = $item['_kg_parent'] . ':' . $item['product_id'];
                if ( ! isset( $expected[ $identity ] ) ) {
                    $cart->remove_cart_item( $key );
                    continue;
                }
                $cart->set_quantity( $key, $expected[ $identity ][2], false );
                unset( $expected[ $identity ] );
            }
            foreach ( $expected as $part ) {
                $cart->add_to_cart( $part[1], $part[2], 0, array(), array( '_kg_parent' => $part[0] ) );
            }
            foreach ( $cart->cart_contents as $key => $item ) {
                if ( ! isset( $item['_kg_parent'] ) ) { continue; }
                // Clone: never change the price of another line containing the same jar.
                $cart->cart_contents[ $key ]['data'] = clone $item['data'];
                $cart->cart_contents[ $key ]['data']->set_price( 0 );
                $cart->cart_contents[ $key ]['data']->set_weight( 0 );
            }
        } finally {
            self::$syncing = false;
        }
    }

    public static function errors( $errors, $cart ): void {
        foreach ( $cart->get_cart() as $key => $item ) {
            if ( isset( $item['_kg_parent'] ) || ! self::is_bundle( $item['data'] ) ) { continue; }
            $parts = self::components( $item['data'] );
            if ( ! $parts || ! self::available( $item['data'] ) ) {
                $errors->add( 'kastaniengold_bundle_unavailable', __( 'Ein Set ist nicht mehr verfügbar. Bitte ändere deinen Warenkorb.', 'kastaniengold-core' ) );
            }
            foreach ( $parts as $id => $quantity ) {
                $actual = 0;
                foreach ( $cart->get_cart() as $child ) {
                    if ( ( $child['_kg_parent'] ?? '' ) === $key && $child['product_id'] === (int) $id ) { $actual += $child['quantity']; }
                }
                if ( $actual != $quantity * $item['quantity'] ) {
                    $errors->add( 'kastaniengold_bundle_incomplete', __( 'Das Set konnte nicht vollständig zusammengestellt werden. Bitte ändere deinen Warenkorb.', 'kastaniengold-core' ) );
                }
            }
        }
        foreach ( self::demand( $cart ) as $id => $quantity ) {
            $product = wc_get_product( $id );
            if ( $product && $product->managing_stock() && ! $product->has_enough_stock( $quantity ) ) {
                $errors->add( 'kastaniengold_shared_stock', __( 'Die Menge der Einzelgläser und Sets übersteigt den verfügbaren Bestand. Bitte reduziere die Menge.', 'kastaniengold-core' ) );
            }
        }
    }
}

add_filter( 'woocommerce_add_to_cart_validation', array( Bundles::class, 'validate_add' ), 10, 3 );
add_filter( 'woocommerce_add_cart_item_data', array( Bundles::class, 'clean_item_data' ) );
add_action( 'woocommerce_add_to_cart', array( Bundles::class, 'sync' ), 5, 0 );
add_action( 'woocommerce_before_calculate_totals', array( Bundles::class, 'sync' ), 5 );
add_action( 'woocommerce_cart_loaded_from_session', array( Bundles::class, 'sync' ), 5 );
add_action( 'woocommerce_store_api_cart_errors', array( Bundles::class, 'errors' ), 10, 2 );
add_action( 'woocommerce_check_cart_items', static function () {
    $errors = new \WP_Error();
    Bundles::errors( $errors, WC()->cart );
    foreach ( $errors->get_error_messages() as $message ) { wc_add_notice( $message, 'error' ); }
} );
add_filter( 'woocommerce_product_is_in_stock', static function ( $available, $product ) {
    return Bundles::is_bundle( $product ) ? $available && Bundles::available( $product ) : $available;
}, 10, 2 );
add_filter( 'woocommerce_cart_item_visible', static function ( $visible, $item ) { return isset( $item['_kg_parent'] ) ? false : $visible; }, 10, 2 );
add_filter( 'woocommerce_checkout_cart_item_visible', static function ( $visible, $item ) { return isset( $item['_kg_parent'] ) ? false : $visible; }, 10, 2 );
add_filter( 'woocommerce_cart_contents_count', static function ( $count ) {
    if ( WC()->cart ) {
        foreach ( WC()->cart->get_cart() as $item ) {
            if ( isset( $item['_kg_parent'] ) ) { $count -= $item['quantity']; }
        }
    }
    return $count;
} );
add_filter( 'woocommerce_order_item_visible', static function ( $visible, $item ) { return $item->get_meta( '_kastaniengold_parent_cart_key' ) ? false : $visible; }, 10, 2 );
add_action( 'woocommerce_checkout_create_order_line_item', static function ( $item, $key, $values ) {
    if ( isset( $values['_kg_parent'] ) ) { $item->add_meta_data( '_kastaniengold_parent_cart_key', $values['_kg_parent'], true ); }
}, 10, 3 );
add_action( 'woocommerce_blocks_loaded', static function () {
    woocommerce_store_api_register_endpoint_data( array(
        'endpoint' => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema::IDENTIFIER,
        'namespace' => 'kastaniengold',
        'data_callback' => static function ( $item ) { return array( 'component' => isset( $item['_kg_parent'] ) ); },
        'schema_callback' => static function () { return array( 'component' => array( 'description' => 'Internal stock component of a set.', 'type' => 'boolean', 'readonly' => true ) ); },
        'schema_type' => ARRAY_A,
    ) );
} );
add_action( 'wp_enqueue_scripts', static function () {
    if ( is_cart() || is_checkout() ) {
        wp_enqueue_script( 'kastaniengold-cart-items', plugins_url( 'cart-items.js', __FILE__ ), array( 'wc-blocks-checkout', 'wp-i18n' ), '0.3.1', true );
    }
} );
