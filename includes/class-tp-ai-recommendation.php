<?php
/**
 * AI Recommendation Engine
 *
 * Uses customer preferences, vehicle data, and driving patterns
 * to recommend optimal tyres. Integrates with OpenAI API.
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class TP_AI_Recommendation {

    public function __construct() {
        add_shortcode( 'tyrepress_ai_finder', array( $this, 'ai_finder_shortcode' ) );
        add_action( 'wp_ajax_tp_ai_recommend', array( $this, 'ajax_get_recommendation' ) );
        add_action( 'wp_ajax_nopriv_tp_ai_recommend', array( $this, 'ajax_get_recommendation' ) );
    }

    /**
     * Get AI recommendation based on preferences
     */
    public static function get_recommendation( $preferences ) {
        $api_key = get_option( 'tp_ai_api_key', '' );

        // If no API key, use rule-based engine
        if ( empty( $api_key ) ) {
            return self::rule_based_recommendation( $preferences );
        }

        // Use OpenAI API
        return self::ai_api_recommendation( $preferences, $api_key );
    }

    /**
     * Rule-based recommendation (fallback when no AI API)
     */
    private static function rule_based_recommendation( $prefs ) {
        $budget      = floatval( $prefs['budget'] ?? 0 );
        $priority    = sanitize_text_field( $prefs['priority'] ?? 'balanced' );
        $driving     = sanitize_text_field( $prefs['driving_style'] ?? 'city' );
        $tyre_size   = sanitize_text_field( $prefs['tyre_size'] ?? '' );

        $args = array(
            'post_type'      => 'product',
            'posts_per_page' => 6,
            'post_status'    => 'publish',
            'orderby'        => 'popularity',
            'order'          => 'DESC',
            'meta_query'     => array( 'relation' => 'AND' ),
        );

        // Budget filter
        if ( $budget > 0 ) {
            $args['meta_query'][] = array(
                'key'     => '_price',
                'value'   => $budget,
                'compare' => '<=',
                'type'    => 'NUMERIC',
            );
        }

        // Priority-based sorting
        switch ( $priority ) {
            case 'price':
                $args['orderby'] = 'meta_value_num';
                $args['meta_key'] = '_price';
                $args['order'] = 'ASC';
                break;
            case 'performance':
                $args['meta_query'][] = array(
                    'key'     => '_price',
                    'value'   => 3000,
                    'compare' => '>=',
                    'type'    => 'NUMERIC',
                );
                break;
            case 'durability':
                // Prefer brands known for durability
                $args['tax_query'] = array(
                    array(
                        'taxonomy' => 'product_brand',
                        'field'    => 'slug',
                        'terms'    => array( 'michelin', 'bridgestone', 'continental', 'goodyear' ),
                        'operator' => 'IN',
                    ),
                );
                break;
        }

        $query = new WP_Query( $args );

        $recommendations = array();
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $product = wc_get_product( get_the_ID() );

                $recommendations[] = array(
                    'id'        => $product->get_id(),
                    'name'      => $product->get_name(),
                    'price'     => $product->get_price(),
                    'image'     => wp_get_attachment_url( $product->get_image_id() ),
                    'url'       => $product->get_permalink(),
                    'rating'    => $product->get_average_rating(),
                    'emi'       => tp_get_emi_text( $product->get_price() ),
                    'reason'    => self::get_recommendation_reason( $product, $prefs ),
                );
            }
            wp_reset_postdata();
        }

        return array(
            'recommendations' => $recommendations,
            'method'          => 'rule-based',
            'summary'         => self::generate_summary( $prefs, count( $recommendations ) ),
        );
    }

    /**
     * AI API recommendation (OpenAI)
     */
    private static function ai_api_recommendation( $prefs, $api_key ) {
        $prompt = sprintf(
            "You are a tyre expert. Recommend tyres based on these preferences:\n" .
            "- Budget: %s\n- Priority: %s\n- Driving style: %s\n- Tyre size: %s\n" .
            "- Vehicle: %s\n\n" .
            "Return a JSON array of 3-6 tyre recommendations with: name, brand, reason, estimated_price_range, rating_out_of_5",
            $prefs['budget'] ?? 'Any',
            $prefs['priority'] ?? 'balanced',
            $prefs['driving_style'] ?? 'city',
            $prefs['tyre_size'] ?? 'Any',
            $prefs['vehicle'] ?? 'Any'
        );

        $response = wp_remote_post( 'https://api.openai.com/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ),
            'body' => json_encode( array(
                'model'    => 'gpt-4o-mini',
                'messages' => array(
                    array( 'role' => 'system', 'content' => 'You are a tyre recommendation expert. Always respond with valid JSON.' ),
                    array( 'role' => 'user', 'content' => $prompt ),
                ),
                'temperature' => 0.7,
                'max_tokens'  => 1000,
            )),
            'timeout' => 30,
        ));

        if ( is_wp_error( $response ) ) {
            return self::rule_based_recommendation( $prefs );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        $content = $body['choices'][0]['message']['content'] ?? '';

        $ai_recs = json_decode( $content, true );

        if ( ! is_array( $ai_recs ) ) {
            return self::rule_based_recommendation( $prefs );
        }

        // Match AI recommendations to actual products
        $recommendations = array();
        foreach ( $ai_recs as $rec ) {
            $products = wc_get_products( array(
                's'            => $rec['name'] ?? '',
                'limit'        => 1,
                'status'       => 'publish',
            ));

            if ( ! empty( $products ) ) {
                $product = $products[0];
                $recommendations[] = array(
                    'id'     => $product->get_id(),
                    'name'   => $product->get_name(),
                    'price'  => $product->get_price(),
                    'image'  => wp_get_attachment_url( $product->get_image_id() ),
                    'url'    => $product->get_permalink(),
                    'rating' => $product->get_average_rating(),
                    'emi'    => tp_get_emi_text( $product->get_price() ),
                    'reason' => $rec['reason'] ?? '',
                );
            }
        }

        // If no product matches, fall back to rule-based
        if ( empty( $recommendations ) ) {
            return self::rule_based_recommendation( $prefs );
        }

        return array(
            'recommendations' => $recommendations,
            'method'          => 'ai',
            'summary'         => $content,
        );
    }

    /**
     * Generate a recommendation reason
     */
    private static function get_recommendation_reason( $product, $prefs ) {
        $reasons = array();

        $priority = $prefs['priority'] ?? 'balanced';
        $driving = $prefs['driving_style'] ?? 'city';

        if ( $priority === 'price' ) {
            $reasons[] = 'Great value for money';
        } elseif ( $priority === 'performance' ) {
            $reasons[] = 'Excellent grip and handling';
        } elseif ( $priority === 'durability' ) {
            $reasons[] = 'Long-lasting tread life';
        }

        if ( $driving === 'highway' ) {
            $reasons[] = 'Smooth highway performance';
        } elseif ( $driving === 'city' ) {
            $reasons[] = 'Optimized for city driving';
        } elseif ( $driving === 'offroad' ) {
            $reasons[] = 'Rugged all-terrain capability';
        }

        $rating = $product->get_average_rating();
        if ( $rating >= 4.5 ) {
            $reasons[] = 'Highly rated by customers';
        }

        return implode( '. ', $reasons ) . '.';
    }

    /**
     * Generate summary text
     */
    private static function generate_summary( $prefs, $count ) {
        return sprintf(
            __( 'Based on your preferences (%s driving, %s priority, budget %s), we found %d tyre options for you.', 'tyrepress-suite' ),
            $prefs['driving_style'] ?? 'city',
            $prefs['priority'] ?? 'balanced',
            $prefs['budget'] ? 'under ' . wc_price( $prefs['budget'] ) : 'flexible',
            $count
        );
    }

    /**
     * AJAX: Get recommendation
     */
    public function ajax_get_recommendation() {
        check_ajax_referer( 'tp_nonce', 'nonce' );

        $preferences = array(
            'budget'       => floatval( $_POST['budget'] ?? 0 ),
            'priority'     => sanitize_text_field( $_POST['priority'] ?? 'balanced' ),
            'driving_style' => sanitize_text_field( $_POST['driving_style'] ?? 'city' ),
            'tyre_size'    => sanitize_text_field( $_POST['tyre_size'] ?? '' ),
            'vehicle'      => sanitize_text_field( $_POST['vehicle'] ?? '' ),
        );

        $result = self::get_recommendation( $preferences );
        wp_send_json_success( $result );
    }

    /**
     * AI Finder shortcode
     */
    public function ai_finder_shortcode( $atts ) {
        ob_start();
        ?>
        <div class="tp-ai-finder" id="tp-ai-finder" style="max-width:700px; margin:0 auto;">
            <div style="text-align:center; margin-bottom:40px;">
                <div style="font-size:2.5rem; margin-bottom:12px;">&#9733;</div>
                <h2><?php esc_html_e( 'AI Tyre Advisor', 'tyrepress-suite' ); ?></h2>
                <p class="tp-text-muted"><?php esc_html_e( 'Tell us what you need, and our AI will find the perfect tyres for you.', 'tyrepress-suite' ); ?></p>
            </div>

            <form id="tp-ai-finder-form">
                <div class="tp-booking-form__row">
                    <div class="tp-form-group">
                        <label class="tp-label"><?php esc_html_e( 'Budget (per tyre)', 'tyrepress-suite' ); ?></label>
                        <select class="tp-select" name="budget">
                            <option value=""><?php esc_html_e( 'Any budget', 'tyrepress-suite' ); ?></option>
                            <option value="3000"><?php esc_html_e( 'Under ₹3,000', 'tyrepress-suite' ); ?></option>
                            <option value="5000"><?php esc_html_e( 'Under ₹5,000', 'tyrepress-suite' ); ?></option>
                            <option value="8000"><?php esc_html_e( 'Under ₹8,000', 'tyrepress-suite' ); ?></option>
                            <option value="12000"><?php esc_html_e( 'Under ₹12,000', 'tyrepress-suite' ); ?></option>
                            <option value="20000"><?php esc_html_e( 'Under ₹20,000', 'tyrepress-suite' ); ?></option>
                        </select>
                    </div>
                    <div class="tp-form-group">
                        <label class="tp-label"><?php esc_html_e( 'Priority', 'tyrepress-suite' ); ?></label>
                        <select class="tp-select" name="priority">
                            <option value="balanced"><?php esc_html_e( 'Balanced', 'tyrepress-suite' ); ?></option>
                            <option value="price"><?php esc_html_e( 'Best Price', 'tyrepress-suite' ); ?></option>
                            <option value="performance"><?php esc_html_e( 'Performance', 'tyrepress-suite' ); ?></option>
                            <option value="durability"><?php esc_html_e( 'Durability', 'tyrepress-suite' ); ?></option>
                        </select>
                    </div>
                </div>

                <div class="tp-booking-form__row">
                    <div class="tp-form-group">
                        <label class="tp-label"><?php esc_html_e( 'Driving Style', 'tyrepress-suite' ); ?></label>
                        <select class="tp-select" name="driving_style">
                            <option value="city"><?php esc_html_e( 'City / Commute', 'tyrepress-suite' ); ?></option>
                            <option value="highway"><?php esc_html_e( 'Highway / Touring', 'tyrepress-suite' ); ?></option>
                            <option value="mixed"><?php esc_html_e( 'Mixed / All-round', 'tyrepress-suite' ); ?></option>
                            <option value="offroad"><?php esc_html_e( 'Off-road / SUV', 'tyrepress-suite' ); ?></option>
                        </select>
                    </div>
                    <div class="tp-form-group">
                        <label class="tp-label"><?php esc_html_e( 'Tyre Size', 'tyrepress-suite' ); ?></label>
                        <input type="text" class="tp-input" name="tyre_size" placeholder="<?php esc_attr_e( 'e.g. 205/55R16', 'tyrepress-suite' ); ?>">
                    </div>
                </div>

                <button type="submit" class="tp-btn tp-btn--primary tp-btn--full tp-btn--lg tp-mt-24" id="tp-ai-submit">
                    <?php esc_html_e( 'Get AI Recommendations', 'tyrepress-suite' ); ?>
                </button>
            </form>

            <div id="tp-ai-results" class="tp-mt-32 tp-hidden">
                <p id="tp-ai-summary" class="tp-text-muted tp-mb-24"></p>
                <div id="tp-ai-products" class="tp-grid tp-grid--3"></div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
