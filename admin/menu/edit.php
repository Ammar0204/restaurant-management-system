<?php
/**
 * Admin — Edit Food Item (/admin/menu/edit.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';

$admin = require_admin_login(['super_admin', 'manager']);
$pdo = get_db();

$itemId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM menu_items WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $itemId]);
$item = $stmt->fetch();

if (!$item) {
    set_flash('error', 'Food item not found.');
    redirect('admin/menu/index.php');
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY display_order ASC, name ASC')->fetchAll();

$errors = [];
$form = [
    'name'           => $item['name'],
    'category_id'    => (int) $item['category_id'],
    'price'          => $item['price'],
    'prep_time_mins' => (int) $item['prep_time_mins'],
    'description'    => $item['description'] ?? '',
    'is_vegetarian'  => (int) $item['is_vegetarian'],
    'is_featured'    => (int) $item['is_featured'],
    'is_available'   => (int) $item['is_available'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('admin/menu/edit.php?id=' . $itemId);

    $form['name']           = trim((string) ($_POST['name'] ?? ''));
    $form['category_id']    = (int) ($_POST['category_id'] ?? 0);
    $form['price']          = trim((string) ($_POST['price'] ?? ''));
    $form['prep_time_mins'] = max(1, min(180, (int) ($_POST['prep_time_mins'] ?? 15)));
    $form['description']    = trim((string) ($_POST['description'] ?? ''));
    $form['is_vegetarian']  = isset($_POST['is_vegetarian']) ? 1 : 0;
    $form['is_featured']    = isset($_POST['is_featured']) ? 1 : 0;
    $form['is_available']   = isset($_POST['is_available']) ? 1 : 0;

    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 120) {
        $errors[] = 'Food name must be 2–120 characters.';
    }
    if ($form['category_id'] <= 0) {
        $errors[] = 'Please select a valid category.';
    } else {
        $catCheck = $pdo->prepare('SELECT id FROM categories WHERE id = :id LIMIT 1');
        $catCheck->execute([':id' => $form['category_id']]);
        if (!$catCheck->fetch()) {
            $errors[] = 'Selected category does not exist.';
        }
    }
    if (!is_numeric($form['price']) || (float) $form['price'] <= 0) {
        $errors[] = 'Please enter a valid positive price in LKR.';
    }
    if (mb_strlen($form['description']) < 5) {
        $errors[] = 'Please enter a description (at least 5 characters).';
    }

    $imagePath = $item['image'];
    $oldUploadedToDelete = null;

    if (empty($errors) && isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploadRes = validate_and_save_food_image($_FILES['image']);
        if (!$uploadRes['ok']) {
            $errors[] = $uploadRes['error'] ?? 'Image upload failed.';
        } else {
            $oldUploadedToDelete = $item['image'];
            $imagePath = $uploadRes['path'];
        }
    }

    if (empty($errors)) {
        $slug = generate_unique_slug($pdo, 'menu_items', $form['name'], $itemId);
        $upd = $pdo->prepare(
            'UPDATE menu_items
             SET category_id = :category_id, name = :name, slug = :slug, description = :description,
                 price = :price, image = :image, prep_time_mins = :prep_time,
                 is_vegetarian = :is_veg, is_featured = :is_featured, is_available = :is_available
             WHERE id = :id'
        );
        $upd->execute([
            ':category_id'  => $form['category_id'],
            ':name'         => $form['name'],
            ':slug'         => $slug,
            ':description'  => $form['description'],
            ':price'        => round((float) $form['price'], 2),
            ':image'        => $imagePath,
            ':prep_time'    => $form['prep_time_mins'],
            ':is_veg'       => $form['is_vegetarian'],
            ':is_featured'  => $form['is_featured'],
            ':is_available' => $form['is_available'],
            ':id'           => $itemId,
        ]);

        if ($oldUploadedToDelete !== null) {
            delete_uploaded_food_image($oldUploadedToDelete);
        }

        set_flash('success', 'Food item "' . $form['name'] . '" updated successfully.');
        redirect('admin/menu/index.php');
    }
}

$adminTitle = 'Edit Food Item';
$adminNav = 'menu';
require dirname(__DIR__) . '/includes/admin-header.php';
?>

<div class="panel-card" style="max-width:780px;">
    <div class="panel-header">
        <h2>Edit: <?= e($item['name']) ?></h2>
        <a href="<?= e(app_url('admin/menu/index.php')) ?>" class="btn btn-outline btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Back to Menu
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(app_url('admin/menu/edit.php?id=' . $itemId)) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $itemId ?>">

        <div style="display:grid; grid-template-columns:1.3fr 1fr; gap:16px;">
            <div class="form-group">
                <label for="foodName" class="form-label">Food Name *</label>
                <input type="text" id="foodName" name="name" class="form-control" required value="<?= e($form['name']) ?>">
            </div>
            <div class="form-group">
                <label for="foodCat" class="form-label">Category *</label>
                <select id="foodCat" name="category_id" class="form-select" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (int) $form['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group">
                <label for="foodPrice" class="form-label">Price (LKR) *</label>
                <input type="number" id="foodPrice" name="price" class="form-control" required step="0.01" min="1" value="<?= e($form['price']) ?>">
            </div>
            <div class="form-group">
                <label for="foodPrep" class="form-label">Preparation Time (minutes)</label>
                <input type="number" id="foodPrep" name="prep_time_mins" class="form-control" min="1" max="180" value="<?= e($form['prep_time_mins']) ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="foodDesc" class="form-label">Description *</label>
            <textarea id="foodDesc" name="description" class="form-control" rows="4" required><?= e($form['description']) ?></textarea>
        </div>

        <div class="form-group">
            <label for="foodImageInput" class="form-label">Replace Food Photo (Optional — JPG, PNG, WEBP, max 2 MB)</label>
            <input type="file" id="foodImageInput" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
            <div class="image-preview-box">
                <img id="foodImagePreview" src="<?= e(food_image_url($item['image'])) ?>" alt="Current food image">
            </div>
        </div>

        <div style="display:flex; gap:24px; flex-wrap:wrap; margin:18px 0 24px;">
            <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-weight:600;">
                <input type="checkbox" name="is_available" value="1" <?= $form['is_available'] ? 'checked' : '' ?>> Available for Ordering
            </label>
            <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-weight:600;">
                <input type="checkbox" name="is_featured" value="1" <?= $form['is_featured'] ? 'checked' : '' ?>> Feature on Homepage
            </label>
            <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-weight:600;">
                <input type="checkbox" name="is_vegetarian" value="1" <?= $form['is_vegetarian'] ? 'checked' : '' ?>> Vegetarian Dish
            </label>
        </div>

        <button type="submit" class="btn btn-primary btn-lg">
            <i class="fa-solid fa-floppy-disk"></i> Save Changes
        </button>
    </form>
</div>

<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
