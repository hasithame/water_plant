<?php
function audit_json_block($label, $data): void {
    if (empty($data)) return;
    echo '<div class="mb-3"><h6 class="text-muted">' . htmlspecialchars($label) . '</h6>';
    echo '<pre class="bg-dark text-light p-3 rounded small mb-0" style="max-height:280px;overflow:auto">';
    echo htmlspecialchars(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo '</pre></div>';
}
?>
<div class="page-header d-flex justify-content-between mb-4">
    <div><h1 class="page-title">Audit Entry #<?= (int)$log['id'] ?></h1>
    <p class="text-muted small mb-0"><?= format_date($log['created_at'], 'l, d F Y H:i:s') ?></p></div>
    <a href="<?= base_url('/audit') ?>" class="btn btn-outline-secondary">Back</a>
</div>
<div class="row g-4"><div class="col-lg-4"><div class="card card-panel"><div class="card-body small">
    <p><strong>User:</strong> <?= e($log['user_name'] ?? 'System') ?><?= !empty($log['user_email']) ? ' ('.e($log['user_email']).')' : '' ?></p>
    <p><strong>Module:</strong> <?= e($log['module']) ?></p>
    <p><strong>Action:</strong> <?= e($log['action']) ?></p>
    <p><strong>Record:</strong> <?= e($log['record_type'] ?? '—') ?> <?= $log['record_id'] ? '#'.(int)$log['record_id'] : '' ?></p>
    <p><strong>IP:</strong> <?= e($log['ip_address'] ?? '—') ?></p>
    <p class="mb-0 text-muted" style="word-break:break-all"><strong>Agent:</strong> <?= e($log['user_agent'] ?? '') ?></p>
</div></div></div>
<div class="col-lg-8"><div class="card card-panel"><div class="card-body">
    <?php audit_json_block('Previous values', $log['old_values_decoded'] ?? null); ?>
    <?php audit_json_block('New values', $log['new_values_decoded'] ?? null); ?>
    <?php if(empty($log['old_values_decoded']) && empty($log['new_values_decoded'])): ?>
    <p class="text-muted mb-0">No value snapshot recorded for this action.</p>
    <?php endif; ?>
</div></div></div></div>
