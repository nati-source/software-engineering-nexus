<?php
/**
 * Course Q&A Forum (qa.php)
 *
 * Flow:
 * 1. Require authenticated approved user.
 * 2. Handle POST requests: ask_question, post_answer, verify_answer (teacher/senior_mentor/admin/author).
 * 3. If ?question_id=X is present, render question thread + answers; otherwise render filterable question list + Ask form.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$user = require_login();
$pdo  = get_pdo();

$courses = $pdo->query(
    'SELECT id, course_code, title, year_level FROM courses ORDER BY year_level ASC, course_code ASC'
)->fetchAll();
$course_ids = array_column($courses, 'id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'ask_question') {
        require_csrf('qa.php');
        $course_id = filter_var($_POST['course_id'] ?? 0, FILTER_VALIDATE_INT);
        $title     = trim((string) ($_POST['title'] ?? ''));
        $body      = trim((string) ($_POST['body'] ?? ''));

        if ($course_id === false || !in_array($course_id, array_map('intval', $course_ids), true)) {
            set_flash('error', 'Please select a valid course.');
            redirect('qa.php');
        }
        if ($title === '' || mb_strlen($title) > 200) {
            set_flash('error', 'Please enter a concise question title (max 200 characters).');
            redirect('qa.php');
        }
        if ($body === '') {
            set_flash('error', 'Please describe your question in detail.');
            redirect('qa.php');
        }

        $ins = $pdo->prepare('INSERT INTO questions (course_id, author_id, title, body, is_resolved) VALUES (?, ?, ?, ?, 0)');
        $ins->execute([$course_id, (int) $user['id'], $title, $body]);
        $new_id = (int) $pdo->lastInsertId();

        set_flash('success', 'Your course question has been posted.');
        redirect('qa.php?question_id=' . $new_id);
    }

    if ($action === 'post_answer') {
        $question_id = filter_var($_POST['question_id'] ?? 0, FILTER_VALIDATE_INT);
        $redirect_url = ($question_id && $question_id > 0) ? 'qa.php?question_id=' . $question_id : 'qa.php';
        require_csrf($redirect_url);

        $body = trim((string) ($_POST['body'] ?? ''));
        if ($question_id === false || $question_id <= 0) {
            set_flash('error', 'Invalid question.');
            redirect('qa.php');
        }
        if ($body === '') {
            set_flash('error', 'Please write an answer before submitting.');
            redirect($redirect_url);
        }

        $q_check = $pdo->prepare('SELECT id FROM questions WHERE id = ? LIMIT 1');
        $q_check->execute([$question_id]);
        if (!$q_check->fetch()) {
            set_flash('error', 'Question does not exist.');
            redirect('qa.php');
        }

        $ins = $pdo->prepare('INSERT INTO answers (question_id, author_id, body, is_verified) VALUES (?, ?, ?, 0)');
        $ins->execute([$question_id, (int) $user['id'], $body]);

        set_flash('success', 'Your answer has been posted.');
        redirect($redirect_url);
    }

    if ($action === 'verify_answer') {
        $question_id  = filter_var($_POST['question_id'] ?? 0, FILTER_VALIDATE_INT);
        $answer_id    = filter_var($_POST['answer_id'] ?? 0, FILTER_VALIDATE_INT);
        $redirect_url = ($question_id && $question_id > 0) ? 'qa.php?question_id=' . $question_id : 'qa.php';
        require_csrf($redirect_url);

        if ($question_id === false || $answer_id === false || $question_id <= 0 || $answer_id <= 0) {
            set_flash('error', 'Invalid verification target.');
            redirect('qa.php');
        }

        $q_stmt = $pdo->prepare('SELECT id, author_id FROM questions WHERE id = ? LIMIT 1');
        $q_stmt->execute([$question_id]);
        $q_row = $q_stmt->fetch();

        if (!$q_row) {
            set_flash('error', 'Question not found.');
            redirect('qa.php');
        }

        $can_verify = in_array($user['role'], ['teacher', 'senior_mentor', 'admin'], true)
            || ((int) $q_row['author_id'] === (int) $user['id']);

        if (!$can_verify) {
            set_flash('error', 'Only teachers, senior mentors, or the question author can verify an answer.');
            redirect($redirect_url);
        }

        $a_check = $pdo->prepare('SELECT id FROM answers WHERE id = ? AND question_id = ? LIMIT 1');
        $a_check->execute([$answer_id, $question_id]);
        if (!$a_check->fetch()) {
            set_flash('error', 'Answer not found for this question.');
            redirect($redirect_url);
        }

        try {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE answers SET is_verified = 0 WHERE question_id = ?')->execute([$question_id]);
            $pdo->prepare('UPDATE answers SET is_verified = 1 WHERE id = ?')->execute([$answer_id]);
            $pdo->prepare('UPDATE questions SET is_resolved = 1 WHERE id = ?')->execute([$question_id]);
            $pdo->commit();
            set_flash('success', 'Answer marked Verified / Accepted and question resolved!');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Verify answer error: ' . $e->getMessage());
            set_flash('error', 'Could not verify answer right now.');
        }

        redirect($redirect_url);
    }

    if ($action === 'unverify_answer') {
        $question_id  = filter_var($_POST['question_id'] ?? 0, FILTER_VALIDATE_INT);
        $answer_id    = filter_var($_POST['answer_id'] ?? 0, FILTER_VALIDATE_INT);
        $redirect_url = ($question_id && $question_id > 0) ? 'qa.php?question_id=' . $question_id : 'qa.php';
        require_csrf($redirect_url);

        if ($question_id === false || $answer_id === false || $question_id <= 0 || $answer_id <= 0) {
            set_flash('error', 'Invalid unverify target.');
            redirect('qa.php');
        }

        $q_stmt = $pdo->prepare('SELECT id, author_id FROM questions WHERE id = ? LIMIT 1');
        $q_stmt->execute([$question_id]);
        $q_row = $q_stmt->fetch();
        if (!$q_row) {
            set_flash('error', 'Question not found.');
            redirect('qa.php');
        }

        $can_verify = in_array($user['role'], ['teacher', 'senior_mentor', 'admin'], true)
            || ((int) $q_row['author_id'] === (int) $user['id']);
        if (!$can_verify) {
            set_flash('error', 'You do not have permission to unverify answers on this question.');
            redirect($redirect_url);
        }

        try {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE answers SET is_verified = 0 WHERE id = ? AND question_id = ?')->execute([$answer_id, $question_id]);
            $v_cnt = $pdo->prepare('SELECT COUNT(*) FROM answers WHERE question_id = ? AND is_verified = 1');
            $v_cnt->execute([$question_id]);
            if ((int) $v_cnt->fetchColumn() === 0) {
                $pdo->prepare('UPDATE questions SET is_resolved = 0 WHERE id = ?')->execute([$question_id]);
            }
            $pdo->commit();
            set_flash('info', 'Verified status removed; question marked unresolved.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Unverify answer error: ' . $e->getMessage());
            set_flash('error', 'Could not update answer verification right now.');
        }

        redirect($redirect_url);
    }

    if ($action === 'delete_question') {
        $question_id = filter_var($_POST['question_id'] ?? 0, FILTER_VALIDATE_INT);
        $redirect_url = ($question_id && $question_id > 0) ? 'qa.php?question_id=' . $question_id : 'qa.php';
        require_csrf($redirect_url);

        if ($question_id === false || $question_id <= 0) {
            set_flash('error', 'Invalid question.');
            redirect('qa.php');
        }

        $q_stmt = $pdo->prepare('SELECT id, author_id FROM questions WHERE id = ? LIMIT 1');
        $q_stmt->execute([$question_id]);
        $q_row = $q_stmt->fetch();

        if (!$q_row) {
            set_flash('error', 'Question not found.');
            redirect('qa.php');
        }

        $can_delete = ($user['role'] === 'admin') || ((int) $q_row['author_id'] === (int) $user['id']);
        if (!$can_delete) {
            set_flash('error', 'Only the question author or an admin can delete this question.');
            redirect($redirect_url);
        }

        $pdo->prepare('DELETE FROM questions WHERE id = ?')->execute([$question_id]);
        set_flash('success', 'Question deleted.');
        redirect('qa.php');
    }

    if ($action === 'delete_answer') {
        $question_id  = filter_var($_POST['question_id'] ?? 0, FILTER_VALIDATE_INT);
        $answer_id    = filter_var($_POST['answer_id'] ?? 0, FILTER_VALIDATE_INT);
        $redirect_url = ($question_id && $question_id > 0) ? 'qa.php?question_id=' . $question_id : 'qa.php';
        require_csrf($redirect_url);

        if ($question_id === false || $answer_id === false || $question_id <= 0 || $answer_id <= 0) {
            set_flash('error', 'Invalid answer selected.');
            redirect('qa.php');
        }

        $a_stmt = $pdo->prepare('SELECT id, author_id FROM answers WHERE id = ? AND question_id = ? LIMIT 1');
        $a_stmt->execute([$answer_id, $question_id]);
        $a_row = $a_stmt->fetch();

        if (!$a_row) {
            set_flash('error', 'Answer not found.');
            redirect($redirect_url);
        }

        $can_delete = ($user['role'] === 'admin') || ((int) $a_row['author_id'] === (int) $user['id']);
        if (!$can_delete) {
            set_flash('error', 'Only the answer author or an admin can delete this answer.');
            redirect($redirect_url);
        }

        try {
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM answers WHERE id = ? AND question_id = ?')->execute([$answer_id, $question_id]);
            $v_cnt = $pdo->prepare('SELECT COUNT(*) FROM answers WHERE question_id = ? AND is_verified = 1');
            $v_cnt->execute([$question_id]);
            if ((int) $v_cnt->fetchColumn() === 0) {
                $pdo->prepare('UPDATE questions SET is_resolved = 0 WHERE id = ?')->execute([$question_id]);
            }
            $pdo->commit();
            set_flash('success', 'Answer deleted.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Delete answer error: ' . $e->getMessage());
            set_flash('error', 'Could not delete answer right now.');
        }

        redirect($redirect_url);
    }

    set_flash('error', 'Unknown Q&A action.');
    redirect('qa.php');
}

// Single Question Detail View
$view_question_id = filter_input(INPUT_GET, 'question_id', FILTER_VALIDATE_INT);

if ($view_question_id !== false && $view_question_id !== null && $view_question_id > 0) {
    $q_stmt = $pdo->prepare(
        'SELECT q.*, c.course_code, c.title AS course_title, c.year_level,
                u.full_name AS author_name, u.role AS author_role
         FROM questions q
         JOIN courses c ON c.id = q.course_id
         JOIN users u ON u.id = q.author_id
         WHERE q.id = ?
         LIMIT 1'
    );
    $q_stmt->execute([$view_question_id]);
    $question = $q_stmt->fetch();

    if (!$question) {
        set_flash('error', 'Question not found.');
        redirect('qa.php');
    }

    $a_stmt = $pdo->prepare(
        'SELECT a.*, u.full_name AS author_name, u.role AS author_role
         FROM answers a
         JOIN users u ON u.id = a.author_id
         WHERE a.question_id = ?
         ORDER BY a.is_verified DESC, a.created_at ASC'
    );
    $a_stmt->execute([$view_question_id]);
    $answers = $a_stmt->fetchAll();

    $can_verify = in_array($user['role'], ['teacher', 'senior_mentor', 'admin'], true)
        || ((int) $question['author_id'] === (int) $user['id']);
    $can_delete_question = ($user['role'] === 'admin') || ((int) $question['author_id'] === (int) $user['id']);

    $page_title = $question['title'];
    require __DIR__ . '/includes/header.php';
    ?>

    <div class="page-header stage-in" style="--stage-i: 0;">
        <div>
            <div class="row-actions" style="margin-bottom: 0.35rem;">
                <span class="badge badge-type mono"><?= e($question['course_code']) ?> · Year <?= (int) $question['year_level'] ?></span>
                <span class="badge <?= (int) $question['is_resolved'] === 1 ? 'badge-resolved' : 'badge-unresolved' ?>">
                    <?= (int) $question['is_resolved'] === 1 ? 'Resolved' : 'Unresolved' ?>
                </span>
            </div>
            <h1><?= e($question['title']) ?></h1>
            <p>
                Asked by <strong><?= e($question['author_name']) ?></strong>
                <span class="badge badge-role-<?= e($question['author_role']) ?>"><?= e(role_label($question['author_role'])) ?></span>
                &middot; <?= e(format_date($question['created_at'], true)) ?>
            </p>
        </div>
        <div class="row-actions">
            <?php if ($can_delete_question): ?>
                <form method="post" action="qa.php" class="inline-form"
                      data-confirm="Delete this question and all its answers permanently?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_question">
                    <input type="hidden" name="question_id" value="<?= (int) $question['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete Question</button>
                </form>
            <?php endif; ?>
            <a href="qa.php" class="btn btn-outline btn-sm">&larr; All Questions</a>
        </div>
    </div>

    <div class="stack">
        <article class="card stage-in" style="--stage-i: 1;">
            <p style="margin: 0;"><?= nl2br(e($question['body'])) ?></p>
        </article>

        <h2 class="section-title" style="margin-bottom: 0;">Answers (<?= count($answers) ?>)</h2>

        <?php if (empty($answers)): ?>
            <div class="empty-state">
                <strong>No answers posted yet.</strong>
                <p>Share an explanation or hint below to help your fellow SE student.</p>
            </div>
        <?php else: ?>
            <?php foreach ($answers as $ans_idx => $ans):
                $can_delete_answer = ($user['role'] === 'admin') || ((int) $ans['author_id'] === (int) $user['id']);
            ?>
                <article class="qa-answer stage-in <?= (int) $ans['is_verified'] === 1 ? 'qa-answer-verified' : '' ?>"
                         style="--stage-i: <?= min($ans_idx + 2, 7) ?>;">
                    <div class="card-header">
                        <div class="card-meta" style="margin-top: 0;">
                            <strong><?= e($ans['author_name']) ?></strong>
                            <span class="badge badge-role-<?= e($ans['author_role']) ?>"><?= e(role_label($ans['author_role'])) ?></span>
                            <span><?= e(format_date($ans['created_at'], true)) ?></span>
                        </div>
                        <div class="row-actions">
                            <?php if ((int) $ans['is_verified'] === 1): ?>
                                <span class="badge badge-verified">Verified / Accepted Answer</span>
                                <?php if ($can_verify): ?>
                                    <form method="post" action="qa.php" class="inline-form"
                                          data-confirm="Remove verified status from this answer?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="unverify_answer">
                                        <input type="hidden" name="question_id" value="<?= (int) $question['id'] ?>">
                                        <input type="hidden" name="answer_id" value="<?= (int) $ans['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">Unverify</button>
                                    </form>
                                <?php endif; ?>
                            <?php elseif ($can_verify): ?>
                                <form method="post" action="qa.php" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="verify_answer">
                                    <input type="hidden" name="question_id" value="<?= (int) $question['id'] ?>">
                                    <input type="hidden" name="answer_id" value="<?= (int) $ans['id'] ?>">
                                    <button type="submit" class="btn btn-success btn-sm">Mark Verified / Accepted</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($can_delete_answer): ?>
                                <form method="post" action="qa.php" class="inline-form"
                                      data-confirm="Delete this answer permanently?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_answer">
                                    <input type="hidden" name="question_id" value="<?= (int) $question['id'] ?>">
                                    <input type="hidden" name="answer_id" value="<?= (int) $ans['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <p style="margin: 0;"><?= nl2br(e($ans['body'])) ?></p>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>

        <section class="card">
            <h3 class="card-title" style="margin-bottom: 0.75rem;">Post an Answer</h3>
            <form method="post" action="qa.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="post_answer">
                <input type="hidden" name="question_id" value="<?= (int) $question['id'] ?>">

                <div class="form-group">
                    <label for="answer-body">Your Answer</label>
                    <textarea id="answer-body" name="body" class="form-control" required
                              placeholder="Provide a clear explanation, steps, or code example..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Submit Answer</button>
            </form>
        </section>
    </div>

    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Question List View
$filter_course = filter_input(INPUT_GET, 'course_id', FILTER_VALIDATE_INT);
$filter_status = trim((string) ($_GET['status'] ?? 'all'));
$search_q      = trim((string) ($_GET['q'] ?? ''));

$where  = [];
$params = [];

if ($filter_course !== false && $filter_course !== null && $filter_course > 0) {
    $where[]  = 'q.course_id = ?';
    $params[] = $filter_course;
} else {
    $filter_course = null;
}

if ($filter_status === 'resolved') {
    $where[] = 'q.is_resolved = 1';
} elseif ($filter_status === 'unresolved') {
    $where[] = 'q.is_resolved = 0';
} else {
    $filter_status = 'all';
}

if ($search_q !== '') {
    $like     = '%' . $search_q . '%';
    $where[]  = '(q.title LIKE ? OR q.body LIKE ? OR c.course_code LIKE ?)';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = 'SELECT q.*, c.course_code, c.title AS course_title, c.year_level,
               u.full_name AS author_name, u.role AS author_role,
               (SELECT COUNT(*) FROM answers a WHERE a.question_id = q.id) AS answer_count
        FROM questions q
        JOIN courses c ON c.id = q.course_id
        JOIN users u ON u.id = q.author_id';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY q.is_resolved ASC, q.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$questions = $stmt->fetchAll();

$page_title = 'Course Q&A Forum';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header stage-in" style="--stage-i: 0;">
    <div>
        <h1>Course Q&amp;A Forum</h1>
        <p>Ask course questions and browse answers verified by faculty, senior mentors, or question authors.</p>
    </div>
</div>

<form method="get" action="qa.php" class="filter-bar stage-in" style="--stage-i: 1;">
    <div class="filter-grid">
        <div>
            <label for="qa-course">Course</label>
            <select id="qa-course" name="course_id" class="form-control">
                <option value="">All Courses</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $filter_course === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= e($c['course_code']) ?> — <?= e($c['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="qa-status">Status</label>
            <select id="qa-status" name="status" class="form-control">
                <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>All Questions</option>
                <option value="unresolved" <?= $filter_status === 'unresolved' ? 'selected' : '' ?>>Unresolved</option>
                <option value="resolved" <?= $filter_status === 'resolved' ? 'selected' : '' ?>>Resolved</option>
            </select>
        </div>

        <div>
            <label for="qa-search">Search Keyword</label>
            <input type="text" id="qa-search" name="q" class="form-control"
                   value="<?= e($search_q) ?>" placeholder="Keyword or course code...">
        </div>

        <div class="row-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="qa.php" class="btn btn-outline">Reset</a>
        </div>
    </div>
</form>

<div class="split-layout">
    <section class="stack">
        <?php if (empty($questions)): ?>
            <div class="empty-state">
                <strong>No course questions match these filters.</strong>
                <p>Use the form on the right to post a new question.</p>
            </div>
        <?php else: ?>
            <?php foreach ($questions as $q_idx => $q): ?>
                <article class="card card-interactive scroll-stage" style="--stage-i: <?= min($q_idx, 5) ?>;">
                    <div class="card-header">
                        <div>
                            <div class="row-actions" style="margin-bottom: 0.3rem;">
                                <span class="badge badge-type mono"><?= e($q['course_code']) ?> · Y<?= (int) $q['year_level'] ?></span>
                                <span class="badge <?= (int) $q['is_resolved'] === 1 ? 'badge-resolved' : 'badge-unresolved' ?>">
                                    <?= (int) $q['is_resolved'] === 1 ? 'Resolved' : 'Unresolved' ?>
                                </span>
                            </div>
                            <h2 class="card-title">
                                <a href="qa.php?question_id=<?= (int) $q['id'] ?>"><?= e($q['title']) ?></a>
                            </h2>
                        </div>
                        <span class="badge badge-neutral"><?= (int) $q['answer_count'] ?> answer(s)</span>
                    </div>

                    <p class="small text-muted">
                        <?= e(mb_strimwidth($q['body'], 0, 200, '...')) ?>
                    </p>

                    <div class="card-footer">
                        <div class="small text-light">
                            Asked by <strong><?= e($q['author_name']) ?></strong>
                            (<?= e(role_label($q['author_role'])) ?>)
                            &middot; <?= e(format_date($q['created_at'])) ?>
                        </div>
                        <a href="qa.php?question_id=<?= (int) $q['id'] ?>" class="btn btn-outline btn-sm">View Discussion &rarr;</a>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <aside class="card stage-in" style="--stage-i: 2;">
        <div class="card-header">
            <h2 class="card-title">Ask a Course Question</h2>
        </div>

        <form method="post" action="qa.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="ask_question">

            <div class="form-group">
                <label for="ask-course">Course</label>
                <select id="ask-course" name="course_id" class="form-control" required>
                    <option value="">-- Select Course --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= (int) $c['id'] ?>">
                            Y<?= (int) $c['year_level'] ?> · <?= e($c['course_code']) ?> — <?= e($c['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="ask-title">Question Title</label>
                <input type="text" id="ask-title" name="title" class="form-control"
                       required maxlength="200" placeholder="Summarize your question clearly...">
            </div>

            <div class="form-group">
                <label for="ask-body">Question Details</label>
                <textarea id="ask-body" name="body" class="form-control" required
                          placeholder="Include what you tried, error details, or concept confusion..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Post Question</button>
        </form>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
