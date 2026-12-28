<?php
/**
 * CRIMS OneSignal Push Notification Secret Template
 * Copy this file to `config/push_secret.php` (gitignored) and set your real OneSignal REST API Key (`os_v2_app_...`).
 */
return [
    'enabled'      => true,
    'app_id'       => '82a8254c-6b00-4f18-ba30-b308ea104dea',
    'rest_api_key' => '', // Paste OneSignal App API Key (starts with os_v2_app_...)
    'cron_secret'  => 'CHANGE_TO_RANDOM_SECRET_TOKEN',
    'site_url'     => 'https://crimsdgpi.infinityfreeapp.com',
];
