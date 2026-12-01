<?php
/**
 * Application Constants & Domain Options
 *
 * All filesystem paths are derived from __DIR__ (inside htdocs/)
 * so the app works identically on local XAMPP and InfinityFree.
 */

declare(strict_types=1);

define('APP_NAME', 'Software Engineering Department Hub');
define('APP_SHORT_NAME', 'SE Dept Hub');

// Base filesystem root (htdocs/)
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_MATERIALS_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'materials');

// Upload constraints (5 MB cap stays well below InfinityFree's 10 MB limit)
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024);

define('ALLOWED_UPLOAD_EXTENSIONS', [
    'pdf',
    'doc',
    'docx',
    'ppt',
    'pptx',
    'txt',
    'zip',
    'png',
    'jpg',
]);

define('ROLE_LABELS', [
    'student'       => 'Student',
    'senior_mentor' => 'Senior Mentor',
    'teacher'       => 'Teacher',
    'admin'         => 'Department Admin',
]);

define('MATERIAL_TYPE_LABELS', [
    'slides'     => 'Lecture Slides',
    'lab_manual' => 'Lab Manual',
    'past_exam'  => 'Past Exam',
    'notes'      => 'Study Notes',
    'reference'  => 'Reference',
]);

define('YEAR_LEVEL_LABELS', [
    1 => 'Year 1',
    2 => 'Year 2',
    3 => 'Year 3',
    4 => 'Year 4',
    5 => 'Year 5',
]);
