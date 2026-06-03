(function ($) {
    'use strict';

    if (!$('#documentForm').length) return;

    const csrfToken = $('meta[name="csrf-token"]').attr('content');
    const mode = window.PURCHASING_MODE || 'po';
    let lineIndex = $('#linesBody .line-row').length;

    function reindexLines() {
        $('#linesBody .line-row').each(function (i) {
            $(this).find('[name^="items["]').each(function () {
                const $el = $(this);
                const field = $el.attr('name').replace(/items\[\d+\]/, '').replace(/^\[|\]$/g, '');
                if (field) {
                    $el.attr('name', 'items[' + i + '][' + field + ']');
                }
            });
            $(this).find('[data-name]').each(function () {
                const field = $(this).data('name');
                $(this).attr('name', 'items[' + i + '][' + field + ']');
            });
        });
        lineIndex = $('#linesBody .line-row').length;
    }

    function calcLineTotal($row) {
        const qty = parseFloat($row.find('.line-qty').val()) || 0;
        const price = parseFloat($row.find('.line-price').val()) || 0;
        const total = qty * price;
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
        const grand = mode === 'po' ? subtotal + tax - discount : subtotal + tax;
        $('#docGrandTotal').text(grand.toFixed(2));
    }

    $('#linesBody').on('input change', '.line-qty, .line-price', calcDocTotals);
    $('#tax_amount, #discount_amount').on('input', calcDocTotals);

    $('#linesBody').on('change', '.line-material', function () {
        const cost = $(this).find(':selected').data('cost');
        const $row = $(this).closest('.line-row');
        if (cost && !$row.find('.line-price').val()) {
            $row.find('.line-price').val(cost);
            calcDocTotals();
        }
    });

    $('#btnAddLine').on('click', function () {
        const $tpl = $($('#lineRowTemplate').html());
        $('#linesBody').append($tpl);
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
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) setTimeout(() => { window.location.href = res.redirect; }, 800);
            } else {
                showToast(res.message || 'Failed', 'error');
                $btn.prop('disabled', false);
            }
        }).fail(function (xhr) {
            const res = xhr.responseJSON || {};
            showToast(res.errors ? res.errors.join(' ') : (res.message || 'Error'), 'error');
            $btn.prop('disabled', false);
        });
    });

    $('#purchase_order_id').on('change', function () {
        const poId = $(this).val();
        if (!poId || !window.PO_ITEMS_URL_BASE) return;

        $.get(window.PO_ITEMS_URL_BASE + '/' + poId + '/items-json').done(function (res) {
            if (!res.success) return;
            $('#supplier_id').val(res.po.supplier_id);
            $('#warehouse_id').val(res.po.warehouse_id);
            $('#linesBody').empty();
            res.lines.forEach(function (line, i) {
                const $tpl = $($('#lineRowTemplate').html());
                $tpl.find('.line-poi-id').val(line.purchase_order_item_id);
                $tpl.find('.line-material').val(line.raw_material_id);
                $tpl.find('.line-qty').val(line.remaining).attr('max', line.remaining);
                $tpl.find('.line-price').val(line.unit_price);
                $('#linesBody').append($tpl);
            });
            if (!res.lines.length) {
                $('#btnAddLine').trigger('click');
                showToast('No remaining quantities on this PO', 'error');
            }
            reindexLines();
            calcDocTotals();
        });
    });

    if ($('#purchase_order_id').val()) {
        $('#purchase_order_id').trigger('change');
    }

    calcDocTotals();
})(jQuery);
