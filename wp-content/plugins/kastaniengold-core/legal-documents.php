<?php
/** Preserve the applicable legal documents on the order and in customer emails. */
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;

function legal_document_plain_text( string $content ): string {
    // Never render a submission form or execute a shortcode inside email.
    $content = strip_shortcodes( $content );
    $content = preg_replace( '/<!--.*?-->/s', '', $content );
    $content = preg_replace( '#<(?:br\s*/?|/p|/h[1-6]|/li|/div)>#i', "\n\n", $content );
    $text = html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    return trim( preg_replace( '/\n{3,}/', "\n\n", $text ) );
}

function capture_order_legal_documents( \WC_Order $order, ?array $page_ids = null ): void {
    if ( $order->get_meta( '_kastaniengold_legal_documents', true ) ) { return; }
    $page_ids = $page_ids ?? get_option( 'kastaniengold_legal_pages', array() );
    $documents = array();
    foreach ( array( 'widerruf', 'versand-zahlung' ) as $slug ) {
        $page = isset( $page_ids[ $slug ] ) ? get_post( (int) $page_ids[ $slug ] ) : get_page_by_path( $slug, OBJECT, 'page' );
        if ( ! $page || 'page' !== $page->post_type || 'publish' !== $page->post_status ) { continue; }
        $text = legal_document_plain_text( $page->post_content );
        if ( '' === $text ) { continue; }
        $documents[ $slug ] = array( 'title' => $page->post_title, 'text' => $text, 'url' => get_permalink( $page ), 'sha256' => hash( 'sha256', $text ) );
    }
    if ( ! $documents ) { return; }
    $order->update_meta_data( '_kastaniengold_legal_documents', array( 'captured_utc' => gmdate( 'Y-m-d\TH:i:s\Z' ), 'documents' => $documents ) );
    $order->save_meta_data();
}
add_action( 'woocommerce_store_api_checkout_order_processed', __NAMESPACE__ . '\\capture_order_legal_documents', 20 );

function display_order_legal_documents( $order, bool $sent_to_admin, bool $plain_text ): void {
    if ( $sent_to_admin || ! $order instanceof \WC_Order ) { return; }
    $snapshot = $order->get_meta( '_kastaniengold_legal_documents', true );
    if ( ! is_array( $snapshot ) || empty( $snapshot['documents'] ) ) { return; }
    foreach ( $snapshot['documents'] as $document ) {
        if ( $plain_text ) {
            echo "\n\n" . $document['title'] . "\n" . $document['text'] . "\n\n" . $document['url'] . "\n"; // Plain-text email, never HTML.
        } else {
            echo '<h2>' . esc_html( $document['title'] ) . '</h2><div style="white-space:pre-wrap;overflow-wrap:anywhere">' . esc_html( $document['text'] ) . '</div><p><a href="' . esc_url( $document['url'] ) . '">' . esc_html( $document['url'] ) . '</a></p>';
        }
    }
}
add_action( 'woocommerce_email_after_order_table', __NAMESPACE__ . '\\display_order_legal_documents', 20, 3 );
