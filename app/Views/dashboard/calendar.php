<div class="if-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0">Billing Calendar — <?= e(date('F Y', strtotime($month . '-01'))) ?></h2>
        <form method="GET" class="d-flex gap-2">
            <input type="month" name="month" class="form-control form-control-sm" value="<?= e($month) ?>">
            <button class="btn btn-primary btn-sm">Go</button>
        </form>
    </div>
    <?php if (empty($events)): ?>
        <p class="text-muted mb-0">No billing schedules found for this month.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Date</th><th>Send Time</th><th>Client</th><th>Frequency</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($events as $ev): ?>
                    <tr>
                        <td><strong><?= e($ev['invoice_date']) ?></strong></td>
                        <td><?= e($ev['send_time']) ?></td>
                        <td><?= e($ev['company_name'] ?: $ev['client_name']) ?></td>
                        <td><?= e($ev['frequency']) ?></td>
                        <td><span class="badge bg-info-subtle text-info"><?= e($ev['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
