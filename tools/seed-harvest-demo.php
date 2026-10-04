<?php
/** Explicitly requested, repeatable local demonstration date. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) { WP_CLI::error( 'Local demonstration only.' ); }
$id = (int) get_option( 'kg_harvest_demo_slot', 0 );
if ( $id && get_post( $id ) ) { WP_CLI::success( 'Existing local demonstration date preserved: ' . $id ); return; }
$start = ( new DateTimeImmutable( '+7 days', wp_timezone() ) )->setTime( 10, 0 );
$id = wp_insert_post( array( 'post_type' => 'kg_harvest_slot', 'post_status' => 'publish', 'post_title' => 'Kastaniensammeln · lokaler Testtermin', 'post_content' => 'Dieser Termin dient ausschließlich zum Testen der Anmeldung. Er ist kein angekündigter Sammeltag und findet nicht statt.', 'meta_input' => array( 'kg_harvest_start' => $start->format( 'Y-m-d\TH:i' ), 'kg_harvest_capacity' => 12, 'kg_harvest_location' => 'Altenbach · Test-Treffpunkt, keine Anreise', '_kg_demo' => 'yes' ) ), true );
if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
update_option( 'kg_harvest_demo_slot', $id );
WP_CLI::success( 'Local demonstration date created: ' . $id );
