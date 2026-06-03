<?php
$statusColors = ['draft' => 'secondary', 'approved' => 'primary', 'partial_received' => 'warning', 'received' => 'success', 'cancelled' => 'danger'];
$canManage = \App\Core\Auth::can('purchase_orders.manage');
$canGrn = \App\Core\Auth::can('grn.manage');
?>
<div class="page-header d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title">PO <?= e($po['po_number']) ?></h1>
        <span class="badge bg-<?= $statusColors[$po['status']] ?? 'secondary' ?>"><?= ucfirst(str_replace('_', ' ', $po['status'])) ?></span>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($canGrn && in_array($po['status'], ['approved', 'partial_received'], true)): ?>
        <a href="<?= base_url('/grn/create?po_id=' . $po['id']) ?>" class="btn btn-success"><i class="bi bi-inbox me-1"></i>Receive (GRN)</a>
        <?php endif; ?>
        <?php if ($canManage && $po['status'] === 'draft'): ?>
        <a href="<?= base_url('/purchase-orders/' . $po['id'] . '/edit') ?>" class="btn btn-outline-light"><i class="bi bi-pencil me-1"></i>Edit</a>
        <button type="button" class="btn btn-primary btn-po-approve" data-url="<?= base_url('/purchase-orders/' . $po['id'] . '/approve') ?>"><i class="bi bi-check-circle me-1"></i>Approve</button>
        <button type="button" class="btn btn-outline-danger btn-delete-record" data-url="<?= base_url('/purchase-orders/' . $po['id'] . '/delete') ?>"><i class="bi bi-trash"></i></button>
        <?php endif; ?>
        <?php if ($canManage && in_array($po['status'], ['draft', 'approved'], true)): ?>
        <button type="button" class="btn btn-outline-warning btn-po-cancel" data-url="<?= base_url('/purchase-orders/' . $po['id'] . '/cancel') ?>">Cancel</button>
        <?php endif; ?>
        <a href="<?= base_url('/purchase-orders') ?>" class="btn btn-outline-secondary">Back</a>
    </div>
</div>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card card-panel"><div class="card-body">
            <h6 class="text-muted mb-3">Order Details</h6>
            <dl class="row mb-0 small">
                <dt class="col-5">Supplier</dt><dd class="col-7"><?= e($po['supplier_name']) ?></dd>
                <dt class="col-5">Warehouse</dt><dd class="col-7"><?= e($po['warehouse_name']) ?></dd>
                <dt class="col-5">Order Date</dt><dd class="col-7"><?= format_date($po['order_date']) ?></dd>
                <dt class="col-5">Expected</dt><dd class="col-7"><?= format_date($po['expected_date']) ?></dd>
            </dl>
            <?php if ($po['notes']): ?><p class="small text-muted mt-3 mb-0"><?= e($po['notes']) ?></p><?php endif; ?>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card card-panel"><div class="card-body p-0">
            <table class="table data-table mb-0">
                <thead><tr><th>Material</th><th class="text-end">Ordered</th><th class="text-end">Received</th><th class="text-end">Price</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                <?php foreach ($po['items'] as $line): ?>
                <tr>
                    <td><code><?= e($line['material_code']) ?></code> <?= e($line['material_name']) ?></td>
                    <td class="text-end"><?= number_format((float)$line['quantity'], 2) ?> <?= e($line['unit_code']) ?></td>
                    <td class="text-end"><?= number_format((float)$line['received_qty'], 2) ?></td>
                    <td class="text-end"><?= format_money($line['unit_price']) ?></td>
                    <td class="text-end"><?= format_money($line['line_total']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><td colspan="4" class="text-end">Subtotal</td><td class="text-end"><?= format_money($po['subtotal']) ?></td></tr>
                    <tr><td colspan="4" class="text-end">Tax</td><td class="text-end"><?= format_money($po['tax_amount']) ?></td></tr>
                    <tr><td colspan="4" class="text-end"><strong>Total</strong></td><td class="text-end"><strong><?= format_money($po['total_amount']) ?></strong></td></tr>
                </tfoot>
            </table>
        </div></div>
    </div>
</div>
