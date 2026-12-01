<?php
/**
 * Shared Top Navigation Bar
 */

declare(strict_types=1);

$nav_user     = current_user();
$current_page = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'));
?>
<header class="site-header">
    <div class="container nav-container">
        <a href="<?= $nav_user ? 'dashboard.php' : 'index.php' ?>" class="brand">
            <span class="brand-mark">&lt;SE/&gt;</span>
            <span class="brand-text">
                <strong>SE Dept Hub</strong>
                <small>Software Engineering</small>
            </span>
        </a>

        <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="primary-nav" aria-label="Toggle navigation menu">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <nav id="primary-nav" class="primary-nav">
            <?php if ($nav_user !== null): ?>
                <ul class="nav-links">
                    <li><a href="dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a></li>
                    <li><a href="materials.php" class="<?= $current_page === 'materials.php' ? 'active' : '' ?>">Materials</a></li>
                    <li><a href="mentorship.php" class="<?= in_array($current_page, ['mentorship.php', 'mentorship_chat.php'], true) ? 'active' : '' ?>">Mentorship</a></li>
                    <li><a href="qa.php" class="<?= $current_page === 'qa.php' ? 'active' : '' ?>">Course Q&amp;A</a></li>
                    <li><a href="projects.php" class="<?= $current_page === 'projects.php' ? 'active' : '' ?>">Projects</a></li>
                    <?php if ($nav_user['role'] === 'admin'): ?>
                        <li><a href="admin.php" class="<?= $current_page === 'admin.php' ? 'active' : '' ?>">Admin</a></li>
                    <?php endif; ?>
                </ul>

                <div class="nav-user">
                    <a href="profile.php" class="user-chip <?= $current_page === 'profile.php' ? 'active' : '' ?>">
                        <span class="user-name"><?= e($nav_user['full_name']) ?></span>
                        <span class="badge badge-role-<?= e($nav_user['role']) ?>"><?= e(role_label($nav_user['role'])) ?></span>
                    </a>
                    <form method="post" action="logout.php" class="inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline btn-sm">Logout</button>
                    </form>
                </div>
            <?php else: ?>
                <ul class="nav-links">
                    <li><a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">Home</a></li>
                    <li><a href="login.php" class="<?= $current_page === 'login.php' ? 'active' : '' ?>">Login</a></li>
                    <li><a href="register.php" class="btn btn-primary btn-sm">Register</a></li>
                </ul>
            <?php endif; ?>
        </nav>
    </div>
</header>
