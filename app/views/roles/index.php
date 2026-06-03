<div class="page-header d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title">Roles & Permissions</h1>
        <p class="page-subtitle text-muted mb-0">Control what each role can access in the system</p>
    </div>
    <?php if (\App\Core\Auth::can('roles.manage')): ?>
    <a href="<?= base_url('/roles/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Role</a>
    <?php endif; ?>
</div>
<div class="card card-panel mb-4"><div class="card-body">
<form class="row g-3 align-items-end" method="GET">
    <div class="col-md-6"><label class="form-label">Search</label>
    <input type="text" name="search" class="form-control" value="<?= e($filters['search']??'') ?>" placeholder="Name or slug"></div>
    <div class="col-md-3"><button class="btn btn-outline-light">Filter</button>
    <a href="<?= base_url('/roles') ?>" class="btn btn-outline-secondary ms-1">Reset</a></div>
</form></div></div>
<div class="card card-panel"><div class="card-body p-0">
<table class="table table-hover mb-0"><thead><tr>
    <th>Role</th><th>Slug</th><th class="text-end">Users</th><th class="text-end">Permissions</th><th>Type</th><th></th>
</tr></thead><tbody>
<?php if(empty($items)): ?><tr><td colspan="6" class="text-center text-muted py-5">No roles</td></tr>
<?php else: foreach($items as $row): ?>
<tr>
    <td>
        <strong><?= e($row['name']) ?></strong>
        <?php if($row['description']): ?><br><small class="text-muted"><?= e($row['description']) ?></small><?php endif; ?>
    </td>
    <td><code><?= e($row['slug']) ?></code></td>
    <td class="text-end"><?= (int)$row['user_count'] ?></td>
    <td class="text-end"><?= (int)$row['permission_count'] ?></td>
    <td><?= (int)$row['is_system'] ? '<span class="badge bg-info">System</span>' : '<span class="badge bg-secondary">Custom</span>' ?></td>
    <td class="text-end">
        <a href="<?= base_url('/roles/'.$row['id'].'/edit') ?>" class="btn btn-sm btn-outline-light"><i class="bi bi-shield-lock"></i></a>
        <?php if(\App\Core\Auth::can('roles.manage') && !(int)$row['is_system'] && (int)$row['user_count']===0): ?>
        <button class="btn btn-sm btn-outline-danger btn-delete-record" data-url="<?= base_url('/roles/'.$row['id'].'/delete') ?>"><i class="bi bi-trash"></i></button>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; endif; ?>
</tbody></table>
<?php require dirname(__DIR__).'/partials/_pagination.php'; ?>
</div></div>
