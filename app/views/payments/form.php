<div class="page-header mb-4"><h1 class="page-title"><?= e($title) ?></h1></div>
<form id="paymentForm" method="POST" action="<?= e($action) ?>"><?= csrf_field() ?>
<div class="row g-4">
<div class="col-lg-4"><div class="card card-panel"><div class="card-body">
    <div class="mb-3"><label class="form-label">Customer *</label>
    <select name="customer_id" id="customer_id" class="form-select" required>
    <option value="">Select</option>
    <?php foreach($customers as $c): ?>
    <option value="<?= (int)$c['id'] ?>" <?= (int)($prefill_customer_id??0)===(int)$c['id']?'selected':'' ?>><?= e($c['code']) ?> — <?= e($c['name']) ?></option>
    <?php endforeach; ?>
    </select>
    <div class="form-text">Outstanding: Rs. <span id="customerOutstanding">0.00</span></div></div>
    <div class="mb-3"><label class="form-label">Payment Date *</label><input type="date" name="payment_date" class="form-control" required value="<?= date('Y-m-d') ?>"></div>
    <div class="mb-3"><label class="form-label">Amount *</label><input type="number" name="amount" id="amount" class="form-control" min="0.01" step="0.01" required></div>
    <div class="mb-3"><label class="form-label">Method *</label>
    <select name="payment_method" class="form-select">
    <?php foreach(['cash','cheque','bank_transfer','card','other'] as $m): ?>
    <option value="<?= $m ?>"><?= ucfirst(str_replace('_',' ',$m)) ?></option>
    <?php endforeach; ?>
    </select></div>
    <div class="mb-3"><label class="form-label">Reference</label><input type="text" name="reference_no" class="form-control"></div>
    <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
</div></div></div>
<div class="col-lg-8"><div class="card card-panel"><div class="card-header d-flex justify-content-between">
    <h5 class="mb-0">Allocate to Invoices</h5>
    <button type="button" class="btn btn-sm btn-outline-light" id="btnFillAlloc">Auto-fill from amount</button>
</div><div class="card-body p-0"><table class="table mb-0"><thead><tr>
    <th>Invoice</th><th>Date</th><th class="text-end">Balance</th><th class="text-end">Allocate</th>
</tr></thead><tbody id="allocationsBody">
<tr><td colspan="4" class="text-muted text-center py-4">Select a customer</td></tr>
</tbody><tfoot><tr>
    <td colspan="3" class="text-end">Allocated</td><td class="text-end fw-semibold" id="allocTotal">0.00</td>
</tr><tr><td colspan="3" class="text-end text-muted small">Difference</td><td class="text-end text-muted small" id="allocDiff">0.00</td></tr></tfoot></table></div></div>
<button type="submit" class="btn btn-primary mt-3">Record Payment</button>
<a href="<?= base_url('/payments') ?>" class="btn btn-outline-secondary mt-3">Cancel</a>
</div></div></form>
<script>
window.PAYMENT_INVOICES_URL='<?= base_url('/payments/customer') ?>';
window.PREFILL_CUSTOMER_ID=<?= (int)($prefill_customer_id??0) ?>;
</script>
