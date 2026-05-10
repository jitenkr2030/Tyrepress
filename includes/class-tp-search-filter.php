<?php
/**
 * Search & Filter Module
 *
 * Adds tyre-specific filters to WooCommerce shop and search.
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class TP_Search_Filter {

    public function __construct() {
        add_filter( 'woocommerce_product_query', array( $this, 'filter_products_by_tyre_size' ) );
        add_filter( 'woocommerce_product_query', array( $this, 'filter_products_by_vehicle' ) );
        add_action( 'woocommerce_product_query', array( $this, 'filter_by_dimensions' ) );
    }

    /**
     * Filter products by tyre size query param
     */
    public function filter_products_by_tyre_size( $q ) {
        if ( ! is_shop() && ! is_product_category() ) return;

        $tyre_size = isset( $_GET['filter_tyre_size'] ) ? sanitize_text_field( $_GET['filter_tyre_size'] ) : '';
        if ( ! $tyre_size ) return;

        // Parse size like 205/55R16
        if ( preg_match( '/^(\d{3})\/(\d{2})R(\d{2})$/i', $tyre_size, $matches ) ) {
            $meta_query = array(
                'relation' => 'AND',
                array(
                    'key'     => '_attribute_pa_width',
                    'value'   => $matches[1],
                    'compare' => '=',
                ),
                array(
                    'key'     => '_attribute_pa_profile',
                    'value'   => $matches[2],
                    'compare' => '=',
                ),
                array(
                    'key'     => '_attribute_pa_rim-diameter',
                    'value'   => $matches[3],
                    'compare' => '=',
                ),
            );

            $q->set( 'meta_query', $meta_query );
        }
    }

    /**
     * Filter products by vehicle selection
     */
    public function filter_products_by_vehicle( $q ) {
        if ( ! is_shop() && ! is_product_category() ) return;

        $vehicle = isset( $_GET['vehicle'] ) ? sanitize_text_field( $_GET['vehicle'] ) : '';
        if ( ! $vehicle ) return;

        $parts = explode( '|', $vehicle );
        if ( count( $parts ) >= 3 ) {
            $product_ids = TP_Fitment_Engine::get_compatible_products(
                $parts[0], $parts[1], $parts[2], $parts[3] ?? ''
            );

            if ( ! empty( $product_ids ) ) {
                $q->set( 'post__in', $product_ids );
            } else {
                $q->set( 'post__in', array( 0 ) );
            }
        }
    }

    /**
     * Filter by individual tyre dimensions
     */
    public function filter_by_dimensions( $q ) {
        if ( ! is_shop() && ! is_product_category() ) return;

        $width   = isset( $_GET['filter_width'] ) ? sanitize_text_field( $_GET['filter_width'] ) : '';
        $profile = isset( $_GET['filter_profile'] ) ? sanitize_text_field( $_GET['filter_profile'] ) : '';
        $rim     = isset( $_GET['filter_rim'] ) ? sanitize_text_field( $_GET['filter_rim'] ) : '';

        if ( ! $width && ! $profile && ! $rim ) return;

        $meta_query = $q->get( 'meta_query' ) ?: array();

        if ( $width ) {
            $meta_query[] = array(
                'key'     => '_attribute_pa_width',
                'value'   => $width,
                'compare' => '=',
            );
        }
        if ( $profile ) {
            $meta_query[] = array(
                'key'     => '_attribute_pa_profile',
                'value'   => $profile,
                'compare' => '=',
            );
        }
        if ( $rim ) {
            $meta_query[] = array(
                'key'     => '_attribute_pa_rim-diameter',
                'value'   => $rim,
                'compare' => '=',
            );
        }

        if ( ! empty( $meta_query ) ) {
            $meta_query['relation'] = 'AND';
            $q->set( 'meta_query', $meta_query );
        }
    }
}
