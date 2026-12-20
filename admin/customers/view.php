<?php
/**
 * Admin — Customer Profile & Order History (/admin/customers/view.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';

$admin = require_admin_login();
$pdo = get_db();

$custId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

// Handle activate/deactivate toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
    require_valid_csrf('admin/customers/view.php?id=' . $custId);
    $pdo->prepare('UPDATE customers SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id')
        ->execute([':id' => $custId]);
    set_flash('success', 'Customer account status updated.');
    redirect('admin/customers/view.php?id=' . $custId);
}

$stmt = $pdo->prepare(
    'SELECT id, full_name, email, phone, address, city, is_active, created_at
     FROM customers WHERE id = :id LIMIT 1'
);
$stmt->execute([':id' => $custId]);
$customer = $stmt->fetch();

if (!$customer) {
    set_flash('error', 'Customer not found.');
    redirect('admin/customers/index.php');
}

$ordStmt = $pdo->prepare(
    'SELECT o.*, p.payment_status
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.customer_id = :cid
     ORDER BY o.created_at DESC'
);
$ordStmt->execute([':cid' => $custId]);
$orders = $ordStmt->fetchAll();

$totalSpent = 0.0;
foreach ($orders as $o) {
    if ($o['status'] !== 'cancelled') {
        $totalSpent += (float) $o['total_amount'];
    }
}

$adminTitle = 'Customer Profile';
$adminNav = 'customers';
require dirname(__DIR__) . '/includes/admin-header.php';
?>

<div style="margin-bottom:18px;">
    <a href="<?= e(app_url('admin/customers/index.php')) ?>" class="btn btn-outline btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to Customers
    </a>
</div>

<div class="admin-grid-2" style="grid-template-columns:1fr 1.6fr;">
    <div class="panel-card">
        <div class="panel-header">
            <h2><?= e($customer['full_name']) ?></h2>
            <span class="badge <?= (int) $customer['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>">
                <?= (int) $customer['is_active'] === 1 ? 'Active' : 'Suspended' ?>
            </span>
        </div>

        <p style="margin:0 0 10px;"><strong>Email:</strong> <?= e($customer['email']) ?></p>
        <p style="margin:0 0 10px;"><strong>Phone:</strong> <?= e($customer['phone']) ?></p>
        <p style="margin:0 0 10px;"><strong>City:</strong> <?= e($customer['city'] ?: 'Not provided') ?></p>
        <p style="margin:0 0 10px;"><strong>Address:</strong><br><span style="color:var(--text-muted);"><?= nl2br(e($customer['address'] ?: 'Not provided')) ?></span></p>
        <p style="margin:0 0 16px;"><strong>Member Since:</strong> <?= e(date('d M Y', strtotime($customer['created_at']))) ?></p>

        <div class="card card-cream" style="padding:14px; margin-bottom:18px;">
            <div class="summary-row" style="padding:4px 0;">
                <span>Total Orders</span>
                <strong><?= count($orders) ?></strong>
            </div>
            <div class="summary-row" style="padding:4px 0;">
                <span>Lifetime Spend</span>
                <strong style="color:var(--primary);"><?= e(format_lkr($totalSpent)) ?></strong>
            </div>
        </div>

        <form method="POST" action="<?= e(app_url('admin/customers/view.php?id=' . $custId)) ?>"
              data-confirm="Change account status for <?= e($customer['full_name']) ?>?"
              data-confirm-title="Update Customer Status">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_status">
            <button type="submit" class="btn <?= (int) $customer['is_active'] === 1 ? 'btn-danger' : 'btn-primary' ?> btn-sm btn-block no-loading">
                <?= (int) $customer['is_active'] === 1 ? 'Suspend Account' : 'Reactivate Account' ?>
            </button>
        </form>
    </div>

    <div class="panel-card">
        <div class="panel-header">
            <h2>Order History (<?= count($orders) ?>)</h2>
        </div>

        <?php if (empty($orders)): ?>
            <p style="color:var(--text-muted); text-align:center; padding:26px 0;">This customer has not placed any orders yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $ord): ?>
                            <?php $meta = order_status_meta($ord['status']); ?>
                            <tr>
                                <td><strong><?= e($ord['order_number']) ?></strong></td>
                                <td style="font-size:0.84rem;"><?= e(date('d M Y, h:i A', strtotime($ord['created_at']))) ?></td>
                                <td><strong><?= e(format_lkr($ord['total_amount'])) ?></strong></td>
                                <td><span class="badge <?= e($meta['badge']) ?>"><?= e($meta['label']) ?></span></td>
                                <td>
                                    <a href="<?= e(app_url('admin/orders/view.php?id=' . (int) $ord['id'])) ?>" class="btn btn-outline btn-sm">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>

