<?php
/**
 * CRIMS Pro — Centralized Teacher & CI MAM Session & Permission Guard
 */
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/database.php';

if (!function_exists('crims_teacher_access_denied')) {
    function crims_teacher_access_denied(string $message = 'You do not have permission to access or perform this action.'): void {
        crims_log_security('teacher_access_denied', ['reason' => $message]);
        http_response_code(403);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Access Denied | CRIMS</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
        </head>
        <body class="bg-dark text-white d-flex align-items-center justify-content-center" style="min-height: 100vh;">
            <div class="card bg-secondary bg-opacity-10 border border-danger border-opacity-50 text-center p-4 shadow-lg" style="max-width: 460px; border-radius: 16px;">
                <div class="text-danger mb-3"><i class="fa-solid fa-shield-halved fa-3x"></i></div>
                <h4 class="fw-bold text-white mb-2">403 — Access Denied</h4>
                <p class="text-white-50 mb-4"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                <a href="dashboard.php" class="btn btn-primary rounded-pill px-4">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard
                </a>
            </div>
        </body>
        </html>
        <?php
        exit();
    }
}

if (!function_exists('crims_require_teacher')) {
    /**
     * Authenticates Teacher/CI MAM session against the database on every request.
     * Returns the fresh teacher row from `teachers`.
     */
    function crims_require_teacher(PDO $conn, string $loginRedirect = 'login.php'): array {
        crims_send_security_headers();
        crims_start_session();

        $validSession = isset($_SESSION['teacher_id'])
            && is_numeric($_SESSION['teacher_id'])
            && (int)$_SESSION['teacher_id'] > 0
            && ($_SESSION['auth_role'] ?? '') === 'teacher'
            && !isset($_SESSION['admin_id'])
            && !isset($_SESSION['student_portal_id']);

        if (!$validSession) {
            header('Location: ' . $loginRedirect);
            exit();
        }

        try {
            $stmt = $conn->prepare('SELECT id, full_name, designation, employee_id, mobile, email, username, photo, access_type, is_active FROM teachers WHERE id = ? LIMIT 1');
            $stmt->execute([(int)$_SESSION['teacher_id']]);
            $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Teacher auth DB error: ' . $e->getMessage());
            http_response_code(503);
            die('Service temporarily unavailable.');
        }

        if (!$teacher || (int)$teacher['is_active'] !== 1) {
            unset($_SESSION['teacher_id'], $_SESSION['teacher_name'], $_SESSION['teacher_access_type'], $_SESSION['auth_role']);
            header('Location: ' . $loginRedirect . '?disabled=1');
            exit();
        }

        $_SESSION['teacher_name'] = $teacher['full_name'];
        $_SESSION['teacher_access_type'] = $teacher['access_type'];

        crims_enforce_rate_limit('teacher_req', 180, 60);
        return $teacher;
    }
}

if (!function_exists('crims_teacher_is_ci_mam')) {
    function crims_teacher_is_ci_mam(array $teacher): bool {
        return ($teacher['access_type'] ?? '') === 'ci_mam';
    }
}

if (!function_exists('crims_teacher_has_all_subjects')) {
    function crims_teacher_has_all_subjects(array $teacher): bool {
        return in_array($teacher['access_type'] ?? '', ['all', 'ci_mam'], true);
    }
}

if (!function_exists('crims_teacher_can_write')) {
    function crims_teacher_can_write(array $teacher): bool {
        return in_array($teacher['access_type'] ?? '', ['single', 'multiple', 'all'], true);
    }
}

if (!function_exists('crims_require_teacher_write')) {
    function crims_require_teacher_write(array $teacher): void {
        if (!crims_teacher_can_write($teacher)) {
            crims_teacher_access_denied('CI MAM accounts have Read-Only monitoring access. Taking, editing, or deleting attendance is not permitted.');
        }
    }
}

if (!function_exists('crims_teacher_assigned_subjects')) {
    /**
     * Returns list of subjects accessible to this teacher/CI MAM.
     */
    function crims_teacher_assigned_subjects(PDO $conn, array $teacher): array {
        if (crims_teacher_has_all_subjects($teacher)) {
            $stmt = $conn->query('SELECT id, subject_code, subject_name FROM subjects ORDER BY subject_code ASC, subject_name ASC');
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        }
        $stmt = $conn->prepare('
            SELECT s.id, s.subject_code, s.subject_name
            FROM teacher_subjects ts
            INNER JOIN subjects s ON s.id = ts.subject_id
            WHERE ts.teacher_id = ?
            ORDER BY s.subject_code ASC, s.subject_name ASC
        ');
        $stmt->execute([(int)$teacher['id']]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('crims_teacher_subject_filter_sql')) {
    /**
     * Builds a safe parameterized SQL WHERE fragment for `attendance_sessions`
     * matching assigned subject codes (or names) for single/multiple teachers.
     * Returns ['sql' => string, 'params' => array].
     */
    function crims_teacher_subject_filter_sql(PDO $conn, array $teacher, string $alias = 'attendance_sessions'): array {
        if (crims_teacher_has_all_subjects($teacher)) {
            return ['sql' => '1=1', 'params' => []];
        }
        $subjects = crims_teacher_assigned_subjects($conn, $teacher);
        if (empty($subjects)) {
            return ['sql' => '1=0', 'params' => []];
        }
        $codes = [];
        $names = [];
        foreach ($subjects as $s) {
            $c = trim((string)$s['subject_code']);
            $n = trim((string)$s['subject_name']);
            if ($c !== '') { $codes[] = $c; }
            if ($n !== '') { $names[] = $n; }
        }
        $parts = [];
        $params = [];
        if (!empty($codes)) {
            $ph = implode(',', array_fill(0, count($codes), '?'));
            $parts[] = "TRIM({$alias}.course_code) IN ({$ph})";
            $params = array_merge($params, $codes);
        }
        if (!empty($names)) {
            $ph = implode(',', array_fill(0, count($names), '?'));
            $parts[] = "TRIM({$alias}.course_name) IN ({$ph})";
            $params = array_merge($params, $names);
        }
        if (empty($parts)) {
            return ['sql' => '1=0', 'params' => []];
        }
        return ['sql' => '(' . implode(' OR ', $parts) . ')', 'params' => $params];
    }
}

if (!function_exists('crims_teacher_can_access_subject')) {
    function crims_teacher_can_access_subject(PDO $conn, array $teacher, string $courseCode, string $courseName = ''): bool {
        if (crims_teacher_has_all_subjects($teacher)) {
            return true;
        }
        $subjects = crims_teacher_assigned_subjects($conn, $teacher);
        $codeNorm = strtolower(trim($courseCode));
        $nameNorm = strtolower(trim($courseName));
        foreach ($subjects as $s) {
            if ($codeNorm !== '' && strtolower(trim((string)$s['subject_code'])) === $codeNorm) {
                return true;
            }
            if ($nameNorm !== '' && strtolower(trim((string)$s['subject_name'])) === $nameNorm) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('crims_teacher_access_label')) {
    function crims_teacher_access_label(string $type): string {
        switch ($type) {
            case 'single':   return 'Single Subject';
            case 'multiple': return 'Multiple Subjects';
            case 'all':      return 'All Subjects';
            case 'ci_mam':   return 'Academic Monitor (View-Only)';
            default:         return ucfirst($type);
        }
    }
}

$currentTeacher = crims_require_teacher($conn, 'login.php');
