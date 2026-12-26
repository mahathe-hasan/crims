<?php
require_once("../config/teacher_session.php");

$isCiMam = crims_teacher_is_ci_mam($currentTeacher);
$assignedSubjects = crims_teacher_assigned_subjects($conn, $currentTeacher);
$filter = crims_teacher_subject_filter_sql($conn, $currentTeacher, 's');

$sql = "
    SELECT
        s.*,
        (SELECT COUNT(*) FROM attendance_details WHERE session_id = s.id AND status = 'Present') AS present_count,
        (SELECT COUNT(*) FROM attendance_details WHERE session_id = s.id AND status = 'Absent') AS absent_count
    FROM attendance_sessions s
    WHERE {$filter['sql']}
    ORDER BY s.class_date DESC, s.id DESC
";
$stmt = $conn->prepare($sql);
$stmt->execute($filter['params']);
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

function tp_full_semester(?string $sem): string {
    $sem = trim((string)$sem);
    if ($sem === '') { return '-'; }
    return (stripos($sem, 'semester') !== false) ? $sem : ($sem . ' Semester');
}

include("includes/header.php");
?>

<div class="container-fluid px-0">
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-1"></i> Attendance saved successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-info alert-dismissible fade show">
            <i class="fa-solid fa-circle-check me-1"></i> Attendance updated successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['duplicate'])): ?>
        <div class="alert alert-warning alert-dismissible fade show">
            <i class="fa-solid fa-triangle-exclamation me-1"></i> Attendance for this date, time, semester, and course was already taken.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 mb-4">
        <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0 fw-bold">
                <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>
                <?= $isCiMam ? 'Attendance Reports' : 'Attendance History' ?>
            </h5>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#monthlySheetModal">
                    <i class="fa-solid fa-table-cells me-1"></i>Monthly Sheet PDF
                </button>
                <span class="badge bg-primary" style="color: #101C2C;"><?= count($sessions) ?> Records</span>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <?php if (!empty($sessions)): ?>
                <!-- Desktop Table -->
                <div class="table-responsive d-none d-lg-block">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Serial</th>
                                <th>Date & Time</th>
                                <th>Semester</th>
                                <th>Group</th>
                                <th>Course</th>
                                <th>Teacher</th>
                                <th class="text-center">Present</th>
                                <th class="text-center">Absent</th>
                                <th class="text-center">Attendance Percentage</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $sl = 1; foreach ($sessions as $row):
                                $p = (int)$row['present_count'];
                                $a = (int)$row['absent_count'];
                                $t = $p + $a;
                                $pct = $t > 0 ? round(($p / $t) * 100, 1) : 0;
                                $pctBadge = $pct >= 75 ? 'bg-success' : ($pct >= 60 ? 'bg-warning text-dark' : 'bg-danger');
                            ?>
                            <tr>
                                <td><?= $sl++ ?></td>
                                <td class="text-nowrap small">
                                    <?= date('d M Y', strtotime($row['class_date'])) ?><br>
                                    <span class="text-muted"><?= date('h:i A', strtotime($row['class_time'])) ?></span>
                                </td>
                                <td class="small"><?= htmlspecialchars(tp_full_semester($row['semester'] ?? '')) ?></td>
                                <td class="small">
                                    Group <?= htmlspecialchars($row['section'] ?: '-') ?>
                                    <?php if (!empty($row['shift'])): ?>
                                        <div class="text-muted"><?= htmlspecialchars($row['shift']) ?> Shift</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($row['course_name']) ?></div>
                                    <small class="text-primary"><?= htmlspecialchars($row['course_code']) ?></small>
                                </td>
                                <td class="small"><?= htmlspecialchars($row['teacher_name']) ?></td>
                                <td class="text-center"><span class="badge bg-success">Present: <?= $p ?></span></td>
                                <td class="text-center"><span class="badge bg-danger">Absent: <?= $a ?></span></td>
                                <td class="text-center"><span class="badge <?= $pctBadge ?>"><?= $pct ?>%</span></td>
                                <td class="text-end text-nowrap">
                                    <a href="attendance_view.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-info text-white" title="View"><i class="fa-solid fa-eye"></i></a>
                                    <?php if (!$isCiMam): ?>
                                        <a href="attendance_edit.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-warning text-dark" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                    <?php endif; ?>
                                    <a href="attendance_pdf.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-danger" title="Download PDF"><i class="fa-solid fa-file-pdf"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile & Tablet Cards -->
                <div class="row g-3 d-lg-none">
                    <?php foreach ($sessions as $row):
                        $p = (int)$row['present_count'];
                        $a = (int)$row['absent_count'];
                        $t = $p + $a;
                        $pct = $t > 0 ? round(($p / $t) * 100, 1) : 0;
                    ?>
                    <div class="col-12 col-md-6">
                        <div class="tp-mobile-card h-100">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-primary" style="color:#101C2C;"><?= htmlspecialchars($row['course_code']) ?></span>
                                <small class="text-muted"><?= date('d M Y', strtotime($row['class_date'])) ?></small>
                            </div>
                            <h6 class="fw-bold mb-1"><?= htmlspecialchars($row['course_name']) ?></h6>
                            <div class="small text-muted mb-2">
                                Semester: <?= htmlspecialchars(tp_full_semester($row['semester'] ?? '')) ?> •
                                Group: <?= htmlspecialchars($row['section'] ?: '-') ?> •
                                Teacher: <?= htmlspecialchars($row['teacher_name']) ?>
                            </div>
                            <div class="d-flex gap-2 mb-3 flex-wrap">
                                <span class="badge bg-success flex-fill py-2">Present: <?= $p ?></span>
                                <span class="badge bg-danger flex-fill py-2">Absent: <?= $a ?></span>
                                <span class="badge bg-info text-dark flex-fill py-2">Attendance: <?= $pct ?>%</span>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="attendance_view.php?id=<?= (int)$row['id'] ?>" class="btn btn-info btn-sm text-white flex-fill"><i class="fa-solid fa-eye me-1"></i>View</a>
                                <?php if (!$isCiMam): ?>
                                    <a href="attendance_edit.php?id=<?= (int)$row['id'] ?>" class="btn btn-warning btn-sm text-dark fw-bold flex-fill"><i class="fa-solid fa-pen-to-square me-1"></i>Edit</a>
                                <?php endif; ?>
                                <a href="attendance_pdf.php?id=<?= (int)$row['id'] ?>" class="btn btn-danger btn-sm flex-fill"><i class="fa-solid fa-file-pdf me-1"></i>PDF</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-5">No attendance records found.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Monthly Attendance Sheet Modal -->
<div class="modal fade" id="monthlySheetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:#1C3047;color:#FFFFFF;border:1px solid rgba(39,217,232,0.3);border-radius:16px;">
            <div class="modal-header border-bottom" style="border-color:rgba(159,179,200,0.16) !important;">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-table-cells text-primary me-2"></i>Monthly Attendance Sheet (Register PDF)</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET" action="monthly_sheet_pdf.php" target="_blank">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Select Month</label>
                        <input type="month" name="month" class="form-control" value="<?= date('Y-m') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Select Subject</label>
                        <select name="course_code" class="form-select">
                            <option value="">All Accessible Subjects</option>
                            <?php foreach ($assignedSubjects as $sub): ?>
                                <option value="<?= htmlspecialchars($sub['subject_code']) ?>">
                                    <?= htmlspecialchars($sub['subject_code'] . ' — ' . $sub['subject_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top" style="border-color:rgba(159,179,200,0.16) !important;">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-file-pdf me-1"></i>Download PDF</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
