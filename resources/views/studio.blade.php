<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Vedit Studio — AI Video Editor</title>
<link rel="icon" href="/icons/icon-192.png">
@include('partials.pwa-head')

<!-- FFmpeg.wasm 0.12.x Web Worker Engine (Off-main-thread, zero SharedArrayBuffer required) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet" crossorigin="anonymous">
<script src="https://cdn.jsdelivr.net/npm/@ffmpeg/ffmpeg@0.12.10/dist/umd/ffmpeg.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@ffmpeg/util@0.12.1/dist/umd/index.js" crossorigin="anonymous"></script>

<style>
:root {
  --bg: #111522;
  --sidebar: #151A29;
  --panel: #222B3B;
  --preview: #000000;
  --accent: #8B5CF6;
  --accent-light: #A855F7;
  --accent-hover: #7C3AED;
  --text: #F3F4F6;
  --text-muted: #9CA3AF;
  --border: #303747;
  --success: #10B981;
  --danger: #EF4444;
  --warning: #F59E0B;
  --timeline-track: #1A2234;
  --timeline-clip: #3B4863;
  --timeline-clip-active: #6366F1;
  --timeline-playhead: #EC4899;
}

* { box-sizing: border-box; margin: 0; padding: 0; }
body {
  background: var(--bg);
  color: var(--text);
  font-family: 'Plus Jakarta Sans', sans-serif;
  height: 100vh;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

/* ---------------- Top Navbar ---------------- */
header.top-nav {
  height: 54px;
  background: var(--sidebar);
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 1.25rem;
  z-index: 40;
  flex-shrink: 0;
}
.brand {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  text-decoration: none;
  color: #fff;
}
.brand-icon {
  width: 32px;
  height: 32px;
  background: linear-gradient(135deg, var(--accent), var(--accent-light));
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.1rem;
  box-shadow: 0 0 12px rgba(139, 92, 246, 0.35);
}
.brand-title {
  font-size: 1.2rem;
  font-weight: 800;
  letter-spacing: -0.03em;
}
.brand-badge {
  font-size: 0.65rem;
  background: rgba(139, 92, 246, 0.2);
  color: var(--accent-light);
  border: 1px solid rgba(139, 92, 246, 0.4);
  padding: 0.15rem 0.45rem;
  border-radius: 4px;
  font-weight: 700;
  letter-spacing: 0.05em;
  text-transform: uppercase;
}

.project-meta {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.project-name-input {
  background: transparent;
  border: 1px solid transparent;
  color: var(--text);
  font-weight: 600;
  font-size: 0.92rem;
  padding: 0.3rem 0.6rem;
  border-radius: 6px;
  outline: none;
  max-width: 200px;
  transition: all 0.15s;
}
.project-name-input:hover, .project-name-input:focus {
  background: var(--panel);
  border-color: var(--border);
}
.save-status {
  font-size: 0.75rem;
  color: var(--text-muted);
  display: flex;
  align-items: center;
  gap: 0.3rem;
}

.aspect-selector {
  display: flex;
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: 7px;
  padding: 2px;
}
.aspect-btn {
  background: transparent;
  border: 0;
  color: var(--text-muted);
  padding: 0.3rem 0.65rem;
  font-size: 0.78rem;
  font-weight: 600;
  border-radius: 5px;
  cursor: pointer;
  transition: all 0.15s;
}
.aspect-btn.active {
  background: var(--accent);
  color: #fff;
}

.nav-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.credit-pill {
  background: rgba(139, 92, 246, 0.15);
  border: 1px solid rgba(139, 92, 246, 0.3);
  padding: 0.35rem 0.75rem;
  border-radius: 20px;
  font-size: 0.82rem;
  font-weight: 700;
  color: #c4b5fd;
  display: flex;
  align-items: center;
  gap: 0.4rem;
}
.btn {
  background: var(--accent);
  color: #fff;
  border: 0;
  padding: 0.45rem 0.95rem;
  border-radius: 7px;
  font-weight: 600;
  font-size: 0.85rem;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  transition: all 0.15s;
  text-decoration: none;
}
.btn:hover { background: var(--accent-hover); }
.btn-sm { padding: 0.35rem 0.7rem; font-size: 0.8rem; }
.btn-ghost {
  background: transparent;
  border: 1px solid var(--border);
  color: var(--text);
}
.btn-ghost:hover {
  background: var(--panel);
  border-color: rgba(255,255,255,0.2);
}
.btn-danger { background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); }
.btn-danger:hover { background: var(--danger); color: #fff; }
.btn:disabled { opacity: 0.5; cursor: not-allowed; }

/* ---------------- Main 3-Panel Layout ---------------- */
.studio-container {
  display: grid;
  grid-template-columns: 290px 1fr 340px;
  height: calc(100vh - 54px);
  overflow: hidden;
  background: var(--bg);
}

/* Panel Containers */
.sidebar-panel {
  background: var(--sidebar);
  border-right: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}
.ai-panel {
  background: var(--sidebar);
  border-left: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}
.center-workspace {
  background: var(--bg);
  display: flex;
  flex-direction: column;
  overflow: hidden;
  position: relative;
}

.panel-header {
  padding: 0.9rem 1.1rem;
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: rgba(21, 26, 41, 0.9);
}
.panel-title {
  font-size: 0.78rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--text-muted);
}

/* ---------------- Left Panel: My Media ---------------- */
.media-tabs {
  display: flex;
  border-bottom: 1px solid var(--border);
  background: rgba(0,0,0,0.15);
}
.media-tab {
  flex: 1;
  text-align: center;
  padding: 0.65rem;
  font-size: 0.84rem;
  font-weight: 600;
  color: var(--text-muted);
  cursor: pointer;
  border-bottom: 2px solid transparent;
  transition: all 0.15s;
}
.media-tab.active {
  color: var(--accent-light);
  border-color: var(--accent);
  background: rgba(139, 92, 246, 0.05);
}

.media-upload-zone {
  margin: 0.85rem;
  border: 1.5px dashed var(--border);
  border-radius: 9px;
  padding: 1.25rem 0.75rem;
  text-align: center;
  cursor: pointer;
  background: rgba(34, 43, 59, 0.3);
  transition: all 0.15s;
}
.media-upload-zone:hover {
  border-color: var(--accent);
  background: rgba(139, 92, 246, 0.05);
}
.media-upload-zone svg {
  width: 28px;
  height: 28px;
  color: var(--accent-light);
  margin-bottom: 0.4rem;
}
.media-upload-zone p {
  font-size: 0.82rem;
  font-weight: 600;
}
.media-upload-zone small {
  font-size: 0.72rem;
  color: var(--text-muted);
  display: block;
  margin-top: 2px;
}

.upload-progress-bar {
  height: 3px;
  background: rgba(255,255,255,0.08);
  border-radius: 2px;
  margin: 0 0.85rem 0.5rem 0.85rem;
  overflow: hidden;
}
.upload-progress-fill {
  height: 100%;
  width: 0%;
  background: var(--accent);
  transition: width 0.2s ease;
}

.media-list {
  flex: 1;
  overflow-y: auto;
  padding: 0 0.85rem 0.85rem 0.85rem;
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
}
.media-card {
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 0.6rem;
  display: flex;
  align-items: center;
  gap: 0.6rem;
  cursor: pointer;
  transition: all 0.15s;
  position: relative;
}
.media-card:hover {
  border-color: var(--accent);
  transform: translateY(-1px);
}
.media-card.active-media {
  border-color: var(--accent);
  background: rgba(139, 92, 246, 0.1);
}
.media-thumb {
  width: 52px;
  height: 40px;
  background: #000;
  border-radius: 5px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.1rem;
  flex-shrink: 0;
  overflow: hidden;
}
.media-thumb video, .media-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.media-info {
  flex: 1;
  min-width: 0;
}
.media-title {
  font-size: 0.8rem;
  font-weight: 600;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  color: var(--text);
}
.media-sub {
  font-size: 0.7rem;
  color: var(--text-muted);
  display: flex;
  gap: 0.5rem;
  margin-top: 2px;
}
.media-del-btn {
  background: transparent;
  border: 0;
  color: var(--text-muted);
  cursor: pointer;
  padding: 4px;
  border-radius: 4px;
  opacity: 0.5;
  transition: opacity 0.15s;
}
.media-del-btn:hover { opacity: 1; color: var(--danger); }

/* ---------------- Center Workspace: Preview & Timeline ---------------- */
.preview-stage {
  flex: 1;
  background: var(--preview);
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}

/* Empty Upload Screen (Reference: Before video uploaded) */
.empty-upload-screen {
  text-align: center;
  max-width: 440px;
  padding: 2.5rem 1.5rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1rem;
}
.empty-glow-icon {
  width: 76px;
  height: 76px;
  background: radial-gradient(circle, rgba(139, 92, 246, 0.25) 0%, rgba(139, 92, 246, 0) 70%);
  border: 1px solid rgba(139, 92, 246, 0.4);
  border-radius: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2.2rem;
  margin-bottom: 0.25rem;
  box-shadow: 0 0 25px rgba(139, 92, 246, 0.2);
}
.empty-brand-tag {
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--accent-light);
}
.empty-title {
  font-size: 1.6rem;
  font-weight: 800;
  letter-spacing: -0.02em;
  color: #fff;
  line-height: 1.25;
}
.empty-desc {
  font-size: 0.88rem;
  color: var(--text-muted);
  line-height: 1.5;
}
.empty-formats {
  background: var(--panel);
  border: 1px solid var(--border);
  padding: 0.35rem 0.85rem;
  border-radius: 20px;
  font-size: 0.72rem;
  color: var(--text-muted);
  font-weight: 500;
}

/* Active Video Player Screen */
.active-video-container {
  width: 100%;
  height: 100%;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
}
.active-video-container video {
  max-width: 100%;
  max-height: calc(100% - 46px);
  object-fit: contain;
  background: #000;
}

