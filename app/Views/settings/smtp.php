<div class="row g-3">
    <div class="col-lg-8">
        <div class="if-card p-4">
            <h2 class="h5 mb-3">SMTP Email Configuration</h2>
            <form method="POST" action="<?= e(base_url('settings/smtp')) ?>">
                <?= \App\Helpers\Security::csrfField() ?>
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label small">Provider Preset</label>
                        <select name="provider_preset" id="smtpPreset" class="form-select form-select-sm" onchange="applySmtpPreset(this.value)">
                            <option value="custom" <?= ($smtp['provider_preset'] ?? '') === 'custom' ? 'selected' : '' ?>>Custom SMTP</option>
                            <option value="gmail" <?= ($smtp['provider_preset'] ?? '') === 'gmail' ? 'selected' : '' ?>>Gmail SMTP</option>
                            <option value="outlook" <?= ($smtp['provider_preset'] ?? '') === 'outlook' ? 'selected' : '' ?>>Outlook / M365</option>
                            <option value="hostinger" <?= ($smtp['provider_preset'] ?? '') === 'hostinger' ? 'selected' : '' ?>>Hostinger SMTP</option>
                        </select>
                    </div>
                    <div class="col-md-5"><label class="form-label small">SMTP Host *</label><input type="text" name="host" id="smtpHost" class="form-control form-control-sm" value="<?= e($smtp['host'] ?? '') ?>" required></div>
                    <div class="col-md-3"><label class="form-label small">Port *</label><input type="number" name="port" id="smtpPort" class="form-control form-control-sm" value="<?= e($smtp['port'] ?? 587) ?>" required></div>
                    <div class="col-md-4">
                        <label class="form-label small">Encryption</label>
                        <select name="encryption" id="smtpEnc" class="form-select form-select-sm">
                            <option value="tls" <?= ($smtp['encryption'] ?? '') === 'tls' ? 'selected' : '' ?>>TLS (STARTTLS)</option>
                            <option value="ssl" <?= ($smtp['encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                            <option value="none" <?= ($smtp['encryption'] ?? '') === 'none' ? 'selected' : '' ?>>None</option>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small">Username *</label><input type="text" name="username" class="form-control form-control-sm" value="<?= e($smtp['username'] ?? '') ?>" required></div>
                    <div class="col-md-4"><label class="form-label small">Password / App Password</label><input type="password" name="password" class="form-control form-control-sm" placeholder="Leave blank to keep existing"></div>
                    <div class="col-md-4"><label class="form-label small">Sender Name *</label><input type="text" name="from_name" class="form-control form-control-sm" value="<?= e($smtp['from_name'] ?? 'InvoiceFlow AI') ?>" required></div>
                    <div class="col-md-4"><label class="form-label small">Sender Email *</label><input type="email" name="from_email" class="form-control form-control-sm" value="<?= e($smtp['from_email'] ?? '') ?>" required></div>
                    <div class="col-md-4"><label class="form-label small">Reply-To Email</label><input type="email" name="reply_to_email" class="form-control form-control-sm" value="<?= e($smtp['reply_to_email'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="form-label small">Rate Limit (emails/min)</label><input type="number" name="rate_limit_per_minute" class="form-control form-control-sm" value="<?= e($smtp['rate_limit_per_minute'] ?? 30) ?>"></div>
                    <div class="col-12 mt-2"><button type="submit" class="btn btn-primary btn-sm">Save SMTP Settings</button></div>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="if-card p-4">
            <h2 class="h6 fw-semibold mb-3">Test SMTP Connection</h2>
            <form method="POST" action="<?= e(base_url('settings/smtp/test')) ?>">
                <?= \App\Helpers\Security::csrfField() ?>
                <div class="mb-2"><label class="form-label small">Send Test Email To</label><input type="email" name="test_email" class="form-control form-control-sm" required></div>
                <button type="submit" class="btn btn-outline-success btn-sm w-100">Send Test Email</button>
            </form>
            <?php if (!empty($smtp['last_tested_at'])): ?>
                <div class="small text-muted mt-3">Last Tested: <?= e($smtp['last_tested_at']) ?> (<?= e($smtp['last_test_status']) ?>)</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
function applySmtpPreset(val) {
    const map = {
        gmail: { host: 'smtp.gmail.com', port: 587, enc: 'tls' },
        outlook: { host: 'smtp.office365.com', port: 587, enc: 'tls' },
        hostinger: { host: 'smtp.hostinger.com', port: 465, enc: 'ssl' }
    };
    if (map[val]) {
        document.getElementById('smtpHost').value = map[val].host;
        document.getElementById('smtpPort').value = map[val].port;
        document.getElementById('smtpEnc').value = map[val].enc;
    }
}
</script>
