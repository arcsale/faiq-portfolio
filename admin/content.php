<?php
/**
 * Faiq Imran Portfolio — Admin: Welcome & About content.
 *
 * One form saving the welcome/about settings, the about photo
 * and the CV file (PDF only).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_admin();

$admin = current_admin();

$keys = ['welcome_heading', 'welcome_text', 'about_heading', 'about_text', 'footer_text', 'footer_bottom_text'];

$errors = [];
$values = [];

foreach ($keys as $key) {
    $values[$key] = (string) settings_get($key, '');
}

$values['about_photo'] = (string) settings_get('about_photo', '');
$values['cv_path']     = (string) settings_get('cv_path', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    foreach ($keys as $key) {
        $values[$key] = trim($_POST[$key] ?? '');
    }

    if ($values['welcome_heading'] === '') {
        $errors[] = 'Welcome heading is required.';
    }

    if ($values['about_heading'] === '') {
        $errors[] = 'About heading is required.';
    }

    if ($errors === [] && !empty($_FILES['about_photo']) && $_FILES['about_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            $newPath = upload_image($_FILES['about_photo'], UPLOAD_DIR . '/about', 1200);

            if ($values['about_photo'] !== '' && $values['about_photo'] !== $newPath) {
                delete_upload_file($values['about_photo']);
            }

            $values['about_photo'] = $newPath;
        } catch (Exception $e) {
            $errors[] = 'About photo: ' . $e->getMessage();
        }
    }

    if ($errors === [] && !empty($_POST['remove_about_photo']) && $values['about_photo'] !== '') {
        delete_upload_file($values['about_photo']);
        $values['about_photo'] = '';
    }

    if ($errors === [] && !empty($_FILES['cv_file']) && $_FILES['cv_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            $newPath = upload_file($_FILES['cv_file'], UPLOAD_DIR . '/cv', ['pdf']);

            if ($values['cv_path'] !== '' && $values['cv_path'] !== $newPath) {
                delete_upload_file($values['cv_path']);
            }

            $values['cv_path'] = $newPath;
        } catch (Exception $e) {
            $errors[] = 'CV file: ' . $e->getMessage();
        }
    }

    if ($errors === []) {
        foreach ($keys as $key) {
            settings_set($key, $values[$key]);
        }

        settings_set('about_photo', $values['about_photo']);
        settings_set('cv_path', $values['cv_path']);
        log_activity((int) $admin['id'], 'content.updated', 'settings', null);
        redirect('/admin/content.php?saved=1');
    }
}

$page_title = 'Welcome & About';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if (isset($_GET['saved']) && $_GET['saved'] === '1'): ?><div class="alert alert-success" role="alert">Content saved.</div><?php endif; ?>
<?php if ($errors !== []): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm form-card" style="max-width: 760px;">
    <div class="card-body p-4">
        <form method="post" action="/admin/content.php" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12">
                    <label for="welcome_heading" class="form-label">Welcome Heading *</label>
                    <input type="text" class="form-control" id="welcome_heading" name="welcome_heading" required maxlength="255" value="<?= e($values['welcome_heading']) ?>">
                </div>
                <div class="col-12">
                    <label for="welcome_text" class="form-label">Welcome Text</label>
                    <textarea class="form-control" id="welcome_text" name="welcome_text" rows="4"><?= e($values['welcome_text']) ?></textarea>
                </div>
                <div class="col-12">
                    <label for="about_heading" class="form-label">About Heading *</label>
                    <input type="text" class="form-control" id="about_heading" name="about_heading" required maxlength="255" value="<?= e($values['about_heading']) ?>">
                </div>
                <div class="col-12">
                    <label for="about_text" class="form-label">About Text</label>
                    <textarea class="form-control" id="about_text" name="about_text" rows="5"><?= e($values['about_text']) ?></textarea>
                </div>
                <div class="col-12">
                    <label for="about_photo" class="form-label">About Photo</label>
                    <?php if ($values['about_photo'] !== ''): ?>
                        <p><img src="/<?= e($values['about_photo']) ?>" alt="Current about photo" style="max-height: 180px;" class="rounded border"></p>
                    <?php else: ?>
                        <p class="text-muted">No about photo set yet.</p>
                    <?php endif; ?>
                    <input type="file" class="form-control" id="about_photo" name="about_photo" accept="image/jpeg,image/png,image/webp" data-preview="#aboutPreview">
                    <div class="form-text">JPG, PNG or WebP. Uploading replaces the current photo.</div>
                    <img id="aboutPreview" class="img-preview mt-2" style="display:none; max-height: 180px;" alt="About photo preview">
                    <?php if ($values['about_photo'] !== ''): ?>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="remove_about_photo" name="remove_about_photo" value="1">
                            <label class="form-check-label" for="remove_about_photo">Remove photo</label>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <label for="cv_file" class="form-label">CV File (PDF only)</label>
                    <?php if ($values['cv_path'] !== ''): ?>
                        <p>Current CV: <a href="/<?= e($values['cv_path']) ?>" target="_blank" rel="noopener"><?= e($values['cv_path']) ?></a></p>
                    <?php else: ?>
                        <p class="text-muted">No CV file set yet.</p>
                    <?php endif; ?>
                    <input type="file" class="form-control" id="cv_file" name="cv_file" accept="application/pdf">
                    <div class="form-text">Only PDF files. This is the file the CV download button gives to visitors.</div>
                </div>
                <div class="col-12">
                    <label for="footer_text" class="form-label">Footer Text</label>
                    <textarea class="form-control" id="footer_text" name="footer_text" rows="3"><?= e($values['footer_text']) ?></textarea>
                </div>
                <div class="col-12">
                    <label for="footer_bottom_text" class="form-label">Footer Bottom Text</label>
                    <input type="text" class="form-control" id="footer_bottom_text" name="footer_bottom_text" maxlength="255" value="<?= e($values['footer_bottom_text']) ?>">
                    <div class="form-text">Small line at the very bottom of the footer. Leave empty to use the default.</div>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-emerald">Save Content</button>
                <a href="/admin/dashboard.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