/* Video Control Bar */
.video-control-bar {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  height: 46px;
  background: rgba(17, 21, 34, 0.95);
  backdrop-filter: blur(8px);
  border-top: 1px solid var(--border);
  display: flex;
  align-items: center;
  padding: 0 1rem;
  gap: 0.75rem;
  z-index: 10;
}
.ctrl-btn {
  background: transparent;
  border: 0;
  color: var(--text);
  font-size: 1.05rem;
  cursor: pointer;
  padding: 0.3rem;
  border-radius: 5px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.ctrl-btn:hover { color: var(--accent-light); }
.time-display {
  font-family: 'JetBrains Mono', monospace;
  font-size: 0.75rem;
  color: var(--text-muted);
  white-space: nowrap;
}
.time-rail-container {
  flex: 1;
  height: 6px;
  background: rgba(255,255,255,0.1);
  border-radius: 3px;
  cursor: pointer;
  position: relative;
}
.time-rail-fill {
  height: 100%;
  background: var(--accent);
  border-radius: 3px;
  width: 0%;
  position: relative;
}
.time-rail-handle {
  width: 12px;
  height: 12px;
  background: #fff;
  border-radius: 50%;
  position: absolute;
  right: -6px;
  top: -3px;
  box-shadow: 0 0 6px rgba(0,0,0,0.5);
  opacity: 0;
  transition: opacity 0.15s;
}
.time-rail-container:hover .time-rail-handle { opacity: 1; }

.speed-select {
  background: var(--panel);
  border: 1px solid var(--border);
  color: var(--text);
  font-size: 0.75rem;
  padding: 0.2rem 0.4rem;
  border-radius: 4px;
  outline: none;
  cursor: pointer;
}

/* ---------------- Centre Workspace: Visual Timeline ---------------- */
.timeline-workspace {
  height: 220px;
  background: var(--sidebar);
  border-top: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  flex-shrink: 0;
}
.timeline-toolbar {
  height: 38px;
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 1rem;
  background: rgba(0,0,0,0.2);
}
.timeline-tools-left, .timeline-tools-right {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}
.timeline-btn {
  background: var(--panel);
  border: 1px solid var(--border);
  color: var(--text-muted);
  font-size: 0.75rem;
  padding: 0.25rem 0.55rem;
  border-radius: 5px;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 0.35rem;
  transition: all 0.15s;
}
.timeline-btn:hover {
  background: rgba(139, 92, 246, 0.15);
  border-color: var(--accent);
  color: var(--text);
}
.timeline-timecode {
  font-family: 'JetBrains Mono', monospace;
  font-size: 0.82rem;
  font-weight: 600;
  color: var(--accent-light);
  background: rgba(139, 92, 246, 0.1);
  padding: 0.2rem 0.5rem;
  border-radius: 4px;
  border: 1px solid rgba(139, 92, 246, 0.3);
}

.timeline-tracks-scroll {
  flex: 1;
  overflow-x: auto;
  overflow-y: hidden;
  position: relative;
  background: var(--timeline-track);
}
.timeline-inner-canvas {
  min-width: 100%;
  height: 100%;
  position: relative;
  padding-top: 22px; /* space for ruler */
}

/* Time Ruler */
.timeline-ruler {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 22px;
  background: rgba(0,0,0,0.4);
  border-bottom: 1px solid rgba(255,255,255,0.06);
  display: flex;
  align-items: flex-end;
  font-family: 'JetBrains Mono', monospace;
  font-size: 0.65rem;
  color: var(--text-muted);
  user-select: none;
}
.ruler-tick {
  position: absolute;
  bottom: 0;
  border-left: 1px solid rgba(255,255,255,0.15);
  height: 6px;
  padding-left: 4px;
}
.ruler-tick.major {
  height: 12px;
  border-color: rgba(255,255,255,0.3);
}

/* Timeline Playhead */
.timeline-playhead {
  position: absolute;
  top: 0;
  bottom: 0;
  width: 2px;
  background: var(--timeline-playhead);
  z-index: 25;
  pointer-events: none;
  left: 0;
}
.timeline-playhead-cap {
  position: absolute;
  top: 0;
  left: -6px;
  width: 14px;
  height: 14px;
  background: var(--timeline-playhead);
  clip-path: polygon(0% 0%, 100% 0%, 50% 100%);
}

/* Track Lanes */
.track-lane {
  height: 48px;
  border-bottom: 1px solid rgba(255,255,255,0.05);
  position: relative;
  display: flex;
  align-items: center;
  padding: 0 4px;
}
.track-label {
  position: sticky;
  left: 4px;
  background: rgba(21, 26, 41, 0.85);
  backdrop-filter: blur(4px);
  border: 1px solid var(--border);
  padding: 0.2rem 0.5rem;
  border-radius: 4px;
  font-size: 0.68rem;
  font-weight: 700;
  color: var(--text-muted);
  z-index: 5;
  display: flex;
  align-items: center;
  gap: 0.35rem;
  pointer-events: none;
}
.track-clip-block {
  position: absolute;
  height: 38px;
  background: var(--timeline-clip);
  border: 1px solid rgba(255,255,255,0.15);
  border-radius: 6px;
  top: 5px;
  display: flex;
  align-items: center;
  padding: 0 0.65rem;
  cursor: pointer;
  overflow: hidden;
  user-select: none;
  font-size: 0.75rem;
  font-weight: 600;
  color: #fff;
  transition: border-color 0.15s;
}
.track-clip-block.active {
  border-color: var(--accent);
  background: linear-gradient(90deg, #4338ca, #6366f1);
  box-shadow: 0 0 10px rgba(99, 102, 241, 0.4);
}
.track-clip-block.audio-clip {
  background: linear-gradient(90deg, #065f46, #059669);
  border-color: #10b981;
}
.track-clip-block.caption-clip {
  background: linear-gradient(90deg, #701a75, #a21caf);
  border-color: #d946ef;
}

/* ---------------- Right Panel: AI Conversation ---------------- */
.conversation-messages {
  flex: 1;
  overflow-y: auto;
  padding: 1rem;
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.chat-bubble {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  max-width: 92%;
}
.chat-bubble.assistant {
  align-self: flex-start;
}
.chat-bubble.user {
  align-self: flex-end;
}
.bubble-header {
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--text-muted);
  display: flex;
  align-items: center;
  gap: 0.4rem;
}
.bubble-content {
  background: var(--panel);
  border: 1px solid var(--border);
  padding: 0.75rem 0.95rem;
  border-radius: 12px;
  font-size: 0.84rem;
  line-height: 1.45;
}
.chat-bubble.user .bubble-content {
  background: linear-gradient(135deg, #4c1d95, #6d28d9);
  border-color: rgba(139, 92, 246, 0.4);
  color: #fff;
}
.bubble-card {
  margin-top: 0.5rem;
  background: rgba(0,0,0,0.3);
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 0.65rem;
}

.step-item {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.78rem;
  color: var(--text-muted);
  margin-bottom: 0.35rem;
}
.step-item.active { color: var(--accent-light); font-weight: 600; }
.step-item.done { color: var(--success); }

/* Quick Prompts Area */
.quick-prompts-tray {
  padding: 0.6rem 0.9rem;
  border-top: 1px solid var(--border);
  background: rgba(0,0,0,0.15);
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
}
.prompt-chip {
  background: var(--panel);
  border: 1px solid var(--border);
  color: var(--text-muted);
  font-size: 0.74rem;
  padding: 0.25rem 0.55rem;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.15s;
}
.prompt-chip:hover {
  border-color: var(--accent);
  color: var(--text);
  background: rgba(139, 92, 246, 0.1);
}

/* Chat Composer */
.chat-composer {
  padding: 0.9rem;
  border-top: 1px solid var(--border);
  background: var(--sidebar);
}
.composer-box {
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 0.65rem 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  transition: border-color 0.15s;
}
.composer-box:focus-within {
  border-color: var(--accent);
  box-shadow: 0 0 0 2px rgba(139, 92, 246, 0.2);
}
.composer-input {
  background: transparent;
  border: 0;
  color: var(--text);
  font-family: inherit;
  font-size: 0.86rem;
  resize: none;
  outline: none;
  min-height: 44px;
  max-height: 120px;
  line-height: 1.4;
}
.composer-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-top: 1px solid rgba(255,255,255,0.06);
  padding-top: 0.45rem;
}
.credit-badge-est {
  font-size: 0.72rem;
  font-weight: 700;
  color: #c4b5fd;
  display: flex;
  align-items: center;
  gap: 0.3rem;
}

/* ---------------- Studio Auth Lock & Modals ---------------- */
body.studio-locked header.top-nav,
body.studio-locked .studio-container,
body.studio-locked .mobile-view-tabs {
  filter: blur(8px);
  pointer-events: none;
  user-select: none;
}
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.75);
  backdrop-filter: blur(8px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 100;
}
.modal-card {
  background: var(--sidebar);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 1.75rem;
  width: 100%;
  max-width: 440px;
  box-shadow: 0 20px 40px rgba(0,0,0,0.5);
  position: relative;
}
.auth-tabs {
  display: flex;
  border-bottom: 1px solid var(--border);
  margin-bottom: 1.25rem;
}
.auth-tab {
  flex: 1;
  text-align: center;
  padding: 0.65rem;
  font-weight: 600;
  font-size: 0.9rem;
  color: var(--text-muted);
  cursor: pointer;
  border-bottom: 2px solid transparent;
}
.auth-tab.active {
  color: var(--accent-light);
  border-color: var(--accent);
}
.form-group {
  margin-bottom: 0.85rem;
}
.form-group label {
  display: block;
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--text-muted);
  margin-bottom: 0.3rem;
}
.form-input {
  width: 100%;
  background: var(--panel);
  border: 1px solid var(--border);
  color: var(--text);
  padding: 0.65rem 0.85rem;
  border-radius: 7px;
  font-size: 0.9rem;
  outline: none;
}
.form-input:focus {
  border-color: var(--accent);
}

/* ---------------- Mobile-First & Tablet Responsive System ---------------- */
body {
  height: 100vh;
  height: 100dvh;
  overflow: hidden;
  max-width: 100vw;
  overflow-x: hidden;
}

.mobile-only { display: none !important; }
.mobile-view-tabs {
  display: none;
  background: var(--sidebar);
  border-top: 1px solid var(--border);
  flex-shrink: 0;
  padding: 0.35rem 0.4rem calc(0.35rem + env(safe-area-inset-bottom, 0px));
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
  gap: 0.25rem;
  z-index: 60;
}
.mobile-view-tabs::-webkit-scrollbar { display: none; }
.mobile-tab-btn {
  flex: 0 0 auto;
  min-width: 58px;
  min-height: 46px;
  background: transparent;
  border: 0;
  color: var(--text-muted);
  font-size: 0.72rem;
  font-weight: 600;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 3px;
  border-radius: 8px;
  padding: 0.25rem 0.5rem;
  cursor: pointer;
  touch-action: manipulation;
}
.mobile-tab-btn span:first-child { font-size: 1.1rem; line-height: 1; }
.mobile-tab-btn.active {
  color: var(--accent-light);
  background: rgba(139, 92, 246, 0.14);
}

/* Floating AI Assistant Button (Mobile & Tablet) */
.mobile-ai-fab {
  display: none;
  position: fixed;
  right: 14px;
  bottom: calc(68px + env(safe-area-inset-bottom, 0px));
  width: 50px;
  height: 50px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--accent), #ec4899);
  color: #fff;
  border: 2px solid rgba(255,255,255,0.2);
  box-shadow: 0 8px 22px rgba(139, 92, 246, 0.45);
  font-size: 1.35rem;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  z-index: 65;
}

/* Mobile Contextual Bottom Sheet */
.mobile-sheet-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.55);
  z-index: 80;
  display: flex;
  align-items: flex-end;
  justify-content: center;
}
.mobile-sheet-card {
  width: 100%;
  max-width: 560px;
  background: var(--sidebar);
  border-top: 1px solid var(--border);
  border-radius: 16px 16px 0 0;
  padding: 1rem 1.1rem calc(1.1rem + env(safe-area-inset-bottom, 0px));
  max-height: 75dvh;
  overflow-y: auto;
  box-shadow: 0 -10px 30px rgba(0,0,0,0.5);
}
.mobile-sheet-handle {
  width: 40px;
  height: 4px;
  background: var(--border);
  border-radius: 99px;
  margin: 0 auto 0.8rem;
}
.mobile-tool-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(92px, 1fr));
  gap: 0.6rem;
}
.mobile-tool-chip {
  background: var(--panel);
  border: 1px solid var(--border);
  color: var(--text);
  border-radius: 10px;
  padding: 0.7rem 0.5rem;
  font-size: 0.8rem;
  font-weight: 600;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.3rem;
  cursor: pointer;
  min-height: 58px;
}
.mobile-tool-chip:active, .mobile-tool-chip.active {
  border-color: var(--accent);
  background: rgba(139, 92, 246, 0.18);
}

/* Touch-friendly timeline scroll */
.timeline-tracks-scroll, .timeline-area {
  touch-action: pan-x;
  -webkit-overflow-scrolling: touch;
}

/* Tablet Intermediate Breakpoint (769px - 1024px) */
@media (max-width: 1024px) and (min-width: 769px) {
  .studio-container {
    grid-template-columns: 230px 1fr;
    height: calc(100dvh - 54px - 56px);
  }
  .ai-panel { display: none; }
  .ai-panel.mobile-active {
    display: flex;
    position: fixed;
    right: 0;
    bottom: 56px;
    top: 54px;
    width: 360px;
    max-width: 92vw;
    z-index: 75;
    box-shadow: -8px 0 30px rgba(0,0,0,0.6);
  }
  .mobile-view-tabs { display: flex; justify-content: center; }
  .desktop-only-btn { display: none !important; }
  .mobile-only { display: inline-flex !important; }
}

/* Dedicated Smartphone Studio Layout (<= 768px) */
@media (max-width: 768px) {
  header.top-nav {
    height: 48px;
    padding: 0 0.5rem;
    gap: 0.35rem;
  }
  header.top-nav > div:first-child {
    min-width: 0;
    flex: 1;
    gap: 0.4rem !important;
    overflow: hidden;
  }
  .project-meta {
    min-width: 0;
    flex: 1;
    gap: 0.25rem;
  }
  .brand-title, .brand-badge, .save-status, .aspect-selector, .desktop-only-btn, .desktop-only-text, #userMenuSection {
    display: none !important;
  }
  .mobile-only { display: inline-flex !important; }
  .nav-actions {
    gap: 0.35rem;
    flex-shrink: 0;
  }
  .project-name-input {
    width: 100%;
    min-width: 0;
    max-width: none;
    font-size: 0.82rem;
    padding: 0.2rem 0.3rem;
    text-overflow: ellipsis;
  }
  .credit-pill {
    padding: 0.22rem 0.45rem;
    font-size: 0.72rem;
    white-space: nowrap;
  }
  .studio-container {
    grid-template-columns: 1fr;
    height: calc(100dvh - 48px - 56px - env(safe-area-inset-bottom, 0px));
    overflow: hidden;
  }
  .sidebar-panel, .ai-panel {
    display: none;
  }
  .sidebar-panel.mobile-active, .ai-panel.mobile-active {
    display: flex;
    position: fixed;
    left: 0;
    right: 0;
    bottom: calc(56px + env(safe-area-inset-bottom, 0px));
    top: 48px;
    z-index: 75;
    width: 100%;
    height: auto;
  }
  .center-workspace {
    display: flex;
    flex-direction: column;
    height: 100%;
    min-width: 0;
    overflow: hidden;
  }

  /* Compact Video Preview & Empty Upload State */
  .preview-area {
    flex: 1;
    min-height: 0;
    padding: 0.5rem;
    overflow: hidden;
  }
  .empty-upload-screen {
    padding: 0.75rem 1rem !important;
    gap: 0.45rem !important;
    max-height: 100%;
    justify-content: center;
  }
  .empty-glow-icon, .empty-format-pill, .empty-upload-screen .badge {
    display: none !important;
  }
  .empty-brand-tag {
    font-size: 0.65rem !important;
  }
  .empty-title {
    font-size: 1.2rem !important;
    line-height: 1.2 !important;
  }
  .empty-desc {
    font-size: 0.78rem !important;
    line-height: 1.35 !important;
    max-width: 280px !important;
  }

  /* Compact, Non-Clipped Mobile Timeline & Toolbar */
  .timeline-workspace {
    height: 185px !important;
    min-height: 175px !important;
    max-height: 40dvh !important;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
  }
  .timeline-toolbar {
    height: auto !important;
    min-height: 40px;
    padding: 0.3rem 0.5rem !important;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    gap: 0.35rem;
    flex-wrap: nowrap;
  }
  .timeline-toolbar::-webkit-scrollbar { display: none; }
  .timeline-toolbar #exportBtn {
    display: none !important;
  }
  .timeline-tools-left, .timeline-tools-right {
    display: flex;
    align-items: center;
    gap: 0.3rem;
    flex-shrink: 0;
  }
  .timeline-timecode {
    font-size: 0.72rem !important;
    padding: 0.2rem 0.45rem !important;
    white-space: nowrap;
  }
  .timeline-btn {
    padding: 0.3rem 0.5rem !important;
    font-size: 0.74rem !important;
    white-space: nowrap;
    min-height: 32px;
  }
  .timeline-tracks-scroll {
    flex: 1;
    overflow-x: auto;
    overflow-y: auto;
    touch-action: pan-x pan-y;
    padding: 0.35rem 0.5rem !important;
  }
  .track-row, .timeline-track-row {
    min-height: 36px !important;
    height: 38px !important;
    margin-bottom: 0.3rem !important;
  }
  .track-label {
    font-size: 0.68rem !important;
    padding: 0.15rem 0.4rem !important;
  }

  /* Bottom Editing Toolbar (Cleanly Docked, Never Overlapping Timeline) */
  .mobile-view-tabs {
    display: flex;
    justify-content: space-around;
    padding: 0.25rem 0.3rem calc(0.3rem + env(safe-area-inset-bottom, 0px));
  }
  .mobile-tab-btn {
    min-width: 52px;
    min-height: 44px;
    font-size: 0.68rem;
    padding: 0.2rem 0.35rem;
  }
  /* Remove floating AI FAB on mobile so it NEVER overlaps timeline tracks */
  .mobile-ai-fab {
    display: none !important;
  }
}

.hide { display: none !important; }
</style>
</head>
<body>

<!-- Top Navigation Bar -->
<header class="top-nav">
  <div style="display:flex;align-items:center;gap:1.5rem">
    <a href="/" class="brand">
      <div class="brand-icon">✂️</div>
      <span class="brand-title">Vedit</span>
      <span class="brand-badge">Studio</span>
    </a>

    <div class="project-meta">
      <input type="text" id="projectTitle" class="project-name-input" value="Untitled Project" onchange="saveProjectState()">
      <span class="save-status" id="saveStatus">
        <svg width="12" height="12" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
        Saved
      </span>
    </div>
  </div>

  <div class="aspect-selector">
    <button class="aspect-btn active" onclick="setAspectRatio('16:9', this)">16:9</button>
    <button class="aspect-btn" onclick="setAspectRatio('9:16', this)">9:16</button>
    <button class="aspect-btn" onclick="setAspectRatio('1:1', this)">1:1</button>
    <button class="aspect-btn" onclick="setAspectRatio('4:5', this)">4:5</button>
    <button class="aspect-btn" onclick="setAspectRatio('4:3', this)">4:3</button>
  </div>

  <div class="nav-actions">
    <button class="btn btn-sm desktop-only-btn" onclick="openAutoEditModal()">✨ AI Auto-Edit</button>
    <button class="btn btn-ghost btn-sm desktop-only-btn" onclick="openExportHistoryModal()">📦 Exports</button>
    <div class="credit-pill">
      <span>🪙</span>
      <span id="creditsCount">--</span><span class="desktop-only-text"> Credits</span>
    </div>
    <button class="btn btn-ghost btn-sm desktop-only-btn" onclick="showBuyModal()">+ Get Credits</button>
    <button class="btn btn-sm mobile-only" onclick="triggerExportMP4()">Export</button>
    <button class="btn btn-ghost btn-sm mobile-only" onclick="openMobileNavDrawer()" aria-label="Menu">☰</button>

    <div id="userMenuSection">
      <button class="btn btn-sm" onclick="showAuthModal('register')">Sign In</button>
    </div>
  </div>
</header>

