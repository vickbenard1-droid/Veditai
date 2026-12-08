{{-- Vedit Unified Studio Redesign — Shared Design System, Desktop & Mobile (Reference Image 2) --}}
<style id="veditUnifiedRedesignStyles">
:root {
  --bg: #090910;
  --sidebar: #101019;
  --panel: #161623;
  --panel-elevated: #1d1d2e;
  --preview: #05050a;
  --accent: #9333ea;
  --accent-light: #a855f7;
  --accent-hover: #7e22ce;
  --text: #f3f4f6;
  --text-muted: #94a3b8;
  --border: #232336;
  --border-strong: #32324d;
  --success: #10b981;
  --danger: #ef4444;
  --warning: #f59e0b;
  --timeline-track: #12121d;
  --timeline-clip: #1f1f33;
  --timeline-clip-active: #7c3aed;
  --timeline-playhead: #a855f7;
  --audio-wave: #2dd4bf;
}

/* ---------------- Unified Typography & Scrollbars ---------------- */
body {
  background: var(--bg) !important;
  color: var(--text) !important;
  font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Inter', sans-serif !important;
}
::-webkit-scrollbar { width: 6px; height: 6px; }
::-webkit-scrollbar-track { background: #0c0c14; }
::-webkit-scrollbar-thumb { background: #2a2a42; border-radius: 999px; }
::-webkit-scrollbar-thumb:hover { background: #3e3e60; }

/* ---------------- Top Application Toolbar ---------------- */
header.top-nav {
  background: #0d0d16 !important;
  border-bottom: 1px solid var(--border) !important;
  box-shadow: 0 1px 0 rgba(255, 255, 255, 0.03);
}
.btn, button.btn {
  border-radius: 10px !important;
  font-weight: 600 !important;
  transition: all 0.16s ease !important;
}
.btn-primary, #exportBtn, #mobileExportTopBtn {
  background: linear-gradient(135deg, #9333ea, #6366f1) !important;
  border: 1px solid rgba(168, 85, 247, 0.35) !important;
  color: #fff !important;
  box-shadow: 0 4px 14px rgba(147, 51, 234, 0.28);
}
.btn-primary:hover, #exportBtn:hover {
  filter: brightness(1.08);
  transform: translateY(-1px);
}

/* ---------------- Desktop Multi-Panel Workspace (> 768px) ---------------- */
@media (min-width: 769px) {
  aside.left-sidebar,
  aside.right-sidebar,
  .sidebar-left,
  .sidebar-right {
    background: var(--sidebar) !important;
    border-color: var(--border) !important;
  }

  .panel-collapse-btn {
    background: var(--panel);
    border: 1px solid var(--border);
    color: var(--text-muted);
    border-radius: 8px;
    padding: 4px 8px;
    font-size: 12px;
    cursor: pointer;
    margin-left: 6px;
  }
  .panel-collapse-btn:hover {
    color: #fff;
    border-color: var(--accent-light);
  }
  body.collapse-left .media-panel,
  body.collapse-left aside.left-sidebar {
    display: none !important;
  }
  body.collapse-right .ai-panel,
  body.collapse-right aside.right-sidebar {
    display: none !important;
  }

  /* Prominent Video Preview Frame */
  .preview-stage, .video-preview-container {
    background: #06060b !important;
  }
  .preview-stage video, #previewVideo {
    border-radius: 14px;
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.55);
    border: 1px solid rgba(255, 255, 255, 0.06);
  }
}

/* ---------------- Refined Editing Toolbar (Reference 2) ---------------- */
.timeline-workspace {
  background: #0d0d16 !important;
  border-top: 1px solid var(--border) !important;
}
.timeline-toolbar {
  background: #11111c !important;
  border-bottom: 1px solid var(--border) !important;
  padding: 8px 12px !important;
  gap: 8px !important;
}
.timeline-timecode {
  background: #181828 !important;
  border: 1px solid var(--border) !important;
  color: #e2e8f0 !important;
  border-radius: 8px !important;
  padding: 5px 10px !important;
  font-family: 'JetBrains Mono', monospace !important;
  font-size: 12px !important;
}
.timeline-btn {
  background: #1a1a2b !important;
  border: 1px solid #2b2b44 !important;
  color: #e5e7eb !important;
  border-radius: 10px !important;
  padding: 6px 11px !important;
  font-size: 12px !important;
  font-weight: 600 !important;
  transition: all 0.15s ease !important;
}
.timeline-btn:hover {
  background: #24243b !important;
  border-color: #a855f7 !important;
  color: #fff !important;
}

/* ---------------- Multitrack Timeline (Reference 2) ---------------- */
.timeline-tracks-scroll {
  background: #0b0b13 !important;
  touch-action: pan-x;
}
.timeline-ruler {
  background: #0f0f1a !important;
  border-bottom: 1px solid var(--border) !important;
  color: #94a3b8 !important;
}
.timeline-playhead {
  background: #a855f7 !important;
  width: 2px !important;
  box-shadow: 0 0 8px rgba(168, 85, 247, 0.7);
}
.timeline-playhead-cap {
  background: #a855f7 !important;
  border-radius: 4px !important;
}
.track-lane {
  background: #12121e !important;
  border: 1px solid #1e1e30 !important;
  border-radius: 10px !important;
  margin: 6px 10px !important;
  min-height: 46px !important;
}
.track-label {
  background: #19192a !important;
  border: 1px solid #2b2b44 !important;
  color: #e2e8f0 !important;
  border-radius: 8px !important;
  font-size: 11px !important;
  font-weight: 700 !important;
  padding: 4px 9px !important;
}

