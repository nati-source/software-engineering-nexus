
<?php
/**
 * Department Dashboard & Targeted Noticeboard (dashboard.php)
 * Professional dashboard design.
 * Existing database queries and functionality are preserved.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = require_login();
$pdo  = get_pdo();

// 1. Targeted announcements filtered by role and year level
if ($user['role'] === 'admin') {
    $ann_stmt = $pdo->query(
        'SELECT a.*, u.full_name AS author_name, u.role AS author_role
         FROM announcements a
         JOIN users u ON u.id = a.author_id
         ORDER BY a.is_pinned DESC, a.created_at DESC
         LIMIT 12'
    );
    $announcements = $ann_stmt->fetchAll();
} else {
    $user_year = $user['year_level'] !== null ? (int) $user['year_level'] : 0;

    $ann_stmt = $pdo->prepare(
        'SELECT a.*, u.full_name AS author_name, u.role AS author_role
         FROM announcements a
         JOIN users u ON u.id = a.author_id
         WHERE (a.target_role = ? OR a.target_role = ?)
           AND (a.target_year IS NULL OR a.target_year = ?)
         ORDER BY a.is_pinned DESC, a.created_at DESC
         LIMIT 12'
    );

    $ann_stmt->execute(['all', $user['role'], $user_year]);
    $announcements = $ann_stmt->fetchAll();
}

// 2. Summary statistics
$approved_materials_count = (int) $pdo->query(
    "SELECT COUNT(*) FROM materials WHERE status = 'approved'"
)->fetchColumn();

$accepting_mentors_count = (int) $pdo->query(
    "SELECT COUNT(*) FROM users u
     JOIN mentor_profiles mp ON mp.user_id = u.id
     WHERE u.approval_status = 'approved'
       AND u.role IN ('teacher', 'senior_mentor')
       AND mp.is_accepting = 1"
)->fetchColumn();

$open_questions_count = (int) $pdo->query(
    'SELECT COUNT(*) FROM questions WHERE is_resolved = 0'
)->fetchColumn();

$open_projects_count = (int) $pdo->query(
    "SELECT COUNT(*) FROM project_posts
     WHERE post_type = 'team_finder' AND status = 'open'"
)->fetchColumn();

$pending_users_count = 0;
$pending_materials_count = 0;

if ($user['role'] === 'admin') {
    $pending_users_count = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE approval_status = 'pending'"
    )->fetchColumn();

    $pending_materials_count = (int) $pdo->query(
        "SELECT COUNT(*) FROM materials WHERE status = 'pending'"
    )->fetchColumn();
}

// 3. Recent approved materials
$recent_materials = $pdo->query(
    "SELECT m.id, m.title, m.material_type, m.file_size_bytes,
            m.is_official, m.download_count, m.created_at,
            c.course_code, c.title AS course_title, c.year_level,
            u.full_name AS uploader_name, u.role AS uploader_role
     FROM materials m
     JOIN courses c ON c.id = m.course_id
     JOIN users u ON u.id = m.uploaded_by
     WHERE m.status = 'approved'
     ORDER BY m.created_at DESC
     LIMIT 5"
)->fetchAll();

// 4. Recent unresolved course questions
$recent_questions = $pdo->query(
    'SELECT q.id, q.title, q.created_at, c.course_code,
            u.full_name AS author_name,
            (SELECT COUNT(*) FROM answers a
             WHERE a.question_id = q.id) AS answer_count
     FROM questions q
     JOIN courses c ON c.id = q.course_id
     JOIN users u ON u.id = q.author_id
     WHERE q.is_resolved = 0
     ORDER BY q.created_at DESC
     LIMIT 4'
)->fetchAll();

$page_title = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<main class="dashboard-page">

    <!-- Welcome section -->
    <section class="welcome-banner dashboard-welcome stage-in"
             style="--stage-i: 0;">

        <div class="dashboard-welcome-content">
            <div class="dashboard-user-meta">
                <span class="badge badge-pinned">
                    <?= e(role_label($user['role'])) ?>
                    <?= $user['year_level'] !== null
                        ? ' · Year ' . (int) $user['year_level']
                        : '' ?>
                </span>

                <span class="mono small text-muted">
                    <?= e($user['dept_id_number']) ?>
                </span>
            </div>

            <h1>
                Welcome back, <?= e($user['full_name']) ?>!
            </h1>

            <p class="dashboard-subtitle">
                Your Software Engineering Department Hub.
                Access learning materials, mentorship, projects and discussions.
            </p>
        </div>

        <div class="dashboard-actions">
            <a href="materials.php" class="btn btn-primary">
                <?= ui_icon('book', 16) ?>
                Browse Materials
            </a>

            <a href="mentorship.php" class="btn btn-outline">
                <?= ui_icon('users', 16) ?>
                Find a Mentor
            </a>

            <a href="qa.php" class="btn btn-outline">
                <?= ui_icon('forum', 16) ?>
                Ask Q&amp;A
            </a>
        </div>
    </section>

    <!-- Admin notifications -->
    <?php if (
        $user['role'] === 'admin'
        && ($pending_users_count > 0 || $pending_materials_count > 0)
    ): ?>

        <div class="alert alert-warning dashboard-admin-alert stage-in"
             style="--stage-i: 1;">

            <div>
                <strong>Admin Action Needed</strong>

                <p>
                    <?= $pending_users_count ?> pending user registration(s)
                    and <?= $pending_materials_count ?> pending material
                    upload(s) awaiting review.
                </p>
            </div>

            <a href="admin.php" class="btn btn-primary btn-sm">
                Open Admin Panel
            </a>
        </div>

    <?php endif; ?>

    <!-- Department statistics -->
    <section class="dashboard-stat-section"
             aria-label="Department Summary Statistics">

        <div class="dashboard-section-heading">
            <div>
                <h2>Department Overview</h2>
                <p>Quick summary of department activities.</p>
            </div>
        </div>

        <div class="stats-grid dashboard-stats-grid">

            <article class="stat-card dashboard-stat-card stage-in"
                     style="--stage-i: 1;">

                <div class="stat-head">
                    <span class="stat-label">Approved Materials</span>
                    <span class="stat-icon">
                        <?= ui_icon('book', 20) ?>
                    </span>
                </div>

                <div class="stat-value" data-countup>
                    <?= $approved_materials_count ?>
                </div>

                <div class="stat-sub">
                    <a href="materials.php">
                        View course library &rarr;
                    </a>
                </div>
            </article>

            <article class="stat-card dashboard-stat-card stage-in"
                     style="--stage-i: 2;">

                <div class="stat-head">
                    <span class="stat-label">Active Mentors</span>
                    <span class="stat-icon">
                        <?= ui_icon('users', 20) ?>
                    </span>
                </div>

                <div class="stat-value" data-countup>
                    <?= $accepting_mentors_count ?>
                </div>

                <div class="stat-sub">
                    <a href="mentorship.php">
                        Browse directory &rarr;
                    </a>
                </div>
            </article>

            <article class="stat-card dashboard-stat-card stage-in"
                     style="--stage-i: 3;">

                <div class="stat-head">
                    <span class="stat-label">Unresolved Q&amp;A</span>
                    <span class="stat-icon">
                        <?= ui_icon('forum', 20) ?>
                    </span>
                </div>

                <div class="stat-value" data-countup>
                    <?= $open_questions_count ?>
                </div>

                <div class="stat-sub">
                    <a href="qa.php?status=unresolved">
                        Help answer peers &rarr;
                    </a>
                </div>
            </article>

            <article class="stat-card dashboard-stat-card stage-in"
                     style="--stage-i: 4;">

                <div class="stat-head">
                    <span class="stat-label">Open Project Teams</span>
                    <span class="stat-icon">
                        <?= ui_icon('code', 20) ?>
                    </span>
                </div>

                <div class="stat-value" data-countup>
                    <?= $open_projects_count ?>
                </div>

                <div class="stat-sub">
                    <a href="projects.php?tab=team_finder">
                        Find teammates &rarr;
                    </a>
                </div>
            </article>

        </div>
    </section>

    <!-- Main dashboard content -->
    <div class="split-layout dashboard-content-grid">

        <!-- Department noticeboard -->
        <section class="dashboard-notice-section">

            <div class="dashboard-section-heading">
                <div>
                    <h2 class="section-title">Department Noticeboard</h2>
                    <p>Important updates and announcements.</p>
                </div>
            </div>

            <?php if (empty($announcements)): ?>

                <div class="empty-state dashboard-empty-state stage-in"
                     style="--stage-i: 3;">

                    <strong>
                        No announcements for your role or year level right now.
                    </strong>

                    <p>
                        Department notices posted by admins will appear here.
                    </p>
                </div>

            <?php else: ?>

                <div class="stack dashboard-announcement-list">

                    <?php foreach ($announcements as $ann_idx => $ann): ?>

                        <article
                            class="card card-interactive dashboard-announcement-card scroll-stage
                            <?= (int) $ann['is_pinned'] === 1
                                ? 'card-pinned'
                                : '' ?>"
                            style="--stage-i: <?= min($ann_idx, 6) ?>;">

                            <div class="card-header">

                                <div class="dashboard-announcement-heading">

                                    <h3 class="card-title">
                                        <?= e($ann['title']) ?>
                                    </h3>

                                    <div class="card-meta">
                                        <span>
                                            By <?= e($ann['author_name']) ?>
                                        </span>

                                        <span>&middot;</span>

                                        <span>
                                            <?= e(format_date(
                                                $ann['created_at'],
                                                true
                                            )) ?>
                                        </span>
                                    </div>

                                </div>

                                <div class="row-actions dashboard-badges">

                                    <?php if ((int) $ann['is_pinned'] === 1): ?>

                                        <span class="badge badge-pinned">
                                            <?= ui_icon('pin', 12) ?>
                                            Pinned
                                        </span>

                                    <?php endif; ?>

                                    <span class="badge badge-type">

                                        <?= $ann['target_role'] === 'all'
                                            ? 'All Roles'
                                            : e(role_label($ann['target_role'])) ?>

                                        <?= $ann['target_year'] !== null
                                            ? ' · Year ' . (int) $ann['target_year']
                                            : ' · All Years' ?>

                                    </span>

                                </div>

                            </div>

                            <p class="dashboard-announcement-body">
                                <?= nl2br(e($ann['body'])) ?>
                            </p>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

        <!-- Right sidebar -->
        <aside class="stack dashboard-sidebar">

            <!-- Recent approved materials -->
            <section class="card dashboard-panel-card stage-in"
                     style="--stage-i: 3;">

                <div class="card-header">

                    <div>
                        <h2 class="card-title">
                            Recent Approved Materials
                        </h2>
                        <p class="dashboard-panel-description">
                            Latest learning resources.
                        </p>
                    </div>

                    <a href="materials.php" class="small">
                        View all
                    </a>

                </div>

                <?php if (empty($recent_materials)): ?>

                    <p class="text-muted small">
                        No approved materials uploaded yet.
                    </p>

                <?php else: ?>

                    <div class="stack dashboard-material-list">

                        <?php foreach ($recent_materials as $mat): ?>

                            <article class="dashboard-material-item">

                                <div class="dashboard-material-top">

                                    <span class="mono small">
                                        <strong>
                                            <?= e($mat['course_code']) ?>
                                        </strong>
                                        · Y<?= (int) $mat['year_level'] ?>
                                    </span>

                                    <?php if ((int) $mat['is_official'] === 1): ?>

                                        <span class="badge badge-official">
                                            Official
                                        </span>

                                    <?php endif; ?>

                                </div>

                                <h3 class="dashboard-material-title">
                                    <?= e($mat['title']) ?>
                                </h3>

                                <div class="small text-muted tabular-nums
                                            dashboard-material-meta">

                                    <?= e(material_type_label(
                                        $mat['material_type']
                                    )) ?>

                                    &middot;

                                    <?= e(format_bytes(
                                        (int) $mat['file_size_bytes']
                                    )) ?>

                                    &middot;

                                    <?= (int) $mat['download_count'] ?>
                                    downloads

                                </div>

                                <a
                                    href="download.php?id=<?= (int) $mat['id'] ?>"
                                    class="btn btn-outline btn-sm">

                                    <?= ui_icon('download', 14) ?>
                                    Download

                                </a>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>

            <!-- Open course questions -->
            <section class="card dashboard-panel-card stage-in"
                     style="--stage-i: 4;">

                <div class="card-header">

                    <div>
                        <h2 class="card-title">
                            Open Course Questions
                        </h2>

                        <p class="dashboard-panel-description">
                            Recent questions from students.
                        </p>
                    </div>

                    <a href="qa.php" class="small">
                        Open Q&amp;A
                    </a>

                </div>

                <?php if (empty($recent_questions)): ?>

                    <p class="text-muted small">
                        All current questions have verified answers!
                    </p>

                <?php else: ?>

                    <div class="stack dashboard-question-list">

                        <?php foreach ($recent_questions as $q): ?>

                            <article class="dashboard-question-item">

                                <span class="mono small text-muted">
                                    <?= e($q['course_code']) ?>
                                </span>

                                <h3 class="dashboard-question-title">

                                    <a href="qa.php?question_id=<?= (int) $q['id'] ?>">
                                        <?= e($q['title']) ?>
                                    </a>

                                </h3>

                                <div class="small text-muted">
                                    By <?= e($q['author_name']) ?>
                                    &middot;
                                    <?= (int) $q['answer_count'] ?>
                                    answer(s)
                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>

        </aside>

    </div>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
