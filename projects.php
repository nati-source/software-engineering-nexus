<?php
/**
 * Project & Teammate Board (projects.php)
 *
 * Flow:
 * 1. Require authenticated approved user.
 * 2. Handle POST requests: create team_finder or showcase post, toggle status, or delete post.
 * 3. Read active tab (?tab=team_finder or ?tab=showcase) and optional course filter.
 * 4. Render tabs, live JS filter, project cards, and creation form.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$user = require_login();
$pdo  = get_pdo();

$tab = (($_GET['tab'] ?? 'team_finder') === 'showcase') ? 'showcase' : 'team_finder';

$courses = $pdo->query(
    'SELECT id, course_code, title, year_level FROM courses ORDER BY year_level ASC, course_code ASC'
)->fetchAll();
$course_ids = array_map('intval', array_column($courses, 'id'));

$can_post_showcase = in_array($user['role'], ['senior_mentor', 'teacher', 'admin'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action       = (string) ($_POST['action'] ?? '');
    $return_tab   = (($_POST['return_tab'] ?? 'team_finder') === 'showcase') ? 'showcase' : 'team_finder';
    $redirect_url = 'projects.php?tab=' . $return_tab;
    require_csrf($redirect_url);

    if ($action === 'create_post') {
        $post_type    = (($_POST['post_type'] ?? 'team_finder') === 'showcase') ? 'showcase' : 'team_finder';
        $title        = trim((string) ($_POST['title'] ?? ''));
        $course_raw   = trim((string) ($_POST['course_id'] ?? ''));
        $summary      = trim((string) ($_POST['summary'] ?? ''));
        $tech_stack   = trim((string) ($_POST['tech_stack'] ?? ''));
        $roles_needed = trim((string) ($_POST['roles_needed'] ?? ''));
        $repo_raw     = trim((string) ($_POST['repo_url'] ?? ''));

        if ($post_type === 'showcase' && !$can_post_showcase) {
            set_flash('error', 'Only senior mentors, teachers, and admins can publish to the Project Showcase.');
            redirect('projects.php?tab=showcase');
        }

        if ($title === '' || mb_strlen($title) > 200) {
            set_flash('error', 'Please enter a project title (max 200 characters).');
            redirect('projects.php?tab=' . $post_type);
        }
        if ($summary === '' || $tech_stack === '' || mb_strlen($tech_stack) > 255) {
            set_flash('error', 'Please provide both a project summary and tech stack.');
            redirect('projects.php?tab=' . $post_type);
        }
        if ($post_type === 'team_finder' && ($roles_needed === '' || mb_strlen($roles_needed) > 255)) {
            set_flash('error', 'Please specify the teammate roles you are looking for.');
            redirect('projects.php?tab=team_finder');
        }

        $course_id = null;
        if ($course_raw !== '') {
            $cid = filter_var($course_raw, FILTER_VALIDATE_INT);
            if ($cid === false || !in_array($cid, $course_ids, true)) {
                set_flash('error', 'Invalid course selected.');
                redirect('projects.php?tab=' . $post_type);
            }
            $course_id = $cid;
        }

        $repo_url = null;
        if ($repo_raw !== '') {
            $repo_url = safe_external_url($repo_raw);
            if ($repo_url === null || mb_strlen($repo_url) > 255) {
                set_flash('error', 'Repository/Demo link must be a valid http:// or https:// URL.');
                redirect('projects.php?tab=' . $post_type);
            }
        }

        $status = ($post_type === 'showcase' && $user['role'] === 'teacher') ? 'featured' : 'open';

        $ins = $pdo->prepare(
            'INSERT INTO project_posts (author_id, course_id, title, summary, tech_stack, post_type, roles_needed, repo_url, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            (int) $user['id'],
            $course_id,
            $title,
            $summary,
            $tech_stack,
            $post_type,
            $post_type === 'team_finder' ? $roles_needed : null,
            $repo_url,
            $status,
        ]);

        set_flash('success', $post_type === 'team_finder' ? 'Teammate recruitment post published!' : 'Project added to the department showcase!');
        redirect('projects.php?tab=' . $post_type);
    }

    if ($action === 'toggle_status') {
        $post_id = filter_var($_POST['post_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($post_id === false || $post_id <= 0) {
            set_flash('error', 'Invalid project post.');
            redirect($redirect_url);
        }

        $p_stmt = $pdo->prepare('SELECT id, author_id, status FROM project_posts WHERE id = ? LIMIT 1');
        $p_stmt->execute([$post_id]);
        $post = $p_stmt->fetch();

        if (!$post || ($user['role'] !== 'admin' && (int) $post['author_id'] !== (int) $user['id'])) {
            set_flash('error', 'You do not have permission to modify this post.');
            redirect($redirect_url);
        }

        $new_status = $post['status'] === 'open' ? 'closed' : 'open';
        $pdo->prepare('UPDATE project_posts SET status = ? WHERE id = ?')->execute([$new_status, $post_id]);
        set_flash('success', 'Project post marked as ' . $new_status . '.');
        redirect($redirect_url);
    }

    if ($action === 'delete_post') {
        $post_id = filter_var($_POST['post_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($post_id === false || $post_id <= 0) {
            set_flash('error', 'Invalid project post.');
            redirect($redirect_url);
        }

        $p_stmt = $pdo->prepare('SELECT id, author_id FROM project_posts WHERE id = ? LIMIT 1');
        $p_stmt->execute([$post_id]);
        $post = $p_stmt->fetch();

        if (!$post || ($user['role'] !== 'admin' && (int) $post['author_id'] !== (int) $user['id'])) {
            set_flash('error', 'You do not have permission to delete this post.');
            redirect($redirect_url);
        }

        $pdo->prepare('DELETE FROM project_posts WHERE id = ?')->execute([$post_id]);
        set_flash('success', 'Project post deleted.');
        redirect($redirect_url);
    }

    set_flash('error', 'Invalid project action.');
    redirect($redirect_url);
}

$stmt = $pdo->prepare(
    'SELECT pp.*, u.full_name AS author_name, u.email AS author_email, u.role AS author_role, u.year_level AS author_year,
            c.course_code, c.title AS course_title
     FROM project_posts pp
     JOIN users u ON u.id = pp.author_id
     LEFT JOIN courses c ON c.id = pp.course_id
     WHERE pp.post_type = ?
     ORDER BY (pp.status = \'featured\') DESC, (pp.status = \'open\') DESC, pp.created_at DESC'
);
$stmt->execute([$tab]);
$posts = $stmt->fetchAll();

$page_title = 'Project & Teammate Board';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header stage-in" style="--stage-i: 0;">
    <div>
        <h1>Project &amp; Teammate Board</h1>
        <p>Recruit teammates for semester software projects or explore completed capstone showcases.</p>
    </div>
</div>

<div class="tabs stage-in" style="--stage-i: 1;" role="tablist">
    <a href="projects.php?tab=team_finder" class="tab-link <?= $tab === 'team_finder' ? 'active' : '' ?>">
        Team Finder
    </a>
    <a href="projects.php?tab=showcase" class="tab-link <?= $tab === 'showcase' ? 'active' : '' ?>">
        Capstone &amp; Project Showcase
    </a>
</div>

<div class="split-layout">
    <section class="stack">
        <div class="filter-bar">
            <label for="project-live-search">Quick Filter Projects</label>
            <input type="text" id="project-live-search" class="form-control"
                   placeholder="Filter by title, tech stack, needed role, or author..."
                   data-live-filter="#projects-list" data-empty-notice="#projects-filter-empty">
        </div>

        <?php if (empty($posts)): ?>
            <div class="empty-state">
                <strong>No posts in <?= $tab === 'team_finder' ? 'Team Finder' : 'Project Showcase' ?> yet.</strong>
                <p>Share the first project entry from the panel on the right.</p>
            </div>
        <?php else: ?>
            <div id="projects-list" class="stack">
                <?php foreach ($posts as $p_idx => $p):
                    $can_manage = ($user['role'] === 'admin') || ((int) $p['author_id'] === (int) $user['id']);
                    $safe_url   = safe_external_url($p['repo_url']);
                    $filter_str = $p['title'] . ' ' . $p['tech_stack'] . ' ' . ($p['roles_needed'] ?? '') . ' ' . $p['author_name'] . ' ' . ($p['course_code'] ?? '');
                ?>
                    <article class="card card-interactive scroll-stage" style="--stage-i: <?= min($p_idx, 5) ?>;" data-filter-item data-filter-text="<?= e($filter_str) ?>">
                        <div class="card-header">
                            <div>
                                <div class="row-actions" style="margin-bottom: 0.3rem;">
                                    <?php if (!empty($p['course_code'])): ?>
                                        <span class="badge badge-type mono"><?= e($p['course_code']) ?></span>
                                    <?php endif; ?>
                                    <span class="badge badge-<?= e($p['status']) ?>"><?= e(ucfirst($p['status'])) ?></span>
                                </div>
                                <h2 class="card-title"><?= e($p['title']) ?></h2>
                                <div class="card-meta">
                                    <span>By <strong><?= e($p['author_name']) ?></strong></span>
                                    <span class="badge badge-role-<?= e($p['author_role']) ?>"><?= e(role_label($p['author_role'])) ?></span>
                                    <?php if ($p['author_year'] !== null): ?>
                                        <span>Year <?= (int) $p['author_year'] ?></span>
                                    <?php endif; ?>
                                    <span>&middot; <?= e(format_date($p['created_at'])) ?></span>
                                </div>
                            </div>
                        </div>

                        <p><?= nl2br(e($p['summary'])) ?></p>

                        <?php if ($tab === 'team_finder' && !empty($p['roles_needed'])): ?>
                            <div class="small" style="margin-bottom: 0.45rem;">
                                <strong>Roles Needed:</strong> <?= e($p['roles_needed']) ?>
                            </div>
                        <?php endif; ?>

                        <div class="tag-list">
                            <?php foreach (array_filter(array_map('trim', explode(',', $p['tech_stack']))) as $tech): ?>
                                <span class="tag"><?= e($tech) ?></span>
                            <?php endforeach; ?>
                        </div>

                        <div class="card-footer">
                            <div class="row-actions">
                                <?php if ($tab === 'team_finder'): ?>
                                    <span class="small text-muted">
                                        Contact: <a href="mailto:<?= e($p['author_email']) ?>"><?= e($p['author_email']) ?></a>
                                    </span>
                                <?php endif; ?>
                                <?php if ($safe_url !== null): ?>
                                    <a href="<?= e($safe_url) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-accent btn-sm">
                                        GitHub / Demo &nearr;
                                    </a>
                                <?php endif; ?>
                            </div>

                            <?php if ($can_manage): ?>
                                <div class="row-actions">
                                    <?php if ($tab === 'team_finder'): ?>
                                        <form method="post" action="projects.php?tab=<?= e($tab) ?>" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
                                            <input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
                                            <button type="submit" class="btn btn-outline btn-sm">
                                                <?= $p['status'] === 'open' ? 'Mark Closed' : 'Reopen' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="projects.php?tab=<?= e($tab) ?>" class="inline-form"
                                          data-confirm="Delete this project post?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_post">
                                        <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
                                        <input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div id="projects-filter-empty" class="empty-state is-hidden" style="margin-top: 1rem;">
                <strong>No project posts match your search.</strong>
            </div>
        <?php endif; ?>
    </section>

    <aside class="card stage-in" style="--stage-i: 2;">
        <div class="card-header">
            <h2 class="card-title">
                <?= $tab === 'team_finder' ? 'Post a Team Finder Idea' : 'Publish Capstone Showcase' ?>
            </h2>
        </div>

        <?php if ($tab === 'showcase' && !$can_post_showcase): ?>
            <p class="text-muted small">
                Showcase submissions are reserved for <strong>Senior Mentors</strong> and <strong>Teachers</strong>
                sharing completed capstone or reference semester projects.
            </p>
            <a href="projects.php?tab=team_finder" class="btn btn-primary btn-block">Post in Team Finder Instead</a>
        <?php else: ?>
            <form method="post" action="projects.php?tab=<?= e($tab) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_post">
                <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
                <input type="hidden" name="post_type" value="<?= e($tab) ?>">

                <div class="form-group">
                    <label for="proj-title">Project Title</label>
                    <input type="text" id="proj-title" name="title" class="form-control"
                           required maxlength="200" placeholder="e.g., Campus Lab Booking System">
                </div>

                <div class="form-group">
                    <label for="proj-course">Related Course (Optional)</label>
                    <select id="proj-course" name="course_id" class="form-control">
                        <option value="">-- General / No Specific Course --</option>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?= (int) $c['id'] ?>">
                                Y<?= (int) $c['year_level'] ?> · <?= e($c['course_code']) ?> — <?= e($c['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="proj-summary">Summary</label>
                    <textarea id="proj-summary" name="summary" class="form-control" required
                              placeholder="Goals, problem solved, and scope..."></textarea>
                </div>

                <div class="form-group">
                    <label for="proj-stack">Tech Stack (comma-separated)</label>
                    <input type="text" id="proj-stack" name="tech_stack" class="form-control"
                           required maxlength="255" placeholder="e.g., PHP 8, MySQL, HTML5, Vanilla JS">
                </div>

                <?php if ($tab === 'team_finder'): ?>
                    <div class="form-group">
                        <label for="proj-roles">Roles Needed</label>
                        <input type="text" id="proj-roles" name="roles_needed" class="form-control"
                               required maxlength="255" placeholder="e.g., Backend PHP, UI Designer, QA Tester">
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="proj-repo">GitHub / Demo URL (Optional)</label>
                    <input type="url" id="proj-repo" name="repo_url" class="form-control"
                           maxlength="255" placeholder="https://github.com/username/project">
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <?= $tab === 'team_finder' ? 'Publish Team Request' : 'Publish Showcase' ?>
                </button>
            </form>
        <?php endif; ?>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
