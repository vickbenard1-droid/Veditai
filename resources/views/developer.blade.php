<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@include('partials.pwa-head')
<title>Vedit — Developer Control Centre & AI CRM</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%E2%9A%99%EF%B8%8F%3C/text%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

<style>
:root {
  --bg: #0B0F19;
  --sidebar: #101626;
  --panel: #162035;
  --panel-hover: #1c2944;
  --border: #24324f;
  --accent: #8B5CF6;
  --accent-light: #A855F7;
  --accent-hover: #7C3AED;
  --text: #F3F4F6;
  --text-muted: #94A3B8;
  --success: #10B981;
  --danger: #EF4444;
  --warning: #F59E0B;
  --info: #38BDF8;
}

* { box-sizing: border-box; margin: 0; padding: 0; }
body {
  background: var(--bg);
  color: var(--text);
  font-family: 'Plus Jakarta Sans', sans-serif;
  height: 100vh;
  overflow: hidden;
  display: flex;
}

/* ---------------- Layout & Sidebar ---------------- */
.admin-sidebar {
  width: 260px;
  background: var(--sidebar);
  border-right: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  flex-shrink: 0;
  height: 100vh;
}
.sidebar-brand {
  padding: 1.15rem 1.25rem;
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.brand-icon {
  width: 34px;
  height: 34px;
  background: linear-gradient(135deg, var(--accent), var(--accent-light));
  border-radius: 9px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.15rem;
  box-shadow: 0 0 15px rgba(139, 92, 246, 0.35);
}
.brand-title {
  font-size: 1.1rem;
  font-weight: 800;
  letter-spacing: -0.02em;
}
.brand-badge {
  font-size: 0.65rem;
  background: rgba(139, 92, 246, 0.2);
  color: var(--accent-light);
  border: 1px solid rgba(139, 92, 246, 0.4);
  padding: 0.15rem 0.4rem;
  border-radius: 4px;
  font-weight: 700;
  text-transform: uppercase;
}

.sidebar-nav {
  flex: 1;
  overflow-y: auto;
  padding: 0.75rem 0.65rem;
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
}
.nav-section-title {
  font-size: 0.68rem;
  font-weight: 800;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  padding: 0.7rem 0.6rem 0.3rem 0.6rem;
}
.nav-item {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.5rem 0.75rem;
  color: var(--text-muted);
  font-size: 0.82rem;
  font-weight: 600;
  border-radius: 7px;
  cursor: pointer;
  transition: all 0.15s;
  text-decoration: none;
}
.nav-item:hover {
  background: var(--panel);
  color: var(--text);
}
.nav-item.active {
  background: rgba(139, 92, 246, 0.15);
  color: var(--accent-light);
  border: 1px solid rgba(139, 92, 246, 0.3);
}

.sidebar-user {
  padding: 0.85rem 1rem;
  border-top: 1px solid var(--border);
  background: rgba(0,0,0,0.2);
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.user-badge {
  font-size: 0.7rem;
  background: rgba(16, 185, 129, 0.15);
  color: var(--success);
  border: 1px solid rgba(16, 185, 129, 0.3);
  padding: 0.15rem 0.4rem;
  border-radius: 4px;
  font-weight: 700;
  text-transform: uppercase;
}

/* ---------------- Main Content Workspace ---------------- */
.admin-main {
  flex: 1;
  display: flex;
  flex-direction: column;
  height: 100vh;
  overflow: hidden;
  background: var(--bg);
}
.admin-topbar {
  height: 58px;
  border-bottom: 1px solid var(--border);
  background: var(--sidebar);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 1.75rem;
  flex-shrink: 0;
}
.topbar-title {
  font-size: 1.15rem;
  font-weight: 800;
  letter-spacing: -0.02em;
}

.admin-content-scroll {
  flex: 1;
  overflow-y: auto;
  padding: 1.75rem;
}

/* ---------------- Component Cards & Tables ---------------- */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 1.1rem;
  margin-bottom: 1.75rem;
}
.stat-card {
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  transition: transform 0.15s, border-color 0.15s;
}
.stat-card:hover {
  border-color: var(--accent);
  transform: translateY(-2px);
}
.stat-label {
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--text-muted);
}
.stat-value {
  font-size: 1.8rem;
  font-weight: 800;
  color: #fff;
  letter-spacing: -0.02em;
}
.stat-sub {
  font-size: 0.75rem;
  color: var(--success);
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 0.3rem;
}

.panel-card {
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 1.5rem;
  margin-bottom: 1.5rem;
}
.panel-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 1.25rem;
  border-bottom: 1px solid rgba(255,255,255,0.06);
  padding-bottom: 0.85rem;
}
.panel-card-title {
  font-size: 1.05rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

/* Form Controls */
.form-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 1.2rem;
}
.form-group {
  margin-bottom: 1rem;
}
.form-group label {
  display: block;
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--text-muted);
  margin-bottom: 0.4rem;
}
.form-control {
  width: 100%;
  background: var(--bg);
  border: 1px solid var(--border);
  color: var(--text);
  padding: 0.65rem 0.85rem;
  border-radius: 8px;
  font-size: 0.88rem;
  outline: none;
  font-family: inherit;
  transition: border-color 0.15s;
}
.form-control:focus {
  border-color: var(--accent);
}

