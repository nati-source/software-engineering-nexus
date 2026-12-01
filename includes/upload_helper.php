<?php
/**
 * Secure Course Material Upload Helper
 *
 * Validates file upload errors, max size (5 MB), allowed extensions,
 * MIME type via finfo_file(), and generates safe randomized filenames.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/constants.php';

/**
 * Validates and moves an uploaded file from $_FILES into uploads/materials/.
 *
 * @return array{ok:bool, error?:string, file_path?:string, original_filename?:string, file_size_bytes?:int}
 */
function handle_material_upload(array $file): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Invalid file upload payload.'];
    }

    switch ((int) $file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['ok' => false, 'error' => 'File exceeds the maximum allowed size of 5 MB.'];
        case UPLOAD_ERR_NO_FILE:
            return ['ok' => false, 'error' => 'Please choose a file to upload.'];
        default:
            return ['ok' => false, 'error' => 'Upload failed due to a server transfer error. Please try again.'];
    }

    $tmp_path = (string) ($file['tmp_name'] ?? '');
    if ($tmp_path === '' || !is_uploaded_file($tmp_path)) {
        return ['ok' => false, 'error' => 'Uploaded file could not be verified.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0) {
        return ['ok' => false, 'error' => 'Uploaded file appears to be empty.'];
    }
    if ($size > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'File size must not exceed 5 MB.'];
    }

    $raw_name = basename((string) ($file['name'] ?? ''));
    $raw_name = str_replace("\0", '', $raw_name);
    if ($raw_name === '') {
        return ['ok' => false, 'error' => 'Invalid filename.'];
    }

    $ext = strtolower((string) pathinfo($raw_name, PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_UPLOAD_EXTENSIONS, true)) {
        return [
            'ok'    => false,
            'error' => 'Unsupported file type. Allowed extensions: ' . implode(', ', ALLOWED_UPLOAD_EXTENSIONS) . '.',
        ];
    }

    // Detect real MIME type using finfo_file
    $detected_mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = finfo_file($finfo, $tmp_path);
            finfo_close($finfo);
            if (is_string($mime)) {
                $detected_mime = strtolower($mime);
            }
        }
    } elseif (function_exists('mime_content_type')) {
        $mime = mime_content_type($tmp_path);
        if (is_string($mime)) {
            $detected_mime = strtolower($mime);
        }
    }

    if ($detected_mime !== '' && !is_allowed_mime_for_extension($ext, $detected_mime)) {
        return [
            'ok'    => false,
            'error' => 'File contents do not match the .' . $ext . ' file extension.',
        ];
    }

    if (!is_dir(UPLOAD_MATERIALS_DIR) && !mkdir(UPLOAD_MATERIALS_DIR, 0755, true)) {
        return ['ok' => false, 'error' => 'Server upload folder is not writable.'];
    }

    // Build safe stored filename: uniqid() + sanitized base + validated extension
    $base_name = (string) pathinfo($raw_name, PATHINFO_FILENAME);
    $safe_base = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $base_name);
    $safe_base = trim((string) $safe_base, '_-');
    if ($safe_base === '') {
        $safe_base = 'material';
    }
    $safe_base = substr($safe_base, 0, 80);

    $stored_name = uniqid('mat_') . '_' . $safe_base . '.' . $ext;
    $destination = UPLOAD_MATERIALS_DIR . DIRECTORY_SEPARATOR . $stored_name;

    if (!move_uploaded_file($tmp_path, $destination)) {
        return ['ok' => false, 'error' => 'Could not save uploaded file on server.'];
    }

    // Preserve a clean display copy of the original filename
    $safe_orig = preg_replace('/[^\w.\- ()]/u', '_', $raw_name);
    $safe_orig = substr((string) $safe_orig, 0, 200);

    return [
        'ok'                => true,
        'file_path'         => $stored_name,
        'original_filename' => $safe_orig !== '' ? $safe_orig : ($safe_base . '.' . $ext),
        'file_size_bytes'   => $size,
    ];
}

/**
 * Checks whether the detected MIME type is acceptable for a given extension.
 */
function is_allowed_mime_for_extension(string $ext, string $mime): bool
{
    $blocked_fragments = ['php', 'html', 'javascript', 'x-executable', 'x-dosexec', 'x-sh', 'x-csh'];
    foreach ($blocked_fragments as $bad) {
        if (str_contains($mime, $bad)) {
            return false;
        }
    }

    $allowed_map = [
        'pdf'  => ['application/pdf', 'application/x-pdf'],
        'doc'  => ['application/msword', 'application/cdfv2', 'application/vnd.ms-office', 'application/octet-stream'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/x-zip-compressed',
            'application/octet-stream',
        ],
        'ppt'  => ['application/vnd.ms-powerpoint', 'application/cdfv2', 'application/vnd.ms-office', 'application/octet-stream'],
        'pptx' => [
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/zip',
            'application/x-zip-compressed',
            'application/octet-stream',
        ],
        'zip'  => ['application/zip', 'application/x-zip-compressed', 'multipart/x-zip', 'application/octet-stream'],
        'png'  => ['image/png'],
        'jpg'  => ['image/jpeg', 'image/pjpeg'],
    ];

    if ($ext === 'txt') {
        return str_starts_with($mime, 'text/') || $mime === 'inode/x-empty' || $mime === 'application/octet-stream';
    }

    if (!isset($allowed_map[$ext])) {
        return false;
    }

    return in_array($mime, $allowed_map[$ext], true);
}
