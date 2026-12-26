<?php
require_once("../config/teacher_session.php");

$studentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($studentId <= 0) {
    header("Location: students.php");
    exit();
}

$stStmt = $conn->prepare("SELECT * FROM students WHERE id = ? LIMIT 1");
$stStmt->execute([$studentId]);
$student = $stStmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    header("Location: students.php");
    exit();
}

function tp_full_sem(?string $sem): string {
    $sem = trim((string)$sem);
    if ($sem === '') { return 'N/A'; }
    return (stripos($sem, 'semester') !== false) ? $sem : ($sem . ' Semester');
}

$filter = crims_teacher_subject_filter_sql($conn, $currentTeacher, 'sess');
$histStmt = $conn->prepare("
    SELECT sess.id AS session_id, sess.class_date, sess.class_time, sess.course_code, sess.course_name, sess.teacher_name, ad.status
    FROM attendance_details ad
    INNER JOIN attendance_sessions sess ON sess.id = ad.session_id
    WHERE ad.student_id = ? AND {$filter['sql']}
    ORDER BY sess.class_date DESC, sess.id DESC
");
$histStmt->execute(array_merge([$studentId], $filter['params']));
$dateHistory = $histStmt->fetchAll(PDO::FETCH_ASSOC);

$totalClasses = count($dateHistory);
$totalPresent = 0;
foreach ($dateHistory as $h) {
    if ($h['status'] === 'Present') { $totalPresent++; }
}
$totalAbsent = $totalClasses - $totalPresent;
$attPercent = $totalClasses > 0 ? round(($totalPresent / $totalClasses) * 100, 1) : 0;

$stPhoto = basename((string)($student['photo'] ?? ''));
$hasStPhoto = ($stPhoto !== '' && file_exists(__DIR__ . '/../uploads/' . $stPhoto));

include("includes/header.php");
?>

<div class="container-fluid px-0">
    <div class="card border-0 mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-bold">
                <i class="fa-solid fa-id-card text-primary me-2"></i>Student Information
            </h5>
            <div class="d-flex gap-2 flex-wrap">
                <a href="student_pdf.php?id=<?= (int)$student['id'] ?>" class="btn btn-sm btn-danger fw-semibold">
                    <i class="fa-solid fa-file-pdf me-1"></i>Download Attendance PDF
                </a>
                <a href="students.php" class="btn btn-sm btn-outline-primary">
                    <i class="fa-solid fa-arrow-left me-1"></i>Back to Student List
                </a>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="row g-4 align-items-start mb-4">
                <div class="col-md-3 text-center">
                    <div class="mx-auto mb-3" style="width: 124px; height: 124px; border-radius: 50%; overflow: hidden; border: 3px solid #27D9E8; background: #101C2C; display: flex; align-items: center; justify-content: center;">
                        <?php if ($hasStPhoto): ?>
                            <img src="../uploads/<?= htmlspecialchars($stPhoto) ?>" alt="Student Photo" style="width:100%; height:100%; object-fit:cover;">
                        <?php else: ?>
                            <i class="fa-solid fa-user-graduate fa-3x text-primary"></i>
                        <?php endif; ?>
                    </div>
                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($student['full_name']) ?></h5>
                    <span class="badge bg-primary" style="color:#101C2C;">Roll: <?= htmlspecialchars($student['roll']) ?></span>
                </div>

                <div class="col-md-9">
                    <div class="row g-2 small">
                        <div class="col-sm-6">
                            <div class="tp-mobile-card py-2">
                                <span class="text-muted d-block">Registration Number</span>
                                <strong><?= htmlspecialchars($student['registration'] ?: 'N/A') ?></strong>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="tp-mobile-card py-2">
                                <span class="text-muted d-block">Department</span>
                                <strong><?= htmlspecialchars($student['department'] ?: 'Computer Science and Technology') ?></strong>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="tp-mobile-card py-2">
                                <span class="text-muted d-block">Semester</span>
                                <strong><?= htmlspecialchars(tp_full_sem($student['semester'] ?? '')) ?></strong>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="tp-mobile-card py-2">
                                <span class="text-muted d-block">Group</span>
                                <strong>Group <?= htmlspecialchars($student['section'] ?: 'N/A') ?></strong>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="tp-mobile-card py-2">
                                <span class="text-muted d-block">Shift</span>
                                <strong><?= htmlspecialchars($student['shift'] ?: 'N/A') ?></strong>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="tp-mobile-card py-2">
                                <span class="text-muted d-block">Session</span>
                                <strong><?= htmlspecialchars($student['session'] ?: 'N/A') ?></strong>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="tp-mobile-card py-2">
                                <span class="text-muted d-block">Phone Number</span>
                                <strong><?= htmlspecialchars($student['phone'] ?: 'N/A') ?></strong>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="tp-mobile-card py-2">
                                <span class="text-muted d-block">Email Address</span>
                                <strong><?= htmlspecialchars($student['email'] ?: 'N/A') ?></strong>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="tp-mobile-card py-2">
                                <span class="text-muted d-block">Blood Group</span>
                                <strong><?= htmlspecialchars($student['blood_group'] ?: 'N/A') ?></strong>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="tp-mobile-card py-2">
                                <span class="text-muted d-block">Emergency Contact</span>
                                <strong><?= htmlspecialchars($student['emergency_contact'] ?: 'N/A') ?></strong>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="tp-mobile-card py-2">
                                <span class="text-muted d-block">Relation</span>
                                <strong><?= htmlspecialchars($student['relation'] ?: 'N/A') ?></strong>
                            </div>
                        </div>
                        <?php if (!empty($student['personal_emergency_contact'])): ?>
                        <div class="col-sm-6">
                            <div class="tp-mobile-card py-2">
                                <span class="text-muted d-block">Personal Emergency Contact</span>
                                <strong><?= htmlspecialchars($student['personal_emergency_contact']) ?></strong>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Attendance Summary -->
            <div class="row g-2 mb-4 text-center">
                <div class="col-6 col-md-3">
                    <div class="tp-mobile-card">
                        <small class="text-muted d-block">Total Classes</small>
                        <h4 class="fw-bold mb-0"><?= $totalClasses ?></h4>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="tp-mobile-card">
                        <small class="text-success d-block">Present</small>
                        <h4 class="fw-bold text-success mb-0"><?= $totalPresent ?></h4>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="tp-mobile-card">
                        <small class="text-danger d-block">Absent</small>
                        <h4 class="fw-bold text-danger mb-0"><?= $totalAbsent ?></h4>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="tp-mobile-card">
                        <small class="text-primary d-block">Attendance Percentage</small>
                        <h4 class="fw-bold text-primary mb-0"><?= $attPercent ?>%</h4>
                    </div>
                </div>
            </div>

            <h6 class="fw-bold mb-3 pt-3 border-top">
                <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Date-Wise Attendance History
            </h6>

            <?php if (!empty($dateHistory)): ?>
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Subject</th>
                                <th>Teacher</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dateHistory as $dh): ?>
                            <tr>
                                <td class="text-nowrap"><?= date('d M Y', strtotime($dh['class_date'])) ?></td>
                                <td class="text-nowrap small"><?= htmlspecialchars($dh['class_time']) ?></td>
                                <td><strong class="text-primary"><?= htmlspecialchars($dh['course_code']) ?></strong> — <?= htmlspecialchars($dh['course_name']) ?></td>
                                <td class="small"><?= htmlspecialchars($dh['teacher_name']) ?></td>
                                <td class="text-center">
                                    <span class="badge <?= ($dh['status'] === 'Present') ? 'bg-success' : 'bg-danger' ?>"><?= htmlspecialchars($dh['status']) ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="row g-2 d-md-none">
                    <?php foreach ($dateHistory as $dh): ?>
                    <div class="col-12">
                        <div class="tp-mobile-card">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong class="small"><?= date('d M Y', strtotime($dh['class_date'])) ?></strong>
                                <span class="badge <?= ($dh['status'] === 'Present') ? 'bg-success' : 'bg-danger' ?>"><?= htmlspecialchars($dh['status']) ?></span>
                            </div>
                            <div class="small text-primary fw-semibold"><?= htmlspecialchars($dh['course_code'] . ' — ' . $dh['course_name']) ?></div>
                            <div class="small text-muted">Teacher: <?= htmlspecialchars($dh['teacher_name']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted small mb-0">No attendance history recorded yet for this student.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
