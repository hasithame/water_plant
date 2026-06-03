<div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle text-muted mb-0">Welcome back, <?= e($user['full_name'] ?? '') ?></p>
    </div>
    <div class="text-muted small">
        <i class="bi bi-calendar3 me-1"></i><?= date('l, d F Y') ?>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card stat-primary">
            <div class="stat-icon"><i class="bi bi-people"></i></div>
            <div class="stat-body">
                <span class="stat-label">Active Users</span>
                <span class="stat-value"><?= (int) $stats['active_users'] ?></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card stat-accent">
            <div class="stat-icon"><i class="bi bi-box-seam"></i></div>
            <div class="stat-body">
                <span class="stat-label">Products</span>
                <span class="stat-value"><?= (int) ($stats['active_products'] ?? 0) ?></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card stat-info">
            <div class="stat-icon"><i class="bi bi-bezier2"></i></div>
            <div class="stat-body">
                <span class="stat-label">Raw Materials</span>
                <span class="stat-value"><?= (int) ($stats['active_raw_materials'] ?? 0) ?></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card stat-info">
            <div class="stat-icon"><i class="bi bi-gear-wide-connected"></i></div>
            <div class="stat-body">
                <span class="stat-label">Production Today</span>
                <span class="stat-value"><?= format_money($stats['today_production']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="stat-card stat-success">
            <div class="stat-icon"><i class="bi bi-currency-dollar"></i></div>
            <div class="stat-body">
                <span class="stat-label">Sales Today</span>
                <span class="stat-value">Rs. <?= format_money($stats['today_sales']) ?></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="stat-card stat-warning">
            <div class="stat-icon"><i class="bi bi-exclamation-triangle"></i></div>
            <div class="stat-body">
                <span class="stat-label">Low Stock Items</span>
                <span class="stat-value"><?= (int) $stats['low_stock_items'] ?></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="stat-card stat-danger">
            <div class="stat-icon"><i class="bi bi-receipt"></i></div>
            <div class="stat-body">
                <span class="stat-label">Pending Orders</span>
                <span class="stat-value"><?= (int) $stats['pending_orders'] ?></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="stat-card stat-accent">
            <div class="stat-icon"><i class="bi bi-wallet2"></i></div>
            <div class="stat-body">
                <span class="stat-label">Outstanding Receivables</span>
                <span class="stat-value">Rs. <?= format_money($stats['outstanding_receivables'] ?? 0) ?></span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card card-panel">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="bi bi-bar-chart-line me-2"></i>Operations Overview</h5>
            </div>
            <div class="card-body">
                <div class="chart-placeholder d-flex align-items-center justify-content-center">
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-graph-up-arrow display-4 opacity-50"></i>
                        <p class="mt-3 mb-0">Charts will populate when production & sales modules are active.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card card-panel h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0"><i class="bi bi-journal-text me-2"></i>Recent Activity</h5>
                <?php if (\App\Core\Auth::can('audit.view')): ?>
                <a href="<?= base_url('/audit') ?>" class="btn btn-sm btn-outline-light">View all</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <ul class="activity-list list-unstyled mb-0">
                    <?php if (empty($recent_audit)): ?>
                        <li class="activity-item text-muted p-4 text-center">No recent activity</li>
                    <?php else: ?>
                        <?php foreach ($recent_audit as $log): ?>
                        <li class="activity-item">
                            <div class="activity-dot"></div>
                            <div class="activity-content">
                                <strong><?= e($log['user_name'] ?? 'System') ?></strong>
                                <span class="text-muted"><?= e($log['action']) ?></span> in <?= e($log['module']) ?>
                                <small class="d-block text-muted"><?= format_date($log['created_at'], 'd M Y H:i') ?></small>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-1">
    <div class="col-12">
        <div class="card card-panel">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="bi bi-lightning me-2"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?php if (\App\Core\Auth::can('products.manage')): ?>
                    <div class="col-6 col-md-3">
                        <a href="<?= base_url('/products/create') ?>" class="quick-action-btn">
                            <i class="bi bi-box-seam"></i>
                            <span>Add Product</span>
                        </a>
                    </div>
                    <?php endif; ?>
                    <?php if (\App\Core\Auth::can('raw_materials.manage')): ?>
                    <div class="col-6 col-md-3">
                        <a href="<?= base_url('/raw-materials/create') ?>" class="quick-action-btn">
                            <i class="bi bi-bezier2"></i>
                            <span>Add Material</span>
                        </a>
                    </div>
                    <?php endif; ?>
                    <?php if (\App\Core\Auth::can('users.create')): ?>
                    <div class="col-6 col-md-3">
                        <a href="<?= base_url('/users/create') ?>" class="quick-action-btn">
                            <i class="bi bi-person-plus"></i>
                            <span>Add User</span>
                        </a>
                    </div>
                    <?php endif; ?>
                    <div class="col-6 col-md-3">
                        <a href="#" class="quick-action-btn disabled">
                            <i class="bi bi-cart-plus"></i>
                            <span>New PO</span>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="#" class="quick-action-btn disabled">
                            <i class="bi bi-layers"></i>
                            <span>New Batch</span>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="#" class="quick-action-btn disabled">
                            <i class="bi bi-file-earmark-plus"></i>
                            <span>New Invoice</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
