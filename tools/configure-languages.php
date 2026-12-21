<?php
/** Local-only, one-time TranslatePress setup. Existing later settings are preserved. */
if ( ! defined( 'MARONIBIENE_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'maronibiene_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) ) { WP_CLI::error( 'Unexpected language setup target.' ); }
if ( ! class_exists( 'TRP_Translate_Press' ) ) { WP_CLI::error( 'TranslatePress must be installed first.' ); }
if ( ! get_option( 'maronibiene_languages_configured' ) ) {
    $settings = get_option( 'trp_settings', array() );
    $settings['default-language'] = 'de_AT';
    $settings['translation-languages'] = array( 'de_AT', 'en_US' );
    $settings['publish-languages'] = array( 'de_AT', 'en_US' );
    $settings['url-slugs'] = array( 'de_AT' => 'de', 'en_US' => 'en' );
    $settings['add-subdirectory-to-default-language'] = 'no';
    $settings['force-language-to-custom-links'] = 'yes';
    $settings['trp-ls-floater'] = 'no';
    update_option( 'trp_settings', $settings );
    // Let TranslatePress resolve x-default to the corresponding Austrian page.
    $advanced = get_option( 'trp_advanced_settings', array() );
    if ( empty( $advanced['enable_hreflang_xdefault'] ) || 'disabled' === $advanced['enable_hreflang_xdefault'] ) {
        $advanced['enable_hreflang_xdefault'] = $settings['default-language'];
        update_option( 'trp_advanced_settings', $advanced );
    }
    update_option( 'maronibiene_languages_configured', 1 );
    flush_rewrite_rules( false );
}
WP_CLI::success( 'Deutsch and English enabled in TranslatePress; no external automatic translation service configured.' );
// TranslatePress 3.x keeps its floating-switcher layout separately from legacy settings.
if ( ! get_option( 'maronibiene_language_floater_positioned' ) ) {
    $switcher = get_option( 'trp_language_switcher_settings', array() );
    foreach ( array( 'desktop', 'mobile' ) as $viewport ) { $switcher['floater']['layoutCustomizer'][ $viewport ]['position'] = 'bottom-right'; }
    update_option( 'trp_language_switcher_settings', $switcher );
    update_option( 'maronibiene_language_floater_positioned', 1 );
}
if ( ! get_option( 'maronibiene_language_floater_docked' ) ) {
    $switcher = get_option( 'trp_language_switcher_settings', array() );
    $switcher['floater']['enabled'] = false;
    update_option( 'trp_language_switcher_settings', $switcher );
    update_option( 'maronibiene_language_floater_docked', 1 );
}
