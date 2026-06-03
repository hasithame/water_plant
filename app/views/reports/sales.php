<?php $s = $data['summary']; ?>
<div class="page-header mb-2">
    <h1 class="page-title">Sales Report</h1>
    <p class="text-muted small"><?= format_date($date_from) ?> — <?= format_date($date_to) ?></p>
</div>
<?php require __DIR__ . '/_date_filter.php'; ?>
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card card-panel"><div class="card-body"><div class="text-muted small">Invoices</div><div class="h4 mb-0"><?= (int)($s['invoice_count']??0) ?></div></div></div></div>
    <div class="col-md-3"><div class="card card-panel"><div class="card-body"><div class="text-muted small">Gross Sales</div><div class="h4 mb-0"><?= format_money($s['gross_sales']??0) ?></div></div></div></div>
    <div class="col-md-3"><div class="card card-panel"><div class="card-body"><div class="text-muted small">Collected</div><div class="h4 mb-0 text-success"><?= format_money($s['collected']??0) ?></div></div></div></div>
    <div class="col-md-3"><div class="card card-panel"><div class="card-body"><div class="text-muted small">Open on Invoices</div><div class="h4 mb-0 text-warning"><?= format_money($s['outstanding']??0) ?></div></div></div></div>
</div>
<div class="card card-panel mb-4"><div class="card-header"><h5 class="mb-0">Daily Totals</h5></div><div class="card-body p-0"><table class="table mb-0"><thead><tr><th>Date</th><th class="text-end">Invoices</th><th class="text-end">Amount</th></tr></thead><tbody>
<?php if(empty($data['by_day'])): ?><tr><td colspan="3" class="text-center text-muted py-3">No data</td></tr>
<?php else: foreach($data['by_day'] as $d): ?>
<tr><td><?= format_date($d['day']) ?></td><td class="text-end"><?= (int)$d['cnt'] ?></td><td class="text-end"><?= format_money($d['total']) ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div></div>
<div class="card card-panel"><div class="card-header"><h5 class="mb-0">Invoice Detail</h5></div><div class="card-body p-0"><table class="table table-sm mb-0"><thead><tr>
<th>Invoice</th><th>Customer</th><th>Date</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Status</th>
</tr></thead><tbody>
<?php foreach($data['lines'] as $row): ?>
<tr>
    <td><code><?= e($row['invoice_number']) ?></code></td>
    <td><?= e($row['customer_name']) ?></td>
    <td><?= format_date($row['invoice_date']) ?></td>
    <td class="text-end"><?= format_money($row['total_amount']) ?></td>
    <td class="text-end"><?= format_money($row['paid_amount']) ?></td>
    <td class="text-end"><?= format_money($row['balance_amount']) ?></td>
    <td><span class="badge bg-secondary"><?= e($row['status']) ?></span></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
