<?php
/** Install only the isolated Docker database, never an existing site. */
define( 'WP_INSTALLING', true );
require '/var/www/html/wp-load.php';
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST ) {
    fwrite( STDERR, "Unexpected environment/database. Aborted.\n" );
    exit( 1 );
}
if ( is_blog_installed() ) {
    echo "Existing local installation preserved.\n";
    exit;
}
$password = getenv( 'KG_LOCAL_ADMIN_PASSWORD' );
if ( ! $password ) {
    exit( 1 );
}
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
wp_install( 'Kastaniengold · lokale Entwicklung', 'kastaniengold-local', 'admin@example.invalid', false, '', $password, 'de_AT' );
update_option( 'home', 'http://localhost:8080' );
update_option( 'siteurl', 'http://localhost:8080' );
echo "Installed isolated local WordPress.\n";
