<?php $t = $data['totals']; ?>
<div class="page-header mb-4">
    <h1 class="page-title">Inventory Valuation</h1>
</div>
<form class="row g-3 align-items-end mb-4" method="GET">
    <div class="col-md-4"><label class="form-label">Warehouse</label>
    <select name="warehouse_id" class="form-select"><option value="">All warehouses</option>
    <?php foreach($warehouses as $w): ?>
    <option value="<?= (int)$w['id'] ?>" <?= $warehouse_id===(int)$w['id']?'selected':'' ?>><?= e($w['name']) ?></option>
    <?php endforeach; ?></select></div>
    <div class="col-md-3"><button class="btn btn-primary">Run Report</button></div>
</form>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card card-panel"><div class="card-body"><div class="text-muted small">Raw Materials</div><div class="h4 mb-0"><?= format_money($t['raw_material']??0) ?></div></div></div></div>
    <div class="col-md-4"><div class="card card-panel"><div class="card-body"><div class="text-muted small">Finished Goods</div><div class="h4 mb-0"><?= format_money($t['product']??0) ?></div></div></div></div>
    <div class="col-md-4"><div class="card card-panel"><div class="card-body"><div class="text-muted small">Total Value</div><div class="h4 mb-0 text-primary"><?= format_money($t['grand']??0) ?></div></div></div></div>
</div>
<div class="card card-panel"><div class="card-body p-0"><table class="table mb-0"><thead><tr>
    <th>Warehouse</th><th>Type</th><th>Item</th><th class="text-end">Qty</th><th class="text-end">Avg Cost</th><th class="text-end">Value</th>
</tr></thead><tbody>
<?php if(empty($data['lines'])): ?><tr><td colspan="6" class="text-center text-muted py-4">No stock on hand</td></tr>
<?php else: foreach($data['lines'] as $row): ?>
<tr>
    <td><?= e($row['warehouse_name']) ?></td>
    <td><?= $row['item_type']==='raw_material'?'Raw':'FG' ?></td>
    <td><code><?= e($row['item_code']) ?></code> <?= e($row['item_name']) ?></td>
    <td class="text-end"><?= number_format((float)$row['quantity_on_hand'],2) ?></td>
    <td class="text-end"><?= format_money($row['avg_cost']) ?></td>
    <td class="text-end"><?= format_money($row['line_value']) ?></td>
</tr>
<?php endforeach; endif; ?>
</tbody></table></div></div>
