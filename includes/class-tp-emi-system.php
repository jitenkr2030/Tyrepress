<?php
/**
 * EMI System Module
 *
 * Provides EMI (Equated Monthly Installment) calculation,
 * display on product pages, and WooCommerce integration.
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class TP_EMI_System {

    public function __construct() {
        add_filter( 'woocommerce_get_price_html', array( $this, 'add_emi_info' ), 20, 2 );
        add_action( 'woocommerce_product_options_general_product_data', array( $this, 'add_emi_fields' ) );
        add_action( 'woocommerce_process_product_meta', array( $this, 'save_emi_fields' ) );
    }

    /**
     * Add EMI info below price on product pages
     */
    public function add_emi_info( $price_html, $product ) {
        if ( ! is_product() && ! is_shop() && ! is_product_category() ) return $price_html;

        $emi_enabled = $product->get_meta( '_tp_emi_enabled' );
        if ( $emi_enabled !== 'yes' ) return $price_html;

        $price = floatval( $product->get_price() );
        if ( $price < 1000 ) return $price_html; // Min price for EMI

        $tenure = absint( $product->get_meta( '_tp_emi_tenure' ) ?: 6 );
        $rate = floatval( $product->get_meta( '_tp_emi_rate' ) ?: 12 );

        $monthly_rate = ( $rate / 100 ) / 12;
        $emi = ceil( ( $price * $monthly_rate * pow( 1 + $monthly_rate, $tenure ) ) / ( pow( 1 + $monthly_rate, $tenure ) - 1 ) );

        $emi_html = sprintf(
            '<div class="tp-emi-info" style="margin-top:4px;font-size:0.8rem;color:var(--accent-secondary);">EMI from <strong>%s</strong>/mo for %d months</div>',
            wc_price( $emi ),
            $tenure
        );

        return $price_html . $emi_html;
    }

    /**
     * Add EMI fields to product admin
     */
    public function add_emi_fields() {
        echo '<div class="options_group">';

        woocommerce_wp_select( array(
            'id'      => '_tp_emi_enabled',
            'label'   => __( 'Enable EMI', 'tyrepress-suite' ),
            'options' => array(
                'no'  => __( 'No', 'tyrepress-suite' ),
                'yes' => __( 'Yes', 'tyrepress-suite' ),
            ),
            'default' => 'no',
        ));

        woocommerce_wp_text_input( array(
            'id'    => '_tp_emi_tenure',
            'label' => __( 'EMI Tenure (months)', 'tyrepress-suite' ),
            'type'  => 'number',
            'desc_tip' => true,
            'description' => __( 'Number of monthly installments (3, 6, 9, 12).', 'tyrepress-suite' ),
            'default' => 6,
        ));

        woocommerce_wp_text_input( array(
            'id'    => '_tp_emi_rate',
            'label' => __( 'Interest Rate (% p.a.)', 'tyrepress-suite' ),
            'type'  => 'number',
            'desc_tip' => true,
            'description' => __( 'Annual interest rate for EMI calculation.', 'tyrepress-suite' ),
            'default' => 12,
        ));

        woocommerce_wp_text_input( array(
            'id'    => '_tp_emi_min_price',
            'label' => __( 'Min Price for EMI', 'tyrepress-suite' ),
            'type'  => 'number',
            'default' => 1000,
        ));

        echo '</div>';
    }

    /**
     * Save EMI fields
     */
    public function save_emi_fields( $product_id ) {
        $fields = array( '_tp_emi_enabled', '_tp_emi_tenure', '_tp_emi_rate', '_tp_emi_min_price' );
        foreach ( $fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_post_meta( $product_id, $field, sanitize_text_field( $_POST[ $field ] ) );
            }
        }
    }
}
