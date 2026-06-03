(function ($) {
    'use strict';

    const csrf = $('meta[name="csrf-token"]').attr('content');

    if ($('#paymentForm').length) {
        function calcAllocTotal() {
            let total = 0;
            $('#allocationsBody .alloc-row').each(function () {
                total += parseFloat($(this).find('.alloc-amount').val()) || 0;
            });
            $('#allocTotal').text(total.toFixed(2));
            const pay = parseFloat($('#amount').val()) || 0;
            $('#allocDiff').text((pay - total).toFixed(2));
            return total;
        }

        function loadInvoices(customerId) {
            if (!customerId || !window.PAYMENT_INVOICES_URL) return;
            $.get(window.PAYMENT_INVOICES_URL + '/' + customerId + '/open-invoices').done(function (res) {
                if (!res.success) return;
                $('#customerOutstanding').text(parseFloat(res.customer.outstanding_balance).toFixed(2));
                const $body = $('#allocationsBody').empty();
                if (!res.invoices.length) {
                    $body.append('<tr><td colspan="4" class="text-muted text-center py-3">No open invoices</td></tr>');
                    return;
                }
                res.invoices.forEach(function (inv, i) {
                    $body.append(
                        '<tr class="alloc-row">' +
                        '<td><code>' + inv.invoice_number + '</code><input type="hidden" name="allocations[' + i + '][invoice_id]" value="' + inv.id + '"></td>' +
                        '<td>' + inv.invoice_date + '</td>' +
                        '<td class="text-end">' + parseFloat(inv.balance_amount).toFixed(2) + '</td>' +
                        '<td class="text-end"><input type="number" name="allocations[' + i + '][allocated_amount]" class="form-control form-control-sm text-end alloc-amount" min="0" max="' + inv.balance_amount + '" step="0.01" value="0"></td>' +
                        '</tr>'
                    );
                });
                calcAllocTotal();
            });
        }

        $('#customer_id').on('change', function () {
            loadInvoices($(this).val());
        });

        $('#amount').on('input', calcAllocTotal);
        $('#allocationsBody').on('input', '.alloc-amount', calcAllocTotal);

        $('#btnFillAlloc').on('click', function () {
            const pay = parseFloat($('#amount').val()) || 0;
            let remaining = pay;
            $('#allocationsBody .alloc-row').each(function () {
                const $inp = $(this).find('.alloc-amount');
                const max = parseFloat($inp.attr('max')) || 0;
                const alloc = Math.min(max, remaining);
                $inp.val(alloc > 0 ? alloc.toFixed(2) : '0');
                remaining -= alloc;
            });
            calcAllocTotal();
        });

        if ($('#customer_id').val()) loadInvoices($('#customer_id').val());
        if (window.PREFILL_CUSTOMER_ID) {
            $('#customer_id').val(window.PREFILL_CUSTOMER_ID).trigger('change');
        }

        $('#paymentForm').on('submit', function (e) {
            e.preventDefault();
            const pay = parseFloat($('#amount').val()) || 0;
            const alloc = calcAllocTotal();
            if (Math.abs(pay - alloc) > 0.02) {
                showToast('Allocated total must equal payment amount', 'error');
                return;
            }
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

    $('#expenseForm').on('submit', function (e) {
        e.preventDefault();
        $.ajax({ url: $(this).attr('action'), method: 'POST', data: $(this).serialize(), dataType: 'json' })
            .done(function (res) {
                if (res.success) {
                    showToast(res.message, 'success');
                    if (res.redirect) setTimeout(() => { location.href = res.redirect; }, 700);
                }
            })
            .fail(function (xhr) {
                showToast((xhr.responseJSON && xhr.responseJSON.errors) ? xhr.responseJSON.errors.join(' ') : 'Failed', 'error');
            });
    });

    $(document).on('click', '.btn-expense-approve', function () {
        $.post($(this).data('url'), { _csrf_token: csrf }).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) location.href = res.redirect;
                else location.reload();
            } else showToast(res.message, 'error');
        });
    });

    $(document).on('click', '.btn-expense-pay', function () {
        $.post($(this).data('url'), { _csrf_token: csrf }).done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.redirect) location.href = res.redirect;
                else location.reload();
            } else showToast(res.message, 'error');
        });
    });
})(jQuery);
