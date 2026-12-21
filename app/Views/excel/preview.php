<div class="if-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 mb-0">Import Preview: <?= e($import['original_filename']) ?></h2>
            <div class="small text-muted">
                Total: <strong><?= (int)$import['total_rows'] ?></strong> |
                Valid: <strong class="text-success"><?= (int)$import['valid_rows'] ?></strong> |
                Invalid: <strong class="text-danger"><?= (int)$import['invalid_rows'] ?></strong> |
                Duplicates: <strong class="text-warning"><?= (int)$import['duplicate_rows'] ?></strong>
            </div>
        </div>
        <div class="d-flex gap-2">
            <?php if ($import['status'] !== 'approved' && (int)$import['valid_rows'] > 0): ?>
                <form method="POST" action="<?= e(base_url('excel/approve/' . $import['id'])) ?>" class="d-flex align-items-center gap-2">
                    <?= \App\Helpers\Security::csrfField() ?>
                    <div class="form-check form-check-inline mb-0 small">
                        <input class="form-check-input" type="checkbox" name="approve_past_dates" value="1" id="pastChk">
                        <label class="form-check-label" for="pastChk">Approve past-dated rows</label>
                    </div>
                    <button type="submit" class="btn btn-success btn-sm">Approve & Activate Schedules</button>
                </form>
            <?php endif; ?>
            <?php if ($import['status'] !== 'approved'): ?>
                <form method="POST" action="<?= e(base_url('excel/reject/' . $import['id'])) ?>" data-confirm="Reject this import?">
                    <?= \App\Helpers\Security::csrfField() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <form method="POST" action="<?= e(base_url('excel/remap/' . $import['id'])) ?>" class="border rounded p-3 mb-3 bg-body-tertiary">
        <?= \App\Helpers\Security::csrfField() ?>
        <div class="row g-2 align-items-center mb-2">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Worksheet</label>
                <select name="sheet_name" class="form-select form-select-sm">
                    <?php foreach ($sheets as $s): ?>
                        <option value="<?= e($s) ?>" <?= $import['sheet_name'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5 pt-3">
                <div class="form-check small">
                    <input class="form-check-input" type="checkbox" name="allow_ambiguous_dates" value="1" id="ambigChk">
                    <label class="form-check-label" for="ambigChk">Confirm ambiguous DD/MM/YYYY dates</label>
                </div>
            </div>
            <div class="col-md-3 text-end pt-3">
                <button type="submit" class="btn btn-sm btn-primary">Re-Validate Mapping</button>
            </div>
        </div>
        <div class="row g-2">
            <?php foreach ($mapping as $excelCol => $info): ?>
                <div class="col-md-3">
                    <label class="form-label small mb-0 text-truncate d-block" title="<?= e($excelCol) ?>">
                        <?= e($excelCol) ?>
                        <span class="badge bg-<?= ($info['confidence'] ?? 0) >= 85 ? 'success' : 'warning' ?>-subtle text-dark"><?= (int)($info['confidence'] ?? 0) ?>%</span>
                    </label>
                    <select name="mapping[<?= e($excelCol) ?>]" class="form-select form-select-sm">
                        <option value="">-- Ignore --</option>
                        <?php foreach ($standardFields as $fKey => $fLabel): ?>
                            <option value="<?= e($fKey) ?>" <?= ($info['target_field'] ?? '') === $fKey ? 'selected' : '' ?>><?= e($fLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle">
            <thead><tr><th>Row</th><th>Status</th><th>Client</th><th>Service</th><th>Invoice Date</th><th>Amount</th><th>Errors / Warnings</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $norm = json_decode((string)$r['normalized_data_json'], true) ?: [];
                $errs = json_decode((string)$r['errors_json'], true) ?: [];
                $warns = json_decode((string)$r['warnings_json'], true) ?: [];
                $badge = match ($r['validation_status']) {
                    'valid', 'imported' => 'success',
                    'duplicate' => 'warning',
                    default => 'danger',
                };
            ?>
                <tr>
                    <td><?= (int)$r['row_number'] ?></td>
                    <td><span class="badge bg-<?= $badge ?>"><?= e($r['validation_status']) ?></span></td>
                    <td><?= e($norm['client_name'] ?? '') ?><br><small class="text-muted"><?= e($norm['email'] ?? '') ?></small></td>
                    <td><?= e($norm['service_name'] ?? '') ?></td>
                    <td><?= e($norm['invoice_date'] ?? '') ?></td>
                    <td><?= number_format((float)($norm['quantity'] ?? 1) * (float)($norm['unit_price'] ?? 0), 2) ?></td>
                    <td class="small">
                        <?php foreach ($errs as $er): ?><div class="text-danger"><?= e($er) ?></div><?php endforeach; ?>
                        <?php foreach ($warns as $wa): ?><div class="text-warning"><?= e($wa) ?></div><?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
