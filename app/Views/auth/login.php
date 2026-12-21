<div class="if-card p-4">
    <div class="text-center mb-4">
        <h2 class="h4 fw-bold mb-1">Invoice Automation</h2>
        <p class="text-muted small mb-0">Sign in to your billing automation workspace</p>
    </div>
    <form method="POST" action="<?= e(base_url('login')) ?>">
        <?= \App\Helpers\Security::csrfField() ?>
        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="<?= e(base_url('forgot-password')) ?>" class="small text-decoration-none">Forgot password?</a>
        </div>
        <button type="submit" class="btn btn-primary w-100">Sign In</button>
    </form>
</div>
