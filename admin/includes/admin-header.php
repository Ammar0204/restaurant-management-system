<?php
/**
 * Admin Panel Shared Header & Sidebar
 *
 * Expected variables:
 * - $admin (from require_admin_login())
 * - $adminTitle (string)
 * - $adminNav (string: dashboard|menu|categories|orders|customers|messages)
 */

declare(strict_types=1);

$pdo = get_db();
$adminTitle = $adminTitle ?? 'Admin Dashboard';
$adminNav = $adminNav ?? 'dashboard';
$flashes = get_flashes();

// Live sidebar counters
$pendingOrdersBadge = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$unreadMsgBadge = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
$setupExists = is_file(dirname(__DIR__) . '/setup-admin.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($adminTitle) ?> | <?= e(APP_NAME) ?> Admin</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <!-- SIDEBAR -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="admin-sidebar-header">
            <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="brand-logo brand-logo-light">
                <span class="brand-mark"><i class="fa-solid fa-leaf"></i></span>
                <span class="brand-text">
                    <strong>SPICE GARDEN</strong>
                    <small>Admin Panel</small>
                </span>
            </a>
        </div>

        <nav class="admin-nav-scroll" aria-label="Admin Sidebar Navigation">
            <div class="admin-nav-section">Overview</div>
            <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="admin-nav-link <?= $adminNav === 'dashboard' ? 'active' : '' ?>">
                <i class="fa-solid fa-chart-line"></i> Dashboard
            </a>

            <div class="admin-nav-section">Restaurant Catalog</div>
            <a href="<?= e(app_url('admin/menu/index.php')) ?>" class="admin-nav-link <?= $adminNav === 'menu' ? 'active' : '' ?>">
                <i class="fa-solid fa-utensils"></i> Food Menu
            </a>
            <a href="<?= e(app_url('admin/categories/index.php')) ?>" class="admin-nav-link <?= $adminNav === 'categories' ? 'active' : '' ?>">
                <i class="fa-solid fa-folder-tree"></i> Categories
            </a>

            <div class="admin-nav-section">Operations</div>
            <a href="<?= e(app_url('admin/orders/index.php')) ?>" class="admin-nav-link <?= $adminNav === 'orders' ? 'active' : '' ?>">
                <i class="fa-solid fa-receipt"></i> Orders
                <?php if ($pendingOrdersBadge > 0): ?>
                    <span class="admin-nav-badge"><?= $pendingOrdersBadge ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= e(app_url('admin/customers/index.php')) ?>" class="admin-nav-link <?= $adminNav === 'customers' ? 'active' : '' ?>">
                <i class="fa-solid fa-users"></i> Customers
            </a>
            <a href="<?= e(app_url('admin/messages/index.php')) ?>" class="admin-nav-link <?= $adminNav === 'messages' ? 'active' : '' ?>">
                <i class="fa-solid fa-envelope"></i> Contact Messages
                <?php if ($unreadMsgBadge > 0): ?>
                    <span class="admin-nav-badge"><?= $unreadMsgBadge ?></span>
                <?php endif; ?>
            </a>

            <div class="admin-nav-section">Storefront</div>
            <a href="<?= e(app_url('index.php')) ?>" class="admin-nav-link" target="_blank" rel="noopener">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> View Live Website
            </a>
        </nav>

        <div class="admin-sidebar-footer">
            <form action="<?= e(app_url('admin/logout.php')) ?>" method="POST" style="margin:0;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-light btn-sm btn-block">
                    <i class="fa-solid fa-right-from-bracket"></i> Sign Out
                </button>
            </form>
        </div>
    </aside>

    <!-- MAIN WORKSPACE -->
    <div class="admin-main">
        <header class="admin-topbar">
            <div class="admin-topbar-left">
                <button type="button" class="sidebar-toggle-btn" id="sidebarToggleBtn" aria-label="Toggle sidebar">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h1><?= e($adminTitle) ?></h1>
            </div>
            <div class="admin-topbar-right">
                <div class="admin-user-pill">
                    <span class="avatar-sm"><?= e(strtoupper(substr((string) $admin['full_name'], 0, 1))) ?></span>
                    <div>
                        <strong style="display:block; line-height:1.1;"><?= e($admin['full_name']) ?></strong>
                        <small style="color:var(--text-muted); text-transform:capitalize;"><?= e(str_replace('_', ' ', $admin['role'])) ?></small>
                    </div>
                </div>
            </div>
        </header>

        <div class="admin-content">
            <?php if ($setupExists): ?>
                <div class="alert alert-warning" style="margin-bottom:20px;">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span><strong>Security Reminder:</strong> You have created your admin account. Please delete <code>admin/setup-admin.php</code> before deploying publicly.</span>
                </div>
            <?php endif; ?>

            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>">
                    <i class="fa-solid <?= match ($flash['type']) {
                        'success' => 'fa-circle-check',
                        'error'   => 'fa-circle-exclamation',
                        'warning' => 'fa-triangle-exclamation',
                        default   => 'fa-circle-info',
                    } ?>"></i>
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="alert-close" aria-label="Dismiss">&times;</button>
                </div>
            <?php endforeach; ?>

