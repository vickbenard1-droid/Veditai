<!-- Vedit PWA Runtime: Connectivity Manager, Install Prompt & SW Update Toast -->
<style>
  #veditConnBanner {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 9999;
    padding: 0.55rem 1rem;
    font-size: 0.82rem;
    font-weight: 700;
    text-align: center;
    display: none;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    font-family: system-ui, -apple-system, sans-serif;
  }
  #veditConnBanner.offline { display: flex; background: #991B1B; color: #FEE2E2; }
  #veditConnBanner.reconnecting { display: flex; background: #92400E; color: #FEF3C7; }
  #veditUpdateToast {
    position: fixed;
    bottom: 72px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 9998;
    background: #151A29;
    color: #F3F4F6;
    border: 1px solid #8B5CF6;
    border-radius: 12px;
    padding: 0.75rem 1rem;
    display: none;
    align-items: center;
    gap: 0.75rem;
    box-shadow: 0 12px 30px rgba(0,0,0,0.55);
    font-size: 0.84rem;
    font-family: system-ui, -apple-system, sans-serif;
  }
  #veditIosInstallModal {
    position: fixed;
    inset: 0;
    z-index: 10000;
    background: rgba(0,0,0,0.72);
    backdrop-filter: blur(6px);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 1.25rem;
    font-family: system-ui, -apple-system, sans-serif;
  }
  #veditIosInstallModal .ios-card {
    background: #151A29;
    color: #F3F4F6;
    border: 1px solid #303747;
    border-radius: 16px;
    padding: 1.5rem;
    max-width: 390px;
    width: 100%;
  }
  #veditInstallPopup {
    position: fixed;
    right: 20px;
    bottom: 20px;
    z-index: 9500;
    width: 330px;
    max-width: calc(100vw - 24px);
    background: #141824;
    color: #F3F4F6;
    border: 1px solid #2B3245;
    border-radius: 18px;
    padding: 1.35rem 1.25rem 1.1rem;
    text-align: center;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.65);
    display: none;
    flex-direction: column;
    align-items: center;
    font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
    animation: veditPopIn 0.28s ease-out;
  }
  @keyframes veditPopIn {
    from { opacity: 0; transform: translateY(16px); }
    to { opacity: 1; transform: translateY(0); }
  }
  #veditInstallPopup .vip-close {
    position: absolute;
    top: 10px;
    right: 12px;
    background: transparent;
    border: 0;
    color: #9CA3AF;
    font-size: 1.15rem;
    cursor: pointer;
    line-height: 1;
    padding: 4px;
  }
  #veditInstallPopup .vip-logo {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    overflow: hidden;
    margin-bottom: 0.85rem;
    box-shadow: 0 6px 20px rgba(139, 92, 246, 0.35);
  }
  #veditInstallPopup .vip-logo img { width: 100%; height: 100%; display: block; }
  #veditInstallPopup h3 {
    font-size: 1.05rem;
    font-weight: 800;
    letter-spacing: 0.02em;
    margin: 0 0 0.45rem;
    color: #FFFFFF;
  }
  #veditInstallPopup p {
    font-size: 0.82rem;
    line-height: 1.45;
    color: #9CA3AF;
    margin: 0 0 1.05rem;
  }
  #veditInstallPopup .vip-primary {
    width: 100%;
    background: linear-gradient(135deg, #8B5CF6, #A855F7);
    color: #FFFFFF;
    border: 0;
    border-radius: 10px;
    padding: 0.72rem 1rem;
    font-size: 0.9rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 4px 16px rgba(139, 92, 246, 0.35);
  }
  #veditInstallPopup .vip-later {
    margin-top: 0.65rem;
    background: transparent;
    border: 0;
    color: #9CA3AF;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    padding: 0.25rem 0.5rem;
  }
  @media (max-width: 600px) {
    #veditInstallPopup {
      left: 12px;
      right: 12px;
      bottom: calc(14px + env(safe-area-inset-bottom, 0px));
      width: auto;
    }
  }
</style>

<div id="veditConnBanner" role="status" aria-live="polite">
  <span id="veditConnText">Connection lost. Vedit requires an active internet connection.</span>
  <button type="button" onclick="window.veditCheckConnectivity(true)" style="background:rgba(255,255,255,0.2);color:#fff;border:0;border-radius:6px;padding:0.25rem 0.65rem;font-weight:700;cursor:pointer">Retry</button>
