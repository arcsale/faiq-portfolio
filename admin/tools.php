<?php
/**
 * Faiq Imran Portfolio — Admin: free tools list.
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
        $id = (int) ($_POST['tool_id'] ?? 0);

        if ($id > 0) {
            try {
                $stmt = $pdo->prepare('SELECT cover_path FROM tools WHERE id = ?');
                $stmt->execute([$id]);
                $row = $stmt->fetch();

                if ($row === false) {
                    $flashError = 'Tool not found.';
                } else {
                    $stmt = $pdo->prepare('DELETE FROM tools WHERE id = ?');
                    $stmt->execute([$id]);

                    if (!empty($row['cover_path'])) {
                        delete_upload_file((string) $row['cover_path']);
                    }

                    log_activity((int) $admin['id'], 'tool.deleted', 'tool', $id);
                    $flash = 'Tool deleted.';
                }
            } catch (Exception $e) {
                $flashError = 'Could not delete the tool. Please try again.';
            }
        }
    }
}

if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $flash = 'Tool saved.';
}

$tools = $pdo->query('SELECT * FROM tools ORDER BY sort_order ASC, id ASC')->fetchAll();

$page_title = 'Free Tools';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($flash !== ''): ?><div class="alert alert-success" role="alert"><?= e($flash) ?></div><?php endif; ?>
<?php if ($flashError !== ''): ?><div class="alert alert-danger" role="alert"><?= e($flashError) ?></div><?php endif; ?>

<div class="mb-3">
    <a href="/admin/tool_edit.php" class="btn btn-emerald">Add New Tool</a>
</div>

<p class="text-muted"><?= e(count($tools)) ?> tool(s). The slug decides the address of the tool page.</p>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr><th>Cover</th><th>Title</th><th>Slug</th><th>Ribbon</th><th>Order</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($tools === []): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No tools yet. Add your first tool.</td></tr>
                <?php else: ?>
                    <?php foreach ($tools as $t): ?>
                        <tr>
                            <td>
                                <?php if (!empty($t['cover_path'])): ?>
                                    <img src="/<?= e($t['cover_path']) ?>" alt="" class="admin-thumb">
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e($t['title']) ?></strong></td>
                            <td><code><?= e($t['slug']) ?></code></td>
                            <td>
                                <?php if (!empty($t['ribbon_text'])): ?>
                                    <span class="badge" style="background: <?= e($t['ribbon_color'] ?: '#10B981') ?>;"><?= e($t['ribbon_text']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= (int) $t['sort_order'] ?></td>
                            <td><?= !empty($t['is_active']) ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Off</span>' ?></td>
                            <td class="text-nowrap">
                                <a href="/admin/tool_edit.php?id=<?= (int) $t['id'] ?>" class="btn btn-sm btn-emerald">Edit</a>
                                <form method="post" action="/admin/tools.php" class="d-inline"
                                      onsubmit="return confirm('Delete this tool permanently?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="tool_id" value="<?= (int) $t['id'] ?>">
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
