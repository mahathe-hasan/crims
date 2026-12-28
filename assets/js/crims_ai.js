/* CRIMS AI – Academic Assistant Chat Controller
 * Copyright (c) 2026 MD. MAHATHE HASAN TUHIN. All Rights Reserved.
 */
(function () {
    const MEMORY_KEY = 'crims_ai_memory_30d_v1';
    const LEGACY_KEY = 'crims_ai_chat_history_v1';
    const PROFILE_KEY = 'crims_ai_user_profile_v1'; // Permanent per-browser custom names (never expires)
    const MEMORY_TTL_MS = 30 * 24 * 60 * 60 * 1000; // 30 days
    const MAX_MEMORY_ITEMS = 60;
    const API_URL = 'assistant_api.php';

    let visibleChat = []; // Starts empty on every page reload/re-open
    let memory = [];      // Persistent 30-day hidden memory (never wiped on reload/reset)
    let userProfile = { aiName: '', userName: '' }; // Permanent custom names for this browser
    let isBusy = false;

    function loadProfile() {
        try {
            const raw = localStorage.getItem(PROFILE_KEY);
            const parsed = raw ? JSON.parse(raw) : {};
            return {
                aiName: typeof parsed.aiName === 'string' ? parsed.aiName.trim().slice(0, 40) : '',
                userName: typeof parsed.userName === 'string' ? parsed.userName.trim().slice(0, 40) : ''
            };
        } catch (_) {
            return { aiName: '', userName: '' };
        }
    }

    function saveProfile() {
        try {
            localStorage.setItem(PROFILE_KEY, JSON.stringify(userProfile));
        } catch (_) {}
    }

    function loadMemory() {
        const cutoff = Date.now() - MEMORY_TTL_MS;
        try {
            let raw = localStorage.getItem(MEMORY_KEY);
            if (!raw) {
                // One-time migration from legacy key if present
                const legacy = localStorage.getItem(LEGACY_KEY);
                if (legacy) {
                    const oldArr = JSON.parse(legacy);
                    if (Array.isArray(oldArr) && oldArr.length > 0) {
                        const now = Date.now();
                        const migrated = oldArr.slice(-MAX_MEMORY_ITEMS).map((it) => ({
                            role: it.role === 'assistant' ? 'assistant' : 'user',
                            content: String(it.content || ''),
                            ts: now
                        })).filter((it) => it.content !== '');
                        localStorage.setItem(MEMORY_KEY, JSON.stringify(migrated));
                    }
                    localStorage.removeItem(LEGACY_KEY);
                    raw = localStorage.getItem(MEMORY_KEY);
                }
            }
            const parsed = raw ? JSON.parse(raw) : [];
            if (!Array.isArray(parsed)) return [];
            const valid = parsed
                .filter((it) => it && typeof it.content === 'string' && it.content.trim() !== '' && (!it.ts || Number(it.ts) >= cutoff))
                .slice(-MAX_MEMORY_ITEMS);
            if (valid.length !== parsed.length) {
                localStorage.setItem(MEMORY_KEY, JSON.stringify(valid));
            }
            return valid;
        } catch (_) {
            return [];
        }
    }

    function saveMemory() {
        const cutoff = Date.now() - MEMORY_TTL_MS;
        try {
            const cleaned = memory
                .filter((it) => it && typeof it.content === 'string' && it.content.trim() !== '' && (!it.ts || Number(it.ts) >= cutoff))
                .slice(-MAX_MEMORY_ITEMS);
            memory = cleaned;
            localStorage.setItem(MEMORY_KEY, JSON.stringify(cleaned));
        } catch (_) {}
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatInline(text) {
        let safe = escapeHtml(text);
        safe = safe.replace(/`([^`]+)`/g, '<code>$1</code>');
        safe = safe.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        safe = safe.replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer" style="color:#27D9E8;text-decoration:underline;word-break:break-all;">$1</a>');
        safe = safe.replace(/\n/g, '<br>');
        return safe;
    }

    function formatReply(text) {
        const src = String(text || '');
        const fenceRx = /```([a-zA-Z0-9+#_-]*)\n?([\s\S]*?)```/g;
        let out = '';
        let lastIdx = 0;
        let match;
        while ((match = fenceRx.exec(src)) !== null) {
            if (match.index > lastIdx) {
                out += formatInline(src.slice(lastIdx, match.index));
            }
            const lang = (match[1] || 'code').toUpperCase();
            const rawCode = match[2].replace(/^\n+|\n+$/g, '');
            const encoded = encodeURIComponent(rawCode);
            out +=
                '<div class="crims-ai-code-block">' +
                    '<div class="crims-ai-code-head">' +
                        '<span class="crims-ai-code-lang">' + escapeHtml(lang) + '</span>' +
                        '<button type="button" class="crims-ai-code-copy" data-code="' + encoded + '">' +
                            '<i class="fa-regular fa-copy"></i> Copy Code' +
                        '</button>' +
                    '</div>' +
                    '<pre class="crims-ai-code-pre"><code>' + escapeHtml(rawCode) + '</code></pre>' +
                '</div>';
            lastIdx = fenceRx.lastIndex;
        }
        if (lastIdx < src.length) {
            out += formatInline(src.slice(lastIdx));
        }
        return out;
    }

    function buildUI() {
        if (document.getElementById('crimsAiFab')) return;

        const fab = document.createElement('button');
        fab.id = 'crimsAiFab';
        fab.type = 'button';
        fab.className = 'crims-ai-fab';
        fab.setAttribute('aria-label', 'Sahajjo lagbe? Open Academic Assistant');
        fab.innerHTML =
            '<span class="crims-ai-fab-icon"><i class="fa-solid fa-comment-dots"></i></span>' +
            '<span>Sahajjo lagbe?</span>';

        const panel = document.createElement('div');
        panel.id = 'crimsAiPanel';
        panel.className = 'crims-ai-panel';
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-label', 'Sahajjo lagbe? – Academic Assistant');

        panel.innerHTML = `
            <div class="crims-ai-head">
                <div class="crims-ai-brand">
                    <div class="crims-ai-avatar"><i class="fa-solid fa-comment-dots"></i></div>
                    <div>
                        <div class="crims-ai-title" id="crimsAiTitle">CRIMS Assistant</div>
                        <div class="crims-ai-sub"><span style="color:#22c55e;">●</span> Online • Always ready to help</div>
                    </div>
                </div>
                <div class="crims-ai-head-actions">
                    <button type="button" class="crims-ai-icon-btn" id="crimsAiExpand" title="Expand / Full Screen">
                        <i class="fa-solid fa-expand" id="crimsAiExpandIcon"></i>
                    </button>
                    <button type="button" class="crims-ai-icon-btn" id="crimsAiReset" title="New Chat">
                        <i class="fa-solid fa-rotate-right"></i>
                    </button>
                    <button type="button" class="crims-ai-icon-btn" id="crimsAiClose" title="Close">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>
            <div class="crims-ai-messages" id="crimsAiMessages"></div>
            <form class="crims-ai-input-bar" id="crimsAiForm">
                <button type="button" class="crims-ai-mic" id="crimsAiMic" title="Voice Input (বাংলা / English)" style="display:none;">
                    <i class="fa-solid fa-microphone"></i>
                </button>
                <input type="text" class="crims-ai-input" id="crimsAiInput" maxlength="800"
                       placeholder="জান, তোমার প্রশ্ন লিখো বা মাইকে বলো..." autocomplete="off">
                <button type="submit" class="crims-ai-send" id="crimsAiSend" title="Send">
                    <i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>
        `;

        document.body.appendChild(fab);
        document.body.appendChild(panel);

        const msgsEl  = document.getElementById('crimsAiMessages');
        const formEl  = document.getElementById('crimsAiForm');
        const inputEl = document.getElementById('crimsAiInput');
        const sendEl  = document.getElementById('crimsAiSend');

        function renderAll() {
            msgsEl.innerHTML = '';

            // Welcome card (uses Admin custom welcome title & message if configured)
            const aiCfg = window.CRIMS_AI_CONFIG || {};
            const wTitle = aiCfg.welcomeTitle || 'হ্যালো জান! 👋';
            const wMsg   = aiCfg.welcomeMessage || 'বলো, আজকে তোমার কী সাহায্য লাগবে? ক্লাস রুটিন, পরীক্ষা, নোটিশ বা পড়াশোনা—যেকোনো কিছু জিজ্ঞেস করতে পারো!';
            const welcome = document.createElement('div');
            welcome.className = 'crims-ai-welcome';
            welcome.innerHTML =
                '<div style="font-weight:700;color:#27D9E8;margin-bottom:4px;">' + escapeHtml(wTitle) + '</div>' +
                '<div>' + escapeHtml(wMsg) + '</div>';
            msgsEl.appendChild(welcome);

            visibleChat.forEach((item) => appendBubble(item.role, item.content, item.time || ''));
            msgsEl.scrollTop = msgsEl.scrollHeight;
        }

        function appendBubble(role, content, timeStr) {
            const row = document.createElement('div');
            row.className = 'crims-ai-row ' + (role === 'user' ? 'user' : 'assistant');

            const bubble = document.createElement('div');
            bubble.className = 'crims-ai-bubble';
            bubble.innerHTML = role === 'user' ? escapeHtml(content) : formatReply(content);
            row.appendChild(bubble);

            const meta = document.createElement('div');
            meta.className = 'crims-ai-meta';
            if (timeStr) {
                const tSpan = document.createElement('span');
                tSpan.textContent = timeStr;
                meta.appendChild(tSpan);
            }
            if (role !== 'user') {
                const copyBtn = document.createElement('button');
                copyBtn.type = 'button';
                copyBtn.className = 'crims-ai-copy-btn';
                copyBtn.innerHTML = '<i class="fa-regular fa-copy"></i> Copy';
                copyBtn.addEventListener('click', () => {
                    navigator.clipboard?.writeText(content).then(() => {
                        copyBtn.innerHTML = '<i class="fa-solid fa-check"></i> Copied';
                        setTimeout(() => { copyBtn.innerHTML = '<i class="fa-regular fa-copy"></i> Copy'; }, 1400);
                    }).catch(() => {});
                });
                meta.appendChild(copyBtn);
            }
            row.appendChild(meta);

            msgsEl.appendChild(row);
            msgsEl.scrollTop = msgsEl.scrollHeight;
        }

        function showTyping() {
            const row = document.createElement('div');
            row.id = 'crimsAiTypingRow';
            row.className = 'crims-ai-row assistant';
            row.innerHTML = '<div class="crims-ai-bubble"><div class="crims-ai-typing"><span></span><span></span><span></span></div></div>';
            msgsEl.appendChild(row);
            msgsEl.scrollTop = msgsEl.scrollHeight;
        }

        function hideTyping() {
            const el = document.getElementById('crimsAiTypingRow');
            if (el) el.remove();
        }

        async function sendMessage(text) {
            const msg = String(text || '').trim();
            if (!msg || isBusy) return;

            isBusy = true;
            sendEl.disabled = true;
            inputEl.value = '';

            const nowTime = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
            const priorHistory = memory.slice(-10).map((h) => ({ role: h.role, content: h.content }));

            visibleChat.push({ role: 'user', content: msg, time: nowTime });
            memory.push({ role: 'user', content: msg, ts: Date.now() });
            saveMemory();
            appendBubble('user', msg, nowTime);
            showTyping();

            try {
                const formBody = new URLSearchParams();
                formBody.set('payload', JSON.stringify({ message: msg, history: priorHistory, profile: userProfile }));
                const res = await fetch(API_URL, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'Accept': 'application/json'
                    },
                    body: formBody.toString()
                });
                const rawText = await res.text();
                let data = null;
                try {
                    data = JSON.parse(rawText);
                } catch (_) {
                    console.warn('CRIMS AI non-JSON response:', res.status, rawText.slice(0, 200));
                }
                hideTyping();
                if (!data) {
                    const errReply = 'দুঃখিত জান, সার্ভারের সাথে সংযোগ করতে সমস্যা হয়েছে (Code ' + res.status + ')। একটু পর আবার চেষ্টা করো।';
                    visibleChat.push({ role: 'assistant', content: errReply, time: nowTime });
                    appendBubble('assistant', errReply, nowTime);
                    return;
                }
                if (data.silent === true) {
                    // Silent ignore for abusive / 18+ messages — no AI reply shown
                    return;
                }
                if (data.profile_update && typeof data.profile_update === 'object') {
                    let changed = false;
                    if (typeof data.profile_update.aiName === 'string' && data.profile_update.aiName.trim() !== '') {
                        userProfile.aiName = data.profile_update.aiName.trim().slice(0, 40);
                        changed = true;
                        const titleEl = document.getElementById('crimsAiTitle');
                        if (titleEl) titleEl.textContent = userProfile.aiName;
                    }
                    if (typeof data.profile_update.userName === 'string' && data.profile_update.userName.trim() !== '') {
                        userProfile.userName = data.profile_update.userName.trim().slice(0, 40);
                        changed = true;
                    }
                    if (changed) saveProfile();
                }
                const replyText = data.reply
                    ? String(data.reply)
                    : 'দুঃখিত জান, এখন উত্তর তৈরি করতে সমস্যা হচ্ছে। একটু পর আবার চেষ্টা করো।';
                const replyTime = data.time ? data.time : nowTime;
                visibleChat.push({ role: 'assistant', content: replyText, time: replyTime });
                memory.push({ role: 'assistant', content: replyText, ts: Date.now() });
                saveMemory();
                appendBubble('assistant', replyText, replyTime);
            } catch (err) {
                hideTyping();
                console.warn('CRIMS AI fetch error:', err);
                const errReply = 'দুঃখিত জান, সার্ভারের সাথে সংযোগ করতে সমস্যা হয়েছে। একটু পর আবার চেষ্টা করো।';
                visibleChat.push({ role: 'assistant', content: errReply, time: nowTime });
                appendBubble('assistant', errReply, nowTime);
            } finally {
                isBusy = false;
                sendEl.disabled = false;
                inputEl.focus();
            }
        }

        fab.addEventListener('click', () => {
            panel.classList.toggle('open');
            if (panel.classList.contains('open')) {
                setTimeout(() => inputEl.focus(), 120);
            }
        });

        document.getElementById('crimsAiClose').addEventListener('click', () => {
            panel.classList.remove('open', 'expanded');
            const expIco = document.getElementById('crimsAiExpandIcon');
            if (expIco) expIco.className = 'fa-solid fa-expand';
        });

        document.getElementById('crimsAiExpand').addEventListener('click', () => {
            const isExp = panel.classList.toggle('expanded');
            const expIco = document.getElementById('crimsAiExpandIcon');
            if (expIco) expIco.className = isExp ? 'fa-solid fa-compress' : 'fa-solid fa-expand';
        });

        // Delegate Copy Code button clicks inside AI replies
        msgsEl.addEventListener('click', (e) => {
            const btn = e.target.closest('.crims-ai-code-copy');
            if (!btn) return;
            const code = decodeURIComponent(btn.getAttribute('data-code') || '');
            navigator.clipboard?.writeText(code).then(() => {
                btn.innerHTML = '<i class="fa-solid fa-check"></i> Copied';
                setTimeout(() => { btn.innerHTML = '<i class="fa-regular fa-copy"></i> Copy Code'; }, 1400);
            }).catch(() => {});
        });

        document.getElementById('crimsAiReset').addEventListener('click', () => {
            // Clear only visible chat box; keep 30-day memory intact
            visibleChat = [];
            renderAll();
            inputEl.focus();
        });

        formEl.addEventListener('submit', (e) => {
            e.preventDefault();
            sendMessage(inputEl.value);
        });

        // Free Web Speech API Voice Input (Bangla & English)
        const micBtn = document.getElementById('crimsAiMic');
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (micBtn && SpeechRecognition) {
            micBtn.style.display = 'inline-flex';
            const recognition = new SpeechRecognition();
            recognition.lang = 'bn-BD';
            recognition.interimResults = true;
            recognition.continuous = false;
            recognition.maxAlternatives = 1;
            let isListening = false;
            let finalTranscript = '';

            micBtn.addEventListener('click', () => {
                if (isBusy) return;
                if (isListening) {
                    try { recognition.stop(); } catch (_) {}
                    return;
                }
                finalTranscript = '';
                try {
                    recognition.start();
                } catch (_) {}
            });

            recognition.onstart = () => {
                isListening = true;
                micBtn.classList.add('listening');
                inputEl.placeholder = 'শুনছি জান... এখন বলো 🎙️';
            };

            recognition.onresult = (event) => {
                let interim = '';
                for (let i = event.resultIndex; i < event.results.length; i++) {
                    const chunk = String(event.results[i][0].transcript || '');
                    if (event.results[i].isFinal) {
                        finalTranscript += chunk;
                    } else {
                        interim += chunk;
                    }
                }
                inputEl.value = (finalTranscript + interim).trim();
            };

            recognition.onerror = (ev) => {
                isListening = false;
                micBtn.classList.remove('listening');
                const err = ev && ev.error ? ev.error : '';
                if (err === 'not-allowed' || err === 'service-not-allowed') {
                    inputEl.placeholder = 'মাইক্রোফোন অনুমতি দাও (Allow Mic)...';
                } else if (err === 'no-speech') {
                    inputEl.placeholder = 'কোনো কথা শোনা যায়নি, আবার চেষ্টা করো...';
                } else {
                    inputEl.placeholder = 'জান, তোমার প্রশ্ন লিখো বা মাইকে বলো...';
                }
            };

            recognition.onend = () => {
                isListening = false;
                micBtn.classList.remove('listening');
                inputEl.placeholder = 'জান, তোমার প্রশ্ন লিখো বা মাইকে বলো...';
                const spoken = (finalTranscript || inputEl.value || '').trim();
                if (spoken) {
                    inputEl.value = spoken;
                    inputEl.focus();
                }
            };
        }

        memory = loadMemory();
        userProfile = loadProfile();
        if (userProfile.aiName) {
            const titleEl = document.getElementById('crimsAiTitle');
            if (titleEl) titleEl.textContent = userProfile.aiName;
        }
        visibleChat = [];
        renderAll();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', buildUI);
    } else {
        buildUI();
    }
})();
