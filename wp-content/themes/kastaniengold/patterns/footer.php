<?php
/**
 * Title: Kastaniengold Fußbereich
 * Slug: kastaniengold/footer
 * Categories: footer
 */
$pages = get_option( 'kastaniengold_seed_pages', array() );
$story = isset( $pages['geschichte'] ) ? get_permalink( $pages['geschichte'] ) : home_url( '/geschichte/' );
$chestnuts = isset( $pages['kastanien'] ) ? get_permalink( $pages['kastanien'] ) : home_url( '/kastanien/' );
$legal = get_option( 'kastaniengold_legal_pages', array() );
?>
<!-- wp:group {"className":"kg-footer kg-band","layout":{"type":"default"}} --><div class="wp-block-group kg-footer kg-band">
<!-- wp:group {"className":"kg-wrap kg-footer-top","layout":{"type":"default"}} --><div class="wp-block-group kg-wrap kg-footer-top">
<!-- wp:group {"layout":{"type":"default"}} --><div class="wp-block-group">
<!-- wp:site-logo {"width":170,"shouldSyncIcon":false} /-->
</div><!-- /wp:group -->
<!-- wp:group {"className":"kg-footer-links","layout":{"type":"default"}} --><div class="wp-block-group kg-footer-links">
<!-- wp:paragraph {"className":"kg-eyebrow"} --><p class="kg-eyebrow">KASTANIENGOLD</p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p><a href="<?php echo esc_url( home_url( '/#produkte' ) ); ?>"><?php esc_html_e( 'Unser Honig', 'kastaniengold' ); ?></a></p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p><a href="<?php echo esc_url( $chestnuts ); ?>"><?php esc_html_e( 'Kastanien selber sammeln', 'kastaniengold' ); ?></a></p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p><a href="<?php echo esc_url( $story ); ?>"><?php esc_html_e( 'Über uns', 'kastaniengold' ); ?></a></p><!-- /wp:paragraph -->
</div><!-- /wp:group -->
<!-- wp:group {"className":"kg-footer-links","layout":{"type":"default"}} --><div class="wp-block-group kg-footer-links">
<!-- wp:paragraph {"className":"kg-eyebrow"} --><p class="kg-eyebrow"><?php esc_html_e( 'SERVICE', 'kastaniengold' ); ?></p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p><a href="<?php echo esc_url( home_url( '/#fragen' ) ); ?>"><?php esc_html_e( 'Geschenke & Grußkarten', 'kastaniengold' ); ?></a></p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p><a href="<?php echo esc_url( isset( $legal['versand-zahlung'] ) ? get_permalink( $legal['versand-zahlung'] ) : home_url( '/versand-zahlung/' ) ); ?>"><?php esc_html_e( 'Versand & Zahlung', 'kastaniengold' ); ?></a></p><!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"kg-footer-withdrawal"} --><p class="kg-footer-withdrawal"><a href="<?php echo esc_url( home_url( '/widerruf/#kg-withdrawal-form' ) ); ?>"><?php esc_html_e( 'Vertrag widerrufen', 'kastaniengold' ); ?></a></p><!-- /wp:paragraph -->
</div><!-- /wp:group --></div><!-- /wp:group -->
<!-- wp:group {"className":"kg-wrap kg-footer-bottom","layout":{"type":"default"}} --><div class="wp-block-group kg-wrap kg-footer-bottom">
<!-- wp:paragraph --><p>© <?php esc_html_e( 'Kastaniengold · Südsteiermark', 'kastaniengold' ); ?></p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p><a href="<?php echo esc_url( isset( $legal['impressum'] ) ? get_permalink( $legal['impressum'] ) : home_url( '/impressum/' ) ); ?>"><?php esc_html_e( 'Impressum', 'kastaniengold' ); ?></a> · <a href="<?php echo esc_url( isset( $legal['datenschutz'] ) ? get_permalink( $legal['datenschutz'] ) : home_url( '/datenschutz/' ) ); ?>"><?php esc_html_e( 'Datenschutz', 'kastaniengold' ); ?></a> · <a href="<?php echo esc_url( isset( $legal['widerruf'] ) ? get_permalink( $legal['widerruf'] ) : home_url( '/widerruf/' ) ); ?>"><?php esc_html_e( 'Widerruf', 'kastaniengold' ); ?></a></p><!-- /wp:paragraph -->
<!-- wp:pattern {"slug":"kastaniengold/language-switcher"} /-->
</div><!-- /wp:group --></div><!-- /wp:group -->
