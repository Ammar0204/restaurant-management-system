<?php
/**
 * Authentication, Session Hardening & Role-Based Access Control (RBAC)
 *
 * Keeps customer and admin sessions cleanly separated and regenerates
 * session IDs after authentication to defend against session fixation.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

/**
 * Start a hardened PHP session once per request.
 */
function init_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
    );

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL !== '' ? BASE_URL : '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('SPICE_GARDEN_SID');
    session_start();
}

/* =========================================================================
 * CUSTOMER AUTHENTICATION
 * ========================================================================= */

function is_customer_logged_in(): bool
{
    init_session();
    return !empty($_SESSION['customer_id']) && is_int($_SESSION['customer_id']);
}

function login_customer(array $customer): void
{
    init_session();
    session_regenerate_id(true);

    $_SESSION['customer_id']    = (int) $customer['id'];
    $_SESSION['customer_name']  = (string) $customer['full_name'];
    $_SESSION['customer_email'] = (string) $customer['email'];
}

function logout_customer(): void
{
    init_session();
    unset(
        $_SESSION['customer_id'],
        $_SESSION['customer_name'],
        $_SESSION['customer_email']
    );
    session_regenerate_id(true);
}

/**
 * Fetch the currently authenticated customer from MySQL.
 * Logs them out automatically if their account was deactivated or removed.
 */
function current_customer(?PDO $pdo = null): ?array
{
    if (!is_customer_logged_in()) {
        return null;
    }

    $pdo = $pdo ?? get_db();
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, phone, address, city, is_active, created_at
         FROM customers
         WHERE id = :id AND is_active = 1
         LIMIT 1'
    );
    $stmt->execute([':id' => $_SESSION['customer_id']]);
    $customer = $stmt->fetch();

    if (!$customer) {
        logout_customer();
        return null;
    }

    $_SESSION['customer_name'] = $customer['full_name'];
    return $customer;
}

/**
 * Require customer authentication; redirects to login page if guest.
 */
function require_customer_login(?string $redirectAfter = null): array
{
    $customer = current_customer();
    if ($customer !== null) {
        return $customer;
    }

    init_session();
    if ($redirectAfter !== null && $redirectAfter !== '') {
        $_SESSION['redirect_after_login'] = $redirectAfter;
    }

    $_SESSION['flashes'][] = [
        'type'    => 'warning',
        'message' => 'Please sign in to your Spice Garden account to continue.',
    ];

    header('Location: ' . app_url('auth/login.php'));
    exit;
}

/* =========================================================================
 * ADMIN AUTHENTICATION & RBAC
 * ========================================================================= */

function is_admin_logged_in(): bool
{
    init_session();
    return !empty($_SESSION['admin_id']) && is_int($_SESSION['admin_id']);
}

function login_admin(array $admin): void
{
    init_session();
    session_regenerate_id(true);

    $_SESSION['admin_id']       = (int) $admin['id'];
    $_SESSION['admin_username'] = (string) $admin['username'];
    $_SESSION['admin_name']     = (string) $admin['full_name'];
    $_SESSION['admin_role']     = (string) $admin['role'];
}

function logout_admin(): void
{
    init_session();
    unset(
        $_SESSION['admin_id'],
        $_SESSION['admin_username'],
        $_SESSION['admin_name'],
        $_SESSION['admin_role']
    );
    session_regenerate_id(true);
}

/**
 * Fetch the currently authenticated admin from MySQL.
 */
function current_admin(?PDO $pdo = null): ?array
{
    if (!is_admin_logged_in()) {
        return null;
    }

    $pdo = $pdo ?? get_db();
    $stmt = $pdo->prepare(
        'SELECT id, full_name, username, email, role, is_active, last_login_at
         FROM admins
         WHERE id = :id AND is_active = 1
         LIMIT 1'
    );
    $stmt->execute([':id' => $_SESSION['admin_id']]);
    $admin = $stmt->fetch();

    if (!$admin) {
        logout_admin();
        return null;
    }

    $_SESSION['admin_name'] = $admin['full_name'];
    $_SESSION['admin_role'] = $admin['role'];
    return $admin;
}

/**
 * Protect every admin page with session + role-based access control.
 *
 * @param string[] $allowedRoles
 */
function require_admin_login(array $allowedRoles = ['super_admin', 'manager', 'staff']): array
{
    $admin = current_admin();
    if ($admin === null) {
        init_session();
        $_SESSION['flashes'][] = [
            'type'    => 'warning',
            'message' => 'Please sign in with an authorized administrator account.',
        ];
        header('Location: ' . app_url('admin/login.php'));
        exit;
    }

    if (!in_array($admin['role'], $allowedRoles, true)) {
        http_response_code(403);
        exit('403 Forbidden: You do not have permission to access this resource.');
    }

    return $admin;
}

