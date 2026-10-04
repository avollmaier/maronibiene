<?php
/** One gift card per WooCommerce session/order. No customer address-book metadata. */
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;

final class Gifts {
    public const SESSION_KEY = 'kastaniengold_gift';
    public const ORDER_KEY = '_kastaniengold_gift';
    private static array $product_draft = array();

    public static function prepare_product_draft( $id, $input ): void {
        self::$product_draft = array( 'id' => (int) $id, 'gift' => self::normalize( $input ) );
    }

    public static function consume_product_draft( $id ): void {
        if ( ( self::$product_draft['id'] ?? 0 ) === (int) $id ) {
            self::update( self::$product_draft['gift'] );
            self::$product_draft = array();
        }
    }

    public static function defaults(): array {
        return array( 'version' => 1, 'mode' => 'self', 'card' => false, 'message' => '', 'sender' => '' );
    }

    public static function has_box(): bool {
        if ( ! WC()->cart ) { return false; }
        foreach ( WC()->cart->get_cart() as $item ) {
            if ( ! isset( $item['_kg_parent'] ) && 'yes' === $item['data']->get_meta( '_kastaniengold_gift_box' ) ) { return true; }
        }
        return false;
    }

    public static function session(): array {
        $value = WC()->session ? WC()->session->get( self::SESSION_KEY ) : null;
        return is_array( $value ) ? array_merge( self::defaults(), $value ) : self::defaults();
    }

    public static function normalize( $input ): array {
        if ( ! is_array( $input ) ) { throw new \InvalidArgumentException( __( 'Bitte prüfe deine Geschenkangaben.', 'kastaniengold-core' ) ); }
        $value = array_merge( self::defaults(), $input );
        $value['version'] = 1;
        if ( ! in_array( $value['mode'], array( 'self', 'friend' ), true ) || ! is_bool( $value['card'] ) ) {
            throw new \InvalidArgumentException( __( 'Bitte wähle gültige Geschenkoptionen.', 'kastaniengold-core' ) );
        }
        // Clearing the card intentionally discards even previously invalid/stale text.
        if ( ! $value['card'] ) { return array_merge( self::defaults(), array( 'mode' => $value['mode'] ) ); }
        foreach ( array( 'message' => 240, 'sender' => 80 ) as $field => $maximum ) {
            if ( ! is_string( $value[ $field ] ) || ! mb_check_encoding( $value[ $field ], 'UTF-8' ) ) {
                throw new \InvalidArgumentException( __( 'Die Grußkarte muss gültigen Klartext enthalten.', 'kastaniengold-core' ) );
            }
            $text = 'message' === $field ? sanitize_textarea_field( $value[ $field ] ) : sanitize_text_field( $value[ $field ] );
            if ( mb_strlen( $text, 'UTF-8' ) > $maximum ) {
                throw new \InvalidArgumentException( 'message' === $field ? __( 'Deine Nachricht darf höchstens 240 Zeichen enthalten.', 'kastaniengold-core' ) : __( 'Der Absender darf höchstens 80 Zeichen enthalten.', 'kastaniengold-core' ) );
            }
            $value[ $field ] = $text;
        }
        return array_intersect_key( $value, self::defaults() );
    }

