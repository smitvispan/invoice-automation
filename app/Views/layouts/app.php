<?php
use App\Helpers\Auth;
use App\Helpers\View;

$user = Auth::user();
$flashes = View::getFlashes();
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isActive = static function (string $prefix) use ($currentUri): string {
    return str_contains($currentUri, $prefix) ? 'active' : '';
};
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Dashboard') ?> | Invoice Automation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="if-sidebar-backdrop" id="ifSidebarBackdrop"></div>
<div class="if-shell">
    <aside class="if-sidebar" id="ifSidebar">
        <a href="<?= e(base_url('dashboard')) ?>" class="if-brand">
            <i data-lucide="file-check-2" class="text-primary"></i>
            <span class="if-brand-text">Invoice Automation</span>
        </a>
        <nav class="pb-4">
            <div class="if-nav-section">Main</div>
            <a href="<?= e(base_url('dashboard')) ?>" class="if-nav-link <?= $isActive('/dashboard') ?>">
                <i data-lucide="layout-dashboard" width="18"></i><span class="if-nav-label">Dashboard</span>
            </a>
            <?php if (Auth::hasPermission('excel.upload')): ?>
            <a href="<?= e(base_url('excel/upload')) ?>" class="if-nav-link <?= $isActive('/excel/upload') ?>">
                <i data-lucide="file-spreadsheet" width="18"></i><span class="if-nav-label">Excel Upload</span>
            </a>
            <a href="<?= e(base_url('excel/history')) ?>" class="if-nav-link <?= $isActive('/excel/history') ?>">
                <i data-lucide="history" width="18"></i><span class="if-nav-label">Import History</span>
            </a>
            <?php endif; ?>
            <a href="<?= e(base_url('schedules')) ?>" class="if-nav-link <?= $isActive('/schedules') ?>">
                <i data-lucide="clock" width="18"></i><span class="if-nav-label">Scheduled Invoices</span>
            </a>

            <div class="if-nav-section">Billing</div>
            <a href="<?= e(base_url('invoices')) ?>" class="if-nav-link <?= $isActive('/invoices') ?>">
                <i data-lucide="file-text" width="18"></i><span class="if-nav-label">All Invoices</span>
            </a>
            <a href="<?= e(base_url('clients')) ?>" class="if-nav-link <?= $isActive('/clients') ?>">
                <i data-lucide="users" width="18"></i><span class="if-nav-label">Clients</span>
            </a>
            <a href="<?= e(base_url('payments')) ?>" class="if-nav-link <?= $isActive('/payments') ?>">
                <i data-lucide="indian-rupee" width="18"></i><span class="if-nav-label">Payments</span>
            </a>
            <a href="<?= e(base_url('reports')) ?>" class="if-nav-link <?= $isActive('/reports') ?>">
                <i data-lucide="bar-chart-3" width="18"></i><span class="if-nav-label">Reports</span>
            </a>

            <?php if (Auth::hasPermission('automation.manage') || Auth::hasPermission('settings.manage')): ?>
            <div class="if-nav-section">Automation & Channels</div>
            <?php if (Auth::hasPermission('automation.manage')): ?>
            <a href="<?= e(base_url('automation')) ?>" class="if-nav-link <?= $isActive('/automation') ?>">
                <i data-lucide="cpu" width="18"></i><span class="if-nav-label">Automation Center</span>
            </a>
            <?php endif; ?>
            <?php if (Auth::hasPermission('settings.manage')): ?>
            <a href="<?= e(base_url('whatsapp')) ?>" class="if-nav-link <?= $isActive('/whatsapp') ?>">
                <i data-lucide="message-circle" width="18"></i><span class="if-nav-label">WhatsApp</span>
            </a>
            <a href="<?= e(base_url('settings/smtp')) ?>" class="if-nav-link <?= $isActive('/settings/smtp') ?>">
                <i data-lucide="send" width="18"></i><span class="if-nav-label">SMTP Email</span>
            </a>
            <a href="<?= e(base_url('settings/company')) ?>" class="if-nav-link <?= $isActive('/settings/company') ?>">
                <i data-lucide="building-2" width="18"></i><span class="if-nav-label">Company Settings</span>
            </a>
            <?php endif; ?>
            <?php if (Auth::hasPermission('backups.manage')): ?>
            <a href="<?= e(base_url('backups')) ?>" class="if-nav-link <?= $isActive('/backups') ?>">
                <i data-lucide="database-backup" width="18"></i><span class="if-nav-label">Backups</span>
            </a>
            <?php endif; ?>
            <?php endif; ?>
        </nav>
    </aside>

    <div class="if-main">
        <header class="if-topbar">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button class="btn btn-sm btn-outline-secondary flex-shrink-0" id="sidebarToggleBtn" type="button" aria-label="Toggle Sidebar">
                    <i data-lucide="menu" width="18"></i>
                </button>
                <h1 class="h6 h5-md mb-0 fw-semibold text-truncate"><?= e($title ?? 'Invoice Automation') ?></h1>
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <button class="btn btn-sm btn-outline-secondary" id="themeToggleBtn" type="button" title="Toggle Light/Dark Mode">
                    <i data-lucide="sun-moon" width="17"></i>
                </button>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                        <i data-lucide="user-circle" width="17"></i>
                        <span class="d-none d-sm-inline"><?= e($user['name'] ?? 'User') ?></span>
                        <span class="badge bg-primary-subtle text-primary"><?= e($user['role_name'] ?? '') ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text small text-muted"><?= e($user['email'] ?? '') ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="<?= e(base_url('logout')) ?>">
                                <?= \App\Helpers\Security::csrfField() ?>
                                <button type="submit" class="dropdown-item text-danger">Sign Out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="if-content">
            <?php if (!empty($flashes)): ?>
                <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index:1080;">
                    <?php foreach ($flashes as $f): ?>
                        <div class="toast align-items-center text-bg-<?= e($f['type']) ?> border-0" role="alert">
                            <div class="d-flex">
                                <div class="toast-body"><?= e($f['message']) ?></div>
                                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?= $content ?? '' ?>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
