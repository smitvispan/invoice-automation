<div class="if-card p-4" style="max-width:640px;">
    <h2 class="h5 mb-3">Tax & Invoice Numbering Settings</h2>
    <form method="POST" action="<?= e(base_url('settings/tax')) ?>">
        <?= \App\Helpers\Security::csrfField() ?>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="gst_enabled" value="1" id="gstEn" <?= !empty($settings['gst_enabled']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="gstEn">Enable GST Calculation</label>
        </div>
        <div class="mb-2"><label class="form-label small">Default GST Rate (%)</label><input type="text" name="default_gst_rate" class="form-control form-control-sm" value="<?= e($settings['default_gst_rate'] ?? '18.00') ?>"></div>
        <div class="mb-2"><label class="form-label small">Invoice Prefix</label><input type="text" name="invoice_prefix" class="form-control form-control-sm" value="<?= e($settings['invoice_prefix'] ?? 'INV') ?>"></div>
        <div class="mb-2"><label class="form-label small">Number Format ({PREFIX}, {FY}, {NUM})</label><input type="text" name="invoice_number_format" class="form-control form-control-sm" value="<?= e($settings['invoice_number_format'] ?? '{PREFIX}-{FY}-{NUM}') ?>"></div>
        <div class="mb-3"><label class="form-label small">Sequence Zero-Padding Length</label><input type="number" name="invoice_padding" class="form-control form-control-sm" value="<?= e($settings['invoice_padding'] ?? 4) ?>"></div>
        <button type="submit" class="btn btn-primary btn-sm">Save Tax Settings</button>
    </form>
</div>
