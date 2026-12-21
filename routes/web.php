<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\AutomationController;
use App\Controllers\BackupController;
use App\Controllers\ClientController;
use App\Controllers\DashboardController;
use App\Controllers\EmailController;
use App\Controllers\ExcelController;
use App\Controllers\InstallController;
use App\Controllers\InvoiceController;
use App\Controllers\PaymentController;
use App\Controllers\ReportController;
use App\Controllers\ScheduleController;
use App\Controllers\ServiceController;
use App\Controllers\SettingsController;
use App\Controllers\SystemController;
use App\Controllers\TemplateController;
use App\Controllers\UserController;
use App\Controllers\WhatsAppController;
use App\Helpers\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;

/** @var Router $router */

$auth = [AuthMiddleware::class];
$perm = static fn(string $p): array => [AuthMiddleware::class, [RoleMiddleware::class, $p]];

// Installer
$router->get('/install', [InstallController::class, 'index']);
$router->post('/install', [InstallController::class, 'run']);

// Auth
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout'], $auth);
$router->get('/forgot-password', [AuthController::class, 'forgotForm']);
$router->post('/forgot-password', [AuthController::class, 'sendReset']);
$router->get('/reset-password', [AuthController::class, 'resetForm']);
$router->post('/reset-password', [AuthController::class, 'resetPassword']);

// Dashboard & Calendar
$router->get('/', [DashboardController::class, 'index'], $perm('dashboard.view'));
$router->get('/dashboard', [DashboardController::class, 'index'], $perm('dashboard.view'));
$router->get('/calendar', [DashboardController::class, 'calendar'], $perm('dashboard.view'));

// Excel Upload & Import
$router->get('/excel/upload', [ExcelController::class, 'uploadForm'], $perm('excel.upload'));
$router->post('/excel/upload', [ExcelController::class, 'upload'], $perm('excel.upload'));
$router->get('/excel/template', [ExcelController::class, 'downloadTemplate'], $perm('excel.upload'));
$router->get('/excel/preview/{id}', [ExcelController::class, 'preview'], $perm('excel.upload'));
$router->post('/excel/remap/{id}', [ExcelController::class, 'remap'], $perm('excel.upload'));
$router->post('/excel/approve/{id}', [ExcelController::class, 'approve'], $perm('excel.approve'));
$router->post('/excel/reject/{id}', [ExcelController::class, 'reject'], $perm('excel.approve'));
$router->get('/excel/history', [ExcelController::class, 'history'], $perm('excel.upload'));

// Clients
$router->get('/clients', [ClientController::class, 'index'], $perm('clients.view'));
$router->post('/clients/store', [ClientController::class, 'store'], $perm('clients.manage'));
$router->post('/clients/import', [ClientController::class, 'bulkImport'], $perm('clients.manage'));
$router->get('/clients/{id}', [ClientController::class, 'show'], $perm('clients.view'));
$router->post('/clients/{id}/update', [ClientController::class, 'update'], $perm('clients.manage'));
$router->post('/clients/{id}/archive', [ClientController::class, 'archive'], $perm('clients.manage'));
$router->post('/clients/{id}/toggle-billing', [ClientController::class, 'toggleBilling'], $perm('automation.manage'));

// Services
$router->get('/services', [ServiceController::class, 'index'], $perm('clients.view'));
$router->post('/services/store', [ServiceController::class, 'store'], $perm('clients.manage'));
$router->post('/services/{id}/update', [ServiceController::class, 'update'], $perm('clients.manage'));
$router->post('/services/{id}/toggle', [ServiceController::class, 'toggle'], $perm('clients.manage'));

// Invoices
$router->get('/invoices', [InvoiceController::class, 'index'], $perm('invoices.view'));
$router->get('/invoices/create', [InvoiceController::class, 'create'], $perm('invoices.create'));
$router->post('/invoices/store', [InvoiceController::class, 'store'], $perm('invoices.create'));
$router->post('/invoices/bulk-download', [InvoiceController::class, 'bulkDownload'], $perm('invoices.download'));
$router->get('/invoices/{id}', [InvoiceController::class, 'show'], $perm('invoices.view'));
$router->get('/invoices/{id}/pdf', [InvoiceController::class, 'downloadPdf'], $perm('invoices.download'));
$router->post('/invoices/{id}/send', [InvoiceController::class, 'sendNow'], $perm('invoices.create'));
$router->post('/invoices/{id}/whatsapp', [InvoiceController::class, 'sendWhatsApp'], $perm('invoices.create'));
$router->post('/invoices/{id}/cancel', [InvoiceController::class, 'cancel'], $perm('invoices.cancel'));
$router->post('/invoices/{id}/credit-note', [InvoiceController::class, 'createCreditNote'], $perm('invoices.cancel'));

