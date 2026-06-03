<?php $sc=['draft'=>'secondary','posted'=>'success','cancelled'=>'danger']; $can=\App\Core\Auth::can('sales_returns.manage'); ?>
<div class="page-header d-flex justify-content-between mb-4">
    <div><h1 class="page-title"><?= e($return['return_number']) ?></h1>
    <span class="badge bg-<?= $sc[$return['status']]??'secondary' ?>"><?= ucfirst($return['status']) ?></span></div>
    <div class="d-flex gap-2">
        <?php if($can && $return['status']==='draft'): ?>
        <a href="<?= base_url('/sales-returns/'.$return['id'].'/edit') ?>" class="btn btn-outline-light">Edit</a>
        <button class="btn btn-success btn-return-post" data-url="<?= base_url('/sales-returns/'.$return['id'].'/post') ?>">Post Return</button>
        <button class="btn btn-outline-danger btn-delete-record" data-url="<?= base_url('/sales-returns/'.$return['id'].'/delete') ?>"><i class="bi bi-trash"></i></button>
        <?php endif; ?>
        <?php if($return['stock_transaction_id']): ?>
        <a href="<?= base_url('/stock-transactions/'.$return['stock_transaction_id']) ?>" class="btn btn-outline-info btn-sm">Stock Txn</a>
        <?php endif; ?>
        <a href="<?= base_url('/sales-returns') ?>" class="btn btn-outline-secondary">Back</a>
    </div>
</div>
<div class="row g-4"><div class="col-md-4"><div class="card card-panel"><div class="card-body small">
    <p><strong>Invoice:</strong> <a href="<?= base_url('/invoices/'.$return['invoice_id']) ?>"><?= e($return['invoice_number']) ?></a></p>
    <p><strong>Customer:</strong> <?= e($return['customer_name']) ?></p>
    <p><strong>Warehouse:</strong> <?= e($return['warehouse_name']) ?></p>
    <p><strong>Date:</strong> <?= format_date($return['return_date']) ?></p>
    <p><strong>Total:</strong> <?= format_money($return['total_amount']) ?></p>
    <p><strong>Reason:</strong> <?= e($return['reason'] ?? '—') ?></p>
</div></div></div>
<div class="col-md-8"><div class="card card-panel"><div class="card-body p-0"><table class="table mb-0"><thead><tr>
    <th>Product</th><th class="text-end">Qty</th><th class="text-end">Price</th><th class="text-end">Line</th>
</tr></thead><tbody>
<?php foreach($return['items'] as $ln): ?>
<tr><td><code><?= e($ln['sku']) ?></code> <?= e($ln['product_name']) ?></td>
<td class="text-end"><?= number_format((float)$ln['quantity'],0) ?></td>
<td class="text-end"><?= format_money($ln['unit_price']) ?></td>
<td class="text-end"><?= format_money($ln['line_total']) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div></div></div></div>
