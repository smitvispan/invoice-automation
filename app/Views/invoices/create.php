<div class="if-card p-4">
    <h2 class="h5 mb-3">Create New Invoice</h2>
    <form method="POST" action="<?= e(base_url('invoices/store')) ?>">
        <?= \App\Helpers\Security::csrfField() ?>
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label small">Client *</label>
                <select name="client_id" class="form-select form-select-sm" required>
                    <option value="">-- Select Client --</option>
                    <?php foreach ($clients as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= e($c['company_name'] ?: $c['client_name']) ?> (<?= e($c['state'] ?: 'N/A') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Invoice Date *</label>
                <input type="date" name="invoice_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Due Date *</label>
                <input type="date" name="due_date" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+15 days')) ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Template</label>
                <select name="template_id" class="form-select form-select-sm">
                    <?php foreach ($templates as $t): ?>
                        <option value="<?= (int)$t['id'] ?>" <?= $t['is_default'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 pt-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_gst_applicable" value="1" checked id="gstCheck">
                    <label class="form-check-label small" for="gstCheck">Apply GST</label>
                </div>
            </div>
        </div>

        <h3 class="h6 fw-semibold mb-2">Line Items</h3>
        <div class="table-responsive mb-2">
            <table class="table table-sm table-bordered" id="itemsTable">
                <thead><tr><th>Service Name</th><th>Description</th><th>HSN/SAC</th><th>Qty</th><th>Unit Price</th><th>Discount</th><th>GST %</th><th></th></tr></thead>
                <tbody>
                    <tr>
                        <td><input type="text" name="item_name[]" class="form-control form-control-sm" required></td>
                        <td><input type="text" name="item_desc[]" class="form-control form-control-sm"></td>
                        <td><input type="text" name="item_hsn[]" class="form-control form-control-sm" style="width:90px;"></td>
                        <td><input type="number" step="0.01" name="item_qty[]" class="form-control form-control-sm" value="1" style="width:75px;" required></td>
                        <td><input type="number" step="0.01" name="item_price[]" class="form-control form-control-sm" value="0.00" style="width:110px;" required></td>
                        <td><input type="number" step="0.01" name="item_discount[]" class="form-control form-control-sm" value="0.00" style="width:90px;"></td>
                        <td><input type="number" step="0.01" name="item_gst[]" class="form-control form-control-sm" value="18.00" style="width:80px;"></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="if(document.querySelectorAll('#itemsTable tbody tr').length>1)this.closest('tr').remove()">×</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary mb-3" onclick="addInvRow()">+ Add Line Item</button>

        <div class="row g-3 mb-3">
            <div class="col-md-6"><label class="form-label small">Payment Terms</label><input type="text" name="payment_terms" class="form-control form-control-sm"></div>
            <div class="col-md-6"><label class="form-label small">Notes</label><input type="text" name="notes" class="form-control form-control-sm"></div>
        </div>
        <button type="submit" class="btn btn-primary">Generate Invoice & PDF</button>
    </form>
</div>
<script>
function addInvRow() {
    const tbody = document.querySelector('#itemsTable tbody');
    const clone = tbody.rows[0].cloneNode(true);
    clone.querySelectorAll('input').forEach(i => { if (i.name === 'item_qty[]') i.value = 1; else if (i.name === 'item_gst[]') i.value = 18; else if (i.name === 'item_price[]' || i.name === 'item_discount[]') i.value = '0.00'; else i.value = ''; });
    tbody.appendChild(clone);
}
</script>
