<?php

require_once("../config/session.php");
require_once("../config/database.php");

/* ===========================
    Dashboard Statistics
=========================== */

// Total Students
$totalStudents = $conn->query("SELECT COUNT(*) FROM students")->fetchColumn();

// Today's Attendance
$today = date("Y-m-d");

$stmt = $conn->prepare("
SELECT id
FROM attendance_sessions
WHERE class_date=?
ORDER BY id DESC
LIMIT 1
");

$stmt->execute([$today]);

$session = $stmt->fetch(PDO::FETCH_ASSOC);

$presentToday = 0;
$absentToday = 0;
$attendanceRate = 0;

if($session){

    $session_id = $session['id'];

    $presentToday = $conn->prepare("
    SELECT COUNT(*)
    FROM attendance_details
    WHERE session_id=?
    AND status='Present'
    ");

    $presentToday->execute([$session_id]);

    $presentToday = $presentToday->fetchColumn();

    $absentToday = $conn->prepare("
    SELECT COUNT(*)
    FROM attendance_details
    WHERE session_id=?
    AND status='Absent'
    ");

    $absentToday->execute([$session_id]);

    $absentToday = $absentToday->fetchColumn();

    if(($presentToday+$absentToday)>0){

        $attendanceRate = round(
            ($presentToday/($presentToday+$absentToday))*100,
            1
        );

    }

}
/* ===========================
    Recent Attendance
=========================== */

$recentAttendance = $conn->query("
SELECT
    course_name,
    semester,
    class_date,
    teacher_name
FROM attendance_sessions
ORDER BY id DESC
LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
/* ===========================
    Semester Overview
=========================== */

$semesterData = $conn->query("
SELECT
semester,
COUNT(*) as total
FROM students
GROUP BY semester
ORDER BY semester ASC
")->fetchAll(PDO::FETCH_ASSOC);

include("../includes/header.php");
include("../includes/sidebar.php");
include("../includes/navbar.php");

?>

<style>
    .adm-hero {
        background: linear-gradient(135deg, #1C3047 0%, #101C2C 100%);
        border: 1px solid rgba(39, 217, 232, 0.25);
        border-radius: 18px;
        padding: 24px 28px;
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.28);
    }
    .adm-kpi {
        background: #1C3047;
        border: 1px solid rgba(159, 179, 200, 0.16);
        border-radius: 16px;
        padding: 20px;
        height: 100%;
        transition: transform 0.2s ease, border-color 0.2s ease;
    }
    .adm-kpi:hover {
        transform: translateY(-2px);
        border-color: rgba(39, 217, 232, 0.4);
    }
    .adm-kpi-icon {
        width: 46px;
        height: 46px;
        border-radius: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
    .adm-kpi-val {
        font-size: 1.75rem;
        font-weight: 800;
        color: #FFFFFF;
        line-height: 1.15;
    }
    .adm-kpi-lbl {
        font-size: 0.8rem;
        color: #9FB3C8;
        font-weight: 600;
    }
    .adm-quick-tile {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #1C3047;
        border: 1px solid rgba(159, 179, 200, 0.16);
        border-radius: 14px;
        padding: 15px 16px;
        color: #FFFFFF;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.88rem;
        transition: all 0.2s ease;
        height: 100%;
    }
    .adm-quick-tile:hover {
        background: rgba(39, 217, 232, 0.1);
        border-color: #27D9E8;
        color: #FFFFFF;
        transform: translateY(-2px);
    }
    .adm-quick-ico {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.98rem;
        flex-shrink: 0;
    }
    .adm-panel {
        background: #1C3047 !important;
        border: 1px solid rgba(159, 179, 200, 0.16) !important;
        border-radius: 16px !important;
        overflow: hidden;
    }
    .adm-panel-head {
        background: rgba(16, 28, 44, 0.5) !important;
        border-bottom: 1px solid rgba(159, 179, 200, 0.14) !important;
        padding: 16px 20px;
    }
</style>

<!-- Executive Welcome Hero -->
<div class="adm-hero mb-4">
    <div class="row align-items-center g-3">
        <div class="col-md-8">
            <span class="badge rounded-pill px-3 py-1 mb-2" style="background:rgba(39,217,232,0.14);color:#27D9E8;border:1px solid rgba(39,217,232,0.32);">
                <i class="fa-solid fa-shield-halved me-1"></i> Administrator Overview
            </span>
            <h3 class="fw-bold text-white mb-1">
                Welcome, <?= htmlspecialchars((string)($_SESSION['admin_name'] ?? 'Administrator'), ENT_QUOTES, 'UTF-8'); ?>
            </h3>
            <p class="mb-0 small" style="color:#9FB3C8;">
                Class Record &amp; Information Management System • Dhaka Government Polytechnic Institute (CST)
            </p>
        </div>
        <?php if (crims_admin_can('attendance')): ?>
        <div class="col-md-4 text-md-end">
            <a href="../attendance/calendar.php" class="btn fw-bold px-4 py-2 rounded-3" style="background:#27D9E8;color:#101C2C;">
                <i class="fa-solid fa-calendar-days me-2"></i>Attendance Calendar
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- KPI Metric Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="adm-kpi d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="adm-kpi-lbl mb-1">Total Students</div>
                <div class="adm-kpi-val"><?= $totalStudents ?></div>
            </div>
            <div class="adm-kpi-icon" style="background:rgba(39,217,232,0.16);color:#27D9E8;">
                <i class="fa-solid fa-user-graduate"></i>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="adm-kpi d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="adm-kpi-lbl mb-1">Present Today</div>
                <div class="adm-kpi-val text-success"><?= $presentToday ?></div>
            </div>
            <div class="adm-kpi-icon" style="background:rgba(34,197,94,0.16);color:#4ade80;">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="adm-kpi d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="adm-kpi-lbl mb-1">Absent Today</div>
                <div class="adm-kpi-val text-danger"><?= $absentToday ?></div>
            </div>
            <div class="adm-kpi-icon" style="background:rgba(239,68,68,0.16);color:#f87171;">
                <i class="fa-solid fa-user-xmark"></i>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="adm-kpi">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <div>
                    <div class="adm-kpi-lbl mb-1">Attendance Rate</div>
                    <div class="adm-kpi-val" style="color:#27D9E8;"><?= $attendanceRate ?>%</div>
                </div>
                <div class="adm-kpi-icon" style="background:rgba(139,92,246,0.18);color:#a78bfa;">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
            </div>
            <div class="progress" style="height:6px;background:#101C2C;border-radius:10px;">
                <div class="progress-bar" style="width:<?= $attendanceRate ?>%;background:#27D9E8;border-radius:10px;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions (Shows only modules permitted for this Admin) -->
<div class="row g-3 mb-4">
    <?php if (crims_admin_can('students_add')): ?>
    <div class="col-6 col-md-3">
        <a href="../students/add.php" class="adm-quick-tile">
            <span class="adm-quick-ico" style="background:rgba(39,217,232,0.16);color:#27D9E8;"><i class="fa-solid fa-user-plus"></i></span>
            <span>Add Student</span>
        </a>
    </div>
    <?php endif; ?>
    <?php if (crims_admin_can('attendance')): ?>
    <div class="col-6 col-md-3">
        <a href="../attendance/index.php" class="adm-quick-tile">
            <span class="adm-quick-ico" style="background:rgba(34,197,94,0.16);color:#4ade80;"><i class="fa-solid fa-calendar-check"></i></span>
            <span>Take Attendance</span>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="../attendance/history.php" class="adm-quick-tile">
            <span class="adm-quick-ico" style="background:rgba(245,158,11,0.16);color:#fbbf24;"><i class="fa-solid fa-clock-rotate-left"></i></span>
            <span>Attendance History</span>
        </a>
    </div>
    <?php endif; ?>
    <?php if (crims_admin_can('reports')): ?>
    <div class="col-6 col-md-3">
        <a href="../reports/index.php" class="adm-quick-tile">
            <span class="adm-quick-ico" style="background:rgba(239,68,68,0.16);color:#f87171;"><i class="fa-solid fa-file-pdf"></i></span>
            <span>Reports</span>
        </a>
    </div>
    <?php endif; ?>
</div>

<div class="row g-4 mb-4">
    <!-- Recent Attendance -->
    <div class="col-lg-7">
        <div class="card adm-panel h-100">
            <div class="adm-panel-head d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-white mb-0">
                    <i class="fa-solid fa-clock-rotate-left me-2" style="color:#27D9E8;"></i>Recent Attendance
                </h6>
                <?php if (crims_admin_can('attendance')): ?>
                <a href="../attendance/history.php" class="btn btn-sm py-0 px-2" style="border:1px solid rgba(39,217,232,0.4);color:#27D9E8;">View All</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-3">
                <?php if(count($recentAttendance)>0){ ?>
                    <div class="table-responsive">
                        <table class="table table-dark table-hover align-middle mb-0" style="--bs-table-bg:transparent;">
                            <thead>
                                <tr style="color:#27D9E8;font-size:0.76rem;text-transform:uppercase;">
                                    <th>Course</th>
                                    <th>Semester</th>
                                    <th>Date</th>
                                    <th>Teacher</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach($recentAttendance as $row){ ?>
                                <tr>
                                    <td class="fw-semibold text-white"><?= htmlspecialchars($row['course_name']) ?></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars(crims_format_semester($row['semester'] ?? '')) ?></span></td>
                                    <td class="small" style="color:#9FB3C8;"><?= date("d M Y",strtotime($row['class_date'])) ?></td>
                                    <td class="small text-white"><?= htmlspecialchars($row['teacher_name']) ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } else { ?>
                    <div class="text-center py-4 small" style="color:#9FB3C8;">No attendance records found.</div>
                <?php } ?>
            </div>
        </div>
    </div>

    <!-- Semester Overview -->
    <div class="col-lg-5">
        <div class="card adm-panel h-100">
            <div class="adm-panel-head">
                <h6 class="fw-bold text-white mb-0">
                    <i class="fa-solid fa-chart-column me-2 text-success"></i>Semester Overview
                </h6>
            </div>
            <div class="card-body p-3 p-md-4">
                <?php if(count($semesterData)>0){ ?>
                    <?php foreach($semesterData as $row){
                        $pct = ($totalStudents > 0) ? round(($row['total'] / $totalStudents) * 100) : min($row['total'] * 5, 100);
                    ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <strong class="text-white"><?= htmlspecialchars(crims_format_semester($row['semester'] ?? '')) ?></strong>
                                <span style="color:#9FB3C8;"><?= $row['total'] ?> Students</span>
                            </div>
                            <div class="progress" style="height:8px;background:#101C2C;border-radius:10px;">
                                <div class="progress-bar" style="width:<?= $pct ?>%;background:linear-gradient(90deg,#27D9E8,#22c55e);border-radius:10px;"></div>
                            </div>
                        </div>
                    <?php } ?>
                <?php } else { ?>
                    <div class="text-center py-4 small" style="color:#9FB3C8;">No semester data found.</div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<?php

include("../includes/footer.php");

?>
