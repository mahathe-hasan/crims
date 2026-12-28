<?php

require_once("../config/session.php");
require_once("../config/database.php");

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title'])){
    crims_require_csrf();

    $title = trim($_POST['title']);
    $category = trim($_POST['category']);
    $notice_date = $_POST['notice_date'];
    $description = trim($_POST['description']);
    $is_urgent = isset($_POST['is_urgent']) ? 1 : 0;

    $stmt = $conn->prepare("INSERT INTO notices (notice_date, category, title, description, is_urgent) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$notice_date, $category, $title, $description, $is_urgent]);
    $newNoticeId = (int)$conn->lastInsertId();

    // Send Web Push Notification via OneSignal (non-blocking)
    if (file_exists(__DIR__ . '/../config/push_config.php')) {
        require_once __DIR__ . '/../config/push_config.php';
        $catLabel  = $category !== '' ? $category : 'Notice';
        $dtFull    = $notice_date ? date('d-m-Y', strtotime($notice_date)) : '';
        $pushTitle = ($is_urgent ? '🚨 CRIMS Urgent' : '📢 CRIMS') . ($dtFull ? " • {$dtFull}" : '') . " • {$catLabel}";
        $pushBody  = '▸ ' . $title;
        $targetUrl = $newNoticeId > 0 ? "/public_notice/view.php?id={$newNoticeId}" : '/public_notice/index.php';
        crims_push_send($pushTitle, $pushBody, $targetUrl);
    }

    header("Location: index.php?success=1");
    exit();

}

header("Location: add.php");
exit();

?>