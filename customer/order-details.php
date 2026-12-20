<?php
/**
 * Spice Garden — Customer Order Tracking & Details (/customer/order-details.php)
 * Enforces strict ownership check: customers can ONLY view their own orders.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

$customer = require_customer_login('customer/orders.php');
$pdo = get_db();

$orderId = (int) ($_GET['id'] ?? 0);

// Strict customer_id ownership check in SQL
$stmt = $pdo->prepare(
    'SELECT o.*, p.payment_method, p.payment_status, p.paid_at
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.id = :id AND o.customer_id = :cid
     LIMIT 1'
);
$stmt->execute([
    ':id'  => $orderId,
    ':cid' => (int) $customer['id'],
]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Order not found or you do not have permission to view it.');
    redirect('customer/orders.php');
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :order_id ORDER BY id ASC');
$itemsStmt->execute([':order_id' => (int) $order['id']]);
$items = $itemsStmt->fetchAll();

$statusMeta = order_status_meta($order['status']);
$payMeta = payment_status_meta((string) ($order['payment_status'] ?? 'unpaid'));

$progressSteps = [
    ['key' => 'pending',          'label' => 'Pending',          'icon' => 'fa-clock',          'step' => 1],
    ['key' => 'confirmed',        'label' => 'Confirmed',        'icon' => 'fa-check',          'step' => 2],
    ['key' => 'preparing',        'label' => 'Preparing',        'icon' => 'fa-fire-burner',    'step' => 3],
    ['key' => 'ready',            'label' => 'Ready',            'icon' => 'fa-bell-concierge', 'step' => 4],
    ['key' => 'out_for_delivery', 'label' => 'Out for Delivery', 'icon' => 'fa-motorcycle',     'step' => 5],
    ['key' => 'delivered',        'label' => 'Delivered',        'icon' => 'fa-box-open',       'step' => 6],
];

$pageTitle = 'Track Order ' . $order['order_number'];
$activeNav = 'account';
$customerNav = 'orders';
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(app_url('customer/dashboard.php')) ?>">Dashboard</a>
            <span>/</span>
            <a href="<?= e(app_url('customer/orders.php')) ?>">My Orders</a>
            <span>/</span>
            <span><?= e($order['order_number']) ?></span>
        </div>
        <h1>Order <?= e($order['order_number']) ?></h1>
        <p>Placed on <?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?></p>
    </div>
</section>

<section class="section">
    <div class="container portal-layout">
        <?php require __DIR__ . '/sidebar.php'; ?>

        <div>
            <!-- Live Status Tracker -->
            <div class="card" style="margin-bottom:24px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                    <h2 style="margin:0; font-size:1.35rem;">Order Status Tracking</h2>
                    <span class="badge <?= e($statusMeta['badge']) ?>" style="font-size:0.86rem; padding:6px 14px;">
                        <i class="fa-solid <?= e($statusMeta['icon']) ?>"></i> <?= e($statusMeta['label']) ?>
                    </span>
                </div>

                <?php if ($order['status'] === 'cancelled'): ?>
                    <div class="alert alert-error" style="margin-top:20px; margin-bottom:0;">
                        <i class="fa-solid fa-circle-xmark"></i>
                        <span>This order was <strong>Cancelled</strong>. Please contact Spice Garden if you have any questions.</span>
                    </div>
                <?php else: ?>
                    <div class="tracker-steps">
                        <?php foreach ($progressSteps as $st): ?>
                            <?php
                            $cls = '';
                            if ($statusMeta['step'] > $st['step']) {
                                $cls = 'done';
                            } elseif ($statusMeta['step'] === $st['step']) {
                                $cls = 'current';
                            }
                            ?>
                            <div class="tracker-step <?= e($cls) ?>">
                                <div class="tracker-dot"><i class="fa-solid <?= e($st['icon']) ?>"></i></div>
                                <span><?= e($st['label']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Ordered Products -->
            <div class="card" style="margin-bottom:24px;">
                <h2 style="font-size:1.3rem; margin-bottom:16px;">Ordered Products</h2>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Food Item</th>
                                <th>Unit Price</th>
                                <th>Qty</th>
                                <th style="text-align:right;">Subtotal</th>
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

                <div style="max-width:340px; margin-left:auto; margin-top:16px;">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <strong><?= e(format_lkr($order['subtotal'])) ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Delivery Fee</span>
                        <strong><?= (float) $order['delivery_fee'] > 0 ? e(format_lkr($order['delivery_fee'])) : 'FREE' ?></strong>
                    </div>
                    <div class="summary-row summary-total">
                        <span>Total Amount</span>
                        <span><?= e(format_lkr($order['total_amount'])) ?></span>
                    </div>
                </div>
            </div>

            <!-- Delivery & Payment Info -->
            <div class="card card-cream">
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:20px;">
                    <div>
                        <h3 style="font-size:1.05rem; margin-bottom:8px;">Delivery Information</h3>
                        <p style="margin:0 0 6px;"><strong><?= e($order['customer_name']) ?></strong></p>
                        <p style="margin:0 0 6px; color:var(--text-muted);"><?= e($order['contact_phone']) ?></p>
                        <p style="margin:0; color:var(--text-muted);"><?= nl2br(e($order['delivery_address'])) ?></p>
                        <?php if (!empty($order['special_instructions'])): ?>
                            <p style="margin:10px 0 0; font-size:0.86rem;">
                                <strong>Note:</strong> <?= e($order['special_instructions']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h3 style="font-size:1.05rem; margin-bottom:8px;">Payment Details</h3>
                        <p style="margin:0 0 8px;">
                            Method: <strong><?= e(payment_method_label((string) ($order['payment_method'] ?? 'cash_on_delivery'))) ?></strong>
                        </p>
                        <p style="margin:0;">
                            Status: <span class="badge <?= e($payMeta['badge']) ?>"><?= e($payMeta['label']) ?></span>
                        </p>
                    </div>
                </div>
            </div>

            <div style="margin-top:20px;">
                <a href="<?= e(app_url('customer/orders.php')) ?>" class="btn btn-outline btn-sm">
                    <i class="fa-solid fa-arrow-left"></i> Back to Order History
                </a>
            </div>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

