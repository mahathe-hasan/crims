<?php
/**
 * CRIMS Pro — Centralized Admin Activity Logger
 * Tracks logins, logouts, page views, edits, deletes, attendance saves, and PDF exports.
 * Never logs passwords, CSRF tokens, or sensitive credentials.
 * Copyright (c) 2026 MD. MAHATHE HASAN TUHIN. All Rights Reserved.
 */

if (!function_exists('crims_log_admin_activity')) {
    function crims_log_admin_activity(
        PDO $conn,
        string $actionType,
        string $module,
        string $description,
        ?int $adminId = null,
        ?string $adminName = null,
        ?string $adminUsername = null
    ): void {
        try {
            $aid = $adminId ?? (int)($_SESSION['admin_id'] ?? 0);
            if ($aid <= 0) {
                return;
            }

            // Skip logging Primary / Super Admin activity — track only restricted/sub-admin accounts
            if (function_exists('crims_admin_access_profile')) {
                $accProfile = crims_admin_access_profile($conn, $aid);
                if (!empty($accProfile['is_super_admin'])) {
                    return;
                }
            } else {
                $sStmt = $conn->prepare('SELECT is_super_admin FROM admin_access WHERE admin_id = ? LIMIT 1');
                $sStmt->execute([$aid]);
                $sRow = $sStmt->fetch(PDO::FETCH_ASSOC);
                if (!$sRow || (int)$sRow['is_super_admin'] === 1) {
                    return;
                }
            }

            $aname = $adminName ?? (string)($_SESSION['admin_name'] ?? '');
            $auser = $adminUsername ?? (string)($_SESSION['admin_username'] ?? '');

            // Resolve username once and cache in session if missing
            if ($auser === '' || $aname === '') {
                $uStmt = $conn->prepare('SELECT username, full_name FROM admins WHERE id = ? LIMIT 1');
                $uStmt->execute([$aid]);
                $uRow = $uStmt->fetch(PDO::FETCH_ASSOC);
                if ($uRow) {
                    $auser = $auser !== '' ? $auser : (string)$uRow['username'];
                    $aname = $aname !== '' ? $aname : (string)$uRow['full_name'];
                    if (isset($_SESSION['admin_id']) && (int)$_SESSION['admin_id'] === $aid) {
                        $_SESSION['admin_username'] = $auser;
                    }
                }
            }

            $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
            $uri    = substr((string)($_SERVER['REQUEST_URI'] ?? $_SERVER['SCRIPT_NAME'] ?? ''), 0, 255);
            $ip     = function_exists('crims_client_ip')
                ? substr((string)crims_client_ip(), 0, 64)
                : substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64);
            $ua     = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

            $stmt = $conn->prepare('
                INSERT INTO admin_activity_logs
                    (admin_id, admin_username, admin_name, action_type, module, description, request_method, request_uri, ip_address, user_agent)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $aid,
                substr($auser, 0, 100),
                substr($aname, 0, 150),
                substr(strtoupper($actionType), 0, 40),
                substr($module, 0, 60),
                substr($description, 0, 500),
                substr($method, 0, 10),
                $uri,
                $ip,
                $ua,
            ]);
        } catch (Throwable $e) {
            // Fail-safe: never break any admin page if table does not exist yet
        }
    }
}

if (!function_exists('crims_activity_safe_snippet')) {
    function crims_activity_safe_snippet(array $source, array $keys): string {
        $parts = [];
        foreach ($keys as $k => $label) {
            if (is_int($k)) {
                $field = $label;
                $title = ucfirst(str_replace('_', ' ', $label));
            } else {
                $field = $k;
                $title = $label;
            }
            if (!isset($source[$field])) {
                continue;
            }
            $val = $source[$field];
            if (is_array($val)) {
                $val = count($val) . ' items';
            }
            $val = trim((string)$val);
            if ($val !== '') {
                $parts[] = $title . ': ' . mb_substr($val, 0, 50);
            }
        }
        return !empty($parts) ? ' (' . implode(', ', $parts) . ')' : '';
    }
}

