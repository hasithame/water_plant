<?php $isEdit = !empty($item); $list = '/vehicles'; ?>
<div class="page-header mb-4">
    <h1 class="page-title"><?= e($title) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= base_url($list) ?>">Vehicles</a></li>
        <li class="breadcrumb-item active"><?= $isEdit ? 'Edit' : 'Create' ?></li>
    </ol></nav>
</div>
<div class="col-lg-9">
    <div class="card card-panel"><div class="card-body">
        <form id="masterForm" method="POST" action="<?= e($action) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Registration No <span class="text-danger">*</span></label>
                    <input type="text" name="registration_no" class="form-control text-uppercase" required value="<?= e($item['registration_no'] ?? old('registration_no')) ?>"></div>
                <div class="col-md-8"><label class="form-label">Make / Model</label>
                    <input type="text" name="make_model" class="form-control" value="<?= e($item['make_model'] ?? old('make_model')) ?>"></div>
                <div class="col-md-4"><label class="form-label">Capacity (Liters)</label>
                    <input type="number" name="capacity_liters" class="form-control" min="0" step="1" value="<?= e((string)($item['capacity_liters'] ?? old('capacity_liters'))) ?>"></div>
                <div class="col-md-4"><label class="form-label">Assigned Route</label>
                    <select name="route_id" class="form-select">
                        <option value="">— None —</option>
                        <?php foreach ($routes as $r): ?>
                        <option value="<?= (int) $r['id'] ?>" <?= (int)($item['route_id'] ?? 0) === (int)$r['id'] ? 'selected' : '' ?>><?= e($r['code']) ?> — <?= e($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="col-md-4"><label class="form-label">Fleet Status</label>
                    <select name="status" class="form-select">
                        <?php foreach (['available','in_use','maintenance','inactive'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($item['status'] ?? 'available') === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="col-md-6"><label class="form-label">Driver Name</label>
                    <input type="text" name="driver_name" class="form-control" value="<?= e($item['driver_name'] ?? old('driver_name')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Driver Phone</label>
                    <input type="text" name="driver_phone" class="form-control" value="<?= e($item['driver_phone'] ?? old('driver_phone')) ?>"></div>
                <div class="col-12"><div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" <?= (($item['is_active'] ?? 1) ? 'checked' : '') ?>>
                    <label class="form-check-label" for="is_active">Active in system</label></div></div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save</button>
                <a href="<?= base_url($list) ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div></div>
</div>
<?php clear_old_input(); ?>
