<?php
/**
 * Course Material Hub (materials.php)
 *
 * Flow:
 * 1. Require authenticated approved user.
 * 2. Handle POST requests: upload new material (trust rules by role) or delete material.
 * 3. Read GET filter parameters (year, course_id, type, search keyword).
 * 4. Fetch approved materials + current user's pending/rejected submissions.
 * 5. Render browse/filter area and upload form.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/upload_helper.php';

$user = require_login();
$pdo  = get_pdo();

$courses = $pdo->query(
    'SELECT id, course_code, title, year_level, semester
     FROM courses
     ORDER BY year_level ASC, semester ASC, course_code ASC'
)->fetchAll();

$course_ids_map = [];
foreach ($courses as $c) {
    $course_ids_map[(int) $c['id']] = $c;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('materials.php');
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'upload_material') {
        $course_id     = filter_var($_POST['course_id'] ?? 0, FILTER_VALIDATE_INT);
        $title         = trim((string) ($_POST['title'] ?? ''));
        $material_type = trim((string) ($_POST['material_type'] ?? ''));
        $description   = trim((string) ($_POST['description'] ?? ''));

        if ($course_id === false || !isset($course_ids_map[$course_id])) {
            set_flash('error', 'Please select a valid Software Engineering course.');
            redirect('materials.php');
        }
        if ($title === '' || mb_strlen($title) > 200) {
            set_flash('error', 'Please enter a material title (max 200 characters).');
            redirect('materials.php');
        }
        if (!array_key_exists($material_type, MATERIAL_TYPE_LABELS)) {
            set_flash('error', 'Please choose a valid material type.');
            redirect('materials.php');
        }
        if (!isset($_FILES['material_file'])) {
            set_flash('error', 'Please choose a file to upload.');
            redirect('materials.php');
        }

        $upload = handle_material_upload($_FILES['material_file']);
        if (!$upload['ok']) {
            set_flash('error', (string) ($upload['error'] ?? 'File upload failed.'));
            redirect('materials.php');
        }

        // Trust & Verification: teachers/admins are auto-approved & Official; students/mentors wait for approval
        $is_official = in_array($user['role'], ['teacher', 'admin'], true) ? 1 : 0;
        $status      = $is_official === 1 ? 'approved' : 'pending';

        $stmt = $pdo->prepare(
            'INSERT INTO materials
                (course_id, uploaded_by, title, description, material_type, file_path, original_filename, file_size_bytes, is_official, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $course_id,
            (int) $user['id'],
            $title,
            $description !== '' ? $description : null,
            $material_type,
            $upload['file_path'],
            $upload['original_filename'],
            $upload['file_size_bytes'],
            $is_official,
            $status,
        ]);

        if ($status === 'approved') {
            set_flash('success', 'Material uploaded and published immediately as an Official resource.');
        } else {
            set_flash('info', 'Material uploaded! It is marked Pending until reviewed by a Teacher or Department Admin.');
        }
        redirect('materials.php');
    }

    if ($action === 'delete_material') {
        $material_id = filter_var($_POST['material_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($material_id === false || $material_id <= 0) {
            set_flash('error', 'Invalid material selected.');
            redirect('materials.php');
        }

        $mat_stmt = $pdo->prepare('SELECT id, uploaded_by, file_path FROM materials WHERE id = ? LIMIT 1');
        $mat_stmt->execute([$material_id]);
        $mat = $mat_stmt->fetch();

        if (!$mat) {
            set_flash('error', 'Material not found.');
            redirect('materials.php');
        }

        $can_delete = ($user['role'] === 'admin') || ((int) $mat['uploaded_by'] === (int) $user['id']);
        if (!$can_delete) {
            set_flash('error', 'You do not have permission to delete this material.');
            redirect('materials.php');
        }

        $del = $pdo->prepare('DELETE FROM materials WHERE id = ?');
        $del->execute([$material_id]);

        $disk_path = UPLOAD_MATERIALS_DIR . DIRECTORY_SEPARATOR . basename((string) $mat['file_path']);
        if (is_file($disk_path)) {
            @unlink($disk_path);
        }

        set_flash('success', 'Material removed.');
        redirect('materials.php');
    }

    if ($action === 'review_material' && in_array($user['role'], ['teacher', 'admin'], true)) {
        $material_id = filter_var($_POST['material_id'] ?? 0, FILTER_VALIDATE_INT);
        $decision    = (string) ($_POST['decision'] ?? '');

        if ($material_id === false || $material_id <= 0 || !in_array($decision, ['approved', 'rejected'], true)) {
            set_flash('error', 'Invalid material review request.');
            redirect('materials.php');
        }

        $upd = $pdo->prepare("UPDATE materials SET status = ? WHERE id = ? AND status = 'pending'");
        $upd->execute([$decision, $material_id]);

        set_flash('success', $decision === 'approved' ? 'Student material approved and published.' : 'Student material rejected.');
        redirect('materials.php');
    }

    set_flash('error', 'Unknown action.');
    redirect('materials.php');
}

// Read GET filters
$filter_year   = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);
$filter_course = filter_input(INPUT_GET, 'course_id', FILTER_VALIDATE_INT);
$filter_type   = trim((string) ($_GET['type'] ?? ''));
$search_q      = trim((string) ($_GET['q'] ?? ''));

$where_clauses = ["m.status = 'approved'"];
$params        = [];

if ($filter_year !== false && $filter_year !== null && $filter_year >= 1 && $filter_year <= 5) {
    $where_clauses[] = 'c.year_level = ?';
    $params[]        = $filter_year;
} else {
    $filter_year = null;
}

if ($filter_course !== false && $filter_course !== null && $filter_course > 0) {
    $where_clauses[] = 'm.course_id = ?';
    $params[]        = $filter_course;
} else {
    $filter_course = null;
}

if ($filter_type !== '' && array_key_exists($filter_type, MATERIAL_TYPE_LABELS)) {
    $where_clauses[] = 'm.material_type = ?';
    $params[]        = $filter_type;
} else {
    $filter_type = '';
}

if ($search_q !== '') {
    $like            = '%' . $search_q . '%';
    $where_clauses[] = '(m.title LIKE ? OR m.description LIKE ? OR c.course_code LIKE ? OR c.title LIKE ?)';
    $params[]        = $like;
    $params[]        = $like;
    $params[]        = $like;
    $params[]        = $like;
}

$sql = 'SELECT m.*, c.course_code, c.title AS course_title, c.year_level, c.semester,
               u.full_name AS uploader_name, u.role AS uploader_role
        FROM materials m
        JOIN courses c ON c.id = m.course_id
        JOIN users u ON u.id = m.uploaded_by
        WHERE ' . implode(' AND ', $where_clauses) . '
        ORDER BY c.year_level ASC, c.course_code ASC, m.is_official DESC, m.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$materials = $stmt->fetchAll();

// Organize materials into Year -> Course hierarchy for clear browsing
$grouped = [];
foreach ($materials as $mat) {
    $yr = (int) $mat['year_level'];
    $cc = $mat['course_code'] . ' — ' . $mat['course_title'];
    $grouped[$yr][$cc][] = $mat;
}

// Fetch user's own pending or rejected uploads so they can monitor verification status
$my_stmt = $pdo->prepare(
    "SELECT m.*, c.course_code, c.title AS course_title, c.year_level
     FROM materials m
     JOIN courses c ON c.id = m.course_id
     WHERE m.uploaded_by = ? AND m.status IN ('pending', 'rejected')
     ORDER BY m.created_at DESC"
);
$my_stmt->execute([(int) $user['id']]);
$my_submissions = $my_stmt->fetchAll();

// Teachers & admins can review pending student/mentor uploads directly here
$pending_reviews = [];
if (in_array($user['role'], ['teacher', 'admin'], true)) {
    $pending_reviews = $pdo->query(
        "SELECT m.*, c.course_code, c.year_level, u.full_name AS uploader_name, u.role AS uploader_role
         FROM materials m
         JOIN courses c ON c.id = m.course_id
         JOIN users u ON u.id = m.uploaded_by
         WHERE m.status = 'pending'
         ORDER BY m.created_at ASC"
    )->fetchAll();
}

$page_title = 'Course Materials';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header stage-in" style="--stage-i: 0;">
    <div>
        <h1>Course Material Hub</h1>
        <p>Organized by Year Level &rarr; Course &rarr; Material Type. Max upload size: 5 MB.</p>
    </div>
</div>

<form method="get" action="materials.php" class="filter-bar stage-in" style="--stage-i: 1;">
    <div class="filter-grid">
        <div>
            <label for="filter-year">Year Level</label>
            <select id="filter-year" name="year" class="form-control">
                <option value="">All Years</option>
                <?php foreach (YEAR_LEVEL_LABELS as $yr_num => $yr_label): ?>
                    <option value="<?= $yr_num ?>" <?= $filter_year === $yr_num ? 'selected' : '' ?>>
                        <?= e($yr_label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="filter-course">Course</label>
            <select id="filter-course" name="course_id" class="form-control">
                <option value="">All Courses</option>
                <?php foreach ($courses as $course): ?>
                    <option value="<?= (int) $course['id'] ?>" <?= $filter_course === (int) $course['id'] ? 'selected' : '' ?>>
                        Y<?= (int) $course['year_level'] ?> · <?= e($course['course_code']) ?> — <?= e($course['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="filter-type">Material Type</label>
            <select id="filter-type" name="type" class="form-control">
                <option value="">All Types</option>
                <?php foreach (MATERIAL_TYPE_LABELS as $type_key => $type_label): ?>
                    <option value="<?= e($type_key) ?>" <?= $filter_type === $type_key ? 'selected' : '' ?>>
                        <?= e($type_label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

           <div>
            <label for="filter-q">Keyword Search</label>
            <input type="text" id="filter-q" name="q" class="form-control"
                   value="<?= e($search_q) ?>"
                   placeholder="Title, topic, or course code..."
                   data-live-filter="[data-material-results]"
                   data-empty-notice="[data-material-live-empty]">
        </div>
        <div class="row-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="materials.php" class="btn btn-outline">Reset</a>
        </div>
    </div>
</form>

<div class="split-layout">
    <section class="stack" data-material-results>

    <div class="empty-state is-hidden"
     data-material-live-empty>
    <strong>No materials match your search.</strong>
    <p>Try another keyword.</p>
</div>
        <?php if (!empty($pending_reviews)): ?>
            <div class="card card-pinned">
                <div class="card-header">
                    <h2 class="card-title">Pending Material Reviews (Teacher / Admin)</h2>
                    <span class="badge badge-pending"><?= count($pending_reviews) ?> awaiting review</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Material</th>
                                <th>Uploader</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_reviews as $pr): ?>
                                <tr>
                                    <td class="mono small"><?= e($pr['course_code']) ?><br>Y<?= (int) $pr['year_level'] ?></td>
                                    <td>
                                        <strong><?= e($pr['title']) ?></strong><br>
                                        <span class="badge badge-type"><?= e(material_type_label($pr['material_type'])) ?></span>
                                        <span class="small text-light"><?= e(format_bytes((int) $pr['file_size_bytes'])) ?></span>
                                    </td>
                                    <td class="small">
                                        <?= e($pr['uploader_name']) ?><br>
                                        <span class="badge badge-role-<?= e($pr['uploader_role']) ?>"><?= e(role_label($pr['uploader_role'])) ?></span>
                                    </td>
                                    <td>
                                        <div class="row-actions">
                                            <a href="download.php?id=<?= (int) $pr['id'] ?>" class="btn btn-outline btn-sm">Inspect</a>
                                            <form method="post" action="materials.php" class="inline-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="review_material">
                                                <input type="hidden" name="material_id" value="<?= (int) $pr['id'] ?>">
                                                <button type="submit" name="decision" value="approved" class="btn btn-success btn-sm">Approve</button>
                                                <button type="submit" name="decision" value="rejected" class="btn btn-danger btn-sm"
                                                        data-confirm="Reject this material submission?">Reject</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($my_submissions)): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">My Unapproved Submissions</h2>
                    <span class="badge badge-pending"><?= count($my_submissions) ?> item(s)</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($my_submissions as $sub): ?>
                                <tr>
                                    <td class="mono small"><?= e($sub['course_code']) ?></td>
                                    <td><?= e($sub['title']) ?></td>
                                    <td><span class="badge badge-type"><?= e(material_type_label($sub['material_type'])) ?></span></td>
                                    <td>
                                        <span class="badge badge-<?= e($sub['status']) ?>">
                                            <?= e(ucfirst($sub['status'])) ?>
                                        </span>
                                    </td>
                                    <td class="row-actions">
                                        <a href="download.php?id=<?= (int) $sub['id'] ?>" class="btn btn-outline btn-sm">File</a>
                                        <form method="post" action="materials.php" class="inline-form"
                                              data-confirm="Remove this uploaded submission?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_material">
                                            <input type="hidden" name="material_id" value="<?= (int) $sub['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($grouped)): ?>
            <div class="empty-state">
                <strong>No approved course materials match your filters.</strong>
                <p>Try clearing filters or upload the first verified study resource for this course.</p>
            </div>
        <?php else: ?>
            <?php $mat_stage = 0; foreach ($grouped as $year_num => $course_groups): ?>
                <div class="stack">
                    <h2 class="section-title scroll-stage" style="margin-bottom: 0; --stage-i: 0;">Year <?= (int) $year_num ?> Resources</h2>
                    <?php foreach ($course_groups as $course_heading => $items): ?>
                        <div class="card card-interactive scroll-stage" style="--stage-i: <?= min($mat_stage++, 5) ?>;">
                            <div class="card-header">
                                <h3 class="card-title"><?= e($course_heading) ?></h3>
                                <span class="badge badge-neutral"><?= count($items) ?> file(s)</span>
                            </div>

                            <div class="stack">
                                <?php foreach ($items as $mat): ?>
                                    <div data-filter-item
                                             style="border-top: 1px solid var(--border); padding-top: 0.75rem;">
                                        <div class="row-actions" style="justify-content: space-between;">
                                            <div class="row-actions">
                                                <strong><?= e($mat['title']) ?></strong>
                                                <span class="badge badge-type"><?= e(material_type_label($mat['material_type'])) ?></span>
                                                <?php if ((int) $mat['is_official'] === 1): ?>
                                                    <span class="badge badge-official">Official</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="row-actions">
                                                <a href="download.php?id=<?= (int) $mat['id'] ?>" class="btn btn-accent btn-sm">
                                                    <?= ui_icon('download', 14) ?> Download
                                                </a>
                                                <?php if ($user['role'] === 'admin' || (int) $mat['uploaded_by'] === (int) $user['id']): ?>
                                                    <form method="post" action="materials.php" class="inline-form"
                                                          data-confirm="Delete this material permanently?">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="delete_material">
                                                        <input type="hidden" name="material_id" value="<?= (int) $mat['id'] ?>">
                                                        <button type="submit" class="btn btn-outline btn-sm">Delete</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <?php if (!empty($mat['description'])): ?>
                                            <p class="small text-muted" style="margin: 0.35rem 0;">
                                                <?= e($mat['description']) ?>
                                            </p>
                                        <?php endif; ?>

                                        <div class="small text-light">
                                            File: <span class="mono"><?= e($mat['original_filename']) ?></span>
                                            (<?= e(format_bytes((int) $mat['file_size_bytes'])) ?>)
                                            &middot; Uploaded by <?= e($mat['uploader_name']) ?>
                                            (<?= e(role_label($mat['uploader_role'])) ?>)
                                            &middot; <?= (int) $mat['download_count'] ?> downloads
                                            &middot; <?= e(format_date($mat['created_at'])) ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <aside class="card stage-in" style="--stage-i: 2;">
        <div class="card-header">
            <h2 class="card-title"><?= ui_icon('upload', 18) ?> Upload Course Material</h2>
        </div>

        <p class="small text-muted">
            <?php if (in_array($user['role'], ['teacher', 'admin'], true)): ?>
                As a <strong><?= e(role_label($user['role'])) ?></strong>, your uploads are published immediately and marked <span class="badge badge-official">Official</span>.
            <?php else: ?>
                Student and mentor uploads start as <span class="badge badge-pending">Pending</span> until approved by a Teacher or Department Admin.
            <?php endif; ?>
        </p>

        <form method="post" action="materials.php" enctype="multipart/form-data" data-upload-form>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload_material">

            <div class="form-group">
                <label for="upload-course">Course</label>
                <select id="upload-course" name="course_id" class="form-control" required>
                    <option value="">-- Select Course --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= (int) $c['id'] ?>">
                            Year <?= (int) $c['year_level'] ?> · <?= e($c['course_code']) ?> — <?= e($c['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="upload-title">Material Title</label>
                <input type="text" id="upload-title" name="title" class="form-control"
                       required maxlength="200" placeholder="e.g., Week 4 Normalization Slides">
            </div>

            <div class="form-group">
                <label for="upload-type">Material Type</label>
                <select id="upload-type" name="material_type" class="form-control" required>
                    <?php foreach (MATERIAL_TYPE_LABELS as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="upload-desc">Short Description (Optional)</label>
                <textarea id="upload-desc" name="description" class="form-control"
                          placeholder="Topics covered, chapter range, or exam semester..."></textarea>
            </div>

            <div class="form-group">
                <label for="upload-file">Choose File (Max 5 MB)</label>
                <input type="file" id="upload-file" name="material_file" class="form-control" required
                       accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip,.png,.jpg">
                <span class="form-help">Allowed: .pdf, .doc, .docx, .ppt, .pptx, .txt, .zip, .png, .jpg</span>
                <div class="small text-muted" data-upload-info style="margin-top: 0.35rem;"></div>
                <div class="form-error is-hidden" data-upload-error></div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Upload Material</button>
        </form>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