// Schedules & Recurring
$router->get('/schedules', [ScheduleController::class, 'index'], $perm('invoices.view'));
$router->get('/recurring', [ScheduleController::class, 'recurring'], $perm('invoices.view'));
$router->post('/schedules/{id}/approve', [ScheduleController::class, 'approve'], $perm('excel.approve'));
$router->post('/schedules/{id}/pause', [ScheduleController::class, 'pause'], $perm('automation.manage'));
$router->post('/schedules/{id}/resume', [ScheduleController::class, 'resume'], $perm('automation.manage'));
$router->post('/schedules/{id}/cancel', [ScheduleController::class, 'cancel'], $perm('automation.manage'));

// Templates
$router->get('/templates/invoices', [TemplateController::class, 'invoices'], $perm('settings.manage'));
$router->post('/templates/invoices/{id}/default', [TemplateController::class, 'setDefaultInvoice'], $perm('settings.manage'));
$router->post('/templates/invoices/{id}/update', [TemplateController::class, 'updateInvoiceTemplate'], $perm('settings.manage'));
$router->get('/templates/emails', [EmailController::class, 'templates'], $perm('settings.manage'));
$router->post('/templates/emails/store', [EmailController::class, 'storeTemplate'], $perm('settings.manage'));
$router->post('/templates/emails/{id}/update', [EmailController::class, 'updateTemplate'], $perm('settings.manage'));

// Payments & Reminders
$router->get('/payments', [PaymentController::class, 'index'], $perm('payments.view'));
$router->post('/payments/store', [PaymentController::class, 'store'], $perm('payments.manage'));
$router->get('/payments/outstanding', [PaymentController::class, 'outstanding'], $perm('payments.view'));
$router->get('/payments/reminders', [PaymentController::class, 'reminders'], $perm('payments.view'));
$router->post('/payments/reminders/settings', [PaymentController::class, 'saveReminderSettings'], $perm('payments.manage'));
$router->post('/payments/reminders/{id}/toggle', [PaymentController::class, 'toggleReminder'], $perm('payments.manage'));

// Emails & Logs
$router->get('/emails/logs', [EmailController::class, 'logs'], $perm('logs.view'));
$router->post('/emails/resend/{id}', [EmailController::class, 'resend'], $perm('invoices.create'));

// WhatsApp Cloud API
$router->get('/whatsapp', [WhatsAppController::class, 'index'], $perm('settings.manage'));
$router->post('/whatsapp/save', [WhatsAppController::class, 'save'], $perm('settings.manage'));
$router->post('/whatsapp/test', [WhatsAppController::class, 'test'], $perm('settings.manage'));

// Automation Control Center
$router->get('/automation', [AutomationController::class, 'index'], $perm('automation.manage'));
$router->post('/automation/toggle', [AutomationController::class, 'toggleAutomation'], $perm('automation.manage'));
$router->post('/automation/mode', [AutomationController::class, 'setMode'], $perm('automation.manage'));
$router->post('/automation/run-now', [AutomationController::class, 'runNow'], $perm('automation.manage'));
$router->post('/automation/retry/{id}', [AutomationController::class, 'retryJob'], $perm('automation.manage'));

// Reports
$router->get('/reports', [ReportController::class, 'index'], $perm('reports.view'));
$router->get('/reports/export', [ReportController::class, 'export'], $perm('reports.export'));

// Settings
$router->get('/settings/company', [SettingsController::class, 'company'], $perm('settings.manage'));
$router->post('/settings/company', [SettingsController::class, 'saveCompany'], $perm('settings.manage'));
$router->get('/settings/company/asset/{type}', [SettingsController::class, 'asset'], $perm('settings.manage'));
$router->get('/settings/smtp', [SettingsController::class, 'smtp'], $perm('settings.manage'));
$router->post('/settings/smtp', [SettingsController::class, 'saveSmtp'], $perm('settings.manage'));
$router->post('/settings/smtp/test', [SettingsController::class, 'testSmtp'], $perm('settings.manage'));
$router->get('/settings/tax', [SettingsController::class, 'tax'], $perm('settings.manage'));
$router->post('/settings/tax', [SettingsController::class, 'saveTax'], $perm('settings.manage'));
$router->get('/settings/general', [SettingsController::class, 'general'], $perm('settings.manage'));
$router->post('/settings/general', [SettingsController::class, 'saveGeneral'], $perm('settings.manage'));

// Backups
$router->get('/backups', [BackupController::class, 'index'], $perm('backups.manage'));
$router->post('/backups/create', [BackupController::class, 'create'], $perm('backups.manage'));
$router->get('/backups/download/{id}', [BackupController::class, 'download'], $perm('backups.manage'));
$router->post('/backups/verify/{id}', [BackupController::class, 'verify'], $perm('backups.manage'));
$router->post('/backups/restore/{id}', [BackupController::class, 'restore'], $perm('backups.manage'));

// Users, Activity Logs, System Health
$router->get('/users', [UserController::class, 'index'], $perm('users.manage'));
$router->post('/users/store', [UserController::class, 'store'], $perm('users.manage'));
$router->post('/users/{id}/toggle', [UserController::class, 'toggle'], $perm('users.manage'));
$router->get('/logs/activity', [SystemController::class, 'activityLogs'], $perm('logs.view'));
$router->get('/health', [SystemController::class, 'health'], $perm('dashboard.view'));
