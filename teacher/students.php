<?php
require_once("../config/teacher_session.php");

$filter = crims_teacher_subject_filter_sql($conn, $currentTeacher, 'sess');
$search = trim((string)($_GET['search'] ?? ''));
$onlyZeroPresent = isset($_GET['zero_present']) && $_GET['zero_present'] == '1';

function tp_full_semester_label(?string $sem): string {
    $sem = trim((string)$sem);
    if ($sem === '') { return 'N/A'; }
    return (stripos($sem, 'semester') !== false) ? $sem : ($sem . ' Semester');
}

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = "(st.roll LIKE ? OR st.full_name LIKE ? OR st.registration LIKE ? OR st.phone LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "
    SELECT
        st.*,
        COUNT(ad.id) AS total_classes,
        COALESCE(SUM(CASE WHEN ad.status = 'Present' THEN 1 ELSE 0 END), 0) AS total_present,
        COALESCE(SUM(CASE WHEN ad.status = 'Absent' THEN 1 ELSE 0 END), 0) AS total_absent
    FROM students st
    LEFT JOIN attendance_details ad ON ad.student_id = st.id
        AND ad.session_id IN (SELECT sess.id FROM attendance_sessions sess WHERE {$filter['sql']})
    WHERE " . implode(' AND ', $where) . "
    GROUP BY st.id" . ($onlyZeroPresent ? " HAVING total_present = 0" : "") . "
    ORDER BY CAST(st.roll AS UNSIGNED) ASC
";
$stmt = $conn->prepare($sql);
$stmt->execute(array_merge($filter['params'], $params));
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

include("includes/header.php");
?>

