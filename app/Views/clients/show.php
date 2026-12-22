<?php use App\Helpers\Money; ?>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="if-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Client Profile</h2>
                <div class="d-flex gap-1">
                    <form method="POST" action="<?= e(base_url('clients/' . $client['id'] . '/toggle-billing')) ?>">
                        <?= \App\Helpers\Security::csrfField() ?>
                        <button class="btn btn-sm btn-outline-<?= $client['billing_paused'] ? 'success' : 'warning' ?>">
                            <?= $client['billing_paused'] ? 'Resume Billing' : 'Pause Billing' ?>
                        </button>
                    </form>
                    <form method="POST" action="<?= e(base_url('clients/' . $client['id'] . '/archive')) ?>" data-confirm="Archive this client?">
                        <?= \App\Helpers\Security::csrfField() ?>
                        <button class="btn btn-sm btn-outline-danger">Archive</button>
                    </form>
                </div>
            </div>
            <form method="POST" action="<?= e(base_url('clients/' . $client['id'] . '/update')) ?>">
                <?= \App\Helpers\Security::csrfField() ?>
                <div class="row g-2">
                    <div class="col-12"><label class="form-label small">Client Name</label><input type="text" name="client_name" class="form-control form-control-sm" value="<?= e($client['client_name']) ?>" required></div>
                    <div class="col-12"><label class="form-label small">Company Name</label><input type="text" name="company_name" class="form-control form-control-sm" value="<?= e($client['company_name']) ?>"></div>
                    <div class="col-6"><label class="form-label small">Email</label><input type="email" name="email" class="form-control form-control-sm" value="<?= e($client['email']) ?>" required></div>
                    <div class="col-6"><label class="form-label small">Mobile</label><input type="text" name="mobile" class="form-control form-control-sm" value="<?= e($client['mobile']) ?>"></div>
                    <div class="col-4"><label class="form-label small">GSTIN</label><input type="text" name="gstin" class="form-control form-control-sm" value="<?= e($client['gstin']) ?>"></div>
                    <div class="col-4">
                        <label class="form-label small">State</label>
                        <select name="state" class="form-select form-select-sm if-state-select" data-code-target="#editClientStateCode">
                            <?= \App\Helpers\IndiaStates::renderOptions($client['state'] ?? '') ?>
                        </select>
                    </div>
                    <div class="col-4"><label class="form-label small">State Code</label><input type="text" name="state_code" id="editClientStateCode" class="form-control form-control-sm" value="<?= e($client['state_code']) ?>" readonly></div>
                    <div class="col-6">
                        <label class="form-label small">Invoice Template</label>
                        <select name="invoice_template_id" class="form-select form-select-sm">
                            <option value="">System Default</option>
                            <?php foreach ($invTemplates as $t): ?>
                                <option value="<?= $t['id'] ?>" <?= (string)$client['invoice_template_id'] === (string)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Email Template</label>
                        <select name="email_template_id" class="form-select form-select-sm">
                            <option value="">System Default</option>
                            <?php foreach ($emailTemplates as $et): ?>
                                <option value="<?= $et['id'] ?>" <?= (string)$client['email_template_id'] === (string)$et['id'] ? 'selected' : '' ?>><?= e($et['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label small">Payment Terms (Days)</label><input type="number" name="payment_terms_days" class="form-control form-control-sm" value="<?= (int)$client['payment_terms_days'] ?>"></div>
                    <div class="col-6 pt-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="reminders_enabled" value="1" <?= $client['reminders_enabled'] ? 'checked' : '' ?>>
                            <label class="form-check-label small">Payment Reminders Enabled</label>
                        </div>
                    </div>
                    <div class="col-12"><label class="form-label small">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"><?= e($client['notes']) ?></textarea></div>
                    <div class="col-12 mt-2"><button type="submit" class="btn btn-primary btn-sm">Update Client</button></div>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="if-card p-4 mb-3">
            <h3 class="h6 fw-semibold mb-2">Invoice History</h3>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Invoice #</th><th>Date</th><th>Total</th><th>Balance</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($invoices as $inv): ?>
                        <tr>
                            <td><a href="<?= e(base_url('invoices/' . $inv['id'])) ?>"><?= e($inv['invoice_number']) ?></a></td>
                            <td><?= e($inv['invoice_date']) ?></td>
                            <td><?= e(Money::format((float)$inv['grand_total'])) ?></td>
                            <td><?= e(Money::format((float)$inv['balance_due'])) ?></td>
                            <td><span class="badge bg-secondary"><?= e($inv['payment_status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="if-card p-4">
            <h3 class="h6 fw-semibold mb-2">Payment & Communication History</h3>
            <div class="small text-muted mb-2"><?= count($payments) ?> payments recorded | <?= count($emails) ?> emails logged | <?= count($schedules) ?> billing schedules</div>
            <?php foreach ($payments as $p): ?>
                <div class="small border-bottom py-1">Receipt <strong><?= e($p['receipt_number']) ?></strong>: <?= e(Money::format((float)$p['amount'])) ?> on <?= e($p['payment_date']) ?> (<?= e($p['invoice_number']) ?>)</div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
