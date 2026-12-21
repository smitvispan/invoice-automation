<?php use App\Helpers\DateHelper; ?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="if-card p-4">
            <h2 class="h6 fw-semibold mb-3">System Audit Logs</h2>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Entity</th><th>IP</th></tr></thead>
                    <tbody>
                    <?php foreach ($auditLogs as $a): ?>
                        <tr>
                            <td><?= e(DateHelper::toLocal($a['created_at'])) ?></td>
                            <td><?= e($a['user_name'] ?? 'System') ?></td>
                            <td><strong><?= e($a['action']) ?></strong></td>
                            <td><?= e($a['entity_type']) ?> #<?= e($a['entity_id']) ?></td>
                            <td><?= e($a['ip_address']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="if-card p-4">
            <h2 class="h6 fw-semibold mb-3">Login Activity History</h2>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Time</th><th>Email</th><th>Status</th><th>IP</th></tr></thead>
                    <tbody>
                    <?php foreach ($loginHistory as $lh): ?>
                        <tr>
                            <td><?= e(DateHelper::toLocal($lh['created_at'])) ?></td>
                            <td><?= e($lh['email']) ?></td>
                            <td><span class="badge bg-<?= $lh['status'] === 'success' ? 'success' : ($lh['status'] === 'logout' ? 'secondary' : 'danger') ?>"><?= e($lh['status']) ?></span></td>
                            <td><?= e($lh['ip_address']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
