<?php
/** Product release flags use the native WooCommerce editor and capabilities. */
if ( 'local' !== wp_get_environment_type() || 'kastaniengold_local' !== DB_NAME || 'db' !== DB_HOST || 'http://localhost:8080' !== get_option( 'home' ) ) { WP_CLI::error( 'Unexpected editor test target.' ); }
$user_id = get_current_user_id();
$input = $_POST;
$product = new WC_Product_Simple();
try {
    $product->set_name( 'KG temporary product-editor fixture' );
    $product->set_status( 'private' );
    $product->set_regular_price( '12.90' );
    $product->set_manage_stock( true );
    $product->set_stock_quantity( 3 );
    $product->update_meta_data( '_kastaniengold_design_draft', 'yes' );
    $product->save();
    $_POST = array();
    wp_set_current_user( 0 );
    do_action( 'woocommerce_admin_process_product_object', $product );
    if ( 'yes' !== $product->get_meta( '_kastaniengold_design_draft' ) ) { throw new RuntimeException( 'Unauthorized release flag change.' ); }
    $admin = get_user_by( 'login', 'kastaniengold-local' );
    if ( ! $admin ) { throw new RuntimeException( 'Local administrator missing.' ); }
    wp_set_current_user( $admin->ID );
    do_action( 'woocommerce_admin_process_product_object', $product );
    $product->save();
    if ( 'no' !== wc_get_product( $product->get_id() )->get_meta( '_kastaniengold_design_draft' ) ) { throw new RuntimeException( 'Native editor did not remove draft flag.' ); }
    $_POST['_kastaniengold_design_draft'] = 'yes';
    do_action( 'woocommerce_admin_process_product_object', $product );
    $product->save();
    $saved = wc_get_product( $product->get_id() );
    if ( 'yes' !== $saved->get_meta( '_kastaniengold_design_draft' ) || abs( 12.90 - (float) $saved->get_regular_price() ) > 0.0001 || 3 !== (int) $saved->get_stock_quantity() ) { throw new RuntimeException( 'Release flag lost or altered price/stock: ' . wp_json_encode( array( 'flag' => $saved->get_meta( '_kastaniengold_design_draft' ), 'price' => $saved->get_regular_price(), 'stock' => $saved->get_stock_quantity() ) ) ); }
    WP_CLI::success( 'Native product release flag, capability guard and unchanged price/stock verified.' );
} finally {
    $_POST = $input;
    wp_set_current_user( $user_id );
    if ( $product->get_id() ) { $product->delete( true ); }
}
