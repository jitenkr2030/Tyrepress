<?php
/**
 * Plugin Name: TyrePress Suite
 * Plugin URI:  https://tyrepress.dev
 * Description: Complete tyre shop management suite — vehicle database, fitment engine, garage booking, dealer management, fleet tracking, WhatsApp CRM, EMI system, and AI recommendations.
 * Version:     1.0.0
 * Author:      TyrePress
 * Author URI:  https://tyrepress.dev
 * License:     GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: tyrepress-suite
 * Domain Path: /languages
 * Requires PHP: 8.0
 * Requires at least: 6.0
 * WC requires at least: 7.0
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'TP_SUITE_VERSION', '1.0.0' );
define( 'TP_SUITE_FILE', __FILE__ );
define( 'TP_SUITE_DIR', plugin_dir_path( __FILE__ ) );
define( 'TP_SUITE_URL', plugin_dir_url( __FILE__ ) );

/* ==========================================================
   AUTOLOADER
   ========================================================== */
spl_autoload_register( function ( $class ) {
    $prefix = 'TyrePress\\';
    if ( strpos( $class, $prefix ) !== 0 ) return;

    $relative = str_replace( $prefix, '', $class );
    $relative = strtolower( str_replace( '_', '-', $relative ) );
    $file     = TP_SUITE_DIR . 'includes/class-tp-' . $relative . '.php';

    if ( file_exists( $file ) ) {
        require_once $file;
    }
});

/* ==========================================================
   INCLUDES
   ========================================================== */
require_once TP_SUITE_DIR . 'includes/class-tp-activator.php';
require_once TP_SUITE_DIR . 'includes/class-tp-vehicle-database.php';
require_once TP_SUITE_DIR . 'includes/class-tp-fitment-engine.php';
require_once TP_SUITE_DIR . 'includes/class-tp-search-filter.php';
require_once TP_SUITE_DIR . 'includes/class-tp-garage-booking.php';
require_once TP_SUITE_DIR . 'includes/class-tp-dealer-management.php';
require_once TP_SUITE_DIR . 'includes/class-tp-fleet-management.php';
require_once TP_SUITE_DIR . 'includes/class-tp-whatsapp-crm.php';
require_once TP_SUITE_DIR . 'includes/class-tp-emi-system.php';
require_once TP_SUITE_DIR . 'includes/class-tp-ai-recommendation.php';
require_once TP_SUITE_DIR . 'includes/class-tp-rest-api.php';
require_once TP_SUITE_DIR . 'admin/class-tp-admin.php';

/* ==========================================================
   ACTIVATION / DEACTIVATION
   ========================================================== */
register_activation_hook( __FILE__, array( 'TP_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'TP_Activator', 'deactivate' ) );

/* ==========================================================
   INITIALIZE MODULES
   ========================================================== */
function tyrepress_suite_init() {
    // Check WooCommerce dependency
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function () {
            echo '<div class="notice notice-error"><p>';
            echo esc_html__( 'TyrePress Suite requires WooCommerce to be installed and active.', 'tyrepress-suite' );
            echo '</p></div>';
        });
        return;
    }

    // Initialize all modules
    new TP_Vehicle_Database();
    new TP_Fitment_Engine();
    new TP_Search_Filter();
    new TP_Garage_Booking();
    new TP_Dealer_Management();
    new TP_Fleet_Management();
    new TP_WhatsApp_CRM();
    new TP_EMI_System();
    new TP_AI_Recommendation();
    new TP_REST_API();

    // Admin
    if ( is_admin() ) {
        new TP_Admin();
    }

    // Public assets
    add_action( 'wp_enqueue_scripts', 'tyrepress_suite_public_assets' );
}
add_action( 'plugins_loaded', 'tyrepress_suite_init' );

function tyrepress_suite_public_assets() {
    wp_enqueue_style( 'tp-suite-public', TP_SUITE_URL . 'assets/css/public-style.css', array(), TP_SUITE_VERSION );
    wp_enqueue_script( 'tp-suite-public', TP_SUITE_URL . 'assets/js/public-script.js', array( 'jquery' ), TP_SUITE_VERSION, true );

    wp_localize_script( 'tp-suite-public', 'tpSuite', array(
        'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
        'restUrl'  => rest_url( 'tyrepress/v1/' ),
        'nonce'    => wp_create_nonce( 'tp_nonce' ),
        'restNonce' => wp_create_nonce( 'wp_rest' ),
    ));
}

/* ==========================================================
   HELPER FUNCTIONS (available theme-wide)
   ========================================================== */

/**
 * Check if a tyre product fits a vehicle
 */
