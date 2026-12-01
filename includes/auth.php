<?php
/**
 * Authentication, Session, Escaping & Shared Helper Functions
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';

/**
 * Starts the PHP session safely once per request.
 */
function init_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $is_https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Escapes any string safely for HTML output to prevent XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirects to a relative application path and terminates execution.
 */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/**
 * Stores a one-time flash notification in the session.
 * Supported types: success, error, warning, info.
 */
function set_flash(string $type, string $message): void
{
    init_session();
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieves and clears the current flash message, if any.
 */
function get_flash(): ?array
{
    init_session();
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Returns the currently logged-in approved user row, or null if guest/invalid.
 */
function current_user(bool $refresh = false): ?array
{
    static $cached = false;
    static $user = null;

    init_session();

    if ($cached && !$refresh) {
        return $user;
    }

    $cached = true;

    if (empty($_SESSION['user_id'])) {
        $user = null;
        return null;
    }

    $pdo = get_pdo();
    $stmt = $pdo->prepare(
        'SELECT id, full_name, dept_id_number, email, role, year_level, bio, skills, approval_status, created_at
         FROM users
         WHERE id = ?
         LIMIT 1'
    );
    $stmt->execute([(int) $_SESSION['user_id']]);
    $row = $stmt->fetch();

    if (!$row || $row['approval_status'] !== 'approved') {
        unset($_SESSION['user_id']);
        $user = null;
        return null;
    }

    $user = $row;
    return $user;
}

/**
 * Checks whether a valid approved user is logged in.
 */
function is_logged_in(): bool
{
    return current_user() !== null;
}

/**
 * Requires an authenticated, approved department account.
 */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        set_flash('warning', 'Please log in with an approved SE Department account to continue.');
        redirect('login.php');
    }
    return $user;
}

/**
 * Requires the logged-in user to have one of the specified roles.
 */
function require_role(array $allowed_roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $allowed_roles, true)) {
        set_flash('error', 'Access denied: your account role does not have permission for that page.');
        redirect('dashboard.php');
    }
    return $user;
}

/**
 * Maps a role key to a human-readable label.
 */
function role_label(string $role): string
{
    return ROLE_LABELS[$role] ?? ucfirst(str_replace('_', ' ', $role));
}

/**
 * Maps a material_type enum value to a readable label.
 */
function material_type_label(string $type): string
{
    return MATERIAL_TYPE_LABELS[$type] ?? ucfirst(str_replace('_', ' ', $type));
}

/**
 * Formats a file size in bytes into KB/MB.
 */
function format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1024 * 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return number_format($bytes / (1024 * 1024), 2) . ' MB';
}

/**
 * Formats a MySQL DATETIME string cleanly.
 */
function format_date(?string $datetime, bool $with_time = false): string
{
    if (empty($datetime)) {
        return '';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    return $with_time ? date('M j, Y · g:i A', $ts) : date('M j, Y', $ts);
}

/**
 * Validates and returns a safe http/https URL, or null if unsafe/invalid.
 */
function safe_external_url(?string $url): ?string
{
    $url = trim((string) $url);
    if ($url === '') {
        return null;
    }
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return null;
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }
    return $url;
}
