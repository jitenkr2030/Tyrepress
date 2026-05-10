/**
 * TyrePress Suite — Admin JavaScript
 *
 * @package TyrePressSuite
 */

(function ($) {
    'use strict';

    /* ========================================================
       VEHICLE DATABASE MANAGEMENT
       ======================================================== */

    // Add vehicle form
    $(document).on('submit', '#tp-add-vehicle-form', function (e) {
        e.preventDefault();

        var $form = $(this);
        var $btn = $form.find('button[type="submit"]');
        var originalText = $btn.text();

        $btn.prop('disabled', true).text('Adding...');

        $.post(tpAdmin.ajaxUrl, {
            action: 'tp_admin_add_vehicle',
            nonce: tpAdmin.nonce,
            make: $form.find('[name="make"]').val(),
            model: $form.find('[name="model"]').val(),
            year: $form.find('[name="year"]').val(),
            variant: $form.find('[name="variant"]').val(),
            tyre_sizes: $form.find('[name="tyre_sizes"]').val(),
            engine_type: $form.find('[name="engine_type"]').val(),
            body_type: $form.find('[name="body_type"]').val()
        }, function (response) {
            if (response.success) {
                showNotice('success', 'Vehicle added successfully.');
                $form[0].reset();
                // Reload table if exists
                if (typeof loadVehicleTable === 'function') {
                    loadVehicleTable();
                }
            } else {
                showNotice('error', response.data || 'Failed to add vehicle.');
            }
        }).fail(function () {
            showNotice('error', 'Network error.');
        }).always(function () {
            $btn.prop('disabled', false).text(originalText);
        });
    });

    // Delete vehicle
    $(document).on('click', '.tp-delete-vehicle', function (e) {
        e.preventDefault();

        if (!confirm('Are you sure you want to delete this vehicle entry?')) return;

        var $btn = $(this);
        var id = $btn.data('id');

        $.post(tpAdmin.ajaxUrl, {
            action: 'tp_admin_delete_vehicle',
            nonce: tpAdmin.nonce,
            id: id
        }, function (response) {
            if (response.success) {
                $btn.closest('tr').fadeOut(300, function () { $(this).remove(); });
                showNotice('success', 'Vehicle deleted.');
            } else {
                showNotice('error', response.data || 'Failed to delete.');
            }
        });
    });

    // CSV Import
    $(document).on('change', '#tp-csv-import', function (e) {
        var file = e.target.files[0];
        if (!file) return;

        if (!file.name.endsWith('.csv')) {
            showNotice('error', 'Please select a CSV file.');
            return;
        }

        var formData = new FormData();
        formData.append('action', 'tp_admin_import_csv');
        formData.append('nonce', tpAdmin.nonce);
        formData.append('csv_file', file);

        var $status = $('#tp-import-status');
        $status.html('<p>Importing... <span class="spinner is-active" style="float:none;margin:0;"></span></p>');

        $.ajax({
            url: tpAdmin.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.success) {
                    $status.html('<p style="color:green;">✓ ' + response.data.imported + ' vehicles imported successfully.</p>');
                    showNotice('success', response.data.imported + ' vehicles imported.');
                } else {
                    $status.html('<p style="color:red;">✗ ' + (response.data || 'Import failed.') + '</p>');
                }
            },
            error: function () {
                $status.html('<p style="color:red;">✗ Network error during import.</p>');
            }
        });
    });

    // Drag and drop CSV import zone
    var $dropZone = $('#tp-csv-dropzone');
    if ($dropZone.length) {
        $dropZone.on('dragover', function (e) {
            e.preventDefault();
            $(this).addClass('dragover');
        }).on('dragleave', function () {
            $(this).removeClass('dragover');
        }).on('drop', function (e) {
            e.preventDefault();
            $(this).removeClass('dragover');
            var files = e.originalEvent.dataTransfer.files;
            if (files.length) {
                $('#tp-csv-import')[0].files = files;
                $('#tp-csv-import').trigger('change');
            }
        }).on('click', function () {
            $('#tp-csv-import').trigger('click');
        });
    }

    /* ========================================================
       BOOKING MANAGEMENT
       ======================================================== */

    // Update booking status
    $(document).on('click', '.tp-update-booking-status', function (e) {
        e.preventDefault();

        var $btn = $(this);
        var ref = $btn.data('ref');
        var status = $btn.data('status');

        $.post(tpAdmin.ajaxUrl, {
            action: 'tp_admin_update_booking_status',
            nonce: tpAdmin.nonce,
            ref: ref,
            status: status
        }, function (response) {
            if (response.success) {
                showNotice('success', 'Booking ' + ref + ' updated to ' + status + '.');

                // Update badge
                var $row = $btn.closest('tr');
                var colors = {
                    pending: '#f59e0b',
                    confirmed: '#22c55e',
                    completed: '#3b82f6',
                    cancelled: '#ef4444'
                };
                var color = colors[status] || '#999';
                $row.find('.tp-status-badge')
                    .attr('class', 'tp-status-badge tp-status-badge--' + status)
                    .text(status.charAt(0).toUpperCase() + status.slice(1));
            } else {
                showNotice('error', response.data || 'Update failed.');
            }
        });
    });

    // View booking detail
    $(document).on('click', '.tp-view-booking', function (e) {
        e.preventDefault();
        var ref = $(this).data('ref');

        $.post(tpAdmin.ajaxUrl, {
            action: 'tp_admin_get_booking',
            nonce: tpAdmin.nonce,
            ref: ref
        }, function (response) {
            if (response.success) {
                renderBookingModal(response.data);
            }
        });
    });

    function renderBookingModal(booking) {
        var html = '<div id="tp-booking-modal" style="position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:100000;display:flex;align-items:center;justify-content:center;padding:24px;">';
        html += '<div style="background:#fff;border-radius:12px;max-width:600px;width:100%;max-height:80vh;overflow-y:auto;">';
        html += '<div style="padding:24px;border-bottom:1px solid #e0e0e0;display:flex;justify-content:space-between;align-items:center;">';
        html += '<h3 style="margin:0;">Booking: ' + booking.booking_ref + '</h3>';
        html += '<button onclick="jQuery(\'#tp-booking-modal\').remove()" style="background:none;border:none;font-size:1.5rem;cursor:pointer;color:#999;">&times;</button>';
        html += '</div>';
        html += '<div style="padding:24px;" class="tp-booking-detail">';

        var fields = [
            ['Customer', booking.customer_name],
            ['Phone', booking.customer_phone],
            ['Email', booking.customer_email || '—'],
            ['Service', booking.service_type],
            ['Vehicle', booking.vehicle_make + ' ' + booking.vehicle_model],
            ['Tyre Size', booking.tyre_size || '—'],
            ['Date', booking.booking_date],
            ['Time', booking.booking_time],
            ['Status', booking.status],
            ['Notes', booking.notes || '—'],
            ['Created', booking.created_at]
        ];

        fields.forEach(function (f) {
            html += '<div class="tp-booking-detail__field">';
            html += '<div class="tp-booking-detail__label">' + f[0] + '</div>';
            html += '<div class="tp-booking-detail__value">' + (f[1] || '—') + '</div>';
            html += '</div>';
        });

        html += '</div>';
        html += '<div style="padding:16px 24px;border-top:1px solid #e0e0e0;display:flex;gap:8px;justify-content:flex-end;">';

        if (booking.status === 'pending') {
            html += '<button class="button button-primary tp-update-booking-status" data-ref="' + booking.booking_ref + '" data-status="confirmed" onclick="jQuery(this).trigger(\'click\');jQuery(\'#tp-booking-modal\').remove();">Confirm</button>';
            html += '<button class="button tp-update-booking-status" data-ref="' + booking.booking_ref + '" data-status="cancelled" onclick="jQuery(this).trigger(\'click\');jQuery(\'#tp-booking-modal\').remove();" style="color:#dc3232;">Cancel</button>';
        } else if (booking.status === 'confirmed') {
            html += '<button class="button button-primary tp-update-booking-status" data-ref="' + booking.booking_ref + '" data-status="completed" onclick="jQuery(this).trigger(\'click\');jQuery(\'#tp-booking-modal\').remove();">Mark Complete</button>';
        }

        html += '</div></div></div>';

        $('body').append(html);
    }

    /* ========================================================
       SETTINGS
       ======================================================== */

    // Test WhatsApp connection
    $(document).on('click', '#tp-test-whatsapp', function (e) {
        e.preventDefault();

        var $btn = $(this);
        var testPhone = prompt('Enter phone number to send test message (with country code):');

        if (!testPhone) return;

        $btn.prop('disabled', true).text('Sending...');

        $.post(tpAdmin.ajaxUrl, {
            action: 'tp_admin_test_whatsapp',
            nonce: tpAdmin.nonce,
            phone: testPhone
        }, function (response) {
            if (response.success) {
                showNotice('success', 'Test message sent to ' + testPhone);
            } else {
                showNotice('error', response.data || 'Failed to send test message.');
            }
        }).always(function () {
            $btn.prop('disabled', false).text('Send Test Message');
        });
    });

    /* ========================================================
       NOTICES
       ======================================================== */
    function showNotice(type, message) {
        var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
        $('.tp-admin h1').first().after($notice);

        setTimeout(function () {
            $notice.fadeOut(300, function () { $(this).remove(); });
        }, 4000);
    }

    /* ========================================================
       SEARCH/FILTER TABLES
       ======================================================== */
    $(document).on('keyup', '#tp-table-search', function () {
        var query = $(this).val().toLowerCase();
        $(this).data('target') ? $($(this).data('target') + ' tbody tr').each(function () {
            $(this).toggle($(this).text().toLowerCase().indexOf(query) > -1);
        }) : null;
    });

    /* ========================================================
       DATE PICKERS (native)
       ======================================================== */
    $('input[type="date"]').each(function () {
        if (!this.value && this.name && this.name.indexOf('from') > -1) {
            this.value = new Date().toISOString().split('T')[0];
        }
    });

})(jQuery);
