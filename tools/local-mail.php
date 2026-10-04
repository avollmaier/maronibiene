<?php
/** Local-only MU plugin. This file must never be deployed to production. */
defined( 'ABSPATH' ) || exit;
add_filter( 'wp_mail_from', static function () {
    return 'wordpress@example.invalid';
} );
add_filter( 'wp_mail_from_name', static function () {
    return 'Kastaniengold · lokaler Test';
} );
add_filter( 'pre_wp_mail', static function ( $result ) {
    return 'local' === wp_get_environment_type() ? $result : false;
} );
add_action( 'phpmailer_init', static function ( $mailer ) {
    $mailer->isSMTP();
    $mailer->Host        = 'mailpit';
    $mailer->Port        = 1025;
    $mailer->SMTPAuth    = false;
    $mailer->SMTPAutoTLS = false;
    $mailer->SMTPSecure  = '';
} );
