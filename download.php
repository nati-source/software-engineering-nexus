<?php
/**
 * Safe Course Material Download Endpoint (download.php)
 *
 * Flow:
 * 1. Require authenticated approved user.
 * 2. Validate requested material id and verify authorization (approved, uploader, teacher, or admin).
 * 3. Resolve file safely inside uploads/materials/, increment download_count, and stream bytes.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = require_login();
$id   = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id <= 0) {
    set_flash('error', 'Invalid material download link.');
    redirect('materials.php');
}

$pdo  = get_pdo();
$stmt = $pdo->prepare('SELECT * FROM materials WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$material = $stmt->fetch();

if (!$material) {
    set_flash('error', 'Requested material was not found.');
    redirect('materials.php');
}

$is_reviewer = in_array($user['role'], ['admin', 'teacher'], true);
$is_uploader = ((int) $material['uploaded_by'] === (int) $user['id']);

if ($material['status'] !== 'approved' && !$is_reviewer && !$is_uploader) {
    set_flash('error', 'This material is pending approval and cannot be downloaded yet.');
    redirect('materials.php');
}

$safe_stored_name = basename((string) $material['file_path']);
$full_path        = UPLOAD_MATERIALS_DIR . DIRECTORY_SEPARATOR . $safe_stored_name;

$real_upload_dir = realpath(UPLOAD_MATERIALS_DIR);
$real_file_path  = realpath($full_path);

if ($real_upload_dir === false || $real_file_path === false || !str_starts_with($real_file_path, $real_upload_dir) || !is_file($real_file_path)) {
    set_flash('error', 'The file for this material could not be found on the server.');
    redirect('materials.php');
}

if ($material['status'] === 'approved') {
    $inc = $pdo->prepare('UPDATE materials SET download_count = download_count + 1 WHERE id = ?');
    $inc->execute([$id]);
}

$download_name = str_replace(["\r", "\n", '"'], '', basename((string) $material['original_filename']));
if ($download_name === '') {
    $download_name = $safe_stored_name;
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $download_name . '"');
header('Content-Length: ' . (string) filesize($real_file_path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, must-revalidate');

readfile($real_file_path);
exit;
