<?php
$sc=['draft'=>'secondary','approved'=>'info','paid'=>'success','cancelled'=>'danger'];
$can=\App\Core\Auth::can('expenses.manage');
$e=$expense;
?>
<div class="page-header d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div><h1 class="page-title"><?= e($e['expense_number']) ?></h1>
    <span class="badge bg-<?= $sc[$e['status']]??'secondary' ?>"><?= ucfirst($e['status']) ?></span></div>
    <div class="d-flex gap-2">
        <?php if($can && $e['status']==='draft'): ?>
        <a href="<?= base_url('/expenses/'.$e['id'].'/edit') ?>" class="btn btn-outline-light">Edit</a>
        <button class="btn btn-primary btn-expense-approve" data-url="<?= base_url('/expenses/'.$e['id'].'/approve') ?>">Approve</button>
        <button class="btn btn-outline-danger btn-delete-record" data-url="<?= base_url('/expenses/'.$e['id'].'/delete') ?>"><i class="bi bi-trash"></i></button>
        <?php endif; ?>
        <?php if($can && $e['status']==='approved'): ?>
        <button class="btn btn-success btn-expense-pay" data-url="<?= base_url('/expenses/'.$e['id'].'/pay') ?>">Mark Paid</button>
        <?php endif; ?>
        <?php if($can && in_array($e['status'],['draft','approved'],true)): ?>
        <button class="btn btn-outline-warning btn-po-cancel" data-url="<?= base_url('/expenses/'.$e['id'].'/cancel') ?>">Cancel</button>
        <?php endif; ?>
        <a href="<?= base_url('/expenses') ?>" class="btn btn-outline-secondary">Back</a>
    </div>
</div>
<div class="card card-panel"><div class="card-body">
    <div class="row g-3 small">
        <div class="col-md-4"><strong>Category:</strong> <?= e($e['category_name']) ?></div>
        <div class="col-md-4"><strong>Date:</strong> <?= format_date($e['expense_date']) ?></div>
        <div class="col-md-4"><strong>Amount:</strong> <?= format_money($e['amount']) ?></div>
        <div class="col-md-4"><strong>Method:</strong> <?= ucfirst(str_replace('_',' ',$e['payment_method'])) ?></div>
        <div class="col-md-4"><strong>Reference:</strong> <?= e($e['reference_no']??'—') ?></div>
        <div class="col-md-4"><strong>Approved by:</strong> <?= e($e['approved_by_name']??'—') ?></div>
        <?php if($e['description']): ?><div class="col-12"><strong>Description:</strong> <?= e($e['description']) ?></div><?php endif; ?>
    </div>
</div></div>
