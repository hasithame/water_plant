<?php
$sc = ['pending'=>'secondary','assigned'=>'info','in_transit'=>'warning','delivered'=>'success','cancelled'=>'danger'];
?>
<div class="page-header d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title">Delivery Orders</h1>
        <p class="page-subtitle text-muted mb-0">Ship posted invoices to customers via routes and vehicles</p>
    </div>
    <?php if (\App\Core\Auth::can('delivery_orders.manage')): ?>
    <a href="<?= base_url('/delivery-orders/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Delivery</a>
    <?php endif; ?>
</div>
<div class="card card-panel mb-4"><div class="card-body">
<form class="row g-3 align-items-end" method="GET">
    <div class="col-md-4"><label class="form-label">Search</label><input type="text" name="search" class="form-control" value="<?= e($filters['search']??'') ?>"></div>
    <div class="col-md-3"><label class="form-label">Route</label><select name="route_id" class="form-select"><option value="">All</option>
    <?php foreach($routes as $r): ?><option value="<?= (int)$r['id'] ?>" <?= ($filters['route_id']??'')==$r['id']?'selected':'' ?>><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select"><option value="">All</option>
    <?php foreach(array_keys($sc) as $st): ?><option value="<?= $st ?>" <?= ($filters['status']??'')===$st?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$st)) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><button class="btn btn-outline-light me-2">Filter</button><a href="<?= base_url('/delivery-orders') ?>" class="btn btn-outline-secondary">Reset</a></div>
</form></div></div>
<div class="card card-panel"><div class="card-body p-0">
<table class="table table-hover mb-0"><thead><tr>
    <th>Delivery #</th><th>Invoice</th><th>Customer</th><th>Scheduled</th><th>Route</th><th>Vehicle</th><th>Status</th><th></th>
</tr></thead><tbody>
<?php if(empty($items)): ?><tr><td colspan="8" class="text-center text-muted py-5">No delivery orders</td></tr>
<?php else: foreach($items as $row): ?>
<tr>
    <td><a href="<?= base_url('/delivery-orders/'.$row['id']) ?>"><code><?= e($row['delivery_number']) ?></code></a></td>
    <td><code><?= e($row['invoice_number']) ?></code></td>
    <td><?= e($row['customer_name']) ?></td>
    <td><?= format_date($row['scheduled_date']) ?></td>
    <td><?= e($row['route_name'] ?? '—') ?></td>
    <td><?= e($row['vehicle_reg'] ?? '—') ?></td>
    <td><span class="badge bg-<?= $sc[$row['status']]??'secondary' ?>"><?= ucfirst(str_replace('_',' ',$row['status'])) ?></span></td>
    <td class="text-end"><a href="<?= base_url('/delivery-orders/'.$row['id']) ?>" class="btn btn-sm btn-outline-light"><i class="bi bi-eye"></i></a></td>
</tr>
<?php endforeach; endif; ?>
</tbody></table>
<?php require dirname(__DIR__).'/partials/_pagination.php'; ?>
</div></div>
