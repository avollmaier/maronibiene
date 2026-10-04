<?php
/**
 * Title: Kastaniengold Sprachwahl
 * Slug: kastaniengold/language-switcher
 * Categories: header
 */
defined( 'ABSPATH' ) || exit;
if ( ! function_exists( 'trp_custom_language_switcher' ) ) { return; }
$languages = trp_custom_language_switcher();
if ( count( $languages ) < 2 ) { return; }
global $TRP_LANGUAGE;
?>
<!-- wp:group {"className":"kg-wrap kg-language-bar","layout":{"type":"default"}} --><div class="wp-block-group kg-wrap kg-language-bar">
<nav class="kg-language-switcher" aria-label="<?php esc_attr_e( 'Sprache wählen', 'kastaniengold' ); ?>" data-no-translation>
<?php foreach ( $languages as $code => $language ) : ?>
<a href="<?php echo esc_url( $language['current_page_url'] ); ?>" hreflang="<?php echo esc_attr( str_replace( '_', '-', $code ) ); ?>" lang="<?php echo esc_attr( str_replace( '_', '-', $code ) ); ?>"<?php echo $code === $TRP_LANGUAGE ? ' aria-current="true"' : ''; ?>><?php echo esc_html( 'de_AT' === $code ? 'Deutsch' : 'English' ); ?></a>
<?php endforeach; ?>
</nav></div><!-- /wp:group -->
