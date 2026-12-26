<?php
require_once("../config/teacher_session.php");
crims_require_teacher_write($currentTeacher);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: attendance_history.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM attendance_sessions WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$session = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$session) {
    header("Location: attendance_history.php");
    exit();
}

// Strict Server-Side Subject Permission Check
if (!crims_teacher_can_access_subject($conn, $currentTeacher, (string)$session['course_code'], (string)$session['course_name'])) {
    crims_teacher_access_denied('You do not have permission to edit attendance for this subject.');
}

// Fetch students for this session's semester/details (shared attendance_details table)
$semShort = trim(str_ireplace('Semester', '', (string)$session['semester']));
$stmtAtt = $conn->prepare("
    SELECT s.id AS student_id, s.full_name, s.roll,
           CASE WHEN ad.status = 'Present' THEN 1 ELSE 0 END AS is_present
    FROM students s
    LEFT JOIN attendance_details ad ON s.id = ad.student_id AND ad.session_id = ?
    WHERE (s.semester = ? OR s.semester = ?)
       OR ad.session_id = ?
    ORDER BY CAST(s.roll AS UNSIGNED) ASC
");
$stmtAtt->execute([$id, $session['semester'], $semShort, $id]);
$students = $stmtAtt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    crims_require_csrf();
    crims_require_teacher_write($currentTeacher);

    $class_date = trim((string)($_POST['class_date'] ?? $session['class_date']));
    $class_time = trim((string)($_POST['class_time'] ?? $session['class_time']));
    if (!crims_validate_date($class_date)) { $class_date = $session['class_date']; }

    $presentRaw = $_POST['present'] ?? [];
    $presentIds = [];
    foreach ($presentRaw as $pid) {
        $pid = (int)$pid;
        if ($pid > 0) { $presentIds[$pid] = true; }
    }

    try {
        $conn->beginTransaction();

        $updSession = $conn->prepare("UPDATE attendance_sessions SET class_date = ?, class_time = ? WHERE id = ?");
        $updSession->execute([$class_date, $class_time, $id]);

        $chk = $conn->prepare("SELECT id FROM attendance_details WHERE session_id = ? AND student_id = ?");
        $upd = $conn->prepare("UPDATE attendance_details SET status = ? WHERE session_id = ? AND student_id = ?");
        $ins = $conn->prepare("INSERT INTO attendance_details (session_id, student_id, status) VALUES (?, ?, ?)");

        foreach ($students as $st) {
            $sid = (int)$st['student_id'];
            $status = isset($presentIds[$sid]) ? 'Present' : 'Absent';
            $chk->execute([$id, $sid]);
            if ($chk->rowCount() > 0) {
                $upd->execute([$status, $id, $sid]);
            } else {
                $ins->execute([$id, $sid, $status]);
            }
        }

        $conn->commit();
        header("Location: attendance_history.php?updated=1");
        exit();
    } catch (Exception $e) {
        if ($conn->inTransaction()) { $conn->rollBack(); }
        error_log("Teacher attendance edit error: " . $e->getMessage());
        die("Update failed. Please try again.");
    }
}

include("includes/header.php");
?>

<div class="container-fluid px-2 px-md-3">
    <div class="card border-0 shadow-sm rounded-4 bg-dark text-white mb-4">
        <div class="card-header bg-warning text-dark py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Attendance</h5>
            <a href="attendance_history.php" class="btn btn-sm btn-dark"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
        </div>
        <div class="card-body p-3 p-md-4">
            <form method="POST" action="attendance_edit.php?id=<?= $id ?>">
                <?= crims_csrf_field() ?>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label text-white-50 small">Course</label>
                        <input type="text" class="form-control bg-secondary text-white border-0" value="<?= htmlspecialchars($session['course_code'] . ' - ' . $session['course_name']) ?>" readonly>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label text-white-50 small">Semester</label>
                        <input type="text" class="form-control bg-secondary text-white border-0" value="<?= htmlspecialchars(crims_format_semester($session['semester'] ?? '')) ?>" readonly>
                    </div>
                    <div class="col-6 col-md-1">
                        <label class="form-label text-white-50 small">Group</label>
                        <input type="text" class="form-control bg-secondary text-white border-0" value="<?= htmlspecialchars($session['section'] ?: '-') ?>" readonly>
                    </div>
                    <div class="col-6 col-md-1">
                        <label class="form-label text-white-50 small">Shift</label>
                        <input type="text" class="form-control bg-secondary text-white border-0" value="<?= htmlspecialchars($session['shift'] ?: '-') ?>" readonly>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label text-white-50 small">Date</label>
                        <input type="date" name="class_date" class="form-control bg-secondary text-white border-0" value="<?= htmlspecialchars($session['class_date']) ?>" required>
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label text-white-50 small">Time</label>
                        <input type="time" name="class_time" class="form-control bg-secondary text-white border-0" value="<?= htmlspecialchars($session['class_time']) ?>" required>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-dark table-bordered align-middle">
                        <thead>
                            <tr class="text-info">
                                <th width="120">Roll</th>
                                <th>Student Name</th>
                                <th width="150" class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $s):
                                $sid = (int)$s['student_id'];
                                $isP = ((int)$s['is_present'] === 1);
                            ?>
                            <tr>
                                <td class="fw-bold"><?= htmlspecialchars($s['roll']) ?></td>
                                <td><?= htmlspecialchars($s['full_name']) ?></td>
                                <td class="text-center">
                                    <input type="hidden" name="present[]" id="input_<?= $sid ?>" value="<?= $isP ? $sid : '' ?>">
                                    <button type="button" id="btn_<?= $sid ?>" class="btn btn-sm <?= $isP ? 'btn-success' : 'btn-danger' ?> w-100 fw-bold" onclick="toggleAtt(<?= $sid ?>)">
                                        <?= $isP ? 'Present' : 'Absent' ?>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="text-end mt-3">
                    <button type="submit" class="btn btn-warning text-dark fw-bold px-4">
                        <i class="fa-solid fa-save me-1"></i> Update Attendance
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleAtt(id) {
    const input = document.getElementById('input_' + id);
    const btn = document.getElementById('btn_' + id);
    if (input.value === '') {
        input.value = id;
        btn.classList.remove('btn-danger');
        btn.classList.add('btn-success');
        btn.textContent = 'Present';
    } else {
        input.value = '';
        btn.classList.remove('btn-success');
        btn.classList.add('btn-danger');
        btn.textContent = 'Absent';
    }
}
</script>

<?php include("includes/footer.php"); ?>
