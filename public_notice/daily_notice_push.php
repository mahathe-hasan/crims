<?php
/**
 * CRIMS Daily 7:00 AM Calendar Notice Push Reminder (Cron Endpoint)
 * Call via cron-job.org every day at 07:00 Asia/Dhaka:
 *   https://crimsdgpi.infinityfreeapp.com/public_notice/daily_notice_push.php?key=YOUR_CRON_SECRET
 * Copyright (c) 2026 MD. MAHATHE HASAN TUHIN. All Rights Reserved.
 */

require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/push_config.php';

date_default_timezone_set('Asia/Dhaka');
header('Content-Type: application/json; charset=utf-8');

$cfg = crims_push_get_config();
$providedKey = trim((string)($_GET['key'] ?? ''));
$force = !empty($_GET['force']);

if ($cfg['cron_secret'] === '' || $providedKey === '' || !hash_equals($cfg['cron_secret'], $providedKey)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Forbidden: invalid cron key.']);
    exit();
}

$today = date('Y-m-d');
$markerFile = crims_security_dir() . DIRECTORY_SEPARATOR . 'daily_push_last.txt';
if (!$force && file_exists($markerFile) && trim((string)@file_get_contents($markerFile)) === $today) {
    echo json_encode(['ok' => true, 'skipped' => true, 'message' => "Daily reminder already sent for {$today}."]);
    exit();
}

// Fetch today's calendar notices
$stmt = $conn->prepare("SELECT id, category, title, description FROM notices WHERE notice_date = ? ORDER BY id ASC");
$stmt->execute([$today]);
$notices = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($notices)) {
    @file_put_contents($markerFile, $today, LOCK_EX);
    echo json_encode(['ok' => true, 'sent' => false, 'count' => 0, 'message' => "No notices scheduled for {$today}."]);
    exit();
}

$count = count($notices);
$todayFull = date('d-m-Y');
$pushTitle = "⏰ CRIMS Daily Reminder • {$todayFull}";
if ($count === 1) {
    $n = $notices[0];
    $cat = trim((string)($n['category'] ?: 'Notice'));
    $pushBody  = "You have 1 notice today: {$cat} — " . trim((string)$n['title']);
    $targetUrl = '/public_notice/view.php?id=' . (int)$n['id'];
} else {
    $cats = array_values(array_unique(array_map(fn($n) => trim((string)($n['category'] ?: 'Notice')), $notices)));
    $pushBody  = "You have {$count} notices today: " . implode(', ', array_slice($cats, 0, 4));
    $targetUrl = '/public_notice/today_notices.php';
}

$res = crims_push_send($pushTitle, $pushBody, $targetUrl);
if (!empty($res['ok'])) {
    @file_put_contents($markerFile, $today, LOCK_EX);
}

echo json_encode([
    'ok'      => !empty($res['ok']),
    'date'    => $today,
    'count'   => $count,
    'title'   => $pushTitle,
    'body'    => $pushBody,
    'result'  => $res,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
