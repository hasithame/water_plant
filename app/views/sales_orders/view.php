<?php
$sc=['draft'=>'secondary','confirmed'=>'primary','partial_invoiced'=>'warning','invoiced'=>'success','cancelled'=>'danger'];
$can=\App\Core\Auth::can('sales_orders.manage');
$canInv=\App\Core\Auth::can('invoices.manage');
?>
<div class="page-header d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div><h1 class="page-title"><?= e($order['order_number']) ?></h1>
    <span class="badge bg-<?= $sc[$order['status']]??'secondary' ?>"><?= ucfirst(str_replace('_',' ',$order['status'])) ?></span></div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if($canInv && in_array($order['status'],['confirmed','partial_invoiced'],true)): ?>
        <a href="<?= base_url('/invoices/create?so_id='.$order['id']) ?>" class="btn btn-success"><i class="bi bi-file-earmark-text me-1"></i>Create Invoice</a>
        <?php endif; ?>
        <?php if($can && $order['status']==='draft'): ?>
        <a href="<?= base_url('/sales-orders/'.$order['id'].'/edit') ?>" class="btn btn-outline-light">Edit</a>
        <button class="btn btn-primary btn-so-confirm" data-url="<?= base_url('/sales-orders/'.$order['id'].'/confirm') ?>">Confirm</button>
        <button class="btn btn-outline-danger btn-delete-record" data-url="<?= base_url('/sales-orders/'.$order['id'].'/delete') ?>"><i class="bi bi-trash"></i></button>
        <?php endif; ?>
        <?php if($can && in_array($order['status'],['draft','confirmed'],true)): ?>
        <button class="btn btn-outline-warning btn-po-cancel" data-url="<?= base_url('/sales-orders/'.$order['id'].'/cancel') ?>">Cancel</button>
        <?php endif; ?>
        <a href="<?= base_url('/sales-orders') ?>" class="btn btn-outline-secondary">Back</a>
    </div>
</div>
<div class="row g-4"><div class="col-md-4"><div class="card card-panel"><div class="card-body small">
    <p><strong>Customer:</strong> <?= e($order['customer_name']) ?></p>
    <p><strong>Warehouse:</strong> <?= e($order['warehouse_name']) ?></p>
    <p><strong>Date:</strong> <?= format_date($order['order_date']) ?></p>
    <p><strong>Total:</strong> <?= format_money($order['total_amount']) ?></p>
</div></div></div>
<div class="col-md-8"><div class="card card-panel"><div class="card-body p-0"><table class="table mb-0"><thead><tr><th>Product</th><th class="text-end">Qty</th><th class="text-end">Invoiced</th><th class="text-end">Price</th><th class="text-end">Line</th></tr></thead><tbody>
<?php foreach($order['items'] as $ln): ?>
<tr><td><code><?= e($ln['sku']) ?></code> <?= e($ln['product_name']) ?></td>
<td class="text-end"><?= number_format((float)$ln['quantity'],0) ?></td>
<td class="text-end"><?= number_format((float)$ln['invoiced_qty'],0) ?></td>
<td class="text-end"><?= format_money($ln['unit_price']) ?></td>
<td class="text-end"><?= format_money($ln['line_total']) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div></div></div></div>
