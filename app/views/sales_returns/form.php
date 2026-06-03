<div class="page-header mb-4"><h1 class="page-title"><?= e($title) ?></h1></div>
<form id="documentForm" method="POST" action="<?= e($action) ?>"><?= csrf_field() ?>
<div class="row g-4">
<div class="col-lg-4"><div class="card card-panel"><div class="card-body">
    <div class="mb-3"><label class="form-label">Invoice *</label>
    <select name="invoice_id" id="invoice_id" class="form-select" required <?= !empty($return)?'disabled':'' ?>>
    <option value="">Select posted invoice</option>
    <?php foreach($invoices as $inv): ?>
    <option value="<?= (int)$inv['id'] ?>" <?= (int)($return['invoice_id']??$prefill_invoice_id??0)===(int)$inv['id']?'selected':'' ?>><?= e($inv['invoice_number']) ?> — <?= e($inv['customer_name']) ?></option>
    <?php endforeach; ?>
    </select>
    <?php if(!empty($return)): ?><input type="hidden" name="invoice_id" value="<?= (int)$return['invoice_id'] ?>"><?php endif; ?>
    </div>
    <div class="mb-3"><label class="form-label">Return Date *</label><input type="date" name="return_date" class="form-control" required value="<?= e($return['return_date']??date('Y-m-d')) ?>"></div>
    <div class="mb-3"><label class="form-label">Reason</label><textarea name="reason" class="form-control" rows="3"><?= e($return['reason']??'') ?></textarea></div>
</div></div></div>
<div class="col-lg-8"><div class="card card-panel"><div class="card-header d-flex justify-content-between">
    <h5 class="mb-0">Return Items</h5><button type="button" class="btn btn-sm btn-outline-light" id="btnAddLine"><i class="bi bi-plus"></i></button>
</div><div class="card-body p-0"><table class="table mb-0"><thead><tr>
    <th>Product</th><th>Qty</th><th>Unit Price</th><th class="text-end">Total</th><th></th>
</tr></thead><tbody id="linesBody">
<?php $lines=$return['items']??[['product_id'=>'','quantity'=>'','unit_price'=>'']];
foreach($lines as $i=>$ln): ?>
<tr class="line-row"><td><select name="items[<?= $i ?>][product_id]" class="form-select form-select-sm line-product" required>
<?php if(!empty($ln['product_id'])): ?><option value="<?= (int)$ln['product_id'] ?>" selected><?= e($ln['sku']??'') ?> <?= e($ln['product_name']??'') ?></option><?php else: ?><option value="">Select invoice first</option><?php endif; ?>
</select></td>
<td><input type="number" name="items[<?= $i ?>][quantity]" class="form-control form-control-sm line-qty" min="0.0001" step="0.0001" required value="<?= e((string)($ln['quantity']??'')) ?>"></td>
<td><input type="number" name="items[<?= $i ?>][unit_price]" class="form-control form-control-sm line-price" min="0" step="0.01" required value="<?= e((string)($ln['unit_price']??'')) ?>"></td>
<td class="text-end line-total align-middle">0.00</td>
<td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-line"><i class="bi bi-x"></i></button></td></tr>
<?php endforeach; ?>
</tbody><tfoot><tr><td colspan="3" class="text-end"><strong>Total</strong></td><td class="text-end"><strong id="docGrandTotal">0.00</strong></td><td></td></tr></tfoot></table></div></div>
<button type="submit" class="btn btn-primary mt-3">Save Draft</button>
<a href="<?= base_url('/sales-returns') ?>" class="btn btn-outline-secondary mt-3">Cancel</a>
</div></div></form>
<template id="lineRowTemplate"><tr class="line-row"><td><select class="form-select form-select-sm line-product" data-name="product_id" required><option value="">Select</option></select></td>
<td><input type="number" class="form-control form-control-sm line-qty" data-name="quantity" min="0.0001" step="0.0001" required></td>
<td><input type="number" class="form-control form-control-sm line-price" data-name="unit_price" min="0" step="0.01" required></td>
<td class="text-end line-total align-middle">0.00</td><td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-line"><i class="bi bi-x"></i></button></td></tr></template>
<script>
window.SALES_MODE='return';
window.INVOICE_ITEMS_URL_BASE='<?= base_url('/invoices') ?>';
window.PREFILL_INVOICE_ID=<?= (int)($prefill_invoice_id??0) ?>;
</script>
