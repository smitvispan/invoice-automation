<div class="if-card p-4" style="max-width:640px;">
    <h2 class="h5 mb-3">General Application Settings</h2>
    <form method="POST" action="<?= e(base_url('settings/general')) ?>">
        <?= \App\Helpers\Security::csrfField() ?>
        <div class="mb-2"><label class="form-label small">Application Name</label><input type="text" name="app_name" class="form-control form-control-sm" value="<?= e($settings['app_name'] ?? 'InvoiceFlow AI') ?>"></div>
        <div class="mb-2"><label class="form-label small">Local Display Timezone</label><input type="text" name="timezone" class="form-control form-control-sm" value="<?= e($settings['timezone'] ?? 'Asia/Kolkata') ?>"></div>
        <div class="mb-2"><label class="form-label small">Default Currency</label><input type="text" name="currency" class="form-control form-control-sm" value="<?= e($settings['currency'] ?? 'INR') ?>"></div>
        <div class="mb-3"><label class="form-label small">Date Format</label><input type="text" name="date_format" class="form-control form-control-sm" value="<?= e($settings['date_format'] ?? 'd M Y') ?>"></div>
        <button type="submit" class="btn btn-primary btn-sm">Save General Settings</button>
    </form>
</div>
