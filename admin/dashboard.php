<?php
/**
 * Faiq Imran Portfolio — Admin dashboard.
 *
 * Overview counts, recent unread messages and quick links to
 * every manager.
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

$counts = [];
foreach (['hero_banners' => 'banners', 'skills' => 'skills', 'projects' => 'projects', 'services' => 'services', 'tools' => 'tools', 'messages' => 'messages', 'media' => 'media'] as $table => $key) {
    $counts[$key] = (int) $pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
}
$counts['unread'] = (int) $pdo->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
$counts['active_banners'] = (int) $pdo->query('SELECT COUNT(*) FROM hero_banners WHERE is_active = 1')->fetchColumn();

$recentMessages = $pdo->query(
    'SELECT id, name, email, subject, created_at, is_read FROM messages
     WHERE is_read = 0 ORDER BY created_at DESC LIMIT 10'
)->fetchAll();

$recentActivity = $pdo->query(
    'SELECT l.*, a.name AS admin_name FROM activity_logs l
     LEFT JOIN admins a ON a.id = l.admin_id
     ORDER BY l.created_at DESC LIMIT 8'
)->fetchAll();

$stats = [
    ['label' => 'Hero Banners', 'num' => $counts['banners'], 'link' => '/admin/banners.php', 'note' => $counts['active_banners'] . ' active'],
    ['label' => 'Skills', 'num' => $counts['skills'], 'link' => '/admin/skills.php', 'note' => ''],
    ['label' => 'Projects', 'num' => $counts['projects'], 'link' => '/admin/projects.php', 'note' => ''],
    ['label' => 'Services', 'num' => $counts['services'], 'link' => '/admin/services.php', 'note' => ''],
    ['label' => 'Free Tools', 'num' => $counts['tools'], 'link' => '/admin/tools.php', 'note' => ''],
    ['label' => 'Unread Messages', 'num' => $counts['unread'], 'link' => '/admin/messages.php', 'note' => $counts['messages'] . ' total'],
];

$page_title = 'Dashboard';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if (($admin['must_change_password'] ?? 0)): ?>
    <div class="alert alert-warning" role="alert">
        Please change your password first.
        <a href="/admin/change_password.php" class="alert-link">Change password</a>
    </div>
<?php endif; ?>

<p class="text-muted">Welcome back, <?= e($admin['name'] ?? '') ?>. Here is a quick look at your website.</p>

<div class="row g-3 mb-4">
    <?php foreach ($stats as $stat): ?>
        <div class="col-6 col-lg-4">
            <a href="<?= e($stat['link']) ?>" class="text-decoration-none">
                <div class="admin-stat">
                    <div class="stat-num"><?= e($stat['num']) ?></div>
                    <div class="stat-label"><?= e($stat['label']) ?><?= $stat['note'] !== '' ? ' · ' . e($stat['note']) : '' ?></div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">Recent Unread Messages</h2>
                <a href="/admin/messages.php" class="btn btn-sm btn-emerald">View All</a>
            </div>
            <div class="card-body">
                <?php if ($recentMessages === []): ?>
                    <p class="text-muted mb-0">No unread messages. Good job.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Name</th><th>Subject</th><th>Date</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($recentMessages as $m): ?>
                                    <tr>
                                        <td><?= e($m['name']) ?><br><small class="text-muted"><?= e($m['email']) ?></small></td>
                                        <td><?= e($m['subject']) ?></td>
                                        <td><?= e(fmt_datetime($m['created_at'])) ?></td>
                                        <td><a href="/admin/message_view.php?id=<?= (int) $m['id'] ?>" class="btn btn-sm btn-emerald">View</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">Quick Links</h2>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="/admin/banner_edit.php" class="btn btn-outline-secondary text-start">Add a hero banner</a>
                    <a href="/admin/project_edit.php" class="btn btn-outline-secondary text-start">Add a project</a>
                    <a href="/admin/skill_edit.php" class="btn btn-outline-secondary text-start">Add a skill</a>
                    <a href="/admin/service_edit.php" class="btn btn-outline-secondary text-start">Add a service</a>
                    <a href="/admin/tool_edit.php" class="btn btn-outline-secondary text-start">Add a free tool</a>
                    <a href="/admin/content.php" class="btn btn-outline-secondary text-start">Edit Welcome &amp; About text</a>
                    <a href="/admin/media.php" class="btn btn-outline-secondary text-start">Upload a file to the Media Library</a>
                    <a href="/admin/settings.php" class="btn btn-outline-secondary text-start">Site settings</a>
                    <a href="/" target="_blank" rel="noopener" class="btn btn-outline-secondary text-start">View the live website</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h2 class="h5 mb-0">Recent Activity</h2>
        <a href="/admin/activity_log.php" class="btn btn-sm btn-emerald">Full Log</a>
    </div>
    <div class="card-body">
        <?php if ($recentActivity === []): ?>
            <p class="text-muted mb-0">No activity recorded yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>When</th><th>Admin</th><th>Action</th><th>Entity</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentActivity as $row): ?>
                            <tr>
                                <td><?= e(fmt_datetime($row['created_at'])) ?></td>
                                <td><?= e($row['admin_name'] ?? 'System') ?></td>
                                <td><?= e($row['action']) ?></td>
                                <td><?= e($row['entity'] ?? '—') ?><?= $row['entity_id'] ? ' #' . (int) $row['entity_id'] : '' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
