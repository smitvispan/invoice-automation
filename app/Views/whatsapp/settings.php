<?php use App\Helpers\DateHelper; ?>
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="if-card p-4">
            <h2 class="h5 mb-3">WhatsApp Cloud API Configuration</h2>
            <form method="POST" action="<?= e(base_url('whatsapp/save')) ?>">
                <?= \App\Helpers\Security::csrfField() ?>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small">Phone Number ID *</label>
                        <input type="text" name="phone_number_id" class="form-control form-control-sm" value="<?= e($wa['phone_number_id'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Business Account ID (WABA)</label>
                        <input type="text" name="business_account_id" class="form-control form-control-sm" value="<?= e($wa['business_account_id'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label small">Permanent Access Token</label>
                        <input type="password" name="access_token" class="form-control form-control-sm" placeholder="Leave blank to keep existing encrypted token">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Approved Template Name</label>
                        <input type="text" name="template_name" class="form-control form-control-sm" value="<?= e($wa['template_name'] ?? 'invoice_notification') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Language Code</label>
                        <input type="text" name="language_code" class="form-control form-control-sm" value="<?= e($wa['language_code'] ?? 'en') ?>">
                    </div>
                    <div class="col-md-4 pt-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="use_template" value="1" id="waTpl" <?= !isset($wa['use_template']) || $wa['use_template'] ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="waTpl">Use Approved Template</label>
                        </div>
                    </div>
                    <div class="col-md-4 pt-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="auto_send_on_invoice" value="1" id="waAuto" <?= !empty($wa['auto_send_on_invoice']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="waAuto">Auto-send on Schedule</label>
                        </div>
                    </div>
                    <div class="col-md-4 pt-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="waAct" <?= !isset($wa['is_active']) || $wa['is_active'] ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="waAct">Enable WhatsApp</label>
                        </div>
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-primary btn-sm">Save WhatsApp Settings</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="if-card p-4">
            <h2 class="h6 fw-semibold mb-3">Send Test WhatsApp Message</h2>
            <form method="POST" action="<?= e(base_url('whatsapp/test')) ?>">
                <?= \App\Helpers\Security::csrfField() ?>
                <div class="mb-2">
                    <label class="form-label small">Recipient Mobile (with country code, e.g. 919876543210)</label>
                    <input type="text" name="test_mobile" class="form-control form-control-sm" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Message</label>
                    <textarea name="test_message" class="form-control form-control-sm" rows="3">Hello from InvoiceFlow AI! Your WhatsApp integration is working.</textarea>
                </div>
                <button type="submit" class="btn btn-success btn-sm w-100">Send Test WhatsApp</button>
            </form>
        </div>
    </div>
</div>

<div class="if-card p-4">
    <h2 class="h6 fw-semibold mb-3">WhatsApp Delivery Logs</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead><tr><th>Time</th><th>Mobile</th><th>Type</th><th>Status</th><th>Message ID / Error</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td><?= e(DateHelper::toLocal($l['created_at'])) ?></td>
                    <td><?= e($l['recipient_mobile']) ?></td>
                    <td><?= e($l['message_type']) ?></td>
                    <td><span class="badge bg-<?= $l['status'] === 'sent' ? 'success' : 'danger' ?>"><?= e($l['status']) ?></span></td>
                    <td class="small"><?= e($l['api_message_id'] ?: $l['error_message']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
