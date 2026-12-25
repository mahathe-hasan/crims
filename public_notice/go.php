<?php
require_once(__DIR__ . '/../config/security.php');
crims_validate_request(['GET'], 4096);

if (crims_is_suspicious_bot()) {
    http_response_code(403);
    exit('Forbidden');
}

crims_enforce_rate_limit('public_redirect', 30, 60);

// Strict server-side allowlist (raw URLs are never exposed in HTML source)
$destinations = [
    'drive'       => 'https://drive.google.com/drive/folders/1jFHHTAdlMphqw1ETwdFIRzFvSYqPhCio?usp=sharing',
    'result1'     => 'https://result.bteb.gov.bd/result-search',
    'result2'     => 'https://btebresultszone.com/results',
    'payment'     => 'https://billpay.sonalibank.com.bd/dhkPolytechnic/Payment/',
];

$key = strtolower(trim((string)($_GET['to'] ?? '')));
if (!isset($destinations[$key])) {
    http_response_code(404);
    exit('Link not found');
}

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Location: ' . $destinations[$key], true, 302);
exit();
