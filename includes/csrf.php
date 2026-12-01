<?php
/**
 * CSRF Protection Helpers
 *
 * Generates per-session random tokens and validates state-changing POST requests.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Returns the active session's CSRF token, creating one if needed.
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
 * Outputs a hidden HTML input containing the CSRF token.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validates the submitted POST CSRF token against the session token.
 */
function verify_csrf(): bool
{
    init_session();
    $submitted = $_POST['csrf_token'] ?? '';
    $expected  = $_SESSION['csrf_token'] ?? '';
    if (!is_string($submitted) || !is_string($expected) || $expected === '') {
        return false;
    }
    return hash_equals($expected, $submitted);
}

/**
 * Enforces CSRF verification on POST requests and redirects cleanly on failure.
 */
function require_csrf(string $redirect_to = 'index.php'): void
{
    if (!verify_csrf()) {
        set_flash('error', 'Your session form token expired or was invalid. Please try submitting again.');
        redirect($redirect_to);
    }
}
