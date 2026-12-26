<?php

require_once("../config/session.php");
require_once("../config/database.php");

include("../includes/header.php");
include("../includes/sidebar.php");
include("../includes/navbar.php");

/* ===========================
    Attendance Events
=========================== */

$stmt = $conn->query("
SELECT
    id,
    class_date,
    course_code,
    course_name
FROM attendance_sessions
ORDER BY class_date ASC
");

$events = [];

while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
    $code = trim((string)($row['course_code'] ?? ''));
    $name = trim((string)($row['course_name'] ?? ''));
    $events[] = [
        "title" => ($name !== '' ? $name : $code),
        "start" => $row['class_date'],
        "url"   => "../reports/view.php?id=" . (int)$row['id'],
        "extendedProps" => [
            "full_label" => trim(($code !== '' ? $code . ' — ' : '') . $name)
        ]
    ];
}

$jsonEvents = json_encode($events, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

?>

<div class="container-fluid px-2 px-md-3 py-2">
    <div class="card border-0 rounded-4 overflow-hidden adm-cal-card">
        <div class="adm-cal-accent-bar"></div>
        <div class="card-header py-3 px-3 px-md-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background:rgba(39,217,232,0.16);color:#27D9E8;box-shadow:0 0 12px rgba(39,217,232,0.2);">
                    <i class="fa-solid fa-calendar-days"></i>
                </span>
                <h5 class="fw-bold text-white mb-0 text-nowrap" style="font-size:1.05rem;">Attendance Calendar</h5>
            </div>
            <a href="../attendance/history.php" class="btn btn-sm btn-outline-primary">
                <i class="fa-solid fa-clock-rotate-left"></i> Attendance History
            </a>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="adm-cal-wrap">
                <div id="calendar"></div>
            </div>
        </div>
    </div>
</div>

<style>
.adm-cal-card {
    background: #1C3047 !important;
    border: 1px solid rgba(159, 179, 200, 0.16) !important;
    box-shadow: 0 14px 36px rgba(0, 0, 0, 0.32) !important;
}
.adm-cal-accent-bar {
    height: 3px;
    background: linear-gradient(90deg, #27D9E8, #0ea5e9, #27D9E8);
}
.adm-cal-wrap {
    background: linear-gradient(180deg, #101C2C 0%, #0d1724 100%);
    border: 1px solid rgba(39, 217, 232, 0.18);
    border-radius: 16px;
    padding: 18px;
}
#calendar {
    max-width: 100%;
    margin: auto;
}
#calendar .fc-header-toolbar {
    margin-bottom: 18px !important;
    padding-bottom: 12px;
    border-bottom: 1px solid rgba(159, 179, 200, 0.12);
    flex-wrap: wrap;
    gap: 10px;
}
#calendar .fc-toolbar-title {
    font-size: 1.15rem;
    font-weight: 800;
    color: #FFFFFF;
}
#calendar .fc-button {
    background: #1C3047 !important;
    border: 1px solid rgba(159, 179, 200, 0.24) !important;
    color: #FFFFFF !important;
    font-size: 0.78rem;
    font-weight: 600;
    border-radius: 10px !important;
    padding: 6px 13px;
    transition: all 0.2s ease;
    box-shadow: none !important;
}
#calendar .fc-button-group {
    gap: 6px;
}
#calendar .fc-button:hover,
#calendar .fc-button-active {
    background: #27D9E8 !important;
    color: #101C2C !important;
    border-color: #27D9E8 !important;
    font-weight: 700;
    box-shadow: 0 4px 14px rgba(39, 217, 232, 0.3) !important;
}
#calendar .fc-col-header-cell {
    background: rgba(28, 48, 71, 0.85);
    padding: 10px 0;
}
#calendar .fc-col-header-cell-cushion {
    color: #27D9E8;
    font-size: 0.74rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    text-decoration: none;
}
#calendar .fc-daygrid-day {
    transition: background 0.18s ease;
}
#calendar .fc-daygrid-day:hover {
    background: rgba(39, 217, 232, 0.06);
}
#calendar .fc-daygrid-day-number {
    color: #9FB3C8;
    text-decoration: none;
    font-size: 0.82rem;
    font-weight: 600;
    padding: 6px 9px;
}
#calendar .fc-theme-standard td,
#calendar .fc-theme-standard th,
#calendar .fc-scrollgrid {
    border-color: rgba(159, 179, 200, 0.12);
}
#calendar .fc-scrollgrid {
    border-radius: 12px;
    overflow: hidden;
}
#calendar .fc-day-today {
    background: radial-gradient(circle at top right, rgba(39, 217, 232, 0.16), rgba(39, 217, 232, 0.04)) !important;
}
#calendar .fc-day-today .fc-daygrid-day-number {
    background: #27D9E8;
    color: #101C2C;
    border-radius: 8px;
    padding: 2px 8px;
    margin: 5px;
    font-weight: 800;
    box-shadow: 0 0 12px rgba(39, 217, 232, 0.45);
}
#calendar .fc-daygrid-event {
    background: linear-gradient(135deg, rgba(39, 217, 232, 0.24), rgba(28, 48, 71, 0.92));
    border: 1px solid rgba(39, 217, 232, 0.45);
    border-left: 3px solid #27D9E8;
    color: #FFFFFF;
    font-weight: 600;
    padding: 1px 4px;
    border-radius: 5px;
    font-size: 0.62rem;
    line-height: 1.25;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    cursor: pointer;
    margin: 2px 2px 0;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.22);
    transition: transform 0.15s ease, background 0.15s ease;
}
#calendar .fc-daygrid-event .fc-event-main,
#calendar .fc-daygrid-event .fc-event-title,
#calendar .fc-daygrid-event .fc-event-title-container {
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}
#calendar .fc-daygrid-event:hover {
    background: #27D9E8;
    color: #101C2C;
    transform: translateY(-1px);
}
#calendar .fc-list {
    border: 1px solid rgba(159, 179, 200, 0.14);
    border-radius: 12px;
    overflow: hidden;
}
#calendar .fc-list-day-cushion {
    background: #1C3047 !important;
    color: #27D9E8 !important;
    font-weight: 700;
}
#calendar .fc-list-event td {
    padding: 10px 12px;
    color: #FFFFFF;
}
#calendar .fc-list-event:hover td {
    background: rgba(39, 217, 232, 0.1) !important;
    cursor: pointer;
}
#calendar .fc-list-event-dot {
    border-color: #27D9E8 !important;
}
#calendar .fc-list-empty {
    background: transparent;
    color: #9FB3C8;
}
@media (max-width: 767.98px) {
    .adm-cal-wrap { padding: 10px; }
    #calendar .fc-toolbar-title { font-size: 0.96rem; }
    #calendar .fc-button { padding: 5px 9px; font-size: 0.72rem; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        height: 'auto',
        dayMaxEvents: false,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,listMonth'
        },
        buttonText: {
            today: 'Today',
            month: 'Month',
            list: 'List'
        },
        events: <?= $jsonEvents; ?>,
        eventDidMount: function(info) {
            var full = (info.event.extendedProps && info.event.extendedProps.full_label) ? info.event.extendedProps.full_label : info.event.title;
            info.el.setAttribute('title', full);
        },
        eventClick: function(info){
            info.jsEvent.preventDefault();
            window.location.href = info.event.url;
        }
    });
    calendar.render();
});
</script>

<?php include("../includes/footer.php"); ?>
