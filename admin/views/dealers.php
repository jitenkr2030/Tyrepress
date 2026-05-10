<?php
/**
 * Admin Dealers View
 *
 * Manages tyre dealers with listing, stats, and quick actions.
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* --------------------------------------------------------
   QUERY: Get all dealers
   -------------------------------------------------------- */
$filter_status = sanitize_text_field( $_GET['filter_status'] ?? '' );
$filter_city   = sanitize_text_field( $_GET['filter_city'] ?? '' );

$paged = max( 1, absint( $_GET['paged'] ?? 1 ) );

$query_args = array(
    'post_type'      => 'dealer',
    'posts_per_page' => 30,
    'paged'          => $paged,
    'post_status'    => 'publish',
    'orderby'        => 'title',
    'order'          => 'ASC',
);

$meta_query = array();

if ( $filter_status ) {
    $meta_query[] = array(
        'key'   => '_tp_dealer_status',
        'value' => $filter_status,
    );
}

if ( $filter_city ) {
    $meta_query[] = array(
        'key'     => '_tp_dealer_city',
        'value'   => $filter_city,
        'compare' => 'LIKE',
    );
}

if ( ! empty( $meta_query ) ) {
    $meta_query['relation'] = 'AND';
    $query_args['meta_query'] = $meta_query;
}

$dealers_query = new WP_Query( $query_args );

/* --------------------------------------------------------
   STATS
   -------------------------------------------------------- */
global $wpdb;

$total_dealers = wp_count_posts( 'dealer' );
$active_count  = 0;
$inactive_count = 0;
$suspended_count = 0;

if ( $total_dealers ) {
    $active_count = absint( $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->postmeta} pm
         JOIN {$wpdb->posts} p ON pm.post_id = p.ID
         WHERE pm.meta_key = '_tp_dealer_status' AND pm.meta_value = 'active'
         AND p.post_type = 'dealer' AND p.post_status = 'publish'"
    ));

    $inactive_count = absint( $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->postmeta} pm
         JOIN {$wpdb->posts} p ON pm.post_id = p.ID
         WHERE pm.meta_key = '_tp_dealer_status' AND pm.meta_value = 'inactive'
         AND p.post_type = 'dealer' AND p.post_status = 'publish'"
    ));

    $suspended_count = absint( $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->postmeta} pm
         JOIN {$wpdb->posts} p ON pm.post_id = p.ID
         WHERE pm.meta_key = '_tp_dealer_status' AND pm.meta_value = 'suspended'
         AND p.post_type = 'dealer' AND p.post_status = 'publish'"
    ));
}

/* --------------------------------------------------------
   AVAILABLE CITIES for filter
   -------------------------------------------------------- */
$dealer_cities = $wpdb->get_col(
    "SELECT DISTINCT pm.meta_value
     FROM {$wpdb->postmeta} pm
     JOIN {$wpdb->posts} p ON pm.post_id = p.ID
     WHERE pm.meta_key = '_tp_dealer_city'
     AND pm.meta_value != ''
     AND p.post_type = 'dealer'
     AND p.post_status = 'publish'
     ORDER BY pm.meta_value ASC"
);
?>

