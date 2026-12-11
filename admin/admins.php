<?php
/**
 * Faiq Imran Portfolio — Admin: manage admins (Super Admin only).
 *
 * Add a new admin, deactivate/reactivate, or delete. You can never
 * delete yourself, and you can never delete or deactivate the last
 * super admin.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_super_admin();

$admin = current_admin();
$pdo   = db();

$errors = [];
$flash  = '';
$addValues = ['name' => '', 'username' => '', 'email' => '', 'role' => 'staff'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $addValues = [
            'name'     => trim($_POST['name'] ?? ''),
            'username' => trim($_POST['username'] ?? ''),
            'email'    => trim($_POST['email'] ?? ''),
            'role'     => $_POST['role'] ?? 'staff',
        ];
        $password = $_POST['password'] ?? '';

        if ($addValues['name'] === '') {
            $errors[] = 'Name is required.';
        }

        if ($addValues['username'] === '' || preg_match('/^[A-Za-z0-9_.-]+$/', $addValues['username']) !== 1) {
            $errors[] = 'Username is required and may only use letters, numbers, dots, dashes and underscores.';
        }

        if ($addValues['email'] === '' || filter_var($addValues['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (mb_strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }

        if (!in_array($addValues['role'], ['super_admin', 'staff'], true)) {
            $errors[] = 'Please choose a valid role.';
        }

        if ($errors === []) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO admins (name, username, email, password_hash, role, is_active, must_change_password)
                     VALUES (?, ?, ?, ?, ?, 1, 1)'
                );
                $stmt->execute([
                    $addValues['name'],
                    $addValues['username'],
                    $addValues['email'],
                    password_hash($password, PASSWORD_DEFAULT),
                    $addValues['role'],
                ]);
                $newId = (int) $pdo->lastInsertId();
                log_activity((int) $admin['id'], 'admin.created', 'admin', $newId, ['username' => $addValues['username']]);
                $flash = 'Admin added. They must change their password on first login.';
                $addValues = ['name' => '', 'username' => '', 'email' => '', 'role' => 'staff'];
            } catch (PDOException $e) {
                $errors[] = 'That username or email is already used by another admin.';
            }
        }
    } elseif ($action === 'toggle_active' || $action === 'delete') {
        $targetId = (int) ($_POST['admin_id'] ?? 0);

        $stmt = $pdo->prepare('SELECT id, username, role, is_active FROM admins WHERE id = ?');
        $stmt->execute([$targetId]);
        $target = $stmt->fetch();

        if ($target === false) {
            $errors[] = 'Admin not found.';
        } elseif ($targetId === (int) $admin['id']) {
            $errors[] = $action === 'delete'
                ? 'You cannot delete your own account.'
                : 'You cannot deactivate your own account.';
        } else {
            $superCount = (int) $pdo->query(
                "SELECT COUNT(*) FROM admins WHERE role = 'super_admin' AND is_active = 1"
            )->fetchColumn();
            $isLastSuper = $target['role'] === 'super_admin' && $superCount <= 1;

            if ($isLastSuper) {
                $errors[] = 'This is the last active super admin. You cannot delete or deactivate them.';
            } elseif ($action === 'toggle_active') {
                $stmt = $pdo->prepare('UPDATE admins SET is_active = 1 - is_active WHERE id = ?');
                $stmt->execute([$targetId]);
                log_activity((int) $admin['id'], 'admin.toggled', 'admin', $targetId);
                $flash = 'Admin status updated.';
            } else {
                $stmt = $pdo->prepare('DELETE FROM admins WHERE id = ?');
                $stmt->execute([$targetId]);
                log_activity((int) $admin['id'], 'admin.deleted', 'admin', $targetId);
                $flash = 'Admin deleted.';
            }
        }
    }
}

$admins = $pdo->query(
    'SELECT id, name, username, email, role, is_active, last_login, created_at
     FROM admins ORDER BY created_at ASC'
)->fetchAll();

$page_title = 'Admins';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($flash !== ''): ?><div class="alert alert-success" role="alert"><?= e($flash) ?></div><?php endif; ?>
<?php if ($errors !== []): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h2 class="h6 mb-0">Add a New Admin</h2></div>
    <div class="card-body">
        <form method="post" action="/admin/admins.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">Name *</label>
                    <input type="text" class="form-control" id="name" name="name" required maxlength="100" value="<?= e($addValues['name']) ?>">
                </div>
                <div class="col-md-6">
                    <label for="username" class="form-label">Username *</label>
                    <input type="text" class="form-control" id="username" name="username" required maxlength="50" value="<?= e($addValues['username']) ?>">
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label">Email *</label>
                    <input type="email" class="form-control" id="email" name="email" required maxlength="150" value="<?= e($addValues['email']) ?>">
                </div>
                <div class="col-md-6">
                    <label for="password" class="form-label">Password *</label>
                    <input type="password" class="form-control" id="password" name="password" required minlength="8" autocomplete="new-password">
                    <div class="form-text">At least 8 characters. They must change it on first login.</div>
                </div>
                <div class="col-md-6">
                    <label for="role" class="form-label">Role</label>
                    <select class="form-select" id="role" name="role">
                        <option value="staff"<?= $addValues['role'] === 'staff' ? ' selected' : '' ?>>Staff</option>
                        <option value="super_admin"<?= $addValues['role'] === 'super_admin' ? ' selected' : '' ?>>Super Admin</option>
                    </select>
                    <div class="form-text">Only a super admin can manage other admins.</div>
                </div>
            </div>
            <button type="submit" class="btn btn-emerald mt-3">Add Admin</button>
        </form>
    </div>
</div>

<p class="text-muted"><?= e(count($admins)) ?> admin(s).</p>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($admins as $a): ?>
                    <tr>
                        <td><strong><?= e($a['name']) ?></strong><?= (int) $a['id'] === (int) $admin['id'] ? ' <small class="text-muted">(you)</small>' : '' ?></td>
                        <td><?= e($a['username']) ?></td>
                        <td><?= e($a['email']) ?></td>
                        <td><?= e($a['role'] === 'super_admin' ? 'Super Admin' : 'Staff') ?></td>
                        <td><?= !empty($a['is_active']) ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?></td>
                        <td><?= e(fmt_datetime($a['last_login'])) ?></td>
                        <td class="text-nowrap">
                            <?php if ((int) $a['id'] !== (int) $admin['id']): ?>
                                <form method="post" action="/admin/admins.php" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_active">
                                    <input type="hidden" name="admin_id" value="<?= (int) $a['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary"><?= !empty($a['is_active']) ? 'Deactivate' : 'Reactivate' ?></button>
                                </form>
                                <form method="post" action="/admin/admins.php" class="d-inline"
                                      onsubmit="return confirm('Delete this admin permanently?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="admin_id" value="<?= (int) $a['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
