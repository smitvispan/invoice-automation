# InvoiceFlow AI – Automated Invoice & Billing Management System

A standalone, production-ready invoice automation web application built with **Core PHP 8.2+**, **MySQL 8+**, **Bootstrap 5**, **PhpSpreadsheet**, **mPDF**, **PHPMailer**, and **Server Cron Jobs** — with zero dependency on paid AI APIs or external frameworks.

## Key Features

- **Intelligent Excel/CSV Import**: Drag-and-drop `.xlsx`, `.xls`, and `.csv` upload, multi-sheet selection, deterministic alias-based column mapping with confidence scores, row-level validation with suggested corrections, duplicate detection, and multi-item invoice grouping via `Billing Reference`.
- **Automatic Scheduling Engine**: Server-side 1-minute PHP cron (`cron/scheduler.php`) with database job claiming, idempotency keys, recurring billing (`monthly`, `quarterly`, `half_yearly`, `yearly`, `custom`) with month-end handling, past-date approval gate, and missed-schedule recovery.
- **Professional PDF Invoices**: 5 A4 mPDF templates (*Modern Professional*, *Minimal Corporate*, *Premium Business*, *GST Tax Invoice*, *Classic Invoice*), custom logo & brand colors, CGST/SGST/IGST & non-GST support, amount in words, and built-in UPI QR codes.
- **Automated Email Delivery**: PHPMailer SMTP (Gmail, Outlook, Hostinger, Custom) with AES-256 encrypted credentials, rate limiting, exponential backoff retries, test mode redirection, and uncertain delivery flagging.
- **Payments & Automatic Reminders**: Manual full/partial payment recording, automatic balance & status calculation, configurable due-date reminders (`-3, 0, +3, +7, +15` days) that auto-stop when paid or cancelled.
- **11 Rule-Based Automation Agents**: `ExcelIntelligenceAgent`, `DataValidationAgent`, `DuplicateDetectionAgent`, `TaxCalculationAgent`, `InvoiceGenerationAgent`, `SchedulerAgent`, `CommunicationAgent`, `PaymentReminderAgent`, `ErrorRecoveryAgent`, `SystemHealthAgent`, and `SecurityAgent`.
- **Reports, Backups & RBAC**: 11 exportable reports (CSV/Excel/PDF with formula-injection protection), SHA-256 verified database/PDF/config backups with pre-restore safety backup, and Admin/Accountant/Viewer roles.

## Local Installation (LAMPP / XAMPP)

1. Place `invoiceflow-ai/` in `/opt/lampp/htdocs/invoiceflow-ai/` (or your web root).
2. Install Composer dependencies (if not already present):
   ```bash
   composer install --no-interaction
   ```
3. Ensure `storage/` is writable by the web server:
   ```bash
   chmod -R 775 storage/
   ```
4. Open `http://localhost/invoiceflow-ai/public/install` in your browser and complete the Setup Wizard (creates `.env`, runs `database/migrations/001_create_schema.sql` and `database/seeders/001_seed_defaults.sql`, and creates your Administrator account).
5. Configure the cron job:
   ```bash
   * * * * * /usr/bin/php /opt/lampp/htdocs/invoiceflow-ai/cron/scheduler.php >> /dev/null 2>&1
   ```

## Production Shared Hosting Deployment

1. Point your domain's document root to `invoiceflow-ai/public/` so `config/`, `storage/`, `database/`, and `.env` remain outside the public web root.
2. Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`, and enable `SESSION_SECURE=true` over HTTPS.
3. Add the 1-minute cron command in cPanel/hPanel pointing to `cron/scheduler.php`.
4. Configure SMTP in **Settings → SMTP Settings** and test delivery in **Test Mode** before switching to **Production Mode** in the **Automation Control Center**.

## Security Checklist

- [x] PDO prepared statements across all queries
- [x] CSRF tokens on all POST forms
- [x] `password_hash()` / `password_verify()` and failed-login rate limiting
- [x] AES-256-CBC encrypted SMTP passwords
- [x] `.htaccess` blocking direct access to `storage/` and `config/`
- [x] Path traversal protection (`Security::safePath`)
- [x] CSV formula injection sanitization (`Security::sanitizeCsvCell`)
- [x] PhpSpreadsheet `setReadDataOnly(true)` (no macro execution)

## Running Automated Tests

```bash
./vendor/bin/phpunit
```
