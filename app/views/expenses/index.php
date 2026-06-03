<?php $sc=['draft'=>'secondary','approved'=>'info','paid'=>'success','cancelled'=>'danger']; ?>
<div class="page-header d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div><h1 class="page-title">Expenses</h1><p class="page-subtitle text-muted mb-0">Operating costs by category</p></div>
    <?php if (\App\Core\Auth::can('expenses.manage')): ?>
    <a href="<?= base_url('/expenses/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Expense</a>
    <?php endif; ?>
</div>
<div class="card card-panel mb-4"><div class="card-body"><form class="row g-3 align-items-end" method="GET">
    <div class="col-md-4"><label class="form-label">Search</label><input type="text" name="search" class="form-control" value="<?= e($filters['search']??'') ?>"></div>
    <div class="col-md-3"><label class="form-label">Category</label><select name="category_id" class="form-select"><option value="">All</option>
    <?php foreach($categories as $cat): ?><option value="<?= (int)$cat['id'] ?>" <?= ($filters['category_id']??'')==$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select"><option value="">All</option>
    <?php foreach(array_keys($sc) as $st): ?><option value="<?= $st ?>" <?= ($filters['status']??'')===$st?'selected':'' ?>><?= ucfirst($st) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><button class="btn btn-outline-light">Filter</button></div>
</form></div></div>
<div class="card card-panel"><div class="card-body p-0"><table class="table table-hover mb-0"><thead><tr>
    <th>Expense #</th><th>Category</th><th>Date</th><th class="text-end">Amount</th><th>Status</th><th></th>
</tr></thead><tbody>
<?php if(empty($items)): ?><tr><td colspan="6" class="text-center text-muted py-5">No expenses</td></tr>
<?php else: foreach($items as $row): ?>
<tr>
    <td><a href="<?= base_url('/expenses/'.$row['id']) ?>"><code><?= e($row['expense_number']) ?></code></a></td>
    <td><?= e($row['category_name']) ?></td>
    <td><?= format_date($row['expense_date']) ?></td>
    <td class="text-end"><?= format_money($row['amount']) ?></td>
    <td><span class="badge bg-<?= $sc[$row['status']]??'secondary' ?>"><?= ucfirst($row['status']) ?></span></td>
    <td class="text-end"><a href="<?= base_url('/expenses/'.$row['id']) ?>" class="btn btn-sm btn-outline-light"><i class="bi bi-eye"></i></a></td>
</tr>
<?php endforeach; endif; ?>
</tbody></table>
<?php require dirname(__DIR__).'/partials/_pagination.php'; ?>
</div></div>
