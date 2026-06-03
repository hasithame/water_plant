<?php $base = '/customers'; $canManage = \App\Core\Auth::can('customers.manage'); ?>
<div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title">Customer Management</h1>
        <p class="page-subtitle text-muted mb-0">Retailers, distributors and direct buyers</p>
    </div>
    <?php if ($canManage): ?>
    <a href="<?= base_url($base . '/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Customer</a>
    <?php endif; ?>
</div>
<div class="card card-panel mb-4">
    <div class="card-body">
        <form class="row g-3 align-items-end" method="GET" action="<?= base_url($base) ?>">
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Code, name, contact..." value="<?= e($filters['search'] ?? '') ?>">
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
                <label class="form-label">Status</label>
                <select name="is_active" class="form-select">
                    <option value="">All</option>
                    <option value="1" <?= ($filters['is_active'] ?? '') === '1' ? 'selected' : '' ?>>Active</option>
                    <option value="0" <?= ($filters['is_active'] ?? '') === '0' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-outline-light me-2"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= base_url($base) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>
<div class="card card-panel"><div class="card-body p-0"><?php require __DIR__ . '/_table.php'; ?></div></div>
