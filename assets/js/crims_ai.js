/* CRIMS AI – Academic Assistant Chat Controller
 * Copyright (c) 2026 MD. MAHATHE HASAN TUHIN. All Rights Reserved.
 */
(function () {
    const STORAGE_KEY = 'crims_ai_chat_history_v1';
    const API_URL = 'ai_chat.php';

    let history = [];
    let isBusy = false;

    function loadHistory() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed.slice(-30) : [];
        } catch (_) {
            return [];
        }
    }

    function saveHistory() {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(history.slice(-30)));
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
        fab.setAttribute('aria-label', 'Open CRIMS AI Academic Assistant');
        fab.innerHTML =
            '<span class="crims-ai-fab-icon"><i class="fa-solid fa-robot"></i></span>' +
            '<span>CRIMS AI</span>';

        const panel = document.createElement('div');
        panel.id = 'crimsAiPanel';
        panel.className = 'crims-ai-panel';
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-label', 'CRIMS AI – Academic Assistant');

        panel.innerHTML = `
            <div class="crims-ai-head">
                <div class="crims-ai-brand">
                    <div class="crims-ai-avatar"><i class="fa-solid fa-robot"></i></div>
                    <div>
                        <div class="crims-ai-title">CRIMS AI – Academic Assistant</div>
                        <div class="crims-ai-sub">Notice • Job/Sessional • Routine • Study Help</div>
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
            const wMsg   = aiCfg.welcomeMessage || 'আমি তোমার CRIMS AI – Academic Assistant। পরীক্ষা, অ্যাসাইনমেন্ট, জব/সেশনাল, ক্লাস রুটিন বা পড়াশোনার যেকোনো প্রশ্ন করতে পারো!';
            const welcome = document.createElement('div');
            welcome.className = 'crims-ai-welcome';
            welcome.innerHTML =
                '<div style="font-weight:700;color:#27D9E8;margin-bottom:4px;">' + escapeHtml(wTitle) + '</div>' +
                '<div>' + escapeHtml(wMsg) + '</div>';
            msgsEl.appendChild(welcome);

            history.forEach((item) => appendBubble(item.role, item.content, item.time || ''));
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
            const priorHistory = history.slice(-6).map((h) => ({ role: h.role, content: h.content }));

            history.push({ role: 'user', content: msg, time: nowTime });
            saveHistory();
            appendBubble('user', msg, nowTime);
            showTyping();

            try {
                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ message: msg, history: priorHistory })
                });
                const data = await res.json();
                hideTyping();
                if (data && data.silent === true) {
                    // Silent ignore for abusive / 18+ messages — no AI reply shown
                    return;
                }
                const replyText = (data && data.reply)
                    ? String(data.reply)
                    : 'দুঃখিত জান, এখন উত্তর তৈরি করতে সমস্যা হচ্ছে। একটু পর আবার চেষ্টা করো।';
                const replyTime = (data && data.time) ? data.time : nowTime;
                history.push({ role: 'assistant', content: replyText, time: replyTime });
                saveHistory();
                appendBubble('assistant', replyText, replyTime);
            } catch (_) {
                hideTyping();
                const errReply = 'দুঃখিত জান, সার্ভারের সাথে সংযোগ করতে সমস্যা হয়েছে। একটু পর আবার চেষ্টা করো।';
                history.push({ role: 'assistant', content: errReply, time: nowTime });
                saveHistory();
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
            history = [];
            saveHistory();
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

        history = loadHistory();
        renderAll();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', buildUI);
    } else {
        buildUI();
    }
})();