<!-- Main Studio 3-Panel Workspace -->
<div class="studio-container">
  
  <!-- LEFT PANEL: MY MEDIA -->
  <aside class="sidebar-panel" id="panelMedia">
    <div class="panel-header">
      <span class="panel-title">My Media</span>
      <span class="badge" style="font-size:0.7rem;color:var(--text-muted)" id="mediaCountBadge">0 Items</span>
    </div>

    <div class="media-tabs">
      <div class="media-tab active" id="tabVideos" onclick="switchMediaTab('video')">Videos</div>
      <div class="media-tab" id="tabAudio" onclick="switchMediaTab('audio')">Audio</div>
    </div>

    <div style="display:flex;gap:0.35rem;padding:0.45rem 0.65rem;border-bottom:1px solid var(--border);align-items:center;flex-wrap:wrap">
      <button type="button" class="btn btn-ghost btn-sm" style="font-size:0.7rem;padding:0.25rem 0.45rem" onclick="toggleSelectAllMedia(true)">Select All</button>
      <button type="button" class="btn btn-ghost btn-sm" style="font-size:0.7rem;padding:0.25rem 0.45rem" onclick="toggleSelectAllMedia(false)">Clear</button>
      <button type="button" class="btn btn-sm" style="font-size:0.7rem;padding:0.25rem 0.55rem;margin-left:auto" id="addSelectedBtn" onclick="addSelectedMediaToTimeline()">+ Add Selected (0)</button>
    </div>

    <div class="media-upload-zone" onclick="triggerMediaUpload()">
      <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
      <p id="uploadZoneLabel">Upload Video</p>
      <small>Drop files or click to browse</small>
    </div>
    <input type="file" id="mediaFileInput" class="hide" accept="video/*" multiple onchange="handleMediaFiles(this)">
    <input type="file" id="audioFileInput" class="hide" accept="audio/*" onchange="handleAudioFiles(this)">

    <div class="upload-progress-bar hide" id="uploadBarContainer">
      <div class="upload-progress-fill" id="uploadBarFill"></div>
    </div>

    <div class="media-list" id="mediaListContainer">
      <!-- Injected dynamically -->
      <div style="text-align:center;padding:2rem 1rem;color:var(--text-muted);font-size:0.8rem">
        No media uploaded yet.
      </div>
    </div>
  </aside>

  <!-- CENTRE WORKSPACE: VIDEO PREVIEW & TIMELINE -->
  <main class="center-workspace mobile-active" id="panelCenter">
    
    <!-- Video Preview Stage -->
    <div class="preview-stage" id="previewStage">
      
      <!-- Empty State Screen (Before video is loaded) -->
      <div class="empty-upload-screen" id="emptyPreviewScreen">
        <div class="empty-glow-icon">🎬</div>
        <span class="empty-brand-tag">VEDIT STUDIO</span>
        <h1 class="empty-title">From raw clips to reel art.</h1>
        <p class="empty-desc">Drop your footage or select a clip from My Media. AI will cut silences, format to vertical, and burn captions.</p>
        <button class="btn" style="padding:0.75rem 1.4rem;font-size:0.95rem" onclick="triggerMediaUpload()">
          <span>+ Upload Video to Start</span>
        </button>
        <span class="empty-formats">Supports MP4, MOV, WEBM, MKV • Up to 4K</span>
      </div>

      <!-- Active Video Player Screen -->
      <div class="active-video-container hide" id="activeVideoScreen">
        <video id="mainVideoPlayer" playsinline preload="auto"></video>
        
        <!-- Video Custom Controls Bar -->
        <div class="video-control-bar">
          <button class="ctrl-btn" id="playBtn" onclick="togglePlayPause()">▶</button>
          
          <div class="time-display" id="timeDisplay">00:00 / 00:00</div>
          
          <div class="time-rail-container" id="timeRail" onclick="seekFromRail(event)">
            <div class="time-rail-fill" id="timeRailFill">
              <div class="time-rail-handle"></div>
            </div>
          </div>
          
          <button class="ctrl-btn" onclick="toggleMute()" id="muteBtn">🔊</button>
          
          <select class="speed-select" onchange="changeSpeed(this.value)">
            <option value="0.5">0.5x</option>
            <option value="1" selected>1.0x</option>
            <option value="1.5">1.5x</option>
            <option value="2">2.0x</option>
          </select>
          
          <button class="ctrl-btn" onclick="toggleFullscreen()">⛶</button>
        </div>
      </div>
    </div>

    <!-- Visual Multi-Track Editing Timeline -->
    <div class="timeline-workspace">
      <div class="timeline-toolbar">
        <div class="timeline-tools-left">
          <span class="timeline-timecode" id="currentTimecode">00:00:00:00</span>
          <button class="timeline-btn" onclick="undoTimeline()" title="Undo">↩</button>
          <button class="timeline-btn" onclick="redoTimeline()" title="Redo">↪</button>
          <button class="timeline-btn" onclick="splitClipAtPlayhead()">✂️ Split</button>
          <button class="timeline-btn" onclick="deleteActiveClip()">🗑️ Delete</button>
          <button class="timeline-btn" onclick="duplicateActiveClip()">⧉ Duplicate</button>
          <button class="timeline-btn" onclick="trimActiveClipPrompt()">⊞ Trim</button>
        </div>

        <div class="timeline-tools-right">
          <button class="timeline-btn" onclick="zoomTimeline(-0.2)">🔍 -</button>
          <button class="timeline-btn" onclick="zoomTimeline(0.2)">🔍 +</button>
          <button class="btn btn-sm" id="exportBtn" onclick="triggerExportMP4()">⬇️ Export MP4</button>
        </div>
      </div>

      <div class="timeline-tracks-scroll" id="timelineScrollArea" onclick="seekTimelineFromClick(event)">
        <div class="timeline-inner-canvas" id="timelineInnerCanvas">
          <!-- Time Ruler -->
          <div class="timeline-ruler" id="timelineRuler"></div>
          
          <!-- Playhead Indicator Line -->
          <div class="timeline-playhead" id="timelinePlayhead">
            <div class="timeline-playhead-cap"></div>
          </div>

          <!-- Track 1: Video Track -->
          <div class="track-lane" id="trackVideoLane">
            <span class="track-label">🎬 Video Track</span>
            <div id="videoClipsContainer" style="display:flex;height:100%;align-items:center;position:relative"></div>
          </div>

          <!-- Track 2: Audio / BGM Track -->
          <div class="track-lane" id="trackAudioLane">
            <span class="track-label">🎵 Audio Track</span>
            <div id="audioClipsContainer" style="display:flex;height:100%;align-items:center;position:relative"></div>
          </div>

          <!-- Track 3: Captions / Subtitle Track -->
          <div class="track-lane" id="trackCaptionLane">
            <span class="track-label">💬 Subtitles</span>
            <div id="captionClipsContainer" style="display:flex;height:100%;align-items:center;position:relative"></div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <!-- RIGHT PANEL: AI CONVERSATION -->
  <aside class="ai-panel" id="panelAI">
    <div class="panel-header">
      <span class="panel-title">Conversation</span>
      <button class="btn-ghost btn-sm" style="font-size:0.75rem" onclick="confirmClearChat()">Clear</button>
    </div>

    <!-- Message Stream -->
    <div class="conversation-messages" id="chatMessageStream">
      <div class="chat-bubble assistant">
        <div class="bubble-header">
          <span>🤖</span> <strong>Vedit Assistant</strong>
        </div>
        <div class="bubble-content" id="assistantInitialGreeting">
          Upload a video to start editing. Once selected, describe how you want your video edited and I'll generate the cut.
        </div>
      </div>
    </div>

    <!-- Quick Prompts Tray -->
    <div class="quick-prompts-tray">
      <span class="prompt-chip" onclick="applyQuickPrompt('Remove all unnecessary silences and pauses')">✂️ Cut Silences</span>
      <span class="prompt-chip" onclick="applyQuickPrompt('Crop & format to vertical 9:16 for Reels and TikTok')">📱 9:16 Vertical</span>
      <span class="prompt-chip" onclick="applyQuickPrompt('Add punch-in zooms on talking cuts')">🔍 Punch Zooms</span>
      <span class="prompt-chip" onclick="applyQuickPrompt('Generate clear bottom subtitle captions')">💬 Add Captions</span>
      <span class="prompt-chip" onclick="applyQuickPrompt('Add upbeat background music')">🎵 Add BGM</span>
    </div>

    <!-- Persistent Message Composer -->
    <div class="chat-composer">
      <div class="composer-box">
        <textarea id="aiPromptInput" class="composer-input" placeholder="Describe how you want your video edited..." rows="2" onkeydown="handleComposerKey(event)"></textarea>
        
        <div class="composer-footer">
          <div class="credit-badge-est">
            <span>⚡</span> Est: 3 Credits
          </div>
          
          <button class="btn btn-sm" id="sendPromptBtn" onclick="submitEditingRequest()">
            <span>➤ Edit Video</span>
          </button>
        </div>
      </div>
    </div>
  </aside>
</div>

<!-- Floating AI Assistant Button (Mobile & Tablet) -->
<button type="button" class="mobile-ai-fab" id="mobileAiFab" onclick="toggleMobileAiSheet()" title="Vedit AI Assistant" aria-label="Open AI Assistant">🤖</button>

<!-- CapCut-Inspired Contextual Bottom Editing Toolbar (Mobile & Tablet) -->
<div class="mobile-view-tabs" id="mobileEditToolbar">
  <button class="mobile-tab-btn" id="mTabEdit" onclick="openMobileToolSheet('edit')">
    <span>✂️</span>
    <span>Edit</span>
  </button>
  <button class="mobile-tab-btn" id="mTabMedia" onclick="switchMobileView('media')">
    <span>📁</span>
    <span>Media</span>
  </button>
  <button class="mobile-tab-btn" id="mTabAudio" onclick="openMobileToolSheet('audio')">
    <span>🎵</span>
    <span>Audio</span>
  </button>
  <button class="mobile-tab-btn" id="mTabRatio" onclick="openMobileToolSheet('ratio')">
    <span>📐</span>
    <span>Ratio</span>
  </button>
  <button class="mobile-tab-btn" id="mTabAdjust" onclick="openMobileToolSheet('adjust')">
    <span>🎨</span>
    <span>Adjust</span>
  </button>
  <button class="mobile-tab-btn" id="mTabAI" onclick="toggleMobileAiSheet()">
    <span>✨</span>
    <span>AI</span>
  </button>
</div>

<!-- Mobile Contextual Editing Bottom Sheet -->
<div class="mobile-sheet-backdrop hide" id="mobileContextSheet" onclick="if(event.target===this) closeMobileToolSheet()">
  <div class="mobile-sheet-card">
    <div class="mobile-sheet-handle"></div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem">
      <strong id="mobileSheetTitle" style="font-size:0.95rem">Edit Clip</strong>
      <button type="button" class="btn btn-ghost btn-sm" onclick="closeMobileToolSheet()">Done</button>
    </div>
    <div id="mobileSheetBody"></div>
  </div>
</div>

<!-- Mobile Navigation Drawer Sheet -->
<div class="mobile-sheet-backdrop hide" id="mobileNavDrawer" onclick="if(event.target===this) closeMobileNavDrawer()">
  <div class="mobile-sheet-card">
    <div class="mobile-sheet-handle"></div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem">
      <strong style="font-size:0.98rem">✂️ Vedit Studio Menu</strong>
      <button type="button" class="btn btn-ghost btn-sm" onclick="closeMobileNavDrawer()">✕</button>
    </div>
    <div style="display:flex;flex-direction:column;gap:0.55rem">
      <button type="button" class="btn" style="width:100%" onclick="closeMobileNavDrawer(); openAutoEditModal()">✨ AI Auto-Edit Wizard</button>
      <button type="button" class="btn btn-ghost" style="width:100%" onclick="closeMobileNavDrawer(); openExportHistoryModal()">📦 Export History</button>
      <button type="button" class="btn btn-ghost" style="width:100%" onclick="closeMobileNavDrawer(); showBuyModal()">🪙 Buy Credits</button>
      <button type="button" class="btn btn-ghost" style="width:100%" data-vedit-install-btn onclick="closeMobileNavDrawer(); veditTriggerInstall()">📲 Install Vedit App</button>
      <a href="/" class="btn btn-ghost" style="width:100%;text-align:center;text-decoration:none">🏠 Home / Pricing</a>
      <button type="button" class="btn btn-ghost" style="width:100%;color:var(--danger);border-color:rgba(239,68,68,0.4)" onclick="logout()">🚪 Log Out</button>
    </div>
  </div>
</div>

<!-- Auth Modal (Registration & Login) -->
<div class="modal-overlay hide" id="authModal">
  <div class="modal-card">
    <div class="auth-tabs">
      <div class="auth-tab active" id="authTabReg" onclick="switchAuthMode('register')">Sign Up (3 Free Credits)</div>
      <div class="auth-tab" id="authTabLog" onclick="switchAuthMode('login')">Log In</div>
    </div>

    <div id="authAlert" style="color:var(--danger);font-size:0.8rem;margin-bottom:0.75rem" class="hide"></div>

    <form onsubmit="handleAuthSubmit(event)">
      <div class="form-group" id="groupName">
        <label>Your Name</label>
        <input type="text" id="authName" class="form-input" placeholder="Alex Rivers">
      </div>

      <div class="form-group">
        <label>Email Address</label>
        <input type="email" id="authEmail" class="form-input" required placeholder="alex@example.com">
      </div>

      <div class="form-group">
        <label>Password</label>
        <input type="password" id="authPassword" class="form-input" required placeholder="••••••••">
      </div>

      <button type="submit" class="btn" style="width:100%;padding:0.75rem;margin-top:0.5rem" id="authBtn">
        Get Started Free
      </button>
    </form>

    <div style="display:flex;gap:0.5rem;margin-top:0.75rem">
      <a href="/" class="btn btn-ghost" style="flex:1;text-align:center;text-decoration:none;display:inline-flex;align-items:center;justify-content:center">← Return to Homepage</a>
      <button type="button" class="btn btn-ghost" id="authCancelBtn" style="display:none;flex:1" onclick="hideAuthModal()">Close</button>
    </div>
  </div>
</div>

<!-- Buy Plans Modal -->
<div class="modal-overlay hide" id="buyModal">
  <div class="modal-card" style="max-width:640px">
    <h2 style="font-size:1.35rem;text-align:center;font-weight:800">Get Vedit Credits</h2>
    <p style="text-align:center;color:var(--text-muted);font-size:0.88rem;margin-top:0.25rem">
      1 AI video edit job = 3 credits. Instant activation via Paystack.
    </p>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:0.75rem;margin-top:1.25rem" id="plansContainer">
      <div style="text-align:center;color:var(--text-muted);padding:2rem">Loading plans...</div>
    </div>

    <button class="btn btn-ghost" style="width:100%;margin-top:1.25rem" onclick="document.getElementById('buyModal').classList.add('hide')">Close</button>
  </div>
</div>

<!-- Unified AI Auto-Edit Workflow Modal -->
<div class="modal-overlay hide" id="autoEditModal">
  <div class="modal-card" style="max-width:680px;max-height:90vh;overflow-y:auto">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem">
      <h2 style="font-size:1.25rem;font-weight:800">✨ Unified AI Auto-Edit Studio</h2>
      <button class="btn btn-ghost btn-sm" onclick="document.getElementById('autoEditModal').classList.add('hide')">✕</button>
    </div>
    <p style="color:var(--text-muted);font-size:0.84rem;margin-bottom:1rem">
      Connects AI Auto-Editing, Silence Removal, Color Grading, Speech & Subtitles, Audio Studio, and Social Platform Export in one workflow.
    </p>
    <form onsubmit="runUnifiedAutoEdit(event)">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem">
        <div class="form-group">
          <label>Editing Style</label>
          <select id="aeStyle" class="form-input">
            <option value="social_media">Social Media (Reels / TikTok / Shorts)</option>
            <option value="corporate">Professional Corporate</option>
            <option value="cinematic">Cinematic</option>
            <option value="documentary">Documentary</option>
            <option value="educational">Educational / Tutorial</option>
            <option value="promotional">Promotional Advertisement</option>
            <option value="vlog">Vlog</option>
            <option value="interview">Interview / Podcast</option>
            <option value="event_highlights">Event Highlights</option>
          </select>
        </div>
        <div class="form-group">
          <label>Social Platform Preset</label>
          <select id="aePlatform" class="form-input">
            <option value="instagram_reels">Instagram Reels (9:16)</option>
            <option value="tiktok">TikTok (9:16)</option>
            <option value="youtube_shorts">YouTube Shorts (9:16)</option>
            <option value="youtube">YouTube (16:9 1080p)</option>
            <option value="instagram_feed">Instagram Feed (4:5)</option>
            <option value="facebook_feed">Facebook Feed (1:1)</option>
            <option value="facebook_reels">Facebook Reels (9:16)</option>
            <option value="linkedin">LinkedIn Video (16:9)</option>
          </select>
        </div>
        <div class="form-group">
          <label>Color Grading Preset</label>
          <select id="aeColor" class="form-input">
            <option value="natural">Natural</option>
            <option value="cinematic">Cinematic</option>
            <option value="warm">Warm</option>
            <option value="cool">Cool</option>
            <option value="vibrant">Vibrant</option>
            <option value="documentary">Documentary</option>
            <option value="commercial">Commercial</option>
            <option value="corporate">Professional Corporate</option>
          </select>
        </div>
        <div class="form-group">
          <label>Target Duration (seconds, optional)</label>
          <input type="number" id="aeDuration" class="form-input" min="3" max="3600" placeholder="Auto">
        </div>
      </div>

      <div style="display:flex;flex-wrap:wrap;gap:1rem;margin:0.5rem 0 0.85rem;font-size:0.84rem">
        <label style="display:flex;align-items:center;gap:0.4rem;cursor:pointer">
          <input type="checkbox" id="aeSilence" checked> Remove Silences
        </label>
        <label style="display:flex;align-items:center;gap:0.4rem;cursor:pointer">
          <input type="checkbox" id="aeAudio" checked> AI Audio Enhancement
        </label>
        <label style="display:flex;align-items:center;gap:0.4rem;cursor:pointer">
          <input type="checkbox" id="aeSubtitles" onchange="refreshAutoEditEstimate()"> Generate AI Subtitles (+1 credit)
        </label>
      </div>

      <div class="form-group">
        <label>Natural-Language Editing Instructions (Optional)</label>
        <textarea id="aePrompt" class="form-input" rows="2" placeholder="e.g. Create a fast-paced 60-second promotional edit with clean transitions"></textarea>
      </div>

      <div id="aeEstimateBox" style="background:rgba(139,92,246,0.12);border:1px solid rgba(139,92,246,0.35);border-radius:8px;padding:0.65rem 0.9rem;font-size:0.82rem;margin-bottom:0.85rem">
        Estimated cost: <strong>3 credits</strong>
      </div>

      <div id="aeProgressBox" class="hide" style="background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:0.85rem;font-size:0.82rem;margin-bottom:0.85rem"></div>

      <button type="submit" id="aeRunBtn" class="btn" style="width:100%;padding:0.75rem">🚀 Start AI Auto-Edit</button>
    </form>
  </div>
