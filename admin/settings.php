<?php
/**
 * Faiq Imran Portfolio — Admin: settings.
 *
 * Separate forms per section, each with its own submit button.
 * The SMTP password is never shown; an empty password field keeps
 * the saved password. The "Send Test Email" button tries the typed
 * SMTP values without saving them first.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/mailer.php';

require_admin();

$admin = current_admin();

$siteKeys    = ['site_title', 'site_tagline', 'seo_title', 'seo_description', 'seo_keywords'];
$contactKeys = ['contact_email', 'contact_phone', 'contact_whatsapp', 'office_address', 'personal_address'];
$socialKeys  = ['social_linkedin', 'social_facebook', 'social_instagram', 'social_tiktok', 'social_github', 'social_twitter'];
$smtpKeys    = ['smtp_host', 'smtp_port', 'smtp_user', 'smtp_encryption', 'smtp_from_email', 'smtp_from_name', 'resend_from_email'];

$values = [];

foreach (array_merge($siteKeys, $contactKeys, $socialKeys, $smtpKeys) as $key) {
    $values[$key] = (string) settings_get($key, '');
}

$values['logo_path'] = (string) settings_get('logo_path', '');
$smtpPassSaved       = (string) settings_get('smtp_pass', '') !== '';
$resendKeySaved      = (string) settings_get('resend_api_key', '') !== '';
if ($values['resend_from_email'] === '') {
    $values['resend_from_email'] = 'onboarding@resend.dev';
}

$errors = [];
$flash  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $section = $_POST['section'] ?? '';

    if ($section === 'site') {
        foreach ($siteKeys as $key) {
            $values[$key] = trim($_POST[$key] ?? '');
        }

        if ($values['site_title'] === '') {
            $errors[] = 'Site title is required.';
        }

        if ($errors === []) {
            foreach ($siteKeys as $key) {
                settings_set($key, $values[$key]);
            }

            log_activity((int) $admin['id'], 'settings.site_updated', 'settings', null);
            redirect('/admin/settings.php?saved=site');
        }
    } elseif ($section === 'contact') {
        foreach ($contactKeys as $key) {
            $values[$key] = trim($_POST[$key] ?? '');
        }

        if ($values['contact_email'] !== '' && filter_var($values['contact_email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Please enter a valid contact email address.';
        }

        if ($errors === []) {
            foreach ($contactKeys as $key) {
                settings_set($key, $values[$key]);
            }

            log_activity((int) $admin['id'], 'settings.contact_updated', 'settings', null);
            redirect('/admin/settings.php?saved=contact');
        }
    } elseif ($section === 'social') {
        foreach ($socialKeys as $key) {
            $values[$key] = trim($_POST[$key] ?? '');
        }

        foreach ($socialKeys as $key) {
            if ($values[$key] !== '' && filter_var($values[$key], FILTER_VALIDATE_URL) === false) {
                $errors[] = 'Please enter a valid web address for ' . str_replace('social_', '', $key) . '.';
            }
        }

        if ($errors === []) {
            foreach ($socialKeys as $key) {
                settings_set($key, $values[$key]);
            }

            log_activity((int) $admin['id'], 'settings.social_updated', 'settings', null);
            redirect('/admin/settings.php?saved=social');
        }
    } elseif ($section === 'smtp') {
        foreach ($smtpKeys as $key) {
            $values[$key] = trim($_POST[$key] ?? '');
        }

        $smtpPassPosted  = trim($_POST['smtp_pass'] ?? '');
        $resendKeyPosted = trim($_POST['resend_api_key'] ?? '');
        $testEmail      = (($_POST['action'] ?? '') === 'test_email');

        if ($values['smtp_port'] !== '' && (preg_match('/^[0-9]+$/', $values['smtp_port']) !== 1 || (int) $values['smtp_port'] < 1 || (int) $values['smtp_port'] > 65535)) {
            $errors[] = 'SMTP port must be a number between 1 and 65535.';
        }

        if (!in_array(strtolower($values['smtp_encryption']), ['tls', 'ssl', 'none'], true)) {
            $errors[] = 'SMTP encryption must be tls, ssl or none.';
        }

        if ($values['smtp_from_email'] !== '' && filter_var($values['smtp_from_email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Please enter a valid from email address.';
        }

        if ($errors === [] && $testEmail) {
            $testTo = (string) settings_get('contact_email', '');

            if ($testTo === '' || filter_var($testTo, FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'Set a contact email first, so the test email has somewhere to go.';
            } else {
                $overrides = [
                    'smtp_host'       => $values['smtp_host'],
                    'smtp_port'       => $values['smtp_port'],
                    'smtp_user'       => $values['smtp_user'],
                    'smtp_pass'       => $smtpPassPosted !== '' ? $smtpPassPosted : (string) settings_get('smtp_pass', ''),
                    'smtp_encryption' => $values['smtp_encryption'],
                    'smtp_from_email' => $values['smtp_from_email'],
                    'smtp_from_name'  => $values['smtp_from_name'],
                    'resend_api_key'  => $resendKeyPosted !== '' ? $resendKeyPosted : (string) settings_get('resend_api_key', ''),
                    'resend_from_email' => $values['resend_from_email'],
                ];
                $test = send_email(
                    $testTo,
                    'Faiq Imran portfolio test email',
                    "Hello,\n\nThis is a test email from your portfolio website. Your email settings are working.\n\nFaiq Imran",
                    '<p>Hello,</p><p>This is a test email from your portfolio website. Your email settings are working.</p><p>Faiq Imran</p>',
                    $overrides
                );

                if ($test['ok']) {
                    $flash = 'Test email sent to ' . $testTo . ' using ' . $test['transport'] . '. Nothing was saved.';
                } else {
                    $errors[] = 'The test email could not be sent: ' . $test['error'];
                }
            }
        } elseif ($errors === []) {
            foreach ($smtpKeys as $key) {
                settings_set($key, $values[$key]);
            }

            if ($smtpPassPosted !== '') {
                settings_set('smtp_pass', $smtpPassPosted);
            }

            if ($resendKeyPosted !== '') {
                settings_set('resend_api_key', $resendKeyPosted);
            }

            log_activity((int) $admin['id'], 'settings.smtp_updated', 'settings', null);
            redirect('/admin/settings.php?saved=smtp');
        }
    } elseif ($section === 'logo') {
        if (!empty($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
            try {
                $newPath = upload_image($_FILES['logo'], UPLOAD_DIR . '/logo', 1200);

                if ($values['logo_path'] !== '' && $values['logo_path'] !== $newPath) {
                    delete_upload_file($values['logo_path']);
                }

                $values['logo_path'] = $newPath;
                settings_set('logo_path', $values['logo_path']);
                log_activity((int) $admin['id'], 'settings.logo_updated', 'settings', null);
                redirect('/admin/settings.php?saved=logo');
            } catch (Exception $e) {
                $errors[] = $e->getMessage();
            }
        } else {
            $errors[] = 'Please choose a logo image to upload.';
        }
    }
}

$savedSection = $_GET['saved'] ?? '';

if ($savedSection !== '' && $flash === '') {
    $flash = 'Settings saved.';
}

$page_title = 'Settings';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($flash !== ''): ?><div class="alert alert-success" role="alert"><?= e($flash) ?></div><?php endif; ?>
<?php if ($errors !== []): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- (a) Site -->
<div class="card shadow-sm mb-3">
    <div class="card-header bg-white"><h2 class="h6 mb-0">Site &amp; SEO</h2></div>
    <div class="card-body">
        <form method="post" action="/admin/settings.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="section" value="site">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="site_title" class="form-label">Site Title</label>
                    <input type="text" class="form-control" id="site_title" name="site_title" required maxlength="255" value="<?= e($values['site_title']) ?>">
                </div>
                <div class="col-md-6">
                    <label for="site_tagline" class="form-label">Site Tagline</label>
                    <input type="text" class="form-control" id="site_tagline" name="site_tagline" maxlength="255" value="<?= e($values['site_tagline']) ?>">
                </div>
                <div class="col-12">
                    <label for="seo_title" class="form-label">SEO Title</label>
                    <input type="text" class="form-control" id="seo_title" name="seo_title" maxlength="255" value="<?= e($values['seo_title']) ?>">
                </div>
                <div class="col-12">
                    <label for="seo_description" class="form-label">SEO Description</label>
                    <textarea class="form-control" id="seo_description" name="seo_description" rows="2"><?= e($values['seo_description']) ?></textarea>
                </div>
                <div class="col-12">
                    <label for="seo_keywords" class="form-label">SEO Keywords</label>
                    <input type="text" class="form-control" id="seo_keywords" name="seo_keywords" maxlength="255" value="<?= e($values['seo_keywords']) ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-emerald mt-3">Save Site Settings</button>
        </form>
    </div>
</div>

<!-- (b) Contact -->
<div class="card shadow-sm mb-3">
    <div class="card-header bg-white"><h2 class="h6 mb-0">Contact Details</h2></div>
    <div class="card-body">
        <form method="post" action="/admin/settings.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="section" value="contact">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="contact_email" class="form-label">Contact Email</label>
                    <input type="email" class="form-control" id="contact_email" name="contact_email" maxlength="150" value="<?= e($values['contact_email']) ?>">
                </div>
                <div class="col-md-6">
                    <label for="contact_phone" class="form-label">Phone</label>
                    <input type="tel" class="form-control" id="contact_phone" name="contact_phone" maxlength="20" value="<?= e($values['contact_phone']) ?>">
                </div>
                <div class="col-md-6">
                    <label for="contact_whatsapp" class="form-label">WhatsApp</label>
                    <input type="tel" class="form-control" id="contact_whatsapp" name="contact_whatsapp" maxlength="20" value="<?= e($values['contact_whatsapp']) ?>">
                </div>
                <div class="col-md-6">
                    <label for="office_address" class="form-label">Office Address</label>
                    <input type="text" class="form-control" id="office_address" name="office_address" maxlength="255" value="<?= e($values['office_address']) ?>">
                </div>
                <div class="col-12">
                    <label for="personal_address" class="form-label">Personal Address</label>
                    <input type="text" class="form-control" id="personal_address" name="personal_address" maxlength="255" value="<?= e($values['personal_address']) ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-emerald mt-3">Save Contact Details</button>
        </form>
    </div>
</div>

<!-- (c) Social links -->
<div class="card shadow-sm mb-3">
    <div class="card-header bg-white"><h2 class="h6 mb-0">Social Links</h2></div>
    <div class="card-body">
        <p class="text-muted">Links left empty are hidden on the site. Your LinkedIn profile is set to the link below. You can change it in the field any time.</p>
        <form method="post" action="/admin/settings.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="section" value="social">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="social_linkedin" class="form-label">LinkedIn</label>
                    <input type="url" class="form-control" id="social_linkedin" name="social_linkedin" maxlength="255" value="<?= e($values['social_linkedin']) ?>" placeholder="https://www.linkedin.com/in/...">
                    <div class="form-text">Current profile: <?= e($values['social_linkedin'] !== '' ? $values['social_linkedin'] : 'not set') ?>. Change it here any time.</div>
                </div>
                <div class="col-md-6">
                    <label for="social_facebook" class="form-label">Facebook</label>
                    <input type="url" class="form-control" id="social_facebook" name="social_facebook" maxlength="255" value="<?= e($values['social_facebook']) ?>" placeholder="https://www.facebook.com/...">
                </div>
                <div class="col-md-6">
                    <label for="social_instagram" class="form-label">Instagram</label>
                    <input type="url" class="form-control" id="social_instagram" name="social_instagram" maxlength="255" value="<?= e($values['social_instagram']) ?>" placeholder="https://www.instagram.com/...">
                </div>
                <div class="col-md-6">
                    <label for="social_tiktok" class="form-label">TikTok</label>
                    <input type="url" class="form-control" id="social_tiktok" name="social_tiktok" maxlength="255" value="<?= e($values['social_tiktok']) ?>" placeholder="https://www.tiktok.com/@...">
                </div>
                <div class="col-md-6">
                    <label for="social_github" class="form-label">GitHub</label>
                    <input type="url" class="form-control" id="social_github" name="social_github" maxlength="255" value="<?= e($values['social_github']) ?>" placeholder="https://github.com/...">
                </div>
                <div class="col-md-6">
                    <label for="social_twitter" class="form-label">Twitter / X</label>
                    <input type="url" class="form-control" id="social_twitter" name="social_twitter" maxlength="255" value="<?= e($values['social_twitter']) ?>" placeholder="https://x.com/...">
                </div>
            </div>
            <button type="submit" class="btn btn-emerald mt-3">Save Social Links</button>
        </form>
    </div>
</div>

<!-- (d) Email SMTP -->
<div class="card shadow-sm mb-3">
    <div class="card-header bg-white"><h2 class="h6 mb-0">Email Settings</h2></div>
    <div class="card-body">
        <p class="text-muted">Used to send contact form notifications. On Railway the Resend API key is the working option, because Railway blocks SMTP on Free, Trial and Hobby plans. When a Resend API key is saved, email is sent through Resend and the SMTP fields below are ignored. Secrets are never shown; leave them blank to keep the saved values.</p>
        <form method="post" action="/admin/settings.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="section" value="smtp">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="resend_api_key" class="form-label">Resend API Key</label>
                    <input type="password" class="form-control" id="resend_api_key" name="resend_api_key" maxlength="255" value="" autocomplete="new-password" placeholder="<?= $resendKeySaved ? 'Saved. Leave blank to keep it.' : 'Paste the API key from resend.com' ?>">
                    <div class="form-text">Free account at resend.com, then API Keys, Create API Key.</div>
                </div>
                <div class="col-md-6">
                    <label for="resend_from_email" class="form-label">Resend From Email</label>
                    <input type="email" class="form-control" id="resend_from_email" name="resend_from_email" maxlength="150" value="<?= e($values['resend_from_email']) ?>">
                    <div class="form-text">Keep onboarding@resend.dev until your own domain is verified in Resend.</div>
                </div>
                <div class="col-md-6">
                    <label for="smtp_host" class="form-label">SMTP Host</label>
                    <input type="text" class="form-control" id="smtp_host" name="smtp_host" maxlength="255" value="<?= e($values['smtp_host']) ?>" placeholder="e.g. smtp.gmail.com">
                </div>
                <div class="col-md-3">
                    <label for="smtp_port" class="form-label">SMTP Port</label>
                    <input type="number" class="form-control" id="smtp_port" name="smtp_port" min="1" max="65535" value="<?= e($values['smtp_port']) ?>">
                </div>
                <div class="col-md-3">
                    <label for="smtp_encryption" class="form-label">Encryption</label>
                    <select class="form-select" id="smtp_encryption" name="smtp_encryption">
                        <option value="tls"<?= $values['smtp_encryption'] === 'tls' ? ' selected' : '' ?>>TLS</option>
                        <option value="ssl"<?= $values['smtp_encryption'] === 'ssl' ? ' selected' : '' ?>>SSL</option>
                        <option value="none"<?= $values['smtp_encryption'] === 'none' ? ' selected' : '' ?>>None</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="smtp_user" class="form-label">SMTP Username</label>
                    <input type="text" class="form-control" id="smtp_user" name="smtp_user" maxlength="150" value="<?= e($values['smtp_user']) ?>">
                </div>
                <div class="col-md-6">
                    <label for="smtp_pass" class="form-label">SMTP Password</label>
                    <input type="password" class="form-control" id="smtp_pass" name="smtp_pass" maxlength="255" value="" autocomplete="new-password" placeholder="<?= $smtpPassSaved ? 'Saved. Leave blank to keep it.' : 'Enter the SMTP password' ?>">
                </div>
                <div class="col-md-6">
                    <label for="smtp_from_email" class="form-label">From Email</label>
                    <input type="email" class="form-control" id="smtp_from_email" name="smtp_from_email" maxlength="150" value="<?= e($values['smtp_from_email']) ?>">
                    <div class="form-text">Leave empty to use the contact email.</div>
                </div>
                <div class="col-md-6">
                    <label for="smtp_from_name" class="form-label">From Name</label>
                    <input type="text" class="form-control" id="smtp_from_name" name="smtp_from_name" maxlength="100" value="<?= e($values['smtp_from_name']) ?>">
                </div>
            </div>
            <div class="mt-3 d-flex flex-wrap gap-2">
                <button type="submit" name="action" value="save_smtp" class="btn btn-emerald">Save Email Settings</button>
                <button type="submit" name="action" value="test_email" class="btn btn-outline-secondary">Send Test Email</button>
                <span class="form-text align-self-center">The test email goes to the contact email, using the values above, without saving them.</span>
            </div>
        </form>
    </div>
</div>

<!-- (e) Logo -->
<div class="card shadow-sm mb-3">
    <div class="card-header bg-white"><h2 class="h6 mb-0">Logo</h2></div>
    <div class="card-body">
        <?php if ($values['logo_path'] !== ''): ?>
            <p>Current logo:<br><img src="/<?= e($values['logo_path']) ?>" alt="Current logo" style="max-height: 90px;" class="border rounded"></p>
        <?php else: ?>
            <p class="text-muted">No custom logo uploaded yet. The site uses the default logo (assets/img/logo.webp).</p>
        <?php endif; ?>
        <form method="post" action="/admin/settings.php" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="section" value="logo">
            <div class="row g-3 align-items-end">
                <div class="col-md-8">
                    <label for="logo" class="form-label">Upload a New Logo</label>
                    <input type="file" class="form-control" id="logo" name="logo" accept="image/jpeg,image/png,image/webp" data-preview="#logoPreview" required>
                    <div class="form-text">JPG, PNG or WebP. The path is saved as the logo_path setting.</div>
                    <img id="logoPreview" class="img-preview mt-2" style="display:none; max-height: 90px;" alt="Logo preview">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-emerald">Save Logo</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
