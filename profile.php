<?php
/**
 * User Profile & Mentor Profile Settings (profile.php)
 *
 * Flow:
 * 1. Require authenticated approved user.
 * 2. Handle POST requests: update bio/skills, update mentor_profiles (for teachers/senior_mentors), or change password.
 * 3. Fetch fresh user and mentor profile data.
 * 4. Render profile forms.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$user = require_login();
$pdo  = get_pdo();
$is_mentor_role = in_array($user['role'], ['teacher', 'senior_mentor'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('profile.php');
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $bio    = trim((string) ($_POST['bio'] ?? ''));
        $skills = trim((string) ($_POST['skills'] ?? ''));

        if (mb_strlen($skills) > 500) {
            set_flash('error', 'Technical skills list must be 500 characters or less.');
            redirect('profile.php');
        }

        $stmt = $pdo->prepare('UPDATE users SET bio = ?, skills = ? WHERE id = ?');
        $stmt->execute([$bio !== '' ? $bio : null, $skills !== '' ? $skills : null, (int) $user['id']]);
        set_flash('success', 'Your profile bio and skills have been updated.');
        redirect('profile.php');
    }

    if ($action === 'update_mentor' && $is_mentor_role) {
        $specialty_tracks = trim((string) ($_POST['specialty_tracks'] ?? ''));
        $office_hours     = trim((string) ($_POST['office_hours'] ?? ''));
        $max_mentees      = filter_var($_POST['max_mentees'] ?? 5, FILTER_VALIDATE_INT);
        $is_accepting     = isset($_POST['is_accepting']) ? 1 : 0;

        if ($specialty_tracks === '' || mb_strlen($specialty_tracks) > 255) {
            set_flash('error', 'Please enter your specialty tracks (max 255 characters).');
            redirect('profile.php');
        }
        if ($office_hours === '' || mb_strlen($office_hours) > 255) {
            set_flash('error', 'Please enter your office hours (max 255 characters).');
            redirect('profile.php');
        }
        if ($max_mentees === false || $max_mentees < 1 || $max_mentees > 25) {
            set_flash('error', 'Max mentees must be between 1 and 25.');
            redirect('profile.php');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO mentor_profiles (user_id, specialty_tracks, office_hours, max_mentees, is_accepting)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                specialty_tracks = VALUES(specialty_tracks),
                office_hours = VALUES(office_hours),
                max_mentees = VALUES(max_mentees),
                is_accepting = VALUES(is_accepting)'
        );
        $stmt->execute([(int) $user['id'], $specialty_tracks, $office_hours, $max_mentees, $is_accepting]);

        set_flash('success', 'Your mentorship availability and office hours have been saved.');
        redirect('profile.php');
    }

    if ($action === 'change_password') {
        $current_pw = (string) ($_POST['current_password'] ?? '');
        $new_pw     = (string) ($_POST['new_password'] ?? '');
        $confirm_pw = (string) ($_POST['confirm_password'] ?? '');

        $pw_stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $pw_stmt->execute([(int) $user['id']]);
        $row = $pw_stmt->fetch();

        if (!$row || !password_verify($current_pw, $row['password_hash'])) {
            set_flash('error', 'Current password is incorrect.');
            redirect('profile.php');
        }
        if (strlen($new_pw) < 8) {
            set_flash('error', 'New password must be at least 8 characters long.');
            redirect('profile.php');
        }
        if ($new_pw !== $confirm_pw) {
            set_flash('error', 'New password confirmation does not match.');
            redirect('profile.php');
        }

        $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $upd->execute([password_hash($new_pw, PASSWORD_DEFAULT), (int) $user['id']]);
        set_flash('success', 'Password changed successfully.');
        redirect('profile.php');
    }

    set_flash('error', 'Invalid profile action.');
    redirect('profile.php');
}

$user = current_user(true);
$mentor_profile = null;
$accepted_mentees = 0;

if ($is_mentor_role) {
    $mp_stmt = $pdo->prepare('SELECT * FROM mentor_profiles WHERE user_id = ? LIMIT 1');
    $mp_stmt->execute([(int) $user['id']]);
    $mentor_profile = $mp_stmt->fetch() ?: [
        'specialty_tracks' => '',
        'office_hours'     => '',
        'max_mentees'      => 5,
        'is_accepting'     => 1,
    ];

    $cnt_stmt = $pdo->prepare("SELECT COUNT(*) FROM mentorship_requests WHERE mentor_id = ? AND status = 'accepted'");
    $cnt_stmt->execute([(int) $user['id']]);
    $accepted_mentees = (int) $cnt_stmt->fetchColumn();
}

$page_title = 'My Profile';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header stage-in" style="--stage-i: 0;">
    <div>
        <h1>My Profile</h1>
        <p>Manage your bio, technical skills<?= $is_mentor_role ? ', and mentor settings' : '' ?>.</p>
    </div>
</div>

<div class="grid-2">
    <section class="card stage-in" style="--stage-i: 1;">
        <div class="card-header">
            <div class="row-actions" style="gap: 0.85rem;">
                <span class="avatar-circle avatar-lg"><?= e(user_initials($user['full_name'])) ?></span>
                <div>
                    <h2 class="card-title"><?= e($user['full_name']) ?></h2>
                    <div class="mono small text-muted"><?= e($user['dept_id_number']) ?></div>
                </div>
            </div>
            <span class="badge badge-role-<?= e($user['role']) ?>"><?= e(role_label($user['role'])) ?></span>
        </div>

        <div class="stack" style="margin-bottom: 1rem;">
            <div class="small text-muted">
                <strong>Email:</strong> <?= e($user['email']) ?><br>
                <?php if ($user['year_level'] !== null): ?>
                    <strong>Year Level:</strong> Year <?= (int) $user['year_level'] ?><br>
                <?php endif; ?>
                <strong>Member Since:</strong> <?= e(format_date($user['created_at'])) ?>
            </div>
        </div>

        <form method="post" action="profile.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="form-group">
                <label for="profile-bio">Bio</label>
                <textarea id="profile-bio" name="bio" class="form-control"
                          placeholder="Tell classmates and mentors about your SE interests and goals..."><?= e($user['bio'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label for="profile-skills">Technical Skills (comma-separated)</label>
                <input type="text" id="profile-skills" name="skills" class="form-control" maxlength="500"
                       value="<?= e($user['skills'] ?? '') ?>"
                       placeholder="e.g., PHP, MySQL, Java, Python, Git, Docker">
                <span class="form-help">Displayed on your profile and mentor/project posts.</span>
            </div>

            <button type="submit" class="btn btn-primary">Save Profile</button>
        </form>
    </section>

    <div class="stack">
        <?php if ($is_mentor_role && $mentor_profile !== null): ?>
            <section class="card stage-in" style="--stage-i: 2;">
                <div class="card-header">
                    <h2 class="card-title">Mentor Profile Settings</h2>
                    <span class="badge <?= (int) $mentor_profile['is_accepting'] === 1 ? 'badge-approved' : 'badge-neutral' ?>">
                        <?= (int) $mentor_profile['is_accepting'] === 1 ? 'Accepting Mentees' : 'Paused' ?>
                    </span>
                </div>

                <p class="small text-muted">
                    Current active mentees: <strong><?= $accepted_mentees ?> / <?= (int) $mentor_profile['max_mentees'] ?></strong>
                </p>

                <form method="post" action="profile.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_mentor">

                    <div class="form-group">
                        <label for="specialty-tracks">Specialty Tracks</label>
                        <input type="text" id="specialty-tracks" name="specialty_tracks" class="form-control"
                               maxlength="255" required
                               value="<?= e($mentor_profile['specialty_tracks']) ?>"
                               placeholder="e.g., Backend Architecture, Database Design, Testing">
                    </div>

                    <div class="form-group">
                        <label for="office-hours">Office Hours</label>
                        <input type="text" id="office-hours" name="office_hours" class="form-control"
                               maxlength="255" required
                               value="<?= e($mentor_profile['office_hours']) ?>"
                               placeholder="e.g., Mon &amp; Wed 2:00 PM - 4:00 PM (Room SE-204)">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="max-mentees">Max Active Mentees</label>
                            <input type="number" id="max-mentees" name="max_mentees" class="form-control"
                                   min="1" max="25" required
                                   value="<?= (int) $mentor_profile['max_mentees'] ?>">
                        </div>

                        <div class="form-group" style="display: flex; align-items: center; padding-top: 1.5rem;">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_accepting" value="1"
                                    <?= (int) $mentor_profile['is_accepting'] === 1 ? 'checked' : '' ?>>
                                Currently accepting new mentees
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-accent">Save Mentor Settings</button>
                </form>
            </section>
        <?php endif; ?>

        <section class="card stage-in" style="--stage-i: 3;">
            <div class="card-header">
                <h2 class="card-title">Change Password</h2>
            </div>
            <form method="post" action="profile.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">

                <div class="form-group">
                    <label for="current-password">Current Password</label>
                    <input type="password" id="current-password" name="current_password" class="form-control" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="new-password">New Password</label>
                        <input type="password" id="new-password" name="new_password" class="form-control" required minlength="8">
                    </div>
                    <div class="form-group">
                        <label for="confirm-password">Confirm New Password</label>
                        <input type="password" id="confirm-password" name="confirm_password" class="form-control" required minlength="8">
                    </div>
                </div>

                <div id="profile-password-feedback"
     class="form-help is-hidden"
     role="status"
     aria-live="polite">
</div>
            </form>
        </section>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
