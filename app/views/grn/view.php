<?php $statusColors = ['draft' => 'secondary', 'posted' => 'success', 'cancelled' => 'danger']; ?>
<div class="page-header d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title">GRN <?= e($grn['grn_number']) ?></h1>
        <span class="badge bg-<?= $statusColors[$grn['status']] ?? 'secondary' ?>"><?= ucfirst($grn['status']) ?></span>
        <?php if ($grn['status'] === 'posted'): ?>
        <span class="badge bg-info ms-1"><i class="bi bi-boxes"></i> Stock Updated</span>
        <?php endif; ?>
    </div>
    <div class="d-flex gap-2">
        <?php if (\App\Core\Auth::can('grn.manage') && $grn['status'] === 'draft'): ?>
        <button type="button" class="btn btn-success btn-grn-post" data-url="<?= base_url('/grn/' . $grn['id'] . '/post') ?>">
            <i class="bi bi-check2-circle me-1"></i>Post GRN</button>
        <a href="<?= base_url('/grn/' . $grn['id'] . '/edit') ?>" class="btn btn-outline-light"><i class="bi bi-pencil"></i></a>
        <button type="button" class="btn btn-outline-danger btn-delete-record" data-url="<?= base_url('/grn/' . $grn['id'] . '/delete') ?>"><i class="bi bi-trash"></i></button>
        <?php endif; ?>
        <a href="<?= base_url('/grn') ?>" class="btn btn-outline-secondary">Back</a>
    </div>
</div>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card card-panel"><div class="card-body">
            <dl class="row small mb-0">
                <dt class="col-5">Supplier</dt><dd class="col-7"><?= e($grn['supplier_name']) ?></dd>
                <dt class="col-5">Warehouse</dt><dd class="col-7"><?= e($grn['warehouse_name']) ?></dd>
                <dt class="col-5">PO Ref</dt><dd class="col-7"><?= $grn['po_number'] ? e($grn['po_number']) : '—' ?></dd>
                <dt class="col-5">GRN Date</dt><dd class="col-7"><?= format_date($grn['grn_date']) ?></dd>
                <dt class="col-5">Supp. Invoice</dt><dd class="col-7"><?= e($grn['supplier_invoice'] ?? '—') ?></dd>
                <?php if ($grn['stock_transaction_id']): ?>
                <dt class="col-5">Stock Txn</dt><dd class="col-7">#<?= (int) $grn['stock_transaction_id'] ?></dd>
                <?php endif; ?>
            </dl>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card card-panel"><div class="card-body p-0">
            <table class="table data-table mb-0">
                <thead><tr><th>Material</th><th>Batch</th><th class="text-end">Qty</th><th class="text-end">Price</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                <?php foreach ($grn['items'] as $line): ?>
                <tr>
                    <td><code><?= e($line['material_code']) ?></code> <?= e($line['material_name']) ?></td>
                    <td><?= e($line['batch_no'] ?? '—') ?></td>
                    <td class="text-end"><?= number_format((float)$line['quantity'], 2) ?></td>
                    <td class="text-end"><?= format_money($line['unit_price']) ?></td>
                    <td class="text-end"><?= format_money($line['line_total']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><td colspan="4" class="text-end"><strong>Total</strong></td>
                    <td class="text-end"><strong><?= format_money($grn['total_amount']) ?></strong></td></tr>
                </tfoot>
            </table>
        </div></div>
    </div>
</div>
