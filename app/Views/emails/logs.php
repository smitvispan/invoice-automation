<?php use App\Helpers\DateHelper; ?>
<div class="if-card p-4 mb-4">
    <h2 class="h6 fw-semibold mb-3">Email Delivery Queue</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead><tr><th>ID</th><th>Recipient</th><th>Subject</th><th>Type</th><th>Attempts</th><th>Status</th><th>Last Error</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($queue as $q): ?>
                <tr>
                    <td>#<?= (int)$q['id'] ?></td>
                    <td><?= e($q['recipient_email']) ?></td>
                    <td><?= e($q['subject']) ?></td>
                    <td><?= e($q['email_type']) ?></td>
                    <td><?= (int)$q['attempts'] ?>/<?= (int)$q['max_attempts'] ?></td>
                    <td><span class="badge bg-<?= $q['status'] === 'sent' ? 'success' : ($q['status'] === 'pending' ? 'warning' : 'danger') ?>"><?= e($q['status']) ?></span></td>
                    <td class="small text-danger"><?= e($q['last_error'] ?: '-') ?></td>
                    <td>
                        <?php if ($q['status'] !== 'sent'): ?>
                        <form method="POST" action="<?= e(base_url('emails/resend/' . $q['id'])) ?>" data-confirm="Resend this email?">
                            <?= \App\Helpers\Security::csrfField() ?>
                            <button class="btn btn-sm btn-outline-primary">Resend</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="if-card p-4">
    <h2 class="h6 fw-semibold mb-3">SMTP Acceptance & Failure Logs</h2>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead><tr><th>Time</th><th>Recipient</th><th>Status</th><th>Attempt</th><th>SMTP Response / Error</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td><?= e(DateHelper::toLocal($l['created_at'])) ?></td>
                    <td><?= e($l['recipient_email']) ?></td>
                    <td><span class="badge bg-secondary"><?= e($l['status']) ?></span></td>
                    <td>#<?= (int)$l['attempt_number'] ?></td>
                    <td class="small"><?= e($l['smtp_response'] ?: $l['error_message']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
