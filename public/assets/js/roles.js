(function ($) {
    'use strict';

    if (!$('#roleForm').length) return;

    const csrf = $('meta[name="csrf-token"]').attr('content');

    $('#role_name').on('blur', function () {
        const $slug = $('#role_slug');
        if ($slug.prop('readonly') || $slug.val()) return;
        const name = $(this).val().trim();
        if (!name) return;
        $slug.val(name.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, ''));
    });

    $('#btnPermSelectAll').on('click', function () {
        $('.perm-check:not(:disabled)').prop('checked', true);
    });

    $('#btnPermClearAll').on('click', function () {
        $('.perm-check:not(:disabled)').prop('checked', false);
    });

    $('.perm-module-toggle').on('click', function () {
        const mod = $(this).data('module');
        const $boxes = $('.perm-check[data-module="' + mod + '"]:not(:disabled)');
        const allOn = $boxes.length === $boxes.filter(':checked').length;
        $boxes.prop('checked', !allOn);
    });

    $('#roleForm').on('submit', function (e) {
        if ($(this).attr('onsubmit')) return;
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
})(jQuery);
