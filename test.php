<?php
http_response_code(403);
if (file_exists(__DIR__ . '/error/403.php')) {
    include __DIR__ . '/error/403.php';
    exit();
}
exit('Forbidden');
