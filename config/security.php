<?php
/**
 * CRIMS Centralized Security, Authorization, CSRF, Rate-Limiting & Anti-Bot Protection
 * Strictly database-immutable: uses local file-based state in /storage/security/.
 *
 * Copyright (c) 2026 MD. MAHATHE HASAN TUHIN. All Rights Reserved.
 * Unauthorized copying, rebranding, or redistribution is strictly prohibited.
 */

if (defined('CRIMS_SECURITY_LOADED')) {
    return;
}
define('CRIMS_SECURITY_LOADED', true);
define('CRIMS_AUTHOR', 'MD. MAHATHE HASAN TUHIN');
define('CRIMS_AUTHOR_SIGNATURE', 'CRIMS-DGPI-CST-2026-MMHT-' . substr(hash('sha256', 'CRIMS|MD. MAHATHE HASAN TUHIN|DGPI'), 0, 12));

// Production-safe error handling: never expose raw stack traces or SQL errors
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');

// Global 500 error page handler across Admin, Teacher, Student Profile & Student Portal
if (PHP_SAPI !== 'cli') {
    set_exception_handler(function (Throwable $e): void {
        error_log('CRIMS Uncaught Exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        $isAjax = (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false)
            || (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false);
        if (function_exists('crims_render_error')) {
            crims_render_error(500, $isAjax, 'Internal server error.');
        }
        http_response_code(500);
        exit('Internal Server Error');
    });
}

if (!function_exists('crims_security_dir')) {
    function crims_security_dir(): string {
        $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'security';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $htaccess = $dir . DIRECTORY_SEPARATOR . '.htaccess';
        if (!file_exists($htaccess)) {
            @file_put_contents($htaccess, "Order Allow,Deny\nDeny from all\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n");
        }
        return $dir;
    }
}

if (!function_exists('crims_log_security')) {
    function crims_log_security(string $event, array $context = []): void {
        $dir = crims_security_dir();
        $logFile = $dir . DIRECTORY_SEPARATOR . 'security.log';
        $entry = [
            'time' => date('Y-m-d H:i:s'),
            'ip' => crims_client_ip(),
            'event' => $event,
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
            'method' => $_SERVER['REQUEST_METHOD'] ?? '',
            'context' => $context,
        ];
        @file_put_contents($logFile, json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}

if (!function_exists('crims_send_security_headers')) {
    function crims_send_security_headers(): void {
        if (headers_sent()) {
            return;
        }
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(self), camera=()');
        header('X-XSS-Protection: 1; mode=block');
        header('X-Author: ' . CRIMS_AUTHOR);
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}

if (!function_exists('crims_start_session')) {
    function crims_start_session(): void {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_only_cookies', '1');
        @ini_set('session.cookie_httponly', '1');
        @ini_set('session.cookie_samesite', 'Lax');
        if ($isHttps) {
            @ini_set('session.cookie_secure', '1');
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();

        // Session inactivity timeout (2 hours)
        $timeout = 7200;
        if (isset($_SESSION['_last_activity']) && (time() - (int)$_SESSION['_last_activity']) > $timeout) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['_last_activity'] = time();
    }
}

if (!function_exists('crims_client_ip')) {
    function crims_client_ip(): string {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return '0.0.0.0';
        }
        return $ip;
    }
}

if (!function_exists('crims_e')) {
    function crims_e($value): string {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/* ==========================================
   CSRF Protection
========================================== */

if (!function_exists('crims_csrf_token')) {
    function crims_csrf_token(): string {
        crims_start_session();
        if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }
}

if (!function_exists('crims_csrf_field')) {
    function crims_csrf_field(): string {
        return '<input type="hidden" name="csrf_token" value="' . crims_e(crims_csrf_token()) . '">';
    }
}

if (!function_exists('crims_verify_csrf')) {
    function crims_verify_csrf(?string $token = null): bool {
        crims_start_session();
        if ($token === null) {
            $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        }
        if (!is_string($token) || $token === '' || empty($_SESSION['_csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['_csrf_token'], $token);
    }
}

if (!function_exists('crims_render_error')) {
    function crims_render_error(int $code, bool $jsonResponse = false, string $jsonMessage = 'Request error'): void {
        http_response_code($code);
        if ($jsonResponse) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => $jsonMessage]);
            exit();
        }
        $map = [400 => 400, 401 => 401, 403 => 403, 404 => 404, 405 => 400, 413 => 400, 415 => 400, 429 => 429, 500 => 500, 503 => 503];
        $pageCode = $map[$code] ?? 500;
        $errFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'error' . DIRECTORY_SEPARATOR . $pageCode . '.php';
        if (file_exists($errFile)) {
            include $errFile;
            exit();
        }
        echo htmlspecialchars($jsonMessage, ENT_QUOTES, 'UTF-8');
        exit();
    }
}

if (!function_exists('crims_require_csrf')) {
    function crims_require_csrf(bool $jsonResponse = false): void {
        if (!crims_verify_csrf()) {
            crims_log_security('csrf_failed');
            crims_render_error(403, $jsonResponse, 'Invalid security token. Please refresh and try again.');
        }
    }
}

/* ==========================================
   Request Validation, Bot Detection & Rate Limiting
========================================== */

if (!function_exists('crims_validate_request')) {
    function crims_validate_request(array $allowedMethods = ['GET', 'POST'], int $maxBytes = 6291456, bool $jsonResponse = false): void {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (!in_array($method, $allowedMethods, true)) {
            crims_log_security('invalid_method', ['method' => $method]);
            crims_render_error(405, $jsonResponse, 'Method not allowed.');
        }

        $contentLength = isset($_SERVER['CONTENT_LENGTH']) ? (int)$_SERVER['CONTENT_LENGTH'] : 0;
        if ($contentLength > $maxBytes) {
            crims_log_security('payload_too_large', ['bytes' => $contentLength]);
            crims_render_error(413, $jsonResponse, 'Request payload too large.');
        }

        if ($method === 'POST' && $contentLength > 0 && isset($_SERVER['CONTENT_TYPE'])) {
            $ct = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'])[0]));
            $validTypes = ['application/x-www-form-urlencoded', 'multipart/form-data', 'application/json'];
            if (!in_array($ct, $validTypes, true)) {
                crims_log_security('invalid_content_type', ['content_type' => $ct]);
                crims_render_error(415, $jsonResponse, 'Unsupported media type.');
            }
        }
    }
}

if (!function_exists('crims_is_suspicious_bot')) {
    function crims_is_suspicious_bot(): bool {
        if (PHP_SAPI === 'cli') {
            return false;
        }
        $ua = strtolower(trim($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if ($ua === '' || strlen($ua) < 8) {
            return true;
        }
        $badPatterns = [
            'sqlmap', 'nikto', 'acunetix', 'nmap', 'masscan', 'dirbuster', 'gobuster',
            'wfuzz', 'hydra', 'medusa', 'nessus', 'openvas', 'zgrab', 'censys',
            'scrapy', 'python-requests', 'go-http-client', 'libwww-perl', 'lwp-trivial',
            'wget/', 'curl/', 'headlesschrome', 'phantomjs', 'selenium', 'puppeteer',
            'playwright', 'httrack', 'havij', 'netsparker', 'burpsuite', 'wpscan'
        ];
        foreach ($badPatterns as $pattern) {
            if (strpos($ua, $pattern) !== false) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('crims_rate_limit')) {
    /**
     * File-based sliding-window rate limiter (no database required).
     * Returns ['allowed' => bool, 'remaining' => int, 'retry_after' => int].
     */
    function crims_rate_limit(string $bucket, int $maxAttempts, int $windowSeconds, ?string $identifier = null): array {
        $dir = crims_security_dir() . DIRECTORY_SEPARATOR . 'ratelimit';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $id = $identifier ?? crims_client_ip();
        $key = hash('sha256', $bucket . '|' . $id);
        $file = $dir . DIRECTORY_SEPARATOR . $key . '.json';
        $now = time();

        $fp = @fopen($file, 'c+');
        if (!$fp) {
            return ['allowed' => true, 'remaining' => $maxAttempts, 'retry_after' => 0];
        }

        $allowed = true;
        $remaining = $maxAttempts;
        $retryAfter = 0;

        if (flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            $timestamps = $raw ? json_decode($raw, true) : [];
            if (!is_array($timestamps)) {
                $timestamps = [];
            }

            $cutoff = $now - $windowSeconds;
            $timestamps = array_values(array_filter($timestamps, function ($ts) use ($cutoff) {
                return is_int($ts) && $ts > $cutoff;
            }));

            if (count($timestamps) >= $maxAttempts) {
                $allowed = false;
                $remaining = 0;
                $oldest = min($timestamps);
                $retryAfter = max(1, ($oldest + $windowSeconds) - $now);
            } else {
                $timestamps[] = $now;
                $remaining = max(0, $maxAttempts - count($timestamps));
            }

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($timestamps));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);

        return ['allowed' => $allowed, 'remaining' => $remaining, 'retry_after' => $retryAfter];
    }
}

if (!function_exists('crims_enforce_rate_limit')) {
    function crims_enforce_rate_limit(string $bucket, int $maxAttempts, int $windowSeconds, bool $jsonResponse = false): void {
        $res = crims_rate_limit($bucket, $maxAttempts, $windowSeconds);
        if (!$res['allowed']) {
            crims_log_security('rate_limit_exceeded', ['bucket' => $bucket, 'retry_after' => $res['retry_after']]);
            http_response_code(429);
            header('Retry-After: ' . $res['retry_after']);
            if ($jsonResponse) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'error' => 'Too many requests. Please try again shortly.',
                    'tabs' => '<p class="text-danger text-center py-3">Too many requests. Please try again shortly.</p>',
                    'contents' => ''
                ]);
            } else {
                crims_render_error(429, false, 'Too many requests. Please wait ' . (int)$res['retry_after'] . ' seconds and try again.');
            }
            exit();
        }
    }
}

/* ==========================================
   Login Brute-Force & Bot Protection
========================================== */

if (!function_exists('crims_login_bot_fields')) {
    /**
     * Renders invisible honeypot + timestamp fields without altering UI layout.
     */
    function crims_login_bot_fields(string $formKey): string {
        crims_start_session();
        $now = time();
        $_SESSION['_form_ts_' . $formKey] = $now;
        $hpStyle = 'position:absolute;left:-9999px;top:-9999px;width:1px;height:1px;opacity:0;pointer-events:none;';
        return crims_csrf_field()
            . '<input type="text" name="website_hp" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="' . $hpStyle . '">'
            . '<input type="hidden" name="_ft" value="' . $now . '">';
    }
}

if (!function_exists('crims_check_login_bot')) {
    function crims_check_login_bot(string $formKey): ?string {
        if (!crims_verify_csrf()) {
            crims_log_security('login_csrf_failed', ['form' => $formKey]);
            return 'Session expired. Please refresh the page and try again.';
        }
        // Honeypot check: bots fill hidden fields
        if (!empty($_POST['website_hp'])) {
            crims_log_security('login_honeypot_triggered', ['form' => $formKey]);
            usleep(600000);
            return 'Request could not be processed. Please try again.';
        }
        // Suspicious automated user-agent check
        if (crims_is_suspicious_bot()) {
            crims_log_security('login_suspicious_bot_ua', ['form' => $formKey]);
            usleep(600000);
            return 'Automated requests are not permitted.';
        }
        // Timing check: reject instant sub-second scripted submissions
        $sessionTs = isset($_SESSION['_form_ts_' . $formKey]) ? (int)$_SESSION['_form_ts_' . $formKey] : 0;
        if ($sessionTs > 0 && (time() - $sessionTs) < 1) {
            // Allow if user submitted fast on second attempt, only slow down slightly
            usleep(300000);
        }
        return null;
    }
}

if (!function_exists('crims_login_throttle_file')) {
    function crims_login_throttle_file(string $scope, string $key): string {
        $dir = crims_security_dir() . DIRECTORY_SEPARATOR . 'login_throttle';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        return $dir . DIRECTORY_SEPARATOR . hash('sha256', $scope . '|' . strtolower(trim($key))) . '.json';
    }
}

if (!function_exists('crims_login_is_locked')) {
    /**
     * Checks temporary lockout status (never permanent).
     * Returns remaining lock seconds (0 if not locked).
     */
    function crims_login_is_locked(string $scope, string $accountKey): int {
        $ip = crims_client_ip();
        $checks = [
            crims_login_throttle_file($scope . '_acct', $ip . '|' . $accountKey),
            crims_login_throttle_file($scope . '_ip', $ip),
        ];
        $now = time();
        $maxWait = 0;
        foreach ($checks as $file) {
            if (!file_exists($file)) {
                continue;
            }
            $data = json_decode((string)@file_get_contents($file), true);
            if (!is_array($data)) {
                continue;
            }
            $lockedUntil = (int)($data['locked_until'] ?? 0);
            if ($lockedUntil > $now) {
                $maxWait = max($maxWait, $lockedUntil - $now);
            }
        }
        return $maxWait;
    }
}

if (!function_exists('crims_login_record_failure')) {
    /**
     * Records failed login attempt, applies progressive delay, and temporary lockout after threshold.
     */
    function crims_login_record_failure(string $scope, string $accountKey): void {
        $ip = crims_client_ip();
        $now = time();
        $window = 900; // 15 minutes

        $targets = [
            ['file' => crims_login_throttle_file($scope . '_acct', $ip . '|' . $accountKey), 'max' => 5, 'lock' => 900],
            ['file' => crims_login_throttle_file($scope . '_ip', $ip), 'max' => 12, 'lock' => 900],
        ];

        $maxFails = 0;
        foreach ($targets as $t) {
            $fp = @fopen($t['file'], 'c+');
            if (!$fp) {
                continue;
            }
            if (flock($fp, LOCK_EX)) {
                $raw = stream_get_contents($fp);
                $data = $raw ? json_decode($raw, true) : [];
                if (!is_array($data)) {
                    $data = [];
                }
                $attempts = array_values(array_filter($data['attempts'] ?? [], function ($ts) use ($now, $window) {
                    return is_int($ts) && $ts > ($now - $window);
                }));
                $attempts[] = $now;
                $count = count($attempts);
                $maxFails = max($maxFails, $count);

                $lockedUntil = (int)($data['locked_until'] ?? 0);
                if ($count >= $t['max']) {
                    $lockedUntil = $now + $t['lock'];
                }

                $newData = ['attempts' => $attempts, 'locked_until' => $lockedUntil];
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, json_encode($newData));
                fflush($fp);
                flock($fp, LOCK_UN);
            }
            fclose($fp);
        }

        crims_log_security('login_failed', ['scope' => $scope, 'fails' => $maxFails]);

        // Progressive delay (0.5s, 1s, 1.5s, 2s capped at 2.5s)
        $delayMs = min(2500, $maxFails * 500);
        if ($delayMs > 0) {
            usleep($delayMs * 1000);
        }
    }
}

if (!function_exists('crims_login_clear_failures')) {
    function crims_login_clear_failures(string $scope, string $accountKey): void {
        $ip = crims_client_ip();
        $file = crims_login_throttle_file($scope . '_acct', $ip . '|' . $accountKey);
        if (file_exists($file)) {
            @unlink($file);
        }
    }
}

/* ==========================================
   Centralized Role & Session Authorization
========================================== */

if (!function_exists('crims_establish_admin_session')) {
    function crims_establish_admin_session(int $adminId, string $adminName): void {
        crims_start_session();
        // Prevent session fixation & isolate from student/teacher sessions
        unset($_SESSION['student_portal_id'], $_SESSION['student_id'], $_SESSION['teacher_id'], $_SESSION['teacher_name'], $_SESSION['teacher_access_type']);
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $adminId;
        $_SESSION['admin_name'] = $adminName;
        $_SESSION['auth_role'] = 'admin';
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['_last_activity'] = time();
    }
}

if (!function_exists('crims_establish_student_session')) {
    function crims_establish_student_session(int $studentId): void {
        crims_start_session();
        // Prevent session fixation & strictly isolate from admin/teacher privileges
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['teacher_id'], $_SESSION['teacher_name'], $_SESSION['teacher_access_type']);
        session_regenerate_id(true);
        $_SESSION['student_portal_id'] = $studentId;
        $_SESSION['auth_role'] = 'student';
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['_last_activity'] = time();
    }
}

if (!function_exists('crims_establish_teacher_session')) {
    function crims_establish_teacher_session(int $teacherId, string $teacherName, string $accessType): void {
        crims_start_session();
        // Prevent session fixation & strictly isolate from admin/student sessions
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['student_portal_id'], $_SESSION['student_id']);
        session_regenerate_id(true);
        $_SESSION['teacher_id'] = $teacherId;
        $_SESSION['teacher_name'] = $teacherName;
        $_SESSION['teacher_access_type'] = $accessType;
        $_SESSION['auth_role'] = 'teacher';
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['_last_activity'] = time();
    }
}

if (!function_exists('crims_verify_admin_in_db')) {
    /**
     * Independently verifies on the server that the session's admin_id exists in the existing `admins` table.
     */
    function crims_verify_admin_in_db(PDO $conn): bool {
        if (empty($_SESSION['admin_id']) || !is_numeric($_SESSION['admin_id'])) {
            return false;
        }
        if (($_SESSION['auth_role'] ?? '') !== 'admin') {
            return false;
        }
        if (isset($_SESSION['student_portal_id'])) {
            return false;
        }
        static $verified = null;
        if ($verified !== null) {
            return $verified;
        }
        try {
            $stmt = $conn->prepare('SELECT id, full_name FROM admins WHERE id = ? LIMIT 1');
            $stmt->execute([(int)$_SESSION['admin_id']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $_SESSION['admin_name'] = $row['full_name'];
                $verified = true;
                return true;
            }
        } catch (Throwable $e) {
            crims_log_security('admin_db_verify_error');
        }
        $verified = false;
        return false;
    }
}

if (!function_exists('crims_require_admin')) {
    function crims_require_admin(?PDO $conn = null, string $loginRedirect = '../auth/login.php'): void {
        crims_send_security_headers();
        crims_start_session();

        // Never allow student/teacher sessions or missing role to pass
        $isAdminSession = isset($_SESSION['admin_id'])
            && is_numeric($_SESSION['admin_id'])
            && (int)$_SESSION['admin_id'] > 0
            && ($_SESSION['auth_role'] ?? '') === 'admin'
            && !isset($_SESSION['student_portal_id'])
            && !isset($_SESSION['teacher_id']);

        if (!$isAdminSession) {
            crims_log_security('unauthorized_admin_access');
            header('Location: ' . $loginRedirect);
            exit();
        }

        // Load DB if not passed so every Admin page/API independently verifies against DB
        if ($conn === null) {
            $dbFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
            if (file_exists($dbFile)) {
                require_once $dbFile;
                if (isset($GLOBALS['conn']) && $GLOBALS['conn'] instanceof PDO) {
                    $conn = $GLOBALS['conn'];
                }
            }
        }

        if ($conn instanceof PDO && !crims_verify_admin_in_db($conn)) {
            crims_log_security('invalid_admin_record');
            unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['auth_role']);
            header('Location: ' . $loginRedirect);
            exit();
        }

        // Rate-limit admin requests gently (180/min per IP) to stop scripted abuse while never affecting normal use
        crims_enforce_rate_limit('admin_req', 180, 60);
    }
}

if (!function_exists('crims_validate_date')) {
    function crims_validate_date(string $date): bool {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        $parts = explode('-', $date);
        return checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0]);
    }
}

if (!function_exists('crims_format_semester')) {
    function crims_format_semester(?string $sem): string {
        $sem = trim((string)$sem);
        if ($sem === '') {
            return 'N/A';
        }
        return (stripos($sem, 'semester') !== false) ? $sem : ($sem . ' Semester');
    }
}

// Always apply security headers on every PHP script that loads this file
crims_send_security_headers();
