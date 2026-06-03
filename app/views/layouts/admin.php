<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? 'Dashboard') ?> | <?= e(app_config('name')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= asset_url('css/admin.css') ?>" rel="stylesheet">
</head>
<body class="admin-body">
    <div class="app-wrapper">
        <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>
        <div class="app-main">
            <?php require dirname(__DIR__) . '/partials/topbar.php'; ?>
            <main class="app-content">
                <?php if ($msg = flash('success')): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i><?= e($msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if ($msg = flash('error')): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i><?= e($msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?= $content ?>
            </main>
            <?php require dirname(__DIR__) . '/partials/footer.php'; ?>
        </div>
    </div>
    <div id="toast-container" class="toast-container position-fixed bottom-0 end-0 p-3"></div>
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= asset_url('js/app.js') ?>"></script>
    <script src="<?= asset_url('js/purchasing.js') ?>"></script>
    <script src="<?= asset_url('js/production.js') ?>"></script>
    <script src="<?= asset_url('js/inventory.js') ?>"></script>
    <script src="<?= asset_url('js/sales.js') ?>"></script>
    <script src="<?= asset_url('js/distribution.js') ?>"></script>
    <script src="<?= asset_url('js/finance.js') ?>"></script>
    <script src="<?= asset_url('js/roles.js') ?>"></script>
</body>
</html>
