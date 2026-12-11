<?php
/**
 * Faiq Imran Portfolio — Admin: skills list.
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

$flash      = '';
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (($_POST['action'] ?? '') === 'delete') {
        $id = (int) ($_POST['skill_id'] ?? 0);

        if ($id > 0) {
            try {
                $stmt = $pdo->prepare('SELECT icon_path FROM skills WHERE id = ?');
                $stmt->execute([$id]);
                $row = $stmt->fetch();

                if ($row === false) {
                    $flashError = 'Skill not found.';
                } else {
                    $stmt = $pdo->prepare('DELETE FROM skills WHERE id = ?');
                    $stmt->execute([$id]);

                    if (!empty($row['icon_path'])) {
                        delete_upload_file((string) $row['icon_path']);
                    }

                    log_activity((int) $admin['id'], 'skill.deleted', 'skill', $id);
                    $flash = 'Skill deleted.';
                }
            } catch (Exception $e) {
                $flashError = 'Could not delete the skill. Please try again.';
            }
        }
    }
}

if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $flash = 'Skill saved.';
}

$skills = $pdo->query('SELECT * FROM skills ORDER BY sort_order ASC, id ASC')->fetchAll();

$page_title = 'Skills';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($flash !== ''): ?><div class="alert alert-success" role="alert"><?= e($flash) ?></div><?php endif; ?>
<?php if ($flashError !== ''): ?><div class="alert alert-danger" role="alert"><?= e($flashError) ?></div><?php endif; ?>

<div class="mb-3">
    <a href="/admin/skill_edit.php" class="btn btn-emerald">Add New Skill</a>
</div>

<p class="text-muted"><?= e(count($skills)) ?> skill(s). The level is shown as a bar on the public site.</p>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr><th>Icon</th><th>Name</th><th>Level</th><th>Order</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($skills === []): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No skills yet. Add your first skill.</td></tr>
                <?php else: ?>
                    <?php foreach ($skills as $s): ?>
                        <tr>
                            <td>
                                <?php if (!empty($s['icon_path'])): ?>
                                    <img src="/<?= e($s['icon_path']) ?>" alt="" width="40" height="40" style="object-fit: contain;">
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e($s['name']) ?></strong></td>
                            <td>
                                <div class="progress" style="min-width: 120px;">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: <?= (int) $s['level_percent'] ?>%;" aria-valuenow="<?= (int) $s['level_percent'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <small class="text-muted"><?= (int) $s['level_percent'] ?>%</small>
                            </td>
                            <td><?= (int) $s['sort_order'] ?></td>
                            <td><?= !empty($s['is_active']) ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Off</span>' ?></td>
                            <td class="text-nowrap">
                                <a href="/admin/skill_edit.php?id=<?= (int) $s['id'] ?>" class="btn btn-sm btn-emerald">Edit</a>
                                <form method="post" action="/admin/skills.php" class="d-inline"
                                      onsubmit="return confirm('Delete this skill permanently?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="skill_id" value="<?= (int) $s['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
