<?php
namespace Kastaniengold\Core;
defined( 'ABSPATH' ) || exit;

final class Post_Shipping_Method extends \WC_Shipping_Method {
    public function __construct( $instance_id = 0 ) {
        $this->id = 'kastaniengold_post';
        $this->instance_id = absint( $instance_id );
        $this->method_title = __( 'Kastaniengold · Post-Paketstufen', 'kastaniengold-core' );
        $this->method_description = __( 'Mengenabhängige Post-Tarife. Standardannahmen: 500-g-Glas samt Deckel 0,75 kg, Karton und Polsterung 0,75 kg; 2/6/12 Glasplätze. Beispielkartons: 30 × 20 × 15, 40 × 30 × 25 und 60 × 40 × 30 cm. Mit tatsächlichen Kartons abgleichen. Geschenkboxen benötigen standardmäßig vier Plätze und bleiben zusammen.', 'kastaniengold-core' );
        $this->supports = array( 'shipping-zones', 'instance-settings', 'settings' );
        $labels = array( 'capacity45' => 'Glasplätze PM 45', 'capacity70' => 'Glasplätze PM 70', 'capacity120' => 'Glasplätze PM 120', 'gift_units' => 'Glasplätze je Geschenkbox', 'jar_kg' => 'Bruttogewicht je Glasplatz (kg)', 'tare_kg' => 'Karton und Polsterung je Paket (kg)' );
        foreach ( Post_Shipping::defaults() as $key => $default ) {
            $this->form_fields[ $key ] = array( 'title' => $labels[ $key ], 'type' => 'number', 'default' => $default, 'custom_attributes' => array( 'min' => strpos( $key, '_kg' ) ? '0.01' : '1', 'step' => strpos( $key, '_kg' ) ? '0.01' : '1' ) );
        }
        $this->instance_form_fields = array(
            'title' => array( 'title' => __( 'Bezeichnung', 'kastaniengold-core' ), 'type' => 'text', 'default' => __( 'Österreichische Post', 'kastaniengold-core' ) ),
            'tax_status' => array( 'title' => __( 'Steuerstatus', 'kastaniengold-core' ), 'type' => 'select', 'default' => 'taxable', 'options' => array( 'taxable' => __( 'Steuerpflichtig', 'kastaniengold-core' ), 'none' => __( 'Keine', 'kastaniengold-core' ) ) ),
        );
        $this->instance_form_fields['prices_include_tax'] = array( 'title' => __( 'Versandpreise', 'kastaniengold-core' ), 'type' => 'select', 'default' => 'no', 'options' => array( 'yes' => __( 'Inklusive Umsatzsteuer', 'kastaniengold-core' ), 'no' => __( 'Exklusive Umsatzsteuer', 'kastaniengold-core' ) ) );
        foreach ( array( 'pm45', 'pm70', 'pm120' ) as $tier ) {
            $this->instance_form_fields[ $tier ] = array( 'title' => strtoupper( $tier ) . ' (€ pro Paket)', 'type' => 'text', 'default' => '', 'description' => __( 'Preis inklusive Maut; brutto oder netto gemäß der Auswahl Versandpreise.', 'kastaniengold-core' ) );
        }
        $this->init_settings();
        $this->init_instance_settings();
        $this->title = $this->get_option( 'title' );
        $this->tax_status = $this->get_option( 'tax_status' );
        add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
    }

    public function validate_number_field( $key, $value ) {
        $value = wc_format_decimal( $value );
        if ( ! is_numeric( $value ) || (float) $value <= 0 || ( ! str_contains( $key, '_kg' ) && (float) $value !== (float) (int) $value ) ) { throw new \Exception( __( 'Bitte positive Werte und ganze Paketkapazitäten eingeben.', 'kastaniengold-core' ) ); }
        return $value;
    }

    public function validate_text_field( $key, $value ) {
        if ( in_array( $key, array( 'pm45', 'pm70', 'pm120' ), true ) ) {
            $value = wc_format_decimal( $value );
            if ( ! is_numeric( $value ) || (float) $value < 0 ) { throw new \Exception( __( 'Bitte einen gültigen Versandpreis eingeben.', 'kastaniengold-core' ) ); }
            return $value;
        }
        return parent::validate_text_field( $key, $value );
    }

    public function calculate_shipping( $package = array() ) {
        $country = $package['destination']['country'] ?? '';
        if ( ! in_array( $country, Post_Shipping::countries(), true ) || Post_Shipping::excluded( $country, $package['destination']['postcode'] ?? '' ) ) { return; }
        $settings = array();
        foreach ( Post_Shipping::defaults() as $key => $default ) { $settings[ $key ] = $this->get_option( $key ); }
        $costs = array();
        foreach ( array( 'pm45', 'pm70', 'pm120' ) as $tier ) { $costs[ $tier ] = $this->get_option( $tier ); }
        $plan = Post_Shipping::plan( Post_Shipping::units( $package['contents'], $settings ), $settings, $costs );
        if ( ! $plan ) { return; }
        $cost = array_sum( array_column( $plan, 'cost' ) );
        // WooCommerce add_rate expects net costs even when product prices include tax.
        if ( 'yes' === $this->get_option( 'prices_include_tax', 'no' ) && $this->is_taxable() ) {
            $cost -= array_sum( \WC_Tax::calc_tax( $cost, \WC_Tax::get_shipping_tax_rates(), true ) );
        }
        $label = $this->title . ' · ' . implode( ' + ', array_map( static fn( $parcel ) => strtoupper( $parcel['tier'] ), $plan ) );
        $this->add_rate( array( 'id' => $this->get_rate_id(), 'label' => $label, 'cost' => $cost, 'package' => $package, 'meta_data' => array( 'kg_post_parcels' => wp_json_encode( $plan ) ) ) );
    }
}
