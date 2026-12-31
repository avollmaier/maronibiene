<?php
/** Country-only lookup for consenting visits. No IP queries leave the shop. */
namespace Maronibiene\Core\Analytics;

defined( 'ABSPATH' ) || exit;

const COUNTRY_BASE = '/opt/maronibiene/geoip/country.mmdb';
const COUNTRY_CACHE = '/var/cache/maronibiene/country.mmdb';

function country_from_file( string $file, string $ip ): string {
    if ( ! is_readable( $file ) || ! class_exists( '\MaxMind\Db\Reader' ) ) { return ''; }
    try {
        $reader = new \MaxMind\Db\Reader( $file );
        try {
            if ( 'DBIP-Country-Lite' !== $reader->metadata()->databaseType ) { return ''; }
            $code = $reader->get( $ip )['country']['iso_code'] ?? '';
            return valid_country( $code );
        } finally {
            $reader->close();
        }
    } catch ( \Throwable $e ) {
        return ''; // A bad data file must not affect shopping.
    }
}

function valid_country( $code ): string {
    return is_string( $code ) && preg_match( '/\A[A-Z]{2}\z/', $code ) && ! in_array( $code, array( 'XX', 'ZZ' ), true ) ? $code : '';
}

function country(): string {
    if ( ! class_exists( '\WC_Geolocation' ) ) { return ''; }
    $ip = \WC_Geolocation::get_ip_address();
    if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) { return ''; }
    foreach ( array( COUNTRY_CACHE, COUNTRY_BASE ) as $file ) {
        $code = country_from_file( $file, $ip );
        if ( $code ) { return $code; }
    }
    // Local development and sites with an existing WooCommerce geolocation integration.
    return valid_country( \WC_Geolocation::geolocate_ip( $ip, false, false )['country'] ?? '' );
}

// A single monthly archive, independent of visitors. Retain the previous copy on any failure.
function refresh_country_data(): void {
    $directory = dirname( COUNTRY_CACHE );
    $month = gmdate( 'Y-m' );
    if ( ! is_writable( $directory ) || ( is_readable( COUNTRY_CACHE ) && $month === get_option( 'mb_country_month' ) ) ) { return; }
    if ( '2026-12' === $month && is_readable( COUNTRY_BASE ) ) { return; }
    $archive = tempnam( $directory, 'mb-country-' );
    if ( ! $archive ) { return; }
    $out = $archive . '.mmdb';
    try {
        $result = wp_safe_remote_get( "https://download.db-ip.com/free/dbip-country-lite-$month.mmdb.gz", array(
            'timeout' => 25, 'redirection' => 0, 'stream' => true, 'filename' => $archive, 'limit_response_size' => 12 * MB_IN_BYTES,
        ) );
        if ( is_wp_error( $result ) || 200 !== wp_remote_retrieve_response_code( $result ) ) { return; }
        $contents = @gzdecode( file_get_contents( $archive ), 24 * MB_IN_BYTES );
        if ( ! $contents || strlen( $contents ) !== file_put_contents( $out, $contents ) ) { return; }
        unset( $contents );
        if ( ! country_from_file( $out, '8.8.8.8' ) || ! country_from_file( $out, '2001:4860:4860::8888' ) ) { return; }
        if ( rename( $out, COUNTRY_CACHE ) ) { update_option( 'mb_country_month', $month, false ); }
    } finally {
        if ( is_file( $out ) ) { wp_delete_file( $out ); }
        wp_delete_file( $archive );
    }
}
add_action( 'mb_country_refresh', __NAMESPACE__ . '\\refresh_country_data' );
add_action( 'init', static function () {
    if ( is_readable( COUNTRY_BASE ) && ! wp_next_scheduled( 'mb_country_refresh' ) ) {
        wp_schedule_event( time() + 300, 'daily', 'mb_country_refresh' );
    }
} );
