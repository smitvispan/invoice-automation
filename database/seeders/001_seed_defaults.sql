-- Default Seed Data for InvoiceFlow AI

INSERT INTO `roles` (`id`, `name`, `slug`, `description`) VALUES
(1, 'Administrator', 'admin', 'Full system access including settings, users, backups, and automation'),
(2, 'Accountant', 'accountant', 'Manage clients, Excel imports, invoices, payments, reminders, and reports'),
(3, 'Viewer', 'viewer', 'Read-only access to dashboard, invoices, clients, and reports')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `permissions` (`name`, `slug`, `module`) VALUES
('View Dashboard', 'dashboard.view', 'dashboard'),
('Manage Clients', 'clients.manage', 'clients'),
('View Clients', 'clients.view', 'clients'),
('Upload Excel', 'excel.upload', 'excel'),
('Approve Imports', 'excel.approve', 'excel'),
('View Invoices', 'invoices.view', 'invoices'),
('Create Invoices', 'invoices.create', 'invoices'),
('Cancel Invoices', 'invoices.cancel', 'invoices'),
('Download Invoices', 'invoices.download', 'invoices'),
('Manage Payments', 'payments.manage', 'payments'),
('View Payments', 'payments.view', 'payments'),
('Manage Automation', 'automation.manage', 'automation'),
('View Reports', 'reports.view', 'reports'),
('Export Reports', 'reports.export', 'reports'),
('Manage Settings', 'settings.manage', 'settings'),
('Manage Backups', 'backups.manage', 'backups'),
('Manage Users', 'users.manage', 'users'),
('View Logs', 'logs.view', 'logs')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Admin gets all permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, `id` FROM `permissions`;

-- Accountant gets operational permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 2, `id` FROM `permissions` WHERE `slug` IN (
    'dashboard.view', 'clients.manage', 'clients.view',
    'excel.upload', 'excel.approve',
    'invoices.view', 'invoices.create', 'invoices.cancel', 'invoices.download',
    'payments.manage', 'payments.view',
    'reports.view', 'reports.export'
);

-- Viewer gets read-only permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 3, `id` FROM `permissions` WHERE `slug` IN (
    'dashboard.view', 'clients.view', 'invoices.view', 'invoices.download', 'payments.view', 'reports.view'
);

-- Default Company Profile
INSERT INTO `companies` (
    `id`, `legal_name`, `trade_name`, `email`, `phone`,
    `address_line1`, `city`, `state`, `state_code`, `postal_code`, `country`,
    `is_gst_registered`, `default_currency`, `brand_color`,
    `default_payment_terms`, `default_terms_conditions`
) VALUES (
    1, 'InvoiceFlow Solutions Pvt. Ltd.', 'InvoiceFlow AI', 'billing@example.com', '+91-9876543210',
    '101 Tech Park, SG Highway', 'Ahmedabad', 'Gujarat', '24', '380015', 'India',
    1, 'INR', '#2563eb',
    'Payment due within 15 days of invoice date.',
    '1. Please quote invoice number on all payments.\n2. Subject to local jurisdiction.'
) ON DUPLICATE KEY UPDATE `id` = `id`;

