<?php
/**
 * CRIMS AI – Analytics & Custom Knowledge Manager (Primary / Super Admin Only)
 * Shows count-only topic & subject trends + lets Primary Admin add custom links/answers for CRIMS AI.
 * Copyright (c) 2026 MD. MAHATHE HASAN TUHIN. All Rights Reserved.
 */
require_once("../config/session.php");
require_once("../config/database.php");
require_once("../config/ai_config.php");

if (!crims_admin_is_super()) {
    header("Location: dashboard.php");
    exit();
}

$analyticsFile = crims_security_dir() . DIRECTORY_SEPARATOR . 'ai_analytics.json';
$knowledgeFile = crims_security_dir() . DIRECTORY_SEPARATOR . 'ai_knowledge.json';
$aiSettings    = crims_ai_get_settings();
$msg = '';
$msgType = 'success';

function crims_load_ai_knowledge(string $file): array {
    if (!file_exists($file)) return [];
    $data = json_decode((string)@file_get_contents($file), true);
    return is_array($data) ? array_values($data) : [];
}

function crims_save_ai_knowledge(string $file, array $items): bool {
    return @file_put_contents($file, json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) !== false;
}

$knowledgeList = crims_load_ai_knowledge($knowledgeFile);

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    crims_require_csrf();
    $action = trim((string)($_POST['action'] ?? ''));

    if ($action === 'reset_analytics') {
        @unlink($analyticsFile);
        $msg = 'AI Analytics counters reset successfully.';
        $msgType = 'warning';
    } elseif ($action === 'save_ai_settings') {
        $enabled = isset($_POST['ai_enabled']);
        $tone    = in_array(($_POST['ai_tone'] ?? ''), ['love', 'friendly', 'formal'], true) ? $_POST['ai_tone'] : 'love';
        $wTitle  = mb_substr(trim((string)($_POST['welcome_title'] ?? '')), 0, 80);
        $wMsg    = mb_substr(trim((string)($_POST['welcome_message'] ?? '')), 0, 350);
        $aiSettings = [
            'enabled'         => $enabled,
            'tone'            => $tone,
            'welcome_title'   => $wTitle !== '' ? $wTitle : ($tone === 'love' ? 'হ্যালো জান! 👋' : ($tone === 'friendly' ? 'হ্যালো বন্ধু! 👋' : 'স্বাগতম! 👋')),
            'welcome_message' => $wMsg !== '' ? $wMsg : 'আমি তোমার CRIMS AI – Academic Assistant। পরীক্ষা, অ্যাসাইনমেন্ট, জব/সেশনাল, ক্লাস রুটিন বা পড়াশোনার যেকোনো প্রশ্ন করতে পারো!',
        ];
        crims_ai_save_settings($aiSettings);
        $msg = 'CRIMS AI settings updated successfully!';
    } elseif ($action === 'save_api_keys') {
        $saved = crims_ai_save_secret_keys([
            'provider'             => trim((string)($_POST['ai_provider'] ?? 'auto')),
            'gemini_api_key'       => trim((string)($_POST['gemini_api_key'] ?? '')),
            'gemini_model'         => trim((string)($_POST['gemini_model'] ?? '')),
            'clear_gemini_api_key' => !empty($_POST['clear_gemini_key']),
            'groq_api_key'         => trim((string)($_POST['groq_api_key'] ?? '')),
            'groq_model'           => trim((string)($_POST['groq_model'] ?? '')),
            'clear_groq_api_key'   => !empty($_POST['clear_groq_key']),
            'openai_api_key'       => trim((string)($_POST['openai_api_key'] ?? '')),
            'openai_model'         => trim((string)($_POST['openai_model'] ?? '')),
            'clear_openai_api_key' => !empty($_POST['clear_openai_key']),
        ]);
        if ($saved) {
            $msg = 'AI API Keys & provider settings saved securely to config/ai_secret.php!';
        } else {
            $msg = 'Unable to write config/ai_secret.php. Please check file permissions.';
            $msgType = 'danger';
        }
    } elseif ($action === 'save_knowledge') {
        $itemId   = trim((string)($_POST['item_id'] ?? ''));
        $title    = trim((string)($_POST['title'] ?? ''));
        $keywords = trim((string)($_POST['keywords'] ?? ''));
        $answer   = trim((string)($_POST['answer'] ?? ''));
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '' || $answer === '') {
            $msg = 'Title and Answer / Link are required.';
            $msgType = 'danger';
        } else {
            if ($itemId !== '') {
                foreach ($knowledgeList as &$it) {
                    if (($it['id'] ?? '') === $itemId) {
                        $it['title']      = mb_substr($title, 0, 120);
                        $it['keywords']   = mb_substr($keywords, 0, 250);
                        $it['answer']     = mb_substr($answer, 0, 1200);
                        $it['is_active']  = $isActive;
                        $it['updated_at'] = date('Y-m-d H:i:s');
                        break;
                    }
                }
                unset($it);
                crims_save_ai_knowledge($knowledgeFile, $knowledgeList);
                $msg = 'AI Knowledge item updated successfully!';
            } else {
                $knowledgeList[] = [
                    'id'         => bin2hex(random_bytes(6)),
                    'title'      => mb_substr($title, 0, 120),
                    'keywords'   => mb_substr($keywords, 0, 250),
                    'answer'     => mb_substr($answer, 0, 1200),
                    'is_active'  => 1,
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                crims_save_ai_knowledge($knowledgeFile, $knowledgeList);
                $msg = 'New AI Knowledge / Link added successfully!';
            }
        }
    } elseif ($action === 'toggle_knowledge') {
        $itemId = trim((string)($_POST['item_id'] ?? ''));
        foreach ($knowledgeList as &$it) {
            if (($it['id'] ?? '') === $itemId) {
                $it['is_active'] = !empty($it['is_active']) ? 0 : 1;
                break;
            }
        }
        unset($it);
        crims_save_ai_knowledge($knowledgeFile, $knowledgeList);
        $msg = 'Status updated!';
    } elseif ($action === 'delete_knowledge') {
        $itemId = trim((string)($_POST['item_id'] ?? ''));
        $knowledgeList = array_values(array_filter($knowledgeList, fn($it) => ($it['id'] ?? '') !== $itemId));
        crims_save_ai_knowledge($knowledgeFile, $knowledgeList);
        $msg = 'Item deleted successfully!';
        $msgType = 'warning';
    }
}

