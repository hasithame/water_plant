<?php $d = $delivery ?? null; $isEdit = !empty($d); ?>
<div class="page-header mb-4"><h1 class="page-title"><?= e($title) ?></h1></div>
<form id="deliveryForm" method="POST" action="<?= e($action) ?>"><?= csrf_field() ?>
<div class="row g-4">
<div class="col-lg-4"><div class="card card-panel"><div class="card-body">
    <div class="mb-3"><label class="form-label">Invoice *</label>
    <select name="invoice_id" id="invoice_id" class="form-select" required <?= $isEdit?'disabled':'' ?>>
    <option value="">Select posted invoice</option>
    <?php foreach($invoices as $inv): ?>
    <option value="<?= (int)$inv['id'] ?>" <?= (int)($d['invoice_id']??$prefill_invoice_id??0)===(int)$inv['id']?'selected':'' ?>><?= e($inv['invoice_number']) ?> — <?= e($inv['customer_name']) ?></option>
    <?php endforeach; ?>
    <?php if($isEdit): ?><option value="<?= (int)$d['invoice_id'] ?>" selected><?= e($d['invoice_number']) ?></option><?php endif; ?>
    </select>
    <?php if($isEdit): ?><input type="hidden" name="invoice_id" value="<?= (int)$d['invoice_id'] ?>"><?php endif; ?>
    </div>
    <div class="mb-3"><label class="form-label">Scheduled Date *</label>
    <input type="date" name="scheduled_date" class="form-control" required value="<?= e($d['scheduled_date']??date('Y-m-d')) ?>"></div>
    <div class="mb-3"><label class="form-label">Route</label>
    <select name="route_id" id="route_id" class="form-select"><option value="">Assign later</option>
    <?php foreach($routes as $r): ?><option value="<?= (int)$r['id'] ?>" <?= (int)($d['route_id']??0)===(int)$r['id']?'selected':'' ?>><?= e($r['code']) ?> — <?= e($r['name']) ?></option><?php endforeach; ?></select></div>
    <div class="mb-3"><label class="form-label">Vehicle</label>
    <select name="vehicle_id" class="form-select"><option value="">Assign later</option>
    <?php foreach($vehicles as $v): ?><option value="<?= (int)$v['id'] ?>" <?= (int)($d['vehicle_id']??0)===(int)$v['id']?'selected':'' ?>><?= e($v['registration_no']) ?> — <?= e($v['driver_name']??'') ?></option><?php endforeach; ?></select></div>
    <div class="mb-3"><label class="form-label">Driver Notes</label><textarea name="driver_notes" class="form-control" rows="2"><?= e($d['driver_notes']??'') ?></textarea></div>
</div></div></div>
<div class="col-lg-8"><div class="card card-panel"><div class="card-header"><h5 class="mb-0">Products to Deliver</h5></div>
<div class="card-body p-0"><table class="table mb-0"><thead><tr><th>Product</th><th class="text-end">Qty</th></tr></thead>
<tbody id="deliveryLinesBody">
<?php if($isEdit): foreach($d['items'] as $i=>$ln): ?>
<tr class="delivery-line">
    <td><input type="hidden" name="items[<?= $i ?>][product_id]" value="<?= (int)$ln['product_id'] ?>">
    <span class="line-product-label"><code><?= e($ln['sku']) ?></code> <?= e($ln['product_name']) ?></span></td>
    <td class="text-end"><input type="number" name="items[<?= $i ?>][quantity]" class="form-control form-control-sm text-end line-qty" min="0.0001" step="0.0001" required value="<?= e((string)$ln['quantity']) ?>" style="max-width:120px;margin-left:auto"></td>
</tr>
<?php endforeach; else: ?>
<tr class="delivery-line text-muted"><td colspan="2" class="text-center py-4">Select an invoice to load items</td></tr>
<?php endif; ?>
</tbody></table></div></div>
<button type="submit" class="btn btn-primary mt-3">Save</button>
<a href="<?= base_url('/delivery-orders') ?>" class="btn btn-outline-secondary mt-3">Cancel</a>
</div></div></form>
<template id="deliveryLineTpl"><tr class="delivery-line">
    <td><input type="hidden" class="line-product-id" data-name="product_id" value=""><span class="line-product-label"></span></td>
    <td class="text-end"><input type="number" class="form-control form-control-sm text-end line-qty" data-name="quantity" min="0.0001" step="0.0001" required style="max-width:120px;margin-left:auto"></td>
</tr></template>
<script>
window.DELIVERY_INVOICE_URL='<?= base_url('/delivery-orders/invoice') ?>';
window.PREFILL_INVOICE_ID=<?= (int)($prefill_invoice_id??0) ?>;
</script>
