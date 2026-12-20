<?php
/**
 * Spice Garden — Shopping Cart Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();
$cart = calculate_cart_summary($pdo);

foreach ($cart['removed_notices'] as $notice) {
    set_flash('warning', $notice);
}

$pageTitle = 'Shopping Cart';
$activeNav = 'cart';
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(app_url('index.php')) ?>">Home</a>
            <span>/</span>
            <span>Shopping Cart</span>
        </div>
        <h1>Your Shopping Cart</h1>
        <p>Review your freshly selected dishes before heading to checkout. All prices are validated live against our menu.</p>
    </div>
</section>

<section class="section">
    <div class="container" id="cartPageRoot">
        <?php if (empty($cart['items'])): ?>
            <div class="empty-state">
                <i class="fa-solid fa-bag-shopping"></i>
                <h2>Your Cart is Empty</h2>
                <p style="color: var(--text-muted); max-width:460px; margin: 0 auto 24px;">
                    Looks like you haven't added any Spice Garden dishes yet. Explore our Fried Rice, Kottu, Burgers, and Fresh Juices!
                </p>
                <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-utensils"></i> Browse Food Menu
                </a>
            </div>
        <?php else: ?>
            <div class="two-col-layout">
                <div class="card">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:14px; border-bottom:1px solid var(--border);">
                        <h2 style="margin:0; font-size:1.35rem;">
                            Selected Dishes (<span id="cartItemsCount"><?= (int) $cart['item_count'] ?></span>)
                        </h2>
                        <button type="button" class="btn btn-ghost btn-sm js-cart-clear" style="color:var(--danger);">
                            <i class="fa-regular fa-trash-can"></i> Clear Cart
                        </button>
                    </div>

                    <?php foreach ($cart['items'] as $item): ?>
                        <div class="cart-item" data-item-id="<?= (int) $item['id'] ?>">
                            <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['name']) ?>" class="cart-thumb">

                            <div>
                                <div style="font-size:0.78rem; color:var(--text-muted); text-transform:uppercase; font-weight:700;">
                                    <?= e($item['category_name']) ?>
                                </div>
                                <a href="<?= e(app_url('food-details.php?id=' . (int) $item['id'])) ?>" style="font-weight:700; font-size:1.05rem; color:var(--text);">
                                    <?= e($item['name']) ?>
                                </a>
                                <div style="font-size:0.88rem; color:var(--primary); font-weight:600; margin-top:2px;">
                                    <?= e(format_lkr($item['unit_price'])) ?> each
                                </div>
                            </div>

                            <div class="qty-control">
                                <button type="button" class="qty-btn js-cart-qty-btn" data-delta="-1" aria-label="Decrease quantity">&minus;</button>
                                <input type="number" class="qty-input js-cart-qty-input" value="<?= (int) $item['quantity'] ?>" min="1" max="50" readonly>
                                <button type="button" class="qty-btn js-cart-qty-btn" data-delta="1" aria-label="Increase quantity">+</button>
                            </div>

                            <div style="text-align:right; min-width:120px;">
                                <div class="js-cart-line-total" style="font-weight:800; color:var(--text); margin-bottom:6px;">
                                    <?= e(format_lkr($item['line_total'])) ?>
                                </div>
                                <button type="button" class="btn btn-ghost btn-sm js-cart-remove" style="color:var(--danger); padding:4px 8px;">
                                    <i class="fa-solid fa-xmark"></i> Remove
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div style="margin-top:22px;">
                        <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-outline btn-sm">
                            <i class="fa-solid fa-arrow-left"></i> Continue Shopping
                        </a>
                    </div>
                </div>

                <aside class="card card-cream">
                    <h2 style="font-size:1.35rem; margin-bottom:16px;">Order Summary</h2>

                    <?php if ($cart['free_delivery']): ?>
                        <div id="cartDeliveryNotice" class="alert alert-success" style="font-size:0.85rem; padding:10px 14px;" data-threshold="<?= e(FREE_DELIVERY_THRESHOLD_LKR) ?>">
                            <i class="fa-solid fa-truck-fast"></i>
                            <span>You unlocked <strong>FREE Delivery</strong> on this order!</span>
                        </div>
                    <?php else: ?>
                        <?php $remaining = max(0, FREE_DELIVERY_THRESHOLD_LKR - $cart['subtotal']); ?>
                        <div id="cartDeliveryNotice" class="alert alert-info" style="font-size:0.85rem; padding:10px 14px;" data-threshold="<?= e(FREE_DELIVERY_THRESHOLD_LKR) ?>">
                            <i class="fa-solid fa-circle-info"></i>
                            <span>Add <strong><?= e(format_lkr($remaining)) ?></strong> more for FREE Colombo delivery!</span>
                        </div>
                    <?php endif; ?>

                    <div class="summary-row">
                        <span>Subtotal</span>
                        <strong id="cartSubtotal"><?= e(format_lkr($cart['subtotal'])) ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Delivery Fee</span>
                        <strong id="cartDeliveryFee"><?= $cart['delivery_fee'] > 0 ? e(format_lkr($cart['delivery_fee'])) : 'FREE' ?></strong>
                    </div>
                    <div class="summary-row summary-total">
                        <span>Total</span>
                        <span id="cartGrandTotal"><?= e(format_lkr($cart['total'])) ?></span>
                    </div>

                    <p style="font-size:0.82rem; color:var(--text-muted); margin: 14px 0 20px;">
                        <i class="fa-solid fa-money-bill-wave" style="color:var(--primary);"></i>
                        Payment Method: <strong>Cash on Delivery</strong> (Unpaid until collected upon delivery).
                    </p>

                    <a href="<?= e(app_url('checkout.php')) ?>" class="btn btn-primary btn-lg btn-block">
                        Proceed to Checkout <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

