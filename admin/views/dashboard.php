<?php
/**
 * Admin Dashboard View
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;
?>

<div class="wrap tp-admin">
    <h1 style="font-family:'Bebas Neue',sans-serif; font-size:2rem; letter-spacing:0.02em;">
        <?php esc_html_e( 'TyrePress Dashboard', 'tyrepress-suite' ); ?>
        <span style="font-size:0.8rem; color:#999; font-family:sans-serif; font-weight:normal;">v<?php echo esc_html( TP_SUITE_VERSION ); ?></span>
    </h1>

    <!-- Stats Grid -->
    <div class="tp-admin-stats">
        <div class="tp-admin-stat">
            <div class="tp-admin-stat__number"><?php echo esc_html( number_format( $stats['total_products'] ) ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Tyre Products', 'tyrepress-suite' ); ?></div>
        </div>
        <div class="tp-admin-stat">
            <div class="tp-admin-stat__number"><?php echo esc_html( number_format( $stats['total_vehicles'] ) ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Vehicles in DB', 'tyrepress-suite' ); ?></div>
        </div>
        <div class="tp-admin-stat">
            <div class="tp-admin-stat__number"><?php echo esc_html( number_format( $stats['total_bookings'] ) ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Total Bookings', 'tyrepress-suite' ); ?></div>
        </div>
        <div class="tp-admin-stat tp-admin-stat--warning">
            <div class="tp-admin-stat__number"><?php echo esc_html( number_format( $stats['pending_bookings'] ) ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Pending Bookings', 'tyrepress-suite' ); ?></div>
        </div>
        <div class="tp-admin-stat">
            <div class="tp-admin-stat__number"><?php echo esc_html( number_format( $stats['total_garages'] ) ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Partner Garages', 'tyrepress-suite' ); ?></div>
        </div>
        <div class="tp-admin-stat">
            <div class="tp-admin-stat__number"><?php echo esc_html( number_format( $stats['total_dealers'] ) ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Active Dealers', 'tyrepress-suite' ); ?></div>
        </div>
    </div>

    <!-- Recent Bookings -->
    <div class="tp-admin-card">
        <h2><?php esc_html_e( 'Recent Bookings', 'tyrepress-suite' ); ?></h2>

        <?php if ( ! empty( $stats['recent_bookings'] ) ) : ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Reference', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Customer', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Service', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Date & Time', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Status', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Created', 'tyrepress-suite' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $stats['recent_bookings'] as $booking ) : ?>
                <tr>
                    <td><strong><?php echo esc_html( $booking->booking_ref ); ?></strong></td>
                    <td>
                        <?php echo esc_html( $booking->customer_name ); ?>
                        <br><small style="color:#999;"><?php echo esc_html( $booking->customer_phone ); ?></small>
                    </td>
                    <td><?php echo esc_html( $booking->service_type ); ?></td>
                    <td><?php echo esc_html( $booking->booking_date . ' ' . $booking->booking_time ); ?></td>
                    <td>
                        <?php
                        $status_colors = array(
                            'pending'   => '#f59e0b',
                            'confirmed' => '#22c55e',
                            'completed' => '#3b82f6',
                            'cancelled' => '#ef4444',
                        );
                        $color = $status_colors[ $booking->status ] ?? '#999';
                        ?>
                        <span style="display:inline-block;padding:2px 10px;border-radius:100px;font-size:0.75rem;font-weight:600;background:<?php echo esc_attr( $color ); ?>20;color:<?php echo esc_attr( $color ); ?>;">
                            <?php echo esc_html( ucfirst( $booking->status ) ); ?>
                        </span>
                    </td>
                    <td><small><?php echo esc_html( $booking->created_at ); ?></small></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else : ?>
        <p style="color:#999;"><?php esc_html_e( 'No bookings yet.', 'tyrepress-suite' ); ?></p>
        <?php endif; ?>
    </div>

    <!-- Quick Actions -->
    <div class="tp-admin-card">
        <h2><?php esc_html_e( 'Quick Actions', 'tyrepress-suite' ); ?></h2>
        <div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:16px;">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tyrepress-vehicles' ) ); ?>" class="button button-primary">
                <?php esc_html_e( 'Manage Vehicle Database', 'tyrepress-suite' ); ?>
            </a>
            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=garage' ) ); ?>" class="button">
                <?php esc_html_e( 'Add New Garage', 'tyrepress-suite' ); ?>
            </a>
            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=dealer' ) ); ?>" class="button">
                <?php esc_html_e( 'Add New Dealer', 'tyrepress-suite' ); ?>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tyrepress-settings' ) ); ?>" class="button">
                <?php esc_html_e( 'Plugin Settings', 'tyrepress-suite' ); ?>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tyrepress-bookings' ) ); ?>" class="button">
                <?php esc_html_e( 'View All Bookings', 'tyrepress-suite' ); ?>
            </a>
        </div>
    </div>
</div>