/* Video Clip Blocks */
.timeline-clip, .video-clip-block {
  border-radius: 9px !important;
  border: 1.5px solid #353554 !important;
  background: #1d1d30 !important;
  overflow: hidden;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.timeline-clip.active,
.timeline-clip.selected,
.video-clip-block.active {
  border-color: #a855f7 !important;
  box-shadow: 0 0 0 2px rgba(168, 85, 247, 0.35) !important;
}

/* Audio Track Waveform Aesthetic */
#trackAudioLane {
  background: linear-gradient(90deg, rgba(45, 212, 191, 0.08), rgba(20, 184, 166, 0.04)) !important;
  border-color: rgba(45, 212, 191, 0.25) !important;
}
#audioClipsContainer .timeline-clip {
  background: repeating-linear-gradient(
    90deg,
    rgba(45, 212, 191, 0.26) 0px,
    rgba(45, 212, 191, 0.26) 2px,
    rgba(17, 24, 39, 0.45) 2px,
    rgba(17, 24, 39, 0.45) 5px
  ) !important;
  border-color: rgba(45, 212, 191, 0.55) !important;
  color: #ccfbf1 !important;
}

/* Subtitle Track Blocks */
#trackSubtitlesLane .timeline-clip,
#subtitleClipsContainer .timeline-clip {
  background: rgba(124, 58, 237, 0.24) !important;
  border: 1px solid rgba(168, 85, 247, 0.55) !important;
  color: #ede9fe !important;
  border-radius: 8px !important;
}

/* ---------------- Mobile Studio Workspace Polish (Reference 2, <= 768px) ---------------- */
@media (max-width: 768px) {
  .mobile-view-tabs {
    background: #0e0e18 !important;
    border-top: 1px solid #24243a !important;
    padding-bottom: env(safe-area-inset-bottom, 6px) !important;
  }
  .mobile-view-tabs button.active,
  .mobile-view-tabs .tab-btn.active {
    background: linear-gradient(135deg, #7c3aed, #6366f1) !important;
    color: #fff !important;
    border-radius: 12px !important;
  }
  .timeline-toolbar {
    overflow-x: auto !important;
    flex-wrap: nowrap !important;
    -webkit-overflow-scrolling: touch;
  }
  .timeline-tools-left,
  .timeline-tools-right {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    gap: 6px;
  }
}
</style>

<script>
// Unified Duplicate & Trim actions for Desktop & Mobile Timeline Toolbar
window.duplicateActiveClip = function() {
  if (typeof timelineState === 'undefined' || !timelineState || !Array.isArray(timelineState.clips) || !timelineState.clips.length) {
    if (typeof showToast === 'function') showToast('Select a clip on the timeline to duplicate.');
    return;
  }
  const idx = typeof activeClipIndex === 'number' && activeClipIndex >= 0 ? activeClipIndex : 0;
  const src = timelineState.clips[idx];
  if (!src) return;
  const copy = JSON.parse(JSON.stringify(src));
  copy.id = 'clip_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
  timelineState.clips.splice(idx + 1, 0, copy);
  if (typeof saveHistoryState === 'function') saveHistoryState();
  if (typeof renderTimeline === 'function') renderTimeline();
  if (typeof triggerAutosave === 'function') triggerAutosave();
};

window.trimActiveClipPrompt = function() {
  if (typeof timelineState === 'undefined' || !timelineState || !Array.isArray(timelineState.clips) || !timelineState.clips.length) {
    if (typeof showToast === 'function') showToast('Select a clip on the timeline to trim.');
    return;
  }
  const idx = typeof activeClipIndex === 'number' && activeClipIndex >= 0 ? activeClipIndex : 0;
  const clip = timelineState.clips[idx];
  if (!clip) return;
  const curStart = Number(clip.start || 0).toFixed(1);
  const curEnd = Number(clip.end || clip.duration || 5).toFixed(1);
  const input = prompt(`Trim "${clip.name || 'Clip'}" — enter start,end in seconds (e.g. ${curStart},${curEnd}):`, `${curStart},${curEnd}`);
  if (!input) return;
  const parts = input.split(',').map(v => parseFloat(v.trim()));
  if (parts.length !== 2 || isNaN(parts[0]) || isNaN(parts[1]) || parts[0] < 0 || parts[1] <= parts[0]) {
    alert('Invalid trim range. Please enter start,end (e.g. 0.5,8.0).');
    return;
  }
  clip.start = parts[0];
  clip.end = parts[1];
  clip.duration = Number((parts[1] - parts[0]).toFixed(2));
  if (typeof saveHistoryState === 'function') saveHistoryState();
  if (typeof renderTimeline === 'function') renderTimeline();
  if (typeof triggerAutosave === 'function') triggerAutosave();
};
</script>
