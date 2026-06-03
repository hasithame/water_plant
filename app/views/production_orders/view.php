<?php $sc=['draft'=>'secondary','scheduled'=>'info','in_progress'=>'warning','completed'=>'success']; ?>
<div class="page-header d-flex justify-content-between mb-4">
    <div><h1 class="page-title"><?= e($order['order_number']) ?></h1>
    <span class="badge bg-<?= $sc[$order['status']]??'secondary' ?>"><?= e($order['status']) ?></span></div>
    <div class="d-flex gap-2">
        <?php if(\App\Core\Auth::can('batches.manage') && in_array($order['status'],['scheduled','in_progress'])): ?>
        <a href="<?= base_url('/production-batches/create?order_id='.$order['id']) ?>" class="btn btn-success"><i class="bi bi-layers me-1"></i>Run Batch</a>
        <?php endif; ?>
        <?php if(\App\Core\Auth::can('production_orders.manage') && $order['status']==='draft'): ?>
        <a href="<?= base_url('/production-orders/'.$order['id'].'/edit') ?>" class="btn btn-outline-light">Edit</a>
        <button class="btn btn-primary btn-po-schedule" data-url="<?= base_url('/production-orders/'.$order['id'].'/schedule') ?>">Schedule</button>
        <?php endif; ?>
        <a href="<?= base_url('/production-orders') ?>" class="btn btn-outline-secondary">Back</a>
    </div>
</div>
<div class="row g-4"><div class="col-md-5"><div class="card card-panel"><div class="card-body small">
    <p><strong>Product:</strong> <?= e($order['product_name']) ?> (<?= e($order['sku']) ?>)</p>
    <p><strong>Plan:</strong> <?= e($order['plan_number'] ?? '—') ?></p>
    <p><strong>Raw WH:</strong> <?= e($order['raw_warehouse_name'] ?? '—') ?></p>
    <p><strong>Finished WH:</strong> <?= e($order['warehouse_name']) ?></p>
    <p><strong>Planned / Produced:</strong> <?= number_format((float)$order['planned_qty'],0) ?> / <?= number_format((float)$order['produced_qty'],0) ?></p>
</div></div></div></div>
