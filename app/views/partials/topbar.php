<?php $user = \App\Core\Auth::user(); ?>
<header class="app-topbar">
    <button class="btn btn-icon sidebar-toggle" id="sidebarToggle" type="button">
        <i class="bi bi-list"></i>
    </button>
    <div class="topbar-search d-none d-md-flex">
        <i class="bi bi-search"></i>
        <input type="text" class="form-control" placeholder="Search modules..." disabled>
    </div>
    <div class="topbar-actions ms-auto">
        <div class="dropdown">
            <button class="btn btn-user dropdown-toggle" type="button" data-bs-toggle="dropdown">
                <span class="user-avatar"><?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?></span>
                <span class="d-none d-md-inline"><?= e($user['full_name'] ?? '') ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text text-muted small"><?= e($user['email'] ?? '') ?></span></li>
                <li><span class="dropdown-item-text small"><span class="badge bg-primary"><?= e($user['role_name'] ?? '') ?></span></span></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= base_url('/logout') ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
            </ul>
        </div>
    </div>
</header>
