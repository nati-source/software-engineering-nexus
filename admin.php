<?php
/**
 * Department Admin Panel (admin.php)
 *
 * Flow:
 * 1. Enforce strict admin role access via require_role(['admin']).
 * 2. Handle POST actions: approve/reject users, approve/reject pending materials,
 *    add new SE courses, and post/pin/delete targeted announcements.
 * 3. Fetch pending queues, courses, and announcements.
 * 4. Render structured admin management sections.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$admin = require_role(['admin']);
$pdo   = get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('admin.php');
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'review_user') {
        $target_id = filter_var($_POST['user_id'] ?? 0, FILTER_VALIDATE_INT);
        $decision  = (string) ($_POST['decision'] ?? '');

        if ($target_id === false || $target_id <= 0 || !in_array($decision, ['approved', 'rejected'], true)) {
            set_flash('error', 'Invalid user review request.');
            redirect('admin.php');
        }
        if ($target_id === (int) $admin['id']) {
            set_flash('error', 'You cannot modify your own approval status.');
            redirect('admin.php');
        }

        $upd = $pdo->prepare('UPDATE users SET approval_status = ? WHERE id = ?');
        $upd->execute([$decision, $target_id]);

        set_flash('success', $decision === 'approved' ? 'User account approved and activated.' : 'User registration rejected.');
        redirect('admin.php#users');
    }

    if ($action === 'review_material') {
        $material_id = filter_var($_POST['material_id'] ?? 0, FILTER_VALIDATE_INT);
        $decision    = (string) ($_POST['decision'] ?? '');

        if ($material_id === false || $material_id <= 0 || !in_array($decision, ['approved', 'rejected'], true)) {
            set_flash('error', 'Invalid material review request.');
            redirect('admin.php');
        }

        $upd = $pdo->prepare("UPDATE materials SET status = ? WHERE id = ? AND status = 'pending'");
        $upd->execute([$decision, $material_id]);

        set_flash('success', $decision === 'approved' ? 'Material approved and published to library.' : 'Material rejected.');
        redirect('admin.php#materials');
    }

    if ($action === 'add_course') {
        $course_code = strtoupper(trim((string) ($_POST['course_code'] ?? '')));
        $title       = trim((string) ($_POST['title'] ?? ''));
        $year_level  = filter_var($_POST['year_level'] ?? 0, FILTER_VALIDATE_INT);
        $semester    = filter_var($_POST['semester'] ?? 0, FILTER_VALIDATE_INT);
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($course_code === '' || mb_strlen($course_code) > 20) {
            set_flash('error', 'Please enter a valid course code (e.g., SE308).');
            redirect('admin.php#courses');
        }
        if ($title === '' || mb_strlen($title) > 160) {
            set_flash('error', 'Please enter a valid course title (max 160 characters).');
            redirect('admin.php#courses');
        }
        if ($year_level === false || $year_level < 1 || $year_level > 5) {
            set_flash('error', 'Course Year Level must be between 1 and 5.');
            redirect('admin.php#courses');
        }
        if ($semester === false || !in_array($semester, [1, 2], true)) {
            set_flash('error', 'Semester must be 1 or 2.');
            redirect('admin.php#courses');
        }

        $dup = $pdo->prepare('SELECT id FROM courses WHERE course_code = ? LIMIT 1');
        $dup->execute([$course_code]);
        if ($dup->fetch()) {
            set_flash('error', 'Course code ' . $course_code . ' already exists.');
            redirect('admin.php#courses');
        }

        $ins = $pdo->prepare(
            'INSERT INTO courses (course_code, title, year_level, semester, description) VALUES (?, ?, ?, ?, ?)'
        );
        $ins->execute([$course_code, $title, $year_level, $semester, $description !== '' ? $description : null]);

        set_flash('success', 'Course ' . $course_code . ' added successfully.');
        redirect('admin.php#courses');
    }

    if ($action === 'edit_course') {
        $course_id   = filter_var($_POST['course_id'] ?? 0, FILTER_VALIDATE_INT);
        $course_code = strtoupper(trim((string) ($_POST['course_code'] ?? '')));
        $title       = trim((string) ($_POST['title'] ?? ''));
        $year_level  = filter_var($_POST['year_level'] ?? 0, FILTER_VALIDATE_INT);
        $semester    = filter_var($_POST['semester'] ?? 0, FILTER_VALIDATE_INT);
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($course_id === false || $course_id <= 0) {
            set_flash('error', 'Invalid course selected.');
            redirect('admin.php#courses');
        }
        if ($course_code === '' || mb_strlen($course_code) > 20) {
            set_flash('error', 'Please enter a valid course code (max 20 characters).');
            redirect('admin.php#courses');
        }
        if ($title === '' || mb_strlen($title) > 160) {
            set_flash('error', 'Please enter a valid course title (max 160 characters).');
            redirect('admin.php#courses');
        }
        if ($year_level === false || $year_level < 1 || $year_level > 5) {
            set_flash('error', 'Course Year Level must be between 1 and 5.');
            redirect('admin.php#courses');
        }
        if ($semester === false || !in_array($semester, [1, 2], true)) {
            set_flash('error', 'Semester must be 1 or 2.');
            redirect('admin.php#courses');
        }

        $dup = $pdo->prepare('SELECT id FROM courses WHERE course_code = ? AND id <> ? LIMIT 1');
        $dup->execute([$course_code, $course_id]);
        if ($dup->fetch()) {
            set_flash('error', 'Another course already uses code ' . $course_code . '.');
            redirect('admin.php#courses');
        }

        $upd = $pdo->prepare(
            'UPDATE courses SET course_code = ?, title = ?, year_level = ?, semester = ?, description = ? WHERE id = ?'
        );
        $upd->execute([$course_code, $title, $year_level, $semester, $description !== '' ? $description : null, $course_id]);

        set_flash('success', 'Course ' . $course_code . ' updated.');
        redirect('admin.php#courses');
    }

    if ($action === 'delete_course') {
        $course_id = filter_var($_POST['course_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($course_id === false || $course_id <= 0) {
            set_flash('error', 'Invalid course selected.');
            redirect('admin.php#courses');
        }

        $c_stmt = $pdo->prepare('SELECT course_code FROM courses WHERE id = ? LIMIT 1');
        $c_stmt->execute([$course_id]);
        $course_row = $c_stmt->fetch();
        if (!$course_row) {
            set_flash('error', 'Course not found.');
            redirect('admin.php#courses');
        }

        $m_cnt = $pdo->prepare('SELECT COUNT(*) FROM materials WHERE course_id = ?');
        $m_cnt->execute([$course_id]);
        $materials_count = (int) $m_cnt->fetchColumn();

        $q_cnt = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE course_id = ?');
        $q_cnt->execute([$course_id]);
        $questions_count = (int) $q_cnt->fetchColumn();

        if ($materials_count > 0 || $questions_count > 0) {
            set_flash(
                'error',
                'Cannot delete ' . $course_row['course_code'] . ': it has ' . $materials_count . ' material(s) and ' . $questions_count . ' Q&A question(s). Remove those first.'
            );
            redirect('admin.php#courses');
        }

        $pdo->prepare('DELETE FROM courses WHERE id = ?')->execute([$course_id]);
        set_flash('success', 'Course ' . $course_row['course_code'] . ' deleted.');
        redirect('admin.php#courses');
    }

    if ($action === 'post_announcement') {
        $title       = trim((string) ($_POST['title'] ?? ''));
        $body        = trim((string) ($_POST['body'] ?? ''));
        $target_role = trim((string) ($_POST['target_role'] ?? 'all'));
        $raw_year    = trim((string) ($_POST['target_year'] ?? ''));
        $is_pinned   = isset($_POST['is_pinned']) ? 1 : 0;

        $allowed_targets = ['all', 'student', 'senior_mentor', 'teacher', 'admin'];
        if ($title === '' || mb_strlen($title) > 200) {
            set_flash('error', 'Please enter an announcement title (max 200 characters).');
            redirect('admin.php#announcements');
        }
        if ($body === '') {
            set_flash('error', 'Please enter announcement content.');
            redirect('admin.php#announcements');
        }
        if (!in_array($target_role, $allowed_targets, true)) {
            set_flash('error', 'Invalid target role selected.');
            redirect('admin.php#announcements');
        }

        $target_year = null;
        if ($raw_year !== '') {
            $yr = filter_var($raw_year, FILTER_VALIDATE_INT);
            if ($yr === false || $yr < 1 || $yr > 5) {
                set_flash('error', 'Target year must be 1 to 5 or All Years.');
                redirect('admin.php#announcements');
            }
            $target_year = $yr;
        }

        $ins = $pdo->prepare(
            'INSERT INTO announcements (author_id, title, body, target_year, target_role, is_pinned)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([(int) $admin['id'], $title, $body, $target_year, $target_role, $is_pinned]);

        set_flash('success', 'Announcement published to the department noticeboard.');
        redirect('admin.php#announcements');
    }

    if ($action === 'toggle_pin_announcement') {
        $ann_id = filter_var($_POST['announcement_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($ann_id === false || $ann_id <= 0) {
            set_flash('error', 'Invalid announcement.');
            redirect('admin.php#announcements');
        }

        $pdo->prepare('UPDATE announcements SET is_pinned = 1 - is_pinned WHERE id = ?')->execute([$ann_id]);
        set_flash('success', 'Announcement pin status updated.');
        redirect('admin.php#announcements');
    }

    if ($action === 'delete_announcement') {
        $ann_id = filter_var($_POST['announcement_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($ann_id === false || $ann_id <= 0) {
            set_flash('error', 'Invalid announcement.');
            redirect('admin.php#announcements');
        }

        $pdo->prepare('DELETE FROM announcements WHERE id = ?')->execute([$ann_id]);
        set_flash('success', 'Announcement deleted.');
        redirect('admin.php#announcements');
    }

    set_flash('error', 'Unknown admin action.');
    redirect('admin.php');
}

// Fetch admin datasets
$pending_users = $pdo->query(
    "SELECT id, full_name, dept_id_number, email, role, year_level, created_at
     FROM users
     WHERE approval_status = 'pending'
     ORDER BY created_at ASC"
)->fetchAll();

$all_users = $pdo->query(
    "SELECT id, full_name, dept_id_number, email, role, year_level, approval_status, created_at
     FROM users
     ORDER BY (approval_status = 'pending') DESC, created_at DESC"
)->fetchAll();

$pending_materials = $pdo->query(
    "SELECT m.*, c.course_code, c.year_level, u.full_name AS uploader_name, u.role AS uploader_role
     FROM materials m
     JOIN courses c ON c.id = m.course_id
     JOIN users u ON u.id = m.uploaded_by
     WHERE m.status = 'pending'
     ORDER BY m.created_at ASC"
)->fetchAll();

$courses = $pdo->query(
    'SELECT c.*,
            (SELECT COUNT(*) FROM materials m WHERE m.course_id = c.id) AS material_count,
            (SELECT COUNT(*) FROM questions q WHERE q.course_id = c.id) AS question_count
     FROM courses c
     ORDER BY c.year_level ASC, c.semester ASC, c.course_code ASC'
)->fetchAll();

$announcements = $pdo->query(
    'SELECT a.*, u.full_name AS author_name
     FROM announcements a
     JOIN users u ON u.id = a.author_id
     ORDER BY a.is_pinned DESC, a.created_at DESC'
)->fetchAll();

$page_title = 'Admin Panel';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header stage-in" style="--stage-i: 0;">
    <div>
        <h1>Department Admin Panel</h1>
        <p>Approve members and student materials, manage SE courses, and publish targeted announcements.</p>
    </div>
    <div class="row-actions">
        <a href="#users" class="btn btn-outline btn-sm">Users (<?= count($pending_users) ?> pending)</a>
        <a href="#materials" class="btn btn-outline btn-sm">Materials (<?= count($pending_materials) ?> pending)</a>
        <a href="#courses" class="btn btn-outline btn-sm">Courses (<?= count($courses) ?>)</a>
        <a href="#announcements" class="btn btn-outline btn-sm">Notices (<?= count($announcements) ?>)</a>
    </div>
</div>

<div class="stack" style="gap: 1.5rem;">
    <!-- 1. Pending User Registrations -->
    <section id="users" class="card stage-in" style="--stage-i: 1;">
        <div class="card-header">
            <h2 class="card-title">Pending User Registrations</h2>
            <span class="badge <?= count($pending_users) > 0 ? 'badge-pending' : 'badge-approved' ?>">
                <?= count($pending_users) ?> pending
            </span>
        </div>

        <?php if (empty($pending_users)): ?>
            <div class="empty-state">
                <strong>No pending registrations.</strong>
                <p>All department registration requests have been reviewed.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Full Name</th>
                            <th>Dept / Staff ID</th>
                            <th>Email</th>
                            <th>Role &amp; Year</th>
                            <th>Requested</th>
                            <th>Decision</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_users as $pu): ?>
                            <tr>
                                <td><strong><?= e($pu['full_name']) ?></strong></td>
                                <td class="mono small"><?= e($pu['dept_id_number']) ?></td>
                                <td class="small"><?= e($pu['email']) ?></td>
                                <td>
                                    <span class="badge badge-role-<?= e($pu['role']) ?>"><?= e(role_label($pu['role'])) ?></span>
                                    <?php if ($pu['year_level'] !== null): ?>
                                        <span class="small text-muted">· Y<?= (int) $pu['year_level'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-light"><?= e(format_date($pu['created_at'])) ?></td>
                                <td>
                                    <form method="post" action="admin.php" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="review_user">
                                        <input type="hidden" name="user_id" value="<?= (int) $pu['id'] ?>">
                                        <button type="submit" name="decision" value="approved" class="btn btn-success btn-sm">Approve</button>
                                        <button type="submit" name="decision" value="rejected" class="btn btn-danger btn-sm"
                                                data-confirm="Reject registration for <?= e($pu['full_name']) ?>?">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <details style="margin-top: 1rem;">
            <summary class="small" style="cursor: pointer; font-weight: 600; color: var(--primary);">
                View All Department Accounts (<?= count($all_users) ?>)
            </summary>
            <div class="table-responsive" style="margin-top: 0.75rem;">

            <div class="form-group" style="margin-bottom: 0.75rem;">
    <label for="admin-user-search">Search Department Accounts</label>
    <input type="search"
           id="admin-user-search"
           class="form-control"
           placeholder="Search by name, email, or department ID..."
           data-live-filter="tbody[data-admin-user-results]"
           data-empty-notice="[data-admin-users-empty]">
</div>

<div class="empty-state is-hidden" data-admin-users-empty>
    <strong>No accounts match your search.</strong>
    <p>Try another name, email, or department ID.</p>
</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Dept ID</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                  <tbody data-admin-user-results>
                        <?php foreach ($all_users as $u): ?>
                        <tr data-filter-item>
                                <td><?= e($u['full_name']) ?></td>
                                <td class="mono small"><?= e($u['dept_id_number']) ?></td>
                                <td class="small"><?= e($u['email']) ?></td>
                                <td><span class="badge badge-role-<?= e($u['role']) ?>"><?= e(role_label($u['role'])) ?></span></td>
                                <td><span class="badge badge-<?= e($u['approval_status']) ?>"><?= e(ucfirst($u['approval_status'])) ?></span></td>
                                <td>
                                    <?php if ((int) $u['id'] !== (int) $admin['id']): ?>
                                        <form method="post" action="admin.php" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="review_user">
                                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                            <?php if ($u['approval_status'] !== 'approved'): ?>
                                                <button type="submit" name="decision" value="approved" class="btn btn-success btn-sm">Approve</button>
                                            <?php endif; ?>
                                            <?php if ($u['approval_status'] !== 'rejected'): ?>
                                                <button type="submit" name="decision" value="rejected" class="btn btn-outline btn-sm"
                                                        data-confirm="Revoke / reject account for <?= e($u['full_name']) ?>?">Reject</button>
                                            <?php endif; ?>
                                        </form>
                                    <?php else: ?>
                                        <span class="small text-light">Current Admin</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    </section>

    <!-- 2. Pending Materials -->
    <section id="materials" class="card stage-in" style="--stage-i: 2;">
        <div class="card-header">
            <h2 class="card-title">Pending Student-Uploaded Materials</h2>
            <span class="badge <?= count($pending_materials) > 0 ? 'badge-pending' : 'badge-approved' ?>">
                <?= count($pending_materials) ?> pending
            </span>
        </div>

        <?php if (empty($pending_materials)): ?>
            <div class="empty-state">
                <strong>No pending materials to review.</strong>
                <p>Student and senior mentor uploads waiting for approval will appear here.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Title &amp; File</th>
                            <th>Type</th>
                            <th>Uploader</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_materials as $pm): ?>
                            <tr>
                                <td class="mono small"><?= e($pm['course_code']) ?> · Y<?= (int) $pm['year_level'] ?></td>
                                <td>
                                    <strong><?= e($pm['title']) ?></strong><br>
                                    <span class="small mono text-light"><?= e($pm['original_filename']) ?> (<?= e(format_bytes((int) $pm['file_size_bytes'])) ?>)</span>
                                </td>
                                <td><span class="badge badge-type"><?= e(material_type_label($pm['material_type'])) ?></span></td>
                                <td class="small">
                                    <?= e($pm['uploader_name']) ?><br>
                                    <span class="badge badge-role-<?= e($pm['uploader_role']) ?>"><?= e(role_label($pm['uploader_role'])) ?></span>
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <a href="download.php?id=<?= (int) $pm['id'] ?>" class="btn btn-outline btn-sm">Download</a>
                                        <form method="post" action="admin.php" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="review_material">
                                            <input type="hidden" name="material_id" value="<?= (int) $pm['id'] ?>">
                                            <button type="submit" name="decision" value="approved" class="btn btn-success btn-sm">Approve</button>
                                            <button type="submit" name="decision" value="rejected" class="btn btn-danger btn-sm"
                                                    data-confirm="Reject this material upload?">Reject</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- 3. Manage Courses -->
    <section id="courses" class="split-layout scroll-stage" style="--stage-i: 0;">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Software Engineering Courses</h2>
                <span class="badge badge-neutral"><?= count($courses) ?> courses</span>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Course Title</th>
                            <th>Year / Sem</th>
                            <th>Usage</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $c):
                            $in_use = ((int) $c['material_count'] > 0) || ((int) $c['question_count'] > 0);
                        ?>
                            <tr>
                                <td class="mono"><strong><?= e($c['course_code']) ?></strong></td>
                                <td>
                                    <?= e($c['title']) ?>
                                    <?php if (!empty($c['description'])): ?>
                                        <div class="small text-light"><?= e($c['description']) ?></div>
                                    <?php endif; ?>
                                    <details style="margin-top: 0.45rem;">
                                        <summary class="small" style="cursor: pointer; color: var(--primary); font-weight: 600;">Edit course</summary>
                                        <form method="post" action="admin.php" style="margin-top: 0.6rem;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="edit_course">
                                            <input type="hidden" name="course_id" value="<?= (int) $c['id'] ?>">
                                            <div class="form-row">
                                                <div class="form-group">
                                                    <label>Code</label>
                                                    <input type="text" name="course_code" class="form-control" required maxlength="20" value="<?= e($c['course_code']) ?>">
                                                </div>
                                                <div class="form-group">
                                                    <label>Title</label>
                                                    <input type="text" name="title" class="form-control" required maxlength="160" value="<?= e($c['title']) ?>">
                                                </div>
                                            </div>
                                            <div class="form-row">
                                                <div class="form-group">
                                                    <label>Year</label>
                                                    <select name="year_level" class="form-control" required>
                                                        <?php foreach (YEAR_LEVEL_LABELS as $yr_num => $yr_label): ?>
                                                            <option value="<?= $yr_num ?>" <?= (int) $c['year_level'] === $yr_num ? 'selected' : '' ?>><?= e($yr_label) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="form-group">
                                                    <label>Semester</label>
                                                    <select name="semester" class="form-control" required>
                                                        <option value="1" <?= (int) $c['semester'] === 1 ? 'selected' : '' ?>>Semester 1</option>
                                                        <option value="2" <?= (int) $c['semester'] === 2 ? 'selected' : '' ?>>Semester 2</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label>Description</label>
                                                <input type="text" name="description" class="form-control" value="<?= e($c['description'] ?? '') ?>">
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                                        </form>
                                    </details>
                                </td>
                                <td class="small">Year <?= (int) $c['year_level'] ?> · Sem <?= (int) $c['semester'] ?></td>
                                <td class="small text-muted">
                                    <?= (int) $c['material_count'] ?> mat<br>
                                    <?= (int) $c['question_count'] ?> Q&amp;A
                                </td>
                                <td>
                                    <?php if ($in_use): ?>
                                        <span class="small text-light" title="Courses with existing materials or Q&A cannot be deleted.">In use</span>
                                    <?php else: ?>
                                        <form method="post" action="admin.php" class="inline-form"
                                              data-confirm="Delete unused course <?= e($c['course_code']) ?>?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_course">
                                            <input type="hidden" name="course_id" value="<?= (int) $c['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Add New Course</h2>
            </div>
            <form method="post" action="admin.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_course">

                <div class="form-group">
                    <label for="course-code">Course Code</label>
                    <input type="text" id="course-code" name="course_code" class="form-control"
                           required maxlength="20" placeholder="e.g., SE308">
                </div>

                <div class="form-group">
                    <label for="course-title">Course Title</label>
                    <input type="text" id="course-title" name="title" class="form-control"
                           required maxlength="160" placeholder="e.g., Cloud Native Engineering">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="course-year">Year Level</label>
                        <select id="course-year" name="year_level" class="form-control" required>
                            <?php foreach (YEAR_LEVEL_LABELS as $yr_num => $yr_label): ?>
                                <option value="<?= $yr_num ?>"><?= e($yr_label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="course-sem">Semester</label>
                        <select id="course-sem" name="semester" class="form-control" required>
                            <option value="1">Semester 1</option>
                            <option value="2">Semester 2</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="course-desc">Description (Optional)</label>
                    <textarea id="course-desc" name="description" class="form-control"
                              placeholder="Key syllabus topics..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Add Course</button>
            </form>
        </div>
    </section>

    <!-- 4. Targeted Announcements -->
    <section id="announcements" class="split-layout scroll-stage" style="--stage-i: 1;">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Manage Department Announcements</h2>
                <span class="badge badge-neutral"><?= count($announcements) ?> total</span>
            </div>

            <?php if (empty($announcements)): ?>
                <div class="empty-state">
                    <strong>No announcements posted yet.</strong>
                </div>
            <?php else: ?>
                <div class="stack">
                    <?php foreach ($announcements as $ann): ?>
                        <article class="card <?= (int) $ann['is_pinned'] === 1 ? 'card-pinned' : '' ?>" style="padding: 0.95rem;">
                            <div class="card-header">
                                <div>
                                    <strong><?= e($ann['title']) ?></strong>
                                    <div class="card-meta">
                                        <span><?= e(format_date($ann['created_at'], true)) ?></span>
                                        <span>&middot;</span>
                                        <span>Target: <?= $ann['target_role'] === 'all' ? 'All Roles' : e(role_label($ann['target_role'])) ?></span>
                                        <span><?= $ann['target_year'] !== null ? '· Year ' . (int) $ann['target_year'] : '· All Years' ?></span>
                                    </div>
                                </div>
                                <div class="row-actions">
                                    <?php if ((int) $ann['is_pinned'] === 1): ?>
                                        <span class="badge badge-pinned">Pinned</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <p class="small"><?= nl2br(e($ann['body'])) ?></p>
                            <div class="row-actions">
                                <form method="post" action="admin.php" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_pin_announcement">
                                    <input type="hidden" name="announcement_id" value="<?= (int) $ann['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm">
                                        <?= (int) $ann['is_pinned'] === 1 ? 'Unpin' : 'Pin Notice' ?>
                                    </button>
                                </form>
                                <form method="post" action="admin.php" class="inline-form"
                                      data-confirm="Delete this announcement permanently?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_announcement">
                                    <input type="hidden" name="announcement_id" value="<?= (int) $ann['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Post Targeted Announcement</h2>
            </div>
            <form method="post" action="admin.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="post_announcement">

                <div class="form-group">
                    <label for="ann-title">Title</label>
                    <input type="text" id="ann-title" name="title" class="form-control"
                           required maxlength="200" placeholder="Announcement headline...">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="ann-role">Target Role</label>
                        <select id="ann-role" name="target_role" class="form-control">
                            <option value="all">All Roles</option>
                            <option value="student">Students</option>
                            <option value="senior_mentor">Senior Mentors</option>
                            <option value="teacher">Teachers</option>
                            <option value="admin">Admins</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="ann-year">Target Year</label>
                        <select id="ann-year" name="target_year" class="form-control">
                            <option value="">All Years</option>
                            <?php foreach (YEAR_LEVEL_LABELS as $yr_num => $yr_label): ?>
                                <option value="<?= $yr_num ?>"><?= e($yr_label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="ann-body">Announcement Message</label>
                    <textarea id="ann-body" name="body" class="form-control" required
                              placeholder="Write clear instructions, deadlines, or room details..."></textarea>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_pinned" value="1">
                        Pin this notice at the top of dashboards
                    </label>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Publish Announcement</button>
            </form>
        </div>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
