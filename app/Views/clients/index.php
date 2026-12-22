<?php use App\Helpers\Money; ?>
<div class="if-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Search name, email, GSTIN..." value="<?= e($q) ?>">
            <select name="status" class="form-select form-select-sm" style="width:auto;">
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Archived</option>
            </select>
            <button class="btn btn-sm btn-outline-secondary">Filter</button>
        </form>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#bulkClientModal">Bulk Import</button>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addClientModal">+ Add Client</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Client / Company</th><th>Email</th><th>GSTIN</th><th>State</th><th>Invoices</th><th>Outstanding</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($clients as $c): ?>
                <tr>
                    <td>
                        <a href="<?= e(base_url('clients/' . $c['id'])) ?>" class="fw-semibold text-decoration-none">
                            <?= e($c['company_name'] ?: $c['client_name']) ?>
                        </a>
                        <div class="small text-muted"><?= e($c['client_name']) ?></div>
                    </td>
                    <td><?= e($c['email']) ?></td>
                    <td><?= e($c['gstin'] ?: '-') ?></td>
                    <td><?= e($c['state'] ?: '-') ?></td>
                    <td><?= (int)$c['invoice_count'] ?></td>
                    <td class="fw-semibold"><?= e(Money::format((float)$c['outstanding_balance'])) ?></td>
                    <td><a href="<?= e(base_url('clients/' . $c['id'])) ?>" class="btn btn-sm btn-outline-secondary">Profile</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addClientModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="<?= e(base_url('clients/store')) ?>" class="modal-content">
            <?= \App\Helpers\Security::csrfField() ?>
            <div class="modal-header"><h5 class="modal-title">Add Client</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                <div class="col-md-6"><label class="form-label small">Client Name *</label><input type="text" name="client_name" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label small">Company Name</label><input type="text" name="company_name" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label small">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label small">Mobile</label><input type="text" name="mobile" class="form-control form-control-sm"></div>
                <div class="col-md-4"><label class="form-label small">GSTIN</label><input type="text" name="gstin" class="form-control form-control-sm"></div>
                <div class="col-md-4">
                    <label class="form-label small">State</label>
                    <select name="state" class="form-select form-select-sm if-state-select" data-code-target="#addClientStateCode">
                        <?= \App\Helpers\IndiaStates::renderOptions() ?>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label small">State Code</label><input type="text" name="state_code" id="addClientStateCode" class="form-control form-control-sm" readonly></div>
                <div class="col-12"><label class="form-label small">Billing Address</label><input type="text" name="billing_address" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label small">Payment Terms (Days)</label><input type="number" name="payment_terms_days" class="form-control form-control-sm" value="15"></div>
                <div class="col-md-6"><label class="form-label small">Client Code</label><input type="text" name="client_code" class="form-control form-control-sm"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Save Client</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="bulkClientModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?= e(base_url('clients/import')) ?>" enctype="multipart/form-data" class="modal-content">
            <?= \App\Helpers\Security::csrfField() ?>
            <div class="modal-header"><h5 class="modal-title">Bulk Client Import</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="small text-muted">Upload an Excel/CSV file with columns: Client Name, Company Name, Email, Mobile, GSTIN, State, State Code.</p>
                <input type="file" name="client_file" accept=".xlsx,.xls,.csv" class="form-control form-control-sm" required>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Import Clients</button></div>
        </form>
    </div>
</div>
