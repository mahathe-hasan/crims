<?php
require_once("../config/session.php");
require_once("../config/database.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

crims_require_csrf();

$action = trim((string)($_POST['action'] ?? ''));
$id     = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    header("Location: index.php");
    exit();
}

if ($action === 'toggle_status') {
    $stmt = $conn->prepare("UPDATE teachers SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: index.php?status_changed=1");
    exit();
}

if ($action === 'reset_password') {
    $newPass = (string)($_POST['new_password'] ?? '');
    if (strlen($newPass) >= 4) {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE teachers SET password = ? WHERE id = ?");
        $stmt->execute([$hash, $id]);
        header("Location: index.php?password_reset=1");
        exit();
    }
    header("Location: index.php");
    exit();
}

if ($action === 'delete') {
    $stmt = $conn->prepare("DELETE FROM teachers WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: index.php?deleted=1");
    exit();
}

header("Location: index.php");
exit();
