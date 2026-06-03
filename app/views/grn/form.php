<?php $isEdit = !empty($grn); ?>
<div class="page-header mb-4">
    <h1 class="page-title"><?= e($title) ?></h1>
</div>
<form id="documentForm" method="POST" action="<?= e($action) ?>">
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card card-panel"><div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Purchase Order</label>
                    <select name="purchase_order_id" id="purchase_order_id" class="form-select">
                        <option value="">— Direct receipt (no PO) —</option>
                        <?php foreach ($purchase_orders as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"
                            <?= (int)($grn['purchase_order_id'] ?? $prefill_po_id ?? 0) === (int)$p['id'] ? 'selected' : '' ?>>
                            <?= e($p['po_number']) ?> — <?= e($p['supplier_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Select PO to load pending lines</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Supplier <span class="text-danger">*</span></label>
                    <select name="supplier_id" id="supplier_id" class="form-select" required>
                        <option value="">Select</option>
                        <?php foreach ($suppliers as $s): ?>
                        <option value="<?= (int)$s['id'] ?>" <?= (int)($grn['supplier_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Warehouse <span class="text-danger">*</span></label>
                    <select name="warehouse_id" id="warehouse_id" class="form-select" required>
                        <option value="">Select</option>
                        <?php foreach ($warehouses as $w): ?>
                        <option value="<?= (int)$w['id'] ?>" <?= (int)($grn['warehouse_id'] ?? 0) === (int)$w['id'] ? 'selected' : '' ?>><?= e($w['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">GRN Date <span class="text-danger">*</span></label>
                    <input type="date" name="grn_date" class="form-control" required value="<?= e($grn['grn_date'] ?? date('Y-m-d')) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Supplier Invoice #</label>
                    <input type="text" name="supplier_invoice" class="form-control" value="<?= e($grn['supplier_invoice'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Tax Amount</label>
                    <input type="number" name="tax_amount" id="tax_amount" class="form-control doc-tax" min="0" step="0.01" value="<?= e((string)($grn['tax_amount'] ?? '0')) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="2"><?= e($grn['notes'] ?? '') ?></textarea>
                </div>
            </div></div>
        </div>
        <div class="col-lg-8">
            <div class="card card-panel">
                <div class="card-header d-flex justify-content-between">
                    <h5 class="card-title mb-0">Received Items</h5>
                    <button type="button" class="btn btn-sm btn-outline-light" id="btnAddLine"><i class="bi bi-plus"></i> Add Line</button>
                </div>
                <div class="card-body p-0">
                    <table class="table data-table mb-0" id="linesTable">
                        <thead><tr>
                            <th>Material</th><th>Batch</th><th>Expiry</th><th>Qty</th><th>Price</th><th class="text-end">Total</th><th></th>
                        </tr></thead>
                        <tbody id="linesBody">
                        <?php
                        $lines = $grn['items'] ?? [['raw_material_id' => '', 'quantity' => '', 'unit_price' => '']];
                        foreach ($lines as $i => $line):
                        ?>
                        <tr class="line-row">
                            <td>
                                <input type="hidden" name="items[<?= $i ?>][purchase_order_item_id]" class="line-poi-id" value="<?= e((string)($line['purchase_order_item_id'] ?? '')) ?>">
                                <select name="items[<?= $i ?>][raw_material_id]" class="form-select form-select-sm line-material" required>
                                    <option value="">Select</option>
                                    <?php foreach ($materials as $m): ?>
                                    <option value="<?= (int)$m['id'] ?>" <?= (int)($line['raw_material_id'] ?? 0) === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['code']) ?> — <?= e($m['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="text" name="items[<?= $i ?>][batch_no]" class="form-control form-control-sm" value="<?= e($line['batch_no'] ?? '') ?>"></td>
                            <td><input type="date" name="items[<?= $i ?>][expiry_date]" class="form-control form-control-sm" value="<?= e($line['expiry_date'] ?? '') ?>"></td>
                            <td><input type="number" name="items[<?= $i ?>][quantity]" class="form-control form-control-sm line-qty" min="0.0001" step="0.0001" required value="<?= e((string)($line['quantity'] ?? '')) ?>"></td>
                            <td><input type="number" name="items[<?= $i ?>][unit_price]" class="form-control form-control-sm line-price" min="0" step="0.01" required value="<?= e((string)($line['unit_price'] ?? '')) ?>"></td>
                            <td class="text-end line-total align-middle">0.00</td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-line"><i class="bi bi-x"></i></button></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr><td colspan="5" class="text-end"><strong>Grand Total</strong></td>
                            <td class="text-end"><strong id="docGrandTotal">0.00</strong></td><td></td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Save Draft</button>
                <a href="<?= base_url('/grn') ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </div>
</form>
<template id="lineRowTemplate">
<tr class="line-row">
    <td><input type="hidden" class="line-poi-id" data-name="purchase_order_item_id" value="">
        <select class="form-select form-select-sm line-material" data-name="raw_material_id" required><option value="">Select</option>
        <?php foreach ($materials as $m): ?>
        <option value="<?= (int)$m['id'] ?>"><?= e($m['code']) ?> — <?= e($m['name']) ?></option>
        <?php endforeach; ?>
    </select></td>
    <td><input type="text" class="form-control form-control-sm" data-name="batch_no"></td>
    <td><input type="date" class="form-control form-control-sm" data-name="expiry_date"></td>
    <td><input type="number" class="form-control form-control-sm line-qty" data-name="quantity" min="0.0001" step="0.0001" required></td>
    <td><input type="number" class="form-control form-control-sm line-price" data-name="unit_price" min="0" step="0.01" required></td>
    <td class="text-end line-total align-middle">0.00</td>
    <td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-line"><i class="bi bi-x"></i></button></td>
</tr>
</template>
<script>window.PURCHASING_MODE = 'grn'; window.PO_ITEMS_URL_BASE = '<?= base_url('/purchase-orders') ?>';</script>
