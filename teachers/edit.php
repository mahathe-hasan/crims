<?php
require_once("../config/session.php");
require_once("../config/database.php");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: index.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM teachers WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$teacher) {
    header("Location: index.php");
    exit();
}

$subjects = $conn->query("SELECT id, subject_code, subject_name FROM subjects ORDER BY subject_code ASC, subject_name ASC")->fetchAll(PDO::FETCH_ASSOC);
$curSubStmt = $conn->prepare("SELECT subject_id FROM teacher_subjects WHERE teacher_id = ?");
$curSubStmt->execute([$id]);
$assignedIds = array_map('intval', $curSubStmt->fetchAll(PDO::FETCH_COLUMN));

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    crims_require_csrf();

    $full_name    = trim((string)($_POST['full_name'] ?? ''));
    $designation  = trim((string)($_POST['designation'] ?? ''));
    $employee_id  = trim((string)($_POST['employee_id'] ?? ''));
    $mobile       = trim((string)($_POST['mobile'] ?? ''));
    $email        = trim((string)($_POST['email'] ?? ''));
    $username     = trim((string)($_POST['username'] ?? ''));
    $new_password = (string)($_POST['new_password'] ?? '');
    $access_type  = trim((string)($_POST['access_type'] ?? 'single'));
    $is_active    = isset($_POST['is_active']) ? 1 : 0;

    $validTypes = ['single', 'multiple', 'all', 'ci_mam'];
    if (!in_array($access_type, $validTypes, true)) {
        $access_type = 'single';
    }

    $selectedSubjects = [];
    if ($access_type === 'single') {
        $sid = (int)($_POST['single_subject_id'] ?? 0);
        if ($sid > 0) { $selectedSubjects[] = $sid; }
    } elseif ($access_type === 'multiple') {
        foreach (($_POST['multi_subject_ids'] ?? []) as $sid) {
            $sid = (int)$sid;
            if ($sid > 0) { $selectedSubjects[] = $sid; }
        }
        $selectedSubjects = array_values(array_unique($selectedSubjects));
    }

    if ($full_name === '' || $username === '') {
        $error = 'Full Name and Username are required.';
    } elseif ($new_password !== '' && strlen($new_password) < 4) {
        $error = 'New password must be at least 4 characters.';
    } elseif (in_array($access_type, ['single', 'multiple'], true) && empty($selectedSubjects)) {
        $error = 'Please assign at least one subject for Single/Multiple Subject Access.';
    } else {
        $chk = $conn->prepare("SELECT id FROM teachers WHERE username = ? AND id != ? LIMIT 1");
        $chk->execute([$username, $id]);
        if ($chk->fetch()) {
            $error = 'Username is already taken by another teacher.';
        } else {
            try {
                $photoName = $teacher['photo'] ?? null;
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK && ($_FILES['photo']['size'] ?? 0) <= 5242880) {
                    $tmpPath = $_FILES['photo']['tmp_name'];
                    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                    $imgInfo = @getimagesize($tmpPath);
                    if (in_array($ext, ['jpg', 'jpeg', 'png'], true) && $imgInfo !== false && in_array($imgInfo['mime'] ?? '', ['image/jpeg', 'image/png'], true)) {
                        $safeExt = ($imgInfo['mime'] === 'image/png') ? 'png' : 'jpg';
                        $newPhoto = 'teacher_' . bin2hex(random_bytes(12)) . '.' . $safeExt;
                        $destPath = __DIR__ . '/../uploads/' . $newPhoto;
                        list($origW, $origH) = $imgInfo;
                        $srcImg = ($safeExt === 'png') ? @imagecreatefrompng($tmpPath) : @imagecreatefromjpeg($tmpPath);
                        if ($srcImg !== false) {
                            $targetImg = imagecreatetruecolor(300, 300);
                            if ($safeExt === 'png') { imagealphablending($targetImg, false); imagesavealpha($targetImg, true); }
                            if ($origW > $origH) { $srcX = ($origW - $origH) / 2; $srcY = 0; $srcW = $origH; $srcH = $origH; }
                            else { $srcX = 0; $srcY = max(0, ($origH - $origW) * 0.15); $srcW = $origW; $srcH = $origW; }
                            imagecopyresampled($targetImg, $srcImg, 0, 0, (int)$srcX, (int)$srcY, 300, 300, (int)$srcW, (int)$srcH);
                            if ($safeExt === 'png') { imagepng($targetImg, $destPath, 6); } else { imagejpeg($targetImg, $destPath, 90); }
                            imagedestroy($srcImg); imagedestroy($targetImg);

                            $oldPhoto = basename((string)($teacher['photo'] ?? ''));
                            if ($oldPhoto !== '' && file_exists(__DIR__ . '/../uploads/' . $oldPhoto)) {
                                @unlink(__DIR__ . '/../uploads/' . $oldPhoto);
                            }
                            $photoName = $newPhoto;
                        }
                    }
                }

                $conn->beginTransaction();
                if ($new_password !== '') {
                    $hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $upd = $conn->prepare("
                        UPDATE teachers
                        SET full_name = ?, designation = ?, employee_id = ?, mobile = ?, email = ?, username = ?, password = ?, photo = ?, access_type = ?, is_active = ?
                        WHERE id = ?
                    ");
                    $upd->execute([$full_name, $designation, $employee_id, $mobile, $email, $username, $hash, $photoName, $access_type, $is_active, $id]);
                } else {
                    $upd = $conn->prepare("
                        UPDATE teachers
                        SET full_name = ?, designation = ?, employee_id = ?, mobile = ?, email = ?, username = ?, photo = ?, access_type = ?, is_active = ?
                        WHERE id = ?
                    ");
                    $upd->execute([$full_name, $designation, $employee_id, $mobile, $email, $username, $photoName, $access_type, $is_active, $id]);
                }

                $delTs = $conn->prepare("DELETE FROM teacher_subjects WHERE teacher_id = ?");
                $delTs->execute([$id]);

                if (!empty($selectedSubjects)) {
                    $tsIns = $conn->prepare("INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)");
                    foreach ($selectedSubjects as $sid) {
                        $tsIns->execute([$id, $sid]);
                    }
                }
                $conn->commit();
                header("Location: index.php?updated=1");
                exit();
            } catch (PDOException $e) {
                if ($conn->inTransaction()) { $conn->rollBack(); }
                error_log("Teacher edit error: " . $e->getMessage());
                $error = 'Unable to update teacher account. Please try again.';
            }
        }
    }
}

