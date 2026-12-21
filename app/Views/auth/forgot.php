<div class="if-card p-4">
    <h2 class="h5 fw-bold mb-2">Forgot Password</h2>
    <p class="text-muted small mb-3">Enter your account email to receive a password reset link.</p>
    <form method="POST" action="<?= e(base_url('forgot-password')) ?>">
        <?= \App\Helpers\Security::csrfField() ?>
        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100 mb-2">Send Reset Link</button>
        <a href="<?= e(base_url('login')) ?>" class="btn btn-link w-100 btn-sm">Back to Sign In</a>
    </form>
</div>
