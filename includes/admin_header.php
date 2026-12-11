<?php
/**
 * Faiq Imran Portfolio — Admin layout header.
 *
 * Expects $page_title (optional) to be set before including.
 * Each admin page calls require_admin() itself before including
 * this header; the header does not enforce login.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$admin     = current_admin();
$siteTitle = settings_get('site_title', 'Faiq Imran');
$logoPath  = trim((string) settings_get('logo_path', ''));
$logoUrl   = $logoPath !== '' ? '/' . ltrim($logoPath, '/') : '/assets/img/logo.webp';
$pageTitle = ($page_title ?? '') !== '' ? $page_title . ' | Admin | ' . $siteTitle : 'Admin | ' . $siteTitle;
$current   = basename($_SERVER['SCRIPT_NAME'] ?? '');

$navItems = [
    'dashboard.php'      => 'Dashboard',
    'banners.php'        => 'Hero Banners',
    'content.php'        => 'Welcome & About',
    'skills.php'         => 'Skills',
    'projects.php'       => 'Projects',
    'services.php'       => 'Services',
    'tools.php'          => 'Tools',
    'messages.php'       => 'Messages',
    'media.php'          => 'Media Library',
    'settings.php'       => 'Settings',
    'admins.php'         => 'Admins',
    'activity_log.php'   => 'Activity Log',
    'change_password.php' => 'Change Password',
];

// Live count badges for the sidebar tabs (messages badge turns
// red when there are unread messages).
$navBadges = [];
try {
    $badgePdo = db();
    $navBadges['banners.php']  = (int) $badgePdo->query('SELECT COUNT(*) FROM hero_banners')->fetchColumn();
    $navBadges['skills.php']   = (int) $badgePdo->query('SELECT COUNT(*) FROM skills')->fetchColumn();
    $navBadges['projects.php'] = (int) $badgePdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
    $navBadges['services.php'] = (int) $badgePdo->query('SELECT COUNT(*) FROM services')->fetchColumn();
    $navBadges['tools.php']    = (int) $badgePdo->query('SELECT COUNT(*) FROM tools')->fetchColumn();
    $navBadges['messages.php'] = (int) $badgePdo->query('SELECT COUNT(*) FROM messages')->fetchColumn();
    $navBadges['unread']       = (int) $badgePdo->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
    $navBadges['media.php']    = (int) $badgePdo->query('SELECT COUNT(*) FROM media')->fetchColumn();
} catch (Throwable $e) {
    $navBadges = [];
}

/**
 * Render a sidebar count badge (empty when the count is zero).
 *
 * @param array  $badges Badge counts.
 * @param string $key    Badge key.
 * @param bool   $alert  True for a red alert badge (unread items).
 * @return string
 */
