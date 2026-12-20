<?php
/**
 * CSRF Protection Helpers
 *
 * Generates per-session cryptographically secure tokens and validates them
 * on all state-changing POST requests (HTML forms and AJAX JSON requests).
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Return the current session CSRF token, creating one if needed.
 */
function csrf_token(): string
{
    init_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden HTML input carrying the CSRF token.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verify the submitted CSRF token (from POST body or X-CSRF-TOKEN header).
 */
function csrf_verify(?string $providedToken = null): bool
{
    init_session();
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($expected) || $expected === '') {
        return false;
    }

    $token = $providedToken;
    if ($token === null) {
        if (isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])) {
            $token = $_POST['csrf_token'];
        } elseif (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $token = (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
        }
    }

    return is_string($token) && hash_equals($expected, $token);
}

/**
 * Enforce CSRF validation; redirects back with an error message on failure.
 */
function require_valid_csrf(string $redirectPath = ''): void
{
    if (csrf_verify()) {
        return;
    }

    init_session();
    $_SESSION['flashes'][] = [
        'type'    => 'error',
        'message' => 'Your security token expired or was invalid. Please try again.',
    ];

    if ($redirectPath !== '') {
        header('Location: ' . app_url($redirectPath));
        exit;
    }

    http_response_code(403);
    exit('Invalid CSRF token. Please go back, refresh the page, and try again.');
}

