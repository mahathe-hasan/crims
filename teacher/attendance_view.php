<?php
require_once("../config/teacher_session.php");

$isCiMam = crims_teacher_is_ci_mam($currentTeacher);
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: attendance_history.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM attendance_sessions WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$info = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$info) {
    header("Location: attendance_history.php");
    exit();
}

// Strict Server-Side Subject Permission Check (blocks URL tampering)
if (!crims_teacher_can_access_subject($conn, $currentTeacher, (string)$info['course_code'], (string)$info['course_name'])) {
    crims_teacher_access_denied('You do not have permission to view attendance for this subject.');
}

$detStmt = $conn->prepare("
    SELECT students.roll, students.full_name, attendance_details.status
    FROM attendance_details
    INNER JOIN students ON students.id = attendance_details.student_id
    WHERE attendance_details.session_id = ?
    ORDER BY CAST(students.roll AS UNSIGNED) ASC
");
$detStmt->execute([$id]);
$attendance = $detStmt->fetchAll(PDO::FETCH_ASSOC);

$present = 0;
$absent  = 0;
foreach ($attendance as $row) {
    if ($row['status'] === 'Present') { $present++; } else { $absent++; }
}
$total = count($attendance);
$percent = $total > 0 ? round(($present / $total) * 100, 1) : 0;

include("includes/header.php");
?>

<div class="container-fluid px-2 px-md-3">
    <div class="card border-0 shadow-sm rounded-4 bg-dark text-white mb-4">
        <div class="card-header bg-primary text-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0 fw-bold"><i class="fa-solid fa-eye me-2"></i>Attendance Session Details</h5>
            <div class="d-flex gap-2">
                <a href="attendance_history.php" class="btn btn-sm btn-light"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
                <?php if (!$isCiMam): ?>
                    <a href="attendance_edit.php?id=<?= $id ?>" class="btn btn-sm btn-warning text-dark fw-bold"><i class="fa-solid fa-pen-to-square me-1"></i>Edit</a>
                <?php endif; ?>
                <a href="attendance_pdf.php?id=<?= $id ?>" class="btn btn-sm btn-danger fw-bold"><i class="fa-solid fa-file-pdf me-1"></i>Download PDF</a>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="row g-3 mb-4 small">
                <div class="col-md-4"><strong>Course:</strong> <span class="text-info"><?= htmlspecialchars($info['course_name']) ?> (<?= htmlspecialchars($info['course_code']) ?>)</span></div>
                <div class="col-md-4"><strong>Semester:</strong> <?= htmlspecialchars((stripos((string)$info['semester'], 'semester') !== false) ? $info['semester'] : ($info['semester'] . ' Semester')) ?> • <strong>Group:</strong> <?= htmlspecialchars($info['section'] ?: '-') ?> (<?= htmlspecialchars($info['shift'] ?: '-') ?>)</div>
                <div class="col-md-4"><strong>Date & Time:</strong> <?= date('d M Y', strtotime($info['class_date'])) ?> • <?= date('h:i A', strtotime($info['class_time'])) ?></div>
                <div class="col-md-4"><strong>Teacher:</strong> <?= htmlspecialchars($info['teacher_name']) ?></div>
                <div class="col-md-8"><strong>Department:</strong> <?= htmlspecialchars($info['department'] ?: 'Computer Science and Technology') ?></div>
            </div>

            <div class="row g-3 mb-4 text-center">
                <div class="col-6 col-md-3"><div class="p-3 rounded bg-secondary bg-opacity-25"><small class="text-white-50">Total Students</small><h4 class="fw-bold mb-0"><?= $total ?></h4></div></div>
                <div class="col-6 col-md-3"><div class="p-3 rounded bg-success bg-opacity-25"><small class="text-success">Present</small><h4 class="fw-bold text-success mb-0"><?= $present ?></h4></div></div>
                <div class="col-6 col-md-3"><div class="p-3 rounded bg-danger bg-opacity-25"><small class="text-danger">Absent</small><h4 class="fw-bold text-danger mb-0"><?= $absent ?></h4></div></div>
                <div class="col-6 col-md-3"><div class="p-3 rounded bg-info bg-opacity-25"><small class="text-info">Attendance %</small><h4 class="fw-bold text-info mb-0"><?= $percent ?>%</h4></div></div>
            </div>

            <div class="table-responsive">
                <table class="table table-dark table-bordered table-hover align-middle mb-0">
                    <thead>
                        <tr class="text-info">
                            <th width="70">SL</th>
                            <th width="130">Roll</th>
                            <th>Student Name</th>
                            <th width="130" class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $sl = 1; foreach ($attendance as $row): ?>
                        <tr>
                            <td><?= $sl++ ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($row['roll']) ?></td>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td class="text-center">
                                <?php if ($row['status'] === 'Present'): ?>
                                    <span class="badge bg-success px-3">Present</span>
                                <?php else: ?>
                                    <span class="badge bg-danger px-3">Absent</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