    public static function update( $input ): void {
        if ( ! WC()->session ) { return; }
        try {
            $value = self::has_box() ? self::normalize( $input ) : self::defaults();
        } catch ( \InvalidArgumentException $exception ) {
            throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'kastaniengold_invalid_gift', $exception->getMessage(), 400 );
        }
        WC()->session->set( self::SESSION_KEY, $value );
        self::clear_native_session_fields();
    }

    public static function clear(): void {
        if ( WC()->session ) { WC()->session->__unset( self::SESSION_KEY ); }
        self::clear_native_session_fields();
    }

    private static function clear_native_session_fields(): void {
        if ( ! WC()->customer ) { return; }
        // Deferred Checkout drafts temporarily cache order fields on WC_Customer.
        // Our namespaced session is authoritative; remove only our cached fields
        // so a later order cannot inherit a previous greeting through that cache.
        $changed = false;
        foreach ( array( 'mode', 'card', 'sender' ) as $field ) {
            $key = '_wc_other/kastaniengold/' . $field;
            if ( '' !== WC()->customer->get_meta( $key ) ) { WC()->customer->delete_meta_data( $key ); $changed = true; }
        }
        if ( $changed ) { WC()->customer->save(); }
    }

    public static function fields() {
        return \Automattic\WooCommerce\Blocks\Package::container()->get( \Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields::class );
    }

    public static function checkout( $order, $request ): void {
        if ( ! self::has_box() ) {
            $order->delete_meta_data( self::ORDER_KEY );
            foreach ( array( 'mode', 'card', 'sender' ) as $field ) { $order->delete_meta_data( '_wc_other/kastaniengold/' . $field ); }
            self::clear();
            return;
        }
        $value = self::from_request( $request );
        if ( 'friend' === $value['mode'] && ( ! $order->get_shipping_first_name() || ! $order->get_billing_first_name() || ! $order->get_billing_email() ) ) {
            throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'kastaniengold_gift_addresses', __( 'Bitte ergänze die Lieferadresse des Empfängers und deine Rechnungsdaten samt E-Mail-Adresse.', 'kastaniengold-core' ), 400 );
        }
        WC()->session->set( self::SESSION_KEY, $value );
        self::clear_native_session_fields();
        $order->update_meta_data( self::ORDER_KEY, $value );
        foreach ( array( 'mode', 'card', 'sender' ) as $field ) {
            self::fields()->persist_field_for_order( 'kastaniengold/' . $field, $value[ $field ], $order, 'other', false );
        }
    }

    public static function from_request( $request ): array {
        $value = self::session();
        $fields = (array) $request->get_param( 'additional_fields' );
        foreach ( array( 'mode', 'card', 'sender' ) as $field ) {
            if ( array_key_exists( 'kastaniengold/' . $field, $fields ) ) { $value[ $field ] = $fields[ 'kastaniengold/' . $field ]; }
        }
        $extensions = (array) $request->get_param( 'extensions' );
        if ( isset( $extensions['kastaniengold-gift'] ) && array_key_exists( 'message', $extensions['kastaniengold-gift'] ) ) {
            $value['message'] = $extensions['kastaniengold-gift']['message'];
        }
        try { $value = self::normalize( $value ); } catch ( \InvalidArgumentException $exception ) {
            throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'kastaniengold_invalid_gift', $exception->getMessage(), 400 );
        }
        return $value;
    }

    public static function order_data( $order ): array {
        $data = $order->get_meta( self::ORDER_KEY );
        return is_array( $data ) ? array_merge( self::defaults(), $data ) : array();
    }

    public static function display( $order, $plain = false ): void {
        $data = self::order_data( $order );
        if ( ! $data ) { return; }
        $lines = array( 'friend' === $data['mode'] ? __( 'Geschenk an einen Freund', 'kastaniengold-core' ) : __( 'Geschenkbox für mich', 'kastaniengold-core' ) );
        if ( $data['card'] ) {
            $lines[] = '' !== $data['message'] ? $data['message'] : __( 'Leere Karte zum Selbstbeschriften', 'kastaniengold-core' );
            if ( '' !== $data['sender'] ) { $lines[] = __( 'Von: ', 'kastaniengold-core' ) . $data['sender']; }
        } else { $lines[] = __( 'Keine Grußkarte', 'kastaniengold-core' ); }
        if ( $plain ) { echo "\n" . implode( "\n", $lines ) . "\n"; return; }
        echo '<section class="kg-order-gift"><h2>' . esc_html__( 'Deine Geschenkangaben', 'kastaniengold-core' ) . '</h2>';
        foreach ( $lines as $line ) { echo '<p>' . nl2br( esc_html( $line ) ) . '</p>'; }
        echo '</section>';
    }
}

