<?php
/**
 * Faiq Imran Portfolio — Shared helper functions.
 *
 * Every function in this file is part of the foundation contract:
 * public pages and admin pages call them by these exact names.
 * Do not rename them.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Escape a value for safe HTML output.
 *
 * @param mixed $s Value to escape.
 * @return string
 */
function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a URL and stop execution.
 *
 * @param string $url Absolute path or full URL.
 * @return void
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Read a setting from the settings table.
 *
 * @param string $key Setting key.
 * @param mixed  $default Value returned when the key does not exist.
 * @return mixed
 */
function settings_get(string $key, $default = null)
{
    static $cache = [];

    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $stmt = db()->prepare('SELECT value FROM settings WHERE `key` = ?');
    $stmt->execute([$key]);
    $row = $stmt->fetch();

    $value = $row ? $row['value'] : $default;
    $cache[$key] = $value;

    return $value;
}

/**
 * Write a setting to the settings table.
 *
 * @param string $key Setting key.
 * @param mixed  $value Value to store.
 * @return void
 */
function settings_set(string $key, $value): void
{
    $stmt = db()->prepare(
        'INSERT INTO settings (`key`, value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE value = VALUES(value)'
    );
    $stmt->execute([$key, (string) $value]);
}

/**
 * Today's date (Asia/Karachi) in Y-m-d format.
 *
 * @return string
 */
function today(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone(TIMEZONE)))->format('Y-m-d');
}

/**
 * Format a date as d-M-Y (e.g. 02-Dec-2026), or a dash if empty.
 *
 * @param string|null $d Date string.
 * @return string
 */
function fmt_date($d): string
{
    if (empty($d)) {
        return '-';
    }

    $ts = strtotime((string) $d);

    return $ts === false ? '-' : date('d-M-Y', $ts);
}

/**
 * Format a datetime as d-M-Y h:i A, or a dash if empty.
 *
 * @param string|null $d Datetime string.
 * @return string
 */
function fmt_datetime($d): string
{
    if (empty($d)) {
        return '-';
    }

    $ts = strtotime((string) $d);

    return $ts === false ? '-' : date('d-M-Y h:i A', $ts);
}

/**
 * Normalise a Pakistani number for a wa.me link
 * (03XXXXXXXXX -> 92XXXXXXXXXXX).
 *
 * @param string $phone Phone number as typed.
 * @return string Digits only, with the 92 country code.
 */
function wa_number(string $phone): string
{
    $digits = preg_replace('/[^0-9]/', '', $phone);

    if ($digits === '' || $digits === null) {
        return '';
    }

    if (str_starts_with($digits, '0')) {
        $digits = '92' . substr($digits, 1);
    }

    return $digits;
}

/**
 * Make a URL slug from a title ("My Project" -> "my-project").
 *
 * @param string $text Title text.
 * @return string
 */
function make_slug(string $text): string
{
    $text = mb_strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');

    return $text === '' ? 'item' : $text;
}

/**
 * Record an admin action in the activity log.
 *
 * @param int|null $admin_id Admin performing the action (null = system).
 * @param string   $action   Short action name, e.g. "project.saved".
 * @param string|null $entity Entity type, e.g. "project".
 * @param int|null $entity_id Entity id.
 * @param mixed    $details  Extra detail, stored as JSON.
 * @return void
 */
function log_activity($admin_id, string $action, $entity = null, $entity_id = null, $details = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO activity_logs (admin_id, action, entity, entity_id, details)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $admin_id,
        $action,
        $entity,
        $entity_id,
        $details === null ? null : json_encode($details),
    ]);
}

// -----------------------------------------------------------------
// Public content loaders (active rows, display order).
// -----------------------------------------------------------------

/**
 * Active hero banners, in slide order.
 *
 * @return array<int, array>
 */
