<?php
/**
 * Faiq Imran Portfolio — Admin: services list.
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
        $id = (int) ($_POST['service_id'] ?? 0);

        if ($id > 0) {
            try {
                $stmt = $pdo->prepare('SELECT cover_path FROM services WHERE id = ?');
                $stmt->execute([$id]);
                $row = $stmt->fetch();

                if ($row === false) {
                    $flashError = 'Service not found.';
                } else {
                    $stmt = $pdo->prepare('DELETE FROM services WHERE id = ?');
                    $stmt->execute([$id]);

                    if (!empty($row['cover_path'])) {
                        delete_upload_file((string) $row['cover_path']);
                    }

                    log_activity((int) $admin['id'], 'service.deleted', 'service', $id);
                    $flash = 'Service deleted.';
                }
            } catch (Exception $e) {
                $flashError = 'Could not delete the service. Please try again.';
            }
        }
    }
}

if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $flash = 'Service saved.';
}

$services = $pdo->query('SELECT * FROM services ORDER BY sort_order ASC, id ASC')->fetchAll();

$page_title = 'Services';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($flash !== ''): ?><div class="alert alert-success" role="alert"><?= e($flash) ?></div><?php endif; ?>
<?php if ($flashError !== ''): ?><div class="alert alert-danger" role="alert"><?= e($flashError) ?></div><?php endif; ?>

<div class="mb-3">
    <a href="/admin/service_edit.php" class="btn btn-emerald">Add New Service</a>
</div>

<p class="text-muted"><?= e(count($services)) ?> service(s).</p>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr><th>Cover</th><th>Title</th><th>Ribbon</th><th>Order</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($services === []): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No services yet. Add your first service.</td></tr>
                <?php else: ?>
                    <?php foreach ($services as $s): ?>
                        <tr>
                            <td>
                                <?php if (!empty($s['cover_path'])): ?>
                                    <img src="/<?= e($s['cover_path']) ?>" alt="" class="admin-thumb">
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e($s['title']) ?></strong></td>
                            <td>
                                <?php if (!empty($s['ribbon_text'])): ?>
                                    <span class="badge" style="background: <?= e($s['ribbon_color'] ?: '#10B981') ?>;"><?= e($s['ribbon_text']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= (int) $s['sort_order'] ?></td>
                            <td><?= !empty($s['is_active']) ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Off</span>' ?></td>
                            <td class="text-nowrap">
                                <a href="/admin/service_edit.php?id=<?= (int) $s['id'] ?>" class="btn btn-sm btn-emerald">Edit</a>
                                <form method="post" action="/admin/services.php" class="d-inline"
                                      onsubmit="return confirm('Delete this service permanently?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="service_id" value="<?= (int) $s['id'] ?>">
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
