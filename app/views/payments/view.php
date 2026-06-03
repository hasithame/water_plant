<div class="page-header d-flex justify-content-between mb-4">
    <div><h1 class="page-title"><?= e($payment['payment_number']) ?></h1>
    <span class="badge bg-success">Recorded</span></div>
    <a href="<?= base_url('/payments') ?>" class="btn btn-outline-secondary">Back</a>
</div>
<div class="row g-4"><div class="col-md-4"><div class="card card-panel"><div class="card-body small">
    <p><strong>Customer:</strong> <?= e($payment['customer_name']) ?></p>
    <p><strong>Date:</strong> <?= format_date($payment['payment_date']) ?></p>
    <p><strong>Amount:</strong> <?= format_money($payment['amount']) ?></p>
    <p><strong>Method:</strong> <?= ucfirst(str_replace('_',' ',$payment['payment_method'])) ?></p>
    <p><strong>Reference:</strong> <?= e($payment['reference_no'] ?? '—') ?></p>
    <p><strong>Recorded by:</strong> <?= e($payment['created_by_name'] ?? '—') ?></p>
    <?php if($payment['notes']): ?><p class="text-muted"><?= e($payment['notes']) ?></p><?php endif; ?>
</div></div></div>
<div class="col-md-8"><div class="card card-panel"><div class="card-header"><h5 class="mb-0">Invoice Allocations</h5></div>
<div class="card-body p-0"><table class="table mb-0"><thead><tr>
    <th>Invoice</th><th>Date</th><th class="text-end">Invoice Total</th><th class="text-end">Allocated</th>
</tr></thead><tbody>
<?php foreach($payment['allocations'] as $a): ?>
<tr>
    <td><a href="<?= base_url('/invoices/'.$a['invoice_id']) ?>"><code><?= e($a['invoice_number']) ?></code></a></td>
    <td><?= format_date($a['invoice_date']) ?></td>
    <td class="text-end"><?= format_money($a['total_amount']) ?></td>
    <td class="text-end"><?= format_money($a['allocated_amount']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div></div></div>