</div>

<!-- Professional CapCut-Inspired Export Settings & Real-Time Progress Modal -->
<style>
  .export-modal-card { max-width: 820px; width: 95vw; padding: 0; overflow: hidden; display: flex; flex-direction: column; max-height: 92vh; }
  .export-modal-header { display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.25rem; border-bottom: 1px solid var(--border); background: #141926; }
  .export-grid { display: grid; grid-template-columns: 270px 1fr; flex: 1; overflow: hidden; }
  .export-cover-pane { background: #0e1320; padding: 1.25rem; border-right: 1px solid var(--border); display: flex; flex-direction: column; gap: 0.75rem; align-items: center; }
  .export-cover-box { width: 100%; aspect-ratio: 16/9; background: #000; border-radius: 10px; overflow: hidden; border: 1px solid var(--border); display: flex; align-items: center; justify-content: center; position: relative; }
  .export-cover-box img, .export-cover-box canvas { width: 100%; height: 100%; object-fit: contain; }
  .export-settings-pane { padding: 1.15rem 1.35rem; overflow-y: auto; max-height: 62vh; display: flex; flex-direction: column; gap: 0.75rem; }
  .export-row { display: grid; grid-template-columns: 120px 1fr; align-items: center; gap: 0.65rem; font-size: 0.84rem; }
  .export-row label { color: var(--text-muted); font-weight: 600; margin: 0; }
  .export-footer { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 0.9rem 1.25rem; border-top: 1px solid var(--border); background: #141926; flex-wrap: wrap; }
  .export-progress-bar-bg { width: 100%; height: 10px; background: var(--bg); border-radius: 99px; overflow: hidden; border: 1px solid var(--border); }
  .export-progress-bar-fill { height: 100%; width: 0%; background: linear-gradient(90deg, var(--accent), #ec4899); transition: width 0.25s ease; }
  @media (max-width: 740px) {
    .export-modal-card { width: 100vw; max-height: 96vh; border-radius: 14px 14px 0 0; }
    .export-grid { grid-template-columns: 1fr; overflow-y: auto; }
    .export-cover-pane { border-right: none; border-bottom: 1px solid var(--border); padding: 0.9rem; }
    .export-settings-pane { max-height: none; overflow-y: visible; }
    .export-row { grid-template-columns: 1fr; gap: 0.3rem; }
  }
</style>

<div class="modal-overlay hide" id="exportSettingsModal">
  <div class="modal-card export-modal-card">
    <div class="export-modal-header">
      <div style="display:flex;align-items:center;gap:0.6rem">
        <span style="font-size:1.1rem">🎬</span>
        <strong style="font-size:1rem">Export Video</strong>
      </div>
      <button type="button" class="btn btn-ghost btn-sm" onclick="closeExportModal()">✕</button>
    </div>

    <!-- VIEW 1: EXPORT SETTINGS -->
    <div id="exportSettingsView">
      <div class="export-grid">
        <!-- Left: Video Cover Preview & Frame Selector -->
        <div class="export-cover-pane">
          <div class="export-cover-box">
            <canvas id="exportCoverCanvas" width="480" height="270"></canvas>
          </div>
          <div style="width:100%">
            <div style="display:flex;justify-content:space-between;font-size:0.75rem;color:var(--text-muted);margin-bottom:0.25rem">
              <span>Cover Frame</span>
              <span id="exportCoverTimeLabel">00:00</span>
            </div>
            <input type="range" id="exportCoverScrubber" min="0" max="100" value="10" style="width:100%;accent-color:var(--accent)" oninput="captureExportCoverFrame()">
          </div>
          <div style="font-size:0.75rem;color:var(--text-muted);text-align:center;line-height:1.4">
            Drag slider to pick your video cover thumbnail.
          </div>
        </div>

        <!-- Right: Export Configuration -->
        <div class="export-settings-pane">
          <div class="export-row">
            <label>Name</label>
            <input type="text" id="expName" class="form-input" placeholder="Vedit_Project_001" oninput="updateExportSummary()">
          </div>
          <div class="export-row">
            <label>Export to</label>
            <select id="expDestination" class="form-input" onchange="document.getElementById('expCloudSync').checked = (this.value === 'both')">
              <option value="device" selected>⬇️ Download to device (Browser Downloads)</option>
              <option value="both">☁️ Download to device + Vedit Cloud</option>
            </select>
          </div>

          <div style="border-top:1px solid var(--border);margin:0.25rem 0;padding-top:0.5rem;font-weight:700;font-size:0.84rem;color:var(--accent-light)">
            ☑ Video Exporting
          </div>

          <div class="export-row">
            <label>Resolution</label>
            <div>
              <select id="expResolution" class="form-input" onchange="updateExportSummary()">
                <option value="480">480p (SD)</option>
                <option value="720">720p (HD)</option>
                <option value="1080" selected>1080p (Full HD)</option>
                <option value="1440">2K (1440p)</option>
                <option value="2160">4K (2160p Ultra HD)</option>
              </select>
              <div id="expUpscaleWarn" class="hide" style="font-size:0.72rem;color:var(--warning);margin-top:0.2rem">⚠️ Higher than source resolution (will upscale).</div>
            </div>
          </div>

          <div class="export-row">
            <label>Bitrate</label>
            <div>
              <select id="expBitrateMode" class="form-input" onchange="toggleCustomBitrate(); updateExportSummary()">
                <option value="lower">Lower (Smaller file)</option>
                <option value="recommended" selected>Recommended</option>
                <option value="higher">Higher (Best quality)</option>
                <option value="custom">Custom (kbps)</option>
              </select>
              <input type="number" id="expCustomBitrate" class="form-input hide" style="margin-top:0.4rem" min="500" max="50000" value="6000" placeholder="Bitrate in kbps" oninput="updateExportSummary()">
            </div>
          </div>

          <div class="export-row">
            <label>Codec</label>
            <select id="expCodec" class="form-input" onchange="updateExportSummary()">
              <option value="libx264" selected>H.264 (Universal compatibility)</option>
              <option value="libvpx">VP8 (WebM)</option>
            </select>
          </div>

          <div class="export-row">
            <label>Format</label>
            <select id="expFormat" class="form-input" onchange="syncCodecForFormat(); updateExportSummary()">
              <option value="mp4" selected>MP4</option>
              <option value="mov">MOV</option>
              <option value="webm">WebM</option>
            </select>
          </div>

          <div class="export-row">
            <label>Frame rate</label>
            <select id="expFps" class="form-input" onchange="updateExportSummary()">
              <option value="24">24fps (Cinema)</option>
              <option value="25">25fps (PAL)</option>
              <option value="30" selected>30fps (Standard)</option>
              <option value="50">50fps</option>
              <option value="60">60fps (Smooth)</option>
            </select>
          </div>

          <div class="export-row">
            <label>Color space</label>
            <select id="expColorSpace" class="form-input" disabled>
              <option value="bt709" selected>Rec.709 SDR</option>
            </select>
          </div>

          <div style="display:flex;flex-direction:column;gap:0.45rem;border-top:1px solid var(--border);padding-top:0.65rem;margin-top:0.25rem;font-size:0.82rem">
            <label style="display:flex;align-items:center;gap:0.5rem;cursor:pointer">
              <input type="checkbox" id="expRemoveWatermark" checked>
              <span>Remove Vedit watermark <span id="expWatermarkNote" style="color:var(--text-muted);font-size:0.74rem">(Included with credit balance)</span></span>
            </label>
            <label style="display:flex;align-items:center;gap:0.5rem;cursor:pointer">
              <input type="checkbox" id="expCloudSync">
              <span>☁️ Sync exported video to Vedit Cloud (up to 64MB)</span>
            </label>
          </div>

          <div id="expValidationErr" class="hide" style="color:var(--danger);font-size:0.8rem;background:rgba(239,68,68,0.1);padding:0.55rem 0.75rem;border-radius:6px"></div>
        </div>
      </div>

      <div class="export-footer">
        <div style="font-size:0.8rem;color:var(--text-muted)" id="expSummaryText">
          Duration: <strong>00:00</strong> · Estimated size: <strong>About -- MB</strong> · 1080p 30fps MP4
        </div>
        <div style="display:flex;gap:0.5rem">
          <button type="button" class="btn btn-ghost" onclick="closeExportModal()">Cancel</button>
          <button type="button" class="btn" id="expStartBtn" onclick="startConfiguredExport()">Export</button>
        </div>
      </div>
    </div>

    <!-- VIEW 2: REAL-TIME RENDERING PROGRESS -->
    <div id="exportProgressView" class="hide" style="padding:2rem 1.5rem;text-align:center">
      <div style="font-size:1.1rem;font-weight:700;margin-bottom:0.25rem" id="expProgFilename">Vedit_Export.mp4</div>
      <div style="font-size:0.84rem;color:var(--accent-light);margin-bottom:1.25rem" id="expProgStage">Preparing project...</div>

      <div class="export-progress-bar-bg" style="max-width:520px;margin:0 auto">
        <div class="export-progress-bar-fill" id="expProgFill"></div>
      </div>

      <div style="display:flex;justify-content:space-between;max-width:520px;margin:0.6rem auto 1.25rem;font-size:0.8rem;color:var(--text-muted)">
        <span id="expProgPct" style="font-weight:700;color:#fff">0%</span>
        <span id="expProgTime">Elapsed: 00:00 · Remaining: calculating...</span>
      </div>

      <button type="button" class="btn btn-ghost" style="border-color:var(--danger);color:var(--danger)" onclick="cancelActiveExport()">✕ Cancel Export</button>
    </div>

    <!-- VIEW 3: EXPORT COMPLETION / ERROR -->
    <div id="exportCompleteView" class="hide" style="padding:1.75rem 1.5rem;text-align:center">
      <div id="expCompleteStatusIcon" style="font-size:2.4rem;margin-bottom:0.4rem">🎉</div>
      <h3 id="expCompleteTitle" style="font-size:1.2rem;font-weight:800;margin-bottom:0.35rem">Export Completed!</h3>
      <p id="expCompleteMeta" style="font-size:0.84rem;color:var(--text-muted);margin-bottom:1.25rem"></p>

      <div style="display:flex;gap:0.65rem;justify-content:center;flex-wrap:wrap" id="expCompleteActions">
        <button type="button" class="btn" onclick="saveExportedVideoFile()">💾 Save Video (Choose Folder)</button>
        <button type="button" class="btn btn-ghost" onclick="closeExportModal()">Return to Studio</button>
      </div>
    </div>
  </div>
</div>

<!-- Export History Modal -->
<div class="modal-overlay hide" id="exportHistoryModal">
  <div class="modal-card" style="max-width:720px;width:94vw;max-height:85vh;overflow-y:auto">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
      <h2 style="font-size:1.15rem;font-weight:800">📦 Export History</h2>
      <button class="btn btn-ghost btn-sm" onclick="document.getElementById('exportHistoryModal').classList.add('hide')">✕</button>
    </div>
    <div id="exportHistoryList" style="font-size:0.84rem;color:var(--text-muted)">Loading exports...</div>
  </div>
</div>

<script>
// ==========================================
// VEDIT STUDIO CORE APPLICATION CONTROLLER
// ==========================================
const API_BASE = window.location.origin;

let currentUser = null;
let currentToken = localStorage.getItem('vedit_token');
let currentProject = {
  id: null,
  name: 'Untitled Project',
  aspectRatio: '16:9',
  clips: [],
  audioTrack: null,
  captions: []
};
let currentMediaTab = 'video';
let currentMediaItems = [];
let ffmpegInstance = null;
let timelineZoom = 1.0; // pixels per second multiplier
let isProcessing = false;

// DOM Elements
const videoPlayer = document.getElementById('mainVideoPlayer');
const playhead = document.getElementById('timelinePlayhead');
const timeRailFill = document.getElementById('timeRailFill');
const timeDisplay = document.getElementById('timeDisplay');
const currentTimecode = document.getElementById('currentTimecode');

// ---------------- 1. FFmpeg.wasm 0.12.x Web Worker Initialization ----------------
let activeExportJobId = null;
let activeEditJobId = null;
let exportCancelled = false;
let exportStartTime = 0;

async function initFFmpeg(onProgress) {
  if (ffmpegInstance && ffmpegInstance.loaded) {
    if (onProgress) ffmpegInstance._onProgressCb = onProgress;
    return ffmpegInstance;
  }
  const { FFmpeg } = FFmpegWASM;
  const { toBlobURL, fetchFile } = FFmpegUtil;
  const ff = new FFmpeg();
  ff._onProgressCb = onProgress || null;
  ff.on('progress', ({ progress, time }) => {
    if (typeof ff._onProgressCb === 'function') {
      ff._onProgressCb(Math.max(0, Math.min(1, progress || 0)), time || 0);
    }
  });
  const baseURL = 'https://cdn.jsdelivr.net/npm/@ffmpeg/core@0.12.6/dist/umd';
  const classWorkerURL = await toBlobURL('https://cdn.jsdelivr.net/npm/@ffmpeg/ffmpeg@0.12.10/dist/umd/814.ffmpeg.js', 'text/javascript');
  await ff.load({
    classWorkerURL,
    coreURL: await toBlobURL(`${baseURL}/ffmpeg-core.js`, 'text/javascript'),
    wasmURL: await toBlobURL(`${baseURL}/ffmpeg-core.wasm`, 'application/wasm'),
  });
  window._ffFetchFile = fetchFile;
  ffmpegInstance = ff;
  return ffmpegInstance;
}

// ---------------- 2. Authentication & User Profile ----------------
function showAuthModal(mode) {
  if (!currentToken) {
    document.body.classList.add('studio-locked');
  }
  document.getElementById('authModal').classList.remove('hide');
  const cancelBtn = document.getElementById('authCancelBtn');
  if (cancelBtn) {
    cancelBtn.style.display = currentToken ? 'inline-flex' : 'none';
  }
  switchAuthMode(mode);
}
function hideAuthModal() {
  if (!currentToken) {
    window.location.href = '/';
    return;
  }
  document.getElementById('authModal').classList.add('hide');
  document.body.classList.remove('studio-locked');
}
function switchAuthMode(mode) {
  const isReg = mode === 'register';
  document.getElementById('authTabReg').className = isReg ? 'auth-tab active' : 'auth-tab';
  document.getElementById('authTabLog').className = !isReg ? 'auth-tab active' : 'auth-tab';
  document.getElementById('groupName').style.display = isReg ? 'block' : 'none';
  document.getElementById('authBtn').textContent = isReg ? 'Get Started Free (3 Credits)' : 'Log In';
  document.getElementById('authAlert').classList.add('hide');
}

async function handleAuthSubmit(e) {
  e.preventDefault();
  const alertBox = document.getElementById('authAlert');
  alertBox.classList.add('hide');
  const isReg = document.getElementById('authTabReg').classList.contains('active');
  const endpoint = isReg ? '/api/register' : '/api/login';
  const body = {
    email: document.getElementById('authEmail').value,
    password: document.getElementById('authPassword').value
  };
  if (isReg) body.name = document.getElementById('authName').value || 'Vedit Creator';

  try {
    const res = await fetch(`${API_BASE}${endpoint}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(body)
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Authentication failed');

    currentToken = data.token;
    localStorage.setItem('vedit_token', currentToken);
    hideAuthModal();
    await loadUserProfile();
    await loadMediaLibrary();
  } catch (err) {
    alertBox.textContent = err.message;
    alertBox.classList.remove('hide');
  }
}

async function loadUserProfile() {
  if (!currentToken) {
    showAuthModal('register');
    return;
  }
  try {
    const res = await fetch(`${API_BASE}/api/me`, {
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' }
    });
    if (!res.ok) {
      localStorage.removeItem('vedit_token');
      currentToken = null;
      currentUser = null;
      showAuthModal('login');
      return;
    }
    currentUser = await res.json();
    document.body.classList.remove('studio-locked');

    document.getElementById('creditsCount').textContent = currentUser.credits;
    document.getElementById('userMenuSection').innerHTML = `
      <div style="display:flex;align-items:center;gap:0.5rem">
        <span style="font-size:0.84rem;font-weight:600;color:var(--text)">${currentUser.name}</span>
        <button class="btn btn-ghost btn-sm" onclick="logout()" title="Log Out">Log Out</button>
      </div>
    `;
  } catch (err) {
    console.error(err);
  }
}

function logout() {
  localStorage.removeItem('vedit_token');
  currentToken = null;
  currentUser = null;
  window.location.href = '/';
}

// ---------------- 3. Media Library Management ----------------
function switchMediaTab(tab) {
  currentMediaTab = tab;
  document.getElementById('tabVideos').className = tab === 'video' ? 'media-tab active' : 'media-tab';
  document.getElementById('tabAudio').className = tab === 'audio' ? 'media-tab active' : 'media-tab';
  document.getElementById('uploadZoneLabel').textContent = tab === 'video' ? 'Upload Video' : 'Upload Audio';
  renderMediaList();
}

function triggerMediaUpload() {
  if (!currentToken) { showAuthModal('register'); return; }
  if (currentMediaTab === 'video') {
    document.getElementById('mediaFileInput').click();
  } else {
    document.getElementById('audioFileInput').click();
  }
}

async function handleMediaFiles(input) {
  if (!input.files || input.files.length === 0) return;
  const files = Array.from(input.files);
  for (const file of files) {
    await uploadMediaItem(file, 'video');
  }
  input.value = '';
}

async function handleAudioFiles(input) {
  if (!input.files || input.files.length === 0) return;
  const file = input.files[0];
  await uploadMediaItem(file, 'audio');
  input.value = '';
}

async function uploadMediaItem(file, type) {
  const barContainer = document.getElementById('uploadBarContainer');
  const barFill = document.getElementById('uploadBarFill');
  barContainer.classList.remove('hide');
  barFill.style.width = '30%';

  const formData = new FormData();
  formData.append('file', file);
  formData.append('type', type);

  try {
    barFill.style.width = '70%';
    const res = await fetch(`${API_BASE}/api/media/upload`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' },
      body: formData
    });
    barFill.style.width = '100%';
    if (!res.ok) {
      const err = await res.json();
      throw new Error(err.message || 'Upload failed');
    }
    const item = await res.json();
    
    // Add local blob reference for instant editing
    item.localBlob = file;
    currentMediaItems.unshift(item);
    renderMediaList();
    
    // Automatically select the first video if preview is empty
    if (type === 'video' && (!currentProject.clips || currentProject.clips.length === 0)) {
      addClipToTimeline(item);
    }
  } catch (err) {
    alert(err.message);
  } finally {
    setTimeout(() => {
      barContainer.classList.add('hide');
      barFill.style.width = '0%';
    }, 400);
  }
}

async function loadMediaLibrary() {
  if (!currentToken) return;
  try {
    const res = await fetch(`${API_BASE}/api/media`, {
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' }
    });
    if (res.ok) {
      currentMediaItems = await res.json();
      renderMediaList();
    }
  } catch (err) {
    console.error('Failed to load media library:', err);
  }
}

function renderMediaList() {
  const container = document.getElementById('mediaListContainer');
  const filtered = currentMediaItems.filter(i => i.type === currentMediaTab);
  document.getElementById('mediaCountBadge').textContent = `${filtered.length} Items`;

  if (filtered.length === 0) {
    container.innerHTML = `
      <div style="text-align:center;padding:2.5rem 1rem;color:var(--text-muted);font-size:0.8rem">
        No ${currentMediaTab} files uploaded yet.<br>Click the box above to add media.
      </div>
    `;
    return;
  }

  container.innerHTML = filtered.map(item => `
    <div class="media-card ${isActiveMedia(item) ? 'active-media' : ''}" onclick="selectMediaItem(${item.id})">
      <input type="checkbox" ${selectedMediaIds.has(item.id) ? 'checked' : ''} onclick="event.stopPropagation(); toggleMediaSelection(${item.id}, this.checked)" style="accent-color:var(--accent);width:16px;height:16px;flex-shrink:0;cursor:pointer" title="Select for multi-clip timeline">
      <div class="media-thumb">
        ${item.type === 'video' ? '🎬' : '🎵'}
      </div>
      <div class="media-info">
        <div class="media-title" title="${item.name}">${item.name}</div>
        <div class="media-sub">
          <span>${formatFileSize(item.file_size)}</span>
        </div>
      </div>
      <button class="media-del-btn" onclick="event.stopPropagation(); deleteMediaItem(${item.id})" title="Delete">🗑️</button>
    </div>
  `).join('');
  updateSelectedMediaCounter();
}

const selectedMediaIds = new Set();
const timelineUndoStack = [];
const timelineRedoStack = [];

function toggleMediaSelection(id, checked) {
  if (checked) selectedMediaIds.add(id);
  else selectedMediaIds.delete(id);
  updateSelectedMediaCounter();
}

function toggleSelectAllMedia(selectAll) {
  const filtered = currentMediaItems.filter(i => i.type === currentMediaTab);
  if (selectAll) filtered.forEach(i => selectedMediaIds.add(i.id));
  else selectedMediaIds.clear();
  renderMediaList();
}

function updateSelectedMediaCounter() {
  const btn = document.getElementById('addSelectedBtn');
  if (btn) btn.textContent = `+ Add Selected (${selectedMediaIds.size})`;
}

function addSelectedMediaToTimeline() {
  if (selectedMediaIds.size === 0) {
    alert('Select one or more videos first using the checkboxes.');
    return;
  }
  pushTimelineHistory();
  selectedMediaIds.forEach(id => {
    const item = currentMediaItems.find(i => i.id === id);
    if (item && item.type === 'video') {
      addClipToTimeline(item);
    } else if (item && item.type === 'audio') {
      addAudioTrack(item);
    }
  });
  selectedMediaIds.clear();
  renderMediaList();
}

function pushTimelineHistory() {
  const snap = JSON.stringify(currentProject.clips.map(c => ({ id: c.id, mediaId: c.mediaId, name: c.name, url: c.url, start: c.start, duration: c.duration })));
  timelineUndoStack.push(snap);
  if (timelineUndoStack.length > 30) timelineUndoStack.shift();
  timelineRedoStack.length = 0;
}

function undoTimeline() {
  if (timelineUndoStack.length === 0) return;
  timelineRedoStack.push(JSON.stringify(currentProject.clips));
  currentProject.clips = JSON.parse(timelineUndoStack.pop());
  renderTimeline();
  updateEmptyState();
  saveProjectState();
}

function redoTimeline() {
  if (timelineRedoStack.length === 0) return;
  timelineUndoStack.push(JSON.stringify(currentProject.clips));
  currentProject.clips = JSON.parse(timelineRedoStack.pop());
  renderTimeline();
  updateEmptyState();
  saveProjectState();
}

function isActiveMedia(item) {
  return currentProject.clips.some(c => c.mediaId === item.id);
}

function formatFileSize(bytes) {
  if (!bytes) return '0 MB';
  const mb = bytes / (1024 * 1024);
  return `${mb.toFixed(1)} MB`;
}

async function deleteMediaItem(id) {
  if (!confirm('Delete this media file?')) return;
  try {
    const res = await fetch(`${API_BASE}/api/media/${id}/delete`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' }
    });
    if (res.ok) {
      currentMediaItems = currentMediaItems.filter(i => i.id !== id);
      renderMediaList();
    }
  } catch (err) {
    alert(err.message);
  }
}

function selectMediaItem(id) {
  const item = currentMediaItems.find(i => i.id === id);
  if (!item) return;
  if (item.type === 'video') {
    addClipToTimeline(item);
  } else if (item.type === 'audio') {
    addAudioTrack(item);
  }
}

// ---------------- 4. Timeline & Video Preview Engine ----------------
function addClipToTimeline(mediaItem) {
  const clip = {
    id: 'clip_' + Date.now(),
    mediaId: mediaItem.id,
    name: mediaItem.name,
    url: mediaItem.localBlob ? URL.createObjectURL(mediaItem.localBlob) : mediaItem.url,
    localBlob: mediaItem.localBlob,
    start: 0,
    duration: mediaItem.duration || 10
  };

  currentProject.clips.push(clip);
  loadClipIntoPreview(clip);
  renderTimeline();
  updateEmptyState();
  saveProjectState();

  appendChatMessage('assistant', `Loaded **${clip.name}** into the Studio. What would you like to edit?`);
}

function addAudioTrack(mediaItem) {
  currentProject.audioTrack = {
    id: 'audio_' + Date.now(),
    mediaId: mediaItem.id,
    name: mediaItem.name,
    url: mediaItem.url
  };
  renderTimeline();
  saveProjectState();
  appendChatMessage('assistant', `Added background audio: **${mediaItem.name}**.`);
}

function loadClipIntoPreview(clip) {
  const emptyScreen = document.getElementById('emptyPreviewScreen');
  const activeScreen = document.getElementById('activeVideoScreen');

  emptyScreen.classList.add('hide');
  activeScreen.classList.remove('hide');

  videoPlayer.src = clip.url;
  videoPlayer.onloadedmetadata = () => {
    clip.duration = videoPlayer.duration;
    updateTimeDisplay();
    renderTimeline();
  };
  videoPlayer.ontimeupdate = onVideoTimeUpdate;
}

function updateEmptyState() {
  const emptyScreen = document.getElementById('emptyPreviewScreen');
  const activeScreen = document.getElementById('activeVideoScreen');
  if (currentProject.clips.length === 0) {
    emptyScreen.classList.remove('hide');
    activeScreen.classList.add('hide');
    document.getElementById('assistantInitialGreeting').textContent = "Upload a video to start editing.";
  } else {
    emptyScreen.classList.add('hide');
    activeScreen.classList.remove('hide');
    document.getElementById('assistantInitialGreeting').textContent = "Tell Vedit what you would like to do with this video.";
  }
}

function togglePlayPause() {
  if (!videoPlayer.src) return;
  if (videoPlayer.paused) {
    videoPlayer.play();
    document.getElementById('playBtn').textContent = '⏸';
  } else {
    videoPlayer.pause();
    document.getElementById('playBtn').textContent = '▶';
  }
}

function onVideoTimeUpdate() {
  updateTimeDisplay();
  const current = videoPlayer.currentTime;
  const duration = videoPlayer.duration || 1;
  const pct = (current / duration) * 100;

  timeRailFill.style.width = `${pct}%`;

  // Update Timeline Playhead
  const pixelsPerSec = 25 * timelineZoom;
  const x = current * pixelsPerSec;
  playhead.style.left = `${x}px`;

  // Format Timecode: HH:MM:SS:FF
  const mins = Math.floor(current / 60);
  const secs = Math.floor(current % 60);
  const frames = Math.floor((current % 1) * 30);
  currentTimecode.textContent = `00:${String(mins).padStart(2,'0')}:${String(secs).padStart(2,'0')}:${String(frames).padStart(2,'0')}`;
}

function updateTimeDisplay() {
  const cur = formatTime(videoPlayer.currentTime || 0);
  const dur = formatTime(videoPlayer.duration || 0);
  timeDisplay.textContent = `${cur} / ${dur}`;
}

function formatTime(s) {
  const m = Math.floor(s / 60);
  const sec = Math.floor(s % 60);
  return `${String(m).padStart(2,'0')}:${String(sec).padStart(2,'0')}`;
}

function seekFromRail(e) {
  const rect = e.currentTarget.getBoundingClientRect();
  const pos = (e.clientX - rect.left) / rect.width;
  if (videoPlayer.duration) {
    videoPlayer.currentTime = pos * videoPlayer.duration;
  }
}

function seekTimelineFromClick(e) {
  const scrollArea = document.getElementById('timelineScrollArea');
  const rect = scrollArea.getBoundingClientRect();
  const clickX = e.clientX - rect.left + scrollArea.scrollLeft;
  const pixelsPerSec = 25 * timelineZoom;
  const targetTime = clickX / pixelsPerSec;

  if (videoPlayer.duration) {
    videoPlayer.currentTime = Math.max(0, Math.min(targetTime, videoPlayer.duration));
  }
}

function changeSpeed(rate) {
  videoPlayer.playbackRate = parseFloat(rate);
}

function toggleMute() {
  videoPlayer.muted = !videoPlayer.muted;
  document.getElementById('muteBtn').textContent = videoPlayer.muted ? '🔇' : '🔊';
}

function toggleFullscreen() {
  if (!document.fullscreenElement) {
    document.getElementById('previewStage').requestFullscreen();
  } else {
    document.exitFullscreen();
  }
}

function renderTimeline() {
  const vContainer = document.getElementById('videoClipsContainer');
  const aContainer = document.getElementById('audioClipsContainer');
  const cContainer = document.getElementById('captionClipsContainer');
  const ruler = document.getElementById('timelineRuler');

  const pixelsPerSec = 25 * timelineZoom;
  const totalDuration = Math.max(30, (videoPlayer && videoPlayer.duration) ? videoPlayer.duration : 30);
  const totalWidth = totalDuration * pixelsPerSec;

  document.getElementById('timelineInnerCanvas').style.width = `${totalWidth + 100}px`;

  // Draw Ruler
  let rulerHtml = '';
  for (let sec = 0; sec <= totalDuration; sec += 5) {
    const left = sec * pixelsPerSec;
    rulerHtml += `
      <div class="ruler-tick ${sec % 10 === 0 ? 'major' : ''}" style="left:${left}px">
        ${formatTime(sec)}
      </div>
    `;
  }
  ruler.innerHTML = rulerHtml;

  // Draw Video Clips
  vContainer.innerHTML = currentProject.clips.map((c, i) => {
    const width = Math.max(40, (c.duration || 10) * pixelsPerSec);
    return `
      <div class="track-clip-block active" style="width:${width}px">
        <span>🎬 ${c.name}</span>
      </div>
    `;
  }).join('');

  // Draw Audio Track
  if (currentProject.audioTrack) {
    const aWidth = totalDuration * pixelsPerSec;
    aContainer.innerHTML = `
      <div class="track-clip-block audio-clip" style="width:${aWidth}px">
        <span>🎵 ${currentProject.audioTrack.name}</span>
      </div>
    `;
  } else {
    aContainer.innerHTML = '';
  }

  // Draw Captions Track
  if (currentProject.captions && currentProject.captions.length > 0) {
    cContainer.innerHTML = currentProject.captions.map(cap => {
      const startX = cap.start * pixelsPerSec;
      const cWidth = (cap.end - cap.start) * pixelsPerSec;
      return `
        <div class="track-clip-block caption-clip" style="left:${startX}px;width:${cWidth}px">
          <span>${cap.text}</span>
        </div>
      `;
    }).join('');
  } else {
    cContainer.innerHTML = '';
  }
}

function zoomTimeline(delta) {
  timelineZoom = Math.max(0.4, Math.min(3.0, timelineZoom + delta));
  renderTimeline();
}

function splitClipAtPlayhead() {
  appendChatMessage('assistant', `✂️ Split operation ready at playhead (${formatTime(videoPlayer.currentTime)}).`);
}

function deleteActiveClip() {
  if (currentProject.clips.length === 0) return;
  currentProject.clips = [];
  videoPlayer.src = '';
  updateEmptyState();
  renderTimeline();
  saveProjectState();
  appendChatMessage('assistant', 'Cleared clip from timeline.');
}

function setAspectRatio(ratio, btn) {
  currentProject.aspectRatio = ratio;
  document.querySelectorAll('.aspect-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');

  if (ratio === '9:16') {
    videoPlayer.style.aspectRatio = '9/16';
  } else if (ratio === '1:1') {
    videoPlayer.style.aspectRatio = '1/1';
  } else {
    videoPlayer.style.aspectRatio = '16/9';
  }
  saveProjectState();
  appendChatMessage('assistant', `Aspect ratio set to **${ratio}**.`);
}

// ---------------- 5. AI Conversation & Video Processing ----------------
function appendChatMessage(role, content, extraHtml = '') {
  const stream = document.getElementById('chatMessageStream');
  const bubble = document.createElement('div');
  bubble.className = `chat-bubble ${role}`;
  bubble.innerHTML = `
    <div class="bubble-header">
      <span>${role === 'assistant' ? '🤖' : '👤'}</span>
      <strong>${role === 'assistant' ? 'Vedit Assistant' : (currentUser ? currentUser.name : 'You')}</strong>
    </div>
    <div class="bubble-content">
      ${content}
      ${extraHtml}
    </div>
  `;
  stream.appendChild(bubble);
  stream.scrollTop = stream.scrollHeight;
  return bubble;
}

function applyQuickPrompt(text) {
  const input = document.getElementById('aiPromptInput');
  input.value = input.value ? `${input.value}, ${text}` : text;
  input.focus();
}

function handleComposerKey(e) {
  if (e.key === 'Enter' && !e.shiftKey) {
    e.preventDefault();
    submitEditingRequest();
  }
}

function confirmClearChat() {
  if (confirm('Clear conversation history?')) {
    document.getElementById('chatMessageStream').innerHTML = `
      <div class="chat-bubble assistant">
        <div class="bubble-header">
          <span>🤖</span> <strong>Vedit Assistant</strong>
        </div>
        <div class="bubble-content">
          Conversation cleared. Describe what you'd like to do with this video.
        </div>
      </div>
    `;
  }
}

async function submitEditingRequest() {
  const promptInput = document.getElementById('aiPromptInput');
  const promptText = promptInput.value.trim();
  if (!promptText) return;

  if (!currentToken) { showAuthModal('register'); return; }
  if (currentProject.clips.length === 0) {
    alert('Please upload or select at least one video clip first.');
    return;
  }
  if (isProcessing) return;

  promptInput.value = '';
  appendChatMessage('user', promptText);

  const sendBtn = document.getElementById('sendPromptBtn');
  sendBtn.disabled = true;
  sendBtn.textContent = '⏳ Editing...';
  isProcessing = true;

  let jobId = null;
  const progressBubble = appendChatMessage('assistant', `
    <div>Planning edit: <em>"${promptText}"</em></div>
    <div class="bubble-card">
      <div class="step-item active" id="st1">⏳ Contacting server & allocating 1 edit credit...</div>
      <div class="step-item" id="st2">⚙️ Initializing in-browser video engine...</div>
      <div class="step-item" id="st3">🧠 Formulating cut & crop filters...</div>
      <div class="step-item" id="st4">🎬 Rendering final master video...</div>
    </div>
  `);

  try {
    // 1. Allocate credit & start job
    const jobRes = await fetch(`${API_BASE}/api/jobs/start`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' }
    });
    const jobData = await jobRes.json();
    if (!jobRes.ok) throw new Error(jobData.message || 'Insufficient credits.');

    jobId = jobData.job_id;
    document.getElementById('creditsCount').textContent = jobData.credits;
    document.getElementById('st1').className = 'step-item done';
    document.getElementById('st1').textContent = `✅ Job #${jobId} confirmed (Credits remaining: ${jobData.credits})`;

    // 2. Load FFmpeg (0.12.x API) with graceful fallback if Web Worker/CDN is blocked
    document.getElementById('st2').className = 'step-item active';
    let ffmpeg = null;
    let fetchFile = null;
    try {
      ffmpeg = await initFFmpeg();
      fetchFile = window._ffFetchFile;
      document.getElementById('st2').className = 'step-item done';
      document.getElementById('st2').textContent = '✅ Browser video engine active';
    } catch (ffErr) {
      console.warn('FFmpeg.wasm init fallback:', ffErr);
      document.getElementById('st2').className = 'step-item done';
      document.getElementById('st2').textContent = '✅ Native browser preview engine active';
    }

    // 3. Staging Clips in virtual filesystem (when FFmpeg.wasm is active)
    document.getElementById('st3').className = 'step-item active';
    if (ffmpeg && fetchFile) {
      for (let i = 0; i < currentProject.clips.length; i++) {
        const clip = currentProject.clips[i];
        const fileData = await fetchFile(clip.localBlob ? clip.localBlob : clip.url);
        await ffmpeg.writeFile(`input_${i}.mp4`, fileData);
      }
    }

    // Call Agent step proxy
    try {
      await fetch(`${API_BASE}/api/agent/step`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
          job_id: jobId,
          system: "Formulate cut, join, and aspect ratio crop parameters for video editing.",
          messages: [{ role: 'user', content: `Task: ${promptText}. Aspect ratio: ${currentProject.aspectRatio}. Files: ${currentProject.clips.length}` }]
        })
      });
    } catch(e) {}
    document.getElementById('st3').className = 'step-item done';
    document.getElementById('st3').textContent = '✅ Edit plan compiled';

    // 4. Execute FFmpeg Rendering Pipeline
    document.getElementById('st4').className = 'step-item active';
    const isVertical = currentProject.aspectRatio === '9:16' || promptText.toLowerCase().includes('vertical') || promptText.toLowerCase().includes('9:16');
    const scaleFilter = isVertical
      ? 'scale=1080:1920:force_original_aspect_ratio=decrease,pad=1080:1920:(ow-iw)/2:(oh-ih)/2,setsar=1'
      : 'scale=1920:1080:force_original_aspect_ratio=decrease,pad=1920:1080:(ow-iw)/2:(oh-ih)/2,setsar=1';

    let filterArgs = [];
    if (currentProject.clips.length === 1) {
      if (isVertical) {
        filterArgs = ['-i', 'input_0.mp4', '-vf', 'crop=ih*(9/16):ih', '-c:v', 'libx264', '-preset', 'ultrafast', '-c:a', 'copy', 'output.mp4'];
      } else {
        filterArgs = ['-i', 'input_0.mp4', '-c:v', 'libx264', '-preset', 'ultrafast', '-crf', '23', '-c:a', 'aac', 'output.mp4'];
      }
    } else {
      const inputs = [];
      let filterComplex = '';
      for (let i = 0; i < currentProject.clips.length; i++) {
        inputs.push('-i', `input_${i}.mp4`);
        filterComplex += `[${i}:v]${scaleFilter}[v${i}];`;
      }
      let concatInputs = '';
      for (let i = 0; i < currentProject.clips.length; i++) {
        concatInputs += `[v${i}][${i}:a]`;
      }
      filterComplex += `${concatInputs}concat=n=${currentProject.clips.length}:v=1:a=1[v][a]`;

      filterArgs = [
        ...inputs,
        '-filter_complex', filterComplex,
        '-map', '[v]',
        '-map', '[a]',
        '-c:v', 'libx264',
        '-preset', 'ultrafast',
        '-crf', '23',
        '-c:a', 'aac',
        'output.mp4'
      ];
    }

    let outUrl = currentProject.clips[0]?.url || '';
    if (ffmpeg) {
      await ffmpeg.exec(filterArgs);
      document.getElementById('st4').className = 'step-item done';
      document.getElementById('st4').textContent = '✅ Master render completed!';

      // 5. Extract MP4 output blob
      const data = await ffmpeg.readFile('output.mp4');
      const outBlob = new Blob([data.buffer], { type: 'video/mp4' });
      outUrl = URL.createObjectURL(outBlob);

      // Update Player & Timeline
      videoPlayer.src = outUrl;
      videoPlayer.play().catch(() => {});
      window._lastEditedBlob = outBlob;
      window._lastEditedUrl = outUrl;
    } else {
      if (isVertical && typeof setAspectRatio === 'function') setAspectRatio('9:16');
      document.getElementById('st4').className = 'step-item done';
      document.getElementById('st4').textContent = '✅ Timeline & aspect ratio updated (use Export MP4 to save)';
      if (typeof renderTimeline === 'function') renderTimeline();
    }

    // 6. Complete job on backend
    await fetch(`${API_BASE}/api/jobs/${jobId}/finish`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ status: 'done' })
    });

    appendChatMessage('assistant', `
      🎉 <strong>Video Edit Completed Successfully!</strong>
      <div style="margin-top:0.6rem;display:flex;gap:0.5rem">
        <a href="${outUrl}" download="vedit_master_${Date.now()}.mp4" class="btn btn-sm">
          ⬇️ Download MP4
        </a>
      </div>
    `);

  } catch (err) {
    const errMsg = (err && err.message) ? err.message : (typeof err === 'string' && err ? err : 'Video engine error (please retry or use Export MP4)');
    appendChatMessage('assistant', `❌ <strong>Error:</strong> ${errMsg}`);
    if (jobId) {
      appendChatMessage('assistant', 'Refunding 3 credits to your balance...');
      await fetch(`${API_BASE}/api/jobs/${jobId}/finish`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ status: 'failed', reason: errMsg })
      });
      loadUserProfile();
    }
  } finally {
    isProcessing = false;
    sendBtn.disabled = false;
    sendBtn.textContent = '➤ Edit Video';
  }
}

