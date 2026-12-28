================================================================================
  CRIMS Pro — Class Record & Information Management System
  Dhaka Government Polytechnic Institute (DGPI)
  Department of Computer Science & Technology (CST)
================================================================================

Live Portal : https://crimsdgpi.infinityfreeapp.com
Version     : 2.0 (CRIMS Pro)
Author      : MD. MAHATHE HASAN TUHIN
License     : Proprietary — All Rights Reserved (See LICENSE)

--------------------------------------------------------------------------------
1. OVERVIEW
--------------------------------------------------------------------------------
CRIMS Pro (Class Record & Information Management System) is a full-featured,
security-hardened web platform built for the Computer Science & Technology (CST)
Department of Dhaka Government Polytechnic Institute (DGPI).

It unifies four dedicated portals on a single shared MySQL database with a
responsive Executive Dark-Navy & Cyan UI (#101C2C / #1C3047 / #27D9E8) and
Progressive Web App (PWA) mobile installation support:

  1. Admin Panel             (/auth/login.php -> /admin/dashboard.php)
  2. Teacher Portal          (/teacher/login.php -> /teacher/dashboard.php)
  3. Student Profile Portal  (/student_profile/login.php)
  4. Public Student Portal   (/public_notice/index.php) + CRIMS AI Assistant

--------------------------------------------------------------------------------
2. CORE MODULES & FEATURES
--------------------------------------------------------------------------------

[A] Admin Panel & Stealth Role-Based Access Control (RBAC)
  - Executive Dashboard     : Live KPIs (Total Students, Present/Absent Today,
                              Attendance Rate %), Quick Actions, Recent History,
                              and FullCalendar Attendance Calendar.
  - Student Management      : Add, Edit, View, Delete, Search, Individual Info
                              PDF, Individual Attendance PDF, Full Student List
                              PDF, and Bulk Semester Promotion (Primary Admin).
  - Attendance Management   : Roll search + live Present/Absent/Total counter,
                              Attendance History, Edit/Delete, Session PDF, and
                              Monthly Register Matrix PDF (Date x Student).
  - Academic Operations     : Notice Management, Class Routine Management,
                              Practical Job / Sessional / Assignment Tasks,
                              Student History, Overall Attendance %, and GPA.
  - Teacher Management      : Create/Edit/Disable/Delete Teacher accounts with
                              Custom Designation, Profile Photo, and 4 access
                              modes (Single Subject, Multiple Subjects, All
                              Subjects, Academic Monitor View-Only).
  - Admin Access (Stealth)  : Primary Admin can create delegated admin accounts
                              with granular View/Add/Edit/Delete permissions.
                              Delegated admins see only their permitted modules.
  - Sub-Admin Activity Log  : Complete audit trail of delegated admin logins,
                              views, saves, edits, deletes, and PDF exports
                              with bulk select & delete (Primary Admin only).
  - CRIMS AI Analytics      : Anonymous question trends, Last 7 Days Daily Usage
                              bar charts (Student Portal & Student Profile), AI
                              On/Off switch, Tone control (Love / Friendly /
                              Formal), Custom Welcome Message, Custom AI
                              Knowledge & Links manager, and secure server-side
                              API Key configuration.

[B] Teacher Portal & Academic Monitor (View-Only)
  - Shared Attendance Sync  : Uses the exact same attendance tables as Admin.
  - Subject-Scoped Access   : Teachers only access, take, edit, and export PDFs
                              for their assigned subjects (server-side enforced).
  - Academic Monitor Mode   : Read-only department-wide monitoring dashboard,
                              teacher-wise class summary, student reports, and
                              PDF exports with all write operations blocked.
  - Interactive Tools       : Subject-code Attendance Calendar, Assigned Routine,
                              Zero-Present Student Filter, Individual & Monthly
                              Register PDFs, Profile & Password Change.

[C] Public Student Portal & CRIMS AI – Academic Assistant
  - Interactive Calendar    : Monthly academic calendar with official institute
                              holidays (config/institute_holidays*.json for
                              2027 & 2028), Exam Countdown Banner, Daily
                              Routine, and Job/Sessional task viewer.
  - CRIMS AI Assistant      : Public no-login AI assistant supporting Bangla,
                              Banglish (including common Bangladeshi typos),
                              English & multi-language queries:
                              * 2-step numbered Exam & Notice detail flow
                              * Subject-wise Job / Sessional / Assignment lookup
                              * CST Book List (4th-8th Semester: code, credit,
                                theory/practical & marks via cst_booklist.json)
                              * Official Drive, Result & Fee Payment links
                              * Smart Next Class (Asia/Dhaka) & Class Routine
                              * Official Institute Holiday awareness
                              * Live Online Research (DuckDuckGo + Wikipedia)
                              * Fresh chat screen on reload with 30-day private
                                browser memory per device
                              * Exam Study Planner, Practice Quiz & Code Blocks
                                with Copy Code, Voice Input & Full-Screen Mode
                              * Multi-provider AI (Google Gemini, Groq, OpenAI)
                                with Built-in Local Fallback
                              * Strictly isolated to public academic tables only

[D] Student Profile Portal
  - Dedicated student login (Roll + Password/Registration) showing personal
    info (Phone, Email, Blood Group), subject-wise & overall attendance
    progress, Date-Wise Attendance History (with Subject/Status/Date filters),
    semester GPA / CGPA summary, and self-service password change.

[E] Custom Error Pages & Progressive Web App (PWA)
  - Interactive Error Pages : Branded mobile-first error pages (400, 401, 403,
                              404, 429, 500, 503) with playable mini-games and
                              unique reference IDs across all portals.
  - PWA Support             : Dedicated manifest.json & public_notice/manifest.json
                              + network-first sw.js allowing Android, iPhone,
                              and Desktop users to install CRIMS like a native
                              app without caching sensitive session pages.

--------------------------------------------------------------------------------
3. SECURITY ARCHITECTURE
--------------------------------------------------------------------------------
  - Prepared Statements     : PDO with ATTR_EMULATE_PREPARES = false everywhere.
  - CSRF Protection         : Token validation on all forms & delete endpoints.
  - Brute-Force & Anti-Bot  : Sliding-window rate limiting, honeypot fields,
                              progressive delays, and temporary login lockouts.
  - Session Isolation       : Strict role separation between Admin, Teacher,
                              and Student sessions; HttpOnly & SameSite=Lax.
  - File & Directory Guards : .htaccess blocks config/, database/, storage/,
                              .sql/.log/.env/secret files, and disables PHP
                              execution inside uploads/.
  - Secret Isolation        : API keys live strictly in gitignored server-side
                              config/ai_secret.php (never exposed to frontend).

--------------------------------------------------------------------------------
4. TECH STACK
--------------------------------------------------------------------------------
  - Backend   : PHP 8.x (PDO)
  - Database  : MySQL / MariaDB (UTF-8mb4)
  - Frontend  : HTML5, CSS3, Bootstrap 5, JavaScript (ES6), Font Awesome 6,
                FullCalendar 6
  - PDF Engine: FPDF
  - AI Engine : Google Gemini API / Groq API / OpenAI API + Local Fallback
  - Server    : Apache (XAMPP / cPanel / InfinityFree)

--------------------------------------------------------------------------------
5. INSTALLATION & LIVE DEPLOYMENT
--------------------------------------------------------------------------------
  1. Upload project files to your web root (htdocs / public_html).
  2. Configure database credentials in `config/database.php`.
  3. Import additive SQL migrations (if upgrading an existing database) via
     phpMyAdmin — these never modify or delete existing records:
       - database/migration_teacher_portal.sql
       - database/migration_admin_access.sql
       - database/migration_admin_activity.sql
  4. Configure AI API keys either via:
       - Admin Panel -> AI Analytics -> Manage API Keys (Primary Admin), OR
       - Copy `config/ai_secret.example.php` to `config/ai_secret.php` and add
         your Gemini / Groq / OpenAI API key.
  5. Ensure `storage/` and `uploads/` directories are writable by PHP.

--------------------------------------------------------------------------------
6. COPYRIGHT & LICENSE
--------------------------------------------------------------------------------
Copyright (c) 2026 MD. MAHATHE HASAN TUHIN. All Rights Reserved.
Unauthorized copying, modification, rebranding, or redistribution without prior
written permission from the author is strictly prohibited. See `LICENSE`.
================================================================================
