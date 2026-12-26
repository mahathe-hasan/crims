<?php
ob_start();
require_once("../config/teacher_session.php");
require_once("../library/fpdf/fpdf.php");

date_default_timezone_set("Asia/Dhaka");

$month = trim((string)($_GET['month'] ?? date('Y-m')));
$courseCode = trim((string)($_GET['course_code'] ?? ''));

if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

if ($courseCode !== '' && !crims_teacher_can_access_subject($conn, $currentTeacher, $courseCode)) {
    ob_end_clean();
    crims_teacher_access_denied('You do not have permission to download this subject sheet.');
}

$filter = crims_teacher_subject_filter_sql($conn, $currentTeacher, 's');
$where = ["DATE_FORMAT(s.class_date, '%Y-%m') = ?", $filter['sql']];
$params = array_merge([$month], $filter['params']);

if ($courseCode !== '') {
    $where[] = "TRIM(s.course_code) = ?";
    $params[] = $courseCode;
}

$sessStmt = $conn->prepare("
    SELECT s.id, s.class_date, s.course_code, s.course_name, s.semester, s.section, s.teacher_name
    FROM attendance_sessions s
    WHERE " . implode(' AND ', $where) . "
    ORDER BY s.class_date ASC, s.id ASC
");
$sessStmt->execute($params);
$sessions = $sessStmt->fetchAll(PDO::FETCH_ASSOC);

$students = $conn->query("SELECT id, roll, full_name FROM students ORDER BY CAST(roll AS UNSIGNED) ASC")->fetchAll(PDO::FETCH_ASSOC);

// Build matrix: $matrix[student_id][session_id] = 'P' | 'A'
$matrix = [];
if (!empty($sessions)) {
    $sessIds = array_map(fn($r) => (int)$r['id'], $sessions);
    $ph = implode(',', array_fill(0, count($sessIds), '?'));
    $detStmt = $conn->prepare("SELECT session_id, student_id, status FROM attendance_details WHERE session_id IN ({$ph})");
    $detStmt->execute($sessIds);
    foreach ($detStmt->fetchAll(PDO::FETCH_ASSOC) as $d) {
        $matrix[(int)$d['student_id']][(int)$d['session_id']] = ($d['status'] === 'Present') ? 'P' : 'A';
    }
}

$monthLabel = date('F Y', strtotime($month . '-01'));
$subjectLabel = 'All Accessible Subjects';
if ($courseCode !== '') {
    $subjectLabel = $courseCode;
    if (!empty($sessions[0]['course_name'])) {
        $subjectLabel .= ' - ' . $sessions[0]['course_name'];
    }
}

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->SetAutoPageBreak(true, 12);
$pdf->AddPage();
$pdf->SetTitle("Monthly Attendance Register - " . $monthLabel);
$pdf->SetAuthor("CRIMS");

// Header
$logo = "../assets/images/dgpi_logo.png";
$pdf->SetFillColor(13, 71, 161);
$pdf->Rect(0, 0, 297, 32, 'F');
$pdf->SetTextColor(255, 255, 255);
if (file_exists($logo)) { $pdf->Image($logo, 12, 5, 18); }
$pdf->SetXY(0, 5);
$pdf->SetFont('Arial', 'B', 15);
$pdf->Cell(297, 7, 'Dhaka Government Polytechnic Institute - CST Department', 0, 1, 'C');
$pdf->SetX(0);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(297, 6, 'Monthly Attendance Register Sheet (' . $monthLabel . ')', 0, 1, 'C');
$pdf->SetX(0);
$pdf->SetFont('Arial', '', 9.5);
$pdf->Cell(297, 5, 'Subject: ' . $subjectLabel . '   |   Total Classes: ' . count($sessions), 0, 1, 'C');
$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(8);

if (empty($sessions)) {
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(277, 14, 'No attendance classes recorded for ' . $monthLabel . '.', 1, 1, 'C');
} else {
    // Limit to 22 date columns per page width cleanly (277mm usable)
    $displaySessions = array_slice($sessions, 0, 22);
    $numCols = count($displaySessions);
    $rollW = 20;
    $nameW = 54;
    $statW = 36; // T(11) + P(11) + %(14)
    $dateW = max(7.5, min(14, (277 - $rollW - $nameW - $statW) / max(1, $numCols)));

    // Header Row
    $pdf->SetFillColor(25, 135, 84);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell($rollW, 9, 'Roll', 1, 0, 'C', true);
    $pdf->Cell($nameW, 9, 'Student Name', 1, 0, 'L', true);
    foreach ($displaySessions as $ds) {
        $pdf->Cell($dateW, 9, date('d', strtotime($ds['class_date'])), 1, 0, 'C', true);
    }
    $pdf->Cell(11, 9, 'Tot', 1, 0, 'C', true);
    $pdf->Cell(11, 9, 'Pre', 1, 0, 'C', true);
    $pdf->Cell(14, 9, '%', 1, 1, 'C', true);

    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('Arial', '', 8);
    $fill = false;

    foreach ($students as $st) {
        $sid = (int)$st['id'];
        $pdf->SetFillColor($fill ? 248 : 255, $fill ? 249 : 255, $fill ? 250 : 255);
        $pdf->Cell($rollW, 7.5, $st['roll'], 1, 0, 'C', true);
        $pdf->Cell($nameW, 7.5, substr((string)$st['full_name'], 0, 27), 1, 0, 'L', true);

        $tot = 0;
        $pre = 0;
        foreach ($displaySessions as $ds) {
            $mark = $matrix[$sid][(int)$ds['id']] ?? '-';
            if ($mark === 'P') {
                $tot++; $pre++;
                $pdf->SetTextColor(25, 135, 84);
                $pdf->SetFont('Arial', 'B', 8);
            } elseif ($mark === 'A') {
                $tot++;
                $pdf->SetTextColor(220, 53, 69);
                $pdf->SetFont('Arial', 'B', 8);
            } else {
                $pdf->SetTextColor(130, 130, 130);
                $pdf->SetFont('Arial', '', 8);
            }
            $pdf->Cell($dateW, 7.5, $mark, 1, 0, 'C', true);
        }

        $pct = $tot > 0 ? round(($pre / $tot) * 100) : 0;
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell(11, 7.5, $tot, 1, 0, 'C', true);
        $pdf->Cell(11, 7.5, $pre, 1, 0, 'C', true);
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell(14, 7.5, $pct . '%', 1, 1, 'C', true);
        $pdf->SetFont('Arial', '', 8);
        $fill = !$fill;
    }
}

$pdf->Ln(6);
$pdf->SetFont('Arial', 'I', 8.5);
$pdf->SetTextColor(120, 120, 120);
$pdf->Cell(277, 5, 'Generated by CRIMS | Dhaka Government Polytechnic Institute | ' . date('d M Y, h:i A'), 0, 1, 'C');

ob_end_clean();
$safeSub = preg_replace('/[^A-Za-z0-9_\-]/', '_', $courseCode ?: 'All');
$pdf->Output('D', 'Monthly_Attendance_Sheet_' . $safeSub . '_' . $month . '.pdf');
exit();
