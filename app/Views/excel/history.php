<?php use App\Helpers\DateHelper; ?>
<div class="if-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0">Excel Import History</h2>
        <a href="<?= e(base_url('excel/upload')) ?>" class="btn btn-primary btn-sm">New Upload</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>ID</th><th>Filename</th><th>Uploaded By</th><th>Rows (Valid/Invalid/Dup)</th><th>Status</th><th>Uploaded At</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($imports as $imp): ?>
                <tr>
                    <td>#<?= (int)$imp['id'] ?></td>
                    <td><?= e($imp['original_filename']) ?></td>
                    <td><?= e($imp['uploaded_by_name']) ?></td>
                    <td><?= (int)$imp['total_rows'] ?> (<span class="text-success"><?= (int)$imp['valid_rows'] ?></span> / <span class="text-danger"><?= (int)$imp['invalid_rows'] ?></span> / <span class="text-warning"><?= (int)$imp['duplicate_rows'] ?></span>)</td>
                    <td><span class="badge bg-secondary"><?= e($imp['status']) ?></span></td>
                    <td><?= e(DateHelper::toLocal($imp['created_at'])) ?></td>
                    <td><a href="<?= e(base_url('excel/preview/' . $imp['id'])) ?>" class="btn btn-sm btn-outline-primary">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
