<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header text-center mb-4">
            <div class="auth-logo mx-auto mb-3">
                <i class="bi bi-droplet-fill"></i>
            </div>
            <h1 class="auth-title">Water Bottle ERP</h1>
            <p class="auth-subtitle text-muted">Manufacturing Management System</p>
        </div>

        <?php if ($msg = flash('error')): ?>
            <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i><?= e($msg) ?></div>
        <?php endif; ?>
        <?php if ($msg = flash('success')): ?>
            <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i><?= e($msg) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= base_url('/login') ?>" class="auth-form">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="email">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" class="form-control" id="email" name="email" value="<?= old('email') ?>" required autofocus>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 btn-lg">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </button>
        </form>
        <p class="text-center text-muted small mt-4 mb-0">Default: admin@watererp.local / Admin@123</p>
    </div>
    <div class="auth-bg-pattern"></div>
</div>
<?php clear_old_input(); ?>
