<?php
/** Deployment readiness: PHP, database and an installed WordPress must respond. */
if ( '0' !== getenv( 'KG_AUTO_SETUP' ) ) {
    define( 'WP_INSTALLING', true );
    require __DIR__ . '/wp-load.php';
    if ( ! is_blog_installed() ) {
        http_response_code( 503 );
        header( 'Content-Type: text/plain; charset=utf-8' );
        echo "not ready\n";
        exit;
    }
}
header( 'Content-Type: text/plain; charset=utf-8' );
header( 'Cache-Control: no-store' );
http_response_code( 200 );
echo "ok\n";
