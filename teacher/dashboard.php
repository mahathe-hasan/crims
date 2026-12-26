<?php
require_once("../config/teacher_session.php");

$isCiMam = crims_teacher_is_ci_mam($currentTeacher);
$assignedSubjects = crims_teacher_assigned_subjects($conn, $currentTeacher);
$filter = crims_teacher_subject_filter_sql($conn, $currentTeacher, 's');
$today = date('Y-m-d');

// 1. Total Students
$totalStudents = (int)$conn->query("SELECT COUNT(*) FROM students")->fetchColumn();

// 2. Total Classes Taken & Today's Classes (scoped by teacher permission)
$stmtTotalClasses = $conn->prepare("SELECT COUNT(*) FROM attendance_sessions s WHERE {$filter['sql']}");
$stmtTotalClasses->execute($filter['params']);
$totalClassesTaken = (int)$stmtTotalClasses->fetchColumn();

$stmtTodayClasses = $conn->prepare("SELECT COUNT(*) FROM attendance_sessions s WHERE s.class_date = ? AND {$filter['sql']}");
$stmtTodayClasses->execute(array_merge([$today], $filter['params']));
$todayClassesCount = (int)$stmtTodayClasses->fetchColumn();

// 3. Today's Present, Today's Absent & Today's Attendance % (scoped by teacher permission)
$stmtTotals = $conn->prepare("
    SELECT
        COUNT(ad.id) AS total_marks,
        COALESCE(SUM(CASE WHEN ad.status = 'Present' THEN 1 ELSE 0 END), 0) AS total_present,
        COALESCE(SUM(CASE WHEN ad.status = 'Absent' THEN 1 ELSE 0 END), 0) AS total_absent
    FROM attendance_details ad
    INNER JOIN attendance_sessions s ON s.id = ad.session_id
    WHERE s.class_date = ? AND {$filter['sql']}
");
$stmtTotals->execute(array_merge([$today], $filter['params']));
$totalsRow = $stmtTotals->fetch(PDO::FETCH_ASSOC) ?: ['total_marks' => 0, 'total_present' => 0, 'total_absent' => 0];
$todayPresent = (int)$totalsRow['total_present'];
$todayAbsent  = (int)$totalsRow['total_absent'];
$todayMarks   = (int)$totalsRow['total_marks'];
$todayAttendance = ($todayMarks > 0) ? round(($todayPresent / $todayMarks) * 100, 1) : 0;

// 4. Today's Subject-wise Breakdown (especially vital for CI MAM Monitoring Dashboard)
$stmtTodaySubjects = $conn->prepare("
    SELECT
        s.course_code,
        MAX(s.course_name) AS course_name,
        COUNT(DISTINCT s.id) AS classes_today,
        COALESCE(SUM(CASE WHEN ad.status = 'Present' THEN 1 ELSE 0 END), 0) AS present_cnt,
        COALESCE(SUM(CASE WHEN ad.status = 'Absent' THEN 1 ELSE 0 END), 0) AS absent_cnt,
        COUNT(ad.id) AS total_cnt
    FROM attendance_sessions s
    LEFT JOIN attendance_details ad ON ad.session_id = s.id
    WHERE s.class_date = ? AND {$filter['sql']}
    GROUP BY s.course_code
    ORDER BY classes_today DESC, s.course_code ASC
");
$stmtTodaySubjects->execute(array_merge([$today], $filter['params']));
$todaySubjectStats = $stmtTodaySubjects->fetchAll(PDO::FETCH_ASSOC);

// 5. Subject-wise Overall Attendance %
$stmtSubjectSummary = $conn->prepare("
    SELECT
        s.course_code,
        MAX(s.course_name) AS course_name,
        COUNT(DISTINCT s.id) AS total_classes,
        COALESCE(SUM(CASE WHEN ad.status = 'Present' THEN 1 ELSE 0 END), 0) AS present_cnt,
        COALESCE(SUM(CASE WHEN ad.status = 'Absent' THEN 1 ELSE 0 END), 0) AS absent_cnt,
        COUNT(ad.id) AS total_cnt
    FROM attendance_sessions s
    LEFT JOIN attendance_details ad ON ad.session_id = s.id
    WHERE {$filter['sql']}
    GROUP BY s.course_code
    ORDER BY total_classes DESC, s.course_code ASC
");
$stmtSubjectSummary->execute($filter['params']);
$subjectStats = $stmtSubjectSummary->fetchAll(PDO::FETCH_ASSOC);

// 6. Today's Classes from existing `routines` table
$todayName = date('l');

$allowedCodes = [];
foreach ($assignedSubjects as $sub) {
    if (trim((string)$sub['subject_code']) !== '') {
        $allowedCodes[] = trim((string)$sub['subject_code']);
    }
}

$todayRoutineClasses = [];
if (crims_teacher_has_all_subjects($currentTeacher)) {
    $stmtUp = $conn->prepare("
        SELECT r.*, s.subject_name AS master_subject_name
        FROM routines r
        LEFT JOIN subjects s ON TRIM(s.subject_code) = TRIM(r.subject_code)
        WHERE r.day_name = ?
        ORDER BY r.period_no ASC
    ");
    $stmtUp->execute([$todayName]);
    $todayRoutineClasses = $stmtUp->fetchAll(PDO::FETCH_ASSOC);
} elseif (!empty($allowedCodes)) {
    $ph = implode(',', array_fill(0, count($allowedCodes), '?'));
    $stmtUp = $conn->prepare("
        SELECT r.*, s.subject_name AS master_subject_name
        FROM routines r
        LEFT JOIN subjects s ON TRIM(s.subject_code) = TRIM(r.subject_code)
        WHERE r.day_name = ? AND TRIM(r.subject_code) IN ({$ph})
        ORDER BY r.period_no ASC
    ");
    $stmtUp->execute(array_merge([$todayName], $allowedCodes));
    $todayRoutineClasses = $stmtUp->fetchAll(PDO::FETCH_ASSOC);
}

// 7. Attendance Calendar Events (same as Admin attendance/calendar.php, scoped by teacher permission)
$calStmt = $conn->prepare("
    SELECT s.id, s.class_date, s.course_name, s.course_code
    FROM attendance_sessions s
    WHERE {$filter['sql']}
    ORDER BY s.class_date ASC
");
$calStmt->execute($filter['params']);
$calendarEvents = [];
foreach ($calStmt->fetchAll(PDO::FETCH_ASSOC) as $ev) {
    $calendarEvents[] = [
        'title' => trim((string)($ev['course_code'] ?: $ev['course_name'])),
        'start' => $ev['class_date'],
        'url'   => 'attendance_view.php?id=' . (int)$ev['id'],
        'extendedProps' => [
            'full_label' => trim($ev['course_code'] . ' — ' . $ev['course_name']),
        ],
    ];
}
$jsonCalendarEvents = json_encode($calendarEvents, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

// 8. Teacher-Wise Class Summary (for CI MAM / Department Monitor)
$teacherClassSummary = [];
if ($isCiMam) {
    $thisMonth = date('Y-m');
    $tSumStmt = $conn->prepare("
        SELECT
            t.full_name,
            t.designation,
            COALESCE(SUM(CASE WHEN s.class_date = ? THEN 1 ELSE 0 END), 0) AS today_classes,
            COALESCE(SUM(CASE WHEN DATE_FORMAT(s.class_date, '%Y-%m') = ? THEN 1 ELSE 0 END), 0) AS month_classes,
            COUNT(s.id) AS total_classes,
            MAX(s.class_date) AS last_class_date
        FROM teachers t
        LEFT JOIN attendance_sessions s ON LOWER(TRIM(s.teacher_name)) = LOWER(TRIM(t.full_name))
        WHERE t.is_active = 1 AND t.access_type != 'ci_mam'
        GROUP BY t.id, t.full_name, t.designation
        ORDER BY today_classes DESC, month_classes DESC, t.full_name ASC
    ");
    $tSumStmt->execute([$today, $thisMonth]);
    $teacherClassSummary = $tSumStmt->fetchAll(PDO::FETCH_ASSOC);
}

// 9. Recent Attendance History
$stmtRecent = $conn->prepare("
    SELECT
        s.*,
        (SELECT COUNT(*) FROM attendance_details WHERE session_id = s.id AND status = 'Present') AS present_count,
        (SELECT COUNT(*) FROM attendance_details WHERE session_id = s.id AND status = 'Absent') AS absent_count
    FROM attendance_sessions s
    WHERE {$filter['sql']}
    ORDER BY s.class_date DESC, s.id DESC
    LIMIT 8
");
$stmtRecent->execute($filter['params']);
$recentAttendance = $stmtRecent->fetchAll(PDO::FETCH_ASSOC);

include("includes/header.php");
?>

<!-- Modern KPI Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="tp-stat">
            <div class="tp-stat-icon" style="background: rgba(6,182,212,0.16); color: #22d3ee;"><i class="fa-solid fa-users"></i></div>
            <div>
                <div class="tp-stat-label">Total Students</div>
                <div class="tp-stat-value"><?= $totalStudents ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="tp-stat">
            <div class="tp-stat-icon" style="background: rgba(99,102,241,0.18); color: #818cf8;"><i class="fa-solid fa-chalkboard"></i></div>
            <div>
                <div class="tp-stat-label">Classes Taken</div>
                <div class="tp-stat-value"><?= $totalClassesTaken ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="tp-stat">
            <div class="tp-stat-icon" style="background: rgba(245,158,11,0.16); color: #fbbf24;"><i class="fa-solid fa-calendar-day"></i></div>
            <div>
                <div class="tp-stat-label">Today's Classes</div>
                <div class="tp-stat-value"><?= $todayClassesCount ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="tp-stat">
            <div class="tp-stat-icon" style="background: rgba(16,185,129,0.16); color: #34d399;"><i class="fa-solid fa-user-check"></i></div>
            <div>
                <div class="tp-stat-label">Today's Present</div>
                <div class="tp-stat-value text-success"><?= $todayPresent ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="tp-stat">
            <div class="tp-stat-icon" style="background: rgba(244,63,94,0.16); color: #fb7185;"><i class="fa-solid fa-user-xmark"></i></div>
            <div>
                <div class="tp-stat-label">Today's Absent</div>
                <div class="tp-stat-value text-danger"><?= $todayAbsent ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="tp-stat">
            <div class="tp-stat-icon" style="background: rgba(39,217,232,0.16); color: #27D9E8;"><i class="fa-solid fa-chart-line"></i></div>
            <div>
                <div class="tp-stat-label">Today's Attendance</div>
                <div class="tp-stat-value"><?= $todayAttendance ?>%</div>
            </div>
        </div>
    </div>
</div>

<?php if (!$isCiMam): ?>
<div class="row g-4 mb-4">
    <!-- Assigned Subjects -->
    <div class="col-12">
        <div class="card border-0 h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="fa-solid fa-book-open text-primary me-2"></i>Assigned Subjects</h6>
                <span class="badge bg-primary" style="color:#101C2C;"><?= count($assignedSubjects) ?></span>
            </div>
            <div class="card-body">
                <?php if (!empty($assignedSubjects)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($assignedSubjects as $sub): ?>
                            <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-primary me-2" style="color:#101C2C;"><?= htmlspecialchars($sub['subject_code']) ?></span>
                                    <span class="fw-semibold"><?= htmlspecialchars($sub['subject_name']) ?></span>
                                </div>
                                <a href="attendance.php?course_code=<?= urlencode($sub['subject_code']) ?>&course_name=<?= urlencode($sub['subject_name']) ?>" class="btn btn-sm btn-outline-primary py-0 px-3">
                                    Take
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">No subjects assigned yet. Please contact Admin.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Attendance Calendar -->
<div class="card border-0 mb-4 tp-cal-card">
    <div class="tp-cal-accent-bar"></div>
    <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:36px;height:36px;background:rgba(39,217,232,0.16);color:#27D9E8;box-shadow:0 0 12px rgba(39,217,232,0.2);">
                <i class="fa-solid fa-calendar-days"></i>
            </span>
            <h6 class="fw-bold mb-0">Attendance Calendar</h6>
        </div>
    </div>
    <div class="card-body p-3 p-md-4">
        <div class="tp-cal-wrap">
            <div id="teacherAttendanceCalendar"></div>
        </div>
    </div>
</div>
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/index.global.min.js"></script>
<style>
    .tp-cal-card {
        overflow: hidden;
        box-shadow: 0 14px 36px rgba(0, 0, 0, 0.32) !important;
    }
    .tp-cal-accent-bar {
        height: 3px;
        background: linear-gradient(90deg, #27D9E8, #0ea5e9, #27D9E8);
    }
    .tp-cal-wrap {
        background: linear-gradient(180deg, #101C2C 0%, #0d1724 100%);
        border: 1px solid rgba(39, 217, 232, 0.18);
        border-radius: 16px;
        padding: 18px;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.04);
    }
    #teacherAttendanceCalendar .fc-header-toolbar {
        margin-bottom: 18px !important;
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(159, 179, 200, 0.12);
        flex-wrap: wrap;
        gap: 10px;
    }
    #teacherAttendanceCalendar .fc-toolbar-title {
        font-size: 1.15rem;
        font-weight: 800;
        color: #FFFFFF;
        letter-spacing: -0.2px;
    }
    #teacherAttendanceCalendar .fc-button {
        background: #1C3047;
        border: 1px solid rgba(159, 179, 200, 0.24);
        color: #FFFFFF;
        font-size: 0.78rem;
        font-weight: 600;
        border-radius: 10px !important;
        padding: 6px 13px;
        transition: all 0.2s ease;
        box-shadow: none !important;
    }
    #teacherAttendanceCalendar .fc-button-group {
        gap: 6px;
    }
    #teacherAttendanceCalendar .fc-button:hover,
    #teacherAttendanceCalendar .fc-button-active {
        background: #27D9E8 !important;
        color: #101C2C !important;
        border-color: #27D9E8 !important;
        font-weight: 700;
        box-shadow: 0 4px 14px rgba(39, 217, 232, 0.3) !important;
    }
    #teacherAttendanceCalendar .fc-col-header-cell {
        background: rgba(28, 48, 71, 0.85);
        padding: 10px 0;
    }
    #teacherAttendanceCalendar .fc-col-header-cell-cushion {
        color: #27D9E8;
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        text-decoration: none;
    }
    #teacherAttendanceCalendar .fc-daygrid-day {
        transition: background 0.18s ease;
    }
    #teacherAttendanceCalendar .fc-daygrid-day:hover {
        background: rgba(39, 217, 232, 0.06);
    }
    #teacherAttendanceCalendar .fc-daygrid-day-number {
        color: #9FB3C8;
        text-decoration: none;
        font-size: 0.82rem;
        font-weight: 600;
        padding: 6px 9px;
    }
    #teacherAttendanceCalendar .fc-theme-standard td,
    #teacherAttendanceCalendar .fc-theme-standard th,
    #teacherAttendanceCalendar .fc-scrollgrid {
        border-color: rgba(159, 179, 200, 0.12);
    }
    #teacherAttendanceCalendar .fc-scrollgrid {
        border-radius: 12px;
        overflow: hidden;
    }
    #teacherAttendanceCalendar .fc-day-today {
        background: radial-gradient(circle at top right, rgba(39, 217, 232, 0.16), rgba(39, 217, 232, 0.04)) !important;
    }
    #teacherAttendanceCalendar .fc-day-today .fc-daygrid-day-number {
        background: #27D9E8;
        color: #101C2C;
        border-radius: 8px;
        padding: 2px 8px;
        margin: 5px;
        font-weight: 800;
        box-shadow: 0 0 12px rgba(39, 217, 232, 0.45);
    }
    #teacherAttendanceCalendar .fc-daygrid-event {
        background: linear-gradient(135deg, rgba(39, 217, 232, 0.24), rgba(28, 48, 71, 0.92));
        border: 1px solid rgba(39, 217, 232, 0.45);
        border-left: 3px solid #27D9E8;
        color: #FFFFFF;
        font-weight: 700;
        padding: 2px 5px;
        border-radius: 6px;
        font-size: 0.68rem;
        line-height: 1.2;
        text-align: center;
        letter-spacing: 0.3px;
        cursor: pointer;
        margin: 2px 2px 0;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.22);
        transition: transform 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
    }
    #teacherAttendanceCalendar .fc-daygrid-event .fc-event-main,
    #teacherAttendanceCalendar .fc-daygrid-event .fc-event-title,
    #teacherAttendanceCalendar .fc-daygrid-event .fc-event-title-container {
        white-space: normal !important;
        word-break: break-word;
        overflow: visible !important;
    }
    #teacherAttendanceCalendar .fc-daygrid-event:hover {
        background: #27D9E8;
        color: #101C2C;
        transform: translateY(-1px);
        box-shadow: 0 5px 14px rgba(39, 217, 232, 0.35);
    }
    #teacherAttendanceCalendar .fc-daygrid-more-link {
        color: #27D9E8;
        font-weight: 700;
        font-size: 0.72rem;
        padding-left: 4px;
    }
    #teacherAttendanceCalendar .fc-popover {
        background: #1C3047;
        border: 1px solid rgba(39, 217, 232, 0.38);
        border-radius: 14px;
        box-shadow: 0 14px 32px rgba(0, 0, 0, 0.55);
    }
    #teacherAttendanceCalendar .fc-popover-header {
        background: #101C2C;
        color: #FFFFFF;
        border-top-left-radius: 14px;
        border-top-right-radius: 14px;
    }
    @media (max-width: 767.98px) {
        .tp-cal-wrap { padding: 8px; }
        #teacherAttendanceCalendar .fc-toolbar-title { font-size: 0.96rem; }
        #teacherAttendanceCalendar .fc-button { padding: 5px 9px; font-size: 0.72rem; }
        #teacherAttendanceCalendar .fc-daygrid-day-number { font-size: 0.74rem; padding: 3px 5px; }
        #teacherAttendanceCalendar .fc-day-today .fc-daygrid-day-number { padding: 1px 6px; margin: 3px; }
        #teacherAttendanceCalendar .fc-daygrid-event {
            font-size: 0.56rem !important;
            padding: 2px 2px !important;
            margin: 2px 1px 0 !important;
            border-left-width: 2px !important;
            letter-spacing: -0.2px;
            border-radius: 5px;
        }
        #teacherAttendanceCalendar .fc-daygrid-event .fc-event-main,
        #teacherAttendanceCalendar .fc-daygrid-event .fc-event-title,
        #teacherAttendanceCalendar .fc-daygrid-event .fc-event-title-container {
            white-space: nowrap !important;
            word-break: normal !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }
    }
    @media (max-width: 400px) {
        #teacherAttendanceCalendar .fc-daygrid-event {
            font-size: 0.5rem !important;
            padding: 1px 1px !important;
        }
    }
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var calEl = document.getElementById('teacherAttendanceCalendar');
    if (calEl && typeof FullCalendar !== 'undefined') {
        var calendar = new FullCalendar.Calendar(calEl, {
            initialView: 'dayGridMonth',
            height: 'auto',
            dayMaxEvents: false,
            headerToolbar: { left: 'prev,next today', center: 'title', right: '' },
            events: <?= $jsonCalendarEvents ?>,
            eventDidMount: function(info) {
                var full = (info.event.extendedProps && info.event.extendedProps.full_label) ? info.event.extendedProps.full_label : info.event.title;
                info.el.setAttribute('title', full);
            }
        });
        calendar.render();
    }
});
</script>

