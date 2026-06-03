<div class="table-responsive">
    <table class="table table-hover data-table mb-0">
        <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Last Login</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($users)): ?>
            <tr><td colspan="7" class="text-center text-muted py-5">No users found</td></tr>
            <?php else: ?>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['employee_code'] ?? '-') ?></td>
                    <td><strong><?= e($u['full_name']) ?></strong></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge bg-primary-subtle"><?= e($u['role_name']) ?></span></td>
                    <td>
                        <?php
                        $statusClass = match ($u['status']) {
                            'active' => 'success',
                            'locked' => 'danger',
                            default => 'secondary',
                        };
                        ?>
                        <span class="badge bg-<?= $statusClass ?>"><?= e(ucfirst($u['status'])) ?></span>
                    </td>
                    <td class="text-muted small"><?= format_date($u['last_login_at'], 'd M Y H:i') ?></td>
                    <td class="text-end">
                        <?php if (\App\Core\Auth::can('users.edit')): ?>
                        <a href="<?= base_url('/users/' . $u['id'] . '/edit') ?>" class="btn btn-sm btn-outline-light" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                        <?php if (\App\Core\Auth::can('users.delete') && (int)$u['id'] !== \App\Core\Auth::id()): ?>
                        <button type="button" class="btn btn-sm btn-outline-danger btn-delete-user" data-url="<?= base_url('/users/' . $u['id'] . '/delete') ?>" title="Delete"><i class="bi bi-trash"></i></button>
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
            <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($filters['search'] ?? '') ?>&role_id=<?= urlencode((string)($filters['role_id'] ?? '')) ?>&status=<?= urlencode($filters['status'] ?? '') ?>"><?= $i ?></a>
        </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>
