<?php
/**
 * Title: Seite nicht gefunden
 * Slug: maronibiene/not-found
 * Inserter: no
 */
?>
<!-- wp:paragraph {"className":"kg-eyebrow"} --><p class="kg-eyebrow"><?php esc_html_e( 'SEITE NICHT GEFUNDEN', 'maronibiene' ); ?></p><!-- /wp:paragraph -->
<!-- wp:heading {"level":1} --><h1 class="wp-block-heading"><?php echo wp_kses( __( 'Hier sind wir<br>noch nicht gelandet.', 'maronibiene' ), array( 'br' => array() ) ); ?></h1><!-- /wp:heading -->
<!-- wp:paragraph --><p><?php esc_html_e( 'Diese Seite gibt es nicht oder sie wurde verschoben. Unseren Honig und die Geschichte von „Die Maronibiene“ findest du auf der Startseite.', 'maronibiene' ); ?></p><!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"kg-back-home"} --><p class="kg-back-home"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Zur Startseite', 'maronibiene' ); ?></a></p><!-- /wp:paragraph -->
