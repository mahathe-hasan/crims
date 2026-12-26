<?php
require_once("../config/session.php");
require_once("../config/database.php");

$teachersStmt = $conn->query("SELECT * FROM teachers ORDER BY id DESC");
$teachers = $teachersStmt ? $teachersStmt->fetchAll(PDO::FETCH_ASSOC) : [];

$subMap = [];
$tsStmt = $conn->query("
    SELECT ts.teacher_id, s.subject_code, s.subject_name
    FROM teacher_subjects ts
    INNER JOIN subjects s ON s.id = ts.subject_id
    ORDER BY s.subject_code ASC
");
if ($tsStmt) {
    foreach ($tsStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $subMap[(int)$row['teacher_id']][] = $row;
    }
}

$activeCount = 0;
$ciCount = 0;
foreach ($teachers as $t) {
    if ((int)$t['is_active'] === 1) { $activeCount++; }
    if ($t['access_type'] === 'ci_mam') { $ciCount++; }
}

function getAccessBadgeHtml(string $type): string {
    switch ($type) {
        case 'single':
            return '<span class="badge bg-info text-dark">Single Subject</span>';
        case 'multiple':
            return '<span class="badge bg-primary">Multiple Subjects</span>';
        case 'all':
            return '<span class="badge bg-success">All Subjects</span>';
        case 'ci_mam':
            return '<span class="badge bg-warning text-dark"><i class="fa-solid fa-eye me-1"></i>Academic Monitor (View-Only)</span>';
        default:
            return '<span class="badge bg-secondary">' . htmlspecialchars($type) . '</span>';
    }
}

include("../includes/header.php");
include("../includes/sidebar.php");
include("../includes/navbar.php");
?>

<div class="container-fluid px-2 px-md-4 py-3">
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-1"></i> Teacher account created successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-info alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-1"></i> Teacher information updated successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-trash me-1"></i> Teacher account deleted successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['status_changed'])): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-toggle-on me-1"></i> Teacher account status updated!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['password_reset'])): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-key me-1"></i> Teacher password has been reset successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Header Row -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-white mb-0">
                <i class="fa-solid fa-chalkboard-user text-info me-2"></i>Teacher Management
            </h3>
            <small class="text-white-50">Manage Teacher & Academic Monitor accounts, photos, subjects, and access permissions</small>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="../teacher/login.php" target="_blank" class="btn btn-outline-primary fw-semibold shadow-sm">
                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Teacher Portal
            </a>
            <a href="add.php" class="btn btn-primary fw-semibold shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Add Teacher
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body py-3 px-3 d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-white-50 fw-semibold d-block">Total Accounts</small>
                        <h4 class="fw-bold text-info mb-0"><?= count($teachers) ?></h4>
                    </div>
                    <i class="fa-solid fa-users fa-lg text-info opacity-75 d-none d-sm-inline"></i>
                </div>
            </div>
        </div>
        <div class="col-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body py-3 px-3 d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-white-50 fw-semibold d-block">Active</small>
                        <h4 class="fw-bold text-success mb-0"><?= $activeCount ?></h4>
                    </div>
                    <i class="fa-solid fa-circle-check fa-lg text-success opacity-75 d-none d-sm-inline"></i>
                </div>
            </div>
        </div>
        <div class="col-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body py-3 px-3 d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-white-50 fw-semibold d-block">Academic Monitors</small>
                        <h4 class="fw-bold text-warning mb-0"><?= $ciCount ?></h4>
                    </div>
                    <i class="fa-solid fa-eye fa-lg text-warning opacity-75 d-none d-sm-inline"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
        <div class="card-body p-3 p-md-4">
            <div class="mb-3">
                <input type="text" id="teacherSearch" class="form-control form-control-lg text-white border-secondary" style="background-color:#0f172a !important; color:#ffffff !important;" placeholder="🔍 Search teacher by name, username, employee ID, mobile, or access type...">
            </div>

            <?php if (count($teachers) > 0): ?>
                <!-- Desktop Table -->
                <div class="table-responsive d-none d-lg-block">
                    <table class="table table-dark table-hover align-middle mb-0" id="teacherTable">
                        <thead>
                            <tr class="text-info">
                                <th class="text-center text-white" width="76">Photo</th>
                                <th class="text-white">Teacher Info</th>
                                <th class="text-white">Username</th>
                                <th class="text-white">Contact</th>
                                <th class="text-white">Access Type</th>
                                <th class="text-white">Assigned Subjects</th>
                                <th class="text-center text-white">Status</th>
                                <th class="text-end text-white" width="190">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teachers as $t):
                                $tid = (int)$t['id'];
                                $assigned = $subMap[$tid] ?? [];
                                $tPhoto = basename((string)($t['photo'] ?? ''));
                                $hasPhoto = ($tPhoto !== '' && file_exists(__DIR__ . '/../uploads/' . $tPhoto));
                            ?>
                            <tr>
                                <td class="text-center">
                                    <div style="width: 48px; height: 48px; border-radius: 50%; overflow: hidden; margin: 0 auto; background:#0f172a;" class="border border-2 border-info shadow-sm d-flex align-items-center justify-content-center">
                                        <?php if ($hasPhoto): ?>
                                            <img src="../uploads/<?= htmlspecialchars($tPhoto) ?>" alt="Photo" style="width:100%;height:100%;object-fit:cover;">
                                        <?php else: ?>
                                            <span class="fw-bold text-info"><?= htmlspecialchars(strtoupper(substr((string)$t['full_name'], 0, 1))) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-bold text-white"><?= htmlspecialchars($t['full_name']) ?></div>
                                    <?php if (!empty($t['designation'])): ?>
                                        <div class="small text-info"><?= htmlspecialchars($t['designation']) ?></div>
                                    <?php endif; ?>
                                    <small class="text-white-50">ID: <?= htmlspecialchars($t['employee_id'] ?: 'N/A') ?></small>
                                </td>
                                <td><span class="badge bg-secondary text-white fw-semibold px-2 py-1"><?= htmlspecialchars($t['username']) ?></span></td>
                                <td class="small text-white">
                                    <div><i class="fa-solid fa-phone me-1 text-info"></i><?= htmlspecialchars($t['mobile'] ?: 'N/A') ?></div>
                                    <div class="text-white-50"><i class="fa-solid fa-envelope me-1"></i><?= htmlspecialchars($t['email'] ?: 'N/A') ?></div>
                                </td>
                                <td><?= getAccessBadgeHtml($t['access_type']) ?></td>
                                <td>
                                    <?php if ($t['access_type'] === 'all'): ?>
                                        <span class="badge bg-success text-white">All Subjects</span>
                                    <?php elseif ($t['access_type'] === 'ci_mam'): ?>
                                        <span class="badge bg-warning text-dark">All Subjects (View-Only)</span>
                                    <?php elseif (!empty($assigned)): ?>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach ($assigned as $sub): ?>
                                                <span class="badge bg-primary text-white" title="<?= htmlspecialchars($sub['subject_name']) ?>">
                                                    <?= htmlspecialchars($sub['subject_code']) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-danger small fw-semibold">No Subject Assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ((int)$t['is_active'] === 1): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Disabled</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="edit.php?id=<?= $tid ?>" class="btn btn-sm btn-warning text-dark fw-bold" title="Edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-info text-white" title="Reset Password"
                                            onclick="openResetModal(<?= $tid ?>, '<?= htmlspecialchars($t['full_name'], ENT_QUOTES) ?>')">
                                        <i class="fa-solid fa-key"></i>
                                    </button>
                                    <form method="POST" action="action.php" class="d-inline">
                                        <?= crims_csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="id" value="<?= $tid ?>">
                                        <button type="submit" class="btn btn-sm <?= ((int)$t['is_active'] === 1) ? 'btn-secondary' : 'btn-success' ?>"
                                                title="<?= ((int)$t['is_active'] === 1) ? 'Disable Account' : 'Enable Account' ?>">
                                            <i class="fa-solid <?= ((int)$t['is_active'] === 1) ? 'fa-ban' : 'fa-check' ?>"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="action.php" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this teacher account?');">
                                        <?= crims_csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $tid ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile & Tablet Cards -->
                <div class="row g-3 d-lg-none" id="teacherCards">
                    <?php foreach ($teachers as $t):
                        $tid = (int)$t['id'];
                        $assigned = $subMap[$tid] ?? [];
                        $tPhoto = basename((string)($t['photo'] ?? ''));
                        $hasPhoto = ($tPhoto !== '' && file_exists(__DIR__ . '/../uploads/' . $tPhoto));
                    ?>
                    <div class="col-12 col-md-6 teacher-card-item">
                        <div class="card border border-secondary shadow-sm rounded-3 h-100 text-white" style="background-color:#0f172a !important;">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <div style="width: 48px; height: 48px; min-width: 48px; border-radius: 50%; overflow: hidden; background:#1e293b;" class="border border-2 border-info d-flex align-items-center justify-content-center">
                                            <?php if ($hasPhoto): ?>
                                                <img src="../uploads/<?= htmlspecialchars($tPhoto) ?>" alt="Photo" style="width:100%;height:100%;object-fit:cover;">
                                            <?php else: ?>
                                                <span class="fw-bold text-info"><?= htmlspecialchars(strtoupper(substr((string)$t['full_name'], 0, 1))) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-0 text-white"><?= htmlspecialchars($t['full_name']) ?></h6>
                                            <?php if (!empty($t['designation'])): ?>
                                                <div class="small text-info"><?= htmlspecialchars($t['designation']) ?></div>
                                            <?php endif; ?>
                                            <small class="text-white-50">ID: <?= htmlspecialchars($t['employee_id'] ?: 'N/A') ?> • User: <strong class="text-warning"><?= htmlspecialchars($t['username']) ?></strong></small>
                                        </div>
                                    </div>
                                    <?php if ((int)$t['is_active'] === 1): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Disabled</span>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-2"><?= getAccessBadgeHtml($t['access_type']) ?></div>
                                <div class="small text-white-50 mb-2">
                                    <div><i class="fa-solid fa-phone me-1 text-info"></i><span class="text-white"><?= htmlspecialchars($t['mobile'] ?: 'N/A') ?></span></div>
                                    <div><i class="fa-solid fa-envelope me-1 text-info"></i><span class="text-white"><?= htmlspecialchars($t['email'] ?: 'N/A') ?></span></div>
                                </div>
                                <div class="mb-3">
                                    <?php if ($t['access_type'] === 'all'): ?>
                                        <span class="badge bg-success text-white">All Subjects</span>
                                    <?php elseif ($t['access_type'] === 'ci_mam'): ?>
                                        <span class="badge bg-warning text-dark">All Subjects (View-Only)</span>
                                    <?php elseif (!empty($assigned)): ?>
                                        <?php foreach ($assigned as $sub): ?>
                                            <span class="badge bg-primary text-white me-1"><?= htmlspecialchars($sub['subject_code']) ?></span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-danger small">No Subject Assigned</span>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex flex-wrap gap-1 border-top pt-2">
                                    <a href="edit.php?id=<?= $tid ?>" class="btn btn-warning btn-sm text-dark fw-bold"><i class="fa-solid fa-pen me-1"></i>Edit</a>
                                    <button type="button" class="btn btn-info btn-sm text-white" onclick="openResetModal(<?= $tid ?>, '<?= htmlspecialchars($t['full_name'], ENT_QUOTES) ?>')"><i class="fa-solid fa-key me-1"></i>Reset</button>
                                    <form method="POST" action="action.php" class="d-inline">
                                        <?= crims_csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="id" value="<?= $tid ?>">
                                        <button type="submit" class="btn btn-sm <?= ((int)$t['is_active'] === 1) ? 'btn-secondary' : 'btn-success' ?>">
                                            <?= ((int)$t['is_active'] === 1) ? 'Disable' : 'Enable' ?>
                                        </button>
                                    </form>
                                    <form method="POST" action="action.php" class="d-inline" onsubmit="return confirm('Delete this teacher account?');">
                                        <?= crims_csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $tid ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-chalkboard-user fa-3x mb-3 opacity-50"></i>
                    <p class="mb-3">No teacher or monitor accounts created yet.</p>
                    <a href="add.php" class="btn btn-primary fw-semibold"><i class="fa-solid fa-user-plus me-1"></i> Add First Teacher</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Password Reset Modal -->
