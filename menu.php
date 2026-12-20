<?php
/**
 * Spice Garden — Food Menu Page
 * Supports live search by food name, category filtering, price sorting,
 * availability status indicators, and AJAX Add-to-Cart.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();

// Read & sanitize filter inputs
$search     = trim((string) ($_GET['search'] ?? ''));
$categoryId = (int) ($_GET['category'] ?? 0);
$sort       = (string) ($_GET['sort'] ?? 'featured');

// Fetch active categories for filter controls
$categories = $pdo->query(
    'SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY display_order ASC, name ASC'
)->fetchAll();

// Build safe parameterized query
$where = ['c.is_active = 1'];
$params = [];

if ($search !== '') {
    $where[] = '(m.name LIKE :search_name OR m.description LIKE :search_desc)';
    $like = '%' . $search . '%';
    $params[':search_name'] = $like;
    $params[':search_desc'] = $like;
}

if ($categoryId > 0) {
    $where[] = 'm.category_id = :category_id';
    $params[':category_id'] = $categoryId;
}

// Whitelist ORDER BY clause (never inject user input directly into SQL ORDER BY)
$orderSql = match ($sort) {
    'price_asc'  => 'm.is_available DESC, m.price ASC, m.name ASC',
    'price_desc' => 'm.is_available DESC, m.price DESC, m.name ASC',
    'name_asc'   => 'm.is_available DESC, m.name ASC',
    default      => 'm.is_available DESC, m.is_featured DESC, m.id ASC',
};

$sql = 'SELECT m.*, c.name AS category_name
        FROM menu_items m
        INNER JOIN categories c ON c.id = m.category_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY ' . $orderSql;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$pageTitle = 'Food Menu';
$activeNav = 'menu';
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(app_url('index.php')) ?>">Home</a>
            <span>/</span>
            <span>Food Menu</span>
        </div>
        <h1>Our Culinary Menu</h1>
        <p>Explore freshly cooked Sri Lankan classics, gourmet burgers, and tropical beverages. All prices are shown in Sri Lankan Rupees (LKR).</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <!-- Quick Category Pills -->
        <div class="category-pills">
            <a href="<?= e(app_url('menu.php' . ($search !== '' ? '?search=' . urlencode($search) : ''))) ?>"
               class="category-pill <?= $categoryId === 0 ? 'active' : '' ?>">
                All Categories
            </a>
            <?php foreach ($categories as $cat): ?>
                <?php
                $pillParams = ['category' => (int) $cat['id']];
                if ($search !== '') $pillParams['search'] = $search;
                if ($sort !== 'featured') $pillParams['sort'] = $sort;
                ?>
                <a href="<?= e(app_url('menu.php?' . http_build_query($pillParams))) ?>"
                   class="category-pill <?= $categoryId === (int) $cat['id'] ? 'active' : '' ?>">
                    <?= e($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Search, Category Filter & Price Sort Form -->
        <form method="GET" action="<?= e(app_url('menu.php')) ?>" class="filter-bar">
            <div class="form-group">
                <label for="menuSearch" class="form-label">Search Food</label>
                <input type="text" id="menuSearch" name="search" class="form-control"
                       placeholder="Search Chicken Kottu, Burger, Juice..."
                       value="<?= e($search) ?>">
            </div>

            <div class="form-group">
                <label for="menuCategory" class="form-label">Category</label>
                <select id="menuCategory" name="category" class="form-select">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="menuSort" class="form-label">Sort By</label>
                <select id="menuSort" name="sort" class="form-select">
                    <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Featured First</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                    <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name: A to Z</option>
                </select>
            </div>

            <div style="display:flex; gap:8px;">
                <button type="submit" class="btn btn-primary no-loading">
                    <i class="fa-solid fa-magnifying-glass"></i> Apply
                </button>
                <?php if ($search !== '' || $categoryId > 0 || $sort !== 'featured'): ?>
                    <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-outline">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <p style="color: var(--text-muted); margin-bottom: 22px; font-size: 0.92rem;">
            Showing <strong><?= count($items) ?></strong> <?= count($items) === 1 ? 'dish' : 'dishes' ?>
            <?php if ($search !== ''): ?> matching "<strong><?= e($search) ?></strong>"<?php endif; ?>
        </p>

        <?php if (empty($items)): ?>
            <div class="empty-state">
                <i class="fa-solid fa-utensils"></i>
                <h3>No Matching Dishes Found</h3>
                <p style="color: var(--text-muted); margin-bottom: 20px;">Try clearing your search or selecting a different category.</p>
                <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-primary">Show Full Menu</a>
            </div>
        <?php else: ?>
            <div class="food-grid">
                <?php foreach ($items as $item): ?>
                    <?php $available = (int) $item['is_available'] === 1; ?>
                    <article class="food-card">
                        <a href="<?= e(app_url('food-details.php?id=' . (int) $item['id'])) ?>" class="food-card-media">
                            <img src="<?= e(food_image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                            <div class="food-badges">
                                <span class="pill-tag pill-cat"><?= e($item['category_name']) ?></span>
                                <?php if (!$available): ?>
                                    <span class="pill-tag pill-soldout">Unavailable</span>
                                <?php elseif ((int) $item['is_vegetarian'] === 1): ?>
                                    <span class="pill-tag pill-veg"><i class="fa-solid fa-seedling"></i> Veg</span>
                                <?php endif; ?>
                            </div>
                        </a>

                        <div class="food-card-body">
                            <div class="food-card-top">
                                <h3 class="food-card-title">
                                    <a href="<?= e(app_url('food-details.php?id=' . (int) $item['id'])) ?>"><?= e($item['name']) ?></a>
                                </h3>
                                <span class="food-price"><?= e(format_lkr($item['price'])) ?></span>
                            </div>

                            <p class="food-desc"><?= e($item['description']) ?></p>

                            <div class="food-card-meta">
                                <span><i class="fa-regular fa-clock"></i> <?= (int) $item['prep_time_mins'] ?> mins</span>
                                <?php if ($available): ?>
                                    <span class="status-dot available">Available</span>
                                <?php else: ?>
                                    <span class="status-dot unavailable">Out of Stock</span>
                                <?php endif; ?>
                            </div>

                            <div class="food-card-actions">
                                <a href="<?= e(app_url('food-details.php?id=' . (int) $item['id'])) ?>" class="btn btn-outline btn-sm">Details</a>
                                <?php if ($available): ?>
                                    <button type="button" class="btn btn-primary btn-sm js-add-to-cart" data-item-id="<?= (int) $item['id'] ?>">
                                        <i class="fa-solid fa-cart-plus"></i> Add to Cart
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline btn-sm" disabled>Unavailable</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