include("../includes/header.php");
include("../includes/sidebar.php");
include("../includes/navbar.php");
?>

<div class="container-fluid px-2 px-md-4 py-3">
    <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
        <div class="card-header bg-warning text-dark py-3 px-3 px-md-4 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Teacher Information</h5>
            <a href="index.php" class="btn btn-sm btn-dark fw-semibold"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
        </div>
        <div class="card-body p-3 p-md-4">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" autocomplete="off">
                <?= crims_csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($teacher['full_name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Designation</label>
                        <input type="text" name="designation" list="designationList" class="form-control" value="<?= htmlspecialchars($teacher['designation'] ?? '') ?>" placeholder="e.g. Chief Instructor, Instructor, Junior Instructor">
                        <datalist id="designationList">
                            <option value="Chief Instructor">
                            <option value="Instructor">
                            <option value="Junior Instructor">
                            <option value="Guest Teacher">
                            <option value="Craft Instructor">
                        </datalist>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Employee ID</label>
                        <input type="text" name="employee_id" class="form-control" value="<?= htmlspecialchars($teacher['employee_id'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Mobile</label>
                        <input type="text" name="mobile" class="form-control" value="<?= htmlspecialchars($teacher['mobile'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($teacher['email'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($teacher['username']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">New Password <small class="text-muted fw-normal">(Leave blank to keep current)</small></label>
                        <input type="password" name="new_password" class="form-control" minlength="4" placeholder="Optional password reset">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-bold">Teacher Photo <small class="text-muted fw-normal">(Optional, JPG/PNG)</small></label>
                        <input type="file" name="photo" accept=".jpg,.jpeg,.png" class="form-control">
                        <?php $curPhoto = basename((string)($teacher['photo'] ?? '')); ?>
                        <?php if ($curPhoto !== '' && file_exists(__DIR__ . '/../uploads/' . $curPhoto)): ?>
                            <div class="mt-2">
                                <img src="../uploads/<?= htmlspecialchars($curPhoto) ?>" alt="Teacher Photo" width="60" height="60" style="object-fit: cover; border-radius: 50%;" class="border border-2 border-primary shadow-sm">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label fw-bold">Access Permission Type <span class="text-danger">*</span></label>
                        <select name="access_type" id="accessTypeSelect" class="form-select" onchange="toggleSubjectSelectors()" required>
                            <option value="single" <?= ($teacher['access_type'] === 'single') ? 'selected' : '' ?>>Option A: Single Subject Access</option>
                            <option value="multiple" <?= ($teacher['access_type'] === 'multiple') ? 'selected' : '' ?>>Option B: Multiple Subject Access</option>
                            <option value="all" <?= ($teacher['access_type'] === 'all') ? 'selected' : '' ?>>Option C: All Subjects Access</option>
                            <option value="ci_mam" <?= ($teacher['access_type'] === 'ci_mam') ? 'selected' : '' ?>>Academic Monitor (View-Only Access)</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="is_active" id="isActiveSwitch" <?= ((int)$teacher['is_active'] === 1) ? 'checked' : '' ?>>
                            <label class="form-check-label fw-bold" for="isActiveSwitch">Account Active (Enabled)</label>
                        </div>
                    </div>

                    <!-- Single Subject Selector -->
                    <div class="col-12" id="singleSubjectBox">
                        <label class="form-label fw-bold text-primary">Assign Subject (Single)</label>
                        <select name="single_subject_id" class="form-select">
                            <option value="">-- Select a Subject --</option>
                            <?php $firstAssigned = $assignedIds[0] ?? 0; ?>
                            <?php foreach ($subjects as $s): ?>
                                <option value="<?= (int)$s['id'] ?>" <?= ((int)$s['id'] === $firstAssigned) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($s['subject_code'] . ' - ' . $s['subject_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Multiple Subjects Selector -->
                    <div class="col-12 d-none" id="multiSubjectBox">
                        <label class="form-label fw-bold text-info">Assign Subjects (Select Multiple)</label>
                        <div class="row g-2 p-3 rounded border border-secondary" style="background-color:#0f172a;">
                            <?php foreach ($subjects as $s): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="multi_subject_ids[]" value="<?= (int)$s['id'] ?>" id="sub_<?= (int)$s['id'] ?>" <?= in_array((int)$s['id'], $assignedIds, true) ? 'checked' : '' ?>>
                                        <label class="form-check-label small text-white" for="sub_<?= (int)$s['id'] ?>">
                                            <strong><?= htmlspecialchars($s['subject_code']) ?></strong> — <?= htmlspecialchars($s['subject_name']) ?>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="col-12 d-none" id="allSubjectsInfo">
                        <div class="alert alert-info mb-0 small" id="accessInfoText"></div>
                    </div>

                    <div class="col-12 pt-3 border-top d-flex justify-content-end gap-2">
                        <a href="index.php" class="btn btn-secondary px-4">Cancel</a>
                        <button type="submit" class="btn btn-warning text-dark px-4 fw-bold">
                            <i class="fa-solid fa-save me-1"></i> Save Changes
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleSubjectSelectors() {
    const val = document.getElementById('accessTypeSelect').value;
    document.getElementById('singleSubjectBox').classList.toggle('d-none', val !== 'single');
    document.getElementById('multiSubjectBox').classList.toggle('d-none', val !== 'multiple');
    const infoBox = document.getElementById('allSubjectsInfo');
    const infoText = document.getElementById('accessInfoText');
    if (val === 'all') {
        infoBox.classList.remove('d-none');
        infoText.innerHTML = '<i class="fa-solid fa-circle-info me-1"></i><strong>All Subjects Access:</strong> Full view, take, edit, and PDF access across all subjects.';
    } else if (val === 'ci_mam') {
        infoBox.classList.remove('d-none');
        infoText.innerHTML = '<i class="fa-solid fa-eye me-1"></i><strong>Academic Monitor (View-Only):</strong> Complete monitoring & PDF download across all subjects, semesters, and groups. No write/edit/delete permissions.';
    } else {
        infoBox.classList.add('d-none');
    }
}
toggleSubjectSelectors();
</script>

<?php include("../includes/footer.php"); ?>
