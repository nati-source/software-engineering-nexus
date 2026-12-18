<?php
/**
 * Mentorship Directory & Request Management (mentorship.php)
 *
 * Flow:
 * 1. Require authenticated approved user.
 * 2. Handle POST actions: submit mentorship request, accept/decline (with max_mentees check), mark completed.
 * 3. Fetch approved mentors with live accepted-mentee count, incoming requests, and outgoing requests.
 * 4. Render directory, incoming mentor queue, and student's sent requests.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$user           = require_login();
$pdo            = get_pdo();
$is_mentor_role = in_array($user['role'], ['teacher', 'senior_mentor'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('mentorship.php');
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'request_mentorship') {
        $mentor_id      = filter_var($_POST['mentor_id'] ?? 0, FILTER_VALIDATE_INT);
        $topic          = trim((string) ($_POST['topic'] ?? ''));
        $preferred_slot = trim((string) ($_POST['preferred_slot'] ?? ''));
        $message        = trim((string) ($_POST['message'] ?? ''));

        if ($mentor_id === false || $mentor_id <= 0 || $mentor_id === (int) $user['id']) {
            set_flash('error', 'Please select a valid mentor.');
            redirect('mentorship.php');
        }
        if ($topic === '' || mb_strlen($topic) > 200) {
            set_flash('error', 'Please enter a mentorship topic (max 200 characters).');
            redirect('mentorship.php');
        }
        if ($preferred_slot === '' || mb_strlen($preferred_slot) > 120) {
            set_flash('error', 'Please enter a preferred day/time slot.');
            redirect('mentorship.php');
        }
        if ($message === '') {
            set_flash('error', 'Please write a short introduction and what help you need.');
            redirect('mentorship.php');
        }

        // Verify mentor exists, is accepting, and has capacity
        $m_stmt = $pdo->prepare(
            "SELECT u.id, u.full_name, mp.max_mentees, mp.is_accepting,
                    (SELECT COUNT(*) FROM mentorship_requests mr WHERE mr.mentor_id = u.id AND mr.status = 'accepted') AS accepted_count
             FROM users u
             JOIN mentor_profiles mp ON mp.user_id = u.id
             WHERE u.id = ? AND u.approval_status = 'approved' AND u.role IN ('teacher', 'senior_mentor')
             LIMIT 1"
        );
        $m_stmt->execute([$mentor_id]);
        $mentor = $m_stmt->fetch();

        if (!$mentor) {
            set_flash('error', 'Selected mentor is unavailable.');
            redirect('mentorship.php');
        }
        if ((int) $mentor['is_accepting'] !== 1) {
            set_flash('warning', $mentor['full_name'] . ' is currently not accepting new mentees.');
            redirect('mentorship.php');
        }
        if ((int) $mentor['accepted_count'] >= (int) $mentor['max_mentees']) {
            set_flash('warning', $mentor['full_name'] . ' has reached their maximum mentee capacity.');
            redirect('mentorship.php');
        }

        // Prevent duplicate open pending/accepted request with same mentor
        $dup = $pdo->prepare(
            "SELECT id FROM mentorship_requests
             WHERE mentee_id = ? AND mentor_id = ? AND status IN ('pending', 'accepted')
             LIMIT 1"
        );
        $dup->execute([(int) $user['id'], $mentor_id]);
        if ($dup->fetch()) {
            set_flash('warning', 'You already have an active or pending mentorship request with ' . $mentor['full_name'] . '.');
            redirect('mentorship.php');
        }

        $ins = $pdo->prepare(
            "INSERT INTO mentorship_requests (mentee_id, mentor_id, topic, message, preferred_slot, status)
             VALUES (?, ?, ?, ?, ?, 'pending')"
        );
        $ins->execute([(int) $user['id'], $mentor_id, $topic, $message, $preferred_slot]);

        set_flash('success', 'Mentorship request sent to ' . $mentor['full_name'] . '.');
        redirect('mentorship.php');
    }

    if ($action === 'respond_request' && $is_mentor_role) {
        $request_id   = filter_var($_POST['request_id'] ?? 0, FILTER_VALIDATE_INT);
        $decision     = (string) ($_POST['decision'] ?? '');
        $mentor_reply = trim((string) ($_POST['mentor_reply'] ?? ''));

        if ($request_id === false || $request_id <= 0 || !in_array($decision, ['accept', 'decline'], true)) {
            set_flash('error', 'Invalid mentorship action.');
            redirect('mentorship.php');
        }

        try {
            $pdo->beginTransaction();

            $req_stmt = $pdo->prepare(
                "SELECT id, status FROM mentorship_requests WHERE id = ? AND mentor_id = ? FOR UPDATE"
            );
            $req_stmt->execute([$request_id, (int) $user['id']]);
            $req = $req_stmt->fetch();

            if (!$req || $req['status'] !== 'pending') {
                $pdo->rollBack();
                set_flash('error', 'Request not found or already processed.');
                redirect('mentorship.php');
            }

            if ($decision === 'accept') {
                $mp_stmt = $pdo->prepare('SELECT max_mentees FROM mentor_profiles WHERE user_id = ? FOR UPDATE');
                $mp_stmt->execute([(int) $user['id']]);
                $mp = $mp_stmt->fetch();
                $max_mentees = $mp ? (int) $mp['max_mentees'] : 5;

                $cnt_stmt = $pdo->prepare("SELECT COUNT(*) FROM mentorship_requests WHERE mentor_id = ? AND status = 'accepted'");
                $cnt_stmt->execute([(int) $user['id']]);
                $active_count = (int) $cnt_stmt->fetchColumn();

                if ($active_count >= $max_mentees) {
                    $pdo->rollBack();
                    set_flash('error', 'Cannot accept: you have reached your max mentees limit (' . $max_mentees . '). Mark an existing mentorship completed or raise your limit in Profile.');
                    redirect('mentorship.php');
                }
            }

            $new_status = $decision === 'accept' ? 'accepted' : 'declined';
            $upd = $pdo->prepare('UPDATE mentorship_requests SET status = ?, mentor_reply = ? WHERE id = ?');
            $upd->execute([$new_status, $mentor_reply !== '' ? $mentor_reply : null, $request_id]);

            $pdo->commit();
            set_flash('success', $decision === 'accept' ? 'Mentorship request accepted! Thread opened.' : 'Mentorship request declined.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Mentorship respond error: ' . $e->getMessage());
            set_flash('error', 'Could not process mentorship request.');
        }
        redirect('mentorship.php');
    }

    if ($action === 'complete_request' && $is_mentor_role) {
        $request_id = filter_var($_POST['request_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($request_id === false || $request_id <= 0) {
            set_flash('error', 'Invalid request ID.');
            redirect('mentorship.php');
        }

        $upd = $pdo->prepare(
            "UPDATE mentorship_requests SET status = 'completed'
             WHERE id = ? AND mentor_id = ? AND status = 'accepted'"
        );
        $upd->execute([$request_id, (int) $user['id']]);

        set_flash('success', 'Mentorship marked as completed. Your mentee slot is now free.');
        redirect('mentorship.php');
    }

    if ($action === 'cancel_request') {
        $request_id = filter_var($_POST['request_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($request_id === false || $request_id <= 0) {
            set_flash('error', 'Invalid mentorship request ID.');
            redirect('mentorship.php');
        }

        $del = $pdo->prepare(
            "DELETE FROM mentorship_requests
             WHERE id = ? AND mentee_id = ? AND status = 'pending'"
        );
        $del->execute([$request_id, (int) $user['id']]);

        if ($del->rowCount() > 0) {
            set_flash('info', 'Pending mentorship request withdrawn.');
        } else {
            set_flash('error', 'Request not found or can no longer be cancelled.');
        }
        redirect('mentorship.php');
    }

    set_flash('error', 'Invalid mentorship operation.');
    redirect('mentorship.php');
}

// Fetch Mentor Directory
$role_filter = trim((string) ($_GET['role'] ?? ''));
$mentor_sql  = "SELECT u.id, u.full_name, u.role, u.year_level, u.bio, u.skills,
                       mp.specialty_tracks, mp.office_hours, mp.max_mentees, mp.is_accepting,
                       (SELECT COUNT(*) FROM mentorship_requests mr WHERE mr.mentor_id = u.id AND mr.status = 'accepted') AS accepted_count
                FROM users u
                JOIN mentor_profiles mp ON mp.user_id = u.id
                WHERE u.approval_status = 'approved' AND u.role IN ('teacher', 'senior_mentor')";

$mentor_params = [];
if (in_array($role_filter, ['teacher', 'senior_mentor'], true)) {
    $mentor_sql .= ' AND u.role = ?';
    $mentor_params[] = $role_filter;
} else {
    $role_filter = '';
}
$mentor_sql .= " ORDER BY (u.role = 'teacher') DESC, mp.is_accepting DESC, u.full_name ASC";

$mentor_stmt = $pdo->prepare($mentor_sql);
$mentor_stmt->execute($mentor_params);
$mentors = $mentor_stmt->fetchAll();

// Fetch Incoming Requests (for teachers & senior mentors)
$incoming_requests = [];
if ($is_mentor_role) {
    $in_stmt = $pdo->prepare(
        'SELECT mr.*, u.full_name AS mentee_name, u.year_level AS mentee_year, u.skills AS mentee_skills
         FROM mentorship_requests mr
         JOIN users u ON u.id = mr.mentee_id
         WHERE mr.mentor_id = ?
         ORDER BY (mr.status = \'pending\') DESC, (mr.status = \'accepted\') DESC, mr.created_at DESC'
    );
    $in_stmt->execute([(int) $user['id']]);
    $incoming_requests = $in_stmt->fetchAll();
}

// Fetch Outgoing Requests (sent by current user)
$out_stmt = $pdo->prepare(
    'SELECT mr.*, u.full_name AS mentor_name, u.role AS mentor_role
     FROM mentorship_requests mr
     JOIN users u ON u.id = mr.mentor_id
     WHERE mr.mentee_id = ?
     ORDER BY mr.updated_at DESC'
);
$out_stmt->execute([(int) $user['id']]);
$outgoing_requests = $out_stmt->fetchAll();

$page_title = 'Mentorship';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header stage-in" style="--stage-i: 0;">
    <div>
        <h1>SE Mentorship Hub</h1>
        <p>Connect with Software Engineering teachers and senior mentors for academic &amp; project guidance.</p>
    </div>
    <?php if ($is_mentor_role): ?>
        <a href="profile.php" class="btn btn-outline btn-sm">Edit My Mentor Settings</a>
    <?php endif; ?>
</div>

<?php if ($is_mentor_role): ?>
    <section class="card stage-in" style="margin-bottom: 1.5rem; --stage-i: 1;">
        <div class="card-header">
            <h2 class="card-title">Incoming Mentorship Requests</h2>
            <span class="badge badge-neutral"><?= count($incoming_requests) ?> total</span>
        </div>

        <?php if (empty($incoming_requests)): ?>
            <div class="empty-state">
                <strong>No incoming mentorship requests yet.</strong>
                <p>Students can request sessions with you from the mentor directory below.</p>
            </div>
        <?php else: ?>
            <div class="stack">
                <?php foreach ($incoming_requests as $req): ?>
                    <article class="card" style="padding: 1rem;">
                        <div class="card-header">
                            <div>
                                <strong><?= e($req['topic']) ?></strong>
                                <div class="card-meta">
                                    <span>From: <strong><?= e($req['mentee_name']) ?></strong></span>
                                    <?php if ($req['mentee_year'] !== null): ?>
                                        <span>&middot; Year <?= (int) $req['mentee_year'] ?></span>
                                    <?php endif; ?>
                                    <span>&middot; Preferred slot: <?= e($req['preferred_slot']) ?></span>
                                </div>
                            </div>
                            <span class="badge badge-<?= e($req['status']) ?>"><?= e(ucfirst($req['status'])) ?></span>
                        </div>

                        <p class="small"><?= nl2br(e($req['message'])) ?></p>

                        <?php if (!empty($req['mentee_skills'])): ?>
                            <div class="small text-muted" style="margin-bottom: 0.65rem;">
                                <strong>Student Skills:</strong> <?= e($req['mentee_skills']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($req['status'] === 'pending'): ?>
                            <form method="post" action="mentorship.php" style="margin-top: 0.6rem;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="respond_request">
                                <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">

                                <div class="form-group" style="margin-bottom: 0.6rem;">
                                    <input type="text" name="mentor_reply" class="form-control"
                                           placeholder="Optional reply or meeting room note...">
                                </div>
                                <div class="row-actions">
                                    <button type="submit" name="decision" value="accept" class="btn btn-success btn-sm">Accept Request</button>
                                    <button type="submit" name="decision" value="decline" class="btn btn-danger btn-sm"
                                            data-confirm="Decline this mentorship request?">Decline</button>
                                </div>
                            </form>
                        <?php elseif ($req['status'] === 'accepted'): ?>
                            <div class="row-actions">
                                <a href="mentorship_chat.php?id=<?= (int) $req['id'] ?>" class="btn btn-primary btn-sm">Open Thread</a>
                                <form method="post" action="mentorship.php" class="inline-form"
                                      data-confirm="Mark this mentorship as completed? This frees up one mentee slot.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="complete_request">
                                    <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm">Mark Completed</button>
                                </form>
                            </div>
                        <?php elseif ($req['status'] === 'completed'): ?>
                            <a href="mentorship_chat.php?id=<?= (int) $req['id'] ?>" class="btn btn-outline btn-sm">View Thread Archive</a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if (!empty($outgoing_requests)): ?>
    <section class="card stage-in" style="margin-bottom: 1.5rem; --stage-i: 2;">
        <div class="card-header">
            <h2 class="card-title">My Sent Mentorship Requests</h2>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mentor</th>
                        <th>Topic</th>
                        <th>Preferred Slot</th>
                        <th>Status</th>
                        <th>Mentor Reply</th>
                        <th>Thread / Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($outgoing_requests as $out): ?>
                        <tr>
                            <td>
                                <strong><?= e($out['mentor_name']) ?></strong><br>
                                <span class="badge badge-role-<?= e($out['mentor_role']) ?>"><?= e(role_label($out['mentor_role'])) ?></span>
                            </td>
                            <td><?= e($out['topic']) ?></td>
                            <td class="small"><?= e($out['preferred_slot']) ?></td>
                            <td><span class="badge badge-<?= e($out['status']) ?>"><?= e(ucfirst($out['status'])) ?></span></td>
                            <td class="small text-muted"><?= e($out['mentor_reply'] ?? '—') ?></td>
                            <td>
                                <?php if (in_array($out['status'], ['accepted', 'completed'], true)): ?>
                                    <a href="mentorship_chat.php?id=<?= (int) $out['id'] ?>" class="btn btn-primary btn-sm">
                                        <?= $out['status'] === 'accepted' ? 'Open Chat' : 'View Archive' ?>
                                    </a>
                                <?php elseif ($out['status'] === 'pending'): ?>
                                    <form method="post" action="mentorship.php" class="inline-form"
                                          data-confirm="Withdraw this pending mentorship request?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="cancel_request">
                                        <input type="hidden" name="request_id" value="<?= (int) $out['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                    </form>
                                <?php else: ?>
                                    <span class="small text-light">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<section>
    <div class="page-header" style="margin-bottom: 0.9rem;">
        <h2 class="section-title" style="margin: 0;">Mentor Directory</h2>
        <div class="row-actions">
            <a href="mentorship.php" class="btn btn-sm <?= $role_filter === '' ? 'btn-primary' : 'btn-outline' ?>">All</a>
            <a href="mentorship.php?role=teacher" class="btn btn-sm <?= $role_filter === 'teacher' ? 'btn-primary' : 'btn-outline' ?>">Teachers</a>
            <a href="mentorship.php?role=senior_mentor" class="btn btn-sm <?= $role_filter === 'senior_mentor' ? 'btn-primary' : 'btn-outline' ?>">Senior Mentors</a>
        </div>
    </div>

    <div class="filter-bar">
        <label for="mentor-live-search">Quick Filter Mentors</label>
        <input type="text" id="mentor-live-search" class="form-control"
               placeholder="Search by mentor name, specialty track, or skill..."
               data-live-filter="#mentor-directory-grid" data-empty-notice="#mentor-filter-empty">
    </div>

    <?php if (empty($mentors)): ?>
        <div class="empty-state">
            <strong>No mentors found for this filter.</strong>
        </div>
    <?php else: ?>
        <div id="mentor-directory-grid" class="grid-2">
            <?php $m_idx = 0; foreach ($mentors as $m):
                $accepted = (int) $m['accepted_count'];
                $max      = (int) $m['max_mentees'];
                $has_slot = ((int) $m['is_accepting'] === 1) && ($accepted < $max);
                $is_self  = ((int) $m['id'] === (int) $user['id']);
                $filter_blob = $m['full_name'] . ' ' . $m['specialty_tracks'] . ' ' . ($m['skills'] ?? '') . ' ' . role_label($m['role']);
            ?>
                <article class="card card-interactive scroll-stage" style="--stage-i: <?= min($m_idx++, 5) ?>;" data-filter-item data-filter-text="<?= e($filter_blob) ?>">
                    <div class="card-header">
                        <div class="row-actions" style="gap: 0.75rem;">
                            <span class="avatar-circle"><?= e(user_initials($m['full_name'])) ?></span>
                            <div>
                                <h3 class="card-title"><?= e($m['full_name']) ?></h3>
                                <div class="card-meta">
                                    <span class="badge badge-role-<?= e($m['role']) ?>"><?= e(role_label($m['role'])) ?></span>
                                    <?php if ($m['year_level'] !== null): ?>
                                        <span>Year <?= (int) $m['year_level'] ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <span class="badge <?= $has_slot ? 'badge-approved' : 'badge-neutral' ?>">
                                <?= $has_slot ? 'Accepting' : ((int) $m['is_accepting'] === 0 ? 'Paused' : 'Full') ?>
                            </span>
                            <div class="small text-muted" style="margin-top: 0.25rem;">
                                Capacity: <strong><?= $accepted ?> / <?= $max ?></strong>
                            </div>
                        </div>
                    </div>

                    <p class="small" style="margin: 0.35rem 0;">
                        <strong>Tracks:</strong> <?= e($m['specialty_tracks'] !== '' ? $m['specialty_tracks'] : 'General SE') ?><br>
                        <strong>Office Hours:</strong> <?= e($m['office_hours'] !== '' ? $m['office_hours'] : 'By appointment') ?>
                    </p>

                    <?php if (!empty($m['bio'])): ?>
                        <p class="small text-muted"><?= e($m['bio']) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($m['skills'])): ?>
                        <div class="tag-list">
                            <?php foreach (array_filter(array_map('trim', explode(',', $m['skills']))) as $skill): ?>
                                <span class="tag"><?= e($skill) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="card-footer">
                        <?php if ($is_self): ?>
                            <span class="small text-light">This is your mentor profile.</span>
                        <?php elseif (!$has_slot): ?>
                            <span class="small text-muted">Currently unavailable for new requests.</span>
                        <?php else: ?>
                            <details style="width: 100%;">
                                <summary class="btn btn-primary btn-sm">Request Mentorship</summary>
                                <form method="post" action="mentorship.php" style="margin-top: 0.85rem;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="request_mentorship">
                                    <input type="hidden" name="mentor_id" value="<?= (int) $m['id'] ?>">

                                    <div class="form-group">
                                        <label for="topic-<?= (int) $m['id'] ?>">Topic</label>
                                        <input type="text" id="topic-<?= (int) $m['id'] ?>" name="topic" class="form-control"
                                               required maxlength="200" placeholder="e.g., SE301 Normalization Help">
                                    </div>
                                    <div class="form-group">
                                        <label for="slot-<?= (int) $m['id'] ?>">Preferred Time Slot</label>
                                        <input type="text" id="slot-<?= (int) $m['id'] ?>" name="preferred_slot" class="form-control"
                                               required maxlength="120" placeholder="e.g., Wednesday 2:30 PM">
                                    </div>
                                    <div class="form-group">
                                        <label for="msg-<?= (int) $m['id'] ?>">Message</label>
                                        <textarea id="msg-<?= (int) $m['id'] ?>" name="message" class="form-control"
                                                  required placeholder="Briefly describe what you want to work on..."></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-accent btn-sm">Send Request</button>
                                </form>
                            </details>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <div id="mentor-filter-empty" class="empty-state is-hidden" style="margin-top: 1rem;">
            <strong>No mentors match your search text.</strong>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
