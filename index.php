<?php
/**
 * Spice Garden — Restaurant Homepage
 * Displays Hero section, Popular Categories, Featured Dishes (from MySQL),
 * Special Offers, About Restaurant, Customer Testimonials, and Contact Strip.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();

// Fetch active categories with item counts
$categories = $pdo->query(
    'SELECT c.id, c.name, c.slug, c.description, COUNT(m.id) AS item_count
     FROM categories c
     LEFT JOIN menu_items m ON m.category_id = c.id AND m.is_available = 1
     WHERE c.is_active = 1
     GROUP BY c.id
     ORDER BY c.display_order ASC, c.name ASC'
)->fetchAll();

// Fetch featured dishes (fallback to newest available items if none flagged)
$featuredItems = $pdo->query(
    'SELECT m.*, c.name AS category_name
     FROM menu_items m
     INNER JOIN categories c ON c.id = m.category_id
     WHERE m.is_available = 1 AND m.is_featured = 1
     ORDER BY m.id ASC
     LIMIT 6'
)->fetchAll();

if (empty($featuredItems)) {
    $featuredItems = $pdo->query(
        'SELECT m.*, c.name AS category_name
         FROM menu_items m
         INNER JOIN categories c ON c.id = m.category_id
         WHERE m.is_available = 1
         ORDER BY m.created_at DESC
         LIMIT 6'
    )->fetchAll();
}

$categoryIcons = [
    'fried-rice'        => 'fa-bowl-rice',
    'kottu-specials'    => 'fa-fire-flame-curved',
    'burgers-sides'     => 'fa-burger',
    'fresh-juices'      => 'fa-martini-glass-citrus',
    'milkshakes-sweets' => 'fa-ice-cream',
];

$pageTitle = 'Authentic Sri Lankan & Contemporary Dining';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>

<!-- HERO SECTION -->
<section class="hero">
    <div class="container hero-grid">
        <div>
            <div class="hero-badge">
                <i class="fa-solid fa-award"></i> Welcome to Spice Garden &bull; Colombo 03
            </div>
            <h1>Handcrafted <span>Ceylon Flavours</span>, Served Fresh to Your Table</h1>
            <p class="hero-lead">
                From smoky Chicken Kottu and wok-tossed Seafood Fried Rice to handcrafted gourmet burgers and chilled Karthakolomban mango juice — every dish is cooked to order with roasted Sri Lankan spices.
            </p>
            <div class="hero-actions">
                <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-accent btn-lg">
                    <i class="fa-solid fa-utensils"></i> Explore Full Menu
                </a>
                <a href="<?= e(app_url('about.php')) ?>" class="btn btn-outline-light btn-lg">
                    Our Story
                </a>
            </div>
            <div class="hero-metrics">
                <div class="hero-metric">
                    <strong>15–25m</strong>
                    <span>Fresh Kitchen Prep</span>
                </div>
                <div class="hero-metric">
                    <strong>100%</strong>
                    <span>Roasted Ceylon Spices</span>
                </div>
                <div class="hero-metric">
                    <strong>4.9 ★</strong>
                    <span>Colombo Diner Rating</span>
                </div>
            </div>
        </div>

        <div class="hero-visual">
            <div class="hero-image-frame">
                <img src="<?= e(food_image_url('assets/images/hero-feast.jpg')) ?>" alt="Spice Garden signature Sri Lankan dishes spread">
            </div>
            <div class="hero-floating-card">
                <div class="icon-box"><i class="fa-solid fa-motorcycle"></i></div>
                <div>
                    <strong>Cash on Delivery Ready</strong>
                    <small>Live order tracking from kitchen to door</small>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- POPULAR CATEGORIES -->
<section class="section section-cream">
    <div class="container">
        <div class="section-header-center">
            <span class="eyebrow"><i class="fa-solid fa-layer-group"></i> Browse By Craving</span>
            <h2 class="section-title">Popular Menu Categories</h2>
            <p class="section-subtitle">Explore our thoughtfully crafted categories made fresh every day in our Colombo kitchen.</p>
        </div>

        <div class="category-grid">
            <?php foreach ($categories as $cat): ?>
                <?php $icon = $categoryIcons[$cat['slug']] ?? 'fa-plate-wheat'; ?>
                <a href="<?= e(app_url('menu.php?category=' . (int) $cat['id'])) ?>" class="category-card">
                    <div class="category-icon">
                        <i class="fa-solid <?= e($icon) ?>"></i>
                    </div>
                    <h3><?= e($cat['name']) ?></h3>
                    <span><?= (int) $cat['item_count'] ?> <?= (int) $cat['item_count'] === 1 ? 'Dish' : 'Dishes' ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- FEATURED FOOD ITEMS -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="eyebrow"><i class="fa-solid fa-star"></i> Chef's Highlights</span>
                <h2 class="section-title">Featured Signature Dishes</h2>
                <p class="section-subtitle">Our guests' most-ordered favourites, cooked fresh with authentic ingredients.</p>
            </div>
            <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-outline">
                View All Menu <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <div class="food-grid">
            <?php foreach ($featuredItems as $item): ?>
                <article class="food-card">
                    <a href="<?= e(app_url('food-details.php?id=' . (int) $item['id'])) ?>" class="food-card-media">
                        <img src="<?= e(food_image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                        <div class="food-badges">
                            <span class="pill-tag pill-cat"><?= e($item['category_name']) ?></span>
                            <?php if ((int) $item['is_vegetarian'] === 1): ?>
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
                            <span class="status-dot available">Available</span>
                        </div>
                        <div class="food-card-actions">
                            <a href="<?= e(app_url('food-details.php?id=' . (int) $item['id'])) ?>" class="btn btn-outline btn-sm">Details</a>
                            <button type="button" class="btn btn-primary btn-sm js-add-to-cart" data-item-id="<?= (int) $item['id'] ?>">
                                <i class="fa-solid fa-cart-plus"></i> Add to Cart
                            </button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- SPECIAL OFFERS SECTION -->
<section class="section section-green">
    <div class="container">
        <div class="section-header-center">
            <span class="eyebrow"><i class="fa-solid fa-tags"></i> Spice Garden Perks</span>
            <h2 class="section-title">Special Offers &amp; Dining Deals</h2>
            <p class="section-subtitle" style="color: rgba(255,255,255,0.82);">Enjoy generous value every day when you order directly through our website.</p>
        </div>

        <div class="offers-grid">
            <div class="offer-card">
                <span class="offer-badge">Free Delivery</span>
                <h3>Orders Above <?= e(format_lkr(FREE_DELIVERY_THRESHOLD_LKR)) ?></h3>
                <p>Skip the <?= e(format_lkr(DELIVERY_FEE_LKR)) ?> delivery charge automatically at checkout on family meals and group orders across Colombo.</p>
                <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-accent btn-sm">Order Now</a>
            </div>
            <div class="offer-card">
                <span class="offer-badge">Kottu &amp; Cooler</span>
                <h3>Evening Griddle Specials</h3>
                <p>Pair our sizzling Chicken Kottu or Vegetable Kottu with a chilled Fresh Lime Juice or Karthakolomban Mango Juice every evening.</p>
                <a href="<?= e(app_url('menu.php?search=Kottu')) ?>" class="btn btn-outline-light btn-sm">Browse Kottu</a>
            </div>
            <div class="offer-card">
                <span class="offer-badge">Real-Time Tracking</span>
                <h3>Kitchen-to-Door Updates</h3>
                <p>Create a free Spice Garden account to save your delivery address, view order history, and follow every stage from kitchen to doorstep.</p>
                <a href="<?= e(app_url('auth/register.php')) ?>" class="btn btn-outline-light btn-sm">Create Account</a>
            </div>
        </div>
    </div>
</section>

<!-- ABOUT RESTAURANT SECTION -->
<section class="section">
    <div class="container about-split">
        <div class="about-img-wrap">
            <img src="<?= e(food_image_url('assets/images/about-kitchen.jpg')) ?>" alt="Inside Spice Garden restaurant in Colombo">
        </div>
        <div>
            <span class="eyebrow"><i class="fa-solid fa-leaf"></i> Our Culinary Heritage</span>
            <h2 class="section-title">Fresh Spices, Modern Hospitality, Unforgettable Taste</h2>
            <p class="section-subtitle" style="margin-bottom: 16px;">
                Founded in the heart of Colombo, <strong>Spice Garden</strong> blends authentic Sri Lankan street-food passion with refined restaurant hygiene, warm hospitality, and consistent quality.
            </p>
            <p style="color: var(--text-muted);">
                Every morning our chefs roast whole spices, source fresh lagoon seafood and farm produce, and prepare every rice, kottu, burger, and fruit juice strictly to order — never pre-cooked or reheated.
            </p>
            <ul class="feature-checklist">
                <li><i class="fa-solid fa-check"></i> Fresh Daily Ingredients</li>
                <li><i class="fa-solid fa-check"></i> Certified Hygienic Kitchen</li>
                <li><i class="fa-solid fa-check"></i> Fast Colombo Delivery</li>
                <li><i class="fa-solid fa-check"></i> Honest LKR Pricing</li>
            </ul>
            <a href="<?= e(app_url('about.php')) ?>" class="btn btn-primary">Read More About Us</a>
        </div>
    </div>
</section>

<!-- CUSTOMER TESTIMONIALS -->
<section class="section section-cream">
    <div class="container">
        <div class="section-header-center">
            <span class="eyebrow"><i class="fa-solid fa-heart"></i> Guest Reviews</span>
            <h2 class="section-title">Loved by Food Lovers Across Sri Lanka</h2>
            <p class="section-subtitle">See why families, students, and Colombo offices order from Spice Garden every week.</p>
        </div>

        <div class="testimonial-grid">
            <div class="testimonial-card">
                <div class="stars">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                </div>
                <p>"The Chicken Kottu and Seafood Fried Rice arrived piping hot in under 30 minutes. Best spice balance in Colombo 03 — and tracking my order live was super convenient!"</p>
                <div class="reviewer">
                    <div class="reviewer-avatar">NP</div>
                    <div>
                        <strong>Nadeesha Perera</strong>
                        <small>Kollupitiya, Colombo</small>
                    </div>
                </div>
            </div>
            <div class="testimonial-card">
                <div class="stars">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                </div>
                <p>"We ordered Cheese Burgers, French Fries, and Chocolate Milkshakes for our office lunch. Everything was neatly packed, crispy, and reasonably priced in LKR."</p>
                <div class="reviewer">
                    <div class="reviewer-avatar">KR</div>
                    <div>
                        <strong>Kavindu Rajapaksa</strong>
                        <small>Bambalapitiya, Colombo</small>
                    </div>
                </div>
            </div>
            <div class="testimonial-card">
                <div class="stars">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                </div>
                <p>"As a vegetarian, finding rich, flavourful Vegetable Kottu and fresh Mango Juice without artificial syrup is rare. Spice Garden nails it every single time."</p>
                <div class="reviewer">
                    <div class="reviewer-avatar">SF</div>
                    <div>
                        <strong>Shazna Farook</strong>
                        <small>Dehiwala, Colombo</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CONTACT INFORMATION CTA -->
<section class="section">
    <div class="container">
        <div class="contact-grid">
            <div class="contact-info-card">
                <span class="eyebrow" style="color: var(--accent);">Visit Spice Garden</span>
                <h3>Dine In, Takeaway, or Order Online</h3>
                <p style="color: rgba(255,255,255,0.82);">Have a group catering request, dietary question, or event booking? Reach our Colombo hospitality team anytime.</p>
                <ul class="contact-list">
                    <li>
                        <i class="fa-solid fa-location-dot"></i>
                        <div>
                            <strong>Address</strong><br>
                            <span style="opacity:0.86;">No. 48, Galle Road, Colombo 03, Sri Lanka</span>
                        </div>
                    </li>
                    <li>
                        <i class="fa-solid fa-phone"></i>
                        <div>
                            <strong>Hotline &amp; Delivery Desk</strong><br>
                            <span style="opacity:0.86;">+94 11 268 4500 / +94 77 450 8822</span>
                        </div>
                    </li>
                    <li>
                        <i class="fa-solid fa-clock"></i>
                        <div>
                            <strong>Opening Hours</strong><br>
                            <span style="opacity:0.86;">Monday – Sunday: 10:30 AM – 11:00 PM</span>
                        </div>
                    </li>
                </ul>
            </div>

            <div class="card card-cream" style="display:flex; flex-direction:column; justify-content:center;">
                <span class="eyebrow"><i class="fa-solid fa-envelope-open-text"></i> We're Listening</span>
                <h2 style="margin-bottom: 12px;">Need Help With an Order or Catering?</h2>
                <p style="color: var(--text-muted); margin-bottom: 24px;">
                    Send us a direct message through our Contact page and our restaurant manager will get back to you promptly.
                </p>
                <div style="display:flex; gap:12px; flex-wrap:wrap;">
                    <a href="<?= e(app_url('contact.php')) ?>" class="btn btn-primary">Send Us a Message</a>
                    <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-outline">Browse Food Menu</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

