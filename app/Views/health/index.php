<div class="row g-3 mb-4">
    <?php foreach ($health['checks'] as $key => $chk): ?>
    <div class="col-md-4">
        <div class="if-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <strong class="text-uppercase small"><?= e($key) ?></strong>
                <span class="badge bg-<?= $chk['status'] === 'healthy' ? 'success' : ($chk['status'] === 'warning' ? 'warning' : 'danger') ?>">
                    <?= strtoupper(e($chk['status'])) ?>
                </span>
            </div>
            <div class="small text-muted"><?= e($chk['detail']) ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<div class="if-card p-4">
    <h2 class="h6 fw-semibold mb-3">Security Configuration Audit</h2>
    <?php if (empty($securityIssues)): ?>
        <div class="alert alert-success mb-0">No critical security configuration issues detected.</div>
    <?php else: ?>
        <?php foreach ($securityIssues as $issue): ?>
            <div class="alert alert-<?= $issue['severity'] === 'high' ? 'danger' : 'warning' ?> mb-2">
                <strong>[<?= strtoupper(e($issue['severity'])) ?>]</strong> <?= e($issue['message']) ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
