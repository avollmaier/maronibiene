<?php
/**
 * Title: Warenkorb-Link
 * Slug: kastaniengold/cart-link
 * Inserter: no
 */
$url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/warenkorb/' );
$count = function_exists( 'WC' ) && WC()->cart ? max( 0, (int) WC()->cart->get_cart_contents_count() ) : 0;
/* translators: %d: Number of buyer-facing cart items, excluding internal set components. */
$count_description = $count ? sprintf( _n( '%d Artikel', '%d Artikel', $count, 'kastaniengold' ), $count ) : __( 'leer', 'kastaniengold' );
?>
<!-- wp:paragraph {"className":"kg-cart-link"} -->
<p class="kg-cart-link"><a href="<?php echo esc_url( $url ); ?>"><span class="kg-cart-icon" aria-hidden="true"><span class="kg-cart-count"<?php echo $count ? '' : ' hidden'; ?>><?php echo esc_html( (string) $count ); ?></span></span><span class="kg-cart-label"><?php esc_html_e( 'Warenkorb', 'kastaniengold' ); ?></span><span class="kg-cart-count-status screen-reader-text" aria-live="polite" aria-atomic="true"><?php echo esc_html( $count_description ); ?></span></a></p>
<!-- /wp:paragraph -->
