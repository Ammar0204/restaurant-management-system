<?php
/**
 * Spice Garden — Customer Login (/auth/login.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

if (is_customer_logged_in()) {
    redirect('customer/dashboard.php');
}

$pdo = get_db();
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('auth/login.php');

    $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter both your email address and password.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, password_hash, is_active
             FROM customers
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $customer = $stmt->fetch();

        if (!$customer || !password_verify($password, $customer['password_hash'])) {
            $error = 'Invalid email address or password. Please try again.';
        } elseif ((int) $customer['is_active'] !== 1) {
            $error = 'Your account has been deactivated. Please contact Spice Garden support.';
        } else {
            login_customer($customer);
            set_flash('success', 'Welcome back, ' . $customer['full_name'] . '!');

            $next = $_SESSION['redirect_after_login'] ?? '';
            unset($_SESSION['redirect_after_login']);
            if (is_string($next) && $next !== '' && !str_contains($next, '://') && !str_starts_with($next, '//')) {
                redirect($next);
            }
            redirect('customer/dashboard.php');
        }
    }
}

$pageTitle = 'Sign In';
$activeNav = 'account';
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="auth-wrapper card">
            <div style="text-align:center; margin-bottom:24px;">
                <span class="eyebrow"><i class="fa-solid fa-leaf"></i> Customer Portal</span>
                <h1 style="font-size:1.9rem; margin-bottom:6px;">Welcome Back</h1>
                <p style="color:var(--text-muted); font-size:0.93rem; margin:0;">Sign in to place orders, manage your profile, and track deliveries.</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(app_url('auth/login.php')) ?>" novalidate>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="loginEmail" class="form-label">Email Address</label>
                    <input type="email" id="loginEmail" name="email" class="form-control" required
                           value="<?= e($email) ?>" placeholder="you@example.com">
                </div>

                <div class="form-group">
                    <label for="loginPassword" class="form-label">Password</label>
                    <input type="password" id="loginPassword" name="password" class="form-control" required placeholder="Enter your password">
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">
                    <i class="fa-solid fa-right-to-bracket"></i> Sign In
                </button>
            </form>

            <p style="text-align:center; margin:20px 0 0; font-size:0.92rem; color:var(--text-muted);">
                New to Spice Garden? <a href="<?= e(app_url('auth/register.php')) ?>" style="font-weight:700;">Create an Account</a>
            </p>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

