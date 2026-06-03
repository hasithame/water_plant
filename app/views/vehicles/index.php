<?php $base = '/vehicles'; ?>
<div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title">Vehicle Management</h1>
        <p class="page-subtitle text-muted mb-0">Delivery fleet and driver assignments</p>
    </div>
    <?php if (\App\Core\Auth::can('vehicles.manage')): ?>
    <a href="<?= base_url($base . '/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Vehicle</a>
    <?php endif; ?>
</div>
<div class="card card-panel mb-4">
    <div class="card-body">
        <form class="row g-3 align-items-end" method="GET" action="<?= base_url($base) ?>">
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Reg no, model, driver..." value="<?= e($filters['search'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Route</label>
                <select name="route_id" class="form-select">
                    <option value="">All Routes</option>
                    <?php foreach ($routes as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" <?= ($filters['route_id'] ?? '') == $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Fleet Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <?php foreach (['available','in_use','maintenance','inactive'] as $s): ?>
                    <option value="<?= $s ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-outline-light me-2"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= base_url($base) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>
<div class="card card-panel"><div class="card-body p-0"><?php require __DIR__ . '/_table.php'; ?></div></div>
