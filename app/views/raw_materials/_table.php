<div class="table-responsive">
    <table class="table table-hover data-table mb-0">
        <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Category</th>
                <th>Unit</th>
                <th class="text-end">Cost</th>
                <th class="text-end">Reorder</th>
                <th>Shelf Life</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($materials)): ?>
            <tr><td colspan="9" class="text-center text-muted py-5">No raw materials found</td></tr>
            <?php else: ?>
                <?php foreach ($materials as $m): ?>
                <tr>
                    <td><code><?= e($m['code']) ?></code></td>
                    <td><strong><?= e($m['name']) ?></strong></td>
                    <td><?= e($m['category_name'] ?? '—') ?></td>
                    <td><?= e($m['unit_code']) ?></td>
                    <td class="text-end"><?= format_money($m['cost_price']) ?></td>
                    <td class="text-end"><?= format_money($m['reorder_level']) ?></td>
                    <td><?= $m['shelf_life_days'] ? (int) $m['shelf_life_days'] . ' days' : '—' ?></td>
                    <td>
                        <span class="badge bg-<?= $m['is_active'] ? 'success' : 'secondary' ?>"><?= $m['is_active'] ? 'Active' : 'Inactive' ?></span>
                    </td>
                    <td class="text-end text-nowrap">
                        <?php if (\App\Core\Auth::can('raw_materials.manage')): ?>
                        <a href="<?= base_url('/raw-materials/' . $m['id'] . '/edit') ?>" class="btn btn-sm btn-outline-light" title="Edit"><i class="bi bi-pencil"></i></a>
                        <button type="button" class="btn btn-sm btn-outline-danger btn-delete-record" data-url="<?= base_url('/raw-materials/' . $m['id'] . '/delete') ?>" title="Delete"><i class="bi bi-trash"></i></button>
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
