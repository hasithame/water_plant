<form id="batchForm" method="POST" action="<?= e($action) ?>"><?= csrf_field() ?>
<div class="card card-panel"><div class="card-body row g-3">
    <div class="col-md-6"><label class="form-label">Production Order <span class="text-danger">*</span></label>
        <select name="production_order_id" id="production_order_id" class="form-select" required>
            <option value="">Select order</option>
            <?php foreach($orders as $o): ?>
            <option value="<?= (int)$o['id'] ?>" <?= (int)($prefill_order_id??0)===(int)$o['id']?'selected':'' ?>><?= e($o['order_number']) ?> — <?= e($o['product_name']) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="col-md-3"><label class="form-label">Batch Date</label><input type="date" name="batch_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
    <div class="col-md-3"><label class="form-label">Planned Output Qty</label><input type="number" name="planned_qty" id="planned_qty" class="form-control" min="1" step="1" required></div>
    <div class="col-md-4"><label class="form-label">Expiry Date</label><input type="date" name="expiry_date" class="form-control"></div>
    <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
    <div class="col-12"><button type="submit" class="btn btn-primary">Create Batch</button>
    <a href="<?= base_url('/production-batches') ?>" class="btn btn-outline-secondary">Cancel</a></div>
</div></div></form>
<script>window.PROD_ORDER_URL='<?= base_url('/production-orders') ?>';</script>
