<?php
/**
 * Title: Seite nicht gefunden
 * Slug: kastaniengold/not-found
 * Inserter: no
 */
?>
<!-- wp:paragraph {"className":"kg-eyebrow"} --><p class="kg-eyebrow"><?php esc_html_e( 'SEITE NICHT GEFUNDEN', 'kastaniengold' ); ?></p><!-- /wp:paragraph -->
<!-- wp:heading {"level":1} --><h1 class="wp-block-heading"><?php echo wp_kses( __( 'Hier sind wir<br>noch nicht gelandet.', 'kastaniengold' ), array( 'br' => array() ) ); ?></h1><!-- /wp:heading -->
<!-- wp:paragraph --><p><?php esc_html_e( 'Diese Seite gibt es nicht oder sie wurde verschoben. Unseren Honig und die Geschichte von Kastaniengold findest du auf der Startseite.', 'kastaniengold' ); ?></p><!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"kg-back-home"} --><p class="kg-back-home"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Zur Honig-Startseite', 'kastaniengold' ); ?></a></p><!-- /wp:paragraph -->