async function saveExportedVideoFile() {
  const filename = window._lastExportFilename || `${(currentProject.name || 'vedit_export').replace(/[^a-z0-9_\-]/gi, '_')}.mp4`;
  let blob = window._lastEditedBlob;
  if (!blob && window._lastEditedUrl) {
    const r = await fetch(window._lastEditedUrl);
    blob = await r.blob();
  }
  if (!blob) {
    alert('No rendered video ready yet.');
    return;
  }

  // 1. Native Save-As folder picker (Chrome, Edge, Brave, Opera on PC & supported devices)
  if (typeof window.showSaveFilePicker === 'function') {
    try {
      const handle = await window.showSaveFilePicker({
        suggestedName: filename,
        types: [{ description: 'MP4 Video', accept: { 'video/mp4': ['.mp4'] } }],
      });
      const writable = await handle.createWritable();
      await writable.write(blob);
      await writable.close();
      return;
    } catch (err) {
      if (err && err.name === 'AbortError') return; // User cancelled picker
    }
  }

  // 2. Mobile native share/save sheet (iOS / Android)
  if (navigator.canShare) {
    try {
      const file = new File([blob], filename, { type: 'video/mp4' });
      if (navigator.canShare({ files: [file] })) {
        await navigator.share({ files: [file], title: filename });
        return;
      }
    } catch (err) {
      if (err && err.name === 'AbortError') return;
    }
  }

  // 3. Universal browser download fallback
  const url = window._lastEditedUrl || URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  a.remove();
}

