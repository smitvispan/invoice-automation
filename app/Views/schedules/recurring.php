<?php use App\Helpers\DateHelper; ?>
<div class="if-card p-4">
    <h2 class="h5 mb-3">Recurring Billing Schedules</h2>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Client</th><th>Frequency</th><th>Month-End Rule</th><th>Next Invoice Date</th><th>Next Run</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($schedules as $s): ?>
                <tr>
                    <td><?= e($s['company_name'] ?: $s['client_name']) ?></td>
                    <td><strong><?= ucwords(str_replace('_', ' ', e($s['frequency']))) ?></strong></td>
                    <td><?= e($s['month_end_rule']) ?></td>
                    <td><?= e($s['invoice_date']) ?></td>
                    <td><?= e(DateHelper::toLocal($s['next_run_at'])) ?></td>
                    <td><span class="badge bg-<?= $s['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e($s['status']) ?></span></td>
                    <td>
                        <?php if ($s['status'] === 'active'): ?>
                        <form method="POST" action="<?= e(base_url('schedules/' . $s['id'] . '/pause')) ?>"><?= \App\Helpers\Security::csrfField() ?><button class="btn btn-sm btn-outline-warning">Pause</button></form>
                        <?php elseif ($s['status'] === 'paused'): ?>
                        <form method="POST" action="<?= e(base_url('schedules/' . $s['id'] . '/resume')) ?>"><?= \App\Helpers\Security::csrfField() ?><button class="btn btn-sm btn-outline-success">Resume</button></form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