add_action( 'woocommerce_init', static function () {
    $hidden = array( 'type' => 'object', 'properties' => array( 'cart' => array( 'properties' => array( 'extensions' => array( 'properties' => array( 'kastaniengold-gift' => array( 'properties' => array( 'has_box' => array( 'const' => false ) ), 'required' => array( 'has_box' ) ) ), 'required' => array( 'kastaniengold-gift' ) ) ) ) ) );
    foreach ( array(
        'mode' => array( 'label' => __( 'Für dich oder zum Verschenken?', 'kastaniengold-core' ), 'type' => 'select', 'options' => array( array( 'value' => 'self', 'label' => __( 'Für mich', 'kastaniengold-core' ) ), array( 'value' => 'friend', 'label' => __( 'An einen Freund', 'kastaniengold-core' ) ) ) ),
        'card' => array( 'label' => __( 'Eine Grußkarte dazulegen (kostenloser Entwurf)', 'kastaniengold-core' ), 'optionalLabel' => __( 'Eine Grußkarte dazulegen (kostenloser Entwurf)', 'kastaniengold-core' ), 'type' => 'checkbox' ),
        'sender' => array( 'label' => __( 'Von', 'kastaniengold-core' ), 'optionalLabel' => __( 'Von (optional)', 'kastaniengold-core' ), 'type' => 'text', 'attributes' => array( 'maxLength' => 80, 'autocomplete' => 'off' ), 'sanitize_callback' => 'sanitize_text_field' ),
    ) as $field => $options ) {
        if ( 'sender' === $field ) {
            $options['hidden'] = array( 'anyOf' => array(
                $hidden,
                array( 'not' => array( 'properties' => array( 'checkout' => array( 'properties' => array( 'additional_fields' => array( 'properties' => array( 'kastaniengold/card' => array( 'const' => true ) ), 'required' => array( 'kastaniengold/card' ) ) ), 'required' => array( 'additional_fields' ) ) ), 'required' => array( 'checkout' ) ) ),
            ) );
        }
        woocommerce_register_additional_checkout_field( array_merge( array( 'id' => 'kastaniengold/' . $field, 'location' => 'order', 'required' => false, 'hidden' => $hidden ), $options ) );
        add_filter( 'woocommerce_get_default_value_for_kastaniengold/' . $field, static function ( $default, $group, $object ) use ( $field ) {
            if ( $object instanceof \WC_Order && ! in_array( $object->get_status(), array( 'checkout-draft', 'pending' ), true ) ) { return $default; }
            $value = Gifts::session()[ $field ];
            return 'card' === $field ? ( $value ? '1' : '0' ) : $value;
        }, 10, 3 );
    }
} );
add_action( 'woocommerce_blocks_loaded', static function () {
    require_once __DIR__ . '/gift-checkout-integration.php';
    add_action( 'woocommerce_blocks_checkout_block_registration', static function ( $registry ) { $registry->register( new GiftCheckoutIntegration() ); } );
    woocommerce_store_api_register_endpoint_data( array(
        'endpoint' => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
        'namespace' => 'kastaniengold-gift',
        'data_callback' => static function () { return array_merge( array( 'has_box' => Gifts::has_box() ), Gifts::has_box() ? Gifts::session() : Gifts::defaults() ); },
        'schema_callback' => static function () {
            $schema = array();
            foreach ( array_merge( array( 'has_box' => false ), Gifts::defaults() ) as $field => $default ) {
                $schema[ $field ] = array( 'type' => is_bool( $default ) ? 'boolean' : ( is_int( $default ) ? 'integer' : 'string' ), 'readonly' => true, 'description' => 'Order gift ' . $field );
            }
            return $schema;
        },
        'schema_type' => ARRAY_A,
    ) );
    woocommerce_store_api_register_update_callback( array( 'namespace' => 'kastaniengold-gift', 'callback' => array( Gifts::class, 'update' ) ) );
    woocommerce_store_api_register_endpoint_data( array(
        'endpoint' => \Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema::IDENTIFIER,
        'namespace' => 'kastaniengold-gift',
        'schema_callback' => static function () { return array( 'message' => array( 'type' => 'string', 'description' => 'Optional plain-text greeting, maximum 240 Unicode code points.', 'context' => array( 'view', 'edit' ), 'readonly' => false ) ); },
        'schema_type' => ARRAY_A,
    ) );
} );
add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( Gifts::class, 'checkout' ), 20, 2 );
// WooCommerce 11.1 defers order creation until POST. PATCH/PUT still must save
// live card edits to the session so navigation/reload cannot lose them.
add_action( 'woocommerce_store_api_checkout_update_draft', static function ( $request ) {
    Gifts::update( Gifts::has_box() ? Gifts::from_request( $request ) : Gifts::defaults() );
} );
add_action( 'woocommerce_after_calculate_totals', static function () { if ( ! Gifts::has_box() ) { Gifts::clear(); } } );
add_action( 'woocommerce_cart_emptied', array( Gifts::class, 'clear' ) );
// Ready-for-payment is not completion. Clear only once WooCommerce empties the cart.
add_action( 'woocommerce_admin_order_data_after_shipping_address', static function ( $order ) {
    Gifts::display( $order );
    if ( Gifts::order_data( $order ) && current_user_can( 'manage_woocommerce' ) ) {
        $url = wp_nonce_url( admin_url( 'admin-post.php?action=kastaniengold_pack&order_id=' . $order->get_id() ), 'kastaniengold_pack_' . $order->get_id() );
        echo '<p><a target="_blank" rel="noopener" href="' . esc_url( $url ) . '">' . esc_html__( 'Packliste und Grußkarte öffnen', 'kastaniengold-core' ) . '</a></p>';
    }
} );
add_action( 'woocommerce_order_details_after_order_table', static function ( $order ) {
    // Account order details retain the card. Confirmation is rendered through
    // the native thankyou hook, which the permission-checked block also fires.
    if ( ! is_order_received_page() ) { Gifts::display( $order ); }
} );
add_action( 'woocommerce_thankyou', static function ( $id ) {
    $order = wc_get_order( $id );
    if ( $order ) { Gifts::display( $order ); }
}, 20 );
add_action( 'woocommerce_email_after_order_table', static function ( $order, $sent_to_admin, $plain_text ) { Gifts::display( $order, $plain_text ); }, 10, 3 );
add_action( 'admin_post_kastaniengold_pack', static function () {
    $id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
    if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_shop_order', $id ) ) { wp_die( esc_html__( 'Kein Zugriff auf diese Packliste.', 'kastaniengold-core' ), '', array( 'response' => 403 ) ); }
    check_admin_referer( 'kastaniengold_pack_' . $id );
    $order = wc_get_order( $id );
    if ( ! $order ) { wp_die( esc_html__( 'Bestellung nicht gefunden.', 'kastaniengold-core' ), '', array( 'response' => 404 ) ); }
    nocache_headers();
    header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
    /* translators: %s: WooCommerce order number. */
    $heading = sprintf( __( 'Packliste · Bestellung %s', 'kastaniengold-core' ), $order->get_order_number() );
    echo '<!doctype html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"><meta charset="utf-8"><meta name="robots" content="noindex,nofollow"><title>' . esc_html__( 'Packliste', 'kastaniengold-core' ) . '</title><style>body{max-width:800px;margin:30px auto;padding:20px;font:16px/1.6 sans-serif}h1{font-size:24px}.kg-order-gift{border:1px solid #555;padding:24px;white-space:pre-wrap}@media print{button{display:none}}</style><body><h1>' . esc_html( $heading ) . '</h1>';
    echo '<h2>' . esc_html__( 'Lieferadresse', 'kastaniengold-core' ) . '</h2><p>' . wp_kses_post( $order->get_formatted_shipping_address() ) . '</p><h2>' . esc_html__( 'Einpacken', 'kastaniengold-core' ) . '</h2><ul>';
    foreach ( $order->get_items() as $item ) {
        if ( $item->get_meta( '_kastaniengold_parent_cart_key' ) ) { continue; }
        echo '<li>' . esc_html( $item->get_quantity() . ' × ' . $item->get_name() ) . '</li>';
    }
    echo '</ul>';
    Gifts::display( $order );
    echo '<p>' . esc_html__( 'Eine Karte pro Bestellung. Rechnungs-/Versandprozess gesondert prüfen.', 'kastaniengold-core' ) . '</p><button type="button" onclick="window.print()">' . esc_html__( 'Drucken', 'kastaniengold-core' ) . '</button></body></html>';
    exit;
} );
add_action( 'admin_post_nopriv_kastaniengold_pack', static function () {
    wp_die( esc_html__( 'Kein Zugriff auf diese Packliste.', 'kastaniengold-core' ), '', array( 'response' => 403 ) );
} );
add_action( 'woocommerce_product_options_general_product_data', static function () {
    woocommerce_wp_checkbox( array( 'id' => '_kastaniengold_gift_box', 'label' => __( 'Geschenkbox mit optionaler Grußkarte', 'kastaniengold-core' ) ) );
} );
add_action( 'woocommerce_admin_process_product_object', static function ( $product ) {
    if ( current_user_can( 'edit_post', $product->get_id() ) ) { $product->update_meta_data( '_kastaniengold_gift_box', isset( $_POST['_kastaniengold_gift_box'] ) ? 'yes' : 'no' ); }
} );

