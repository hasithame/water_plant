<div class="table-responsive">
    <table class="table table-hover data-table mb-0">
        <thead>
            <tr>
                <th>SKU</th>
                <th>Product Name</th>
                <th>Category</th>
                <th>Size (ml)</th>
                <th>Pack</th>
                <th>Unit</th>
                <th class="text-end">Cost</th>
                <th class="text-end">Selling</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($products)): ?>
            <tr><td colspan="10" class="text-center text-muted py-5">No products found</td></tr>
            <?php else: ?>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td><code><?= e($p['sku']) ?></code></td>
                    <td><strong><?= e($p['name']) ?></strong></td>
                    <td><?= e($p['category_name'] ?? '—') ?></td>
                    <td><?= $p['bottle_size_ml'] ? e((string) $p['bottle_size_ml']) : '—' ?></td>
                    <td><?= (int) $p['pack_size'] ?></td>
                    <td><?= e($p['unit_code']) ?></td>
                    <td class="text-end"><?= format_money($p['cost_price']) ?></td>
                    <td class="text-end"><?= format_money($p['selling_price']) ?></td>
                    <td>
                        <span class="badge bg-<?= $p['is_active'] ? 'success' : 'secondary' ?>"><?= $p['is_active'] ? 'Active' : 'Inactive' ?></span>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="<?= base_url('/products/' . $p['id'] . '/bom') ?>" class="btn btn-sm btn-outline-info" title="BOM"><i class="bi bi-diagram-3"></i></a>
                        <?php if (\App\Core\Auth::can('products.manage')): ?>
                        <a href="<?= base_url('/products/' . $p['id'] . '/edit') ?>" class="btn btn-sm btn-outline-light" title="Edit"><i class="bi bi-pencil"></i></a>
                        <button type="button" class="btn btn-sm btn-outline-danger btn-delete-record" data-url="<?= base_url('/products/' . $p['id'] . '/delete') ?>" title="Delete"><i class="bi bi-trash"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php if (!empty($pagination) && $pagination['total_pages'] > 1): ?>
<nav class="p-3 border-top border-secondary">
    <ul class="pagination pagination-sm justify-content-center mb-0">
        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
        <li class="page-item <?= $i === $pagination['current_page'] ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($filters['search'] ?? '') ?>&category_id=<?= urlencode((string)($filters['category_id'] ?? '')) ?>&is_active=<?= urlencode((string)($filters['is_active'] ?? '')) ?>"><?= $i ?></a>
        </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>
