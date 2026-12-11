<?php
/**
 * Faiq Imran Portfolio — Admin: contact messages inbox.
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

$flash      = '';
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (($_POST['action'] ?? '') === 'delete') {
        $id = (int) ($_POST['message_id'] ?? 0);

        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM messages WHERE id = ?');
            $stmt->execute([$id]);
            log_activity((int) $admin['id'], 'message.deleted', 'message', $id);
            $flash = 'Message deleted.';
        }
    }
}

if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $flash = 'Message updated.';
}

$filter = $_GET['filter'] ?? '';

if (!in_array($filter, ['unread', 'read'], true)) {
    $filter = '';
}

if ($filter === 'unread') {
    $messages = $pdo->query(
        'SELECT * FROM messages WHERE is_read = 0 ORDER BY created_at DESC'
    )->fetchAll();
} elseif ($filter === 'read') {
    $messages = $pdo->query(
        'SELECT * FROM messages WHERE is_read = 1 ORDER BY created_at DESC'
    )->fetchAll();
} else {
    $messages = $pdo->query(
        'SELECT * FROM messages ORDER BY created_at DESC'
    )->fetchAll();
}

$unreadCount = (int) $pdo->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();

$page_title = 'Messages';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($flash !== ''): ?><div class="alert alert-success" role="alert"><?= e($flash) ?></div><?php endif; ?>
<?php if ($flashError !== ''): ?><div class="alert alert-danger" role="alert"><?= e($flashError) ?></div><?php endif; ?>

<div class="mb-3 d-flex gap-2">
    <a href="/admin/messages.php" class="btn btn-sm <?= $filter === '' ? 'btn-emerald' : 'btn-outline-secondary' ?>">All</a>
    <a href="/admin/messages.php?filter=unread" class="btn btn-sm <?= $filter === 'unread' ? 'btn-emerald' : 'btn-outline-secondary' ?>">Unread (<?= e($unreadCount) ?>)</a>
    <a href="/admin/messages.php?filter=read" class="btn btn-sm <?= $filter === 'read' ? 'btn-emerald' : 'btn-outline-secondary' ?>">Read</a>
</div>

<p class="text-muted"><?= e(count($messages)) ?> message(s).</p>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr><th>Name</th><th>Subject</th><th>Date</th><th>Status</th><th>Email Sent</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($messages === []): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No messages yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($messages as $m): ?>
                        <tr<?= empty($m['is_read']) ? ' class="table-warning"' : '' ?>>
                            <td>
                                <strong><?= e($m['name']) ?></strong><br>
                                <small class="text-muted"><?= e($m['email']) ?></small>
                            </td>
                            <td><?= e($m['subject']) ?></td>
                            <td><?= e(fmt_datetime($m['created_at'])) ?></td>
                            <td><?= empty($m['is_read']) ? '<span class="badge bg-warning text-dark">Unread</span>' : '<span class="badge bg-secondary">Read</span>' ?></td>
                            <td><?= !empty($m['email_sent']) ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                            <td class="text-nowrap">
                                <a href="/admin/message_view.php?id=<?= (int) $m['id'] ?>" class="btn btn-sm btn-emerald">View</a>
                                <form method="post" action="/admin/messages.php" class="d-inline"
                                      onsubmit="return confirm('Delete this message permanently?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="message_id" value="<?= (int) $m['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
