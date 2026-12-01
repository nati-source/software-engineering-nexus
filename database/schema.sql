-- =============================================================================
-- Software Engineering Department Hub - Database Schema & Seed Data
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
--
-- Hosting Notes:
--   * InfinityFree phpMyAdmin: Select your pre-created database first, then
--     import this file directly (no CREATE DATABASE statements are executed).
--   * Local XAMPP: Uncomment the two lines below if creating the database
--     from the MySQL CLI, or create `se_dept_hub` in phpMyAdmin first.
--     -- CREATE DATABASE IF NOT EXISTS se_dept_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--     -- USE se_dept_hub;
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS mentorship_messages;
DROP TABLE IF EXISTS mentorship_requests;
DROP TABLE IF EXISTS answers;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS materials;
DROP TABLE IF EXISTS announcements;
DROP TABLE IF EXISTS project_posts;
DROP TABLE IF EXISTS mentor_profiles;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 1. users
-- -----------------------------------------------------------------------------
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    dept_id_number VARCHAR(40) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'senior_mentor', 'teacher', 'admin') NOT NULL DEFAULT 'student',
    year_level TINYINT UNSIGNED NULL DEFAULT NULL,
    bio TEXT NULL,
    skills VARCHAR(500) NULL DEFAULT NULL,
    approval_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_dept_id (dept_id_number),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role_approval (role, approval_status),
    KEY idx_users_year (year_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. mentor_profiles
-- -----------------------------------------------------------------------------
CREATE TABLE mentor_profiles (
    user_id INT UNSIGNED NOT NULL PRIMARY KEY,
    specialty_tracks VARCHAR(255) NOT NULL DEFAULT '',
    office_hours VARCHAR(255) NOT NULL DEFAULT '',
    max_mentees TINYINT UNSIGNED NOT NULL DEFAULT 5,
    is_accepting TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_mentor_profiles_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. courses
-- -----------------------------------------------------------------------------
CREATE TABLE courses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL,
    title VARCHAR(160) NOT NULL,
    year_level TINYINT UNSIGNED NOT NULL,
    semester TINYINT UNSIGNED NOT NULL DEFAULT 1,
    description TEXT NULL,
    UNIQUE KEY uq_courses_code (course_code),
    KEY idx_courses_year_sem (year_level, semester)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. materials
-- -----------------------------------------------------------------------------
CREATE TABLE materials (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id INT UNSIGNED NOT NULL,
    uploaded_by INT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NULL,
    material_type ENUM('slides', 'lab_manual', 'past_exam', 'notes', 'reference') NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    file_size_bytes INT UNSIGNED NOT NULL,
    is_official TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    download_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_materials_course_type (course_id, material_type),
    KEY idx_materials_status (status),
    KEY idx_materials_uploader (uploaded_by),
    CONSTRAINT fk_materials_course
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_materials_uploader
        FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. mentorship_requests
-- -----------------------------------------------------------------------------
CREATE TABLE mentorship_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    mentee_id INT UNSIGNED NOT NULL,
    mentor_id INT UNSIGNED NOT NULL,
    topic VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    preferred_slot VARCHAR(120) NOT NULL,
    status ENUM('pending', 'accepted', 'declined', 'completed') NOT NULL DEFAULT 'pending',
    mentor_reply TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_mr_mentee_status (mentee_id, status),
    KEY idx_mr_mentor_status (mentor_id, status),
    CONSTRAINT fk_mr_mentee
        FOREIGN KEY (mentee_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_mr_mentor
        FOREIGN KEY (mentor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. mentorship_messages
-- -----------------------------------------------------------------------------
CREATE TABLE mentorship_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    sender_id INT UNSIGNED NOT NULL,
    message_text TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_mm_request_created (request_id, created_at),
    CONSTRAINT fk_mm_request
        FOREIGN KEY (request_id) REFERENCES mentorship_requests(id) ON DELETE CASCADE,
    CONSTRAINT fk_mm_sender
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. questions
-- -----------------------------------------------------------------------------
CREATE TABLE questions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id INT UNSIGNED NOT NULL,
    author_id INT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    is_resolved TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_questions_course_resolved (course_id, is_resolved),
    KEY idx_questions_author (author_id),
    CONSTRAINT fk_questions_course
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_questions_author
        FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. answers
-- -----------------------------------------------------------------------------
CREATE TABLE answers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question_id INT UNSIGNED NOT NULL,
    author_id INT UNSIGNED NOT NULL,
    body TEXT NOT NULL,
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_answers_question_verified (question_id, is_verified),
    CONSTRAINT fk_answers_question
        FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
    CONSTRAINT fk_answers_author
        FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 9. announcements
-- -----------------------------------------------------------------------------
CREATE TABLE announcements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    author_id INT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    target_year TINYINT UNSIGNED NULL DEFAULT NULL,
    target_role ENUM('all', 'student', 'senior_mentor', 'teacher', 'admin') NOT NULL DEFAULT 'all',
    is_pinned TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_announcements_pin_target (is_pinned, target_role, target_year),
    CONSTRAINT fk_announcements_author
        FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 10. project_posts
-- -----------------------------------------------------------------------------
CREATE TABLE project_posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    author_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NULL DEFAULT NULL,
    title VARCHAR(200) NOT NULL,
    summary TEXT NOT NULL,
    tech_stack VARCHAR(255) NOT NULL,
    post_type ENUM('team_finder', 'showcase') NOT NULL,
    roles_needed VARCHAR(255) NULL DEFAULT NULL,
    repo_url VARCHAR(255) NULL DEFAULT NULL,
    status ENUM('open', 'closed', 'featured') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_projects_type_status (post_type, status),
    KEY idx_projects_course (course_id),
    CONSTRAINT fk_projects_author
        FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_projects_course
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Seed Data
-- Demo Passwords (hashed with PHP password_hash PASSWORD_DEFAULT):
--   Admin:         Admin@2026
--   Teachers:      Teacher@2026
--   Senior Mentors:Mentor@2026
--   Students:      Student@2026
-- =============================================================================

INSERT INTO users (id, full_name, dept_id_number, email, password_hash, role, year_level, bio, skills, approval_status, created_at) VALUES
(1, 'Dr. Samuel Girma', 'FAC-SE-001', 'admin@se.dept.edu', '$2y$10$0vmZeOqX2L1sKDQUxE55HuD2Ds5RTa9tRiaIgqOYOYTD0Pgi4nmMa', 'admin', NULL, 'Software Engineering Department Coordinator managing student onboarding, curriculum courses, and quality assurance.', 'Curriculum Design, Systems Architecture, Governance', 'approved', '2026-09-01 08:30:00'),
(2, 'Dr. Abebe Kebede', 'FAC-SE-010', 'abebe.teacher@se.dept.edu', '$2y$10$.FyZPnerSDf2ZTsgZTkGDuAvuEpaBEmK13pcQurdcj9izhAXbp9a.', 'teacher', NULL, 'Associate Professor specializing in Database Systems, Distributed Architecture, and Capstone Supervision.', 'MySQL, Distributed Systems, Java, Docker, System Design', 'approved', '2026-09-01 09:00:00'),
(3, 'Prof. Meron Alemu', 'FAC-SE-014', 'meron.teacher@se.dept.edu', '$2y$10$.FyZPnerSDf2ZTsgZTkGDuAvuEpaBEmK13pcQurdcj9izhAXbp9a.', 'teacher', NULL, 'Lecturer in Object-Oriented Design, Software Testing, and Agile Engineering Practices.', 'Java, PHP, Automated Testing, Design Patterns, UML', 'approved', '2026-09-01 09:15:00'),
(4, 'Lidya Tadesse', 'SE-2022-0018', 'lidya.mentor@se.dept.edu', '$2y$10$NJpZ9Vy6uTl9x04pl/iDhurijBkwXIhA0bus48XsYQ7mw/69SRgJO', 'senior_mentor', 4, 'Year 4 SE student passionate about algorithms, web engineering, and helping Year 1-3 cohorts succeed.', 'PHP, MySQL, JavaScript, Data Structures, Git', 'approved', '2026-09-02 10:00:00'),
(5, 'Yohannes Berhanu', 'SE-2021-0009', 'yohannes.mentor@se.dept.edu', '$2y$10$NJpZ9Vy6uTl9x04pl/iDhurijBkwXIhA0bus48XsYQ7mw/69SRgJO', 'senior_mentor', 5, 'Year 5 Capstone Lead focused on API design, CI/CD pipelines, and mobile/web integration.', 'Python, REST APIs, Linux, SQL, Software Testing', 'approved', '2026-09-02 10:20:00'),
(6, 'Dawit Mekonnen', 'SE-2024-0101', 'dawit.student@se.dept.edu', '$2y$10$MxbTGlb9aakMQ1gjLzQqOeLPUfH93g9eA5lfGfKiTIWDZTt5n4h.W', 'student', 2, 'Year 2 SE undergraduate exploring OOP, algorithms, and full-stack web basics.', 'HTML, CSS, PHP, C++, Git', 'approved', '2026-09-05 11:00:00'),
(7, 'Ruth Solomon', 'SE-2023-0044', 'ruth.student@se.dept.edu', '$2y$10$MxbTGlb9aakMQ1gjLzQqOeLPUfH93g9eA5lfGfKiTIWDZTt5n4h.W', 'student', 3, 'Year 3 SE student interested in relational databases, backend services, and QA.', 'SQL, Java, Python, UI Prototyping', 'approved', '2026-09-05 11:30:00'),
(8, 'Sara Bekele', 'SE-2025-0212', 'sara.pending@se.dept.edu', '$2y$10$MxbTGlb9aakMQ1gjLzQqOeLPUfH93g9eA5lfGfKiTIWDZTt5n4h.W', 'student', 1, 'Incoming Year 1 Software Engineering student awaiting verification.', 'C, Problem Solving', 'pending', '2026-09-10 14:00:00');

INSERT INTO mentor_profiles (user_id, specialty_tracks, office_hours, max_mentees, is_accepting) VALUES
(2, 'Database Architecture, Backend Engineering, Capstone Review', 'Tue & Thu 2:00 PM - 4:00 PM (Office SE-302)', 4, 1),
(3, 'OOP Design Patterns, Software Testing & QA, SRS Docs', 'Mon & Wed 10:00 AM - 12:00 PM (Office SE-208)', 5, 1),
(4, 'Data Structures, Web Basics, Git & Lab Prep', 'Mon & Fri 3:30 PM - 5:00 PM (SE Study Lounge)', 3, 1),
(5, 'Capstone Architecture, REST APIs, Linux & Deployment', 'Wed 1:00 PM - 3:00 PM (Lab B-104)', 3, 1);

INSERT INTO courses (id, course_code, title, year_level, semester, description) VALUES
(1, 'SE101', 'Introduction to Software Engineering', 1, 1, 'SDLC models, requirements engineering, version control, and software ethics.'),
(2, 'SE102', 'Structured Programming in C', 1, 2, 'Procedural programming fundamentals, pointers, memory management, and file I/O.'),
(3, 'SE202', 'Object-Oriented Programming', 2, 1, 'Classes, inheritance, polymorphism, SOLID principles, and core design patterns.'),
(4, 'SE204', 'Data Structures & Algorithms', 2, 2, 'Complexity analysis, trees, graphs, sorting, hashing, and dynamic programming.'),
(5, 'SE301', 'Database Management Systems', 3, 1, 'Relational modeling, normalization, SQL query optimization, and transactions.'),
(6, 'SE305', 'Web Engineering & Architecture', 3, 2, 'HTTP, server-side web development, session security, and database-backed apps.'),
(7, 'SE401', 'Software Testing & Quality Assurance', 4, 1, 'Unit, integration, system testing, coverage metrics, and defect tracking.'),
(8, 'SE402', 'Senior Capstone Project I', 4, 2, 'Team-based industrial/academic software engineering design and prototyping.');

INSERT INTO materials (id, course_id, uploaded_by, title, description, material_type, file_path, original_filename, file_size_bytes, is_official, status, download_count, created_at) VALUES
(1, 1, 2, 'SE101 Course Syllabus & Weekly Roadmap', 'Official semester outline, grading policy, and weekly lab milestones.', 'reference', 'seed_se101_syllabus.txt', 'SE101_Syllabus_Roadmap.txt', 591, 1, 'approved', 14, '2026-09-06 09:00:00'),
(2, 3, 3, 'SOLID Principles & Design Patterns Summary', 'Official lecture handout covering SRP, OCP, LSP, ISP, and DIP.', 'slides', 'seed_se202_oop_notes.txt', 'SE202_SOLID_Patterns.txt', 638, 1, 'approved', 21, '2026-09-07 10:30:00'),
(3, 5, 1, 'Lab 03: ER Modeling & 3NF Normalization', 'Step-by-step lab manual for schema normalization and InnoDB foreign keys.', 'lab_manual', 'seed_se301_db_lab.txt', 'SE301_Lab03_ER_Normalization.txt', 520, 1, 'approved', 18, '2026-09-08 13:15:00'),
(4, 4, 6, 'Midterm Algorithm Practice Questions', 'Student-compiled practice sheet comparing Merge Sort, Quick Sort, and Dijkstra.', 'past_exam', 'seed_se204_exam_prep.txt', 'SE204_Midterm_Practice.txt', 442, 0, 'pending', 0, '2026-09-12 16:40:00');

INSERT INTO mentorship_requests (id, mentee_id, mentor_id, topic, message, preferred_slot, status, mentor_reply, created_at, updated_at) VALUES
(1, 6, 4, 'SE204 Graph Algorithms & Lab 4 Preparation', 'Hi Lidya, could we review Dijkstra and BFS traversal edge cases before next week lab?', 'Friday 3:30 PM', 'accepted', 'Happy to help! Bring your lab notebook and we will walk through two sample graphs.', '2026-09-09 10:00:00', '2026-09-09 12:10:00'),
(2, 7, 2, 'SE301 Database Indexing & Capstone Topic Advice', 'Hello Dr. Abebe, I would like advice on composite indexes and choosing a Year 3 database project.', 'Tuesday 2:30 PM', 'pending', NULL, '2026-09-11 09:45:00', '2026-09-11 09:45:00'),
(3, 6, 5, 'Git Branching Workflow for Team Assignments', 'Looking for tips on resolving merge conflicts cleanly in a 4-person student repo.', 'Wednesday 1:30 PM', 'completed', 'Great session! Keep committing small, focused feature branches.', '2026-09-04 14:00:00', '2026-09-08 15:30:00');

INSERT INTO mentorship_messages (id, request_id, sender_id, message_text, created_at) VALUES
(1, 1, 6, 'Thank you for accepting! Should I also bring my adjacency list implementation in C++?', '2026-09-09 12:25:00'),
(2, 1, 4, 'Yes, definitely! Having your code ready will let us test edge cases like disconnected nodes.', '2026-09-09 12:40:00'),
(3, 3, 5, 'Marking this session completed — feel free to open a new request anytime during midterms.', '2026-09-08 15:30:00');

INSERT INTO questions (id, course_id, author_id, title, body, is_resolved, created_at) VALUES
(1, 4, 6, 'When should I choose Merge Sort over Quick Sort in practice?', 'Both average O(n log n), so when is Merge Sort preferred over in-place Quick Sort in systems assignments?', 1, '2026-09-08 11:00:00'),
(2, 5, 7, 'Why does ON DELETE SET NULL require a nullable foreign key column?', 'MySQL threw error 1005 when creating project_posts with ON DELETE SET NULL on course_id before making it NULL.', 0, '2026-09-10 15:20:00'),
(3, 6, 6, 'How does session_regenerate_id(true) prevent session fixation?', 'Can someone explain what happens to the old session file and cookie during login?', 0, '2026-09-12 09:10:00');

INSERT INTO answers (id, question_id, author_id, body, is_verified, created_at) VALUES
(1, 1, 7, 'Merge Sort guarantees O(n log n) even in the worst case and preserves stability for equal keys.', 0, '2026-09-08 11:30:00'),
(2, 1, 4, 'Exactly: choose Merge Sort when you need worst-case O(n log n) guarantees, stable ordering (like multi-key sorting), or sequential access on linked lists/external storage. Quick Sort excels for in-memory arrays with good cache locality.', 1, '2026-09-08 12:05:00'),
(3, 2, 6, 'If a column is defined NOT NULL, MySQL cannot set it to NULL when the parent course row is deleted, so InnoDB rejects the foreign key constraint.', 0, '2026-09-10 16:00:00');

INSERT INTO announcements (id, author_id, title, body, target_year, target_role, is_pinned, created_at) VALUES
(1, 1, 'Welcome to the SE Department Hub — Academic Year 2026', 'All department resources, mentorship requests, and Q&A threads are hosted here. Remember that student-uploaded materials require teacher or admin approval before appearing publicly.', NULL, 'all', 1, '2026-09-02 08:00:00'),
(2, 1, 'Year 2 OOP & Algorithms Lab Check-ins', 'Year 2 students: Lab section groups and senior mentor office hours for SE202 and SE204 are now open on the Mentorship page.', 2, 'student', 1, '2026-09-06 10:00:00'),
(3, 1, 'Year 3 Database Project Milestone 1', 'Please finalize your 3-person teams on the Project Board and submit ER diagrams before Week 6.', 3, 'student', 0, '2026-09-09 14:00:00'),
(4, 1, 'Faculty Reminder: Official Course Material Uploads', 'Teachers uploading slides or lab manuals on materials.php will see their files automatically flagged Official and published immediately.', NULL, 'teacher', 0, '2026-09-05 09:30:00');

INSERT INTO project_posts (id, author_id, course_id, title, summary, tech_stack, post_type, roles_needed, repo_url, status, created_at) VALUES
(1, 6, 3, 'Campus Study Room Availability Tracker', 'Building a lightweight web app for SE students to check open lab seats and book group study tables.', 'PHP 8, MySQL, Vanilla JS, CSS Grid', 'team_finder', 'UI/UX Designer, Frontend JS Developer', NULL, 'open', '2026-09-09 17:00:00'),
(2, 7, 5, 'Department Hardware & Lab Equipment Ledger', 'Tracking department IoT kits, routers, and projector loans with overdue notifications and audit logs.', 'MySQL InnoDB, PHP PDO, HTML5', 'team_finder', 'Backend Developer, QA & Test Engineer', NULL, 'open', '2026-09-11 11:20:00'),
(3, 4, 8, 'SE Rubric & Peer Code Review Portal', 'Completed Year 4 capstone tool allowing instructors to attach structured grading rubrics to student project repositories.', 'PHP 8, MySQL, Chartless SVG Metrics, Vanilla JS', 'showcase', NULL, 'https://github.com/example/se-rubric-portal', 'featured', '2026-09-03 15:00:00'),
(4, 2, 6, 'Automated SQL Schema Linter for Student Labs', 'Faculty reference project demonstrating static SQL DDL validation for InnoDB charset, lowercase naming, and FK indexing.', 'PHP CLI, MySQL, PDO', 'showcase', NULL, 'https://github.com/example/sql-schema-linter', 'open', '2026-09-04 16:00:00');
