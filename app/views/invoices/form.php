<?php $inv = $invoice ?? null; ?>
<div class="page-header mb-4"><h1 class="page-title"><?= e($title) ?></h1></div>
<form id="documentForm" method="POST" action="<?= e($action) ?>"><?= csrf_field() ?>
<div class="row g-4">
<div class="col-lg-4"><div class="card card-panel"><div class="card-body">
    <div class="mb-3"><label class="form-label">Sales Order (optional)</label>
    <select name="sales_order_id" id="sales_order_id" class="form-select"><option value="">Standalone</option>
    <?php foreach($sales_orders as $so): ?>
    <option value="<?= (int)$so['id'] ?>" <?= (int)($inv['sales_order_id']??$prefill_so_id??0)===(int)$so['id']?'selected':'' ?>><?= e($so['order_number']) ?> — <?= e($so['customer_name']) ?></option>
    <?php endforeach; ?></select></div>
    <div class="mb-3"><label class="form-label">Customer *</label><select name="customer_id" id="customer_id" class="form-select" required>
    <option value="">Select</option><?php foreach($customers as $c): ?>
    <option value="<?= (int)$c['id'] ?>" <?= (int)($inv['customer_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['code']) ?> — <?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="mb-3"><label class="form-label">Warehouse *</label><select name="warehouse_id" id="warehouse_id" class="form-select" required>
    <option value="">Select</option><?php foreach($warehouses as $w): ?>
    <option value="<?= (int)$w['id'] ?>" <?= (int)($inv['warehouse_id']??0)===(int)$w['id']?'selected':'' ?>><?= e($w['name']) ?></option><?php endforeach; ?></select></div>
    <div class="mb-3"><label class="form-label">Invoice Date *</label><input type="date" name="invoice_date" class="form-control" required value="<?= e($inv['invoice_date']??date('Y-m-d')) ?>"></div>
    <div class="mb-3"><label class="form-label">Due Date *</label><input type="date" name="due_date" class="form-control" required value="<?= e($inv['due_date']??date('Y-m-d', strtotime('+30 days'))) ?>"></div>
    <div class="mb-3"><label class="form-label">Tax</label><input type="number" name="tax_amount" id="tax_amount" class="form-control" min="0" step="0.01" value="<?= e((string)($inv['tax_amount']??'0')) ?>"></div>
    <div class="mb-3"><label class="form-label">Discount</label><input type="number" name="discount_amount" id="discount_amount" class="form-control" min="0" step="0.01" value="<?= e((string)($inv['discount_amount']??'0')) ?>"></div>
    <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($inv['notes']??'') ?></textarea></div>
</div></div></div>
<div class="col-lg-8"><div class="card card-panel"><div class="card-header d-flex justify-content-between">
    <h5 class="mb-0">Line Items</h5><button type="button" class="btn btn-sm btn-outline-light" id="btnAddLine"><i class="bi bi-plus"></i></button>
</div><div class="card-body p-0"><table class="table mb-0"><thead><tr>
    <th>Product</th><th>Qty</th><th>Price</th><th>Disc</th><th class="text-end">Total</th><th></th>
</tr></thead><tbody id="linesBody">
<?php $lines=$inv['items']??[['product_id'=>'','quantity'=>'','unit_price'=>'','discount_amount'=>'0']];
foreach($lines as $i=>$ln): ?>
<tr class="line-row">
    <td><input type="hidden" name="items[<?= $i ?>][sales_order_item_id]" class="line-soi-id" value="<?= e((string)($ln['sales_order_item_id']??'')) ?>">
    <select name="items[<?= $i ?>][product_id]" class="form-select form-select-sm line-product" required><option value="">Select</option>
    <?php foreach($products as $p): ?><option value="<?= (int)$p['id'] ?>" data-sell="<?= e((string)($p['selling_price']??0)) ?>" <?= (int)($ln['product_id']??0)===(int)$p['id']?'selected':'' ?>><?= e($p['sku']) ?> — <?= e($p['name']) ?></option><?php endforeach; ?>
    </select></td>
    <td><input type="number" name="items[<?= $i ?>][quantity]" class="form-control form-control-sm line-qty" min="0.0001" step="0.0001" required value="<?= e((string)($ln['quantity']??'')) ?>"></td>
    <td><input type="number" name="items[<?= $i ?>][unit_price]" class="form-control form-control-sm line-price" min="0" step="0.01" required value="<?= e((string)($ln['unit_price']??'')) ?>"></td>
    <td><input type="number" name="items[<?= $i ?>][discount_amount]" class="form-control form-control-sm line-disc-amt" min="0" step="0.01" value="<?= e((string)($ln['discount_amount']??'0')) ?>"></td>
    <td class="text-end line-total align-middle">0.00</td>
    <td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-line"><i class="bi bi-x"></i></button></td>
</tr>
<?php endforeach; ?>
</tbody><tfoot><tr><td colspan="4" class="text-end">Subtotal</td><td class="text-end" id="docSubtotal">0.00</td><td></td></tr>
<tr><td colspan="4" class="text-end"><strong>Grand Total</strong></td><td class="text-end"><strong id="docGrandTotal">0.00</strong></td><td></td></tr></tfoot></table></div></div>
<button type="submit" class="btn btn-primary mt-3">Save Draft</button>
<a href="<?= base_url('/invoices') ?>" class="btn btn-outline-secondary mt-3">Cancel</a>
</div></div></form>
<template id="lineRowTemplate"><tr class="line-row">
    <td><input type="hidden" class="line-soi-id" data-name="sales_order_item_id" value="">
    <select class="form-select form-select-sm line-product" data-name="product_id" required><option value="">Select</option>
    <?php foreach($products as $p): ?><option value="<?= (int)$p['id'] ?>" data-sell="<?= e((string)($p['selling_price']??0)) ?>"><?= e($p['sku']) ?> — <?= e($p['name']) ?></option><?php endforeach; ?>
    </select></td>
    <td><input type="number" class="form-control form-control-sm line-qty" data-name="quantity" min="0.0001" step="0.0001" required></td>
    <td><input type="number" class="form-control form-control-sm line-price" data-name="unit_price" min="0" step="0.01" required></td>
    <td><input type="number" class="form-control form-control-sm line-disc-amt" data-name="discount_amount" min="0" step="0.01" value="0"></td>
    <td class="text-end line-total align-middle">0.00</td><td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-line"><i class="bi bi-x"></i></button></td></tr></template>
<script>
window.SALES_MODE='invoice';
window.SO_ITEMS_URL_BASE='<?= base_url('/sales-orders') ?>';
window.PREFILL_SO_ID=<?= (int)($prefill_so_id??0) ?>;
</script>
