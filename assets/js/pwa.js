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

  // Executive App Launch Splash Animation (runs once per installed PWA launch)
  if (isStandalone) {
    (function showLaunchSplash() {
      const SPLASH_KEY = 'crims_pwa_splash_v1';
      try {
        if (sessionStorage.getItem(SPLASH_KEY) === '1') return;
        sessionStorage.setItem(SPLASH_KEY, '1');
      } catch (_) {}

      const p = (window.location.pathname || '').toLowerCase();
      let appTitle = 'CRIMS Admin';
      let appSub = 'Executive Administration Portal';
      if (p.indexOf('/public_notice') !== -1) {
        appTitle = 'CRIMS Portal';
        appSub = 'Student Notice, Routine & AI Portal';
      } else if (p.indexOf('/student_profile') !== -1) {
        appTitle = 'CRIMS Profile';
        appSub = 'Student Academic Profile';
      } else if (p.indexOf('/teacher') !== -1) {
        appTitle = 'CRIMS Teacher';
        appSub = 'Faculty & Attendance Portal';
      }

      const iconHref = document.querySelector('link[rel="apple-touch-icon"]')?.getAttribute('href') || '../assets/images/pwa-192.png?v=2';
      const style = document.createElement('style');
      style.id = 'crimsPwaSplashCss';
      style.textContent =
        '@keyframes crimsPopIn{0%{opacity:0;transform:scale(.82)}65%{opacity:1;transform:scale(1.03)}100%{opacity:1;transform:scale(1)}}' +
        '@keyframes crimsRingPulse{0%,100%{box-shadow:0 0 0 0 rgba(39,217,232,.42),0 14px 36px rgba(0,0,0,.55)}50%{box-shadow:0 0 0 14px rgba(39,217,232,0),0 18px 42px rgba(0,0,0,.6)}}' +
        '@keyframes crimsBarSlide{0%{transform:translateX(-100%)}100%{transform:translateX(220%)}}' +
        '@keyframes crimsFadeUp{0%{opacity:0;transform:translateY(10px)}100%{opacity:1;transform:translateY(0)}}' +
        '#crimsPwaSplash{position:fixed;inset:0;z-index:999999;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;background:radial-gradient(circle at 50% 38%,#1C3047 0%,#101C2C 58%,#09111B 100%);font-family:"Plus Jakarta Sans",system-ui,-apple-system,sans-serif;transition:opacity .38s ease,transform .38s ease;}' +
        '#crimsPwaSplash.hide{opacity:0;transform:scale(1.03);pointer-events:none;}' +
        '.crims-sp-logo{width:92px;height:92px;border-radius:50%;overflow:hidden;border:2px solid rgba(39,217,232,.65);animation:crimsPopIn .55s cubic-bezier(.22,1,.36,1) both,crimsRingPulse 1.8s ease-in-out infinite;}' +
        '.crims-sp-logo img{width:100%;height:100%;object-fit:cover;display:block;}' +
        '.crims-sp-title{color:#FFFFFF;font-size:1.35rem;font-weight:800;letter-spacing:.02em;animation:crimsFadeUp .45s .12s ease both;}' +
        '.crims-sp-sub{color:#9FB3C8;font-size:.78rem;font-weight:500;margin-top:-8px;animation:crimsFadeUp .45s .2s ease both;}' +
        '.crims-sp-track{width:136px;height:3px;border-radius:99px;background:rgba(255,255,255,.1);overflow:hidden;margin-top:8px;animation:crimsFadeUp .45s .24s ease both;}' +
        '.crims-sp-bar{width:48%;height:100%;border-radius:99px;background:linear-gradient(90deg,transparent,#27D9E8,#38BDF8,transparent);animation:crimsBarSlide .95s ease-in-out infinite;}' +
        '.crims-sp-foot{position:absolute;bottom:24px;color:rgba(159,179,200,.55);font-size:.68rem;letter-spacing:.08em;text-transform:uppercase;}';

      const splash = document.createElement('div');
      splash.id = 'crimsPwaSplash';
      splash.innerHTML =
        '<div class="crims-sp-logo"><img src="' + iconHref + '" alt="CRIMS"></div>' +
        '<div class="crims-sp-title">' + appTitle + '</div>' +
        '<div class="crims-sp-sub">' + appSub + '</div>' +
        '<div class="crims-sp-track"><div class="crims-sp-bar"></div></div>' +
        '<div class="crims-sp-foot">Dhaka Government Polytechnic Institute</div>';

      const mount = function () {
        if (document.getElementById('crimsPwaSplash')) return;
        document.head.appendChild(style);
        document.body.appendChild(splash);
        setTimeout(function () {
          splash.classList.add('hide');
          setTimeout(function () {
            splash.remove();
            style.remove();
          }, 420);
        }, 780);
      };

      if (document.body) {
        mount();
      } else {
        document.addEventListener('DOMContentLoaded', mount, { once: true });
      }
    })();
    return;
  }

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
