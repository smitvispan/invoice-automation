<?php use App\Helpers\DateHelper; ?>
<div class="if-card p-4">
    <h2 class="h5 mb-3">Scheduled Invoices</h2>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Client</th><th>Invoice Date</th><th>Send Time</th><th>Frequency</th><th>Next Run (Local)</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($schedules as $s): ?>
                <tr>
                    <td><?= e($s['company_name'] ?: $s['client_name']) ?><br><small class="text-muted"><?= e($s['email']) ?></small></td>
                    <td><?= e($s['invoice_date']) ?></td>
                    <td><?= e($s['send_time']) ?></td>
                    <td><span class="badge bg-secondary-subtle text-secondary"><?= e($s['frequency']) ?></span></td>
                    <td><?= e(DateHelper::toLocal($s['next_run_at'])) ?></td>
                    <td><span class="badge bg-<?= $s['status'] === 'active' ? 'success' : ($s['status'] === 'pending_approval' ? 'warning' : 'secondary') ?>"><?= e($s['status']) ?></span></td>
                    <td class="d-flex gap-1">
                        <?php if ($s['status'] === 'pending_approval'): ?>
                        <form method="POST" action="<?= e(base_url('schedules/' . $s['id'] . '/approve')) ?>"><?= \App\Helpers\Security::csrfField() ?><button class="btn btn-xs btn-sm btn-success">Approve</button></form>
                        <?php elseif ($s['status'] === 'active'): ?>
                        <form method="POST" action="<?= e(base_url('schedules/' . $s['id'] . '/pause')) ?>"><?= \App\Helpers\Security::csrfField() ?><button class="btn btn-sm btn-outline-warning">Pause</button></form>
                        <?php elseif ($s['status'] === 'paused'): ?>
                        <form method="POST" action="<?= e(base_url('schedules/' . $s['id'] . '/resume')) ?>"><?= \App\Helpers\Security::csrfField() ?><button class="btn btn-sm btn-outline-success">Resume</button></form>
                        <?php endif; ?>
                        <?php if (!in_array($s['status'], ['completed', 'cancelled'], true)): ?>
                        <form method="POST" action="<?= e(base_url('schedules/' . $s['id'] . '/cancel')) ?>" data-confirm="Cancel schedule?"><?= \App\Helpers\Security::csrfField() ?><button class="btn btn-sm btn-outline-danger">Cancel</button></form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
