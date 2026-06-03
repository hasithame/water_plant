<div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title">User Management</h1>
        <p class="page-subtitle text-muted mb-0">Manage system users and access</p>
    </div>
    <?php if (\App\Core\Auth::can('users.create')): ?>
    <a href="<?= base_url('/users/create') ?>" class="btn btn-primary">
        <i class="bi bi-person-plus me-1"></i>Add User
    </a>
    <?php endif; ?>
</div>

<div class="card card-panel mb-4">
    <div class="card-body">
        <form id="userFilterForm" class="row g-3 align-items-end" method="GET" action="<?= base_url('/users') ?>">
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Name, email, employee code..." value="<?= e($filters['search'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Role</label>
                <select name="role_id" class="form-select">
                    <option value="">All Roles</option>
                    <?php foreach ($roles as $role): ?>
                    <option value="<?= (int) $role['id'] ?>" <?= ($filters['role_id'] ?? '') == $role['id'] ? 'selected' : '' ?>><?= e($role['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    <option value="locked" <?= ($filters['status'] ?? '') === 'locked' ? 'selected' : '' ?>>Locked</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-outline-light me-2"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= base_url('/users') ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card card-panel">
    <div class="card-body p-0">
        <div id="usersTableWrap">
            <?php require __DIR__ . '/_table.php'; ?>
        </div>
    </div>
</div>
