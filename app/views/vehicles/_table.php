<?php
$base = '/vehicles';
$canManage = \App\Core\Auth::can('vehicles.manage');
$statusColors = ['available' => 'success', 'in_use' => 'warning', 'maintenance' => 'info', 'inactive' => 'secondary'];
?>
<div class="table-responsive">
    <table class="table table-hover data-table mb-0">
        <thead><tr>
            <th>Registration</th><th>Make / Model</th><th>Driver</th><th>Route</th>
            <th class="text-end">Capacity (L)</th><th>Status</th><th class="text-end">Actions</th>
        </tr></thead>
        <tbody>
        <?php if (empty($items)): ?>
            <tr><td colspan="7" class="text-center text-muted py-5">No vehicles found</td></tr>
        <?php else: foreach ($items as $row): ?>
            <tr>
                <td><code><?= e($row['registration_no']) ?></code></td>
                <td><?= e($row['make_model'] ?? '—') ?></td>
                <td><?= e($row['driver_name'] ?? '—') ?><?php if ($row['driver_phone']): ?><br><small class="text-muted"><?= e($row['driver_phone']) ?></small><?php endif; ?></td>
                <td><?= e($row['route_name'] ?? '—') ?></td>
                <td class="text-end"><?= $row['capacity_liters'] ? number_format((float) $row['capacity_liters'], 0) : '—' ?></td>
                <td><span class="badge bg-<?= $statusColors[$row['status']] ?? 'secondary' ?>"><?= ucfirst(str_replace('_', ' ', $row['status'])) ?></span></td>
                <td class="text-end text-nowrap">
                    <?php if ($canManage): ?>
                    <a href="<?= base_url($base . '/' . $row['id'] . '/edit') ?>" class="btn btn-sm btn-outline-light"><i class="bi bi-pencil"></i></a>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-delete-record" data-url="<?= base_url($base . '/' . $row['id'] . '/delete') ?>" data-confirm="Deactivate this vehicle?"><i class="bi bi-slash-circle"></i></button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
<?php require dirname(__DIR__) . '/partials/_pagination.php'; ?>
