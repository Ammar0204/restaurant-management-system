<?php
/**
 * Spice Garden — Customer Order History (/customer/orders.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

$customer = require_customer_login('customer/orders.php');
$pdo = get_db();

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$allStatuses = all_order_statuses();

$where = ['o.customer_id = :cid'];
$params = [':cid' => (int) $customer['id']];

if ($statusFilter !== '' && array_key_exists($statusFilter, $allStatuses)) {
    $where[] = 'o.status = :status';
    $params[':status'] = $statusFilter;
}

$stmt = $pdo->prepare(
    'SELECT o.*, p.payment_status,
            (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS items_count
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY o.created_at DESC'
);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$pageTitle = 'My Orders';
$activeNav = 'account';
$customerNav = 'orders';
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(app_url('customer/dashboard.php')) ?>">Dashboard</a>
            <span>/</span>
            <span>Order History</span>
        </div>
        <h1>My Orders &amp; Tracking</h1>
        <p>View all your past and active Spice Garden orders and follow live preparation status.</p>
    </div>
</section>

<section class="section">
    <div class="container portal-layout">
        <?php require __DIR__ . '/sidebar.php'; ?>

        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
                <h2 style="margin:0; font-size:1.35rem;">Order History (<?= count($orders) ?>)</h2>
                <form method="GET" action="<?= e(app_url('customer/orders.php')) ?>" style="display:flex; gap:8px; align-items:center;">
                    <select name="status" class="form-select" style="width:auto;" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <?php foreach ($allStatuses as $key => $info): ?>
                            <option value="<?= e($key) ?>" <?= $statusFilter === $key ? 'selected' : '' ?>>
                                <?= e($info['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($statusFilter !== ''): ?>
                        <a href="<?= e(app_url('customer/orders.php')) ?>" class="btn btn-outline btn-sm">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if (empty($orders)): ?>
                <div class="empty-state" style="padding:40px 20px;">
                    <i class="fa-solid fa-receipt" style="font-size:2.4rem;"></i>
                    <h3>No Orders Found</h3>
                    <p style="color:var(--text-muted); margin-bottom:18px;">
                        <?= $statusFilter !== '' ? 'No orders match the selected status filter.' : 'You have not placed any orders yet.' ?>
                    </p>
                    <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-primary btn-sm">Browse Menu</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order Number</th>
                                <th>Date</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $ord): ?>
                                <?php
                                $sMeta = order_status_meta($ord['status']);
                                $pMeta = payment_status_meta((string) ($ord['payment_status'] ?? 'unpaid'));
                                ?>
                                <tr>
                                    <td><strong><?= e($ord['order_number']) ?></strong></td>
                                    <td><?= e(date('d M Y, h:i A', strtotime($ord['created_at']))) ?></td>
                                    <td><?= (int) $ord['items_count'] ?></td>
                                    <td><strong><?= e(format_lkr($ord['total_amount'])) ?></strong></td>
                                    <td><span class="badge <?= e($pMeta['badge']) ?>"><?= e($pMeta['label']) ?></span></td>
                                    <td><span class="badge <?= e($sMeta['badge']) ?>"><?= e($sMeta['label']) ?></span></td>
                                    <td>
                                        <a href="<?= e(app_url('customer/order-details.php?id=' . (int) $ord['id'])) ?>" class="btn btn-primary btn-sm">
                                            Details &amp; Track
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

