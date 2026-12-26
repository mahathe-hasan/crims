<?php
$current_page = basename($_SERVER['PHP_SELF']);
$isCiMam = crims_teacher_is_ci_mam($currentTeacher);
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
            <?= $isCiMam ? 'CI MAM • Monitoring' : 'Teacher Portal • CST' ?>
        </small>
    </div>

    <hr class="text-light opacity-25 mx-3 my-1">

    <div class="menu-items py-2">
        <a href="dashboard.php" class="<?= ($current_page === 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-house"></i>
            <span>Dashboard</span>
        </a>

        <?php if (!$isCiMam): ?>
        <a href="attendance.php" class="<?= ($current_page === 'attendance.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-calendar-check"></i>
            <span>Take Attendance</span>
        </a>
        <?php endif; ?>

        <a href="attendance_history.php" class="<?= in_array($current_page, ['attendance_history.php', 'attendance_view.php', 'attendance_edit.php'], true) ? 'active' : ''; ?>">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span><?= $isCiMam ? 'Attendance Reports' : 'Attendance History' ?></span>
        </a>

        <a href="routine.php" class="<?= ($current_page === 'routine.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-table-list"></i>
            <span>Class Routine</span>
        </a>

        <a href="students.php" class="<?= ($current_page === 'students.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-user-graduate"></i>
            <span>Student Reports</span>
        </a>
    </div>

    <div class="sidebar-footer px-3 py-3 mt-2 border-top border-secondary border-opacity-25">
        <a href="logout.php" class="logout-btn">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>
        <div class="version text-center mt-2">
            <small class="text-white-50" style="font-size: 10px;">CRIMS Pro | DGP CST</small>
        </div>
    </div>
</div>

<div class="sidebar-overlay" onclick="toggleSidebar()"></div>
