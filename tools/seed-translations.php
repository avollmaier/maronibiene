<?php
/** Seed the verified TranslatePress dictionary API, not a parallel runtime translator. */
if ( ! defined( 'KASTANIENGOLD_DEPLOY_INITIALIZING' ) && ! defined( 'KASTANIENGOLD_DEPLOY_UPGRADING' ) && ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) ) { WP_CLI::error( 'Unexpected translation seed target.' ); }
if ( ! class_exists( 'TRP_Translate_Press' ) ) { WP_CLI::error( 'TranslatePress missing.' ); }
$translations = json_decode( file_get_contents( __DIR__ . '/english-translations.json' ), true, 512, JSON_THROW_ON_ERROR );
$query = TRP_Translate_Press::get_trp_instance()->get_component( 'query' );
$query->check_original_table();
$query->check_original_meta_table();
$gettext_tables = $query->get_query_component( 'gettext_table_creation' );
$gettext_tables->check_gettext_original_table();
$gettext_tables->check_gettext_original_meta_table();
$gettext_tables->check_gettext_table( 'de_AT' );
$gettext_tables->check_gettext_table( 'en_US' );
$query->check_table( 'de_AT', 'en_US' );
$originals = array_keys( $translations );
$existing = $query->get_existing_translations( $originals, 'en_US' );
$ids = $query->get_string_ids( $originals, 'en_US' );
$missing = array_diff( $originals, array_keys( $ids ) );
$query->insert_strings( $missing, 'en_US' );
$ids = $query->get_string_ids( $originals, 'en_US' );
$updates = array();
$previous_seed_values = array(
    'Kastaniengold heißen.' => 'The name Kastaniengold.',
    'Wie wir mit den Bienen arbeiten und wie die Kastanienfläche dazugehört, erzählen wir dir unter' => 'Read about how we work with our bees and how the chestnut orchard fits into our farm on our',
    'Eine Grußkarte kommt nur dazu, wenn du sie auswählst. Füllmenge und aktueller Preis stehen bei der' => 'A greeting card is only included if you select one. You can find the contents and current price on the',
    '. Wenn du nur die beiden Gläser möchtest, wähle das Honigduo.' => 'page. If you only want the two jars, choose the honey duo.',
);
foreach ( $translations as $original => $translated ) {
    // Never overwrite a translation edited through the plugin's visual editor.
    if ( isset( $existing[ $original ] ) && '' !== $existing[ $original ]->translated && ( ! isset( $previous_seed_values[ $original ] ) || $existing[ $original ]->translated !== $previous_seed_values[ $original ] ) ) { continue; }
    if ( ! isset( $ids[ $original ] ) ) { WP_CLI::error( 'Translation ID missing.' ); }
    $updates[] = array( 'id' => $ids[ $original ]->id, 'translated' => $translated, 'status' => TRP_Query::HUMAN_REVIEWED );
}
if ( $updates && ! $query->update_strings( $updates, 'en_US', array( 'id', 'translated', 'status' ) ) ) { WP_CLI::error( 'Translation write failed.' ); }
// Repair the native original-string references after interrupted first-time setup.
// These plugin migration methods preserve translations and are idempotent.
$last_id = 0;
foreach ( $ids as $row ) { $last_id = max( $last_id, (int) $row->id ); }
if ( $last_id && ( false === $query->original_ids_insert( 'en_US', 0, $last_id ) || false === $query->original_ids_reindex( 'en_US', 0, $last_id ) ) ) { WP_CLI::error( 'Native dictionary reference repair failed.' ); }
WP_CLI::success( count( $updates ) . ' English translations added; existing translations preserved.' );
