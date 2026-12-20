<?php
/**
 * Spice Garden — Customer Dashboard (/customer/dashboard.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

$customer = require_customer_login('customer/dashboard.php');
$pdo = get_db();

// Aggregate customer order statistics
$statsStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_orders,
        SUM(CASE WHEN status NOT IN ('delivered', 'cancelled') THEN 1 ELSE 0 END) AS active_orders,
        COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total_amount ELSE 0 END), 0) AS total_spent
     FROM orders
     WHERE customer_id = :cid"
);
$statsStmt->execute([':cid' => (int) $customer['id']]);
$stats = $statsStmt->fetch() ?: ['total_orders' => 0, 'active_orders' => 0, 'total_spent' => 0];

// Recent 5 orders
$recentStmt = $pdo->prepare(
    'SELECT o.*, p.payment_status
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.customer_id = :cid
     ORDER BY o.created_at DESC
     LIMIT 5'
);
$recentStmt->execute([':cid' => (int) $customer['id']]);
$recentOrders = $recentStmt->fetchAll();

$pageTitle = 'My Dashboard';
$activeNav = 'account';
$customerNav = 'dashboard';
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(app_url('index.php')) ?>">Home</a>
            <span>/</span>
            <span>Customer Dashboard</span>
        </div>
        <h1>Welcome, <?= e($customer['full_name']) ?></h1>
        <p>Manage your Spice Garden profile, view recent orders, and track live delivery status.</p>
    </div>
</section>

<section class="section">
    <div class="container portal-layout">
        <?php require __DIR__ . '/sidebar.php'; ?>

        <div>
            <!-- Summary Tiles -->
            <div class="kpi-grid-3">
                <div class="stat-tile">
                    <div class="stat-tile-icon"><i class="fa-solid fa-bag-shopping"></i></div>
                    <div>
                        <strong><?= (int) $stats['total_orders'] ?></strong>
                        <span>Total Orders</span>
                    </div>
                </div>
                <div class="stat-tile">
                    <div class="stat-tile-icon" style="background:var(--accent-soft); color:var(--accent-dark);">
                        <i class="fa-solid fa-fire-burner"></i>
                    </div>
                    <div>
                        <strong><?= (int) $stats['active_orders'] ?></strong>
                        <span>In Progress</span>
                    </div>
                </div>
                <div class="stat-tile">
                    <div class="stat-tile-icon" style="background:var(--success-soft); color:var(--success);">
                        <i class="fa-solid fa-coins"></i>
                    </div>
                    <div>
                        <strong><?= e(format_lkr($stats['total_spent'])) ?></strong>
                        <span>Total Spent</span>
                    </div>
                </div>
            </div>

            <!-- Personal Info Card -->
            <div class="card" style="margin-bottom:24px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                    <h2 style="margin:0; font-size:1.3rem;">Personal Information</h2>
                    <a href="<?= e(app_url('customer/profile.php')) ?>" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-pen"></i> Edit Profile
                    </a>
                </div>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:16px; font-size:0.93rem;">
                    <div>
                        <small style="color:var(--text-muted);">Full Name</small>
                        <div style="font-weight:600;"><?= e($customer['full_name']) ?></div>
                    </div>
                    <div>
                        <small style="color:var(--text-muted);">Email Address</small>
                        <div style="font-weight:600;"><?= e($customer['email']) ?></div>
                    </div>
                    <div>
                        <small style="color:var(--text-muted);">Phone Number</small>
                        <div style="font-weight:600;"><?= e($customer['phone']) ?></div>
                    </div>
                    <div>
                        <small style="color:var(--text-muted);">Saved Delivery Address</small>
                        <div style="font-weight:600;">
                            <?= $customer['address'] ? e($customer['address'] . ($customer['city'] ? ', ' . $customer['city'] : '')) : 'Not saved yet' ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                    <h2 style="margin:0; font-size:1.3rem;">Recent Orders</h2>
                    <a href="<?= e(app_url('customer/orders.php')) ?>" class="btn btn-outline btn-sm">View All</a>
                </div>

                <?php if (empty($recentOrders)): ?>
                    <div class="empty-state" style="padding:36px 20px;">
                        <i class="fa-solid fa-bowl-food" style="font-size:2.2rem;"></i>
                        <h3>No Orders Yet</h3>
                        <p style="color:var(--text-muted); margin-bottom:16px;">Hungry? Place your first order from our Sri Lankan menu!</p>
                        <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-primary btn-sm">Explore Menu</a>
                    </div>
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
                                <?php foreach ($recentOrders as $ord): ?>
                                    <?php $meta = order_status_meta($ord['status']); ?>
                                    <tr>
                                        <td><strong><?= e($ord['order_number']) ?></strong></td>
                                        <td><?= e(date('d M Y, h:i A', strtotime($ord['created_at']))) ?></td>
                                        <td><strong><?= e(format_lkr($ord['total_amount'])) ?></strong></td>
                                        <td><span class="badge <?= e($meta['badge']) ?>"><?= e($meta['label']) ?></span></td>
                                        <td>
                                            <a href="<?= e(app_url('customer/order-details.php?id=' . (int) $ord['id'])) ?>" class="btn btn-outline btn-sm">
                                                Track Order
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
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

