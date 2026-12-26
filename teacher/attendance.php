<?php
require_once("../config/teacher_session.php");
crims_require_teacher_write($currentTeacher);

$assignedSubjects = crims_teacher_assigned_subjects($conn, $currentTeacher);

$selectedDept     = trim((string)($_GET['department'] ?? 'Computer Science and Technology'));
$selectedSemester = trim((string)($_GET['semester'] ?? ''));
$selectedSection  = trim((string)($_GET['section'] ?? ''));
$selectedShift    = trim((string)($_GET['shift'] ?? ''));
$selectedCode     = trim((string)($_GET['course_code'] ?? ''));
$selectedName     = trim((string)($_GET['course_name'] ?? ''));
$selectedDate     = trim((string)($_GET['class_date'] ?? date('Y-m-d')));
$selectedTime     = trim((string)($_GET['class_time'] ?? date('H:i')));
if (!crims_validate_date($selectedDate)) { $selectedDate = date('Y-m-d'); }

// Auto-fill subject if single subject teacher and none chosen yet
if ($selectedCode === '' && count($assignedSubjects) === 1) {
    $selectedCode = (string)$assignedSubjects[0]['subject_code'];
    $selectedName = (string)$assignedSubjects[0]['subject_name'];
}

$students = [];
$permError = '';
if ($selectedSemester !== '') {
    if ($selectedCode !== '' && !crims_teacher_can_access_subject($conn, $currentTeacher, $selectedCode, $selectedName)) {
        crims_teacher_access_denied('You are not assigned to this subject.');
    }

    // Match both "4th Semester" and "4th" so existing DB values work seamlessly
    $semShort = trim(str_ireplace('Semester', '', $selectedSemester));
    $sql = "SELECT id, full_name, roll, section, shift FROM students WHERE (semester = ? OR semester = ?)";
    $params = [$selectedSemester, $semShort];
    if ($selectedSection !== '') {
        $sql .= " AND (section = ? OR section IS NULL OR section = '')";
        $params[] = $selectedSection;
    }
    if ($selectedShift !== '') {
        $sql .= " AND (shift = ? OR shift IS NULL OR shift = '')";
        $params[] = $selectedShift;
    }
    $sql .= " ORDER BY CAST(roll AS UNSIGNED) ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include("includes/header.php");
?>

<div class="container-fluid px-2 px-md-3">
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold"><i class="fa-solid fa-calendar-check me-2"></i>Take Attendance</h5>
            <a href="attendance_history.php" class="btn btn-sm btn-light fw-semibold"><i class="fa-solid fa-clock-rotate-left me-1"></i>History</a>
        </div>
        <div class="card-body p-3 p-md-4">
            <?php if (empty($assignedSubjects)): ?>
                <div class="alert alert-warning mb-0">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> No subjects are assigned to your account yet. Please contact Admin.
                </div>
            <?php else: ?>
                <form method="GET">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Department</label>
                            <select name="department" class="form-select" required>
                                <option value="Computer Science and Technology" <?= ($selectedDept === 'Computer Science and Technology') ? 'selected' : '' ?>>Computer Science and Technology</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Semester</label>
                            <select name="semester" class="form-select" required>
                                <option value="">Select Semester</option>
                                <?php for ($i = 1; $i <= 8; $i++):
                                    $sem = $i . (($i == 1) ? 'st' : (($i == 2) ? 'nd' : (($i == 3) ? 'rd' : 'th'))) . ' Semester';
                                ?>
                                    <option value="<?= $sem ?>" <?= ($selectedSemester === $sem) ? 'selected' : '' ?>><?= $sem ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Group</label>
                            <select name="section" class="form-select" required>
                                <option value="">Select</option>
                                <option value="A" <?= ($selectedSection === 'A') ? 'selected' : '' ?>>A</option>
                                <option value="B" <?= ($selectedSection === 'B') ? 'selected' : '' ?>>B</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Shift</label>
                            <select name="shift" class="form-select" required>
                                <option value="">Select</option>
                                <option value="Morning" <?= ($selectedShift === 'Morning') ? 'selected' : '' ?>>Morning</option>
                                <option value="Day" <?= ($selectedShift === 'Day') ? 'selected' : '' ?>>Day</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Assigned Subject</label>
                            <select id="subjectPicker" class="form-select" onchange="syncSubject(this)" required>
                                <option value="">-- Select Assigned Subject --</option>
                                <?php foreach ($assignedSubjects as $sub): ?>
                                    <option value="<?= htmlspecialchars($sub['subject_code']) ?>"
                                            data-name="<?= htmlspecialchars($sub['subject_name']) ?>"
                                            <?= (strcasecmp($selectedCode, (string)$sub['subject_code']) === 0) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($sub['subject_code'] . ' - ' . $sub['subject_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="course_code" id="course_code" value="<?= htmlspecialchars($selectedCode) ?>">
                            <input type="hidden" name="course_name" id="course_name" value="<?= htmlspecialchars($selectedName) ?>">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Date</label>
                            <input type="date" name="class_date" class="form-control" value="<?= htmlspecialchars($selectedDate) ?>" required>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Time</label>
                            <input type="time" name="class_time" class="form-control" value="<?= htmlspecialchars($selectedTime) ?>" required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Teacher Name</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($currentTeacher['full_name']) ?>" readonly>
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-primary w-100 fw-semibold">
                                <i class="fa-solid fa-users me-1"></i> Load Students
                            </button>
                        </div>
                    </div>
                </form>

                <?php if ($selectedSemester !== '' && count($students) > 0): ?>
                    <hr class="my-4">
                    <form action="attendance_save.php" method="POST">
                        <?= crims_csrf_field() ?>
                        <input type="hidden" name="department" value="<?= htmlspecialchars($selectedDept) ?>">
                        <input type="hidden" name="semester" value="<?= htmlspecialchars($selectedSemester) ?>">
                        <input type="hidden" name="section" value="<?= htmlspecialchars($selectedSection) ?>">
                        <input type="hidden" name="shift" value="<?= htmlspecialchars($selectedShift) ?>">
                        <input type="hidden" name="course_code" value="<?= htmlspecialchars($selectedCode) ?>">
                        <input type="hidden" name="course_name" value="<?= htmlspecialchars($selectedName) ?>">
                        <input type="hidden" name="class_date" value="<?= htmlspecialchars($selectedDate) ?>">
                        <input type="hidden" name="class_time" value="<?= htmlspecialchars($selectedTime) ?>">

                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <div>
                                <span class="badge bg-primary fs-6" style="color:#101C2C;"><?= htmlspecialchars($selectedCode . ' - ' . $selectedName) ?></span>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-success" onclick="markAll(true)">Mark All Present</button>
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="markAll(false)">Mark All Absent</button>
                            </div>
                        </div>

                        <!-- Quick Roll / Name Search -->
                        <div class="mb-3">
                            <input type="text" id="rollSearchInput" class="form-control" placeholder="Search by Roll or Student Name..." oninput="filterAttendanceRows(this.value)">
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle" id="attStudentTable">
                                <thead>
                                    <tr>
                                        <th width="110">Roll</th>
                                        <th>Student Name</th>
                                        <th width="140" class="text-center">Attendance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $s): $sid = (int)$s['id']; ?>
                                    <tr class="att-student-row">
                                        <td class="fw-bold"><?= htmlspecialchars($s['roll']) ?></td>
                                        <td><?= htmlspecialchars($s['full_name']) ?></td>
                                        <td class="text-center">
                                            <input type="hidden" name="present[]" id="input_<?= $sid ?>" value="" data-sid="<?= $sid ?>">
                                            <button type="button" id="btn_<?= $sid ?>" class="btn btn-sm btn-danger px-3 w-100 fw-semibold att-toggle-btn" onclick="toggleAtt(<?= $sid ?>)">Absent</button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Live Attendance Counter Bar -->
                        <div class="tp-mobile-card d-flex justify-content-around align-items-center flex-wrap gap-2 mt-3 py-2 text-center fw-bold">
                            <span class="text-success">Present: <span id="livePresentCount">0</span></span>
                            <span class="text-muted">|</span>
                            <span class="text-danger">Absent: <span id="liveAbsentCount"><?= count($students) ?></span></span>
                            <span class="text-muted">|</span>
                            <span class="text-primary">Total: <span id="liveTotalCount"><?= count($students) ?></span></span>
                        </div>

                        <button type="submit" class="btn btn-success btn-lg w-100 mt-3 fw-bold">
                            <i class="fa-solid fa-save me-1"></i> Save Attendance
                        </button>
                    </form>
                <?php elseif ($selectedSemester !== ''): ?>
                    <div class="alert alert-info mt-4 mb-0">
                        <i class="fa-solid fa-circle-info me-1"></i> No students found for <strong><?= htmlspecialchars($selectedSemester) ?></strong> (Section: <?= htmlspecialchars($selectedSection ?: 'Any') ?>, Shift: <?= htmlspecialchars($selectedShift ?: 'Any') ?>).
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function syncSubject(selectEl) {
    const opt = selectEl.options[selectEl.selectedIndex];
    document.getElementById('course_code').value = opt ? opt.value : '';
    document.getElementById('course_name').value = opt ? (opt.getAttribute('data-name') || '') : '';
}
(function(){
    const el = document.getElementById('subjectPicker');
    if (el && el.value) { syncSubject(el); }
})();

function updateLiveCounter() {
    const inputs = document.querySelectorAll('input[name="present[]"]');
    const total = inputs.length;
    let present = 0;
    inputs.forEach(inp => { if (inp.value !== '') present++; });
    const pEl = document.getElementById('livePresentCount');
    const aEl = document.getElementById('liveAbsentCount');
    const tEl = document.getElementById('liveTotalCount');
    if (pEl) pEl.textContent = present;
    if (aEl) aEl.textContent = total - present;
    if (tEl) tEl.textContent = total;
}

function filterAttendanceRows(query) {
    const q = (query || '').trim().toLowerCase();
    document.querySelectorAll('.att-student-row').forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
}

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
    updateLiveCounter();
}

function markAll(isPresent) {
    document.querySelectorAll('input[name="present[]"]').forEach(input => {
        const sid = input.getAttribute('data-sid');
        const btn = document.getElementById('btn_' + sid);
        if (isPresent) {
            input.value = sid;
            btn.classList.remove('btn-danger');
            btn.classList.add('btn-success');
            btn.textContent = 'Present';
        } else {
            input.value = '';
            btn.classList.remove('btn-success');
            btn.classList.add('btn-danger');
            btn.textContent = 'Absent';
        }
    });
    updateLiveCounter();
}
</script>

<?php include("includes/footer.php"); ?>
