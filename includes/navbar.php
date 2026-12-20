<?php
/**
 * Responsive Customer Navigation Bar
 */

declare(strict_types=1);

$cartCount = get_cart_count();
$loggedInCustomer = is_customer_logged_in();
$customerName = $_SESSION['customer_name'] ?? 'Account';
$firstName = explode(' ', trim((string) $customerName))[0];
?>
<header class="site-header" id="siteHeader">
    <div class="top-announcement">
        <div class="container top-announcement-inner">
            <span><i class="fa-solid fa-motorcycle"></i> Free island-style Colombo delivery on orders over <?= e(format_lkr(FREE_DELIVERY_THRESHOLD_LKR)) ?></span>
            <span class="hide-mobile"><i class="fa-solid fa-clock"></i> Open Daily: 10:30 AM – 11:00 PM &nbsp;|&nbsp; <i class="fa-solid fa-phone"></i> +94 11 268 4500</span>
        </div>
    </div>

    <nav class="navbar container" aria-label="Primary Navigation">
        <a href="<?= e(app_url('index.php')) ?>" class="brand-logo">
            <span class="brand-mark"><i class="fa-solid fa-leaf"></i></span>
            <span class="brand-text">
                <strong>SPICE GARDEN</strong>
                <small>Kitchen &amp; Dining</small>
            </span>
        </a>

        <ul class="nav-links" id="navLinks">
            <li><a href="<?= e(app_url('index.php')) ?>" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Home</a></li>
            <li><a href="<?= e(app_url('menu.php')) ?>" class="<?= $activeNav === 'menu' ? 'active' : '' ?>">Food Menu</a></li>
            <li><a href="<?= e(app_url('about.php')) ?>" class="<?= $activeNav === 'about' ? 'active' : '' ?>">About Us</a></li>
            <li><a href="<?= e(app_url('contact.php')) ?>" class="<?= $activeNav === 'contact' ? 'active' : '' ?>">Contact</a></li>
            <?php if ($loggedInCustomer): ?>
                <li class="mobile-only"><a href="<?= e(app_url('customer/dashboard.php')) ?>">My Dashboard</a></li>
                <li class="mobile-only"><a href="<?= e(app_url('customer/orders.php')) ?>">My Orders</a></li>
                <li class="mobile-only">
                    <form action="<?= e(app_url('auth/logout.php')) ?>" method="POST" style="display:inline;">
                        <?= csrf_field() ?>
                        <button type="submit" class="nav-logout-link">Sign Out</button>
                    </form>
                </li>
            <?php else: ?>
                <li class="mobile-only"><a href="<?= e(app_url('auth/login.php')) ?>">Sign In</a></li>
                <li class="mobile-only"><a href="<?= e(app_url('auth/register.php')) ?>">Create Account</a></li>
            <?php endif; ?>
        </ul>

        <div class="nav-actions">
            <a href="<?= e(app_url('cart.php')) ?>" class="cart-nav-btn <?= $activeNav === 'cart' ? 'active' : '' ?>" aria-label="Shopping Cart">
                <i class="fa-solid fa-bag-shopping"></i>
                <span class="cart-label">Cart</span>
                <span class="cart-badge" id="navCartCount"><?= $cartCount ?></span>
            </a>

            <?php if ($loggedInCustomer): ?>
                <div class="nav-user-dropdown">
                    <a href="<?= e(app_url('customer/dashboard.php')) ?>" class="btn btn-outline btn-sm <?= $activeNav === 'account' ? 'active' : '' ?>">
                        <i class="fa-regular fa-user"></i> <?= e($firstName) ?>
                    </a>
                </div>
                <form action="<?= e(app_url('auth/logout.php')) ?>" method="POST" class="hide-mobile" style="margin:0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm" title="Sign Out">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </button>
                </form>
            <?php else: ?>
                <a href="<?= e(app_url('auth/login.php')) ?>" class="btn btn-outline btn-sm hide-mobile">Sign In</a>
                <a href="<?= e(app_url('auth/register.php')) ?>" class="btn btn-primary btn-sm hide-mobile">Join Us</a>
            <?php endif; ?>

            <button type="button" class="nav-toggle" id="navToggle" aria-label="Toggle navigation menu" aria-expanded="false">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>
    </nav>
</header>

