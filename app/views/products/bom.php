<div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title">Bill of Materials</h1>
        <p class="page-subtitle text-muted mb-0">
            <code><?= e($product['sku']) ?></code> — <?= e($product['name']) ?>
            <?php if ($product['bottle_size_ml']): ?> · <?= (int) $product['bottle_size_ml'] ?>ml<?php endif; ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('/products/' . $product['id'] . '/edit') ?>" class="btn btn-outline-light"><i class="bi bi-pencil me-1"></i>Edit Product</a>
        <a href="<?= base_url('/products') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-4">
    <?php if ($canManage): ?>
    <div class="col-lg-4">
        <div class="card card-panel">
            <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-plus-circle me-2"></i>Add Material Line</h5></div>
            <div class="card-body">
                <form id="bomAddForm" method="POST" action="<?= base_url('/products/' . $product['id'] . '/bom/store') ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Raw Material <span class="text-danger">*</span></label>
                        <select name="raw_material_id" class="form-select" required>
                            <option value="">Select material</option>
                            <?php foreach ($rawMaterials as $rm): ?>
                            <option value="<?= (int) $rm['id'] ?>"><?= e($rm['code']) ?> — <?= e($rm['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity per unit <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" class="form-control" min="0.0001" step="0.0001" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Wastage %</label>
                        <input type="number" name="wastage_percent" class="form-control" min="0" max="100" step="0.01" value="0">
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Add to BOM</button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="<?= $canManage ? 'col-lg-8' : 'col-12' ?>">
        <div class="card card-panel">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0"><i class="bi bi-diagram-3 me-2"></i>BOM Lines</h5>
                <span class="badge bg-primary"><?= count($bomLines) ?> items</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover data-table mb-0">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Material</th>
                                <th>Unit</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Wastage %</th>
                                <?php if ($canManage): ?><th class="text-end">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($bomLines)): ?>
                            <tr><td colspan="<?= $canManage ? 6 : 5 ?>" class="text-center text-muted py-5">No materials defined. Add raw materials used per finished unit.</td></tr>
                            <?php else: ?>
                                <?php foreach ($bomLines as $line): ?>
                                <tr>
                                    <td><code><?= e($line['material_code']) ?></code></td>
                                    <td><?= e($line['material_name']) ?></td>
                                    <td><?= e($line['unit_code']) ?></td>
                                    <td class="text-end"><?= number_format((float) $line['quantity'], 4) ?></td>
                                    <td class="text-end"><?= number_format((float) $line['wastage_percent'], 2) ?>%</td>
                                    <?php if ($canManage): ?>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-light btn-edit-bom"
                                                data-id="<?= (int) $line['id'] ?>"
                                                data-material="<?= (int) $line['raw_material_id'] ?>"
                                                data-qty="<?= e((string) $line['quantity']) ?>"
                                                data-wastage="<?= e((string) $line['wastage_percent']) ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-delete-bom-line"
                                                data-url="<?= base_url('/products/' . $product['id'] . '/bom/' . $line['id'] . '/delete') ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($canManage): ?>
<div class="modal fade" id="editBomModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content bg-dark border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title">Edit BOM Line</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="bomEditForm" method="POST" action="">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Raw Material</label>
                        <select name="raw_material_id" id="edit_raw_material_id" class="form-select" required>
                            <?php foreach ($rawMaterials as $rm): ?>
                            <option value="<?= (int) $rm['id'] ?>"><?= e($rm['code']) ?> — <?= e($rm['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity</label>
                        <input type="number" name="quantity" id="edit_quantity" class="form-control" min="0.0001" step="0.0001" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Wastage %</label>
                        <input type="number" name="wastage_percent" id="edit_wastage" class="form-control" min="0" max="100" step="0.01">
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
