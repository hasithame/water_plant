<?php $isEdit = !empty($user); ?>
<div class="page-header mb-4">
    <h1 class="page-title"><?= e($title) ?></h1>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= base_url('/users') ?>">Users</a></li>
            <li class="breadcrumb-item active"><?= $isEdit ? 'Edit' : 'Create' ?></li>
        </ol>
    </nav>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card card-panel">
            <div class="card-body">
                <form id="userForm" method="POST" action="<?= e($action) ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" required
                                   value="<?= e($user['full_name'] ?? old('full_name')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Employee Code</label>
                            <input type="text" name="employee_code" class="form-control"
                                   value="<?= e($user['employee_code'] ?? old('employee_code')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?= e($user['email'] ?? old('email')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control"
                                   value="<?= e($user['phone'] ?? old('phone')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select name="role_id" class="form-select" required>
                                <option value="">Select Role</option>
                                <?php foreach ($roles as $role): ?>
                                <option value="<?= (int) $role['id'] ?>"
                                    <?= (int)($user['role_id'] ?? old('role_id', 0)) === (int)$role['id'] ? 'selected' : '' ?>>
                                    <?= e($role['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <?php foreach (['active', 'inactive', 'locked'] as $s): ?>
                                <option value="<?= $s ?>" <?= ($user['status'] ?? old('status', 'active')) === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Password <?= $isEdit ? '' : '<span class="text-danger">*</span>' ?></label>
                            <input type="password" name="password" class="form-control" <?= $isEdit ? '' : 'required' ?> minlength="8">
                            <?php if ($isEdit): ?><small class="text-muted">Leave blank to keep current password</small><?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="password_confirm" class="form-control" minlength="8">
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Update User' : 'Create User' ?>
                        </button>
                        <a href="<?= base_url('/users') ?>" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php clear_old_input(); ?>