function get_banners(): array
{
    $stmt = db()->prepare(
        'SELECT * FROM hero_banners WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Active skills, in display order.
 *
 * @return array<int, array>
 */
function get_skills(): array
{
    $stmt = db()->prepare(
        'SELECT * FROM skills WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Group active skills into Frontend, Backend, Database (then Other).
 *
 * The skills table has no category guarantee, so any skill without a
 * known category falls into "Other" and still shows.
 *
 * @param array<int, array> $skills Rows from get_skills().
 * @return array<int, array{label: string, skills: array<int, array>}>
 */
function group_skills(array $skills): array
{
    $order = ['Frontend', 'Backend', 'Database', 'Other'];
    $groups = [];

    foreach ($order as $label) {
        $groups[$label] = ['label' => $label, 'skills' => []];
    }

    foreach ($skills as $skill) {
        $category = trim((string) ($skill['category'] ?? ''));
        $label = in_array($category, $order, true) ? $category : 'Other';
        $groups[$label]['skills'][] = $skill;
    }

    return array_values(array_filter($groups, static function (array $group): bool {
        return $group['skills'] !== [];
    }));
}

/**
 * Badge shown on a skill card: short symbol plus brand colours.
 *
 * Display only; unknown skills fall back to their first letter in
 * the theme emerald.
 *
 * @param string $name Skill name.
 * @return array{0: string, 1: string, 2: string} [symbol, background, text colour]
 */
function skill_badge(string $name): array
{
    $map = [
        'html'       => ['HT', '#E34F26', '#FFFFFF'],
        'css'        => ['CS', '#1572B6', '#FFFFFF'],
        'javascript' => ['JS', '#F7DF1E', '#0F172A'],
        'node.js'    => ['Nd', '#339933', '#FFFFFF'],
        'express'    => ['Ex', '#6B7280', '#FFFFFF'],
        'php'        => ['PHP', '#777BB4', '#FFFFFF'],
        'mysql'      => ['My', '#00758F', '#FFFFFF'],
        'mongodb'    => ['Mo', '#47A248', '#FFFFFF'],
    ];

    $key = strtolower(trim($name));

    if (isset($map[$key])) {
        return $map[$key];
    }

    $letter = mb_strtoupper(mb_substr(trim($name), 0, 1));

    return [$letter !== '' ? $letter : '?', 'rgba(16, 185, 129, .14)', '#6EE7B7'];
}

/**
 * One honest line about what a skill is used for.
 *
 * @param string $name Skill name.
 * @return string Empty when no line is known for the skill.
 */
function skill_tagline(string $name): string
{
    $map = [
        'html'       => 'Page structure and semantic markup',
        'css'        => 'Layouts, responsive design and styling',
        'javascript' => 'Interactive behaviour in the browser',
        'node.js'    => 'Server-side JavaScript and APIs',
        'express'    => 'Web servers and REST routes',
        'php'        => 'Server-side websites and CMS builds',
        'mysql'      => 'Relational data and queries',
        'mongodb'    => 'Flexible document data and apps',
    ];

    return $map[strtolower(trim($name))] ?? '';
}

/**
 * Active projects, in display order.
 *
 * @return array<int, array>
 */
function get_projects(): array
{
    $stmt = db()->prepare(
        'SELECT * FROM projects WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * One active project by slug, or null.
 *
 * @param string $slug Project slug.
 * @return array|null
 */
function get_project_by_slug(string $slug): ?array
{
    $stmt = db()->prepare(
        'SELECT * FROM projects WHERE slug = ? AND is_active = 1'
    );
    $stmt->execute([$slug]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * Gallery images for one project, in order.
 *
 * @param int $projectId Project id.
 * @return array<int, array>
 */
function get_project_images(int $projectId): array
{
    $stmt = db()->prepare(
        'SELECT * FROM project_images WHERE project_id = ? ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute([$projectId]);

    return $stmt->fetchAll();
}

/**
 * Active services, in display order.
 *
 * @return array<int, array>
 */
function get_services(): array
{
    $stmt = db()->prepare(
        'SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Active tools, in display order.
 *
 * @return array<int, array>
 */
function get_tools(): array
{
    $stmt = db()->prepare(
        'SELECT * FROM tools WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * One active tool by slug, or null.
 *
 * @param string $slug Tool slug.
 * @return array|null
 */
function get_tool_by_slug(string $slug): ?array
{
    $stmt = db()->prepare(
        'SELECT * FROM tools WHERE slug = ? AND is_active = 1'
    );
    $stmt->execute([$slug]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * Social links from settings, as label => URL pairs.
 * Only links that are set in CMS Settings are returned, so the
 * footer Follow Us row never shows a dead or fake link.
 *
 * @return array<string, string>
 */
function social_links(): array
{
    $map = [
        'LinkedIn'  => 'social_linkedin',
        'Facebook'  => 'social_facebook',
        'Instagram' => 'social_instagram',
        'TikTok'    => 'social_tiktok',
        'GitHub'    => 'social_github',
        'Twitter / X' => 'social_twitter',
    ];

    $links = [];

    foreach ($map as $label => $key) {
        $url = trim((string) settings_get($key, ''));

        if ($url !== '') {
            $links[$label] = $url;
        }
    }

    return $links;
}

// -----------------------------------------------------------------
// Contact form security: honeypot, rate limit, simple captcha.
// -----------------------------------------------------------------

/**
 * Check the contact-form honeypot field. Bots fill it; people
 * never see it. Returns true when the form looks like a bot.
 *
 * @param array $post $_POST data.
 * @return bool
 */
function contact_honeypot_hit(array $post): bool
{
    return isset($post['website']) && trim((string) $post['website']) !== '';
}

/**
 * Rate limit for the contact form: max 5 messages per IP per hour.
 *
 * @param string $ip Visitor IP.
 * @return bool True when the IP has already sent 5 messages this hour.
 */
function contact_rate_limited(string $ip): bool
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM messages
         WHERE ip = ? AND created_at >= (NOW() - INTERVAL 1 HOUR)"
    );
    $stmt->execute([$ip]);

    return (int) $stmt->fetchColumn() >= 5;
}

/**
 * Create a simple maths captcha ("4 + 7 = ?") and store the
 * answer in the session. Returns the question text.
 *
 * @return string e.g. "4 + 7"
 */
function captcha_question(): string
{
    $a = random_int(2, 9);
    $b = random_int(2, 9);
    $_SESSION['captcha_answer'] = $a + $b;

    return $a . ' + ' . $b;
}

/**
 * Check a submitted captcha answer against the session value.
 * The stored answer is cleared after one check.
 *
 * @param string $answer Submitted answer.
 * @return bool
 */
function captcha_check(string $answer): bool
{
    $expected = $_SESSION['captcha_answer'] ?? null;
    unset($_SESSION['captcha_answer']);

    if ($expected === null || trim($answer) === '' || !preg_match('/^[0-9]+$/', trim($answer))) {
        return false;
    }

    return (int) trim($answer) === (int) $expected;
}

// -----------------------------------------------------------------
// Uploads (GD re-encode, random file names, no metadata kept).
// -----------------------------------------------------------------

/**
 * Load an uploaded image through GD, after verifying its real MIME type.
 *
 * @param array $file $_FILES entry.
 * @return array{image: GdImage, mime: string, width: int, height: int}
 * @throws Exception When the file is not a valid jpg/png/webp image.
 */
function upload_image_load(array $file): array
{
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new Exception('No file was uploaded.');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('File upload failed (error code ' . $file['error'] . ').');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (!isset($allowed[$mime])) {
        throw new Exception('Only JPG, PNG and WebP images are allowed.');
    }

    $image = imagecreatefromstring(file_get_contents($file['tmp_name']));

    if ($image === false) {
        throw new Exception('The uploaded file is not a valid image.');
    }

    return [
        'image'  => $image,
        'mime'   => $mime,
        'width'  => imagesx($image),
        'height' => imagesy($image),
    ];
}

/**
 * Save a GD image as a JPEG (re-encoding strips all metadata).
 *
 * @param GdImage $image Image resource.
 * @param string  $dir   Destination directory (absolute path).
 * @param string  $urlPrefix Relative URL prefix, e.g. "uploads/projects".
 * @return string Relative path of the saved file.
 */
function upload_image_save($image, string $dir, string $urlPrefix): string
{
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new Exception('Could not create upload directory.');
    }

    $filename = bin2hex(random_bytes(16)) . '.jpg';
    $path     = rtrim($dir, '/') . '/' . $filename;

    // Flatten any transparency onto white before saving as JPEG.
    $flat = imagecreatetruecolor(imagesx($image), imagesy($image));
    $white = imagecolorallocate($flat, 255, 255, 255);
    imagefill($flat, 0, 0, $white);
    imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
    imagejpeg($flat, $path, 88);
    imagedestroy($flat);

    return rtrim($urlPrefix, '/') . '/' . $filename;
}

/**
 * Upload an image: validates the real MIME type (jpg/png/webp),
 * re-encodes with GD to strip metadata, keeps the aspect ratio
 * and scales down to a maximum width.
 *
 * @param array  $file  $_FILES entry.
 * @param string $dir   Destination directory (absolute path).
 * @param int    $maxW  Maximum width (default 1200).
 * @return string Relative path of the saved file.
 * @throws Exception On any validation or processing failure.
 */
function upload_image(array $file, string $dir, int $maxW = 1200): string
{
    $loaded = upload_image_load($file);
    $src    = $loaded['image'];
    $sw     = $loaded['width'];
    $sh     = $loaded['height'];

    if ($sw > $maxW) {
        $dst = imagecreatetruecolor($maxW, (int) round($sh * $maxW / $sw));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $maxW, imagesy($dst), $sw, $sh);
        imagedestroy($src);
        $src = $dst;
    }

    $urlPrefix = str_replace(BASE_PATH . '/', '', $dir);

    try {
        return upload_image_save($src, $dir, $urlPrefix);
    } finally {
        imagedestroy($src);
    }
}

/**
 * Upload a generic file (PDF, document). Validates the extension
 * and the real MIME type, stores it under a random name.
 *
 * @param array  $file       $_FILES entry.
 * @param string $dir        Destination directory (absolute path).
 * @param array  $allowedExt Allowed extensions, e.g. ['pdf'].
 * @return string Relative path of the saved file.
 * @throws Exception On any validation failure.
 */
function upload_file(array $file, string $dir, array $allowedExt): string
{
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new Exception('No file was uploaded.');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('File upload failed (error code ' . $file['error'] . ').');
    }

    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExt, true)) {
        throw new Exception('Only ' . implode(', ', $allowedExt) . ' files are allowed.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $mimeOk = [
        'pdf' => ['application/pdf'],
    ];

    if (isset($mimeOk[$ext]) && !in_array($mime, $mimeOk[$ext], true)) {
        throw new Exception('The uploaded file is not a valid ' . strtoupper($ext) . ' file.');
    }

    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new Exception('Could not create upload directory.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $path     = rtrim($dir, '/') . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $path)) {
        throw new Exception('Could not save the uploaded file.');
    }

    $urlPrefix = str_replace(BASE_PATH . '/', '', $dir);

    return rtrim($urlPrefix, '/') . '/' . $filename;
}

/**
 * Delete a file by its relative path (uploads only, never outside
 * the uploads or assets folders).
 *
 * @param string $relativePath Relative path, e.g. "uploads/x.jpg".
 * @return void
 */
function delete_upload_file(string $relativePath): void
{
    $relativePath = ltrim($relativePath, '/');

    if (!str_starts_with($relativePath, 'uploads/') && !str_starts_with($relativePath, 'assets/')) {
        return;
    }

    $full = BASE_PATH . '/' . $relativePath;

    if (is_file($full)) {
        @unlink($full);
    }
}
