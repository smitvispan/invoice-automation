<?php use App\Helpers\DateHelper; use App\Helpers\Money; ?>
<div class="if-card p-4 mb-4">
    <h2 class="h6 fw-semibold mb-3">Reminder Schedule Configuration</h2>
    <form method="POST" action="<?= e(base_url('payments/reminders/settings')) ?>" class="row g-2 align-items-end">
        <?= \App\Helpers\Security::csrfField() ?>
        <div class="col-md-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="reminders_enabled" value="1" id="remEn" <?= $enabled ? 'checked' : '' ?>>
                <label class="form-check-label small" for="remEn">Enable Automatic Reminders</label>
            </div>
        </div>
        <div class="col-md-6">
            <label class="form-label small">Days Offset from Due Date (comma-separated, e.g. -3, 0, 3, 7, 15)</label>
            <input type="text" name="reminder_offsets" class="form-control form-control-sm" value="<?= e($offsets) ?>">
        </div>
        <div class="col-md-3"><button class="btn btn-primary btn-sm">Save Reminder Rules</button></div>
    </form>
</div>
<div class="if-card p-4">
    <h2 class="h6 fw-semibold mb-3">Scheduled & Sent Reminders</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead><tr><th>Invoice #</th><th>Client</th><th>Type</th><th>Offset</th><th>Scheduled (Local)</th><th>Balance</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($reminders as $r): ?>
                <tr>
                    <td><a href="<?= e(base_url('invoices/' . $r['invoice_id'])) ?>"><?= e($r['invoice_number']) ?></a></td>
                    <td><?= e($r['company_name'] ?: $r['client_name']) ?></td>
                    <td><?= e($r['reminder_type']) ?></td>
                    <td><?= (int)$r['days_offset'] ?>d</td>
                    <td><?= e(DateHelper::toLocal($r['scheduled_for'])) ?></td>
                    <td><?= e(Money::format((float)$r['balance_due'])) ?></td>
                    <td><span class="badge bg-secondary"><?= e($r['status']) ?></span></td>
                    <td>
                        <?php if (in_array($r['status'], ['pending', 'paused'], true)): ?>
                        <form method="POST" action="<?= e(base_url('payments/reminders/' . $r['id'] . '/toggle')) ?>">
                            <?= \App\Helpers\Security::csrfField() ?>
                            <button class="btn btn-sm btn-outline-secondary"><?= $r['status'] === 'paused' ? 'Resume' : 'Pause' ?></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
