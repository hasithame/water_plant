<?php $isEdit = !empty($po); ?>
<div class="page-header mb-4">
    <h1 class="page-title"><?= e($title) ?></h1>
</div>
<form id="documentForm" method="POST" action="<?= e($action) ?>">
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card card-panel"><div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Supplier <span class="text-danger">*</span></label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">Select</option>
                        <?php foreach ($suppliers as $s): ?>
                        <option value="<?= (int)$s['id'] ?>" <?= (int)($po['supplier_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['code']) ?> — <?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Warehouse <span class="text-danger">*</span></label>
                    <select name="warehouse_id" class="form-select" required>
                        <option value="">Select</option>
                        <?php foreach ($warehouses as $w): ?>
                        <option value="<?= (int)$w['id'] ?>" <?= (int)($po['warehouse_id'] ?? 0) === (int)$w['id'] ? 'selected' : '' ?>><?= e($w['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Order Date <span class="text-danger">*</span></label>
                    <input type="date" name="order_date" class="form-control" required value="<?= e($po['order_date'] ?? date('Y-m-d')) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Expected Date</label>
                    <input type="date" name="expected_date" class="form-control" value="<?= e($po['expected_date'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Tax Amount</label>
                    <input type="number" name="tax_amount" id="tax_amount" class="form-control doc-tax" min="0" step="0.01" value="<?= e((string)($po['tax_amount'] ?? '0')) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Discount</label>
                    <input type="number" name="discount_amount" id="discount_amount" class="form-control doc-discount" min="0" step="0.01" value="<?= e((string)($po['discount_amount'] ?? '0')) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="2"><?= e($po['notes'] ?? '') ?></textarea>
                </div>
            </div></div>
        </div>
        <div class="col-lg-8">
            <div class="card card-panel">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Line Items</h5>
                    <button type="button" class="btn btn-sm btn-outline-light" id="btnAddLine"><i class="bi bi-plus"></i> Add Line</button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table data-table mb-0" id="linesTable">
                            <thead><tr>
                                <th>Raw Material</th><th style="width:120px">Qty</th><th style="width:120px">Unit Price</th>
                                <th style="width:100px" class="text-end">Total</th><th></th>
                            </tr></thead>
                            <tbody id="linesBody">
                            <?php
                            $lines = $po['items'] ?? [['raw_material_id' => '', 'quantity' => '', 'unit_price' => '']];
                            foreach ($lines as $i => $line):
                            ?>
                            <tr class="line-row">
                                <td>
                                    <select name="items[<?= $i ?>][raw_material_id]" class="form-select form-select-sm line-material" required>
                                        <option value="">Select</option>
                                        <?php foreach ($materials as $m): ?>
                                        <option value="<?= (int)$m['id'] ?>" data-cost="<?= e((string)$m['cost_price']) ?>"
                                            <?= (int)($line['raw_material_id'] ?? 0) === (int)$m['id'] ? 'selected' : '' ?>>
                                            <?= e($m['code']) ?> — <?= e($m['name']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><input type="number" name="items[<?= $i ?>][quantity]" class="form-control form-control-sm line-qty" min="0.0001" step="0.0001" required value="<?= e((string)($line['quantity'] ?? '')) ?>"></td>
                                <td><input type="number" name="items[<?= $i ?>][unit_price]" class="form-control form-control-sm line-price" min="0" step="0.01" required value="<?= e((string)($line['unit_price'] ?? '')) ?>"></td>
                                <td class="text-end line-total align-middle">0.00</td>
                                <td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-line"><i class="bi bi-x"></i></button></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr><td colspan="3" class="text-end">Subtotal</td><td class="text-end" id="docSubtotal">0.00</td><td></td></tr>
                                <tr><td colspan="3" class="text-end"><strong>Grand Total</strong></td><td class="text-end"><strong id="docGrandTotal">0.00</strong></td><td></td></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Draft</button>
                <a href="<?= base_url('/purchase-orders') ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </div>
</form>
<template id="lineRowTemplate">
<tr class="line-row">
    <td><select class="form-select form-select-sm line-material" data-name="raw_material_id" required><option value="">Select</option>
        <?php foreach ($materials as $m): ?>
        <option value="<?= (int)$m['id'] ?>" data-cost="<?= e((string)$m['cost_price']) ?>"><?= e($m['code']) ?> — <?= e($m['name']) ?></option>
        <?php endforeach; ?>
    </select></td>
    <td><input type="number" class="form-control form-control-sm line-qty" data-name="quantity" min="0.0001" step="0.0001" required></td>
    <td><input type="number" class="form-control form-control-sm line-price" data-name="unit_price" min="0" step="0.01" required></td>
    <td class="text-end line-total align-middle">0.00</td>
    <td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-line"><i class="bi bi-x"></i></button></td>
</tr>
</template>
<script>window.PURCHASING_MODE = 'po';</script>
