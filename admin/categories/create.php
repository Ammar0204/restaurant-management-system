<?php
/**
 * Admin — Create Category (/admin/categories/create.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';

$admin = require_admin_login(['super_admin', 'manager']);
$pdo = get_db();

$errors = [];
$form = [
    'name'          => '',
    'description'   => '',
    'display_order' => '0',
    'is_active'     => 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('admin/categories/create.php');

    $form['name']          = trim((string) ($_POST['name'] ?? ''));
    $form['description']   = trim((string) ($_POST['description'] ?? ''));
    $form['display_order'] = (int) ($_POST['display_order'] ?? 0);
    $form['is_active']     = isset($_POST['is_active']) ? 1 : 0;

    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 80) {
        $errors[] = 'Category name must be 2–80 characters.';
    } else {
        $dup = $pdo->prepare('SELECT id FROM categories WHERE name = :name LIMIT 1');
        $dup->execute([':name' => $form['name']]);
        if ($dup->fetch()) {
            $errors[] = 'A category with this name already exists.';
        }
    }

    if (empty($errors)) {
        $slug = generate_unique_slug($pdo, 'categories', $form['name']);
        $stmt = $pdo->prepare(
            'INSERT INTO categories (name, slug, description, display_order, is_active)
             VALUES (:name, :slug, :description, :display_order, :is_active)'
        );
        $stmt->execute([
            ':name'          => $form['name'],
            ':slug'          => $slug,
            ':description'   => $form['description'] !== '' ? $form['description'] : null,
            ':display_order' => $form['display_order'],
            ':is_active'     => $form['is_active'],
        ]);

        set_flash('success', 'Category "' . $form['name'] . '" created successfully.');
        redirect('admin/categories/index.php');
    }
}

$adminTitle = 'Add Category';
$adminNav = 'categories';
require dirname(__DIR__) . '/includes/admin-header.php';
?>

<div class="panel-card" style="max-width:640px;">
    <div class="panel-header">
        <h2>New Food Category</h2>
        <a href="<?= e(app_url('admin/categories/index.php')) ?>" class="btn btn-outline btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(app_url('admin/categories/create.php')) ?>">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="catName" class="form-label">Category Name *</label>
            <input type="text" id="catName" name="name" class="form-control" required value="<?= e($form['name']) ?>" placeholder="e.g., Signature Curries">
        </div>

        <div class="form-group">
            <label for="catDesc" class="form-label">Short Description</label>
            <textarea id="catDesc" name="description" class="form-control" rows="3" maxlength="255"><?= e($form['description']) ?></textarea>
        </div>

        <div class="form-group">
            <label for="catOrder" class="form-label">Display Order</label>
            <input type="number" id="catOrder" name="display_order" class="form-control" value="<?= e($form['display_order']) ?>" style="max-width:160px;">
        </div>

        <div class="form-group">
            <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-weight:600;">
                <input type="checkbox" name="is_active" value="1" <?= $form['is_active'] ? 'checked' : '' ?>> Visible on Customer Menu
            </label>
        </div>

        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-plus-circle"></i> Create Category
        </button>
    </form>
</div>

<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>

