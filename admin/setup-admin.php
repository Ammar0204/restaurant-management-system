<?php
/**
 * Spice Garden — One-Time Local Initial Administrator Setup (/admin/setup-admin.php)
 *
 * SECURITY SAFEGUARDS:
 * 1. Only accessible from localhost (127.0.0.1 / ::1).
 * 2. Permanently locks itself as soon as ONE admin exists in `admins`.
 * 3. Hashes the password using PHP password_hash() (never stores plain text).
 * 4. Delete or rename this file immediately after creating your first admin!
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

$remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
$isLocalhost = in_array($remoteAddr, ['127.0.0.1', '::1', 'localhost'], true);

if (!$isLocalhost) {
    http_response_code(403);
    exit('403 Forbidden: Initial admin setup can only be run on localhost.');
}

$pdo = get_db();
$adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();

$errors = [];
$form = [
    'full_name' => '',
    'username'  => 'admin',
    'email'     => '',
];

if ($adminCount === 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('admin/setup-admin.php');

    $form['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $form['username']  = strtolower(trim((string) ($_POST['username'] ?? '')));
    $form['email']     = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password          = (string) ($_POST['password'] ?? '');
    $confirmPassword   = (string) ($_POST['confirm_password'] ?? '');

    if (mb_strlen($form['full_name']) < 2 || mb_strlen($form['full_name']) > 100) {
        $errors[] = 'Full name must be 2–100 characters.';
    }
    if (!preg_match('/^[a-z0-9_]{3,30}$/', $form['username'])) {
        $errors[] = 'Username must be 3–30 lowercase letters, numbers, or underscores.';
    }
    if (!is_valid_email($form['email'])) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and Confirm Password do not match.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO admins (full_name, username, email, password_hash, role, is_active)
             VALUES (:full_name, :username, :email, :password_hash, :role, 1)'
        );
        $stmt->execute([
            ':full_name'     => $form['full_name'],
            ':username'      => $form['username'],
            ':email'         => $form['email'],
            ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ':role'          => 'super_admin',
        ]);

        set_flash('success', 'Initial Super Admin created! Please DELETE admin/setup-admin.php now, then sign in below.');
        redirect('admin/login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Initial Admin Setup | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-auth-page">
    <div class="admin-auth-card" style="max-width:480px;">
        <div style="text-align:center; margin-bottom:22px;">
            <div class="brand-mark" style="margin:0 auto 12px; width:54px; height:54px; font-size:1.5rem;">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <h1 style="font-size:1.75rem; margin-bottom:6px;">Initial Admin Setup</h1>
            <p style="color:var(--text-muted); font-size:0.9rem; margin:0;">One-time local setup for Spice Garden Admin Panel</p>
        </div>

        <?php if ($adminCount > 0): ?>
            <div class="alert alert-warning">
                <i class="fa-solid fa-lock"></i>
                <span>An administrator account already exists. This setup tool is now permanently disabled. Please delete <code>admin/setup-admin.php</code> for best security.</span>
            </div>
            <a href="<?= e(app_url('admin/login.php')) ?>" class="btn btn-primary btn-block">Go to Admin Login</a>
        <?php else: ?>
            <div class="alert alert-info" style="font-size:0.85rem;">
                <i class="fa-solid fa-circle-info"></i>
                <span>Create your first Super Admin account. Your password will be securely hashed with <code>password_hash()</code>. Delete this file after setup.</span>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <div><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(app_url('admin/setup-admin.php')) ?>">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="setupName" class="form-label">Full Name *</label>
                    <input type="text" id="setupName" name="full_name" class="form-control" required
                           value="<?= e($form['full_name']) ?>" placeholder="e.g., Ammar Admin">
                </div>

                <div class="form-group">
                    <label for="setupUser" class="form-label">Admin Username *</label>
                    <input type="text" id="setupUser" name="username" class="form-control" required
                           value="<?= e($form['username']) ?>" placeholder="e.g., admin">
                </div>

                <div class="form-group">
                    <label for="setupEmail" class="form-label">Email Address *</label>
                    <input type="email" id="setupEmail" name="email" class="form-control" required
                           value="<?= e($form['email']) ?>" placeholder="admin@spicegarden.lk">
                </div>

                <div class="form-group">
                    <label for="setupPass" class="form-label">Strong Password *</label>
                    <input type="password" id="setupPass" name="password" class="form-control" required minlength="8" placeholder="Minimum 8 characters">
                </div>

                <div class="form-group">
                    <label for="setupConfirm" class="form-label">Confirm Password *</label>
                    <input type="password" id="setupConfirm" name="confirm_password" class="form-control" required minlength="8">
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">
                    <i class="fa-solid fa-user-shield"></i> Create First Administrator
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>

