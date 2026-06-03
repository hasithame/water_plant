<?php
$sc=['draft'=>'secondary','posted'=>'primary','partial_paid'=>'warning','paid'=>'success','cancelled'=>'danger'];
$can=\App\Core\Auth::can('invoices.manage');
$canRet=\App\Core\Auth::can('sales_returns.manage');
?>
<div class="page-header d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div><h1 class="page-title"><?= e($invoice['invoice_number']) ?></h1>
    <span class="badge bg-<?= $sc[$invoice['status']]??'secondary' ?>"><?= ucfirst(str_replace('_',' ',$invoice['status'])) ?></span>
    <?php if($invoice['stock_transaction_id']): ?><span class="badge bg-info ms-1">Stock Posted</span><?php endif; ?>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if(\App\Core\Auth::can('payments.manage') && (float)$invoice['balance_amount'] > 0): ?>
        <a href="<?= base_url('/payments/create?customer_id='.$invoice['customer_id']) ?>" class="btn btn-outline-success"><i class="bi bi-cash-coin me-1"></i>Record Payment</a>
        <?php endif; ?>
        <?php if(\App\Core\Auth::can('delivery_orders.manage') && in_array($invoice['status'],['posted','partial_paid','paid'],true)): ?>
        <a href="<?= base_url('/delivery-orders/create?invoice_id='.$invoice['id']) ?>" class="btn btn-outline-info"><i class="bi bi-truck me-1"></i>Schedule Delivery</a>
        <?php endif; ?>
        <?php if($canRet && in_array($invoice['status'],['posted','partial_paid'],true)): ?>
        <a href="<?= base_url('/sales-returns/create?invoice_id='.$invoice['id']) ?>" class="btn btn-outline-warning">Return</a>
        <?php endif; ?>
        <?php if($can && $invoice['status']==='draft'): ?>
        <a href="<?= base_url('/invoices/'.$invoice['id'].'/edit') ?>" class="btn btn-outline-light">Edit</a>
        <button class="btn btn-success btn-invoice-post" data-url="<?= base_url('/invoices/'.$invoice['id'].'/post') ?>">Post Invoice</button>
        <button class="btn btn-outline-danger btn-delete-record" data-url="<?= base_url('/invoices/'.$invoice['id'].'/delete') ?>"><i class="bi bi-trash"></i></button>
        <?php endif; ?>
        <?php if($invoice['stock_transaction_id']): ?>
        <a href="<?= base_url('/stock-transactions/'.$invoice['stock_transaction_id']) ?>" class="btn btn-outline-info btn-sm">Stock Txn</a>
        <?php endif; ?>
        <a href="<?= base_url('/invoices') ?>" class="btn btn-outline-secondary">Back</a>
    </div>
</div>
<div class="row g-4"><div class="col-md-4"><div class="card card-panel"><div class="card-body small">
    <p><strong>Customer:</strong> <?= e($invoice['customer_name']) ?></p>
    <p><strong>SO:</strong> <?= e($invoice['sales_order_number'] ?? '—') ?></p>
    <p><strong>Warehouse:</strong> <?= e($invoice['warehouse_name']) ?></p>
    <p><strong>Invoice Date:</strong> <?= format_date($invoice['invoice_date']) ?></p>
    <p><strong>Due:</strong> <?= format_date($invoice['due_date']) ?></p>
    <p><strong>Total:</strong> <?= format_money($invoice['total_amount']) ?></p>
    <p><strong>Balance:</strong> <?= format_money($invoice['balance_amount']) ?></p>
    <p><strong>Paid:</strong> <?= format_money($invoice['paid_amount']) ?></p>
</div></div></div>
<div class="col-md-8"><div class="card card-panel"><div class="card-body p-0"><table class="table mb-0"><thead><tr>
    <th>Product</th><th class="text-end">Qty</th><th class="text-end">Price</th><th class="text-end">Line</th>
</tr></thead><tbody>
<?php foreach($invoice['items'] as $ln): ?>
<tr><td><code><?= e($ln['sku']) ?></code> <?= e($ln['product_name']) ?></td>
<td class="text-end"><?= number_format((float)$ln['quantity'],0) ?></td>
<td class="text-end"><?= format_money($ln['unit_price']) ?></td>
<td class="text-end"><?= format_money($ln['line_total']) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div></div></div></div>
