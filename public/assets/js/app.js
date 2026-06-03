(function ($) {
    'use strict';

    const csrfToken = $('meta[name="csrf-token"]').attr('content');

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' }
    });

    $('#sidebarToggle').on('click', function () {
        $('#appSidebar').toggleClass('show');
    });

    const sidebarStorageKey = 'water-erp-sidebar-open';

    function saveSidebarGroups() {
        const open = [];
        $('.nav-group.open').each(function () {
            const id = $(this).data('nav-group');
            if (id) open.push(id);
        });
        try {
            sessionStorage.setItem(sidebarStorageKey, JSON.stringify(open));
        } catch (e) { /* ignore */ }
    }

    function loadSidebarGroups() {
        let stored = [];
        try {
            const raw = sessionStorage.getItem(sidebarStorageKey);
            if (raw) stored = JSON.parse(raw);
        } catch (e) { /* ignore */ }
        if (!Array.isArray(stored)) stored = [];

        $('.nav-group').each(function () {
            const $group = $(this);
            const id = $group.data('nav-group');
            const shouldOpen = $group.hasClass('open') || (id && stored.indexOf(id) !== -1);
            $group.toggleClass('open', shouldOpen);
            $group.find('.nav-group-toggle').attr('aria-expanded', shouldOpen ? 'true' : 'false');
        });
    }

    loadSidebarGroups();

    $(document).on('click', '.nav-group-toggle', function (e) {
        e.preventDefault();
        const $btn = $(this);
        const $group = $btn.closest('.nav-group');
        const isOpen = $group.toggleClass('open').hasClass('open');
        $btn.attr('aria-expanded', isOpen ? 'true' : 'false');
        saveSidebarGroups();
    });

    window.showToast = function (message, type) {
        type = type || 'success';
        const id = 'toast-' + Date.now();
        const bg = type === 'success' ? 'text-bg-success' : type === 'error' ? 'text-bg-danger' : 'text-bg-primary';
        const html = `<div id="${id}" class="toast align-items-center ${bg} border-0" role="alert">
            <div class="d-flex"><div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div></div>`;
        $('#toast-container').append(html);
        const el = document.getElementById(id);
        const toast = new bootstrap.Toast(el, { delay: 4000 });
        toast.show();
        el.addEventListener('hidden.bs.toast', () => el.remove());
    };

    function ajaxFormSubmit($form, $btn) {
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) {
                    setTimeout(() => { window.location.href = res.redirect; }, 800);
                }
            } else {
                showToast(res.message || 'Validation failed', 'error');
                $btn.prop('disabled', false);
            }
        }).fail(function (xhr) {
            const res = xhr.responseJSON || {};
            if (res.errors) {
                showToast(Array.isArray(res.errors) ? res.errors.join(' ') : res.errors, 'error');
            } else {
                showToast(res.message || 'Request failed', 'error');
            }
            $btn.prop('disabled', false);
        });
    }

    $('#userForm, #masterForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('[type="submit"]').prop('disabled', true);
        ajaxFormSubmit($form, $btn);
    });

    $('#bomAddForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('[type="submit"]').prop('disabled', true);
        ajaxFormSubmit($form, $btn);
    });

    $('#bomEditForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('[type="submit"]').prop('disabled', true);
        ajaxFormSubmit($form, $btn);
    });

    $(document).on('click', '.btn-delete-user, .btn-delete-record', function () {
        const $el = $(this);
        const msg = $el.data('confirm') || ('Are you sure you want to delete this ' + ($el.hasClass('btn-delete-user') ? 'user' : 'record') + '?');
        if (!confirm(msg)) return;

        $.post($(this).data('url'), { _csrf_token: csrfToken         }).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) setTimeout(() => { window.location.href = res.redirect; }, 600);
                else setTimeout(() => location.reload(), 600);
            } else {
                showToast(res.message, 'error');
            }
        }).fail(function (xhr) {
            showToast((xhr.responseJSON && xhr.responseJSON.message) || 'Delete failed', 'error');
        });
    });

    $(document).on('click', '.btn-delete-bom-line', function () {
        if (!confirm('Remove this material from the BOM?')) return;
        $.post($(this).data('url'), { _csrf_token: csrfToken }).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                setTimeout(() => location.reload(), 600);
            } else {
                showToast(res.message, 'error');
            }
        });
    });

    $(document).on('click', '.btn-edit-bom', function () {
        const $btn = $(this);
        const lineId = $btn.data('id');
        const productId = window.location.pathname.match(/\/products\/(\d+)\/bom/)?.[1];
        if (!productId) return;

        $('#edit_raw_material_id').val($btn.data('material'));
        $('#edit_quantity').val($btn.data('qty'));
        $('#edit_wastage').val($btn.data('wastage'));
        const bomBase = window.location.pathname.replace(/\/bom\/?$/, '');
        $('#bomEditForm').attr('action', bomBase + '/bom/' + lineId + '/update');

        new bootstrap.Modal('#editBomModal').show();
    });

    $(document).on('click', '.btn-po-approve', function () {
        if (!confirm('Approve this purchase order?')) return;
        $.post($(this).data('url'), { _csrf_token: csrfToken }).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) setTimeout(() => location.href = res.redirect, 600);
                else location.reload();
            } else showToast(res.message, 'error');
        });
    });

    $(document).on('click', '.btn-po-cancel', function () {
        if (!confirm('Cancel this purchase order?')) return;
        $.post($(this).data('url'), { _csrf_token: csrfToken }).done(function (res) {
            if (res.success) { showToast(res.message, 'success'); setTimeout(() => location.reload(), 600); }
            else showToast(res.message, 'error');
        });
    });

    $(document).on('click', '.btn-grn-post', function () {
        if (!confirm('Post this GRN? Raw material stock will be increased in the warehouse.')) return;
        const $btn = $(this).prop('disabled', true);
        $.post($(this).data('url'), { _csrf_token: csrfToken }).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) setTimeout(() => location.href = res.redirect, 800);
            } else { showToast(res.message, 'error'); $btn.prop('disabled', false); }
        }).fail(function (xhr) {
            showToast((xhr.responseJSON && xhr.responseJSON.message) || 'Post failed', 'error');
            $btn.prop('disabled', false);
        });
    });

    $('#saveCategoryBtn').on('click', function () {
        const $form = $('#addCategoryForm');
        const categoryUrl = $('#addCategoryModal').data('store-url');
        if (!categoryUrl) {
            showToast('Category URL not configured', 'error');
            return;
        }

        $.post(categoryUrl, $form.serialize()).done(function (res) {
            if (res.success) {
                $('#category_id').append($('<option>', { value: res.id, text: res.name, selected: true }));
                bootstrap.Modal.getInstance('#addCategoryModal').hide();
                $form[0].reset();
                showToast(res.message, 'success');
            } else {
                showToast(res.message, 'error');
            }
        }).fail(function (xhr) {
            showToast((xhr.responseJSON && xhr.responseJSON.message) || 'Failed', 'error');
        });
    });

})(jQuery);
