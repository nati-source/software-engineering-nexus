# Software Engineering Department Hub

A lightweight, framework-free academic web application built specifically for Software Engineering students, senior mentors, teachers, and department admins using **Pure PHP 8.x (PDO)**, **MySQL (`InnoDB`, `utf8mb4`)**, **HTML5**, **CSS3**, and **Vanilla JavaScript**.

Designed to run locally on **XAMPP** and deploy directly into **InfinityFree** `htdocs/` with zero Composer dependencies or build tools.

---

## Features

- **Department-Only Access & Approval (`register.php`, `login.php`, `admin.php`)**
  - Roles: `student`, `senior_mentor`, `teacher`, and `admin`.
  - New registrations start as `pending` until verified by an admin, with clear `pending`/`rejected` messages on login.
- **Profile & Mentor Settings (`profile.php`)**
  - All users can update their bio, technical skills, and password.
  - Teachers and senior mentors manage `specialty_tracks`, `office_hours`, `max_mentees`, and `is_accepting`.
- **Course Material Hub (`materials.php`, `download.php`)**
  - Organized by **Year Level → Course → Material Type** (`slides`, `lab_manual`, `past_exam`, `notes`, `reference`) with search and filtering.
  - Uploads up to **5 MB** validated by extension and `finfo_file()` MIME inspection.
  - Teacher/admin uploads are automatically marked **Official** (`is_official = 1`, `status = 'approved'`); student/senior mentor uploads start `pending` until approved by a teacher or admin.
  - Secure file streaming via `download.php` increments `download_count` and blocks direct access to `uploads/` via `.htaccess`.
- **Mentorship Directory & Thread (`mentorship.php`, `mentorship_chat.php`)**
  - Browse teachers and senior mentors with live capacity (`accepted` vs `max_mentees`) and filter/search.
  - Students request sessions; mentors accept (enforcing `max_mentees` inside a transaction), decline with reply, or mark completed.
  - Accepted requests unlock a private PHP-powered conversation page (`mentorship_chat.php`).
- **Course Q&A Forum (`qa.php`)**
  - Post course-specific questions, filter by course or resolved/unresolved status, post answers, and allow teachers, senior mentors, or question authors to mark an answer **Verified / Accepted**.
- **Dashboard & Project/Teammate Board (`dashboard.php`, `projects.php`)**
  - Targeted announcements filtered by role and year level (pinned notices first), summary metrics, and recent approved materials.
  - Two-tab Project Board: **Team Finder** (open recruitment posts) and **Capstone & Project Showcase** (completed projects from senior mentors/teachers).

---

## Demo Login Credentials (Pre-Seeded)

All seeded accounts below are pre-approved (plus 1 pending sample student `sara.pending@se.dept.edu` for testing admin approval):

| Role | Email | Dept / Staff ID | Password |
| :--- | :--- | :--- | :--- |
| **Department Admin** | `admin@se.dept.edu` | `FAC-SE-001` | `Admin@2026` |
| **Teacher 1** | `abebe.teacher@se.dept.edu` | `FAC-SE-010` | `Teacher@2026` |
| **Teacher 2** | `meron.teacher@se.dept.edu` | `FAC-SE-014` | `Teacher@2026` |
| **Senior Mentor 1 (Y4)** | `lidya.mentor@se.dept.edu` | `SE-2022-0018` | `Mentor@2026` |
| **Senior Mentor 2 (Y5)** | `yohannes.mentor@se.dept.edu` | `SE-2021-0009` | `Mentor@2026` |
| **Student 1 (Y2)** | `dawit.student@se.dept.edu` | `SE-2024-0101` | `Student@2026` |
| **Student 2 (Y3)** | `ruth.student@se.dept.edu` | `SE-2023-0044` | `Student@2026` |

> **Security Note:** Change these demo passwords or delete demo users before using in production.

---

## Local Setup on XAMPP