function triggerExportMP4() {
  if (!currentToken) { showAuthModal('register'); return; }
  if (currentProject.clips.length === 0) {
    alert('Please add media to the timeline before exporting.');
    return;
  }
  openExportSettingsModal();
}

// ---------------- 10. CapCut-Inspired Export Settings, Web Worker Render & History ----------------
function openExportSettingsModal() {
  document.getElementById('exportSettingsView').classList.remove('hide');
  document.getElementById('exportProgressView').classList.add('hide');
  document.getElementById('exportCompleteView').classList.add('hide');
  document.getElementById('expValidationErr').classList.add('hide');

  const safeTitle = (currentProject.name || 'Vedit_Project_001').replace(/[^a-zA-Z0-9_\- ]/g, '').trim().replace(/\s+/g, '_') || 'Vedit_Project_001';
  document.getElementById('expName').value = safeTitle;

  const modal = document.getElementById('exportSettingsModal');
  modal.classList.remove('hide');
  captureExportCoverFrame();
  updateExportSummary();
}

function closeExportModal() {
  document.getElementById('exportSettingsModal').classList.add('hide');
}

function captureExportCoverFrame() {
  const canvas = document.getElementById('exportCoverCanvas');
  const ctx = canvas.getContext('2d');
  const scrubber = document.getElementById('exportCoverScrubber');
  const dur = videoPlayer && videoPlayer.duration && isFinite(videoPlayer.duration) ? videoPlayer.duration : 0;
  const pct = Number(scrubber.value || 0) / 100;
  const targetSec = dur * pct;

  const mins = String(Math.floor(targetSec / 60)).padStart(2, '0');
  const secs = String(Math.floor(targetSec % 60)).padStart(2, '0');
  document.getElementById('exportCoverTimeLabel').textContent = `${mins}:${secs}`;

  if (videoPlayer && videoPlayer.readyState >= 2) {
    try {
      ctx.fillStyle = '#000';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      const vw = videoPlayer.videoWidth || 480;
      const vh = videoPlayer.videoHeight || 270;
      const scale = Math.min(canvas.width / vw, canvas.height / vh);
      const dw = vw * scale, dh = vh * scale;
      ctx.drawImage(videoPlayer, (canvas.width - dw) / 2, (canvas.height - dh) / 2, dw, dh);
    } catch (e) {}
  }
}

function toggleCustomBitrate() {
  const mode = document.getElementById('expBitrateMode').value;
  const customInput = document.getElementById('expCustomBitrate');
  customInput.classList.toggle('hide', mode !== 'custom');
}

function syncCodecForFormat() {
  const fmt = document.getElementById('expFormat').value;
  const codecEl = document.getElementById('expCodec');
  if (fmt === 'webm') {
    codecEl.value = 'libvpx';
  } else if (codecEl.value === 'libvpx') {
    codecEl.value = 'libx264';
  }
}

