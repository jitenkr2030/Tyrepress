<?php
/**
 * REST API Module
 *
 * Registers custom REST API endpoints for the TyrePress Suite.
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class TP_REST_API {

    const NAMESPACE = 'tyrepress/v1';

    public function __construct() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    /**
     * Register all REST routes
     */
    public function register_routes() {

        // Vehicle endpoints
        register_rest_route( self::NAMESPACE, '/vehicles/makes', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_makes' ),
            'permission_callback' => '__return_true',
        ));

        register_rest_route( self::NAMESPACE, '/vehicles/models/(?P<make>[a-zA-Z0-9\-\s]+)', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_models' ),
            'permission_callback' => '__return_true',
        ));

        register_rest_route( self::NAMESPACE, '/vehicles/years/(?P<make>[a-zA-Z0-9\-\s]+)/(?P<model>[a-zA-Z0-9\-\s]+)', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_years' ),
            'permission_callback' => '__return_true',
        ));

        register_rest_route( self::NAMESPACE, '/vehicles/variants/(?P<make>[a-zA-Z0-9\-\s]+)/(?P<model>[a-zA-Z0-9\-\s]+)/(?P<year>\d{4})', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_variants' ),
            'permission_callback' => '__return_true',
        ));

        // Booking endpoints
        register_rest_route( self::NAMESPACE, '/bookings', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'create_booking' ),
            'permission_callback' => '__return_true',
        ));

        register_rest_route( self::NAMESPACE, '/bookings/(?P<ref>[A-Z0-9\-]+)', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_booking' ),
            'permission_callback' => '__return_true',
        ));

        // AI Recommendation endpoint
        register_rest_route( self::NAMESPACE, '/recommend', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'get_recommendation' ),
            'permission_callback' => '__return_true',
        ));

        // Garages endpoint
        register_rest_route( self::NAMESPACE, '/garages', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_garages' ),
            'permission_callback' => '__return_true',
        ));

        // Tyre search endpoint
        register_rest_route( self::NAMESPACE, '/search', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'search_tyres' ),
            'permission_callback' => '__return_true',
        ));
    }

    /* --------------------------------------------------------
       VEHICLE ENDPOINTS
       -------------------------------------------------------- */
    public function get_makes( $request ) {
        $makes = tp_get_vehicle_makes();
        return rest_ensure_response( $makes );
    }

    public function get_models( $request ) {
        $models = tp_get_vehicle_models( $request['make'] );
        return rest_ensure_response( $models );
    }

    public function get_years( $request ) {
        $years = tp_get_vehicle_years( $request['make'], $request['model'] );
        return rest_ensure_response( $years );
    }

    public function get_variants( $request ) {
        $variants = tp_get_vehicle_variants( $request['make'], $request['model'], absint( $request['year'] ) );
        return rest_ensure_response( $variants );
    }

    /* --------------------------------------------------------
       BOOKING ENDPOINTS
       -------------------------------------------------------- */
    public function create_booking( $request ) {
        $params = $request->get_json_params();

        $required = array( 'service', 'booking_date', 'booking_time', 'customer_name', 'customer_phone' );
        foreach ( $required as $field ) {
            if ( empty( $params[ $field ] ) ) {
                return new WP_Error( 'missing_field', sprintf( __( '%s is required', 'tyrepress-suite' ), $field ), array( 'status' => 400 ) );
            }
        }

        $ref = TP_Garage_Booking::create_booking( $params );

        if ( $ref ) {
            return rest_ensure_response( array( 'reference' => $ref, 'status' => 'pending' ) );
        }

        return new WP_Error( 'booking_failed', __( 'Could not create booking', 'tyrepress-suite' ), array( 'status' => 500 ) );
    }

    public function get_booking( $request ) {
        $booking = TP_Garage_Booking::get_booking( $request['ref'] );

        if ( $booking ) {
            return rest_ensure_response( $booking );
        }

        return new WP_Error( 'not_found', __( 'Booking not found', 'tyrepress-suite' ), array( 'status' => 404 ) );
    }

    /* --------------------------------------------------------
       AI RECOMMENDATION ENDPOINT
       -------------------------------------------------------- */
    public function get_recommendation( $request ) {
        $params = $request->get_json_params();

        $preferences = array(
            'budget'        => floatval( $params['budget'] ?? 0 ),
            'priority'      => sanitize_text_field( $params['priority'] ?? 'balanced' ),
            'driving_style' => sanitize_text_field( $params['driving_style'] ?? 'city' ),
            'tyre_size'     => sanitize_text_field( $params['tyre_size'] ?? '' ),
            'vehicle'       => sanitize_text_field( $params['vehicle'] ?? '' ),
        );

        $result = TP_AI_Recommendation::get_recommendation( $preferences );
        return rest_ensure_response( $result );
    }

    /* --------------------------------------------------------
       GARAGES ENDPOINT
       -------------------------------------------------------- */
    public function get_garages( $request ) {
        $args = array(
            'post_type'      => 'garage',
            'posts_per_page' => absint( $request->get_param( 'per_page' ) ?: 20 ),
            'post_status'    => 'publish',
        );

        $city = $request->get_param( 'city' );
        if ( $city ) {
            $args['meta_query'] = array(
                array(
                    'key'     => '_tp_garage_city',
                    'value'   => sanitize_text_field( $city ),
                    'compare' => 'LIKE',
                ),
            );
        }

        $query = new WP_Query( $args );
        $garages = array();

        foreach ( $query->posts as $post ) {
            $garages[] = array(
                'id'      => $post->ID,
                'name'    => $post->post_title,
                'address' => get_post_meta( $post->ID, '_tp_garage_address', true ),
                'phone'   => get_post_meta( $post->ID, '_tp_garage_phone', true ),
                'rating'  => get_post_meta( $post->ID, '_tp_garage_rating', true ),
                'services' => get_post_meta( $post->ID, '_tp_garage_services', true ),
                'url'     => get_permalink( $post->ID ),
            );
        }

        return rest_ensure_response( $garages );
    }

    /* --------------------------------------------------------
       SEARCH ENDPOINT
       -------------------------------------------------------- */
    public function search_tyres( $request ) {
        $size   = $request->get_param( 'size' );
        $brand  = $request->get_param( 'brand' );
        $vehicle = $request->get_param( 'vehicle' );

        $args = array(
            'post_type'      => 'product',
            'posts_per_page' => absint( $request->get_param( 'per_page' ) ?: 20 ),
            'post_status'    => 'publish',
        );

        if ( $vehicle ) {
            $parts = explode( '|', $vehicle );
            if ( count( $parts ) >= 3 ) {
                $product_ids = TP_Fitment_Engine::get_compatible_products( $parts[0], $parts[1], $parts[2] );
                $args['post__in'] = ! empty( $product_ids ) ? $product_ids : array( 0 );
            }
        }

        if ( $brand ) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'product_brand',
                    'field'    => 'slug',
                    'terms'    => sanitize_text_field( $brand ),
                ),
            );
        }

        $query = new WP_Query( $args );
        $results = array();

        foreach ( $query->posts as $post ) {
            $product = wc_get_product( $post->ID );
            $results[] = array(
                'id'     => $product->get_id(),
                'name'   => $product->get_name(),
                'price'  => $product->get_price(),
                'image'  => wp_get_attachment_url( $product->get_image_id() ),
                'url'    => $product->get_permalink(),
                'rating' => $product->get_average_rating(),
            );
        }

        return rest_ensure_response( $results );
    }
}
