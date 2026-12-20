<?php
/**
 * Admin — Order Details, Status Updates & Payment Collection (/admin/orders/view.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';

$admin = require_admin_login();
$pdo = get_db();

$orderId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$allStatuses = all_order_statuses();

$stmt = $pdo->prepare(
    'SELECT o.*, c.email AS customer_email, c.phone AS customer_account_phone,
            p.id AS payment_id, p.payment_method, p.payment_status, p.paid_at
     FROM orders o
     INNER JOIN customers c ON c.id = o.customer_id
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.id = :id
     LIMIT 1'
);
$stmt->execute([':id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Order not found.');
    redirect('admin/orders/index.php');
}

// Handle POST status / payment updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('admin/orders/view.php?id=' . $orderId);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_order') {
        $newStatus = (string) ($_POST['status'] ?? '');
        $newPayStatus = (string) ($_POST['payment_status'] ?? 'unpaid');

        if (!array_key_exists($newStatus, $allStatuses)) {
            set_flash('error', 'Invalid order status selected.');
            redirect('admin/orders/view.php?id=' . $orderId);
        }
        if (!in_array($newPayStatus, ['unpaid', 'paid', 'refunded'], true)) {
            $newPayStatus = 'unpaid';
        }

        $pdo->beginTransaction();
        try {
            $updOrder = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
            $updOrder->execute([':status' => $newStatus, ':id' => $orderId]);

            $paidAt = $newPayStatus === 'paid' ? date('Y-m-d H:i:s') : null;
            if (!empty($order['payment_id'])) {
                $updPay = $pdo->prepare(
                    'UPDATE payments SET payment_status = :pstatus, paid_at = COALESCE(paid_at, :paid_at) WHERE id = :pid'
                );
                $updPay->execute([
                    ':pstatus' => $newPayStatus,
                    ':paid_at' => $paidAt,
                    ':pid'     => (int) $order['payment_id'],
                ]);
                if ($newPayStatus !== 'paid') {
                    $pdo->prepare('UPDATE payments SET paid_at = NULL WHERE id = :pid')
                        ->execute([':pid' => (int) $order['payment_id']]);
                }
            } else {
                $insPay = $pdo->prepare(
                    'INSERT INTO payments (order_id, payment_method, payment_status, amount, paid_at)
                     VALUES (:oid, :method, :pstatus, :amount, :paid_at)'
                );
                $insPay->execute([
                    ':oid'     => $orderId,
                    ':method'  => 'cash_on_delivery',
                    ':pstatus' => $newPayStatus,
                    ':amount'  => (float) $order['total_amount'],
                    ':paid_at' => $paidAt,
                ]);
            }

            $pdo->commit();
            set_flash('success', 'Order ' . $order['order_number'] . ' updated to "' . $allStatuses[$newStatus]['label'] . '".');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('[Admin Order Update Error] ' . $e->getMessage());
            set_flash('error', 'Failed to update order status.');
        }
        redirect('admin/orders/view.php?id=' . $orderId);
    } elseif ($action === 'cancel_order') {
        $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = :id")->execute([':id' => $orderId]);
        set_flash('warning', 'Order ' . $order['order_number'] . ' has been cancelled.');
        redirect('admin/orders/view.php?id=' . $orderId);
    }
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :id ORDER BY id ASC');
$itemsStmt->execute([':id' => $orderId]);
$items = $itemsStmt->fetchAll();

$statusMeta = order_status_meta($order['status']);
$payMeta = payment_status_meta((string) ($order['payment_status'] ?? 'unpaid'));

$adminTitle = 'Order ' . $order['order_number'];
$adminNav = 'orders';
require dirname(__DIR__) . '/includes/admin-header.php';
?>

<div style="margin-bottom:18px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <a href="<?= e(app_url('admin/orders/index.php')) ?>" class="btn btn-outline btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to All Orders
    </a>
    <span class="badge <?= e($statusMeta['badge']) ?>" style="font-size:0.88rem; padding:6px 14px;">
        <i class="fa-solid <?= e($statusMeta['icon']) ?>"></i> <?= e($statusMeta['label']) ?>
    </span>
</div>

<div class="admin-grid-2">
    <!-- Ordered Products -->
    <div class="panel-card">
        <div class="panel-header">
            <h2>Ordered Items</h2>
            <small style="color:var(--text-muted);"><?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?></small>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Dish</th>
                        <th>Unit Price</th>
                        <th>Qty</th>
                        <th style="text-align:right;">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td><strong><?= e($it['item_name']) ?></strong></td>
                            <td><?= e(format_lkr($it['unit_price'])) ?></td>
                            <td><?= (int) $it['quantity'] ?></td>
                            <td style="text-align:right;"><strong><?= e(format_lkr($it['line_total'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="max-width:320px; margin-left:auto; margin-top:16px;">
            <div class="summary-row">
                <span>Subtotal</span>
                <strong><?= e(format_lkr($order['subtotal'])) ?></strong>
            </div>
            <div class="summary-row">
                <span>Delivery Fee</span>
                <strong><?= (float) $order['delivery_fee'] > 0 ? e(format_lkr($order['delivery_fee'])) : 'FREE' ?></strong>
            </div>
            <div class="summary-row summary-total">
                <span>Grand Total</span>
                <span><?= e(format_lkr($order['total_amount'])) ?></span>
            </div>
        </div>
    </div>

    <!-- Update Order & Customer Info -->
    <div>
        <div class="panel-card">
            <div class="panel-header">
                <h2>Update Status &amp; Payment</h2>
            </div>

            <form method="POST" action="<?= e(app_url('admin/orders/view.php?id=' . $orderId)) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_order">

                <div class="form-group">
                    <label for="updStatus" class="form-label">Order Status</label>
                    <select id="updStatus" name="status" class="form-select">
                        <?php foreach ($allStatuses as $key => $info): ?>
                            <option value="<?= e($key) ?>" <?= $order['status'] === $key ? 'selected' : '' ?>>
                                <?= e($info['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="updPayStatus" class="form-label">Payment Status (<?= e(payment_method_label((string) ($order['payment_method'] ?? 'cash_on_delivery'))) ?>)</label>
                    <select id="updPayStatus" name="payment_status" class="form-select">
                        <option value="unpaid" <?= ($order['payment_status'] ?? 'unpaid') === 'unpaid' ? 'selected' : '' ?>>Unpaid (Cash on Delivery)</option>
                        <option value="paid" <?= ($order['payment_status'] ?? '') === 'paid' ? 'selected' : '' ?>>Paid (Cash Collected)</option>
                        <option value="refunded" <?= ($order['payment_status'] ?? '') === 'refunded' ? 'selected' : '' ?>>Refunded</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fa-solid fa-floppy-disk"></i> Save Order Update
                </button>
            </form>

            <?php if ($order['status'] !== 'cancelled' && $order['status'] !== 'delivered'): ?>
                <form method="POST" action="<?= e(app_url('admin/orders/view.php?id=' . $orderId)) ?>"
                      data-confirm="Are you sure you want to cancel order <?= e($order['order_number']) ?>?"
                      data-confirm-title="Cancel Order" style="margin-top:12px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="cancel_order">
                    <button type="submit" class="btn btn-danger btn-sm btn-block no-loading">
                        <i class="fa-solid fa-ban"></i> Cancel This Order
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <div class="panel-card">
            <div class="panel-header">
                <h2>Customer &amp; Delivery</h2>
                <a href="<?= e(app_url('admin/customers/view.php?id=' . (int) $order['customer_id'])) ?>" class="btn btn-outline btn-sm">Profile</a>
            </div>
            <p style="margin:0 0 8px;"><strong>Recipient:</strong> <?= e($order['customer_name']) ?></p>
            <p style="margin:0 0 8px;"><strong>Email:</strong> <?= e($order['customer_email']) ?></p>
            <p style="margin:0 0 8px;"><strong>Phone:</strong> <?= e($order['contact_phone']) ?></p>
            <p style="margin:0 0 8px;"><strong>Address:</strong><br><span style="color:var(--text-muted);"><?= nl2br(e($order['delivery_address'])) ?></span></p>
            <?php if (!empty($order['special_instructions'])): ?>
                <p style="margin:10px 0 0; padding:10px; background:var(--cream); border-radius:8px; font-size:0.88rem;">
                    <strong>Instructions:</strong> <?= e($order['special_instructions']) ?>
                </p>
            <?php endif; ?>
            <div style="margin-top:14px; padding-top:12px; border-top:1px solid var(--cream);">
                <strong>Payment:</strong> <span class="badge <?= e($payMeta['badge']) ?>"><?= e($payMeta['label']) ?></span>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>

