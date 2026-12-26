<?php
require_once("../config/teacher_session.php");

$isCiMam = crims_teacher_is_ci_mam($currentTeacher);
$assignedSubjects = crims_teacher_assigned_subjects($conn, $currentTeacher);
$weekDays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday'];
$currentDayName = date('l');
$defaultActiveDay = in_array($currentDayName, $weekDays, true) ? $currentDayName : 'Sunday';

$allowedCodes = [];
foreach ($assignedSubjects as $s) {
    if (trim((string)$s['subject_code']) !== '') {
        $allowedCodes[] = trim((string)$s['subject_code']);
    }
}

$routines = [];
if (crims_teacher_has_all_subjects($currentTeacher)) {
    $stmt = $conn->query("
        SELECT r.*, s.subject_name AS master_subject_name
        FROM routines r
        LEFT JOIN subjects s ON TRIM(s.subject_code) = TRIM(r.subject_code)
        ORDER BY FIELD(r.day_name, 'Sunday','Monday','Tuesday','Wednesday','Thursday'), r.period_no ASC
    ");
    $routines = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
} elseif (!empty($allowedCodes)) {
    $ph = implode(',', array_fill(0, count($allowedCodes), '?'));
    $stmt = $conn->prepare("
        SELECT r.*, s.subject_name AS master_subject_name
        FROM routines r
        LEFT JOIN subjects s ON TRIM(s.subject_code) = TRIM(r.subject_code)
        WHERE TRIM(r.subject_code) IN ({$ph})
        ORDER BY FIELD(r.day_name, 'Sunday','Monday','Tuesday','Wednesday','Thursday'), r.period_no ASC
    ");
    $stmt->execute($allowedCodes);
    $routines = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$routineData = [];
foreach ($routines as $r) {
    $routineData[$r['day_name']][(int)$r['period_no']] = $r;
}

include("includes/header.php");
?>

<style>
    .tp-day-pills .nav-link {
        background: #101C2C;
        color: #9FB3C8;
        border: 1px solid rgba(159, 179, 200, 0.2);
        border-radius: 12px;
        font-weight: 700;
        font-size: 0.85rem;
        padding: 9px 16px;
        transition: all 0.2s ease;
    }
    .tp-day-pills .nav-link:hover {
        color: #FFFFFF;
        border-color: rgba(39, 217, 232, 0.45);
    }
    .tp-day-pills .nav-link.active {
        background: #27D9E8 !important;
        color: #101C2C !important;
        border-color: #27D9E8 !important;
        box-shadow: 0 4px 14px rgba(39, 217, 232, 0.3);
    }
    .tp-routine-slot {
        background: #101C2C;
        border: 1px solid rgba(159, 179, 200, 0.16);
        border-left: 3px solid #27D9E8;
        border-radius: 14px;
        padding: 16px;
        height: 100%;
        transition: transform 0.15s ease, border-color 0.15s ease;
    }
    .tp-routine-slot:hover {
        transform: translateY(-2px);
        border-color: rgba(39, 217, 232, 0.45);
    }
</style>

<div class="container-fluid px-0">
    <div class="card border-0">
        <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-bold">
                <i class="fa-solid fa-table-list text-primary me-2"></i>Class Routine
            </h5>
        </div>
        <div class="card-body p-3 p-md-4">
            <!-- Day Tabs (Same style as Student Portal) -->
            <ul class="nav nav-pills tp-day-pills gap-2 flex-wrap mb-4" id="routineDaysTab" role="tablist">
                <?php foreach ($weekDays as $d):
                    $isTodayTab = ($d === $currentDayName);
                    $activeClass = ($d === $defaultActiveDay) ? 'active' : '';
                ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $activeClass ?>"
                            id="pills-<?= strtolower($d) ?>-tab"
                            data-bs-toggle="pill"
                            data-bs-target="#pills-<?= strtolower($d) ?>"
                            type="button" role="tab">
                        <?= $d ?><?= $isTodayTab ? ' (Today)' : '' ?>
                    </button>
                </li>
                <?php endforeach; ?>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="routineDaysContent">
                <?php foreach ($weekDays as $d):
                    $paneActive = ($d === $defaultActiveDay) ? 'show active' : '';
                ?>
                <div class="tab-pane fade <?= $paneActive ?>" id="pills-<?= strtolower($d) ?>" role="tabpanel">
                    <div class="row g-3">
                        <?php
                        $hasPeriod = false;
                        for ($p = 1; $p <= 7; $p++):
                            if (isset($routineData[$d][$p])):
                                $hasPeriod = true;
                                $item = $routineData[$d][$p];
                                $span = max(1, (int)($item['period_span'] ?? 1));
                                $periodText = "Period " . $p;
                                if ($span > 1) {
                                    $periodText .= " - " . ($p + $span - 1);
                                }
                                $sName = trim((string)($item['subject_name'] ?? $item['master_subject_name'] ?? ''));
                        ?>
                        <div class="col-12 col-md-6 col-lg-4">
                            <div class="tp-routine-slot">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge" style="background:rgba(39,217,232,0.16);color:#27D9E8;border:1px solid rgba(39,217,232,0.35);">
                                        <?= htmlspecialchars($periodText) ?>
                                    </span>
                                    <small class="text-muted fw-semibold">
                                        <i class="fa-regular fa-clock me-1"></i><?= htmlspecialchars($item['time_slot']) ?>
                                    </small>
                                </div>
                                <div class="mb-1">
                                    <span class="text-muted small">Subject Code:</span>
                                    <strong class="text-primary ms-1"><?= htmlspecialchars($item['subject_code']) ?></strong>
                                </div>
                                <?php if ($sName !== ''): ?>
                                    <div class="fw-bold mb-2"><?= htmlspecialchars($sName) ?></div>
                                <?php endif; ?>
                                <div class="small text-muted pt-2 border-top">
                                    <div class="mb-1">
                                        <i class="fa-solid fa-user-tie text-primary me-2"></i>Teacher: <strong class="text-white"><?= htmlspecialchars($item['teacher_code'] ?: '-') ?></strong>
                                    </div>
                                    <div>
                                        <i class="fa-solid fa-door-open text-primary me-2"></i>Room: <strong class="text-white"><?= htmlspecialchars($item['room_no'] ?: '-') ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php
                                if ($span > 1) { $p += ($span - 1); }
                            endif;
                        endfor;

                        if (!$hasPeriod):
                        ?>
                        <div class="col-12">
                            <div class="tp-mobile-card text-center py-4 text-muted">
                                <i class="fa-solid fa-mug-hot me-1"></i> No classes scheduled for <?= htmlspecialchars($d) ?>.
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
