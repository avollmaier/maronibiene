<?php
/** Aggregate WooCommerce purchases on demand. No visit IDs or persistent customer profiles. */
namespace Maronibiene\Core\Analytics;
defined( 'ABSPATH' ) || exit;

function sales_period( array $input ): array {
    $today = current_datetime()->setTime( 0, 0 );
    $days = is_scalar( $input['days'] ?? null ) ? (int) $input['days'] : 30;
    $days = in_array( $days, array( 1, 7, 30, 90, 365 ), true ) ? $days : 30;
    $from = $today->modify( '-' . ( $days - 1 ) . ' days' );
    $to = $today;
    if ( isset( $input['from'] ) || isset( $input['to'] ) ) {
        $parse = static function ( $value ) {
            if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $value ) ) { return null; }
            $date = \DateTimeImmutable::createFromFormat( '!Y-m-d', $value, wp_timezone() );
            return $date && $date->format( 'Y-m-d' ) === $value ? $date : null;
        };
        $from = $parse( $input['from'] ?? null );
        $to = $parse( $input['to'] ?? null );
        if ( ! $from || ! $to || $from > $to || $to > $today || $from->format( 'Y' ) < 2000 ) { return array(); }
    }
    $days = (int) $from->diff( $to )->days + 1;
    return array( $from, $to, $days );
}

function cents( $amount ): int {
    return (int) round( (float) $amount * 100 );
}

function sales_orders( \DateTimeImmutable $from, \DateTimeImmutable $to ): \Generator {
    // Epoch boundaries keep both ends on local calendar days, including DST changes.
    $query = array(
        'type' => 'shop_order', 'status' => array_merge( wc_get_is_paid_statuses(), array( 'refunded' ) ),
        'date_paid' => $from->getTimestamp() . '...' . ( $to->modify( '+1 day' )->getTimestamp() - 1 ),
        'orderby' => 'ID', 'order' => 'ASC', 'limit' => 80, 'page' => 1,
    );
    do {
        $orders = wc_get_orders( $query );
        foreach ( $orders as $order ) { yield $order; }
        ++$query['page'];
    } while ( count( $orders ) === $query['limit'] );
}

function sales_summary( iterable $orders, string $interval ): array {
    $result = array_fill_keys( array( 'sales', 'orders', 'refunds', 'units', 'discounts', 'shipping', 'other_currency', 'unassigned', 'unknown', 'known_sales' ), 0 );
    $products = $buyers = $countries = $timeline = array();
    foreach ( $orders as $order ) {
        $paid = $order->get_date_paid( 'edit' );
        if ( ! $paid ) { continue; }
        if ( 'EUR' !== $order->get_currency() ) { ++$result['other_currency']; continue; }

        $gross = cents( $order->get_total() );
        $refund = cents( $order->get_total_refunded() );
        $net = $gross - $refund;
        $result['refunds'] += $refund;
        $result['sales'] += $net;
        if ( $gross > 0 && $net <= 0 ) { continue; } // Including full refunds with no mapped lines.
        ++$result['orders'];
        $result['discounts'] += cents( (float) $order->get_discount_total() + (float) $order->get_discount_tax() );
        $shipping_back = $refund ? cents( $order->get_total_shipping_refunded() + $order->get_total_shipping_tax_refunded() ) : 0;
        $result['shipping'] += cents( (float) $order->get_shipping_total() + (float) $order->get_shipping_tax() ) - $shipping_back;

        // A guest and an account using the same billing email count as one buyer in this calculation.
        $email = strtolower( trim( $order->get_billing_email( 'edit' ) ) );
        $buyer = $email ? wp_hash( $email ) : ( $order->get_customer_id() ? 'account-' . $order->get_customer_id() : '' );
        if ( $buyer ) {
            $buyers[ $buyer ] = ( $buyers[ $buyer ] ?? 0 ) + 1;
            $result['known_sales'] += $net;
        } else { ++$result['unknown']; }

        $destination = $order->get_shipping_country() ?: $order->get_billing_country();
        $countries[ $destination ] ??= array( 'sales' => 0, 'orders' => 0 );
        $countries[ $destination ]['sales'] += $net;
        ++$countries[ $destination ]['orders'];
        $bucket = wp_date( $interval, $paid->getTimestamp() );
        $timeline[ $bucket ] = ( $timeline[ $bucket ] ?? 0 ) + $net;

        $mapped = $shipping_back;
        foreach ( $order->get_items() as $id => $item ) {
            if ( $item->get_meta( '_maronibiene_parent_cart_key' ) ) { continue; }
            $quantity = (int) $item->get_quantity();
            $amount = cents( (float) $item->get_total() + (float) $item->get_total_tax() );
            if ( $refund ) {
                $quantity = max( 0, $quantity - abs( (int) $order->get_qty_refunded_for_item( $id ) ) );
                $back = (float) $order->get_total_refunded_for_item( $id );
                foreach ( array_keys( $item->get_taxes()['total'] ?? array() ) as $tax_id ) {
                    $back += abs( (float) $order->get_tax_refunded_for_item( $id, $tax_id ) );
                }
                $mapped += cents( $back );
                $amount -= cents( $back );
            }
            if ( ! $quantity && ! $amount ) { continue; }
            $key = $item->get_variation_id() ?: $item->get_product_id();
            if ( ! $key ) { $key = 'removed-' . $item->get_name(); }
            $products[ $key ] ??= array( 'name' => $item->get_name(), 'units' => 0, 'sales' => 0, 'buyers' => array(), 'known_units' => 0, 'orders' => array() );
            $products[ $key ]['sales'] += $amount;
            $products[ $key ]['units'] += $quantity;
            $result['units'] += $quantity;
            if ( $quantity ) {
                $products[ $key ]['orders'][ $order->get_id() ] = true;
                if ( $buyer ) {
                    $products[ $key ]['buyers'][ $buyer ] = true;
                    $products[ $key ]['known_units'] += $quantity;
                }
            }
        }
        $result['unassigned'] += max( 0, $refund - $mapped );
    }

    $result['buyers'] = count( $buyers );
    $result['average'] = $result['orders'] ? (int) round( $result['sales'] / $result['orders'] ) : 0;
    $result['pieces'] = $result['orders'] ? (int) round( 100 * $result['units'] / $result['orders'] ) : 0;
    $result['returning'] = count( array_filter( $buyers, static fn( $orders ) => $orders > 1 ) );
    foreach ( $products as &$row ) {
        $row['buyers'] = count( $row['buyers'] );
        $row['orders'] = count( $row['orders'] );
    }
    unset( $row );
    $by_value = static fn( $a, $b ) => $b['sales'] <=> $a['sales'];
    uasort( $products, $by_value );
    uasort( $countries, $by_value );
    return $result + compact( 'products', 'countries', 'timeline' );
}
