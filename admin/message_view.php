<?php
/**
 * Faiq Imran Portfolio — Admin: view one contact message.
 *
 * Opening the message marks it as read.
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

$stmt = $pdo->prepare('SELECT * FROM messages WHERE id = ?');
$stmt->execute([$id]);
$msg = $stmt->fetch();

if ($msg === false) {
    redirect('/admin/messages.php');
}

$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'mark_read' || $action === 'mark_unread') {
        $stmt = $pdo->prepare('UPDATE messages SET is_read = ? WHERE id = ?');
        $stmt->execute([$action === 'mark_read' ? 1 : 0, $id]);
        $msg['is_read'] = $action === 'mark_read' ? 1 : 0;
        log_activity((int) $admin['id'], 'message.' . $action, 'message', $id);
        $flash = $action === 'mark_read' ? 'Marked as read.' : 'Marked as unread.';
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM messages WHERE id = ?');
        $stmt->execute([$id]);
        log_activity((int) $admin['id'], 'message.deleted', 'message', $id);
        redirect('/admin/messages.php?saved=1');
    }
} elseif (empty($msg['is_read'])) {
    // Opening the message marks it as read.
    $stmt = $pdo->prepare('UPDATE messages SET is_read = 1 WHERE id = ?');
    $stmt->execute([$id]);
    $msg['is_read'] = 1;
}

$page_title = 'View Message';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($flash !== ''): ?><div class="alert alert-success" role="alert"><?= e($flash) ?></div><?php endif; ?>

<div class="card shadow-sm" style="max-width: 760px;">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h2 class="h5 mb-0"><?= e($msg['subject']) ?></h2>
        <?= empty($msg['is_read']) ? '<span class="badge bg-warning text-dark">Unread</span>' : '<span class="badge bg-secondary">Read</span>' ?>
    </div>
    <div class="card-body">
        <dl class="row">
            <dt class="col-sm-3">Name</dt>
            <dd class="col-sm-9"><?= e($msg['name']) ?></dd>
            <dt class="col-sm-3">Email</dt>
            <dd class="col-sm-9"><a href="mailto:<?= e($msg['email']) ?>"><?= e($msg['email']) ?></a></dd>
            <dt class="col-sm-3">Phone</dt>
            <dd class="col-sm-9"><?= e($msg['phone'] !== '' && $msg['phone'] !== null ? $msg['phone'] : '—') ?></dd>
            <dt class="col-sm-3">Date</dt>
            <dd class="col-sm-9"><?= e(fmt_datetime($msg['created_at'])) ?></dd>
            <dt class="col-sm-3">IP Address</dt>
            <dd class="col-sm-9"><?= e($msg['ip'] !== '' && $msg['ip'] !== null ? $msg['ip'] : '—') ?></dd>
            <dt class="col-sm-3">Notification Email</dt>
            <dd class="col-sm-9">
                <?= !empty($msg['email_sent']) ? '<span class="badge bg-success">Sent</span>' : '<span class="badge bg-secondary">Not sent</span>' ?>
                <?php if (!empty($msg['email_error'])): ?><br><small class="text-danger"><?= e($msg['email_error']) ?></small><?php endif; ?>
            </dd>
        </dl>
        <h3 class="h6">Message</h3>
        <div class="border rounded p-3 bg-light"><?= nl2br(e($msg['message'])) ?></div>

        <div class="mt-4 d-flex flex-wrap gap-2">
            <a class="btn btn-emerald"
               href="mailto:<?= e($msg['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $msg['subject'])) ?>">Reply by Email</a>
            <form method="post" action="/admin/message_view.php?id=<?= $id ?>" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= empty($msg['is_read']) ? 'mark_read' : 'mark_unread' ?>">
                <button type="submit" class="btn btn-outline-secondary"><?= empty($msg['is_read']) ? 'Mark as Read' : 'Mark as Unread' ?></button>
            </form>
            <form method="post" action="/admin/message_view.php?id=<?= $id ?>" class="d-inline"
                  onsubmit="return confirm('Delete this message permanently?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn btn-outline-danger">Delete</button>
            </form>
            <a href="/admin/messages.php" class="btn btn-outline-secondary">Back to Messages</a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
