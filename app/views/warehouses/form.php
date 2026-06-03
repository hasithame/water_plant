<?php $isEdit = !empty($item); $list = '/warehouses'; ?>
<div class="page-header mb-4">
    <h1 class="page-title"><?= e($title) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= base_url($list) ?>">Warehouses</a></li>
        <li class="breadcrumb-item active"><?= $isEdit ? 'Edit' : 'Create' ?></li>
    </ol></nav>
</div>
<div class="col-lg-8">
    <div class="card card-panel"><div class="card-body">
        <form id="masterForm" method="POST" action="<?= e($action) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Code <span class="text-danger">*</span></label>
                    <input type="text" name="code" class="form-control text-uppercase" required value="<?= e($item['code'] ?? old('code')) ?>"></div>
                <div class="col-md-8"><label class="form-label">Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required value="<?= e($item['name'] ?? old('name')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Type <span class="text-danger">*</span></label>
                    <select name="type" class="form-select" required>
                        <?php foreach (['raw' => 'Raw Material Store', 'finished' => 'Finished Goods', 'mixed' => 'Mixed'] as $v => $l): ?>
                        <option value="<?= $v ?>" <?= ($item['type'] ?? 'mixed') === $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="col-md-6"><label class="form-label">Warehouse Manager</label>
                    <select name="manager_id" class="form-select">
                        <option value="">— None —</option>
                        <?php foreach ($managers as $m): ?>
                        <option value="<?= (int) $m['id'] ?>" <?= (int)($item['manager_id'] ?? 0) === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="col-12"><label class="form-label">Address</label>
                    <textarea name="address" class="form-control" rows="2"><?= e($item['address'] ?? old('address')) ?></textarea></div>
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
