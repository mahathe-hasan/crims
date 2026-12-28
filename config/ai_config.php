<?php
/**
 * CRIMS AI – Academic Assistant Configuration Loader
 * Keeps API keys strictly server-side (environment variables or ignored config/ai_secret.php).
 * Copyright (c) 2026 MD. MAHATHE HASAN TUHIN. All Rights Reserved.
 */

if (basename($_SERVER['PHP_SELF'] ?? '') === 'ai_config.php') {
    http_response_code(403);
    exit('Forbidden');
}

if (!function_exists('crims_ai_get_config')) {
    function crims_ai_get_config(): array {
        $cfg = [
            'provider'       => 'auto', // 'auto' | 'gemini' | 'groq' | 'openai'
            'gemini_api_key' => (string)(getenv('CRIMS_GEMINI_API_KEY') ?: ''),
            'gemini_model'   => (string)(getenv('CRIMS_GEMINI_MODEL') ?: 'gemini-3.5-flash-lite'),
            'groq_api_key'   => (string)(getenv('CRIMS_GROQ_API_KEY') ?: ''),
            'groq_model'     => (string)(getenv('CRIMS_GROQ_MODEL') ?: 'openai/gpt-oss-120b'),
            'openai_api_key' => (string)(getenv('CRIMS_OPENAI_API_KEY') ?: ''),
            'openai_model'   => (string)(getenv('CRIMS_OPENAI_MODEL') ?: 'gpt-4o-mini'),
        ];

        $secretFile = __DIR__ . '/ai_secret.php';
        if (file_exists($secretFile)) {
            $loaded = include $secretFile;
            if (is_array($loaded)) {
                foreach ($cfg as $k => $v) {
                    if (isset($loaded[$k]) && is_string($loaded[$k]) && trim($loaded[$k]) !== '') {
                        $cfg[$k] = trim($loaded[$k]);
                    }
                }
            }
        }

        return $cfg;
    }
}

if (!function_exists('crims_ai_settings_file')) {
    function crims_ai_settings_file(): string {
        $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'security';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        return $dir . DIRECTORY_SEPARATOR . 'ai_settings.json';
    }
}

if (!function_exists('crims_ai_get_settings')) {
    function crims_ai_get_settings(): array {
        $defaults = [
            'enabled'         => true,
            'tone'            => 'love', // 'love' | 'friendly' | 'formal'
            'welcome_title'   => 'হ্যালো জান! 👋',
            'welcome_message' => 'আমি তোমার CRIMS AI – Academic Assistant। পরীক্ষা, অ্যাসাইনমেন্ট, জব/সেশনাল, ক্লাস রুটিন বা পড়াশোনার যেকোনো প্রশ্ন করতে পারো!',
        ];
        $file = crims_ai_settings_file();
        if (!file_exists($file)) {
            return $defaults;
        }
        $raw = json_decode((string)@file_get_contents($file), true);
        if (!is_array($raw)) {
            return $defaults;
        }
        $tone = in_array(($raw['tone'] ?? ''), ['love', 'friendly', 'formal'], true) ? $raw['tone'] : 'love';
        return [
            'enabled'         => isset($raw['enabled']) ? (bool)$raw['enabled'] : true,
            'tone'            => $tone,
            'welcome_title'   => trim((string)($raw['welcome_title'] ?? '')) ?: $defaults['welcome_title'],
            'welcome_message' => trim((string)($raw['welcome_message'] ?? '')) ?: $defaults['welcome_message'],
        ];
    }
}

if (!function_exists('crims_ai_save_settings')) {
    function crims_ai_save_settings(array $settings): bool {
        $file = crims_ai_settings_file();
        return @file_put_contents($file, json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) !== false;
    }
}

if (!function_exists('crims_ai_mask_key')) {
    function crims_ai_mask_key(string $key): string {
        $k = trim($key);
        if ($k === '') return '';
        $len = strlen($k);
        if ($len <= 10) return str_repeat('*', $len);
        return substr($k, 0, 6) . '••••' . substr($k, -4);
    }
}

if (!function_exists('crims_ai_save_secret_keys')) {
    function crims_ai_save_secret_keys(array $updates): bool {
        $secretFile = __DIR__ . '/ai_secret.php';
        $current = [
            'provider'       => 'auto',
            'gemini_api_key' => '',
            'gemini_model'   => 'gemini-3.5-flash-lite',
            'groq_api_key'   => '',
            'groq_model'     => 'openai/gpt-oss-120b',
            'openai_api_key' => '',
            'openai_model'   => 'gpt-4o-mini',
        ];
        if (file_exists($secretFile)) {
            $loaded = include $secretFile;
            if (is_array($loaded)) {
                foreach ($current as $k => $v) {
                    if (isset($loaded[$k]) && is_string($loaded[$k])) {
                        $current[$k] = $loaded[$k];
                    }
                }
            }
        }

        if (isset($updates['provider']) && in_array($updates['provider'], ['auto', 'gemini', 'groq', 'openai'], true)) {
            $current['provider'] = $updates['provider'];
        }
        foreach (['gemini_model', 'groq_model', 'openai_model'] as $mk) {
            if (isset($updates[$mk]) && trim((string)$updates[$mk]) !== '') {
                $current[$mk] = substr(trim((string)$updates[$mk]), 0, 80);
            }
        }
        foreach (['gemini_api_key', 'groq_api_key', 'openai_api_key'] as $kk) {
            if (!empty($updates['clear_' . $kk])) {
                $current[$kk] = '';
            } elseif (isset($updates[$kk]) && trim((string)$updates[$kk]) !== '') {
                $current[$kk] = substr(trim((string)$updates[$kk]), 0, 250);
            }
        }

        $php = "<?php\n/**\n * CRIMS AI Secret Configuration (Gitignored & .htaccess blocked)\n * Updated via Primary Admin Panel on " . date('Y-m-d H:i:s') . "\n */\nreturn " . var_export($current, true) . ";\n";
        return @file_put_contents($secretFile, $php, LOCK_EX) !== false;
    }
}

