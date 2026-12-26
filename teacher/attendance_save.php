<?php
require_once("../config/teacher_session.php");
crims_require_teacher_write($currentTeacher);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: attendance.php");
    exit();
}

crims_require_csrf();

$department  = trim((string)($_POST['department'] ?? 'Computer Science and Technology'));
$semester    = trim((string)($_POST['semester'] ?? ''));
$section     = trim((string)($_POST['section'] ?? ''));
$shift       = trim((string)($_POST['shift'] ?? ''));
$course_code = trim((string)($_POST['course_code'] ?? ''));
$course_name = trim((string)($_POST['course_name'] ?? ''));
$teacher     = (string)$currentTeacher['full_name'];
$class_date  = trim((string)($_POST['class_date'] ?? date('Y-m-d')));
$class_time  = trim((string)($_POST['class_time'] ?? date('H:i')));
$presentRaw  = $_POST['present'] ?? [];

if ($semester === '' || $course_code === '' || !crims_validate_date($class_date)) {
    die("Invalid attendance submission.");
}

// Strict Server-Side Subject Permission Verification
if (!crims_teacher_can_access_subject($conn, $currentTeacher, $course_code, $course_name)) {
    crims_teacher_access_denied('You do not have permission to take attendance for this subject.');
}

// Resolve official subject name if missing
if ($course_name === '') {
    $subStmt = $conn->prepare("SELECT subject_name FROM subjects WHERE TRIM(subject_code) = ? LIMIT 1");
    $subStmt->execute([$course_code]);
    $course_name = (string)($subStmt->fetchColumn() ?: $course_code);
}

$presentIds = [];
foreach ($presentRaw as $pid) {
    $pid = (int)$pid;
    if ($pid > 0) { $presentIds[$pid] = true; }
}

// Duplicate Check (shared with Admin attendance_sessions)
$check = $conn->prepare("
    SELECT id FROM attendance_sessions
    WHERE class_date = ? AND semester = ? AND course_code = ? AND class_time = ?
");
$check->execute([$class_date, $semester, $course_code, $class_time]);
if ($check->rowCount() > 0) {
    header("Location: attendance_history.php?duplicate=1");
    exit();
}

try {
    $conn->beginTransaction();

    $sessionStmt = $conn->prepare("
        INSERT INTO attendance_sessions
        (department, semester, section, shift, course_name, course_code, teacher_name, class_date, class_time)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $sessionStmt->execute([
        $department, $semester, $section, $shift, $course_name, $course_code, $teacher, $class_date, $class_time
    ]);
    $session_id = (int)$conn->lastInsertId();

    $semShort = trim(str_ireplace('Semester', '', $semester));
    $stSql = "SELECT id FROM students WHERE (semester = ? OR semester = ?)";
    $stParams = [$semester, $semShort];
    if ($section !== '') {
        $stSql .= " AND (section = ? OR section IS NULL OR section = '')";
        $stParams[] = $section;
    }
    if ($shift !== '') {
        $stSql .= " AND (shift = ? OR shift IS NULL OR shift = '')";
        $stParams[] = $shift;
    }
    $stSql .= " ORDER BY CAST(roll AS UNSIGNED) ASC";
    $studentsStmt = $conn->prepare($stSql);
    $studentsStmt->execute($stParams);
    $students = $studentsStmt->fetchAll(PDO::FETCH_ASSOC);

    $saveDetail = $conn->prepare("INSERT INTO attendance_details (session_id, student_id, status) VALUES (?, ?, ?)");
    foreach ($students as $st) {
        $sid = (int)$st['id'];
        $status = isset($presentIds[$sid]) ? 'Present' : 'Absent';
        $saveDetail->execute([$session_id, $sid, $status]);
    }

    $conn->commit();
    header("Location: attendance_history.php?success=1");
    exit();
} catch (Exception $e) {
    if ($conn->inTransaction()) { $conn->rollBack(); }
    error_log("Teacher Attendance Save Failed: " . $e->getMessage());
    die("Attendance Save Failed. Please try again.");
}
