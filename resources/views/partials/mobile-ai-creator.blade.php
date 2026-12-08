{{-- Vedit Mobile AI Video Creation Screen (Reference 1) & Real Processing Overlay --}}
<style>
/* Strictly hidden on desktop (> 768px) — zero impact on desktop Studio */
@media (min-width: 769px) {
  #mobileCreateScreen,
  #mobileAiProgressScreen,
  #mobileAddMediaSheet,
  #mobileMediaPickerSheet,
  #mobileReopenCreateBtn {
    display: none !important;
  }
}

@media (max-width: 768px) {
  #mobileCreateScreen {
    position: fixed;
    inset: 0;
    z-index: 9200;
    background: #0b0b12;
    color: #f3f4f6;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    padding: calc(env(safe-area-inset-top, 12px) + 10px) 16px calc(env(safe-area-inset-bottom, 16px) + 28px);
    font-family: -apple-system, BlinkMacSystemFont, 'Inter', 'Segoe UI', Roboto, sans-serif;
    display: none;
  }
  #mobileCreateScreen.active { display: block; }

  .mc-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 18px;
  }
  .mc-brand {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 800;
    font-size: 19px;
    letter-spacing: -0.3px;
  }
  .mc-brand-icon {
    width: 30px;
    height: 30px;
    border-radius: 9px;
    background: linear-gradient(135deg, #8b5cf6, #6366f1);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    color: #fff;
  }
  .mc-header-right {
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .mc-credit-pill {
    background: #171726;
    border: 1px solid #2b2b42;
    border-radius: 999px;
    padding: 6px 12px;
    font-size: 13px;
    font-weight: 700;
    color: #facc15;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    cursor: pointer;
  }
  .mc-studio-link {
    background: #171726;
    border: 1px solid #2b2b42;
    color: #c4b5fd;
    border-radius: 999px;
    padding: 6px 11px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
  }

  .mc-hero {
    text-align: center;
    margin-bottom: 20px;
  }
  .mc-hero h1 {
    font-size: 23px;
    font-weight: 800;
    margin: 0 0 6px;
    letter-spacing: -0.4px;
  }
  .mc-hero h1 span {
    background: linear-gradient(90deg, #a855f7, #ec4899);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }
  .mc-hero p {
    font-size: 13px;
    color: #9ca3af;
    margin: 0;
    line-height: 1.4;
  }

  .mc-section {
    background: #131320;
    border: 1px solid #232338;
    border-radius: 16px;
    padding: 14px;
    margin-bottom: 14px;
  }
  .mc-section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
  }
  .mc-section-title {
    font-size: 14px;
    font-weight: 700;
    color: #f9fafb;
  }
  .mc-section-sub {
    font-size: 12px;
    font-weight: 600;
    color: #a78bfa;
  }

  /* 1. Import Media Strip */
  .mc-media-strip {
    display: flex;
    gap: 10px;
    overflow-x: auto;
    padding-bottom: 4px;
    scrollbar-width: none;
  }
  .mc-media-strip::-webkit-scrollbar { display: none; }

  .mc-media-card {
    position: relative;
    flex: 0 0 88px;
    height: 88px;
    border-radius: 12px;
    overflow: hidden;
    background: #1c1c2e;
    border: 1px solid #2e2e46;
  }
  .mc-media-card video,
  .mc-media-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }
  .mc-media-remove {
    position: absolute;
    top: 4px;
    right: 4px;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    border: none;
    background: rgba(139, 92, 246, 0.92);
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    line-height: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
  }
  .mc-media-dur {
    position: absolute;
    bottom: 4px;
    right: 4px;
    background: rgba(0, 0, 0, 0.72);
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    padding: 2px 5px;
    border-radius: 5px;
  }
  .mc-media-prog {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 4px;
    background: rgba(255,255,255,0.18);
  }
  .mc-media-prog-bar {
    height: 100%;
    background: #a855f7;
    transition: width 0.2s ease;
  }
  .mc-add-tile {
    flex: 0 0 88px;
    height: 88px;
    border-radius: 12px;
    border: 1.5px dashed #3b3b5c;
    background: #171726;
    color: #c4b5fd;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 5px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
  }
  .mc-add-tile span.plus { font-size: 22px; line-height: 1; }

  /* 2. Edit Style Selector */
  .mc-style-row {
    display: flex;
    gap: 10px;
    overflow-x: auto;
    padding-bottom: 6px;
    scrollbar-width: none;
  }
  .mc-style-row::-webkit-scrollbar { display: none; }
  .mc-style-item {
    flex: 0 0 68px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    text-align: center;
  }
  .mc-style-icon {
    width: 58px;
    height: 58px;
    border-radius: 14px;
    background: #1b1b2d;
    border: 2px solid #292942;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    transition: all 0.18s ease;
  }
  .mc-style-item.selected .mc-style-icon {
    border-color: #a855f7;
    background: rgba(168, 85, 247, 0.16);
    box-shadow: 0 0 0 3px rgba(168, 85, 247, 0.18);
  }
  .mc-style-name {
    font-size: 11px;
    color: #9ca3af;
    font-weight: 600;
    line-height: 1.2;
  }
  .mc-style-item.selected .mc-style-name { color: #f3f4f6; }

  .mc-style-info {
    margin-top: 12px;
    background: #181828;
    border: 1px solid #292942;
    border-radius: 14px;
    padding: 12px;
    display: flex;
    gap: 12px;
    align-items: center;
  }
  .mc-style-preview {
    flex: 0 0 92px;
    height: 68px;
    border-radius: 10px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    color: #fff;
    font-weight: 800;
  }
  .mc-style-info-text h4 {
    margin: 0 0 4px;
    font-size: 14px;
    font-weight: 700;
    color: #fff;
  }
  .mc-style-info-text p {
    margin: 0;
    font-size: 12px;
    color: #9ca3af;
    line-height: 1.4;
  }

  /* 3. Duration Pills */
  .mc-dur-row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }
  .mc-dur-pill {
    padding: 7px 13px;
    border-radius: 999px;
    border: 1px solid #2b2b44;
    background: #181828;
    color: #d1d5db;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
  }
  .mc-dur-pill.selected {
    background: linear-gradient(135deg, #9333ea, #6366f1);
    border-color: transparent;
    color: #fff;
  }
  .mc-custom-dur {
    margin-top: 10px;
    display: none;
    align-items: center;
    gap: 8px;
  }
  .mc-custom-dur.active { display: flex; }
  .mc-custom-dur input {
    width: 110px;
    background: #0f0f1a;
    border: 1px solid #353554;
    color: #fff;
    border-radius: 10px;
    padding: 8px 10px;
    font-size: 13px;
  }

  /* 4. Prompt */
  .mc-prompt-box {
    display: flex;
    gap: 8px;
    background: #0f0f1a;
    border: 1px solid #2b2b44;
    border-radius: 12px;
    padding: 10px 12px;
  }
  .mc-prompt-box textarea {
    width: 100%;
    min-height: 68px;
    background: transparent;
    border: none;
    color: #f3f4f6;
    font-size: 13px;
    line-height: 1.45;
    resize: none;
    outline: none;
    font-family: inherit;
  }

  /* Primary CTA */
  .mc-cta-btn {
    width: 100%;
    border: none;
    border-radius: 14px;
    padding: 15px 18px;
    font-size: 16px;
    font-weight: 800;
    color: #fff;
    background: linear-gradient(90deg, #9333ea, #6366f1);
    box-shadow: 0 8px 24px rgba(147, 51, 234, 0.35);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    cursor: pointer;
    margin: 6px 0 18px;
  }
  .mc-cta-btn:disabled {
    opacity: 0.55;
    cursor: not-allowed;
  }
  .mc-error-banner {
    display: none;
    background: rgba(239, 68, 68, 0.14);
    border: 1px solid rgba(239, 68, 68, 0.45);
    color: #fca5a5;
    border-radius: 12px;
    padding: 10px 12px;
    font-size: 12px;
    margin-bottom: 12px;
  }
  .mc-error-banner.active { display: block; }

  /* 5. Recent AI Projects */
  .mc-project-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #181828;
    border: 1px solid #26263d;
    border-radius: 12px;
    padding: 10px 12px;
    margin-bottom: 8px;
    cursor: pointer;
  }
  .mc-project-meta h5 { margin: 0 0 3px; font-size: 13px; font-weight: 700; color: #f3f4f6; }
  .mc-project-meta span { font-size: 11px; color: #9ca3af; }
  .mc-project-badge {
    font-size: 11px;
    font-weight: 700;
    padding: 4px 8px;
    border-radius: 999px;
    background: rgba(16, 185, 129, 0.16);
    color: #34d399;
  }
  .mc-project-badge.pending {
    background: rgba(245, 158, 11, 0.18);
    color: #fbbf24;
  }

  /* Action Sheets & Processing Overlay */
  .mc-sheet-backdrop {
    position: fixed;
    inset: 0;
    z-index: 9500;
    background: rgba(0, 0, 0, 0.65);
    display: none;
    align-items: flex-end;
  }
  .mc-sheet-backdrop.active { display: flex; }
  .mc-sheet {
    width: 100%;
    max-height: 78vh;
    overflow-y: auto;
    background: #141422;
    border-top: 1px solid #2c2c46;
    border-radius: 20px 20px 0 0;
    padding: 18px 16px calc(env(safe-area-inset-bottom, 16px) + 18px);
    color: #f3f4f6;
  }
  .mc-sheet-btn {
    width: 100%;
    text-align: left;
    background: #1d1d30;
    border: 1px solid #2e2e4a;
    color: #fff;
    border-radius: 12px;
    padding: 14px;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 10px;
    cursor: pointer;
  }

  #mobileAiProgressScreen {
    position: fixed;
    inset: 0;
    z-index: 9600;
    background: #0b0b12;
    color: #f3f4f6;
    display: none;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 24px;
    text-align: center;
  }
  #mobileAiProgressScreen.active { display: flex; }
  .mc-prog-step {
    width: 100%;
    max-width: 340px;
    display: flex;
    align-items: center;
    gap: 10px;
    background: #151524;
    border: 1px solid #26263f;
    border-radius: 12px;
    padding: 11px 14px;
    margin-bottom: 8px;
    font-size: 13px;
    text-align: left;
    color: #9ca3af;
  }
  .mc-prog-step.active { border-color: #a855f7; color: #fff; }
  .mc-prog-step.done { border-color: #10b981; color: #6ee7b7; }
  #mobileReopenCreateBtn {
    position: fixed;
    right: 14px;
    bottom: calc(env(safe-area-inset-bottom, 12px) + 68px);
    z-index: 8800;
    background: linear-gradient(135deg, #9333ea, #6366f1);
    color: #fff;
    border: none;
    border-radius: 999px;
    padding: 9px 14px;
    font-size: 12px;
    font-weight: 700;
    box-shadow: 0 6px 18px rgba(147, 51, 234, 0.42);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }
}
</style>

<button type="button" id="mobileReopenCreateBtn" onclick="openMobileCreateScreen()" title="Create a Video with AI">
  ✨ AI Create
</button>

<div id="mobileCreateScreen" aria-label="Create a Video with AI">
  <div class="mc-header">
    <div class="mc-brand">
      <div class="mc-brand-icon">▶</div>
      <span>Vedit</span>
    </div>
    <div class="mc-header-right">
      <button type="button" class="mc-credit-pill" id="mCreateCreditsBtn" onclick="typeof openBuyCreditsModal === 'function' && openBuyCreditsModal()">
        ⚡ <span id="mCreateCredits">--</span>
      </button>
      <button type="button" class="mc-studio-link" onclick="closeMobileCreateScreen()">Open Studio</button>
    </div>
  </div>

  <div class="mc-hero">
    <h1>Create a Video <span>with AI</span></h1>
    <p>Import your clips, choose an edit style, set the length and tell AI how to edit it for you.</p>
  </div>

  <div id="mCreateError" class="mc-error-banner"></div>

  <!-- 1. Import Media -->
  <div class="mc-section">
    <div class="mc-section-head">
      <span class="mc-section-title">1. Import Media</span>
      <span class="mc-section-sub" id="mSelectedCount">0 videos selected</span>
    </div>
    <div class="mc-media-strip" id="mMediaStrip">
      <button type="button" class="mc-add-tile" onclick="openMobileAddMediaSheet()">
        <span class="plus">+</span>
        <span>Add Media</span>
      </button>
    </div>
    <input type="file" id="mPhoneFileInput" accept="video/*" multiple style="display:none" onchange="handleMobilePhoneFiles(this.files)">
  </div>

  <!-- 2. Choose Edit Style -->
  <div class="mc-section">
    <div class="mc-section-head">
      <span class="mc-section-title">2. Choose Edit Style</span>
      <span class="mc-section-sub" id="mSelectedStyleLabel">Vlog</span>
    </div>
    <div class="mc-style-row" id="mStyleRow"></div>
    <div class="mc-style-info" id="mStyleInfoCard">
      <div class="mc-style-preview" id="mStylePreviewBox" style="background:linear-gradient(135deg,#f59e0b,#ec4899);">📷</div>
      <div class="mc-style-info-text">
        <h4 id="mStyleInfoTitle">Vlog</h4>
        <p id="mStyleInfoDesc">Combine footage into a coherent personal story, highlighting memorable moments and maintaining a natural, engaging flow.</p>
      </div>
    </div>
  </div>

  <!-- 3. Duration -->
  <div class="mc-section">
    <div class="mc-section-head">
      <span class="mc-section-title">3. Duration</span>
      <span class="mc-section-sub" id="mSelectedDurLabel">Auto</span>
    </div>
    <div class="mc-dur-row" id="mDurRow">
      <button type="button" class="mc-dur-pill selected" data-dur="auto">Auto</button>
      <button type="button" class="mc-dur-pill" data-dur="15">15s</button>
      <button type="button" class="mc-dur-pill" data-dur="30">30s</button>
      <button type="button" class="mc-dur-pill" data-dur="60">60s</button>
      <button type="button" class="mc-dur-pill" data-dur="90">90s</button>
      <button type="button" class="mc-dur-pill" data-dur="120">2m</button>
      <button type="button" class="mc-dur-pill" data-dur="180">3m</button>
      <button type="button" class="mc-dur-pill" data-dur="custom">Custom</button>
    </div>
    <div class="mc-custom-dur" id="mCustomDurationWrap">
      <input type="number" id="mCustomDurationSec" min="5" max="600" placeholder="Seconds (5-600)" value="45">
      <span style="font-size:12px;color:#9ca3af;">seconds</span>
    </div>
  </div>

  <!-- 4. Prompt (Optional) -->
  <div class="mc-section">
    <div class="mc-section-head">
      <span class="mc-section-title">4. Prompt <span style="color:#38bdf8;font-weight:500;">(Optional)</span></span>
      <span class="mc-section-sub" id="mPromptCounter" style="color:#9ca3af;">0/500</span>
    </div>
    <div class="mc-prompt-box">
      <span style="color:#a855f7;font-size:16px;">✦</span>
      <textarea id="mPromptInput" maxlength="500" placeholder="Describe how you want your video edited. Example: Create an engaging travel vlog using the best moments, smooth transitions, attractive captions and uplifting background music."></textarea>
    </div>
  </div>

  <!-- Primary CTA -->
  <button type="button" class="mc-cta-btn" id="mEditVideoBtn" onclick="startMobileAiVideoEdit()">
    <span>✨ Edit Video</span>
    <span style="font-size:13px;opacity:0.95;">⚡ <span id="mEditCostLabel">3</span> Credits</span>
  </button>

  <!-- 5. Recent AI Projects -->
  <div class="mc-section">
    <div class="mc-section-head">
      <span class="mc-section-title">Recent AI Projects</span>
      <button type="button" style="background:none;border:none;color:#a78bfa;font-size:12px;font-weight:600;cursor:pointer;" onclick="loadMobileRecentProjects()">Refresh</button>
    </div>
    <div id="mRecentProjectsList">
      <div style="font-size:12px;color:#9ca3af;">Loading recent projects...</div>
    </div>
  </div>
</div>

<!-- Add Media Action Sheet -->
<div id="mobileAddMediaSheet" class="mc-sheet-backdrop" onclick="if(event.target===this)this.classList.remove('active')">
  <div class="mc-sheet">
    <h3 style="margin:0 0 14px;font-size:16px;">Add Videos</h3>
    <button type="button" class="mc-sheet-btn" onclick="document.getElementById('mobileAddMediaSheet').classList.remove('active'); document.getElementById('mPhoneFileInput').click();">
      📱 Upload from Phone (Direct &amp; Chunked)
    </button>
    <button type="button" class="mc-sheet-btn" onclick="document.getElementById('mobileAddMediaSheet').classList.remove('active'); openMobileMediaPickerSheet();">
      🗂️ Choose from Vedit My Media
    </button>
    <button type="button" class="mc-sheet-btn" style="text-align:center;background:#11111c;color:#9ca3af;" onclick="document.getElementById('mobileAddMediaSheet').classList.remove('active')">
      Cancel
    </button>
  </div>
</div>

<!-- My Media Picker Sheet -->
<div id="mobileMediaPickerSheet" class="mc-sheet-backdrop" onclick="if(event.target===this)this.classList.remove('active')">
  <div class="mc-sheet">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
      <h3 style="margin:0;font-size:16px;">Select from My Media</h3>
      <button type="button" style="background:#9333ea;color:#fff;border:none;border-radius:8px;padding:6px 12px;font-size:12px;font-weight:700;" onclick="document.getElementById('mobileMediaPickerSheet').classList.remove('active')">Done</button>
    </div>
    <div id="mMediaPickerList" style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;"></div>
  </div>
</div>

<!-- Real AI Processing Progress Overlay -->
<div id="mobileAiProgressScreen">
  <div style="font-size:38px;margin-bottom:12px;">✨</div>
  <h2 style="margin:0 0 6px;font-size:20px;">Creating Your Video</h2>
  <p id="mProgSubtitle" style="margin:0 0 20px;font-size:13px;color:#9ca3af;">Connecting to Vedit AI...</p>

  <div class="mc-prog-step" id="mStep1"><span>1.</span><span>Verifying uploaded media clips</span></div>
  <div class="mc-prog-step" id="mStep2"><span>2.</span><span>Creating project &amp; reserving credits</span></div>
  <div class="mc-prog-step" id="mStep3"><span>3.</span><span>Generating structured AI edit plan</span></div>
  <div class="mc-prog-step" id="mStep4"><span>4.</span><span>Assembling &amp; saving editable timeline</span></div>

  <button type="button" id="mProgCancelBtn" style="margin-top:18px;background:#1f1f33;border:1px solid #353554;color:#d1d5db;border-radius:10px;padding:9px 18px;font-size:13px;display:none;" onclick="document.getElementById('mobileAiProgressScreen').classList.remove('active')">
    Back to Editor
  </button>
</div>

<script>
(function() {
  const MOBILE_STYLES = [
    { key: 'customize',    label: 'Customize',         icon: '✨', grad: 'linear-gradient(135deg,#6366f1,#a855f7)', desc: 'Balanced cuts and natural pacing tailored directly to your custom prompt instructions.' },
    { key: 'vlog',         label: 'Vlog',              icon: '📷', grad: 'linear-gradient(135deg,#f59e0b,#ec4899)', desc: 'Combine footage into a coherent personal story, highlighting memorable moments and maintaining a natural, engaging flow.' },
    { key: 'montage',      label: 'Montage',           icon: '🎞️', grad: 'linear-gradient(135deg,#ec4899,#f43f5e)', desc: 'Fast-paced visual highlights with energetic zoom transitions and vibrant colour grading.' },
    { key: 'talking_head', label: 'Talking Head',      icon: '🎙️', grad: 'linear-gradient(135deg,#0ea5e9,#6366f1)', desc: 'Tight conversational cuts with automatic silence removal for crisp, focused speaking videos.' },
    { key: 'documentary',  label: 'Documentary',       icon: '🎥', grad: 'linear-gradient(135deg,#334155,#0f766e)', desc: 'Narrative-driven pacing with smooth dissolves and grounded documentary colour tone.' },
    { key: 'reel',         label: 'Reel / Short-form', icon: '⚡', grad: 'linear-gradient(135deg,#8b5cf6,#ec4899)', desc: 'High-retention vertical pacing built for Reels, TikTok, and YouTube Shorts.' },
    { key: 'promotional',  label: 'Promotional Video', icon: '📣', grad: 'linear-gradient(135deg,#f97316,#ef4444)', desc: 'Energetic commercial editing with punchy slide transitions and bold visual contrast.' },
    { key: 'cinematic',    label: 'Cinematic',         icon: '🎬', grad: 'linear-gradient(135deg,#1e293b,#7c3aed)', desc: 'Atmospheric, slower-paced cuts with fade-to-black transitions and filmic colour grading.' },
    { key: 'tutorial',     label: 'Tutorial',          icon: '📘', grad: 'linear-gradient(135deg,#10b981,#0284c7)', desc: 'Clear, structured instructional flow with clean dissolves and silence trimming.' },
  ];

  let mSelectedMedia = []; // { id, name, duration, url, uploading, progress }
  let mSelectedStyle = 'vlog';
  let mSelectedDuration = 'auto';
  let mEstimatedCredits = 3;
  let mIsSubmitting = false;

  function fmtDur(sec) {
    const s = Math.max(0, Math.round(Number(sec) || 0));
    const m = Math.floor(s / 60);
    const r = s % 60;
    return `${String(m).padStart(2, '0')}:${String(r).padStart(2, '0')}`;
  }

  function showCreateError(msg) {
    const el = document.getElementById('mCreateError');
    if (!el) return;
    if (!msg) { el.classList.remove('active'); el.textContent = ''; return; }
    el.textContent = msg;
    el.classList.add('active');
  }

  function renderStyleSelector() {
    const row = document.getElementById('mStyleRow');
    if (!row) return;
    row.innerHTML = MOBILE_STYLES.map(st => `
      <div class="mc-style-item ${st.key === mSelectedStyle ? 'selected' : ''}" onclick="window._selectMobileStyle('${st.key}')">
        <div class="mc-style-icon">${st.icon}</div>
        <div class="mc-style-name">${st.label}</div>
      </div>
    `).join('');
    const active = MOBILE_STYLES.find(s => s.key === mSelectedStyle) || MOBILE_STYLES[1];
    document.getElementById('mSelectedStyleLabel').textContent = active.label;
    document.getElementById('mStyleInfoTitle').textContent = active.label;
    document.getElementById('mStyleInfoDesc').textContent = active.desc;
    const box = document.getElementById('mStylePreviewBox');
    box.style.background = active.grad;
    box.textContent = active.icon;
  }

  window._selectMobileStyle = function(key) {
    mSelectedStyle = key;
    renderStyleSelector();
  };

  function renderSelectedMedia() {
    const strip = document.getElementById('mMediaStrip');
    const countEl = document.getElementById('mSelectedCount');
    if (!strip || !countEl) return;
    const readyCount = mSelectedMedia.filter(m => !m.uploading && m.id).length;
    countEl.textContent = `${readyCount} video${readyCount === 1 ? '' : 's'} selected`;

    const cards = mSelectedMedia.map((m, idx) => `
      <div class="mc-media-card">
        <video src="${m.url || ''}" muted playsinline preload="metadata"></video>
        <button type="button" class="mc-media-remove" onclick="window._removeMobileMedia(${idx})">×</button>
        <span class="mc-media-dur">${m.uploading ? (m.progress + '%') : fmtDur(m.duration)}</span>
        ${m.uploading ? `<div class="mc-media-prog"><div class="mc-media-prog-bar" style="width:${m.progress}%"></div></div>` : ''}
      </div>
    `).join('');

    strip.innerHTML = cards + `
      <button type="button" class="mc-add-tile" onclick="openMobileAddMediaSheet()">
        <span class="plus">+</span>
        <span>Add Media</span>
      </button>
    `;
  }

  window._removeMobileMedia = function(idx) {
    mSelectedMedia.splice(idx, 1);
    renderSelectedMedia();
  };

  window.openMobileAddMediaSheet = function() {
    document.getElementById('mobileAddMediaSheet')?.classList.add('active');
  };

  window.openMobileMediaPickerSheet = async function() {
    const sheet = document.getElementById('mobileMediaPickerSheet');
    const list = document.getElementById('mMediaPickerList');
    if (!sheet || !list) return;
    sheet.classList.add('active');
    list.innerHTML = '<div style="grid-column:1/-1;font-size:12px;color:#9ca3af;">Loading My Media...</div>';
    try {
      const res = await fetch(`${API_BASE}/api/media`, {
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' }
      });
      const json = await res.json();
      const items = Array.isArray(json) ? json : (json.data || json.media || []);
      if (!items.length) {
        list.innerHTML = '<div style="grid-column:1/-1;font-size:12px;color:#9ca3af;">No videos in My Media yet.</div>';
        return;
      }
      list.innerHTML = items.map(item => {
        const picked = mSelectedMedia.some(m => String(m.id) === String(item.id));
        const streamUrl = `${API_BASE}/media-stream/${item.id}`;
        return `
          <div onclick="window._toggleLibraryMedia(${item.id}, '${(item.name || 'Video').replace(/'/g, '')}', ${Number(item.duration || 0)})"
               style="position:relative;height:82px;border-radius:10px;overflow:hidden;border:2px solid ${picked ? '#a855f7' : '#2a2a42'};background:#1a1a2c;cursor:pointer;">
            <video src="${streamUrl}" muted playsinline preload="metadata" style="width:100%;height:100%;object-fit:cover;"></video>
            <span class="mc-media-dur">${fmtDur(item.duration)}</span>
            ${picked ? '<span style="position:absolute;top:4px;left:4px;background:#a855f7;color:#fff;font-size:10px;padding:1px 5px;border-radius:6px;font-weight:700;">✓</span>' : ''}
          </div>
        `;
      }).join('');
    } catch (e) {
      list.innerHTML = '<div style="grid-column:1/-1;font-size:12px;color:#fca5a5;">Could not load My Media.</div>';
    }
  };

  window._toggleLibraryMedia = function(id, name, duration) {
    const idx = mSelectedMedia.findIndex(m => String(m.id) === String(id));
    if (idx >= 0) {
      mSelectedMedia.splice(idx, 1);
    } else {
      mSelectedMedia.push({ id, name, duration, url: `${API_BASE}/media-stream/${id}`, uploading: false, progress: 100 });
    }
    renderSelectedMedia();
    openMobileMediaPickerSheet();
  };

  // Chunked upload for large mobile videos (> 8MB), direct upload for smaller videos
  async function uploadSingleMobileFile(file, entry) {
    const CHUNK_THRESHOLD = 8 * 1024 * 1024;
    const DEFAULT_CHUNK_SIZE = 5 * 1024 * 1024;

    if (file.size > CHUNK_THRESHOLD) {
      const initRes = await fetch(`${API_BASE}/api/media/chunk/init`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
          filename: file.name,
          file_size: file.size,
          mime_type: file.type || 'video/mp4',
          type: 'video'
        })
      });
      const initJson = await initRes.json().catch(() => ({}));
      if (!initRes.ok || !initJson.upload_id) {
        const detail = initJson.message || `HTTP ${initRes.status}`;
        throw new Error(`Failed to initialize chunked upload (HTTP ${initRes.status}: ${detail}).`);
      }

      const uploadId = initJson.upload_id;
      const chunkSize = Number(initJson.chunk_size_bytes) > 0 ? Number(initJson.chunk_size_bytes) : DEFAULT_CHUNK_SIZE;
      const totalChunks = Math.ceil(file.size / chunkSize);

      for (let i = 0; i < totalChunks; i++) {
        const blob = file.slice(i * chunkSize, Math.min(file.size, (i + 1) * chunkSize));
        const fd = new FormData();
        fd.append('upload_id', uploadId);
        fd.append('chunk_index', String(i));
        fd.append('chunk', blob, `${file.name}.part${i}`);

        let ok = false;
        let lastErr = '';
        for (let attempt = 0; attempt < 3 && !ok; attempt++) {
          const cRes = await fetch(`${API_BASE}/api/media/chunk/upload`, {
            method: 'POST',
            headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' },
            body: fd
          });
          if (cRes.ok) {
            ok = true;
          } else {
            const cJson = await cRes.json().catch(() => ({}));
            lastErr = `HTTP ${cRes.status}: ${cJson.message || 'chunk rejected'}`;
          }
        }
        if (!ok) throw new Error(`Chunk ${i + 1}/${totalChunks} failed (${lastErr}).`);
        entry.progress = Math.round(((i + 1) / totalChunks) * 95);
        renderSelectedMedia();
      }

      const compRes = await fetch(`${API_BASE}/api/media/chunk/complete`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
          upload_id: uploadId,
          total_chunks: totalChunks,
          duration: Number(entry.duration || 0)
        })
      });
      const compJson = await compRes.json().catch(() => ({}));
      if (!compRes.ok || !compJson.id) {
        const detail = compJson.message || `HTTP ${compRes.status}`;
        throw new Error(`Failed to finalize chunked upload (HTTP ${compRes.status}: ${detail}).`);
      }
      return compJson.media || compJson;
    }

    // Direct upload with real XHR progress
    return await new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      xhr.open('POST', `${API_BASE}/api/media/upload`, true);
      xhr.setRequestHeader('Authorization', `Bearer ${currentToken}`);
      xhr.setRequestHeader('Accept', 'application/json');
      xhr.upload.onprogress = (ev) => {
        if (ev.lengthComputable) {
          entry.progress = Math.round((ev.loaded / ev.total) * 95);
          renderSelectedMedia();
        }
      };
      xhr.onload = () => {
        try {
          const json = JSON.parse(xhr.responseText);
          if (xhr.status >= 200 && xhr.status < 300) resolve(json.media || json);
          else reject(new Error(json.message || 'Upload failed.'));
        } catch (e) { reject(new Error('Invalid server response.')); }
      };
      xhr.onerror = () => reject(new Error('Network error during upload.'));
      const fd = new FormData();
      fd.append('file', file);
      xhr.send(fd);
    });
  }

  window.handleMobilePhoneFiles = async function(fileList) {
    showCreateError('');
    const files = Array.from(fileList || []);
    for (const file of files) {
      const entry = { id: null, name: file.name, duration: 0, url: URL.createObjectURL(file), uploading: true, progress: 5 };
      mSelectedMedia.push(entry);
      renderSelectedMedia();
      try {
        const uploaded = await uploadSingleMobileFile(file, entry);
        entry.id = uploaded.id;
        entry.duration = Number(uploaded.duration || 0);
        entry.url = `${API_BASE}/media-stream/${uploaded.id}`;
        entry.uploading = false;
        entry.progress = 100;
        renderSelectedMedia();
      } catch (err) {
        const idx = mSelectedMedia.indexOf(entry);
        if (idx >= 0) mSelectedMedia.splice(idx, 1);
        renderSelectedMedia();
        showCreateError(`Upload failed for ${file.name}: ${err.message}`);
      }
    }
    const input = document.getElementById('mPhoneFileInput');
    if (input) input.value = '';
  };

  function setProgStep(stepNum, state, subtitle) {
    if (subtitle) document.getElementById('mProgSubtitle').textContent = subtitle;
    for (let i = 1; i <= 4; i++) {
      const el = document.getElementById(`mStep${i}`);
      if (!el) continue;
      el.classList.remove('active', 'done');
      if (i < stepNum) el.classList.add('done');
      else if (i === stepNum) el.classList.add(state);
    }
  }

  function generateUuid() {
    if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
    return 'req_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
  }

  window.startMobileAiVideoEdit = async function() {
    if (mIsSubmitting) return;
    showCreateError('');

    const readyMedia = mSelectedMedia.filter(m => !m.uploading && m.id);
    if (!readyMedia.length) {
      showCreateError('Please import at least one video clip before tapping Edit Video.');
      return;
    }

    let targetDuration = null;
    if (mSelectedDuration === 'custom') {
      const val = Number(document.getElementById('mCustomDurationSec')?.value || 0);
      if (val < 5 || val > 600) {
        showCreateError('Custom duration must be between 5 and 600 seconds.');
        return;
      }
      targetDuration = val;
    } else if (mSelectedDuration !== 'auto') {
      targetDuration = Number(mSelectedDuration);
    }

    mIsSubmitting = true;
    const btn = document.getElementById('mEditVideoBtn');
    if (btn) btn.disabled = true;

    const progScreen = document.getElementById('mobileAiProgressScreen');
    const cancelBtn = document.getElementById('mProgCancelBtn');
    if (cancelBtn) cancelBtn.style.display = 'none';
    if (progScreen) progScreen.classList.add('active');

    const promptText = (document.getElementById('mPromptInput')?.value || '').trim();
    const requestId = generateUuid();

    try {
      // Step 1: Media verified
      setProgStep(1, 'done', 'Media clips verified');

      // Step 2: Create project
      setProgStep(2, 'active', 'Creating project & reserving credits...');
      const styleObj = MOBILE_STYLES.find(s => s.key === mSelectedStyle);
      const projName = promptText ? promptText.slice(0, 36) : `${styleObj ? styleObj.label : 'AI'} Video`;
      const projRes = await fetch(`${API_BASE}/api/projects`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ name: projName })
      });
      if (!projRes.ok) throw new Error('Could not create project.');
      const projJson = await projRes.json();
      const projectId = projJson.id || projJson.project?.id;

      // Step 3: Run Auto-Edit AI Plan with atomic idempotency request_id
      setProgStep(3, 'active', 'Analyzing clips & generating AI edit plan...');
      const runRes = await fetch(`${API_BASE}/api/studio/auto-edit/run`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
          project_id: projectId,
          media_ids: readyMedia.map(m => m.id),
          style: mSelectedStyle,
          target_duration: targetDuration,
          prompt: promptText,
          request_id: requestId,
        })
      });
      const runJson = await runRes.json();
      if (runJson.job_id) {
        try { localStorage.setItem('vedit_active_ai_job_id', String(runJson.job_id)); } catch (e) {}
      }
      if (runRes.status === 402) {
        progScreen.classList.remove('active');
        showCreateError(runJson.message || 'Insufficient credits. Please top up to continue.');
        if (typeof openBuyCreditsModal === 'function') openBuyCreditsModal();
        return;
      }
      if (!runRes.ok || !runJson.edit_plan) {
        throw new Error(runJson.message || 'AI edit plan generation failed.');
      }

      // Step 4: Assemble editable multi-clip timeline & persist before marking complete
      setProgStep(4, 'active', 'Assembling & saving editable timeline...');
      const segments = Array.isArray(runJson.edit_plan.segments) ? runJson.edit_plan.segments : [];
      const assembledClips = segments.map((seg, idx) => {
        const src = readyMedia.find(m => String(m.id) === String(seg.media_id)) || readyMedia[0];
        const start = Number(seg.start || 0);
        const end = Number(seg.end || src.duration || 5);
        return {
          id: `clip_${Date.now()}_${idx}`,
          mediaId: src.id,
          name: src.name,
          url: src.url,
          start,
          end,
          duration: Math.max(0.5, end - start),
          transition: runJson.edit_plan.transition || 'cut',
          reason: seg.reason || '',
        };
      });

      const timelineState = {
        clips: assembledClips,
        style: runJson.edit_plan.style || mSelectedStyle,
        color_preset: runJson.edit_plan.color_preset || 'natural',
        aspect_ratio: runJson.edit_plan.aspect_ratio || (mSelectedStyle === 'reel' ? '9:16' : '16:9'),
        subtitles: [],
        audio: [],
      };

      const saveRes = await fetch(`${API_BASE}/api/projects/${projectId}/autosave`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ timeline_state: timelineState })
      });
      if (!saveRes.ok) throw new Error('Failed to save assembled timeline.');

      setProgStep(4, 'done', 'Your AI video is ready!');
      try { localStorage.removeItem('vedit_active_ai_job_id'); } catch (e) {}
      if (typeof loadUserProfile === 'function') await loadUserProfile();
      if (typeof loadMediaLibrary === 'function') await loadMediaLibrary();

      // Transition into Mobile Vedit Studio
      setTimeout(() => {
        progScreen.classList.remove('active');
        closeMobileCreateScreen();
        if (typeof loadProjectById === 'function') {
          loadProjectById(projectId);
        }
      }, 450);
    } catch (err) {
      document.getElementById('mProgSubtitle').textContent = err.message || 'An error occurred.';
      if (cancelBtn) cancelBtn.style.display = 'inline-block';
      showCreateError(err.message || 'Could not complete AI edit.');
    } finally {
      mIsSubmitting = false;
      if (btn) btn.disabled = false;
    }
  };

  window.loadMobileRecentProjects = async function() {
    const container = document.getElementById('mRecentProjectsList');
    if (!container || !currentToken) return;
    try {
      const res = await fetch(`${API_BASE}/api/projects`, {
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' }
      });
      const json = await res.json();
      const projects = (Array.isArray(json) ? json : (json.data || json.projects || [])).slice(0, 6);
      if (!projects.length) {
        container.innerHTML = '<div style="font-size:12px;color:#9ca3af;">No recent projects yet. Create your first AI video above!</div>';
        return;
      }
      container.innerHTML = projects.map(p => {
        const hasClips = p.timeline_state && Array.isArray(p.timeline_state.clips) && p.timeline_state.clips.length > 0;
        return `
          <div class="mc-project-item" onclick="window._openMobileRecentProject(${p.id})">
            <div class="mc-project-meta">
              <h5>${(p.name || 'Untitled Project').replace(/</g, '&lt;')}</h5>
              <span>${hasClips ? p.timeline_state.clips.length + ' clips' : 'Draft / Unfinished'}</span>
            </div>
            <span class="mc-project-badge ${hasClips ? '' : 'pending'}">${hasClips ? 'Open' : 'Resume'}</span>
          </div>
        `;
      }).join('');
    } catch (e) {
      container.innerHTML = '<div style="font-size:12px;color:#9ca3af;">Unable to load recent projects.</div>';
    }
  };

  window._openMobileRecentProject = function(projectId) {
    closeMobileCreateScreen();
    if (typeof loadProjectById === 'function') {
      loadProjectById(projectId);
    }
  };

  window.openMobileCreateScreen = function() {
    if (window.innerWidth > 768) return;
    const screen = document.getElementById('mobileCreateScreen');
    if (!screen) return;
    screen.classList.add('active');
    renderStyleSelector();
    renderSelectedMedia();
    syncMobileCreateCredits();
    loadMobileRecentProjects();
  };

  window.closeMobileCreateScreen = function() {
    document.getElementById('mobileCreateScreen')?.classList.remove('active');
  };

  async function syncMobileCreateCredits() {
    if (!currentToken) return;
    try {
      const res = await fetch(`${API_BASE}/api/studio/auto-edit/estimate`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ generate_subtitles: false })
      });
      if (res.ok) {
        const data = await res.json();
        mEstimatedCredits = Number(data.estimated_credits ?? 3);
        const balEl = document.getElementById('mCreateCredits');
        const costEl = document.getElementById('mEditCostLabel');
        if (balEl) balEl.textContent = data.current_balance ?? '--';
        if (costEl) costEl.textContent = mEstimatedCredits;
      }
    } catch (e) {}
  }

  // Bind Duration pills & Prompt counter
  document.addEventListener('DOMContentLoaded', () => {
    const durRow = document.getElementById('mDurRow');
    if (durRow) {
      durRow.addEventListener('click', (e) => {
        const pill = e.target.closest('.mc-dur-pill');
        if (!pill) return;
        durRow.querySelectorAll('.mc-dur-pill').forEach(p => p.classList.remove('selected'));
        pill.classList.add('selected');
        mSelectedDuration = pill.dataset.dur;
        document.getElementById('mSelectedDurLabel').textContent = pill.textContent;
        const wrap = document.getElementById('mCustomDurationWrap');
        if (wrap) wrap.classList.toggle('active', mSelectedDuration === 'custom');
      });
    }

    const promptInput = document.getElementById('mPromptInput');
    const promptCounter = document.getElementById('mPromptCounter');
    if (promptInput && promptCounter) {
      promptInput.addEventListener('input', () => {
        promptCounter.textContent = `${promptInput.value.length}/500`;
      });
    }

    // Auto-open Mobile AI Creation screen on mobile viewports when authenticated
    if (window.innerWidth <= 768 && typeof currentToken !== 'undefined' && currentToken) {
      const pendingJobId = localStorage.getItem('vedit_active_ai_job_id');
      if (pendingJobId) {
        fetch(`${API_BASE}/api/studio/auto-edit/status/${encodeURIComponent(pendingJobId)}`, {
          headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' }
        }).then(r => r.ok ? r.json() : null).then(job => {
          if (job && job.status === 'done' && job.project_id) {
            localStorage.removeItem('vedit_active_ai_job_id');
            closeMobileCreateScreen();
            if (typeof loadProjectById === 'function') loadProjectById(job.project_id);
          } else {
            localStorage.removeItem('vedit_active_ai_job_id');
            openMobileCreateScreen();
          }
        }).catch(() => openMobileCreateScreen());
      } else {
        openMobileCreateScreen();
      }
    }
  });
})();
</script>
