<form id="stockMovementForm" method="POST" action="<?= e($action) ?>" data-mode="adjustment">
<?= csrf_field() ?>
<div class="page-header mb-4">
    <h1 class="page-title">Stock Adjustment</h1>
    <p class="page-subtitle text-muted mb-0">Increase or decrease stock with audit trail</p>
</div>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card card-panel">
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Warehouse</label>
                    <select name="warehouse_id" id="warehouse_id" class="form-select" required>
                        <option value="">Select warehouse</option>
                        <?php foreach ($warehouses as $w): ?>
                        <option value="<?= (int)$w['id'] ?>"><?= e($w['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Direction</label>
                    <select name="direction" id="direction" class="form-select" required>
                        <option value="in">Stock In (Adjustment +)</option>
                        <option value="out">Stock Out (Adjustment −)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Date</label>
                    <input type="date" name="transaction_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card card-panel">
            <div class="card-header d-flex justify-content-between">
                <h5 class="mb-0">Items</h5>
                <button type="button" class="btn btn-sm btn-outline-light" id="btnAddStockLine"><i class="bi bi-plus"></i> Add line</button>
            </div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Item</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Unit cost</th>
                            <th class="text-end">Available</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="stockLinesBody">
                        <tr class="stock-line">
                            <td>
                                <select name="lines[0][item_type]" class="form-select form-select-sm line-item-type" required>
                                    <option value="raw_material">Raw material</option>
                                    <option value="product">Finished good</option>
                                </select>
                            </td>
                            <td><select name="lines[0][item_id]" class="form-select form-select-sm line-item-id" required></select></td>
                            <td><input type="number" name="lines[0][quantity]" class="form-control form-control-sm text-end line-qty" min="0.0001" step="0.0001" required></td>
                            <td><input type="number" name="lines[0][unit_cost]" class="form-control form-control-sm text-end line-cost" min="0" step="0.01" value="0"></td>
                            <td class="text-end small text-muted line-available">—</td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger btn-rm-stock-line"><i class="bi bi-x"></i></button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <button type="submit" class="btn btn-primary mt-3">Post Adjustment</button>
        <a href="<?= base_url('/stock-transactions') ?>" class="btn btn-outline-secondary mt-3">Cancel</a>
    </div>
</div>
</form>

<template id="stockLineTpl">
<tr class="stock-line">
    <td><select class="form-select form-select-sm line-item-type" data-name="item_type" required>
        <option value="raw_material">Raw material</option>
        <option value="product">Finished good</option>
    </select></td>
    <td><select class="form-select form-select-sm line-item-id" data-name="item_id" required></select></td>
    <td><input type="number" class="form-control form-control-sm text-end line-qty" data-name="quantity" min="0.0001" step="0.0001" required></td>
    <td><input type="number" class="form-control form-control-sm text-end line-cost" data-name="unit_cost" min="0" step="0.01" value="0"></td>
    <td class="text-end small text-muted line-available">—</td>
    <td><button type="button" class="btn btn-sm btn-outline-danger btn-rm-stock-line"><i class="bi bi-x"></i></button></td>
</tr>
</template>

<script>
window.STOCK_RAW_ITEMS = <?= json_encode(array_map(fn($r) => ['id' => (int)$r['id'], 'code' => $r['code'], 'name' => $r['name'], 'cost' => (float)$r['cost_price']], $raw_materials)) ?>;
window.STOCK_PRODUCT_ITEMS = <?= json_encode(array_map(fn($p) => ['id' => (int)$p['id'], 'code' => $p['sku'], 'name' => $p['name'], 'cost' => (float)($p['cost_price'] ?? 0)], $products)) ?>;
window.INVENTORY_ITEM_URL = '<?= base_url('/inventory/item-json') ?>';
</script>
