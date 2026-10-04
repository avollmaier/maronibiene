<?php
/** Arrange existing imprint blocks without changing legal wording or operator facts. */
function kg_imprint_sections( string $content ): string {
    if ( str_contains( $content, 'kg-imprint-grid' ) ) { return $content; }
    $intro = array();
    $sections = array();
    $current = -1;
    foreach ( parse_blocks( $content ) as $block ) {
        if ( 'core/heading' === $block['blockName'] && 2 === ( $block['attrs']['level'] ?? 2 ) ) {
            $sections[] = array();
            ++$current;
        }
        if ( $current < 0 ) { $intro[] = $block; } else { $sections[ $current ][] = $block; }
    }
    if ( ! $sections ) { return $content; }
    $grid = '';
    foreach ( $sections as $section ) {
        $grid .= '<!-- wp:group {"className":"kg-imprint-section","layout":{"type":"default"}} --><div class="wp-block-group kg-imprint-section">' . serialize_blocks( $section ) . '</div><!-- /wp:group -->';
    }
    return serialize_blocks( $intro ) . '<!-- wp:group {"className":"kg-imprint-grid","layout":{"type":"default"}} --><div class="wp-block-group kg-imprint-grid">' . $grid . '</div><!-- /wp:group -->';
}