-- 5 Built-in Invoice Templates
INSERT INTO `invoice_templates` (`name`, `slug`, `description`, `template_file`, `primary_color`, `accent_color`, `is_default`) VALUES
('Modern Professional', 'modern-professional', 'Clean contemporary layout with accent header bar and clear summary card', 'modern_professional.php', '#2563eb', '#0f172a', 1),
('Minimal Corporate', 'minimal-corporate', 'Ultra-clean monochrome corporate style with sharp typography', 'minimal_corporate.php', '#111827', '#4b5563', 0),
('Premium Business', 'premium-business', 'Executive navy and gold-accented invoice layout', 'premium_business.php', '#1e3a8a', '#b45309', 0),
('GST Tax Invoice', 'gst-tax-invoice', 'Indian GST compliant tax invoice with HSN/SAC, CGST, SGST, IGST breakdown', 'gst_tax_invoice.php', '#0f766e', '#134e4a', 0),
('Classic Invoice', 'classic-invoice', 'Traditional bordered business invoice format', 'classic_invoice.php', '#374151', '#1f2937', 0)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Default Email Templates
INSERT INTO `email_templates` (`name`, `slug`, `category`, `subject`, `body`, `is_default`) VALUES
(
    'Standard Invoice Email',
    'default-invoice',
    'invoice',
    'Invoice {{invoice_number}} – {{company_name}}',
    "Dear {{client_name}},\n\nPlease find attached your invoice for {{service_name}}.\n\nInvoice Number: {{invoice_number}}\nInvoice Date: {{invoice_date}}\nTotal Amount: {{total_amount}}\nPayment Due Date: {{due_date}}\n\nKindly arrange payment according to the mentioned payment terms.\n\nThank you for your continued business.\n\nBest regards,\n{{company_name}}",
    1
),
(
    'Payment Reminder - Before Due Date',
    'reminder-before-due',
    'reminder',
    'Upcoming Payment Reminder: Invoice {{invoice_number}} due on {{due_date}}',
    "Dear {{client_name}},\n\nThis is a friendly reminder that payment for Invoice {{invoice_number}} (Balance Due: {{balance_due}}) is due on {{due_date}}.\n\nPlease ignore this message if you have already remitted the payment.\n\nBest regards,\n{{company_name}}",
    1
),
(
    'Payment Reminder - Overdue',
    'reminder-overdue',
    'reminder',
    'Overdue Payment Notice: Invoice {{invoice_number}} – {{company_name}}',
    "Dear {{client_name}},\n\nOur records show that Invoice {{invoice_number}} dated {{invoice_date}} with an outstanding balance of {{balance_due}} was due on {{due_date}}.\n\nKindly arrange payment at the earliest convenience.\n\nBest regards,\n{{company_name}}",
    0
),
(
    'Payment Receipt Confirmation',
    'payment-receipt',
    'receipt',
    'Payment Receipt {{receipt_number}} for Invoice {{invoice_number}}',
    "Dear {{client_name}},\n\nWe have received your payment of {{payment_amount}} on {{payment_date}} (Ref: {{transaction_reference}}) against Invoice {{invoice_number}}.\n\nRemaining Balance: {{balance_due}}\n\nThank you for your prompt payment.\n\nBest regards,\n{{company_name}}",
    1
)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Default System Settings
INSERT INTO `system_settings` (`setting_group`, `setting_key`, `setting_value`, `value_type`) VALUES
('general', 'app_name', 'InvoiceFlow AI', 'string'),
('general', 'timezone', 'Asia/Kolkata', 'string'),
('general', 'currency', 'INR', 'string'),
('general', 'date_format', 'd M Y', 'string'),
('automation', 'automation_enabled', '1', 'boolean'),
('automation', 'test_mode', '1', 'boolean'),
('automation', 'test_recipient_email', 'admin@example.com', 'string'),
('automation', 'last_cron_run_at', '', 'string'),
('automation', 'email_rate_limit_per_min', '30', 'integer'),
('automation', 'max_email_retries', '5', 'integer'),
('reminders', 'reminders_enabled', '1', 'boolean'),
('reminders', 'reminder_offsets', '[-3, 0, 3, 7, 15]', 'json'),
('tax', 'gst_enabled', '1', 'boolean'),
('tax', 'default_gst_rate', '18.00', 'string'),
('tax', 'invoice_prefix', 'INV', 'string'),
('tax', 'invoice_number_format', '{PREFIX}-{FY}-{NUM}', 'string'),
('tax', 'invoice_padding', '4', 'integer'),
('backup', 'backup_retention_days', '30', 'integer')
ON DUPLICATE KEY UPDATE `setting_key` = `setting_key`;
