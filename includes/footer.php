<?php
/**
 * Shared HTML Document Footer
 */

declare(strict_types=1);

$is_landing = $is_landing ?? false;
?>
<?php if (!$is_landing): ?>
    </div>
<?php endif; ?>
</main>

<?php if ($is_landing): ?>
<footer class="site-footer-landing">
    <div class="container">
        <div class="landing-footer-grid">
            <div class="landing-footer-brand">
                <div class="landing-footer-lockup">
                    <img src="assets/img/wcu-crest.png" alt="Wachemo University Crest" class="brand-crest">
                    <div>
                        <strong>Wachemo University</strong>
                        <span>Software Department Nexus</span>
                    </div>
                </div>
                <p class="landing-footer-slogan">Let your light shine in the society</p>
                <p class="landing-footer-desc">
                    Exclusive academic collaboration hub for Software Engineering students, senior mentors, teachers, and department administrators.
                </p>
            </div>

            <div>
                <h3>Portal Modules</h3>
                <ul>
                    <li><a href="#modules">Course Material Hub</a></li>
                    <li><a href="#modules">Faculty &amp; Senior Mentorship</a></li>
                    <li><a href="#modules">Course Q&amp;A Forum</a></li>
                    <li><a href="#modules">Project &amp; Teammate Board</a></li>
                </ul>
            </div>

            <div>
                <h3>Curriculum Scope</h3>
                <ul>
                    <li><a href="login.php">Year 1 Foundations</a></li>
                    <li><a href="login.php">Year 2 Core Computing</a></li>
                    <li><a href="login.php">Year 3 Software Design</a></li>
                    <li><a href="login.php">Years 4&ndash;5 Capstones</a></li>
                </ul>
            </div>

            <div>
                <h3>Department Roles</h3>
                <ul>
                    <li><a href="register.php">SE Students (Years 1&ndash;5)</a></li>
                    <li><a href="register.php">Senior Student Mentors</a></li>
                    <li><a href="register.php">Teachers &amp; Faculty</a></li>
                    <li><a href="login.php">Department Admins</a></li>
                </ul>
            </div>

            <div>
                <h3>Portal Access</h3>
                <ul>
                    <li><a href="login.php">Sign In to Portal</a></li>
                    <li><a href="register.php">Request New Account</a></li>
                    <li><a href="#how-it-works">Verification Workflow</a></li>
                    <li><a href="#experience">Department Community</a></li>
                </ul>
            </div>
        </div>

        <div class="landing-footer-bottom">
            <span>&copy; <?= date('Y') ?> Wachemo University Software Department Nexus. All rights reserved.</span>
            <span>Se Nexus &middot; Pure PHP 8 &amp; MySQL</span>
        </div>
    </div>
</footer>
<?php else: ?>
<footer class="site-footer">
    <div class="container footer-inner">
        <p><strong>Se Nexus</strong> &middot; <?= e(APP_NAME) ?> &middot; Exclusive academic portal for SE students, senior mentors, teachers &amp; admins.</p>
        <p class="footer-note">Pure PHP 8 &amp; MySQL &middot; &copy; <?= date('Y') ?> SE Department</p>
    </div>
</footer>
<?php endif; ?>

<script src="assets/js/app.js"></script>
</body>
</html>
