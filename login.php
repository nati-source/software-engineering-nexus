<?php
/**
 * Department Login Page (login.php) — Se Nexus Split Auth Card
 *
 * Flow:
 * 1. Redirect already-authenticated users to dashboard.php.
 * 2. Handle POST login: verify CSRF, fetch user by email or dept_id_number, verify password.
 * 3. Enforce approval_status checks with clear pending/rejected status messages.
 * 4. Render split auth card + demo account hint box for quick testing/grading.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$identifier    = '';
$status_notice = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('login.php');

    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password   = (string) ($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $status_notice = ['type' => 'error', 'text' => 'Please enter both your Email/Department ID and password.'];
    } else {
        $pdo  = get_pdo();
        $stmt = $pdo->prepare(
            'SELECT id, full_name, password_hash, role, approval_status
             FROM users
             WHERE email = ? OR dept_id_number = ?
             LIMIT 1'
        );
        $stmt->execute([strtolower($identifier), strtoupper($identifier)]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $status_notice = ['type' => 'error', 'text' => 'Invalid credentials. Please check your email/Department ID and password.'];
        } elseif ($user['approval_status'] === 'pending') {
            $status_notice = [
                'type' => 'warning',
                'text' => 'Account Pending Approval: Your registration is awaiting verification by a Department Admin. Please check back once approved.',
            ];
        } elseif ($user['approval_status'] === 'rejected') {
            $status_notice = [
                'type' => 'error',
                'text' => 'Account Rejected: Your registration request was declined by the Department Admin. Contact the SE Department office for assistance.',
            ];
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect('dashboard.php');
        }
    }
}

$page_title = 'Login';
require __DIR__ . '/includes/header.php';
?>

<section class="auth-split stage-in" style="--stage-i: 0;">
    <div class="auth-visual-panel">
        <img src="assets/img/wcu-campus-gate.jpg" alt="Wachemo University Main Campus Gate" class="auth-bg-img">
        <div class="auth-brand-lockup stage-slide" style="--stage-i: 1;">
            <div class="auth-brand-crest">
                <img src="assets/img/wcu-crest.png" alt="Wachemo University Crest">
            </div>
            <div>
                <strong style="font-size: 1.15rem; display: block;">Se Nexus</strong>
                <span class="small" style="opacity: 0.85;">Software Engineering Portal</span>
            </div>
        </div>

        <div class="stage-in" style="--stage-i: 2;">
            <h2 style="margin: 0 0 0.45rem; font-family: var(--font-display); font-size: 1.45rem;">
                Welcome Back to the SE Hub
            </h2>
            <p class="small" style="margin: 0; opacity: 0.9;">
                Sign in with your approved department email or ID to continue your coursework, mentorship, and Q&amp;A threads.
            </p>
            <ul class="auth-visual-list">
                <li><?= ui_icon('check', 16) ?> Official slides, lab manuals &amp; past exams</li>
                <li><?= ui_icon('check', 16) ?> Faculty &amp; senior student mentorship threads</li>
                <li><?= ui_icon('check', 16) ?> Verified Q&amp;A &amp; capstone team recruitment</li>
            </ul>
        </div>
    </div>

    <div class="auth-form-panel stage-in" style="--stage-i: 1;">
        <div class="card-header">
            <div>
                <h1 class="card-title" style="font-size: 1.45rem;">Department Portal Login</h1>
                <p class="text-muted small" style="margin: 0.2rem 0 0;">Enter your verified SE Department credentials.</p>
            </div>
        </div>

        <?php if ($status_notice !== null): ?>
            <div class="alert alert-<?= e($status_notice['type']) ?>">
                <span><?= e($status_notice['text']) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="login_identifier">Department Email or ID</label>
                <div class="input-icon-wrap">
                    <span class="input-icon-left"><?= ui_icon('badge', 18) ?></span>
                    <input type="text" id="login_identifier" name="identifier" class="form-control mono"
                           value="<?= e($identifier) ?>" required autocomplete="username"
                           placeholder="dawit.student@se.dept.edu or SE-2024-0101">
                </div>
            </div>

            <div class="form-group">
                <label for="login_password">Password</label>
                <div class="input-icon-wrap has-right-btn">
                    <span class="input-icon-left"><?= ui_icon('lock', 18) ?></span>
                    <input type="password" id="login_password" name="password" class="form-control"
                           required autocomplete="current-password" placeholder="Enter your password">
                    <button type="button" class="input-action-right" data-toggle-password="login_password" aria-label="Show password">
                        <span data-eye-show><?= ui_icon('eye', 18) ?></span>
                        <span data-eye-hide class="is-hidden"><?= ui_icon('eye_off', 18) ?></span>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                <?= ui_icon('login', 18) ?> Sign In to Portal
            </button>
        </form>

        <div class="card-footer">
            <span class="small text-muted">New SE student or faculty?</span>
            <a href="register.php" class="btn btn-outline btn-sm">
                <?= ui_icon('user_plus', 15) ?> Create Account
            </a>
        </div>
    </div>
</section>

<div class="demo-box stage-in" style="--stage-i: 3;">
    <h3>Demo Accounts (For Grading &amp; Evaluation)</h3>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Role</th>
                    <th>Email</th>
                    <th>Password</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><span class="badge badge-role-admin">Admin</span></td>
                    <td class="mono small">admin@se.dept.edu</td>
                    <td class="mono small">Admin@2026</td>
                    <td><button type="button" class="btn btn-outline btn-sm" data-demo-email="admin@se.dept.edu" data-demo-pass="Admin@2026">Fill</button></td>
                </tr>
                <tr>
                    <td><span class="badge badge-role-teacher">Teacher</span></td>
                    <td class="mono small">abebe.teacher@se.dept.edu</td>
                    <td class="mono small">Teacher@2026</td>
                    <td><button type="button" class="btn btn-outline btn-sm" data-demo-email="abebe.teacher@se.dept.edu" data-demo-pass="Teacher@2026">Fill</button></td>
                </tr>
                <tr>
                    <td><span class="badge badge-role-senior_mentor">Senior Mentor</span></td>
                    <td class="mono small">lidya.mentor@se.dept.edu</td>
                    <td class="mono small">Mentor@2026</td>
                    <td><button type="button" class="btn btn-outline btn-sm" data-demo-email="lidya.mentor@se.dept.edu" data-demo-pass="Mentor@2026">Fill</button></td>
                </tr>
                <tr>
                    <td><span class="badge badge-role-student">Student (Y2)</span></td>
                    <td class="mono small">dawit.student@se.dept.edu</td>
                    <td class="mono small">Student@2026</td>
                    <td><button type="button" class="btn btn-outline btn-sm" data-demo-email="dawit.student@se.dept.edu" data-demo-pass="Student@2026">Fill</button></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
