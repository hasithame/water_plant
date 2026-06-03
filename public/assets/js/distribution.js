(function ($) {
    'use strict';

    const csrf = $('meta[name="csrf-token"]').attr('content');

    if ($('#deliveryForm').length) {
        function reindexLines() {
            $('#deliveryLinesBody .delivery-line').each(function (i) {
                $(this).find('[name^="items["]').each(function () {
                    const $el = $(this);
                    const m = $el.attr('name').match(/items\[\d+\]\[(\w+)\]/);
                    if (m) $el.attr('name', 'items[' + i + '][' + m[1] + ']');
                });
                $(this).find('[data-name]').each(function () {
                    $(this).attr('name', 'items[' + i + '][' + $(this).data('name') + ']');
                });
            });
        }

        $('#invoice_id').on('change', function () {
            const id = $(this).val();
            if (!id || !window.DELIVERY_INVOICE_URL) return;
            $.get(window.DELIVERY_INVOICE_URL + '/' + id + '/json').done(function (res) {
                if (!res.success) {
                    showToast(res.message || 'Failed to load invoice', 'error');
                    return;
                }
                if (res.invoice.route_id) $('#route_id').val(res.invoice.route_id);
                $('#deliveryLinesBody').empty();
                res.lines.forEach(function (line) {
                    const $row = $($('#deliveryLineTpl').html());
                    $row.find('.line-product-id').val(line.product_id);
                    $row.find('.line-product-label').text(line.sku + ' — ' + line.product_name);
                    $row.find('.line-qty').val(line.quantity);
                    $('#deliveryLinesBody').append($row);
                });
                reindexLines();
            });
        });

        if ($('#invoice_id').val()) $('#invoice_id').trigger('change');
        if (window.PREFILL_INVOICE_ID) {
            $('#invoice_id').val(window.PREFILL_INVOICE_ID).trigger('change');
        }

        $('#deliveryForm').on('submit', function (e) {
            e.preventDefault();
            $.ajax({ url: $(this).attr('action'), method: 'POST', data: $(this).serialize(), dataType: 'json' })
                .done(function (res) {
                    if (res.success) {
                        showToast(res.message, 'success');
                        if (res.redirect) setTimeout(() => { location.href = res.redirect; }, 700);
                    } else showToast(res.message || 'Error', 'error');
                })
                .fail(function (xhr) {
                    const r = xhr.responseJSON || {};
                    showToast(r.errors ? r.errors.join(' ') : (r.message || 'Failed'), 'error');
                });
        });
    }

    $('#assignForm').on('submit', function (e) {
        e.preventDefault();
        $.post($(this).attr('action'), $(this).serialize()).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) location.href = res.redirect;
                else location.reload();
            } else showToast(res.message, 'error');
        });
    });

    $(document).on('click', '.btn-delivery-dispatch', function () {
        $.post($(this).data('url'), { _csrf_token: csrf }).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) location.href = res.redirect;
                else location.reload();
            } else showToast(res.message, 'error');
        });
    });

    $('#deliverForm').on('submit', function (e) {
        e.preventDefault();
        $.post($(this).attr('action'), $(this).serialize()).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) location.href = res.redirect;
                else location.reload();
            } else showToast(res.message, 'error');
        });
    });
})(jQuery);
