<div class="if-card p-4 mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small">Report Type</label>
            <select name="type" class="form-select form-select-sm">
                <?php
                $types = [
                    'monthly_revenue' => 'Monthly Invoiced Revenue',
                    'yearly_revenue' => 'Yearly Invoiced Revenue',
                    'client_revenue' => 'Client-wise Revenue',
                    'outstanding' => 'Outstanding Payments',
                    'overdue' => 'Overdue Invoices',
                    'gst_summary' => 'GST Summary',
                    'payment_collection' => 'Payment Collection',
                    'email_activity' => 'Email Delivery Activity',
                    'failed_jobs' => 'Failed Automation Jobs',
                    'upcoming_invoices' => 'Upcoming Scheduled Invoices',
                    'fy_summary' => 'Financial Year Summary',
                ];
                foreach ($types as $k => $lbl): ?>
                    <option value="<?= e($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><label class="form-label small">From</label><input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>"></div>
        <div class="col-md-2"><label class="form-label small">To</label><input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>"></div>
        <div class="col-12 col-md-4 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary btn-sm">Generate</button>
            <a href="<?= e(base_url('reports/export?type=' . urlencode($type) . '&format=csv')) ?>" class="btn btn-outline-secondary btn-sm">CSV</a>
            <a href="<?= e(base_url('reports/export?type=' . urlencode($type) . '&format=xlsx')) ?>" class="btn btn-outline-success btn-sm">Excel</a>
            <a href="<?= e(base_url('reports/export?type=' . urlencode($type) . '&format=pdf')) ?>" class="btn btn-outline-danger btn-sm">PDF</a>
            <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm">Print</button>
        </div>
    </form>
</div>
<div class="if-card p-4">
    <h2 class="h5 mb-3"><?= e($report['title']) ?></h2>
    <div class="table-responsive">
        <table class="table table-sm table-bordered">
            <thead><tr><?php foreach ($report['headers'] as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php if (empty($report['rows'])): ?>
                <tr><td colspan="<?= count($report['headers']) ?>" class="text-center text-muted">No data found.</td></tr>
            <?php else: ?>
                <?php foreach ($report['rows'] as $row): ?>
                    <tr><?php foreach ($row as $cell): ?><td><?= e($cell) ?></td><?php endforeach; ?></tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
