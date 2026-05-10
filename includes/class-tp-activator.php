<?php
/**
 * Plugin Activator — Creates database tables and seeds data
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class TP_Activator {

    public static function activate() {
        self::create_tables();
        self::create_custom_post_types();
        self::seed_vehicle_data();
        self::create_pages();
        flush_rewrite_rules();
    }

    public static function deactivate() {
        flush_rewrite_rules();
    }

    /* --------------------------------------------------------
       DATABASE TABLES
       -------------------------------------------------------- */
    private static function create_tables() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        $sql = array();

        // Vehicle Database Table
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tp_vehicle_database (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            make VARCHAR(100) NOT NULL,
            model VARCHAR(100) NOT NULL,
            year INT(4) NOT NULL,
            variant VARCHAR(150) NOT NULL DEFAULT '',
            tyre_sizes TEXT NOT NULL,
            front_tyre_size VARCHAR(50) DEFAULT '',
            rear_tyre_size VARCHAR(50) DEFAULT '',
            engine_type VARCHAR(50) DEFAULT '',
            body_type VARCHAR(50) DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_make (make),
            KEY idx_model (model),
            KEY idx_year (year),
            KEY idx_make_model_year (make, model, year)
        ) {$charset};";

        // Bookings Table
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tp_bookings (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            booking_ref VARCHAR(20) NOT NULL,
            garage_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            product_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            service_type VARCHAR(100) NOT NULL,
            vehicle_make VARCHAR(100) DEFAULT '',
            vehicle_model VARCHAR(100) DEFAULT '',
            tyre_size VARCHAR(50) DEFAULT '',
            booking_date DATE NOT NULL,
            booking_time TIME NOT NULL,
            customer_name VARCHAR(150) NOT NULL,
            customer_phone VARCHAR(20) NOT NULL,
            customer_email VARCHAR(150) DEFAULT '',
            notes TEXT,
            status VARCHAR(30) DEFAULT 'pending',
            whatsapp_sent TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_ref (booking_ref),
            KEY idx_garage (garage_id),
            KEY idx_date (booking_date),
            KEY idx_status (status),
            KEY idx_phone (customer_phone)
        ) {$charset};";

        // Fleet Vehicles Table
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tp_fleet_vehicles (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            fleet_id BIGINT UNSIGNED NOT NULL,
            vehicle_make VARCHAR(100) NOT NULL,
            vehicle_model VARCHAR(100) NOT NULL,
            vehicle_year INT(4) NOT NULL,
            registration_number VARCHAR(30) NOT NULL,
            tyre_size VARCHAR(50) DEFAULT '',
            last_tyre_change DATE DEFAULT NULL,
            next_tyre_change DATE DEFAULT NULL,
            mileage_km BIGINT UNSIGNED DEFAULT 0,
            notes TEXT,
            status VARCHAR(30) DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_fleet (fleet_id),
            KEY idx_registration (registration_number)
        ) {$charset};";

        // Fleet Table
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tp_fleets (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            fleet_name VARCHAR(200) NOT NULL,
            company_name VARCHAR(200) DEFAULT '',
            contact_phone VARCHAR(20) DEFAULT '',
            contact_email VARCHAR(150) DEFAULT '',
            vehicle_count INT DEFAULT 0,
            status VARCHAR(30) DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_user (user_id)
        ) {$charset};";

        // WhatsApp Messages Log
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tp_whatsapp_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            phone VARCHAR(20) NOT NULL,
            direction ENUM('outbound','inbound') DEFAULT 'outbound',
            message_type VARCHAR(30) DEFAULT 'text',
            message TEXT NOT NULL,
            status VARCHAR(30) DEFAULT 'sent',
            booking_ref VARCHAR(20) DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_phone (phone),
            KEY idx_booking (booking_ref)
        ) {$charset};";

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );

        foreach ( $sql as $query ) {
            dbDelta( $query );
        }

        update_option( 'tp_suite_db_version', TP_SUITE_VERSION );
    }

    /* --------------------------------------------------------
       CUSTOM POST TYPES
       -------------------------------------------------------- */
    private static function create_custom_post_types() {
        // Garage CPT
        register_post_type( 'garage', array(
            'labels' => array(
                'name'               => __( 'Garages', 'tyrepress-suite' ),
                'singular_name'      => __( 'Garage', 'tyrepress-suite' ),
                'add_new_item'       => __( 'Add New Garage', 'tyrepress-suite' ),
                'edit_item'          => __( 'Edit Garage', 'tyrepress-suite' ),
                'all_items'          => __( 'All Garages', 'tyrepress-suite' ),
                'search_items'       => __( 'Search Garages', 'tyrepress-suite' ),
                'not_found'          => __( 'No garages found', 'tyrepress-suite' ),
            ),
            'public'       => true,
            'has_archive'  => true,
            'rewrite'      => array( 'slug' => 'garages' ),
            'supports'     => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
            'show_in_rest' => true,
            'menu_icon'    => 'dashicons-building',
        ));

        // Dealer CPT
        register_post_type( 'dealer', array(
            'labels' => array(
                'name'               => __( 'Dealers', 'tyrepress-suite' ),
                'singular_name'      => __( 'Dealer', 'tyrepress-suite' ),
                'add_new_item'       => __( 'Add New Dealer', 'tyrepress-suite' ),
                'edit_item'          => __( 'Edit Dealer', 'tyrepress-suite' ),
                'all_items'          => __( 'All Dealers', 'tyrepress-suite' ),
            ),
            'public'       => true,
            'has_archive'  => true,
            'rewrite'      => array( 'slug' => 'dealers' ),
            'supports'     => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
            'show_in_rest' => true,
            'menu_icon'    => 'dashicons-store',
        ));

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /* --------------------------------------------------------
       SEED VEHICLE DATA
       -------------------------------------------------------- */
    private static function seed_vehicle_data() {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_vehicle_database';

        // Check if data already exists
        $count = $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
        if ( $count > 0 ) return;

        // Sample data — extend with full database import
        $vehicles = array(
            // Maruti Suzuki
            array( 'Maruti Suzuki', 'Swift', 2024, 'ZXi+ AMT', '185/55R15', '185/55R15', '', 'Petrol', 'Hatchback' ),
            array( 'Maruti Suzuki', 'Swift', 2024, 'VXi', '165/80R14', '165/80R14', '', 'Petrol', 'Hatchback' ),
            array( 'Maruti Suzuki', 'Swift', 2023, 'ZXi+', '185/55R15', '185/55R15', '', 'Petrol', 'Hatchback' ),
            array( 'Maruti Suzuki', 'Swift', 2023, 'VXi', '165/80R14', '165/80R14', '', 'Petrol', 'Hatchback' ),
            array( 'Maruti Suzuki', 'Baleno', 2024, 'Alpha', '195/55R16', '195/55R16', '', 'Petrol', 'Hatchback' ),
            array( 'Maruti Suzuki', 'Baleno', 2024, 'Zeta', '185/65R15', '185/65R15', '', 'Petrol', 'Hatchback' ),
            array( 'Maruti Suzuki', 'Baleno', 2023, 'Alpha', '195/55R16', '195/55R16', '', 'Petrol', 'Hatchback' ),
            array( 'Maruti Suzuki', 'Brezza', 2024, 'ZXi+', '215/55R17', '215/55R17', '', 'Petrol', 'SUV' ),
            array( 'Maruti Suzuki', 'Brezza', 2024, 'VXi', '205/60R16', '205/60R16', '', 'Petrol', 'SUV' ),
            array( 'Maruti Suzuki', 'Ertiga', 2024, 'ZXi+', '185/65R15', '185/65R15', '', 'Petrol', 'MPV' ),
            array( 'Maruti Suzuki', 'Wagon R', 2024, 'ZXi+', '165/70R14', '165/70R14', '', 'Petrol', 'Hatchback' ),
            array( 'Maruti Suzuki', 'Alto K10', 2024, 'VXi', '145/80R12', '145/80R12', '', 'Petrol', 'Hatchback' ),

            // Hyundai
            array( 'Hyundai', 'Creta', 2024, 'SX(O) Turbo', '215/55R18', '215/55R18', '', 'Petrol', 'SUV' ),
            array( 'Hyundai', 'Creta', 2024, 'SX', '215/60R17', '215/60R17', '', 'Petrol', 'SUV' ),
            array( 'Hyundai', 'Venue', 2024, 'SX(O)', '215/60R16', '215/60R16', '', 'Petrol', 'SUV' ),
            array( 'Hyundai', 'i20', 2024, 'Asta(O)', '195/55R16', '195/55R16', '', 'Petrol', 'Hatchback' ),
            array( 'Hyundai', 'Verna', 2024, 'SX(O)', '205/55R16', '205/55R16', '', 'Petrol', 'Sedan' ),
            array( 'Hyundai', 'Exter', 2024, 'SX(O)', '175/65R15', '175/65R15', '', 'Petrol', 'SUV' ),

            // Tata
            array( 'Tata', 'Nexon', 2024, 'Fearless+', '215/55R17', '215/55R17', '', 'Petrol', 'SUV' ),
            array( 'Tata', 'Nexon', 2024, 'Creative', '215/60R16', '215/60R16', '', 'Petrol', 'SUV' ),
            array( 'Tata', 'Punch', 2024, 'Creative+', '185/65R15', '185/65R15', '', 'Petrol', 'SUV' ),
            array( 'Tata', 'Harrier', 2024, 'Fearless+', '235/55R18', '235/55R18', '', 'Diesel', 'SUV' ),
            array( 'Tata', 'Safari', 2024, 'Adventure+', '235/55R18', '235/55R18', '', 'Diesel', 'SUV' ),
            array( 'Tata', 'Altroz', 2024, 'XZ+', '185/60R16', '185/60R16', '', 'Petrol', 'Hatchback' ),

            // Mahindra
            array( 'Mahindra', 'XUV700', 2024, 'AX7 Luxury', '235/55R18', '235/55R18', '', 'Petrol', 'SUV' ),
            array( 'Mahindra', 'Thar', 2024, 'LX', '255/65R18', '255/65R18', '', 'Diesel', 'SUV' ),
            array( 'Mahindra', 'Scorpio-N', 2024, 'Z8', '255/60R18', '255/60R18', '', 'Diesel', 'SUV' ),
            array( 'Mahindra', 'XUV400', 2024, 'EL', '205/65R16', '205/65R16', '', 'Electric', 'SUV' ),

            // Toyota
            array( 'Toyota', 'Innova Crysta', 2024, 'ZX', '215/55R17', '215/55R17', '', 'Diesel', 'MPV' ),
            array( 'Toyota', 'Fortuner', 2024, 'Legender', '265/60R18', '265/60R18', '', 'Diesel', 'SUV' ),
            array( 'Toyota', 'Glanza', 2024, 'G', '185/65R15', '185/65R15', '', 'Petrol', 'Hatchback' ),

            // Kia
            array( 'Kia', 'Seltos', 2024, 'X-Line', '215/55R18', '215/55R18', '', 'Petrol', 'SUV' ),
            array( 'Kia', 'Sonet', 2024, 'GTX+', '215/60R16', '215/60R16', '', 'Petrol', 'SUV' ),
            array( 'Kia', 'Carens', 2024, 'Luxury+', '205/65R16', '205/65R16', '', 'Petrol', 'MPV' ),

            // Honda
            array( 'Honda', 'City', 2024, 'ZX', '185/55R16', '185/55R16', '', 'Petrol', 'Sedan' ),
            array( 'Honda', 'Elevate', 2024, 'ZX', '215/55R17', '215/55R17', '', 'Petrol', 'SUV' ),

            // MG
            array( 'MG', 'Hector', 2024, 'Sharp Pro', '215/55R18', '215/55R18', '', 'Petrol', 'SUV' ),
            array( 'MG', 'Astor', 2024, 'Savvy', '215/55R17', '215/55R17', '', 'Petrol', 'SUV' ),

            // Volkswagen
            array( 'Volkswagen', 'Taigun', 2024, 'GT Plus', '205/55R17', '205/55R17', '', 'Petrol', 'SUV' ),
            array( 'Volkswagen', 'Virtus', 2024, 'GT', '205/55R16', '205/55R16', '', 'Petrol', 'Sedan' ),

            // Skoda
            array( 'Skoda', 'Kushaq', 2024, 'Style', '205/55R17', '205/55R17', '', 'Petrol', 'SUV' ),
            array( 'Skoda', 'Slavia', 2024, 'Style', '205/55R16', '205/55R16', '', 'Petrol', 'Sedan' ),

            // Renault
            array( 'Renault', 'Kiger', 2024, 'RXT', '195/60R16', '195/60R16', '', 'Petrol', 'SUV' ),

            // Nissan
            array( 'Nissan', 'Magnite', 2024, 'Turbo CVT', '195/60R16', '195/60R16', '', 'Petrol', 'SUV' ),

            // Force
            array( 'Force', 'Gurkha', 2024, '5-Door', '245/70R16', '245/70R16', '', 'Diesel', 'SUV' ),

            // Jeep
            array( 'Jeep', 'Compass', 2024, 'Model S', '225/55R18', '225/55R18', '', 'Diesel', 'SUV' ),
            array( 'Jeep', 'Meridian', 2024, 'Limited Plus', '225/55R18', '225/55R18', '', 'Diesel', 'SUV' ),
        );

        foreach ( $vehicles as $v ) {
            $wpdb->insert( $table, array(
                'make'            => $v[0],
                'model'           => $v[1],
                'year'            => $v[2],
                'variant'         => $v[3],
                'tyre_sizes'      => $v[4],
                'front_tyre_size' => $v[5],
                'rear_tyre_size'  => $v[6],
                'engine_type'     => $v[7],
                'body_type'       => $v[8],
            ));
        }
    }

    /* --------------------------------------------------------
       CREATE DEFAULT PAGES
       -------------------------------------------------------- */
    private static function create_pages() {
        $pages = array(
            'tyre-finder'      => __( 'Tyre Finder', 'tyrepress-suite' ),
            'garage-locator'   => __( 'Find a Garage', 'tyrepress-suite' ),
            'book-installation'=> __( 'Book Installation', 'tyrepress-suite' ),
            'ai-recommendation'=> __( 'AI Recommendation', 'tyrepress-suite' ),
            'fleet-dashboard'  => __( 'Fleet Dashboard', 'tyrepress-suite' ),
            'dealer-portal'    => __( 'Dealer Portal', 'tyrepress-suite' ),
        );

        foreach ( $pages as $slug => $title ) {
            $existing = get_page_by_path( $slug );
            if ( ! $existing ) {
                wp_insert_post( array(
                    'post_title'     => $title,
                    'post_name'      => $slug,
                    'post_status'    => 'publish',
                    'post_type'      => 'page',
                    'post_content'   => '',
                    'comment_status' => 'closed',
                ));
            }
        }
    }
}
