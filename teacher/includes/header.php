<?php
$current_page = basename($_SERVER['PHP_SELF']);
$isCiMam = crims_teacher_is_ci_mam($currentTeacher);
$initials = strtoupper(substr(trim((string)$currentTeacher['full_name']), 0, 1) ?: 'T');
$teacherPhoto = basename((string)($currentTeacher['photo'] ?? ''));
$hasPhoto = ($teacherPhoto !== '' && file_exists(__DIR__ . '/../../uploads/' . $teacherPhoto));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Portal | CRIMS - DGPI</title>
    <link rel="icon" type="image/png" href="../assets/images/dgpi_logo.png">
    <link rel="manifest" href="../manifest.json" crossorigin="use-credentials">
    <meta name="theme-color" content="#101C2C">
    <meta name="author" content="MD. MAHATHE HASAN TUHIN">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="../assets/images/pwa-192.png">
    <script src="../assets/js/pwa.js" defer></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/teacher_portal.css?v=9">
</head>
<body class="tp-body <?= $isCiMam ? 'tp-cimam' : '' ?>">

<header class="tp-header">
    <div class="tp-header-inner">
        <a href="dashboard.php" class="tp-brand">
            <div class="tp-brand-logo">
                <img src="../assets/images/dgpi_logo.png" alt="DGPI">
            </div>
            <div>
                <div class="tp-brand-title">CRIMS Teacher Portal</div>
                <div class="tp-brand-sub">DGPI • CST Department</div>
            </div>
        </a>

        <nav class="tp-nav" aria-label="Primary Navigation">
            <a href="dashboard.php" class="tp-nav-link <?= ($current_page === 'dashboard.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-house"></i><span>Dashboard</span>
            </a>
            <?php if (!$isCiMam): ?>
            <a href="attendance.php" class="tp-nav-link <?= ($current_page === 'attendance.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-check"></i><span>Attendance</span>
            </a>
            <?php endif; ?>
            <a href="attendance_history.php" class="tp-nav-link <?= in_array($current_page, ['attendance_history.php', 'attendance_view.php', 'attendance_edit.php'], true) ? 'active' : '' ?>">
                <i class="fa-solid fa-clock-rotate-left"></i><span><?= $isCiMam ? 'Reports' : 'History' ?></span>
            </a>
            <a href="routine.php" class="tp-nav-link <?= ($current_page === 'routine.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-table-list"></i><span>Routine</span>
            </a>
            <a href="students.php" class="tp-nav-link <?= in_array($current_page, ['students.php', 'student_view.php'], true) ? 'active' : '' ?>">
                <i class="fa-solid fa-user-graduate"></i><span>Students</span>
            </a>
        </nav>

        <a href="profile.php" class="tp-profile-chip" title="My Profile">
            <div class="tp-avatar">
                <?php if ($hasPhoto): ?>
                    <img src="../uploads/<?= htmlspecialchars($teacherPhoto) ?>" alt="Profile">
                <?php else: ?>
                    <?= htmlspecialchars($initials) ?>
                <?php endif; ?>
            </div>
            <div class="d-none d-sm-block" style="line-height: 1.15;">
                <div class="fw-bold" style="font-size: 0.82rem;"><?= htmlspecialchars((string)$currentTeacher['full_name']) ?></div>
                <div style="font-size: 0.68rem; color: #9FB3C8; font-weight: 600;">
                    <?= htmlspecialchars((string)(!empty($currentTeacher['designation']) ? $currentTeacher['designation'] : ($isCiMam ? 'Department Monitor' : 'Teacher'))) ?>
                </div>
            </div>
            <i class="fa-solid fa-chevron-right text-muted d-none d-sm-inline" style="font-size: 0.65rem;"></i>
        </a>
    </div>
</header>

<main class="tp-main">
