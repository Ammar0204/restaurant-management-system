<?php
/**
 * Customer Website Footer + Global Toast & Confirmation Dialog + JS Scripts
 */

declare(strict_types=1);
?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a href="<?= e(app_url('index.php')) ?>" class="brand-logo brand-logo-light">
                <span class="brand-mark"><i class="fa-solid fa-leaf"></i></span>
                <span class="brand-text">
                    <strong>SPICE GARDEN</strong>
                    <small>Kitchen &amp; Dining</small>
                </span>
            </a>
            <p class="footer-desc">
                Crafting unforgettable Sri Lankan Fried Rice, sizzling Kottu, gourmet burgers, and freshly pressed tropical juices using locally sourced Ceylon spices.
            </p>
            <div class="footer-socials">
                <a href="<?= e(app_url('contact.php')) ?>" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="<?= e(app_url('contact.php')) ?>" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                <a href="<?= e(app_url('contact.php')) ?>" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
            </div>
        </div>

        <div class="footer-col">
            <h4>Quick Links</h4>
            <ul>
                <li><a href="<?= e(app_url('index.php')) ?>">Home</a></li>
                <li><a href="<?= e(app_url('menu.php')) ?>">Explore Menu</a></li>
                <li><a href="<?= e(app_url('about.php')) ?>">Our Story</a></li>
                <li><a href="<?= e(app_url('contact.php')) ?>">Contact Us</a></li>
                <li><a href="<?= e(app_url('cart.php')) ?>">Shopping Cart</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Customer Portal</h4>
            <ul>
                <?php if (is_customer_logged_in()): ?>
                    <li><a href="<?= e(app_url('customer/dashboard.php')) ?>">My Dashboard</a></li>
                    <li><a href="<?= e(app_url('customer/orders.php')) ?>">Track Orders</a></li>
                    <li><a href="<?= e(app_url('customer/profile.php')) ?>">Profile Settings</a></li>
                <?php else: ?>
                    <li><a href="<?= e(app_url('auth/login.php')) ?>">Customer Sign In</a></li>
                    <li><a href="<?= e(app_url('auth/register.php')) ?>">Create Account</a></li>
                <?php endif; ?>
                <li><a href="<?= e(app_url('admin/login.php')) ?>">Staff &amp; Admin Portal</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Visit &amp; Contact</h4>
            <ul class="footer-contact">
                <li><i class="fa-solid fa-location-dot"></i> No. 48, Galle Road, Colombo 03, Sri Lanka</li>
                <li><i class="fa-solid fa-phone"></i> +94 11 268 4500 / +94 77 450 8822</li>
                <li><i class="fa-solid fa-envelope"></i> hello@spicegarden.lk</li>
                <li><i class="fa-solid fa-clock"></i> Daily: 10:30 AM – 11:00 PM</li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <p>&copy; <?= date('Y') ?> Spice Garden Restaurant. All rights reserved.</p>
            <p>Cash on Delivery available across Colombo &amp; Suburbs &bull; Prices in LKR</p>
        </div>
    </div>
</footer>

<!-- Live Toast Notification Container -->
<div id="toastContainer" class="toast-container" aria-live="polite" aria-atomic="true"></div>

<!-- Reusable Confirmation Dialog Modal -->
<div id="confirmModal" class="modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle">
    <div class="modal-card">
        <div class="modal-icon"><i class="fa-solid fa-circle-question"></i></div>
        <h3 id="confirmModalTitle">Confirm Action</h3>
        <p id="confirmModalMessage">Are you sure you want to continue?</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-outline" id="confirmCancelBtn">Cancel</button>
            <button type="button" class="btn btn-primary" id="confirmProceedBtn">Confirm</button>
        </div>
    </div>
</div>

<script src="<?= e(app_url('assets/js/app.js')) ?>"></script>
<script src="<?= e(app_url('assets/js/cart.js')) ?>"></script>
</body>
</html>

