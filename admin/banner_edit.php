<?php
/**
 * Faiq Imran Portfolio — Admin: add / edit one hero banner.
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

$id = (int) ($_GET['id'] ?? 0);

$banner = null;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM hero_banners WHERE id = ?');
    $stmt->execute([$id]);
    $banner = $stmt->fetch();
}

$defaults = [
    'photo_path'  => '',
    'heading'     => '',
    'paragraph'   => '',
    'button_text' => '',
    'button_link' => '',
    'sort_order'  => 0,
    'is_active'   => 1,
];

if ($banner !== false && $banner !== null) {
    $defaults = array_merge($defaults, $banner);
}

$errors = [];
$values = $defaults;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $values = [
        'heading'     => trim($_POST['heading'] ?? ''),
        'paragraph'   => trim($_POST['paragraph'] ?? ''),
        'button_text' => trim($_POST['button_text'] ?? ''),
        'button_link' => trim($_POST['button_link'] ?? ''),
        'sort_order'  => (int) ($_POST['sort_order'] ?? 0),
        'is_active'   => !empty($_POST['is_active']) ? 1 : 0,
        'photo_path'  => $defaults['photo_path'],
    ];

    if ($values['heading'] === '') {
        $errors[] = 'Heading is required.';
    }

    if ($values['button_link'] !== ''
        && !str_starts_with($values['button_link'], '/')
        && filter_var($values['button_link'], FILTER_VALIDATE_URL) === false
    ) {
        $errors[] = 'Button link must be a full web address (https://...) or a page path starting with /.';
    }

    // New photo upload replaces the old one; no new upload keeps it.
    if ($errors === [] && !empty($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            $newPath = upload_image($_FILES['photo'], UPLOAD_DIR . '/banners', 1200);

            if ($values['photo_path'] !== '' && $values['photo_path'] !== $newPath) {
                delete_upload_file($values['photo_path']);
            }

            $values['photo_path'] = $newPath;
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }

    if ($errors === [] && !empty($_POST['remove_photo']) && $values['photo_path'] !== '') {
        delete_upload_file($values['photo_path']);
        $values['photo_path'] = '';
    }

    if ($errors === []) {
        if ($id > 0 && $banner !== false && $banner !== null) {
            $stmt = $pdo->prepare(
                'UPDATE hero_banners SET photo_path = ?, heading = ?, paragraph = ?,
                 button_text = ?, button_link = ?, sort_order = ?, is_active = ? WHERE id = ?'
            );
            $stmt->execute([
                $values['photo_path'] !== '' ? $values['photo_path'] : null,
                $values['heading'],
                $values['paragraph'] !== '' ? $values['paragraph'] : null,
                $values['button_text'] !== '' ? $values['button_text'] : null,
                $values['button_link'] !== '' ? $values['button_link'] : null,
                $values['sort_order'],
                $values['is_active'],
                $id,
            ]);
            log_activity((int) $admin['id'], 'banner.updated', 'banner', $id, ['heading' => $values['heading']]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO hero_banners (photo_path, heading, paragraph, button_text, button_link, sort_order, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $values['photo_path'] !== '' ? $values['photo_path'] : null,
                $values['heading'],
                $values['paragraph'] !== '' ? $values['paragraph'] : null,
                $values['button_text'] !== '' ? $values['button_text'] : null,
                $values['button_link'] !== '' ? $values['button_link'] : null,
                $values['sort_order'],
                $values['is_active'],
            ]);
            $newId = (int) $pdo->lastInsertId();
            log_activity((int) $admin['id'], 'banner.created', 'banner', $newId, ['heading' => $values['heading']]);
        }

        redirect('/admin/banners.php?saved=1');
    }
}

$page_title = $id > 0 ? 'Edit Banner' : 'Add Banner';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm form-card" style="max-width: 760px;">
    <div class="card-body p-4">
        <?php if (!empty($values['photo_path'])): ?>
            <p>Current photo:<br><img src="/<?= e($values['photo_path']) ?>" alt="Current banner photo" class="admin-thumb" style="width: 180px; height: auto;"></p>
        <?php endif; ?>
        <form method="post" action="/admin/banner_edit.php<?= $id > 0 ? '?id=' . $id : '' ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12">
                    <label for="photo" class="form-label">Photo</label>
                    <input type="file" class="form-control" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="#photoPreview">
                    <div class="form-text">JPG, PNG or WebP. The photo is shown on the right side of the hero slide.</div>
                    <img id="photoPreview" class="img-preview mt-2" style="display:none; max-height: 180px;" alt="Photo preview">
                    <?php if (!empty($values['photo_path'])): ?>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="remove_photo" name="remove_photo" value="1">
                            <label class="form-check-label" for="remove_photo">Remove photo</label>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <label for="heading" class="form-label">Heading *</label>
                    <input type="text" class="form-control" id="heading" name="heading" required maxlength="255" value="<?= e($values['heading']) ?>">
                </div>
                <div class="col-12">
                    <label for="paragraph" class="form-label">Paragraph</label>
                    <textarea class="form-control" id="paragraph" name="paragraph" rows="3"><?= e($values['paragraph']) ?></textarea>
                </div>
                <div class="col-md-6">
                    <label for="button_text" class="form-label">Button Text</label>
                    <input type="text" class="form-control" id="button_text" name="button_text" maxlength="100" value="<?= e($values['button_text']) ?>" placeholder="e.g. View Projects">
                </div>
                <div class="col-md-6">
                    <label for="button_link" class="form-label">Button Link</label>
                    <input type="text" class="form-control" id="button_link" name="button_link" maxlength="255" value="<?= e($values['button_link']) ?>" placeholder="e.g. /projects.php">
                </div>
                <div class="col-md-4">
                    <label for="sort_order" class="form-label">Sort Order</label>
                    <input type="number" class="form-control" id="sort_order" name="sort_order" value="<?= (int) $values['sort_order'] ?>">
                    <div class="form-text">Lower numbers show first.</div>
                </div>
                <div class="col-md-8 d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"<?= !empty($values['is_active']) ? ' checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Active (show in the slider)</label>
                    </div>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-emerald">Save Banner</button>
                <a href="/admin/banners.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