<?php if ($isCiMam): ?>
<!-- Teacher-Wise Class Summary (Monitoring) -->
<div class="card border-0 mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h6 class="fw-bold mb-0"><i class="fa-solid fa-chalkboard-user text-primary me-2"></i>Teacher-Wise Class Summary</h6>
        <small class="text-muted"><?= date('F Y') ?></small>
    </div>
    <div class="card-body">
        <?php if (!empty($teacherClassSummary)): ?>
            <div class="table-responsive d-none d-md-block">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Teacher Name</th>
                            <th>Designation</th>
                            <th class="text-center">Today's Classes</th>
                            <th class="text-center">This Month</th>
                            <th class="text-center">Total Classes</th>
                            <th class="text-end">Last Class Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teacherClassSummary as $tc): ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars($tc['full_name']) ?></td>
                            <td class="small text-muted"><?= htmlspecialchars($tc['designation'] ?: 'Teacher') ?></td>
                            <td class="text-center">
                                <span class="badge <?= ((int)$tc['today_classes'] > 0) ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= (int)$tc['today_classes'] ?>
                                </span>
                            </td>
                            <td class="text-center fw-bold text-primary"><?= (int)$tc['month_classes'] ?></td>
                            <td class="text-center fw-bold"><?= (int)$tc['total_classes'] ?></td>
                            <td class="text-end small text-muted">
                                <?= !empty($tc['last_class_date']) ? date('d M Y', strtotime($tc['last_class_date'])) : 'No class yet' ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="row g-2 d-md-none">
                <?php foreach ($teacherClassSummary as $tc): ?>
                <div class="col-12">
                    <div class="tp-mobile-card">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div>
                                <div class="fw-bold small"><?= htmlspecialchars($tc['full_name']) ?></div>
                                <div class="text-muted" style="font-size:0.74rem;"><?= htmlspecialchars($tc['designation'] ?: 'Teacher') ?></div>
                            </div>
                            <span class="badge <?= ((int)$tc['today_classes'] > 0) ? 'bg-success' : 'bg-secondary' ?>">
                                Today: <?= (int)$tc['today_classes'] ?>
                            </span>
                        </div>
                        <div class="d-flex justify-content-between small text-muted pt-2 mt-1 border-top">
                            <span>This Month: <strong class="text-primary"><?= (int)$tc['month_classes'] ?></strong></span>
                            <span>Total: <strong class="text-white"><?= (int)$tc['total_classes'] ?></strong></span>
                            <span><?= !empty($tc['last_class_date']) ? date('d M', strtotime($tc['last_class_date'])) : 'None' ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted small mb-0">No active teacher accounts found.</p>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($subjectStats)): ?>