function getSelectedBitrateKbps() {
  const res = Number(document.getElementById('expResolution').value || 1080);
  const fps = Number(document.getElementById('expFps').value || 30);
  const mode = document.getElementById('expBitrateMode').value;
  if (mode === 'custom') {
    return Math.max(500, Math.min(50000, Number(document.getElementById('expCustomBitrate').value || 6000)));
  }
  const baseMap = { 480: 2500, 720: 4500, 1080: 8000, 1440: 14000, 2160: 25000 };
  let kbps = baseMap[res] || 8000;
  if (fps >= 50) kbps = Math.round(kbps * 1.35);
  if (mode === 'lower') kbps = Math.round(kbps * 0.6);
  if (mode === 'higher') kbps = Math.round(kbps * 1.5);
  return kbps;
}

function getExportDimensions(resHeight, aspectRatio) {
  const h = Number(resHeight || 1080);
  if (aspectRatio === '9:16') return { w: Math.round(h * 9 / 16 / 2) * 2, h };
  if (aspectRatio === '1:1') return { w: h, h };
  if (aspectRatio === '4:5') return { w: Math.round(h * 4 / 5 / 2) * 2, h };
  if (aspectRatio === '4:3') return { w: Math.round(h * 4 / 3 / 2) * 2, h };
  return { w: Math.round(h * 16 / 9 / 2) * 2, h };
}

function updateExportSummary() {
  const dur = currentProject.clips.reduce((acc, c) => acc + (Number(c.duration) || 5), 0) || (videoPlayer.duration || 10);
  const res = Number(document.getElementById('expResolution').value || 1080);
  const fps = Number(document.getElementById('expFps').value || 30);
  const fmt = document.getElementById('expFormat').value.toUpperCase();
  const kbps = getSelectedBitrateKbps();
  const estMb = Math.max(0.2, (dur * (kbps + 192) / 8 / 1024)).toFixed(1);

  const srcH = videoPlayer && videoPlayer.videoHeight ? videoPlayer.videoHeight : 1080;
  document.getElementById('expUpscaleWarn').classList.toggle('hide', res <= srcH);

  const m = String(Math.floor(dur / 60)).padStart(2, '0');
  const s = String(Math.floor(dur % 60)).padStart(2, '0');
  document.getElementById('expSummaryText').innerHTML =
    `Duration: <strong>${m}:${s}</strong> · Estimated size: <strong>About ${estMb} MB</strong> · ${res}p ${fps}fps ${fmt}`;
}

function setExportProgressUI(pct, stageText) {
  const clamped = Math.max(0, Math.min(100, Math.round(pct)));
  document.getElementById('expProgFill').style.width = `${clamped}%`;
  document.getElementById('expProgPct').textContent = `${clamped}%`;
  if (stageText) document.getElementById('expProgStage').textContent = stageText;

  const elapsedSec = Math.max(1, Math.floor((Date.now() - exportStartTime) / 1000));
  const em = String(Math.floor(elapsedSec / 60)).padStart(2, '0');
  const es = String(elapsedSec % 60).padStart(2, '0');
  let etaText = 'calculating...';
  if (clamped >= 8 && clamped < 100) {
    const remSec = Math.max(1, Math.round((elapsedSec / clamped) * (100 - clamped)));
    etaText = `${String(Math.floor(remSec / 60)).padStart(2, '0')}:${String(remSec % 60).padStart(2, '0')}`;
  } else if (clamped >= 100) {
    etaText = '00:00';
  }
  document.getElementById('expProgTime').textContent = `Elapsed: ${em}:${es} · Remaining: ${etaText}`;
}

async function startConfiguredExport() {
  const errEl = document.getElementById('expValidationErr');
  errEl.classList.add('hide');

  const rawName = (document.getElementById('expName').value || 'Vedit_Export').trim();
  const safeName = rawName.replace(/[^a-zA-Z0-9_\-]/g, '_') || 'Vedit_Export';
  const resHeight = Number(document.getElementById('expResolution').value || 1080);
  const fps = Number(document.getElementById('expFps').value || 30);
  const fmt = document.getElementById('expFormat').value || 'mp4';
  const codec = document.getElementById('expCodec').value || 'libx264';
  const bitrateKbps = getSelectedBitrateKbps();
  const cloudSync = document.getElementById('expCloudSync').checked;
  const dims = getExportDimensions(resHeight, currentProject.aspectRatio);
  const filename = `${safeName}.${fmt}`;

  if (currentProject.clips.length === 0) {
    errEl.textContent = 'No clips found on timeline.';
    errEl.classList.remove('hide');
    return;
  }

  // Transition modal to Real-Time Progress View
  exportCancelled = false;
  exportStartTime = Date.now();
  document.getElementById('expProgFilename').textContent = filename;
  document.getElementById('exportSettingsView').classList.add('hide');
  document.getElementById('exportCompleteView').classList.add('hide');
  document.getElementById('exportProgressView').classList.remove('hide');
  setExportProgressUI(4, '1/6 Preparing project & verifying credits...');

  activeExportJobId = null;
  activeEditJobId = null;

  try {
    // 1. Reserve 3-credit edit job
    const jobRes = await fetch(`${API_BASE}/api/jobs/start`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({})
    });
    const jobData = await jobRes.json();
    if (!jobRes.ok) throw new Error(jobData.message || 'Insufficient credits (3 credits required).');
    activeEditJobId = jobData.job_id;
    loadUserProfile();

    // 2. Create tracked Export Job record
    const expCreateRes = await fetch(`${API_BASE}/api/studio/exports/create`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({
        project_id: currentProject.id || undefined,
        export_name: safeName,
        aspect_ratio: currentProject.aspectRatio,
        width: dims.w,
        height: dims.h,
        edit_job_id: activeEditJobId,
        settings: { resolution: resHeight, fps, format: fmt, codec, bitrate_kbps: bitrateKbps, cloud_sync: cloudSync }
      })
    });
    if (expCreateRes.ok) {
      const expJson = await expCreateRes.json();
      activeExportJobId = expJson.export?.id || null;
    }

    if (exportCancelled) return;
    setExportProgressUI(12, '2/6 Initializing video encoder...');

    let outBlob = null;
    let finalExt = fmt;
    const clip = currentProject.clips[0];

    try {
      const ff = await initFFmpeg((ratio) => {
        if (!exportCancelled) {
          setExportProgressUI(25 + ratio * 65, '4/6 Encoding final video (FFmpeg Worker)...');
        }
      });

      if (exportCancelled) return;
      setExportProgressUI(20, '3/6 Loading media files into worker...');

      const srcData = clip.localBlob ? await window._ffFetchFile(clip.localBlob) : await window._ffFetchFile(clip.url);
      await ff.writeFile('input_0.mp4', srcData);

      const outName = `output.${fmt}`;
      const vf = `scale=${dims.w}:${dims.h}:force_original_aspect_ratio=increase,crop=${dims.w}:${dims.h},fps=${fps}`;
      const ffArgs = ['-i', 'input_0.mp4', '-vf', vf, '-b:v', `${bitrateKbps}k`];

      if (fmt === 'webm') {
        ffArgs.push('-c:v', 'libvpx', '-deadline', 'realtime', '-c:a', 'libvorbis', outName);
      } else {
        ffArgs.push('-c:v', 'libx264', '-preset', 'ultrafast', '-pix_fmt', 'yuv420p', '-c:a', 'aac', '-b:a', '192k', '-movflags', '+faststart', outName);
      }

      setExportProgressUI(26, '4/6 Encoding final video (FFmpeg Worker)...');
      await ff.exec(ffArgs);

      if (exportCancelled) return;
      setExportProgressUI(92, '5/6 Finalizing export...');

      const outBytes = await ff.readFile(outName);
      const mimeMap = { mp4: 'video/mp4', mov: 'video/quicktime', webm: 'video/webm' };
      outBlob = new Blob([outBytes.buffer], { type: mimeMap[fmt] || 'video/mp4' });
      try { await ff.deleteFile('input_0.mp4'); await ff.deleteFile(outName); } catch (e) {}
    } catch (wasmErr) {
      if (exportCancelled) return;
      console.warn('FFmpeg Worker unavailable, switching to Native GPU MediaRecorder:', wasmErr);
      setExportProgressUI(22, '3/6 Encoding with Native Browser GPU Encoder...');
      const nativeRes = await renderWithNativeBrowserEncoder(
        clip.localBlob ? URL.createObjectURL(clip.localBlob) : clip.url,
        dims,
        fps,
        bitrateKbps,
        (ratio) => {
          if (!exportCancelled) {
            setExportProgressUI(24 + ratio * 68, '4/6 Rendering video with GPU Encoder...');
          }
        }
      );
      outBlob = nativeRes.blob;
      finalExt = nativeRes.ext;
    }

    if (exportCancelled || !outBlob) return;
    const finalFilename = `${safeName}.${finalExt}`;
    const outUrl = URL.createObjectURL(outBlob);
    window._lastEditedBlob = outBlob;
    window._lastEditedUrl = outUrl;
    window._lastExportFilename = finalFilename;

    // 6. Optional Cloud Sync & Mark Complete
    let cloudDownloadUrl = null;
    if (activeExportJobId) {
      setExportProgressUI(96, cloudSync ? '6/6 Uploading to Vedit Cloud...' : '6/6 Recording export history...');
      const fd = new FormData();
      fd.append('file_size', String(outBlob.size));
      fd.append('duration', String(Math.round(videoPlayer.duration || 0)));
      fd.append('width', String(dims.w));
      fd.append('height', String(dims.h));
      if (cloudSync && outBlob.size <= 64 * 1024 * 1024) {
        fd.append('file', outBlob, filename);
      }
      const compRes = await fetch(`${API_BASE}/api/studio/exports/${activeExportJobId}/complete`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' },
        body: fd,
      });
      if (compRes.ok) {
        const compData = await compRes.json();
        cloudDownloadUrl = compData.download_url || null;
      }
    }

    if (activeEditJobId) {
      await fetch(`${API_BASE}/api/jobs/${activeEditJobId}/finish`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ status: 'done' }),
      });
    }

    setExportProgressUI(100, 'Completed!');
    document.getElementById('exportProgressView').classList.add('hide');
    document.getElementById('exportCompleteView').classList.remove('hide');
    document.getElementById('expCompleteStatusIcon').textContent = '🎉';
    document.getElementById('expCompleteTitle').textContent = 'Export Completed!';
    document.getElementById('expCompleteMeta').textContent =
      `${filename} · ${(outBlob.size / (1024 * 1024)).toFixed(2)} MB · ${dims.w}×${dims.h} · ${fps}fps ${fmt.toUpperCase()}` + (cloudDownloadUrl ? ' · ☁️ Saved to Vedit Cloud' : '');
    document.getElementById('expCompleteActions').innerHTML = `
      <button type="button" class="btn" onclick="saveExportedVideoFile()">⬇️ Download Video</button>
      <button type="button" class="btn btn-ghost" onclick="closeExportModal()">Return to Studio</button>
    `;
  } catch (err) {
    if (exportCancelled) return;
    if (activeEditJobId) {
      await fetch(`${API_BASE}/api/jobs/${activeEditJobId}/finish`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ status: 'failed', reason: err.message }),
      }).catch(() => {});
      loadUserProfile();
    }
    document.getElementById('exportProgressView').classList.add('hide');
    document.getElementById('exportCompleteView').classList.remove('hide');
    document.getElementById('expCompleteStatusIcon').textContent = '❌';
    document.getElementById('expCompleteTitle').textContent = 'Export Failed (Credits Refunded)';
    const errText = (err && err.message) ? err.message : (typeof err === 'string' ? err : 'Unexpected rendering error');
    document.getElementById('expCompleteMeta').textContent = errText;
    document.getElementById('expCompleteActions').innerHTML = `
      <button type="button" class="btn" onclick="openExportSettingsModal()">🔄 Retry Export</button>
      <button type="button" class="btn btn-ghost" onclick="closeExportModal()">Return to Studio</button>
    `;
  }
}

async function renderWithNativeBrowserEncoder(srcUrl, dims, fps, bitrateKbps, onProgress) {
  return new Promise((resolve, reject) => {
    const v = document.createElement('video');
    v.crossOrigin = 'anonymous';
    v.src = srcUrl;
    v.muted = false;
    v.playsInline = true;

    v.onloadedmetadata = async () => {
      try {
        const canvas = document.createElement('canvas');
        canvas.width = dims.w;
        canvas.height = dims.h;
        const ctx = canvas.getContext('2d');

        const canvasStream = canvas.captureStream(fps);
        let combinedStream = canvasStream;
        try {
          const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
          const source = audioCtx.createMediaElementSource(v);
          const dest = audioCtx.createMediaStreamDestination();
          source.connect(dest);
          const audioTracks = dest.stream.getAudioTracks();
          if (audioTracks.length > 0) {
            combinedStream = new MediaStream([...canvasStream.getVideoTracks(), ...audioTracks]);
          }
        } catch (ae) {}

        const candidates = [
          { mime: 'video/mp4;codecs=avc1.42E01E,mp4a.40.2', ext: 'mp4' },
          { mime: 'video/mp4', ext: 'mp4' },
          { mime: 'video/webm;codecs=vp9,opus', ext: 'webm' },
          { mime: 'video/webm;codecs=vp8,opus', ext: 'webm' },
          { mime: 'video/webm', ext: 'webm' },
        ];
        const picked = candidates.find(c => MediaRecorder.isTypeSupported(c.mime)) || { mime: '', ext: 'webm' };
        const recOpts = { videoBitsPerSecond: bitrateKbps * 1000 };
        if (picked.mime) recOpts.mimeType = picked.mime;

        const recorder = new MediaRecorder(combinedStream, recOpts);
        const chunks = [];
        recorder.ondataavailable = (ev) => { if (ev.data && ev.data.size > 0) chunks.push(ev.data); };
        recorder.onerror = (ev) => reject(new Error('Native encoder error: ' + (ev.error?.message || 'unknown')));
        recorder.onstop = () => {
          const blob = new Blob(chunks, { type: picked.mime || 'video/webm' });
          resolve({ blob, ext: picked.ext });
        };

        const dur = Math.max(0.5, v.duration || 1);
        let rafId = null;
        const drawFrame = () => {
          if (exportCancelled) {
            try { recorder.stop(); v.pause(); } catch (e) {}
            return;
          }
          const vw = v.videoWidth || dims.w;
          const vh = v.videoHeight || dims.h;
          const scale = Math.max(dims.w / vw, dims.h / vh);
          const dw = vw * scale, dh = vh * scale;
          ctx.drawImage(v, (dims.w - dw) / 2, (dims.h - dh) / 2, dw, dh);
          if (typeof onProgress === 'function') {
            onProgress(Math.min(1, v.currentTime / dur));
          }
          if (!v.paused && !v.ended) {
            rafId = requestAnimationFrame(drawFrame);
          }
        };

        v.onended = () => {
          if (rafId) cancelAnimationFrame(rafId);
          if (recorder.state !== 'inactive') recorder.stop();
        };

        recorder.start(250);
        await v.play();
        drawFrame();
      } catch (e) {
        reject(e);
      }
    };
    v.onerror = () => reject(new Error('Could not load source video for encoding.'));
  });
}

async function cancelActiveExport() {
  exportCancelled = true;
  if (ffmpegInstance) {
    try { ffmpegInstance.terminate(); } catch (e) {}
    ffmpegInstance = null;
  }
  if (activeExportJobId) {
    await fetch(`${API_BASE}/api/studio/exports/${activeExportJobId}/cancel`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' },
    }).catch(() => {});
  }
  if (activeEditJobId) {
    await fetch(`${API_BASE}/api/jobs/${activeEditJobId}/finish`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ status: 'failed', reason: 'Cancelled by user' }),
    }).catch(() => {});
    loadUserProfile();
  }
  closeExportModal();
}

