<?php
/** Atomic public-form budgets. Keys contain salted hashes, never contact data. */
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;

function withdrawal_budget_keys( string $email ): array {
    $hash = static fn( string $value ): string => hash_hmac( 'sha256', $value, wp_salt( 'nonce' ) );
    // Do not trust visitor-supplied forwarding headers for admission decisions.
    $visitor = $hash( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ) );
    $recipient = $hash( strtolower( $email ) );
    $limits = apply_filters( 'kastaniengold_withdrawal_limits', array( 'global_hour' => 30, 'global_day' => 200, 'visitor_hour' => 5, 'visitor_day' => 20, 'recipient_hour' => 2, 'recipient_day' => 5 ) );
    $keys = array();
    foreach ( $limits as $scope => $limit ) {
        if ( ! in_array( $scope, array( 'global_hour', 'global_day', 'visitor_hour', 'visitor_day', 'recipient_hour', 'recipient_day' ), true ) ) { continue; }
        $period = str_ends_with( $scope, '_hour' ) ? HOUR_IN_SECONDS : DAY_IN_SECONDS;
        $identity = str_starts_with( $scope, 'visitor_' ) ? $visitor : ( str_starts_with( $scope, 'recipient_' ) ? $recipient : 'global' );
        $keys[ 'kg_wb_' . $hash( $scope . ':' . $identity . ':' . (int) floor( time() / $period ) ) ] = array( 'limit' => max( 1, (int) $limit ), 'ttl' => $period + 60 );
    }
    return $keys;
}

/** Caller holds the withdrawal database advisory lock while checking/reserving. */
function reserve_withdrawal_budget( array $keys ): bool {
    foreach ( $keys as $key => $policy ) {
        if ( (int) get_transient( $key ) >= $policy['limit'] ) { return false; }
    }
    foreach ( $keys as $key => $policy ) {
        if ( ! set_transient( $key, (int) get_transient( $key ) + 1, $policy['ttl'] ) ) { return false; }
    }
    return true;
}