if (!function_exists('crims_portal_usage_file')) {
    function crims_portal_usage_file(): string {
        $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'security';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        return $dir . DIRECTORY_SEPARATOR . 'portal_usage.json';
    }
}

if (!function_exists('crims_record_portal_usage')) {
    /**
     * Privacy-safe daily usage counter for Student Portal & Student Academic Profile.
     * Stores anonymous daily hashes only (no raw IP / no personal info), kept for 30 days.
     */
    function crims_record_portal_usage(string $portalKey, ?string $uniqueSeed = null): void {
        if (!in_array($portalKey, ['student_portal', 'student_profile'], true)) {
            return;
        }
        try {
            date_default_timezone_set('Asia/Dhaka');
            $today = date('Y-m-d');
            if ($uniqueSeed !== null && $uniqueSeed !== '') {
                $hash = substr(hash('sha256', $today . '|id|' . $uniqueSeed), 0, 12);
            } else {
                $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
                $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 120);
                $hash = substr(hash('sha256', $today . '|vis|' . $ip . '|' . $ua), 0, 12);
            }

            $file = crims_portal_usage_file();
            $fp = @fopen($file, 'c+');
            if (!$fp) return;
            if (flock($fp, LOCK_EX)) {
                $raw = stream_get_contents($fp);
                $data = $raw ? json_decode($raw, true) : [];
                if (!is_array($data)) $data = [];
                if (!isset($data[$portalKey]) || !is_array($data[$portalKey])) {
                    $data[$portalKey] = [];
                }
                $day = $data[$portalKey][$today] ?? ['views' => 0, 'hashes' => []];
                $day['views'] = (int)($day['views'] ?? 0) + 1;
                $hashes = is_array($day['hashes'] ?? null) ? $day['hashes'] : [];
                if (!in_array($hash, $hashes, true) && count($hashes) < 5000) {
                    $hashes[] = $hash;
                }
                $day['hashes'] = $hashes;
                $day['unique'] = count($hashes);
                $data[$portalKey][$today] = $day;

                // Keep only last 30 days
                if (count($data[$portalKey]) > 30) {
                    ksort($data[$portalKey]);
                    $data[$portalKey] = array_slice($data[$portalKey], -30, null, true);
                }

                $data['updated_at'] = date('Y-m-d H:i:s');
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, json_encode($data, JSON_UNESCAPED_UNICODE));
                fflush($fp);
                flock($fp, LOCK_UN);
            }
            fclose($fp);
        } catch (Throwable $e) {
            // Non-blocking
        }
    }
}

if (!function_exists('crims_get_portal_usage')) {
    function crims_get_portal_usage(): array {
        date_default_timezone_set('Asia/Dhaka');
        $file = crims_portal_usage_file();
        $raw = file_exists($file) ? json_decode((string)@file_get_contents($file), true) : [];
        if (!is_array($raw)) $raw = [];

        $today = date('Y-m-d');
        $out = [
            'today_portal_unique'  => (int)($raw['student_portal'][$today]['unique'] ?? 0),
            'today_portal_views'   => (int)($raw['student_portal'][$today]['views'] ?? 0),
            'today_profile_unique' => (int)($raw['student_profile'][$today]['unique'] ?? 0),
            'today_profile_views'  => (int)($raw['student_profile'][$today]['views'] ?? 0),
            'days7'                => [],
            'portal_7d_unique'     => 0,
            'profile_7d_unique'    => 0,
            'portal_30d_views'     => 0,
            'profile_30d_views'    => 0,
        ];

        for ($i = 0; $i < 7; $i++) {
            $dKey = date('Y-m-d', strtotime("-{$i} days"));
            $pU = (int)($raw['student_portal'][$dKey]['unique'] ?? 0);
            $pV = (int)($raw['student_portal'][$dKey]['views'] ?? 0);
            $sU = (int)($raw['student_profile'][$dKey]['unique'] ?? 0);
            $sV = (int)($raw['student_profile'][$dKey]['views'] ?? 0);
            $out['days7'][$dKey] = [
                'portal_unique'  => $pU,
                'portal_views'   => $pV,
                'profile_unique' => $sU,
                'profile_views'  => $sV,
            ];
            $out['portal_7d_unique']  += $pU;
            $out['profile_7d_unique'] += $sU;
        }

        foreach (($raw['student_portal'] ?? []) as $dInfo) {
            if (is_array($dInfo)) $out['portal_30d_views'] += (int)($dInfo['views'] ?? 0);
        }
        foreach (($raw['student_profile'] ?? []) as $dInfo) {
            if (is_array($dInfo)) $out['profile_30d_views'] += (int)($dInfo['views'] ?? 0);
        }
        return $out;
    }
}
