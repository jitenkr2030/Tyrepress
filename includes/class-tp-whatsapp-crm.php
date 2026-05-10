<?php
/**
 * WhatsApp CRM Module
 *
 * Integrates with WhatsApp Business API for order updates,
 * booking confirmations, and customer engagement.
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class TP_WhatsApp_CRM {

    /**
     * Get WhatsApp API settings
     */
    private static function get_settings() {
        return array(
            'api_url'   => get_option( 'tp_whatsapp_api_url', '' ),
            'api_token' => get_option( 'tp_whatsapp_api_token', '' ),
            'phone_id'  => get_option( 'tp_whatsapp_phone_id', '' ),
            'from_name' => get_option( 'tp_whatsapp_from_name', get_bloginfo( 'name' ) ),
        );
    }

    /**
     * Send a WhatsApp message via API
     */
    public static function send_message( $to, $message, $type = 'text', $template_data = array() ) {
        $settings = self::get_settings();

        // If no API configured, log only
        if ( empty( $settings['api_url'] ) || empty( $settings['api_token'] ) ) {
            self::log_message( $to, 'outbound', $type, $message );
            return true;
        }

        $clean_phone = preg_replace( '/[^0-9]/', '', $to );

        $body = array(
            'messaging_product' => 'whatsapp',
            'to'        => $clean_phone,
            'type'      => $type,
        );

        if ( $type === 'text' ) {
            $body['text'] = array(
                'body' => $message,
            );
        } elseif ( $type === 'template' && ! empty( $template_data ) ) {
            $body['type'] = 'template';
            $body['template'] = $template_data;
        }

        $response = wp_remote_post( $settings['api_url'] . '/' . $settings['phone_id'] . '/messages', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $settings['api_token'],
                'Content-Type'  => 'application/json',
            ),
            'body'    => json_encode( $body ),
            'timeout' => 15,
        ));

        $success = ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 200;

        self::log_message( $to, 'outbound', $type, $message, $success ? 'sent' : 'failed' );

        return $success;
    }

    /**
     * Send booking confirmation via WhatsApp
     */
    public static function send_booking_confirmation( $booking_ref, $data ) {
        $phone = $data['customer_phone'] ?? '';
        if ( ! $phone ) return false;

        $message = sprintf(
            "Hi %s! \n\nYour booking is confirmed.\n\n" .
            "Ref: %s\nService: %s\nDate: %s\nTime: %s\n\n" .
            "We'll see you soon!\n%s",
            $data['customer_name'],
            $booking_ref,
            $data['service'],
            $data['booking_date'],
            $data['booking_time'],
            get_bloginfo( 'name' )
        );

        $sent = self::send_message( $phone, $message );

        // Update booking whatsapp_sent flag
        if ( $sent ) {
            global $wpdb;
            $wpdb->update(
                $wpdb->prefix . 'tp_bookings',
                array( 'whatsapp_sent' => 1 ),
                array( 'booking_ref' => $booking_ref )
            );
        }

        return $sent;
    }

    /**
     * Send order status update via WhatsApp
     */
    public static function send_order_update( $order_id, $status ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return false;

        $phone = $order->get_billing_phone();
        if ( ! $phone ) return false;

        $status_messages = array(
            'processing' => "Great news! Your order #%d is now being processed. We'll update you when it ships.",
            'completed'  => "Your order #%d has been completed! Thank you for shopping with %s.",
            'shipped'    => "Your order #%d has been shipped! Track it at: %s",
        );

        $message = isset( $status_messages[ $status ] )
            ? sprintf( $status_messages[ $status ], $order_id, get_bloginfo( 'name' ) )
            : "Update on your order #%d: Status changed to %s";

        if ( ! isset( $status_messages[ $status ] ) ) {
            $message = sprintf( $message, $order_id, $status );
        }

        return self::send_message( $phone, $message );
    }

    /**
     * Log a WhatsApp message
     */
    private static function log_message( $phone, $direction, $type, $message, $status = 'sent', $booking_ref = '' ) {
        global $wpdb;
        $wpdb->insert( $wpdb->prefix . 'tp_whatsapp_log', array(
            'phone'        => sanitize_text_field( $phone ),
            'direction'    => $direction,
            'message_type' => $type,
            'message'      => $message,
            'status'       => $status,
            'booking_ref'  => $booking_ref,
        ));
    }

    /**
     * Get message history for a phone number
     */
    public static function get_conversation( $phone, $limit = 50 ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tp_whatsapp_log WHERE phone = %s ORDER BY created_at DESC LIMIT %d",
            $phone, $limit
        ));
    }

    /**
     * WooCommerce order status hook
     */
    public static function init_hooks() {
        add_action( 'woocommerce_order_status_changed', function ( $order_id, $old_status, $new_status ) {
            if ( in_array( $new_status, array( 'processing', 'completed', 'shipped' ) ) ) {
                self::send_order_update( $order_id, $new_status );
            }
        }, 10, 3 );
    }
}
add_action( 'init', array( 'TP_WhatsApp_CRM', 'init_hooks' ) );
