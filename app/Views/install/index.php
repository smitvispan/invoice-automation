<div class="if-card p-4">
    <div class="text-center mb-4">
        <h2 class="h4 fw-bold mb-1">InvoiceFlow AI Setup</h2>
        <p class="text-muted small mb-0">Configure database & initial administrator account</p>
    </div>

    <div class="mb-3">
        <div class="small fw-semibold mb-1">Environment Pre-Check:</div>
        <div class="d-flex flex-wrap gap-1">
            <?php foreach ($checks as $name => $ok): ?>
                <span class="badge bg-<?= $ok ? 'success' : 'danger' ?>-subtle text-<?= $ok ? 'success' : 'danger' ?>">
                    <?= e($name) ?>: <?= $ok ? 'OK' : 'FAIL' ?>
                </span>
            <?php endforeach; ?>
        </div>
    </div>

    <form method="POST" action="<?= e(base_url('install')) ?>">
        <div class="row g-2 mb-3">
            <div class="col-8">
                <label class="form-label small">DB Host</label>
                <input type="text" name="db_host" class="form-control form-control-sm" value="127.0.0.1" required>
            </div>
            <div class="col-4">
                <label class="form-label small">Port</label>
                <input type="text" name="db_port" class="form-control form-control-sm" value="3306" required>
            </div>
            <div class="col-12">
                <label class="form-label small">Database Name</label>
                <input type="text" name="db_name" class="form-control form-control-sm" value="invoiceflow_ai" required>
            </div>
            <div class="col-6">
                <label class="form-label small">DB Username</label>
                <input type="text" name="db_user" class="form-control form-control-sm" value="root" required>
            </div>
            <div class="col-6">
                <label class="form-label small">DB Password</label>
                <input type="password" name="db_pass" class="form-control form-control-sm">
            </div>
            <div class="col-12">
                <label class="form-label small">Application URL</label>
                <input type="url" name="app_url" class="form-control form-control-sm" value="<?= e(base_url()) ?>" required>
            </div>
        </div>
        <hr>
        <div class="row g-2 mb-3">
            <div class="col-12">
                <label class="form-label small">Admin Full Name</label>
                <input type="text" name="admin_name" class="form-control form-control-sm" required>
            </div>
            <div class="col-12">
                <label class="form-label small">Admin Email</label>
                <input type="email" name="admin_email" class="form-control form-control-sm" required>
            </div>
            <div class="col-12">
                <label class="form-label small">Admin Password (min 8 chars)</label>
                <input type="password" name="admin_pass" class="form-control form-control-sm" minlength="8" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary w-100">Install InvoiceFlow AI</button>
    </form>
</div>
