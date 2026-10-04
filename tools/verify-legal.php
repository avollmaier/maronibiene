<?php
/** Local snapshot, email and migration coverage without real customer data. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME ) { WP_CLI::error( 'Local test only.' ); }
$assert = static function ( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } WP_CLI::log( 'PASS: ' . $message ); };
$page = get_page_by_path( 'widerruf', OBJECT, 'page' );
$assert( $page && str_contains( $page->post_content, 'Muster-Widerrufsformular' ), 'statutory model form present in actual page' );
$assert( str_contains( $page->post_content, 'unmittelbaren Kosten' ) && str_contains( $page->post_content, 'Rücksendeadresse: Alois Vollmaier' ), 'confirmed return cost and address published in local draft' );
$fixture = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Legal fixture', 'post_content' => '<h2>Testbelehrung</h2><p>Unveränderter Vertragsstand.</p>[kastaniengold_withdrawal]' ), true );
if ( is_wp_error( $fixture ) ) { WP_CLI::error( 'Fixture creation failed.' ); }
$order = null;
try {
    $order = wc_create_order();
    if ( is_wp_error( $order ) ) { throw new RuntimeException( 'Order fixture failed.' ); }
    $ids = array( 'widerruf' => $fixture );
    \Kastaniengold\Core\capture_order_legal_documents( $order, $ids );
    $snapshot = wc_get_order( $order->get_id() )->get_meta( '_kastaniengold_legal_documents', true );
    $assert( str_contains( $snapshot['documents']['widerruf']['text'], 'Unveränderter Vertragsstand.' ) && ! str_contains( $snapshot['documents']['widerruf']['text'], '[kastaniengold_withdrawal]' ), 'HPOS retains legal plain text without form execution' );
    wp_update_post( array( 'ID' => $fixture, 'post_content' => '<p>Späterer anderer Text</p>' ) );
    \Kastaniengold\Core\capture_order_legal_documents( $order, $ids );
    $assert( $snapshot === wc_get_order( $order->get_id() )->get_meta( '_kastaniengold_legal_documents', true ), 'later edits or repeated checkout never rewrite order snapshot' );
    ob_start(); \Kastaniengold\Core\display_order_legal_documents( $order, false, false ); $html = ob_get_clean();
    $assert( str_contains( $html, 'Unveränderter Vertragsstand.' ) && ! str_contains( $html, '<form' ) && ! str_contains( $html, 'Späterer anderer Text' ), 'customer HTML email contains full captured text, not latest page' );
    $email = WC()->mailer()->get_emails()['WC_Email_Customer_On_Hold_Order'];
    $email->object = $order;
    $assert( str_contains( $email->get_content_html(), 'Unveränderter Vertragsstand.' ), 'native WooCommerce customer confirmation invokes legal email hook' );
    $assert( str_contains( $email->get_content_plain(), 'Unveränderter Vertragsstand.' ), 'native WooCommerce plain confirmation includes snapshot' );
    ob_start(); \Kastaniengold\Core\display_order_legal_documents( $order, false, true ); $plain = ob_get_clean();
    $assert( str_contains( $plain, 'Unveränderter Vertragsstand.' ) && ! str_contains( $plain, '<h2' ), 'plain email includes captured legal copy' );
    ob_start(); \Kastaniengold\Core\display_order_legal_documents( $order, true, false ); $admin = ob_get_clean();
    $assert( '' === $admin, 'legal text not duplicated into operator email' );
    $assert( 'pending' === $order->get_status(), 'snapshot does not declare payment or change order status' );
    WP_CLI::success( 'Legal snapshot checks passed; synthetic fixtures removed.' );
} finally {
    wp_delete_post( $fixture, true );
    if ( $order instanceof WC_Order ) { $order->delete( true ); }
}
