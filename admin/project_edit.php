<?php
/**
 * Faiq Imran Portfolio — Admin: add / edit one project.
 *
 * Main details are saved in one form. Gallery images are managed
 * below it (only for a project that already exists).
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

$project = null;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$id]);
    $project = $stmt->fetch();
}

$defaults = [
    'title'             => '',
    'slug'              => '',
    'cover_path'        => '',
    'ribbon_text'       => '',
    'ribbon_color'      => '#10B981',
    'short_description' => '',
    'description'       => '',
    'features'          => '',
    'tech_tags'         => '',
    'live_link'         => '',
    'github_link'       => '',
    'sort_order'        => 0,
    'is_active'         => 1,
];

if ($project !== false && $project !== null) {
    $defaults = array_merge($defaults, $project);
}

$errors = [];
$values = $defaults;
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form = $_POST['form'] ?? 'save';

    // --- Gallery: upload a new image -------------------------------------
    if ($form === 'upload_image' && $id > 0 && $project !== false && $project !== null) {
        try {
            if (empty($_FILES['gallery_image']) || $_FILES['gallery_image']['error'] === UPLOAD_ERR_NO_FILE) {
                throw new Exception('Please choose an image to upload.');
            }

            $path = upload_image($_FILES['gallery_image'], UPLOAD_DIR . '/projects', 1200);
            $stmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM project_images WHERE project_id = ?');
            $stmt->execute([$id]);
            $nextOrder = (int) $stmt->fetchColumn();
            $stmt = $pdo->prepare('INSERT INTO project_images (project_id, image_path, sort_order) VALUES (?, ?, ?)');
            $stmt->execute([$id, $path, $nextOrder]);
            log_activity((int) $admin['id'], 'project.image_added', 'project', $id);
            redirect('/admin/project_edit.php?id=' . $id . '&saved=1');
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }

    // --- Gallery: delete one image ----------------------------------------
    if ($form === 'delete_image' && $id > 0) {
        $imageId = (int) ($_POST['image_id'] ?? 0);

        if ($imageId > 0) {
            $stmt = $pdo->prepare('SELECT image_path FROM project_images WHERE id = ? AND project_id = ?');
            $stmt->execute([$imageId, $id]);
            $img = $stmt->fetch();

            if ($img !== false) {
                $stmt = $pdo->prepare('DELETE FROM project_images WHERE id = ? AND project_id = ?');
                $stmt->execute([$imageId, $id]);
                delete_upload_file((string) $img['image_path']);
                log_activity((int) $admin['id'], 'project.image_deleted', 'project', $id);
            }

            redirect('/admin/project_edit.php?id=' . $id . '&saved=1');
        }
    }

    // --- Main project save --------------------------------------------------
    if ($form === 'save') {
        $values = [
            'title'             => trim($_POST['title'] ?? ''),
            'slug'              => trim($_POST['slug'] ?? ''),
            'ribbon_text'       => trim($_POST['ribbon_text'] ?? ''),
            'ribbon_color'      => trim($_POST['ribbon_color'] ?? '#10B981'),
            'short_description' => trim($_POST['short_description'] ?? ''),
            'description'       => trim($_POST['description'] ?? ''),
            'features'          => trim($_POST['features'] ?? ''),
            'tech_tags'         => trim($_POST['tech_tags'] ?? ''),
            'live_link'         => trim($_POST['live_link'] ?? ''),
            'github_link'       => trim($_POST['github_link'] ?? ''),
            'sort_order'        => (int) ($_POST['sort_order'] ?? 0),
            'is_active'         => !empty($_POST['is_active']) ? 1 : 0,
            'cover_path'        => $defaults['cover_path'],
        ];

        if ($values['title'] === '') {
            $errors[] = 'Project title is required.';
        }

        if ($values['slug'] === '' && $values['title'] !== '') {
            $values['slug'] = make_slug($values['title']);
        }

        if ($values['slug'] !== '' && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $values['slug']) !== 1) {
            $errors[] = 'Slug may only use small letters, numbers and dashes (e.g. my-project).';
        }

        if ($values['slug'] !== '') {
            $stmt = $pdo->prepare('SELECT id FROM projects WHERE slug = ? AND id <> ?');
            $stmt->execute([$values['slug'], $id]);
            if ($stmt->fetch() !== false) {
                $errors[] = 'That slug is already used by another project. Please choose a different slug.';
            }
        }

        if ($values['ribbon_color'] !== '' && preg_match('/^#[0-9a-fA-F]{6}$/', $values['ribbon_color']) !== 1) {
            $errors[] = 'Ribbon colour must be a colour like #10B981.';
        }

        foreach (['live_link' => 'Live link', 'github_link' => 'GitHub link'] as $field => $label) {
            if ($values[$field] !== '' && filter_var($values[$field], FILTER_VALIDATE_URL) === false) {
                $errors[] = $label . ' must be a full web address starting with http:// or https://.';
            }
        }

        if ($errors === [] && !empty($_FILES['cover']) && $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE) {
            try {
                $newPath = upload_image($_FILES['cover'], UPLOAD_DIR . '/projects', 1200);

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
            try {
                $pdo->beginTransaction();

                $fields = [
                    $values['title'],
                    $values['slug'],
                    $values['cover_path'] !== '' ? $values['cover_path'] : null,
                    $values['ribbon_text'] !== '' ? $values['ribbon_text'] : null,
                    $values['ribbon_color'] !== '' ? $values['ribbon_color'] : null,
                    $values['short_description'] !== '' ? $values['short_description'] : null,
                    $values['description'] !== '' ? $values['description'] : null,
                    $values['features'] !== '' ? $values['features'] : null,
                    $values['tech_tags'] !== '' ? $values['tech_tags'] : null,
                    $values['live_link'] !== '' ? $values['live_link'] : null,
                    $values['github_link'] !== '' ? $values['github_link'] : null,
                    $values['sort_order'],
                    $values['is_active'],
                ];

                if ($id > 0 && $project !== false && $project !== null) {
                    $stmt = $pdo->prepare(
                        'UPDATE projects SET title = ?, slug = ?, cover_path = ?, ribbon_text = ?, ribbon_color = ?,
                         short_description = ?, description = ?, features = ?, tech_tags = ?, live_link = ?,
                         github_link = ?, sort_order = ?, is_active = ? WHERE id = ?'
                    );
                    $stmt->execute([...$fields, $id]);
                    $pdo->commit();
                    log_activity((int) $admin['id'], 'project.updated', 'project', $id, ['title' => $values['title']]);
                    redirect('/admin/projects.php?saved=1');
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO projects (title, slug, cover_path, ribbon_text, ribbon_color, short_description,
                     description, features, tech_tags, live_link, github_link, sort_order, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute($fields);
                $newId = (int) $pdo->lastInsertId();
                $pdo->commit();
                log_activity((int) $admin['id'], 'project.created', 'project', $newId, ['title' => $values['title']]);
                redirect('/admin/projects.php?saved=1');
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $errors[] = 'Could not save the project. Please try again.';
            }
        }
    }
}

if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $notice = 'Saved.';
}

$gallery = [];

if ($id > 0) {
    $gallery = get_project_images($id);
}

$page_title = $id > 0 ? 'Edit Project' : 'Add Project';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($notice !== ''): ?><div class="alert alert-success" role="alert"><?= e($notice) ?></div><?php endif; ?>
<?php if ($errors !== []): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm form-card mb-4" style="max-width: 820px;">
    <div class="card-body p-4">
        <?php if (!empty($values['cover_path'])): ?>
            <p>Current cover:<br><img src="/<?= e($values['cover_path']) ?>" alt="Current project cover" class="admin-thumb" style="width: 180px; height: auto;"></p>
        <?php endif; ?>
        <form method="post" action="/admin/project_edit.php<?= $id > 0 ? '?id=' . $id : '' ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="form" value="save">
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="title" class="form-label">Title *</label>
                    <input type="text" class="form-control" id="title" name="title" required maxlength="150" value="<?= e($values['title']) ?>">
                </div>
                <div class="col-md-4">
                    <label for="slug" class="form-label">Slug</label>
                    <input type="text" class="form-control" id="slug" name="slug" maxlength="150" value="<?= e($values['slug']) ?>">
                    <div class="form-text">Left empty, it is made from the title.</div>
                </div>
                <div class="col-md-6">
                    <label for="ribbon_text" class="form-label">Ribbon Text</label>
                    <input type="text" class="form-control" id="ribbon_text" name="ribbon_text" maxlength="50" value="<?= e($values['ribbon_text']) ?>" placeholder="e.g. Featured, New, Popular">
                </div>
                <div class="col-md-6">
                    <label for="ribbon_color" class="form-label">Ribbon Colour</label>
                    <input type="color" class="form-control form-control-color" id="ribbon_color" name="ribbon_color" value="<?= e($values['ribbon_color'] !== '' ? $values['ribbon_color'] : '#10B981') ?>">
                </div>
                <div class="col-12">
                    <label for="short_description" class="form-label">Short Description</label>
                    <input type="text" class="form-control" id="short_description" name="short_description" maxlength="255" value="<?= e($values['short_description']) ?>">
                    <div class="form-text">Shown on the project card, under the cover image.</div>
                </div>
                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="5"><?= e($values['description']) ?></textarea>
                </div>
                <div class="col-md-6">
                    <label for="features" class="form-label">Features (one per line)</label>
                    <textarea class="form-control" id="features" name="features" rows="5" placeholder="Barcode scanning&#10;Stock control"><?= e($values['features']) ?></textarea>
                </div>
                <div class="col-md-6">
                    <label for="tech_tags" class="form-label">Tech Tags (one per line)</label>
                    <textarea class="form-control" id="tech_tags" name="tech_tags" rows="5" placeholder="PHP&#10;MySQL"><?= e($values['tech_tags']) ?></textarea>
                </div>
                <div class="col-md-6">
                    <label for="live_link" class="form-label">Live Link</label>
                    <input type="url" class="form-control" id="live_link" name="live_link" maxlength="255" value="<?= e($values['live_link']) ?>" placeholder="https://...">
                </div>
                <div class="col-md-6">
                    <label for="github_link" class="form-label">GitHub Link</label>
                    <input type="url" class="form-control" id="github_link" name="github_link" maxlength="255" value="<?= e($values['github_link']) ?>" placeholder="https://github.com/...">
                </div>
                <div class="col-md-4">
                    <label for="sort_order" class="form-label">Sort Order</label>
                    <input type="number" class="form-control" id="sort_order" name="sort_order" value="<?= (int) $values['sort_order'] ?>">
                </div>
                <div class="col-md-8">
                    <label for="cover" class="form-label">Cover Image</label>
                    <input type="file" class="form-control" id="cover" name="cover" accept="image/jpeg,image/png,image/webp" data-preview="#coverPreview">
                    <div class="form-text">JPG, PNG or WebP. Shown on top of the project card.</div>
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
                <button type="submit" class="btn btn-emerald">Save Project</button>
                <a href="/admin/projects.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php if ($id > 0 && $project !== false && $project !== null): ?>
<div class="card shadow-sm" style="max-width: 820px;">
    <div class="card-header bg-white"><h2 class="h5 mb-0">Gallery Images</h2></div>
    <div class="card-body">
        <?php if ($gallery === []): ?>
            <p class="text-muted">No gallery images yet.</p>
        <?php else: ?>
            <div class="d-flex flex-wrap gap-3 mb-3">
                <?php foreach ($gallery as $g): ?>
                    <div class="text-center">
                        <img src="/<?= e($g['image_path']) ?>" alt="Gallery image" class="admin-thumb" style="width: 140px; height: 90px;">
                        <form method="post" action="/admin/project_edit.php?id=<?= $id ?>" class="mt-1"
                              onsubmit="return confirm('Delete this gallery image?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form" value="delete_image">
                            <input type="hidden" name="image_id" value="<?= (int) $g['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form method="post" action="/admin/project_edit.php?id=<?= $id ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="form" value="upload_image">
            <div class="row g-2 align-items-end">
                <div class="col-md-8">
                    <label for="gallery_image" class="form-label">Add a gallery image</label>
                    <input type="file" class="form-control" id="gallery_image" name="gallery_image" accept="image/jpeg,image/png,image/webp" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-emerald">Upload Image</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php else: ?>
    <p class="text-muted">Save the project first, then you can add gallery images.</p>
<?php endif; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
