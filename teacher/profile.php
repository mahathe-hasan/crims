<?php
require_once("../config/teacher_session.php");

$assignedSubjects = crims_teacher_assigned_subjects($conn, $currentTeacher);
$isCiMam = crims_teacher_is_ci_mam($currentTeacher);
$teacherPhoto = basename((string)($currentTeacher['photo'] ?? ''));
$hasPhoto = ($teacherPhoto !== '' && file_exists(__DIR__ . '/../uploads/' . $teacherPhoto));

include("includes/header.php");
?>

<div class="row g-4 justify-content-center">
    <div class="col-lg-8">
        <!-- Profile Overview Card -->
        <div class="card mb-4">
            <div class="card-body p-4 text-center">
                <div class="mx-auto mb-3" style="width: 112px; height: 112px; border-radius: 50%; overflow: hidden; border: 3px solid #27D9E8; background: #101C2C; display: flex; align-items: center; justify-content: center;">
                    <?php if ($hasPhoto): ?>
                        <img src="../uploads/<?= htmlspecialchars($teacherPhoto) ?>" alt="Teacher Photo" style="width:100%; height:100%; object-fit:cover;">
                    <?php else: ?>
                        <span style="font-size: 2.5rem; font-weight: 800; color: #27D9E8;">
                            <?= htmlspecialchars(strtoupper(substr((string)$currentTeacher['full_name'], 0, 1))) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <h4 class="fw-bold mb-1"><?= htmlspecialchars((string)$currentTeacher['full_name']) ?></h4>
                <div class="text-primary small fw-semibold mb-1">
                    <?= htmlspecialchars((string)(!empty($currentTeacher['designation']) ? $currentTeacher['designation'] : ($isCiMam ? 'Department Monitor' : 'Teacher'))) ?>
                </div>
                <div class="text-muted small mb-3">DGPI • CST Department</div>

                <?php if (isset($_GET['password_updated'])): ?>
                    <div class="alert alert-success py-2 small text-start">
                        <i class="fa-solid fa-circle-check me-1"></i> Password updated successfully!
                    </div>
                <?php endif; ?>

                <div class="text-start border-top pt-3 small">
                    <?php if (!empty($currentTeacher['designation'])): ?>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Designation</span>
                        <strong><?= htmlspecialchars((string)$currentTeacher['designation']) ?></strong>
                    </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Employee ID</span>
                        <strong><?= htmlspecialchars((string)($currentTeacher['employee_id'] ?: 'N/A')) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Username</span>
                        <strong><?= htmlspecialchars((string)$currentTeacher['username']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Mobile</span>
                        <strong><?= htmlspecialchars((string)($currentTeacher['mobile'] ?: 'N/A')) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between py-2">
                        <span class="text-muted">Email</span>
                        <strong><?= htmlspecialchars((string)($currentTeacher['email'] ?: 'N/A')) ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!$isCiMam): ?>
        <!-- My Subjects -->
        <div class="card mb-4">
            <div class="card-header py-3">
                <h6 class="mb-0 fw-bold"><i class="fa-solid fa-book-open text-primary me-2"></i>My Subjects</h6>
            </div>
            <div class="card-body">
                <?php if (!empty($assignedSubjects)): ?>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($assignedSubjects as $s): ?>
                            <span class="badge px-3 py-2" style="background: rgba(39,217,232,0.14); color: #27D9E8; border: 1px solid rgba(39,217,232,0.3);">
                                <?= htmlspecialchars($s['subject_code'] . ' — ' . $s['subject_name']) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">No subjects assigned yet.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Quick Actions: Change Password (Separate Page) -->
        <div class="card mb-4">
            <div class="card-body p-3">
                <a href="change_password.php" class="btn btn-outline-primary w-100 py-2 fw-semibold d-flex justify-content-between align-items-center">
                    <span><i class="fa-solid fa-lock me-2"></i>Change Password</span>
                    <i class="fa-solid fa-chevron-right small"></i>
                </a>
            </div>
        </div>

        <!-- Logout Button at Very Bottom -->
        <div class="mt-2">
            <a href="logout.php" class="btn btn-danger w-100 py-2 fw-bold rounded-3">
                <i class="fa-solid fa-right-from-bracket me-2"></i>Logout
            </a>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
