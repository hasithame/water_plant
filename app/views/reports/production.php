<?php $s = $data['summary']; ?>
<div class="page-header mb-2">
    <h1 class="page-title">Production Report</h1>
    <p class="text-muted small"><?= format_date($date_from) ?> — <?= format_date($date_to) ?></p>
</div>
<?php require __DIR__ . '/_date_filter.php'; ?>
<div class="row g-3 mb-4">
    <div class="col-md-6"><div class="card card-panel"><div class="card-body"><div class="text-muted small">Completed Batches</div><div class="h4 mb-0"><?= (int)($s['batch_count']??0) ?></div></div></div></div>
    <div class="col-md-6"><div class="card card-panel"><div class="card-body"><div class="text-muted small">Total Output (units)</div><div class="h4 mb-0"><?= number_format((float)($s['total_output']??0),0) ?></div></div></div></div>
</div>
<div class="row g-4">
<div class="col-lg-5"><div class="card card-panel"><div class="card-header"><h5 class="mb-0">By Product</h5></div><div class="card-body p-0"><table class="table mb-0"><thead><tr><th>Product</th><th class="text-end">Batches</th><th class="text-end">Qty</th></tr></thead><tbody>
<?php foreach($data['by_product'] as $p): ?>
<tr><td><code><?= e($p['sku']) ?></code> <?= e($p['product_name']) ?></td>
<td class="text-end"><?= (int)$p['batches'] ?></td><td class="text-end"><?= number_format((float)$p['total_qty'],0) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div></div></div>
<div class="col-lg-7"><div class="card card-panel"><div class="card-header"><h5 class="mb-0">Batch Detail</h5></div><div class="card-body p-0"><table class="table table-sm mb-0"><thead><tr>
<th>Batch</th><th>Date</th><th>Product</th><th class="text-end">Planned</th><th class="text-end">Actual</th><th>WH</th>
</tr></thead><tbody>
<?php foreach($data['lines'] as $row): ?>
<tr>
    <td><code><?= e($row['batch_number']) ?></code></td>
    <td><?= format_date($row['batch_date']) ?></td>
    <td><?= e($row['sku']) ?></td>
    <td class="text-end"><?= number_format((float)$row['planned_qty'],0) ?></td>
    <td class="text-end"><?= number_format((float)$row['actual_qty'],0) ?></td>
    <td><?= e($row['warehouse_name']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div></div>
</div>
