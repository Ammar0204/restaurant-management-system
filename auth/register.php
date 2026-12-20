<?php
/**
 * Spice Garden — Customer Registration (/auth/register.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

if (is_customer_logged_in()) {
    redirect('customer/dashboard.php');
}

$pdo = get_db();
$errors = [];
$form = [
    'full_name' => '',
    'email'     => '',
    'phone'     => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('auth/register.php');

    $form['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $form['email']     = strtolower(trim((string) ($_POST['email'] ?? '')));
    $form['phone']     = trim((string) ($_POST['phone'] ?? ''));
    $password          = (string) ($_POST['password'] ?? '');
    $confirmPassword   = (string) ($_POST['confirm_password'] ?? '');

    if (mb_strlen($form['full_name']) < 2 || mb_strlen($form['full_name']) > 100) {
        $errors[] = 'Full name must be between 2 and 100 characters.';
    }
    if (!is_valid_email($form['email'])) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!is_valid_phone($form['phone'])) {
        $errors[] = 'Please enter a valid phone number (9–15 digits, e.g., 0771234567).';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and Confirm Password do not match.';
    }

    if (empty($errors)) {
        // Check for duplicate email address
        $check = $pdo->prepare('SELECT id FROM customers WHERE email = :email LIMIT 1');
        $check->execute([':email' => $form['email']]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email address already exists. Please sign in instead.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $insert = $pdo->prepare(
                'INSERT INTO customers (full_name, email, phone, password_hash)
                 VALUES (:full_name, :email, :phone, :password_hash)'
            );
            $insert->execute([
                ':full_name'     => $form['full_name'],
                ':email'         => $form['email'],
                ':phone'         => $form['phone'],
                ':password_hash' => $hash,
            ]);

            set_flash('success', 'Registration successful! Welcome to Spice Garden — please sign in with your new account.');
            redirect('auth/login.php');
        }
    }
}

$pageTitle = 'Create Account';
$activeNav = 'account';
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="auth-wrapper card">
            <div style="text-align:center; margin-bottom:24px;">
                <span class="eyebrow"><i class="fa-solid fa-leaf"></i> Join Spice Garden</span>
                <h1 style="font-size:1.9rem; margin-bottom:6px;">Create Your Account</h1>
                <p style="color:var(--text-muted); font-size:0.93rem; margin:0;">Order faster, save your delivery address, and track every meal live.</p>
            </div>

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

            <form method="POST" action="<?= e(app_url('auth/register.php')) ?>" novalidate>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="regName" class="form-label">Full Name *</label>
                    <input type="text" id="regName" name="full_name" class="form-control" required
                           value="<?= e($form['full_name']) ?>" placeholder="e.g., Ammar Mohamed">
                </div>

                <div class="form-group">
                    <label for="regEmail" class="form-label">Email Address *</label>
                    <input type="email" id="regEmail" name="email" class="form-control" required
                           value="<?= e($form['email']) ?>" placeholder="you@example.com">
                </div>

                <div class="form-group">
                    <label for="regPhone" class="form-label">Phone Number *</label>
                    <input type="tel" id="regPhone" name="phone" class="form-control" required
                           value="<?= e($form['phone']) ?>" placeholder="077 123 4567">
                </div>

                <div class="form-group">
                    <label for="regPassword" class="form-label">Password *</label>
                    <input type="password" id="regPassword" name="password" class="form-control" required minlength="8" placeholder="At least 8 characters">
                </div>

                <div class="form-group">
                    <label for="regConfirm" class="form-label">Confirm Password *</label>
                    <input type="password" id="regConfirm" name="confirm_password" class="form-control" required minlength="8" placeholder="Re-enter your password">
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">
                    <i class="fa-solid fa-user-plus"></i> Create Account
                </button>
            </form>

            <p style="text-align:center; margin:20px 0 0; font-size:0.92rem; color:var(--text-muted);">
                Already have an account? <a href="<?= e(app_url('auth/login.php')) ?>" style="font-weight:700;">Sign In</a>
            </p>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

