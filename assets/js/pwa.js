/* CRIMS PWA Controller — Copyright (c) 2026 MD. MAHATHE HASAN TUHIN. All Rights Reserved. */
(function () {
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      const swPath = document.querySelector('meta[name="crims-sw"]')?.content || '../sw.js';
      const swScope = document.querySelector('meta[name="crims-sw-scope"]')?.content || '../';
      navigator.serviceWorker.register(swPath, { scope: swScope }).catch(function () {});
    });
  }

  let deferredPrompt = null;
  const DISMISS_KEY = 'crims_pwa_install_dismissed_v1';
  const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

  if (isStandalone) return;

  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferredPrompt = e;
    if (localStorage.getItem(DISMISS_KEY) === '1') return;
    showInstallBanner(false);
  });

  // iOS Safari fallback (iPhone / iPad does not fire beforeinstallprompt)
  const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
  if (isIOS && localStorage.getItem(DISMISS_KEY) !== '1') {
    window.addEventListener('load', function () {
      showInstallBanner(true);
    });
  }

  function showInstallBanner(iosMode) {
    if (document.getElementById('crimsPwaInstallBar')) return;

    const bar = document.createElement('div');
    bar.id = 'crimsPwaInstallBar';
    bar.style.cssText = [
      'position:fixed',
      'bottom:16px',
      'right:16px',
      'z-index:9999',
      'background:#1C3047',
      'color:#FFFFFF',
      'border:1px solid rgba(39,217,232,0.45)',
      'border-radius:14px',
      'padding:10px 14px',
      'box-shadow:0 10px 30px rgba(0,0,0,0.45)',
      'display:flex',
      'align-items:center',
      'gap:10px',
      'font-family:system-ui,-apple-system,sans-serif',
      'font-size:13px',
      'max-width:calc(100vw - 32px)'
    ].join(';');

    bar.innerHTML = iosMode
      ? '<span style="font-weight:700;color:#27D9E8;">Install CRIMS:</span>' +
        '<span style="color:#E2E8F0;font-size:12px;">Tap Share &rarr; Add to Home Screen</span>' +
        '<button type="button" id="crimsPwaCloseBtn" aria-label="Dismiss" style="background:transparent;color:#9FB3C8;border:none;cursor:pointer;font-size:16px;line-height:1;padding:0 4px;">&times;</button>'
      : '<span style="font-weight:700;color:#27D9E8;">CRIMS App</span>' +
        '<button type="button" id="crimsPwaInstallBtn" style="background:#27D9E8;color:#101C2C;border:none;border-radius:8px;padding:5px 12px;font-weight:700;cursor:pointer;font-size:12px;">Install</button>' +
        '<button type="button" id="crimsPwaCloseBtn" aria-label="Dismiss" style="background:transparent;color:#9FB3C8;border:none;cursor:pointer;font-size:16px;line-height:1;padding:0 4px;">&times;</button>';

    document.body.appendChild(bar);

    const installBtn = document.getElementById('crimsPwaInstallBtn');
    if (installBtn) {
      installBtn.addEventListener('click', async function () {
        if (!deferredPrompt) return;
        deferredPrompt.prompt();
        try { await deferredPrompt.userChoice; } catch (_) {}
        deferredPrompt = null;
        bar.remove();
      });
    }

    document.getElementById('crimsPwaCloseBtn').addEventListener('click', function () {
      localStorage.setItem(DISMISS_KEY, '1');
      bar.remove();
    });
  }
})();
