-- InvoiceFlow AI Database Schema
-- Engine: InnoDB | Charset: utf8mb4 | All timestamps stored in UTC

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE,
    `slug` VARCHAR(50) NOT NULL UNIQUE,
    `description` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `module` VARCHAR(50) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
    `role_id` INT UNSIGNED NOT NULL,
    `permission_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`role_id`, `permission_id`),
    CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(190) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `status` ENUM('active', 'inactive', 'locked') NOT NULL DEFAULT 'active',
    `failed_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
    `locked_until` DATETIME NULL,
    `last_login_at` DATETIME NULL,
    `last_login_ip` VARCHAR(45) NULL,
    `reset_token_hash` VARCHAR(255) NULL,
    `reset_token_expires_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_role` (`role_id`),
    INDEX `idx_users_status` (`status`),
    CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_history` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL,
    `email` VARCHAR(190) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `user_agent` VARCHAR(500) NULL,
    `status` ENUM('success', 'failed', 'locked', 'logout') NOT NULL,
    `failure_reason` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_lh_user` (`user_id`),
    INDEX `idx_lh_email_created` (`email`, `created_at`),
    CONSTRAINT `fk_lh_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `companies` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `legal_name` VARCHAR(200) NOT NULL,
    `trade_name` VARCHAR(200) NULL,
    `email` VARCHAR(190) NOT NULL,
    `phone` VARCHAR(40) NULL,
    `website` VARCHAR(255) NULL,
    `address_line1` VARCHAR(255) NOT NULL,
    `address_line2` VARCHAR(255) NULL,
    `city` VARCHAR(100) NOT NULL,
    `state` VARCHAR(100) NOT NULL,
    `state_code` VARCHAR(10) NOT NULL,
    `postal_code` VARCHAR(20) NOT NULL,
    `country` VARCHAR(100) NOT NULL DEFAULT 'India',
    `gstin` VARCHAR(20) NULL,
    `pan` VARCHAR(20) NULL,
    `is_gst_registered` TINYINT(1) NOT NULL DEFAULT 1,
    `default_currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
    `logo_path` VARCHAR(255) NULL,
    `signature_path` VARCHAR(255) NULL,
    `brand_color` VARCHAR(20) NOT NULL DEFAULT '#2563eb',
    `bank_name` VARCHAR(150) NULL,
    `bank_account_name` VARCHAR(150) NULL,
    `bank_account_number` VARCHAR(60) NULL,
    `bank_ifsc` VARCHAR(30) NULL,
    `bank_branch` VARCHAR(150) NULL,
    `upi_id` VARCHAR(120) NULL,
    `upi_qr_enabled` TINYINT(1) NOT NULL DEFAULT 1,
    `default_payment_terms` TEXT NULL,
    `default_terms_conditions` TEXT NULL,
    `default_invoice_notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice_templates` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `slug` VARCHAR(80) NOT NULL UNIQUE,
    `description` VARCHAR(255) NULL,
    `template_file` VARCHAR(120) NOT NULL,
    `primary_color` VARCHAR(20) NOT NULL DEFAULT '#2563eb',
    `accent_color` VARCHAR(20) NOT NULL DEFAULT '#1e293b',
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_templates` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `slug` VARCHAR(80) NOT NULL UNIQUE,
    `category` ENUM('invoice', 'reminder', 'receipt', 'system') NOT NULL DEFAULT 'invoice',
    `subject` VARCHAR(255) NOT NULL,
    `body` TEXT NOT NULL,
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clients` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `client_code` VARCHAR(50) NULL UNIQUE,
    `client_name` VARCHAR(180) NOT NULL,
    `company_name` VARCHAR(200) NULL,
    `email` VARCHAR(190) NOT NULL,
    `mobile` VARCHAR(40) NULL,
    `gstin` VARCHAR(20) NULL,
    `pan` VARCHAR(20) NULL,
    `state` VARCHAR(100) NULL,
    `state_code` VARCHAR(10) NULL,
    `payment_terms_days` INT UNSIGNED NOT NULL DEFAULT 15,
    `payment_terms_text` VARCHAR(255) NULL,
    `invoice_template_id` INT UNSIGNED NULL,
    `email_template_id` INT UNSIGNED NULL,
    `reminders_enabled` TINYINT(1) NOT NULL DEFAULT 1,
    `billing_paused` TINYINT(1) NOT NULL DEFAULT 0,
    `notes` TEXT NULL,
    `status` ENUM('active', 'archived') NOT NULL DEFAULT 'active',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_clients_email` (`email`),
    INDEX `idx_clients_status` (`status`),
    INDEX `idx_clients_name` (`client_name`),
    CONSTRAINT `fk_clients_inv_tpl` FOREIGN KEY (`invoice_template_id`) REFERENCES `invoice_templates`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_clients_email_tpl` FOREIGN KEY (`email_template_id`) REFERENCES `email_templates`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `client_addresses` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `client_id` INT UNSIGNED NOT NULL,
    `address_type` ENUM('billing', 'shipping') NOT NULL DEFAULT 'billing',
    `address_line1` VARCHAR(255) NOT NULL,
    `address_line2` VARCHAR(255) NULL,
    `city` VARCHAR(100) NULL,
    `state` VARCHAR(100) NULL,
    `state_code` VARCHAR(10) NULL,
    `postal_code` VARCHAR(20) NULL,
    `country` VARCHAR(100) NOT NULL DEFAULT 'India',
    `is_primary` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_ca_client` (`client_id`),
    CONSTRAINT `fk_ca_client` FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `services` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(180) NOT NULL,
    `description` TEXT NULL,
    `hsn_sac_code` VARCHAR(30) NULL,
    `default_unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `default_gst_rate` DECIMAL(5,2) NOT NULL DEFAULT 18.00,
    `unit` VARCHAR(40) NOT NULL DEFAULT 'Unit',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_services_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `excel_imports` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `uploaded_by` INT UNSIGNED NOT NULL,
    `original_filename` VARCHAR(255) NOT NULL,
    `stored_filename` VARCHAR(255) NOT NULL,
    `file_size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `file_hash` VARCHAR(64) NOT NULL,
    `sheet_name` VARCHAR(120) NULL,
    `column_mapping_json` JSON NULL,
    `total_rows` INT UNSIGNED NOT NULL DEFAULT 0,
    `valid_rows` INT UNSIGNED NOT NULL DEFAULT 0,
    `invalid_rows` INT UNSIGNED NOT NULL DEFAULT 0,
    `duplicate_rows` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('uploaded', 'mapped', 'validated', 'approved', 'rejected', 'processed') NOT NULL DEFAULT 'uploaded',
    `approved_by` INT UNSIGNED NULL,
    `approved_at` DATETIME NULL,
    `error_summary` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_ei_status` (`status`),
    INDEX `idx_ei_hash` (`file_hash`),
    CONSTRAINT `fk_ei_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`),
    CONSTRAINT `fk_ei_approver` FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `excel_import_rows` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `import_id` INT UNSIGNED NOT NULL,
    `row_number` INT UNSIGNED NOT NULL,
    `billing_reference` VARCHAR(120) NULL,
    `raw_data_json` JSON NOT NULL,
    `normalized_data_json` JSON NULL,
    `validation_status` ENUM('pending', 'valid', 'invalid', 'duplicate', 'imported') NOT NULL DEFAULT 'pending',
    `errors_json` JSON NULL,
    `warnings_json` JSON NULL,
    `row_fingerprint` VARCHAR(64) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_eir_import_status` (`import_id`, `validation_status`),
    INDEX `idx_eir_fingerprint` (`row_fingerprint`),
    CONSTRAINT `fk_eir_import` FOREIGN KEY (`import_id`) REFERENCES `excel_imports`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `billing_schedules` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL DEFAULT 1,
    `client_id` INT UNSIGNED NOT NULL,
    `import_id` INT UNSIGNED NULL,
    `billing_reference` VARCHAR(120) NULL,
    `frequency` ENUM('one_time', 'monthly', 'quarterly', 'half_yearly', 'yearly', 'custom') NOT NULL DEFAULT 'one_time',
    `custom_interval_days` INT UNSIGNED NULL,
    `month_end_rule` ENUM('last_day', 'exact_or_last', 'next_month_first') NOT NULL DEFAULT 'exact_or_last',
    `invoice_date` DATE NOT NULL,
    `due_date` DATE NOT NULL,
    `send_time` TIME NOT NULL DEFAULT '10:00:00',
    `next_run_at` DATETIME NOT NULL,
    `last_run_at` DATETIME NULL,
    `items_json` JSON NOT NULL,
    `payment_terms` VARCHAR(255) NULL,
    `notes` TEXT NULL,
    `is_past_dated` TINYINT(1) NOT NULL DEFAULT 0,
    `past_date_approved` TINYINT(1) NOT NULL DEFAULT 0,
    `approved_by` INT UNSIGNED NULL,
    `approved_at` DATETIME NULL,
    `status` ENUM('pending_approval', 'active', 'paused', 'completed', 'cancelled', 'failed') NOT NULL DEFAULT 'pending_approval',
    `idempotency_key` VARCHAR(100) NOT NULL UNIQUE,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_bs_client` (`client_id`),
    INDEX `idx_bs_status_next` (`status`, `next_run_at`),
    INDEX `idx_bs_invoice_date` (`invoice_date`),
    CONSTRAINT `fk_bs_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`),
    CONSTRAINT `fk_bs_client` FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`),
    CONSTRAINT `fk_bs_import` FOREIGN KEY (`import_id`) REFERENCES `excel_imports`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_bs_approver` FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice_sequences` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL DEFAULT 1,
    `financial_year` VARCHAR(20) NOT NULL,
    `prefix` VARCHAR(30) NOT NULL DEFAULT 'INV',
    `last_number` INT UNSIGNED NOT NULL DEFAULT 0,
    `padding_length` INT UNSIGNED NOT NULL DEFAULT 4,
    `format_pattern` VARCHAR(100) NOT NULL DEFAULT '{PREFIX}-{FY}-{NUM}',
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_seq_company_fy_prefix` (`company_id`, `financial_year`, `prefix`),
    CONSTRAINT `fk_seq_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoices` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT UNSIGNED NOT NULL DEFAULT 1,
    `client_id` INT UNSIGNED NOT NULL,
    `schedule_id` INT UNSIGNED NULL,
    `template_id` INT UNSIGNED NULL,
    `invoice_number` VARCHAR(60) NOT NULL UNIQUE,
    `invoice_type` ENUM('tax_invoice', 'bill_of_supply', 'credit_note') NOT NULL DEFAULT 'tax_invoice',
    `parent_invoice_id` INT UNSIGNED NULL,
    `financial_year` VARCHAR(20) NOT NULL,
    `invoice_date` DATE NOT NULL,
    `due_date` DATE NOT NULL,
    `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
    `is_gst_applicable` TINYINT(1) NOT NULL DEFAULT 1,
    `place_of_supply_state` VARCHAR(100) NULL,
    `place_of_supply_code` VARCHAR(10) NULL,
    `tax_mode` ENUM('none', 'intra_state', 'inter_state') NOT NULL DEFAULT 'intra_state',
    `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `discount_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `taxable_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `cgst_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `sgst_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `igst_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `tax_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `round_off` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `grand_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `paid_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `balance_due` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `amount_in_words` VARCHAR(500) NULL,
    `payment_terms` VARCHAR(255) NULL,
    `notes` TEXT NULL,
    `terms_conditions` TEXT NULL,
    `status` ENUM('draft', 'finalized', 'sent', 'cancelled') NOT NULL DEFAULT 'finalized',
    `payment_status` ENUM('unpaid', 'partially_paid', 'paid', 'overdue', 'cancelled') NOT NULL DEFAULT 'unpaid',
    `pdf_path` VARCHAR(255) NULL,
    `pdf_generated_at` DATETIME NULL,
    `sent_at` DATETIME NULL,
    `cancelled_at` DATETIME NULL,
    `cancellation_reason` VARCHAR(255) NULL,
    `idempotency_key` VARCHAR(120) NULL UNIQUE,
    `created_by` INT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_inv_client` (`client_id`),
    INDEX `idx_inv_date` (`invoice_date`),
    INDEX `idx_inv_due_date` (`due_date`),
    INDEX `idx_inv_status` (`status`),
    INDEX `idx_inv_pay_status` (`payment_status`),
    INDEX `idx_inv_fy` (`financial_year`),
    CONSTRAINT `fk_inv_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`),
    CONSTRAINT `fk_inv_client` FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`),
    CONSTRAINT `fk_inv_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `billing_schedules`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_inv_template` FOREIGN KEY (`template_id`) REFERENCES `invoice_templates`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_inv_parent` FOREIGN KEY (`parent_invoice_id`) REFERENCES `invoices`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice_items` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `invoice_id` INT UNSIGNED NOT NULL,
    `service_id` INT UNSIGNED NULL,
    `service_name` VARCHAR(200) NOT NULL,
    `description` TEXT NULL,
    `hsn_sac_code` VARCHAR(30) NULL,
    `quantity` DECIMAL(12,3) NOT NULL DEFAULT 1.000,
    `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `taxable_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `gst_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `cgst_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `cgst_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `sgst_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `sgst_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `igst_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `igst_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `line_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    INDEX `idx_ii_invoice` (`invoice_id`),
    CONSTRAINT `fk_ii_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ii_service` FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `invoice_id` INT UNSIGNED NOT NULL,
    `client_id` INT UNSIGNED NOT NULL,
    `receipt_number` VARCHAR(60) NOT NULL UNIQUE,
    `amount` DECIMAL(15,2) NOT NULL,
    `payment_date` DATE NOT NULL,
    `payment_method` ENUM('bank_transfer', 'upi', 'cheque', 'cash', 'card', 'other') NOT NULL DEFAULT 'bank_transfer',
    `transaction_reference` VARCHAR(120) NULL,
    `notes` TEXT NULL,
    `recorded_by` INT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_pay_invoice` (`invoice_id`),
    INDEX `idx_pay_client` (`client_id`),
    INDEX `idx_pay_date` (`payment_date`),
    CONSTRAINT `fk_pay_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`),
    CONSTRAINT `fk_pay_client` FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`),
    CONSTRAINT `fk_pay_user` FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payment_reminders` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `invoice_id` INT UNSIGNED NOT NULL,
    `client_id` INT UNSIGNED NOT NULL,
    `reminder_type` ENUM('before_due', 'on_due', 'after_due') NOT NULL,
    `days_offset` INT NOT NULL,
    `scheduled_for` DATETIME NOT NULL,
    `status` ENUM('pending', 'sent', 'cancelled', 'failed', 'paused') NOT NULL DEFAULT 'pending',
    `sent_at` DATETIME NULL,
    `email_queue_id` BIGINT UNSIGNED NULL,
    `idempotency_key` VARCHAR(120) NOT NULL UNIQUE,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_pr_status_sched` (`status`, `scheduled_for`),
    INDEX `idx_pr_invoice` (`invoice_id`),
    CONSTRAINT `fk_pr_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pr_client` FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_queue` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `invoice_id` INT UNSIGNED NULL,
    `client_id` INT UNSIGNED NULL,
    `recipient_email` VARCHAR(190) NOT NULL,
    `recipient_name` VARCHAR(180) NULL,
    `subject` VARCHAR(255) NOT NULL,
    `body` TEXT NOT NULL,
    `attachment_path` VARCHAR(255) NULL,
    `email_type` ENUM('invoice', 'reminder', 'receipt', 'test', 'system') NOT NULL DEFAULT 'invoice',
    `status` ENUM('pending', 'processing', 'sent', 'failed', 'uncertain', 'cancelled') NOT NULL DEFAULT 'pending',
    `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
    `max_attempts` INT UNSIGNED NOT NULL DEFAULT 5,
    `scheduled_at` DATETIME NOT NULL,
    `next_retry_at` DATETIME NULL,
    `locked_by` VARCHAR(80) NULL,
    `locked_at` DATETIME NULL,
    `last_error` TEXT NULL,
    `smtp_response` TEXT NULL,
    `is_test_mode` TINYINT(1) NOT NULL DEFAULT 0,
    `idempotency_key` VARCHAR(120) NULL UNIQUE,
    `sent_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_eq_status_sched` (`status`, `scheduled_at`),
    INDEX `idx_eq_retry` (`status`, `next_retry_at`),
    INDEX `idx_eq_invoice` (`invoice_id`),
    CONSTRAINT `fk_eq_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_eq_client` FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `email_queue_id` BIGINT UNSIGNED NULL,
    `invoice_id` INT UNSIGNED NULL,
    `client_id` INT UNSIGNED NULL,
    `recipient_email` VARCHAR(190) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `status` ENUM('accepted_by_smtp', 'failed_temp', 'failed_perm', 'uncertain', 'test_redirected') NOT NULL,
    `smtp_code` VARCHAR(20) NULL,
    `smtp_response` TEXT NULL,
    `error_message` TEXT NULL,
    `attempt_number` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_el_queue` (`email_queue_id`),
    INDEX `idx_el_invoice` (`invoice_id`),
    INDEX `idx_el_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `automation_jobs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `job_type` ENUM('generate_invoice', 'send_email', 'payment_reminder', 'recurring_rollover', 'backup', 'health_check') NOT NULL,
    `reference_type` VARCHAR(50) NULL,
    `reference_id` BIGINT UNSIGNED NULL,
    `payload_json` JSON NULL,
    `status` ENUM('pending', 'running', 'completed', 'failed', 'cancelled') NOT NULL DEFAULT 'pending',
    `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
    `max_attempts` INT UNSIGNED NOT NULL DEFAULT 3,
    `scheduled_at` DATETIME NOT NULL,
    `started_at` DATETIME NULL,
    `completed_at` DATETIME NULL,
    `locked_by` VARCHAR(80) NULL,
    `locked_at` DATETIME NULL,
    `last_error` TEXT NULL,
    `idempotency_key` VARCHAR(120) NOT NULL UNIQUE,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_aj_status_sched` (`status`, `scheduled_at`),
    INDEX `idx_aj_type` (`job_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `automation_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `agent_name` VARCHAR(80) NOT NULL,
    `action` VARCHAR(120) NOT NULL,
    `status` ENUM('info', 'success', 'warning', 'error') NOT NULL DEFAULT 'info',
    `reference_type` VARCHAR(50) NULL,
    `reference_id` BIGINT UNSIGNED NULL,
    `message` TEXT NOT NULL,
    `context_json` JSON NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_al_agent` (`agent_name`),
    INDEX `idx_al_status` (`status`),
    INDEX `idx_al_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `system_settings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `setting_group` VARCHAR(60) NOT NULL,
    `setting_key` VARCHAR(100) NOT NULL UNIQUE,
    `setting_value` TEXT NULL,
    `value_type` ENUM('string', 'integer', 'boolean', 'json', 'encrypted') NOT NULL DEFAULT 'string',
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_ss_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `smtp_settings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `provider_preset` ENUM('gmail', 'outlook', 'hostinger', 'custom') NOT NULL DEFAULT 'custom',
    `host` VARCHAR(190) NOT NULL,
    `port` INT UNSIGNED NOT NULL DEFAULT 587,
    `encryption` ENUM('tls', 'ssl', 'none') NOT NULL DEFAULT 'tls',
    `username` VARCHAR(190) NOT NULL,
    `password_encrypted` TEXT NOT NULL,
    `from_name` VARCHAR(150) NOT NULL,
    `from_email` VARCHAR(190) NOT NULL,
    `reply_to_email` VARCHAR(190) NULL,
    `rate_limit_per_minute` INT UNSIGNED NOT NULL DEFAULT 30,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_tested_at` DATETIME NULL,
    `last_test_status` VARCHAR(50) NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(60) NULL,
    `entity_id` BIGINT UNSIGNED NULL,
    `old_values_json` JSON NULL,
    `new_values_json` JSON NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(500) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_audit_user` (`user_id`),
    INDEX `idx_audit_entity` (`entity_type`, `entity_id`),
    INDEX `idx_audit_created` (`created_at`),
    CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `backup_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `backup_type` ENUM('database', 'invoices', 'config', 'full') NOT NULL DEFAULT 'database',
    `filename` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(500) NOT NULL,
    `file_size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `sha256_hash` VARCHAR(64) NOT NULL,
    `status` ENUM('completed', 'failed', 'verified', 'restored') NOT NULL DEFAULT 'completed',
    `created_by` INT UNSIGNED NULL,
    `notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_bl_created` (`created_at`),
    CONSTRAINT `fk_bl_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notifications` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL,
    `title` VARCHAR(180) NOT NULL,
    `message` TEXT NOT NULL,
    `level` ENUM('info', 'success', 'warning', 'danger') NOT NULL DEFAULT 'info',
    `link` VARCHAR(255) NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_notif_user_read` (`user_id`, `is_read`),
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
