<?php
/** Apply only exact known editorial replacements, preserving backend edits. */
if ( ! defined( 'KASTANIENGOLD_DEPLOY_INITIALIZING' ) && ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'http://localhost:8080' !== get_option( 'home' ) || 'db' !== DB_HOST ) ) {
    WP_CLI::error( 'Unexpected target. Editorial refinement refused.' );
}
if ( ! class_exists( 'WooCommerce' ) ) { WP_CLI::error( 'WooCommerce required.' ); }
require_once __DIR__ . '/site-content.php';
$replacements = array(
    \Kastaniengold\Setup\p( 'Einzelgläser, Honigduo und Geschenkbox.' ) => '',
    'Kastanienhonig oder Blütenhonig. Wenn du beide probieren möchtest, nimm das Duo.' => 'Einzelgläser, Honigduo und Geschenkbox.',
    'Wir planen Sammeltage auf unserer Kastanienfläche in Altenbach. Dann kannst du im Herbst vorbeikommen und deine Edelkastanien selbst sammeln.' => 'Wir bieten Sammeltage auf unserer Kastanienfläche in Altenbach an. Du sammelst die reifen Edelkastanien selbst vom Boden.',
    'Termine und Preise folgen vor der Ernte.' => 'Sammeltage, Treffpunkt und Bedingungen findest du bei den Terminen.',
    'Sobald die Ernte absehbar ist, findest du hier die Sammeltage und alle Angaben zur Anmeldung.' => 'Wähle einen Sammeltag und sieh dir Treffpunkt und Bedingungen an.',
    'Du sammelst die reifen Kastanien vom Boden. Die genauen Bedingungen veröffentlichen wir mit den Ernteterminen.' => 'Du sammelst die reifen Kastanien vom Boden. Was du für deinen Besuch wissen musst, steht beim jeweiligen Termin.',
    'Unsere Bienen stehen in Hörmsdorf und Altenbach. Ihren Honig bekommst du im Einzelglas, als Duo oder in einer Geschenkbox mit deinem Gruß.' => 'Unsere Bienenstände liegen in den Bezirken Leibnitz und Deutschlandsberg. Ihren Honig bekommst du im Einzelglas, als Duo oder in einer Geschenkbox mit deinem Gruß.',
    'Hörmsdorf &amp; Altenbach' => 'Bezirke Leibnitz &amp; Deutschlandsberg',
    'Unsere Bienenstände liegen in Hörmsdorf und Altenbach. Neben dem Stand in Altenbach liegt eine rund ein Hektar große Edelkastanienfläche. Um beides kümmern wir uns gemeinsam.' => 'In Altenbach liegt unsere rund ein Hektar große Edelkastanienfläche direkt beim Bienenstand. Um Bienen und Kastanien kümmern wir uns gemeinsam.',
    'Unsere Völker stehen in Hörmsdorf und Altenbach in der Südsteiermark. In Altenbach liegt die Kastanienfläche direkt beim Bienenstand.' => 'Unsere Bienenstände liegen in den Bezirken Leibnitz und Deutschlandsberg in der Südsteiermark.',
    'Seit 2026 halten wir gemeinsam Bienen in Hörmsdorf und Altenbach. Was uns schon lange beschäftigt: wie ein Bienenvolk zusammenlebt und was es braucht.' => 'Seit 2026 halten wir gemeinsam Bienen in den Bezirken Leibnitz und Deutschlandsberg. Was uns schon lange beschäftigt: wie ein Bienenvolk zusammenlebt und was es braucht.',
    'Unsere beiden Bienenstände liegen in Hörmsdorf und Altenbach. In Altenbach gehört eine rund ein Hektar große Kastanienfläche dazu, direkt beim Bienenstand. Hier kommen die beiden Schwerpunkte unserer Landwirtschaft zusammen: Honig und Edelkastanien.' => 'Zu unserer Imkerei gehört in Altenbach eine rund ein Hektar große Edelkastanienfläche direkt beim Bienenstand. Hier kommen die beiden Schwerpunkte unserer Landwirtschaft zusammen: Honig und Edelkastanien.',
    'Seit 2026 betreuen wir gemeinsam eigene Bienenvölker in Hörmsdorf und Altenbach. Uns geht es darum, die Bienen zu verstehen und ihnen eine wesensgemäße Haltung zu ermöglichen.' => 'Seit 2026 halten wir gemeinsam Bienen in Hörmsdorf und Altenbach. Was uns schon lange beschäftigt: wie ein Bienenvolk zusammenlebt und was es braucht.',
    'Wir möchten unsere Arbeit danach ausrichten, was die Bienen als Volk brauchen. Dafür müssen wir ihre Entwicklung beobachten und verstehen. Wesensgemäße Haltung ist für uns ein Maßstab für den Umgang mit unseren Völkern.' => 'Wesensgemäße Haltung heißt für uns, das Bienenvolk als Ganzes zu betrachten. Wir beobachten, wie es sich entwickelt, und richten unsere Arbeit danach aus, was die Bienen brauchen.',
    'Unser Honig beginnt bei den Völkern, die wir selbst betreuen. Was wir abfüllen können, entscheidet jede Ernte neu. Deshalb beschreiben wir Sorte, Geschmack und Herkunft erst dann endgültig, wenn der Honig tatsächlich im Glas ist.' => 'Im Shop findest du einzelne Gläser, beide Sorten als Duo und die Geschenkbox. Wenn du Honig verschenkst, kannst du eine Grußkarte dazulegen.',
    \Kastaniengold\Setup\p( 'Honig und Edelkastanien sind die beiden Schwerpunkte unserer Landwirtschaft. Auf dieser Website findest du unseren Honig und die Informationen zum Kastaniensammeln in Altenbach.' ) => '',
    \Kastaniengold\Setup\p( 'Gläser und Verpackungen sind Entwürfe. Sorte, Geschmack, Füllmenge und Kennzeichnung gleichen wir vor dem Versand mit dem tatsächlich abgefüllten Honig ab.', 'kg-note' ) => '',
    'WER HINTER KASTANIENGOLD STEHT' => 'UNSERE IMKEREI',
    'Von eigenen Bienen<br>lange geträumt.' => 'Das Bienenvolk<br>im Mittelpunkt.',
    'Wir sind Alois Vollmaier und Nina Waltl. Alois hat sich schon immer für Bienen interessiert: wie sie zusammenleben und wie aus den Aufgaben einzelner Bienen ein ganzes Volk wird. 2026 haben wir gemeinsam mit eigenen Bienen angefangen.' => 'Uns interessiert, wie Bienen als Volk zusammenleben. Wir möchten sie wesensgemäß halten und unsere Arbeit an ihren Bedürfnissen ausrichten. Seit 2026 betreuen wir gemeinsam eigene Völker.',
    'Wie wir zu unseren<br>eigenen Bienen kamen.' => 'Warum wir<br>Bienen halten.',
    'Wir sind Alois Vollmaier und Nina Waltl. Seit 2026 betreuen wir gemeinsam unsere eigenen Bienen in der Südsteiermark.' => 'Seit 2026 betreuen wir gemeinsam eigene Bienenvölker in Hörmsdorf und Altenbach. Uns geht es darum, die Bienen zu verstehen und ihnen eine wesensgemäße Haltung zu ermöglichen.',
    'Was Alois an Bienen interessiert.' => 'Uns interessiert das ganze Volk.',
    'Alois hat sich schon immer für Bienen interessiert. Vor allem für das Volk als Ganzes: Tausende Bienen übernehmen unterschiedliche Aufgaben, versorgen die Brut, bauen Waben und sammeln Nahrung. Jede einzelne trägt dazu bei, dass das Volk bestehen kann.' => 'Bienen leben nicht für sich allein. Sie versorgen die Brut, bauen Waben und sammeln Nahrung. Erst zusammen bilden sie das Volk. Dieses Zusammenspiel beschäftigt uns – und war ein Grund, selbst Bienen zu halten.',
    'Er wollte schon lange eigene Bienen halten und eine Landwirtschaft aufbauen. 2026 haben wir gemeinsam damit begonnen.' => '2026 haben wir gemeinsam angefangen. Unsere Imkerei ist Teil der Landwirtschaft, die wir rund um Honig und Edelkastanien aufbauen.',
    'Jetzt sind es unsere eigenen Völker.' => 'Wesensgemäße Bienenhaltung.',
    'Seitdem schauen wir nicht mehr nur aus Interesse in einen Bienenstock. Wir kümmern uns selbst um die Völker – in Hörmsdorf und Altenbach.' => 'Wir möchten unsere Arbeit danach ausrichten, was die Bienen als Volk brauchen. Dafür müssen wir ihre Entwicklung beobachten und verstehen. Wesensgemäße Haltung ist für uns ein Maßstab für den Umgang mit unseren Völkern.',
    'Wir lernen, die Entwicklung unserer Völker einzuschätzen. Nicht alles klappt sofort. Wenn wir uns unsicher sind, fragen wir nach und lesen nach.' => 'Wir stehen noch am Anfang. Vieles lernen wir erst mit den eigenen Bienen. Wenn wir uns unsicher sind, fragen wir nach und lesen nach.',
    'Wir sind Alois Vollmaier und Nina Waltl. Alois ist mit Bienen aufgewachsen und wollte schon lange eigene Völker und eine Landwirtschaft. 2026 haben wir gemeinsam angefangen.' => 'Wir sind Alois Vollmaier und Nina Waltl. Alois hat sich schon immer für Bienen interessiert: wie sie zusammenleben und wie aus den Aufgaben einzelner Bienen ein ganzes Volk wird. 2026 haben wir gemeinsam mit eigenen Bienen angefangen.',
    'Der Wunsch war schon lange da.' => 'Was Alois an Bienen interessiert.',
    'Für Alois gehören Bienen zur Kindheit. Er ist mit ihnen aufgewachsen und wollte irgendwann selbst welche haben. Auch der Traum von einer eigenen Landwirtschaft hat ihn lange begleitet. 2026 wurde beides konkret.' => 'Alois hat sich schon immer für Bienen interessiert. Vor allem für das Volk als Ganzes: Tausende Bienen übernehmen unterschiedliche Aufgaben, versorgen die Brut, bauen Waben und sammeln Nahrung. Jede einzelne trägt dazu bei, dass das Volk bestehen kann.',
    '2026 haben wir gemeinsam mit der Imkerei begonnen. Seitdem gehört die Arbeit an den eigenen Völkern zu unserem Alltag.' => 'Er wollte schon lange eigene Bienen halten und eine Landwirtschaft aufbauen. 2026 haben wir gemeinsam damit begonnen.',
    'Mit jedem Volk lernen wir dazu.' => 'Jetzt sind es unsere eigenen Völker.',
    'Am Bienenstock gibt es immer etwas zu beobachten. Bienen kommen mit Pollen zurück, versorgen die Brut und bauen ihre Waben. Uns fasziniert, wie viele Aufgaben in einem Volk gleichzeitig erledigt werden und wie gut das zusammenspielt.' => 'Seitdem schauen wir nicht mehr nur aus Interesse in einen Bienenstock. Wir kümmern uns selbst um die Völker – in Hörmsdorf und Altenbach.',
    'ALOIS &amp; NINA · SÜDSTEIERMARK' => 'IMKEREI KASTANIENGOLD',
    'Unsere Bienen stehen in Hörmsdorf und Altenbach. Ihren Honig füllen wir einzeln ab, stellen beide Sorten als Duo zusammen oder packen sie als Geschenk ein.' => 'Unsere Bienen stehen in Hörmsdorf und Altenbach. Ihren Honig bekommst du im Einzelglas, als Duo oder in einer Geschenkbox mit deinem Gruß.',
    \Kastaniengold\Setup\p( 'Aus unseren beiden Bienenständen in der Südsteiermark.', 'kg-micro' ) => '',
    \Kastaniengold\Setup\p( 'UNSER HONIG', 'kg-eyebrow' ) => \Kastaniengold\Setup\p( 'EINZELGLÄSER &amp; SETS', 'kg-eyebrow' ),
    'Herb, mild oder gleich beide?' => 'Unser Honig.',
    'Kastanienhonig bringt eine herbe Note mit, Blütenhonig bleibt mild. Im Duo kannst du direkt vergleichen.' => 'Kastanienhonig oder Blütenhonig. Wenn du beide probieren möchtest, nimm das Duo.',
    \Kastaniengold\Setup\p( 'ALOIS &amp; NINA', 'kg-eyebrow' ) => \Kastaniengold\Setup\p( 'WER HINTER KASTANIENGOLD STEHT', 'kg-eyebrow' ),
    'Eigene Bienen.<br>Ein lang gehegter Wunsch.' => 'Von eigenen Bienen<br>lange geträumt.',
    'Bienen gehörten für Alois schon als Kind dazu. Eigene Völker und eine kleine Landwirtschaft blieben lange ein Plan – bis wir 2026 gemeinsam angefangen haben.' => 'Wir sind Alois Vollmaier und Nina Waltl. Alois ist mit Bienen aufgewachsen und wollte schon lange eigene Völker und eine Landwirtschaft. 2026 haben wir gemeinsam angefangen.',
    'Heute betreuen wir Bienen in Hörmsdorf und Altenbach. Wir beobachten, fragen nach und lernen mit jedem Eingriff, was die Völker gerade brauchen.' => 'Unsere Bienenstände liegen in Hörmsdorf und Altenbach. Neben dem Stand in Altenbach liegt eine rund ein Hektar große Edelkastanienfläche. Um beides kümmern wir uns gemeinsam.',
    \Kastaniengold\Setup\p( 'Direkt neben dem Altenbacher Stand liegt unsere Edelkastanienfläche. Aus diesen beiden Orten und unseren zwei Schwerpunkten ist Kastaniengold entstanden.' ) => '',
    'Wir liefern nach Österreich und Deutschland. Die Versandkosten berechnet WooCommerce anhand der Lieferadresse und zeigt sie vor dem verbindlichen Abschluss. Rechnungs- und Lieferadresse werden getrennt erfasst.' => 'Wir liefern nach Österreich und Deutschland. Die Versandkosten siehst du im Warenkorb, sobald du das Lieferland auswählst. Du kannst eine andere Rechnungsadresse angeben.',
    'ALOIS VOLLMAIER &amp; NINA WALTL' => 'UNSERE GESCHICHTE',
    'Vom langen Plan<br>zu den ersten Völkern.' => 'Wie wir zu unseren<br>eigenen Bienen kamen.',
    'Bienen waren für Alois nie etwas Fremdes. 2026 wurden aus dem Wunsch nach eigenen Völkern unser gemeinsamer Alltag – und aus Honig und Edelkastanien wurde Kastaniengold.' => 'Wir sind Alois Vollmaier und Nina Waltl. Seit 2026 betreuen wir gemeinsam unsere eigenen Bienen in der Südsteiermark.',
    'Als wir uns entschieden haben, ging es schnell. Mit den ersten eigenen Völkern kamen konkrete Aufgaben: Rähmchen vorbereiten, die Entwicklung der Völker beobachten und lernen, wann ein Eingriff nötig ist – und wann Ruhe besser ist.' => '2026 haben wir gemeinsam mit der Imkerei begonnen. Seitdem gehört die Arbeit an den eigenen Völkern zu unserem Alltag.',
    'Mit eigenen Bienen schaut man genauer hin. Wir lernen, Veränderungen einzuordnen und Entscheidungen nicht nach Kalender, sondern nach Volk und Wetter zu treffen. Wenn uns Erfahrung fehlt, fragen wir nach und lesen nach. Diese Offenheit gehört für uns genauso zur Arbeit wie der Griff zum Stockmeißel.' => 'Wir lernen, die Entwicklung unserer Völker einzuschätzen. Nicht alles klappt sofort. Wenn wir uns unsicher sind, fragen wir nach und lesen nach.',
    'Wir sind Alois und Nina. Mit Kastaniengold bauen wir Schritt für Schritt eine Landwirtschaft rund um Bienen und Edelkastanien auf.' => 'Honig und Edelkastanien sind die beiden Schwerpunkte unserer Landwirtschaft. Auf dieser Website findest du unseren Honig und die Informationen zum Kastaniensammeln in Altenbach.',
);
$pages = get_option( 'kastaniengold_seed_pages', array() );
foreach ( array( 'honig', 'geschichte', 'kastanien' ) as $slug ) {
    $page = isset( $pages[ $slug ] ) ? get_post( $pages[ $slug ] ) : null;
    if ( ! $page || 'page' !== $page->post_type ) { WP_CLI::error( 'Missing managed page: ' . $slug ); }
    $content = $page->post_content;
    // Upgrade known earlier paragraphs through each editorial revision.
    for ( $pass = 0; $pass < 4; ++$pass ) { $content = strtr( $content, $replacements ); }
    if ( $content === $page->post_content ) { continue; }
    // Retain a recovery copy even when WordPress revision support is disabled.
    if ( ! metadata_exists( 'post', $page->ID, '_kg_copy_before_refinement' ) ) {
        add_post_meta( $page->ID, '_kg_copy_before_refinement', wp_slash( $page->post_content ), true );
    }
    $result = wp_update_post( array( 'ID' => $page->ID, 'post_content' => wp_slash( $content ) ), true );
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
    WP_CLI::log( 'Refined known copy: ' . $slug );
}
$shorts = array(
    'kastanienhonig' => array( 'Kräftig und herb – für Brot, Käse oder alle, denen milder Honig zu zurückhaltend ist.', 'Kräftig und herb. Passt auf Butterbrot und zu gereiftem Käse.' ),
    'bluetenhonig' => array( 'Mild und blumig – unkompliziert zum Frühstück, im Joghurt oder auf dem Butterbrot.', 'Mild und blumig. Fürs Frühstück und ins Joghurt.' ),
    'honigduo' => array( 'Ein kräftiger und ein milder Honig – zwei Gläser zum direkten Vergleichen.', 'Je ein Glas Kastanienhonig und Blütenhonig zum Vergleichen.' ),
    'geschenkbox' => array( 'Kastanienhonig und Blütenhonig gemeinsam verpackt – auf Wunsch mit deiner Grußkarte.', 'Beide Sorten in der Geschenkbox. Grußkarte auf Wunsch.' ),
);
foreach ( $shorts as $slug => $copy ) {
    $product = wc_get_product( wc_get_product_id_by_sku( 'KG-V5-' . $slug ) );
    if ( ! $product ) { WP_CLI::error( 'Missing managed product: ' . $slug ); }
    if ( $copy[0] === $product->get_short_description() ) {
        $product->set_short_description( $copy[1] );
        $product->save();
    }
}
$descriptions = array(
    'kastanienhonig' => array( 'Kastanienhonig bringt eine kräftige, herbe Note mit. Probier ihn auf Butterbrot oder zu gereiftem Käse. Sorte und Geschmacksbeschreibung gleichen wir vor dem Versand mit der tatsächlichen Ernte ab.', 'Kastanienhonig bringt eine kräftige, herbe Note mit. Probier ihn auf Butterbrot oder zu gereiftem Käse.' ),
    'bluetenhonig' => array( 'Blütenhonig schmeckt mild und blumig. Damit passt er gut zum Frühstück, ins Joghurt und überall dorthin, wo der Honig nicht alles andere überdecken soll. Die endgültige Beschreibung folgt dem abgefüllten Honig.', 'Blütenhonig schmeckt mild und blumig. Damit passt er gut zum Frühstück, ins Joghurt und überall dorthin, wo der Honig nicht alles andere überdecken soll.' ),
);
foreach ( $descriptions as $slug => $copy ) {
    $product = wc_get_product( wc_get_product_id_by_sku( 'KG-V5-' . $slug ) );
    if ( ! $product ) { WP_CLI::error( 'Missing managed product: ' . $slug ); }
    if ( $copy[0] !== $product->get_description() ) { continue; }
    if ( ! $product->meta_exists( '_kg_description_before_present_copy' ) ) { $product->update_meta_data( '_kg_description_before_present_copy', $copy[0] ); }
    $product->set_description( $copy[1] );
    $product->save();
}
WP_CLI::success( 'Known copy refined; custom backend edits preserved.' );