<div class="container-fluid px-0">
    <div class="card border-0">
        <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <h5 class="mb-0 fw-bold">
                    <i class="fa-solid fa-user-graduate text-primary me-2"></i>
                    <?= $onlyZeroPresent ? '0 Present Students' : 'Student List' ?>
                </h5>
                <span class="badge bg-primary" style="color:#101C2C;"><?= count($students) ?> Students</span>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <form method="GET" class="row g-2 mb-3">
                <?php if ($onlyZeroPresent): ?>
                    <input type="hidden" name="zero_present" value="1">
                <?php endif; ?>
                <div class="col-9 col-md-10">
                    <input type="text" name="search" class="form-control" value="<?= htmlspecialchars($search) ?>" placeholder="Search by Roll, Student Name, Registration Number, or Phone...">
                </div>
                <div class="col-3 col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Search</button>
                </div>
            </form>

            <style>
                .tp-action-btn {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    gap: 8px;
                    background: #101C2C;
                    color: #FFFFFF;
                    border: 1px solid rgba(159, 179, 200, 0.22);
                    border-radius: 12px;
                    padding: 10px 16px;
                    font-size: 0.84rem;
                    font-weight: 600;
                    text-decoration: none;
                    transition: all 0.2s ease;
                    width: 100%;
                }
                .tp-action-btn:hover {
                    background: rgba(39, 217, 232, 0.12);
                    border-color: #27D9E8;
                    color: #FFFFFF;
                    transform: translateY(-1px);
                }
                .tp-action-btn.tp-act-active {
                    background: #27D9E8;
                    color: #101C2C;
                    border-color: #27D9E8;
                    font-weight: 700;
                }
                .tp-action-btn .tp-act-ico {
                    width: 26px;
                    height: 26px;
                    border-radius: 8px;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 0.8rem;
                    flex-shrink: 0;
                }
            </style>

            <div class="row g-2 mb-4">
                <div class="col-12 col-sm-4">
                    <?php if ($onlyZeroPresent): ?>
                        <a href="students.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>" class="tp-action-btn tp-act-active">
                            <span class="tp-act-ico" style="background:rgba(16,28,44,0.16);color:#101C2C;"><i class="fa-solid fa-users"></i></span>
                            <span>All Students</span>
                        </a>
                    <?php else: ?>
                        <a href="students.php?zero_present=1<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="tp-action-btn">
                            <span class="tp-act-ico" style="background:rgba(245,158,11,0.18);color:#fbbf24;"><i class="fa-solid fa-user-xmark"></i></span>
                            <span>0 Present</span>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="col-6 col-sm-4">
                    <a href="students_pdf.php<?= $onlyZeroPresent ? '?zero_present=1' : '' ?>" class="tp-action-btn">
                        <span class="tp-act-ico" style="background:rgba(239,68,68,0.18);color:#f87171;"><i class="fa-solid fa-file-pdf"></i></span>
                        <span><?= $onlyZeroPresent ? '0 Present PDF' : 'Student List PDF' ?></span>
                    </a>
                </div>
                <div class="col-6 col-sm-4">
                    <a href="all_attendance_pdf.php" class="tp-action-btn">
                        <span class="tp-act-ico" style="background:rgba(39,217,232,0.18);color:#27D9E8;"><i class="fa-solid fa-percent"></i></span>
                        <span>Attendance % PDF</span>
                    </a>
                </div>
            </div>

            <?php if (!empty($students)): ?>
                <!-- Desktop Table -->
                <div class="table-responsive d-none d-lg-block">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Roll</th>
                                <th>Student Name</th>
                                <th>Registration Number</th>
                                <th>Semester</th>
                                <th>Group</th>
                                <th class="text-center">Total Classes</th>
                                <th class="text-center">Present</th>
                                <th class="text-center">Absent</th>
                                <th class="text-center">Attendance Percentage</th>
                                <th class="text-end">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $st):
                                $tot = (int)$st['total_classes'];
                                $pre = (int)$st['total_present'];
                                $abs = (int)$st['total_absent'];
                                $pct = $tot > 0 ? round(($pre / $tot) * 100, 1) : 0;
                                $badge = $pct >= 75 ? 'bg-success' : ($pct >= 60 ? 'bg-warning text-dark' : 'bg-danger');
                            ?>
                            <tr>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($st['roll']) ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($st['full_name']) ?></td>
                                <td class="small text-muted"><?= htmlspecialchars($st['registration'] ?: 'N/A') ?></td>
                                <td class="small"><?= htmlspecialchars(tp_full_semester_label($st['semester'] ?? '')) ?></td>
                                <td class="small">Group <?= htmlspecialchars($st['section'] ?: '-') ?></td>
                                <td class="text-center fw-bold"><?= $tot ?></td>
                                <td class="text-center text-success fw-bold"><?= $pre ?></td>
                                <td class="text-center text-danger fw-bold"><?= $abs ?></td>
                                <td class="text-center"><span class="badge <?= $badge ?>"><?= $pct ?>%</span></td>
                                <td class="text-end">
                                    <a href="student_view.php?id=<?= (int)$st['id'] ?>" class="btn btn-sm btn-outline-primary py-1 px-3">
                                        <i class="fa-solid fa-eye me-1"></i>View Info
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile & Tablet Cards -->
                <div class="row g-2 d-lg-none">
                    <?php foreach ($students as $st):
                        $tot = (int)$st['total_classes'];
                        $pre = (int)$st['total_present'];
                        $abs = (int)$st['total_absent'];
                        $pct = $tot > 0 ? round(($pre / $tot) * 100, 1) : 0;
                        $badge = $pct >= 75 ? 'bg-success' : ($pct >= 60 ? 'bg-warning text-dark' : 'bg-danger');
                    ?>
                    <div class="col-12 col-md-6">
                        <div class="tp-mobile-card h-100">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <span class="badge bg-primary" style="color:#101C2C;">Roll: <?= htmlspecialchars($st['roll']) ?></span>
                                <span class="badge <?= $badge ?>">Attendance: <?= $pct ?>%</span>
                            </div>
                            <div class="fw-bold mb-1"><?= htmlspecialchars($st['full_name']) ?></div>
                            <div class="small text-muted mb-2">
                                <div>Registration: <?= htmlspecialchars($st['registration'] ?: 'N/A') ?></div>
                                <div>Semester: <?= htmlspecialchars(tp_full_semester_label($st['semester'] ?? '')) ?> • Group: <?= htmlspecialchars($st['section'] ?: '-') ?></div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-2 border-top small">
                                <div>
                                    <span class="me-2">Total: <strong><?= $tot ?></strong></span>
                                    <span class="text-success me-2">Present: <strong><?= $pre ?></strong></span>
                                    <span class="text-danger">Absent: <strong><?= $abs ?></strong></span>
                                </div>
                                <a href="student_view.php?id=<?= (int)$st['id'] ?>" class="btn btn-sm btn-outline-primary py-1 px-2">
                                    <i class="fa-solid fa-eye me-1"></i>View Info
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">No students found.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
