<?php $sc = ['draft'=>'secondary','approved'=>'primary','in_progress'=>'warning','completed'=>'success','cancelled'=>'danger']; ?>
<div class="page-header d-flex justify-content-between mb-4">
    <div><h1 class="page-title">Production Plans</h1><p class="text-muted mb-0">Plan finished goods output by period</p></div>
    <?php if (\App\Core\Auth::can('production_plans.manage')): ?>
    <a href="<?= base_url('/production-plans/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Plan</a>
    <?php endif; ?>
</div>
<div class="card card-panel mb-4"><div class="card-body">
<form class="row g-3 align-items-end" method="GET">
    <div class="col-md-4"><input type="text" name="search" class="form-control" placeholder="Plan number..." value="<?= e($filters['search'] ?? '') ?>"></div>
    <div class="col-md-3"><select name="status" class="form-select"><option value="">All status</option>
        <?php foreach ($sc as $k=>$v): ?><option value="<?= $k ?>" <?= ($filters['status']??'')===$k?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$k)) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-3"><button class="btn btn-outline-light">Filter</button> <a href="<?= base_url('/production-plans') ?>" class="btn btn-outline-secondary">Reset</a></div>
</form></div></div>
<div class="card card-panel"><div class="card-body p-0">
<table class="table data-table mb-0"><thead><tr><th>Plan #</th><th>Date</th><th>Period</th><th>Status</th><th></th></tr></thead><tbody>
<?php if(empty($items)): ?><tr><td colspan="5" class="text-center py-5 text-muted">No plans</td></tr>
<?php else: foreach($items as $r): ?>
<tr>
    <td><a href="<?= base_url('/production-plans/'.$r['id']) ?>"><code><?= e($r['plan_number']) ?></code></a></td>
    <td><?= format_date($r['plan_date']) ?></td>
    <td><?= format_date($r['period_start']) ?> — <?= format_date($r['period_end']) ?></td>
    <td><span class="badge bg-<?= $sc[$r['status']]??'secondary' ?>"><?= e($r['status']) ?></span></td>
    <td class="text-end"><a href="<?= base_url('/production-plans/'.$r['id']) ?>" class="btn btn-sm btn-outline-light"><i class="bi bi-eye"></i></a></td>
</tr>
<?php endforeach; endif; ?>
</tbody></table>
<?php require dirname(__DIR__).'/partials/_pagination.php'; ?>
</div></div>