<div class="modal fade" id="resetPassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border border-secondary shadow-lg rounded-4">
            <div class="modal-header bg-primary text-white border-secondary">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-key me-2"></i>Reset Teacher Password</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="action.php">
                <?= crims_csrf_field() ?>
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="id" id="resetTeacherId">
                <div class="modal-body p-4">
                    <p class="small text-white-50 mb-3">Resetting password for: <strong class="text-white" id="resetTeacherName"></strong></p>
                    <div class="mb-2">
                        <label class="form-label fw-semibold text-white">New Password</label>
                        <input type="password" name="new_password" class="form-control text-white border-secondary" style="background-color:#0f172a !important; color:#ffffff !important;" minlength="4" placeholder="Enter new password" required>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold btn-sm">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openResetModal(id, name) {
    document.getElementById('resetTeacherId').value = id;
    document.getElementById('resetTeacherName').textContent = name;
    new bootstrap.Modal(document.getElementById('resetPassModal')).show();
}

document.getElementById('teacherSearch')?.addEventListener('keyup', function() {
    const val = this.value.toLowerCase();
    document.querySelectorAll('#teacherTable tbody tr').forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(val) ? '' : 'none';
    });
    document.querySelectorAll('.teacher-card-item').forEach(card => {
        card.style.display = card.innerText.toLowerCase().includes(val) ? '' : 'none';
    });
});
</script>

<?php include("../includes/footer.php"); ?>
