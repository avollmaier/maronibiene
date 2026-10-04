<?php
/** Post shipping rules; WooCommerce owns addresses, rates, taxes and orders. */
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;

final class Post_Shipping {
    public static function countries(): array {
        return array( 'AT', 'DE', 'BE', 'BG', 'DK', 'EE', 'FI', 'FR', 'GR', 'IE', 'IT', 'HR', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SK', 'SI', 'ES', 'CZ', 'HU', 'CY' );
    }

    /** Post online Paketmarke prices including toll, checked 4 October 2026. */
    public static function tariffs(): array {
        return array(
            'AT' => array( 'name' => 'Österreich', 'countries' => array( 'AT' ), 'pm45' => '5.21', 'pm70' => '7.83', 'pm120' => '10.47' ),
            'DE' => array( 'name' => 'Deutschland', 'countries' => array( 'DE' ), 'pm45' => '12.62', 'pm70' => '18.90', 'pm120' => '25.18' ),
            'EU' => array( 'name' => 'Weitere EU-Länder', 'countries' => array_values( array_diff( self::countries(), array( 'AT', 'DE' ) ) ), 'pm45' => '16.54', 'pm70' => '22.87', 'pm120' => '29.21' ),
        );
    }

    /** Conservative model, not measurements of the actual merchant packaging. */
    public static function defaults(): array {
        return array( 'capacity45' => '2', 'capacity70' => '6', 'capacity120' => '12', 'gift_units' => '4', 'jar_kg' => '0.75', 'tare_kg' => '0.75' );
    }

    public static function excluded( string $country, string $postcode ): bool {
        $postcode = strtoupper( preg_replace( '/[\s-]/', '', $postcode ) );
        $rules = array( 'ES' => '/^(35|38|51|52)[0-9]{3}$/', 'FR' => '/^(97|98)[0-9]{3}$/', 'FI' => '/^22[0-9]{3}$/', 'DE' => '/^(27498|78266)$/', 'IT' => '/^(23041|22061)$/', 'GR' => '/^63086$/' );
        return isset( $rules[ $country ] ) && (bool) preg_match( $rules[ $country ], $postcode );
    }

    /** Keep sets together, count parents once, and pack larger items first. */
    public static function units( array $contents, array $settings ): array {
        $items = array();
        foreach ( $contents as $item ) {
            if ( isset( $item['_kg_parent'] ) || ! $item['data']->needs_shipping() ) { continue; }
            $product = $item['data'];
            if ( 'yes' === $product->get_meta( '_kastaniengold_gift_box' ) ) {
                $units = (int) $settings['gift_units'];
            } elseif ( Bundles::is_bundle( $product ) ) {
                $units = 0;
                foreach ( Bundles::components( $product ) as $id => $quantity ) {
                    if ( '0.5' !== (string) wc_get_product( $id )->get_meta( '_kastaniengold_net_kg' ) ) { return array(); }
                    $units += $quantity;
                }
            } elseif ( '0.5' === (string) $product->get_meta( '_kastaniengold_net_kg' ) ) {
                $units = 1;
            } else { return array(); } // Unknown packaging must not receive an invented rate.
            if ( $units < 1 ) { return array(); }
            $items[ $units ] = ( $items[ $units ] ?? 0 ) + (int) $item['quantity'];
        }
        krsort( $items, SORT_NUMERIC );
        return $items;
    }

    /** Each space reserves jar gross weight, including conservative gift-box space. */
    public static function plan( array $items, array $settings, array $costs ): array {
        $jar = (float) $settings['jar_kg'];
        $tare = (float) $settings['tare_kg'];
        $caps = array_map( 'intval', array( $settings['capacity45'], $settings['capacity70'], $settings['capacity120'] ) );
        if ( ! $items || $jar < 0.5 || $tare <= 0 || $tare >= 10 || $caps[0] < 1 || $caps[1] < $caps[0] || $caps[2] < $caps[1] ) { return array(); }
        $weight_limit = (int) floor( ( 10 - $tare ) / $jar );
        $caps = array_map( static fn( $cap ) => min( $cap, $weight_limit ), $caps );
        $max = $caps[2];
        $loads = array();
        foreach ( $items as $units => $quantity ) {
            if ( $units > $max || $quantity < 1 || $quantity > 10000 ) { return array(); }
            for ( $i = 0; $i < $quantity; $i++ ) {
                $placed = false;
                foreach ( $loads as &$load ) {
                    if ( $load + $units <= $max ) { $load += $units; $placed = true; break; }
                }
                unset( $load );
                if ( ! $placed ) { $loads[] = $units; }
            }
        }
        $plan = array();
        foreach ( $loads as $load ) {
            foreach ( array( 'pm45', 'pm70', 'pm120' ) as $index => $tier ) {
                if ( $load <= $caps[ $index ] ) {
                    if ( ! is_numeric( $costs[ $tier ] ) || (float) $costs[ $tier ] < 0 ) { return array(); }
                    $plan[] = array( 'tier' => $tier, 'units' => $load, 'cost' => $costs[ $tier ] );
                    break;
                }
            }
        }
        return $plan;
    }
}

add_action( 'woocommerce_shipping_init', static function () { require_once __DIR__ . '/post-shipping-method.php'; } );
add_filter( 'woocommerce_shipping_methods', static function ( $methods ) { $methods['kastaniengold_post'] = __NAMESPACE__ . '\\Post_Shipping_Method'; return $methods; } );
/** Shared validation for partial cart updates and the final checkout address. */
function validate_post_destination( $errors, $fields ) {
    if ( empty( $fields['country'] ) ) { return; }
    $country = $fields['country'];
    if ( ! isset( WC()->countries->get_shipping_countries()[ $country ] ) || ! in_array( $country, Post_Shipping::countries(), true ) ) {
        $errors->add( 'kg_shipping_country', __( 'Bitte wähle ein unterstütztes EU-Lieferland.', 'kastaniengold-core' ) );
    } elseif ( Post_Shipping::excluded( $country, $fields['postcode'] ?? '' ) ) {
        $errors->add( 'kg_shipping_territory', __( 'An diese Postleitzahl liefern wir mit der Post-Paketmarke nicht. Bitte wähle eine Lieferadresse im unterstützten EU-Gebiet.', 'kastaniengold-core' ) );
    }
}
add_action( 'woocommerce_blocks_validate_location_address_fields', static function ( $errors, $fields, $group ) {
    if ( 'shipping' === $group ) { validate_post_destination( $errors, $fields ); }
}, 10, 3 );
// CartUpdateCustomer validates native fields but does not run the additional-field hook.
add_filter( 'rest_request_before_callbacks', static function ( $response, $handler, $request ) {
    if ( null !== $response || 'POST' !== $request->get_method() || ! in_array( $request->get_route(), array( '/wc/store/v1/cart/update-customer', '/wc/store/v1/checkout' ), true ) ) { return $response; }
    $fields = $request->get_param( 'shipping_address' );
    if ( ! is_array( $fields ) ) { return $response; }
    // Partial postcode edits inherit the existing destination country.
    if ( empty( $fields['country'] ) && WC()->customer ) { $fields['country'] = WC()->customer->get_shipping_country(); }
    if ( ! isset( $fields['postcode'] ) && WC()->customer ) { $fields['postcode'] = WC()->customer->get_shipping_postcode(); }
    $errors = new \WP_Error();
    validate_post_destination( $errors, $fields );
    if ( $errors->has_errors() ) {
        foreach ( $errors->get_error_codes() as $code ) { $errors->add_data( array( 'status' => 400 ), $code ); }
        return $errors;
    }
    return $response;
}, 10, 3 );
add_filter( 'woocommerce_package_rates', static function ( $rates, $package ) {
    $destination = $package['destination'];
    return Post_Shipping::excluded( $destination['country'] ?? '', $destination['postcode'] ?? '' ) ? array() : $rates;
}, 100, 2 );
