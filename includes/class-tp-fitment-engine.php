<?php
/**
 * Fitment Engine Module
 *
 * Maps vehicles to compatible tyre products in WooCommerce.
 * Adds fitment data to product pages and filters.
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class TP_Fitment_Engine {

    public function __construct() {
        // Add fitment meta box to products
        add_action( 'add_meta_boxes', array( $this, 'add_fitment_meta_box' ) );
        add_action( 'save_post_product', array( $this, 'save_fitment_meta' ) );

        // Add custom WooCommerce attributes programmatically
        add_filter( 'woocommerce_product_data_store_cpt_get_products_query', array( $this, 'handle_custom_query_var' ), 10, 2 );
    }

    /**
     * Add fitment meta box to product edit screen
     */
    public function add_fitment_meta_box() {
        add_meta_box(
            'tp-fitment-data',
            __( 'Tyre Fitment Data', 'tyrepress-suite' ),
            array( $this, 'render_fitment_meta_box' ),
            'product',
            'side',
            'high'
        );
    }

    /**
     * Render fitment meta box
     */
    public function render_fitment_meta_box( $post ) {
        wp_nonce_field( 'tp_fitment_meta', 'tp_fitment_nonce' );

        $fitments = get_post_meta( $post->ID, '_tp_fitments', true );
        if ( ! is_array( $fitments ) ) $fitments = array();

        ?>
        <div id="tp-fitment-list">
            <?php if ( ! empty( $fitments ) ) : ?>
                <?php foreach ( $fitments as $i => $fit ) : ?>
                <div style="margin-bottom:8px; display:flex; gap:4px;">
                    <input type="text" name="tp_fitments[<?php echo esc_attr( $i ); ?>]" value="<?php echo esc_attr( $fit ); ?>" style="width:100%;" placeholder="e.g. Maruti Suzuki Swift 2024">
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <p>
            <button type="button" class="button" id="tp-add-fitment"><?php esc_html_e( '+ Add Vehicle', 'tyrepress-suite' ); ?></button>
        </p>
        <p style="font-size:11px; color:#999;">
            <?php esc_html_e( 'Enter vehicle compatibility (Make Model Year Variant). One per line.', 'tyrepress-suite' ); ?>
        </p>
        <script>
        document.getElementById('tp-add-fitment').addEventListener('click', function() {
            var list = document.getElementById('tp-fitment-list');
            var idx = list.children.length;
            var div = document.createElement('div');
            div.style.cssText = 'margin-bottom:8px;display:flex;gap:4px;';
            div.innerHTML = '<input type="text" name="tp_fitments[' + idx + ']" style="width:100%;" placeholder="e.g. Maruti Suzuki Swift 2024">';
            list.appendChild(div);
        });
        </script>
        <?php
    }

    /**
     * Save fitment meta
     */
    public function save_fitment_meta( $post_id ) {
        if ( ! isset( $_POST['tp_fitment_nonce'] ) || ! wp_verify_nonce( $_POST['tp_fitment_nonce'], 'tp_fitment_meta' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;

        $fitments = array();
        if ( isset( $_POST['tp_fitments'] ) && is_array( $_POST['tp_fitments'] ) ) {
            foreach ( $_POST['tp_fitments'] as $fit ) {
                $clean = sanitize_text_field( $fit );
                if ( ! empty( $clean ) ) {
                    $fitments[] = $clean;
                }
            }
        }

        update_post_meta( $post_id, '_tp_fitments', $fitments );

        // Also clear any cached fitment data
        delete_transient( 'tp_fitment_product_' . $post_id );
    }

    /**
     * Get all vehicles that fit a specific product
     */
    public static function get_product_fitments( $product_id ) {
        $cached = get_transient( 'tp_fitment_product_' . $product_id );
        if ( false !== $cached ) return $cached;

        $fitments = get_post_meta( $product_id, '_tp_fitments', true );
        if ( ! is_array( $fitments ) ) $fitments = array();

        set_transient( 'tp_fitment_product_' . $product_id, $fitments, DAY_IN_SECONDS );
        return $fitments;
    }

    /**
     * Get compatible products for a vehicle
     */
    public static function get_compatible_products( $make, $model, $year, $variant = '' ) {
        global $wpdb;

        $search_term = trim( $make . ' ' . $model . ' ' . $year );
        if ( $variant ) {
            $search_term .= ' ' . $variant;
        }

        $product_ids = $wpdb->get_col( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta}
             WHERE meta_key = '_tp_fitments'
             AND meta_value LIKE %s",
            '%' . $wpdb->esc_like( $search_term ) . '%'
        ));

        return array_unique( array_map( 'absint', $product_ids ) );
    }

    /**
     * Handle custom WooCommerce query vars
     */
    public function handle_custom_query_var( $query, $query_vars ) {
        if ( ! empty( $query_vars['vehicle'] ) ) {
            $vehicle = explode( '|', $query_vars['vehicle'] );
            if ( count( $vehicle ) >= 3 ) {
                $product_ids = self::get_compatible_products(
                    $vehicle[0], $vehicle[1], $vehicle[2],
                    $vehicle[3] ?? ''
                );

                if ( ! empty( $product_ids ) ) {
                    $query['post__in'] = $product_ids;
                } else {
                    $query['post__in'] = array( 0 ); // No results
                }
            }
        }
        return $query;
    }
}
