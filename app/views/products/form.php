<?php $isEdit = !empty($product); ?>
<div class="page-header mb-4">
    <h1 class="page-title"><?= e($title) ?></h1>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= base_url('/products') ?>">Products</a></li>
            <li class="breadcrumb-item active"><?= $isEdit ? 'Edit' : 'Create' ?></li>
        </ol>
    </nav>
</div>

<div class="row">
    <div class="col-lg-9">
        <div class="card card-panel">
            <div class="card-body">
                <form id="masterForm" method="POST" action="<?= e($action) ?>">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">SKU <span class="text-danger">*</span></label>
                            <input type="text" name="sku" class="form-control text-uppercase" required maxlength="30"
                                   value="<?= e($product['sku'] ?? old('sku')) ?>">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Product Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required maxlength="120"
                                   value="<?= e($product['name'] ?? old('name')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <div class="input-group">
                                <select name="category_id" id="category_id" class="form-select">
                                    <option value="">— None —</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>" <?= (int)($product['category_id'] ?? old('category_id', 0)) === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" class="btn btn-outline-light" data-bs-toggle="modal" data-bs-target="#addCategoryModal" title="Add category"><i class="bi bi-plus"></i></button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Unit <span class="text-danger">*</span></label>
                            <select name="unit_id" class="form-select" required>
                                <option value="">Select unit</option>
                                <?php foreach ($units as $u): ?>
                                <option value="<?= (int) $u['id'] ?>" <?= (int)($product['unit_id'] ?? old('unit_id', 0)) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?> (<?= e($u['code']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Bottle Size (ml)</label>
                            <input type="number" name="bottle_size_ml" class="form-control" min="0" step="1"
                                   value="<?= e((string)($product['bottle_size_ml'] ?? old('bottle_size_ml'))) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pack Size</label>
                            <input type="number" name="pack_size" class="form-control" min="1" value="<?= e((string)($product['pack_size'] ?? old('pack_size', '1'))) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Barcode</label>
                            <input type="text" name="barcode" class="form-control" maxlength="50" value="<?= e($product['barcode'] ?? old('barcode')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Cost Price</label>
                            <input type="number" name="cost_price" class="form-control" min="0" step="0.01" value="<?= e((string)($product['cost_price'] ?? old('cost_price', '0'))) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Selling Price</label>
                            <input type="number" name="selling_price" class="form-control" min="0" step="0.01" value="<?= e((string)($product['selling_price'] ?? old('selling_price', '0'))) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Reorder Level</label>
                            <input type="number" name="reorder_level" class="form-control" min="0" step="0.01" value="<?= e((string)($product['reorder_level'] ?? old('reorder_level', '0'))) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2"><?= e($product['description'] ?? old('description')) ?></textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" <?= (($product['is_active'] ?? 1) ? 'checked' : '') ?>>
                                <label class="form-check-label" for="is_active">Active</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Update' : 'Create' ?> Product</button>
                        <a href="<?= base_url('/products') ?>" class="btn btn-outline-secondary">Cancel</a>
                        <?php if ($isEdit): ?>
                        <a href="<?= base_url('/products/' . $product['id'] . '/bom') ?>" class="btn btn-outline-info ms-auto"><i class="bi bi-diagram-3 me-1"></i>Manage BOM</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addCategoryModal" tabindex="-1" data-store-url="<?= base_url('/products/categories/store') ?>">
    <div class="modal-dialog">
        <div class="modal-content bg-dark border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title">Add Product Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addCategoryForm">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" class="form-control">
                    </div>
                </form>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveCategoryBtn">Save Category</button>
            </div>
        </div>
    </div>
</div>
<?php clear_old_input(); ?>
