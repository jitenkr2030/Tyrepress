<?php
/**
 * Vehicle Database Module
 *
 * Manages the vehicle-to-tyre-size mapping database.
 * Provides CRUD operations and admin interface.
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class TP_Vehicle_Database {

    public function __construct() {
        add_action( 'admin_init', array( $this, 'register_import_export' ) );
    }

    /**
     * Get all vehicles with optional filters
     */
    public static function get_vehicles( $args = array() ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_vehicle_database';

        $defaults = array(
            'make'    => '',
            'model'   => '',
            'year'    => 0,
            'variant' => '',
            'limit'   => 100,
            'offset'  => 0,
        );
        $args = wp_parse_args( $args, $defaults );

        $where = array( '1=1' );
        $values = array();

        if ( $args['make'] ) {
            $where[] = 'make = %s';
            $values[] = $args['make'];
        }
        if ( $args['model'] ) {
            $where[] = 'model = %s';
            $values[] = $args['model'];
        }
        if ( $args['year'] ) {
            $where[] = 'year = %d';
            $values[] = $args['year'];
        }
        if ( $args['variant'] ) {
            $where[] = 'variant = %s';
            $values[] = $args['variant'];
        }

        $where_sql = implode( ' AND ', $where );
        $values[] = $args['limit'];
        $values[] = $args['offset'];

        $query = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY make, model, year DESC, variant LIMIT %d OFFSET %d";

        return $wpdb->get_results( $wpdb->prepare( $query, ...$values ) );
    }

    /**
     * Add a vehicle to the database
     */
    public static function add_vehicle( $data ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_vehicle_database';

        return $wpdb->insert( $table, array(
            'make'            => sanitize_text_field( $data['make'] ),
            'model'           => sanitize_text_field( $data['model'] ),
            'year'            => absint( $data['year'] ),
            'variant'         => sanitize_text_field( $data['variant'] ?? '' ),
            'tyre_sizes'      => sanitize_text_field( $data['tyre_sizes'] ),
            'front_tyre_size' => sanitize_text_field( $data['front_tyre_size'] ?? '' ),
            'rear_tyre_size'  => sanitize_text_field( $data['rear_tyre_size'] ?? '' ),
            'engine_type'     => sanitize_text_field( $data['engine_type'] ?? '' ),
            'body_type'       => sanitize_text_field( $data['body_type'] ?? '' ),
        ));
    }

    /**
     * Update a vehicle
     */
    public static function update_vehicle( $id, $data ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_vehicle_database';

        return $wpdb->update(
            $data,
            array( 'id' => absint( $id ) ),
            array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s' ),
            array( '%d' )
        );
    }

    /**
     * Delete a vehicle
     */
    public static function delete_vehicle( $id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_vehicle_database';
        return $wpdb->delete( $table, array( 'id' => absint( $id ) ), array( '%d' ) );
    }

    /**
     * Import vehicles from CSV
     */
    public static function import_csv( $file_path ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_vehicle_database';
        $imported = 0;

        if ( ( $handle = fopen( $file_path, 'r' ) ) !== false ) {
            $header = fgetcsv( $handle ); // Skip header row

            while ( ( $row = fgetcsv( $handle ) ) !== false ) {
                if ( count( $row ) >= 5 ) {
                    $wpdb->insert( $table, array(
                        'make'        => sanitize_text_field( $row[0] ),
                        'model'       => sanitize_text_field( $row[1] ),
                        'year'        => absint( $row[2] ),
                        'variant'     => sanitize_text_field( $row[3] ),
                        'tyre_sizes'  => sanitize_text_field( $row[4] ),
                        'engine_type' => isset( $row[5] ) ? sanitize_text_field( $row[5] ) : '',
                        'body_type'   => isset( $row[6] ) ? sanitize_text_field( $row[6] ) : '',
                    ));
                    $imported++;
                }
            }
            fclose( $handle );
        }

        return $imported;
    }

    /**
     * Register import/export on admin
     */
    public function register_import_export() {
        // CSV import handled in admin panel
    }
}
