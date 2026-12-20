<?php
/**
 * Spice Garden — Checkout Page
 *
 * Security & Integrity:
 * - Requires authenticated customer session.
 * - Verifies CSRF token.
 * - Re-calculates all item prices and totals directly from MySQL `menu_items`.
 * - Wraps order creation (`orders`, `order_items`, `payments`) inside a PDO transaction.
 * - Uses Cash on Delivery clearly marked as `unpaid` until payment is collected.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$customer = require_customer_login('checkout.php');
$pdo = get_db();
$cart = calculate_cart_summary($pdo);

if (empty($cart['items'])) {
    set_flash('warning', 'Your shopping cart is empty. Please add items before checking out.');
    redirect('menu.php');
}

$errors = [];
$form = [
    'customer_name'        => $customer['full_name'],
    'contact_phone'        => $customer['phone'],
    'delivery_address'     => trim(($customer['address'] ?? '') . ($customer['city'] ? ', ' . $customer['city'] : ''), ', '),
    'special_instructions' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('checkout.php');

    $form['customer_name']        = trim((string) ($_POST['customer_name'] ?? ''));
    $form['contact_phone']        = trim((string) ($_POST['contact_phone'] ?? ''));
    $form['delivery_address']     = trim((string) ($_POST['delivery_address'] ?? ''));
    $form['special_instructions'] = trim((string) ($_POST['special_instructions'] ?? ''));

    if (mb_strlen($form['customer_name']) < 2 || mb_strlen($form['customer_name']) > 100) {
        $errors[] = 'Please enter a valid recipient name (2–100 characters).';
    }
    if (!is_valid_phone($form['contact_phone'])) {
        $errors[] = 'Please enter a valid contact phone number (e.g., 0771234567).';
    }
    if (mb_strlen($form['delivery_address']) < 8 || mb_strlen($form['delivery_address']) > 500) {
        $errors[] = 'Please provide a complete delivery address (at least 8 characters).';
    }
    if (mb_strlen($form['special_instructions']) > 500) {
        $errors[] = 'Special instructions must be under 500 characters.';
    }

    // Re-validate cart against DB right before inserting
    $freshCart = calculate_cart_summary($pdo);
    if (empty($freshCart['items'])) {
        $errors[] = 'The items in your cart are no longer available. Please review our menu.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $orderNumber = generate_order_number($pdo);

            $orderStmt = $pdo->prepare(
                'INSERT INTO orders
                    (order_number, customer_id, customer_name, contact_phone, delivery_address,
                     special_instructions, subtotal, delivery_fee, total_amount, status)
                 VALUES
                    (:order_number, :customer_id, :customer_name, :contact_phone, :delivery_address,
                     :special_instructions, :subtotal, :delivery_fee, :total_amount, :status)'
            );
            $orderStmt->execute([
                ':order_number'         => $orderNumber,
                ':customer_id'          => (int) $customer['id'],
                ':customer_name'        => $form['customer_name'],
                ':contact_phone'        => $form['contact_phone'],
                ':delivery_address'     => $form['delivery_address'],
                ':special_instructions' => $form['special_instructions'] !== '' ? $form['special_instructions'] : null,
                ':subtotal'             => $freshCart['subtotal'],
                ':delivery_fee'         => $freshCart['delivery_fee'],
                ':total_amount'         => $freshCart['total'],
                ':status'               => 'pending',
            ]);

            $orderId = (int) $pdo->lastInsertId();

            // Insert each line item with authoritative DB snapshot price
            $itemStmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, menu_item_id, item_name, unit_price, quantity, line_total)
                 VALUES (:order_id, :menu_item_id, :item_name, :unit_price, :quantity, :line_total)'
            );
            foreach ($freshCart['items'] as $item) {
                $itemStmt->execute([
                    ':order_id'     => $orderId,
                    ':menu_item_id' => $item['id'],
                    ':item_name'    => $item['name'],
                    ':unit_price'   => $item['unit_price'],
                    ':quantity'     => $item['quantity'],
                    ':line_total'   => $item['line_total'],
                ]);
            }

            // Record Cash on Delivery payment clearly marked as UNPAID
            $payStmt = $pdo->prepare(
                'INSERT INTO payments (order_id, payment_method, payment_status, amount, notes)
                 VALUES (:order_id, :method, :status, :amount, :notes)'
            );
            $payStmt->execute([
                ':order_id' => $orderId,
                ':method'   => 'cash_on_delivery',
                ':status'   => 'unpaid',
                ':amount'   => $freshCart['total'],
                ':notes'    => 'Cash on Delivery — unpaid until collected by rider.',
            ]);

            $pdo->commit();

            // Clear cart only after transaction commits successfully
            $_SESSION['cart'] = [];
            set_flash('success', 'Order ' . $orderNumber . ' has been placed successfully!');
            redirect('order-success.php?order=' . urlencode($orderNumber));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[Spice Garden Checkout Error] ' . $e->getMessage());
            $errors[] = 'We could not complete your order due to a temporary server issue. Please try again.';
        }
    }
}

$pageTitle = 'Checkout';
$activeNav = 'cart';
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(app_url('index.php')) ?>">Home</a>
            <span>/</span>
            <a href="<?= e(app_url('cart.php')) ?>">Cart</a>
            <span>/</span>
            <span>Checkout</span>
        </div>
        <h1>Complete Your Order</h1>
        <p>Confirm your delivery information and review your Spice Garden order summary.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div>
                    <?php foreach ($errors as $err): ?>
                        <div><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="two-col-layout">
            <div class="card">
                <h2 style="font-size:1.4rem; margin-bottom:20px;">
                    <i class="fa-solid fa-location-dot" style="color:var(--primary);"></i> Delivery Details
                </h2>

                <form method="POST" action="<?= e(app_url('checkout.php')) ?>" novalidate>
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label for="customerName" class="form-label">Recipient Full Name *</label>
                        <input type="text" id="customerName" name="customer_name" class="form-control" required
                               value="<?= e($form['customer_name']) ?>" placeholder="Full name">
                    </div>

                    <div class="form-group">
                        <label for="contactPhone" class="form-label">Contact Phone Number *</label>
                        <input type="tel" id="contactPhone" name="contact_phone" class="form-control" required
                               value="<?= e($form['contact_phone']) ?>" placeholder="e.g., 077 123 4567">
                        <div class="form-hint">Our delivery rider will call this number upon arrival.</div>
                    </div>

                    <div class="form-group">
                        <label for="deliveryAddress" class="form-label">Delivery Address *</label>
                        <textarea id="deliveryAddress" name="delivery_address" class="form-control" rows="3" required
                                  placeholder="House/Apartment No, Street Name, Town/Suburb, Landmark"><?= e($form['delivery_address']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="specialInstructions" class="form-label">Additional Instructions (Optional)</label>
                        <textarea id="specialInstructions" name="special_instructions" class="form-control" rows="2"
                                  placeholder="Spice level preference, gate code, cutlery needed, etc."><?= e($form['special_instructions']) ?></textarea>
                    </div>

                    <div class="card card-cream" style="padding:18px 20px; margin-bottom:24px;">
                        <h3 style="font-size:1.05rem; margin-bottom:8px;">
                            <i class="fa-solid fa-money-bill-wave" style="color:var(--primary);"></i> Payment Method
                        </h3>
                        <label style="display:flex; align-items:flex-start; gap:10px; cursor:pointer;">
                            <input type="radio" name="payment_method" value="cash_on_delivery" checked style="margin-top:4px;">
                            <div>
                                <strong>Cash on Delivery (LKR)</strong>
                                <div style="font-size:0.84rem; color:var(--text-muted);">
                                    No online payment required now. Your order will be recorded as <strong>Unpaid (Cash on Delivery)</strong> until cash is collected upon delivery.
                                </div>
                            </div>
                        </label>
                    </div>

                    <div style="display:flex; gap:12px; flex-wrap:wrap;">
                        <a href="<?= e(app_url('cart.php')) ?>" class="btn btn-outline">
                            <i class="fa-solid fa-arrow-left"></i> Edit Cart
                        </a>
                        <button type="submit" class="btn btn-primary btn-lg" style="flex:1;">
                            <i class="fa-solid fa-check-circle"></i> Confirm &amp; Place Order (<?= e(format_lkr($cart['total'])) ?>)
                        </button>
                    </div>
                </form>
            </div>

            <aside class="card card-cream">
                <h2 style="font-size:1.35rem; margin-bottom:16px;">Order Summary</h2>

                <div style="margin-bottom:18px;">
                    <?php foreach ($cart['items'] as $item): ?>
                        <div style="display:flex; justify-content:space-between; gap:12px; padding:10px 0; border-bottom:1px solid var(--border); font-size:0.92rem;">
                            <div>
                                <strong><?= e($item['name']) ?></strong>
                                <div style="font-size:0.8rem; color:var(--text-muted);">
                                    <?= (int) $item['quantity'] ?> &times; <?= e(format_lkr($item['unit_price'])) ?>
                                </div>
                            </div>
                            <strong style="white-space:nowrap;"><?= e(format_lkr($item['line_total'])) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong><?= e(format_lkr($cart['subtotal'])) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Delivery Fee</span>
                    <strong><?= $cart['delivery_fee'] > 0 ? e(format_lkr($cart['delivery_fee'])) : 'FREE' ?></strong>
                </div>
                <div class="summary-row summary-total">
                    <span>Total Payable on Delivery</span>
                    <span><?= e(format_lkr($cart['total'])) ?></span>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

