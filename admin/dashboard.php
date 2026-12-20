<?php
/**
 * Spice Garden — Admin Dashboard (/admin/dashboard.php)
 * Displays 6 KPI cards, daily & monthly sales stats, Chart.js visualizations,
 * order status summary, recent orders, and recent customers.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

$admin = require_admin_login();
$pdo = get_db();

// 1. Primary KPI metrics
$totalRevenue = (float) $pdo->query(
    "SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled'"
)->fetchColumn();

$totalOrders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalCustomers = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$totalMenuItems = (int) $pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn();
$pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$completedOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'delivered'")->fetchColumn();

// 2. Daily & Monthly Sales Statistics
$todaySales = (float) $pdo->query(
    "SELECT COALESCE(SUM(total_amount), 0)
     FROM orders
     WHERE DATE(created_at) = CURDATE() AND status != 'cancelled'"
)->fetchColumn();

$todayOrderCount = (int) $pdo->query(
    'SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()'
)->fetchColumn();

$monthlySales = (float) $pdo->query(
    "SELECT COALESCE(SUM(total_amount), 0)
     FROM orders
     WHERE YEAR(created_at) = YEAR(CURDATE())
       AND MONTH(created_at) = MONTH(CURDATE())
       AND status != 'cancelled'"
)->fetchColumn();

$monthlyOrderCount = (int) $pdo->query(
    'SELECT COUNT(*) FROM orders
     WHERE YEAR(created_at) = YEAR(CURDATE())
       AND MONTH(created_at) = MONTH(CURDATE())'
)->fetchColumn();

// 3. Last 7 days revenue for Chart.js line chart
$dailyRows = $pdo->query(
    "SELECT DATE(created_at) AS sale_day, COALESCE(SUM(total_amount), 0) AS revenue
     FROM orders
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
       AND status != 'cancelled'
     GROUP BY DATE(created_at)
     ORDER BY sale_day ASC"
)->fetchAll();

$revenueByDate = [];
foreach ($dailyRows as $r) {
    $revenueByDate[$r['sale_day']] = (float) $r['revenue'];
}

$salesLabels = [];
$salesValues = [];
for ($i = 6; $i >= 0; $i--) {
    $dayKey = date('Y-m-d', strtotime("-{$i} days"));
    $salesLabels[] = date('d M', strtotime($dayKey));
    $salesValues[] = $revenueByDate[$dayKey] ?? 0.0;
}

// 4. Order Status Summary
$statusCountsRaw = $pdo->query(
    'SELECT status, COUNT(*) AS cnt FROM orders GROUP BY status'
)->fetchAll();

$statusMap = [];
foreach ($statusCountsRaw as $sr) {
    $statusMap[$sr['status']] = (int) $sr['cnt'];
}

$allStatuses = all_order_statuses();
$statusLabels = [];
$statusValues = [];
foreach ($allStatuses as $key => $meta) {
    $statusLabels[] = $meta['label'];
    $statusValues[] = $statusMap[$key] ?? 0;
}

// 5. Recent Orders & Recent Customers
$recentOrders = $pdo->query(
    'SELECT o.*, p.payment_status
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     ORDER BY o.created_at DESC
     LIMIT 7'
)->fetchAll();

$recentCustomers = $pdo->query(
    'SELECT c.id, c.full_name, c.email, c.phone, c.created_at,
            COUNT(o.id) AS order_count
     FROM customers c
     LEFT JOIN orders o ON o.customer_id = c.id
     GROUP BY c.id
     ORDER BY c.created_at DESC
     LIMIT 6'
)->fetchAll();

$chartPayload = [
    'salesLabels'  => $salesLabels,
    'salesValues'  => $salesValues,
    'statusLabels' => $statusLabels,
    'statusValues' => $statusValues,
];

$adminTitle = 'Dashboard Overview';
$adminNav = 'dashboard';
$loadCharts = true;
require __DIR__ . '/includes/admin-header.php';
?>

<!-- 6 KPI CARDS -->
<div class="admin-kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Total Revenue</div>
            <div class="kpi-value"><?= e(format_lkr($totalRevenue)) ?></div>
            <div class="kpi-sub">Excludes cancelled orders</div>
        </div>
        <div class="kpi-icon green"><i class="fa-solid fa-sack-dollar"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Total Orders</div>
            <div class="kpi-value"><?= number_format($totalOrders) ?></div>
            <div class="kpi-sub"><?= $todayOrderCount ?> placed today</div>
        </div>
        <div class="kpi-icon blue"><i class="fa-solid fa-receipt"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Total Customers</div>
            <div class="kpi-value"><?= number_format($totalCustomers) ?></div>
            <div class="kpi-sub">Registered customer accounts</div>
        </div>
        <div class="kpi-icon gold"><i class="fa-solid fa-users"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Total Food Items</div>
            <div class="kpi-value"><?= number_format($totalMenuItems) ?></div>
            <div class="kpi-sub">Active &amp; archived dishes</div>
        </div>
        <div class="kpi-icon green"><i class="fa-solid fa-utensils"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Pending Orders</div>
            <div class="kpi-value"><?= number_format($pendingOrders) ?></div>
            <div class="kpi-sub">Awaiting kitchen confirmation</div>
        </div>
        <div class="kpi-icon amber"><i class="fa-solid fa-clock"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Completed Orders</div>
            <div class="kpi-value"><?= number_format($completedOrders) ?></div>
            <div class="kpi-sub">Successfully delivered</div>
        </div>
        <div class="kpi-icon teal"><i class="fa-solid fa-circle-check"></i></div>
    </div>
</div>

<!-- DAILY & MONTHLY SALES STRIP -->
<div class="admin-grid-equal">
    <div class="panel-card" style="background:linear-gradient(135deg, #245B43, #194230); color:#fff;">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <div style="font-size:0.8rem; text-transform:uppercase; letter-spacing:0.08em; color:#F9D9A9; font-weight:700;">Today's Sales</div>
                <div style="font-family:var(--font-heading); font-size:2rem; margin:6px 0;"><?= e(format_lkr($todaySales)) ?></div>
                <small style="opacity:0.85;"><?= $todayOrderCount ?> <?= $todayOrderCount === 1 ? 'order' : 'orders' ?> on <?= e(date('d M Y')) ?></small>
            </div>
            <i class="fa-solid fa-calendar-day" style="font-size:2.4rem; color:var(--accent); opacity:0.85;"></i>
        </div>
    </div>

    <div class="panel-card" style="background:var(--cream);">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <div style="font-size:0.8rem; text-transform:uppercase; letter-spacing:0.08em; color:var(--primary); font-weight:700;">Monthly Sales (<?= e(date('F Y')) ?>)</div>
                <div style="font-family:var(--font-heading); font-size:2rem; color:var(--text); margin:6px 0;"><?= e(format_lkr($monthlySales)) ?></div>
                <small style="color:var(--text-muted);"><?= $monthlyOrderCount ?> <?= $monthlyOrderCount === 1 ? 'order' : 'orders' ?> this month</small>
            </div>
            <i class="fa-solid fa-chart-column" style="font-size:2.4rem; color:var(--primary); opacity:0.8;"></i>
        </div>
    </div>
</div>

<!-- CHARTS -->
<div class="admin-grid-2">
    <div class="panel-card">
        <div class="panel-header">
            <h2>7-Day Revenue Trend (LKR)</h2>
            <span class="badge badge-primary">Live MySQL Data</span>
        </div>
        <div class="chart-box">
            <canvas id="salesTrendChart"></canvas>
        </div>
    </div>

    <div class="panel-card">
        <div class="panel-header">
            <h2>Order Status Summary</h2>
        </div>
        <div class="chart-box">
            <canvas id="orderStatusChart"></canvas>
        </div>
    </div>
</div>

<!-- RECENT ORDERS & RECENT CUSTOMERS -->
<div class="admin-grid-2">
    <div class="panel-card">
        <div class="panel-header">
            <h2>Recent Orders</h2>
            <a href="<?= e(app_url('admin/orders/index.php')) ?>" class="btn btn-outline btn-sm">View All Orders</a>
        </div>

        <?php if (empty($recentOrders)): ?>
            <p style="color:var(--text-muted); text-align:center; padding:24px 0;">No orders have been placed yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $ord): ?>
                            <?php $meta = order_status_meta($ord['status']); ?>
                            <tr>
                                <td><strong><?= e($ord['order_number']) ?></strong></td>
                                <td><?= e($ord['customer_name']) ?></td>
                                <td><strong><?= e(format_lkr($ord['total_amount'])) ?></strong></td>
                                <td><span class="badge <?= e($meta['badge']) ?>"><?= e($meta['label']) ?></span></td>
                                <td>
                                    <a href="<?= e(app_url('admin/orders/view.php?id=' . (int) $ord['id'])) ?>" class="btn btn-outline btn-sm">Manage</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="panel-card">
        <div class="panel-header">
            <h2>Recent Customers</h2>
            <a href="<?= e(app_url('admin/customers/index.php')) ?>" class="btn btn-outline btn-sm">View All</a>
        </div>

        <?php if (empty($recentCustomers)): ?>
            <p style="color:var(--text-muted); text-align:center; padding:24px 0;">No registered customers yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Orders</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentCustomers as $cust): ?>
                            <tr>
                                <td>
                                    <a href="<?= e(app_url('admin/customers/view.php?id=' . (int) $cust['id'])) ?>" style="font-weight:600; color:var(--text);">
                                        <?= e($cust['full_name']) ?>
                                    </a>
                                    <div style="font-size:0.78rem; color:var(--text-muted);"><?= e($cust['email']) ?></div>
                                </td>
                                <td><span class="badge badge-primary"><?= (int) $cust['order_count'] ?></span></td>
                                <td style="font-size:0.84rem; color:var(--text-muted);"><?= e(date('d M Y', strtotime($cust['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script id="dashboardChartData" type="application/json"><?= json_encode($chartPayload, JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>

