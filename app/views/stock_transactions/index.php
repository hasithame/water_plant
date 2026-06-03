<?php
$typeBadge = [
    'purchase_receipt' => 'success',
    'production_issue' => 'warning',
    'production_receipt' => 'info',
    'transfer_in' => 'primary',
    'transfer_out' => 'primary',
    'adjustment_in' => 'secondary',
    'adjustment_out' => 'secondary',
];
?>
<div class="page-header d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title">Stock Transactions</h1>
        <p class="page-subtitle text-muted mb-0">Complete ledger of all stock movements</p>
    </div>
    <?php if (\App\Core\Auth::can('inventory.manage')): ?>
    <div class="d-flex gap-2">
        <a href="<?= base_url('/stock-transactions/adjustment/create') ?>" class="btn btn-outline-light"><i class="bi bi-sliders me-1"></i>Adjustment</a>
        <a href="<?= base_url('/stock-transactions/transfer/create') ?>" class="btn btn-primary"><i class="bi bi-arrow-left-right me-1"></i>Transfer</a>
    </div>
    <?php endif; ?>
</div>

<div class="card card-panel mb-4">
    <div class="card-body">
        <form class="row g-3 align-items-end" method="GET">
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" value="<?= e($filters['search'] ?? '') ?>">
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
            <div class="col-md-2">
                <label class="form-label">Type</label>
                <select name="transaction_type" class="form-select">
                    <option value="">All</option>
                    <?php foreach ($type_labels as $k => $lbl): ?>
                    <option value="<?= $k ?>" <?= ($filters['transaction_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">From</label>
                <input type="date" name="date_from" class="form-control" value="<?= e($filters['date_from'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">To</label>
                <input type="date" name="date_to" class="form-control" value="<?= e($filters['date_to'] ?? '') ?>">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-outline-light w-100">Go</button>
            </div>
        </form>
    </div>
</div>

<div class="card card-panel">
    <div class="card-body p-0">
        <table class="table table-hover data-table mb-0">
            <thead>
                <tr>
                    <th>Txn #</th>
                    <th>Type</th>
                    <th>Warehouse</th>
                    <th>Date</th>
                    <th class="text-end">Lines</th>
                    <th>Reference</th>
                    <th>By</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($items)): ?>
                <tr><td colspan="8" class="text-center text-muted py-5">No transactions</td></tr>
            <?php else: foreach ($items as $row): ?>
                <tr>
                    <td><a href="<?= base_url('/stock-transactions/' . $row['id']) ?>"><code><?= e($row['transaction_no']) ?></code></a></td>
                    <td><span class="badge bg-<?= $typeBadge[$row['transaction_type']] ?? 'secondary' ?>"><?= e($type_labels[$row['transaction_type']] ?? $row['transaction_type']) ?></span></td>
                    <td><?= e($row['warehouse_name']) ?></td>
                    <td><?= format_date($row['transaction_date']) ?></td>
                    <td class="text-end"><?= (int) $row['line_count'] ?></td>
                    <td class="small text-muted">
                        <?php if ($row['reference_type']): ?>
                        <?= e($row['reference_type']) ?><?= $row['reference_id'] ? ' #' . (int)$row['reference_id'] : '' ?>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><?= e($row['created_by_name'] ?? '—') ?></td>
                    <td class="text-end"><a href="<?= base_url('/stock-transactions/' . $row['id']) ?>" class="btn btn-sm btn-outline-light"><i class="bi bi-eye"></i></a></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        <?php require dirname(__DIR__) . '/partials/_pagination.php'; ?>
    </div>
</div>
