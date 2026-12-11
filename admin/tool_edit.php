<?php
/**
 * Faiq Imran Portfolio — Admin: add / edit one free tool.
 *
 * The slug drives the public tool page, so changing it changes
 * the tool URL.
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

$tool = null;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM tools WHERE id = ?');
    $stmt->execute([$id]);
    $tool = $stmt->fetch();
}

$defaults = [
    'title'        => '',
    'slug'         => '',
    'cover_path'   => '',
    'ribbon_text'  => '',
    'ribbon_color' => '#10B981',
    'description'  => '',
    'sort_order'   => 0,
    'is_active'    => 1,
];

if ($tool !== false && $tool !== null) {
    $defaults = array_merge($defaults, $tool);
}

$errors = [];
$values = $defaults;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $values = [
        'title'        => trim($_POST['title'] ?? ''),
        'slug'         => trim($_POST['slug'] ?? ''),
        'ribbon_text'  => trim($_POST['ribbon_text'] ?? ''),
        'ribbon_color' => trim($_POST['ribbon_color'] ?? '#10B981'),
        'description'  => trim($_POST['description'] ?? ''),
        'sort_order'   => (int) ($_POST['sort_order'] ?? 0),
        'is_active'    => !empty($_POST['is_active']) ? 1 : 0,
        'cover_path'   => $defaults['cover_path'],
    ];

    if ($values['title'] === '') {
        $errors[] = 'Tool title is required.';
    }

    if ($values['slug'] === '' && $values['title'] !== '') {
        $values['slug'] = make_slug($values['title']);
    }

    if ($values['slug'] !== '' && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $values['slug']) !== 1) {
        $errors[] = 'Slug may only use small letters, numbers and dashes (e.g. qr-generator).';
    }

    if ($values['slug'] !== '') {
        $stmt = $pdo->prepare('SELECT id FROM tools WHERE slug = ? AND id <> ?');
        $stmt->execute([$values['slug'], $id]);
        if ($stmt->fetch() !== false) {
            $errors[] = 'That slug is already used by another tool. Please choose a different slug.';
        }
    }

    if ($values['ribbon_color'] !== '' && preg_match('/^#[0-9a-fA-F]{6}$/', $values['ribbon_color']) !== 1) {
        $errors[] = 'Ribbon colour must be a colour like #10B981.';
    }

    if ($errors === [] && !empty($_FILES['cover']) && $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            $newPath = upload_image($_FILES['cover'], UPLOAD_DIR . '/tools', 1200);

            if ($values['cover_path'] !== '' && $values['cover_path'] !== $newPath) {
                delete_upload_file($values['cover_path']);
            }

            $values['cover_path'] = $newPath;
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }

    if ($errors === [] && !empty($_POST['remove_cover']) && $values['cover_path'] !== '') {
        delete_upload_file($values['cover_path']);
        $values['cover_path'] = '';
    }

    if ($errors === []) {
        if ($id > 0 && $tool !== false && $tool !== null) {
            $stmt = $pdo->prepare(
                'UPDATE tools SET title = ?, slug = ?, cover_path = ?, ribbon_text = ?, ribbon_color = ?,
                 description = ?, sort_order = ?, is_active = ? WHERE id = ?'
            );
            $stmt->execute([
                $values['title'],
                $values['slug'],
                $values['cover_path'] !== '' ? $values['cover_path'] : null,
                $values['ribbon_text'] !== '' ? $values['ribbon_text'] : null,
                $values['ribbon_color'] !== '' ? $values['ribbon_color'] : null,
                $values['description'] !== '' ? $values['description'] : null,
                $values['sort_order'],
                $values['is_active'],
                $id,
            ]);
            log_activity((int) $admin['id'], 'tool.updated', 'tool', $id, ['title' => $values['title']]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO tools (title, slug, cover_path, ribbon_text, ribbon_color, description, sort_order, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $values['title'],
                $values['slug'],
                $values['cover_path'] !== '' ? $values['cover_path'] : null,
                $values['ribbon_text'] !== '' ? $values['ribbon_text'] : null,
                $values['ribbon_color'] !== '' ? $values['ribbon_color'] : null,
                $values['description'] !== '' ? $values['description'] : null,
                $values['sort_order'],
                $values['is_active'],
            ]);
            $newId = (int) $pdo->lastInsertId();
            log_activity((int) $admin['id'], 'tool.created', 'tool', $newId, ['title' => $values['title']]);
        }

        redirect('/admin/tools.php?saved=1');
    }
}

$page_title = $id > 0 ? 'Edit Tool' : 'Add Tool';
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
        <?php if (!empty($values['cover_path'])): ?>
            <p>Current cover:<br><img src="/<?= e($values['cover_path']) ?>" alt="Current tool cover" class="admin-thumb" style="width: 180px; height: auto;"></p>
        <?php endif; ?>
        <form method="post" action="/admin/tool_edit.php<?= $id > 0 ? '?id=' . $id : '' ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="title" class="form-label">Title *</label>
                    <input type="text" class="form-control" id="title" name="title" required maxlength="150" value="<?= e($values['title']) ?>">
                </div>
                <div class="col-md-4">
                    <label for="slug" class="form-label">Slug</label>
                    <input type="text" class="form-control" id="slug" name="slug" maxlength="150" value="<?= e($values['slug']) ?>">
                </div>
                <div class="col-12">
                    <div class="alert alert-warning" role="alert">
                        Careful: the slug decides the address of the tool page. If you change the slug, the old tool link will stop working.
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="ribbon_text" class="form-label">Ribbon Text</label>
                    <input type="text" class="form-control" id="ribbon_text" name="ribbon_text" maxlength="50" value="<?= e($values['ribbon_text']) ?>" placeholder="e.g. Popular, New, Most Used">
                </div>
                <div class="col-md-6">
                    <label for="ribbon_color" class="form-label">Ribbon Colour</label>
                    <input type="color" class="form-control form-control-color" id="ribbon_color" name="ribbon_color" value="<?= e($values['ribbon_color'] !== '' ? $values['ribbon_color'] : '#10B981') ?>">
                </div>
                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3" maxlength="255"><?= e($values['description']) ?></textarea>
                    <div class="form-text">Shown on the tool card, under the cover image.</div>
                </div>
                <div class="col-md-4">
                    <label for="sort_order" class="form-label">Sort Order</label>
                    <input type="number" class="form-control" id="sort_order" name="sort_order" value="<?= (int) $values['sort_order'] ?>">
                </div>
                <div class="col-md-8">
                    <label for="cover" class="form-label">Cover Image</label>
                    <input type="file" class="form-control" id="cover" name="cover" accept="image/jpeg,image/png,image/webp" data-preview="#coverPreview">
                    <div class="form-text">JPG, PNG or WebP. Shown on top of the tool card.</div>
                    <img id="coverPreview" class="img-preview mt-2" style="display:none; max-height: 180px;" alt="Cover preview">
                    <?php if (!empty($values['cover_path'])): ?>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="remove_cover" name="remove_cover" value="1">
                            <label class="form-check-label" for="remove_cover">Remove cover</label>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"<?= !empty($values['is_active']) ? ' checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Active (show on the public site)</label>
                    </div>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-emerald">Save Tool</button>
                <a href="/admin/tools.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
