<div class="if-card p-4">
    <h2 class="h5 fw-bold mb-3">Set New Password</h2>
    <form method="POST" action="<?= e(base_url('reset-password')) ?>">
        <?= \App\Helpers\Security::csrfField() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <input type="hidden" name="email" value="<?= e($email) ?>">
        <div class="mb-3">
            <label class="form-label">New Password (min 8 characters)</label>
            <input type="password" name="password" class="form-control" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Update Password</button>
    </form>
</div>
