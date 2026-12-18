<?php
/**
 * Shared HTML Document Header & Flash Message Container
 *
 * Pages should set $page_title before including this file.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';

$page_title = $page_title ?? APP_NAME;
$is_landing = $is_landing ?? false;
$flash      = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> · Se Nexus — <?= e(APP_SHORT_NAME) ?></title>
    <script>try{if(localStorage.getItem('senexus_theme')==='dark')document.documentElement.classList.add('dark');}catch(e){}</script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>
<main class="main-content<?= $is_landing ? ' main-content-landing' : '' ?>">
<?php if ($is_landing): ?>
    <?php if ($flash !== null): ?>
        <div class="container" style="padding-top: 1rem;">
            <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="alert-close" data-dismiss-alert aria-label="Dismiss message">&times;</button>
            </div>
        </div>
    <?php endif; ?>
<?php else: ?>
    <div class="container">
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="alert-close" data-dismiss-alert aria-label="Dismiss message">&times;</button>
            </div>
        <?php endif; ?>
<?php endif; ?>
