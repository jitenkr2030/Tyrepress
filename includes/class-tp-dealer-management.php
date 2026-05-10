<?php
/**
 * Dealer Management Module
 *
 * Manages tyre dealers with inventory tracking, commission management,
 * and a dealer portal.
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class TP_Dealer_Management {

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_dealer_meta_boxes' ) );
        add_action( 'save_post_dealer', array( $this, 'save_dealer_meta' ) );
        add_shortcode( 'tyrepress_dealer_portal', array( $this, 'dealer_portal_shortcode' ) );
    }

    /**
     * Add meta boxes to dealer CPT
     */
    public function add_dealer_meta_boxes() {
        add_meta_box( 'tp-dealer-details', __( 'Dealer Details', 'tyrepress-suite' ),
            array( $this, 'render_dealer_details' ), 'dealer', 'normal', 'high' );
    }

    /**
     * Render dealer details meta box
     */
    public function render_dealer_details( $post ) {
        wp_nonce_field( 'tp_dealer_meta', 'tp_dealer_nonce' );

        $fields = array(
            '_tp_dealer_contact_person' => __( 'Contact Person', 'tyrepress-suite' ),
            '_tp_dealer_phone'          => __( 'Phone', 'tyrepress-suite' ),
            '_tp_dealer_email'          => __( 'Email', 'tyrepress-suite' ),
            '_tp_dealer_address'        => __( 'Address', 'tyrepress-suite' ),
            '_tp_dealer_city'           => __( 'City', 'tyrepress-suite' ),
            '_tp_dealer_state'          => __( 'State', 'tyrepress-suite' ),
            '_tp_dealer_pincode'        => __( 'Pincode', 'tyrepress-suite' ),
            '_tp_dealer_gst'            => __( 'GST Number', 'tyrepress-suite' ),
            '_tp_dealer_commission'     => __( 'Commission (%)', 'tyrepress-suite' ),
            '_tp_dealer_credit_limit'   => __( 'Credit Limit', 'tyrepress-suite' ),
        );

        echo '<table class="form-table">';
        foreach ( $fields as $key => $label ) {
            $value = get_post_meta( $post->ID, $key, true );
            printf(
                '<tr><th><label for="%s">%s</label></th><td><input type="text" id="%s" name="%s" value="%s" class="regular-text"></td></tr>',
                esc_attr( $key ), esc_html( $label ), esc_attr( $key ), esc_attr( $key ), esc_attr( $value )
            );
        }
        echo '</table>';

        // Dealer status
        $status = get_post_meta( $post->ID, '_tp_dealer_status', true );
        echo '<p><label><strong>' . esc_html__( 'Status', 'tyrepress-suite' ) . '</strong></label><br>';
        echo '<select name="_tp_dealer_status">';
        echo '<option value="active"' . selected( $status, 'active', false ) . '>' . esc_html__( 'Active', 'tyrepress-suite' ) . '</option>';
        echo '<option value="inactive"' . selected( $status, 'inactive', false ) . '>' . esc_html__( 'Inactive', 'tyrepress-suite' ) . '</option>';
        echo '<option value="suspended"' . selected( $status, 'suspended', false ) . '>' . esc_html__( 'Suspended', 'tyrepress-suite' ) . '</option>';
        echo '</select></p>';
    }

    /**
     * Save dealer meta
     */
    public function save_dealer_meta( $post_id ) {
        if ( ! isset( $_POST['tp_dealer_nonce'] ) || ! wp_verify_nonce( $_POST['tp_dealer_nonce'], 'tp_dealer_meta' ) ) return;
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;

        $fields = array(
            '_tp_dealer_contact_person', '_tp_dealer_phone', '_tp_dealer_email',
            '_tp_dealer_address', '_tp_dealer_city', '_tp_dealer_state',
            '_tp_dealer_pincode', '_tp_dealer_gst', '_tp_dealer_commission', '_tp_dealer_credit_limit'
        );

        foreach ( $fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_post_meta( $post_id, $field, sanitize_text_field( $_POST[ $field ] ) );
            }
        }

        if ( isset( $_POST['_tp_dealer_status'] ) ) {
            update_post_meta( $post_id, '_tp_dealer_status', sanitize_text_field( $_POST['_tp_dealer_status'] ) );
        }
    }

    /**
     * Get dealer details
     */
    public static function get_dealer( $dealer_id ) {
        $post = get_post( $dealer_id );
        if ( ! $post || $post->post_type !== 'dealer' ) return null;

        return array(
            'id'             => $dealer_id,
            'name'           => $post->post_title,
            'contact_person' => get_post_meta( $dealer_id, '_tp_dealer_contact_person', true ),
            'phone'          => get_post_meta( $dealer_id, '_tp_dealer_phone', true ),
            'email'          => get_post_meta( $dealer_id, '_tp_dealer_email', true ),
            'address'        => get_post_meta( $dealer_id, '_tp_dealer_address', true ),
            'city'           => get_post_meta( $dealer_id, '_tp_dealer_city', true ),
            'state'          => get_post_meta( $dealer_id, '_tp_dealer_state', true ),
            'pincode'        => get_post_meta( $dealer_id, '_tp_dealer_pincode', true ),
            'gst'            => get_post_meta( $dealer_id, '_tp_dealer_gst', true ),
            'commission'     => get_post_meta( $dealer_id, '_tp_dealer_commission', true ),
            'credit_limit'   => get_post_meta( $dealer_id, '_tp_dealer_credit_limit', true ),
            'status'         => get_post_meta( $dealer_id, '_tp_dealer_status', true ),
        );
    }

    /**
     * Get all active dealers
     */
    public static function get_active_dealers() {
        $dealers = get_posts( array(
            'post_type'      => 'dealer',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'meta_query'     => array(
                array(
                    'key'   => '_tp_dealer_status',
                    'value' => 'active',
                ),
            ),
        ));

        return array_map( function ( $d ) {
            return self::get_dealer( $d->ID );
        }, $dealers );
    }

    /**
     * Dealer portal shortcode
     */
    public function dealer_portal_shortcode( $atts ) {
        if ( ! is_user_logged_in() ) {
            return '<p>' . esc_html__( 'Please log in to access the dealer portal.', 'tyrepress-suite' ) . '</p>';
        }

        ob_start();
        ?>
        <div class="tp-dealer-portal">
            <h2><?php esc_html_e( 'Dealer Portal', 'tyrepress-suite' ); ?></h2>
            <p class="tp-text-muted"><?php esc_html_e( 'Manage your inventory, view orders, and track commissions.', 'tyrepress-suite' ); ?></p>

            <div class="tp-grid tp-grid--3 tp-mt-32">
                <div class="tp-card">
                    <div class="tp-card__body">
                        <h3 class="tp-card__title"><?php esc_html_e( 'Orders', 'tyrepress-suite' ); ?></h3>
                        <p class="tp-text-muted"><?php esc_html_e( 'View and manage orders assigned to you.', 'tyrepress-suite' ); ?></p>
                    </div>
                </div>
                <div class="tp-card">
                    <div class="tp-card__body">
                        <h3 class="tp-card__title"><?php esc_html_e( 'Inventory', 'tyrepress-suite' ); ?></h3>
                        <p class="tp-text-muted"><?php esc_html_e( 'Update your tyre stock levels.', 'tyrepress-suite' ); ?></p>
                    </div>
                </div>
                <div class="tp-card">
                    <div class="tp-card__body">
                        <h3 class="tp-card__title"><?php esc_html_e( 'Commissions', 'tyrepress-suite' ); ?></h3>
                        <p class="tp-text-muted"><?php esc_html_e( 'Track your earnings and payouts.', 'tyrepress-suite' ); ?></p>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
