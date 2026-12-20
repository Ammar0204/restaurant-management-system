<?php
/**
 * Admin — Add New Food Item (/admin/menu/create.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';

$admin = require_admin_login(['super_admin', 'manager']);
$pdo = get_db();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY display_order ASC, name ASC')->fetchAll();

$errors = [];
$form = [
    'name'           => '',
    'category_id'    => '',
    'price'          => '',
    'prep_time_mins' => '15',
    'description'    => '',
    'is_vegetarian'  => 0,
    'is_featured'    => 0,
    'is_available'   => 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('admin/menu/create.php');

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
        $errors[] = 'Please select a food category.';
    } else {
        $catCheck = $pdo->prepare('SELECT id FROM categories WHERE id = :id LIMIT 1');
        $catCheck->execute([':id' => $form['category_id']]);
        if (!$catCheck->fetch()) {
            $errors[] = 'Selected category does not exist.';
        }
    }
    if (!is_numeric($form['price']) || (float) $form['price'] <= 0 || (float) $form['price'] > 999999) {
        $errors[] = 'Please enter a valid price in LKR greater than 0.';
    }
    if (mb_strlen($form['description']) < 5) {
        $errors[] = 'Please provide a short description (at least 5 characters).';
    }

    $uploadedPath = null;
    if (empty($errors) && isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploadRes = validate_and_save_food_image($_FILES['image']);
        if (!$uploadRes['ok']) {
            $errors[] = $uploadRes['error'] ?? 'Image upload failed.';
        } else {
            $uploadedPath = $uploadRes['path'];
        }
    }

    if (empty($errors)) {
        $slug = generate_unique_slug($pdo, 'menu_items', $form['name']);
        $stmt = $pdo->prepare(
            'INSERT INTO menu_items
                (category_id, name, slug, description, price, image, prep_time_mins, is_vegetarian, is_featured, is_available)
             VALUES
                (:category_id, :name, :slug, :description, :price, :image, :prep_time, :is_veg, :is_featured, :is_available)'
        );
        $stmt->execute([
            ':category_id'  => $form['category_id'],
            ':name'         => $form['name'],
            ':slug'         => $slug,
            ':description'  => $form['description'],
            ':price'        => round((float) $form['price'], 2),
            ':image'        => $uploadedPath,
            ':prep_time'    => $form['prep_time_mins'],
            ':is_veg'       => $form['is_vegetarian'],
            ':is_featured'  => $form['is_featured'],
            ':is_available' => $form['is_available'],
        ]);

        set_flash('success', 'Food item "' . $form['name'] . '" added successfully.');
        redirect('admin/menu/index.php');
    }
}

$adminTitle = 'Add New Food Item';
$adminNav = 'menu';
require dirname(__DIR__) . '/includes/admin-header.php';
?>

<div class="panel-card" style="max-width:780px;">
    <div class="panel-header">
        <h2>Create Menu Dish</h2>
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

    <form method="POST" action="<?= e(app_url('admin/menu/create.php')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div style="display:grid; grid-template-columns:1.3fr 1fr; gap:16px;">
            <div class="form-group">
                <label for="foodName" class="form-label">Food Name *</label>
                <input type="text" id="foodName" name="name" class="form-control" required value="<?= e($form['name']) ?>" placeholder="e.g., Spicy Prawn Kottu">
            </div>
            <div class="form-group">
                <label for="foodCat" class="form-label">Category *</label>
                <select id="foodCat" name="category_id" class="form-select" required>
                    <option value="">-- Select Category --</option>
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
                <input type="number" id="foodPrice" name="price" class="form-control" required step="0.01" min="1" value="<?= e($form['price']) ?>" placeholder="1450.00">
            </div>
            <div class="form-group">
                <label for="foodPrep" class="form-label">Preparation Time (minutes)</label>
                <input type="number" id="foodPrep" name="prep_time_mins" class="form-control" min="1" max="180" value="<?= e($form['prep_time_mins']) ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="foodDesc" class="form-label">Description *</label>
            <textarea id="foodDesc" name="description" class="form-control" rows="4" required placeholder="Describe ingredients, flavour profile, and accompaniments..."><?= e($form['description']) ?></textarea>
        </div>

        <div class="form-group">
            <label for="foodImageInput" class="form-label">Food Photo (JPG, PNG, WEBP — max 2 MB)</label>
            <input type="file" id="foodImageInput" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
            <div class="image-preview-box">
                <img id="foodImagePreview" src="<?= e(app_url('assets/images/food-placeholder.svg')) ?>" alt="Food image preview">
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
            <i class="fa-solid fa-plus-circle"></i> Save Food Item
        </button>
    </form>
</div>

<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>