function admin_nav_badge(array $badges, string $key, bool $alert = false): string
{
    if (!isset($badges[$key]) || (int) $badges[$key] <= 0) {
        return '';
    }

    $class = $alert ? 'admin-nav-badge badge-alert' : 'admin-nav-badge';

    return '<span class="' . $class . '">' . (int) $badges[$key] . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="admin-body">
<header class="admin-topbar">
    <div class="container-fluid d-flex align-items-center justify-content-between py-2 px-3">
        <button class="btn btn-sm btn-outline-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Open menu">&#9776;<span class="d-none d-sm-inline"> Menu</span></button>
        <a class="d-flex align-items-center text-decoration-none" href="/admin/dashboard.php">
            <span class="logo-circle logo-circle-sm"><img src="<?= e($logoUrl) ?>" alt="Faiq Imran logo" width="34" height="34"></span>
            <span class="brand-text ms-2"><?= e($siteTitle) ?> <span class="brand-emerald">Admin</span></span>
        </a>
        <div class="d-flex align-items-center gap-3">
            <?php if ($admin !== null): ?>
                <span class="admin-user"><?= e($admin['name']) ?> <small>(<?= e($admin['role'] === 'super_admin' ? 'Super Admin' : 'Staff') ?>)</small></span>
            <?php endif; ?>
            <a href="/admin/logout.php" class="btn btn-sm btn-emerald">Logout</a>
        </div>
    </div>
</header>

<div class="offcanvas offcanvas-start admin-sidebar" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="adminSidebarLabel">Admin Menu</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-0">
        <nav class="nav flex-column admin-nav">
            <?php foreach ($navItems as $file => $label): ?>
                <a class="nav-link<?= $current === $file ? ' active' : '' ?>" href="/admin/<?= e($file) ?>"><span><?= e($label) ?></span><?= $file === 'messages.php' ? admin_nav_badge($navBadges, 'unread', true) : admin_nav_badge($navBadges, $file) ?></a>
            <?php endforeach; ?>
            <a class="nav-link" href="/admin/logout.php"><span>Logout</span></a>
        </nav>
    </div>
</div>

<div class="admin-layout">
    <aside class="admin-sidebar d-none d-lg-block">
        <nav class="nav flex-column admin-nav">
            <a class="nav-link<?= $current === 'dashboard.php' ? ' active' : '' ?>" href="/admin/dashboard.php"><span>Dashboard</span></a>
            <a class="nav-link<?= in_array($current, ['banners.php', 'banner_edit.php'], true) ? ' active' : '' ?>" href="/admin/banners.php"><span>Hero Banners</span><?= admin_nav_badge($navBadges, 'banners.php') ?></a>
            <a class="nav-link<?= $current === 'content.php' ? ' active' : '' ?>" href="/admin/content.php"><span>Welcome &amp; About</span></a>
            <a class="nav-link<?= in_array($current, ['skills.php', 'skill_edit.php'], true) ? ' active' : '' ?>" href="/admin/skills.php"><span>Skills</span><?= admin_nav_badge($navBadges, 'skills.php') ?></a>
            <a class="nav-link<?= in_array($current, ['projects.php', 'project_edit.php'], true) ? ' active' : '' ?>" href="/admin/projects.php"><span>Projects</span><?= admin_nav_badge($navBadges, 'projects.php') ?></a>
            <a class="nav-link<?= in_array($current, ['services.php', 'service_edit.php'], true) ? ' active' : '' ?>" href="/admin/services.php"><span>Services</span><?= admin_nav_badge($navBadges, 'services.php') ?></a>
            <a class="nav-link<?= in_array($current, ['tools.php', 'tool_edit.php'], true) ? ' active' : '' ?>" href="/admin/tools.php"><span>Tools</span><?= admin_nav_badge($navBadges, 'tools.php') ?></a>
            <a class="nav-link<?= in_array($current, ['messages.php', 'message_view.php'], true) ? ' active' : '' ?>" href="/admin/messages.php"><span>Messages</span><?= admin_nav_badge($navBadges, 'unread', true) ?></a>
            <a class="nav-link<?= $current === 'media.php' ? ' active' : '' ?>" href="/admin/media.php"><span>Media Library</span><?= admin_nav_badge($navBadges, 'media.php') ?></a>
            <a class="nav-link<?= $current === 'settings.php' ? ' active' : '' ?>" href="/admin/settings.php"><span>Settings</span></a>
            <a class="nav-link<?= $current === 'admins.php' ? ' active' : '' ?>" href="/admin/admins.php"><span>Admins</span></a>
            <a class="nav-link<?= $current === 'activity_log.php' ? ' active' : '' ?>" href="/admin/activity_log.php"><span>Activity Log</span></a>
            <a class="nav-link<?= $current === 'change_password.php' ? ' active' : '' ?>" href="/admin/change_password.php"><span>Change Password</span></a>
            <a class="nav-link" href="/admin/logout.php"><span>Logout</span></a>
        </nav>
    </aside>
    <main class="admin-content">
        <div class="container-fluid py-4">
            <?php if (($page_title ?? '') !== ''): ?>
                <h1 class="admin-page-title"><?= e($page_title) ?></h1>
            <?php endif; ?>
