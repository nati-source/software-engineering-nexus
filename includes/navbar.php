<?php
/**
 * Shared Top Navigation Bar (Se Nexus Institutional Shell)
 */

declare(strict_types=1);

$nav_user     = current_user();
$current_page = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'));
?>
<?php if ($nav_user === null): ?>
<div class="top-utility-bar">
    <div class="container top-utility-inner">
        <span class="top-utility-meta">
            <?= ui_icon('map_pin', 13) ?>
            <span>Wachemo University &middot; Software Engineering Department</span>
        </span>
        <div class="top-utility-links">
            <a href="index.php#modules">Modules</a>
            <a href="index.php#experience">Mentorship</a>
            <a href="index.php#how-it-works">Onboarding</a>
            <span class="top-utility-sep" aria-hidden="true">|</span>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        </div>
    </div>
</div>
<?php endif; ?>
<header class="site-header">
    <div class="container nav-container">
        <a href="<?= $nav_user ? 'dashboard.php' : 'index.php' ?>" class="brand">
            <img src="assets/img/wcu-crest.png" alt="Wachemo University Crest" class="brand-crest">
            <span class="brand-text">
                <strong>Se Nexus</strong>
                <small>WCU &middot; Software Engineering</small>
            </span>
        </a>

        <?php if ($nav_user !== null): ?>
            <form method="get" action="materials.php" class="nav-search" role="search">
                <input type="search" name="q" aria-label="Search course materials"
                       placeholder="Search courses, slides, notes...">
                <button type="submit" aria-label="Search"><?= ui_icon('search', 17) ?></button>
            </form>
        <?php endif; ?>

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
                    <li><a href="qa.php" class="<?= $current_page === 'qa.php' ? 'active' : '' ?>">Q&amp;A</a></li>
                    <li><a href="projects.php" class="<?= $current_page === 'projects.php' ? 'active' : '' ?>">Projects</a></li>
                    <?php if ($nav_user['role'] === 'admin'): ?>
                        <li><a href="admin.php" class="<?= $current_page === 'admin.php' ? 'active' : '' ?>">Admin</a></li>
                    <?php endif; ?>
                </ul>

                <div class="nav-user">
                    <button type="button" class="theme-toggle" data-theme-toggle aria-label="Toggle light or dark theme" aria-pressed="false">
                        <span data-icon-moon><?= ui_icon('moon', 16) ?></span>
                        <span data-icon-sun class="is-hidden"><?= ui_icon('sun', 16) ?></span>
                    </button>

                    <a href="profile.php" class="user-chip <?= $current_page === 'profile.php' ? 'active' : '' ?>">
                        <span class="avatar-circle"><?= e(user_initials($nav_user['full_name'])) ?></span>
                        <span class="user-name"><?= e($nav_user['full_name']) ?></span>
                    </a>

                    <form method="post" action="logout.php" class="inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline btn-sm">Logout</button>
                    </form>
                </div>
            <?php else: ?>
                <ul class="nav-links">
                    <li><a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">Home</a></li>
                    <li><a href="index.php#modules">Modules</a></li>
                    <li><a href="index.php#experience">Experience</a></li>
                    <li><a href="index.php#how-it-works">Get Started</a></li>
                    <li><a href="login.php" class="<?= $current_page === 'login.php' ? 'active' : '' ?>">Login</a></li>
                    <li><a href="register.php" class="btn btn-gold btn-sm">Request Account</a></li>
                </ul>
                <button type="button" class="theme-toggle" data-theme-toggle aria-label="Toggle light or dark theme" aria-pressed="false">
                    <span data-icon-moon><?= ui_icon('moon', 16) ?></span>
                    <span data-icon-sun class="is-hidden"><?= ui_icon('sun', 16) ?></span>
                </button>
            <?php endif; ?>
        </nav>
    </div>
</header>