if (!function_exists('crims_auto_track_admin_activity')) {
    function crims_auto_track_admin_activity(PDO $conn): void {
        if (empty($_SESSION['admin_id'])) {
            return;
        }
        if (!empty($GLOBALS['_crims_activity_logged'])) {
            return;
        }
        $GLOBALS['_crims_activity_logged'] = true;

        $script = str_replace('\\', '/', strtolower((string)($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? '')));
        $base   = basename($script);
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        // Do not spam logs when Primary Admin is viewing the Activity Log itself
        if ($base === 'activity_log.php') {
            return;
        }

        $module = 'Admin Panel';
        $action = ($method === 'POST') ? 'UPDATE' : 'VIEW';
        $desc   = 'Visited ' . $base;
        $idRef  = isset($_GET['id']) ? ' (ID #' . (int)$_GET['id'] . ')' : '';

        if (strpos($script, '/admin/') !== false) {
            if ($base === 'dashboard.php') {
                $module = 'Dashboard';
                $action = 'VIEW';
                $desc   = 'Opened Admin Dashboard';
            } elseif ($base === 'manage_admins.php') {
                $module = 'Admin Access';
                if ($method === 'POST') {
                    $act = (string)($_POST['action'] ?? '');
                    if ($act === 'create_admin') {
                        $action = 'CREATE';
                        $desc   = 'Created Admin Account' . crims_activity_safe_snippet($_POST, ['full_name' => 'Name', 'username' => 'User']);
                    } elseif ($act === 'update_admin') {
                        $action = 'UPDATE';
                        $desc   = 'Updated Admin Account' . crims_activity_safe_snippet($_POST, ['admin_id' => 'ID', 'username' => 'User']);
                    } elseif ($act === 'toggle_status') {
                        $action = 'UPDATE';
                        $desc   = 'Toggled Admin Account Status' . crims_activity_safe_snippet($_POST, ['admin_id' => 'ID']);
                    } elseif ($act === 'delete_admin') {
                        $action = 'DELETE';
                        $desc   = 'Deleted Admin Account' . crims_activity_safe_snippet($_POST, ['admin_id' => 'ID']);
                    }
                } else {
                    $action = 'VIEW';
                    $desc   = 'Opened Admin Access Management';
                }
            }
        } elseif (strpos($script, '/students/') !== false) {
            $module = 'Students';
            if ($base === 'add.php') {
                $action = ($method === 'POST') ? 'CREATE' : 'VIEW';
                $desc   = ($method === 'POST')
                    ? 'Added Student' . crims_activity_safe_snippet($_POST, ['full_name' => 'Name', 'roll' => 'Roll'])
                    : 'Opened Add Student Form';
            } elseif ($base === 'edit.php') {
                $action = ($method === 'POST') ? 'UPDATE' : 'VIEW';
                $desc   = ($method === 'POST')
                    ? 'Edited Student' . $idRef . crims_activity_safe_snippet($_POST, ['full_name' => 'Name', 'roll' => 'Roll'])
                    : 'Opened Edit Student Form' . $idRef;
            } elseif ($base === 'promote.php' && $method === 'POST') {
                $action = 'UPDATE';
                $desc   = 'Bulk Promoted Semester' . crims_activity_safe_snippet($_POST, ['from_semester' => 'From', 'to_semester' => 'To', 'section' => 'Sec', 'shift' => 'Shift']);
            } elseif ($base === 'delete.php') {
                $action = 'DELETE';
                $desc   = 'Deleted Student' . $idRef;
            } elseif (in_array($base, ['pdf.php', 'pdf_single.php', 'student_attendance_pdf.php'], true)) {
                $action = 'EXPORT';
                $desc   = 'Downloaded Student PDF (' . $base . ')' . $idRef;
            } elseif ($base === 'view.php') {
                $action = 'VIEW';
                $desc   = 'Viewed Student Profile' . $idRef;
            } else {
                $action = 'VIEW';
                $desc   = 'Opened Student List';
            }
        } elseif (strpos($script, '/attendance/') !== false) {
            $module = 'Attendance';
            if ($base === 'save.php' && $method === 'POST') {
                $action = 'CREATE';
                $desc   = 'Saved Attendance' . crims_activity_safe_snippet($_POST, ['course_code' => 'Code', 'course_name' => 'Subject', 'class_date' => 'Date', 'section' => 'Sec']);
            } elseif ($base === 'edit.php') {
                $action = ($method === 'POST') ? 'UPDATE' : 'VIEW';
                $desc   = ($method === 'POST')
                    ? 'Updated Attendance Session' . $idRef . crims_activity_safe_snippet($_POST, ['course_code' => 'Code', 'class_date' => 'Date'])
                    : 'Opened Edit Attendance' . $idRef;
            } elseif ($base === 'delete.php') {
                $action = 'DELETE';
                $desc   = 'Deleted Attendance Session' . $idRef;
            } elseif (in_array($base, ['pdf.php', 'monthly_sheet_pdf.php'], true)) {
                $action = 'EXPORT';
                $desc   = 'Downloaded Attendance PDF (' . $base . ')' . $idRef . crims_activity_safe_snippet($_GET, ['month' => 'Month', 'course_code' => 'Subject']);
            } elseif ($base === 'calendar.php') {
                $action = 'VIEW';
                $desc   = 'Opened Attendance Calendar' . crims_activity_safe_snippet($_GET, ['month' => 'Month']);
            } elseif ($base === 'history.php') {
                $action = 'VIEW';
                $desc   = 'Opened Attendance History';
            } elseif ($base === 'view.php') {
                $action = 'VIEW';
                $desc   = 'Viewed Attendance Session' . $idRef;
            } else {
                $action = 'VIEW';
                $desc   = 'Opened Take Attendance Page';
            }
        } elseif (strpos($script, '/notice/') !== false) {
            $module = 'Notice';
            if ($base === 'save.php' || ($base === 'add.php' && $method === 'POST')) {
                $action = 'CREATE';
                $desc   = 'Published Notice' . crims_activity_safe_snippet($_POST, ['title' => 'Title', 'category' => 'Category']);
            } elseif ($base === 'update.php' || ($base === 'edit.php' && $method === 'POST')) {
                $action = 'UPDATE';
                $desc   = 'Updated Notice' . $idRef . crims_activity_safe_snippet($_POST, ['id' => 'ID', 'title' => 'Title']);
            } elseif ($base === 'delete.php') {
                $action = 'DELETE';
                $desc   = 'Deleted Notice' . $idRef;
            } else {
                $action = 'VIEW';
                $desc   = ($base === 'view.php') ? 'Viewed Notice' . $idRef : 'Opened Notice Management';
            }
        } elseif (strpos($script, '/routine/') !== false) {
            $module = 'Routine';
            if ($base === 'add_routine.php' && $method === 'POST') {
                $action = 'CREATE';
                $desc   = 'Added Routine Slot' . crims_activity_safe_snippet($_POST, ['day_name' => 'Day', 'subject_code' => 'Subject', 'time_slot' => 'Time']);
            } elseif ($base === 'edit_routine.php' && $method === 'POST') {
                $action = 'UPDATE';
                $desc   = 'Updated Routine Slot' . $idRef . crims_activity_safe_snippet($_POST, ['day_name' => 'Day', 'subject_code' => 'Subject']);
            } elseif ($base === 'delete_routine.php') {
                $action = 'DELETE';
                $desc   = 'Deleted Routine Slot' . $idRef;
            } else {
                $action = 'VIEW';
                $desc   = 'Opened Class Routine Management';
            }
        } elseif (strpos($script, '/practical/') !== false) {
            $module = 'Job / Sessional';
            if ($base === 'add_subject.php' && $method === 'POST') {
                $action = 'CREATE';
                $desc   = 'Added Practical Subject' . crims_activity_safe_snippet($_POST, ['subject_code' => 'Code', 'subject_name' => 'Name']);
            } elseif ($base === 'manage_tasks.php' && $method === 'POST') {
                $act    = (string)($_POST['action'] ?? '');
                $action = ($act === 'add_task') ? 'CREATE' : 'UPDATE';
                $desc   = (($act === 'add_task') ? 'Added Task' : 'Edited Task') . crims_activity_safe_snippet($_POST, ['task_type' => 'Type', 'title' => 'Title']);
            } elseif ($base === 'edit_task.php' && $method === 'POST') {
                $action = 'UPDATE';
                $desc   = 'Updated Practical Task' . $idRef . crims_activity_safe_snippet($_POST, ['title' => 'Title']);
            } elseif ($base === 'delete_subject.php') {
                $action = 'DELETE';
                $desc   = 'Deleted Practical Subject' . $idRef;
            } elseif ($base === 'delete_task.php') {
                $action = 'DELETE';
                $desc   = 'Deleted Practical Task' . $idRef;
            } else {
                $action = 'VIEW';
                $desc   = 'Opened Job / Sessional (' . $base . ')';
            }
        } elseif (strpos($script, '/reports/') !== false) {
            $module = 'Reports';
            $action = (strpos($base, 'pdf') !== false) ? 'EXPORT' : 'VIEW';
            $desc   = ($action === 'EXPORT') ? 'Downloaded Report PDF (' . $base . ')' : 'Opened Reports Page';
        } elseif (strpos($script, '/history/') !== false) {
            $module = in_array($base, ['all_attendance_report.php', 'all_attendance_pdf.php'], true) ? 'Attendance %' : 'Student History';
            if (strpos($base, 'pdf') !== false) {
                $action = 'EXPORT';
                $desc   = 'Downloaded ' . $module . ' PDF (' . $base . ')';
            } elseif ($base === 'send_zero_email.php' && $method === 'POST') {
                $action = 'UPDATE';
                $desc   = 'Triggered Zero Attendance Email Notification';
            } else {
                $action = 'VIEW';
                $desc   = 'Opened ' . $module;
            }
        } elseif (strpos($script, '/student/manage_gpa.php') !== false || $base === 'manage_gpa.php') {
            $module = 'Manage GPA';
            if ($method === 'POST') {
                $action = 'UPDATE';
                $desc   = 'Updated Student GPA' . crims_activity_safe_snippet($_POST, ['student_id' => 'Student ID', 'roll' => 'Roll', 'semester' => 'Semester', 'gpa' => 'GPA']);
            } else {
                $action = 'VIEW';
                $desc   = 'Opened Manage GPA';
            }
        } elseif (strpos($script, '/teachers/') !== false) {
            $module = 'Teacher Management';
            if ($base === 'add.php' && $method === 'POST') {
                $action = 'CREATE';
                $desc   = 'Created Teacher Account' . crims_activity_safe_snippet($_POST, ['full_name' => 'Name', 'username' => 'User']);
            } elseif ($base === 'edit.php' && $method === 'POST') {
                $action = 'UPDATE';
                $desc   = 'Edited Teacher Account' . $idRef . crims_activity_safe_snippet($_POST, ['full_name' => 'Name', 'username' => 'User']);
            } elseif ($base === 'action.php' && $method === 'POST') {
                $act    = (string)($_POST['action'] ?? '');
                $action = ($act === 'delete') ? 'DELETE' : 'UPDATE';
                $desc   = 'Teacher Action (' . $act . ')' . crims_activity_safe_snippet($_POST, ['teacher_id' => 'ID']);
            } else {
                $action = 'VIEW';
                $desc   = 'Opened Teacher Management';
            }
        }

        crims_log_admin_activity($conn, $action, $module, $desc);
    }
}
