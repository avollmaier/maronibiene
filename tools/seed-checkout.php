<?php
/** Add our native blocks without replacing merchants' page content. Local only. */
if ( ! defined( 'KASTANIENGOLD_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) ) {
    WP_CLI::error( 'Unexpected target. Checkout seed refused.' );
}
$box = wc_get_product( wc_get_product_id_by_sku( 'KG-V5-geschenkbox' ) );
if ( $box && '' === $box->get_meta( '_kastaniengold_gift_box' ) ) {
    $box->update_meta_data( '_kastaniengold_gift_box', 'yes' );
    $box->save();
}
foreach ( array( 'cart' => 'Dein Warenkorb', 'checkout' => 'Adresse, Zahlung und Prüfung' ) as $type => $title ) {
    $id = wc_get_page_id( $type );
    $page = get_post( $id );
    if ( ! $page || get_post_meta( $id, '_kastaniengold_checkout_seeded', true ) ) { continue; }
    $blocks = parse_blocks( $page->post_content );
    $found = false;
    if ( 'cart' === $type && ! has_block( 'kastaniengold/gift-options', $page ) ) {
        foreach ( $blocks as $block ) { if ( 'woocommerce/cart' === $block['blockName'] ) { $found = true; } }
        if ( $found ) { array_unshift( $blocks, parse_blocks( '<!-- wp:kastaniengold/gift-options /-->' )[0] ); }
    }
    if ( 'checkout' === $type && ! has_block( 'kastaniengold/gift-message', $page ) ) {
        $append = static function ( &$items ) use ( &$append, &$found ) {
            foreach ( $items as &$block ) {
                if ( 'woocommerce/checkout-fields-block' === $block['blockName'] ) {
                    $insert = count( $block['innerBlocks'] );
                    foreach ( $block['innerBlocks'] as $index => $child ) {
                        if ( 'woocommerce/checkout-actions-block' === $child['blockName'] ) { $insert = $index; break; }
                    }
                    array_splice( $block['innerBlocks'], $insert, 0, array( parse_blocks( '<!-- wp:kastaniengold/gift-message /-->' )[0] ) );
                    // innerContent has a null placeholder for each inner block, interleaved with markup.
                    $seen = 0;
                    foreach ( $block['innerContent'] as $index => $chunk ) {
                        if ( null === $chunk && $seen++ === $insert ) { array_splice( $block['innerContent'], $index, 0, array( null ) ); $found = true; break; }
                    }
                    if ( ! $found ) { $block['innerContent'][] = null; $found = true; }
                } elseif ( $block['innerBlocks'] ) { $append( $block['innerBlocks'] ); }
            }
        };
        $append( $blocks );
    }
    if ( ! $found ) { WP_CLI::warning( 'Native block missing/already inserted; page preserved: ' . $type ); continue; }
    $update = array( 'ID' => $id, 'post_content' => serialize_blocks( $blocks ) );
    if ( in_array( $page->post_title, array( 'Cart', 'Checkout' ), true ) ) { $update['post_title'] = $title; }
    $result = wp_update_post( $update, true );
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
    update_post_meta( $id, '_kastaniengold_checkout_seeded', 'v5-step4' );
}
// WooCommerce's generated page stores these headings in English as editable
// static blocks. Translate only the exact installation strings, including when
// our extension blocks were seeded in an earlier run; preserve all other edits.
$cart = get_post( wc_get_page_id( 'cart' ) );
if ( $cart && has_block( 'woocommerce/cart', $cart ) ) {
    $content = str_replace(
        array( '>Your cart is currently empty!</h2>', '>New in store</h2>', '>You may be interested in&hellip;</h2>' ),
        array( '>Dein Warenkorb ist noch leer.</h2>', '>Unser Honig.</h2>', '>Das passt auch dazu.</h2>' ),
        $cart->post_content
    );
    if ( $content !== $cart->post_content ) {
        add_post_meta( $cart->ID, '_kastaniengold_system_copy_backup', $cart->post_content, true );
        $result = wp_update_post( array( 'ID' => $cart->ID, 'post_content' => $content ), true );
        if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
    }
}
// Replace only the byte-identified generated empty state, not a merchant's
// edited layout. Native editable blocks provide V5's concise return-to-shop.
$cart = get_post( wc_get_page_id( 'cart' ) );
if ( $cart && has_block( 'woocommerce/cart', $cart ) ) {
    $blocks = parse_blocks( $cart->post_content );
    $changed = false;
    $rewrite = static function ( &$items ) use ( &$rewrite, &$changed ) {
        foreach ( $items as &$block ) {
            if ( 'woocommerce/empty-cart-block' === $block['blockName'] && hash_equals( '4dfb71d83ce2276c7c33739db317e3b1b7ff23876d716b9a1e8c9c911b3b3138', hash( 'sha256', serialize_block( $block ) ) ) ) {
                $block = parse_blocks( '<!-- wp:woocommerce/empty-cart-block --><div class="wp-block-woocommerce-empty-cart-block"><!-- wp:paragraph --><p>Dein Warenkorb ist noch leer.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Ein Glas oder beide Sorten im Duo? Hier findest du unseren Honig.</p><!-- /wp:paragraph --><!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( home_url( '/#produkte' ) ) . '">Honig auswählen</a></div><!-- /wp:button --></div><!-- /wp:buttons --></div><!-- /wp:woocommerce/empty-cart-block -->' )[0];
                $changed = true;
            } elseif ( $block['innerBlocks'] ) {
                $rewrite( $block['innerBlocks'] );
            }
        }
    };
    $rewrite( $blocks );
    if ( $changed ) {
        add_post_meta( $cart->ID, '_kastaniengold_system_copy_backup', $cart->post_content, true );
        $result = wp_update_post( array( 'ID' => $cart->ID, 'post_content' => serialize_blocks( $blocks ) ), true );
        if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
    }
}
WP_CLI::success( 'Gift box, native extension blocks and German cart headings initialized; existing edits preserved.' );
