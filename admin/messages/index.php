<?php
/**
 * Admin — Contact Messages Inbox (/admin/messages/index.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';

$admin = require_admin_login();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_read') {
    require_valid_csrf('admin/messages/index.php');
    $msgId = (int) ($_POST['id'] ?? 0);
    if ($msgId > 0) {
        $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = :id')->execute([':id' => $msgId]);
        set_flash('success', 'Message marked as read.');
    }
    redirect('admin/messages/index.php');
}

$messages = $pdo->query(
    'SELECT * FROM contact_messages ORDER BY is_read ASC, created_at DESC'
)->fetchAll();

$adminTitle = 'Contact Messages';
$adminNav = 'messages';
require dirname(__DIR__) . '/includes/admin-header.php';
?>

<div class="panel-card">
    <div class="panel-header">
        <h2>Customer Inquiries (<?= count($messages) ?>)</h2>
    </div>

    <?php if (empty($messages)): ?>
        <div class="empty-state" style="padding:36px;">
            <i class="fa-solid fa-envelope-open" style="font-size:2.4rem;"></i>
            <h3>No Messages Yet</h3>
            <p style="color:var(--text-muted);">Messages sent from the Contact Us page will appear here.</p>
        </div>
    <?php else: ?>
        <?php foreach ($messages as $msg): ?>
            <div class="card" style="margin-bottom:16px; border-left:4px solid <?= (int) $msg['is_read'] === 0 ? 'var(--accent)' : 'var(--border)' ?>;">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px; margin-bottom:10px;">
                    <div>
                        <strong style="font-size:1.05rem;"><?= e($msg['subject']) ?></strong>
                        <?php if ((int) $msg['is_read'] === 0): ?>
                            <span class="badge badge-accent" style="margin-left:6px;">New</span>
                        <?php endif; ?>
                        <div style="font-size:0.84rem; color:var(--text-muted); margin-top:3px;">
                            From <strong><?= e($msg['name']) ?></strong> (<?= e($msg['email']) ?><?= $msg['phone'] ? ' &bull; ' . e($msg['phone']) : '' ?>)
                            &bull; <?= e(date('d M Y, h:i A', strtotime($msg['created_at']))) ?>
                        </div>
                    </div>

                    <?php if ((int) $msg['is_read'] === 0): ?>
                        <form method="POST" action="<?= e(app_url('admin/messages/index.php')) ?>" style="margin:0;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="mark_read">
                            <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
                            <button type="submit" class="btn btn-outline btn-sm no-loading">
                                <i class="fa-solid fa-check"></i> Mark as Read
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <p style="margin:0; color:var(--text);"><?= nl2br(e($msg['message'])) ?></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>

