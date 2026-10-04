<?php
/** Read-only WooCommerce catalogue; prices and URLs always come from WooCommerce. */
defined( 'ABSPATH' ) || exit;
if ( ! function_exists( 'wc_get_products' ) ) {
    echo '<p>' . esc_html__( 'Die Produktauswahl ist derzeit nicht verfügbar.', 'kastaniengold-core' ) . '</p>';
    return;
}
$filter = isset( $_GET['honig'] ) && is_string( $_GET['honig'] ) ? sanitize_key( wp_unslash( $_GET['honig'] ) ) : 'alles';
$filter = in_array( $filter, array( 'alles', 'einzelglaeser', 'sets' ), true ) ? $filter : 'alles';
$products = wc_get_products( array( 'status' => 'publish', 'limit' => 100, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'kg-catalogue' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> >
    <nav class="kg-filters" aria-label="<?php esc_attr_e( 'Produktauswahl', 'kastaniengold-core' ); ?>">
        <?php foreach ( array( 'alles' => __( 'Alles', 'kastaniengold-core' ), 'einzelglaeser' => __( 'Einzelgläser', 'kastaniengold-core' ), 'sets' => __( 'Duos & Geschenke', 'kastaniengold-core' ) ) as $key => $label ) : ?>
            <a class="kg-chip" href="<?php echo esc_url( add_query_arg( 'honig', $key, get_permalink() ) . '#produkte' ); ?>" data-kg-filter="<?php echo esc_attr( $key ); ?>" <?php echo $filter === $key ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $label ); ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="kg-product-grid">
        <?php foreach ( $products as $product ) :
            $group = $product->get_meta( '_kastaniengold_group' );
            if ( ! in_array( $group, array( 'einzelglaeser', 'sets' ), true ) ) { continue; }
            ?>
            <article class="kg-product-card" data-kg-group="<?php echo esc_attr( $group ); ?>" <?php echo 'alles' !== $filter && $filter !== $group ? 'hidden' : ''; ?>>
                <div class="kg-product-photo">
                    <?php /* translators: %s: product name. */ ?>
                    <a href="<?php echo esc_url( $product->get_permalink() ); ?>" aria-label="<?php echo esc_attr( sprintf( __( '%s ansehen', 'kastaniengold-core' ), $product->get_name() ) ); ?>"><?php echo wp_get_attachment_image( $product->get_image_id(), 'medium_large', false, array( 'loading' => 'lazy', 'sizes' => '(max-width: 760px) 45vw, (max-width: 1260px) 22vw, 282px' ) ); ?></a>
                    <span class="kg-tag"><?php echo esc_html( $product->get_meta( '_kastaniengold_tag' ) ); ?></span>
                </div>
                <h3><a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
                <div class="kg-product-desc"><?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?></div>
                <?php if ( '' !== $product->get_price() ) : ?>
                    <p class="kg-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></p>
                <?php endif; ?>
                <p class="kg-unit"><?php echo esc_html( $product->get_meta( '_kastaniengold_contents' ) ); ?><?php $unit = function_exists( '\\Kastaniengold\\Core\\unit_price_html' ) ? \Kastaniengold\Core\unit_price_html( $product ) : ''; if ( $unit ) { echo ' · ' . wp_kses_post( $unit ); } ?></p>
                <a class="kg-button" href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php esc_html_e( 'Ansehen', 'kastaniengold-core' ); ?><span aria-hidden="true">→</span></a>
            </article>
        <?php endforeach; ?>
    </div>
    <p class="kg-filter-status screen-reader-text" role="status" aria-live="polite"></p>
</div>
