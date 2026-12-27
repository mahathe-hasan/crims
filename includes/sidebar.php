<?php
$current_page = basename($_SERVER['PHP_SELF']);
$current_uri  = $_SERVER['REQUEST_URI'];
$can = function(string $mod): bool {
    return function_exists('crims_admin_can') ? crims_admin_can($mod) : true;
};
$isSuper = function_exists('crims_admin_is_super') ? crims_admin_is_super() : true;
?>
<div class="sidebar" id="sidebar">

    <div class="logo text-center py-3">
        <div class="bg-white d-inline-block p-2 rounded-circle shadow-sm mb-2">
            <img src="../assets/images/dgpi_logo.png"
                 alt="DGPI Logo"
                 class="img-fluid"
                 style="width:45px; height:45px; object-fit:contain;">
        </div>
        <h5 class="text-white mb-0 fw-bold" style="font-size: 16px;">CRIMS</h5>
        <small class="text-light opacity-75" style="font-size: 11px;">
            DGPI - CST Department
        </small>
    </div>

    <hr class="text-light opacity-25 mx-3 my-1">

    <div class="menu-items py-2">
        <a href="../admin/dashboard.php" class="<?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-house"></i>
            <span>Dashboard</span>
        </a>

        <?php if ($can('students')): ?>
        <a href="../students/index.php" class="<?= (strpos($current_uri, '/students/') !== false) ? 'active' : ''; ?>">
            <i class="fa-solid fa-user-graduate"></i>
            <span>Students</span>
        </a>
        <?php endif; ?>

        <?php if ($can('attendance')): ?>
        <a href="../attendance/index.php" class="<?= (strpos($current_uri, '/attendance/') !== false) ? 'active' : ''; ?>">
            <i class="fa-solid fa-calendar-check"></i>
            <span>Attendance</span>
        </a>
        <?php endif; ?>

        <?php if ($can('reports')): ?>
        <a href="../reports/index.php" class="<?= (strpos($current_uri, '/reports/') !== false) ? 'active' : ''; ?>">
            <i class="fa-solid fa-chart-column"></i>
            <span>Reports</span>
        </a>
        <?php endif; ?>

        <?php if ($can('notice')): ?>
        <a href="../notice/index.php" class="<?= (strpos($current_uri, '/notice/') !== false) ? 'active' : ''; ?>">
            <i class="fa-solid fa-calendar-days"></i>
            <span>Notice</span>
        </a>
        <?php endif; ?>

        <?php if ($can('routine')): ?>
        <a href="../routine/index.php" class="<?= (strpos($current_uri, '/routine/') !== false) ? 'active' : ''; ?>">
            <i class="fa-solid fa-table-list"></i>
            <span>Routine</span>
        </a>
        <?php endif; ?>

        <?php if ($can('practical')): ?>
        <a href="../practical/index.php" class="<?= (strpos($current_uri, '/practical/') !== false) ? 'active' : ''; ?>">
            <i class="fa-solid fa-book-bookmark"></i>
            <span>Job / Sessional</span>
        </a>
        <?php endif; ?>

        <?php if ($can('student_history')): ?>
        <a href="../history/student_history.php" class="<?= ($current_page == 'student_history.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-user-clock me-2"></i>
            <span>Student History</span>
        </a>
        <?php endif; ?>

        <?php if ($can('attendance_percent')): ?>
        <a href="../history/all_attendance_report.php" class="<?= ($current_page == 'all_attendance_report.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-percent"></i>
            <span>Attendance %</span>
        </a>
        <?php endif; ?>

        <?php if ($can('manage_gpa')): ?>
        <a href="../student/manage_gpa.php" class="<?= ($current_page == 'manage_gpa.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>Manage GPA</span>
        </a>
        <?php endif; ?>

        <?php if ($can('teachers')): ?>
        <a href="../teachers/index.php" class="<?= (strpos($current_uri, '/teachers/') !== false) ? 'active' : ''; ?>">
            <i class="fa-solid fa-chalkboard-user"></i>
            <span>Teacher Management</span>
        </a>
        <?php endif; ?>

        <?php if ($isSuper): ?>
        <a href="../admin/manage_admins.php" class="<?= ($current_page == 'manage_admins.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-user-shield"></i>
            <span>Admin Access</span>
        </a>
        <a href="../admin/activity_log.php" class="<?= ($current_page == 'activity_log.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>Activity Log</span>
        </a>
        <a href="../admin/ai_analytics.php" class="<?= ($current_page == 'ai_analytics.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-robot"></i>
            <span>AI Analytics</span>
        </a>
        <?php endif; ?>
    </div>

    <div class="sidebar-footer px-3 py-3 mt-2 border-top border-secondary border-opacity-25">
        <a href="../auth/logout.php" class="logout-btn">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>
        <div class="version text-center mt-2">
            <small class="text-white-50" style="font-size: 10px;">CRIMS v2.0 | Developed for DGPI</small>
        </div>
    </div>

</div>

<div class="sidebar-overlay" onclick="toggleSidebar()"></div>
