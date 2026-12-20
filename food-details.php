<?php
/**
 * Spice Garden — Food Details Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();
$itemId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT m.*, c.name AS category_name, c.id AS cat_id
     FROM menu_items m
     INNER JOIN categories c ON c.id = m.category_id
     WHERE m.id = :id
     LIMIT 1'
);
$stmt->execute([':id' => $itemId]);
$item = $stmt->fetch();

if (!$item) {
    set_flash('error', 'The requested food item could not be found.');
    redirect('menu.php');
}

// Related dishes from the same category
$relatedStmt = $pdo->prepare(
    'SELECT m.*, c.name AS category_name
     FROM menu_items m
     INNER JOIN categories c ON c.id = m.category_id
     WHERE m.category_id = :cat_id AND m.id != :id AND m.is_available = 1
     ORDER BY m.is_featured DESC, m.id ASC
     LIMIT 3'
);
$relatedStmt->execute([':cat_id' => (int) $item['cat_id'], ':id' => (int) $item['id']]);
$relatedItems = $relatedStmt->fetchAll();

$available = (int) $item['is_available'] === 1;
$pageTitle = $item['name'];
$activeNav = 'menu';
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(app_url('index.php')) ?>">Home</a>
            <span>/</span>
            <a href="<?= e(app_url('menu.php')) ?>">Food Menu</a>
            <span>/</span>
            <span><?= e($item['name']) ?></span>
        </div>
        <h1><?= e($item['name']) ?></h1>
        <p><?= e($item['category_name']) ?> &bull; Freshly prepared in our Colombo kitchen</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="details-grid">
            <div class="details-image-card">
                <img src="<?= e(food_image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>">
            </div>

            <div>
                <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:14px;">
                    <span class="badge badge-primary">
                        <i class="fa-solid fa-tag"></i> <?= e($item['category_name']) ?>
                    </span>
                    <?php if ((int) $item['is_vegetarian'] === 1): ?>
                        <span class="badge badge-success"><i class="fa-solid fa-seedling"></i> Vegetarian</span>
                    <?php endif; ?>
                    <?php if ($available): ?>
                        <span class="badge badge-success"><i class="fa-solid fa-circle-check"></i> Available Now</span>
                    <?php else: ?>
                        <span class="badge badge-danger"><i class="fa-solid fa-circle-xmark"></i> Currently Unavailable</span>
                    <?php endif; ?>
                </div>

                <h2 style="font-size: 2.1rem; margin-bottom: 6px;"><?= e($item['name']) ?></h2>
                <div class="details-price-lg"><?= e(format_lkr($item['price'])) ?></div>

                <p style="color: var(--text-muted); font-size: 1.02rem; margin-bottom: 24px;">
                    <?= nl2br(e($item['description'])) ?>
                </p>

                <div class="card card-cream" style="margin-bottom: 26px; padding: 18px 20px;">
                    <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:14px; font-size:0.9rem;">
                        <span><i class="fa-regular fa-clock" style="color:var(--primary);"></i> Est. Prep Time: <strong><?= (int) $item['prep_time_mins'] ?> mins</strong></span>
                        <span><i class="fa-solid fa-money-bill-wave" style="color:var(--primary);"></i> Payment: <strong>Cash on Delivery</strong></span>
                    </div>
                </div>

                <?php if ($available): ?>
                    <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
                        <div>
                            <label for="detailQuantity" class="form-label" style="margin-bottom:4px;">Quantity</label>
                            <div class="qty-control">
                                <button type="button" class="qty-btn js-detail-qty-btn" data-delta="-1" aria-label="Decrease quantity">&minus;</button>
                                <input type="number" id="detailQuantity" class="qty-input" value="1" min="1" max="50" readonly>
                                <button type="button" class="qty-btn js-detail-qty-btn" data-delta="1" aria-label="Increase quantity">+</button>
                            </div>
                        </div>

                        <div style="flex:1; min-width:210px; padding-top:22px;">
                            <button type="button"
                                    class="btn btn-primary btn-lg btn-block js-add-to-cart"
                                    data-item-id="<?= (int) $item['id'] ?>"
                                    data-qty-input="#detailQuantity">
                                <i class="fa-solid fa-cart-plus"></i> Add to Shopping Cart
                            </button>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span>This item is temporarily unavailable. Please check back later or explore similar dishes below.</span>
                    </div>
                <?php endif; ?>

                <div style="margin-top: 22px;">
                    <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> Back to Full Menu
                    </a>
                </div>
            </div>
        </div>

        <?php if (!empty($relatedItems)): ?>
            <div style="margin-top: 72px;">
                <div class="section-header">
                    <div>
                        <span class="eyebrow">You Might Also Enjoy</span>
                        <h2 class="section-title">More From <?= e($item['category_name']) ?></h2>
                    </div>
                </div>
                <div class="food-grid">
                    <?php foreach ($relatedItems as $rel): ?>
                        <article class="food-card">
                            <a href="<?= e(app_url('food-details.php?id=' . (int) $rel['id'])) ?>" class="food-card-media">
                                <img src="<?= e(food_image_url($rel['image'])) ?>" alt="<?= e($rel['name']) ?>" loading="lazy">
                            </a>
                            <div class="food-card-body">
                                <div class="food-card-top">
                                    <h3 class="food-card-title">
                                        <a href="<?= e(app_url('food-details.php?id=' . (int) $rel['id'])) ?>"><?= e($rel['name']) ?></a>
                                    </h3>
                                    <span class="food-price"><?= e(format_lkr($rel['price'])) ?></span>
                                </div>
                                <p class="food-desc"><?= e($rel['description']) ?></p>
                                <div class="food-card-actions">
                                    <a href="<?= e(app_url('food-details.php?id=' . (int) $rel['id'])) ?>" class="btn btn-outline btn-sm">Details</a>
                                    <button type="button" class="btn btn-primary btn-sm js-add-to-cart" data-item-id="<?= (int) $rel['id'] ?>">
                                        <i class="fa-solid fa-cart-plus"></i> Add
                                    </button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

