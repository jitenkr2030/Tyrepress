<?php
/**
 * Garage Booking Module
 *
 * Handles booking creation, management, time slot availability,
 * and integration with WhatsApp notifications.
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class TP_Garage_Booking {

    public function __construct() {
        add_action( 'wp_ajax_tp_submit_booking', array( $this, 'ajax_submit_booking' ) );
        add_action( 'wp_ajax_nopriv_tp_submit_booking', array( $this, 'ajax_submit_booking' ) );
        add_action( 'wp_ajax_tp_get_available_slots', array( $this, 'ajax_get_available_slots' ) );
        add_action( 'wp_ajax_nopriv_tp_get_available_slots', array( $this, 'ajax_get_available_slots' ) );
    }

    /**
     * Create a new booking
     */
    public static function create_booking( $data ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_bookings';

        $ref = 'TP-' . strtoupper( wp_generate_password( 6, false ) );

        $result = $wpdb->insert( $table, array(
            'booking_ref'    => $ref,
            'garage_id'      => absint( $data['garage_id'] ?? 0 ),
            'product_id'     => absint( $data['product_id'] ?? 0 ),
            'service_type'   => sanitize_text_field( $data['service'] ),
            'vehicle_make'   => sanitize_text_field( $data['vehicle_make'] ?? '' ),
            'vehicle_model'  => sanitize_text_field( $data['vehicle_model'] ?? '' ),
            'tyre_size'      => sanitize_text_field( $data['tyre_size'] ?? '' ),
            'booking_date'   => sanitize_text_field( $data['booking_date'] ),
            'booking_time'   => sanitize_text_field( $data['booking_time'] ),
            'customer_name'  => sanitize_text_field( $data['customer_name'] ),
            'customer_phone' => sanitize_text_field( $data['customer_phone'] ),
            'customer_email' => sanitize_email( $data['customer_email'] ?? '' ),
            'notes'          => sanitize_textarea_field( $data['notes'] ?? '' ),
            'status'         => 'pending',
        ));

        if ( $result ) {
            // Send WhatsApp notification
            if ( class_exists( 'TP_WhatsApp_CRM' ) ) {
                TP_WhatsApp_CRM::send_booking_confirmation( $ref, $data );
            }

            // Send email
            self::send_booking_email( $ref, $data );

            return $ref;
        }

        return false;
    }

    /**
     * AJAX: Submit booking
     */
    public function ajax_submit_booking() {
        check_ajax_referer( 'tp_booking_nonce', 'nonce' );

        $data = array(
            'garage_id'      => absint( $_POST['garage_id'] ?? 0 ),
            'product_id'     => absint( $_POST['product_id'] ?? 0 ),
            'service'        => sanitize_text_field( $_POST['service'] ?? '' ),
            'vehicle_make'   => sanitize_text_field( $_POST['vehicle_make'] ?? '' ),
            'vehicle_model'  => sanitize_text_field( $_POST['vehicle_model'] ?? '' ),
            'tyre_size'      => sanitize_text_field( $_POST['tyre_size'] ?? '' ),
            'booking_date'   => sanitize_text_field( $_POST['booking_date'] ?? '' ),
            'booking_time'   => sanitize_text_field( $_POST['booking_time'] ?? '' ),
            'customer_name'  => sanitize_text_field( $_POST['customer_name'] ?? '' ),
            'customer_phone' => sanitize_text_field( $_POST['customer_phone'] ?? '' ),
            'customer_email' => sanitize_email( $_POST['customer_email'] ?? '' ),
            'notes'          => sanitize_textarea_field( $_POST['notes'] ?? '' ),
        );

        // Validate required fields
        if ( empty( $data['service'] ) || empty( $data['booking_date'] ) || empty( $data['booking_time'] ) ||
             empty( $data['customer_name'] ) || empty( $data['customer_phone'] ) ) {
            wp_send_json_error( __( 'Please fill in all required fields.', 'tyrepress-suite' ) );
        }

        $ref = self::create_booking( $data );

        if ( $ref ) {
            wp_send_json_success( array(
                'reference' => $ref,
                'message'   => __( 'Booking confirmed!', 'tyrepress-suite' ),
            ));
        } else {
            wp_send_json_error( __( 'Failed to create booking. Please try again.', 'tyrepress-suite' ) );
        }
    }

    /**
     * AJAX: Get available time slots for a date
     */
    public function ajax_get_available_slots() {
        check_ajax_referer( 'tp_booking_nonce', 'nonce' );

        $date     = sanitize_text_field( $_POST['date'] ?? '' );
        $garage_id = absint( $_POST['garage_id'] ?? 0 );

        if ( ! $date ) {
            wp_send_json_error( 'Invalid date' );
        }

        $booked = self::get_booked_slots( $date, $garage_id );

        wp_send_json_success( array(
            'booked_slots' => $booked,
        ));
    }

    /**
     * Get booked time slots for a date
     */
    public static function get_booked_slots( $date, $garage_id = 0 ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_bookings';

        $where = $wpdb->prepare(
            "booking_date = %s AND status IN ('pending', 'confirmed')",
            $date
        );

        if ( $garage_id ) {
            $where .= $wpdb->prepare( " AND garage_id = %d", $garage_id );
        }

        return $wpdb->get_col( "SELECT booking_time FROM {$table} WHERE {$where}" );
    }

    /**
     * Get a booking by reference
     */
    public static function get_booking( $ref ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_bookings';
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE booking_ref = %s",
            $ref
        ));
    }

    /**
     * Update booking status
     */
    public static function update_status( $ref, $status ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_bookings';
        return $wpdb->update(
            $table,
            array( 'status' => sanitize_text_field( $status ) ),
            array( 'booking_ref' => $ref ),
            array( '%s' ),
            array( '%s' )
        );
    }

    /**
     * Get all bookings with filters
     */
    public static function get_bookings( $args = array() ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_bookings';

        $defaults = array(
            'status'    => '',
            'garage_id' => 0,
            'date_from' => '',
            'date_to'   => '',
            'limit'     => 50,
            'offset'    => 0,
        );
        $args = wp_parse_args( $args, $defaults );

        $where = array( '1=1' );
        $values = array();

        if ( $args['status'] ) {
            $where[] = 'status = %s';
            $values[] = $args['status'];
        }
        if ( $args['garage_id'] ) {
            $where[] = 'garage_id = %d';
            $values[] = $args['garage_id'];
        }
        if ( $args['date_from'] ) {
            $where[] = 'booking_date >= %s';
            $values[] = $args['date_from'];
        }
        if ( $args['date_to'] ) {
            $where[] = 'booking_date <= %s';
            $values[] = $args['date_to'];
        }

        $where_sql = implode( ' AND ', $where );
        $values[] = $args['limit'];
        $values[] = $args['offset'];

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY created_at DESC LIMIT %d OFFSET %d",
            ...$values
        ));
    }

    /**
     * Send booking confirmation email
     */
    private static function send_booking_email( $ref, $data ) {
        $to = $data['customer_email'] ?? '';
        if ( ! $to ) return;

        $subject = sprintf( __( 'Booking Confirmed: %s', 'tyrepress-suite' ), $ref );

        $body = sprintf(
            __( "Hi %s,\n\nYour booking has been confirmed.\n\nReference: %s\nService: %s\nDate: %s at %s\n\nThank you for choosing us!", 'tyrepress-suite' ),
            $data['customer_name'],
            $ref,
            $data['service'],
            $data['booking_date'],
            $data['booking_time']
        );

        wp_mail( $to, $subject, $body );
    }
}
