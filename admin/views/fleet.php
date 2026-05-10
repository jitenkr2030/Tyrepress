<?php
/**
 * Admin Fleet View
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$fleets = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}tp_fleets ORDER BY created_at DESC" );
?>

<div class="wrap tp-admin">
    <h1><?php esc_html_e( 'Fleet Management', 'tyrepress-suite' ); ?></h1>

    <div class="tp-admin-card">
        <h2><?php esc_html_e( 'All Fleets', 'tyrepress-suite' ); ?></h2>

        <?php if ( $fleets ) : ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th><?php esc_html_e( 'Fleet Name', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Company', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'User ID', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Vehicles', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Phone', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Email', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Status', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Created', 'tyrepress-suite' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $fleets as $fleet ) :
                    $vehicles_due = TP_Fleet_Management::get_vehicles_due_for_change( $fleet->id, 30 );
                ?>
                <tr>
                    <td><?php echo esc_html( $fleet->id ); ?></td>
                    <td><strong><?php echo esc_html( $fleet->fleet_name ); ?></strong></td>
                    <td><?php echo esc_html( $fleet->company_name ); ?></td>
                    <td>
                        <?php
                        $user = get_user_by( 'id', $fleet->user_id );
                        echo $user ? esc_html( $user->display_name ) . ' <small>(#' . $fleet->user_id . ')</small>' : esc_html( $fleet->user_id );
                        ?>
                    </td>
                    <td>
                        <?php echo esc_html( $fleet->vehicle_count ); ?>
                        <?php if ( count( $vehicles_due ) > 0 ) : ?>
                            <span style="color:#f59e0b; font-weight:600;">(<?php echo esc_html( count( $vehicles_due ) ); ?> due)</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html( $fleet->contact_phone ); ?></td>
                    <td><?php echo esc_html( $fleet->contact_email ); ?></td>
                    <td><span class="tp-status-badge tp-status-badge--<?php echo esc_attr( $fleet->status ); ?>"><?php echo esc_html( ucfirst( $fleet->status ) ); ?></span></td>
                    <td><small><?php echo esc_html( $fleet->created_at ); ?></small></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else : ?>
        <p style="color:#999;"><?php esc_html_e( 'No fleets registered yet. Fleets are created when businesses sign up for fleet management.', 'tyrepress-suite' ); ?></p>
        <?php endif; ?>
    </div>

    <!-- Fleet Vehicle Due Report -->
    <div class="tp-admin-card">
        <h2><?php esc_html_e( 'Tyre Change Due Report (Next 30 Days)', 'tyrepress-suite' ); ?></h2>
        <?php
        $due_vehicles = $wpdb->get_results( $wpdb->prepare(
            "SELECT fv.*, f.fleet_name, f.company_name
             FROM {$wpdb->prefix}tp_fleet_vehicles fv
             JOIN {$wpdb->prefix}tp_fleets f ON fv.fleet_id = f.id
             WHERE fv.next_tyre_change <= %s AND fv.status = 'active'
             ORDER BY fv.next_tyre_change ASC",
            date( 'Y-m-d', strtotime( '+30 days' ) )
        ));

        if ( $due_vehicles ) :
        ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Fleet', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Vehicle', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Registration', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Tyre Size', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Due Date', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Mileage', 'tyrepress-suite' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $due_vehicles as $v ) : ?>
                <tr>
                    <td><?php echo esc_html( $v->fleet_name ); ?> <small>(<?php echo esc_html( $v->company_name ); ?>)</small></td>
                    <td><?php echo esc_html( $v->vehicle_make . ' ' . $v->vehicle_model . ' ' . $v->vehicle_year ); ?></td>
                    <td><strong><?php echo esc_html( $v->registration_number ); ?></strong></td>
                    <td><?php echo esc_html( $v->tyre_size ?: '—' ); ?></td>
                    <td style="color:<?php echo $v->next_tyre_change <= date('Y-m-d') ? '#ef4444' : '#f59e0b'; ?>; font-weight:600;">
                        <?php echo esc_html( $v->next_tyre_change ); ?>
                    </td>
                    <td><?php echo esc_html( number_format( $v->mileage_km ) . ' km' ); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else : ?>
        <p style="color:#999;"><?php esc_html_e( 'No vehicles due for tyre change in the next 30 days.', 'tyrepress-suite' ); ?></p>
        <?php endif; ?>
    </div>
</div>