function tp_check_fitment( $product_id, $vehicle ) {
    if ( ! is_array( $vehicle ) ) return false;

    $compatible_sizes = get_transient( 'tp_vehicle_sizes_' . md5( json_encode( $vehicle ) ) );

    if ( false === $compatible_sizes ) {
        global $wpdb;
        $table = $wpdb->prefix . 'tp_vehicle_database';

        $make    = sanitize_text_field( $vehicle['make'] ?? '' );
        $model   = sanitize_text_field( $vehicle['model'] ?? '' );
        $year    = absint( $vehicle['year'] ?? 0 );
        $variant = sanitize_text_field( $vehicle['variant'] ?? '' );

        $where = $wpdb->prepare(
            "make = %s AND model = %s AND year = %d",
            $make, $model, $year
        );

        if ( $variant ) {
            $where .= $wpdb->prepare( " AND variant = %s", $variant );
        }

        $sizes = $wpdb->get_col( "SELECT tyre_sizes FROM {$table} WHERE {$where} LIMIT 1" );

        if ( ! empty( $sizes[0] ) ) {
            $compatible_sizes = array_map( 'trim', explode( ',', $sizes[0] ) );
            set_transient( 'tp_vehicle_sizes_' . md5( json_encode( $vehicle ) ), $compatible_sizes, DAY_IN_SECONDS );
        } else {
            $compatible_sizes = array();
        }
    }

    if ( empty( $compatible_sizes ) ) return false;

    $product = wc_get_product( $product_id );
    if ( ! $product ) return false;

    $width   = $product->get_attribute( 'pa_width' );
    $profile = $product->get_attribute( 'pa_profile' );
    $rim     = $product->get_attribute( 'pa_rim-diameter' );

    if ( $width && $profile && $rim ) {
        $product_size = $width . '/' . $profile . 'R' . $rim;
        return in_array( $product_size, $compatible_sizes, true );
    }

    return false;
}

/**
 * Get EMI text for a price
 */
function tp_get_emi_text( $price ) {
    $price = floatval( $price );
    if ( $price <= 0 ) return '';

    $monthly = ceil( $price / 6 );
    return 'EMI from ' . wc_price( $monthly ) . '/mo';
}

/**
 * Get EMI details for a price
 */
function tp_get_emi_details( $price ) {
    $price = floatval( $price );
    if ( $price <= 0 ) return null;

    $tenure = 6;
    $interest_rate = 0.12; // 12% annual
    $monthly_rate = $interest_rate / 12;
    $emi = ceil( ( $price * $monthly_rate * pow( 1 + $monthly_rate, $tenure ) ) / ( pow( 1 + $monthly_rate, $tenure ) - 1 ) );

    return array(
        'total'   => wc_price( $price ),
        'monthly' => wc_price( $emi ),
        'tenure'  => $tenure,
        'rate'    => $interest_rate * 100,
    );
}

/**
 * Get vehicle makes
 */
function tp_get_vehicle_makes() {
    global $wpdb;
    $table = $wpdb->prefix . 'tp_vehicle_database';
    return $wpdb->get_col( "SELECT DISTINCT make FROM {$table} ORDER BY make ASC" );
}

/**
 * Get vehicle models for a make
 */
function tp_get_vehicle_models( $make ) {
    global $wpdb;
    $table = $wpdb->prefix . 'tp_vehicle_database';
    return $wpdb->get_col( $wpdb->prepare(
        "SELECT DISTINCT model FROM {$table} WHERE make = %s ORDER BY model ASC",
        $make
    ));
}

/**
 * Get vehicle years for a make/model
 */
function tp_get_vehicle_years( $make, $model ) {
    global $wpdb;
    $table = $wpdb->prefix . 'tp_vehicle_database';
    return $wpdb->get_col( $wpdb->prepare(
        "SELECT DISTINCT year FROM {$table} WHERE make = %s AND model = %s ORDER BY year DESC",
        $make, $model
    ));
}

/**
 * Get vehicle variants for a make/model/year
 */
function tp_get_vehicle_variants( $make, $model, $year ) {
    global $wpdb;
    $table = $wpdb->prefix . 'tp_vehicle_database';

    $results = $wpdb->get_results( $wpdb->prepare(
        "SELECT variant, tyre_sizes FROM {$table} WHERE make = %s AND model = %s AND year = %d ORDER BY variant ASC",
        $make, $model, $year
    ), ARRAY_A );

    $variants = array();
    if ( $results ) {
        foreach ( $results as $row ) {
            $variants[] = array(
                'value'  => $row['variant'],
                'label'  => $row['variant'],
                'sizes'  => array_map( 'trim', explode( ',', $row['tyre_sizes'] ) ),
            );
        }
    }
    return $variants;
}