<!-- Overall Subject-wise Attendance Percentage -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header py-3">
        <h6 class="fw-bold mb-0"><i class="fa-solid fa-percent text-success me-2"></i>Subject Attendance %</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive d-none d-md-block">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Subject</th>
                        <th class="text-center">Classes</th>
                        <th class="text-center">Present</th>
                        <th class="text-center">Absent</th>
                        <th class="text-center">%</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subjectStats as $ss):
                        $pct = ((int)$ss['total_cnt'] > 0) ? round(((int)$ss['present_cnt'] / (int)$ss['total_cnt']) * 100, 1) : 0;
                        $badge = $pct >= 75 ? 'bg-success' : ($pct >= 60 ? 'bg-warning text-dark' : 'bg-danger');
                    ?>
                    <tr>
                        <td class="fw-bold text-primary"><?= htmlspecialchars($ss['course_code']) ?></td>
                        <td><?= htmlspecialchars($ss['course_name']) ?></td>
                        <td class="text-center"><?= (int)$ss['total_classes'] ?></td>
                        <td class="text-center text-success fw-semibold"><?= (int)$ss['present_cnt'] ?></td>
                        <td class="text-center text-danger fw-semibold"><?= (int)$ss['absent_cnt'] ?></td>
                        <td class="text-center"><span class="badge <?= $badge ?>"><?= $pct ?>%</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="row g-2 d-md-none">
            <?php foreach ($subjectStats as $ss):
                $pct = ((int)$ss['total_cnt'] > 0) ? round(((int)$ss['present_cnt'] / (int)$ss['total_cnt']) * 100, 1) : 0;
                $badge = $pct >= 75 ? 'bg-success' : ($pct >= 60 ? 'bg-warning text-dark' : 'bg-danger');
            ?>
            <div class="col-12">
                <div class="tp-mobile-card">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <strong class="text-primary small"><?= htmlspecialchars($ss['course_code']) ?></strong>
                        <span class="badge <?= $badge ?>"><?= $pct ?>%</span>
                    </div>
                    <div class="fw-semibold small mb-2"><?= htmlspecialchars($ss['course_name']) ?></div>
                    <div class="d-flex justify-content-between small text-muted">
                        <span>Classes: <strong><?= (int)$ss['total_classes'] ?></strong></span>
                        <span class="text-success">Present: <strong><?= (int)$ss['present_cnt'] ?></strong></span>
                        <span class="text-danger">Absent: <strong><?= (int)$ss['absent_cnt'] ?></strong></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Recent Attendance History -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Recent Attendance</h6>
        <a href="attendance_history.php" class="btn btn-sm btn-outline-primary py-0 px-2">View All</a>
    </div>
    <div class="card-body">
        <?php if (!empty($recentAttendance)): ?>
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Subject</th>
                            <th>Semester</th>
                            <th>Group</th>
                            <th>Teacher</th>
                            <th class="text-center">Present / Absent</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentAttendance as $ra):
                            $semFull = trim((string)($ra['semester'] ?? ''));
                            if ($semFull !== '' && stripos($semFull, 'semester') === false) { $semFull .= ' Semester'; }
                        ?>
                        <tr>
                            <td class="text-nowrap small">
                                <?= date('d M Y', strtotime($ra['class_date'])) ?><br>
                                <span class="text-muted"><?= htmlspecialchars($ra['class_time']) ?></span>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($ra['course_name']) ?></div>
                                <small class="text-primary"><?= htmlspecialchars($ra['course_code']) ?></small>
                            </td>
                            <td class="small"><?= htmlspecialchars($semFull ?: '-') ?></td>
                            <td class="small">Group <?= htmlspecialchars($ra['section'] ?: '-') ?></td>
                            <td class="small"><?= htmlspecialchars($ra['teacher_name']) ?></td>
                            <td class="text-center text-nowrap">
                                <span class="badge bg-success">Present: <?= (int)$ra['present_count'] ?></span>
                                <span class="badge bg-danger">Absent: <?= (int)$ra['absent_count'] ?></span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="attendance_view.php?id=<?= (int)$ra['id'] ?>" class="btn btn-sm btn-info text-white" title="View"><i class="fa-solid fa-eye"></i></a>
                                <?php if (!$isCiMam): ?>
                                    <a href="attendance_edit.php?id=<?= (int)$ra['id'] ?>" class="btn btn-sm btn-warning text-dark" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                <?php endif; ?>
                                <a href="attendance_pdf.php?id=<?= (int)$ra['id'] ?>" class="btn btn-sm btn-danger" title="PDF"><i class="fa-solid fa-file-pdf"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="row g-2 d-md-none">
                <?php foreach ($recentAttendance as $ra):
                    $semFull = trim((string)($ra['semester'] ?? ''));
                    if ($semFull !== '' && stripos($semFull, 'semester') === false) { $semFull .= ' Semester'; }
                ?>
                <div class="col-12">
                    <div class="tp-mobile-card">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-primary" style="color:#101C2C;"><?= htmlspecialchars($ra['course_code']) ?></span>
                            <small class="text-muted"><?= date('d M Y', strtotime($ra['class_date'])) ?></small>
                        </div>
                        <div class="fw-bold small mb-1"><?= htmlspecialchars($ra['course_name']) ?></div>
                        <div class="small text-muted mb-2">Semester: <?= htmlspecialchars($semFull ?: '-') ?> • Group: <?= htmlspecialchars($ra['section'] ?: '-') ?></div>
                        <div class="tp-mobile-stats mb-2">
                            <span class="badge bg-success">Present: <?= (int)$ra['present_count'] ?></span>
                            <span class="badge bg-danger">Absent: <?= (int)$ra['absent_count'] ?></span>
                        </div>
                        <div class="tp-mobile-actions pt-2 border-top">
                            <a href="attendance_view.php?id=<?= (int)$ra['id'] ?>" class="btn btn-sm btn-info text-white"><i class="fa-solid fa-eye"></i> View</a>
                            <?php if (!$isCiMam): ?>
                                <a href="attendance_edit.php?id=<?= (int)$ra['id'] ?>" class="btn btn-sm btn-warning text-dark"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                            <?php endif; ?>
                            <a href="attendance_pdf.php?id=<?= (int)$ra['id'] ?>" class="btn btn-sm btn-danger"><i class="fa-solid fa-file-pdf"></i> PDF</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted small mb-0 text-center py-3">No attendance records found yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php include("includes/footer.php"); ?>