function gift_form( $context = 'cart' ): string {
    $gift = Gifts::session();
    $id = 'kg-gift-' . $context;
    ob_start();
    ?>
    <section class="kg-gift-form" data-kg-gift="<?php echo esc_attr( $context ); ?>" <?php echo 'cart' === $context && ! Gifts::has_box() ? 'hidden' : ''; ?>>
        <fieldset><legend><?php esc_html_e( 'Für dich oder zum Verschenken?', 'kastaniengold-core' ); ?></legend>
            <?php foreach ( array( 'self' => __( 'Für mich', 'kastaniengold-core' ), 'friend' => __( 'An einen Freund', 'kastaniengold-core' ) ) as $value => $label ) : ?>
                <label class="kg-gift-choice"><input type="radio" name="kg_gift[mode]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $gift['mode'], $value ); ?>><?php echo esc_html( $label ); ?></label>
            <?php endforeach; ?>
        </fieldset>
        <p class="kg-gift-help"><?php esc_html_e( 'Eine Lieferadresse und höchstens eine Karte pro Bestellung, auch bei mehreren Boxen. Für unterschiedliche Empfänger bestelle bitte getrennt.', 'kastaniengold-core' ); ?></p>
        <p class="kg-gift-friend" <?php echo 'friend' !== $gift['mode'] ? 'hidden' : ''; ?>><?php esc_html_e( 'Das ganze Paket geht an deinen Freund. Im Checkout gehören die Lieferdaten zum Empfänger, Rechnungsdaten und E-Mail-Adresse zu dir.', 'kastaniengold-core' ); ?></p>
        <label class="kg-gift-choice"><input type="checkbox" name="kg_gift[card]" value="1" <?php checked( $gift['card'] ); ?>><?php esc_html_e( 'Eine Grußkarte dazulegen · kostenloser Entwurf', 'kastaniengold-core' ); ?></label>
        <p class="kg-gift-help"><?php esc_html_e( 'Ohne Nachricht bleibt die Karte zum Selbstbeschriften leer.', 'kastaniengold-core' ); ?></p>
        <div class="kg-gift-text" <?php echo ! $gift['card'] ? 'hidden' : ''; ?>>
            <label for="<?php echo esc_attr( $id . '-message' ); ?>"><?php esc_html_e( 'Deine Nachricht (optional)', 'kastaniengold-core' ); ?></label>
            <textarea id="<?php echo esc_attr( $id . '-message' ); ?>" name="kg_gift[message]" rows="4" autocomplete="off" aria-describedby="<?php echo esc_attr( $id . '-count ' . $id . '-error' ); ?>"><?php echo esc_textarea( $gift['message'] ); ?></textarea>
            <p class="kg-gift-count" id="<?php echo esc_attr( $id . '-count' ); ?>"><?php echo esc_html( mb_strlen( $gift['message'] ) . ' / 240 Zeichen' ); ?></p>
            <label for="<?php echo esc_attr( $id . '-sender' ); ?>"><?php esc_html_e( 'Von (optional)', 'kastaniengold-core' ); ?></label>
            <input id="<?php echo esc_attr( $id . '-sender' ); ?>" type="text" name="kg_gift[sender]" maxlength="80" autocomplete="off" value="<?php echo esc_attr( $gift['sender'] ); ?>">
            <div class="kg-card-preview"><p class="kg-eyebrow"><?php esc_html_e( 'Deine Grußkarte', 'kastaniengold-core' ); ?></p><p class="kg-card-message"><?php echo esc_html( '' !== $gift['message'] ? $gift['message'] : __( 'Leere Karte zum Selbstbeschriften', 'kastaniengold-core' ) ); ?></p><p class="kg-card-sender"><?php echo esc_html( '' !== $gift['sender'] ? __( 'Von ', 'kastaniengold-core' ) . $gift['sender'] : '' ); ?></p></div>
        </div>
        <p class="kg-gift-error" id="<?php echo esc_attr( $id . '-error' ); ?>" role="alert"></p>
        <?php if ( 'cart' === $context ) : ?><button class="kg-button kg-gift-save" type="button"><?php esc_html_e( 'Geschenkangaben speichern', 'kastaniengold-core' ); ?></button><p class="kg-gift-status" role="status"></p><?php else : wp_nonce_field( 'kastaniengold_gift_product', 'kg_gift_nonce', false ); endif; ?>
    </section>
    <?php
    return ob_get_clean();
}
add_action( 'init', static function () {
    register_block_type( __DIR__ . '/blocks/gift-options' );
    register_block_type( __DIR__ . '/blocks/gift-message' );
} );
add_action( 'woocommerce_before_add_to_cart_form', static function () {
    global $product;
    // Fields must belong to the native product form, so output inside it instead.
    if ( 'yes' === $product->get_meta( '_kastaniengold_gift_box' ) ) {
        add_action( 'woocommerce_before_add_to_cart_button', static function () { echo gift_form( 'product' ); } ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
} );
add_filter( 'woocommerce_add_cart_item_data', static function ( $data, $id ) {
    unset( $data['_kg_gift_draft'] );
    $product = wc_get_product( $id );
    if ( $product && 'yes' === $product->get_meta( '_kastaniengold_gift_box' ) && isset( $_POST['kg_gift'] ) ) {
        $nonce = isset( $_POST['kg_gift_nonce'] ) && is_string( $_POST['kg_gift_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['kg_gift_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'kastaniengold_gift_product' ) ) { throw new \Exception( __( 'Bitte lade die Produktseite neu und prüfe deine Geschenkangaben.', 'kastaniengold-core' ) ); }
        $input = wp_unslash( $_POST['kg_gift'] );
        if ( is_array( $input ) ) { $input['card'] = isset( $input['card'] ) && '1' === $input['card']; }
        Gifts::prepare_product_draft( $id, $input );
    }
    return $data;
}, 20, 2 );
add_action( 'woocommerce_add_to_cart', static function ( $key, $id, $qty, $variation_id, $variation, $data ) {
    // Greeting belongs to the order/session, not a cart-line identity or hash.
    Gifts::consume_product_draft( $id );
}, 10, 6 );
add_action( 'wp_enqueue_scripts', static function () {
    if ( is_cart() || ( is_product() && 'yes' === wc_get_product( get_queried_object_id() )->get_meta( '_kastaniengold_gift_box' ) ) ) {
        wp_enqueue_script( 'kastaniengold-gift-options', plugins_url( 'gift-options.js', __FILE__ ), is_cart() ? array( 'wc-blocks-checkout', 'wp-data', 'wp-i18n' ) : array( 'wp-i18n' ), '0.4.1', true );
        wp_set_script_translations( 'kastaniengold-gift-options', 'kastaniengold-core', __DIR__ . '/languages' );
    }
} );
