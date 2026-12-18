<?php
/**
 * Department Account Registration (register.php) — Se Nexus Split Auth Card
 *
 * Flow:
 * 1. Redirect authenticated users to dashboard.php.
 * 2. Handle POST registration: CSRF check, input validation, duplicate check.
 * 3. Insert user with approval_status = 'pending' (+ mentor_profiles for mentors/teachers).
 * 4. Render registration form.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$form   = [
    'full_name'      => '',
    'dept_id_number' => '',
    'email'          => '',
    'role'           => 'student',
    'year_level'     => '1',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('register.php');

    $form['full_name']      = trim((string) ($_POST['full_name'] ?? ''));
    $form['dept_id_number'] = strtoupper(trim((string) ($_POST['dept_id_number'] ?? '')));
    $form['email']          = strtolower(trim((string) ($_POST['email'] ?? '')));
    $form['role']           = trim((string) ($_POST['role'] ?? 'student'));
    $raw_year               = trim((string) ($_POST['year_level'] ?? ''));
    $form['year_level']     = $raw_year;
    $password               = (string) ($_POST['password'] ?? '');
    $password_confirm       = (string) ($_POST['password_confirm'] ?? '');

    $allowed_register_roles = ['student', 'senior_mentor', 'teacher'];

    if ($form['full_name'] === '' || mb_strlen($form['full_name']) > 120) {
        $errors[] = 'Please enter your full name (max 120 characters).';
    }
    if ($form['dept_id_number'] === '' || mb_strlen($form['dept_id_number']) > 40) {
        $errors[] = 'Please enter a valid Department or Staff ID (e.g., SE-2024-0105).';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 150) {
        $errors[] = 'Please enter a valid department email address.';
    }
    if (!in_array($form['role'], $allowed_register_roles, true)) {
        $errors[] = 'Please choose a valid department role.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $password_confirm) {
        $errors[] = 'Password confirmation does not match.';
    }

    $year_level = null;
    if ($form['role'] === 'student') {
        $yr = filter_var($raw_year, FILTER_VALIDATE_INT);
        if ($yr === false || $yr < 1 || $yr > 5) {
            $errors[] = 'Students must select a Year Level between 1 and 5.';
        } else {
            $year_level = $yr;
        }
    } elseif ($form['role'] === 'senior_mentor' && $raw_year !== '') {
        $yr = filter_var($raw_year, FILTER_VALIDATE_INT);
        if ($yr === false || $yr < 1 || $yr > 5) {
            $errors[] = 'Year Level must be between 1 and 5.';
        } else {
            $year_level = $yr;
        }
    }

    if (empty($errors)) {
        $pdo = get_pdo();
        $dup_stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? OR dept_id_number = ? LIMIT 1');
        $dup_stmt->execute([$form['email'], $form['dept_id_number']]);
        if ($dup_stmt->fetch()) {
            $errors[] = 'An account with this email or Department/Staff ID already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            try {
                $pdo->beginTransaction();

                $ins = $pdo->prepare(
                    'INSERT INTO users (full_name, dept_id_number, email, password_hash, role, year_level, approval_status)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $form['full_name'],
                    $form['dept_id_number'],
                    $form['email'],
                    $hash,
                    $form['role'],
                    $year_level,
                    'pending',
                ]);

                $new_user_id = (int) $pdo->lastInsertId();

                if (in_array($form['role'], ['teacher', 'senior_mentor'], true)) {
                    $mp = $pdo->prepare(
                        'INSERT INTO mentor_profiles (user_id, specialty_tracks, office_hours, max_mentees, is_accepting)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    $mp->execute([$new_user_id, 'General Software Engineering', 'By Appointment', 5, 1]);
                }

                $pdo->commit();

                set_flash(
                    'success',
                    'Registration submitted! Your account is pending verification by a Department Admin before you can log in.'
                );
                redirect('login.php');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Register error: ' . $e->getMessage());
                $errors[] = 'Unable to complete registration right now. Please try again.';
            }
        }
    }
}

$page_title = 'Register';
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
                <span class="small" style="opacity: 0.85;">Department Onboarding</span>
            </div>
        </div>

        <div class="stage-in" style="--stage-i: 2;">
            <span class="badge badge-pinned" style="margin-bottom: 0.65rem;">Admin Verified Access</span>
            <h2 style="margin: 0 0 0.45rem; font-family: var(--font-display); font-size: 1.45rem;">
                Create Your Department Account
            </h2>
            <p class="small" style="margin: 0; opacity: 0.9;">
                Register with your Software Engineering student or staff ID. Accounts remain pending until approved by a Department Admin.
            </p>
            <ul class="auth-visual-list">
                <li><?= ui_icon('check', 16) ?> Students (Year 1&ndash;5), Senior Mentors &amp; Teachers</li>
                <li><?= ui_icon('check', 16) ?> Mentor profiles auto-initialized for mentors/faculty</li>
                <li><?= ui_icon('check', 16) ?> Instant access to materials &amp; Q&amp;A once approved</li>
            </ul>
        </div>
    </div>

    <div class="auth-form-panel stage-in" style="--stage-i: 1;">
        <div class="card-header">
            <div>
                <h1 class="card-title" style="font-size: 1.45rem;">Request SE Account</h1>
                <p class="text-muted small" style="margin: 0.2rem 0 0;">All fields marked below are verified by Department Admins.</p>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <div>
                    <?php foreach ($errors as $err): ?>
                        <div><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div id="reg-client-error" class="form-error is-hidden"></div>

        <form id="register-form" method="post" action="register.php" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="reg-full-name">Full Name</label>
                <input type="text" id="reg-full-name" name="full_name" class="form-control"
                       value="<?= e($form['full_name']) ?>" required maxlength="120" placeholder="e.g., Hana Tesfaye">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="reg-dept-id">Department / Staff ID</label>
                    <input type="text" id="reg-dept-id" name="dept_id_number" class="form-control mono"
                           value="<?= e($form['dept_id_number']) ?>" required maxlength="40" placeholder="e.g., SE-2024-0142">
                </div>

                <div class="form-group">
                    <label for="reg-email">Department Email</label>
                    <input type="email" id="reg-email" name="email" class="form-control"
                           value="<?= e($form['email']) ?>" required maxlength="150" placeholder="name@se.dept.edu">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="reg-role">Department Role</label>
                    <select id="reg-role" name="role" class="form-control" required>
                        <option value="student" <?= $form['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                        <option value="senior_mentor" <?= $form['role'] === 'senior_mentor' ? 'selected' : '' ?>>Senior Mentor</option>
                        <option value="teacher" <?= $form['role'] === 'teacher' ? 'selected' : '' ?>>Teacher / Faculty</option>
                    </select>
                </div>

                <div class="form-group" id="year-level-group">
                    <label for="reg-year-level">Year Level</label>
                    <select id="reg-year-level" name="year_level" class="form-control">
                        <option value="">-- Select Year --</option>
                        <?php foreach (YEAR_LEVEL_LABELS as $yr_num => $yr_label): ?>
                            <option value="<?= $yr_num ?>" <?= (string) $yr_num === $form['year_level'] ? 'selected' : '' ?>>
                                <?= e($yr_label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span id="year-level-note" class="form-help">Required for students (Year 1 to Year 5).</span>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="reg-password">Password</label>
                    <div class="input-icon-wrap has-right-btn">
                        <span class="input-icon-left"><?= ui_icon('lock', 17) ?></span>
                        <input type="password" id="reg-password" name="password" class="form-control"
                               required minlength="8" placeholder="At least 8 characters">
                        <button type="button" class="input-action-right" data-toggle-password="reg-password" aria-label="Show password">
                            <span data-eye-show><?= ui_icon('eye', 17) ?></span>
                            <span data-eye-hide class="is-hidden"><?= ui_icon('eye_off', 17) ?></span>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reg-password-confirm">Confirm Password</label>
                    <div class="input-icon-wrap has-right-btn">
                        <span class="input-icon-left"><?= ui_icon('lock', 17) ?></span>
                        <input type="password" id="reg-password-confirm" name="password_confirm" class="form-control"
                               required minlength="8" placeholder="Re-enter password">
                        <button type="button" class="input-action-right" data-toggle-password="reg-password-confirm" aria-label="Show confirm password">
                            <span data-eye-show><?= ui_icon('eye', 17) ?></span>
                            <span data-eye-hide class="is-hidden"><?= ui_icon('eye_off', 17) ?></span>
                        </button>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                <?= ui_icon('user_plus', 18) ?> Submit Registration
            </button>
        </form>

        <div class="card-footer">
            <span class="small text-muted">Already approved?</span>
            <a href="login.php" class="btn btn-outline btn-sm">Sign in here &rarr;</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
