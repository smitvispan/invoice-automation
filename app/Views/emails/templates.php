<div class="row g-3">
    <?php foreach ($templates as $tpl): ?>
    <div class="col-lg-6">
        <div class="if-card p-4">
            <form method="POST" action="<?= e(base_url('templates/emails/' . $tpl['id'] . '/update')) ?>">
                <?= \App\Helpers\Security::csrfField() ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-primary-subtle text-primary"><?= e($tpl['category']) ?></span>
                    <button type="submit" class="btn btn-sm btn-primary">Save</button>
                </div>
                <div class="mb-2"><label class="form-label small">Name</label><input type="text" name="name" class="form-control form-control-sm" value="<?= e($tpl['name']) ?>"></div>
                <div class="mb-2"><label class="form-label small">Subject</label><input type="text" name="subject" class="form-control form-control-sm" value="<?= e($tpl['subject']) ?>"></div>
                <div class="mb-0"><label class="form-label small">Body</label><textarea name="body" class="form-control form-control-sm" rows="6"><?= e($tpl['body']) ?></textarea></div>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>
