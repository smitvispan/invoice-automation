<?php
use App\Helpers\Auth;
use App\Helpers\DateHelper;
use App\Helpers\Money;
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <h2 class="h5 fw-bold mb-0">Billing & Automation Overview</h2>
        <div class="small text-muted">
            Last Cron: <strong><?= e($lastCron ? DateHelper::toLocal($lastCron) : 'Never') ?></strong>
            <?php if ($nextCron): ?> | Next Run: <?= e(DateHelper::toLocal($nextCron, 'H:i:s')) ?><?php endif; ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (Auth::hasPermission('excel.upload')): ?>
        <a href="<?= e(base_url('excel/upload')) ?>" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
            <i data-lucide="upload" width="15"></i> Upload Excel
        </a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('invoices.create')): ?>
        <a href="<?= e(base_url('invoices/create')) ?>" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1">
            <i data-lucide="plus" width="15"></i> Create Invoice
        </a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('automation.manage')): ?>
        <a href="<?= e(base_url('automation')) ?>" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
            <i data-lucide="cpu" width="15"></i> Automation
        </a>
        <?php endif; ?>
    </div>
</div>

<form method="GET" action="<?= e(base_url('dashboard')) ?>" class="if-card p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-sm-6 col-lg-3">
            <label class="form-label small mb-1">Client</label>
            <select name="client_id" class="form-select form-select-sm">
                <option value="">All Clients</option>
                <?php foreach ($clients as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (string)$filters['client_id'] === (string)$c['id'] ? 'selected' : '' ?>>
                        <?= e($c['company_name'] ?: $c['client_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-sm-6 col-lg-2">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                <?php foreach (['unpaid', 'partially_paid', 'paid', 'overdue'] as $st): ?>
                    <option value="<?= $st ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-sm-4 col-lg-2">
            <label class="form-label small mb-1">Financial Year</label>
            <select name="fy" class="form-select form-select-sm">
                <option value="">All FY</option>
                <?php foreach ($fys as $fyOpt): ?>
                    <option value="<?= e($fyOpt) ?>" <?= $filters['fy'] === $fyOpt ? 'selected' : '' ?>><?= e($fyOpt) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-sm-4 col-lg-2">
            <label class="form-label small mb-1">From</label>
            <input type="date" name="from" class="form-control form-control-sm" value="<?= e($filters['from']) ?>">
        </div>
        <div class="col-6 col-sm-4 col-lg-2">
            <label class="form-label small mb-1">To</label>
            <input type="date" name="to" class="form-control form-control-sm" value="<?= e($filters['to']) ?>">
        </div>
        <div class="col-12 col-lg-1 d-grid">
            <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        </div>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="if-card if-card-hover p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-medium">Total Invoiced</div>
                    <div class="if-kpi-value text-primary mt-1"><?= e(Money::format((float)$metrics['total_invoiced'])) ?></div>
                </div>
                <span class="if-kpi-icon bg-primary-subtle text-primary"><i data-lucide="file-text" width="20"></i></span>
            </div>
            <div class="small text-muted mt-2"><?= (int)$metrics['total_invoices'] ?> invoices • <?= (int)$totalClients ?> active clients</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="if-card if-card-hover p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-medium">Received Payments</div>
                    <div class="if-kpi-value text-success mt-1"><?= e(Money::format((float)$metrics['total_received'])) ?></div>
                </div>
                <span class="if-kpi-icon bg-success-subtle text-success"><i data-lucide="indian-rupee" width="20"></i></span>
            </div>
            <div class="small text-muted mt-2"><?= (int)$metrics['sent_invoices'] ?> sent invoices</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="if-card if-card-hover p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-medium">Outstanding Balance</div>
                    <div class="if-kpi-value text-warning mt-1"><?= e(Money::format((float)$metrics['total_outstanding'])) ?></div>
                </div>
                <span class="if-kpi-icon bg-warning-subtle text-warning"><i data-lucide="alert-circle" width="20"></i></span>
            </div>
            <div class="small text-danger mt-2">Overdue: <?= e(Money::format((float)$metrics['overdue_amount'])) ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="if-card if-card-hover p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-medium">Automation Health</div>
                    <div class="if-kpi-value mt-1">
                        <span class="badge bg-<?= $health['overall'] === 'healthy' ? 'success' : ($health['overall'] === 'warning' ? 'warning' : 'danger') ?>">
                            <?= strtoupper(e($health['overall'])) ?>
                        </span>
                    </div>
                </div>
                <span class="if-kpi-icon bg-info-subtle text-info"><i data-lucide="cpu" width="20"></i></span>
            </div>
            <div class="small text-muted mt-2">Today: <?= (int)$todaySchedules ?> • Upcoming: <?= (int)$upcomingSchedules ?> • Failed Mail: <?= (int)$failedEmails ?></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="if-card p-3 d-flex align-items-center justify-content-between">
            <div><div class="small text-muted">Today's Scheduled</div><div class="h5 fw-bold mb-0"><?= (int)$todaySchedules ?></div></div>
            <i data-lucide="calendar-check" width="18" class="text-primary"></i>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="if-card p-3 d-flex align-items-center justify-content-between">
            <div><div class="small text-muted">Upcoming Schedules</div><div class="h5 fw-bold mb-0"><?= (int)$upcomingSchedules ?></div></div>
            <i data-lucide="clock" width="18" class="text-info"></i>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="if-card p-3 d-flex align-items-center justify-content-between">
            <div><div class="small text-muted">Sent Invoices</div><div class="h5 fw-bold mb-0"><?= (int)$metrics['sent_invoices'] ?></div></div>
            <i data-lucide="send" width="18" class="text-success"></i>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="if-card p-3 d-flex align-items-center justify-content-between">
            <div><div class="small text-muted">Failed Emails</div><div class="h5 fw-bold mb-0 <?= $failedEmails > 0 ? 'text-danger' : '' ?>"><?= (int)$failedEmails ?></div></div>
            <i data-lucide="mail-warning" width="18" class="text-danger"></i>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="if-card p-3 h-100">
            <h2 class="h6 fw-semibold mb-3">Monthly Invoiced Revenue</h2>
            <div class="if-chart-box">
                <canvas id="monthlyRevenueChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="if-card p-3 h-100">
            <h2 class="h6 fw-semibold mb-3">Invoice Payment Status</h2>
            <div class="if-chart-box">
                <canvas id="invoiceStatusChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="if-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-semibold mb-0">Upcoming Scheduled Invoices</h2>
                <a href="<?= e(base_url('schedules')) ?>" class="btn btn-sm btn-link text-decoration-none">View All</a>
            </div>
            <?php if (empty($upcomingList)): ?>
                <div class="text-center py-4 text-muted small">
                    No upcoming scheduled invoices. <a href="<?= e(base_url('excel/upload')) ?>">Upload an Excel sheet</a> to get started.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Client</th><th>Date</th><th>Time</th><th>Freq</th></tr></thead>
                        <tbody>
                        <?php foreach ($upcomingList as $s): ?>
                            <tr>
                                <td class="fw-medium"><?= e($s['company_name'] ?: $s['client_name']) ?></td>
                                <td><?= e($s['invoice_date']) ?></td>
                                <td><?= e($s['send_time']) ?></td>
                                <td><span class="badge bg-secondary-subtle text-secondary"><?= e($s['frequency']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="if-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-semibold mb-0">Recent Activity</h2>
                <span class="badge bg-light text-dark border">Live Audit</span>
            </div>
            <?php if (empty($recentLogs)): ?>
                <div class="text-center py-4 text-muted small">No recent activities logged yet.</div>
            <?php else: ?>
                <ul class="list-group list-group-flush small">
                    <?php foreach ($recentLogs as $log): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span><strong><?= e($log['action']) ?></strong> — <?= e($log['user_name'] ?? 'System') ?></span>
                            <span class="text-muted"><?= e(DateHelper::toLocal($log['created_at'], 'd M H:i')) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const revLabels = <?= json_encode(array_column($revRows, 'ym')) ?>;
    const revData = <?= json_encode(array_map('floatval', array_column($revRows, 'total'))) ?>;
    new Chart(document.getElementById('monthlyRevenueChart'), {
        type: 'bar',
        data: {
            labels: revLabels,
            datasets: [{ label: 'Invoiced Amount', data: revData, backgroundColor: '#2563eb', borderRadius: 6, maxBarThickness: 42 }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });

    const stMap = <?= json_encode($statusBreakdown) ?>;
    new Chart(document.getElementById('invoiceStatusChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(stMap).map(s => s.replace('_', ' ').toUpperCase()),
            datasets: [{ data: Object.values(stMap), backgroundColor: ['#f59e0b', '#3b82f6', '#10b981', '#ef4444'], borderWidth: 0 }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>
