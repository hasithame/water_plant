<?php $e = $expense ?? null; ?>
<div class="page-header mb-4"><h1 class="page-title"><?= e($title) ?></h1></div>
<form id="expenseForm" method="POST" action="<?= e($action) ?>"><?= csrf_field() ?>
<div class="row g-4"><div class="col-lg-6"><div class="card card-panel"><div class="card-body">
    <div class="mb-3"><label class="form-label">Category *</label><select name="category_id" class="form-select" required>
    <option value="">Select</option><?php foreach($categories as $cat): ?>
    <option value="<?= (int)$cat['id'] ?>" <?= (int)($e['category_id']??0)===(int)$cat['id']?'selected':'' ?>><?= e($cat['code']) ?> — <?= e($cat['name']) ?></option>
    <?php endforeach; ?></select></div>
    <div class="mb-3"><label class="form-label">Date *</label><input type="date" name="expense_date" class="form-control" required value="<?= e($e['expense_date']??date('Y-m-d')) ?>"></div>
    <div class="mb-3"><label class="form-label">Amount *</label><input type="number" name="amount" class="form-control" min="0.01" step="0.01" required value="<?= e((string)($e['amount']??'')) ?>"></div>
    <div class="mb-3"><label class="form-label">Payment Method *</label><select name="payment_method" class="form-select">
    <?php foreach(['cash','cheque','bank_transfer','card'] as $m): ?>
    <option value="<?= $m ?>" <?= ($e['payment_method']??'cash')===$m?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$m)) ?></option>
    <?php endforeach; ?></select></div>
    <div class="mb-3"><label class="form-label">Reference</label><input type="text" name="reference_no" class="form-control" value="<?= e($e['reference_no']??'') ?>"></div>
    <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"><?= e($e['description']??'') ?></textarea></div>
    <button type="submit" class="btn btn-primary">Save Draft</button>
    <a href="<?= base_url('/expenses') ?>" class="btn btn-outline-secondary">Cancel</a>
</div></div></div></div></form>
