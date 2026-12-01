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

<div class="page-header">
    <div>
        <h1>Welcome, <?= e($user['full_name']) ?></h1>
        <p>
            <span class="badge badge-role-<?= e($user['role']) ?>"><?= e(role_label($user['role'])) ?></span>
            <?php if ($user['year_level'] !== null): ?>
                &middot; Year <?= (int) $user['year_level'] ?>
            <?php endif; ?>
            &middot; ID: <span class="mono"><?= e($user['dept_id_number']) ?></span>
        </p>
    </div>
    <div class="row-actions">
        <a href="materials.php" class="btn btn-primary btn-sm">Browse Materials</a>
        <a href="mentorship.php" class="btn btn-outline btn-sm">Find a Mentor</a>
        <a href="qa.php" class="btn btn-outline btn-sm">Ask Q&amp;A</a>
    </div>
</div>

<?php if ($user['role'] === 'admin' && ($pending_users_count > 0 || $pending_materials_count > 0)): ?>
    <div class="alert alert-warning">
        <span>
            Admin Action Needed: <strong><?= $pending_users_count ?></strong> pending user registration(s) and
            <strong><?= $pending_materials_count ?></strong> pending material upload(s) awaiting review.
        </span>
        <a href="admin.php" class="btn btn-primary btn-sm">Open Admin Panel</a>
    </div>
<?php endif; ?>

<section class="stats-grid" aria-label="Department Summary Statistics">
    <div class="stat-card">
        <div class="stat-label">Approved Materials</div>
        <div class="stat-value"><?= $approved_materials_count ?></div>
        <div class="stat-sub"><a href="materials.php">View course library &rarr;</a></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Active Mentors</div>
        <div class="stat-value"><?= $accepting_mentors_count ?></div>
        <div class="stat-sub"><a href="mentorship.php">Browse directory &rarr;</a></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Unresolved Q&amp;A</div>
        <div class="stat-value"><?= $open_questions_count ?></div>
        <div class="stat-sub"><a href="qa.php?status=unresolved">Help answer peers &rarr;</a></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Open Project Teams</div>
        <div class="stat-value"><?= $open_projects_count ?></div>
        <div class="stat-sub"><a href="projects.php?tab=team_finder">Find teammates &rarr;</a></div>
    </div>
</section>

<div class="split-layout">
    <section>
        <h2 class="section-title">Department Noticeboard</h2>
        <?php if (empty($announcements)): ?>
            <div class="empty-state">
                <strong>No announcements for your role or year level right now.</strong>
                <p>Department notices posted by admins will appear here.</p>
            </div>
        <?php else: ?>
            <div class="stack">
                <?php foreach ($announcements as $ann): ?>
                    <article class="card <?= (int) $ann['is_pinned'] === 1 ? 'card-pinned' : '' ?>">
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
                                    <span class="badge badge-pinned">Pinned</span>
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
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Recent Approved Materials</h2>
                <a href="materials.php" class="small">View all</a>
            </div>
            <?php if (empty($recent_materials)): ?>
                <p class="text-muted small">No approved materials uploaded yet.</p>
            <?php else: ?>
                <div class="stack">
                    <?php foreach ($recent_materials as $mat): ?>
                        <div class="card" style="padding: 0.85rem;">
                            <div class="row-actions" style="justify-content: space-between; margin-bottom: 0.25rem;">
                                <span class="mono small"><strong><?= e($mat['course_code']) ?></strong> · Y<?= (int) $mat['year_level'] ?></span>
                                <?php if ((int) $mat['is_official'] === 1): ?>
                                    <span class="badge badge-official">Official</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-weight: 600; font-size: 0.94rem;"><?= e($mat['title']) ?></div>
                            <div class="small text-muted" style="margin: 0.2rem 0 0.5rem;">
                                <?= e(material_type_label($mat['material_type'])) ?> &middot; <?= e(format_bytes((int) $mat['file_size_bytes'])) ?>
                                &middot; <?= (int) $mat['download_count'] ?> downloads
                            </div>
                            <a href="download.php?id=<?= (int) $mat['id'] ?>" class="btn btn-outline btn-sm">Download</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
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
