<?php
$statusColors = ['draft' => 'secondary', 'approved' => 'primary', 'partial_received' => 'warning', 'received' => 'success', 'cancelled' => 'danger'];
$canManage = \App\Core\Auth::can('purchase_orders.manage');
?>
<div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title">Purchase Orders</h1>
        <p class="page-subtitle text-muted mb-0">Procurement of raw materials</p>
    </div>
    <?php if ($canManage): ?>
    <a href="<?= base_url('/purchase-orders/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New PO</a>
    <?php endif; ?>
</div>
<div class="card card-panel mb-4">
    <div class="card-body">
        <form class="row g-3 align-items-end" method="GET">
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" value="<?= e($filters['search'] ?? '') ?>" placeholder="PO number, supplier...">
            </div>
            <div class="col-md-3">
                <label class="form-label">Supplier</label>
                <select name="supplier_id" class="form-select">
                    <option value="">All</option>
                    <?php foreach ($suppliers as $s): ?>
                    <option value="<?= (int)$s['id'] ?>" <?= ($filters['supplier_id'] ?? '') == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <?php foreach (array_keys($statusColors) as $st): ?>
                    <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $st)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-outline-light me-2"><i class="bi bi-funnel"></i> Filter</button>
                <a href="<?= base_url('/purchase-orders') ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>
<div class="card card-panel"><div class="card-body p-0">
<table class="table table-hover data-table mb-0">
<thead><tr>
    <th>PO Number</th><th>Supplier</th><th>Warehouse</th><th>Date</th>
    <th class="text-end">Total</th><th>Status</th><th class="text-end">Actions</th>
</tr></thead>
<tbody>
<?php if (empty($items)): ?>
<tr><td colspan="7" class="text-center text-muted py-5">No purchase orders</td></tr>
<?php else: foreach ($items as $row): ?>
<tr>
    <td><a href="<?= base_url('/purchase-orders/' . $row['id']) ?>"><code><?= e($row['po_number']) ?></code></a></td>
    <td><?= e($row['supplier_name']) ?></td>
    <td><?= e($row['warehouse_name']) ?></td>
    <td><?= format_date($row['order_date']) ?></td>
    <td class="text-end"><?= format_money($row['total_amount']) ?></td>
    <td><span class="badge bg-<?= $statusColors[$row['status']] ?? 'secondary' ?>"><?= ucfirst(str_replace('_', ' ', $row['status'])) ?></span></td>
    <td class="text-end text-nowrap">
        <a href="<?= base_url('/purchase-orders/' . $row['id']) ?>" class="btn btn-sm btn-outline-light"><i class="bi bi-eye"></i></a>
        <?php if ($canManage && $row['status'] === 'draft'): ?>
        <a href="<?= base_url('/purchase-orders/' . $row['id'] . '/edit') ?>" class="btn btn-sm btn-outline-light"><i class="bi bi-pencil"></i></a>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
<?php require dirname(__DIR__) . '/partials/_pagination.php'; ?>
</div></div>
