<?php
/**
 * Faiq Imran Portfolio — Admin: add / edit one skill.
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

$skill = null;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM skills WHERE id = ?');
    $stmt->execute([$id]);
    $skill = $stmt->fetch();
}

$defaults = [
    'name'          => '',
    'icon_path'     => '',
    'category'      => 'Other',
    'level_percent' => 80,
    'sort_order'    => 0,
    'is_active'     => 1,
];

if ($skill !== false && $skill !== null) {
    $defaults = array_merge($defaults, $skill);
}

if (empty($defaults['category'])) {
    $defaults['category'] = 'Other';
}

$errors = [];
$values = $defaults;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $values = [
        'name'          => trim($_POST['name'] ?? ''),
        'category'      => trim($_POST['category'] ?? 'Other'),
        'level_percent' => (int) ($_POST['level_percent'] ?? 0),
        'sort_order'    => (int) ($_POST['sort_order'] ?? 0),
        'is_active'     => !empty($_POST['is_active']) ? 1 : 0,
        'icon_path'     => $defaults['icon_path'],
    ];

    $allowedCategories = ['Frontend', 'Backend', 'Database', 'Other'];

    if (!in_array($values['category'], $allowedCategories, true)) {
        $values['category'] = 'Other';
    }

    if ($values['name'] === '') {
        $errors[] = 'Skill name is required.';
    }

    if ($values['level_percent'] < 0 || $values['level_percent'] > 100) {
        $errors[] = 'Level must be between 0 and 100.';
    }

    if ($errors === [] && !empty($_FILES['icon']) && $_FILES['icon']['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            $newPath = upload_image($_FILES['icon'], UPLOAD_DIR . '/skills', 1200);

            if ($values['icon_path'] !== '' && $values['icon_path'] !== $newPath) {
                delete_upload_file($values['icon_path']);
            }

            $values['icon_path'] = $newPath;
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }

    if ($errors === [] && !empty($_POST['remove_icon']) && $values['icon_path'] !== '') {
        delete_upload_file($values['icon_path']);
        $values['icon_path'] = '';
    }

    if ($errors === []) {
        if ($id > 0 && $skill !== false && $skill !== null) {
            $stmt = $pdo->prepare(
                'UPDATE skills SET name = ?, icon_path = ?, category = ?, level_percent = ?, sort_order = ?, is_active = ? WHERE id = ?'
            );
            $stmt->execute([
                $values['name'],
                $values['icon_path'] !== '' ? $values['icon_path'] : null,
                $values['category'],
                $values['level_percent'],
                $values['sort_order'],
                $values['is_active'],
                $id,
            ]);
            log_activity((int) $admin['id'], 'skill.updated', 'skill', $id, ['name' => $values['name']]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO skills (name, icon_path, category, level_percent, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $values['name'],
                $values['icon_path'] !== '' ? $values['icon_path'] : null,
                $values['category'],
                $values['level_percent'],
                $values['sort_order'],
                $values['is_active'],
            ]);
            $newId = (int) $pdo->lastInsertId();
            log_activity((int) $admin['id'], 'skill.created', 'skill', $newId, ['name' => $values['name']]);
        }

        redirect('/admin/skills.php?saved=1');
    }
}

$page_title = $id > 0 ? 'Edit Skill' : 'Add Skill';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm form-card" style="max-width: 640px;">
    <div class="card-body p-4">
        <?php if (!empty($values['icon_path'])): ?>
            <p>Current icon:<br><img src="/<?= e($values['icon_path']) ?>" alt="Current skill icon" width="64" height="64" style="object-fit: contain;" class="border rounded"></p>
        <?php endif; ?>
        <form method="post" action="/admin/skill_edit.php<?= $id > 0 ? '?id=' . $id : '' ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12">
                    <label for="name" class="form-label">Skill Name *</label>
                    <input type="text" class="form-control" id="name" name="name" required maxlength="100" value="<?= e($values['name']) ?>" placeholder="e.g. PHP">
                </div>
                <div class="col-md-6">
                    <label for="level_percent" class="form-label">Level (%)</label>
                    <input type="number" class="form-control" id="level_percent" name="level_percent" min="0" max="100" value="<?= (int) $values['level_percent'] ?>">
                </div>
                <div class="col-md-6">
                    <label for="sort_order" class="form-label">Sort Order</label>
                    <input type="number" class="form-control" id="sort_order" name="sort_order" value="<?= (int) $values['sort_order'] ?>">
                    <div class="form-text">Lower numbers show first.</div>
                </div>
                <div class="col-md-6">
                    <label for="category" class="form-label">Category</label>
                    <select class="form-select" id="category" name="category">
                        <?php foreach (['Frontend', 'Backend', 'Database', 'Other'] as $option): ?>
                            <option value="<?= e($option) ?>"<?= $values['category'] === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Skills show grouped by category on the site.</div>
                </div>
                <div class="col-12">
                    <label for="icon" class="form-label">Icon Image (optional)</label>
                    <input type="file" class="form-control" id="icon" name="icon" accept="image/jpeg,image/png,image/webp" data-preview="#iconPreview">
                    <div class="form-text">JPG, PNG or WebP. Leave empty to keep the current icon or show no icon.</div>
                    <img id="iconPreview" class="img-preview mt-2" style="display:none; max-height: 80px;" alt="Icon preview">
                    <?php if (!empty($values['icon_path'])): ?>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="remove_icon" name="remove_icon" value="1">
                            <label class="form-check-label" for="remove_icon">Remove icon</label>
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
                <button type="submit" class="btn btn-emerald">Save Skill</button>
                <a href="/admin/skills.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
