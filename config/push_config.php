<?php
/**
 * CRIMS Web Push Notification Helper (OneSignal REST API v16)
 * Keeps REST API Key & Cron Secret strictly server-side (gitignored config/push_secret.php).
 * Copyright (c) 2026 MD. MAHATHE HASAN TUHIN. All Rights Reserved.
 */

if (basename($_SERVER['PHP_SELF'] ?? '') === 'push_config.php') {
    http_response_code(403);
    exit('Forbidden');
}

if (!function_exists('crims_push_get_config')) {
    function crims_push_get_config(): array {
        $cfg = [
            'enabled'      => true,
            'app_id'       => (string)(getenv('CRIMS_ONESIGNAL_APP_ID') ?: '82a8254c-6b00-4f18-ba30-b308ea104dea'),
            'rest_api_key' => (string)(getenv('CRIMS_ONESIGNAL_REST_KEY') ?: ''),
            'cron_secret'  => (string)(getenv('CRIMS_PUSH_CRON_SECRET') ?: ''),
            'site_url'     => 'https://crimsdgpi.infinityfreeapp.com',
        ];

        $secretFile = __DIR__ . '/push_secret.php';
        if (file_exists($secretFile)) {
            $loaded = include $secretFile;
            if (is_array($loaded)) {
                foreach ($cfg as $k => $v) {
                    if (isset($loaded[$k])) {
                        $cfg[$k] = is_bool($v) ? (bool)$loaded[$k] : trim((string)$loaded[$k]);
                    }
                }
            }
        }
        $cfg['site_url'] = rtrim($cfg['site_url'], '/');
        return $cfg;
    }
}

if (!function_exists('crims_push_send')) {
    /**
     * Send a Web Push Notification to all subscribed CRIMS Portal users via OneSignal.
     * Non-blocking (6s timeout) so Admin notice saving never stalls.
     */
    function crims_push_send(string $title, string $message, string $relativeUrl = '/public_notice/index.php'): array {
        $cfg = crims_push_get_config();
        if (empty($cfg['enabled']) || $cfg['app_id'] === '' || $cfg['rest_api_key'] === '') {
            return ['ok' => false, 'error' => 'OneSignal REST API Key is not configured yet.'];
        }
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'cURL extension is unavailable.'];
        }

        $targetUrl = (preg_match('#^https?://#i', $relativeUrl))
            ? $relativeUrl
            : ($cfg['site_url'] . '/' . ltrim($relativeUrl, '/'));

        $payload = [
            'app_id'             => $cfg['app_id'],
            'target_channel'     => 'push',
            'included_segments'  => ['All'],
            'headings'           => ['en' => mb_substr(trim($title), 0, 120, 'UTF-8')],
            'contents'           => ['en' => mb_substr(trim($message), 0, 240, 'UTF-8')],
            'url'                => $targetUrl,
            'chrome_web_icon'    => $cfg['site_url'] . '/assets/images/pwa-192.png?v=2',
            'chrome_web_badge'   => $cfg['site_url'] . '/assets/images/pwa-192.png?v=2',
        ];

        $ch = @curl_init('https://api.onesignal.com/notifications');
        if (!$ch) {
            return ['ok' => false, 'error' => 'Failed to initialize cURL.'];
        }
        @curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json; charset=utf-8',
                'Authorization: Key ' . $cfg['rest_api_key'],
                'Accept: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        $raw  = @curl_exec($ch);
        $code = (int)@curl_getinfo($ch, CURLINFO_HTTP_CODE);
        @curl_close($ch);

        if (!is_string($raw) || $code < 200 || $code >= 300) {
            return ['ok' => false, 'http' => $code, 'error' => is_string($raw) ? mb_substr($raw, 0, 200) : 'Request failed'];
        }
        $decoded = json_decode($raw, true);
        return ['ok' => true, 'http' => $code, 'id' => $decoded['id'] ?? '', 'recipients' => $decoded['recipients'] ?? null];
    }
}
