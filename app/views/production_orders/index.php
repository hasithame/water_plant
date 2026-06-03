<?php $sc=['draft'=>'secondary','scheduled'=>'info','in_progress'=>'warning','completed'=>'success','cancelled'=>'danger']; ?>
<div class="page-header d-flex justify-content-between mb-4">
    <div><h1 class="page-title">Production Orders</h1></div>
    <?php if(\App\Core\Auth::can('production_orders.manage')): ?>
    <a href="<?= base_url('/production-orders/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Order</a>
    <?php endif; ?>
</div>
<div class="card card-panel mb-4"><div class="card-body">
<form class="row g-3 align-items-end" method="GET">
    <div class="col-md-5"><input name="search" class="form-control" placeholder="Order #, product..." value="<?= e($filters['search']??'') ?>"></div>
    <div class="col-md-3"><select name="status" class="form-select"><option value="">All</option>
    <?php foreach($sc as $k=>$v): ?><option value="<?= $k ?>" <?= ($filters['status']??'')===$k?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$k)) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-4"><button class="btn btn-outline-light">Filter</button></div>
</form></div></div>
<div class="card card-panel"><div class="card-body p-0">
<table class="table data-table mb-0"><thead><tr><th>Order #</th><th>Product</th><th class="text-end">Planned</th><th class="text-end">Produced</th><th>Status</th><th></th></tr></thead><tbody>
<?php if(empty($items)): ?><tr><td colspan="6" class="text-center py-5 text-muted">No orders</td></tr>
<?php else: foreach($items as $r): ?>
<tr>
    <td><a href="<?= base_url('/production-orders/'.$r['id']) ?>"><code><?= e($r['order_number']) ?></code></a></td>
    <td><?= e($r['product_name']) ?></td>
    <td class="text-end"><?= number_format((float)$r['planned_qty'],0) ?></td>
    <td class="text-end"><?= number_format((float)$r['produced_qty'],0) ?></td>
    <td><span class="badge bg-<?= $sc[$r['status']]??'secondary' ?>"><?= e($r['status']) ?></span></td>
    <td class="text-end"><a href="<?= base_url('/production-orders/'.$r['id']) ?>" class="btn btn-sm btn-outline-light"><i class="bi bi-eye"></i></a></td>
</tr>
<?php endforeach; endif; ?>
</tbody></table>
<?php require dirname(__DIR__).'/partials/_pagination.php'; ?>
</div></div>