// Optional edit mode
$editItem = null;
$editId = trim((string)($_GET['edit_item'] ?? ''));
if ($editId !== '') {
    foreach ($knowledgeList as $it) {
        if (($it['id'] ?? '') === $editId) {
            $editItem = $it;
            break;
        }
    }
}

// Load Analytics
$stats = [];
if (file_exists($analyticsFile)) {
    $decoded = json_decode((string)@file_get_contents($analyticsFile), true);
    if (is_array($decoded)) {
        $stats = $decoded;
    }
}

$totalQueries = (int)($stats['total_queries'] ?? 0);
$todayKey     = date('Y-m-d');
$todayQueries = (int)($stats['daily'][$todayKey] ?? 0);
$topics       = is_array($stats['topics'] ?? null) ? $stats['topics'] : [];
$subjects     = is_array($stats['subjects'] ?? null) ? $stats['subjects'] : [];
$daily        = is_array($stats['daily'] ?? null) ? $stats['daily'] : [];
$blockedCount = (int)($topics['Blocked (18+/Abuse)'] ?? 0);
$updatedAt    = (string)($stats['updated_at'] ?? '');

arsort($topics);
arsort($subjects);

$last7 = [];
for ($i = 6; $i >= 0; $i--) {
    $dKey = date('Y-m-d', strtotime("-{$i} days"));
    $last7[$dKey] = (int)($daily[$dKey] ?? 0);
}
$maxDayVal   = max(1, max($last7));
$aiKeyCfg    = crims_ai_get_config();
$portalUsage = crims_get_portal_usage();

