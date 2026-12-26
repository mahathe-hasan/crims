<?php
require_once("../config/session.php");
require_once("../config/database.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

crims_require_csrf();

if (!crims_admin_is_super()) {
    header("Location: index.php");
    exit();
}

$fromRaw = trim((string)($_POST['from_semester'] ?? ''));
$toRaw   = trim((string)($_POST['to_semester'] ?? ''));
$section = trim((string)($_POST['section'] ?? ''));
$shift   = trim((string)($_POST['shift'] ?? ''));

$allowedTargets = [
    '1st Semester', '2nd Semester', '3rd Semester', '4th Semester',
    '5th Semester', '6th Semester', '7th Semester', '8th Semester',
    'Passed Out'
];

if ($fromRaw === '' || $toRaw === '' || !in_array($toRaw, $allowedTargets, true)) {
    header("Location: index.php?promote_err=invalid");
    exit();
}

$fromNormalized = crims_format_semester($fromRaw);
if (strcasecmp($fromNormalized, $toRaw) === 0) {
    header("Location: index.php?promote_err=same");
    exit();
}

// Match both full ("4th Semester") and legacy short ("4th") values safely
$fromShort = trim((string)preg_replace('/\s+semester$/i', '', $fromNormalized));

$where = ["(semester = ? OR semester = ? OR semester = ?)"];
$params = [$toRaw, $fromRaw, $fromNormalized, $fromShort];

if ($section !== '') {
    $where[] = "section = ?";
    $params[] = $section;
}
if ($shift !== '') {
    $where[] = "shift = ?";
    $params[] = $shift;
}

$sql = "UPDATE students SET semester = ? WHERE " . implode(' AND ', $where);
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$affected = $stmt->rowCount();

header("Location: index.php?promoted=" . $affected . "&from=" . urlencode($fromNormalized) . "&to=" . urlencode($toRaw));
exit();
