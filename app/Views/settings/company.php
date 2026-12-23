<div class="if-card p-4">
    <h2 class="h5 mb-3">Company & Bank Settings</h2>
    <form method="POST" action="<?= e(base_url('settings/company')) ?>" enctype="multipart/form-data">
        <?= \App\Helpers\Security::csrfField() ?>
        <input type="hidden" name="existing_logo" value="<?= e($company['logo_path'] ?? '') ?>">
        <input type="hidden" name="existing_signature" value="<?= e($company['signature_path'] ?? '') ?>">
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label small">Legal Name *</label><input type="text" name="legal_name" class="form-control form-control-sm" value="<?= e($company['legal_name'] ?? '') ?>" required></div>
            <div class="col-md-6"><label class="form-label small">Trade Name</label><input type="text" name="trade_name" class="form-control form-control-sm" value="<?= e($company['trade_name'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label small">Email *</label><input type="email" name="email" class="form-control form-control-sm" value="<?= e($company['email'] ?? '') ?>" required></div>
            <div class="col-md-4"><label class="form-label small">Phone</label><input type="text" name="phone" class="form-control form-control-sm" value="<?= e($company['phone'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label small">Website</label><input type="text" name="website" class="form-control form-control-sm" value="<?= e($company['website'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label small">Address Line 1 *</label><input type="text" name="address_line1" class="form-control form-control-sm" value="<?= e($company['address_line1'] ?? '') ?>" required></div>
            <div class="col-md-6"><label class="form-label small">Address Line 2</label><input type="text" name="address_line2" class="form-control form-control-sm" value="<?= e($company['address_line2'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label small">City *</label><input type="text" name="city" class="form-control form-control-sm" value="<?= e($company['city'] ?? '') ?>" required></div>
            <div class="col-md-3">
                <label class="form-label small">State *</label>
                <select name="state" class="form-select form-select-sm if-state-select" data-code-target="#companyStateCode" required>
                    <?= \App\Helpers\IndiaStates::renderOptions($company['state'] ?? '') ?>
                </select>
            </div>
            <div class="col-md-2"><label class="form-label small">State Code *</label><input type="text" name="state_code" id="companyStateCode" class="form-control form-control-sm" value="<?= e($company['state_code'] ?? '') ?>" readonly required></div>
            <div class="col-md-2"><label class="form-label small">Postal Code *</label><input type="text" name="postal_code" class="form-control form-control-sm" value="<?= e($company['postal_code'] ?? '') ?>" required></div>
            <div class="col-md-2"><label class="form-label small">Country</label><input type="text" name="country" class="form-control form-control-sm" value="<?= e($company['country'] ?? 'India') ?>"></div>
            <div class="col-md-3"><label class="form-label small">GSTIN</label><input type="text" name="gstin" class="form-control form-control-sm" value="<?= e($company['gstin'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label small">PAN</label><input type="text" name="pan" class="form-control form-control-sm" value="<?= e($company['pan'] ?? '') ?>"></div>
            <div class="col-md-2"><label class="form-label small">Brand Color</label><input type="color" name="brand_color" class="form-control form-control-color form-control-sm" value="<?= e($company['brand_color'] ?? '#2563eb') ?>"></div>
            <div class="col-md-3">
                <label class="form-label small">Company Logo (PNG/JPG)</label>
                <input type="file" name="logo" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp">
                <?php if (!empty($company['logo_path'])): ?>
                    <div class="mt-1 d-flex align-items-center gap-2">
                        <img src="<?= e(base_url('settings/company/asset/logo')) ?>" alt="Logo" style="max-height:36px;" class="border rounded p-1 bg-white">
                        <label class="small text-danger mb-0"><input type="checkbox" name="remove_logo" value="1"> Remove</label>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Authorized Signature (PNG/JPG)</label>
                <input type="file" name="signature" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp">
                <?php if (!empty($company['signature_path'])): ?>
                    <div class="mt-1 d-flex align-items-center gap-2">
                        <img src="<?= e(base_url('settings/company/asset/signature')) ?>" alt="Signature" style="max-height:36px;" class="border rounded p-1 bg-white">
                        <label class="small text-danger mb-0"><input type="checkbox" name="remove_signature" value="1"> Remove</label>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-12"><hr class="my-1"><h3 class="h6 fw-semibold">Bank & UPI Details</h3></div>
            <div class="col-md-3"><label class="form-label small">Bank Name</label><input type="text" name="bank_name" class="form-control form-control-sm" value="<?= e($company['bank_name'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label small">A/C Holder Name</label><input type="text" name="bank_account_name" class="form-control form-control-sm" value="<?= e($company['bank_account_name'] ?? '') ?>"></div>
            <div class="col-md-2"><label class="form-label small">A/C Number</label><input type="text" name="bank_account_number" class="form-control form-control-sm" value="<?= e($company['bank_account_number'] ?? '') ?>"></div>
            <div class="col-md-2"><label class="form-label small">IFSC Code</label><input type="text" name="bank_ifsc" class="form-control form-control-sm" value="<?= e($company['bank_ifsc'] ?? '') ?>"></div>
            <div class="col-md-2"><label class="form-label small">Bank Branch</label><input type="text" name="bank_branch" class="form-control form-control-sm" value="<?= e($company['bank_branch'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label small">UPI ID (for QR Code)</label><input type="text" name="upi_id" class="form-control form-control-sm" value="<?= e($company['upi_id'] ?? '') ?>"></div>
            <div class="col-md-4 pt-4">
                <div class="form-check"><input class="form-check-input" type="checkbox" name="upi_qr_enabled" value="1" <?= !empty($company['upi_qr_enabled']) ? 'checked' : '' ?>><label class="form-check-label small">Show UPI QR on Invoices</label></div>
            </div>
            <div class="col-md-4 pt-4">
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_gst_registered" value="1" <?= !empty($company['is_gst_registered']) ? 'checked' : '' ?>><label class="form-check-label small">GST Registered Business</label></div>
            </div>
            <div class="col-md-6"><label class="form-label small">Default Payment Terms</label><textarea name="default_payment_terms" class="form-control form-control-sm" rows="2"><?= e($company['default_payment_terms'] ?? '') ?></textarea></div>
            <div class="col-md-6"><label class="form-label small">Default Terms & Conditions</label><textarea name="default_terms_conditions" class="form-control form-control-sm" rows="2"><?= e($company['default_terms_conditions'] ?? '') ?></textarea></div>
            <div class="col-12"><button type="submit" class="btn btn-primary btn-sm">Save Company Settings</button></div>
        </div>
    </form>
</div>
