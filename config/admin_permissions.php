<?php
/**
 * CRIMS Pro — Centralized Admin Module & Granular Action Permission Guard (Stealth Mode)
 * Existing admins without a row in `admin_access` remain Super Admins automatically.
 * Copyright (c) 2026 MD. MAHATHE HASAN TUHIN. All Rights Reserved.
 */

if (!function_exists('crims_admin_permission_groups')) {
    function crims_admin_permission_groups(): array {
        return [
            'Students' => [
                'students'        => 'View Students & PDF',
                'students_add'    => 'Add Student',
                'students_edit'   => 'Edit Student',
                'students_delete' => 'Delete Student',
            ],
            'Attendance' => [
                'attendance'        => 'Take Attendance & View',
                'attendance_edit'   => 'Edit Attendance',
                'attendance_delete' => 'Delete Attendance',
            ],
            'Notice' => [
                'notice'        => 'View Notices',
                'notice_manage' => 'Add / Edit Notice',
                'notice_delete' => 'Delete Notice',
            ],
            'Routine' => [
                'routine'        => 'View Routine',
                'routine_manage' => 'Add / Edit Routine',
                'routine_delete' => 'Delete Routine',
            ],
            'Job / Sessional' => [
                'practical'        => 'View Job / Sessional',
                'practical_manage' => 'Add / Edit Tasks & Subjects',
                'practical_delete' => 'Delete Tasks & Subjects',
            ],
            'Other Modules' => [
                'reports'            => 'Reports & PDF',
                'student_history'    => 'Student History',
                'attendance_percent' => 'Attendance %',
                'manage_gpa'         => 'Manage GPA',
                'teachers'           => 'Teacher Management',
            ],
        ];
    }
}

if (!function_exists('crims_admin_all_modules')) {
    function crims_admin_all_modules(): array {
        $flat = [];
        foreach (crims_admin_permission_groups() as $items) {
            foreach ($items as $k => $label) {
                $flat[$k] = $label;
            }
        }
        return $flat;
    }
}

if (!function_exists('crims_admin_access_profile')) {
    function crims_admin_access_profile(PDO $conn, int $adminId): array {
        static $cache = [];
        if (isset($cache[$adminId])) {
            return $cache[$adminId];
        }

        $allKeys = array_keys(crims_admin_all_modules());
        $defaultSuper = [
            'is_super_admin' => true,
            'is_active'      => true,
            'permissions'    => $allKeys,
        ];

        try {
            $stmt = $conn->prepare('SELECT is_super_admin, is_active, permissions FROM admin_access WHERE admin_id = ? LIMIT 1');
            $stmt->execute([$adminId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $cache[$adminId] = $defaultSuper;
                return $defaultSuper;
            }
            $isSuper = ((int)$row['is_super_admin'] === 1);
            $isActive = ((int)$row['is_active'] === 1);
            $perms = $isSuper ? $allKeys : json_decode((string)($row['permissions'] ?? '[]'), true);
            if (!is_array($perms)) {
                $perms = [];
            }
            $cache[$adminId] = [
                'is_super_admin' => $isSuper,
                'is_active'      => $isActive,
                'permissions'    => array_values(array_intersect($allKeys, $perms)),
            ];
            return $cache[$adminId];
        } catch (PDOException $e) {
            // If table does not exist yet before migration on live, preserve existing admin access safely
            $cache[$adminId] = $defaultSuper;
            return $defaultSuper;
        }
    }
}

if (!function_exists('crims_admin_is_super')) {
    function crims_admin_is_super(): bool {
        return !empty($GLOBALS['_crims_admin_access']['is_super_admin']);
    }
}

if (!function_exists('crims_admin_can')) {
    function crims_admin_can(string $module): bool {
        if (crims_admin_is_super()) {
            return true;
        }
        $perms = $GLOBALS['_crims_admin_access']['permissions'] ?? [];
        return in_array($module, $perms, true);
    }
}

if (!function_exists('crims_detect_admin_route_module')) {
    function crims_detect_admin_route_module(string $scriptPath): ?string {
        $norm = str_replace('\\', '/', strtolower($scriptPath));
        $base = basename($norm);

        if (strpos($norm, '/admin/manage_admins.php') !== false || $base === 'manage_admins.php'
            || strpos($norm, '/admin/activity_log.php') !== false || $base === 'activity_log.php'
            || strpos($norm, '/admin/ai_analytics.php') !== false || $base === 'ai_analytics.php') {
            return '__super_only__';
        }
        if (strpos($norm, '/admin/') !== false) {
            return null; // dashboard.php is accessible to all active admins
        }

        // Students (Granular)
        if (strpos($norm, '/students/') !== false) {
            if ($base === 'add.php')     return 'students_add';
            if ($base === 'edit.php')    return 'students_edit';
            if ($base === 'promote.php') return '__super_only__';
            if ($base === 'delete.php')  return 'students_delete';
            return 'students';
        }

        // Attendance (Granular)
        if (strpos($norm, '/attendance/') !== false) {
            if ($base === 'edit.php')   return 'attendance_edit';
            if ($base === 'delete.php') return 'attendance_delete';
            return 'attendance';
        }

        // Notice (Granular)
        if (strpos($norm, '/notice/') !== false) {
            if (in_array($base, ['add.php', 'save.php', 'edit.php', 'update.php'], true)) return 'notice_manage';
            if ($base === 'delete.php') return 'notice_delete';
            return 'notice';
        }

        // Routine (Granular)
        if (strpos($norm, '/routine/') !== false) {
            if (in_array($base, ['add_routine.php', 'edit_routine.php'], true)) return 'routine_manage';
            if ($base === 'delete_routine.php') return 'routine_delete';
            return 'routine';
        }

        // Practical / Job & Sessional (Granular)
        if (strpos($norm, '/practical/') !== false) {
            if (in_array($base, ['add_subject.php', 'edit_task.php'], true)) return 'practical_manage';
            if (in_array($base, ['delete_subject.php', 'delete_task.php'], true)) return 'practical_delete';
            return 'practical';
        }

        if (strpos($norm, '/reports/') !== false) {
            return 'reports';
        }
        if (strpos($norm, '/teachers/') !== false) {
            return 'teachers';
        }
        if (strpos($norm, '/student/manage_gpa.php') !== false || $base === 'manage_gpa.php') {
            return 'manage_gpa';
        }
        if (strpos($norm, '/history/') !== false) {
            if (in_array($base, ['all_attendance_report.php', 'all_attendance_pdf.php'], true)) {
                return 'attendance_percent';
            }
            return 'student_history';
        }
        return null;
    }
}

if (!function_exists('crims_enforce_admin_route_permission')) {
    function crims_enforce_admin_route_permission(PDO $conn): void {
        if (empty($_SESSION['admin_id'])) {
            return;
        }
        $profile = crims_admin_access_profile($conn, (int)$_SESSION['admin_id']);
        $GLOBALS['_crims_admin_access'] = $profile;

        if (!$profile['is_active']) {
            unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['auth_role']);
            header('Location: ../auth/login.php');
            exit();
        }

        $script = $_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? '';
        $required = crims_detect_admin_route_module($script);
        if ($required === null) {
            return;
        }

        if ($required === '__super_only__' && !$profile['is_super_admin']) {
            crims_log_security('restricted_admin_super_attempt', ['script' => $script]);
            header('Location: ../admin/dashboard.php');
            exit();
        }

        if ($required !== '__super_only__' && !crims_admin_can($required)) {
            crims_log_security('restricted_admin_module_blocked', ['module' => $required, 'script' => $script]);
            header('Location: ../admin/dashboard.php');
            exit();
        }
    }
}
