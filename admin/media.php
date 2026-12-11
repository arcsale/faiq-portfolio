<?php
/**
 * Faiq Imran Portfolio — Admin: media library.
 *
 * Upload images (JPG/PNG/WebP) or PDF files into uploads/media/
 * and list them with a copy-path button. Delete removes the file
 * and the row.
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
    $action = $_POST['action'] ?? '';

    if ($action === 'upload') {
        try {
            if (empty($_FILES['media_file']) || $_FILES['media_file']['error'] === UPLOAD_ERR_NO_FILE) {
                throw new Exception('Please choose a file to upload.');
            }

            $ext = strtolower(pathinfo((string) $_FILES['media_file']['name'], PATHINFO_EXTENSION));

            if ($ext === 'pdf') {
                $path = upload_file($_FILES['media_file'], UPLOAD_DIR . '/media', ['pdf']);
                $mime = 'application/pdf';
            } else {
                $path = upload_image($_FILES['media_file'], UPLOAD_DIR . '/media', 1200);
                $mime = 'image/jpeg';
            }

            $full = BASE_PATH . '/' . $path;
            $size = is_file($full) ? filesize($full) : null;

            $stmt = $pdo->prepare(
                'INSERT INTO media (file_path, file_name, mime, size) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$path, (string) $_FILES['media_file']['name'], $mime, $size === false ? null : $size]);
            log_activity((int) $admin['id'], 'media.uploaded', 'media', (int) $pdo->lastInsertId(), ['file' => (string) $_FILES['media_file']['name']]);
            $flash = 'File uploaded.';
        } catch (Exception $e) {
            $flashError = $e->getMessage();
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['media_id'] ?? 0);

        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT file_path FROM media WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if ($row === false) {
                $flashError = 'File not found.';
            } else {
                $stmt = $pdo->prepare('DELETE FROM media WHERE id = ?');
                $stmt->execute([$id]);
                delete_upload_file((string) $row['file_path']);
                log_activity((int) $admin['id'], 'media.deleted', 'media', $id);
                $flash = 'File deleted.';
            }
        }
    }
}

$files = $pdo->query('SELECT * FROM media ORDER BY created_at DESC')->fetchAll();

$page_title = 'Media Library';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($flash !== ''): ?><div class="alert alert-success" role="alert"><?= e($flash) ?></div><?php endif; ?>
<?php if ($flashError !== ''): ?><div class="alert alert-danger" role="alert"><?= e($flashError) ?></div><?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h2 class="h6 mb-0">Upload a File</h2></div>
    <div class="card-body">
        <form method="post" action="/admin/media.php" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload">
            <div class="row g-2 align-items-end">
                <div class="col-md-8">
                    <label for="media_file" class="form-label">File (image or PDF)</label>
                    <input type="file" class="form-control" id="media_file" name="media_file" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                    <div class="form-text">Images: JPG, PNG or WebP. Documents: PDF only. Files are saved in uploads/media/.</div>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-emerald">Upload</button>
                </div>
            </div>
        </form>
    </div>
</div>

<p class="text-muted"><?= e(count($files)) ?> file(s).</p>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr><th>File</th><th>Name</th><th>Size</th><th>Date</th><th>Path</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($files === []): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No files yet. Upload your first file.</td></tr>
                <?php else: ?>
                    <?php foreach ($files as $f): ?>
                        <?php $isImage = str_starts_with((string) $f['mime'], 'image/'); ?>
                        <tr>
                            <td>
                                <?php if ($isImage): ?>
                                    <img src="/<?= e($f['file_path']) ?>" alt="" class="admin-thumb">
                                <?php else: ?>
                                    <span class="badge bg-secondary">PDF</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($f['file_name']) ?></td>
                            <td><?= $f['size'] !== null ? e(number_format((int) $f['size'] / 1024, 1) . ' KB') : '—' ?></td>
                            <td><?= e(fmt_datetime($f['created_at'])) ?></td>
                            <td>
                                <input type="text" class="form-control form-control-sm" id="path-<?= (int) $f['id'] ?>"
                                       value="/<?= e($f['file_path']) ?>" readonly style="min-width: 180px;">
                            </td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-copy="#path-<?= (int) $f['id'] ?>">Copy Path</button>
                                <a href="/<?= e($f['file_path']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-emerald">Open</a>
                                <form method="post" action="/admin/media.php" class="d-inline"
                                      onsubmit="return confirm('Delete this file permanently?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="media_id" value="<?= (int) $f['id'] ?>">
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
