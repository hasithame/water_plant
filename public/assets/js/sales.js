(function ($) {
    'use strict';

    const csrf = $('meta[name="csrf-token"]').attr('content');
    const mode = window.SALES_MODE || '';

    if ($('#documentForm').length) {
        let lineIndex = $('#linesBody .line-row').length;

        function reindexLines() {
            $('#linesBody .line-row').each(function (i) {
                $(this).find('[name^="items["]').each(function () {
                    const $el = $(this);
                    const m = $el.attr('name').match(/items\[\d+\]\[(\w+)\]/);
                    if (m) $el.attr('name', 'items[' + i + '][' + m[1] + ']');
                });
                $(this).find('[data-name]').each(function () {
                    $(this).attr('name', 'items[' + i + '][' + $(this).data('name') + ']');
                });
            });
            lineIndex = $('#linesBody .line-row').length;
        }

        function calcLineTotal($row) {
            const qty = parseFloat($row.find('.line-qty').val()) || 0;
            const price = parseFloat($row.find('.line-price').val()) || 0;
            let total = 0;
            if (mode === 'so') {
                const disc = parseFloat($row.find('.line-disc-pct').val()) || 0;
                total = qty * price * (1 - Math.min(100, Math.max(0, disc)) / 100);
            } else if (mode === 'invoice') {
                const disc = parseFloat($row.find('.line-disc-amt').val()) || 0;
                total = Math.max(0, qty * price - disc);
            } else if (mode === 'return') {
                total = qty * price;
            }
            $row.find('.line-total').text(total.toFixed(2));
            return total;
        }

        function calcDocTotals() {
            let subtotal = 0;
            $('#linesBody .line-row').each(function () {
                subtotal += calcLineTotal($(this));
            });
            $('#docSubtotal').text(subtotal.toFixed(2));
            const tax = parseFloat($('#tax_amount').val()) || 0;
            const discount = parseFloat($('#discount_amount').val()) || 0;
            const grand = mode === 'return' ? subtotal : subtotal + tax - discount;
            $('#docGrandTotal').text(grand.toFixed(2));
        }

        $('#linesBody').on('input change', '.line-qty, .line-price, .line-disc-pct, .line-disc-amt', calcDocTotals);
        $('#tax_amount, #discount_amount').on('input', calcDocTotals);

        $('#linesBody').on('change', '.line-product', function () {
            const sell = $(this).find(':selected').data('sell');
            const $row = $(this).closest('.line-row');
            if (sell && !$row.find('.line-price').val()) {
                $row.find('.line-price').val(sell);
            }
            calcDocTotals();
        });

        $('#btnAddLine').on('click', function () {
            $('#linesBody').append($($('#lineRowTemplate').html()));
            reindexLines();
            calcDocTotals();
        });

        $('#linesBody').on('click', '.btn-remove-line', function () {
            if ($('#linesBody .line-row').length <= 1) {
                showToast('At least one line is required', 'error');
                return;
            }
            $(this).closest('.line-row').remove();
            reindexLines();
            calcDocTotals();
        });

        $('#documentForm').on('submit', function (e) {
            e.preventDefault();
            const $form = $(this);
            const $btn = $form.find('[type="submit"]').prop('disabled', true);
            $.ajax({ url: $form.attr('action'), method: 'POST', data: $form.serialize(), dataType: 'json' })
                .done(function (res) {
                    if (res.success) {
                        showToast(res.message, 'success');
                        if (res.redirect) setTimeout(() => { location.href = res.redirect; }, 800);
                    } else {
                        showToast(res.message || 'Failed', 'error');
                        $btn.prop('disabled', false);
                    }
                })
                .fail(function (xhr) {
                    const res = xhr.responseJSON || {};
                    showToast(res.errors ? res.errors.join(' ') : (res.message || 'Error'), 'error');
                    $btn.prop('disabled', false);
                });
        });

        $('#sales_order_id').on('change', function () {
            const soId = $(this).val();
            if (!soId || !window.SO_ITEMS_URL_BASE) return;
            $.get(window.SO_ITEMS_URL_BASE + '/' + soId + '/items-json').done(function (res) {
                if (!res.success) return;
                $('#customer_id').val(res.order.customer_id);
                $('#warehouse_id').val(res.order.warehouse_id);
                $('#linesBody').empty();
                res.lines.forEach(function (line) {
                    const $tpl = $($('#lineRowTemplate').html());
                    $tpl.find('.line-soi-id').val(line.sales_order_item_id);
                    $tpl.find('.line-product').val(line.product_id);
                    $tpl.find('.line-qty').val(line.remaining).attr('max', line.remaining);
                    $tpl.find('.line-price').val(line.unit_price);
                    if ($tpl.find('.line-disc-pct').length) {
                        $tpl.find('.line-disc-pct').val(line.discount_percent);
                    }
                    $('#linesBody').append($tpl);
                });
                if (!res.lines.length) showToast('No remaining quantities on this order', 'error');
                reindexLines();
                calcDocTotals();
            });
        });

        if ($('#sales_order_id').val()) $('#sales_order_id').trigger('change');
        if (window.PREFILL_SO_ID) {
            $('#sales_order_id').val(window.PREFILL_SO_ID).trigger('change');
        }

        $('#invoice_id').on('change', function () {
            const invId = $(this).val();
            if (!invId || !window.INVOICE_ITEMS_URL_BASE) return;
            $.get(window.INVOICE_ITEMS_URL_BASE + '/' + invId + '/json').done(function (res) {
                if (!res.success) return;
                $('#linesBody').empty();
                res.lines.forEach(function (line) {
                    const $tpl = $($('#lineRowTemplate').html());
                    const label = (line.sku || '') + ' — ' + (line.product_name || '');
                    $tpl.find('.line-product').html(
                        '<option value="' + line.product_id + '">' + label + '</option>'
                    ).val(line.product_id);
                    $tpl.find('.line-qty').attr('max', line.max_qty);
                    $tpl.find('.line-price').val(line.unit_price);
                    $('#linesBody').append($tpl);
                });
                if (!res.lines.length) showToast('No returnable quantities on this invoice', 'error');
                reindexLines();
                calcDocTotals();
            });
        });

        if ($('#invoice_id').val()) $('#invoice_id').trigger('change');
        if (window.PREFILL_INVOICE_ID) {
            $('#invoice_id').val(window.PREFILL_INVOICE_ID).trigger('change');
        }

        calcDocTotals();
    }

    $(document).on('click', '.btn-so-confirm', function () {
        $.post($(this).data('url'), { _csrf_token: csrf }).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) location.href = res.redirect;
                else location.reload();
            } else showToast(res.message, 'error');
        });
    });

    $(document).on('click', '.btn-invoice-post', function () {
        if (!confirm('Post invoice? Stock will be deducted and customer balance updated.')) return;
        $.post($(this).data('url'), { _csrf_token: csrf }).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) location.href = res.redirect;
                else location.reload();
            } else showToast(res.message, 'error');
        });
    });

    $(document).on('click', '.btn-return-post', function () {
        if (!confirm('Post return? Stock will be restored.')) return;
        $.post($(this).data('url'), { _csrf_token: csrf }).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) location.href = res.redirect;
                else location.reload();
            } else showToast(res.message, 'error');
        });
    });
})(jQuery);
