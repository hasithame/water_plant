(function ($) {
    'use strict';

    const $form = $('#stockMovementForm');
    if (!$form.length) return;

    const mode = $form.data('mode');
    const rawItems = window.STOCK_RAW_ITEMS || [];
    const productItems = window.STOCK_PRODUCT_ITEMS || [];

    function getWarehouseId() {
        if (mode === 'transfer') {
            return $('#from_warehouse_id').val();
        }
        return $('#warehouse_id').val();
    }

    function itemOptions(type) {
        const list = type === 'product' ? productItems : rawItems;
        let html = '<option value="">Select item</option>';
        list.forEach(function (it) {
            html += '<option value="' + it.id + '" data-cost="' + it.cost + '">' + it.code + ' — ' + it.name + '</option>';
        });
        return html;
    }

    function reindexLines() {
        $('#stockLinesBody .stock-line').each(function (i) {
            $(this).find('[name^="lines["]').each(function () {
                const $el = $(this);
                const field = $el.attr('name').replace(/lines\[\d+\]\[(\w+)\]/, '$1');
                if (field) $el.attr('name', 'lines[' + i + '][' + field + ']');
            });
            $(this).find('[data-name]').each(function () {
                $(this).attr('name', 'lines[' + i + '][' + $(this).data('name') + ']');
            });
        });
    }

    function fillItemSelect($row) {
        const type = $row.find('.line-item-type').val();
        const $sel = $row.find('.line-item-id');
        const prev = $sel.val();
        $sel.html(itemOptions(type));
        if (prev) $sel.val(prev);
    }

    function refreshAvailable($row) {
        const wh = getWarehouseId();
        const type = $row.find('.line-item-type').val();
        const itemId = $row.find('.line-item-id').val();
        const $avail = $row.find('.line-available');
        if (!wh || !itemId || !window.INVENTORY_ITEM_URL) {
            $avail.text('—');
            return;
        }
        $.get(window.INVENTORY_ITEM_URL, {
            warehouse_id: wh,
            item_type: type,
            item_id: itemId
        }).done(function (res) {
            if (res.success) {
                $avail.text(res.available_qty.toFixed(4));
                if (mode === 'adjustment' && $('#direction').val() === 'in' && !$row.find('.line-cost').val()) {
                    $row.find('.line-cost').val(res.avg_cost > 0 ? res.avg_cost : $row.find('.line-item-id option:selected').data('cost') || 0);
                }
            }
        });
    }

    function initRow($row) {
        fillItemSelect($row);
        refreshAvailable($row);
    }

    $('#stockLinesBody .stock-line').each(function () {
        initRow($(this));
    });

    $('#btnAddStockLine').on('click', function () {
        const $row = $($('#stockLineTpl').html());
        $('#stockLinesBody').append($row);
        reindexLines();
        initRow($row);
    });

    $(document).on('click', '.btn-rm-stock-line', function () {
        if ($('#stockLinesBody .stock-line').length <= 1) return;
        $(this).closest('.stock-line').remove();
        reindexLines();
    });

    $(document).on('change', '.line-item-type', function () {
        const $row = $(this).closest('.stock-line');
        fillItemSelect($row);
        refreshAvailable($row);
    });

    $(document).on('change', '.line-item-id', function () {
        const $row = $(this).closest('.stock-line');
        const cost = $(this).find(':selected').data('cost');
        if (mode === 'adjustment' && cost && !parseFloat($row.find('.line-cost').val())) {
            $row.find('.line-cost').val(cost);
        }
        refreshAvailable($row);
    });

    $('#warehouse_id, #from_warehouse_id, #direction').on('change', function () {
        $('#stockLinesBody .stock-line').each(function () {
            refreshAvailable($(this));
        });
    });

    $form.on('submit', function (e) {
        e.preventDefault();
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) setTimeout(function () { location.href = res.redirect; }, 700);
            } else {
                showToast(res.message || 'Error', 'error');
            }
        }).fail(function (xhr) {
            const r = xhr.responseJSON || {};
            showToast(r.errors ? r.errors.join(' ') : (r.message || 'Failed'), 'error');
        });
    });
})(jQuery);
