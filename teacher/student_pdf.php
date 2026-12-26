<?php
ob_start();
require_once("../config/teacher_session.php");
require_once("../library/fpdf/fpdf.php");

date_default_timezone_set("Asia/Dhaka");

$studentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($studentId <= 0) {
    ob_end_clean();
    die("Invalid Request");
}

$stStmt = $conn->prepare("SELECT * FROM students WHERE id = ? LIMIT 1");
$stStmt->execute([$studentId]);
$student = $stStmt->fetch(PDO::FETCH_ASSOC);
if (!$student) {
    ob_end_clean();
    die("Student Not Found.");
}

$filter = crims_teacher_subject_filter_sql($conn, $currentTeacher, 'sess');
$histStmt = $conn->prepare("
    SELECT sess.class_date, sess.class_time, sess.course_code, sess.course_name, sess.teacher_name, ad.status
    FROM attendance_details ad
    INNER JOIN attendance_sessions sess ON sess.id = ad.session_id
    WHERE ad.student_id = ? AND {$filter['sql']}
    ORDER BY sess.class_date DESC, sess.id DESC
");
$histStmt->execute(array_merge([$studentId], $filter['params']));
$history = $histStmt->fetchAll(PDO::FETCH_ASSOC);

$totalClasses = count($history);
$totalPresent = 0;
foreach ($history as $h) {
    if ($h['status'] === 'Present') { $totalPresent++; }
}
$totalAbsent = $totalClasses - $totalPresent;
$attPercent = $totalClasses > 0 ? round(($totalPresent / $totalClasses) * 100, 1) : 0;

$sem = trim((string)($student['semester'] ?? ''));
if ($sem !== '' && stripos($sem, 'semester') === false) { $sem .= ' Semester'; }

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 18);
$pdf->SetTitle("Student Attendance Report - " . $student['roll']);
$pdf->SetAuthor("CRIMS");

// Header
$logo = "../assets/images/dgpi_logo.png";
$pdf->SetFillColor(13, 71, 161);
$pdf->Rect(0, 0, 210, 38, 'F');
$pdf->SetTextColor(255, 255, 255);
if (file_exists($logo)) { $pdf->Image($logo, 12, 7, 20); }
$pdf->SetXY(0, 7);
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(210, 7, 'Dhaka Government Polytechnic Institute', 0, 1, 'C');
$pdf->SetX(0);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(210, 5.5, 'Tejgaon, Dhaka-1208', 0, 1, 'C');
$pdf->SetX(0);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(210, 6, 'Department of Computer Science and Technology (CST)', 0, 1, 'C');
$pdf->SetX(0);
$pdf->SetFont('Arial', '', 9.5);
$pdf->Cell(210, 5.5, 'Student Individual Information & Attendance Report', 0, 1, 'C');
$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(9);

// Student Information Grid
$pdf->SetFillColor(240, 248, 255);
$infoRows = [
    ['Full Name', $student['full_name'] ?? 'N/A', 'Roll Number', $student['roll'] ?? 'N/A'],
    ['Registration', $student['registration'] ?: 'N/A', 'Semester', $sem ?: 'N/A'],
    ['Group', $student['section'] ?: 'N/A', 'Shift', $student['shift'] ?: 'N/A'],
    ['Session', $student['session'] ?: 'N/A', 'Phone', $student['phone'] ?: 'N/A'],
    ['Email', $student['email'] ?: 'N/A', 'Blood Group', $student['blood_group'] ?: 'N/A'],
];
foreach ($infoRows as $r) {
    $pdf->SetFont('Arial', 'B', 9.5);
    $pdf->Cell(32, 8, $r[0], 1, 0, 'L', true);
    $pdf->SetFont('Arial', '', 9.5);
    $pdf->Cell(63, 8, $r[1], 1, 0, 'L');
    $pdf->SetFont('Arial', 'B', 9.5);
    $pdf->Cell(32, 8, $r[2], 1, 0, 'L', true);
    $pdf->SetFont('Arial', '', 9.5);
    $pdf->Cell(63, 8, $r[3], 1, 1, 'L');
}

$pdf->Ln(5);

// Summary Boxes
$pdf->SetFillColor(230, 240, 255);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(47.5, 8, 'Total Classes: ' . $totalClasses, 1, 0, 'C', true);
$pdf->SetTextColor(25, 135, 84);
$pdf->Cell(47.5, 8, 'Present: ' . $totalPresent, 1, 0, 'C', true);
$pdf->SetTextColor(220, 53, 69);
$pdf->Cell(47.5, 8, 'Absent: ' . $totalAbsent, 1, 0, 'C', true);
$pdf->SetTextColor(13, 71, 161);
$pdf->Cell(47.5, 8, 'Attendance: ' . $attPercent . '%', 1, 1, 'C', true);
$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(6);

// Attendance History Table
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(190, 8, 'Date-Wise Attendance History', 0, 1, 'C');

$pdf->SetFillColor(25, 135, 84);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 9.5);
$pdf->Cell(12, 9, 'SL', 1, 0, 'C', true);
$pdf->Cell(26, 9, 'Date', 1, 0, 'C', true);
$pdf->Cell(24, 9, 'Code', 1, 0, 'C', true);
$pdf->Cell(68, 9, 'Subject Name', 1, 0, 'C', true);
$pdf->Cell(36, 9, 'Teacher', 1, 0, 'C', true);
$pdf->Cell(24, 9, 'Status', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 9);

if (!empty($history)) {
    $sl = 1;
    $fill = false;
    foreach ($history as $h) {
        $pdf->SetFillColor($fill ? 248 : 255, $fill ? 249 : 255, $fill ? 250 : 255);
        $pdf->Cell(12, 8, $sl++, 1, 0, 'C', true);
        $pdf->Cell(26, 8, date('d-m-Y', strtotime($h['class_date'])), 1, 0, 'C', true);
        $pdf->Cell(24, 8, $h['course_code'], 1, 0, 'C', true);
        $pdf->Cell(68, 8, substr((string)$h['course_name'], 0, 36), 1, 0, 'L', true);
        $pdf->Cell(36, 8, substr((string)$h['teacher_name'], 0, 18), 1, 0, 'L', true);
        if ($h['status'] === 'Present') { $pdf->SetTextColor(25, 135, 84); } else { $pdf->SetTextColor(220, 53, 69); }
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(24, 8, $h['status'], 1, 1, 'C', true);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('Arial', '', 9);
        $fill = !$fill;
    }
} else {
    $pdf->Cell(190, 9, 'No attendance history found for this student.', 1, 1, 'C');
}

$pdf->Ln(10);
$pdf->SetFont('Arial', 'I', 8.5);
$pdf->SetTextColor(120, 120, 120);
$pdf->Cell(190, 6, 'Generated by CRIMS | Dhaka Government Polytechnic Institute | ' . date('d M Y, h:i A'), 0, 1, 'C');

ob_end_clean();
$pdf->Output('D', 'Student_Attendance_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', (string)$student['roll']) . '.pdf');
exit();
