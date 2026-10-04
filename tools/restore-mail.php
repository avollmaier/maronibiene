<?php
/** Installed ONLY in the disposable restore clone, never in the release image. */
defined( 'ABSPATH' ) || exit;
add_filter( 'pre_wp_mail', static function () {
    return 'staging' === wp_get_environment_type() && 'kastaniengold_restore' === DB_NAME && 'http://localhost:8091' === get_option( 'home' ) ? null : false;
}, 20 );
add_action( 'phpmailer_init', static function ( $mailer ) {
    $mailer->isSMTP();
    $mailer->Host = 'mailpit';
    $mailer->Port = 1025;
    $mailer->SMTPAuth = false;
    $mailer->SMTPAutoTLS = false;
    $mailer->SMTPSecure = '';
}, 1000 );
