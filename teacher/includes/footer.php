</main>

<?php
$current_page = basename($_SERVER['PHP_SELF']);
$isCiMam = crims_teacher_is_ci_mam($currentTeacher);
?>
<!-- Clean Essential Mobile Bottom Navigation -->
<nav class="tp-bottom-nav" aria-label="Mobile Navigation">
    <a href="dashboard.php" class="tp-bottom-link <?= ($current_page === 'dashboard.php') ? 'active' : '' ?>">
        <i class="fa-solid fa-house"></i>
        <span>Home</span>
    </a>
    <?php if (!$isCiMam): ?>
        <a href="attendance.php" class="tp-bottom-link <?= ($current_page === 'attendance.php') ? 'active' : '' ?>">
            <i class="fa-solid fa-calendar-check"></i>
            <span>Attendance</span>
        </a>
    <?php endif; ?>
    <a href="attendance_history.php" class="tp-bottom-link <?= in_array($current_page, ['attendance_history.php', 'attendance_view.php', 'attendance_edit.php'], true) ? 'active' : '' ?>">
        <i class="fa-solid fa-clock-rotate-left"></i>
        <span><?= $isCiMam ? 'Reports' : 'History' ?></span>
    </a>
    <a href="routine.php" class="tp-bottom-link <?= ($current_page === 'routine.php') ? 'active' : '' ?>">
        <i class="fa-solid fa-table-list"></i>
        <span>Routine</span>
    </a>
    <a href="students.php" class="tp-bottom-link <?= in_array($current_page, ['students.php', 'student_view.php'], true) ? 'active' : '' ?>">
        <i class="fa-solid fa-user-graduate"></i>
        <span>Students</span>
    </a>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
