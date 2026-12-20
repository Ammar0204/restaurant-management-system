<?php
/**
 * Admin Entry Point — Redirects to Dashboard or Login
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

if (is_admin_logged_in()) {
    redirect('admin/dashboard.php');
}
redirect('admin/login.php');

