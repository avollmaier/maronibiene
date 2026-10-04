<?php
/**
 * Title: Honig und Kastanien mobil
 * Slug: kastaniengold/mobile-tabs
 * Inserter: no
 */
$pages = get_option( 'kastaniengold_seed_pages', array() );
$chestnuts = isset( $pages['kastanien'] ) ? get_permalink( $pages['kastanien'] ) : home_url( '/kastanien/' );
?>
<!-- wp:group {"className":"kg-wrap kg-mobile-tabs","layout":{"type":"default"}} -->
<div class="wp-block-group kg-wrap kg-mobile-tabs">
<!-- wp:paragraph {"className":"kg-mobile-honey"} --><p class="kg-mobile-honey"><a href="<?php echo esc_url( home_url( '/#produkte' ) ); ?>"><?php esc_html_e( 'Honig', 'kastaniengold' ); ?></a></p><!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"kg-mobile-chestnuts"} --><p class="kg-mobile-chestnuts"><a href="<?php echo esc_url( $chestnuts ); ?>"><?php esc_html_e( 'Kastanien', 'kastaniengold' ); ?></a></p><!-- /wp:paragraph -->
</div><!-- /wp:group -->
