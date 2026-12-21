<?php
/**
 * Title: Die Maronibiene Sprachwahl
 * Slug: maronibiene/language-switcher
 * Categories: header
 */
defined( 'ABSPATH' ) || exit;
if ( ! class_exists( 'TRP_Translate_Press' ) ) { return; }
$translate = TRP_Translate_Press::get_trp_instance();
$languages = $translate->get_component( 'settings' )->get_settings()['publish-languages'] ?? array();
if ( count( $languages ) < 2 ) { return; }
$converter = $translate->get_component( 'url_converter' );
global $TRP_LANGUAGE;
?>
<!-- wp:group {"className":"kg-wrap kg-language-bar","layout":{"type":"default"}} --><div class="wp-block-group kg-wrap kg-language-bar">
<nav class="kg-language-switcher" aria-label="<?php esc_attr_e( 'Sprache wählen', 'maronibiene' ); ?>" data-no-translation>
<?php foreach ( $languages as $code ) : ?>
<a aria-label="<?php echo esc_attr( 'de_AT' === $code ? 'Deutsch' : 'English' ); ?>" href="<?php echo esc_url( $converter->get_url_for_language( $code, null, '' ) ); ?>" hreflang="<?php echo esc_attr( str_replace( '_', '-', $code ) ); ?>" lang="<?php echo esc_attr( str_replace( '_', '-', $code ) ); ?>"<?php echo $code === $TRP_LANGUAGE ? ' aria-current="true"' : ''; ?>><?php echo esc_html( 'de_AT' === $code ? 'DE' : 'EN' ); ?></a>
<?php endforeach; ?>
</nav></div><!-- /wp:group -->
