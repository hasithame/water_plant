<?php $base = '/warehouses'; $canManage = \App\Core\Auth::can('warehouses.manage');
$typeLabels = ['raw' => 'Raw', 'finished' => 'Finished', 'mixed' => 'Mixed'];
$typeColors = ['raw' => 'info', 'finished' => 'success', 'mixed' => 'primary'];
?>
<div class="table-responsive">
    <table class="table table-hover data-table mb-0">
        <thead><tr>
            <th>Code</th><th>Name</th><th>Type</th><th>Manager</th><th>Status</th><th class="text-end">Actions</th>
        </tr></thead>
        <tbody>
        <?php if (empty($items)): ?>
            <tr><td colspan="6" class="text-center text-muted py-5">No warehouses found</td></tr>
        <?php else: foreach ($items as $row): ?>
            <tr>
                <td><code><?= e($row['code']) ?></code></td>
                <td><strong><?= e($row['name']) ?></strong></td>
                <td><span class="badge bg-<?= $typeColors[$row['type']] ?? 'secondary' ?>"><?= $typeLabels[$row['type']] ?? e($row['type']) ?></span></td>
                <td><?= e($row['manager_name'] ?? '—') ?></td>
                <td><span class="badge bg-<?= $row['is_active'] ? 'success' : 'secondary' ?>"><?= $row['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                <td class="text-end text-nowrap">
                    <?php if ($canManage): ?>
                    <a href="<?= base_url($base . '/' . $row['id'] . '/edit') ?>" class="btn btn-sm btn-outline-light"><i class="bi bi-pencil"></i></a>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-delete-record" data-url="<?= base_url($base . '/' . $row['id'] . '/delete') ?>" data-confirm="Deactivate this warehouse?"><i class="bi bi-slash-circle"></i></button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
<?php require dirname(__DIR__) . '/partials/_pagination.php'; ?>
