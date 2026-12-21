<?php
/** Automatic first deployment. Never import over an existing shop. CLI only. */
if ( 'cli' !== PHP_SAPI ) { exit( 1 ); }

function kg_deploy_fail( string $message ): never {
    fwrite( STDERR, "Die Maronibiene setup: $message\n" );
    exit( 1 );
}
function kg_deploy_env( string $name, string $default = '' ): string {
    $file = getenv( $name . '_FILE' );
    return $file ? trim( file_get_contents( $file ) ) : ( getenv( $name ) ?: $default );
}
// Wait for the private database network, which is available only at runtime.
$host = kg_deploy_env( 'WORDPRESS_DB_HOST', 'mysql' );
if ( ! preg_match( '/^(\[[^\]]+\]|[^:]+)(?::([0-9]+))?$/', $host, $parts ) ) {
    kg_deploy_fail( 'WORDPRESS_DB_HOST must be a SQL hostname with optional port.' );
}
mysqli_report( MYSQLI_REPORT_OFF );
$connection = false;
$deadline = time() + 60;
do {
    $connection = mysqli_init();
    $connection->options( MYSQLI_OPT_CONNECT_TIMEOUT, 3 );
    if ( @$connection->real_connect( trim( $parts[1], '[]' ), kg_deploy_env( 'WORDPRESS_DB_USER' ), kg_deploy_env( 'WORDPRESS_DB_PASSWORD' ), kg_deploy_env( 'WORDPRESS_DB_NAME' ), (int) ( $parts[2] ?? 3306 ) ) ) { break; }
    $connection = false;
    if ( time() >= $deadline ) { kg_deploy_fail( 'Database unavailable after 60 seconds. Check WORDPRESS_DB_* and the database service; no installation was attempted.' ); }
    echo "Die Maronibiene setup: waiting for database.\n";
    sleep( 2 );
} while ( true );

// Use one database-wide lock for the complete setup, including child processes.
$lock_name = 'kg-setup-' . substr( hash( 'sha256', kg_deploy_env( 'WORDPRESS_DB_NAME' ) ), 0, 40 );
$statement = $connection->prepare( 'SELECT GET_LOCK(?, 60)' );
$statement->bind_param( 's', $lock_name );
$statement->execute();
if ( 1 !== (int) $statement->get_result()->fetch_row()[0] ) { kg_deploy_fail( 'Another setup is still running. Retry this deployment.' ); }
register_shutdown_function( static function () use ( $connection ) { $connection->close(); } );

$request_url = kg_deploy_env( 'KG_SITE_URL', 'https://' . ( getenv( 'RAILWAY_PUBLIC_DOMAIN' ) ?: 'localhost' ) );
$_SERVER['HTTP_HOST'] = (string) ( parse_url( $request_url, PHP_URL_HOST ) ?: 'localhost' );
$_SERVER['HTTPS'] = 'https' === parse_url( $request_url, PHP_URL_SCHEME ) ? 'on' : 'off';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['REQUEST_METHOD'] = 'GET';
define( 'WP_INSTALLING', true );
// All code, translations and media are already in the image. Background
// update/onboarding HTTP requests must not delay this unattended first start.
define( 'WP_HTTP_BLOCK_EXTERNAL', true );
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
// wp-load is included at global scope so wp-config and wpdb keep their globals.
$marker = $wpdb->prefix . 'maronibiene_deploy_bootstrap';
$tables = $wpdb->get_col( 'SHOW TABLES' );
if ( $wpdb->last_error ) { kg_deploy_fail( 'Unable to inspect database tables.' ); }
$owned = in_array( $marker, $tables, true );
$state = $owned ? $wpdb->get_var( "SELECT state FROM `$marker` WHERE id = 1" ) : null;
$installed = is_blog_installed();
if ( $installed && ! $owned ) { kg_deploy_fail( 'This database belongs to another installation. Select a dedicated database for Die Maronibiene.' ); }
if ( $installed && 'complete' === $state ) {
    // Repair only the known earlier bootstrap defect: HPOS was enabled before
    // its tables existed. Never reseed or reset content in a completed shop.
    if ( 'yes' === get_option( 'woocommerce_custom_orders_table_enabled' ) ) {
        $required = array_map( static fn( $name ) => $wpdb->prefix . $name, array( 'wc_orders', 'wc_order_addresses', 'wc_order_operational_data', 'wc_orders_meta' ) );
        if ( array_diff( $required, $tables ) ) { kg_deploy_wp( array( 'eval-file', __DIR__ . '/bootstrap-schema.php' ) ); }
    }
    kg_deploy_wp( array( 'eval-file', __DIR__ . '/repair-media.php' ) );
    kg_deploy_wp( array( 'eval-file', __DIR__ . '/repair-live.php' ) );
    kg_deploy_wp( array( 'eval-file', __DIR__ . '/search-visibility.php' ) );
    echo "Die Maronibiene setup: existing installation preserved; no content reseeded.\n";
    exit;
}
if ( ! $owned && $tables ) {
    kg_deploy_fail( 'Database contains tables but no installation under this prefix. Refusing to overwrite; check database name and WORDPRESS_TABLE_PREFIX.' );
}
if ( $owned && ! in_array( $state, array( 'pending', 'complete' ), true ) ) { kg_deploy_fail( 'Invalid setup marker; database preserved.' ); }

