<div class="row g-3">
    <?php foreach ($templates as $t): ?>
    <div class="col-md-6 col-lg-4">
        <div class="if-card p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h3 class="h6 fw-bold mb-0"><?= e($t['name']) ?></h3>
                    <?php if ($t['is_default']): ?><span class="badge bg-primary">Default</span><?php endif; ?>
                </div>
                <p class="small text-muted"><?= e($t['description']) ?></p>
                <form method="POST" action="<?= e(base_url('templates/invoices/' . $t['id'] . '/update')) ?>" class="row g-2 mb-3">
                    <?= \App\Helpers\Security::csrfField() ?>
                    <div class="col-6">
                        <label class="form-label small">Primary Color</label>
                        <input type="color" name="primary_color" class="form-control form-control-color form-control-sm" value="<?= e($t['primary_color']) ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Accent Color</label>
                        <input type="color" name="accent_color" class="form-control form-control-color form-control-sm" value="<?= e($t['accent_color']) ?>">
                    </div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-secondary w-100">Save Colors</button></div>
                </form>
            </div>
            <?php if (!$t['is_default']): ?>
            <form method="POST" action="<?= e(base_url('templates/invoices/' . $t['id'] . '/default')) ?>">
                <?= \App\Helpers\Security::csrfField() ?>
                <button class="btn btn-sm btn-primary w-100">Set as Default</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
