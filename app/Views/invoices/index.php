<?php use App\Helpers\Money; ?>
<div class="if-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Invoice # or client..." value="<?= e($q) ?>">
            <select name="status" class="form-select form-select-sm" style="width:auto;">
                <option value="">All Payment Statuses</option>
                <?php foreach (['unpaid', 'partially_paid', 'paid', 'overdue', 'cancelled'] as $st): ?>
                    <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-outline-secondary">Filter</button>
        </form>
        <a href="<?= e(base_url('invoices/create')) ?>" class="btn btn-primary btn-sm">+ Create Invoice</a>
    </div>

    <form method="POST" action="<?= e(base_url('invoices/bulk-download')) ?>">
        <?= \App\Helpers\Security::csrfField() ?>
        <div class="mb-2">
            <button type="submit" class="btn btn-sm btn-outline-primary">Download Selected PDFs (ZIP)</button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th><input type="checkbox" onclick="document.querySelectorAll('.inv-chk').forEach(c=>c.checked=this.checked)"></th>
                        <th>Invoice #</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Due Date</th>
                        <th>Total</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($invoices as $inv): ?>
                    <tr>
                        <td><input type="checkbox" name="invoice_ids[]" value="<?= (int)$inv['id'] ?>" class="inv-chk"></td>
                        <td><a href="<?= e(base_url('invoices/' . $inv['id'])) ?>" class="fw-semibold text-decoration-none"><?= e($inv['invoice_number']) ?></a></td>
                        <td><?= e($inv['company_name'] ?: $inv['client_name']) ?></td>
                        <td><?= e($inv['invoice_date']) ?></td>
                        <td><?= e($inv['due_date']) ?></td>
                        <td><?= e(Money::format((float)$inv['grand_total'], $inv['currency'])) ?></td>
                        <td><?= e(Money::format((float)$inv['balance_due'], $inv['currency'])) ?></td>
                        <td>
                            <span class="badge bg-<?= match($inv['payment_status']) { 'paid' => 'success', 'overdue' => 'danger', 'partially_paid' => 'info', 'cancelled' => 'secondary', default => 'warning' } ?>">
                                <?= ucwords(str_replace('_', ' ', e($inv['payment_status']))) ?>
                            </span>
                        </td>
                        <td>
                            <a href="<?= e(base_url('invoices/' . $inv['id'])) ?>" class="btn btn-sm btn-outline-secondary">Preview</a>
                            <a href="<?= e(base_url('invoices/' . $inv['id'] . '/pdf')) ?>" class="btn btn-sm btn-outline-primary">PDF</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>
</div>
