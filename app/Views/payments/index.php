<?php use App\Helpers\Money; ?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="if-card p-4">
            <h2 class="h6 fw-semibold mb-3">Record Payment</h2>
            <form method="POST" action="<?= e(base_url('payments/store')) ?>">
                <?= \App\Helpers\Security::csrfField() ?>
                <div class="mb-2">
                    <label class="form-label small">Invoice *</label>
                    <select name="invoice_id" class="form-select form-select-sm" required>
                        <option value="">-- Select Unpaid Invoice --</option>
                        <?php foreach ($unpaidInvoices as $inv): ?>
                            <option value="<?= (int)$inv['id'] ?>">
                                <?= e($inv['invoice_number']) ?> — <?= e($inv['company_name'] ?: $inv['client_name']) ?> (Due: <?= e(Money::format((float)$inv['balance_due'], $inv['currency'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small">Amount *</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" required></div>
                <div class="mb-2"><label class="form-label small">Payment Date *</label><input type="date" name="payment_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                <div class="mb-2">
                    <label class="form-label small">Method</label>
                    <select name="payment_method" class="form-select form-select-sm">
                        <option value="bank_transfer">Bank Transfer / NEFT / RTGS</option>
                        <option value="upi">UPI</option>
                        <option value="cheque">Cheque</option>
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small">Transaction Reference</label><input type="text" name="transaction_reference" class="form-control form-control-sm"></div>
                <div class="mb-3"><label class="form-label small">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Record Payment</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="if-card p-4">
            <h2 class="h6 fw-semibold mb-3">Payment History</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Receipt #</th><th>Invoice #</th><th>Client</th><th>Date</th><th>Method</th><th>Amount</th></tr></thead>
                    <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td><strong><?= e($p['receipt_number']) ?></strong></td>
                            <td><a href="<?= e(base_url('invoices/' . $p['invoice_id'])) ?>"><?= e($p['invoice_number']) ?></a></td>
                            <td><?= e($p['company_name'] ?: $p['client_name']) ?></td>
                            <td><?= e($p['payment_date']) ?></td>
                            <td><?= ucwords(str_replace('_', ' ', e($p['payment_method']))) ?></td>
                            <td class="text-success fw-semibold"><?= e(Money::format((float)$p['amount'], $p['currency'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
