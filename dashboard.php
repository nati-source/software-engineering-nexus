<?php
/**
 * Department Dashboard & Targeted Noticeboard (dashboard.php)
 *
 * Flow:
 * 1. Require authenticated approved user.
 * 2. Fetch targeted announcements (pinned first), summary statistics, and recent approved materials.
 * 3. Render dashboard overview.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = require_login();
$pdo  = get_pdo();

// 1. Targeted announcements filtered by user role and year_level (admin sees all notices)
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
    $ann_stmt  = $pdo->prepare(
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
$approved_materials_count = (int) $pdo->query("SELECT COUNT(*) FROM materials WHERE status = 'approved'")->fetchColumn();
$accepting_mentors_count  = (int) $pdo->query(
    "SELECT COUNT(*) FROM users u
     JOIN mentor_profiles mp ON mp.user_id = u.id
     WHERE u.approval_status = 'approved' AND u.role IN ('teacher', 'senior_mentor') AND mp.is_accepting = 1"
)->fetchColumn();
$open_questions_count     = (int) $pdo->query('SELECT COUNT(*) FROM questions WHERE is_resolved = 0')->fetchColumn();
$open_projects_count      = (int) $pdo->query("SELECT COUNT(*) FROM project_posts WHERE post_type = 'team_finder' AND status = 'open'")->fetchColumn();

$pending_users_count     = 0;
$pending_materials_count = 0;
if ($user['role'] === 'admin') {
    $pending_users_count     = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE approval_status = 'pending'")->fetchColumn();
    $pending_materials_count = (int) $pdo->query("SELECT COUNT(*) FROM materials WHERE status = 'pending'")->fetchColumn();
}

// 3. Recent approved materials
$recent_materials = $pdo->query(
    "SELECT m.id, m.title, m.material_type, m.file_size_bytes, m.is_official, m.download_count, m.created_at,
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
    'SELECT q.id, q.title, q.created_at, c.course_code, u.full_name AS author_name,
            (SELECT COUNT(*) FROM answers a WHERE a.question_id = q.id) AS answer_count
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

<section class="welcome-banner stage-in" style="--stage-i: 0;">
    <div>
        <div class="row-actions">
            <span class="badge badge-pinned"><?= e(role_label($user['role'])) ?><?= $user['year_level'] !== null ? ' · Year ' . (int) $user['year_level'] : '' ?></span>
            <span class="mono small text-muted"><?= e($user['dept_id_number']) ?></span>
        </div>
        <h1>Welcome back, <?= e($user['full_name']) ?></h1>
        <p class="text-muted small" style="margin: 0;">SE Department Hub &middot; Software Engineering Portal</p>
    </div>
    <div class="row-actions">
        <a href="materials.php" class="btn btn-primary btn-sm"><?= ui_icon('book', 15) ?> Browse Materials</a>
        <a href="mentorship.php" class="btn btn-outline btn-sm"><?= ui_icon('users', 15) ?> Find a Mentor</a>
        <a href="qa.php" class="btn btn-outline btn-sm"><?= ui_icon('forum', 15) ?> Ask Q&amp;A</a>
    </div>
</section>

<?php if ($user['role'] === 'admin' && ($pending_users_count > 0 || $pending_materials_count > 0)): ?>
    <div class="alert alert-warning stage-in" style="--stage-i: 1;">
        <span>
            Admin Action Needed: <strong class="tabular-nums"><?= $pending_users_count ?></strong> pending user registration(s) and
            <strong class="tabular-nums"><?= $pending_materials_count ?></strong> pending material upload(s) awaiting review.
        </span>
        <a href="admin.php" class="btn btn-primary btn-sm">Open Admin Panel</a>
    </div>
<?php endif; ?>

<section class="stats-grid" aria-label="Department Summary Statistics">
    <div class="stat-card stage-in" style="--stage-i: 1;">
        <div class="stat-head">
            <span class="stat-label">Approved Materials</span>
            <span class="stat-icon"><?= ui_icon('book', 20) ?></span>
        </div>
        <div class="stat-value" data-countup><?= $approved_materials_count ?></div>
        <div class="stat-sub"><a href="materials.php">View course library &rarr;</a></div>
    </div>
    <div class="stat-card stage-in" style="--stage-i: 2;">
        <div class="stat-head">
            <span class="stat-label">Active Mentors</span>
            <span class="stat-icon"><?= ui_icon('users', 20) ?></span>
        </div>
        <div class="stat-value" data-countup><?= $accepting_mentors_count ?></div>
        <div class="stat-sub"><a href="mentorship.php">Browse directory &rarr;</a></div>
    </div>
    <div class="stat-card stage-in" style="--stage-i: 3;">
        <div class="stat-head">
            <span class="stat-label">Unresolved Q&amp;A</span>
            <span class="stat-icon"><?= ui_icon('forum', 20) ?></span>
        </div>
        <div class="stat-value" data-countup><?= $open_questions_count ?></div>
        <div class="stat-sub"><a href="qa.php?status=unresolved">Help answer peers &rarr;</a></div>
    </div>
    <div class="stat-card stage-in" style="--stage-i: 4;">
        <div class="stat-head">
            <span class="stat-label">Open Project Teams</span>
            <span class="stat-icon"><?= ui_icon('code', 20) ?></span>
        </div>
        <div class="stat-value" data-countup><?= $open_projects_count ?></div>
        <div class="stat-sub"><a href="projects.php?tab=team_finder">Find teammates &rarr;</a></div>
    </div>
</section>

<div class="split-layout">
    <section>
        <h2 class="section-title stage-in" style="--stage-i: 2;">Department Noticeboard</h2>
        <?php if (empty($announcements)): ?>
            <div class="empty-state stage-in" style="--stage-i: 3;">
                <strong>No announcements for your role or year level right now.</strong>
                <p>Department notices posted by admins will appear here.</p>
            </div>
        <?php else: ?>
            <div class="stack">
                <?php foreach ($announcements as $ann_idx => $ann): ?>
                    <article class="card card-interactive scroll-stage <?= (int) $ann['is_pinned'] === 1 ? 'card-pinned' : '' ?>"
                             style="--stage-i: <?= min($ann_idx, 6) ?>;">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title"><?= e($ann['title']) ?></h3>
                                <div class="card-meta">
                                    <span>By <?= e($ann['author_name']) ?></span>
                                    <span>&middot;</span>
                                    <span><?= e(format_date($ann['created_at'], true)) ?></span>
                                </div>
                            </div>
                            <div class="row-actions">
                                <?php if ((int) $ann['is_pinned'] === 1): ?>
                                    <span class="badge badge-pinned"><?= ui_icon('pin', 12) ?> Pinned</span>
                                <?php endif; ?>
                                <span class="badge badge-type">
                                    <?= $ann['target_role'] === 'all' ? 'All Roles' : e(role_label($ann['target_role'])) ?>
                                    <?= $ann['target_year'] !== null ? ' · Year ' . (int) $ann['target_year'] : ' · All Years' ?>
                                </span>
                            </div>
                        </div>
                        <p><?= nl2br(e($ann['body'])) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <aside class="stack">
        <div class="card stage-in" style="--stage-i: 3;">
            <div class="card-header">
                <h2 class="card-title">Recent Approved Materials</h2>
                <a href="materials.php" class="small">View all</a>
            </div>
            <?php if (empty($recent_materials)): ?>
                <p class="text-muted small">No approved materials uploaded yet.</p>
            <?php else: ?>
                <div class="stack">
                    <?php foreach ($recent_materials as $mat): ?>
                        <div class="card" style="padding: 0.85rem; background-color: var(--bg-surface-low);">
                            <div class="row-actions" style="justify-content: space-between; margin-bottom: 0.25rem;">
                                <span class="mono small"><strong><?= e($mat['course_code']) ?></strong> · Y<?= (int) $mat['year_level'] ?></span>
                                <?php if ((int) $mat['is_official'] === 1): ?>
                                    <span class="badge badge-official">Official</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-weight: 600; font-size: 0.94rem;"><?= e($mat['title']) ?></div>
                            <div class="small text-muted tabular-nums" style="margin: 0.2rem 0 0.55rem;">
                                <?= e(material_type_label($mat['material_type'])) ?> &middot; <?= e(format_bytes((int) $mat['file_size_bytes'])) ?>
                                &middot; <?= (int) $mat['download_count'] ?> downloads
                            </div>
                            <a href="download.php?id=<?= (int) $mat['id'] ?>" class="btn btn-outline btn-sm">
                                <?= ui_icon('download', 14) ?> Download
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card stage-in" style="--stage-i: 4;">
            <div class="card-header">
                <h2 class="card-title">Open Course Questions</h2>
                <a href="qa.php" class="small">Open Q&amp;A</a>
            </div>
            <?php if (empty($recent_questions)): ?>
                <p class="text-muted small">All current questions have verified answers!</p>
            <?php else: ?>
                <div class="stack">
                    <?php foreach ($recent_questions as $q): ?>
                        <div style="border-bottom: 1px solid var(--border); padding-bottom: 0.65rem;">
                            <span class="mono small text-muted"><?= e($q['course_code']) ?></span>
                            <div>
                                <a href="qa.php?question_id=<?= (int) $q['id'] ?>" style="font-weight: 600; font-size: 0.92rem;">
                                    <?= e($q['title']) ?>
                                </a>
                            </div>
                            <div class="small text-light">
                                By <?= e($q['author_name']) ?> &middot; <?= (int) $q['answer_count'] ?> answer(s)
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
