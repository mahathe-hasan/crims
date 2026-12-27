<?php
/**
 * Copy this file to `config/ai_secret.php` and paste your FREE API key below.
 * `config/ai_secret.php` is gitignored and blocked by .htaccess for maximum security.
 *
 * Free Google Gemini API Key: https://aistudio.google.com/apikey
 * Free Groq API Key:          https://console.groq.com/keys
 * OpenAI API Key (Paid):      https://platform.openai.com/api-keys
 */

return [
    'provider'       => 'auto', // 'auto' tries Gemini -> Groq -> OpenAI -> Local Fallback
    'gemini_api_key' => '',     // Paste Google Gemini API Key here (Free & Best for Bangla)
    'gemini_model'   => 'gemini-3.5-flash-lite',
    'groq_api_key'   => '',     // Optional: Paste Groq API Key here (Free & Ultra-Fast)
    'groq_model'     => 'openai/gpt-oss-120b',
    'openai_api_key' => '',     // Optional: Paste OpenAI API Key here
    'openai_model'   => 'gpt-4o-mini',
];
