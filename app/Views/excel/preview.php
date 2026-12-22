<?php use App\Helpers\Money; ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h2 class="h5 fw-bold mb-0"><?= e($import['original_filename']) ?></h2>
            <span class="badge bg-<?= match ($import['status']) { 'approved', 'processed' => 'success', 'rejected' => 'danger', default => 'primary' } ?>">
                <?= strtoupper(e($import['status'])) ?>
            </span>
        </div>
        <div class="small text-muted">Import #<?= (int)$import['id'] ?> • Worksheet: <strong><?= e($import['sheet_name'] ?: 'Default') ?></strong></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(base_url('excel/history')) ?>" class="btn btn-outline-secondary btn-sm">Back to History</a>
        <?php if ($import['status'] !== 'approved' && (int)$import['valid_rows'] > 0): ?>
            <form method="POST" action="<?= e(base_url('excel/approve/' . $import['id'])) ?>" class="d-flex flex-wrap align-items-center gap-2">
                <?= \App\Helpers\Security::csrfField() ?>
                <div class="form-check form-check-inline mb-0 small">
                    <input class="form-check-input" type="checkbox" name="approve_past_dates" value="1" id="pastChk">
                    <label class="form-check-label" for="pastChk">Approve past dates</label>
                </div>
                <button type="submit" class="btn btn-success btn-sm">Approve &amp; Activate Schedules</button>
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

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="if-card p-3">
            <div class="small text-muted">Total Rows</div>
            <div class="h4 fw-bold mb-0"><?= (int)$import['total_rows'] ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="if-card p-3">
            <div class="small text-muted">Valid Rows</div>
            <div class="h4 fw-bold text-success mb-0"><?= (int)$import['valid_rows'] ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="if-card p-3">
            <div class="small text-muted">Invalid Rows</div>
            <div class="h4 fw-bold text-danger mb-0"><?= (int)$import['invalid_rows'] ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="if-card p-3">
            <div class="small text-muted">Duplicates</div>
            <div class="h4 fw-bold text-warning mb-0"><?= (int)$import['duplicate_rows'] ?></div>
        </div>
    </div>
</div>

<div class="if-card p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3 class="h6 fw-semibold mb-0">Column Mapping &amp; Worksheet</h3>
            <div class="small text-muted">Auto-detected <?= count($mapping) ?> columns from your spreadsheet</div>
        </div>
        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#mappingCollapse" aria-expanded="false">
            Configure Mapping
        </button>
    </div>
    <div class="collapse mt-3" id="mappingCollapse">
        <form method="POST" action="<?= e(base_url('excel/remap/' . $import['id'])) ?>" class="border-top pt-3">
            <?= \App\Helpers\Security::csrfField() ?>
            <div class="row g-2 align-items-end mb-3">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold mb-1">Worksheet</label>
                    <select name="sheet_name" class="form-select form-select-sm">
                        <?php foreach ($sheets as $s): ?>
                            <option value="<?= e($s) ?>" <?= $import['sheet_name'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-5">
                    <div class="form-check small">
                        <input class="form-check-input" type="checkbox" name="allow_ambiguous_dates" value="1" id="ambigChk">
                        <label class="form-check-label" for="ambigChk">Confirm ambiguous DD/MM/YYYY dates</label>
                    </div>
                </div>
                <div class="col-12 col-md-3 text-md-end">
                    <button type="submit" class="btn btn-sm btn-primary w-100 w-md-auto">Re-Validate Mapping</button>
                </div>
            </div>
            <div class="row g-2">
                <?php foreach ($mapping as $excelCol => $info): ?>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label small mb-1 text-truncate d-flex justify-content-between align-items-center" title="<?= e($excelCol) ?>">
                            <span class="text-truncate"><?= e($excelCol) ?></span>
                            <span class="badge bg-<?= ($info['confidence'] ?? 0) >= 85 ? 'success' : 'warning' ?>-subtle text-dark ms-1"><?= (int)($info['confidence'] ?? 0) ?>%</span>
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
    </div>
</div>

<div class="if-card p-3">
    <h3 class="h6 fw-semibold mb-3">Validated Rows Preview</h3>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Row</th>
                    <th>Status</th>
                    <th>Client</th>
                    <th>Service &amp; Qty</th>
                    <th>Schedule</th>
                    <th class="text-end">Amount</th>
                    <th>Validation Notes</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No rows found in this import.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $r):
                    $norm = json_decode((string)$r['normalized_data_json'], true) ?: [];
                    $errs = json_decode((string)$r['errors_json'], true) ?: [];
                    $warns = json_decode((string)$r['warnings_json'], true) ?: [];
                    $badge = match ($r['validation_status']) {
                        'valid', 'imported' => 'success',
                        'duplicate' => 'warning',
                        default => 'danger',
                    };
                    $qty = (float)($norm['quantity'] ?? 1);
                    $price = (float)($norm['unit_price'] ?? 0);
                    $disc = (float)($norm['discount'] ?? 0);
                    $lineNet = max(0, ($qty * $price) - $disc);
                ?>
                    <tr>
                        <td><span class="badge bg-light text-dark border">#<?= (int)$r['row_number'] ?></span></td>
                        <td><span class="badge bg-<?= $badge ?>"><?= strtoupper(e($r['validation_status'])) ?></span></td>
                        <td>
                            <div class="fw-semibold"><?= e($norm['company_name'] ?: ($norm['client_name'] ?? '-')) ?></div>
                            <div class="small text-muted"><?= e($norm['client_name'] ?? '') ?> • <?= e($norm['email'] ?? '') ?></div>
                        </td>
                        <td>
                            <div class="fw-medium"><?= e($norm['service_name'] ?? '-') ?></div>
                            <div class="small text-muted">Qty: <?= $qty ?> × <?= e(Money::format($price)) ?> | GST: <?= number_format((float)($norm['gst_percentage'] ?? 0), 0) ?>%</div>
                        </td>
                        <td>
                            <div><?= e($norm['invoice_date'] ?? '-') ?> <span class="text-muted small"><?= e(substr((string)($norm['send_time'] ?? ''), 0, 5)) ?></span></div>
                            <span class="badge bg-secondary-subtle text-secondary"><?= e($norm['billing_frequency'] ?? 'one_time') ?></span>
                        </td>
                        <td class="text-end fw-semibold"><?= e(Money::format($lineNet)) ?></td>
                        <td class="small">
                            <?php if (empty($errs) && empty($warns)): ?>
                                <span class="text-success">Ready</span>
                            <?php else: ?>
                                <?php foreach ($errs as $er): ?><div class="text-danger"><?= e($er) ?></div><?php endforeach; ?>
                                <?php foreach ($warns as $wa): ?><div class="text-warning"><?= e($wa) ?></div><?php endforeach; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
