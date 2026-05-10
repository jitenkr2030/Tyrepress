<?php
/**
 * Fleet Management Module
 *
 * Allows businesses to manage vehicle fleets, track tyre lifecycle,
 * schedule maintenance, and generate reports.
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class TP_Fleet_Management {

    public function __construct() {
        add_shortcode( 'tyrepress_fleet_dashboard', array( $this, 'fleet_dashboard_shortcode' ) );
        add_action( 'wp_ajax_tp_add_fleet_vehicle', array( $this, 'ajax_add_vehicle' ) );
        add_action( 'wp_ajax_tp_update_fleet_vehicle', array( $this, 'ajax_update_vehicle' ) );
    }

    /**
     * Create a fleet for a user
     */
    public static function create_fleet( $user_id, $data ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_fleets';

        return $wpdb->insert( $table, array(
            'user_id'       => $user_id,
            'fleet_name'    => sanitize_text_field( $data['fleet_name'] ),
            'company_name'  => sanitize_text_field( $data['company_name'] ?? '' ),
            'contact_phone' => sanitize_text_field( $data['contact_phone'] ?? '' ),
            'contact_email' => sanitize_email( $data['contact_email'] ?? '' ),
        ));
    }

    /**
     * Add a vehicle to a fleet
     */
    public static function add_vehicle( $fleet_id, $data ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_fleet_vehicles';

        $result = $wpdb->insert( $table, array(
            'fleet_id'           => absint( $fleet_id ),
            'vehicle_make'       => sanitize_text_field( $data['vehicle_make'] ),
            'vehicle_model'      => sanitize_text_field( $data['vehicle_model'] ),
            'vehicle_year'       => absint( $data['vehicle_year'] ),
            'registration_number' => strtoupper( sanitize_text_field( $data['registration_number'] ) ),
            'tyre_size'          => sanitize_text_field( $data['tyre_size'] ?? '' ),
            'last_tyre_change'   => sanitize_text_field( $data['last_tyre_change'] ?? '' ),
            'next_tyre_change'   => sanitize_text_field( $data['next_tyre_change'] ?? '' ),
            'mileage_km'         => absint( $data['mileage_km'] ?? 0 ),
            'notes'              => sanitize_textarea_field( $data['notes'] ?? '' ),
        ));

        // Update vehicle count
        if ( $result ) {
            self::update_fleet_count( $fleet_id );
        }

        return $result;
    }

    /**
     * Update a fleet vehicle
     */
    public static function update_vehicle( $vehicle_id, $data ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_fleet_vehicles';

        return $wpdb->update(
            $table,
            array_map( 'sanitize_text_field', $data ),
            array( 'id' => absint( $vehicle_id ) )
        );
    }

    /**
     * Get fleet vehicles
     */
    public static function get_fleet_vehicles( $fleet_id, $args = array() ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_fleet_vehicles';

        $defaults = array(
            'status' => 'active',
            'limit'  => 100,
            'offset' => 0,
        );
        $args = wp_parse_args( $args, $defaults );

        $where = $wpdb->prepare( "fleet_id = %d", $fleet_id );
        if ( $args['status'] ) {
            $where .= $wpdb->prepare( " AND status = %s", $args['status'] );
        }

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE {$where} ORDER BY vehicle_make, vehicle_model LIMIT %d OFFSET %d",
            $args['limit'], $args['offset']
        ));
    }

    /**
     * Get vehicles needing tyre change soon
     */
    public static function get_vehicles_due_for_change( $fleet_id, $days_ahead = 30 ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_fleet_vehicles';
        $future_date = date( 'Y-m-d', strtotime( "+{$days_ahead} days" ) );

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE fleet_id = %d AND next_tyre_change <= %s AND status = 'active' ORDER BY next_tyre_change ASC",
            $fleet_id, $future_date
        ));
    }

    /**
     * Update fleet vehicle count
     */
    private static function update_fleet_count( $fleet_id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_fleet_vehicles';
        $count = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE fleet_id = %d AND status = 'active'",
            $fleet_id
        ));

        $wpdb->update(
            $wpdb->prefix . 'tp_fleets',
            array( 'vehicle_count' => absint( $count ) ),
            array( 'id' => absint( $fleet_id ) )
        );
    }

    /**
     * AJAX: Add fleet vehicle
     */
    public function ajax_add_vehicle() {
        check_ajax_referer( 'tp_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $fleet_id = absint( $_POST['fleet_id'] ?? 0 );
        if ( ! $fleet_id ) {
            wp_send_json_error( 'Invalid fleet' );
        }

        $data = array(
            'vehicle_make'        => sanitize_text_field( $_POST['vehicle_make'] ),
            'vehicle_model'       => sanitize_text_field( $_POST['vehicle_model'] ),
            'vehicle_year'        => absint( $_POST['vehicle_year'] ),
            'registration_number' => sanitize_text_field( $_POST['registration_number'] ),
            'tyre_size'           => sanitize_text_field( $_POST['tyre_size'] ?? '' ),
            'last_tyre_change'    => sanitize_text_field( $_POST['last_tyre_change'] ?? '' ),
            'next_tyre_change'    => sanitize_text_field( $_POST['next_tyre_change'] ?? '' ),
            'mileage_km'          => absint( $_POST['mileage_km'] ?? 0 ),
            'notes'               => sanitize_textarea_field( $_POST['notes'] ?? '' ),
        );

        if ( self::add_vehicle( $fleet_id, $data ) ) {
            wp_send_json_success( __( 'Vehicle added to fleet.', 'tyrepress-suite' ) );
        } else {
            wp_send_json_error( __( 'Failed to add vehicle.', 'tyrepress-suite' ) );
        }
    }

    /**
     * AJAX: Update fleet vehicle
     */
    public function ajax_update_vehicle() {
        check_ajax_referer( 'tp_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $vehicle_id = absint( $_POST['vehicle_id'] ?? 0 );
        if ( ! $vehicle_id ) {
            wp_send_json_error( 'Invalid vehicle' );
        }

        $data = array();
        $fields = array( 'tyre_size', 'last_tyre_change', 'next_tyre_change', 'mileage_km', 'notes', 'status' );
        foreach ( $fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                $data[ $field ] = sanitize_text_field( $_POST[ $field ] );
            }
        }

        if ( self::update_vehicle( $vehicle_id, $data ) ) {
            wp_send_json_success( __( 'Vehicle updated.', 'tyrepress-suite' ) );
        } else {
            wp_send_json_error( __( 'Failed to update.', 'tyrepress-suite' ) );
        }
    }

    /**
     * Fleet dashboard shortcode
     */
    public function fleet_dashboard_shortcode( $atts ) {
        if ( ! is_user_logged_in() ) {
            return '<p>' . esc_html__( 'Please log in to view your fleet dashboard.', 'tyrepress-suite' ) . '</p>';
        }

        $user_id = get_current_user_id();
        global $wpdb;

        $fleet = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tp_fleets WHERE user_id = %d LIMIT 1",
            $user_id
        ));

        if ( ! $fleet ) {
            return '<p>' . esc_html__( 'No fleet account found. Contact us to set up fleet management.', 'tyrepress-suite' ) . '</p>';
        }

        $vehicles = self::get_fleet_vehicles( $fleet->id );
        $due_soon = self::get_vehicles_due_for_change( $fleet->id, 30 );

        ob_start();
        ?>
        <div class="tp-fleet-dashboard">
            <div class="tp-flex-between tp-mb-24">
                <div>
                    <h2><?php echo esc_html( $fleet->fleet_name ); ?></h2>
                    <p class="tp-text-muted"><?php echo esc_html( $fleet->company_name ); ?> &middot; <?php echo esc_html( $fleet->vehicle_count ); ?> <?php esc_html_e( 'vehicles', 'tyrepress-suite' ); ?></p>
                </div>
                <button class="tp-btn tp-btn--primary tp-btn--sm" id="tp-add-fleet-vehicle-btn">
                    + <?php esc_html_e( 'Add Vehicle', 'tyrepress-suite' ); ?>
                </button>
            </div>

            <?php if ( ! empty( $due_soon ) ) : ?>
            <div style="background:rgba(245,158,11,0.1); border:1px solid rgba(245,158,11,0.2); border-radius:var(--radius-md); padding:20px; margin-bottom:24px;">
                <h4 style="color:var(--warning); margin-bottom:8px;"><?php esc_html_e( 'Tyre Change Reminder', 'tyrepress-suite' ); ?></h4>
                <p class="tp-text-muted"><?php printf( esc_html__( '%d vehicle(s) need tyre change within 30 days.', 'tyrepress-suite' ), count( $due_soon ) ); ?></p>
            </div>
            <?php endif; ?>

            <div class="tp-grid tp-grid--3 tp-mb-24">
                <div class="tp-card" style="padding:20px; text-align:center;">
                    <div style="font-family:var(--font-display); font-size:2rem; color:var(--accent);"><?php echo esc_html( count( $vehicles ) ); ?></div>
                    <p class="tp-text-muted"><?php esc_html_e( 'Total Vehicles', 'tyrepress-suite' ); ?></p>
                </div>
                <div class="tp-card" style="padding:20px; text-align:center;">
                    <div style="font-family:var(--font-display); font-size:2rem; color:var(--warning);"><?php echo esc_html( count( $due_soon ) ); ?></div>
                    <p class="tp-text-muted"><?php esc_html_e( 'Due for Tyre Change', 'tyrepress-suite' ); ?></p>
                </div>
                <div class="tp-card" style="padding:20px; text-align:center;">
                    <div style="font-family:var(--font-display); font-size:2rem; color:var(--success);"><?php echo esc_html( $fleet->vehicle_count - count( $due_soon ) ); ?></div>
                    <p class="tp-text-muted"><?php esc_html_e( 'Active & Healthy', 'tyrepress-suite' ); ?></p>
                </div>
            </div>

            <!-- Vehicle List Table -->
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr style="border-bottom:2px solid var(--border);">
                            <th style="padding:12px; text-align:left; font-size:0.8rem; text-transform:uppercase; color:var(--text-muted);"><?php esc_html_e( 'Vehicle', 'tyrepress-suite' ); ?></th>
                            <th style="padding:12px; text-align:left; font-size:0.8rem; text-transform:uppercase; color:var(--text-muted);"><?php esc_html_e( 'Registration', 'tyrepress-suite' ); ?></th>
                            <th style="padding:12px; text-align:left; font-size:0.8rem; text-transform:uppercase; color:var(--text-muted);"><?php esc_html_e( 'Tyre Size', 'tyrepress-suite' ); ?></th>
                            <th style="padding:12px; text-align:left; font-size:0.8rem; text-transform:uppercase; color:var(--text-muted);"><?php esc_html_e( 'Last Change', 'tyrepress-suite' ); ?></th>
                            <th style="padding:12px; text-align:left; font-size:0.8rem; text-transform:uppercase; color:var(--text-muted);"><?php esc_html_e( 'Next Due', 'tyrepress-suite' ); ?></th>
                            <th style="padding:12px; text-align:left; font-size:0.8rem; text-transform:uppercase; color:var(--text-muted);"><?php esc_html_e( 'Mileage', 'tyrepress-suite' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $vehicles as $v ) : ?>
                        <tr style="border-bottom:1px solid var(--border);">
                            <td style="padding:12px;"><?php echo esc_html( $v->vehicle_make . ' ' . $v->vehicle_model . ' ' . $v->vehicle_year ); ?></td>
                            <td style="padding:12px;"><?php echo esc_html( $v->registration_number ); ?></td>
                            <td style="padding:12px;"><?php echo esc_html( $v->tyre_size ?: '—' ); ?></td>
                            <td style="padding:12px;"><?php echo esc_html( $v->last_tyre_change ?: '—' ); ?></td>
                            <td style="padding:12px;<?php echo $v->next_tyre_change && $v->next_tyre_change <= date('Y-m-d', strtotime('+30 days')) ? 'color:var(--warning);font-weight:600;' : ''; ?>">
                                <?php echo esc_html( $v->next_tyre_change ?: '—' ); ?>
                            </td>
                            <td style="padding:12px;"><?php echo esc_html( number_format( $v->mileage_km ) . ' km' ); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