.btn {
  background: var(--accent);
  color: #fff;
  border: 0;
  padding: 0.55rem 1.1rem;
  border-radius: 8px;
  font-weight: 600;
  font-size: 0.85rem;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  transition: all 0.15s;
  text-decoration: none;
}
.btn:hover { background: var(--accent-hover); }
.btn-sm { padding: 0.35rem 0.75rem; font-size: 0.78rem; border-radius: 6px; }
.btn-ghost {
  background: transparent;
  border: 1px solid var(--border);
  color: var(--text);
}
.btn-ghost:hover {
  background: var(--panel-hover);
  border-color: rgba(255,255,255,0.2);
}
.btn-success { background: var(--success); }
.btn-success:hover { background: #059669; }
.btn-danger { background: var(--danger); }
.btn-danger:hover { background: #dc2626; }
.btn-warning { background: var(--warning); color: #000; }

/* Tables */
.table-responsive {
  overflow-x: auto;
}
table.admin-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.85rem;
  text-align: left;
}
table.admin-table th {
  padding: 0.75rem 0.95rem;
  background: rgba(0,0,0,0.25);
  color: var(--text-muted);
  font-weight: 700;
  text-transform: uppercase;
  font-size: 0.72rem;
  letter-spacing: 0.05em;
  border-bottom: 1px solid var(--border);
}
table.admin-table td {
  padding: 0.85rem 0.95rem;
  border-bottom: 1px solid rgba(255,255,255,0.05);
}
table.admin-table tr:hover td {
  background: rgba(255,255,255,0.02);
}

/* Badges */
.status-pill {
  font-size: 0.72rem;
  font-weight: 700;
  padding: 0.2rem 0.55rem;
  border-radius: 12px;
  display: inline-block;
  text-transform: uppercase;
  letter-spacing: 0.03em;
}
.status-active, .status-success, .status-done, .status-approved, .status-converted {
  background: rgba(16, 185, 129, 0.15);
  color: #34d399;
  border: 1px solid rgba(16, 185, 129, 0.3);
}
.status-pending, .status-open, .status-scheduled, .status-new, .status-interested {
  background: rgba(245, 158, 11, 0.15);
  color: #fbbf24;
  border: 1px solid rgba(245, 158, 11, 0.3);
}
.status-failed, .status-cancelled, .status-rejected, .status-suspended {
  background: rgba(239, 68, 68, 0.15);
  color: #f87171;
  border: 1px solid rgba(239, 68, 68, 0.3);
}
.status-super_admin {
  background: rgba(168, 85, 247, 0.15);
  color: #c084fc;
  border: 1px solid rgba(168, 85, 247, 0.3);
}

/* ---------------- Auth Modal & Popups ---------------- */
.admin-login-overlay, .admin-modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(11, 15, 25, 0.96);
  backdrop-filter: blur(12px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}
.admin-login-card, .admin-modal-card {
  background: var(--sidebar);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 2.25rem;
  width: 100%;
  max-width: 460px;
  box-shadow: 0 25px 50px rgba(0,0,0,0.6);
  max-height: 90vh;
  overflow-y: auto;
}
.admin-modal-large { max-width: 780px; }

.hide { display: none !important; }
</style>
</head>
<body>

<!-- Administrator Login Shield (Shown if unauthenticated) -->
<div class="admin-login-overlay hide" id="adminLoginOverlay">
  <div class="admin-login-card">
    <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:1.5rem">
      <div class="brand-icon">⚙️</div>
      <div>
        <h2 style="font-size:1.25rem;font-weight:800">Developer Portal</h2>
        <span class="brand-badge">Restricted Access</span>
      </div>
    </div>

    <div id="loginError" style="color:var(--danger);font-size:0.82rem;margin-bottom:1rem" class="hide"></div>

    <form onsubmit="handleAdminLogin(event)">
      <div class="form-group">
        <label>Administrator Email</label>
        <input type="email" id="loginEmail" class="form-control" required placeholder="admin@vedit.ai">
      </div>

      <div class="form-group">
        <label>Password</label>
        <input type="password" id="loginPassword" class="form-control" required placeholder="••••••••••••">
      </div>

      <div class="form-group">
        <label>Two-Factor PIN (Optional if unconfigured)</label>
        <input type="password" id="login2fa" class="form-control" placeholder="6-digit PIN" maxlength="6">
      </div>

      <button type="submit" class="btn" style="width:100%;padding:0.75rem;margin-top:0.75rem" id="loginBtn">
        Authenticate Session
      </button>
    </form>
  </div>
</div>

<!-- Modal Dialog Container -->
<div class="admin-modal-overlay hide" id="globalModalOverlay">
  <div class="admin-modal-card" id="globalModalCard">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem">
      <h3 id="modalTitle" style="font-size:1.1rem;font-weight:800">Action</h3>
      <button class="btn btn-ghost btn-sm" onclick="closeModal()">✕</button>
    </div>
    <div id="modalBody"></div>
  </div>
</div>

<!-- Left Sidebar Navigation with all 20 modules -->
<aside class="admin-sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">⚙️</div>
    <div>
      <div class="brand-title">Vedit</div>
      <span class="brand-badge">Command Centre</span>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-title">Core Operations</div>
    <a class="nav-item active" onclick="switchSection('overview')">📊 Overview</a>
    <a class="nav-item" onclick="switchSection('ai')">🧠 AI Engine</a>
    <a class="nav-item" onclick="switchSection('payment')">💳 Payment Settings</a>
    <a class="nav-item" onclick="switchSection('users')">👥 User Accounts</a>
    <a class="nav-item" onclick="switchSection('subscriptions')">🔁 Subscriptions</a>
    <a class="nav-item" onclick="switchSection('finance')">💰 Financial Records</a>
    <a class="nav-item" onclick="switchSection('pricing')">🏷️ Credits & Pricing</a>
    <a class="nav-item" onclick="switchSection('jobs')">🎬 AI Video Jobs</a>

    <div class="nav-section-title">Vedit CRM & Marketing</div>
    <a class="nav-item" onclick="switchSection('crm-dashboard')">📈 CRM Dashboard</a>
    <a class="nav-item" onclick="switchSection('crm-leads')">🎯 Lead Pipeline</a>
    <a class="nav-item" onclick="switchSection('crm-segments')">🏷️ Customer Segments</a>
    <a class="nav-item" onclick="switchSection('crm-generator')">✍️ AI Email Generator</a>
    <a class="nav-item" onclick="switchSection('crm-templates')">🎨 Visual Email Builder</a>
    <a class="nav-item" onclick="switchSection('crm-campaigns')">📢 Email Campaigns</a>
    <a class="nav-item" onclick="switchSection('crm-automations')">⚡ Hybrid Automations</a>
    <a class="nav-item" onclick="switchSection('crm-analytics')">📊 Email Analytics</a>

    <div class="nav-section-title">System & Security</div>
    <a class="nav-item" onclick="switchSection('email-settings')">📧 Email Service</a>
    <a class="nav-item" onclick="switchSection('system-health')">🩺 System Health</a>
    <a class="nav-item" onclick="switchSection('audit-logs')">🛡️ Audit Logs</a>
    <a class="nav-item" onclick="switchSection('admin-users')">👥 Administrator Team</a>
  </nav>

  <div class="sidebar-user">
    <div>
      <div style="font-size:0.82rem;font-weight:700" id="adminName">Administrator</div>
      <span class="user-badge" id="adminRole">Super Admin</span>
    </div>
    <button class="btn btn-ghost btn-sm" onclick="adminLogout()" title="Log Out">🚪</button>
  </div>
</aside>

<!-- Main Administration Workspace -->
<main class="admin-main">
  <div class="admin-topbar">
    <div class="topbar-title" id="topbarTitle">Executive Overview</div>
    <div style="display:flex;align-items:center;gap:1rem">
      <span style="font-size:0.78rem;color:var(--text-muted)">Live Production Environment</span>
      <button class="btn btn-sm btn-ghost" onclick="refreshCurrentSection()">🔄 Refresh</button>
    </div>
  </div>

  <div class="admin-content-scroll" id="mainContentArea">
    <!-- Dynamic sections injected here -->
  </div>
</main>

<script>
// ==========================================
// DEVELOPER CONTROL CENTRE CONTROLLER
// ==========================================
const API_BASE = window.location.origin;
let adminToken = sessionStorage.getItem('vedit_admin_token');
let currentSection = 'overview';
let activeAdmin = null;

// Modal Helpers
function openModal(title, html, isLarge = false) {
  document.getElementById('modalTitle').textContent = title;
  document.getElementById('modalBody').innerHTML = html;
  const card = document.getElementById('globalModalCard');
  if (isLarge) card.classList.add('admin-modal-large');
  else card.classList.remove('admin-modal-large');
  document.getElementById('globalModalOverlay').classList.remove('hide');
}

function closeModal() {
  document.getElementById('globalModalOverlay').classList.add('hide');
  document.getElementById('modalBody').innerHTML = '';
}

// ---------------- 1. Authentication ----------------
function checkAdminAuth() {
  if (!adminToken) {
    document.getElementById('adminLoginOverlay').classList.remove('hide');
  } else {
    document.getElementById('adminLoginOverlay').classList.add('hide');
    loadAdminProfile();
    loadSection(currentSection);
  }
}

async function handleAdminLogin(e) {
  e.preventDefault();
  const errBox = document.getElementById('loginError');
  errBox.classList.add('hide');

  const btn = document.getElementById('loginBtn');
  btn.disabled = true;
  btn.textContent = 'Authenticating...';

  try {
    const res = await fetch(`${API_BASE}/api/admin/login`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({
        email: document.getElementById('loginEmail').value,
        password: document.getElementById('loginPassword').value,
        two_factor_pin: document.getElementById('login2fa').value || undefined,
      }),
    });

    const data = await res.json();
    if (!res.ok) {
      throw new Error(data.message || 'Authentication rejected.');
    }

    sessionStorage.setItem('vedit_admin_token', data.token);
    adminToken = data.token;
    activeAdmin = data.admin;

    document.getElementById('adminLoginOverlay').classList.add('hide');
    updateAdminUi(data.admin);
    loadSection(currentSection);
  } catch (err) {
    errBox.textContent = err.message;
    errBox.classList.remove('hide');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Authenticate Session';
  }
}

async function loadAdminProfile() {
  try {
    const res = await fetch(`${API_BASE}/api/admin/me`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    if (res.status === 401 || res.status === 403) {
      sessionStorage.removeItem('vedit_admin_token');
      adminToken = null;
      document.getElementById('adminLoginOverlay').classList.remove('hide');
      return;
    }
    const data = await res.json();
    activeAdmin = data;
    updateAdminUi(data);
  } catch (e) {}
}

function updateAdminUi(admin) {
  if (!admin) return;
  document.getElementById('adminName').textContent = admin.name || admin.email;
  const roleEl = document.getElementById('adminRole');
  roleEl.textContent = (admin.role || 'Admin').replace('_', ' ').toUpperCase();
  roleEl.className = `user-badge status-${admin.role || 'admin'}`;
}

async function adminLogout() {
  if (!confirm('Log out from Developer Control Centre?')) return;
  try {
    await fetch(`${API_BASE}/api/admin/logout`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
  } catch (e) {}
  sessionStorage.removeItem('vedit_admin_token');
  adminToken = null;
  location.reload();
}

// ---------------- 2. Navigation & Router ----------------
function switchSection(section) {
  currentSection = section;
  document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
  if (event && event.currentTarget) event.currentTarget.classList.add('active');
  loadSection(section);
}

function refreshCurrentSection() {
  loadSection(currentSection);
}

async function loadSection(section) {
  const container = document.getElementById('mainContentArea');
  const title = document.getElementById('topbarTitle');

  container.innerHTML = '<div style="color:var(--text-muted);padding:2rem">Loading data...</div>';

  if (section === 'overview') {
    title.textContent = 'Executive Overview & Real-Time Stats';
    await renderOverview(container);
  } else if (section === 'ai') {
    title.textContent = 'AI Engine & Model Configuration';
    await renderAiConfig(container);
  } else if (section === 'payment') {
    title.textContent = 'Paystack Payment Gateway Configuration';
    await renderPaymentConfig(container);
  } else if (section === 'users') {
    title.textContent = 'Customer Accounts & Credit Management';
    await renderUsers(container);
  } else if (section === 'subscriptions') {
    title.textContent = 'Active Subscriptions & Recurring Billing';
    await renderSubscriptions(container);
  } else if (section === 'finance') {
    title.textContent = 'Financial Transactions & Revenue';
    await renderFinance(container);
  } else if (section === 'pricing') {
    title.textContent = 'Credit Packages & Subscription Pricing';
    await renderPricing(container);
  } else if (section === 'jobs') {
    title.textContent = 'AI Video Processing Jobs Monitor';
    await renderJobs(container);
  } else if (section === 'crm-dashboard') {
    title.textContent = 'Vedit CRM Executive Dashboard';
    await renderCrmDashboard(container);
  } else if (section === 'crm-leads') {
    title.textContent = 'CRM Lead Pipeline & Contact Management';
    await renderCrmLeads(container);
  } else if (section === 'crm-segments') {
    title.textContent = 'Dynamic Customer Segments';
    await renderCrmSegments(container);
  } else if (section === 'crm-generator') {
    title.textContent = 'AI Email Copy & Campaign Generator';
    await renderCrmGenerator(container);
  } else if (section === 'crm-templates') {
    title.textContent = 'Visual Email Builder & Templates';
    await renderCrmTemplates(container);
  } else if (section === 'crm-campaigns') {
    title.textContent = 'Marketing Campaigns & Governance';
    await renderCrmCampaigns(container);
  } else if (section === 'crm-automations') {
    title.textContent = 'Hybrid AI Marketing Automations';
    await renderCrmAutomations(container);
  } else if (section === 'crm-analytics') {
    title.textContent = 'Email Analytics & Revenue Attribution';
    await renderCrmAnalytics(container);
  } else if (section === 'email-settings') {
    title.textContent = 'Email Delivery Service (SMTP)';
    await renderEmailSettings(container);
  } else if (section === 'system-health') {
    title.textContent = 'System Health & Diagnostic Monitoring';
    await renderSystemHealth(container);
  } else if (section === 'audit-logs') {
    title.textContent = 'Security Audit Logs & Activity Trail';
    await renderAuditLogs(container);
  } else if (section === 'admin-users') {
    title.textContent = 'Administrator Team & RBAC Management';
    await renderAdminUsers(container);
  }
}

// ---------------- 3. Module Renderers ----------------

// Module 1: Overview
async function renderOverview(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/stats`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const data = await res.json();
    const f = data.finances || {};
    const u = data.users || {};
    const j = data.video_jobs || {};
    const c = data.crm || {};

    el.innerHTML = `
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Total Users</div>
          <div class="stat-value">${u.total || 0}</div>
          <div class="stat-sub">+${u.new_this_month || 0} registered this month</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Active Subscriptions</div>
          <div class="stat-value" style="color:var(--accent-light)">${data.subscriptions?.active || 0}</div>
          <div class="stat-sub">${data.subscriptions?.cancelled || 0} cancelled</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Total Revenue</div>
          <div class="stat-value" style="color:var(--success)">${(f.total_revenue_ngn || 0).toLocaleString()} <span style="font-size:0.9rem">NGN</span></div>
          <div class="stat-sub">${f.successful_payments || 0} successful charges</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Video Editing Jobs</div>
          <div class="stat-value">${j.total || 0}</div>
          <div class="stat-sub" style="color:var(--info)">${j.completed || 0} completed · ${j.failed || 0} failed</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">CRM Leads</div>
          <div class="stat-value">${c.total_leads || 0}</div>
          <div class="stat-sub" style="color:var(--success)">${c.converted_leads || 0} converted to users</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Marketing Campaigns</div>
          <div class="stat-value">${c.campaigns_sent || 0}</div>
          <div class="stat-sub">Dispatched via Hybrid Engine</div>
        </div>
      </div>

      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">🚀 Quick Actions & Engine Status</div>
        </div>
        <div style="display:flex;gap:0.75rem;flex-wrap:wrap">
          <button class="btn btn-sm btn-ghost" onclick="switchSection('ai')">⚙️ Configure AI Engine</button>
          <button class="btn btn-sm btn-ghost" onclick="switchSection('payment')">💳 Configure Paystack</button>
          <button class="btn btn-sm btn-ghost" onclick="switchSection('pricing')">🏷️ Manage Credit Packages</button>
          <button class="btn btn-sm btn-ghost" onclick="switchSection('crm-generator')">✍️ Write AI Email</button>
          <button class="btn btn-sm btn-ghost" onclick="switchSection('system-health')">🩺 Run System Diagnostic</button>
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Failed to load overview: ${err.message}</div>`;
  }
}

// Module 2: AI Engine
async function renderAiConfig(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/settings/ai`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const cfg = await res.json();

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">🧠 AI Engine Configuration</div>
        </div>
        <form onsubmit="saveAiConfig(event)">
          <div class="form-grid">
            <div class="form-group">
              <label>AI Provider</label>
              <select id="aiProvider" class="form-control">
                <option value="anthropic" ${cfg.provider === 'anthropic' ? 'selected' : ''}>Anthropic Claude (Official Video Assistant)</option>
                <option value="openai" ${cfg.provider === 'openai' ? 'selected' : ''}>OpenAI (GPT-4o)</option>
                <option value="custom" ${cfg.provider === 'custom' ? 'selected' : ''}>Custom Adapter</option>
              </select>
            </div>
            <div class="form-group">
              <label>Model Identifier</label>
              <input type="text" id="aiModel" class="form-control" value="${cfg.model || 'claude-3-5-sonnet-20241022'}">
            </div>
            <div class="form-group">
              <label>API Key (Encrypted at rest)</label>
              <input type="text" id="aiKey" class="form-control" placeholder="${cfg.masked_key || 'Enter new API Key'}">
              <span style="font-size:0.75rem;color:var(--text-muted)">Current: ${cfg.masked_key || 'None set'}</span>
            </div>
            <div class="form-group">
              <label>Base URL (Optional)</label>
              <input type="text" id="aiEndpoint" class="form-control" value="${cfg.endpoint || ''}">
            </div>
          </div>
          <div style="display:flex;gap:0.75rem;margin-top:1rem">
            <button type="submit" class="btn">💾 Save AI Settings</button>
            <button type="button" class="btn btn-ghost" onclick="testAiConnection()">⚡ Test Connection</button>
          </div>
        </form>
        <div id="aiTestResult" style="margin-top:1rem;font-size:0.85rem"></div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading AI config: ${err.message}</div>`;
  }
}

async function saveAiConfig(e) {
  e.preventDefault();
  const provider = document.getElementById('aiProvider').value;
  const model = document.getElementById('aiModel').value;
  const api_key = document.getElementById('aiKey').value;
  const endpoint = document.getElementById('aiEndpoint').value;

  const res = await fetch(`${API_BASE}/api/admin/settings/ai`, {
    method: 'POST',
    headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
    body: JSON.stringify({ provider, model, api_key: api_key || undefined, endpoint }),
  });
  if (res.ok) {
    alert('AI Engine configuration saved securely.');
    refreshCurrentSection();
  } else {
    alert('Failed to save AI configuration.');
  }
}

async function testAiConnection() {
  const resultEl = document.getElementById('aiTestResult');
  resultEl.innerHTML = '<span style="color:var(--warning)">Testing connection to AI provider...</span>';
  try {
    const res = await fetch(`${API_BASE}/api/admin/settings/ai/test`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const data = await res.json();
    if (res.ok && (data.success || data.status === 'success')) {
      const lat = data.latency_ms !== undefined ? `Latency: ${data.latency_ms}ms · ` : '';
      const rep = data.response ? `AI Response: "${data.response}"` : (data.message || 'Verified');
      resultEl.innerHTML = `<span style="color:var(--success)">✅ Connected! ${lat}${rep}</span>`;
    } else {
      resultEl.innerHTML = `<span style="color:var(--danger)">❌ Test failed: ${data.message || 'Check API key & credentials.'}</span>`;
    }
  } catch (err) {
    resultEl.innerHTML = `<span style="color:var(--danger)">❌ Network error: ${err.message}</span>`;
  }
}

// Module 3: Payment Settings
async function renderPaymentConfig(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/settings/payment`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const cfg = await res.json();

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">💳 Paystack Payment Gateway</div>
        </div>
        <form onsubmit="savePaymentConfig(event)">
          <div class="form-grid">
            <div class="form-group">
              <label>Operating Mode</label>
              <select id="payMode" class="form-control">
                <option value="test" ${cfg.mode === 'test' ? 'selected' : ''}>Test Mode (Sandbox)</option>
                <option value="live" ${cfg.mode === 'live' ? 'selected' : ''}>Live Mode (Production)</option>
              </select>
            </div>
            <div class="form-group">
              <label>Default Currency</label>
              <input type="text" id="payCurrency" class="form-control" value="${cfg.currency || 'NGN'}">
            </div>
            <div class="form-group">
              <label>Public Key</label>
              <input type="text" id="payPublicKey" class="form-control" value="${cfg.public_key || ''}" placeholder="pk_test_... or pk_live_...">
            </div>
            <div class="form-group">
              <label>Secret Key (Stored encrypted)</label>
              <input type="password" id="paySecretKey" class="form-control" placeholder="${cfg.masked_secret || 'Enter new secret key'}">
              <span style="font-size:0.75rem;color:var(--text-muted)">Current: ${cfg.masked_secret || 'None'}</span>
            </div>
          </div>
          <div class="form-group" style="margin-top:0.5rem">
            <label>Webhook URL (Configure this in your Paystack Dashboard)</label>
            <input type="text" class="form-control" readonly value="${API_BASE}/api/paystack/webhook" style="font-family:'JetBrains Mono',monospace">
          </div>
          <div style="display:flex;gap:0.75rem;margin-top:1rem">
            <button type="submit" class="btn">💾 Save Payment Settings</button>
            <button type="button" class="btn btn-ghost" onclick="testPaymentConnection()">⚡ Verify Connectivity</button>
          </div>
        </form>
        <div id="paymentTestResult" style="margin-top:1rem;font-size:0.85rem"></div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading payment settings: ${err.message}</div>`;
  }
}

async function savePaymentConfig(e) {
  e.preventDefault();
  const mode = document.getElementById('payMode').value;
  const currency = document.getElementById('payCurrency').value;
  const public_key = document.getElementById('payPublicKey').value;
  const secret_key = document.getElementById('paySecretKey').value;

  const res = await fetch(`${API_BASE}/api/admin/settings/payment`, {
    method: 'POST',
    headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
    body: JSON.stringify({ mode, currency, public_key, secret_key: secret_key || undefined }),
  });
  if (res.ok) {
    alert('Paystack settings updated successfully.');
    refreshCurrentSection();
  } else {
    alert('Failed to update Paystack settings.');
  }
}

async function testPaymentConnection() {
  const resultEl = document.getElementById('paymentTestResult');
  resultEl.innerHTML = '<span style="color:var(--warning)">Testing Paystack API credentials...</span>';
  try {
    const res = await fetch(`${API_BASE}/api/admin/settings/payment/test`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const data = await res.json();
    if (res.ok && (data.success || data.status === 'success')) {
      const modeText = data.mode ? ` · Mode: ${data.mode.toUpperCase()}` : '';
      resultEl.innerHTML = `<span style="color:var(--success)">✅ ${data.message || ('Paystack API verified!' + modeText)}</span>`;
    } else {
      resultEl.innerHTML = `<span style="color:var(--danger)">❌ Verification failed: ${data.message || 'Check Secret Key.'}</span>`;
    }
  } catch (err) {
    resultEl.innerHTML = `<span style="color:var(--danger)">❌ Network error: ${err.message}</span>`;
  }
}

// Module 4: Users
async function renderUsers(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/users`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const data = await res.json();
    const users = data.data || [];

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">👥 Registered User Accounts (${data.total || users.length})</div>
        </div>
        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Status</th>
                <th>Credits</th>
                <th>Subscription</th>
                <th>Registered</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              ${users.map(u => `
                <tr>
                  <td>#${u.id}</td>
                  <td style="font-weight:700">${u.name}</td>
                  <td>${u.email}</td>
                  <td><span class="status-pill status-${u.status || 'active'}">${u.status || 'active'}</span></td>
                  <td style="font-weight:800;color:var(--accent-light)">${u.credits}</td>
                  <td><span class="status-pill status-${u.subscription_status}">${u.subscription_plan}</span></td>
                  <td>${new Date(u.created_at).toLocaleDateString()}</td>
                  <td>
                    <div style="display:flex;gap:0.4rem">
                      <button class="btn btn-sm btn-ghost" onclick="promptAdjustCredits(${u.id}, '${u.email}')">± Credits</button>
                      ${u.status === 'suspended' ? `
                        <button class="btn btn-sm btn-success" onclick="toggleUserStatus(${u.id}, 'reactivate')">Reactivate</button>
                      ` : `
                        <button class="btn btn-sm btn-danger" onclick="toggleUserStatus(${u.id}, 'suspend')">Suspend</button>
                      `}
                      <button class="btn btn-sm btn-ghost" onclick="resetUserPassword(${u.id}, '${u.email}')" title="Reset Password">🔑</button>
                    </div>
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading users: ${err.message}</div>`;
  }
}

async function promptAdjustCredits(userId, email) {
  const delta = prompt(`Adjust credits for ${email} (e.g. +5 or -2):`);
  if (!delta || isNaN(parseInt(delta))) return;
  const reason = prompt(`Enter mandatory reason for audit log:`);
  if (!reason || reason.trim().length < 4) {
    alert('Reason is required for credit adjustments.');
    return;
  }

  try {
    const res = await fetch(`${API_BASE}/api/admin/users/${userId}/credits`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ delta: parseInt(delta), reason: reason.trim() }),
    });
    const data = await res.json();
    if (res.ok) {
      alert(`Credits adjusted. New balance: ${data.new_balance}`);
      refreshCurrentSection();
    } else {
      alert(data.message || 'Adjustment failed.');
    }
  } catch (err) {
    alert('Failed to connect: ' + err.message);
  }
}

async function toggleUserStatus(userId, action) {
  const reason = prompt(`Reason for ${action}ing account:`, 'Administrative action');
  if (!reason) return;

  try {
    const res = await fetch(`${API_BASE}/api/admin/users/${userId}/${action}`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ reason }),
    });
    const data = await res.json();
    if (res.ok) {
      alert(data.message);
      refreshCurrentSection();
    } else {
      alert(data.message || 'Action failed.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

async function resetUserPassword(userId, email) {
  if (!confirm(`Reset password for ${email}? A secure temporary password will be generated.`)) return;

  try {
    const res = await fetch(`${API_BASE}/api/admin/users/${userId}/reset-password`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const data = await res.json();
    if (res.ok) {
      alert(`Password reset successfully!

Temporary Password: ${data.temporary_password}

Please deliver this to the user securely.`);
    } else {
      alert(data.message || 'Reset failed.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

// Module 5: Subscriptions
async function renderSubscriptions(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/finance/subscriptions`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const resData = await res.json();
    const subs = Array.isArray(resData) ? resData : (resData.data || []);
    const totalCount = resData.total || subs.length;

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">🔁 Active Subscriptions (${totalCount})</div>
        </div>
        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Customer</th>
                <th>Plan</th>
                <th>Status</th>
                <th>Current Period End</th>
                <th>Created</th>
              </tr>
            </thead>
            <tbody>
              ${subs.length === 0 ? '<tr><td colspan="5" style="text-align:center;color:var(--text-muted)">No active subscriptions found.</td></tr>' : subs.map(s => `
                <tr>
                  <td><strong>${s.user?.email || s.user?.name || 'Customer'}</strong></td>
                  <td><strong>${s.plan?.name || 'Pro Tier'}</strong></td>
                  <td><span class="status-pill status-${s.status}">${s.status.toUpperCase()}</span></td>
                  <td>${s.current_period_end ? new Date(s.current_period_end).toLocaleDateString() : 'Active Renewal'}</td>
                  <td>${new Date(s.created_at).toLocaleDateString()}</td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading subscriptions: ${err.message}</div>`;
  }
}

// Module 6: Financial Records
async function renderFinance(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/finance/transactions`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const resData = await res.json();
    const txs = Array.isArray(resData) ? resData : (resData.data || []);
    const totalCount = resData.total || txs.length;

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">💰 Verified Financial Transactions (${totalCount})</div>
          <a href="${API_BASE}/api/admin/finance/export?token=${adminToken}" class="btn btn-sm btn-ghost" target="_blank">📥 Export CSV</a>
        </div>
        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Reference</th>
                <th>Customer</th>
                <th>Plan / Item</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              ${txs.length === 0 ? '<tr><td colspan="6" style="text-align:center;color:var(--text-muted)">No verified transactions recorded yet.</td></tr>' : txs.map(t => `
                <tr>
                  <td style="font-family:'JetBrains Mono',monospace">${t.reference}</td>
                  <td>${t.user?.email || t.user?.name || 'Customer'}</td>
                  <td>${t.plan?.name || 'Credit Package'}</td>
                  <td style="font-weight:700">${((t.amount_minor || 0) / 100).toLocaleString()} ${t.currency || 'NGN'}</td>
                  <td><span class="status-pill status-${t.status}">${(t.status || 'success').toUpperCase()}</span></td>
                  <td>${new Date(t.created_at).toLocaleString()}</td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading finance: ${err.message}</div>`;
  }
}

// Module 7: Credits & Pricing Management
async function renderPricing(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/plans`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const plans = await res.json();

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">🏷️ Credit Packages & Subscription Plans (${plans.length})</div>
          <button class="btn btn-sm" onclick="openCreatePlanModal()">+ Create New Plan / Pack</button>
        </div>
        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Type</th>
                <th>Price</th>
                <th>Credits Granted</th>
                <th>Paystack Plan Code</th>
                <th>Active</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              ${plans.map(p => `
                <tr>
                  <td style="font-family:'JetBrains Mono',monospace;font-weight:700">${p.code}</td>
                  <td><strong>${p.name}</strong></td>
                  <td><span class="status-pill status-open">${p.type}</span></td>
                  <td style="font-weight:800">${(p.price_minor / 100).toLocaleString()} ${p.currency}</td>
                  <td style="color:var(--accent-light);font-weight:800">${p.credits} Credits</td>
                  <td style="font-family:'JetBrains Mono',monospace">${p.paystack_plan_code || 'None'}</td>
                  <td><span class="status-pill status-${p.active ? 'active' : 'cancelled'}">${p.active ? 'Active' : 'Disabled'}</span></td>
                  <td>
                    <div style="display:flex;gap:0.4rem">
                      <button class="btn btn-sm btn-ghost" onclick="openEditPlanModal(${p.id}, '${encodeURIComponent(p.name)}', ${p.price_minor}, '${encodeURIComponent(p.currency || 'NGN')}', ${p.credits}, '${encodeURIComponent(p.paystack_plan_code || '')}', ${p.active ? 1 : 0})">Edit</button>
                      <button class="btn btn-sm btn-danger" onclick="deletePlan(${p.id}, '${encodeURIComponent(p.name)}')">Delete</button>
                    </div>
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading plans: ${err.message}</div>`;
  }
}

function openCreatePlanModal() {
  const html = `
    <form onsubmit="handleCreatePlan(event)">
      <div class="form-group">
        <label>Plan Identifier Code (e.g. pack_10, pro_monthly)</label>
        <input type="text" id="newPlanCode" class="form-control" required placeholder="pack_10">
      </div>
      <div class="form-group">
        <label>Display Name</label>
        <input type="text" id="newPlanName" class="form-control" required placeholder="10 Video Credits Pack">
      </div>
      <div class="form-group">
        <label>Billing Type</label>
        <select id="newPlanType" class="form-control">
          <option value="onetime">One-time Credit Pack</option>
          <option value="monthly">Monthly Subscription</option>
          <option value="yearly">Yearly Subscription</option>
        </select>
      </div>
      <div style="display:grid;grid-template-columns:2fr 1fr;gap:0.75rem">
        <div class="form-group">
          <label>Price (Major Units, e.g. 5000 for ₦5,000)</label>
          <input type="number" step="0.01" min="0" id="newPlanPriceMajor" class="form-control" required value="5000">
        </div>
        <div class="form-group">
          <label>Currency</label>
          <input type="text" id="newPlanCurrency" class="form-control" maxlength="3" required value="NGN">
        </div>
      </div>
      <div class="form-group">
        <label>Credits Granted</label>
        <input type="number" min="1" id="newPlanCredits" class="form-control" required value="10">
      </div>
      <div class="form-group">
        <label>Paystack Plan Code (Required for subscriptions, e.g. PLN_xxx)</label>
        <input type="text" id="newPlanPaystack" class="form-control" placeholder="PLN_...">
      </div>
      <button type="submit" class="btn" style="width:100%;padding:0.75rem;margin-top:0.5rem">Save New Plan</button>
    </form>
  `;
  openModal('Create New Credit Pack / Subscription', html);
}

async function handleCreatePlan(e) {
  e.preventDefault();
  const code = document.getElementById('newPlanCode').value;
  const name = document.getElementById('newPlanName').value;
  const type = document.getElementById('newPlanType').value;
  const priceMajor = parseFloat(document.getElementById('newPlanPriceMajor').value || '0');
  const price_minor = Math.round(priceMajor * 100);
  const currency = document.getElementById('newPlanCurrency').value.trim().toUpperCase();
  const credits = parseInt(document.getElementById('newPlanCredits').value, 10);
  const paystack_plan_code = document.getElementById('newPlanPaystack').value.trim();

  try {
    const res = await fetch(`${API_BASE}/api/admin/plans`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ code, name, type, price_minor, currency, credits, paystack_plan_code }),
    });
    const data = await res.json();
    if (res.ok) {
      closeModal();
      refreshCurrentSection();
    } else {
      alert(data.message || 'Creation failed.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

function openEditPlanModal(id, name, priceMinor, currency, credits, paystackCode, active) {
  const decodedName = decodeURIComponent(name || '');
  const decodedCurrency = decodeURIComponent(currency || 'NGN');
  const decodedPaystack = decodeURIComponent(paystackCode || '');
  const priceMajor = (Number(priceMinor || 0) / 100).toFixed(2).replace(/\.00$/, '');
  const html = `
    <form onsubmit="handleUpdatePlan(event, ${id})">
      <div class="form-group">
        <label>Display Name</label>
        <input type="text" id="editPlanName" class="form-control" required value="${decodedName.replace(/"/g, '&quot;')}">
      </div>
      <div style="display:grid;grid-template-columns:2fr 1fr;gap:0.75rem">
        <div class="form-group">
          <label>Price (in ${decodedCurrency})</label>
          <input type="number" step="0.01" min="0" id="editPlanPriceMajor" class="form-control" required value="${priceMajor}">
        </div>
        <div class="form-group">
          <label>Currency</label>
          <input type="text" id="editPlanCurrency" class="form-control" maxlength="3" required value="${decodedCurrency.replace(/"/g, '&quot;')}">
        </div>
      </div>
      <div class="form-group">
        <label>Credits Granted</label>
        <input type="number" min="1" id="editPlanCredits" class="form-control" required value="${credits}">
      </div>
      <div class="form-group">
        <label>Paystack Plan Code</label>
        <input type="text" id="editPlanPaystack" class="form-control" value="${decodedPaystack.replace(/"/g, '&quot;')}">
      </div>
      <div class="form-group">
        <label>Status</label>
        <select id="editPlanActive" class="form-control">
          <option value="1" ${active ? 'selected' : ''}>Active (Visible on Landing Page & Studio)</option>
          <option value="0" ${!active ? 'selected' : ''}>Disabled (Hidden)</option>
        </select>
      </div>
      <button type="submit" class="btn" style="width:100%;padding:0.75rem;margin-top:0.5rem">Save Pricing & Credits</button>
    </form>
  `;
  openModal('Edit Plan / Package', html);
}

async function handleUpdatePlan(e, id) {
  e.preventDefault();
  const name = document.getElementById('editPlanName').value.trim();
  const priceMajor = parseFloat(document.getElementById('editPlanPriceMajor').value || '0');
  const price_minor = Math.round(priceMajor * 100);
  const currency = document.getElementById('editPlanCurrency').value.trim().toUpperCase();
  const credits = parseInt(document.getElementById('editPlanCredits').value, 10);
  const paystack_plan_code = document.getElementById('editPlanPaystack').value.trim();
  const active = document.getElementById('editPlanActive').value === '1';

  try {
    const res = await fetch(`${API_BASE}/api/admin/plans/${id}`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ name, price_minor, currency, credits, paystack_plan_code, active }),
    });
    const data = await res.json().catch(() => ({}));
    if (res.ok) {
      closeModal();
      refreshCurrentSection();
    } else {
      alert(data.message || 'Update failed.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

async function deletePlan(id, name) {
  const decodedName = decodeURIComponent(name || '');
  if (!confirm(`Delete plan "${decodedName}"?`)) return;
  try {
    const res = await fetch(`${API_BASE}/api/admin/plans/${id}/delete`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    if (res.ok) refreshCurrentSection();
    else alert('Deletion failed.');
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

// Module 8: Video Jobs
async function renderJobs(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/jobs`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const data = await res.json();
    const jobs = data.data || [];

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">🎬 Video Processing Jobs (${data.total || jobs.length})</div>
        </div>
        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Job ID</th>
                <th>User</th>
                <th>Operation</th>
                <th>Status</th>
                <th>Credits</th>
                <th>Submitted</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              ${jobs.length === 0 ? '<tr><td colspan="7" style="text-align:center;color:var(--text-muted)">No jobs logged.</td></tr>' : jobs.map(j => `
                <tr>
                  <td style="font-family:'JetBrains Mono',monospace">#${j.id}</td>
                  <td>${j.user?.email || 'N/A'}</td>
                  <td><span class="status-pill status-open">${j.operation || 'auto_edit'}</span></td>
                  <td><span class="status-pill status-${j.status}">${j.status}</span></td>
                  <td>${j.credits_spent || 1}</td>
                  <td>${new Date(j.created_at).toLocaleString()}</td>
                  <td>
                    ${j.status === 'failed' ? `
                      <button class="btn btn-sm btn-ghost" onclick="retryJob(${j.id})">🔁 Retry</button>
                    ` : '—'}
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading video jobs: ${err.message}</div>`;
  }
}

async function retryJob(jobId) {
  if (!confirm(`Retry failed video job #${jobId}?`)) return;
  try {
    const res = await fetch(`${API_BASE}/api/admin/jobs/${jobId}/retry`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const data = await res.json();
    if (res.ok) {
      alert(data.message || 'Job queued for retry.');
      refreshCurrentSection();
    } else {
      alert(data.message || 'Failed to retry job.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

// Module 9: CRM Dashboard
async function renderCrmDashboard(el) {
  try {
    const [leadsRes, segsRes, campaignsRes] = await Promise.all([
      fetch(`${API_BASE}/api/admin/crm/leads`, { headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' } }),
      fetch(`${API_BASE}/api/admin/crm/segments`, { headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' } }),
      fetch(`${API_BASE}/api/admin/crm/campaigns`, { headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' } }),
    ]);

    const leadsData = await leadsRes.json();
    const segs = await segsRes.json();
    const campaignsData = await campaignsRes.json();

    const totalLeads = leadsData.total || 0;
    const leads = leadsData.data || [];
    const converted = leads.filter(l => l.stage === 'converted').length;
    const interested = leads.filter(l => l.stage === 'interested' || l.stage === 'qualified').length;

    el.innerHTML = `
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Total Leads & Contacts</div>
          <div class="stat-value">${totalLeads}</div>
          <div class="stat-sub">Across all acquisition channels</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Qualified Prospects</div>
          <div class="stat-value" style="color:var(--warning)">${interested}</div>
          <div class="stat-sub">High purchase intent</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Converted Customers</div>
          <div class="stat-value" style="color:var(--success)">${converted}</div>
          <div class="stat-sub">Registered platform users</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Campaigns Created</div>
          <div class="stat-value" style="color:var(--accent-light)">${campaignsData.total || 0}</div>
          <div class="stat-sub">Hybrid AI Marketing</div>
        </div>
      </div>

      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">🎯 Lead Acquisition & Pipeline Stage Breakdown</div>
          <button class="btn btn-sm" onclick="switchSection('crm-leads')">Manage Leads</button>
        </div>
        <div style="display:flex;gap:1.5rem;flex-wrap:wrap">
          <div style="flex:1;min-width:240px;background:rgba(0,0,0,0.2);padding:1rem;border-radius:8px">
            <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase">Stage: New</div>
            <div style="font-size:1.4rem;font-weight:800">${leads.filter(l => l.stage === 'new').length}</div>
          </div>
          <div style="flex:1;min-width:240px;background:rgba(0,0,0,0.2);padding:1rem;border-radius:8px">
            <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase">Stage: Interested / Qualified</div>
            <div style="font-size:1.4rem;font-weight:800;color:var(--warning)">${interested}</div>
          </div>
          <div style="flex:1;min-width:240px;background:rgba(0,0,0,0.2);padding:1rem;border-radius:8px">
            <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase">Stage: Converted</div>
            <div style="font-size:1.4rem;font-weight:800;color:var(--success)">${converted}</div>
          </div>
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading CRM dashboard: ${err.message}</div>`;
  }
}

// Module 10: Leads
async function renderCrmLeads(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/leads`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const data = await res.json();
    const leads = data.data || [];

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">🎯 Leads & Prospect Pipeline (${data.total || leads.length})</div>
          <div style="display:flex;gap:0.5rem">
            <button class="btn btn-sm btn-ghost" onclick="openImportLeadsModal()">📥 Import CSV</button>
            <button class="btn btn-sm" onclick="promptAddLead()">+ Add Lead</button>
          </div>
        </div>
        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Company</th>
                <th>Stage</th>
                <th>Source</th>
                <th>Marketing Consent</th>
                <th>Added</th>
              </tr>
            </thead>
            <tbody>
              ${leads.length === 0 ? '<tr><td colspan="7" style="text-align:center;color:var(--text-muted)">No CRM leads captured yet. Click "+ Add Lead" or "Import CSV" to get started.</td></tr>' : leads.map(l => `
                <tr>
                  <td style="font-weight:700">${l.first_name} ${l.last_name || ''}</td>
                  <td>${l.email}</td>
                  <td>${l.company || '—'}</td>
                  <td><span class="status-pill status-${l.stage}">${l.stage.toUpperCase()}</span></td>
                  <td>${l.source || 'direct'}</td>
                  <td>${l.marketing_consent ? '<span style="color:var(--success)">✅ Opted In</span>' : '<span style="color:var(--text-muted)">No</span>'}</td>
                  <td>${new Date(l.created_at).toLocaleDateString()}</td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading leads: ${err.message}</div>`;
  }
}

function promptAddLead() {
  const html = `
    <form onsubmit="handleAddLead(event)">
      <div class="form-group">
        <label>First Name</label>
        <input type="text" id="leadFirstName" class="form-control" required placeholder="John">
      </div>
      <div class="form-group">
        <label>Last Name</label>
        <input type="text" id="leadLastName" class="form-control" placeholder="Doe">
      </div>
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" id="leadEmail" class="form-control" required placeholder="john@example.com">
      </div>
      <div class="form-group">
        <label>Company / Brand</label>
        <input type="text" id="leadCompany" class="form-control" placeholder="Acme Studios">
      </div>
      <div class="form-group">
        <label>Pipeline Stage</label>
        <select id="leadStage" class="form-control">
          <option value="new">New Prospect</option>
          <option value="contacted">Contacted</option>
          <option value="interested">Interested</option>
          <option value="qualified">Qualified</option>
          <option value="trial">Free Trial</option>
          <option value="converted">Converted Customer</option>
        </select>
      </div>
      <div class="form-group">
        <label style="display:flex;align-items:center;gap:0.5rem">
          <input type="checkbox" id="leadConsent" checked>
          <span>Has verified marketing consent</span>
        </label>
      </div>
      <button type="submit" class="btn" style="width:100%;padding:0.75rem;margin-top:0.5rem">Save Lead</button>
    </form>
  `;
  openModal('Add New CRM Lead', html);
}

async function handleAddLead(e) {
  e.preventDefault();
  const first_name = document.getElementById('leadFirstName').value;
  const last_name = document.getElementById('leadLastName').value;
  const email = document.getElementById('leadEmail').value;
  const company = document.getElementById('leadCompany').value;
  const stage = document.getElementById('leadStage').value;
  const marketing_consent = document.getElementById('leadConsent').checked;

  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/leads`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ first_name, last_name, email, company, stage, marketing_consent }),
    });
    const data = await res.json();
    if (res.ok) {
      closeModal();
      refreshCurrentSection();
    } else {
      alert(data.message || 'Failed to add lead.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

function openImportLeadsModal() {
  const html = `
    <form onsubmit="handleImportLeads(event)">
      <div class="form-group">
        <label>Paste CSV Data (Header row required: first_name,last_name,email,company,stage)</label>
        <textarea id="importCsvContent" class="form-control" rows="8" placeholder="first_name,last_name,email,company,stage&#10;Alice,Smith,alice@example.com,VlogPro,interested&#10;Bob,Jones,bob@example.com,MediaCorp,new"></textarea>
      </div>
      <div class="form-group">
        <label>Acquisition Source</label>
        <input type="text" id="importSource" class="form-control" value="csv_import">
      </div>
      <button type="submit" class="btn" style="width:100%;padding:0.75rem;margin-top:0.5rem">Import Leads (With Duplicate Detection)</button>
    </form>
  `;
  openModal('Bulk Import Leads via CSV', html, true);
}

async function handleImportLeads(e) {
  e.preventDefault();
  const csv_content = document.getElementById('importCsvContent').value;
  const source = document.getElementById('importSource').value;

  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/leads/import-csv`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ csv_content, source }),
    });
    const data = await res.json();
    if (res.ok) {
      alert(data.message);
      closeModal();
      refreshCurrentSection();
    } else {
      alert(data.message || 'Import failed.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

// Module 11: Customer Segments
async function renderCrmSegments(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/segments`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const segs = await res.json();

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">🏷️ Real-Time Dynamic Customer Segments</div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:1.25rem">
          ${segs.map(s => `
            <div style="background:rgba(0,0,0,0.25);border:1px solid var(--border);border-radius:10px;padding:1.25rem">
              <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:0.5rem">
                <div style="font-weight:700;font-size:1.05rem">${s.name}</div>
                <span class="status-pill status-active">${s.recipient_count} Contacts</span>
              </div>
              <p style="font-size:0.82rem;color:var(--text-muted);margin-bottom:1rem">${s.description}</p>
              <button class="btn btn-sm btn-ghost" onclick="switchSection('crm-generator')">Target with AI Campaign &rarr;</button>
            </div>
          `).join('')}
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading segments: ${err.message}</div>`;
  }
}

// Module 12: AI Email Generator
async function renderCrmGenerator(el) {
  el.innerHTML = `
    <div class="panel-card">
      <div class="panel-card-header">
        <div class="panel-card-title">✍️ AI Email Writing & Campaign Copy Generator</div>
      </div>
      <form onsubmit="generateAiEmail(event)">
        <div class="form-group">
          <label>Campaign Objective / Writing Instruction</label>
          <textarea id="aiEmailInstruction" class="form-control" rows="3" placeholder="e.g. Write a persuasive re-engagement email to users who signed up but haven't edited any videos yet, highlighting our automated silence removal and 9:16 reframe features.">Announce our AI video editing capabilities: automatic silence removal, 9:16 vertical reels reframe, and animated subtitle burn-in.</textarea>
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label>Tone & Style</label>
            <select id="aiEmailStyle" class="form-control">
              <option value="professional">Professional & Direct</option>
              <option value="friendly">Friendly & Conversational</option>
              <option value="promotional">Promotional & High-Conversion</option>
              <option value="educational">Educational / Tutorial</option>
              <option value="re-engagement">Re-engagement & Retention</option>
            </select>
          </div>
          <div class="form-group">
            <label>Target Segment</label>
            <select id="aiEmailTarget" class="form-control">
              <option value="all_users">All Registered Users</option>
              <option value="free_users">Free / Trial Users</option>
              <option value="active_subscribers">Paying Subscribers</option>
              <option value="qualified_leads">CRM Leads</option>
            </select>
          </div>
        </div>
        <button type="submit" class="btn" id="genEmailBtn">✨ Generate Email Copy with AI</button>
      </form>

      <div id="aiEmailOutput" style="margin-top:1.5rem" class="hide">
        <h4 style="font-size:0.95rem;font-weight:700;margin-bottom:0.75rem;color:var(--accent-light)">Generated Email Draft</h4>
        <div style="background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:1.25rem">
          <div style="margin-bottom:0.5rem"><strong>Subject:</strong> <span id="genSubject" style="color:#fff"></span></div>
          <div style="margin-bottom:0.5rem"><strong>Preview Text:</strong> <span id="genPreview" style="color:var(--text-muted)"></span></div>
          <hr style="border:0;border-top:1px solid var(--border);margin:0.75rem 0">
          <h3 id="genHeadline" style="font-size:1.15rem;margin-bottom:0.75rem"></h3>
          <p id="genGreeting" style="font-weight:600;margin-bottom:0.5rem"></p>
          <p id="genBody" style="line-height:1.6;color:var(--text-muted);white-space:pre-line;margin-bottom:1rem"></p>
          <div>
            <a href="#" id="genCta" class="btn btn-sm"></a>
          </div>
        </div>
        <div style="margin-top:1rem;display:flex;gap:0.75rem">
          <button class="btn" onclick="convertGeneratedToCampaign()">📢 Create Campaign from this Draft</button>
        </div>
      </div>
    </div>
  `;
}

let lastGeneratedEmail = null;

async function generateAiEmail(e) {
  e.preventDefault();
  const btn = document.getElementById('genEmailBtn');
  btn.disabled = true;
  btn.textContent = 'Generating with AI...';

  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/generate-email`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({
        instruction: document.getElementById('aiEmailInstruction').value,
        style: document.getElementById('aiEmailStyle').value,
      }),
    });
    const data = await res.json();
    lastGeneratedEmail = data;

    document.getElementById('genSubject').textContent = data.subject;
    document.getElementById('genPreview').textContent = data.preview_text;
    document.getElementById('genHeadline').textContent = data.headline;
    document.getElementById('genGreeting').textContent = data.greeting;
    document.getElementById('genBody').textContent = data.body;
    document.getElementById('genCta').textContent = data.call_to_action + ' →';

    document.getElementById('aiEmailOutput').classList.remove('hide');
  } catch (err) {
    alert('Failed to generate email: ' + err.message);
  } finally {
    btn.disabled = false;
    btn.textContent = '✨ Generate Email Copy with AI';
  }
}

async function convertGeneratedToCampaign() {
  if (!lastGeneratedEmail) return;
  const name = prompt('Enter a name for this campaign:', lastGeneratedEmail.subject);
  if (!name) return;

  const htmlContent = `
    <div style="font-family:sans-serif;max-width:600px;margin:auto;padding:24px;background:#162035;color:#F3F4F6;border-radius:10px">
      <h2 style="color:#fff">${lastGeneratedEmail.headline}</h2>
      <p><strong>${lastGeneratedEmail.greeting}</strong></p>
      <p style="line-height:1.6;color:#94A3B8">${lastGeneratedEmail.body}</p>
      <div style="text-align:center;margin:30px 0">
        <a href="https://api.solidschooldigitals.xyz/studio" style="background:#8B5CF6;color:#fff;padding:12px 24px;border-radius:6px;text-decoration:none;font-weight:bold">${lastGeneratedEmail.call_to_action}</a>
      </div>
      <p style="font-size:12px;color:#64748B;text-align:center">Vedit AI Video Studio · <a href="https://api.solidschooldigitals.xyz/api/unsubscribe" style="color:#8B5CF6">Unsubscribe</a></p>
    </div>
  `;

  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/campaigns`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({
        name: String(name).slice(0, 240),
        subject: String(lastGeneratedEmail.subject || name).slice(0, 240),
        preview_text: String(lastGeneratedEmail.preview_text || '').slice(0, 240),
        html_content: htmlContent,
      }),
    });
    if (res.ok) {
      alert('Campaign created and queued for Administrator Approval.');
      switchSection('crm-campaigns');
    } else {
      const errData = await res.json().catch(() => ({}));
      alert('Failed to create campaign: ' + (errData.message || `HTTP ${res.status}`));
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

// Module 13: Visual Email Builder & Templates
async function renderCrmTemplates(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/templates`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const templates = await res.json();

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">🎨 Visual Email Builder & Responsive Templates</div>
          <button class="btn btn-sm" onclick="openCreateTemplateModal()">+ Create Template</button>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(300px, 1fr));gap:1.25rem">
          ${templates.map(t => `
            <div style="background:rgba(0,0,0,0.25);border:1px solid var(--border);border-radius:10px;padding:1.25rem;display:flex;flex-direction:column;justify-content:space-between">
              <div>
                <div style="display:flex;justify-content:space-between;margin-bottom:0.5rem">
                  <div style="font-weight:700;font-size:1rem">${t.name}</div>
                  <span class="status-pill status-open">${t.category}</span>
                </div>
                <div style="font-size:0.82rem;color:var(--text-muted);margin-bottom:0.5rem"><strong>Subject:</strong> ${t.subject}</div>
                <div style="font-size:0.78rem;color:#64748b;margin-bottom:1rem">${t.preview_text || 'No preview snippet'}</div>
              </div>
              <div style="display:flex;gap:0.5rem">
                <button class="btn btn-sm btn-ghost" onclick="previewTemplateHtml(${t.id}, '${escape(t.name)}', '${escape(t.html_content)}')">👁️ Preview</button>
                <button class="btn btn-sm btn-ghost" onclick="openTestEmailModal('${escape(t.subject)}', '${escape(t.html_content)}')">⚡ Test Send</button>
              </div>
            </div>
          `).join('')}
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading templates: ${err.message}</div>`;
  }
}

function previewTemplateHtml(id, name, escapedHtml) {
  const html = unescape(escapedHtml);
  const modalHtml = `
    <div style="display:flex;justify-content:space-between;margin-bottom:1rem">
      <div style="display:flex;gap:0.5rem">
        <button class="btn btn-sm" onclick="document.getElementById('previewIframe').style.width='100%'">🖥️ Desktop</button>
        <button class="btn btn-sm btn-ghost" onclick="document.getElementById('previewIframe').style.width='375px'">📱 Mobile</button>
      </div>
    </div>
    <div style="display:flex;justify-content:center;background:#000;padding:1rem;border-radius:8px">
      <iframe id="previewIframe" style="width:100%;height:450px;border:0;background:#fff;border-radius:6px" srcdoc="${escape(html)}"></iframe>
    </div>
  `;
  openModal(`Email Preview: ${unescape(name)}`, modalHtml, true);
}

function openTestEmailModal(escapedSubject, escapedHtml) {
  const subject = unescape(escapedSubject);
  const htmlContent = unescape(escapedHtml);

  const html = `
    <form onsubmit="handleSendTestEmail(event)">
      <div class="form-group">
        <label>Recipient Test Email</label>
        <input type="email" id="testEmailTo" class="form-control" required placeholder="your.email@example.com">
      </div>
      <div class="form-group">
        <label>Subject</label>
        <input type="text" id="testEmailSubject" class="form-control" value="${subject}">
      </div>
      <input type="hidden" id="testEmailHtml" value="${escape(htmlContent)}">
      <button type="submit" class="btn" style="width:100%;padding:0.75rem;margin-top:0.5rem">Send Test Dispatch</button>
    </form>
  `;
  openModal('Send Test Email', html);
}

async function handleSendTestEmail(e) {
  e.preventDefault();
  const to = document.getElementById('testEmailTo').value;
  const subject = document.getElementById('testEmailSubject').value;
  const html_content = unescape(document.getElementById('testEmailHtml').value);

  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/test-email`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ to, subject, html_content }),
    });
    const data = await res.json();
    if (res.ok) {
      alert(`Test email sent successfully to ${to}.`);
      closeModal();
    } else {
      alert(data.message || 'Dispatch failed.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

function openCreateTemplateModal() {
  const html = `
    <form onsubmit="handleCreateTemplate(event)">
      <div class="form-group">
        <label>Template Name</label>
        <input type="text" id="tplName" class="form-control" required placeholder="Product Launch 2.0">
      </div>
      <div class="form-group">
        <label>Category</label>
        <select id="tplCategory" class="form-control">
          <option value="marketing">Marketing Promotion</option>
          <option value="onboarding">User Onboarding</option>
          <option value="retention">Customer Retention</option>
          <option value="announcement">Feature Announcement</option>
        </select>
      </div>
      <div class="form-group">
        <label>Email Subject</label>
        <input type="text" id="tplSubject" class="form-control" required placeholder="Supercharge your video workflow">
      </div>
      <div class="form-group">
        <label>Preview Snippet</label>
        <input type="text" id="tplPreview" class="form-control" placeholder="Quick preview snippet">
      </div>
      <div class="form-group">
        <label>Email HTML Body</label>
        <textarea id="tplHtml" class="form-control" rows="8" placeholder="Enter responsive HTML markup..."><div style="padding:20px;background:#162035;color:#fff;font-family:sans-serif;border-radius:8px"><h2>Hello @{{name}},</h2><p>Experience the latest in AI-assisted video editing.</p><a href="https://api.solidschooldigitals.xyz/studio" style="background:#8B5CF6;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none;display:inline-block">Open Studio</a></div></textarea>
      </div>
      <button type="submit" class="btn" style="width:100%;padding:0.75rem;margin-top:0.5rem">Save Template</button>
    </form>
  `;
  openModal('Create Visual Email Template', html, true);
}

async function handleCreateTemplate(e) {
  e.preventDefault();
  const name = document.getElementById('tplName').value;
  const category = document.getElementById('tplCategory').value;
  const subject = document.getElementById('tplSubject').value;
  const preview_text = document.getElementById('tplPreview').value;
  const html_content = document.getElementById('tplHtml').value;

  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/templates`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ name, category, subject, preview_text, html_content }),
    });
    if (res.ok) {
      closeModal();
      refreshCurrentSection();
    } else {
      alert('Failed to save template.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

// Module 14: Campaigns
async function renderCrmCampaigns(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/campaigns`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const data = await res.json();
    const campaigns = data.data || [];

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">📢 Marketing Campaigns & Governance (${data.total || campaigns.length})</div>
          <button class="btn btn-sm" onclick="switchSection('crm-generator')">+ New AI Campaign</button>
        </div>
        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Campaign</th>
                <th>Subject</th>
                <th>Status</th>
                <th>Recipients</th>
                <th>Created</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              ${campaigns.length === 0 ? '<tr><td colspan="6" style="text-align:center;color:var(--text-muted)">No marketing campaigns created yet.</td></tr>' : campaigns.map(c => `
                <tr>
                  <td><strong>${c.name}</strong></td>
                  <td>${c.subject}</td>
                  <td><span class="status-pill status-${c.status}">${c.status.toUpperCase()}</span></td>
                  <td>${c.recipient_count || 'Pending Target'}</td>
                  <td>${new Date(c.created_at).toLocaleDateString()}</td>
                  <td>
                    <div style="display:flex;gap:0.4rem">
                      ${c.status === 'pending_approval' ? `
                        <button class="btn btn-sm btn-success" onclick="approveCampaign(${c.id})">✅ Approve</button>
                      ` : ''}
                      ${c.status === 'approved' ? `
                        <button class="btn btn-sm" onclick="launchCampaign(${c.id}, '${c.name}')">🚀 Send Now</button>
                      ` : ''}
                      ${c.status === 'sent' ? `
                        <span style="font-size:0.75rem;color:var(--success)">✅ Sent</span>
                      ` : ''}
                    </div>
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading campaigns: ${err.message}</div>`;
  }
}

async function approveCampaign(id) {
  if (!confirm('Approve this major marketing campaign for broadcast?')) return;
  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/campaigns/${id}/approve`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const data = await res.json();
    if (res.ok) {
      alert('Campaign approved successfully.');
      refreshCurrentSection();
    } else {
      alert(data.message || 'Approval failed.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

async function launchCampaign(id, name) {
  if (!confirm(`Launch campaign "${name}" now? This will dispatch emails to all non-suppressed contacts in target segments.`)) return;

  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/campaigns/${id}/send`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const data = await res.json();
    if (res.ok) {
      alert(data.message);
      refreshCurrentSection();
    } else {
      alert(data.message || 'Dispatch failed.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

// Module 15: Hybrid Automations
async function renderCrmAutomations(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/automations`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const automations = await res.json();

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">⚡ Hybrid AI Marketing Automations (${automations.length})</div>
        </div>
        <p style="font-size:0.82rem;color:var(--text-muted);margin-bottom:1.25rem">
          In Hybrid mode, routine event-driven triggers (welcome emails, first edit milestones, renewal reminders) execute automatically, while major promotional campaigns strictly require human administrator approval.
        </p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:1.25rem">
          ${automations.map(a => `
            <div style="background:rgba(0,0,0,0.25);border:1px solid var(--border);border-radius:10px;padding:1.25rem;display:flex;flex-direction:column;justify-content:space-between">
              <div>
                <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:0.5rem">
                  <div style="font-weight:700;font-size:1.05rem">${a.name}</div>
                  <span class="status-pill status-${a.is_active ? 'active' : 'cancelled'}">${a.is_active ? 'Active' : 'Paused'}</span>
                </div>
                <div style="font-size:0.78rem;color:var(--accent-light);font-family:'JetBrains Mono',monospace;margin-bottom:0.75rem">Trigger: ${a.trigger_type}</div>
                <div style="font-size:0.75rem;color:#64748b">Routine execution: ${a.is_routine ? 'Automatic Allowed' : 'Approval Required'}</div>
              </div>
              <div style="margin-top:1.25rem">
                <button class="btn btn-sm ${a.is_active ? 'btn-ghost' : 'btn-success'}" onclick="toggleAutomation(${a.id})">
                  ${a.is_active ? '⏸️ Pause Workflow' : '▶️ Activate Workflow'}
                </button>
              </div>
            </div>
          `).join('')}
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading automations: ${err.message}</div>`;
  }
}

async function toggleAutomation(id) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/automations/${id}/toggle`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    if (res.ok) refreshCurrentSection();
    else alert('Failed to toggle workflow.');
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

// Module 16: Analytics & Suppression List
async function renderCrmAnalytics(el) {
  try {
    const [analyticsRes, supRes] = await Promise.all([
      fetch(`${API_BASE}/api/admin/crm/analytics`, { headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' } }),
      fetch(`${API_BASE}/api/admin/crm/suppressions`, { headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' } }),
    ]);

    const data = await analyticsRes.json();
    const supData = await supRes.json();
    const ov = data.overview || {};
    const suppressions = supData.data || [];

    el.innerHTML = `
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Total Recipients Dispatched</div>
          <div class="stat-value">${ov.total_recipients || 0}</div>
          <div class="stat-sub">Across ${ov.campaigns_sent || 0} sent campaigns</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Delivery Rate</div>
          <div class="stat-value" style="color:var(--success)">${ov.delivery_rate_percent || 100}%</div>
          <div class="stat-sub">${ov.bounces || 0} bounces recorded</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Engagement (Open / Click)</div>
          <div class="stat-value" style="color:var(--accent-light)">${ov.open_rate_percent || 0}% / ${ov.click_rate_percent || 0}%</div>
          <div class="stat-sub">Tracked interaction metrics</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Attributed Signups</div>
          <div class="stat-value" style="color:var(--info)">${ov.converted_leads || 0}</div>
          <div class="stat-sub">Leads converted to active users</div>
        </div>
      </div>

      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">🛡️ Central Suppression List (${supData.total || suppressions.length})</div>
          <button class="btn btn-sm btn-danger" onclick="openAddSuppressionModal()">+ Add Email to Suppression</button>
        </div>
        <p style="font-size:0.8rem;color:var(--text-muted);margin-bottom:1rem">
          Emails on this list are permanently excluded from marketing campaigns to ensure CAN-SPAM and GDPR compliance.
        </p>
        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Email</th>
                <th>Reason</th>
                <th>Date Added</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              ${suppressions.length === 0 ? '<tr><td colspan="4" style="text-align:center;color:var(--text-muted)">Suppression list is clean (no unsubscribes or bounces).</td></tr>' : suppressions.map(s => `
                <tr>
                  <td><strong>${s.email}</strong></td>
                  <td><span class="status-pill status-cancelled">${s.reason}</span></td>
                  <td>${new Date(s.created_at).toLocaleDateString()}</td>
                  <td>
                    <button class="btn btn-sm btn-ghost" onclick="removeSuppression(${s.id}, '${s.email}')">Remove</button>
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading analytics: ${err.message}</div>`;
  }
}

function openAddSuppressionModal() {
  const html = `
    <form onsubmit="handleAddSuppression(event)">
      <div class="form-group">
        <label>Email to Suppress</label>
        <input type="email" id="suppressEmail" class="form-control" required placeholder="user@example.com">
      </div>
      <div class="form-group">
        <label>Reason</label>
        <select id="suppressReason" class="form-control">
          <option value="unsubscribe">User Unsubscribed</option>
          <option value="bounce">Hard Bounce</option>
          <option value="complaint">Spam Complaint</option>
          <option value="manual">Manual Administrative Action</option>
        </select>
      </div>
      <button type="submit" class="btn btn-danger" style="width:100%;padding:0.75rem;margin-top:0.5rem">Add to Suppression List</button>
    </form>
  `;
  openModal('Add Email to Suppression List', html);
}

async function handleAddSuppression(e) {
  e.preventDefault();
  const email = document.getElementById('suppressEmail').value;
  const reason = document.getElementById('suppressReason').value;

  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/suppressions`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ email, reason }),
    });
    if (res.ok) {
      closeModal();
      refreshCurrentSection();
    } else {
      alert('Failed to add suppression.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

async function removeSuppression(id, email) {
  if (!confirm(`Remove ${email} from suppression list?`)) return;
  try {
    const res = await fetch(`${API_BASE}/api/admin/crm/suppressions/${id}/delete`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    if (res.ok) refreshCurrentSection();
    else alert('Failed to remove.');
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

// Module 17: Email Service Settings
async function renderEmailSettings(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/settings/email`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const cfg = await res.json();

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">📧 Email Delivery Service (SMTP)</div>
        </div>
        <form onsubmit="saveEmailSettings(event)">
          <div class="form-grid">
            <div class="form-group">
              <label>SMTP Host</label>
              <input type="text" id="smtpHost" class="form-control" value="${cfg.host || ''}" placeholder="smtp.mailgun.org">
            </div>
            <div class="form-group">
              <label>SMTP Port</label>
              <input type="number" id="smtpPort" class="form-control" value="${cfg.port || 587}">
            </div>
            <div class="form-group">
              <label>Encryption</label>
              <select id="smtpEnc" class="form-control">
                <option value="tls" ${cfg.encryption === 'tls' ? 'selected' : ''}>TLS (Recommended)</option>
                <option value="ssl" ${cfg.encryption === 'ssl' ? 'selected' : ''}>SSL</option>
                <option value="none" ${cfg.encryption === 'none' ? 'selected' : ''}>None</option>
              </select>
            </div>
            <div class="form-group">
              <label>Sender Email (From)</label>
              <input type="email" id="smtpFromEmail" class="form-control" value="${cfg.from_email || 'noreply@vedit.ai'}">
            </div>
            <div class="form-group">
              <label>Sender Name</label>
              <input type="text" id="smtpFromName" class="form-control" value="${cfg.from_name || 'Vedit AI Studio'}">
            </div>
            <div class="form-group">
              <label>SMTP Username</label>
              <input type="text" id="smtpUser" class="form-control" value="${cfg.user || ''}">
            </div>
            <div class="form-group">
              <label>SMTP Password (Encrypted at rest)</label>
              <input type="password" id="smtpPass" class="form-control" placeholder="${cfg.masked_pass || 'Enter new password'}">
            </div>
          </div>
          <div style="display:flex;gap:0.75rem;margin-top:1rem">
            <button type="submit" class="btn">💾 Save Email Settings</button>
            <button type="button" class="btn btn-ghost" onclick="openTestEmailModal('Vedit SMTP Test', '<p>Test email verification from Vedit Developer Control Centre.</p>')">⚡ Send Test Dispatch</button>
          </div>
        </form>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading email settings: ${err.message}</div>`;
  }
}

async function saveEmailSettings(e) {
  e.preventDefault();
  const host = document.getElementById('smtpHost').value;
  const port = document.getElementById('smtpPort').value;
  const encryption = document.getElementById('smtpEnc').value;
  const from_email = document.getElementById('smtpFromEmail').value;
  const from_name = document.getElementById('smtpFromName').value;
  const user = document.getElementById('smtpUser').value;
  const pass = document.getElementById('smtpPass').value;

  try {
    const res = await fetch(`${API_BASE}/api/admin/settings/email`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ host, port, encryption, from_email, from_name, user, pass: pass || undefined }),
    });
    if (res.ok) {
      alert('Email settings saved securely.');
      refreshCurrentSection();
    } else {
      alert('Failed to save settings.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

// Module 18: System Health
async function renderSystemHealth(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/monitoring/health`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const h = await res.json();
    const db = h.database || {};
    const ai = h.ai_engine || {};
    const pay = h.paystack || {};
    const mail = h.email_service || {};
    const q = h.video_pipeline || {};
    const rt = h.runtime || {};

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">🩺 System Health & Live Diagnostics</div>
          <button class="btn btn-sm btn-ghost" onclick="refreshCurrentSection()">⚡ Re-run Diagnostic</button>
        </div>
        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-label">Overall Status</div>
            <div class="stat-value" style="color:${h.status === 'healthy' ? 'var(--success)' : 'var(--warning)'}">${h.status.toUpperCase()}</div>
            <div class="stat-sub">Verified at ${new Date(h.server_time).toLocaleTimeString()}</div>
          </div>
          <div class="stat-card">
            <div class="stat-label">Database Connection</div>
            <div class="stat-value" style="color:var(--success)">${db.status.toUpperCase()}</div>
            <div class="stat-sub">Latency: ${db.latency_ms} ms · Driver: ${db.driver}</div>
          </div>
          <div class="stat-card">
            <div class="stat-label">AI Engine</div>
            <div class="stat-value" style="color:var(--accent-light)">${ai.provider.toUpperCase()}</div>
            <div class="stat-sub">Model: ${ai.model} (${ai.status})</div>
          </div>
          <div class="stat-card">
            <div class="stat-label">Paystack Gateway</div>
            <div class="stat-value">${pay.mode.toUpperCase()}</div>
            <div class="stat-sub">Status: ${pay.status}</div>
          </div>
        </div>

        <div class="panel-card" style="margin-top:1rem;background:rgba(0,0,0,0.2)">
          <div class="panel-card-title" style="margin-bottom:1rem">🎬 Video Processing Pipeline</div>
          <div style="display:flex;gap:2rem;flex-wrap:wrap">
            <div><span style="color:var(--text-muted)">Pending:</span> <strong>${q.pending}</strong></div>
            <div><span style="color:var(--text-muted)">Processing:</span> <strong>${q.processing}</strong></div>
            <div><span style="color:var(--text-muted)">Completed:</span> <strong style="color:var(--success)">${q.completed}</strong></div>
            <div><span style="color:var(--text-muted)">Failed:</span> <strong style="color:var(--danger)">${q.failed}</strong></div>
          </div>
        </div>

        <div class="panel-card" style="margin-top:1rem;background:rgba(0,0,0,0.2)">
          <div class="panel-card-title" style="margin-bottom:1rem">🖥️ Server Runtime Specs</div>
          <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:1rem;font-size:0.85rem">
            <div><span style="color:var(--text-muted)">PHP Version:</span> <strong>${rt.php_version}</strong></div>
            <div><span style="color:var(--text-muted)">Memory Usage:</span> <strong>${rt.memory_usage}</strong> (Limit: ${rt.memory_limit})</div>
            <div><span style="color:var(--text-muted)">Upload Max:</span> <strong>${rt.upload_max_filesize}</strong></div>
            <div><span style="color:var(--text-muted)">Post Max:</span> <strong>${rt.post_max_size}</strong></div>
          </div>
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error running diagnostics: ${err.message}</div>`;
  }
}

// Module 19: Audit Logs
async function renderAuditLogs(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/audit-logs`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const data = await res.json();
    const logs = data.data || [];

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">🛡️ Administrative Security Audit Trail (${data.total || logs.length})</div>
        </div>
        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Admin</th>
                <th>Action</th>
                <th>Resource</th>
                <th>Details</th>
                <th>IP Address</th>
                <th>Timestamp</th>
              </tr>
            </thead>
            <tbody>
              ${logs.length === 0 ? '<tr><td colspan="6" style="text-align:center;color:var(--text-muted)">No audit records found.</td></tr>' : logs.map(l => `
                <tr>
                  <td><strong>${l.admin?.name || l.admin?.email || 'System'}</strong></td>
                  <td><span class="status-pill status-open" style="font-family:'JetBrains Mono',monospace">${l.action}</span></td>
                  <td>${l.resource_type || '—'} #${l.resource_id || ''}</td>
                  <td style="max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:0.75rem;color:var(--text-muted)" title="${escape(JSON.stringify(l.details))}">
                    ${l.details ? JSON.stringify(l.details) : '—'}
                  </td>
                  <td style="font-family:'JetBrains Mono',monospace;font-size:0.75rem">${l.ip_address || '—'}</td>
                  <td>${new Date(l.created_at).toLocaleString()}</td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading audit logs: ${err.message}</div>`;
  }
}

// Module 20: Administrator Team
async function renderAdminUsers(el) {
  try {
    const res = await fetch(`${API_BASE}/api/admin/administrators`, {
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    const admins = await res.json();

    el.innerHTML = `
      <div class="panel-card">
        <div class="panel-card-header">
          <div class="panel-card-title">👥 Administrator Team & RBAC (${admins.length})</div>
          <button class="btn btn-sm" onclick="openCreateAdminModal()">+ Add Administrator</button>
        </div>
        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Last Login</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              ${admins.map(a => `
                <tr>
                  <td>#${a.id}</td>
                  <td style="font-weight:700">${a.name}</td>
                  <td>${a.email}</td>
                  <td><span class="status-pill status-${a.role}">${a.role.replace('_', ' ').toUpperCase()}</span></td>
                  <td><span class="status-pill status-${a.status}">${a.status}</span></td>
                  <td>${a.last_login_at ? new Date(a.last_login_at).toLocaleString() : 'Never'}</td>
                  <td>
                    ${a.id !== 1 ? `
                      <button class="btn btn-sm btn-ghost" onclick="openEditAdminModal(${a.id}, '${a.name}', '${a.role}', '${a.status}')">Edit</button>
                      <button class="btn btn-sm btn-danger" onclick="deleteAdmin(${a.id}, '${a.name}')">Delete</button>
                    ` : '<span style="font-size:0.75rem;color:var(--accent-light)">Primary Super Admin</span>'}
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    `;
  } catch (err) {
    el.innerHTML = `<div style="color:var(--danger)">Error loading administrators: ${err.message}</div>`;
  }
}

function openCreateAdminModal() {
  const html = `
    <form onsubmit="handleCreateAdmin(event)">
      <div class="form-group">
        <label>Full Name</label>
        <input type="text" id="newAdminName" class="form-control" required placeholder="Jane Doe">
      </div>
      <div class="form-group">
        <label>Work Email</label>
        <input type="email" id="newAdminEmail" class="form-control" required placeholder="jane@vedit.ai">
      </div>
      <div class="form-group">
        <label>Role</label>
        <select id="newAdminRole" class="form-control">
          <option value="admin">Administrator (Standard)</option>
          <option value="billing_manager">Billing Manager</option>
          <option value="marketing_manager">Marketing Manager</option>
          <option value="support">Support Specialist</option>
          <option value="super_admin">Super Administrator</option>
        </select>
      </div>
      <div class="form-group">
        <label>Password (Min 8 characters)</label>
        <input type="password" id="newAdminPass" class="form-control" required minlength="8">
      </div>
      <button type="submit" class="btn" style="width:100%;padding:0.75rem;margin-top:0.5rem">Create Administrator</button>
    </form>
  `;
  openModal('Add Administrator Account', html);
}

async function handleCreateAdmin(e) {
  e.preventDefault();
  const name = document.getElementById('newAdminName').value;
  const email = document.getElementById('newAdminEmail').value;
  const role = document.getElementById('newAdminRole').value;
  const password = document.getElementById('newAdminPass').value;

  try {
    const res = await fetch(`${API_BASE}/api/admin/administrators`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ name, email, role, password }),
    });
    const data = await res.json();
    if (res.ok) {
      closeModal();
      refreshCurrentSection();
    } else {
      alert(data.message || 'Creation failed.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

function openEditAdminModal(id, name, role, status) {
  const html = `
    <form onsubmit="handleUpdateAdmin(event, ${id})">
      <div class="form-group">
        <label>Name</label>
        <input type="text" id="editAdminName" class="form-control" value="${name}">
      </div>
      <div class="form-group">
        <label>Role</label>
        <select id="editAdminRole" class="form-control">
          <option value="admin" ${role === 'admin' ? 'selected' : ''}>Administrator</option>
          <option value="billing_manager" ${role === 'billing_manager' ? 'selected' : ''}>Billing Manager</option>
          <option value="marketing_manager" ${role === 'marketing_manager' ? 'selected' : ''}>Marketing Manager</option>
          <option value="support" ${role === 'support' ? 'selected' : ''}>Support</option>
          <option value="super_admin" ${role === 'super_admin' ? 'selected' : ''}>Super Administrator</option>
        </select>
      </div>
      <div class="form-group">
        <label>Status</label>
        <select id="editAdminStatus" class="form-control">
          <option value="active" ${status === 'active' ? 'selected' : ''}>Active</option>
          <option value="suspended" ${status === 'suspended' ? 'selected' : ''}>Suspended</option>
        </select>
      </div>
      <div class="form-group">
        <label>Reset Password (Leave blank to keep unchanged)</label>
        <input type="password" id="editAdminPass" class="form-control" placeholder="New password">
      </div>
      <button type="submit" class="btn" style="width:100%;padding:0.75rem;margin-top:0.5rem">Save Changes</button>
    </form>
  `;
  openModal('Edit Administrator', html);
}

async function handleUpdateAdmin(e, id) {
  e.preventDefault();
  const name = document.getElementById('editAdminName').value;
  const role = document.getElementById('editAdminRole').value;
  const status = document.getElementById('editAdminStatus').value;
  const password = document.getElementById('editAdminPass').value;

  try {
    const res = await fetch(`${API_BASE}/api/admin/administrators/${id}`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ name, role, status, password: password || undefined }),
    });
    if (res.ok) {
      closeModal();
      refreshCurrentSection();
    } else {
      alert('Update failed.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

async function deleteAdmin(id, name) {
  if (!confirm(`Permanently remove administrator "${name}"?`)) return;
  try {
    const res = await fetch(`${API_BASE}/api/admin/administrators/${id}/delete`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${adminToken}`, 'Accept': 'application/json' },
    });
    if (res.ok) refreshCurrentSection();
    else alert('Deletion failed.');
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

// ---------------- 4. Bootstrap on Load ----------------
window.addEventListener('DOMContentLoaded', checkAdminAuth);
</script>
@include('partials.pwa-runtime')
@include('partials.developer-rewarded-ads')
</body>
</html>
