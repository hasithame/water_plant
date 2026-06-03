<div class="page-header d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title">Audit Trail</h1>
        <p class="page-subtitle text-muted mb-0">System activity log (read-only)</p>
    </div>
    <?php if (\App\Core\Auth::can('reports.view')): ?>
    <a href="<?= base_url('/reports') ?>" class="btn btn-outline-light"><i class="bi bi-graph-up me-1"></i>Reports</a>
    <?php endif; ?>
</div>
<div class="card card-panel mb-4"><div class="card-body">
<form class="row g-3 align-items-end" method="GET">
    <div class="col-md-3"><label class="form-label">Search</label><input type="text" name="search" class="form-control" value="<?= e($filters['search']??'') ?>" placeholder="Module, action, user"></div>
    <div class="col-md-2"><label class="form-label">Module</label><select name="module" class="form-select"><option value="">All</option>
    <?php foreach($modules as $m): ?><option value="<?= e($m) ?>" <?= ($filters['module']??'')===$m?'selected':'' ?>><?= e($m) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label">User</label><select name="user_id" class="form-select"><option value="">All</option>
    <?php foreach($users as $u): ?><option value="<?= (int)$u['id'] ?>" <?= ($filters['user_id']??'')==$u['id']?'selected':'' ?>><?= e($u['full_name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label">From</label><input type="date" name="date_from" class="form-control" value="<?= e($filters['date_from']??'') ?>"></div>
    <div class="col-md-2"><label class="form-label">To</label><input type="date" name="date_to" class="form-control" value="<?= e($filters['date_to']??'') ?>"></div>
    <div class="col-md-1"><button class="btn btn-outline-light w-100">Go</button></div>
</form></div></div>
<div class="card card-panel"><div class="card-body p-0"><table class="table table-hover mb-0"><thead><tr>
    <th>When</th><th>User</th><th>Module</th><th>Action</th><th>Record</th><th>IP</th><th></th>
</tr></thead><tbody>
<?php if(empty($items)): ?><tr><td colspan="7" class="text-center text-muted py-5">No audit entries</td></tr>
<?php else: foreach($items as $row): ?>
<tr>
    <td class="small"><?= format_date($row['created_at'], 'd M Y H:i:s') ?></td>
    <td><?= e($row['user_name'] ?? 'System') ?></td>
    <td><span class="badge bg-secondary"><?= e($row['module']) ?></span></td>
    <td><?= e($row['action']) ?></td>
    <td class="small"><?= e($row['record_type'] ?? '') ?><?= $row['record_id'] ? ' #'.(int)$row['record_id'] : '' ?></td>
    <td class="small text-muted"><?= e($row['ip_address'] ?? '') ?></td>
    <td class="text-end"><a href="<?= base_url('/audit/'.$row['id']) ?>" class="btn btn-sm btn-outline-light"><i class="bi bi-eye"></i></a></td>
</tr>
<?php endforeach; endif; ?>
</tbody></table>
<?php require dirname(__DIR__).'/partials/_pagination.php'; ?>
</div></div>
