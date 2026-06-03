<?php $d = $data; ?>
<div class="page-header mb-2">
    <h1 class="page-title">Finance Report</h1>
    <p class="text-muted small"><?= format_date($date_from) ?> — <?= format_date($date_to) ?></p>
</div>
<?php require __DIR__ . '/_date_filter.php'; ?>
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card card-panel"><div class="card-body"><div class="text-muted small">Payments In</div><div class="h5 mb-0 text-success"><?= format_money($d['payments']['total']??0) ?></div><small class="text-muted"><?= (int)($d['payments']['cnt']??0) ?> receipts</small></div></div></div>
    <div class="col-md-3"><div class="card card-panel"><div class="card-body"><div class="text-muted small">Expenses Paid</div><div class="h5 mb-0 text-danger"><?= format_money($d['expenses']['total']??0) ?></div><small class="text-muted"><?= (int)($d['expenses']['cnt']??0) ?> items</small></div></div></div>
    <div class="col-md-3"><div class="card card-panel"><div class="card-body"><div class="text-muted small">Net Cash (period)</div><div class="h5 mb-0"><?= format_money($d['net_cash']) ?></div></div></div></div>
    <div class="col-md-3"><div class="card card-panel"><div class="card-body"><div class="text-muted small">Total Receivables</div><div class="h5 mb-0 text-warning"><?= format_money($d['receivables']) ?></div><small class="text-muted">Invoice bal: <?= format_money($d['invoice_balance']) ?></small></div></div></div>
</div>
<div class="row g-4">
<div class="col-lg-6"><div class="card card-panel"><div class="card-header"><h5 class="mb-0">Customer Payments</h5></div><div class="card-body p-0"><table class="table table-sm mb-0"><thead><tr>
<th>Payment</th><th>Customer</th><th>Date</th><th class="text-end">Amount</th>
</tr></thead><tbody>
<?php if(empty($d['payment_lines'])): ?><tr><td colspan="4" class="text-muted text-center py-3">None</td></tr>
<?php else: foreach($d['payment_lines'] as $row): ?>
<tr><td><code><?= e($row['payment_number']) ?></code></td><td><?= e($row['customer_name']) ?></td><td><?= format_date($row['payment_date']) ?></td><td class="text-end"><?= format_money($row['amount']) ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div></div></div>
<div class="col-lg-6"><div class="card card-panel"><div class="card-header"><h5 class="mb-0">Paid Expenses</h5></div><div class="card-body p-0"><table class="table table-sm mb-0"><thead><tr>
<th>Expense</th><th>Category</th><th>Date</th><th class="text-end">Amount</th>
</tr></thead><tbody>
<?php if(empty($d['expense_lines'])): ?><tr><td colspan="4" class="text-muted text-center py-3">None</td></tr>
<?php else: foreach($d['expense_lines'] as $row): ?>
<tr><td><code><?= e($row['expense_number']) ?></code></td><td><?= e($row['category_name']) ?></td><td><?= format_date($row['expense_date']) ?></td><td class="text-end"><?= format_money($row['amount']) ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div></div></div>
</div>
