<?php
/**
 * Landing Page (index.php)
 *
 * Flow:
 * 1. Initialize session and redirect already-authenticated users to dashboard.php.
 * 2. Render department welcome overview with links to login and register.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$page_title = 'Welcome';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <h1>Software Engineering Department Hub</h1>
    <p>
        An exclusive academic workspace for SE students, senior mentors, teachers, and department admins.
        Access verified lecture materials, connect with mentors, ask course questions, and build capstone teams.
    </p>
    <div class="row-actions">
        <a href="login.php" class="btn btn-accent">Sign In to Department Portal</a>
        <a href="register.php" class="btn btn-outline">Request Department Account</a>
    </div>
</section>

<div class="grid-2">
    <article class="card">
        <div class="card-header">
            <h2 class="card-title">Course Material Hub</h2>
            <span class="badge badge-official">Verified Resources</span>
        </div>
        <p class="text-muted">
            Browse lecture slides, lab manuals, past exams, and study notes organized by Year Level and Course.
            Faculty uploads are automatically marked <strong>Official</strong>; student notes go through teacher review.
        </p>
    </article>

    <article class="card">
        <div class="card-header">
            <h2 class="card-title">Faculty &amp; Senior Mentorship</h2>
            <span class="badge badge-role-senior_mentor">1-on-1 Guidance</span>
        </div>
        <p class="text-muted">
            Explore mentor directories for Software Engineering teachers and senior students, check real-time
            capacity and office hours, request sessions, and continue discussions in private mentorship threads.
        </p>
    </article>

    <article class="card">
        <div class="card-header">
            <h2 class="card-title">Course Q&amp;A Forum</h2>
            <span class="badge badge-verified">Verified Answers</span>
        </div>
        <p class="text-muted">
            Ask course-specific questions, help classmates by sharing explanations, and look for answers marked
            <strong>Verified / Accepted</strong> by teachers, senior mentors, or question authors.
        </p>
    </article>

    <article class="card">
        <div class="card-header">
            <h2 class="card-title">Project &amp; Teammate Board</h2>
            <span class="badge badge-role-student">Team Finder &amp; Showcase</span>
        </div>
        <p class="text-muted">
            Recruit backend, frontend, mobile, or QA teammates for semester projects, and inspect completed
            capstone showcases shared by senior cohorts and instructors.
        </p>
    </article>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
