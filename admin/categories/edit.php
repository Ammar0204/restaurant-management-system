<?php
/**
 * Admin — Edit Category (/admin/categories/edit.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';

$admin = require_admin_login(['super_admin', 'manager']);
$pdo = get_db();

$catId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $catId]);
$cat = $stmt->fetch();

if (!$cat) {
    set_flash('error', 'Category not found.');
    redirect('admin/categories/index.php');
}

$errors = [];
$form = [
    'name'          => $cat['name'],
    'description'   => $cat['description'] ?? '',
    'display_order' => (int) $cat['display_order'],
    'is_active'     => (int) $cat['is_active'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('admin/categories/edit.php?id=' . $catId);

    $form['name']          = trim((string) ($_POST['name'] ?? ''));
    $form['description']   = trim((string) ($_POST['description'] ?? ''));
    $form['display_order'] = (int) ($_POST['display_order'] ?? 0);
    $form['is_active']     = isset($_POST['is_active']) ? 1 : 0;

    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 80) {
        $errors[] = 'Category name must be 2–80 characters.';
    } else {
        $dup = $pdo->prepare('SELECT id FROM categories WHERE name = :name AND id != :id LIMIT 1');
        $dup->execute([':name' => $form['name'], ':id' => $catId]);
        if ($dup->fetch()) {
            $errors[] = 'Another category already uses this name.';
        }
    }

    if (empty($errors)) {
        $slug = generate_unique_slug($pdo, 'categories', $form['name'], $catId);
        $upd = $pdo->prepare(
            'UPDATE categories
             SET name = :name, slug = :slug, description = :description,
                 display_order = :display_order, is_active = :is_active
             WHERE id = :id'
        );
        $upd->execute([
            ':name'          => $form['name'],
            ':slug'          => $slug,
            ':description'   => $form['description'] !== '' ? $form['description'] : null,
            ':display_order' => $form['display_order'],
            ':is_active'     => $form['is_active'],
            ':id'            => $catId,
        ]);

        set_flash('success', 'Category updated successfully.');
        redirect('admin/categories/index.php');
    }
}

$adminTitle = 'Edit Category';
$adminNav = 'categories';
require dirname(__DIR__) . '/includes/admin-header.php';
?>

<div class="panel-card" style="max-width:640px;">
    <div class="panel-header">
        <h2>Edit: <?= e($cat['name']) ?></h2>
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

    <form method="POST" action="<?= e(app_url('admin/categories/edit.php?id=' . $catId)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $catId ?>">

        <div class="form-group">
            <label for="catName" class="form-label">Category Name *</label>
            <input type="text" id="catName" name="name" class="form-control" required value="<?= e($form['name']) ?>">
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
            <i class="fa-solid fa-floppy-disk"></i> Save Category
        </button>
    </form>
</div>

<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>

