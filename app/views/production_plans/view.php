<?php $sc=['draft'=>'secondary','approved'=>'primary','in_progress'=>'warning','completed'=>'success']; $can=\App\Core\Auth::can('production_plans.manage'); ?>
<div class="page-header d-flex justify-content-between mb-4">
    <div><h1 class="page-title"><?= e($plan['plan_number']) ?></h1>
    <span class="badge bg-<?= $sc[$plan['status']]??'secondary' ?>"><?= e($plan['status']) ?></span></div>
    <div class="d-flex gap-2">
        <?php if($can && $plan['status']==='draft'): ?>
        <a href="<?= base_url('/production-plans/'.$plan['id'].'/edit') ?>" class="btn btn-outline-light">Edit</a>
        <button class="btn btn-primary btn-plan-approve" data-url="<?= base_url('/production-plans/'.$plan['id'].'/approve') ?>">Approve</button>
        <?php endif; ?>
        <?php if(\App\Core\Auth::can('production_orders.manage')): ?>
        <a href="<?= base_url('/production-orders/create') ?>" class="btn btn-success">New Order</a>
        <?php endif; ?>
        <a href="<?= base_url('/production-plans') ?>" class="btn btn-outline-secondary">Back</a>
    </div>
</div>
<div class="card card-panel"><div class="card-body p-0">
<table class="table mb-0"><thead><tr><th>Product</th><th class="text-end">Planned</th><th class="text-end">Produced</th><th class="text-end">Remaining</th></tr></thead><tbody>
<?php foreach($plan['items'] as $ln): $rem=(float)$ln['planned_qty']-(float)$ln['produced_qty']; ?>
<tr><td><code><?= e($ln['sku']) ?></code> <?= e($ln['product_name']) ?></td>
<td class="text-end"><?= number_format((float)$ln['planned_qty'],0) ?></td>
<td class="text-end"><?= number_format((float)$ln['produced_qty'],0) ?></td>
<td class="text-end"><?= number_format(max(0,$rem),0) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
