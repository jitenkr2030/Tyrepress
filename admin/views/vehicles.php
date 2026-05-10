<?php
/**
 * Admin Vehicles View
 *
 * @package TyrePressSuite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$table = $wpdb->prefix . 'tp_vehicle_database';

// Pagination
$page = max( 1, absint( $_GET['paged'] ?? 1 ) );
$per_page = 50;
$offset = ( $page - 1 ) * $per_page;

// Filters
$filter_make = sanitize_text_field( $_GET['filter_make'] ?? '' );
$where = '1=1';
$values = array();

if ( $filter_make ) {
    $where .= ' AND make = %s';
    $values[] = $filter_make;
}

$total = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$where}", ...$values ) );
$total_pages = ceil( $total / $per_page );

$query_values = $values;
$query_values[] = $per_page;
$query_values[] = $offset;

$vehicles = $wpdb->get_results( $wpdb->prepare(
    "SELECT * FROM {$table} WHERE {$where} ORDER BY make, model, year DESC, variant LIMIT %d OFFSET %d",
    ...$query_values
));

$makes = $wpdb->get_col( "SELECT DISTINCT make FROM {$table} ORDER BY make ASC" );
?>

<div class="wrap tp-admin">
    <h1><?php esc_html_e( 'Vehicle Database', 'tyrepress-suite' ); ?>
        <span style="font-size:0.8rem; color:#999; font-weight:normal;"><?php printf( esc_html__( '%s total entries', 'tyrepress-suite' ), number_format( $total ) ); ?></span>
    </h1>

    <!-- Import Section -->
    <div class="tp-admin-card">
        <h2><?php esc_html_e( 'Import Vehicles (CSV)', 'tyrepress-suite' ); ?></h2>
        <p style="color:#666; font-size:0.85rem; margin-bottom:16px;">
            <?php esc_html_e( 'CSV columns: Make, Model, Year, Variant, Tyre Sizes (comma-separated), Engine Type, Body Type', 'tyrepress-suite' ); ?>
        </p>
        <div id="tp-csv-dropzone" class="tp-vehicle-import-zone">
            <span class="dashicons dashicons-upload"></span>
            <p><strong><?php esc_html_e( 'Drop CSV file here or click to browse', 'tyrepress-suite' ); ?></strong></p>
            <p style="font-size:0.8rem; color:#999;"><?php esc_html_e( 'Max file size: 5MB. Supports .csv format.', 'tyrepress-suite' ); ?></p>
        </div>
        <input type="file" id="tp-csv-import" accept=".csv" style="display:none;">
        <div id="tp-import-status" style="margin-top:12px;"></div>
    </div>

    <!-- Add Single Vehicle -->
    <div class="tp-admin-card">
        <h2><?php esc_html_e( 'Add Vehicle Manually', 'tyrepress-suite' ); ?></h2>
        <form id="tp-add-vehicle-form">
            <table class="form-table">
                <tr>
                    <th><label><?php esc_html_e( 'Make', 'tyrepress-suite' ); ?></label></th>
                    <td><input type="text" name="make" required class="regular-text" placeholder="e.g. Maruti Suzuki"></td>
                </tr>
                <tr>
                    <th><label><?php esc_html_e( 'Model', 'tyrepress-suite' ); ?></label></th>
                    <td><input type="text" name="model" required class="regular-text" placeholder="e.g. Swift"></td>
                </tr>
                <tr>
                    <th><label><?php esc_html_e( 'Year', 'tyrepress-suite' ); ?></label></th>
                    <td><input type="number" name="year" required class="small-text" min="1990" max="<?php echo esc_attr( date( 'Y' ) + 1 ); ?>" placeholder="2024"></td>
                </tr>
                <tr>
                    <th><label><?php esc_html_e( 'Variant', 'tyrepress-suite' ); ?></label></th>
                    <td><input type="text" name="variant" class="regular-text" placeholder="e.g. ZXi+ AMT"></td>
                </tr>
                <tr>
                    <th><label><?php esc_html_e( 'Tyre Sizes', 'tyrepress-suite' ); ?></label></th>
                    <td>
                        <input type="text" name="tyre_sizes" required class="regular-text" placeholder="e.g. 185/55R15, 195/55R16">
                        <p class="description"><?php esc_html_e( 'Comma-separated for front/rear or multiple options.', 'tyrepress-suite' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label><?php esc_html_e( 'Engine Type', 'tyrepress-suite' ); ?></label></th>
                    <td>
                        <select name="engine_type">
                            <option value=""><?php esc_html_e( 'Select', 'tyrepress-suite' ); ?></option>
                            <option value="Petrol">Petrol</option>
                            <option value="Diesel">Diesel</option>
                            <option value="CNG">CNG</option>
                            <option value="Electric">Electric</option>
                            <option value="Hybrid">Hybrid</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label><?php esc_html_e( 'Body Type', 'tyrepress-suite' ); ?></label></th>
                    <td>
                        <select name="body_type">
                            <option value=""><?php esc_html_e( 'Select', 'tyrepress-suite' ); ?></option>
                            <option value="Hatchback"><?php esc_html_e( 'Hatchback', 'tyrepress-suite' ); ?></option>
                            <option value="Sedan"><?php esc_html_e( 'Sedan', 'tyrepress-suite' ); ?></option>
                            <option value="SUV"><?php esc_html_e( 'SUV', 'tyrepress-suite' ); ?></option>
                            <option value="MPV"><?php esc_html_e( 'MPV', 'tyrepress-suite' ); ?></option>
                            <option value="MUV"><?php esc_html_e( 'MUV', 'tyrepress-suite' ); ?></option>
                            <option value="Crossover"><?php esc_html_e( 'Crossover', 'tyrepress-suite' ); ?></option>
                        </select>
                    </td>
                </tr>
            </table>
            <p class="submit">
                <button type="submit" class="button button-primary"><?php esc_html_e( 'Add Vehicle', 'tyrepress-suite' ); ?></button>
            </p>
        </form>
    </div>

    <!-- Vehicle List -->
    <div class="tp-admin-card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:12px;">
            <h2 style="margin:0; border:none; padding:0;"><?php esc_html_e( 'All Vehicles', 'tyrepress-suite' ); ?></h2>
            <div style="display:flex; gap:8px; align-items:center;">
                <input type="text" id="tp-table-search" data-target=".tp-vehicles-table" placeholder="<?php esc_attr_e( 'Search vehicles...', 'tyrepress-suite' ); ?>" class="regular-text">
                <select id="tp-filter-make" onchange="window.location.href='<?php echo esc_url( admin_url( 'admin.php?page=tyrepress-vehicles' ) ); ?>&filter_make=' + this.value">
                    <option value=""><?php esc_html_e( 'All Makes', 'tyrepress-suite' ); ?></option>
                    <?php foreach ( $makes as $make ) : ?>
                        <option value="<?php echo esc_attr( $make ); ?>" <?php selected( $filter_make, $make ); ?>><?php echo esc_html( $make ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <table class="wp-list-table widefat fixed striped tp-vehicles-table">
            <thead>
                <tr>
                    <th style="width:50px;">ID</th>
                    <th><?php esc_html_e( 'Make', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Model', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Year', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Variant', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Tyre Sizes', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Engine', 'tyrepress-suite' ); ?></th>
                    <th><?php esc_html_e( 'Body', 'tyrepress-suite' ); ?></th>
                    <th style="width:80px;"><?php esc_html_e( 'Actions', 'tyrepress-suite' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( $vehicles ) : ?>
                    <?php foreach ( $vehicles as $v ) : ?>
                    <tr>
                        <td><?php echo esc_html( $v->id ); ?></td>
                        <td><strong><?php echo esc_html( $v->make ); ?></strong></td>
                        <td><?php echo esc_html( $v->model ); ?></td>
                        <td><?php echo esc_html( $v->year ); ?></td>
                        <td><?php echo esc_html( $v->variant ); ?></td>
                        <td><code style="font-size:0.8rem;"><?php echo esc_html( $v->tyre_sizes ); ?></code></td>
                        <td><?php echo esc_html( $v->engine_type ); ?></td>
                        <td><?php echo esc_html( $v->body_type ); ?></td>
                        <td>
                            <a href="#" class="tp-delete-vehicle" data-id="<?php echo esc_attr( $v->id ); ?>" style="color:#dc3232;" title="<?php esc_attr_e( 'Delete', 'tyrepress-suite' ); ?>">
                                <?php esc_html_e( 'Delete', 'tyrepress-suite' ); ?>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="9" style="text-align:center; padding:24px; color:#999;"><?php esc_html_e( 'No vehicles found.', 'tyrepress-suite' ); ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Pagination -->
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
