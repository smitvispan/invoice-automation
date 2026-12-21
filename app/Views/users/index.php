<?php use App\Helpers\DateHelper; ?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="if-card p-4">
            <h2 class="h6 fw-semibold mb-3">Add User</h2>
            <form method="POST" action="<?= e(base_url('users/store')) ?>">
                <?= \App\Helpers\Security::csrfField() ?>
                <div class="mb-2"><label class="form-label small">Full Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                <div class="mb-2"><label class="form-label small">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                <div class="mb-2">
                    <label class="form-label small">Role *</label>
                    <select name="role_id" class="form-select form-select-sm">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= (int)$r['id'] ?>"><?= e($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label small">Password (min 8 chars) *</label><input type="password" name="password" class="form-control form-control-sm" minlength="8" required></div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Create User</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="if-card p-4">
            <h2 class="h6 fw-semibold mb-3">Users & Roles</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last Login</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= e($u['name']) ?></td>
                            <td><?= e($u['email']) ?></td>
                            <td><span class="badge bg-primary-subtle text-primary"><?= e($u['role_name']) ?></span></td>
                            <td><?= e($u['last_login_at'] ? DateHelper::toLocal($u['last_login_at']) : 'Never') ?></td>
                            <td><span class="badge bg-<?= $u['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e($u['status']) ?></span></td>
                            <td>
                                <form method="POST" action="<?= e(base_url('users/' . $u['id'] . '/toggle')) ?>">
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
    </div>
</div>