</div>

<div id="veditUpdateToast">
  <span>✨ A new version of Vedit is ready.</span>
  <button type="button" id="veditApplyUpdateBtn" style="background:#8B5CF6;color:#fff;border:0;border-radius:7px;padding:0.35rem 0.75rem;font-weight:700;cursor:pointer">Update Vedit</button>
  <button type="button" onclick="document.getElementById('veditUpdateToast').style.display='none'" style="background:transparent;color:#9CA3AF;border:0;cursor:pointer">✕</button>
</div>

<div id="veditIosInstallModal" onclick="if(event.target===this) this.style.display='none'">
  <div class="ios-card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem">
      <strong style="font-size:1.05rem">📲 Install Vedit on iPhone / iPad</strong>
      <button type="button" onclick="document.getElementById('veditIosInstallModal').style.display='none'" style="background:transparent;border:0;color:#9CA3AF;font-size:1.1rem;cursor:pointer">✕</button>
    </div>
    <p style="font-size:0.84rem;color:#9CA3AF;margin-bottom:0.9rem">Install Vedit for faster access and a dedicated app experience:</p>
    <ol style="font-size:0.86rem;line-height:1.65;padding-left:1.25rem;margin-bottom:1.1rem;color:#E5E7EB">
      <li>Open Vedit in <strong>Safari</strong>.</li>
      <li>Tap the <strong>Share</strong> button (<span style="font-weight:700">⎋</span>) at the bottom of Safari.</li>
      <li>Scroll down and tap <strong>Add to Home Screen</strong>.</li>
      <li>Tap <strong>Add</strong> in the top-right corner.</li>
    </ol>
    <button type="button" onclick="document.getElementById('veditIosInstallModal').style.display='none'" style="width:100%;background:#8B5CF6;color:#fff;border:0;border-radius:9px;padding:0.65rem;font-weight:700;cursor:pointer">Got it</button>
  </div>
</div>

<!-- Branded Install Vedit App Popup -->
<div id="veditInstallPopup" role="dialog" aria-label="Install Vedit App">
  <button type="button" class="vip-close" onclick="veditDismissInstallPopup()" aria-label="Close">✕</button>
  <div class="vip-logo">
    <img src="/icons/icon-192.png" alt="Vedit">
  </div>
  <h3>INSTALL VEDIT APP</h3>
  <p>Get faster access to Vedit. Install our app on your device and enjoy a dedicated video editing experience.</p>
  <button type="button" class="vip-primary" onclick="veditHandlePopupInstall()">Install App</button>
  <button type="button" class="vip-later" onclick="veditDismissInstallPopup()">Maybe Later</button>
</div>

