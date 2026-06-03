<form id="planForm" method="POST" action="<?= e($action) ?>"><?= csrf_field() ?>
<div class="row g-4">
<div class="col-lg-4"><div class="card card-panel"><div class="card-body">
    <div class="mb-3"><label class="form-label">Plan Date</label><input type="date" name="plan_date" class="form-control" value="<?= e($plan['plan_date']??date('Y-m-d')) ?>" required></div>
    <div class="mb-3"><label class="form-label">Period Start</label><input type="date" name="period_start" class="form-control" value="<?= e($plan['period_start']??'') ?>" required></div>
    <div class="mb-3"><label class="form-label">Period End</label><input type="date" name="period_end" class="form-control" value="<?= e($plan['period_end']??'') ?>" required></div>
    <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($plan['notes']??'') ?></textarea></div>
</div></div></div>
<div class="col-lg-8"><div class="card card-panel"><div class="card-header d-flex justify-content-between">
    <h5 class="mb-0">Products to Produce</h5><button type="button" class="btn btn-sm btn-outline-light" id="btnAddPlanLine"><i class="bi bi-plus"></i></button>
</div><div class="card-body p-0"><table class="table mb-0"><thead><tr><th>Product</th><th>Planned Qty</th><th></th></tr></thead>
<tbody id="planLinesBody">
<?php $lines=$plan['items']??[['product_id'=>'','planned_qty'=>'']]; foreach($lines as $i=>$ln): ?>
<tr class="plan-line"><td><select name="items[<?= $i ?>][product_id]" class="form-select" required><option value="">Select</option>
<?php foreach($products as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (int)($ln['product_id']??0)===(int)$p['id']?'selected':'' ?>><?= e($p['sku']) ?> — <?= e($p['name']) ?></option><?php endforeach; ?>
</select></td><td><input type="number" name="items[<?= $i ?>][planned_qty]" class="form-control" min="1" step="1" required value="<?= e((string)($ln['planned_qty']??'')) ?>"></td>
<td><button type="button" class="btn btn-sm btn-outline-danger btn-rm-plan-line"><i class="bi bi-x"></i></button></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
<button type="submit" class="btn btn-primary mt-3">Save Plan</button>
</div></div></form>
<template id="planLineTpl"><tr class="plan-line"><td><select class="form-select line-product" data-name="product_id" required><option value="">Select</option>
<?php foreach($products as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['sku']) ?> — <?= e($p['name']) ?></option><?php endforeach; ?>
</select></td><td><input type="number" class="form-control line-qty" data-name="planned_qty" min="1" step="1" required></td>
<td><button type="button" class="btn btn-sm btn-outline-danger btn-rm-plan-line"><i class="bi bi-x"></i></button></td></tr></template>
