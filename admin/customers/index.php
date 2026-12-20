<?php
/**
 * Admin — Customer Management List (/admin/customers/index.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';

$admin = require_admin_login();
$pdo = get_db();

$search = trim((string) ($_GET['search'] ?? ''));

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(c.full_name LIKE :s1 OR c.email LIKE :s2 OR c.phone LIKE :s3)';
    $like = '%' . $search . '%';
    $params[':s1'] = $like;
    $params[':s2'] = $like;
    $params[':s3'] = $like;
}

$stmt = $pdo->prepare(
    "SELECT c.id, c.full_name, c.email, c.phone, c.city, c.is_active, c.created_at,
            COUNT(o.id) AS total_orders,
            COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS total_spent
     FROM customers c
     LEFT JOIN orders o ON o.customer_id = c.id
     WHERE " . implode(' AND ', $where) . "
     GROUP BY c.id
     ORDER BY c.created_at DESC"
);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$adminTitle = 'Customer Management';
$adminNav = 'customers';
require dirname(__DIR__) . '/includes/admin-header.php';
?>

<div class="panel-card">
    <div class="panel-header">
        <h2>Registered Customers (<?= count($customers) ?>)</h2>
    </div>

    <form method="GET" action="<?= e(app_url('admin/customers/index.php')) ?>" class="filter-bar" style="grid-template-columns:1fr auto; margin-bottom:20px;">
        <div class="form-group">
            <label for="custSearch" class="form-label">Search Customers by Name, Email, or Phone</label>
            <input type="text" id="custSearch" name="search" class="form-control" value="<?= e($search) ?>" placeholder="Search registered customers...">
        </div>
        <div style="display:flex; gap:8px;">
            <button type="submit" class="btn btn-primary btn-sm no-loading">Search</button>
            <?php if ($search !== ''): ?>
                <a href="<?= e(app_url('admin/customers/index.php')) ?>" class="btn btn-outline btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($customers)): ?>
        <div class="empty-state" style="padding:36px;">
            <i class="fa-solid fa-users" style="font-size:2.4rem;"></i>
            <h3>No Customers Found</h3>
            <p style="color:var(--text-muted);">Registered Spice Garden customers will appear here.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Orders</th>
                        <th>Total Spent</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td>
                                <strong><?= e($c['full_name']) ?></strong>
                                <div style="font-size:0.78rem; color:var(--text-muted);"><?= e($c['email']) ?></div>
                            </td>
                            <td><?= e($c['phone']) ?></td>
                            <td><span class="badge badge-primary"><?= (int) $c['total_orders'] ?></span></td>
                            <td><strong><?= e(format_lkr($c['total_spent'])) ?></strong></td>
                            <td>
                                <span class="badge <?= (int) $c['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>">
                                    <?= (int) $c['is_active'] === 1 ? 'Active' : 'Suspended' ?>
                                </span>
                            </td>
                            <td style="font-size:0.84rem; color:var(--text-muted);"><?= e(date('d M Y', strtotime($c['created_at']))) ?></td>
                            <td>
                                <a href="<?= e(app_url('admin/customers/view.php?id=' . (int) $c['id'])) ?>" class="btn btn-outline btn-sm">
                                    View Profile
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