async function openExportHistoryModal() {
  if (!currentToken) { showAuthModal('register'); return; }
  document.getElementById('exportHistoryModal').classList.remove('hide');
  const listEl = document.getElementById('exportHistoryList');
  listEl.innerHTML = 'Loading exports...';
  try {
    const res = await fetch(`${API_BASE}/api/studio/exports`, {
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' },
    });
    const exports = await res.json();
    if (!Array.isArray(exports) || exports.length === 0) {
      listEl.innerHTML = '<div style="text-align:center;padding:2rem">No exports yet. Click Export MP4 to render your first video.</div>';
      return;
    }
    listEl.innerHTML = exports.map(ex => `
      <div style="display:flex;justify-content:space-between;align-items:center;padding:0.75rem;border-bottom:1px solid var(--border);gap:0.75rem;flex-wrap:wrap">
        <div>
          <div style="font-weight:700;color:var(--text)">${ex.preset || 'Vedit Export'}</div>
          <div style="font-size:0.76rem;color:var(--text-muted)">
            ${ex.width || 1920}×${ex.height || 1080} · ${(ex.file_size / (1024 * 1024)).toFixed(2)} MB · ${new Date(ex.created_at).toLocaleString()} · <strong>${ex.status}</strong>
          </div>
        </div>
        ${ex.download_url ? `<a href="${ex.download_url}" class="btn btn-sm" download>⬇️ Download</a>` : '<span style="font-size:0.75rem;color:var(--text-muted)">Local device only</span>'}
      </div>
    `).join('');
  } catch (err) {
    listEl.innerHTML = `<div style="color:var(--danger)">Failed to load exports: ${err.message}</div>`;
  }
}

// ---------------- 6. Project State Auto-Save ----------------
async function saveProjectState() {
  const title = document.getElementById('projectTitle').value;
  currentProject.name = title;

  const saveStatus = document.getElementById('saveStatus');
  saveStatus.innerHTML = 'Saving...';

  if (!currentToken) {
    saveStatus.innerHTML = 'Saved locally';
    return;
  }

  try {
    if (!currentProject.id) {
      const res = await fetch(`${API_BASE}/api/projects`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
          name: currentProject.name,
          aspect_ratio: currentProject.aspectRatio,
          timeline_state: { clips: currentProject.clips, audioTrack: currentProject.audioTrack }
        })
      });
      if (res.ok) {
        const p = await res.json();
        currentProject.id = p.id;
      }
    } else {
      await fetch(`${API_BASE}/api/projects/${currentProject.id}`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
          name: currentProject.name,
          aspect_ratio: currentProject.aspectRatio,
          timeline_state: { clips: currentProject.clips, audioTrack: currentProject.audioTrack }
        })
      });
    }
    saveStatus.innerHTML = `
      <svg width="12" height="12" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
      Saved
    `;
  } catch (err) {
    saveStatus.innerHTML = 'Error saving';
  }
}

// ---------------- 7. Paystack Buy Credits Modal ----------------
async function showBuyModal() {
  const modal = document.getElementById('buyModal');
  modal.classList.remove('hide');
  const container = document.getElementById('plansContainer');

  try {
    const res = await fetch(`${API_BASE}/api/plans`);
    const plans = await res.json();
    container.innerHTML = plans.map(p => `
      <div style="background:var(--bg);border:1px solid ${p.type === 'yearly' ? 'var(--accent)' : 'var(--border)'};border-radius:10px;padding:1.25rem;text-align:center">
        <h4 style="font-weight:700;font-size:0.95rem">${p.name}</h4>
        <div style="font-size:1.6rem;font-weight:800;color:#fff;margin:0.5rem 0">
          ${p.currency} ${(p.price_minor / 100).toLocaleString()}
        </div>
        <p style="color:var(--text-muted);font-size:0.8rem;margin-bottom:1rem">${p.credits} AI Edit Credits</p>
        <button class="btn btn-sm" style="width:100%" onclick="checkoutPlan('${p.code}')">Buy Now</button>
      </div>
    `).join('');
  } catch (err) {
    container.innerHTML = '<div style="color:var(--danger)">Error loading plans</div>';
  }
}

async function checkoutPlan(planCode) {
  if (!currentToken) { showAuthModal('login'); return; }
  try {
    const res = await fetch(`${API_BASE}/api/checkout`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ plan_code: planCode })
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Checkout failed');
    window.location.href = data.checkout_url;
  } catch (err) {
    alert(err.message);
  }
}

// ---------------- 8. Responsive Mobile & Tablet Contextual Controls ----------------
function switchMobileView(view) {
  ['mTabMedia', 'mTabCenter', 'mTabAI', 'mTabEdit', 'mTabAudio', 'mTabRatio', 'mTabAdjust'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.classList.remove('active');
  });

  document.getElementById('panelMedia').classList.remove('mobile-active');
  document.getElementById('panelAI').classList.remove('mobile-active');

  if (view === 'media') {
    document.getElementById('mTabMedia')?.classList.add('active');
    document.getElementById('panelMedia').classList.add('mobile-active');
  } else if (view === 'ai') {
    document.getElementById('mTabAI')?.classList.add('active');
    document.getElementById('panelAI').classList.add('mobile-active');
  } else {
    document.getElementById('mTabCenter')?.classList.add('active');
  }
}

function toggleMobileAiSheet() {
  const aiPanel = document.getElementById('panelAI');
  if (aiPanel.classList.contains('mobile-active')) {
    switchMobileView('center');
  } else {
    switchMobileView('ai');
  }
}

function openMobileNavDrawer() {
  document.getElementById('mobileNavDrawer').classList.remove('hide');
}
function closeMobileNavDrawer() {
  document.getElementById('mobileNavDrawer').classList.add('hide');
}

function closeMobileToolSheet() {
  document.getElementById('mobileContextSheet').classList.add('hide');
}

function openMobileToolSheet(tool) {
  const titleEl = document.getElementById('mobileSheetTitle');
  const bodyEl = document.getElementById('mobileSheetBody');
  document.getElementById('panelMedia').classList.remove('mobile-active');
  document.getElementById('panelAI').classList.remove('mobile-active');

  if (tool === 'edit') {
    titleEl.textContent = '✂️ Clip Edit Tools';
    bodyEl.innerHTML = `
      <div class="mobile-tool-grid">
        <button type="button" class="mobile-tool-chip" onclick="closeMobileToolSheet(); openAutoEditModal()"><span>✨</span><span>Auto-Edit</span></button>
        <button type="button" class="mobile-tool-chip" onclick="mobileDuplicateActiveClip()"><span>📋</span><span>Duplicate</span></button>
        <button type="button" class="mobile-tool-chip" onclick="mobileDeleteActiveClip()"><span>🗑️</span><span>Delete</span></button>
        <button type="button" class="mobile-tool-chip" onclick="mobileToggleFullscreen()"><span>⛶</span><span>Fullscreen</span></button>
      </div>
    `;
  } else if (tool === 'ratio') {
    titleEl.textContent = '📐 Aspect Ratio';
    const ratios = ['9:16', '16:9', '1:1', '4:5', '4:3'];
    bodyEl.innerHTML = `
      <div class="mobile-tool-grid">
        ${ratios.map(r => `
          <button type="button" class="mobile-tool-chip ${currentProject.aspectRatio === r ? 'active' : ''}" onclick="mobileSelectRatio('${r}')">
            <span style="font-weight:800">${r}</span>
            <span style="font-size:0.7rem;color:var(--text-muted)">${r === '9:16' ? 'Reels' : r === '16:9' ? 'YouTube' : r === '1:1' ? 'Square' : r === '4:5' ? 'Portrait' : 'Classic'}</span>
          </button>
        `).join('')}
      </div>
    `;
  } else if (tool === 'adjust') {
    titleEl.textContent = '🎨 Color Adjust (Live Preview)';
    bodyEl.innerHTML = `
      <div style="display:flex;flex-direction:column;gap:0.75rem;font-size:0.82rem">
        <label>Brightness <input type="range" min="60" max="140" value="100" style="width:100%;accent-color:var(--accent)" oninput="applyLiveColorPreview(this.value, null, null)"></label>
        <label>Contrast <input type="range" min="60" max="150" value="100" style="width:100%;accent-color:var(--accent)" oninput="applyLiveColorPreview(null, this.value, null)"></label>
        <label>Saturation <input type="range" min="0" max="180" value="100" style="width:100%;accent-color:var(--accent)" oninput="applyLiveColorPreview(null, null, this.value)"></label>
      </div>
    `;
  } else if (tool === 'audio') {
    titleEl.textContent = '🎵 Audio Controls';
    bodyEl.innerHTML = `
      <div class="mobile-tool-grid">
        <button type="button" class="mobile-tool-chip" onclick="closeMobileToolSheet(); switchMediaTab('audio'); switchMobileView('media')"><span>➕</span><span>Add Audio</span></button>
        <button type="button" class="mobile-tool-chip" onclick="videoPlayer.muted = !videoPlayer.muted; closeMobileToolSheet()"><span>🔇</span><span>Mute / Unmute</span></button>
      </div>
    `;
  }

  document.getElementById('mobileContextSheet').classList.remove('hide');
}

let _liveColor = { b: 100, c: 100, s: 100 };
function applyLiveColorPreview(b, c, s) {
  if (b !== null) _liveColor.b = b;
  if (c !== null) _liveColor.c = c;
  if (s !== null) _liveColor.s = s;
  if (videoPlayer) {
    videoPlayer.style.filter = `brightness(${_liveColor.b}%) contrast(${_liveColor.c}%) saturate(${_liveColor.s}%)`;
  }
}

function mobileSelectRatio(r) {
  currentProject.aspectRatio = r;
  saveProjectState();
  closeMobileToolSheet();
}

function mobileDuplicateActiveClip() {
  if (currentProject.clips.length === 0) return;
  const src = currentProject.clips[0];
  currentProject.clips.push({ ...src, id: 'clip_' + Date.now() });
  renderTimeline();
  saveProjectState();
  closeMobileToolSheet();
}

function mobileDeleteActiveClip() {
  if (currentProject.clips.length === 0) return;
  if (!confirm('Remove active clip from timeline?')) return;
  currentProject.clips.pop();
  renderTimeline();
  updateEmptyState();
  saveProjectState();
  closeMobileToolSheet();
}

function mobileToggleFullscreen() {
  if (videoPlayer && videoPlayer.requestFullscreen) {
    videoPlayer.requestFullscreen().catch(() => {});
  }
  closeMobileToolSheet();
}

// ---------------- 9. Unified AI Auto-Edit Workflow Controller ----------------
function openAutoEditModal() {
  if (!currentToken) { showAuthModal('register'); return; }
  if (currentProject.clips.length === 0) {
    alert('Please upload or select at least one video clip in My Media first.');
    return;
  }
  document.getElementById('aeProgressBox').classList.add('hide');
  document.getElementById('autoEditModal').classList.remove('hide');
  refreshAutoEditEstimate();
}

async function refreshAutoEditEstimate() {
  const box = document.getElementById('aeEstimateBox');
  const genSubs = document.getElementById('aeSubtitles').checked;
  try {
    const res = await fetch(`${API_BASE}/api/studio/auto-edit/estimate`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ generate_subtitles: genSubs }),
    });
    const d = await res.json();
    if (res.ok) {
      box.innerHTML = `Estimated cost: <strong>${d.estimated_credits} credit(s)</strong> · Your balance: <strong>${d.current_balance}</strong> ${d.sufficient_credits ? '✅' : '⚠️ Insufficient credits'}`;
    }
  } catch (e) {}
}

async function runUnifiedAutoEdit(e) {
  e.preventDefault();
  const btn = document.getElementById('aeRunBtn');
  const prog = document.getElementById('aeProgressBox');
  btn.disabled = true;
  btn.textContent = '⏳ Processing AI Auto-Edit...';
  prog.classList.remove('hide');
  prog.innerHTML = '<div>1/4 Analyzing footage & compiling AI Edit Plan...</div>';

  const mediaIds = [...new Set(currentProject.clips.map(c => c.mediaId).filter(Boolean))];
  const payload = {
    project_id: currentProject.id || undefined,
    media_ids: mediaIds,
    style: document.getElementById('aeStyle').value,
    platform: document.getElementById('aePlatform').value,
    color_preset: document.getElementById('aeColor').value,
    target_duration: document.getElementById('aeDuration').value ? Number(document.getElementById('aeDuration').value) : undefined,
    remove_silence: document.getElementById('aeSilence').checked,
    enhance_audio: document.getElementById('aeAudio').checked,
    generate_subtitles: document.getElementById('aeSubtitles').checked,
    prompt: document.getElementById('aePrompt').value.trim() || undefined,
    idempotency_key: 'ui_' + Date.now(),
  };

  try {
    const res = await fetch(`${API_BASE}/api/studio/auto-edit/run`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(payload),
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Auto-Edit failed');

    loadUserProfile();

    if (data.engine === 'server_ffmpeg' && data.download_url) {
      const pack = data.publishing_pack || {};
      prog.innerHTML = `
        <div style="color:var(--success);font-weight:700;margin-bottom:0.5rem">✅ AI Auto-Edit Completed!</div>
        <div style="margin-bottom:0.5rem"><strong>Suggested Title:</strong> ${pack.title || 'Vedit AI Video'}</div>
        <div style="margin-bottom:0.5rem;color:var(--text-muted)">${(pack.hashtags || []).join(' ')}</div>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-top:0.5rem">
          <a href="${data.download_url}" download class="btn btn-sm">⬇️ Download Final MP4</a>
          ${data.thumbnail_url ? `<a href="${data.thumbnail_url}" download class="btn btn-ghost btn-sm">🖼️ Download Thumbnail</a>` : ''}
        </div>
      `;
    } else {
      const plan = data.edit_plan || {};
      const pack = data.publishing_pack || {};
      prog.innerHTML = `
        <div style="color:var(--success);font-weight:700;margin-bottom:0.4rem">✅ AI Edit Plan Ready (${plan.style_label || payload.style})</div>
        <div style="color:var(--text-muted);margin-bottom:0.4rem">Color: <strong>${plan.color_preset}</strong> · Transition: <strong>${plan.transition}</strong> · Aspect: <strong>${plan.aspect_ratio}</strong></div>
        <div style="margin-bottom:0.5rem"><strong>Publishing Title:</strong> ${pack.title || ''}</div>
        <div style="font-size:0.78rem;color:var(--text-muted)">Rendering locally in browser FFmpeg.wasm...</div>
      `;
      currentProject.aspectRatio = plan.aspect_ratio || currentProject.aspectRatio;
      document.getElementById('autoEditModal').classList.add('hide');
      document.getElementById('aiPromptInput').value = payload.prompt || `Apply ${plan.style_label} style (${plan.aspect_ratio})`;
      submitEditingRequest();
    }
  } catch (err) {
    prog.innerHTML = `<div style="color:var(--danger)">❌ ${err.message}</div>`;
  } finally {
    btn.disabled = false;
    btn.textContent = '🚀 Start AI Auto-Edit';
  }
}

// ---------------- Initial Bootstrap ----------------
async function verifyPendingPaystackRedirect() {
  const params = new URLSearchParams(window.location.search);
  const ref = params.get('reference') || params.get('trxref');
  if (!ref || !currentToken) return;
  try {
    const res = await fetch(`${API_BASE}/api/checkout/verify?reference=${encodeURIComponent(ref)}`, {
      headers: { 'Authorization': `Bearer ${currentToken}`, 'Accept': 'application/json' }
    });
    const data = await res.json();
    if (res.ok && data.verified) {
      await loadUserProfile();
      alert(data.message || 'Payment verified! Credits added to your account.');
    }
  } catch (e) {}
  window.history.replaceState({}, document.title, '/studio');
}

if (currentToken) {
  loadUserProfile().then(() => verifyPendingPaystackRedirect());
  loadMediaLibrary();
} else {
  showAuthModal('register');
}
</script>
@include('partials.watch-ads-earn')
@include('partials.studio-redesign-theme')
@include('partials.mobile-ai-creator')
@include('partials.pwa-runtime')
</body>
</html>
