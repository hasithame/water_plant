<form id="prodOrderForm" method="POST" action="<?= e($action) ?>"><?= csrf_field() ?>
<div class="card card-panel"><div class="card-body"><div class="row g-3">
    <div class="col-md-6"><label class="form-label">Production Plan</label>
        <select name="production_plan_id" class="form-select"><option value="">— None —</option>
        <?php foreach($plans as $pl): ?><option value="<?= (int)$pl['id'] ?>" <?= (int)($order['production_plan_id']??0)===(int)$pl['id']?'selected':'' ?>><?= e($pl['plan_number']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label">Product <span class="text-danger">*</span></label>
        <select name="product_id" class="form-select" required><option value="">Select</option>
        <?php foreach($products as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (int)($order['product_id']??0)===(int)$p['id']?'selected':'' ?>><?= e($p['sku']) ?> — <?= e($p['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label">Raw Material Warehouse <span class="text-danger">*</span></label>
        <select name="raw_warehouse_id" class="form-select" required><option value="">Select</option>
        <?php foreach($rawWarehouses as $w): ?><option value="<?= (int)$w['id'] ?>" <?= (int)($order['raw_warehouse_id']??0)===(int)$w['id']?'selected':'' ?>><?= e($w['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label">Finished Goods Warehouse <span class="text-danger">*</span></label>
        <select name="warehouse_id" class="form-select" required><option value="">Select</option>
        <?php foreach($fgWarehouses as $w): ?><option value="<?= (int)$w['id'] ?>" <?= (int)($order['warehouse_id']??0)===(int)$w['id']?'selected':'' ?>><?= e($w['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-4"><label class="form-label">Planned Qty <span class="text-danger">*</span></label>
        <input type="number" name="planned_qty" class="form-control" min="1" step="1" required value="<?= e((string)($order['planned_qty']??'')) ?>"></div>
    <div class="col-md-4"><label class="form-label">Priority (1-9)</label>
        <input type="number" name="priority" class="form-control" min="1" max="9" value="<?= e((string)($order['priority']??'5')) ?>"></div>
    <div class="col-md-4"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control" value="<?= e($order['start_date']??'') ?>"></div>
    <div class="col-md-4"><label class="form-label">End Date</label><input type="date" name="end_date" class="form-control" value="<?= e($order['end_date']??'') ?>"></div>
    <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($order['notes']??'') ?></textarea></div>
</div>
<div class="mt-3"><button type="submit" class="btn btn-primary">Save</button>
<a href="<?= base_url('/production-orders') ?>" class="btn btn-outline-secondary">Cancel</a></div>
</div></div></form>
