<?php
/**
 * Admin — Category Management (/admin/categories/index.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';

$admin = require_admin_login();
$pdo = get_db();

$categories = $pdo->query(
    'SELECT c.*, COUNT(m.id) AS item_count
     FROM categories c
     LEFT JOIN menu_items m ON m.category_id = c.id
     GROUP BY c.id
     ORDER BY c.display_order ASC, c.name ASC'
)->fetchAll();

$adminTitle = 'Category Management';
$adminNav = 'categories';
require dirname(__DIR__) . '/includes/admin-header.php';
?>

<div class="panel-card">
    <div class="panel-header">
        <h2>Food Categories (<?= count($categories) ?>)</h2>
        <a href="<?= e(app_url('admin/categories/create.php')) ?>" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Add Category
        </a>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Category Name</th>
                    <th>Description</th>
                    <th>Food Items</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <?php $inUse = (int) $cat['item_count'] > 0; ?>
                    <tr>
                        <td><?= (int) $cat['display_order'] ?></td>
                        <td><strong><?= e($cat['name']) ?></strong></td>
                        <td style="color:var(--text-muted); max-width:340px;"><?= e($cat['description'] ?? '—') ?></td>
                        <td><span class="badge badge-primary"><?= (int) $cat['item_count'] ?> items</span></td>
                        <td>
                            <span class="badge <?= (int) $cat['is_active'] === 1 ? 'badge-success' : 'badge-secondary' ?>">
                                <?= (int) $cat['is_active'] === 1 ? 'Active' : 'Hidden' ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-row">
                                <a href="<?= e(app_url('admin/categories/edit.php?id=' . (int) $cat['id'])) ?>" class="btn btn-outline btn-sm">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </a>
                                <?php if ($inUse): ?>
                                    <button type="button" class="btn btn-outline btn-sm" disabled title="Cannot delete while food items belong to this category">
                                        <i class="fa-solid fa-lock"></i> In Use
                                    </button>
                                <?php else: ?>
                                    <form method="POST" action="<?= e(app_url('admin/categories/delete.php')) ?>"
                                          data-confirm="Delete category '<?= e($cat['name']) ?>'?"
                                          data-confirm-title="Delete Category" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm no-loading">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>

