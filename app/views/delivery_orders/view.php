<?php
$sc = ['pending'=>'secondary','assigned'=>'info','in_transit'=>'warning','delivered'=>'success','cancelled'=>'danger'];
$can = \App\Core\Auth::can('delivery_orders.manage');
$o = $order;
?>
<div class="page-header d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title"><?= e($o['delivery_number']) ?></h1>
        <span class="badge bg-<?= $sc[$o['status']]??'secondary' ?>"><?= ucfirst(str_replace('_',' ',$o['status'])) ?></span>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if($can && $o['status']==='pending'): ?>
        <a href="<?= base_url('/delivery-orders/'.$o['id'].'/edit') ?>" class="btn btn-outline-light">Edit</a>
        <button class="btn btn-outline-danger btn-delete-record" data-url="<?= base_url('/delivery-orders/'.$o['id'].'/delete') ?>"><i class="bi bi-trash"></i></button>
        <?php endif; ?>
        <?php if($can && in_array($o['status'],['pending','assigned','in_transit'],true)): ?>
        <button class="btn btn-outline-warning btn-po-cancel" data-url="<?= base_url('/delivery-orders/'.$o['id'].'/cancel') ?>">Cancel</button>
        <?php endif; ?>
        <a href="<?= base_url('/delivery-orders') ?>" class="btn btn-outline-secondary">Back</a>
    </div>
</div>
<div class="row g-4">
<div class="col-lg-4">
    <div class="card card-panel mb-4"><div class="card-body small">
        <h6 class="text-muted mb-3">Shipment</h6>
        <p><strong>Invoice:</strong> <a href="<?= base_url('/invoices/'.$o['invoice_id']) ?>"><?= e($o['invoice_number']) ?></a></p>
        <p><strong>Customer:</strong> <?= e($o['customer_name']) ?></p>
        <p><strong>Phone:</strong> <?= e($o['customer_phone']??'—') ?></p>
        <p><strong>Address:</strong> <?= e($o['customer_address']??'—') ?></p>
        <p><strong>Warehouse:</strong> <?= e($o['warehouse_name']) ?></p>
        <p><strong>Scheduled:</strong> <?= format_date($o['scheduled_date']) ?></p>
        <?php if($o['delivered_date']): ?><p><strong>Delivered:</strong> <?= format_date($o['delivered_date']) ?></p><?php endif; ?>
        <p><strong>Route:</strong> <?= e($o['route_name'] ?? '—') ?></p>
        <p><strong>Vehicle:</strong> <?= e($o['vehicle_reg'] ?? '—') ?></p>
        <?php if($o['driver_name']): ?><p><strong>Driver:</strong> <?= e($o['driver_name']) ?> <?= e($o['driver_phone']??'') ?></p><?php endif; ?>
        <?php if($o['driver_notes']): ?><p class="text-muted mt-2"><?= e($o['driver_notes']) ?></p><?php endif; ?>
    </div></div>

    <?php if($can && $o['status']==='pending'): ?>
    <div class="card card-panel"><div class="card-header"><h6 class="mb-0">Assign Route & Vehicle</h6></div>
    <div class="card-body">
        <form id="assignForm" method="POST" action="<?= base_url('/delivery-orders/'.$o['id'].'/assign') ?>"><?= csrf_field() ?>
        <div class="mb-2"><select name="route_id" class="form-select form-select-sm" required>
            <option value="">Route</option><?php foreach($routes as $r): ?>
            <option value="<?= (int)$r['id'] ?>" <?= (int)($o['route_id']??0)===(int)$r['id']?'selected':'' ?>><?= e($r['name']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="mb-2"><select name="vehicle_id" class="form-select form-select-sm" required>
            <option value="">Vehicle</option><?php foreach($vehicles as $v): ?>
            <option value="<?= (int)$v['id'] ?>" <?= (int)($o['vehicle_id']??0)===(int)$v['id']?'selected':'' ?>><?= e($v['registration_no']) ?></option><?php endforeach; ?>
        </select></div>
        <button type="submit" class="btn btn-primary btn-sm w-100">Assign & Confirm</button>
        </form>
    </div></div>
    <?php endif; ?>

    <?php if($can && $o['status']==='assigned'): ?>
    <button class="btn btn-warning w-100 btn-delivery-dispatch" data-url="<?= base_url('/delivery-orders/'.$o['id'].'/dispatch') ?>"><i class="bi bi-truck me-1"></i>Mark In Transit</button>
    <?php endif; ?>
</div>

<div class="col-lg-8">
    <div class="card card-panel"><div class="card-header"><h5 class="mb-0">Delivery Items</h5></div>
    <div class="card-body p-0">
    <?php if($can && $o['status']==='in_transit'): ?>
    <form id="deliverForm" method="POST" action="<?= base_url('/delivery-orders/'.$o['id'].'/deliver') ?>"><?= csrf_field() ?>
    <div class="p-3 border-bottom"><label class="form-label">Delivered Date</label>
    <input type="date" name="delivered_date" class="form-control" value="<?= date('Y-m-d') ?>" style="max-width:200px"></div>
    <?php endif; ?>
    <table class="table mb-0"><thead><tr><th>Product</th><th class="text-end">Ordered</th><th class="text-end">Delivered</th></tr></thead><tbody>
    <?php foreach($o['items'] as $ln): ?>
    <tr>
        <td><code><?= e($ln['sku']) ?></code> <?= e($ln['product_name']) ?></td>
        <td class="text-end"><?= number_format((float)$ln['quantity'],0) ?> <?= e($ln['unit_code']??'') ?></td>
        <td class="text-end">
            <?php if($can && $o['status']==='in_transit'): ?>
            <input type="number" name="delivered[<?= (int)$ln['id'] ?>]" class="form-control form-control-sm text-end" style="max-width:100px;margin-left:auto"
                   min="0" max="<?= e((string)$ln['quantity']) ?>" step="1" value="<?= e((string)$ln['quantity']) ?>" required>
            <?php else: ?>
            <?= number_format((float)$ln['delivered_qty'],0) ?>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody></table>
    <?php if($can && $o['status']==='in_transit'): ?>
    <div class="p-3"><button type="submit" class="btn btn-success"><i class="bi bi-check2-circle me-1"></i>Complete Delivery</button></div>
    </form>
    <?php endif; ?>
    </div></div>
</div>
</div>
