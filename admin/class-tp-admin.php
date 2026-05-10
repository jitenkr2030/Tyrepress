<?php
/**
 * Admin Module
 *
 * Registers admin menus, dashboard, and settings pages.
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class TP_Admin {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_menus' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    /**
     * Add admin menus
     */
    public function add_menus() {
        // Main menu
        add_menu_page(
            __( 'TyrePress', 'tyrepress-suite' ),
            __( 'TyrePress', 'tyrepress-suite' ),
            'manage_options',
            'tyrepress-dashboard',
            array( $this, 'render_dashboard' ),
            'dashicons-car',
            30
        );

        // Sub-menus
        add_submenu_page( 'tyrepress-dashboard', __( 'Dashboard', 'tyrepress-suite' ), __( 'Dashboard', 'tyrepress-suite' ), 'manage_options', 'tyrepress-dashboard', array( $this, 'render_dashboard' ) );
        add_submenu_page( 'tyrepress-dashboard', __( 'Vehicle Database', 'tyrepress-suite' ), __( 'Vehicle Database', 'tyrepress-suite' ), 'manage_options', 'tyrepress-vehicles', array( $this, 'render_vehicles' ) );
        add_submenu_page( 'tyrepress-dashboard', __( 'Bookings', 'tyrepress-suite' ), __( 'Bookings', 'tyrepress-suite' ), 'manage_options', 'tyrepress-bookings', array( $this, 'render_bookings' ) );
        add_submenu_page( 'tyrepress-dashboard', __( 'Dealers', 'tyrepress-suite' ), __( 'Dealers', 'tyrepress-suite' ), 'manage_options', 'edit.php?post_type=dealer', '' );
        add_submenu_page( 'tyrepress-dashboard', __( 'Garages', 'tyrepress-suite' ), __( 'Garages', 'tyrepress-suite' ), 'manage_options', 'edit.php?post_type=garage', '' );
        add_submenu_page( 'tyrepress-dashboard', __( 'Fleet Management', 'tyrepress-suite' ), __( 'Fleet Management', 'tyrepress-suite' ), 'manage_options', 'tyrepress-fleet', array( $this, 'render_fleet' ) );
        add_submenu_page( 'tyrepress-dashboard', __( 'WhatsApp CRM', 'tyrepress-suite' ), __( 'WhatsApp CRM', 'tyrepress-suite' ), 'manage_options', 'tyrepress-whatsapp', array( $this, 'render_whatsapp' ) );
        add_submenu_page( 'tyrepress-dashboard', __( 'Settings', 'tyrepress-suite' ), __( 'Settings', 'tyrepress-suite' ), 'manage_options', 'tyrepress-settings', array( $this, 'render_settings' ) );
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets( $hook ) {
        if ( strpos( $hook, 'tyrepress' ) === false ) return;

        wp_enqueue_style( 'tp-admin-style', TP_SUITE_URL . 'assets/css/admin-style.css', array(), TP_SUITE_VERSION );
        wp_enqueue_script( 'tp-admin-script', TP_SUITE_URL . 'assets/js/admin-script.js', array( 'jquery' ), TP_SUITE_VERSION, true );

        wp_localize_script( 'tp-admin-script', 'tpAdmin', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'tp_admin_nonce' ),
        ));
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting( 'tyrepress_settings', 'tp_ai_api_key' );
        register_setting( 'tyrepress_settings', 'tp_whatsapp_api_url' );
        register_setting( 'tyrepress_settings', 'tp_whatsapp_api_token' );
        register_setting( 'tyrepress_settings', 'tp_whatsapp_phone_id' );
        register_setting( 'tyrepress_settings', 'tp_google_maps_key' );
        register_setting( 'tyrepress_settings', 'tp_default_currency' );
        register_setting( 'tyrepress_settings', 'tp_default_country' );
    }

    /**
     * Render Dashboard
     */
    public function render_dashboard() {
        global $wpdb;

        $stats = array(
            'total_vehicles' => $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tp_vehicle_database" ),
            'total_bookings' => $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tp_bookings" ),
            'pending_bookings' => $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tp_bookings WHERE status = 'pending'" ),
            'total_garages'  => wp_count_posts( 'garage' )->publish ?? 0,
            'total_dealers'  => wp_count_posts( 'dealer' )->publish ?? 0,
            'total_products' => wp_count_posts( 'product' )->publish ?? 0,
            'recent_bookings' => $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}tp_bookings ORDER BY created_at DESC LIMIT 10" ),
        );

        include TP_SUITE_DIR . 'admin/views/dashboard.php';
    }

    /**
     * Render Vehicles page
     */
    public function render_vehicles() {
        include TP_SUITE_DIR . 'admin/views/vehicles.php';
    }

    /**
     * Render Bookings page
     */
    public function render_bookings() {
        include TP_SUITE_DIR . 'admin/views/bookings.php';
    }

    /**
     * Render Fleet page
     */
    public function render_fleet() {
        include TP_SUITE_DIR . 'admin/views/fleet.php';
    }

    /**
     * Render WhatsApp page
     */
    public function render_whatsapp() {
        include TP_SUITE_DIR . 'admin/views/whatsapp.php';
    }

    /**
     * Render Settings page
     */
    public function render_settings() {
        include TP_SUITE_DIR . 'admin/views/settings.php';
    }
}
