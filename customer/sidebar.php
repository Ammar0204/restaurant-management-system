<?php
/**
 * Reusable Customer Portal Sidebar
 * Expected: $customer (array), $customerNav (string: dashboard|orders|profile)
 */

declare(strict_types=1);

$initials = '';
foreach (explode(' ', trim((string) ($customer['full_name'] ?? 'SG'))) as $part) {
    if ($part !== '') {
        $initials .= strtoupper($part[0]);
    }
    if (strlen($initials) >= 2) break;
}
$customerNav = $customerNav ?? 'dashboard';
?>
<aside class="portal-sidebar">
    <div class="portal-user-box">
        <div class="portal-avatar"><?= e($initials ?: 'SG') ?></div>
        <div style="min-width:0;">
            <strong style="display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                <?= e($customer['full_name']) ?>
            </strong>
            <small style="color:var(--text-muted); display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                <?= e($customer['email']) ?>
            </small>
        </div>
    </div>

    <ul class="portal-nav">
        <li>
            <a href="<?= e(app_url('customer/dashboard.php')) ?>" class="<?= $customerNav === 'dashboard' ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="<?= e(app_url('customer/orders.php')) ?>" class="<?= $customerNav === 'orders' ? 'active' : '' ?>">
                <i class="fa-solid fa-receipt"></i> My Orders &amp; Tracking
            </a>
        </li>
        <li>
            <a href="<?= e(app_url('customer/profile.php')) ?>" class="<?= $customerNav === 'profile' ? 'active' : '' ?>">
                <i class="fa-solid fa-user-pen"></i> Edit Profile
            </a>
        </li>
        <li>
            <a href="<?= e(app_url('menu.php')) ?>">
                <i class="fa-solid fa-utensils"></i> Order Food
            </a>
        </li>
    </ul>

    <form action="<?= e(app_url('auth/logout.php')) ?>" method="POST" style="margin-top:18px; padding-top:16px; border-top:1px solid var(--border);">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline btn-sm btn-block">
            <i class="fa-solid fa-right-from-bracket"></i> Sign Out
        </button>
    </form>
</aside>

