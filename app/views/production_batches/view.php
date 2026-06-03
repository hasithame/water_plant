<?php
$sc=['draft'=>'secondary','in_progress'=>'warning','completed'=>'success'];
$can=\App\Core\Auth::can('batches.manage');
$editable=in_array($batch['status'],['draft','in_progress'],true);
?>
<div class="page-header d-flex justify-content-between mb-4">
    <div><h1 class="page-title">Batch <?= e($batch['batch_number']) ?></h1>
    <span class="badge bg-<?= $sc[$batch['status']]??'secondary' ?>"><?= e($batch['status']) ?></span>
    <?php if($batch['status']==='completed'): ?><span class="badge bg-success ms-1">Stock Updated</span><?php endif; ?>
    </div>
    <div class="d-flex gap-2">
        <?php if($can && $batch['status']==='draft'): ?>
        <button class="btn btn-outline-info btn-batch-start" data-url="<?= base_url('/production-batches/'.$batch['id'].'/start') ?>">Start</button>
        <?php endif; ?>
        <?php if($can && $editable): ?>
        <button class="btn btn-success btn-batch-complete" data-url="<?= base_url('/production-batches/'.$batch['id'].'/complete') ?>"><i class="bi bi-check2-circle me-1"></i>Complete Batch</button>
        <?php endif; ?>
        <a href="<?= base_url('/production-batches') ?>" class="btn btn-outline-secondary">Back</a>
    </div>
</div>
<?php if($editable && $can): ?>
<form id="batchUpdateForm" method="POST" action="<?= base_url('/production-batches/'.$batch['id'].'/update') ?>">
<?= csrf_field() ?>
<?php endif; ?>
<div class="row g-4">
<div class="col-lg-4"><div class="card card-panel"><div class="card-body small">
    <p><strong>PO:</strong> <?= e($batch['order_number']) ?></p>
    <p><strong>Product:</strong> <?= e($batch['product_name']) ?></p>
    <p><strong>Issue from:</strong> <?= e($batch['raw_warehouse_name']??'—') ?></p>
    <p><strong>Receive to:</strong> <?= e($batch['warehouse_name']) ?></p>
    <?php if($batch['stock_issue_txn_id']): ?><p><strong>Issue Txn:</strong> #<?= (int)$batch['stock_issue_txn_id'] ?></p><?php endif; ?>
    <?php if($batch['stock_receipt_txn_id']): ?><p><strong>Receipt Txn:</strong> #<?= (int)$batch['stock_receipt_txn_id'] ?></p><?php endif; ?>
    <div class="mb-2"><label class="form-label">Actual Output Qty</label>
        <input type="number" name="actual_qty" class="form-control" min="1" step="1"
               value="<?= e((string)($batch['actual_qty']?:$batch['planned_qty'])) ?>" <?= $editable&&$can?'':'readonly' ?>>
    </div>
    <input type="hidden" name="planned_qty" value="<?= e((string)$batch['planned_qty']) ?>">
    <input type="hidden" name="batch_date" value="<?= e($batch['batch_date']) ?>">
</div></div></div>
<div class="col-lg-8"><div class="card card-panel"><div class="card-header"><h5 class="mb-0">Material Consumption (BOM)</h5></div>
<div class="card-body p-0"><table class="table mb-0"><thead><tr><th>Material</th><th class="text-end">Planned</th><th class="text-end">Actual Use</th><th class="text-end">Unit Cost</th></tr></thead><tbody>
<?php foreach($batch['consumption'] as $i=>$c): ?>
<tr>
    <td><code><?= e($c['material_code']) ?></code> <?= e($c['material_name']) ?>
        <input type="hidden" name="consumption[<?= $i ?>][raw_material_id]" value="<?= (int)$c['raw_material_id'] ?>">
        <input type="hidden" name="consumption[<?= $i ?>][planned_qty]" value="<?= e((string)$c['planned_qty']) ?>">
        <input type="hidden" name="consumption[<?= $i ?>][unit_cost]" value="<?= e((string)$c['unit_cost']) ?>">
    </td>
    <td class="text-end"><?= number_format((float)$c['planned_qty'],4) ?></td>
    <td class="text-end">
        <?php if($editable && $can): ?>
        <input type="number" name="consumption[<?= $i ?>][actual_qty]" class="form-control form-control-sm text-end" style="max-width:120px;margin-left:auto" value="<?= e((string)$c['actual_qty']) ?>" step="0.0001" min="0">
        <?php else: ?>
        <?= number_format((float)$c['actual_qty'],4) ?>
        <?php endif; ?>
    </td>
    <td class="text-end"><?= format_money($c['unit_cost']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php if($editable && $can): ?>
<div class="mt-2"><button type="submit" class="btn btn-outline-light btn-sm">Save Consumption</button></div>
<?php endif; ?>
</div></div>
<?php if($editable && $can): ?></form><?php endif; ?>
