<?php
/**
 * Spice Garden — Customer Logout (/auth/logout.php)
 * Accepts CSRF-verified POST requests only to prevent logout CSRF.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('index.php');
    logout_customer();
    set_flash('info', 'You have been signed out safely.');
}

redirect('index.php');

