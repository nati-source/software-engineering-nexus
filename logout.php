<?php
/**
 * Logout Handler (logout.php)
 *
 * Flow:
 * 1. On POST: verify CSRF, clear session data/cookie, destroy session, redirect to login.
 * 2. On GET: if logged in, show confirmation form; otherwise redirect to login.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

init_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('dashboard.php');

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();

    set_flash('info', 'You have been signed out safely.');
    redirect('login.php');
}

if (!is_logged_in()) {
    redirect('login.php');
}

$page_title = 'Logout';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrapper">
    <div class="card">
        <h1 class="card-title">Sign Out</h1>
        <p class="text-muted">Click below to end your current SE Department Hub session.</p>
        <form method="post" action="logout.php">
            <?= csrf_field() ?>
            <div class="row-actions">
                <button type="submit" class="btn btn-primary">Confirm Sign Out</button>
                <a href="dashboard.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
