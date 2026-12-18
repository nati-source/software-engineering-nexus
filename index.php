<?php
/**
 * Landing Page (index.php) — Wachemo University Software Department Nexus
 *
 * Flow:
 * 1. Initialize session and redirect already-authenticated users to dashboard.php.
 * 2. Render institutional landing showcase with left-fade WCU hero and portal modules.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$page_title = 'Wachemo University Software Department Nexus';
$is_landing = true;
require __DIR__ . '/includes/header.php';
?>

<section class="landing-hero">
    <div class="landing-hero-media" aria-hidden="true">
        <img src="assets/img/wcu-hero-banner.jpg"
             alt="Wachemo University campus and student community"
             class="landing-hero-img">
    </div>

    <div class="container landing-hero-container">
        <div class="landing-hero-content stage-in" style="--stage-i: 0;">
            <p class="landing-hero-slogan">Let your light shine in the society</p>

            <h1 class="landing-hero-title">
                Wachemo University
                <span class="landing-hero-title-accent">Software Department Nexus</span>
            </h1>

            <p class="landing-hero-desc">
                Empowering Software Engineering students, senior mentors, and faculty with verified
                course materials, 1-on-1 mentorship, technical Q&amp;A, and capstone team collaboration.
            </p>

            <div class="landing-hero-actions">
                <a href="login.php" class="btn btn-primary landing-hero-btn">
                    <span>Sign In to Portal</span>
                    <?= ui_icon('arrow_right', 16) ?>
                </a>
                <a href="register.php" class="btn btn-outline landing-hero-btn">
                    <span>Request Account</span>
                    <?= ui_icon('arrow_right', 16) ?>
                </a>
            </div>

            <div class="landing-hero-community">
                <div class="landing-avatar-stack" aria-hidden="true">
                    <span class="landing-avatar-pill landing-avatar-burgundy">Y1</span>
                    <span class="landing-avatar-pill landing-avatar-gold">SE</span>
                    <span class="landing-avatar-pill landing-avatar-forest">SM</span>
                    <span class="landing-avatar-pill landing-avatar-burgundy">FA</span>
                </div>
                <div class="landing-community-copy">
                    <strong>Years 1&ndash;5 SE Community</strong>
                    <span>Admin-verified students, senior mentors &amp; faculty</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="landing-pillars-wrap" aria-label="Core Portal Pillars">
    <div class="container">
        <div class="landing-pillars-card stage-in" style="--stage-i: 1;">
            <div class="landing-pillar-item">
                <span class="landing-pillar-icon landing-icon-burgundy">
                    <?= ui_icon('shield', 20) ?>
                </span>
                <div>
                    <strong>Verified Access</strong>
                    <span>Department Admin approval before login protects academic resources.</span>
                </div>
            </div>

            <div class="landing-pillar-item">
                <span class="landing-pillar-icon landing-icon-gold">
                    <?= ui_icon('book', 20) ?>
                </span>
                <div>
                    <strong>Official Curriculum</strong>
                    <span>Lecture slides, lab manuals &amp; past exams structured by Year 1&ndash;5.</span>
                </div>
            </div>

            <div class="landing-pillar-item">
                <span class="landing-pillar-icon landing-icon-burgundy">
                    <?= ui_icon('users', 20) ?>
                </span>
                <div>
                    <strong>Guided Mentorship</strong>
                    <span>Faculty &amp; senior mentors with live capacity and private threads.</span>
                </div>
            </div>

            <div class="landing-pillar-item">
                <span class="landing-pillar-icon landing-icon-gold">
                    <?= ui_icon('verified', 20) ?>
                </span>
                <div>
                    <strong>Verified Q&amp;A</strong>
                    <span>Course answers reviewed and accepted by teachers &amp; mentors.</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="modules" class="landing-section landing-modules-section">
    <div class="container">
        <div class="landing-modules-layout">
            <div class="landing-modules-intro scroll-stage" style="--stage-i: 0;">
                <span class="landing-eyebrow">OUR PORTAL MODULES</span>
                <h2>Find Your Path to Academic Growth</h2>
                <p>
                    Built around the real workflow of the Software Engineering Department—from first-year
                    foundations through fifth-year capstone delivery.
                </p>
                <a href="login.php" class="btn btn-primary">
                    <span>Open Portal</span>
                    <?= ui_icon('arrow_right', 16) ?>
                </a>
            </div>

            <div class="landing-modules-grid">
                <article class="landing-module-card scroll-stage" style="--stage-i: 1;">
                    <div class="landing-module-visual landing-visual-burgundy">
                        <span class="landing-visual-tag">Years 1&ndash;5</span>
                    </div>
                    <div class="landing-module-badge landing-icon-burgundy">
                        <?= ui_icon('book', 20) ?>
                    </div>
                    <div class="landing-module-body">
                        <h3>Course Material Hub</h3>
                        <p>Browse verified slides, lab manuals, past exams, and peer study notes by course.</p>
                        <a href="login.php" class="landing-card-link">
                            <span>Explore</span>
                            <?= ui_icon('arrow_right', 14) ?>
                        </a>
                    </div>
                </article>

                <article class="landing-module-card scroll-stage" style="--stage-i: 2;">
                    <div class="landing-module-visual landing-visual-gold">
                        <span class="landing-visual-tag">1-on-1</span>
                    </div>
                    <div class="landing-module-badge landing-icon-gold">
                        <?= ui_icon('users', 20) ?>
                    </div>
                    <div class="landing-module-body">
                        <h3>Faculty &amp; Senior Mentorship</h3>
                        <p>Explore mentor directories, check live mentee capacity, and message in private threads.</p>
                        <a href="login.php" class="landing-card-link">
                            <span>Explore</span>
                            <?= ui_icon('arrow_right', 14) ?>
                        </a>
                    </div>
                </article>

                <article class="landing-module-card scroll-stage" style="--stage-i: 3;">
                    <div class="landing-module-visual landing-visual-forest">
                        <span class="landing-visual-tag">Verified</span>
                    </div>
                    <div class="landing-module-badge landing-icon-forest">
                        <?= ui_icon('forum', 20) ?>
                    </div>
                    <div class="landing-module-body">
                        <h3>Course Q&amp;A Forum</h3>
                        <p>Ask technical questions per course and spot solutions accepted by faculty and seniors.</p>
                        <a href="login.php" class="landing-card-link">
                            <span>Explore</span>
                            <?= ui_icon('arrow_right', 14) ?>
                        </a>
                    </div>
                </article>

                <article class="landing-module-card scroll-stage" style="--stage-i: 4;">
                    <div class="landing-module-visual landing-visual-slate">
                        <span class="landing-visual-tag">Teams</span>
                    </div>
                    <div class="landing-module-badge landing-icon-burgundy">
                        <?= ui_icon('code', 20) ?>
                    </div>
                    <div class="landing-module-body">
                        <h3>Project &amp; Teammate Board</h3>
                        <p>Recruit backend, frontend, UI, or QA teammates and explore senior capstone showcases.</p>
                        <a href="register.php" class="landing-card-link">
                            <span>Explore</span>
                            <?= ui_icon('arrow_right', 14) ?>
                        </a>
                    </div>
                </article>
            </div>
        </div>
    </div>
</section>

<section class="landing-stats-band" aria-label="Portal Highlights">
    <div class="container">
        <div class="landing-stats-row">
            <div class="landing-stat-item scroll-stage" style="--stage-i: 0;">
                <span class="landing-stat-icon"><?= ui_icon('school', 26) ?></span>
                <div>
                    <strong>Years 1&ndash;5</strong>
                    <span>SE Curriculum Coverage</span>
                </div>
            </div>

            <div class="landing-stat-item scroll-stage" style="--stage-i: 1;">
                <span class="landing-stat-icon"><?= ui_icon('code', 26) ?></span>
                <div>
                    <strong>4 Portals</strong>
                    <span>Unified Academic Tools</span>
                </div>
            </div>

            <div class="landing-stat-item scroll-stage" style="--stage-i: 2;">
                <span class="landing-stat-icon"><?= ui_icon('users', 26) ?></span>
                <div>
                    <strong>4 Roles</strong>
                    <span>Students, Mentors, Staff &amp; Admins</span>
                </div>
            </div>

            <div class="landing-stat-item scroll-stage" style="--stage-i: 3;">
                <span class="landing-stat-icon"><?= ui_icon('shield', 26) ?></span>
                <div>
                    <strong>100%</strong>
                    <span>Admin-Verified Accounts</span>
                </div>
            </div>

            <div class="landing-stat-item scroll-stage" style="--stage-i: 4;">
                <span class="landing-stat-icon"><?= ui_icon('upload', 26) ?></span>
                <div>
                    <strong>5 MB</strong>
                    <span>Validated Resource Uploads</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="experience" class="landing-section landing-experience-section">
    <div class="container">
        <div class="landing-experience-grid">
            <div class="landing-experience-intro scroll-stage" style="--stage-i: 0;">
                <span class="landing-eyebrow">LIFE AT WCU SE NEXUS</span>
                <h2>More Than Lecture Slides, It&rsquo;s a Department Community</h2>
                <p>
                    From targeted department notices on your dashboard to verified code troubleshooting and
                    structured mentorship tracks, every feature is crafted to help cohorts learn faster together.
                </p>
                <div class="row-actions" style="margin-top: 1.25rem;">
                    <a href="login.php" class="btn btn-outline">
                        <span>Explore Mentorship</span>
                        <?= ui_icon('arrow_right', 15) ?>
                    </a>
                </div>
            </div>

            <div class="landing-feature-boxes">
                <article class="landing-mini-box scroll-stage" style="--stage-i: 1;">
                    <span class="landing-mini-icon landing-icon-burgundy">
                        <?= ui_icon('badge', 20) ?>
                    </span>
                    <div>
                        <h3>Official Faculty Uploads</h3>
                        <p>Teacher uploads are automatically marked Official and approved immediately for your course.</p>
                    </div>
                </article>

                <article class="landing-mini-box scroll-stage" style="--stage-i: 2;">
                    <span class="landing-mini-icon landing-icon-gold">
                        <?= ui_icon('calendar', 20) ?>
                    </span>
                    <div>
                        <h3>Live Mentor Capacity</h3>
                        <p>See office hours, specialty tracks, and remaining mentee slots before sending a request.</p>
                    </div>
                </article>

                <article class="landing-mini-box scroll-stage" style="--stage-i: 3;">
                    <span class="landing-mini-icon landing-icon-forest">
                        <?= ui_icon('check', 20) ?>
                    </span>
                    <div>
                        <h3>Accepted Q&amp;A Answers</h3>
                        <p>Teachers, senior mentors, and question authors highlight verified answers for fast review.</p>
                    </div>
                </article>

                <article class="landing-mini-box scroll-stage" style="--stage-i: 4;">
                    <span class="landing-mini-icon landing-icon-burgundy">
                        <?= ui_icon('campaign', 20) ?>
                    </span>
                    <div>
                        <h3>Targeted Noticeboard</h3>
                        <p>Pinned announcements filtered cleanly by your department role and academic year level.</p>
                    </div>
                </article>
            </div>
        </div>
    </div>
</section>

<section id="how-it-works" class="landing-section landing-steps-section">
    <div class="container">
        <div class="landing-section-head scroll-stage" style="--stage-i: 0;">
            <div>
                <span class="landing-eyebrow">GETTING STARTED</span>
                <h2>How Wachemo SE Nexus Works</h2>
            </div>
            <a href="register.php" class="landing-card-link">
                <span>Request Account</span>
                <?= ui_icon('arrow_right', 15) ?>
            </a>
        </div>

        <div class="landing-steps-grid">
            <article class="landing-step-card scroll-stage" style="--stage-i: 1;">
                <div class="landing-step-top landing-visual-burgundy">
                    <span class="landing-step-badge">STEP<br><strong>01</strong></span>
                </div>
                <div class="landing-step-body">
                    <h3>Submit Registration</h3>
                    <p>Create an account with your official SE student or staff ID, department email, role, and year level.</p>
                    <a href="register.php" class="landing-card-link">
                        <span>Register</span>
                        <?= ui_icon('arrow_right', 14) ?>
                    </a>
                </div>
            </article>

            <article class="landing-step-card scroll-stage" style="--stage-i: 2;">
                <div class="landing-step-top landing-visual-gold">
                    <span class="landing-step-badge">STEP<br><strong>02</strong></span>
                </div>
                <div class="landing-step-body">
                    <h3>Admin Verification</h3>
                    <p>A Department Admin reviews your credentials so the hub stays exclusive to verified SE members.</p>
                    <a href="login.php" class="landing-card-link">
                        <span>Check Status</span>
                        <?= ui_icon('arrow_right', 14) ?>
                    </a>
                </div>
            </article>

            <article class="landing-step-card scroll-stage" style="--stage-i: 3;">
                <div class="landing-step-top landing-visual-forest">
                    <span class="landing-step-badge">STEP<br><strong>03</strong></span>
                </div>
                <div class="landing-step-body">
                    <h3>Browse &amp; Contribute</h3>
                    <p>Download course slides and past exams, upload peer notes for review, and ask course questions.</p>
                    <a href="login.php" class="landing-card-link">
                        <span>Sign In</span>
                        <?= ui_icon('arrow_right', 14) ?>
                    </a>
                </div>
            </article>

            <article class="landing-step-card scroll-stage" style="--stage-i: 4;">
                <div class="landing-step-top landing-visual-slate">
                    <span class="landing-step-badge">STEP<br><strong>04</strong></span>
                </div>
                <div class="landing-step-body">
                    <h3>Mentor &amp; Build Teams</h3>
                    <p>Request 1-on-1 sessions with teachers or senior mentors and form teams for semester projects.</p>
                    <a href="login.php" class="landing-card-link">
                        <span>Explore Hub</span>
                        <?= ui_icon('arrow_right', 14) ?>
                    </a>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="landing-cta-band">
    <div class="container landing-cta-inner">
        <div class="landing-cta-copy">
            <span class="landing-cta-icon"><?= ui_icon('school', 24) ?></span>
            <div>
                <h2>Ready to Enter Wachemo University Software Department Nexus?</h2>
                <p>Sign in with your approved account or request onboarding for the current academic semester.</p>
            </div>
        </div>
        <div class="row-actions">
            <a href="login.php" class="btn btn-primary">
                <?= ui_icon('login', 16) ?> Sign In to Portal
            </a>
            <a href="register.php" class="btn btn-outline landing-cta-outline">
                <?= ui_icon('user_plus', 16) ?> Request Account
            </a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
