<?php
/**
 * Faiq Imran Portfolio — Admin: projects list.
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
        $id = (int) ($_POST['project_id'] ?? 0);

        if ($id > 0) {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare('SELECT cover_path FROM projects WHERE id = ?');
                $stmt->execute([$id]);
                $row = $stmt->fetch();

                if ($row === false) {
                    $pdo->rollBack();
                    $flashError = 'Project not found.';
                } else {
                    // Gallery image files are removed too (rows go away
                    // with the project through the foreign key).
                    $stmt = $pdo->prepare('SELECT image_path FROM project_images WHERE project_id = ?');
                    $stmt->execute([$id]);
                    $gallery = $stmt->fetchAll();

                    $stmt = $pdo->prepare('DELETE FROM projects WHERE id = ?');
                    $stmt->execute([$id]);
                    $pdo->commit();

                    if (!empty($row['cover_path'])) {
                        delete_upload_file((string) $row['cover_path']);
                    }

                    foreach ($gallery as $g) {
                        delete_upload_file((string) $g['image_path']);
                    }

                    log_activity((int) $admin['id'], 'project.deleted', 'project', $id);
                    $flash = 'Project deleted.';
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $flashError = 'Could not delete the project. Please try again.';
            }
        }
    }
}

if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $flash = 'Project saved.';
}

$projects = $pdo->query('SELECT * FROM projects ORDER BY sort_order ASC, id ASC')->fetchAll();

$page_title = 'Projects';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($flash !== ''): ?><div class="alert alert-success" role="alert"><?= e($flash) ?></div><?php endif; ?>
<?php if ($flashError !== ''): ?><div class="alert alert-danger" role="alert"><?= e($flashError) ?></div><?php endif; ?>

<div class="mb-3">
    <a href="/admin/project_edit.php" class="btn btn-emerald">Add New Project</a>
</div>

<p class="text-muted"><?= e(count($projects)) ?> project(s).</p>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr><th>Cover</th><th>Title</th><th>Slug</th><th>Ribbon</th><th>Order</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($projects === []): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No projects yet. Add your first project.</td></tr>
                <?php else: ?>
                    <?php foreach ($projects as $p): ?>
                        <tr>
                            <td>
                                <?php if (!empty($p['cover_path'])): ?>
                                    <img src="/<?= e($p['cover_path']) ?>" alt="" class="admin-thumb">
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e($p['title']) ?></strong></td>
                            <td><code><?= e($p['slug']) ?></code></td>
                            <td>
                                <?php if (!empty($p['ribbon_text'])): ?>
                                    <span class="badge" style="background: <?= e($p['ribbon_color'] ?: '#10B981') ?>;"><?= e($p['ribbon_text']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= (int) $p['sort_order'] ?></td>
                            <td><?= !empty($p['is_active']) ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Off</span>' ?></td>
                            <td class="text-nowrap">
                                <a href="/admin/project_edit.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-emerald">Edit</a>
                                <form method="post" action="/admin/projects.php" class="d-inline"
                                      onsubmit="return confirm('Delete this project and its gallery images permanently?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="project_id" value="<?= (int) $p['id'] ?>">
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
