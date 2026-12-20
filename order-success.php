<?php
/**
 * Spice Garden — Order Confirmation Page
 * Strictly verifies that the order belongs to the logged-in customer.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$customer = require_customer_login();
$pdo = get_db();

$orderNumber = trim((string) ($_GET['order'] ?? ''));

$stmt = $pdo->prepare(
    'SELECT o.*, p.payment_method, p.payment_status
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.order_number = :num AND o.customer_id = :customer_id
     LIMIT 1'
);
$stmt->execute([
    ':num'         => $orderNumber,
    ':customer_id' => (int) $customer['id'],
]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Order confirmation not found.');
    redirect('customer/orders.php');
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :order_id ORDER BY id ASC');
$itemsStmt->execute([':order_id' => (int) $order['id']]);
$items = $itemsStmt->fetchAll();

$statusMeta = order_status_meta($order['status']);
$payMeta = payment_status_meta((string) ($order['payment_status'] ?? 'unpaid'));

$pageTitle = 'Order Confirmed';
$activeNav = 'account';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container" style="max-width: 780px;">
        <div class="card" style="text-align:center; padding: 40px 32px;">
            <div style="width:74px; height:74px; border-radius:50%; background:var(--success-soft); color:var(--success); display:flex; align-items:center; justify-content:center; font-size:2.1rem; margin: 0 auto 18px;">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <span class="eyebrow">Thank You For Your Order</span>
            <h1 style="font-size:2.1rem; margin-bottom:10px;">Order Confirmed!</h1>
            <p style="color:var(--text-muted); max-width:520px; margin:0 auto 24px;">
                Our kitchen has received your order and will confirm it shortly. You can track every stage in real time from your dashboard.
            </p>

            <div class="card card-cream" style="text-align:left; margin-bottom:26px;">
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:16px; margin-bottom:18px; padding-bottom:16px; border-bottom:1px solid var(--border);">
                    <div>
                        <small style="color:var(--text-muted);">Order Number</small>
                        <div style="font-weight:800; color:var(--primary); font-size:1.05rem;"><?= e($order['order_number']) ?></div>
                    </div>
                    <div>
                        <small style="color:var(--text-muted);">Order Date</small>
                        <div style="font-weight:600;"><?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?></div>
                    </div>
                    <div>
                        <small style="color:var(--text-muted);">Order Status</small>
                        <div><span class="badge <?= e($statusMeta['badge']) ?>"><?= e($statusMeta['label']) ?></span></div>
                    </div>
                    <div>
                        <small style="color:var(--text-muted);">Payment Status</small>
                        <div><span class="badge <?= e($payMeta['badge']) ?>"><?= e($payMeta['label']) ?></span></div>
                    </div>
                </div>

                <h3 style="font-size:1.05rem; margin-bottom:10px;">Ordered Items</h3>
                <?php foreach ($items as $item): ?>
                    <div style="display:flex; justify-content:space-between; padding:7px 0; border-bottom:1px dashed var(--border); font-size:0.93rem;">
                        <span><?= e($item['item_name']) ?> &times; <?= (int) $item['quantity'] ?></span>
                        <strong><?= e(format_lkr($item['line_total'])) ?></strong>
                    </div>
                <?php endforeach; ?>

                <div class="summary-row" style="margin-top:10px;">
                    <span>Subtotal</span>
                    <span><?= e(format_lkr($order['subtotal'])) ?></span>
                </div>
                <div class="summary-row">
                    <span>Delivery Fee</span>
                    <span><?= (float) $order['delivery_fee'] > 0 ? e(format_lkr($order['delivery_fee'])) : 'FREE' ?></span>
                </div>
                <div class="summary-row summary-total">
                    <span>Total Amount</span>
                    <span><?= e(format_lkr($order['total_amount'])) ?></span>
                </div>
            </div>

            <div style="display:flex; justify-content:center; gap:14px; flex-wrap:wrap;">
                <a href="<?= e(app_url('customer/order-details.php?id=' . (int) $order['id'])) ?>" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-location-crosshairs"></i> Track This Order
                </a>
                <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-outline btn-lg">
                    Back to Menu
                </a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

