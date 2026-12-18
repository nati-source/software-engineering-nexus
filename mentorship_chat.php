<?php
/**
 * Mentorship Thread Conversation Page (mentorship_chat.php)
 *
 * Flow:
 * 1. Require authenticated approved user.
 * 2. Validate request id and confirm user is either mentor or mentee on an accepted/completed request.
 * 3. Handle POST message submission (only when status === 'accepted').
 * 4. Fetch messages chronologically and render thread UI.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$user       = require_login();
$request_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($request_id === false || $request_id === null || $request_id <= 0) {
    set_flash('error', 'Invalid mentorship thread.');
    redirect('mentorship.php');
}

$pdo  = get_pdo();
$stmt = $pdo->prepare(
    'SELECT mr.*,
            mentee.full_name AS mentee_name, mentee.role AS mentee_role, mentee.year_level AS mentee_year,
            mentor.full_name AS mentor_name, mentor.role AS mentor_role
     FROM mentorship_requests mr
     JOIN users mentee ON mentee.id = mr.mentee_id
     JOIN users mentor ON mentor.id = mr.mentor_id
     WHERE mr.id = ?
     LIMIT 1'
);
$stmt->execute([$request_id]);
$req = $stmt->fetch();

if (!$req) {
    set_flash('error', 'Mentorship request not found.');
    redirect('mentorship.php');
}

$is_participant = ((int) $req['mentee_id'] === (int) $user['id']) || ((int) $req['mentor_id'] === (int) $user['id']);
if (!$is_participant) {
    set_flash('error', 'You do not have permission to view this mentorship thread.');
    redirect('mentorship.php');
}

if (!in_array($req['status'], ['accepted', 'completed'], true)) {
    set_flash('warning', 'Mentorship messaging becomes available once the request is accepted.');
    redirect('mentorship.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('mentorship_chat.php?id=' . $request_id);

    if ($req['status'] !== 'accepted') {
        set_flash('warning', 'This mentorship is already completed; messaging is closed.');
        redirect('mentorship_chat.php?id=' . $request_id);
    }

    $message_text = trim((string) ($_POST['message_text'] ?? ''));
    if ($message_text === '' || mb_strlen($message_text) > 2000) {
        set_flash('error', 'Please enter a message (1 to 2000 characters).');
        redirect('mentorship_chat.php?id=' . $request_id);
    }

    $ins = $pdo->prepare(
        'INSERT INTO mentorship_messages (request_id, sender_id, message_text) VALUES (?, ?, ?)'
    );
    $ins->execute([$request_id, (int) $user['id'], $message_text]);

    redirect('mentorship_chat.php?id=' . $request_id);
}

$msg_stmt = $pdo->prepare(
    'SELECT mm.*, u.full_name AS sender_name, u.role AS sender_role
     FROM mentorship_messages mm
     JOIN users u ON u.id = mm.sender_id
     WHERE mm.request_id = ?
     ORDER BY mm.created_at ASC, mm.id ASC'
);
$msg_stmt->execute([$request_id]);
$messages = $msg_stmt->fetchAll();

$page_title = 'Mentorship Thread';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header stage-in" style="--stage-i: 0;">
    <div>
        <h1><?= e($req['topic']) ?></h1>
        <p>
            Mentor: <strong><?= e($req['mentor_name']) ?></strong>
            &middot; Mentee: <strong><?= e($req['mentee_name']) ?></strong>
            &middot; Preferred Slot: <?= e($req['preferred_slot']) ?>
        </p>
    </div>
    <div class="row-actions">
        <span class="badge badge-<?= e($req['status']) ?>"><?= e(ucfirst($req['status'])) ?></span>
        <a href="mentorship.php" class="btn btn-outline btn-sm">&larr; Back to Mentorship</a>
    </div>
</div>

<div class="card stage-in" style="--stage-i: 1;">
    <div style="margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border);">
        <div class="small text-muted"><strong>Initial Request:</strong></div>
        <p style="margin: 0.25rem 0 0;"><?= nl2br(e($req['message'])) ?></p>
        <?php if (!empty($req['mentor_reply'])): ?>
            <div class="small text-muted" style="margin-top: 0.5rem;">
                <strong>Mentor Reply:</strong> <?= e($req['mentor_reply']) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="chat-thread">
        <?php if (empty($messages)): ?>
            <div class="empty-state">
                <strong>No messages yet.</strong>
                <p>Send the first follow-up message below to coordinate your session.</p>
            </div>
        <?php else: ?>
            <?php foreach ($messages as $msg_idx => $msg):
                $is_self = ((int) $msg['sender_id'] === (int) $user['id']);
            ?>
                <div class="chat-bubble stage-slide <?= $is_self ? 'chat-bubble-self' : 'chat-bubble-other' ?>"
                     style="--stage-i: <?= min($msg_idx, 8) ?>;">
                    <div class="chat-meta">
                        <strong><?= e($is_self ? 'You' : $msg['sender_name']) ?></strong>
                        <span class="badge badge-role-<?= e($msg['sender_role']) ?>"><?= e(role_label($msg['sender_role'])) ?></span>
                        <span><?= e(format_date($msg['created_at'], true)) ?></span>
                    </div>
                    <div><?= nl2br(e($msg['message_text'])) ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($req['status'] === 'accepted'): ?>
        <form method="post" action="mentorship_chat.php?id=<?= (int) $request_id ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="chat-message">Write a Message</label>
                <textarea id="chat-message" name="message_text" class="form-control" required maxlength="2000"
                          placeholder="Share questions, meeting links, or lab progress..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Send Message</button>
        </form>
    <?php else: ?>
        <div class="alert alert-info" style="margin-bottom: 0;">
            <span>This mentorship session has been marked completed. The conversation archive remains read-only.</span>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
