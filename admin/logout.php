<?php
/**
 * Spice Garden — Admin Logout (/admin/logout.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('admin/dashboard.php');
    logout_admin();
    set_flash('info', 'You have signed out of the Admin Panel.');
}

redirect('admin/login.php');

