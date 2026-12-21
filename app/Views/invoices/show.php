<?php use App\Helpers\Money; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h5 mb-0">Invoice <?= e($invoice['invoice_number']) ?></h2>
        <span class="badge bg-<?= $invoice['payment_status'] === 'paid' ? 'success' : 'warning' ?>"><?= strtoupper(str_replace('_', ' ', e($invoice['payment_status']))) ?></span>
        <span class="small text-muted ms-2">Balance Due: <strong><?= e(Money::format((float)$invoice['balance_due'], $invoice['currency'])) ?></strong></span>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(base_url('invoices/' . $invoice['id'] . '/pdf')) ?>" class="btn btn-sm btn-primary">Download PDF</a>
        <a href="<?= e(base_url('invoices/' . $invoice['id'] . '/pdf?inline=1')) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">Print / Open PDF</a>
        <?php if ($invoice['status'] !== 'cancelled'): ?>
        <form method="POST" action="<?= e(base_url('invoices/' . $invoice['id'] . '/send')) ?>">
            <?= \App\Helpers\Security::csrfField() ?>
            <button class="btn btn-sm btn-success">Send Email</button>
        </form>
        <form method="POST" action="<?= e(base_url('invoices/' . $invoice['id'] . '/whatsapp')) ?>">
            <?= \App\Helpers\Security::csrfField() ?>
            <button class="btn btn-sm btn-outline-success">Send WhatsApp</button>
        </form>
        <form method="POST" action="<?= e(base_url('invoices/' . $invoice['id'] . '/credit-note')) ?>" data-confirm="Issue a Credit Note against this invoice?">
            <?= \App\Helpers\Security::csrfField() ?>
            <button class="btn btn-sm btn-outline-warning">Credit Note</button>
        </form>
        <form method="POST" action="<?= e(base_url('invoices/' . $invoice['id'] . '/cancel')) ?>" data-confirm="Cancel this invoice?">
            <?= \App\Helpers\Security::csrfField() ?>
            <button class="btn btn-sm btn-outline-danger">Cancel</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="if-card p-2 bg-body-secondary">
            <iframe srcdoc="<?= e($previewHtml) ?>" title="Invoice Preview" style="width:100%; height:960px; border:none; background:#ffffff; border-radius:0.5rem; box-shadow:0 4px 16px rgba(15,23,42,0.08);"></iframe>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="if-card p-3 mb-3">
            <h3 class="h6 fw-semibold mb-2">Preview Template</h3>
            <form method="GET" class="d-flex gap-2">
                <select name="tpl" class="form-select form-select-sm">
                    <?php foreach ($templates as $t): ?>
                        <option value="<?= e($t['template_file']) ?>"><?= e($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-sm btn-outline-primary">Preview</button>
            </form>
        </div>
        <div class="if-card p-3">
            <h3 class="h6 fw-semibold mb-2">Payment & Status Update</h3>
            <?php if (empty($payments)): ?>
                <p class="small text-muted mb-2">No payments recorded yet.</p>
            <?php else: ?>
                <div class="mb-3">
                <?php foreach ($payments as $p): ?>
                    <div class="small border-bottom py-1">
                        <strong><?= e($p['receipt_number']) ?></strong> — <?= e(Money::format((float)$p['amount'], $invoice['currency'])) ?> on <?= e($p['payment_date']) ?> (<?= e($p['payment_method']) ?>)
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ((float)$invoice['balance_due'] > 0 && $invoice['status'] !== 'cancelled'): ?>
                <form method="POST" action="<?= e(base_url('payments/store')) ?>" class="border-top pt-3">
                    <?= \App\Helpers\Security::csrfField() ?>
                    <input type="hidden" name="invoice_id" value="<?= (int)$invoice['id'] ?>">
                    <input type="hidden" name="redirect_to_invoice" value="1">
                    <div class="mb-2">
                        <label class="form-label small mb-1">Amount (Balance: <?= e(Money::format((float)$invoice['balance_due'], $invoice['currency'])) ?>)</label>
                        <input type="number" step="0.01" max="<?= (float)$invoice['balance_due'] ?>" name="amount" class="form-control form-control-sm" value="<?= number_format((float)$invoice['balance_due'], 2, '.', '') ?>" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small mb-1">Date</label>
                            <input type="date" name="payment_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">Method</label>
                            <select name="payment_method" class="form-select form-select-sm">
                                <option value="upi">UPI</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="cash">Cash</option>
                                <option value="cheque">Cheque</option>
                                <option value="card">Card</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small mb-1">Reference / UTR (Optional)</label>
                        <input type="text" name="transaction_reference" class="form-control form-control-sm" placeholder="UTR / Ref No">
                    </div>
                    <button type="submit" class="btn btn-sm btn-success w-100">Mark Paid / Record Payment</button>
                </form>
            <?php else: ?>
                <div class="alert alert-success py-2 small mb-0">This invoice is fully <?= e($invoice['payment_status']) ?>.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