include("../includes/header.php");
include("../includes/sidebar.php");
include("../includes/navbar.php");
?>

<div class="container-fluid px-2 px-md-4 py-3">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold text-white mb-0">
                <i class="fa-solid fa-robot text-primary me-2"></i>CRIMS AI Analytics &amp; Knowledge
            </h3>
            <small class="text-white-50">Track student question trends and manage custom links, notes &amp; answers for CRIMS AI</small>
        </div>
        <?php if ($totalQueries > 0): ?>
        <form method="POST" onsubmit="return confirm('Reset all AI Analytics counters?');">
            <?= crims_csrf_field() ?>
            <input type="hidden" name="action" value="reset_analytics">
            <button type="submit" class="btn btn-sm btn-outline-danger">
                <i class="fa-solid fa-rotate-left me-1"></i>Reset Counters
            </button>
        </form>
        <?php endif; ?>
    </div>

    <?php if ($msg !== ''): ?>
        <div class="alert alert-<?= $msgType ?> alert-dismissible fade show">
            <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 rounded-4 p-3">
                <div class="small text-white-50">Total Questions</div>
                <div class="fs-3 fw-bold text-white"><?= $totalQueries ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 rounded-4 p-3">
                <div class="small text-white-50">Today's Questions</div>
                <div class="fs-3 fw-bold text-primary"><?= $todayQueries ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 rounded-4 p-3">
                <div class="small text-white-50">Custom AI Entries</div>
                <div class="fs-3 fw-bold text-success"><?= count($knowledgeList) ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 rounded-4 p-3">
                <div class="small text-white-50">Silent Blocked (18+/Abuse)</div>
                <div class="fs-3 fw-bold text-danger"><?= $blockedCount ?></div>
            </div>
        </div>
    </div>

    <!-- Daily Portal & Student Profile Usage (Last 7 Days Bar Charts — Primary Admin Only) -->
    <?php
        $portal7     = array_reverse($portalUsage['days7'], true);
        $pCounts     = array_values(array_map(fn($r) => (int)($r['portal_unique'] ?? 0), $portal7));
        $sCounts     = array_values(array_map(fn($r) => (int)($r['profile_unique'] ?? 0), $portal7));
        $maxPortalU  = max(1, !empty($pCounts) ? max($pCounts) : 0);
        $maxProfileU = max(1, !empty($sCounts) ? max($sCounts) : 0);
    ?>
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 rounded-4 h-100">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold text-white"><i class="fa-solid fa-globe text-info me-2"></i>Student Portal (Last 7 Days)</h6>
                    <span class="badge bg-info bg-opacity-25 text-info border border-info border-opacity-50">Today: <?= $portalUsage['today_portal_unique'] ?></span>
                </div>
                <div class="card-body p-3">
                    <div class="row g-2 text-center align-items-end" style="min-height:110px;">
                        <?php foreach ($portal7 as $dDate => $uRow):
                            $uCnt = (int)$uRow['portal_unique'];
                            $hPct = $uCnt > 0 ? max(14, (int)round(($uCnt / $maxPortalU) * 100)) : 6;
                        ?>
                        <div class="col">
                            <div class="small fw-bold text-info mb-1" style="font-size:0.72rem;"><?= $uCnt ?></div>
                            <div style="height:64px;display:flex;align-items:flex-end;justify-content:center;">
                                <div style="width:22px;height:<?= $hPct ?>%;background:<?= $uCnt > 0 ? '#38bdf8' : 'rgba(159,179,200,0.18)' ?>;border-radius:6px 6px 2px 2px;"></div>
                            </div>
                            <div class="text-white-50 mt-1" style="font-size:0.68rem;"><?= date('d M', strtotime($dDate)) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 rounded-4 h-100">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold text-white"><i class="fa-solid fa-user-graduate text-success me-2"></i>Student Academic Profile (Last 7 Days)</h6>
                    <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50">Today: <?= $portalUsage['today_profile_unique'] ?></span>
                </div>
                <div class="card-body p-3">
                    <div class="row g-2 text-center align-items-end" style="min-height:110px;">
                        <?php foreach ($portal7 as $dDate => $uRow):
                            $uCnt = (int)$uRow['profile_unique'];
                            $hPct = $uCnt > 0 ? max(14, (int)round(($uCnt / $maxProfileU) * 100)) : 6;
                        ?>
                        <div class="col">
                            <div class="small fw-bold text-success mb-1" style="font-size:0.72rem;"><?= $uCnt ?></div>
                            <div style="height:64px;display:flex;align-items:flex-end;justify-content:center;">
                                <div style="width:22px;height:<?= $hPct ?>%;background:<?= $uCnt > 0 ? '#22c55e' : 'rgba(159,179,200,0.18)' ?>;border-radius:6px 6px 2px 2px;"></div>
                            </div>
                            <div class="text-white-50 mt-1" style="font-size:0.68rem;"><?= date('d M', strtotime($dDate)) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- AI Chatbot Controls (On/Off, Tone & Welcome Message) -->
    <div class="card border-0 rounded-4 overflow-hidden mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="mb-0 fw-bold text-white">
                <i class="fa-solid fa-sliders text-primary me-2"></i>CRIMS AI Settings (On / Off, Tone &amp; Welcome Message)
            </h6>
            <span class="badge <?= $aiSettings['enabled'] ? 'bg-success' : 'bg-danger' ?>">
                <?= $aiSettings['enabled'] ? 'Chatbot Active' : 'Chatbot Disabled' ?>
            </span>
        </div>
        <div class="card-body p-3 p-md-4">
            <form method="POST" class="row g-3 align-items-end">
                <?= crims_csrf_field() ?>
                <input type="hidden" name="action" value="save_ai_settings">

                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-white d-block">AI Chatbot Status</label>
                    <div class="form-check form-switch mt-1">
                        <input class="form-check-input" type="checkbox" name="ai_enabled" id="aiEnabledSwitch" <?= $aiSettings['enabled'] ? 'checked' : '' ?>>
                        <label class="form-check-label small text-white" for="aiEnabledSwitch">Enable on Student Portal</label>
                    </div>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-white">AI Conversation Tone</label>
                    <select name="ai_tone" class="form-select">
                        <option value="love" <?= $aiSettings['tone'] === 'love' ? 'selected' : '' ?>>Love (তুমি / জান)</option>
                        <option value="friendly" <?= $aiSettings['tone'] === 'friendly' ? 'selected' : '' ?>>Friendly (তুমি / বন্ধু)</option>
                        <option value="formal" <?= $aiSettings['tone'] === 'formal' ? 'selected' : '' ?>>Formal (আপনি / অফিসিয়াল)</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-white">Welcome Heading</label>
                    <input type="text" name="welcome_title" class="form-control" maxlength="80" value="<?= htmlspecialchars($aiSettings['welcome_title']) ?>" placeholder="e.g. হ্যালো জান! 👋">
                </div>

                <div class="col-md-9">
                    <label class="form-label small fw-semibold text-white">Custom Welcome Message</label>
                    <input type="text" name="welcome_message" class="form-control" maxlength="350" value="<?= htmlspecialchars($aiSettings['welcome_message']) ?>">
                </div>

                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fa-solid fa-check me-1"></i>Save AI Settings
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Secure AI API Keys Manager (Primary Admin Only) -->
    <div class="card border-0 rounded-4 overflow-hidden mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="mb-0 fw-bold text-white">
                <i class="fa-solid fa-key text-primary me-2"></i>AI API Keys &amp; Provider Configuration
            </h6>
            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#aiApiKeysCollapse">
                <i class="fa-solid fa-gear me-1"></i>Manage API Keys
            </button>
        </div>
        <div class="collapse" id="aiApiKeysCollapse">
            <div class="card-body p-3 p-md-4">
                <form method="POST" autocomplete="off">
                    <?= crims_csrf_field() ?>
                    <input type="hidden" name="action" value="save_api_keys">

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white">Active Provider Mode</label>
                            <select name="ai_provider" class="form-select">
                                <option value="auto" <?= $aiKeyCfg['provider'] === 'auto' ? 'selected' : '' ?>>Auto (Gemini → Groq → OpenAI)</option>
                                <option value="gemini" <?= $aiKeyCfg['provider'] === 'gemini' ? 'selected' : '' ?>>Google Gemini Only</option>
                                <option value="groq" <?= $aiKeyCfg['provider'] === 'groq' ? 'selected' : '' ?>>Groq Only</option>
                                <option value="openai" <?= $aiKeyCfg['provider'] === 'openai' ? 'selected' : '' ?>>OpenAI Only</option>
                            </select>
                        </div>
                        <div class="col-md-8 d-flex align-items-end">
                            <small class="text-white-50">
                                <i class="fa-solid fa-lock text-primary me-1"></i>
                                Keys are stored strictly server-side in <code>config/ai_secret.php</code> (blocked from web &amp; GitHub). Leave any key blank to keep the current saved key.
                            </small>
                        </div>

                        <!-- Gemini -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-white d-flex justify-content-between">
                                <span>Google Gemini API Key</span>
                                <?php if ($aiKeyCfg['gemini_api_key'] !== ''): ?>
                                    <span class="badge bg-success"><?= htmlspecialchars(crims_ai_mask_key($aiKeyCfg['gemini_api_key'])) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Not Set</span>
                                <?php endif; ?>
                            </label>
                            <input type="password" name="gemini_api_key" class="form-control" placeholder="Paste new Gemini API key (leave blank to keep)">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white">Gemini Model</label>
                            <input type="text" name="gemini_model" class="form-control" value="<?= htmlspecialchars($aiKeyCfg['gemini_model']) ?>">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="clear_gemini_key" id="clrGem">
                                <label class="form-check-label small text-danger" for="clrGem">Clear Key</label>
                            </div>
                        </div>

                        <!-- Groq -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-white d-flex justify-content-between">
                                <span>Groq API Key</span>
                                <?php if ($aiKeyCfg['groq_api_key'] !== ''): ?>
                                    <span class="badge bg-success"><?= htmlspecialchars(crims_ai_mask_key($aiKeyCfg['groq_api_key'])) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Not Set</span>
                                <?php endif; ?>
                            </label>
                            <input type="password" name="groq_api_key" class="form-control" placeholder="Paste new Groq API key (leave blank to keep)">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white">Groq Model</label>
                            <input type="text" name="groq_model" class="form-control" value="<?= htmlspecialchars($aiKeyCfg['groq_model']) ?>">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="clear_groq_key" id="clrGroq">
                                <label class="form-check-label small text-danger" for="clrGroq">Clear Key</label>
                            </div>
                        </div>

                        <!-- OpenAI -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-white d-flex justify-content-between">
                                <span>OpenAI API Key (Optional)</span>
                                <?php if ($aiKeyCfg['openai_api_key'] !== ''): ?>
                                    <span class="badge bg-success"><?= htmlspecialchars(crims_ai_mask_key($aiKeyCfg['openai_api_key'])) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Not Set</span>
                                <?php endif; ?>
                            </label>
                            <input type="password" name="openai_api_key" class="form-control" placeholder="Paste new OpenAI API key (leave blank to keep)">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white">OpenAI Model</label>
                            <input type="text" name="openai_model" class="form-control" value="<?= htmlspecialchars($aiKeyCfg['openai_model']) ?>">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="clear_openai_key" id="clrOai">
                                <label class="form-check-label small text-danger" for="clrOai">Clear Key</label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 text-end">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa-solid fa-shield-halved me-1"></i>Save API Keys
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Custom AI Knowledge & Links Manager -->
    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card border-0 rounded-4 overflow-hidden h-100">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold text-white">
                        <i class="fa-solid <?= $editItem ? 'fa-pen-to-square' : 'fa-plus-circle' ?> text-primary me-2"></i>
                        <?= $editItem ? 'Edit Custom AI Answer' : 'Add Custom AI Link / Answer' ?>
                    </h6>
                    <?php if ($editItem): ?>
                        <a href="ai_analytics.php" class="btn btn-sm btn-outline-primary py-0 px-2">Cancel</a>
                    <?php endif; ?>
                </div>
                <div class="card-body p-3 p-md-4">
                    <form method="POST">
                        <?= crims_csrf_field() ?>
                        <input type="hidden" name="action" value="save_knowledge">
                        <input type="hidden" name="item_id" value="<?= htmlspecialchars($editItem['id'] ?? '') ?>">

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-white">Title / Topic <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" maxlength="120"
                                   value="<?= htmlspecialchars($editItem['title'] ?? '') ?>"
                                   placeholder="e.g. Google Drive Link, Payment Link, Syllabus PDF" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-white">Trigger Keywords (comma separated)</label>
                            <input type="text" name="keywords" class="form-control" maxlength="250"
                                   value="<?= htmlspecialchars($editItem['keywords'] ?? '') ?>"
                                   placeholder="e.g. drive, ড্রাইভ, notes, pdf, sheet">
                            <small class="text-white-50" style="font-size:0.72rem;">Optional: helps CRIMS AI match Bangla / Banglish / English questions instantly.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-white">Answer / Link / Instruction <span class="text-danger">*</span></label>
                            <textarea name="answer" rows="4" class="form-control" maxlength="1200"
                                      placeholder="e.g. আমাদের ক্লাস নোটস ও Google Drive লিংক: https://drive.google.com/..." required><?= htmlspecialchars($editItem['answer'] ?? '') ?></textarea>
                        </div>

                        <?php if ($editItem): ?>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="is_active" id="aiKnowActive" <?= !empty($editItem['is_active']) ? 'checked' : '' ?>>
                            <label class="form-check-label small text-white fw-semibold" for="aiKnowActive">Active (CRIMS AI will use this)</label>
                        </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fa-solid fa-floppy-disk me-1"></i><?= $editItem ? 'Update Entry' : 'Save to CRIMS AI' ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 rounded-4 overflow-hidden h-100">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold text-white"><i class="fa-solid fa-brain text-primary me-2"></i>Saved AI Knowledge &amp; Links</h6>
                    <span class="badge bg-primary" style="color:#101C2C;"><?= count($knowledgeList) ?> Saved</span>
                </div>
                <div class="card-body p-3">
                    <?php if (!empty($knowledgeList)): ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($knowledgeList as $it):
                                $active = !empty($it['is_active']);
                            ?>
                            <div class="p-3 rounded-3" style="background:#101C2C;border:1px solid rgba(159,179,200,0.18);">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1 flex-wrap">
                                    <div>
                                        <span class="fw-bold text-white"><?= htmlspecialchars($it['title']) ?></span>
                                        <?php if ($active): ?>
                                            <span class="badge bg-success ms-1" style="font-size:0.68rem;">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary ms-1" style="font-size:0.68rem;">Disabled</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <a href="ai_analytics.php?edit_item=<?= urlencode($it['id']) ?>" class="btn btn-sm btn-warning text-dark" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                        <form method="POST" class="d-inline">
                                            <?= crims_csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_knowledge">
                                            <input type="hidden" name="item_id" value="<?= htmlspecialchars($it['id']) ?>">
                                            <button type="submit" class="btn btn-sm <?= $active ? 'btn-secondary' : 'btn-success' ?>" title="<?= $active ? 'Disable' : 'Enable' ?>">
                                                <i class="fa-solid <?= $active ? 'fa-ban' : 'fa-check' ?>"></i>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this AI Knowledge item?');">
                                            <?= crims_csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_knowledge">
                                            <input type="hidden" name="item_id" value="<?= htmlspecialchars($it['id']) ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </div>
                                </div>
                                <?php if (!empty($it['keywords'])): ?>
                                    <div class="small text-primary mb-1" style="font-size:0.75rem;">
                                        <i class="fa-solid fa-tags me-1"></i><?= htmlspecialchars($it['keywords']) ?>
                                    </div>
                                <?php endif; ?>
                                <div class="small text-white-50" style="white-space:pre-wrap;word-break:break-word;"><?= htmlspecialchars($it['answer']) ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-white-50 py-5 small">
                            <i class="fa-solid fa-lightbulb fa-2x text-primary mb-2 d-block"></i>
                            No custom links or answers added yet.<br>
                            Add Drive links, Payment links, or custom instructions on the left and CRIMS AI will automatically share them when students ask!
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Analytics Breakdown -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 rounded-4 h-100">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold text-white"><i class="fa-solid fa-chart-pie text-primary me-2"></i>Questions by Topic</h6>
                    <?php if ($updatedAt !== ''): ?>
                        <small class="text-white-50">Updated: <?= date('d M, h:i A', strtotime($updatedAt)) ?></small>
                    <?php endif; ?>
                </div>
                <div class="card-body p-3">
                    <?php if (!empty($topics)): ?>
                        <?php foreach ($topics as $tName => $tCount):
                            $pct = $totalQueries > 0 ? round(($tCount / $totalQueries) * 100, 1) : 0;
                            $barColor = ($tName === 'Blocked (18+/Abuse)') ? '#ef4444' : '#27D9E8';
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold text-white"><?= htmlspecialchars((string)$tName) ?></span>
                                <span class="text-white-50"><strong class="text-white"><?= (int)$tCount ?></strong> (<?= $pct ?>%)</span>
                            </div>
                            <div class="progress" style="height:8px;background:#101C2C;border-radius:10px;">
                                <div class="progress-bar" style="width:<?= $pct ?>%;background:<?= $barColor ?>;border-radius:10px;"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center text-white-50 py-4">No student questions recorded yet.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6 d-flex flex-column gap-4">
            <div class="card border-0 rounded-4">
                <div class="card-header py-3">
                    <h6 class="mb-0 fw-bold text-white"><i class="fa-solid fa-book text-primary me-2"></i>Most Asked Subjects</h6>
                </div>
                <div class="card-body p-3">
                    <?php if (!empty($subjects)): ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($subjects as $sName => $sCount): ?>
                                <span class="badge py-2 px-3" style="background:#101C2C;border:1px solid rgba(39,217,232,0.35);color:#FFFFFF;font-size:0.82rem;">
                                    <?= htmlspecialchars((string)$sName) ?>
                                    <span class="badge bg-primary ms-1" style="color:#101C2C;"><?= (int)$sCount ?></span>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-white-50 py-3 small">No subject-specific questions recorded yet.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card border-0 rounded-4">
                <div class="card-header py-3">
                    <h6 class="mb-0 fw-bold text-white"><i class="fa-solid fa-chart-column text-primary me-2"></i>Last 7 Days Activity</h6>
                </div>
                <div class="card-body p-3">
                    <div class="row g-2 text-center align-items-end" style="min-height:110px;">
                        <?php foreach ($last7 as $dDate => $dCnt):
                            $hPct = $dCnt > 0 ? max(14, (int)round(($dCnt / $maxDayVal) * 100)) : 6;
                        ?>
                        <div class="col">
                            <div class="small fw-bold text-primary mb-1" style="font-size:0.72rem;"><?= $dCnt ?></div>
                            <div style="height:64px;display:flex;align-items:flex-end;justify-content:center;">
                                <div style="width:22px;height:<?= $hPct ?>%;background:<?= $dCnt > 0 ? '#27D9E8' : 'rgba(159,179,200,0.18)' ?>;border-radius:6px 6px 2px 2px;"></div>
                            </div>
                            <div class="text-white-50 mt-1" style="font-size:0.68rem;"><?= date('d M', strtotime($dDate)) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include("../includes/footer.php"); ?>
