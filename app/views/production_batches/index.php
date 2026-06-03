<?php $sc=['draft'=>'secondary','in_progress'=>'warning','completed'=>'success','cancelled'=>'danger']; ?>
<div class="page-header d-flex justify-content-between mb-4">
    <div><h1 class="page-title">Batch Production</h1><p class="text-muted mb-0">Complete batches to consume materials &amp; add finished goods</p></div>
    <?php if(\App\Core\Auth::can('batches.manage')): ?>
    <a href="<?= base_url('/production-batches/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Batch</a>
    <?php endif; ?>
</div>
<div class="card card-panel mb-4"><div class="card-body">
<form class="row g-3" method="GET"><div class="col-md-4"><input name="search" class="form-control" value="<?= e($filters['search']??'') ?>" placeholder="Batch #, order..."></div>
<div class="col-md-3"><select name="status" class="form-select"><option value="">All</option>
<?php foreach($sc as $k=>$v): ?><option value="<?= $k ?>" <?= ($filters['status']??'')===$k?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$k)) ?></option><?php endforeach; ?>
</select></div><div class="col-md-2"><button class="btn btn-outline-light">Filter</button></div></form></div></div>
<div class="card card-panel"><div class="card-body p-0">
<table class="table data-table mb-0"><thead><tr><th>Batch</th><th>PO</th><th>Product</th><th>Date</th><th class="text-end">Qty</th><th>Status</th><th></th></tr></thead><tbody>
<?php if(empty($items)): ?><tr><td colspan="7" class="text-center py-5 text-muted">No batches</td></tr>
<?php else: foreach($items as $r): ?>
<tr>
    <td><code><?= e($r['batch_number']) ?></code></td>
    <td><?= e($r['order_number']) ?></td>
    <td><?= e($r['product_name']) ?></td>
    <td><?= format_date($r['batch_date']) ?></td>
    <td class="text-end"><?= number_format((float)($r['actual_qty']?:$r['planned_qty']),0) ?></td>
    <td><span class="badge bg-<?= $sc[$r['status']]??'secondary' ?>"><?= e($r['status']) ?></span></td>
    <td class="text-end"><a href="<?= base_url('/production-batches/'.$r['id']) ?>" class="btn btn-sm btn-outline-light"><i class="bi bi-eye"></i></a></td>
</tr>
<?php endforeach; endif; ?>
</tbody></table>
<?php require dirname(__DIR__).'/partials/_pagination.php'; ?>
</div></div>
