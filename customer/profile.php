<?php
/**
 * Spice Garden — Customer Profile Editing & Password Update (/customer/profile.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

$customer = require_customer_login('customer/profile.php');
$pdo = get_db();

$profileErrors = [];
$passwordErrors = [];

$form = [
    'full_name' => $customer['full_name'],
    'phone'     => $customer['phone'],
    'address'   => $customer['address'] ?? '',
    'city'      => $customer['city'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('customer/profile.php');
    $action = (string) ($_POST['action'] ?? 'update_profile');

    if ($action === 'update_profile') {
        $form['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
        $form['phone']     = trim((string) ($_POST['phone'] ?? ''));
        $form['address']   = trim((string) ($_POST['address'] ?? ''));
        $form['city']      = trim((string) ($_POST['city'] ?? ''));

        if (mb_strlen($form['full_name']) < 2 || mb_strlen($form['full_name']) > 100) {
            $profileErrors[] = 'Full name must be between 2 and 100 characters.';
        }
        if (!is_valid_phone($form['phone'])) {
            $profileErrors[] = 'Please enter a valid phone number.';
        }
        if (mb_strlen($form['city']) > 80) {
            $profileErrors[] = 'City name must be under 80 characters.';
        }

        if (empty($profileErrors)) {
            $stmt = $pdo->prepare(
                'UPDATE customers
                 SET full_name = :full_name, phone = :phone, address = :address, city = :city
                 WHERE id = :id'
            );
            $stmt->execute([
                ':full_name' => $form['full_name'],
                ':phone'     => $form['phone'],
                ':address'   => $form['address'] !== '' ? $form['address'] : null,
                ':city'      => $form['city'] !== '' ? $form['city'] : null,
                ':id'        => (int) $customer['id'],
            ]);

            $_SESSION['customer_name'] = $form['full_name'];
            set_flash('success', 'Your profile details have been updated.');
            redirect('customer/profile.php');
        }
    } elseif ($action === 'change_password') {
        $currentPwd = (string) ($_POST['current_password'] ?? '');
        $newPwd     = (string) ($_POST['new_password'] ?? '');
        $confirmPwd = (string) ($_POST['confirm_password'] ?? '');

        $pwdStmt = $pdo->prepare('SELECT password_hash FROM customers WHERE id = :id LIMIT 1');
        $pwdStmt->execute([':id' => (int) $customer['id']]);
        $row = $pwdStmt->fetch();

        if (!$row || !password_verify($currentPwd, $row['password_hash'])) {
            $passwordErrors[] = 'Your current password is incorrect.';
        }
        if (strlen($newPwd) < 8) {
            $passwordErrors[] = 'New password must be at least 8 characters long.';
        }
        if ($newPwd !== $confirmPwd) {
            $passwordErrors[] = 'New password and confirmation do not match.';
        }

        if (empty($passwordErrors)) {
            $update = $pdo->prepare('UPDATE customers SET password_hash = :hash WHERE id = :id');
            $update->execute([
                ':hash' => password_hash($newPwd, PASSWORD_DEFAULT),
                ':id'   => (int) $customer['id'],
            ]);
            session_regenerate_id(true);
            set_flash('success', 'Your password has been changed securely.');
            redirect('customer/profile.php');
        }
    }
}

$pageTitle = 'Edit Profile';
$activeNav = 'account';
$customerNav = 'profile';
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(app_url('customer/dashboard.php')) ?>">Dashboard</a>
            <span>/</span>
            <span>Edit Profile</span>
        </div>
        <h1>Account &amp; Profile Settings</h1>
        <p>Keep your contact phone, default Colombo delivery address, and password up to date.</p>
    </div>
</section>

<section class="section">
    <div class="container portal-layout">
        <?php require __DIR__ . '/sidebar.php'; ?>

        <div>
            <div class="card" style="margin-bottom:24px;">
                <h2 style="font-size:1.35rem; margin-bottom:18px;">Profile Information</h2>

                <?php if (!empty($profileErrors)): ?>
                    <div class="alert alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <div><?php foreach ($profileErrors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= e(app_url('customer/profile.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                        <div class="form-group">
                            <label for="profName" class="form-label">Full Name *</label>
                            <input type="text" id="profName" name="full_name" class="form-control" required value="<?= e($form['full_name']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" value="<?= e($customer['email']) ?>" disabled>
                            <div class="form-hint">Email address cannot be changed.</div>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                        <div class="form-group">
                            <label for="profPhone" class="form-label">Phone Number *</label>
                            <input type="tel" id="profPhone" name="phone" class="form-control" required value="<?= e($form['phone']) ?>">
                        </div>
                        <div class="form-group">
                            <label for="profCity" class="form-label">City / Suburb</label>
                            <input type="text" id="profCity" name="city" class="form-control" value="<?= e($form['city']) ?>" placeholder="e.g., Colombo 03, Dehiwala">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="profAddress" class="form-label">Default Delivery Address</label>
                        <textarea id="profAddress" name="address" class="form-control" rows="3" placeholder="Street address, apartment number, landmark"><?= e($form['address']) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Save Profile Changes
                    </button>
                </form>
            </div>

            <div class="card">
                <h2 style="font-size:1.35rem; margin-bottom:18px;">Change Password</h2>

                <?php if (!empty($passwordErrors)): ?>
                    <div class="alert alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <div><?php foreach ($passwordErrors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= e(app_url('customer/profile.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_password">

                    <div class="form-group">
                        <label for="curPwd" class="form-label">Current Password *</label>
                        <input type="password" id="curPwd" name="current_password" class="form-control" required>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                        <div class="form-group">
                            <label for="newPwd" class="form-label">New Password *</label>
                            <input type="password" id="newPwd" name="new_password" class="form-control" required minlength="8">
                        </div>
                        <div class="form-group">
                            <label for="confPwd" class="form-label">Confirm New Password *</label>
                            <input type="password" id="confPwd" name="confirm_password" class="form-control" required minlength="8">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-outline">
                        <i class="fa-solid fa-key"></i> Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

