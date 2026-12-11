<?php
/**
 * Faiq Imran Portfolio — Admin: hero banners list.
 *
 * Table of hero_banners with delete (POST + CSRF, never a plain
 * GET link).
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
        $id = (int) ($_POST['banner_id'] ?? 0);

        if ($id > 0) {
            try {
                $stmt = $pdo->prepare('SELECT photo_path FROM hero_banners WHERE id = ?');
                $stmt->execute([$id]);
                $row = $stmt->fetch();

                if ($row === false) {
                    $flashError = 'Banner not found.';
                } else {
                    $stmt = $pdo->prepare('DELETE FROM hero_banners WHERE id = ?');
                    $stmt->execute([$id]);

                    if (!empty($row['photo_path'])) {
                        delete_upload_file((string) $row['photo_path']);
                    }

                    log_activity((int) $admin['id'], 'banner.deleted', 'banner', $id);
                    $flash = 'Banner deleted.';
                }
            } catch (Exception $e) {
                $flashError = 'Could not delete the banner. Please try again.';
            }
        }
    }
}

if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $flash = 'Banner saved.';
}

$banners = $pdo->query(
    'SELECT * FROM hero_banners ORDER BY sort_order ASC, id ASC'
)->fetchAll();

$page_title = 'Hero Banners';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($flash !== ''): ?><div class="alert alert-success" role="alert"><?= e($flash) ?></div><?php endif; ?>
<?php if ($flashError !== ''): ?><div class="alert alert-danger" role="alert"><?= e($flashError) ?></div><?php endif; ?>

<div class="mb-3">
    <a href="/admin/banner_edit.php" class="btn btn-emerald">Add New Banner</a>
</div>

<p class="text-muted"><?= e(count($banners)) ?> banner(s). The slider shows active banners in order, after the 2 second welcome screen.</p>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr><th>Photo</th><th>Heading</th><th>Button</th><th>Order</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($banners === []): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No banners yet. Add your first banner.</td></tr>
                <?php else: ?>
                    <?php foreach ($banners as $b): ?>
                        <tr>
                            <td>
                                <?php if (!empty($b['photo_path'])): ?>
                                    <img src="/<?= e($b['photo_path']) ?>" alt="" class="admin-thumb">
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= e($b['heading']) ?></strong>
                                <?php if (!empty($b['paragraph'])): ?><br><small class="text-muted"><?= e(mb_strimwidth((string) $b['paragraph'], 0, 80, '...')) ?></small><?php endif; ?>
                            </td>
                            <td><?= e($b['button_text'] ?? '—') ?><br><small class="text-muted"><?= e($b['button_link'] ?? '') ?></small></td>
                            <td><?= (int) $b['sort_order'] ?></td>
                            <td><?= !empty($b['is_active']) ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Off</span>' ?></td>
                            <td class="text-nowrap">
                                <a href="/admin/banner_edit.php?id=<?= (int) $b['id'] ?>" class="btn btn-sm btn-emerald">Edit</a>
                                <form method="post" action="/admin/banners.php" class="d-inline"
                                      onsubmit="return confirm('Delete this banner permanently?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="banner_id" value="<?= (int) $b['id'] ?>">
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