<div class="wrap tp-admin">
    <h1>
        <?php esc_html_e( 'Dealer Management', 'tyrepress-suite' ); ?>
        <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=dealer' ) ); ?>" class="page-title-action">
            <?php esc_html_e( 'Add New Dealer', 'tyrepress-suite' ); ?>
        </a>
    </h1>

    <!-- Stats -->
    <div class="tp-admin-stats">
        <div class="tp-admin-stat">
            <div class="tp-admin-stat__number"><?php echo esc_html( $active_count + $inactive_count + $suspended_count ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Total Dealers', 'tyrepress-suite' ); ?></div>
        </div>
        <div class="tp-admin-stat">
            <div class="tp-admin-stat__number" style="color:#22c55e;"><?php echo esc_html( $active_count ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Active', 'tyrepress-suite' ); ?></div>
        </div>
        <div class="tp-admin-stat">
            <div class="tp-admin-stat__number" style="color:#6b7280;"><?php echo esc_html( $inactive_count ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Inactive', 'tyrepress-suite' ); ?></div>
        </div>
        <div class="tp-admin-stat tp-admin-stat--warning">
            <div class="tp-admin-stat__number"><?php echo esc_html( $suspended_count ); ?></div>
            <div class="tp-admin-stat__label"><?php esc_html_e( 'Suspended', 'tyrepress-suite' ); ?></div>
        </div>
    </div>

    <!-- Filters -->
    <div class="tp-admin-card">
        <form method="get" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
            <input type="hidden" name="page" value="tyrepress-dealers">

            <div>
                <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:4px;">
                    <?php esc_html_e( 'Status', 'tyrepress-suite' ); ?>
                </label>
                <select name="filter_status">
                    <option value=""><?php esc_html_e( 'All Statuses', 'tyrepress-suite' ); ?></option>
                    <option value="active" <?php selected( $filter_status, 'active' ); ?>>
                        <?php esc_html_e( 'Active', 'tyrepress-suite' ); ?>
                    </option>
                    <option value="inactive" <?php selected( $filter_status, 'inactive' ); ?>>
                        <?php esc_html_e( 'Inactive', 'tyrepress-suite' ); ?>
                    </option>
                    <option value="suspended" <?php selected( $filter_status, 'suspended' ); ?>>
                        <?php esc_html_e( 'Suspended', 'tyrepress-suite' ); ?>
                    </option>
                </select>
            </div>

            <div>
                <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:4px;">
                    <?php esc_html_e( 'City', 'tyrepress-suite' ); ?>
                </label>
                <select name="filter_city">
                    <option value=""><?php esc_html_e( 'All Cities', 'tyrepress-suite' ); ?></option>
                    <?php foreach ( $dealer_cities as $city ) : ?>
                        <option value="<?php echo esc_attr( $city ); ?>" <?php selected( $filter_city, $city ); ?>>
                            <?php echo esc_html( $city ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="button">
                <?php esc_html_e( 'Filter', 'tyrepress-suite' ); ?>
            </button>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tyrepress-dealers' ) ); ?>" class="button">
                <?php esc_html_e( 'Clear', 'tyrepress-suite' ); ?>
            </a>
        </form>
    </div>

    <!-- Dealers Table -->
    <div class="tp-admin-card" style="padding:0;">
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th style="width:60px;"><?php esc_html_e( 'ID', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Dealer Name', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Contact Person', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Phone', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Email', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'City', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'GST', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Commission', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Credit Limit', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Status', 'tyrepress-suite' ); ?></th>
                    <th style="width:120px;"><?php esc_html_e( 'Actions', 'tyrepress-suite' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( $dealers_query->have_posts() ) : ?>
                    <?php while ( $dealers_query->have_posts() ) : $dealers_query->the_post();
                        $dealer_id        = get_the_ID();
                        $contact_person   = get_post_meta( $dealer_id, '_tp_dealer_contact_person', true );
                        $phone            = get_post_meta( $dealer_id, '_tp_dealer_phone', true );
                        $email            = get_post_meta( $dealer_id, '_tp_dealer_email', true );
                        $city             = get_post_meta( $dealer_id, '_tp_dealer_city', true );
                        $gst              = get_post_meta( $dealer_id, '_tp_dealer_gst', true );
                        $commission       = get_post_meta( $dealer_id, '_tp_dealer_commission', true );
                        $credit_limit     = get_post_meta( $dealer_id, '_tp_dealer_credit_limit', true );
                        $status           = get_post_meta( $dealer_id, '_tp_dealer_status', true ) ?: 'active';
                    ?>
                    <tr>
                        <td><?php echo esc_html( $dealer_id ); ?></td>
                        <td>
                            <strong>
                                <a href="<?php echo esc_url( get_edit_post_link( $dealer_id ) ); ?>">
                                    <?php the_title(); ?>
                                </a>
                            </strong>
                        </td>
                        <td><?php echo esc_html( $contact_person ?: '—' ); ?></td>
                        <td>
                            <?php if ( $phone ) : ?>
                                <a href="tel:<?php echo esc_attr( $phone ); ?>"><?php echo esc_html( $phone ); ?></a>
                            <?php else : ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ( $email ) : ?>
                                <a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a>
                            <?php else : ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html( $city ?: '—' ); ?></td>
                        <td><code style="font-size:0.8rem;"><?php echo esc_html( $gst ?: '—' ); ?></code></td>
                        <td>
                            <?php echo $commission ? esc_html( $commission . '%' ) : '—'; ?>
                        </td>
                        <td>
                            <?php echo $credit_limit ? esc_html( '₹' . number_format( $credit_limit ) ) : '—'; ?>
                        </td>
                        <td>
                            <span class="tp-status-badge tp-status-badge--<?php echo esc_attr( $status ); ?>">
                                <?php echo esc_html( ucfirst( $status ) ); ?>
                            </span>
                        </td>
                        <td>
                            <a href="<?php echo esc_url( get_edit_post_link( $dealer_id ) ); ?>" class="button button-small">
                                <?php esc_html_e( 'Edit', 'tyrepress-suite' ); ?>
                            </a>
                            <a href="<?php echo esc_url( get_permalink( $dealer_id ) ); ?>" class="button button-small" target="_blank" rel="noopener">
                                <?php esc_html_e( 'View', 'tyrepress-suite' ); ?>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php wp_reset_postdata(); ?>
                <?php else : ?>
                    <tr>
                        <td colspan="11" style="text-align:center; padding:32px; color:#999;">
                            <?php esc_html_e( 'No dealers found.', 'tyrepress-suite' ); ?>
                            <br><br>
                            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=dealer' ) ); ?>" class="button button-primary">
                                <?php esc_html_e( 'Add Your First Dealer', 'tyrepress-suite' ); ?>
                            </a>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ( $dealers_query->max_num_pages > 1 ) : ?>
        <div class="tablenav bottom">
            <div class="tablenav-pages">
                <?php
                echo paginate_links( array(
                    'base'    => add_query_arg( 'paged', '%#%' ),
                    'format'  => '',
                    'current' => $paged,
                    'total'   => $dealers_query->max_num_pages,
                    'prev_text' => '&laquo;',
                    'next_text' => '&raquo;',
                ));
                ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Bulk Actions -->
    <div class="tp-admin-card">
        <h2><?php esc_html_e( 'Quick Actions', 'tyrepress-suite' ); ?></h2>
        <div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:12px;">
            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=dealer' ) ); ?>" class="button button-primary">
                + <?php esc_html_e( 'Add New Dealer', 'tyrepress-suite' ); ?>
            </a>
            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=dealer' ) ); ?>" class="button">
                <?php esc_html_e( 'WP Default View', 'tyrepress-suite' ); ?>
            </a>
            <button type="button" class="button" id="tp-export-dealers">
                <?php esc_html_e( 'Export Dealers (CSV)', 'tyrepress-suite' ); ?>
            </button>
        </div>
    </div>

    <!-- Dealer Commission Summary -->
    <?php
    $total_commission = $wpdb->get_var(
        "SELECT SUM(CAST(pm.meta_value AS DECIMAL(10,2)))
         FROM {$wpdb->postmeta} pm
         JOIN {$wpdb->posts} p ON pm.post_id = p.ID
         WHERE pm.meta_key = '_tp_dealer_commission'
         AND pm.meta_value != ''
         AND p.post_type = 'dealer'
         AND p.post_status = 'publish'"
    );

    $total_credit = $wpdb->get_var(
        "SELECT SUM(CAST(pm.meta_value AS DECIMAL(10,2)))
         FROM {$wpdb->postmeta} pm
         JOIN {$wpdb->posts} p ON pm.post_id = p.ID
         WHERE pm.meta_key = '_tp_dealer_credit_limit'
         AND pm.meta_value != ''
         AND p.post_type = 'dealer'
         AND p.post_status = 'publish'"
    );
    ?>
    <div class="tp-admin-card">
        <h2><?php esc_html_e( 'Financial Summary', 'tyrepress-suite' ); ?></h2>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-top:12px;">
            <div style="padding:16px; background:#f0fdf4; border-radius:8px; border:1px solid #bbf7d0;">
                <div style="font-size:0.8rem; color:#166534; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:4px;">
                    <?php esc_html_e( 'Average Commission Rate', 'tyrepress-suite' ); ?>
                </div>
                <div style="font-size:1.5rem; font-weight:700; color:#166534;">
                    <?php
                    $avg_commission = $active_count > 0 ? round( $total_commission / ( $active_count + $inactive_count + $suspended_count ), 1 ) : 0;
                    echo esc_html( $avg_commission . '%' );
                    ?>
                </div>
            </div>
            <div style="padding:16px; background:#eff6ff; border-radius:8px; border:1px solid #bfdbfe;">
                <div style="font-size:0.8rem; color:#1e40af; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:4px;">
                    <?php esc_html_e( 'Total Credit Limit', 'tyrepress-suite' ); ?>
                </div>
                <div style="font-size:1.5rem; font-weight:700; color:#1e40af;">
                    <?php echo $total_credit ? '₹' . esc_html( number_format( $total_credit ) ) : '—'; ?>
                </div>
            </div>
        </div>
    </div>
</div>
