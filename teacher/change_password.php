<?php
require_once("../config/teacher_session.php");

$msg = '';
$msgType = 'danger';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    crims_require_csrf();
    $currentPass = trim((string)($_POST['current_password'] ?? ''));
    $newPass     = trim((string)($_POST['new_password'] ?? ''));
    $confirmPass = trim((string)($_POST['confirm_password'] ?? ''));

    $pStmt = $conn->prepare("SELECT password FROM teachers WHERE id = ? LIMIT 1");
    $pStmt->execute([(int)$currentTeacher['id']]);
    $storedHash = (string)$pStmt->fetchColumn();

    if (!password_verify($currentPass, $storedHash)) {
        $msg = 'Current password is incorrect.';
    } elseif (strlen($newPass) < 4) {
        $msg = 'New password must be at least 4 characters.';
    } elseif ($newPass !== $confirmPass) {
        $msg = 'New password and confirm password do not match.';
    } else {
        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE teachers SET password = ? WHERE id = ?");
        $upd->execute([$newHash, (int)$currentTeacher['id']]);
        header("Location: profile.php?password_updated=1");
        exit();
    }
}

include("includes/header.php");
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><i class="fa-solid fa-lock text-primary me-2"></i>Change Password</h6>
                <a href="profile.php" class="btn btn-sm btn-outline-primary">
                    <i class="fa-solid fa-arrow-left me-1"></i>Back
                </a>
            </div>
            <div class="card-body p-4">
                <?php if ($msg !== ''): ?>
                    <div class="alert alert-<?= $msgType ?> py-2 small"><?= htmlspecialchars($msg) ?></div>
                <?php endif; ?>

                <form method="POST" autocomplete="off">
                    <?= crims_csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Current Password</label>
                        <input type="password" name="current_password" class="form-control" placeholder="Enter current password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">New Password</label>
                        <input type="password" name="new_password" class="form-control" minlength="4" placeholder="Enter new password" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="4" placeholder="Confirm new password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">
                        <i class="fa-solid fa-check me-1"></i> Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
