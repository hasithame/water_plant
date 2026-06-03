<?php
$isEdit = !empty($role);
$isSystem = $isEdit && (int)($role['is_system'] ?? 0) === 1;
$readonly = !empty($readonly);
$moduleLabels = [
    'dashboard' => 'Dashboard', 'users' => 'Users', 'roles' => 'Roles', 'audit' => 'Audit',
    'products' => 'Products', 'raw_materials' => 'Raw Materials', 'suppliers' => 'Suppliers',
    'customers' => 'Customers', 'warehouses' => 'Warehouses', 'routes' => 'Routes', 'vehicles' => 'Vehicles',
    'purchase_orders' => 'Purchasing', 'grn' => 'GRN', 'production_plans' => 'Production Plans',
    'production_orders' => 'Production Orders', 'batches' => 'Batches', 'inventory' => 'Inventory',
    'stock_transactions' => 'Stock Transactions', 'sales_orders' => 'Sales Orders', 'invoices' => 'Invoices',
    'sales_returns' => 'Returns', 'delivery_orders' => 'Delivery', 'payments' => 'Payments',
    'expenses' => 'Expenses', 'reports' => 'Reports',
];
?>
<div class="page-header d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title"><?= e($title) ?></h1>
        <?php if($isEdit): ?>
        <p class="text-muted small mb-0">
            <?= (int)($user_count??0) ?> user(s) assigned
            <?php if($isSystem): ?> · <span class="badge bg-info">System role</span><?php endif; ?>
        </p>
        <?php endif; ?>
    </div>
    <a href="<?= base_url('/roles') ?>" class="btn btn-outline-secondary">Back to Roles</a>
</div>

<?php if($readonly): ?>
<div class="alert alert-info py-2 small">You have view-only access. Contact an administrator to change permissions.</div>
<?php elseif(!empty($editing_own_role)): ?>
<div class="alert alert-warning py-2 small">You are editing your own role. Saved permission changes apply immediately to your session.</div>
<?php endif; ?>

<form id="roleForm" method="POST" action="<?= e($action ?? '') ?>" <?= $readonly ? 'onsubmit="return false"' : '' ?>>
<?= csrf_field() ?>
<div class="row g-4">
<div class="col-lg-4">
    <div class="card card-panel"><div class="card-body">
        <div class="mb-3">
            <label class="form-label">Role Name <?= $readonly ? '' : '<span class="text-danger">*</span>' ?></label>
            <input type="text" name="name" id="role_name" class="form-control" required
                   value="<?= e($role['name']??'') ?>" <?= ($readonly || $isSystem) ? 'readonly' : '' ?>>
        </div>
        <div class="mb-3">
            <label class="form-label">Slug</label>
            <input type="text" name="slug" id="role_slug" class="form-control font-monospace"
                   value="<?= e($role['slug']??'') ?>" <?= ($readonly || $isSystem) ? 'readonly' : '' ?>
                   pattern="[a-z][a-z0-9_]*" title="Lowercase, underscores allowed">
            <?php if(!$isSystem && !$readonly): ?><div class="form-text">Auto-generated from name if empty</div><?php endif; ?>
        </div>
        <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3" <?= $readonly ? 'readonly' : '' ?>><?= e($role['description']??'') ?></textarea>
        </div>
        <?php if(!$readonly): ?>
        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>Save Role</button>
        <?php endif; ?>
    </div></div>
</div>
<div class="col-lg-8">
    <div class="card card-panel">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0">Permissions</h5>
            <?php if(!$readonly): ?>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-light" id="btnPermSelectAll">Select all</button>
                <button type="button" class="btn btn-outline-light" id="btnPermClearAll">Clear all</button>
            </div>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="row g-3">
            <?php foreach($permissions as $module => $perms): ?>
            <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="small text-uppercase"><?= e($moduleLabels[$module] ?? ucfirst(str_replace('_',' ',$module))) ?></strong>
                        <?php if(!$readonly): ?>
                        <button type="button" class="btn btn-link btn-sm p-0 perm-module-toggle" data-module="<?= e($module) ?>">All</button>
                        <?php endif; ?>
                    </div>
                    <?php foreach($perms as $p): ?>
                    <div class="form-check">
                        <input class="form-check-input perm-check" type="checkbox" name="permission_ids[]"
                               value="<?= (int)$p['id'] ?>" id="perm_<?= (int)$p['id'] ?>"
                               data-module="<?= e($module) ?>"
                               <?= (int)$p['assigned'] ? 'checked' : '' ?>
                               <?= $readonly ? 'disabled' : '' ?>>
                        <label class="form-check-label small" for="perm_<?= (int)$p['id'] ?>">
                            <?= e($p['description'] ?: $p['slug']) ?>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
</div>
</form>
