<?php use App\Helpers\Money; ?>
<div class="if-card p-4">
    <h2 class="h5 mb-3">Outstanding & Overdue Invoices</h2>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Invoice #</th><th>Client</th><th>Due Date</th><th>Grand Total</th><th>Paid</th><th>Balance Due</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($invoices as $inv): ?>
                <tr>
                    <td><a href="<?= e(base_url('invoices/' . $inv['id'])) ?>"><?= e($inv['invoice_number']) ?></a></td>
                    <td><?= e($inv['company_name'] ?: $inv['client_name']) ?><br><small class="text-muted"><?= e($inv['email']) ?></small></td>
                    <td><?= e($inv['due_date']) ?></td>
                    <td><?= e(Money::format((float)$inv['grand_total'], $inv['currency'])) ?></td>
                    <td><?= e(Money::format((float)$inv['paid_amount'], $inv['currency'])) ?></td>
                    <td class="fw-bold text-danger"><?= e(Money::format((float)$inv['balance_due'], $inv['currency'])) ?></td>
                    <td><span class="badge bg-<?= $inv['payment_status'] === 'overdue' ? 'danger' : 'warning' ?>"><?= e($inv['payment_status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
