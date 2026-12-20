<?php
/**
 * Admin — Food Menu Management (/admin/menu/index.php)
 * List, search, filter by category, toggle availability, edit, and delete dishes.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';

$admin = require_admin_login();
$pdo = get_db();

// Handle quick availability toggle (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_availability') {
    require_valid_csrf('admin/menu/index.php');
    $toggleId = (int) ($_POST['id'] ?? 0);
    if ($toggleId > 0) {
        $stmt = $pdo->prepare('UPDATE menu_items SET is_available = IF(is_available = 1, 0, 1) WHERE id = :id');
        $stmt->execute([':id' => $toggleId]);
        set_flash('success', 'Food item availability updated.');
    }
    redirect('admin/menu/index.php');
}

$search = trim((string) ($_GET['search'] ?? ''));
$catFilter = (int) ($_GET['category'] ?? 0);

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY display_order ASC, name ASC')->fetchAll();

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = 'm.name LIKE :search';
    $params[':search'] = '%' . $search . '%';
}
if ($catFilter > 0) {
    $where[] = 'm.category_id = :cat';
    $params[':cat'] = $catFilter;
}

$stmt = $pdo->prepare(
    'SELECT m.*, c.name AS category_name
     FROM menu_items m
     INNER JOIN categories c ON c.id = m.category_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY m.created_at DESC, m.id DESC'
);
$stmt->execute($params);
$items = $stmt->fetchAll();

$adminTitle = 'Food Menu Management';
$adminNav = 'menu';
require dirname(__DIR__) . '/includes/admin-header.php';
?>

<div class="panel-card">
    <div class="panel-header">
        <h2>All Food Items (<?= count($items) ?>)</h2>
        <a href="<?= e(app_url('admin/menu/create.php')) ?>" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Add New Food
        </a>
    </div>

    <form method="GET" action="<?= e(app_url('admin/menu/index.php')) ?>" class="filter-bar" style="grid-template-columns:1.5fr 1fr auto; margin-bottom:20px;">
        <div class="form-group">
            <label for="adminMenuSearch" class="form-label">Search Food Name</label>
            <input type="text" id="adminMenuSearch" name="search" class="form-control" value="<?= e($search) ?>" placeholder="e.g., Chicken Kottu...">
        </div>
        <div class="form-group">
            <label for="adminMenuCat" class="form-label">Category</label>
            <select id="adminMenuCat" name="category" class="form-select">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= $catFilter === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="submit" class="btn btn-primary btn-sm no-loading">Filter</button>
            <?php if ($search !== '' || $catFilter > 0): ?>
                <a href="<?= e(app_url('admin/menu/index.php')) ?>" class="btn btn-outline btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($items)): ?>
        <div class="empty-state" style="padding:36px;">
            <i class="fa-solid fa-utensils" style="font-size:2.4rem;"></i>
            <h3>No Food Items Found</h3>
            <p style="color:var(--text-muted);">Add your first dish or clear the active filter.</p>
            <a href="<?= e(app_url('admin/menu/create.php')) ?>" class="btn btn-primary btn-sm">Add Food Item</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Food Name</th>
                        <th>Category</th>
                        <th>Price (LKR)</th>
                        <th>Availability</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <img src="<?= e(food_image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>" class="food-thumb-sm">
                            </td>
                            <td>
                                <strong><?= e($item['name']) ?></strong>
                                <?php if ((int) $item['is_featured'] === 1): ?>
                                    <span class="badge badge-accent" style="margin-left:6px;">Featured</span>
                                <?php endif; ?>
                                <?php if ((int) $item['is_vegetarian'] === 1): ?>
                                    <span class="badge badge-success" style="margin-left:4px;">Veg</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($item['category_name']) ?></td>
                            <td><strong><?= e(format_lkr($item['price'])) ?></strong></td>
                            <td>
                                <form method="POST" action="<?= e(app_url('admin/menu/index.php')) ?>" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_availability">
                                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                    <button type="submit" class="badge <?= (int) $item['is_available'] === 1 ? 'badge-success' : 'badge-danger' ?> no-loading"
                                            style="border:none; cursor:pointer;" title="Click to toggle availability">
                                        <?= (int) $item['is_available'] === 1 ? 'Available' : 'Unavailable' ?>
                                    </button>
                                </form>
                            </td>
                            <td style="font-size:0.84rem; color:var(--text-muted);"><?= e(date('d M Y', strtotime($item['created_at']))) ?></td>
                            <td>
                                <div class="action-row">
                                    <a href="<?= e(app_url('admin/menu/edit.php?id=' . (int) $item['id'])) ?>" class="btn btn-outline btn-sm">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </a>
                                    <form method="POST" action="<?= e(app_url('admin/menu/delete.php')) ?>"
                                          data-confirm="Delete '<?= e($item['name']) ?>'? Historical order records will remain intact."
                                          data-confirm-title="Delete Food Item" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm no-loading">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>

