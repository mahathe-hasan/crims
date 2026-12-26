<?php

require_once("../config/session.php");
require_once("../config/database.php");

include("../includes/header.php");
include("../includes/sidebar.php");
include("../includes/navbar.php");

$stmt = $conn->query("SELECT * FROM students ORDER BY CAST(roll AS UNSIGNED) ASC");
$students = $stmt->fetchAll();

// Collect distinct semesters, sections, shifts for Bulk Semester Promotion
$promoSemesters = [];
$promoSections  = [];
$promoShifts    = [];
$promoDataset   = [];
foreach ($students as $st) {
    $semFmt = crims_format_semester($st['semester'] ?? '');
    if ($semFmt !== '' && !in_array($semFmt, $promoSemesters, true)) $promoSemesters[] = $semFmt;
    $sec = trim((string)($st['section'] ?? ''));
    if ($sec !== '' && !in_array($sec, $promoSections, true)) $promoSections[] = $sec;
    $shf = trim((string)($st['shift'] ?? ''));
    if ($shf !== '' && !in_array($shf, $promoShifts, true)) $promoShifts[] = $shf;
    $promoDataset[] = ['sem' => $semFmt, 'sec' => $sec, 'shf' => $shf];
}
sort($promoSemesters);
sort($promoSections);
sort($promoShifts);

?>

<div class="container-fluid px-2 px-md-4 py-3">

