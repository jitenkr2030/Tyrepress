<?php
/**
 * Admin WhatsApp CRM View
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$log_table = $wpdb->prefix . 'tp_whatsapp_log';

// Recent messages
$messages = $wpdb->get_results( "SELECT * FROM {$log_table} ORDER BY created_at DESC LIMIT 100" );

// Stats
$total_sent = $wpdb->get_var( "SELECT COUNT(*) FROM {$log_table} WHERE direction = 'outbound'" );
$total_failed = $wpdb->get_var( "SELECT COUNT(*) FROM {$log_table} WHERE status = 'failed'" );
$unique_phones = $wpdb->get_var( "SELECT COUNT(DISTINCT phone) FROM {$log_table}" );

$api_configured = get_option( 'tp_whatsapp_api_url', '' ) && get_option( 'tp_whatsapp_api_token', '' );
?>

<div class="wrap tp-admin">
    <h1><?php esc_html_e( 'WhatsApp CRM', 'tyrepress-suite' ); ?></h1>

    <?php if ( ! $api_configured ) : ?>
    <div class="notice notice-warning">
        <p>
            <?php esc_html_e( 'WhatsApp Business API is not configured.', 'tyrepress-suite' ); ?>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tyrepress-settings' ) ); ?>"><?php esc_html_e( 'Configure now', 'tyrepress-suite' ); ?></a>
        </p>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="tp-admin-stats">
        <div class="tp-admin-stat">
            <div class="tp-admin-stat__number"><?php echo esc_html( number_format( $total_sent ) ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Messages Sent', 'tyrepress-suite' ); ?></div>
        </div>
        <div class="tp-admin-stat tp-admin-stat--warning">
            <div class="tp-admin-stat__number"><?php echo esc_html( number_format( $total_failed ) ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Failed', 'tyrepress-suite' ); ?></div>
        </div>
        <div class="tp-admin-stat">
            <div class="tp-admin-stat__number"><?php echo esc_html( number_format( $unique_phones ) ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Unique Contacts', 'tyrepress-suite' ); ?></div>
        </div>
        <div class="tp-admin-stat">
            <div class="tp-admin-stat__number" style="color:<?php echo $api_configured ? '#22c55e' : '#ef4444'; ?>;">
                <?php echo $api_configured ? '●' : '○'; ?>
            </div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'API Status', 'tyrepress-suite' ); ?></div>
        </div>
    </div>

    <!-- Quick Send -->
    <div class="tp-admin-card">
        <h2><?php esc_html_e( 'Send Quick Message', 'tyrepress-suite' ); ?></h2>
        <form id="tp-whatsapp-quick-send">
            <table class="form-table">
                <tr>
                    <th><label><?php esc_html_e( 'Phone Number', 'tyrepress-suite' ); ?></label></th>
                    <td><input type="text" id="tp-wa-phone" class="regular-text" placeholder="+919876543210" required></td>
                </tr>
                <tr>
                    <th><label><?php esc_html_e( 'Message', 'tyrepress-suite' ); ?></label></th>
                    <td><textarea id="tp-wa-message" class="large-text" rows="4" required placeholder="<?php esc_attr_e( 'Type your message...', 'tyrepress-suite' ); ?>"></textarea></td>
                </tr>
            </table>
            <p class="submit">
                <button type="submit" class="button button-primary" id="tp-wa-send-btn"><?php esc_html_e( 'Send Message', 'tyrepress-suite' ); ?></button>
                <button type="button" class="button" id="tp-test-whatsapp"><?php esc_html_e( 'Send Test Message', 'tyrepress-suite' ); ?></button>
            </p>
        </form>
    </div>

    <!-- Message Log -->
    <div class="tp-admin-card">
        <h2><?php esc_html_e( 'Message Log', 'tyrepress-suite' ); ?></h2>

        <?php if ( $messages ) : ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th style="width:60px;"><?php esc_html_e( 'Dir', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Phone', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Message', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Status', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Booking Ref', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Sent At', 'tyrepress-suite' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $messages as $msg ) : ?>
                <tr>
                    <td>
                        <?php if ( $msg->direction === 'outbound' ) : ?>
                            <span style="color:#3b82f6;">&#8594;</span>
                        <?php else : ?>
                            <span style="color:#22c55e;">&#8592;</span>
                        <?php endif; ?>
                    </td>
                    <td><a href="tel:<?php echo esc_attr( $msg->phone ); ?>"><?php echo esc_html( $msg->phone ); ?></a></td>
                    <td style="max-width:300px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                        <?php echo esc_html( mb_substr( $msg->message, 0, 100 ) ); ?>
                        <?php echo mb_strlen( $msg->message ) > 100 ? '...' : ''; ?>
                    </td>
                    <td>
                        <span class="tp-status-badge tp-status-badge--<?php echo esc_attr( $msg->status === 'sent' ? 'confirmed' : 'cancelled' ); ?>">
                            <?php echo esc_html( ucfirst( $msg->status ) ); ?>
                        </span>
                    </td>
                    <td><?php echo $msg->booking_ref ? esc_html( $msg->booking_ref ) : '—'; ?></td>
                    <td><small><?php echo esc_html( $msg->created_at ); ?></small></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else : ?>
        <p style="color:#999;"><?php esc_html_e( 'No messages sent yet.', 'tyrepress-suite' ); ?></p>
        <?php endif; ?>
    </div>
</div>