1. **Copy the project files:**
   - Copy the contents of `htdocs/` into `C:\xampp\htdocs\se-dept-hub\` (or replace `C:\xampp\htdocs\` if dedicating XAMPP root to this app).
2. **Start Apache & MySQL** in the XAMPP Control Panel.
3. **Create the database:**
   - Open `http://localhost/phpmyadmin`.
   - Create a database named `se_dept_hub` with collation `utf8mb4_unicode_ci`.
4. **Import the schema & seed data:**
   - Select the `se_dept_hub` database in phpMyAdmin.
   - Open the **Import** tab and choose `database/schema.sql`. Click **Go**.
5. **Check `config/db.php` (or optional `config/db.local.php`):**
   - The defaults in `config/db.php` are configured for standard XAMPP (`localhost`, `se_dept_hub`, `root`, `''`).
   - If your local XAMPP MySQL runs on a custom port (e.g., `3307`), create `config/db.local.php` (gitignored) to override `$db_host = '127.0.0.1:3307';`.
   - When developing from the workspace folder, run `.\sync_xampp.ps1` to sync `htdocs/` changes to `C:\xampp\htdocs\se-dept-hub\` without overwriting local uploaded files.
6. **Open in browser:**
   - Visit `http://localhost/se-dept-hub/` (or `http://localhost/` if placed directly in `C:\xampp\htdocs\`).

---

## Deployment to InfinityFree

1. **Create a MySQL Database in InfinityFree vPanel:**
   - Log in to your InfinityFree Control Panel (vPanel) -> **MySQL Databases**.
   - Create a new database (for example, `if0_12345678_sedepthub`) and note your **MySQL Hostname** (e.g., `sql305.infinityfree.com`), **Username**, **Password**, and **Database Name**.
2. **Import `database/schema.sql`:**
   - Open **phpMyAdmin** from vPanel -> click **Connect Now** for your database.
   - Verify the database is selected, go to **Import**, upload `database/schema.sql`, and click **Go** (`schema.sql` contains no `CREATE DATABASE` statements so it imports cleanly on InfinityFree).
3. **Configure `config/db.php`:**
   - Edit the 4 credential lines inside `htdocs/config/db.php` (and do **not** upload any local `config/db.local.php` override unless it contains your InfinityFree credentials):
     ```php
     $db_host = 'sqlXXX.infinityfree.com';
     $db_name = 'if0_XXXXXXXX_sedepthub';
     $db_user = 'if0_XXXXXXXX';
     $db_pass = 'your_vpanel_password';
     ```
4. **Upload Everything Inside `htdocs/`:**
   - Using FileZilla (FTP) or the InfinityFree File Manager, upload everything inside your local `htdocs/` folder directly into the remote `/htdocs/` directory on InfinityFree.
   - Ensure `/htdocs/uploads/materials/` exists and is writable (`755`).
   - All `.htaccess` files (`config/.htaccess`, `includes/.htaccess`, `database/.htaccess`, `uploads/.htaccess`) use Apache 2.4 `Require all denied` without `php_flag` or `php_value` directives.
5. **Test Live Site:**
   - Visit your InfinityFree domain, verify login with the demo accounts, and test uploading/downloading a material.

---

## Folder Structure

```text
htdocs/
├── index.php
├── login.php
├── register.php
├── logout.php
├── dashboard.php
├── materials.php
├── download.php
├── mentorship.php
├── mentorship_chat.php
├── qa.php
├── projects.php
├── profile.php
├── admin.php
├── README.md
├── config/
│   ├── .htaccess
│   ├── db.php
│   └── constants.php
├── includes/
│   ├── .htaccess
│   ├── auth.php
│   ├── csrf.php
│   ├── upload_helper.php
│   ├── header.php
│   ├── navbar.php
│   └── footer.php
├── assets/
│   ├── css/style.css
│   └── js/app.js
├── uploads/
│   ├── .htaccess
│   └── materials/
└── database/
    ├── .htaccess
    └── schema.sql
```
