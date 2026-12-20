<?php
/**
 * Admin — Order Management List (/admin/orders/index.php)
 * Search by order number or customer, filter by status.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';

$admin = require_admin_login();
$pdo = get_db();

$search = trim((string) ($_GET['search'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$allStatuses = all_order_statuses();

$where = ['1=1'];
$params = [];

if ($search !== '') {
    $where[] = '(o.order_number LIKE :s1 OR o.customer_name LIKE :s2 OR o.contact_phone LIKE :s3)';
    $like = '%' . $search . '%';
    $params[':s1'] = $like;
    $params[':s2'] = $like;
    $params[':s3'] = $like;
}

if ($statusFilter !== '' && array_key_exists($statusFilter, $allStatuses)) {
    $where[] = 'o.status = :status';
    $params[':status'] = $statusFilter;
}

$stmt = $pdo->prepare(
    'SELECT o.*, p.payment_status, p.payment_method,
            (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY o.created_at DESC'
);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$adminTitle = 'Order Management';
$adminNav = 'orders';
require dirname(__DIR__) . '/includes/admin-header.php';
?>

<div class="panel-card">
    <div class="panel-header">
        <h2>All Customer Orders (<?= count($orders) ?>)</h2>
    </div>

    <form method="GET" action="<?= e(app_url('admin/orders/index.php')) ?>" class="filter-bar" style="grid-template-columns:1.5fr 1fr auto; margin-bottom:20px;">
        <div class="form-group">
            <label for="orderSearch" class="form-label">Search Order # / Customer / Phone</label>
            <input type="text" id="orderSearch" name="search" class="form-control" value="<?= e($search) ?>" placeholder="e.g., SG-2026... or customer name">
        </div>
        <div class="form-group">
            <label for="orderStatus" class="form-label">Order Status</label>
            <select id="orderStatus" name="status" class="form-select">
                <option value="">All Statuses</option>
                <?php foreach ($allStatuses as $key => $info): ?>
                    <option value="<?= e($key) ?>" <?= $statusFilter === $key ? 'selected' : '' ?>>
                        <?= e($info['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="submit" class="btn btn-primary btn-sm no-loading">Filter</button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a href="<?= e(app_url('admin/orders/index.php')) ?>" class="btn btn-outline btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($orders)): ?>
        <div class="empty-state" style="padding:36px;">
            <i class="fa-solid fa-receipt" style="font-size:2.4rem;"></i>
            <h3>No Orders Found</h3>
            <p style="color:var(--text-muted);">Orders placed by customers will appear here immediately.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Order Date</th>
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
                            <td>
                                <strong><?= e($ord['customer_name']) ?></strong>
                                <div style="font-size:0.78rem; color:var(--text-muted);"><?= e($ord['contact_phone']) ?></div>
                            </td>
                            <td><?= (int) $ord['item_count'] ?></td>
                            <td><strong><?= e(format_lkr($ord['total_amount'])) ?></strong></td>
                            <td><span class="badge <?= e($pMeta['badge']) ?>"><?= e($pMeta['label']) ?></span></td>
                            <td><span class="badge <?= e($sMeta['badge']) ?>"><?= e($sMeta['label']) ?></span></td>
                            <td style="font-size:0.84rem; color:var(--text-muted);"><?= e(date('d M Y, h:i A', strtotime($ord['created_at']))) ?></td>
                            <td>
                                <a href="<?= e(app_url('admin/orders/view.php?id=' . (int) $ord['id'])) ?>" class="btn btn-primary btn-sm">
                                    View / Update
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>

