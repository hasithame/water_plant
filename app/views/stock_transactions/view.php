<?php
$dirIcon = ['in' => 'arrow-down-circle text-success', 'out' => 'arrow-up-circle text-danger'];
$paired = $txn['paired_transaction'] ?? null;
?>
<div class="page-header d-flex justify-content-between mb-4">
    <div>
        <h1 class="page-title"><?= e($txn['transaction_no']) ?></h1>
        <span class="badge bg-primary"><?= e($type_labels[$txn['transaction_type']] ?? $txn['transaction_type']) ?></span>
        <span class="badge bg-success ms-1"><?= e($txn['status']) ?></span>
    </div>
    <div class="d-flex gap-2">
        <?php if ($paired): ?>
        <a href="<?= base_url('/stock-transactions/' . $paired['id']) ?>" class="btn btn-outline-info btn-sm">
            Paired: <?= e($paired['transaction_no']) ?>
        </a>
        <?php endif; ?>
        <a href="<?= base_url('/stock-transactions') ?>" class="btn btn-outline-secondary">Back</a>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-5">
        <div class="card card-panel">
            <div class="card-body small">
                <p><strong>Warehouse:</strong> <?= e($txn['warehouse_name']) ?> (<?= e($txn['warehouse_code']) ?>)</p>
                <p><strong>Date:</strong> <?= format_date($txn['transaction_date']) ?></p>
                <p><strong>Reference:</strong>
                    <?php if ($txn['reference_type']): ?>
                    <?= e($txn['reference_type']) ?> #<?= (int) $txn['reference_id'] ?>
                    <?php else: ?>—<?php endif; ?>
                </p>
                <p><strong>Created by:</strong> <?= e($txn['created_by_name'] ?? 'System') ?></p>
                <p><strong>Notes:</strong> <?= e($txn['notes'] ?? '—') ?></p>
            </div>
        </div>
    </div>
</div>

<div class="card card-panel">
    <div class="card-header"><h5 class="mb-0">Transaction Lines</h5></div>
    <div class="card-body p-0">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Direction</th>
                    <th>Item</th>
                    <th class="text-end">Quantity</th>
                    <th class="text-end">Unit Cost</th>
                    <th class="text-end">Line Value</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($txn['lines'] as $line):
                $lv = (float) $line['quantity'] * (float) $line['unit_cost'];
            ?>
                <tr>
                    <td><i class="bi bi-<?= $dirIcon[$line['direction']] ?? 'circle' ?> me-1"></i><?= strtoupper(e($line['direction'])) ?></td>
                    <td>
                        <span class="badge bg-secondary me-1"><?= e($line['item_type'] === 'raw_material' ? 'RM' : 'FG') ?></span>
                        <code><?= e($line['item_code']) ?></code> <?= e($line['item_name']) ?>
                    </td>
                    <td class="text-end"><?= number_format((float)$line['quantity'], 4) ?> <?= e($line['unit_code'] ?? '') ?></td>
                    <td class="text-end"><?= format_money($line['unit_cost']) ?></td>
                    <td class="text-end"><?= format_money($lv) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
