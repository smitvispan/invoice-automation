<?php use App\Helpers\Money; ?>
<div class="if-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0">Services Catalog</h2>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addServiceModal">+ Add Service</button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Service Name</th><th>HSN/SAC</th><th>Default Price</th><th>GST %</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($services as $s): ?>
                <tr>
                    <td><strong><?= e($s['name']) ?></strong><br><small class="text-muted"><?= e($s['description']) ?></small></td>
                    <td><?= e($s['hsn_sac_code'] ?: '-') ?></td>
                    <td><?= e(Money::format((float)$s['default_unit_price'])) ?></td>
                    <td><?= number_format((float)$s['default_gst_rate'], 2) ?>%</td>
                    <td><span class="badge bg-<?= $s['is_active'] ? 'success' : 'secondary' ?>"><?= $s['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                        <form method="POST" action="<?= e(base_url('services/' . $s['id'] . '/toggle')) ?>">
                            <?= \App\Helpers\Security::csrfField() ?>
                            <button class="btn btn-sm btn-outline-secondary">Toggle</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="modal fade" id="addServiceModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?= e(base_url('services/store')) ?>" class="modal-content">
            <?= \App\Helpers\Security::csrfField() ?>
            <div class="modal-header"><h5 class="modal-title">Add Service</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                <div class="col-12"><label class="form-label small">Service Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                <div class="col-12"><label class="form-label small">Description</label><textarea name="description" class="form-control form-control-sm" rows="2"></textarea></div>
                <div class="col-md-4"><label class="form-label small">HSN/SAC</label><input type="text" name="hsn_sac_code" class="form-control form-control-sm"></div>
                <div class="col-md-4"><label class="form-label small">Unit Price</label><input type="number" step="0.01" name="default_unit_price" class="form-control form-control-sm" required></div>
                <div class="col-md-4"><label class="form-label small">GST %</label><input type="number" step="0.01" name="default_gst_rate" class="form-control form-control-sm" value="18.00"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Save Service</button></div>
        </form>
    </div>
</div>
