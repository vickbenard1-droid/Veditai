{{-- Developer Control Centre: MONETISATION -> REWARDED ADS --}}
<style>
#devRewardedAdsBtn {
  position: fixed;
  right: 18px;
  bottom: 18px;
  z-index: 9000;
  background: linear-gradient(135deg, #9333ea, #6366f1);
  color: #fff;
  border: none;
  border-radius: 12px;
  padding: 10px 16px;
  font-size: 13px;
  font-weight: 700;
  box-shadow: 0 8px 24px rgba(147, 51, 234, 0.35);
  cursor: pointer;
}
#devRewardedAdsModal {
  position: fixed;
  inset: 0;
  z-index: 9500;
  background: rgba(5, 5, 12, 0.78);
  display: none;
  align-items: center;
  justify-content: center;
  padding: 20px;
}
#devRewardedAdsModal.active { display: flex; }
.dra-card {
  width: 100%;
  max-width: 820px;
  max-height: 90vh;
  overflow-y: auto;
  background: #11111c;
  border: 1px solid #282842;
  border-radius: 16px;
  padding: 22px;
  color: #f3f4f6;
}
.dra-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 10px;
  margin: 14px 0 18px;
}
.dra-stat {
  background: #171726;
  border: 1px solid #26263f;
  border-radius: 12px;
  padding: 12px;
}
.dra-stat span { display: block; font-size: 11px; color: #94a3b8; margin-bottom: 4px; }
.dra-stat strong { font-size: 20px; color: #fff; }
.dra-form-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 12px;
  margin-bottom: 14px;
}
.dra-field label { display: block; font-size: 12px; color: #cbd5e1; margin-bottom: 4px; font-weight: 600; }
.dra-field input, .dra-field select {
  width: 100%;
  background: #0b0b13;
  border: 1px solid #2e2e4a;
  color: #fff;
  border-radius: 8px;
  padding: 8px 10px;
  font-size: 13px;
}
</style>

<button type="button" id="devRewardedAdsBtn" onclick="openDevRewardedAdsModal()">
  🎬 Monetisation: Rewarded Ads
</button>

<div id="devRewardedAdsModal" onclick="if(event.target===this)this.classList.remove('active')">
  <div class="dra-card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
      <div>
        <div style="font-size:11px;color:#a855f7;font-weight:700;letter-spacing:0.08em;">MONETISATION → REWARDED ADS</div>
        <h2 style="margin:2px 0 0;font-size:19px;">Google AdMob SSV Configuration &amp; Analytics</h2>
      </div>
      <button type="button" style="background:#1d1d30;border:1px solid #323252;color:#fff;border-radius:8px;padding:6px 12px;cursor:pointer;" onclick="document.getElementById('devRewardedAdsModal').classList.remove('active')">Close</button>
    </div>

    <div id="draStatusMsg" style="font-size:12px;color:#94a3b8;margin-bottom:10px;">Loading configuration...</div>

    <!-- Analytics Dashboard -->
    <div class="dra-grid">
      <div class="dra-stat"><span>Total Sessions</span><strong id="draStatSessions">--</strong></div>
      <div class="dra-stat"><span>Verified Rewards</span><strong id="draStatVerified">--</strong></div>
      <div class="dra-stat"><span>Credits Distributed</span><strong id="draStatCredits">--</strong></div>
      <div class="dra-stat"><span>Completion Rate</span><strong id="draStatRate">--%</strong></div>
      <div class="dra-stat"><span>Daily Active Earners</span><strong id="draStatDau">--</strong></div>
      <div class="dra-stat"><span>Android / iOS</span><strong id="draStatPlatforms">-- / --</strong></div>
      <div class="dra-stat"><span>Pending / Failed</span><strong id="draStatPendingFailed">-- / --</strong></div>
      <div class="dra-stat"><span>Ad Revenue</span><strong style="font-size:12px;color:#fbbf24;">Unavailable (Reporting API not connected)</strong></div>
    </div>

    <!-- Settings Form -->
    <div class="dra-form-grid">
      <div class="dra-field">
        <label>Rewarded Ads Status</label>
        <select id="draEnabled"><option value="1">Enabled</option><option value="0">Disabled</option></select>
      </div>
      <div class="dra-field">
        <label>Mode</label>
        <select id="draTestMode"><option value="1">Test Mode (Google Test Units)</option><option value="0">Production Mode</option></select>
      </div>
      <div class="dra-field">
        <label>Android Rewarded Ads</label>
        <select id="draAndroidEnabled"><option value="1">Enabled</option><option value="0">Disabled</option></select>
      </div>
      <div class="dra-field">
        <label>iOS Rewarded Ads</label>
        <select id="draIosEnabled"><option value="1">Enabled</option><option value="0">Disabled</option></select>
      </div>
      <div class="dra-field">
        <label>Reward Amount (Credits)</label>
        <input type="number" id="draRewardAmount" min="1" max="50" value="1">
      </div>
      <div class="dra-field">
        <label>Daily Limit (UTC)</label>
        <input type="number" id="draDailyLimit" min="1" max="100" value="10">
      </div>
      <div class="dra-field">
        <label>AdMob Android App ID</label>
        <input type="text" id="draAndroidAppId" placeholder="ca-app-pub-xxxxxxxxxxxxxxxx~yyyyyyyyyy">
      </div>
      <div class="dra-field">
        <label>Android Rewarded Ad Unit ID</label>
        <input type="text" id="draAndroidUnitId" placeholder="ca-app-pub-xxxxxxxxxxxxxxxx/zzzzzzzzzz">
      </div>
      <div class="dra-field">
        <label>AdMob iOS App ID</label>
        <input type="text" id="draIosAppId" placeholder="ca-app-pub-xxxxxxxxxxxxxxxx~yyyyyyyyyy">
      </div>
      <div class="dra-field">
        <label>iOS Rewarded Ad Unit ID</label>
        <input type="text" id="draIosUnitId" placeholder="ca-app-pub-xxxxxxxxxxxxxxxx/zzzzzzzzzz">
      </div>
    </div>

    <div style="background:#171726;border:1px solid #26263f;border-radius:10px;padding:10px 12px;margin-bottom:14px;font-size:12px;">
      <strong>SSV Callback URL:</strong> <code id="draSsvUrl" style="color:#c4b5fd;">/api/ads/admob/ssv</code>
      <span id="draSsvBadge" style="margin-left:10px;color:#34d399;font-weight:700;"></span>
    </div>

    <button type="button" onclick="saveDevRewardedAdsConfig()" style="background:linear-gradient(135deg,#9333ea,#6366f1);color:#fff;border:none;border-radius:10px;padding:11px 18px;font-weight:700;cursor:pointer;">
      💾 Save Rewarded Ads Settings
    </button>
  </div>
</div>

<script>
function getAdminBearerToken() {
  return localStorage.getItem('vedit_admin_token') || localStorage.getItem('admin_token') || (typeof adminToken !== 'undefined' ? adminToken : '');
}

window.openDevRewardedAdsModal = async function() {
  document.getElementById('devRewardedAdsModal').classList.add('active');
  const statusEl = document.getElementById('draStatusMsg');
  statusEl.textContent = 'Loading rewarded ads configuration...';
  try {
    const res = await fetch('/api/admin/rewarded-ads/config', {
      headers: { 'Authorization': 'Bearer ' + getAdminBearerToken(), 'Accept': 'application/json' }
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Unauthorized');

    const c = data.config;
    const a = data.analytics;
    document.getElementById('draEnabled').value = c.enabled ? '1' : '0';
    document.getElementById('draTestMode').value = c.test_mode ? '1' : '0';
    document.getElementById('draAndroidEnabled').value = c.android_enabled ? '1' : '0';
    document.getElementById('draIosEnabled').value = c.ios_enabled ? '1' : '0';
    document.getElementById('draRewardAmount').value = c.reward_amount;
    document.getElementById('draDailyLimit').value = c.daily_limit;
    document.getElementById('draAndroidAppId').value = c.admob_android_app_id || '';
    document.getElementById('draAndroidUnitId').value = c.admob_android_rewarded_unit_id || '';
    document.getElementById('draIosAppId').value = c.admob_ios_app_id || '';
    document.getElementById('draIosUnitId').value = c.admob_ios_rewarded_unit_id || '';
    document.getElementById('draSsvUrl').textContent = c.ssv_callback_url;
    document.getElementById('draSsvBadge').textContent = c.ssv_verification_status === 'ready_ecdsa_sha256' ? '✅ ECDSA-SHA256 Ready' : '⚠️ OpenSSL Missing';

    document.getElementById('draStatSessions').textContent = a.total_sessions;
    document.getElementById('draStatVerified').textContent = a.verified_rewards;
    document.getElementById('draStatCredits').textContent = a.credits_distributed;
    document.getElementById('draStatRate').textContent = a.completion_rate_percent + '%';
    document.getElementById('draStatDau').textContent = a.daily_active_earners;
    document.getElementById('draStatPlatforms').textContent = `${a.platform_breakdown.android} / ${a.platform_breakdown.ios}`;
    document.getElementById('draStatPendingFailed').textContent = `${a.pending_sessions} / ${a.failed_sessions}`;
    statusEl.textContent = 'Configuration loaded.';
  } catch (e) {
    statusEl.textContent = 'Error: ' + e.message;
  }
};

window.saveDevRewardedAdsConfig = async function() {
  const statusEl = document.getElementById('draStatusMsg');
  statusEl.textContent = 'Saving settings...';
  try {
    const res = await fetch('/api/admin/rewarded-ads/config', {
      method: 'POST',
      headers: {
        'Authorization': 'Bearer ' + getAdminBearerToken(),
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        enabled: document.getElementById('draEnabled').value === '1',
        test_mode: document.getElementById('draTestMode').value === '1',
        android_enabled: document.getElementById('draAndroidEnabled').value === '1',
        ios_enabled: document.getElementById('draIosEnabled').value === '1',
        provider: 'admob',
        reward_amount: Number(document.getElementById('draRewardAmount').value || 1),
        daily_limit: Number(document.getElementById('draDailyLimit').value || 10),
        admob_android_app_id: document.getElementById('draAndroidAppId').value,
        admob_android_rewarded_unit_id: document.getElementById('draAndroidUnitId').value,
        admob_ios_app_id: document.getElementById('draIosAppId').value,
        admob_ios_rewarded_unit_id: document.getElementById('draIosUnitId').value,
      })
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Save failed');
    statusEl.textContent = '✅ Rewarded Ads settings saved successfully.';
  } catch (e) {
    statusEl.textContent = '❌ ' + e.message;
  }
};
</script>