<script>
(function () {
  // 1. Standalone detection
  window.veditIsStandalone = () =>
    window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

  const isIos = /iphone|ipad|ipod/i.test(window.navigator.userAgent);
  let deferredInstallPrompt = null;

  function refreshInstallButtons() {
    const installed = window.veditIsStandalone();
    document.querySelectorAll('[data-vedit-install-btn]').forEach((btn) => {
      if (installed) {
        btn.style.display = 'none';
      } else if (deferredInstallPrompt || isIos) {
        btn.style.display = '';
      }
    });
  }

  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredInstallPrompt = e;
    refreshInstallButtons();
  });

  window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
    localStorage.setItem('vedit_pwa_installed', '1');
    const pop = document.getElementById('veditInstallPopup');
    if (pop) pop.style.display = 'none';
    refreshInstallButtons();
  });

  window.veditDismissInstallPopup = function () {
    const pop = document.getElementById('veditInstallPopup');
    if (pop) pop.style.display = 'none';
    // Suppress popup for 7 days after user clicks Maybe Later or Close
    const sevenDaysMs = 7 * 24 * 60 * 60 * 1000;
    localStorage.setItem('vedit_pwa_install_dismissed_until', String(Date.now() + sevenDaysMs));
  };

  window.veditHandlePopupInstall = async function () {
    const pop = document.getElementById('veditInstallPopup');
    if (pop) pop.style.display = 'none';
    await window.veditTriggerInstall();
  };

  function maybeShowLoginInstallPopup() {
    if (window.veditIsStandalone() || localStorage.getItem('vedit_pwa_installed') === '1') return;
    const dismissedUntil = Number(localStorage.getItem('vedit_pwa_install_dismissed_until') || '0');
    if (dismissedUntil > Date.now()) return;

    // Show subtly on login/landing screens without blocking authentication
    const path = window.location.pathname;
    const isLoginOrLanding = path === '/' || path === '/studio' || path === '/developer';
    if (!isLoginOrLanding) return;

    setTimeout(() => {
      if (window.veditIsStandalone()) return;
      const pop = document.getElementById('veditInstallPopup');
      if (pop) pop.style.display = 'flex';
    }, 1200);
  }

  document.addEventListener('DOMContentLoaded', maybeShowLoginInstallPopup);

  window.veditTriggerInstall = async function () {
    if (window.veditIsStandalone()) return;
    if (deferredInstallPrompt) {
      deferredInstallPrompt.prompt();
      try { await deferredInstallPrompt.userChoice; } catch (e) {}
      deferredInstallPrompt = null;
      refreshInstallButtons();
      return;
    }
    if (isIos) {
      document.getElementById('veditIosInstallModal').style.display = 'flex';
      return;
    }
    alert('To install Vedit, open your browser menu and select "Install app" or "Add to Home screen".');
  };

  // 2. Service Worker Registration & Safe Update Handling
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', async () => {
      try {
        const reg = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
        let newWorker = null;

        reg.addEventListener('updatefound', () => {
          newWorker = reg.installing;
          if (!newWorker) return;
          newWorker.addEventListener('statechange', () => {
            if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
              const toast = document.getElementById('veditUpdateToast');
              if (toast) toast.style.display = 'flex';
            }
          });
        });

        const btn = document.getElementById('veditApplyUpdateBtn');
        if (btn) {
          btn.addEventListener('click', () => {
            if (typeof isProcessing !== 'undefined' && isProcessing) {
              alert('Please wait for your current render/upload to finish before updating.');
              return;
            }
            if (newWorker) newWorker.postMessage({ type: 'SKIP_WAITING' });
            else window.location.reload();
          });
        }

        let refreshing = false;
        navigator.serviceWorker.addEventListener('controllerchange', () => {
          if (!refreshing) {
            refreshing = true;
            window.location.reload();
          }
        });
      } catch (err) {
        console.warn('SW registration skipped:', err);
      }
    });
  }

  // 3. Global Connectivity Manager (navigator.onLine + /api/health verification)
  window.veditIsOnline = navigator.onLine;
  const banner = document.getElementById('veditConnBanner');
  const bannerText = document.getElementById('veditConnText');

  function setConnState(state, message) {
    banner.className = '';
    if (state === 'online') {
      window.veditIsOnline = true;
      document.body.classList.remove('vedit-offline');
    } else if (state === 'reconnecting') {
      window.veditIsOnline = false;
      banner.className = 'reconnecting';
      bannerText.textContent = message || 'Reconnecting to Vedit servers...';
      document.body.classList.add('vedit-offline');
    } else {
      window.veditIsOnline = false;
      banner.className = 'offline';
      bannerText.textContent = message || 'Connection lost — saving, uploads, AI editing, exports, and payments are paused until you reconnect.';
      document.body.classList.add('vedit-offline');
    }
  }

  window.veditCheckConnectivity = async function (showReconnecting) {
    if (!navigator.onLine) {
      setConnState('offline');
      return false;
    }
    if (showReconnecting) setConnState('reconnecting');
    try {
      const res = await fetch('/api/health', { cache: 'no-store' });
      if (res.ok) {
        setConnState('online');
        return true;
      }
      setConnState('offline', 'Vedit server unavailable. Please try again shortly.');
      return false;
    } catch (e) {
      setConnState('offline');
      return false;
    }
  };

  window.addEventListener('offline', () => setConnState('offline'));
  window.addEventListener('online', () => window.veditCheckConnectivity(true));
  document.addEventListener('DOMContentLoaded', refreshInstallButtons);
})();
</script>
