(function ($) {
    'use strict';

    const csrf = $('meta[name="csrf-token"]').attr('content');

    function reindexPlanLines() {
        $('#planLinesBody .plan-line').each(function (i) {
            $(this).find('[name^="items["]').each(function () {
                const n = $(this).attr('name').replace(/items\[\d+\]/, 'items[' + i + ']');
                $(this).attr('name', n);
            });
            $(this).find('[data-name]').each(function () {
                $(this).attr('name', 'items[' + i + '][' + $(this).data('name') + ']');
            });
        });
    }

    $('#btnAddPlanLine').on('click', function () {
        $('#planLinesBody').append($('#planLineTpl').html());
        reindexPlanLines();
    });
    $(document).on('click', '.btn-rm-plan-line', function () {
        if ($('#planLinesBody .plan-line').length <= 1) return;
        $(this).closest('.plan-line').remove();
        reindexPlanLines();
    });

    $('#planForm, #prodOrderForm, #batchForm').on('submit', function (e) {
        e.preventDefault();
        const $f = $(this);
        $.ajax({ url: $f.attr('action'), method: 'POST', data: $f.serialize(), dataType: 'json' })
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

    $('#batchUpdateForm').on('submit', function (e) {
        e.preventDefault();
        $.post($(this).attr('action'), $(this).serialize())
            .done(function (res) {
                if (res.success) { showToast(res.message, 'success'); if (res.redirect) location.href = res.redirect; }
            });
    });

    $('#production_order_id').on('change', function () {
        const id = $(this).val();
        if (!id || !window.PROD_ORDER_URL) return;
        $.get(window.PROD_ORDER_URL + '/' + id + '/json').done(function (res) {
            if (res.success) {
                $('#planned_qty').val(res.remaining_qty);
            }
        });
    });
    if ($('#production_order_id').val()) $('#production_order_id').trigger('change');

    $(document).on('click', '.btn-plan-approve', function () {
        if (!confirm('Approve this production plan?')) return;
        $.post($(this).data('url'), { _csrf_token: csrf }).done(function (res) {
            if (res.success) { showToast(res.message, 'success'); location.href = res.redirect || location.href; }
        });
    });

    $(document).on('click', '.btn-po-schedule', function () {
        $.post($(this).data('url'), { _csrf_token: csrf }).done(function (res) {
            if (res.success) { showToast(res.message, 'success'); location.reload(); }
        });
    });

    $(document).on('click', '.btn-batch-start', function () {
        $.post($(this).data('url'), { _csrf_token: csrf }).done(function (res) {
            if (res.success) { showToast(res.message, 'success'); location.reload(); }
        });
    });

    $(document).on('click', '.btn-batch-complete', function () {
        if (!confirm('Complete batch? Raw materials will be deducted and finished goods added to stock.')) return;
        const $form = $('#batchUpdateForm');
        const data = $form.length ? $form.serialize() + '&_csrf_token=' + encodeURIComponent(csrf) : { _csrf_token: csrf };
        $.post($(this).data('url'), data).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) setTimeout(() => { location.href = res.redirect; }, 800);
            } else showToast(res.message, 'error');
        }).fail(function (xhr) {
            showToast((xhr.responseJSON && xhr.responseJSON.message) || 'Failed', 'error');
        });
    });
})(jQuery);
