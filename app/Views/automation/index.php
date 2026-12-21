<?php use App\Helpers\DateHelper; ?>
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="if-card p-4 h-100">
            <h2 class="h6 fw-semibold mb-3">Engine Controls</h2>
            <div class="mb-3">
                <div>Status: <span class="badge bg-<?= $enabled ? 'success' : 'danger' ?>"><?= $enabled ? 'ENABLED' : 'PAUSED' ?></span></div>
                <div class="small text-muted mt-1">Last Cron: <?= e($lastCron ? DateHelper::toLocal($lastCron) : 'Never') ?></div>
                <div class="small text-muted">Next Expected: <?= e($nextCron ? DateHelper::toLocal($nextCron) : '-') ?></div>
            </div>
            <div class="d-flex gap-2 mb-3">
                <form method="POST" action="<?= e(base_url('automation/toggle')) ?>">
                    <?= \App\Helpers\Security::csrfField() ?>
                    <button class="btn btn-sm btn-<?= $enabled ? 'warning' : 'success' ?>"><?= $enabled ? 'Pause Automation' : 'Enable Automation' ?></button>
                </form>
                <form method="POST" action="<?= e(base_url('automation/run-now')) ?>">
                    <?= \App\Helpers\Security::csrfField() ?>
                    <button class="btn btn-sm btn-primary">Run Scheduler Now</button>
                </form>
            </div>
            <form method="POST" action="<?= e(base_url('automation/mode')) ?>" class="border-top pt-3">
                <?= \App\Helpers\Security::csrfField() ?>
                <label class="form-label small fw-semibold">Delivery Mode</label>
                <select name="mode" class="form-select form-select-sm mb-2">
                    <option value="test" <?= $testMode ? 'selected' : '' ?>>Test Mode (Redirect to Admin Email)</option>
                    <option value="production" <?= !$testMode ? 'selected' : '' ?>>Production Mode (Send to Clients)</option>
                </select>
                <input type="email" name="test_recipient_email" class="form-control form-control-sm mb-2" placeholder="Test recipient email" value="<?= e($testEmail) ?>">
                <button class="btn btn-sm btn-outline-secondary w-100">Update Mode</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="if-card p-4 h-100">
            <h2 class="h6 fw-semibold mb-3">Job Queue Summary</h2>
            <div class="row g-2 mb-3">
                <?php foreach (['pending', 'running', 'completed', 'failed'] as $st): ?>
                <div class="col-3">
                    <div class="border rounded p-2 text-center">
                        <div class="small text-muted text-uppercase"><?= $st ?></div>
                        <div class="h4 mb-0"><?= (int)($jobStats[$st] ?? 0) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="table-responsive" style="max-height:260px; overflow:auto;">
                <table class="table table-sm">
                    <thead><tr><th>ID</th><th>Type</th><th>Status</th><th>Attempts</th><th>Error</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($jobs as $j): ?>
                        <tr>
                            <td>#<?= (int)$j['id'] ?></td>
                            <td><?= e($j['job_type']) ?></td>
                            <td><span class="badge bg-<?= $j['status'] === 'completed' ? 'success' : ($j['status'] === 'failed' ? 'danger' : 'secondary') ?>"><?= e($j['status']) ?></span></td>
                            <td><?= (int)$j['attempts'] ?></td>
                            <td class="small text-danger"><?= e($j['last_error'] ?: '-') ?></td>
                            <td>
                                <?php if ($j['status'] === 'failed'): ?>
                                <form method="POST" action="<?= e(base_url('automation/retry/' . $j['id'])) ?>">
                                    <?= \App\Helpers\Security::csrfField() ?>
                                    <button class="btn btn-sm btn-outline-primary">Retry</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<div class="if-card p-4">
    <h2 class="h6 fw-semibold mb-3">Agent Activity Logs</h2>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead><tr><th>Time</th><th>Agent</th><th>Action</th><th>Status</th><th>Message</th></tr></thead>
            <tbody>
            <?php foreach ($agentLogs as $al): ?>
                <tr>
                    <td><?= e(DateHelper::toLocal($al['created_at'])) ?></td>
                    <td><strong><?= e($al['agent_name']) ?></strong></td>
                    <td><?= e($al['action']) ?></td>
                    <td><span class="badge bg-<?= $al['status'] === 'error' ? 'danger' : ($al['status'] === 'warning' ? 'warning' : 'info') ?>"><?= e($al['status']) ?></span></td>
                    <td class="small"><?= e($al['message']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
