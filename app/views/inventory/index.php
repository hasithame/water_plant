<?php
$typeLabels = ['raw_material' => 'Raw Material', 'product' => 'Finished Good'];
$tabs = [
    ['path' => '/inventory', 'label' => 'All Stock', 'active' => $base_path === '/inventory'],
    ['path' => '/inventory/raw-materials', 'label' => 'Raw Materials', 'active' => $base_path === '/inventory/raw-materials'],
    ['path' => '/inventory/finished-goods', 'label' => 'Finished Goods', 'active' => $base_path === '/inventory/finished-goods'],
];
?>
<div class="page-header d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title"><?= e($title) ?></h1>
        <p class="page-subtitle text-muted mb-0">On-hand quantities and values by warehouse</p>
    </div>
    <?php if (\App\Core\Auth::can('stock_transactions.view')): ?>
    <a href="<?= base_url('/stock-transactions') ?>" class="btn btn-outline-light"><i class="bi bi-arrow-left-right me-1"></i>Stock Ledger</a>
    <?php endif; ?>
</div>

<ul class="nav nav-pills mb-4 gap-2">
    <?php foreach ($tabs as $tab): ?>
    <li class="nav-item">
        <a class="nav-link <?= $tab['active'] ? 'active' : '' ?>" href="<?= base_url($tab['path']) ?>"><?= e($tab['label']) ?></a>
    </li>
    <?php endforeach; ?>
</ul>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card card-panel h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Raw materials (in stock)</div>
                    <div class="h4 mb-0"><?= (int) ($summary['raw_material']['lines'] ?? 0) ?> SKUs</div>
                    <div class="small text-muted">Qty <?= number_format((float)($summary['raw_material']['qty'] ?? 0), 0) ?> · Value <?= format_money($summary['raw_material']['value'] ?? 0) ?></div>
                </div>
                <i class="bi bi-bezier2 fs-2 text-info opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-panel h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Finished goods (in stock)</div>
                    <div class="h4 mb-0"><?= (int) ($summary['product']['lines'] ?? 0) ?> SKUs</div>
                    <div class="small text-muted">Qty <?= number_format((float)($summary['product']['qty'] ?? 0), 0) ?> · Value <?= format_money($summary['product']['value'] ?? 0) ?></div>
                </div>
                <i class="bi bi-box-seam fs-2 text-primary opacity-50"></i>
            </div>
        </div>
    </div>
</div>

<div class="card card-panel mb-4">
    <div class="card-body">
        <form class="row g-3 align-items-end" method="GET" action="<?= base_url($base_path) ?>">
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" value="<?= e($filters['search'] ?? '') ?>" placeholder="Code or name">
            </div>
            <div class="col-md-2">
                <label class="form-label">Warehouse</label>
                <select name="warehouse_id" class="form-select">
                    <option value="">All</option>
                    <?php foreach ($warehouses as $w): ?>
                    <option value="<?= (int)$w['id'] ?>" <?= ($filters['warehouse_id'] ?? '') == $w['id'] ? 'selected' : '' ?>><?= e($w['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (!$fixed_item_type): ?>
            <div class="col-md-2">
                <label class="form-label">Item type</label>
                <select name="item_type" class="form-select">
                    <option value="">All</option>
                    <?php foreach ($typeLabels as $k => $lbl): ?>
                    <option value="<?= $k ?>" <?= ($filters['item_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-md-2">
                <label class="form-label">Filters</label>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="in_stock" value="1" id="inStock" <?= !empty($filters['in_stock']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="inStock">In stock only</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="low_stock" value="1" id="lowStock" <?= !empty($filters['low_stock']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="lowStock">Low stock</label>
                </div>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-outline-light me-2">Filter</button>
                <a href="<?= base_url($base_path) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card card-panel">
    <div class="card-body p-0">
        <table class="table table-hover data-table mb-0">
            <thead>
                <tr>
                    <th>Warehouse</th>
                    <th>Type</th>
                    <th>Item</th>
                    <th class="text-end">On Hand</th>
                    <th class="text-end">Reserved</th>
                    <th class="text-end">Available</th>
                    <th class="text-end">Avg Cost</th>
                    <th class="text-end">Value</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($items)): ?>
                <tr><td colspan="9" class="text-center text-muted py-5">No inventory balances found</td></tr>
            <?php else: foreach ($items as $row):
                $avail = (float) $row['available_qty'];
                $reorder = (float) $row['reorder_level'];
                $low = $reorder > 0 && $avail <= $reorder;
                $value = (float) $row['quantity_on_hand'] * (float) $row['avg_cost'];
            ?>
                <tr>
                    <td><?= e($row['warehouse_name']) ?> <code class="small"><?= e($row['warehouse_code']) ?></code></td>
                    <td><span class="badge bg-secondary"><?= e($typeLabels[$row['item_type']] ?? $row['item_type']) ?></span></td>
                    <td><code><?= e($row['item_code']) ?></code> <?= e($row['item_name']) ?>
                        <?php if ($low): ?><span class="badge bg-warning text-dark ms-1">Low</span><?php endif; ?>
                    </td>
                    <td class="text-end"><?= number_format((float)$row['quantity_on_hand'], 4) ?> <?= e($row['unit_code'] ?? '') ?></td>
                    <td class="text-end"><?= number_format((float)$row['reserved_qty'], 4) ?></td>
                    <td class="text-end fw-semibold"><?= number_format($avail, 4) ?></td>
                    <td class="text-end"><?= format_money($row['avg_cost']) ?></td>
                    <td class="text-end"><?= format_money($value) ?></td>
                    <td class="text-end">
                        <?php if ($reorder > 0): ?><span class="small text-muted">ROL <?= number_format($reorder, 0) ?></span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        <?php require dirname(__DIR__) . '/partials/_pagination.php'; ?>
    </div>
</div>
