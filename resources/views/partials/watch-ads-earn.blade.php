{{-- Vedit Watch Ads & Earn Credits Modal + Native Android/iOS AdMob Bridge --}}
<style>
#watchAdsEarnModal {
  position: fixed;
  inset: 0;
  z-index: 9700;
  background: rgba(5, 5, 12, 0.78);
  display: none;
  align-items: center;
  justify-content: center;
  padding: 16px;
}
#watchAdsEarnModal.active { display: flex; }
.wae-card {
  width: 100%;
  max-width: 440px;
  max-height: 88vh;
  overflow-y: auto;
  background: #12121f;
  border: 1px solid #2b2b46;
  border-radius: 18px;
  padding: 20px;
  color: #f3f4f6;
  font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
}
.wae-progress-bar {
  height: 8px;
  background: #1e1e33;
  border-radius: 999px;
  overflow: hidden;
  margin: 10px 0 6px;
}
.wae-progress-fill {
  height: 100%;
  background: linear-gradient(90deg, #9333ea, #6366f1);
  transition: width 0.25s ease;
}
.wae-cta {
  width: 100%;
  border: none;
  border-radius: 12px;
  padding: 14px;
  font-size: 14px;
  font-weight: 800;
  color: #fff;
  background: linear-gradient(135deg, #9333ea, #6366f1);
  cursor: pointer;
  margin: 12px 0;
}
.wae-cta:disabled { opacity: 0.5; cursor: not-allowed; }
.wae-status-box {
  display: none;
  border-radius: 12px;
  padding: 12px;
  font-size: 13px;
  margin-bottom: 12px;
}
.wae-status-box.info { display: block; background: rgba(99, 102, 241, 0.16); border: 1px solid rgba(99, 102, 241, 0.45); color: #c7d2fe; }
.wae-status-box.success { display: block; background: rgba(16, 185, 129, 0.16); border: 1px solid rgba(16, 185, 129, 0.45); color: #6ee7b7; }
.wae-status-box.error { display: block; background: rgba(239, 68, 68, 0.16); border: 1px solid rgba(239, 68, 68, 0.45); color: #fca5a5; }
</style>

<div id="watchAdsEarnModal" onclick="if(event.target===this)this.classList.remove('active')">
  <div class="wae-card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
      <div>
        <div style="font-size:11px;color:#a855f7;font-weight:700;letter-spacing:0.06em;">WATCH ADS &amp; EARN CREDITS</div>
        <h3 style="margin:2px 0 0;font-size:18px;">Earn +1 Free Vedit Credit</h3>
      </div>
      <button type="button" style="background:#1c1c30;border:1px solid #303050;color:#fff;border-radius:8px;padding:5px 10px;cursor:pointer;" onclick="document.getElementById('watchAdsEarnModal').classList.remove('active')">✕</button>
    </div>

    <div style="background:#18182a;border:1px solid #282842;border-radius:12px;padding:12px;margin-bottom:12px;">
      <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;">
        <span>Today's Rewards</span>
        <span id="waeEarnedText">0 / 10</span>
      </div>
      <div class="wae-progress-bar"><div class="wae-progress-fill" id="waeProgressFill" style="width:0%"></div></div>
      <div id="waeRemainingText" style="font-size:12px;color:#94a3b8;">Available today: 10 of 10 rewards remaining.</div>
    </div>

    <p style="font-size:12px;color:#9ca3af;line-height:1.45;margin:0 0 10px;">
      Watch a rewarded advertisement to earn 1 Vedit credit. You can earn up to 10 credits daily. Your credit will be added after successful verification. Skipping or failing to complete the advertisement will not earn a credit.
    </p>

    <div id="waeStatusBox" class="wae-status-box"></div>

    <button type="button" id="waeWatchBtn" class="wae-cta" onclick="startRewardedAdFlow()">
      🎬 WATCH AD &amp; EARN 1 CREDIT
    </button>

    <div style="margin-top:12px;">
      <div style="font-size:12px;font-weight:700;color:#cbd5e1;margin-bottom:6px;">Recent Reward History</div>
      <div id="waeHistoryList" style="font-size:12px;color:#94a3b8;">Loading...</div>
    </div>
  </div>
</div>

<script>
(function() {
  let waePollingTimer = null;

  function setWaeStatus(type, text) {
    const box = document.getElementById('waeStatusBox');
    if (!box) return;
    if (!text) { box.className = 'wae-status-box'; box.textContent = ''; return; }
    box.className = 'wae-status-box ' + type;
    box.textContent = text;
  }

  function detectNativePlatform() {
    if (window.VeditNativeAds && window.VeditNativeAds.platform) {
      return window.VeditNativeAds.platform; // 'android' or 'ios'
    }
    if (window.Capacitor && typeof window.Capacitor.getPlatform === 'function') {
      const p = window.Capacitor.getPlatform();
      if (p === 'android' || p === 'ios') return p;
    }
    return null;
  }

  window.openWatchAdsEarnModal = async function() {
    document.getElementById('watchAdsEarnModal')?.classList.add('active');
    setWaeStatus('', '');
    await refreshWaeSummaryAndHistory();
    const pendingUuid = localStorage.getItem('vedit_pending_reward_session');
    if (pendingUuid) {
      pollRewardSessionStatus(pendingUuid, 6);
    }
  };

  async function refreshWaeSummaryAndHistory() {
    if (typeof currentToken === 'undefined' || !currentToken) return;
    try {
      const [sumRes, histRes] = await Promise.all([
        fetch(`${API_BASE}/api/ads/rewarded/summary`, { headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' } }),
        fetch(`${API_BASE}/api/ads/rewarded/history`, { headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' } }),
      ]);
      if (sumRes.ok) {
        const s = await sumRes.json();
        document.getElementById('waeEarnedText').textContent = `${s.earned_today} / ${s.daily_limit}`;
        document.getElementById('waeProgressFill').style.width = `${Math.min(100, Math.round((s.earned_today / Math.max(1, s.daily_limit)) * 100))}%`;
        const btn = document.getElementById('waeWatchBtn');
        if (!s.enabled) {
          document.getElementById('waeRemainingText').textContent = 'Rewarded advertisements are currently disabled.';
          btn.disabled = true;
        } else if (s.remaining_today <= 0) {
          document.getElementById('waeRemainingText').textContent = `You have earned all ${s.daily_limit} free credits available today. Come back tomorrow.`;
          btn.disabled = true;
        } else {
          document.getElementById('waeRemainingText').textContent = `Available today: ${s.remaining_today} of ${s.daily_limit} rewards remaining.`;
          btn.disabled = false;
        }
      }
      if (histRes.ok) {
        const h = await histRes.json();
        const rows = h.data || [];
        const list = document.getElementById('waeHistoryList');
        if (!rows.length) {
          list.innerHTML = 'No rewarded ad credits earned yet.';
        } else {
          list.innerHTML = rows.slice(0, 5).map(r => `
            <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #1f1f33;">
              <span>+${r.reward_amount} Credit (${r.platform})</span>
              <span style="color:#6ee7b7;">Verified</span>
            </div>
          `).join('');
        }
      }
    } catch (e) {}
  }

  async function pollRewardSessionStatus(uuid, attemptsLeft) {
    if (waePollingTimer) clearTimeout(waePollingTimer);
    try {
      const res = await fetch(`${API_BASE}/api/ads/rewarded/status/${encodeURIComponent(uuid)}`, {
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' }
      });
      if (!res.ok) return;
      const data = await res.json();
      if (data.status === 'rewarded') {
        localStorage.removeItem('vedit_pending_reward_session');
        setWaeStatus('success', `SUCCESS: +${data.reward_amount} CREDIT ADDED! Your new balance is ${data.credit_balance} credits.`);
        if (typeof loadUserProfile === 'function') await loadUserProfile();
        await refreshWaeSummaryAndHistory();
        return;
      }
      if (data.status === 'expired' || data.status === 'failed' || data.status === 'rejected') {
        localStorage.removeItem('vedit_pending_reward_session');
        setWaeStatus('error', 'Reward verification did not complete. No credit was added.');
        return;
      }
      if (attemptsLeft > 0) {
        setWaeStatus('info', 'Verifying your reward with Google AdMob...');
        waePollingTimer = setTimeout(() => pollRewardSessionStatus(uuid, attemptsLeft - 1), 2500);
      } else {
        setWaeStatus('info', 'Verification is still pending. Your credit will appear automatically once Google confirms it.');
      }
    } catch (e) {}
  }

  window.startRewardedAdFlow = async function() {
    const platform = detectNativePlatform();
    if (!platform || !window.VeditNativeAds || typeof window.VeditNativeAds.showRewardedAd !== 'function') {
      setWaeStatus('info', 'Rewarded video ads are available exclusively inside the native Vedit Android and iOS apps.');
      return;
    }

    const btn = document.getElementById('waeWatchBtn');
    btn.disabled = true;
    setWaeStatus('info', 'Preparing rewarded advertisement...');

    try {
      const sessRes = await fetch(`${API_BASE}/api/ads/rewarded/session`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ platform })
      });
      const sess = await sessRes.json();
      if (!sessRes.ok) throw new Error(sess.message || 'Unable to start reward session.');

      localStorage.setItem('vedit_pending_reward_session', sess.session_uuid);

      // Invoke native Android/iOS AdMob SDK (never grants credits on client)
      const adResult = await window.VeditNativeAds.showRewardedAd({
        session_uuid: sess.session_uuid,
        ad_unit_id: sess.ad_unit_id,
        custom_data: sess.custom_data,
        platform: sess.platform,
      });

      if (!adResult || !adResult.completed) {
        localStorage.removeItem('vedit_pending_reward_session');
        setWaeStatus('error', adResult?.message || 'Advertisement was skipped or unavailable. No credit was awarded.');
        btn.disabled = false;
        return;
      }

      setWaeStatus('info', 'Verifying your reward...');
      await pollRewardSessionStatus(sess.session_uuid, 12);
    } catch (err) {
      setWaeStatus('error', err.message || 'No advertisement is available right now.');
    } finally {
      btn.disabled = false;
    }
  };
})();
</script>