<?php if(isset($_GET['deleted'])){ ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fa-solid fa-trash me-1"></i> Student Deleted Successfully.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php } ?>

<?php if(isset($_GET['updated'])){ ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fa-solid fa-circle-check me-1"></i> Student Updated Successfully.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php } ?>

<?php if(isset($_GET['promoted'])){ ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fa-solid fa-angles-up me-1"></i>
    Promoted <strong><?= (int)$_GET['promoted'] ?></strong> student(s) from
    <strong><?= htmlspecialchars((string)($_GET['from'] ?? '')) ?></strong> to
    <strong><?= htmlspecialchars((string)($_GET['to'] ?? '')) ?></strong>.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php } ?>

<?php if(isset($_GET['promote_err'])){ ?>
<div class="alert alert-warning alert-dismissible fade show" role="alert">
    <i class="fa-solid fa-triangle-exclamation me-1"></i>
    <?= ($_GET['promote_err'] === 'same') ? 'Target semester must be different from current semester.' : 'Please select valid source and target semesters.' ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php } ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <h3 class="fw-bold mb-0">
        <i class="fa-solid fa-user-graduate text-primary me-2"></i>
        Student List
    </h3>
    <div class="d-flex gap-2 flex-wrap">
        <?php if (crims_admin_can('students_add')): ?>
        <a href="add.php" class="btn btn-primary fw-semibold shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Add Student
        </a>
        <?php endif; ?>
        <?php if (crims_admin_is_super()): ?>
        <button type="button" class="btn btn-info text-dark fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#promoteSemesterModal">
            <i class="fa-solid fa-angles-up me-1"></i> Promote Semester
        </button>
        <?php endif; ?>
        <a href="pdf.php?v=<?= time(); ?>" target="_blank" class="btn btn-danger fw-semibold shadow-sm">
            <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
        </a>
    </div>
</div>

<div class="card border-0 shadow-lg rounded-4 overflow-hidden">
    <div class="card-body p-3 p-md-4">
        
        <div class="mb-3">
            <input
                type="text"
                id="searchStudent"
                class="form-control form-control-lg bg-light border-0"
                placeholder="🔍 Search Student by name, roll, registration..."
            >
        </div>

        <?php if(count($students) > 0){ ?>
            <!-- Desktop View Table -->
            <div class="table-responsive d-none d-lg-block">
                <table class="table table-hover align-middle mb-0 text-center searchable-table">
                    <thead class="table-primary">
                        <tr>
                            <th>Photo</th>
                            <th>Roll</th>
                            <th class="text-start">Student Name</th>
                            <th>Registration</th>
                            <th class="text-start">Department</th>
                            <th>Semester</th>
                            <th>Shift</th>
                            <th>Section</th>
                            <th>Session</th>
                            <th width="220">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($students as $student){ ?>
                        <tr>
                            <td>
                                <?php if(!empty($student['photo']) && file_exists("../uploads/" . $student['photo'])){ ?>
                                    <div style="width: 60px; height: 60px; min-width: 60px; border-radius: 50%; overflow: hidden; margin: 0 auto;" class="border border-2 border-primary shadow-sm">
                                        <img src="../uploads/<?= htmlspecialchars($student['photo']); ?>" alt="Photo" width="300" height="300" style="width: 100%; height: 100%; object-fit: cover; object-position: center; image-rendering: -webkit-optimize-contrast;">
                                    </div>
                                <?php } else { ?>
                                    <div style="width: 60px; height: 60px; min-width: 60px; border-radius: 50%; overflow: hidden; margin: 0 auto;" class="border border-2 border-primary shadow-sm">
                                        <img src="../assets/images/dgpi_logo.png" alt="Default" width="300" height="300" style="width: 100%; height: 100%; object-fit: cover; object-position: center; image-rendering: -webkit-optimize-contrast;">
                                    </div>
                                <?php } ?>
                            </td>
                            <td class="fw-bold"><?= htmlspecialchars($student['roll']); ?></td>
                            <td class="text-start fw-semibold"><?= htmlspecialchars($student['full_name']); ?></td>
                            <td><?= htmlspecialchars($student['registration']); ?></td>
                            <td class="text-start"><?= htmlspecialchars($student['department']); ?></td>
                            <td><span class="badge bg-info text-dark"><?= htmlspecialchars(crims_format_semester($student['semester'] ?? '')); ?></span></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($student['shift'] ?? ''); ?></span></td>
                            <td><span class="badge bg-info text-dark"><?= htmlspecialchars($student['section'] ?? ''); ?></span></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($student['session'] ?? ''); ?></span></td>
                            <td>
                                <div class="d-flex justify-content-center gap-1">
                                    <a href="view.php?id=<?= $student['id']; ?>" class="btn btn-sm btn-info text-white" title="View">
                                        <i class="fa-solid fa-eye"></i> View
                                    </a>
                                    <?php if (crims_admin_can('students_edit')): ?>
                                    <a href="edit.php?id=<?= $student['id']; ?>" class="btn btn-sm btn-warning text-dark fw-bold" title="Edit">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </a>
                                    <?php endif; ?>
                                    <?php if (crims_admin_can('students_delete')): ?>
                                    <a href="delete.php?id=<?= (int)$student['id']; ?>&csrf_token=<?= urlencode(crims_csrf_token()) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this student?');" title="Delete">
                                        <i class="fa-solid fa-trash"></i> Delete
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile & Tablet View Cards -->
            <div class="row g-3 d-lg-none searchable-cards">
                <?php foreach($students as $student){ ?>
                <div class="col-12 col-md-6 search-card-item">
                    <div class="card border border-secondary shadow-sm rounded-3 h-100 bg-secondary text-white">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <?php if(!empty($student['photo']) && file_exists("../uploads/" . $student['photo'])){ ?>
                                        <div style="width: 55px; height: 55px; min-width: 55px; border-radius: 50%; overflow: hidden;" class="border border-white border-2 shadow-sm">
                                            <img src="../uploads/<?= htmlspecialchars($student['photo']); ?>" alt="Photo" width="300" height="300" style="width: 100%; height: 100%; object-fit: cover; object-position: center; image-rendering: -webkit-optimize-contrast;">
                                        </div>
                                    <?php } else { ?>
                                        <div style="width: 55px; height: 55px; min-width: 55px; border-radius: 50%; overflow: hidden;" class="border border-white border-2 shadow-sm">
                                            <img src="../assets/images/dgpi_logo.png" alt="Default" width="300" height="300" style="width: 100%; height: 100%; object-fit: cover; object-position: center; image-rendering: -webkit-optimize-contrast;">
                                        </div>
                                    <?php } ?>
                                    <span class="badge bg-primary fs-6">Roll: <?= htmlspecialchars($student['roll']); ?></span>
                                </div>
                                <span class="badge bg-dark"><?= htmlspecialchars(crims_format_semester($student['semester'] ?? '')); ?></span>
                            </div>
                            
                            <h5 class="card-title fw-bold text-white mb-2"><?= htmlspecialchars($student['full_name']); ?></h5>
                            
                            <div class="mb-3 small text-white-50">
                                <div>Reg No: <strong class="text-white"><?= htmlspecialchars($student['registration']); ?></strong></div>
                                <div>Department: <strong class="text-white"><?= htmlspecialchars($student['department']); ?></strong></div>
                                <div class="mt-1">
                                    Shift: <span class="badge bg-info text-dark"><?= htmlspecialchars($student['shift'] ?? ''); ?></span> | 
                                    Section: <span class="badge bg-dark"><?= htmlspecialchars($student['section'] ?? ''); ?></span> | 
                                    Session: <strong class="text-white"><?= htmlspecialchars($student['session'] ?? ''); ?></strong>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-1 border-top border-secondary pt-2 flex-wrap">
                                <a href="view.php?id=<?= $student['id']; ?>" class="btn btn-info btn-sm text-white">
                                    <i class="fa-solid fa-eye me-1"></i>View
                                </a>
                                <?php if (crims_admin_can('students_edit')): ?>
                                <a href="edit.php?id=<?= $student['id']; ?>" class="btn btn-warning btn-sm text-dark fw-bold">
                                    <i class="fa-solid fa-pen me-1"></i>Edit
                                </a>
                                <?php endif; ?>
                                <?php if (crims_admin_can('students_delete')): ?>
                                <a href="delete.php?id=<?= (int)$student['id']; ?>&csrf_token=<?= urlencode(crims_csrf_token()) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this student?');">
                                    <i class="fa-solid fa-trash me-1"></i>Delete
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>

        <?php } else { ?>
            <div class="text-center text-muted py-4">
                No students found.
            </div>
        <?php } ?>

    </div>
</div>

</div>

<script>
document.getElementById("searchStudent").addEventListener("keyup", function() {
    let value = this.value.toLowerCase();
    
    let rows = document.querySelectorAll(".searchable-table tbody tr");
    rows.forEach(function(row) {
        row.style.display = row.innerText.toLowerCase().includes(value) ? "" : "none";
    });

    let cards = document.querySelectorAll(".search-card-item");
    cards.forEach(function(card) {
        card.style.display = card.innerText.toLowerCase().includes(value) ? "" : "none";
    });
});
</script>

<?php if (crims_admin_is_super()): ?>
<!-- Bulk Student Semester Promotion Modal -->
<div class="modal fade" id="promoteSemesterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">
                    <i class="fa-solid fa-angles-up text-primary me-2"></i>Bulk Student Semester Promotion
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="promote.php" onsubmit="return confirmPromoteSemester();">
                <?= crims_csrf_field() ?>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">From Semester <span class="text-danger">*</span></label>
                            <select name="from_semester" id="promoFromSem" class="form-select" required onchange="updatePromotePreview()">
                                <option value="">-- Select Current --</option>
                                <?php foreach ($promoSemesters as $ps): ?>
                                    <option value="<?= htmlspecialchars($ps) ?>"><?= htmlspecialchars($ps) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">To Semester <span class="text-danger">*</span></label>
                            <select name="to_semester" id="promoToSem" class="form-select" required onchange="updatePromotePreview()">
                                <option value="">-- Select Target --</option>
                                <?php foreach (['1st Semester','2nd Semester','3rd Semester','4th Semester','5th Semester','6th Semester','7th Semester','8th Semester','Passed Out'] as $ts): ?>
                                    <option value="<?= $ts ?>"><?= $ts ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Section (Optional)</label>
                            <select name="section" id="promoSection" class="form-select" onchange="updatePromotePreview()">
                                <option value="">All Sections</option>
                                <?php foreach ($promoSections as $psec): ?>
                                    <option value="<?= htmlspecialchars($psec) ?>"><?= htmlspecialchars($psec) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Shift (Optional)</label>
                            <select name="shift" id="promoShift" class="form-select" onchange="updatePromotePreview()">
                                <option value="">All Shifts</option>
                                <?php foreach ($promoShifts as $pshf): ?>
                                    <option value="<?= htmlspecialchars($pshf) ?>"><?= htmlspecialchars($pshf) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mt-3 p-3 rounded-3 d-flex align-items-center justify-content-between" style="background:#101C2C;border:1px solid rgba(39,217,232,0.3);">
                        <span class="small text-white-50">Matching Students to Promote:</span>
                        <span class="badge bg-primary fs-6" style="color:#101C2C;" id="promoMatchCount">0</span>
                    </div>
                    <small class="text-white-50 d-block mt-2">
                        <i class="fa-solid fa-circle-info text-primary me-1"></i>
                        Only the Semester field of matching students will be updated. All attendance history, roll numbers, and login data remain safe.
                    </small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="promoSubmitBtn" disabled>
                        <i class="fa-solid fa-angles-up me-1"></i>Promote Now
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
const CRIMS_PROMO_STUDENTS = <?= json_encode($promoDataset) ?>;
const CRIMS_NEXT_SEM_MAP = {
    '1st Semester': '2nd Semester',
    '2nd Semester': '3rd Semester',
    '3rd Semester': '4th Semester',
    '4th Semester': '5th Semester',
    '5th Semester': '6th Semester',
    '6th Semester': '7th Semester',
    '7th Semester': '8th Semester',
    '8th Semester': 'Passed Out'
};

document.getElementById('promoFromSem')?.addEventListener('change', function() {
    const toEl = document.getElementById('promoToSem');
    if (toEl && CRIMS_NEXT_SEM_MAP[this.value]) {
        toEl.value = CRIMS_NEXT_SEM_MAP[this.value];
    }
    updatePromotePreview();
});

function updatePromotePreview() {
    const fromSem = document.getElementById('promoFromSem')?.value || '';
    const toSem   = document.getElementById('promoToSem')?.value || '';
    const sec     = document.getElementById('promoSection')?.value || '';
    const shf     = document.getElementById('promoShift')?.value || '';
    const count   = !fromSem ? 0 : CRIMS_PROMO_STUDENTS.filter(s =>
        s.sem === fromSem && (!sec || s.sec === sec) && (!shf || s.shf === shf)
    ).length;

    const badge = document.getElementById('promoMatchCount');
    const btn   = document.getElementById('promoSubmitBtn');
    if (badge) badge.textContent = count;
    if (btn) btn.disabled = (count === 0 || !toSem || fromSem === toSem);
}

function confirmPromoteSemester() {
    const fromSem = document.getElementById('promoFromSem')?.value || '';
    const toSem   = document.getElementById('promoToSem')?.value || '';
    const count   = document.getElementById('promoMatchCount')?.textContent || '0';
    return confirm('Promote ' + count + ' student(s) from ' + fromSem + ' to ' + toSem + '?');
}
</script>
<?php endif; ?>

<?php include("../includes/footer.php"); ?>