<?php
/**
 * Spice Garden — About Us Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'About Us';
$activeNav = 'about';
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(app_url('index.php')) ?>">Home</a>
            <span>/</span>
            <span>About Us</span>
        </div>
        <h1>The Story of Spice Garden</h1>
        <p>Where timeless Sri Lankan culinary craftsmanship meets warm, modern dining in Colombo.</p>
    </div>
</section>

<section class="section">
    <div class="container about-split">
        <div class="about-img-wrap">
            <img src="<?= e(food_image_url('assets/images/about-kitchen.jpg')) ?>" alt="Spice Garden dining room and kitchen">
        </div>
        <div>
            <span class="eyebrow"><i class="fa-solid fa-leaf"></i> Est. Colombo, Sri Lanka</span>
            <h2 class="section-title">Crafted With Real Ceylon Spices &amp; Genuine Hospitality</h2>
            <p style="color: var(--text-muted);">
                Spice Garden began with a simple promise: serve beloved Sri Lankan favourites — aromatic Fried Rice, sizzling Kottu, handcrafted Burgers, and fresh tropical fruit juices — with restaurant-grade hygiene, transparent LKR pricing, and lightning-fast online ordering.
            </p>
            <p style="color: var(--text-muted);">
                Our chefs hand-select whole black pepper from Matale, fresh curry leaves, lagoon prawns, and sweet Karthakolomban mangoes from trusted local suppliers every morning. Whether you dine in with family or order Cash on Delivery to your doorstep, every meal is cooked strictly to order.
            </p>
            <div style="margin-top: 24px; display:flex; gap:12px; flex-wrap:wrap;">
                <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-primary">Explore Our Menu</a>
                <a href="<?= e(app_url('contact.php')) ?>" class="btn btn-outline">Get in Touch</a>
            </div>
        </div>
    </div>
</section>

<section class="section section-cream">
    <div class="container">
        <div class="section-header-center">
            <span class="eyebrow">Our Values</span>
            <h2 class="section-title">Why Diners Choose Spice Garden</h2>
        </div>

        <div class="testimonial-grid">
            <div class="testimonial-card">
                <div class="category-icon" style="margin-bottom: 16px;"><i class="fa-solid fa-mortar-pestle"></i></div>
                <h3>Authentic Spices</h3>
                <p style="font-style: normal; margin-bottom: 0;">We roast and grind our signature curry and kottu spice blends in-house for deep aroma without artificial flavour enhancers.</p>
            </div>
            <div class="testimonial-card">
                <div class="category-icon" style="margin-bottom: 16px;"><i class="fa-solid fa-shield-heart"></i></div>
                <h3>Uncompromising Hygiene</h3>
                <p style="font-style: normal; margin-bottom: 0;">Our open-standard kitchen follows strict temperature control, food-safe packaging, and tamper-evident delivery seals.</p>
            </div>
            <div class="testimonial-card">
                <div class="category-icon" style="margin-bottom: 16px;"><i class="fa-solid fa-truck-fast"></i></div>
                <h3>Transparent Order Tracking</h3>
                <p style="font-style: normal; margin-bottom: 0;">Follow your meal through every stage — Confirmed, Preparing, Ready, Out for Delivery, and Delivered — right from your dashboard.</p>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

