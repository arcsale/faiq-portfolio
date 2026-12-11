<?php
/**
 * Faiq Imran Portfolio — Admin: activity log.
 *
 * Latest 200 entries, newest first, with a simple filter by
 * action text.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_admin();

$filter = trim($_GET['action'] ?? '');

if ($filter !== '') {
    $stmt = db()->prepare(
        'SELECT l.*, a.name AS admin_name FROM activity_logs l
         LEFT JOIN admins a ON a.id = l.admin_id
         WHERE l.action LIKE ? ORDER BY l.created_at DESC LIMIT 200'
    );
    $stmt->execute(['%' . $filter . '%']);
    $logs = $stmt->fetchAll();
} else {
    $logs = db()->query(
        'SELECT l.*, a.name AS admin_name FROM activity_logs l
         LEFT JOIN admins a ON a.id = l.admin_id
         ORDER BY l.created_at DESC LIMIT 200'
    )->fetchAll();
}

$page_title = 'Activity Log';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="/admin/activity_log.php" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="action" class="form-label">Filter by Action</label>
                <input type="search" class="form-control" id="action" name="action" placeholder="e.g. project.saved" value="<?= e($filter) ?>">
            </div>
            <div class="col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-emerald">Filter</button>
                <a href="/admin/activity_log.php" class="btn btn-outline-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

<p class="text-muted">Showing the latest <?= e(count($logs)) ?> entr<?= count($logs) === 1 ? 'y' : 'ies' ?>, newest first.</p>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr><th>When</th><th>Admin</th><th>Action</th><th>Entity</th><th>Details</th></tr>
            </thead>
            <tbody>
                <?php if ($logs === []): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No activity recorded yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $row): ?>
                        <tr>
                            <td><?= e(fmt_datetime($row['created_at'])) ?></td>
                            <td><?= e($row['admin_name'] ?? 'System') ?></td>
                            <td><code><?= e($row['action']) ?></code></td>
                            <td><?= e($row['entity'] ?? '—') ?><?= $row['entity_id'] ? ' #' . (int) $row['entity_id'] : '' ?></td>
                            <td><small class="text-muted"><?= e($row['details'] ?? '—') ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