$url = kg_deploy_env( 'KG_SITE_URL' );
if ( ! $url && getenv( 'RAILWAY_PUBLIC_DOMAIN' ) ) { $url = 'https://' . getenv( 'RAILWAY_PUBLIC_DOMAIN' ); }
if ( ! filter_var( $url, FILTER_VALIDATE_URL ) || ! in_array( parse_url( $url, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) || parse_url( $url, PHP_URL_USER ) || parse_url( $url, PHP_URL_QUERY ) || parse_url( $url, PHP_URL_FRAGMENT ) ) {
    kg_deploy_fail( 'No valid site URL: Railway supplies RAILWAY_PUBLIC_DOMAIN, or set KG_SITE_URL.' );
}
$url = untrailingslashit( $url );
if ( ! $owned ) {
    $created = $wpdb->query( "CREATE TABLE `$marker` (id tinyint PRIMARY KEY, state varchar(16) NOT NULL) " . $wpdb->get_charset_collate() );
    if ( false === $created || false === $wpdb->insert( $marker, array( 'id' => 1, 'state' => 'pending' ) ) ) { kg_deploy_fail( 'Unable to record first-install ownership.' ); }
}
if ( ! $installed ) {
    $email = kg_deploy_env( 'KG_ADMIN_EMAIL', 'alois.vollm@gmail.com' );
    $login = kg_deploy_env( 'KG_ADMIN_USER', 'maronibiene' );
    if ( ! is_email( $email ) || ! validate_username( $login ) ) { kg_deploy_fail( 'Invalid administrator email or username.' ); }
    $password = kg_deploy_env( 'KG_ADMIN_PASSWORD' );
    if ( ! $password ) {
        $directory = '/var/lib/maronibiene';
        if ( ! is_dir( $directory ) && ! mkdir( $directory, 0700, true ) ) { kg_deploy_fail( 'Cannot protect generated administrator credentials.' ); }
        $file = $directory . '/initial-admin-password';
        $password = is_file( $file ) ? trim( file_get_contents( $file ) ) : bin2hex( random_bytes( 32 ) );
        if ( false === file_put_contents( $file, $password . "\n", LOCK_EX ) || ! chmod( $file, 0600 ) ) { kg_deploy_fail( 'Cannot save generated administrator credentials.' ); }
        echo "Die Maronibiene setup: generated administrator password saved privately in /var/lib/maronibiene/initial-admin-password (not in web root or logs).\n";
    }
    if ( strlen( $password ) < 16 ) { kg_deploy_fail( 'KG_ADMIN_PASSWORD must contain at least 16 characters.' ); }
    // No installation email goes to a real mailbox during automated provisioning.
    add_filter( 'pre_wp_mail', '__return_true' );
    $_SERVER['HTTP_HOST'] = (string) parse_url( $url, PHP_URL_HOST );
    $_SERVER['HTTPS'] = 'https' === parse_url( $url, PHP_URL_SCHEME ) ? 'on' : 'off';
    $_SERVER['REQUEST_URI'] = '/';
    $result = wp_install( 'Die Maronibiene', $login, $email, false, '', $password, 'de_AT' );
    if ( is_wp_error( $result ) ) { kg_deploy_fail( 'WordPress installation failed.' ); }
    update_option( 'home', $url );
    update_option( 'siteurl', $url );
    // These defaults are only for a new shop, never for an existing installation.
    foreach ( array(
        'timezone_string' => 'Europe/Vienna', 'blog_public' => 0,
        'date_format' => 'j. F Y', 'time_format' => 'H:i',
        'permalink_structure' => '/%postname%/', 'woocommerce_currency' => 'EUR',
        'woocommerce_default_country' => 'AT', 'woocommerce_allowed_countries' => 'all',
        'woocommerce_ship_to_countries' => 'specific', 'woocommerce_specific_ship_to_countries' => array( 'AT' ),
        'woocommerce_enable_guest_checkout' => 'yes',
        'woocommerce_feature_order_attribution_enabled' => 'no',
        'woocommerce_currency_pos' => 'right_space', 'woocommerce_price_decimal_sep' => ',', 'woocommerce_price_thousand_sep' => '.',
    ) as $key => $value ) { update_option( $key, $value ); }
    echo "Die Maronibiene setup: WordPress installed.\n";
}

function kg_deploy_wp( array $arguments ): void {
    $command = array_merge( array( '/usr/sbin/runuser', '-u', 'www-data', '--', PHP_BINARY, '/usr/local/bin/wp', '--path=/var/www/html', '--exec=define("WP_HTTP_BLOCK_EXTERNAL", true);' ), $arguments );
    $process = proc_open( $command, array( 0 => array( 'file', '/dev/null', 'r' ), 1 => STDOUT, 2 => STDERR ), $pipes );
    if ( ! is_resource( $process ) || 0 !== proc_close( $process ) ) { kg_deploy_fail( 'Setup step failed; it will resume on the next start.' ); }
}
// The upload volume may initially be root-owned. Content generation must run
// as the same user as Apache so later media edits remain possible in wp-admin.
$uploads = ABSPATH . 'wp-content/uploads';
if ( ! is_dir( $uploads ) && ! mkdir( $uploads, 0755, true ) ) { kg_deploy_fail( 'Cannot prepare the uploads volume.' ); }
$ownership = proc_open( array( 'chown', '-R', 'www-data:www-data', $uploads ), array( 0 => array( 'file', '/dev/null', 'r' ), 1 => STDOUT, 2 => STDERR ), $pipes );
if ( ! is_resource( $ownership ) || 0 !== proc_close( $ownership ) ) { kg_deploy_fail( 'Cannot prepare writable media storage.' ); }
putenv( 'WP_CLI_CACHE_DIR=/tmp/maronibiene-wp-cli-cache' );
kg_deploy_wp( array( 'eval-file', __DIR__ . '/bootstrap-plugins.php' ) );
kg_deploy_wp( array( 'theme', 'activate', 'maronibiene' ) );
kg_deploy_wp( array( 'eval-file', __DIR__ . '/bootstrap-content.php' ) );
kg_deploy_wp( array( 'eval-file', __DIR__ . '/search-visibility.php' ) );
if ( false === $wpdb->update( $marker, array( 'state' => 'complete' ), array( 'id' => 1 ) ) ) { kg_deploy_fail( 'Cannot record completed setup.' ); }
echo "Die Maronibiene setup: complete; pages, products, media and checkout ready. Payments remain unconfigured.\n";
