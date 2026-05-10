<?php
/**
 * Admin Settings View
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;
?>

<div class="wrap tp-admin">
    <h1><?php esc_html_e( 'TyrePress Settings', 'tyrepress-suite' ); ?></h1>

    <form method="post" action="options.php">
        <?php settings_fields( 'tyrepress_settings' ); ?>

        <!-- AI Settings -->
        <div class="tp-admin-card">
            <h2><?php esc_html_e( 'AI Recommendation Engine', 'tyrepress-suite' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th><label for="tp_ai_api_key"><?php esc_html_e( 'OpenAI API Key', 'tyrepress-suite' ); ?></label></th>
                    <td>
                        <input type="password" id="tp_ai_api_key" name="tp_ai_api_key" value="<?php echo esc_attr( get_option( 'tp_ai_api_key', '' ) ); ?>" class="regular-text">
                        <p class="description"><?php esc_html_e( 'Enter your OpenAI API key to enable AI-powered tyre recommendations. Leave empty to use the built-in rule-based engine.', 'tyrepress-suite' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- WhatsApp Settings -->
        <div class="tp-admin-card">
            <h2><?php esc_html_e( 'WhatsApp Business API', 'tyrepress-suite' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th><label for="tp_whatsapp_api_url"><?php esc_html_e( 'API URL', 'tyrepress-suite' ); ?></label></th>
                    <td>
                        <input type="url" id="tp_whatsapp_api_url" name="tp_whatsapp_api_url" value="<?php echo esc_attr( get_option( 'tp_whatsapp_api_url', '' ) ); ?>" class="regular-text" placeholder="https://graph.facebook.com/v18.0">
                    </td>
                </tr>
                <tr>
                    <th><label for="tp_whatsapp_api_token"><?php esc_html_e( 'API Token', 'tyrepress-suite' ); ?></label></th>
                    <td>
                        <input type="password" id="tp_whatsapp_api_token" name="tp_whatsapp_api_token" value="<?php echo esc_attr( get_option( 'tp_whatsapp_api_token', '' ) ); ?>" class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th><label for="tp_whatsapp_phone_id"><?php esc_html_e( 'Phone Number ID', 'tyrepress-suite' ); ?></label></th>
                    <td>
                        <input type="text" id="tp_whatsapp_phone_id" name="tp_whatsapp_phone_id" value="<?php echo esc_attr( get_option( 'tp_whatsapp_phone_id', '' ) ); ?>" class="regular-text">
                    </td>
                </tr>
            </table>
        </div>

        <!-- General Settings -->
        <div class="tp-admin-card">
            <h2><?php esc_html_e( 'General Settings', 'tyrepress-suite' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th><label for="tp_google_maps_key"><?php esc_html_e( 'Google Maps API Key', 'tyrepress-suite' ); ?></label></th>
                    <td>
                        <input type="text" id="tp_google_maps_key" name="tp_google_maps_key" value="<?php echo esc_attr( get_option( 'tp_google_maps_key', '' ) ); ?>" class="regular-text">
                        <p class="description"><?php esc_html_e( 'Used for garage locator map and distance calculations.', 'tyrepress-suite' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="tp_default_currency"><?php esc_html_e( 'Default Currency', 'tyrepress-suite' ); ?></label></th>
                    <td>
                        <select id="tp_default_currency" name="tp_default_currency">
                            <option value="INR" <?php selected( get_option( 'tp_default_currency' ), 'INR' ); ?>>INR (₹)</option>
                            <option value="USD" <?php selected( get_option( 'tp_default_currency' ), 'USD' ); ?>>USD ($)</option>
                            <option value="EUR" <?php selected( get_option( 'tp_default_currency' ), 'EUR' ); ?>>EUR (€)</option>
                            <option value="GBP" <?php selected( get_option( 'tp_default_currency' ), 'GBP' ); ?>>GBP (£)</option>
                            <option value="AED" <?php selected( get_option( 'tp_default_currency' ), 'AED' ); ?>>AED (د.إ)</option>
                        </select>
                    </td>
                </tr>
            </table>
        </div>

        <?php submit_button(); ?>
    </form>
</div>
