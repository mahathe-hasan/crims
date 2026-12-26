<?php
require_once("../config/session.php");
require_once("../config/database.php");

$subjects = $conn->query("SELECT id, subject_code, subject_name FROM subjects ORDER BY subject_code ASC, subject_name ASC")->fetchAll(PDO::FETCH_ASSOC);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    crims_require_csrf();

    $full_name   = trim((string)($_POST['full_name'] ?? ''));
    $designation = trim((string)($_POST['designation'] ?? ''));
    $employee_id = trim((string)($_POST['employee_id'] ?? ''));
    $mobile      = trim((string)($_POST['mobile'] ?? ''));
    $email       = trim((string)($_POST['email'] ?? ''));
    $username    = trim((string)($_POST['username'] ?? ''));
    $password    = (string)($_POST['password'] ?? '');
    $access_type = trim((string)($_POST['access_type'] ?? 'single'));
    $is_active   = isset($_POST['is_active']) ? 1 : 0;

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

    if ($full_name === '' || $username === '' || strlen($password) < 4) {
        $error = 'Full Name, Username, and Password (min 4 characters) are required.';
    } elseif (in_array($access_type, ['single', 'multiple'], true) && empty($selectedSubjects)) {
        $error = 'Please assign at least one subject for Single/Multiple Subject Access.';
    } else {
        // Check duplicate username
        $chk = $conn->prepare("SELECT id FROM teachers WHERE username = ? LIMIT 1");
        $chk->execute([$username]);
        if ($chk->fetch()) {
            $error = 'This username already exists. Please choose another username.';
        } else {
            try {
                $photoName = null;
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK && ($_FILES['photo']['size'] ?? 0) <= 5242880) {
                    $tmpPath = $_FILES['photo']['tmp_name'];
                    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                    $imgInfo = @getimagesize($tmpPath);
                    if (in_array($ext, ['jpg', 'jpeg', 'png'], true) && $imgInfo !== false && in_array($imgInfo['mime'] ?? '', ['image/jpeg', 'image/png'], true)) {
                        $safeExt = ($imgInfo['mime'] === 'image/png') ? 'png' : 'jpg';
                        $photoName = 'teacher_' . bin2hex(random_bytes(12)) . '.' . $safeExt;
                        $destPath = __DIR__ . '/../uploads/' . $photoName;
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
                        } else {
                            $photoName = null;
                        }
                    }
                }

                $conn->beginTransaction();
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $conn->prepare("
                    INSERT INTO teachers (full_name, designation, employee_id, mobile, email, username, password, photo, access_type, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([$full_name, $designation, $employee_id, $mobile, $email, $username, $hash, $photoName, $access_type, $is_active]);
                $teacherId = (int)$conn->lastInsertId();

                if (!empty($selectedSubjects)) {
                    $tsIns = $conn->prepare("INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)");
                    foreach ($selectedSubjects as $sid) {
                        $tsIns->execute([$teacherId, $sid]);
                    }
                }
                $conn->commit();
                header("Location: index.php?success=1");
                exit();
            } catch (PDOException $e) {
                if ($conn->inTransaction()) { $conn->rollBack(); }
                error_log("Teacher add error: " . $e->getMessage());
                $error = 'Unable to create teacher account. Please try again.';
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
        <div class="card-header bg-primary text-white py-3 px-3 px-md-4 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold"><i class="fa-solid fa-user-plus me-2"></i>Add New Teacher / Academic Monitor</h5>
            <a href="index.php" class="btn btn-sm btn-light fw-semibold"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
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
                        <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Designation</label>
                        <input type="text" name="designation" list="designationList" class="form-control" value="<?= htmlspecialchars($_POST['designation'] ?? '') ?>" placeholder="e.g. Chief Instructor, Instructor, Junior Instructor">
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
                        <input type="text" name="employee_id" class="form-control" value="<?= htmlspecialchars($_POST['employee_id'] ?? '') ?>" placeholder="e.g. EMP-101">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Mobile</label>
                        <input type="text" name="mobile" class="form-control" value="<?= htmlspecialchars($_POST['mobile'] ?? '') ?>" placeholder="01XXXXXXXXX">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="teacher@dgpi.edu.bd">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" minlength="4" required>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-bold">Teacher Photo <small class="text-muted fw-normal">(Optional, JPG/PNG)</small></label>
                        <input type="file" name="photo" accept=".jpg,.jpeg,.png" class="form-control">
                    </div>

                    <div class="col-md-8">
                        <label class="form-label fw-bold">Access Permission Type <span class="text-danger">*</span></label>
                        <select name="access_type" id="accessTypeSelect" class="form-select" onchange="toggleSubjectSelectors()" required>
                            <option value="single" <?= (($_POST['access_type'] ?? 'single') === 'single') ? 'selected' : '' ?>>Option A: Single Subject Access</option>
                            <option value="multiple" <?= (($_POST['access_type'] ?? '') === 'multiple') ? 'selected' : '' ?>>Option B: Multiple Subject Access</option>
                            <option value="all" <?= (($_POST['access_type'] ?? '') === 'all') ? 'selected' : '' ?>>Option C: All Subjects Access</option>
                            <option value="ci_mam" <?= (($_POST['access_type'] ?? '') === 'ci_mam') ? 'selected' : '' ?>>Academic Monitor (View-Only Access)</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="is_active" id="isActiveSwitch" checked>
                            <label class="form-check-label fw-bold" for="isActiveSwitch">Account Active (Enabled)</label>
                        </div>
                    </div>

                    <!-- Single Subject Selector -->
                    <div class="col-12" id="singleSubjectBox">
                        <label class="form-label fw-bold text-primary">Assign Subject (Single)</label>
                        <select name="single_subject_id" class="form-select">
                            <option value="">-- Select a Subject --</option>
                            <?php foreach ($subjects as $s): ?>
                                <option value="<?= (int)$s['id'] ?>">
                                    <?= htmlspecialchars($s['subject_code'] . ' - ' . $s['subject_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Multiple Subjects Selector -->
                    <div class="col-12 d-none" id="multiSubjectBox">
                        <label class="form-label fw-bold text-info">Assign Subjects (Select Multiple)</label>
                        <div class="row g-2 p-3 rounded border border-secondary" style="background-color:#0f172a;">
                            <?php if (empty($subjects)): ?>
                                <div class="col-12 text-warning small">No subjects found. Please add subjects under Job / Sessional first.</div>
                            <?php else: ?>
                                <?php foreach ($subjects as $s): ?>
                                    <div class="col-md-6 col-lg-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="multi_subject_ids[]" value="<?= (int)$s['id'] ?>" id="sub_<?= (int)$s['id'] ?>">
                                            <label class="form-check-label small text-white" for="sub_<?= (int)$s['id'] ?>">
                                                <strong><?= htmlspecialchars($s['subject_code']) ?></strong> — <?= htmlspecialchars($s['subject_name']) ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Info note for All / CI MAM -->
                    <div class="col-12 d-none" id="allSubjectsInfo">
                        <div class="alert alert-info mb-0 small" id="accessInfoText"></div>
                    </div>

                    <div class="col-12 pt-3 border-top d-flex justify-content-end gap-2">
                        <a href="index.php" class="btn btn-secondary px-4">Cancel</a>
                        <button type="submit" class="btn btn-success px-4 fw-bold">
                            <i class="fa-solid fa-check me-1"></i> Create Teacher Account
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
        infoText.innerHTML = '<i class="fa-solid fa-circle-info me-1"></i><strong>All Subjects Access:</strong> This teacher can view, take, edit, and download PDF attendance for all subjects.';
    } else if (val === 'ci_mam') {
        infoBox.classList.remove('d-none');
        infoText.innerHTML = '<i class="fa-solid fa-eye me-1"></i><strong>Academic Monitor (View-Only):</strong> Monitoring access across all subjects, semesters, and groups with PDF download. Cannot take, edit, or delete any records.';
    } else {
        infoBox.classList.add('d-none');
    }
}
toggleSubjectSelectors();
</script>

<?php include("../includes/footer.php"); ?>
