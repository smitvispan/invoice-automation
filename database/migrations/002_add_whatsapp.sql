CREATE TABLE IF NOT EXISTS `whatsapp_settings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `phone_number_id` VARCHAR(100) NOT NULL,
    `business_account_id` VARCHAR(100) NULL,
    `access_token_encrypted` TEXT NOT NULL,
    `template_name` VARCHAR(120) NOT NULL DEFAULT 'invoice_notification',
    `language_code` VARCHAR(20) NOT NULL DEFAULT 'en',
    `use_template` TINYINT(1) NOT NULL DEFAULT 1,
    `auto_send_on_invoice` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `whatsapp_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `invoice_id` INT UNSIGNED NULL,
    `client_id` INT UNSIGNED NULL,
    `recipient_mobile` VARCHAR(30) NOT NULL,
    `message_type` VARCHAR(40) NOT NULL DEFAULT 'template',
    `payload_summary` TEXT NULL,
    `status` ENUM('sent', 'failed') NOT NULL,
    `api_message_id` VARCHAR(150) NULL,
    `api_response` TEXT NULL,
    `error_message` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_wl_invoice` (`invoice_id`),
    INDEX `idx_wl_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
