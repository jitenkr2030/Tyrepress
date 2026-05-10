<?php
/**
 * Admin Bookings View
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$table = $wpdb->prefix . 'tp_bookings';

// Filters
$filter_status = sanitize_text_field( $_GET['filter_status'] ?? '' );
$filter_date = sanitize_text_field( $_GET['filter_date'] ?? '' );

$where = '1=1';
$values = array();

if ( $filter_status ) {
    $where .= ' AND status = %s';
    $values[] = $filter_status;
}
if ( $filter_date ) {
    $where .= ' AND booking_date = %s';
    $values[] = $filter_date;
}

// Pagination
$page = max( 1, absint( $_GET['paged'] ?? 1 ) );
$per_page = 30;
$offset = ( $page - 1 ) * $per_page;

$total = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$where}", ...$values ) );
$total_pages = ceil( $total / $per_page );

$query_values = $values;
$query_values[] = $per_page;
$query_values[] = $offset;

$bookings = $wpdb->get_results( $wpdb->prepare(
    "SELECT * FROM {$table} WHERE {$where} ORDER BY created_at DESC LIMIT %d OFFSET %d",
    ...$query_values
));

// Stats
$total_all = $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
$pending = $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'pending'" );
$confirmed = $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'confirmed'" );
$completed = $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'completed'" );
?>

<div class="wrap tp-admin">
    <h1><?php esc_html_e( 'Bookings', 'tyrepress-suite' ); ?></h1>

    <!-- Stats -->
    <div class="tp-admin-stats">
        <div class="tp-admin-stat">
            <div class="tp-admin-stat__number"><?php echo esc_html( number_format( $total_all ) ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Total', 'tyrepress-suite' ); ?></div>
        </div>
        <div class="tp-admin-stat tp-admin-stat--warning">
            <div class="tp-admin-stat__number"><?php echo esc_html( number_format( $pending ) ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Pending', 'tyrepress-suite' ); ?></div>
        </div>
        <div class="tp-admin-stat">
            <div class="tp-admin-stat__number" style="color:#22c55e;"><?php echo esc_html( number_format( $confirmed ) ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Confirmed', 'tyrepress-suite' ); ?></div>
        </div>
        <div class="tp-admin-stat">
            <div class="tp-admin-stat__number" style="color:#3b82f6;"><?php echo esc_html( number_format( $completed ) ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Completed', 'tyrepress-suite' ); ?></div>
        </div>
    </div>

    <!-- Filters -->
    <div class="tp-admin-card">
        <form method="get" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
            <input type="hidden" name="page" value="tyrepress-bookings">

            <div>
                <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:4px;"><?php esc_html_e( 'Status', 'tyrepress-suite' ); ?></label>
                <select name="filter_status">
                    <option value=""><?php esc_html_e( 'All Statuses', 'tyrepress-suite' ); ?></option>
                    <option value="pending" <?php selected( $filter_status, 'pending' ); ?>><?php esc_html_e( 'Pending', 'tyrepress-suite' ); ?></option>
                    <option value="confirmed" <?php selected( $filter_status, 'confirmed' ); ?>><?php esc_html_e( 'Confirmed', 'tyrepress-suite' ); ?></option>
                    <option value="completed" <?php selected( $filter_status, 'completed' ); ?>><?php esc_html_e( 'Completed', 'tyrepress-suite' ); ?></option>
                    <option value="cancelled" <?php selected( $filter_status, 'cancelled' ); ?>><?php esc_html_e( 'Cancelled', 'tyrepress-suite' ); ?></option>
                </select>
            </div>

            <div>
                <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:4px;"><?php esc_html_e( 'Date', 'tyrepress-suite' ); ?></label>
                <input type="date" name="filter_date" value="<?php echo esc_attr( $filter_date ); ?>">
            </div>

            <button type="submit" class="button"><?php esc_html_e( 'Filter', 'tyrepress-suite' ); ?></button>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tyrepress-bookings' ) ); ?>" class="button"><?php esc_html_e( 'Clear', 'tyrepress-suite' ); ?></a>
        </form>
    </div>

    <!-- Bookings Table -->
    <div class="tp-admin-card" style="padding:0;">
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th style="width:100px;"><?php esc_html_e( 'Reference', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Customer', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Phone', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Service', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Vehicle', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Date', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Time', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Status', 'tyrepress-suite' ); ?></th>
                    <th style="width:150px;"><?php esc_html_e( 'Actions', 'tyrepress-suite' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( $bookings ) : ?>
                    <?php foreach ( $bookings as $b ) : ?>
                    <tr>
                        <td><strong><a href="#" class="tp-view-booking" data-ref="<?php echo esc_attr( $b->booking_ref ); ?>"><?php echo esc_html( $b->booking_ref ); ?></a></strong></td>
                        <td><?php echo esc_html( $b->customer_name ); ?></td>
                        <td><a href="tel:<?php echo esc_attr( $b->customer_phone ); ?>"><?php echo esc_html( $b->customer_phone ); ?></a></td>
                        <td><?php echo esc_html( $b->service_type ); ?></td>
                        <td><?php echo esc_html( trim( $b->vehicle_make . ' ' . $b->vehicle_model ) ); ?></td>
                        <td><?php echo esc_html( $b->booking_date ); ?></td>
                        <td><?php echo esc_html( $b->booking_time ); ?></td>
                        <td>
                            <span class="tp-status-badge tp-status-badge--<?php echo esc_attr( $b->status ); ?>">
                                <?php echo esc_html( ucfirst( $b->status ) ); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ( $b->status === 'pending' ) : ?>
                                <button class="button button-small button-primary tp-update-booking-status" data-ref="<?php echo esc_attr( $b->booking_ref ); ?>" data-status="confirmed"><?php esc_html_e( 'Confirm', 'tyrepress-suite' ); ?></button>
                                <button class="button button-small tp-update-booking-status" data-ref="<?php echo esc_attr( $b->booking_ref ); ?>" data-status="cancelled" style="color:#dc3232;"><?php esc_html_e( 'Cancel', 'tyrepress-suite' ); ?></button>
                            <?php elseif ( $b->status === 'confirmed' ) : ?>
                                <button class="button button-small button-primary tp-update-booking-status" data-ref="<?php echo esc_attr( $b->booking_ref ); ?>" data-status="completed"><?php esc_html_e( 'Complete', 'tyrepress-suite' ); ?></button>
                            <?php else : ?>
                                <span style="color:#999; font-size:0.8rem;"><?php esc_html_e( '—', 'tyrepress-suite' ); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="9" style="text-align:center; padding:32px; color:#999;"><?php esc_html_e( 'No bookings found.', 'tyrepress-suite' ); ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ( $total_pages > 1 ) : ?>
        <div class="tablenav bottom">
            <div class="tablenav-pages">
                <?php
                echo paginate_links( array(
                    'base'    => add_query_arg( 'paged', '%#%' ),
                    'format'  => '',
                    'current' => $page,
                    'total'   => $total_pages,
                    'prev_text' => '&laquo;',
                    'next_text' => '&raquo;',
                ));
                ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
