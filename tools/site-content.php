<?php
/** Native, editable block content for local V5 setup. */
namespace Kastaniengold\Setup;
require_once __DIR__ . '/faq-copy.php';

function block( string $name, string $html = '', array $attrs = array(), bool $dynamic = false ): string {
    $attributes = $attrs ? ' ' . serialize_block_attributes( $attrs ) : '';
    return $dynamic ? "<!-- wp:$name$attributes /-->" : "<!-- wp:$name$attributes -->$html<!-- /wp:$name -->";
}
function p( string $text, string $class = '' ): string {
    return block( 'paragraph', '<p' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>' . $text . '</p>', $class ? array( 'className' => $class ) : array() );
}
function h( string $text, int $level = 2 ): string {
    return block( 'heading', '<h' . $level . ' class="wp-block-heading">' . $text . '</h' . $level . '>', array( 'level' => $level ) );
}
function group( string $content, string $class = '', string $anchor = '', string $tag = 'div' ): string {
    $attrs = array( 'className' => $class, 'layout' => array( 'type' => 'default' ) );
    if ( $anchor ) { $attrs['anchor'] = $anchor; }
    if ( 'div' !== $tag ) { $attrs['tagName'] = $tag; }
    return block( 'group', '<' . $tag . ( $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ) . ' class="wp-block-group ' . esc_attr( $class ) . '">' . $content . '</' . $tag . '>', $attrs );
}
function image( int $id, string $alt, string $class = '' ): string {
    return block( 'image', '<figure class="wp-block-image size-full' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '"><img src="' . esc_url( wp_get_attachment_url( $id ) ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . $id . '"/></figure>', array( 'id' => $id, 'sizeSlug' => 'full', 'linkDestination' => 'none', 'className' => $class ) );
}
function button( string $text, string $url, bool $secondary = false ): string {
    $class = $secondary ? 'is-style-outline' : '';
    $html = '<div class="wp-block-button' . ( $class ? ' ' . $class : '' ) . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a></div>';
    return block( 'button', $html, $class ? array( 'className' => $class ) : array() );
}
function buttons( string $content ): string {
    return block( 'buttons', '<div class="wp-block-buttons">' . $content . '</div>' );
}
function details( string $question, string|array $answer ): string {
    $paragraphs = '';
    foreach ( (array) $answer as $paragraph ) { $paragraphs .= p( $paragraph ); }
    return block( 'details', '<details class="wp-block-details"><summary>' . esc_html( $question ) . '</summary>' . $paragraphs . '</details>' );
}
function checklist( array $items ): string {
    $content = '';
    foreach ( $items as $item ) {
        $content .= block( 'list-item', '<li>' . esc_html( $item ) . '</li>' );
    }
    return block( 'list', '<ul class="wp-block-list kg-checklist">' . $content . '</ul>', array( 'className' => 'kg-checklist' ) );
}
function portraits( array $media ): string {
    return group(
        group( image( $media['alois'], 'Alois Vollmaier mit einer Bienenwabe' ) . h( 'Alois Vollmaier', 3 ) ) .
        group( image( $media['nina'], 'Nina Waltl bei den Bienen' ) . h( 'Nina Waltl', 3 ) ), 'kg-portraits'
    );
}
function home( array $media, array $urls ): string {
    $intro = p( 'IMKEREI KASTANIENGOLD', 'kg-eyebrow' ) . h( 'Honig aus der<br>Südsteiermark.', 1 ) .
        p( 'Unsere Bienenstände liegen in den Bezirken Leibnitz und Deutschlandsberg. Ihren Honig bekommst du im Einzelglas, als Duo oder in einer Geschenkbox mit deinem Gruß.', 'kg-lead' ) .
        buttons( button( 'Honig auswählen', '#produkte' ) . button( 'Honig verschenken', $urls['geschenkbox'], true ) );
    $hero = group( group( $intro ) . image( $media['honigduo-produkt'], 'Kastaniengold-Honigduo mit zwei Gläsern · Verpackungsentwurf', 'kg-hero-image' ), 'kg-wrap kg-hero', '', 'section' );
    $trust = group( p( 'Von unseren eigenen Bienen', 'kg-trust-leaf' ) . p( 'Bezirke Leibnitz &amp; Deutschlandsberg', 'kg-trust-pin' ) . p( 'Auch direkt an einen Freund', 'kg-trust-gift' ), 'kg-wrap kg-trust' );
    $catalogue = group(
        group( group( p( 'EINZELGLÄSER &amp; SETS', 'kg-eyebrow' ) . h( 'Unser Honig.' ) ), 'kg-section-heading' ) .
        block( 'kastaniengold/product-grid', '', array(), true ), 'kg-wrap kg-section', 'produkte', 'section'
    );
    $gift = group( group(
        image( $media['geschenkbox-produkt'], 'Zwei Honiggläser und Grußkarte in der Geschenkbox · Verpackungsentwurf' ) .
        group( p( 'HONIG MIT DEINEM GRUSS', 'kg-eyebrow' ) . h( 'Du schreibst die Karte.<br>Wir packen den Honig ein.' ) .
            p( 'Kastanienhonig und Blütenhonig liegen gemeinsam in der Box. Deine Nachricht kommt auf Wunsch auf eine Grußkarte. Die Lieferadresse bestimmst du: direkt zum Empfänger oder zuerst zu dir.' ) .
            checklist( array( 'Kastanienhonig und Blütenhonig · je 500 g', 'Eine Grußkarte auf Wunsch dazu', 'Lieferadresse frei wählen' ) ) .
            buttons( button( 'Geschenkbox ansehen', $urls['geschenkbox'] ) ) ), 'kg-wrap kg-split' ), 'kg-section kg-band', 'geschenke', 'section' );
    $story = group( group( portraits( $media ) . group(
        p( 'UNSERE IMKEREI', 'kg-eyebrow' ) . h( 'Das Bienenvolk<br>im Mittelpunkt.' ) .
        p( 'Uns interessiert, wie Bienen als Volk zusammenleben. Wir möchten sie wesensgemäß halten und unsere Arbeit an ihren Bedürfnissen ausrichten. Seit 2026 betreuen wir gemeinsam eigene Völker.' ) .
        p( 'In Altenbach liegt unsere rund ein Hektar große Edelkastanienfläche direkt beim Bienenstand. Um Bienen und Kastanien kümmern wir uns gemeinsam.' ) .
        buttons( button( 'Unsere Geschichte', $urls['geschichte'], true ) ) ), 'kg-story-grid' ), 'kg-wrap kg-section', 'ueber-uns', 'section' );
    $answers = '';
    foreach ( home_faq_copy( $urls ) as $question => $answer ) { $answers .= details( $question, $answer['paragraphs'] ); }
    $faq = group( group( p( 'GUT ZU WISSEN', 'kg-eyebrow' ) . h( 'Bestellen und verschenken.' ) . $answers, 'kg-faq' ), 'kg-wrap kg-section kg-rule', 'fragen', 'section' );
    return $hero . $trust . $catalogue . $gift . $story . $faq;
}
function story( array $media, array $urls ): string {
    $intro = group( p( 'ÜBER KASTANIENGOLD', 'kg-eyebrow' ) . h( 'Bienen, Honig<br>und Edelkastanien.', 1 ) . p( 'Seit 2026 halten wir gemeinsam Bienen in den Bezirken Leibnitz und Deutschlandsberg. In Altenbach gehört eine Edelkastanienfläche zu unserer Landwirtschaft. Um beides kümmern wir uns gemeinsam.', 'kg-lead' ), 'kg-wrap kg-about-intro', '', 'section' );
    $copy = h( 'Uns interessiert das ganze Volk.' ) .
        p( 'Bienen leben nicht für sich allein. Sie versorgen die Brut, bauen Waben und sammeln Nahrung. Erst zusammen bilden sie das Volk. Dieses Zusammenspiel beschäftigt uns – und war ein Grund, selbst Bienen zu halten.' ) .
        p( '2026 haben wir gemeinsam angefangen. Unsere Imkerei ist Teil der Landwirtschaft, die wir rund um Honig und Edelkastanien aufbauen.' ) .
        h( 'Wesensgemäße Bienenhaltung.' ) .
        p( 'Wesensgemäße Haltung heißt für uns, das Bienenvolk als Ganzes zu betrachten. Wir beobachten, wie es sich entwickelt, und richten unsere Arbeit danach aus, was die Bienen brauchen.' ) .
        p( 'Wir stehen noch am Anfang. Vieles lernen wir erst mit den eigenen Bienen. Wenn wir uns unsicher sind, fragen wir nach und lesen nach.' ) .
        h( 'Zu Hause in der Südsteiermark.' ) .
        p( 'Zu unserer Imkerei gehört in Altenbach eine rund ein Hektar große Edelkastanienfläche direkt beim Bienenstand. Hier kommen die beiden Schwerpunkte unserer Landwirtschaft zusammen: Honig und Edelkastanien.' ) .
        p( 'Deshalb heißt unsere Marke Kastaniengold. Die Kastanie steht für die Edelkastanien, das Gold für den Honig.' ) .
        h( 'Vom Bienenstand ins Glas.' ) .
        p( 'Im Shop findest du einzelne Gläser, beide Sorten als Duo und die Geschenkbox. Wenn du Honig verschenkst, kannst du eine Grußkarte dazulegen.' ) .
        buttons( button( 'Unseren Honig ansehen', $urls['honig'] . '#produkte' ) );
    $body = group( group( portraits( $media ) . image( $media['bienenwabe'], 'Einblick in die Arbeit am Bienenvolk', 'kg-bee-detail' ), 'kg-about-pictures' ) . group( $copy, 'kg-story-copy' ), 'kg-wrap kg-about-story', '', 'section' );
    return $intro . $body;
}
function chestnuts( array $media, array $urls ): string {
    $intro = p( 'EDELKASTANIEN · ALTENBACH', 'kg-eyebrow' ) . h( 'Kastanien<br>selber sammeln.', 1 ) .
        p( 'Wir bieten Sammeltage auf unserer Kastanienfläche in Altenbach an. Du sammelst die reifen Edelkastanien selbst vom Boden.', 'kg-lead' ) .
        p( 'Auf unserer ein Hektar großen Fläche stehen die Kastanien direkt neben dem Bienenstand.' ) .
        buttons( button( 'So läuft’s ab', '#selber-sammeln' ) ) . p( 'Sammeltage, Treffpunkt und Bedingungen findest du bei den Terminen.', 'kg-micro' );
    $hero = group( group( $intro ) . image( $media['kastanien'], 'Edelkastanien in einer Schale · Symbolbild', 'kg-hero-image' ), 'kg-wrap kg-hero', '', 'section' );
    $steps = '';
    foreach ( array(
        array( '01', 'Termin ansehen', 'Wähle einen Sammeltag und sieh dir Treffpunkt und Bedingungen an.' ),
        array( '02', 'Vorbeikommen', 'Bring einen Korb, feste Schuhe und Handschuhe mit. Die stacheligen Hüllen liegen mit unter den Bäumen.' ),
        array( '03', 'Selbst sammeln', 'Du sammelst die reifen Kastanien vom Boden. Was du für deinen Besuch wissen musst, steht beim jeweiligen Termin.' ),
    ) as $step ) {
        $steps .= group( p( $step[0], 'kg-number' ) . h( $step[1], 3 ) . p( $step[2] ) );
    }
    $visit = group( p( 'DEIN BESUCH IN ALTENBACH', 'kg-eyebrow' ) . h( 'So sammelst du bei uns.' ) . group( $steps, 'kg-harvest-steps' ) .
        group( h( 'Die nächsten Erntetermine', 3 ) . p( 'Wir veröffentlichen nur Termine, die nach Wetter und Reifegrad tatsächlich stattfinden können. Wähle einen Sammeltag und reserviere die benötigte Personenzahl.' ) . block( 'shortcode', '<div class="wp-block-shortcode">[kastaniengold_booking]</div>' ), 'kg-info-box', 'erntetermine' ), 'kg-wrap kg-section kg-rule', 'selber-sammeln', 'section' );
    $name = group( group( group( p( 'KASTANIE &amp; GOLD', 'kg-eyebrow' ) . h( 'Warum wir<br>Kastaniengold heißen.' ) ) .
        group( p( 'Kastanie steht für die Edelkastanien, Gold für den Honig. Die beiden Schwerpunkte unserer Landwirtschaft geben Kastaniengold seinen Namen.' ) . p( 'Unsere Fläche in Altenbach ist ein Hektar groß. Einer unserer beiden Bienenstände liegt direkt daneben.' ) . buttons( button( 'Unseren Honig ansehen', $urls['honig'] . '#produkte', true ) ) ), 'kg-wrap kg-split' ), 'kg-section kg-band', '', 'section' );
    return $hero . $visit . $name;
}
