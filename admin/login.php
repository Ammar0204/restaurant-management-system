<?php
/**
 * Spice Garden — Admin Login (/admin/login.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

if (is_admin_logged_in()) {
    redirect('admin/dashboard.php');
}

$pdo = get_db();
$error = '';
$username = '';
$adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('admin/login.php');

    $username = strtolower(trim((string) ($_POST['username'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, full_name, username, email, password_hash, role, is_active
             FROM admins
             WHERE username = :username
             LIMIT 1'
        );
        $stmt->execute([':username' => $username]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            $error = 'Invalid administrator username or password.';
        } elseif ((int) $admin['is_active'] !== 1) {
            $error = 'This administrator account is currently inactive.';
        } else {
            // Update last login timestamp
            $upd = $pdo->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = :id');
            $upd->execute([':id' => (int) $admin['id']]);

            login_admin($admin);
            set_flash('success', 'Welcome to the Spice Garden Admin Panel, ' . $admin['full_name'] . '.');
            redirect('admin/dashboard.php');
        }
    }
}

$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-auth-page">
    <div class="admin-auth-card">
        <div style="text-align:center; margin-bottom:24px;">
            <div class="brand-mark" style="margin:0 auto 14px; width:56px; height:56px; font-size:1.5rem;">
                <i class="fa-solid fa-leaf"></i>
            </div>
            <h1 style="font-size:1.8rem; margin-bottom:4px;">SPICE GARDEN</h1>
            <p style="color:var(--text-muted); font-size:0.9rem; margin:0;">Administrator Management Portal</p>
        </div>

        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <i class="fa-solid fa-circle-info"></i>
                <span><?= e($flash['message']) ?></span>
            </div>
        <?php endforeach; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($adminCount === 0): ?>
            <div class="alert alert-warning" style="font-size:0.86rem;">
                <i class="fa-solid fa-user-shield"></i>
                <div>
                    No administrator account exists yet.
                    <a href="<?= e(app_url('admin/setup-admin.php')) ?>" style="font-weight:700; text-decoration:underline;">Run One-Time Initial Setup</a>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= e(app_url('admin/login.php')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="adminUsername" class="form-label">Username</label>
                <input type="text" id="adminUsername" name="username" class="form-control" required
                       value="<?= e($username) ?>" placeholder="Enter admin username" autocomplete="username">
            </div>

            <div class="form-group">
                <label for="adminPassword" class="form-label">Password</label>
                <input type="password" id="adminPassword" name="password" class="form-control" required
                       placeholder="Enter password" autocomplete="current-password">
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block">
                <i class="fa-solid fa-lock-open"></i> Sign In to Dashboard
            </button>
        </form>

        <div style="text-align:center; margin-top:20px; font-size:0.88rem;">
            <a href="<?= e(app_url('index.php')) ?>" style="color:var(--text-muted);">
                <i class="fa-solid fa-arrow-left"></i> Return to Customer Website
            </a>
        </div>
    </div>
</body>
</html>

