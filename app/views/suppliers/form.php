<?php $isEdit = !empty($item); $list = '/suppliers'; ?>
<div class="page-header mb-4">
    <h1 class="page-title"><?= e($title) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= base_url($list) ?>">Suppliers</a></li>
        <li class="breadcrumb-item active"><?= $isEdit ? 'Edit' : 'Create' ?></li>
    </ol></nav>
</div>
<div class="col-lg-9">
    <div class="card card-panel"><div class="card-body">
        <form id="masterForm" method="POST" action="<?= e($action) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Code <span class="text-danger">*</span></label>
                    <input type="text" name="code" class="form-control text-uppercase" required maxlength="20" value="<?= e($item['code'] ?? old('code')) ?>"></div>
                <div class="col-md-8"><label class="form-label">Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required value="<?= e($item['name'] ?? old('name')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Contact Person</label>
                    <input type="text" name="contact_person" class="form-control" value="<?= e($item['contact_person'] ?? old('contact_person')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= e($item['email'] ?? old('email')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($item['phone'] ?? old('phone')) ?>"></div>
                <div class="col-md-6"><label class="form-label">City</label>
                    <input type="text" name="city" class="form-control" value="<?= e($item['city'] ?? old('city')) ?>"></div>
                <div class="col-12"><label class="form-label">Address</label>
                    <textarea name="address" class="form-control" rows="2"><?= e($item['address'] ?? old('address')) ?></textarea></div>
                <div class="col-md-4"><label class="form-label">Tax ID</label>
                    <input type="text" name="tax_id" class="form-control" value="<?= e($item['tax_id'] ?? old('tax_id')) ?>"></div>
                <div class="col-md-4"><label class="form-label">Payment Terms</label>
                    <input type="text" name="payment_terms" class="form-control" placeholder="e.g. Net 30" value="<?= e($item['payment_terms'] ?? old('payment_terms')) ?>"></div>
                <div class="col-md-4"><label class="form-label">Credit Limit</label>
                    <input type="number" name="credit_limit" class="form-control" min="0" step="0.01" value="<?= e((string)($item['credit_limit'] ?? old('credit_limit', '0'))) ?>"></div>
                <div class="col-12"><div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" <?= (($item['is_active'] ?? 1) ? 'checked' : '') ?>>
                    <label class="form-check-label" for="is_active">Active</label></div></div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save</button>
                <a href="<?= base_url($list) ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div></div>
</div>
<?php clear_old_input(); ?>
