<?php use App\Helpers\DateHelper; ?>
<div class="if-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 mb-0">Backup & Recovery</h2>
        <div class="d-flex gap-2">
            <form method="POST" action="<?= e(base_url('backups/create')) ?>">
                <?= \App\Helpers\Security::csrfField() ?>
                <input type="hidden" name="backup_type" value="database">
                <button class="btn btn-primary btn-sm">Backup Database (.sql)</button>
            </form>
            <form method="POST" action="<?= e(base_url('backups/create')) ?>">
                <?= \App\Helpers\Security::csrfField() ?>
                <input type="hidden" name="backup_type" value="invoices">
                <button class="btn btn-outline-primary btn-sm">Backup Invoice PDFs (.zip)</button>
            </form>
            <form method="POST" action="<?= e(base_url('backups/create')) ?>">
                <?= \App\Helpers\Security::csrfField() ?>
                <input type="hidden" name="backup_type" value="config">
                <button class="btn btn-outline-secondary btn-sm">Backup Config (.json)</button>
            </form>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>ID</th><th>Type</th><th>Filename</th><th>Size</th><th>SHA-256</th><th>Created</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($backups as $b): ?>
                <tr>
                    <td>#<?= (int)$b['id'] ?></td>
                    <td><span class="badge bg-info-subtle text-info"><?= e($b['backup_type']) ?></span></td>
                    <td><?= e($b['filename']) ?></td>
                    <td><?= number_format((float)$b['file_size_bytes'] / 1024, 1) ?> KB</td>
                    <td><code class="small"><?= e(substr($b['sha256_hash'], 0, 16)) ?>...</code></td>
                    <td><?= e(DateHelper::toLocal($b['created_at'])) ?></td>
                    <td class="d-flex flex-wrap gap-1">
                        <a href="<?= e(base_url('backups/download/' . $b['id'])) ?>" class="btn btn-sm btn-outline-primary">Download</a>
                        <form method="POST" action="<?= e(base_url('backups/verify/' . $b['id'])) ?>">
                            <?= \App\Helpers\Security::csrfField() ?>
                            <button class="btn btn-sm btn-outline-secondary">Verify</button>
                        </form>
                        <?php if ($b['backup_type'] === 'database'): ?>
                        <form method="POST" action="<?= e(base_url('backups/restore/' . $b['id'])) ?>" data-confirm="Restore database from this backup? A pre-restore backup will be created automatically.">
                            <?= \App\Helpers\Security::csrfField() ?>
                            <button class="btn btn-sm btn-outline-danger">Restore</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
