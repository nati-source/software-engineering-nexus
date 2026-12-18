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

/**
 * Computes up to 2 uppercase initials from a user's full name for avatar pills.
 */
function user_initials(string $full_name): string
{
    $cleaned = trim((string) preg_replace('/^(Dr\.|Prof\.|Mr\.|Ms\.|Mrs\.)\s+/i', '', trim($full_name)));
    $parts   = preg_split('/\s+/', $cleaned) ?: [];
    if (count($parts) === 0 || $parts[0] === '') {
        return 'SE';
    }
    $first = strtoupper(substr($parts[0], 0, 1));
    $last  = count($parts) > 1 ? strtoupper(substr($parts[count($parts) - 1], 0, 1)) : '';
    return $first . $last;
}

/**
 * Renders a crisp inline SVG UI icon (zero external icon font CDN required).
 */
function ui_icon(string $name, int $size = 18): string
{
    $paths = [
        'search'      => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'arrow_left'  => '<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>',
        'arrow_right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'badge'       => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="12" r="2"/><path d="M14 10h4"/><path d="M14 14h4"/>',
        'lock'        => '<rect x="4" y="11" width="16" height="9" rx="2"/><path d="M8 11V7a4 4 0 1 1 8 0v4"/>',
        'eye'         => '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/>',
        'eye_off'     => '<path d="M3 3l18 18"/><path d="M10.6 10.6a2.5 2.5 0 0 0 2.8 2.8"/><path d="M6.7 6.7C4.2 8.2 2 12 2 12s3.5 6 10 6c1.9 0 3.6-.5 5-1.2"/><path d="M9.9 4.2A10.6 10.6 0 0 1 12 4c6.5 0 10 6 10 6a16.8 16.8 0 0 1-3.1 4"/>',
        'login'       => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/>',
        'user_plus'   => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="M16 11h6"/>',
        'book'        => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'users'       => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'forum'       => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'code'        => '<path d="m8 6-6 6 6 6"/><path d="m16 6 6 6-6 6"/><path d="m14 4-4 16"/>',
        'verified'    => '<path d="M12 2l2.4 2.4 3.4-.4.4 3.4L20.6 9.8 19.2 13l1.4 3.2-2.4 2.4-.4 3.4-3.4-.4L12 24l-2.4-2.4-3.4.4-.4-3.4L3.4 16.2 4.8 13 3.4 9.8l2.4-2.4.4-3.4 3.4.4L12 2z"/><path d="m9 12 2 2 4-4"/>',
        'check'       => '<path d="M20 6 9 17l-5-5"/>',
        'pin'         => '<path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16h14v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/>',
        'campaign'    => '<path d="m3 11 18-5v12L3 13v-2z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
        'upload'      => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
        'download'    => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        'school'      => '<path d="m2 10 10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'calendar'    => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
        'sun'         => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.9 4.9 1.4 1.4"/><path d="m17.7 17.7 1.4 1.4"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.3 17.7-1.4 1.4"/><path d="m19.1 4.9-1.4 1.4"/>',
        'moon'        => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
        'shield'      => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'map_pin'     => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'sparkles'    => '<path d="m12 3 1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>',
    ];

    $d = $paths[$name] ?? $paths['sparkles'];
    $s = max(12, min(36, $size));
    $viewBox = ($name === 'verified') ? '0 0 24 26' : '0 0 24 24';

    return '<svg class="ui-icon" width="' . $s . '" height="' . $s . '" viewBox="' . $viewBox . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}
