<?php
/**
 * Faiq Imran Portfolio — Admin: change your own password.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_admin();

$admin = current_admin();
$pdo   = db();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?');
    $stmt->execute([(int) $admin['id']]);
    $row = $stmt->fetch();

    if ($row === false || !password_verify($current, (string) $row['password_hash'])) {
        $errors[] = 'Your current password is wrong. Please try again.';
    }

    if (mb_strlen($new) < 8) {
        $errors[] = 'The new password must be at least 8 characters long.';
    }

    if ($new !== $confirm) {
        $errors[] = 'The new password and the confirmation do not match.';
    }

    if ($errors === []) {
        $stmt = $pdo->prepare(
            'UPDATE admins SET password_hash = ?, must_change_password = 0 WHERE id = ?'
        );
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), (int) $admin['id']]);
        log_activity((int) $admin['id'], 'admin.password_changed', 'admin', (int) $admin['id']);
        // Log out other sessions by regenerating the session id.
        session_regenerate_id(true);
        redirect('/admin/change_password.php?saved=1');
    }
}

$page_title = 'Change Password';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if (isset($_GET['saved']) && $_GET['saved'] === '1'): ?><div class="alert alert-success" role="alert">Your password has been changed.</div><?php endif; ?>
<?php if (!empty($admin['must_change_password'])): ?>
    <div class="alert alert-warning" role="alert">Please set a new password for your account before you continue.</div>
<?php endif; ?>
<?php if ($errors !== []): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm form-card" style="max-width: 520px;">
    <div class="card-body p-4">
        <form method="post" action="/admin/change_password.php" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="current_password" class="form-label">Current Password</label>
                <input type="password" class="form-control" id="current_password" name="current_password" required autocomplete="current-password">
            </div>
            <div class="mb-3">
                <label for="new_password" class="form-label">New Password</label>
                <input type="password" class="form-control" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
                <div class="form-text">At least 8 characters.</div>
            </div>
            <div class="mb-3">
                <label for="confirm_password" class="form-label">Confirm New Password</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-emerald">Change Password</button>
                <a href="/admin/dashboard.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
