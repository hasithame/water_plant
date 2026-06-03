<?php
$user = \App\Core\Auth::user();
$can = fn(string $p) => \App\Core\Auth::can($p);
?>
<aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="bi bi-droplet-fill"></i></div>
        <div class="brand-text">
            <span class="brand-title">Water ERP</span>
            <span class="brand-sub">Manufacturing</span>
        </div>
    </div>
    <nav class="sidebar-nav">
        <?php if ($can('dashboard.view')): ?>
        <a href="<?= base_url('/dashboard') ?>" class="nav-link <?= active_menu('/dashboard') ?>">
            <i class="bi bi-speedometer2"></i><span>Dashboard</span>
        </a>
        <?php endif; ?>

        <?php
        $mastersPaths = array_filter([
            $can('products.view') ? '/products' : null,
            $can('raw_materials.view') ? '/raw-materials' : null,
            $can('suppliers.view') ? '/suppliers' : null,
            $can('customers.view') ? '/customers' : null,
            $can('routes.view') ? '/routes' : null,
            $can('warehouses.view') ? '/warehouses' : null,
            $can('vehicles.view') ? '/vehicles' : null,
        ]);
        if ($mastersPaths):
            $mastersOpen = nav_group_open(array_values($mastersPaths));
        ?>
        <div class="nav-group <?= $mastersOpen ?>" data-nav-group="masters">
            <button type="button" class="nav-group-toggle" aria-expanded="<?= $mastersOpen ? 'true' : 'false' ?>">
                <span class="nav-group-label">Masters</span>
                <i class="bi bi-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                <?php if ($can('products.view')): ?>
                <a href="<?= base_url('/products') ?>" class="nav-link <?= active_menu('/products') ?>">
                    <i class="bi bi-box-seam"></i><span>Products</span>
                </a>
                <?php endif; ?>
                <?php if ($can('raw_materials.view')): ?>
                <a href="<?= base_url('/raw-materials') ?>" class="nav-link <?= active_menu('/raw-materials') ?>">
                    <i class="bi bi-bezier2"></i><span>Raw Materials</span>
                </a>
                <?php endif; ?>
                <?php if ($can('suppliers.view')): ?>
                <a href="<?= base_url('/suppliers') ?>" class="nav-link <?= active_menu('/suppliers') ?>">
                    <i class="bi bi-truck"></i><span>Suppliers</span>
                </a>
                <?php endif; ?>
                <?php if ($can('customers.view')): ?>
                <a href="<?= base_url('/customers') ?>" class="nav-link <?= active_menu('/customers') ?>">
                    <i class="bi bi-people"></i><span>Customers</span>
                </a>
                <?php endif; ?>
                <?php if ($can('routes.view')): ?>
                <a href="<?= base_url('/routes') ?>" class="nav-link <?= active_menu('/routes') ?>">
                    <i class="bi bi-signpost-split"></i><span>Routes</span>
                </a>
                <?php endif; ?>
                <?php if ($can('warehouses.view')): ?>
                <a href="<?= base_url('/warehouses') ?>" class="nav-link <?= active_menu('/warehouses') ?>">
                    <i class="bi bi-building"></i><span>Warehouses</span>
                </a>
                <?php endif; ?>
                <?php if ($can('vehicles.view')): ?>
                <a href="<?= base_url('/vehicles') ?>" class="nav-link <?= active_menu('/vehicles') ?>">
                    <i class="bi bi-truck-front"></i><span>Vehicles</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php
        $purchasingPaths = array_filter([
            $can('purchase_orders.view') ? '/purchase-orders' : null,
            $can('grn.view') ? '/grn' : null,
        ]);
        if ($purchasingPaths):
            $purchasingOpen = nav_group_open(array_values($purchasingPaths));
        ?>
        <div class="nav-group <?= $purchasingOpen ?>" data-nav-group="purchasing">
            <button type="button" class="nav-group-toggle" aria-expanded="<?= $purchasingOpen ? 'true' : 'false' ?>">
                <span class="nav-group-label">Purchasing</span>
                <i class="bi bi-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                <?php if ($can('purchase_orders.view')): ?>
                <a href="<?= base_url('/purchase-orders') ?>" class="nav-link <?= active_menu('/purchase-orders') ?>">
                    <i class="bi bi-cart-plus"></i><span>Purchase Orders</span>
                </a>
                <?php endif; ?>
                <?php if ($can('grn.view')): ?>
                <a href="<?= base_url('/grn') ?>" class="nav-link <?= active_menu('/grn') ?>">
                    <i class="bi bi-inbox"></i><span>GRN</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php
        $productionPaths = array_filter([
            $can('production_plans.view') ? '/production-plans' : null,
            $can('production_orders.view') ? '/production-orders' : null,
            $can('batches.view') ? '/production-batches' : null,
        ]);
        if ($productionPaths):
            $productionOpen = nav_group_open(array_values($productionPaths));
        ?>
        <div class="nav-group <?= $productionOpen ?>" data-nav-group="production">
            <button type="button" class="nav-group-toggle" aria-expanded="<?= $productionOpen ? 'true' : 'false' ?>">
                <span class="nav-group-label">Production</span>
                <i class="bi bi-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                <?php if ($can('production_plans.view')): ?>
                <a href="<?= base_url('/production-plans') ?>" class="nav-link <?= active_menu('/production-plans') ?>">
                    <i class="bi bi-calendar-check"></i><span>Production Plans</span>
                </a>
                <?php endif; ?>
                <?php if ($can('production_orders.view')): ?>
                <a href="<?= base_url('/production-orders') ?>" class="nav-link <?= active_menu('/production-orders') ?>">
                    <i class="bi bi-gear-wide-connected"></i><span>Production Orders</span>
                </a>
                <?php endif; ?>
                <?php if ($can('batches.view')): ?>
                <a href="<?= base_url('/production-batches') ?>" class="nav-link <?= active_menu('/production-batches') ?>">
                    <i class="bi bi-layers"></i><span>Batch Production</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php
        $inventoryPaths = array_filter([
            $can('inventory.view') ? '/inventory' : null,
            $can('stock_transactions.view') ? '/stock-transactions' : null,
        ]);
        if ($inventoryPaths):
            $inventoryOpen = nav_group_open(array_values($inventoryPaths));
        ?>
        <div class="nav-group <?= $inventoryOpen ?>" data-nav-group="inventory">
            <button type="button" class="nav-group-toggle" aria-expanded="<?= $inventoryOpen ? 'true' : 'false' ?>">
                <span class="nav-group-label">Inventory</span>
                <i class="bi bi-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                <?php if ($can('inventory.view')): ?>
                <a href="<?= base_url('/inventory') ?>" class="nav-link <?= active_menu('/inventory') ?>">
                    <i class="bi bi-boxes"></i><span>Stock Overview</span>
                </a>
                <?php endif; ?>
                <?php if ($can('stock_transactions.view')): ?>
                <a href="<?= base_url('/stock-transactions') ?>" class="nav-link <?= active_menu('/stock-transactions') ?>">
                    <i class="bi bi-arrow-left-right"></i><span>Stock Transactions</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php
        $salesPaths = array_filter([
            $can('sales_orders.view') ? '/sales-orders' : null,
            $can('invoices.view') ? '/invoices' : null,
            $can('sales_returns.view') ? '/sales-returns' : null,
            $can('payments.view') ? '/payments' : null,
        ]);
        if ($salesPaths):
            $salesOpen = nav_group_open(array_values($salesPaths));
        ?>
        <div class="nav-group <?= $salesOpen ?>" data-nav-group="sales">
            <button type="button" class="nav-group-toggle" aria-expanded="<?= $salesOpen ? 'true' : 'false' ?>">
                <span class="nav-group-label">Sales</span>
                <i class="bi bi-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                <?php if ($can('sales_orders.view')): ?>
                <a href="<?= base_url('/sales-orders') ?>" class="nav-link <?= active_menu('/sales-orders') ?>">
                    <i class="bi bi-receipt"></i><span>Sales Orders</span>
                </a>
                <?php endif; ?>
                <?php if ($can('invoices.view')): ?>
                <a href="<?= base_url('/invoices') ?>" class="nav-link <?= active_menu('/invoices') ?>">
                    <i class="bi bi-file-earmark-text"></i><span>Invoices</span>
                </a>
                <?php endif; ?>
                <?php if ($can('sales_returns.view')): ?>
                <a href="<?= base_url('/sales-returns') ?>" class="nav-link <?= active_menu('/sales-returns') ?>">
                    <i class="bi bi-arrow-return-left"></i><span>Returns</span>
                </a>
                <?php endif; ?>
                <?php if ($can('payments.view')): ?>
                <a href="<?= base_url('/payments') ?>" class="nav-link <?= active_menu('/payments') ?>">
                    <i class="bi bi-cash-coin"></i><span>Payments</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php
        $distributionPaths = array_filter([
            $can('delivery_orders.view') ? '/delivery-orders' : null,
        ]);
        if ($distributionPaths):
            $distributionOpen = nav_group_open(array_values($distributionPaths));
        ?>
        <div class="nav-group <?= $distributionOpen ?>" data-nav-group="distribution">
            <button type="button" class="nav-group-toggle" aria-expanded="<?= $distributionOpen ? 'true' : 'false' ?>">
                <span class="nav-group-label">Distribution</span>
                <i class="bi bi-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                <?php if ($can('delivery_orders.view')): ?>
                <a href="<?= base_url('/delivery-orders') ?>" class="nav-link <?= active_menu('/delivery-orders') ?>">
                    <i class="bi bi-truck"></i><span>Delivery Orders</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php
        $financePaths = array_filter([
            $can('expenses.view') ? '/expenses' : null,
            $can('reports.view') ? '/reports' : null,
        ]);
        if ($financePaths):
            $financeOpen = nav_group_open(array_values($financePaths));
        ?>
        <div class="nav-group <?= $financeOpen ?>" data-nav-group="finance">
            <button type="button" class="nav-group-toggle" aria-expanded="<?= $financeOpen ? 'true' : 'false' ?>">
                <span class="nav-group-label">Finance</span>
                <i class="bi bi-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                <?php if ($can('expenses.view')): ?>
                <a href="<?= base_url('/expenses') ?>" class="nav-link <?= active_menu('/expenses') ?>">
                    <i class="bi bi-wallet2"></i><span>Expenses</span>
                </a>
                <?php endif; ?>
                <?php if ($can('reports.view')): ?>
                <a href="<?= base_url('/reports') ?>" class="nav-link <?= active_menu('/reports') ?>">
                    <i class="bi bi-graph-up"></i><span>Reports</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php
        $adminPaths = array_filter([
            $can('users.view') ? '/users' : null,
            $can('roles.view') ? '/roles' : null,
            $can('audit.view') ? '/audit' : null,
        ]);
        if ($adminPaths):
            $adminOpen = nav_group_open(array_values($adminPaths));
        ?>
        <div class="nav-group <?= $adminOpen ?>" data-nav-group="administration">
            <button type="button" class="nav-group-toggle" aria-expanded="<?= $adminOpen ? 'true' : 'false' ?>">
                <span class="nav-group-label">Administration</span>
                <i class="bi bi-chevron-down nav-group-chevron"></i>
            </button>
            <div class="nav-group-items">
                <?php if ($can('users.view')): ?>
                <a href="<?= base_url('/users') ?>" class="nav-link <?= active_menu('/users') ?>">
                    <i class="bi bi-person-badge"></i><span>Users</span>
                </a>
                <?php endif; ?>
                <?php if ($can('roles.view')): ?>
                <a href="<?= base_url('/roles') ?>" class="nav-link <?= active_menu('/roles') ?>">
                    <i class="bi bi-shield-lock"></i><span>Roles</span>
                </a>
                <?php endif; ?>
                <?php if ($can('audit.view')): ?>
                <a href="<?= base_url('/audit') ?>" class="nav-link <?= active_menu('/audit') ?>">
                    <i class="bi bi-journal-text"></i><span>Audit Trail</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <small>v<?= e(app_config('version')) ?></small>
    </div>
</aside>
