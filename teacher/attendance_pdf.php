<?php
ob_start();
require_once("../config/teacher_session.php");
require_once("../library/fpdf/fpdf.php");

date_default_timezone_set("Asia/Dhaka");

$session_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($session_id <= 0) {
    ob_end_clean();
    die("Invalid Request");
}

$stmt = $conn->prepare("SELECT * FROM attendance_sessions WHERE id = ? LIMIT 1");
$stmt->execute([$session_id]);
$session = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$session) {
    ob_end_clean();
    die("Attendance Record Not Found.");
}

// Strict Server-Side Subject Permission Check (Teacher: assigned only, CI MAM / All: all subjects)
if (!crims_teacher_can_access_subject($conn, $currentTeacher, (string)$session['course_code'], (string)$session['course_name'])) {
    ob_end_clean();
    crims_teacher_access_denied('You do not have permission to download this attendance PDF.');
}

$stmt = $conn->prepare("
    SELECT students.roll, students.full_name, attendance_details.status
    FROM attendance_details
    INNER JOIN students ON students.id = attendance_details.student_id
    WHERE attendance_details.session_id = ?
    ORDER BY CAST(students.roll AS UNSIGNED) ASC
");
$stmt->execute([$session_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_students = count($students);
$total_present = 0;
foreach ($students as $st) {
    if ($st['status'] === 'Present') { $total_present++; }
}
$total_absent = $total_students - $total_present;
$percentage = ($total_students > 0) ? round(($total_present / $total_students) * 100, 1) : 0;

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 20);
$pdf->SetTitle("Attendance Report");
$pdf->SetAuthor("CRIMS");

// Header (Matches CRIMS Admin PDF Design)
$logo = "../assets/images/dgpi_logo.png";
$pdf->SetFillColor(13, 71, 161);
$pdf->Rect(0, 0, 210, 40, 'F');
$pdf->SetTextColor(255, 255, 255);
if (file_exists($logo)) {
    $pdf->Image($logo, 12, 8, 20);
}
$pdf->SetXY(0, 8);
$pdf->SetFont('Arial', 'B', 17);
$pdf->Cell(210, 8, 'Dhaka Government Polytechnic Institute', 0, 1, 'C');
$pdf->SetX(0);
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(210, 6, 'Tejgaon, Dhaka-1208', 0, 1, 'C');
$pdf->SetX(0);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(210, 6, 'Department of Computer Science and Technology (CST)', 0, 1, 'C');
$pdf->SetX(0);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(210, 6, 'Class Record & Information Management System (CRIMS)', 0, 1, 'C');
$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(10);

$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(190, 10, 'Attendance Report', 0, 1, 'C');
$pdf->Ln(2);

$pdf->SetFillColor(240, 248, 255);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 9, 'Subject Name', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(65, 9, $session['course_name'] ?? '', 1, 0, 'L');
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 9, 'Subject Code', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(65, 9, $session['course_code'] ?? '', 1, 1, 'L');

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 9, 'Teacher', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(160, 9, $session['teacher_name'] ?? '', 1, 1, 'L');

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 9, 'Department', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(65, 9, $session['department'] ?? 'Computer Science and Technology', 1, 0, 'L');
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 9, 'Semester', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(65, 9, $session['semester'] ?? '', 1, 1, 'L');

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 9, 'Group / Sec', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(65, 9, $session['section'] ?? '-', 1, 0, 'L');
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 9, 'Shift', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(65, 9, $session['shift'] ?? '-', 1, 1, 'L');

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 9, 'Date', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(65, 9, isset($session['class_date']) ? date("d-m-Y", strtotime($session['class_date'])) : '', 1, 0, 'L');
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 9, 'Time', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(65, 9, isset($session['class_time']) ? date("h:i A", strtotime($session['class_time'])) : '', 1, 1, 'L');

$pdf->Ln(8);

$pdf->SetFont('Arial', 'B', 13);
$pdf->Cell(190, 8, 'Student Attendance Sheet', 0, 1, 'C');

$pdf->SetFillColor(25, 135, 84);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(15, 10, 'SL', 1, 0, 'C', true);
$pdf->Cell(35, 10, 'Roll', 1, 0, 'C', true);
$pdf->Cell(110, 10, 'Student Name', 1, 0, 'C', true);
$pdf->Cell(30, 10, 'Status', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 10);

$sl = 1;
$fill = false;
foreach ($students as $row) {
    $pdf->SetFillColor($fill ? 248 : 255, $fill ? 249 : 255, $fill ? 250 : 255);
    $pdf->Cell(15, 9, $sl++, 1, 0, 'C', true);
    $pdf->Cell(35, 9, $row['roll'], 1, 0, 'C', true);
    $pdf->Cell(110, 9, $row['full_name'], 1, 0, 'L', true);
    if ($row['status'] === 'Present') {
        $pdf->SetTextColor(25, 135, 84);
    } else {
        $pdf->SetTextColor(220, 53, 69);
    }
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(30, 9, $row['status'], 1, 1, 'C', true);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('Arial', '', 10);
    $fill = !$fill;
}

// Summary including Attendance Percentage
$pdf->Ln(8);
$pdf->SetFillColor(230, 240, 255);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(60, 9, 'Total Students', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(35, 9, $total_students, 1, 1, 'C');

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(60, 9, 'Total Present', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(35, 9, $total_present, 1, 1, 'C');

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(60, 9, 'Total Absent', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(35, 9, $total_absent, 1, 1, 'C');

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(60, 9, 'Attendance Percentage', 1, 0, 'L', true);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(35, 9, $percentage . '%', 1, 1, 'C');

$pdf->Ln(18);
$pdf->SetDrawColor(120, 120, 120);
$pdf->Line(140, $pdf->GetY(), 190, $pdf->GetY());
$pdf->Ln(3);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(140);
$pdf->Cell(50, 8, 'Teacher Signature', 0, 1, 'C');

$pdf->Ln(8);
$pdf->SetFont('Arial', 'I', 9);
$pdf->SetTextColor(120, 120, 120);
$pdf->Cell(190, 6, 'Generated by CRIMS | Dhaka Government Polytechnic Institute', 0, 1, 'C');

$safeCourse = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string)($session['course_code'] ?: 'Course'));
$classDate = isset($session['class_date']) ? date("d-m-Y", strtotime($session['class_date'])) : date('d-m-Y');
$fileName = "CRIMS_" . $safeCourse . "_Attendance_" . $classDate . ".pdf";

ob_end_clean();
$pdf->Output('D', $fileName);
exit();
