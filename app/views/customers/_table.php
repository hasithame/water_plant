<?php $base = '/customers'; $canManage = \App\Core\Auth::can('customers.manage'); ?>
<div class="table-responsive">
    <table class="table table-hover data-table mb-0">
        <thead><tr>
            <th>Code</th><th>Name</th><th>Route</th><th>Phone</th><th>City</th>
            <th class="text-end">Outstanding</th><th>Status</th><th class="text-end">Actions</th>
        </tr></thead>
        <tbody>
        <?php if (empty($items)): ?>
            <tr><td colspan="8" class="text-center text-muted py-5">No customers found</td></tr>
        <?php else: foreach ($items as $row): ?>
            <tr>
                <td><code><?= e($row['code']) ?></code></td>
                <td><strong><?= e($row['name']) ?></strong></td>
                <td><?= e($row['route_name'] ?? '—') ?></td>
                <td><?= e($row['phone'] ?? '—') ?></td>
                <td><?= e($row['city'] ?? '—') ?></td>
                <td class="text-end text-warning"><?= format_money($row['outstanding_balance']) ?></td>
                <td><span class="badge bg-<?= $row['is_active'] ? 'success' : 'secondary' ?>"><?= $row['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                <td class="text-end text-nowrap">
                    <?php if ($canManage): ?>
                    <a href="<?= base_url($base . '/' . $row['id'] . '/edit') ?>" class="btn btn-sm btn-outline-light"><i class="bi bi-pencil"></i></a>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-delete-record" data-url="<?= base_url($base . '/' . $row['id'] . '/delete') ?>"><i class="bi bi-trash"></i></button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
<?php require dirname(__DIR__) . '/partials/_pagination.php'; ?>
