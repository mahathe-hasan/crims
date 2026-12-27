<?php
if (basename($_SERVER['PHP_SELF'] ?? '') === 'db.php') {
    http_response_code(403);
    if (file_exists(__DIR__ . '/error/403.php')) {
        include __DIR__ . '/error/403.php';
        exit();
    }
    exit('Forbidden');
}
require_once __DIR__ . '/config/database.php';
