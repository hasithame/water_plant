<?php $isEdit = !empty($item); $list = '/routes'; ?>
<div class="page-header mb-4">
    <h1 class="page-title"><?= e($title) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= base_url($list) ?>">Routes</a></li>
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
                <div class="col-md-6"><label class="form-label">Area / Zone</label>
                    <input type="text" name="area" class="form-control" value="<?= e($item['area'] ?? old('area')) ?>"></div>
                <div class="col-12"><label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2"><?= e($item['description'] ?? old('description')) ?></textarea></div>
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
