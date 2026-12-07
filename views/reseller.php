<?php
declare(strict_types=1);
$resellerTitle = 'PakFlow Reseller Portal';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0" />
  <title><?= htmlspecialchars($resellerTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="icon" type="image/png" href="/logo.png" />
  <style>
    :root {
      --bg: #07070f;
      --bg2: #0d0e1a;
      --card: rgba(17, 19, 34, 0.88);
      --card-solid: #121424;
      --border: rgba(148, 163, 184, 0.16);
      --border-hi: rgba(139, 92, 246, 0.45);
      --text: #f1f5f9;
      --muted: #94a3b8;
      --primary: #7c3aed;
      --primary-hi: #8b5cf6;
      --emerald: #10b981;
      --amber: #f59e0b;
      --rose: #ef4444;
      --cyan: #06b6d4;
      --mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      --radius: 14px;
    }
    * { box-sizing: border-box; }
    html, body {
      margin: 0; padding: 0; min-height: 100%;
      background: radial-gradient(circle at 12% 0%, rgba(124, 58, 237, 0.16), transparent 42%),
                  radial-gradient(circle at 90% 10%, rgba(16, 185, 129, 0.10), transparent 38%),
                  var(--bg);
      color: var(--text);
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, Roboto, sans-serif;
      -webkit-font-smoothing: antialiased;
    }
    .hidden { display: none !important; }
    a { color: #a78bfa; text-decoration: none; }
    a:hover { text-decoration: underline; }

    /* Login View */
    .login-wrap {
      min-height: 100vh; display: flex; align-items: center; justify-content: center;
      padding: 20px;
    }
    .login-card {
      width: 100%; max-width: 420px; background: var(--card);
      border: 1px solid var(--border); border-radius: 20px; padding: 28px 24px;
      box-shadow: 0 24px 64px rgba(0, 0, 0, 0.55);
      backdrop-filter: blur(18px);
    }
    .brand-row { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; }
    .brand-row img { width: 40px; height: 40px; border-radius: 11px; object-fit: cover; }
    .brand-row h1 { margin: 0; font-size: 19px; font-weight: 800; letter-spacing: -0.02em; }
    .brand-row p { margin: 2px 0 0; font-size: 12.5px; color: var(--muted); }

    /* Shell */
    .topbar {
      position: sticky; top: 0; z-index: 40;
      background: rgba(9, 10, 20, 0.92); backdrop-filter: blur(16px);
      border-bottom: 1px solid var(--border);
      padding: 10px 16px;
      display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
    }
    .topbar-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .topbar-left img { width: 32px; height: 32px; border-radius: 9px; flex-shrink: 0; }
    .topbar-title { font-size: 15px; font-weight: 800; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .topbar-sub { font-size: 11.5px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .topbar-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

    .container { max-width: 1280px; margin: 0 auto; padding: 16px; }

    /* Nav Tabs */
    .nav-tabs {
      display: flex; gap: 6px; overflow-x: auto; padding-bottom: 4px; margin-bottom: 16px;
      scrollbar-width: none;
    }
    .nav-tabs::-webkit-scrollbar { display: none; }
    .nav-tab {
      flex-shrink: 0; padding: 9px 15px; border-radius: 10px;
      background: rgba(255, 255, 255, 0.04); border: 1px solid var(--border);
      color: var(--muted); font-size: 13px; font-weight: 700; cursor: pointer;
      transition: all .15s ease;
    }
    .nav-tab:hover { color: var(--text); border-color: rgba(148, 163, 184, 0.35); }
    .nav-tab.active {
      background: linear-gradient(135deg, #7c3aed, #6366f1); color: #fff;
      border-color: transparent; box-shadow: 0 6px 18px rgba(124, 58, 237, 0.35);
    }

    /* Cards & Grids */
    .card {
      background: var(--card); border: 1px solid var(--border); border-radius: var(--radius);
      padding: 16px; margin-bottom: 16px; backdrop-filter: blur(12px);
    }
    .card-head {
      display: flex; align-items: flex-start; justify-content: space-between;
      gap: 12px; flex-wrap: wrap; margin-bottom: 14px;
    }
    .card-title { margin: 0; font-size: 15.5px; font-weight: 800; }
    .card-desc { margin: 3px 0 0; font-size: 12.5px; color: var(--muted); }

    .kpi-grid {
      display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px;
    }
    .kpi-card {
      background: var(--card); border: 1px solid var(--border); border-radius: var(--radius);
      padding: 14px 15px; display: flex; flex-direction: column; gap: 4px;
    }
    .kpi-card.wallet-hi {
      border-color: rgba(16, 185, 129, 0.42);
      background: linear-gradient(135deg, rgba(16, 185, 129, 0.13), rgba(17, 19, 34, 0.92));
    }
    .kpi-label { font-size: 11.5px; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; }
    .kpi-val { font-size: 22px; font-weight: 800; font-family: var(--mono); letter-spacing: -0.02em; }
    .kpi-sub { font-size: 11.5px; color: var(--muted); }

    .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }

    /* Form Controls */
    .field { margin-bottom: 12px; }
    .field label { display: block; font-size: 12px; font-weight: 700; color: #cbd5e1; margin-bottom: 5px; }
    .input, .select, .textarea {
      width: 100%; background: rgba(7, 8, 18, 0.85); color: var(--text);
      border: 1px solid var(--border); border-radius: 10px;
      padding: 10px 12px; font-size: 13.5px; font-family: inherit;
      outline: none; transition: border-color .15s;
    }
    .input:focus, .select:focus, .textarea:focus { border-color: var(--primary-hi); }
    .textarea { resize: vertical; min-height: 110px; font-family: var(--mono); font-size: 12.5px; line-height: 1.5; }

    /* Buttons */
    .btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 6px;
      border-radius: 10px; border: 1px solid transparent; padding: 9px 14px;
      font-size: 13px; font-weight: 700; cursor: pointer; font-family: inherit;
      transition: transform .08s, opacity .15s, background .15s;
      white-space: nowrap;
    }
    .btn:active { transform: scale(0.98); }
    .btn:disabled { opacity: 0.55; cursor: not-allowed; }
    .btn-primary { background: linear-gradient(135deg, #7c3aed, #6366f1); color: #fff; box-shadow: 0 6px 16px rgba(124, 58, 237, 0.3); }
    .btn-emerald { background: linear-gradient(135deg, #059669, #10b981); color: #fff; box-shadow: 0 6px 16px rgba(16, 185, 129, 0.28); }
    .btn-amber { background: rgba(245, 158, 11, 0.16); color: #fbbf24; border-color: rgba(245, 158, 11, 0.4); }
    .btn-danger { background: rgba(239, 68, 68, 0.15); color: #fca5a5; border-color: rgba(239, 68, 68, 0.35); }
    .btn-ghost { background: rgba(255, 255, 255, 0.05); color: var(--text); border-color: var(--border); }
    .btn-ghost:hover { background: rgba(255, 255, 255, 0.1); }
    .btn-sm { padding: 6px 10px; font-size: 12px; border-radius: 8px; }
    .btn-xs { padding: 4px 8px; font-size: 11.5px; border-radius: 7px; }
    .btn-block { width: 100%; }

    /* Chips & Badges */
    .chips { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 6px; }
    .chip {
      padding: 5px 10px; border-radius: 8px; font-size: 12px; font-weight: 700;
      background: rgba(255, 255, 255, 0.05); border: 1px solid var(--border);
      color: var(--text); cursor: pointer;
    }
    .chip:hover, .chip.active {
      background: rgba(124, 58, 237, 0.22); border-color: var(--primary-hi); color: #ddd6fe;
    }
    .badge {
      display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px;
      border-radius: 999px; font-size: 11px; font-weight: 700; white-space: nowrap;
    }
    .badge-emerald { background: rgba(16, 185, 129, 0.16); color: #6ee7b7; border: 1px solid rgba(16, 185, 129, 0.38); }
    .badge-purple { background: rgba(139, 92, 246, 0.18); color: #ddd6fe; border: 1px solid rgba(139, 92, 246, 0.4); }
    .badge-amber { background: rgba(245, 158, 11, 0.16); color: #fcd34d; border: 1px solid rgba(245, 158, 11, 0.38); }
    .badge-rose { background: rgba(239, 68, 68, 0.16); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.38); }
    .badge-muted { background: rgba(148, 163, 184, 0.14); color: #cbd5e1; border: 1px solid rgba(148, 163, 184, 0.25); }

    /* Broadcast Banner */
    .notice-banner {
      padding: 12px 15px; border-radius: 12px; margin-bottom: 16px;
      background: linear-gradient(135deg, rgba(124, 58, 237, 0.18), rgba(6, 182, 212, 0.10));
      border: 1px solid rgba(139, 92, 246, 0.38);
      font-size: 13px; line-height: 1.5;
    }

    /* Tables */
    .table-wrap { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    table { width: 100%; border-collapse: collapse; min-width: 680px; }
    th, td { text-align: left; padding: 10px 10px; border-bottom: 1px solid rgba(148, 163, 184, 0.12); font-size: 12.8px; vertical-align: middle; }
    th { font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); font-weight: 700; }
    .mono { font-family: var(--mono); }
    .actions-row { display: flex; gap: 5px; flex-wrap: wrap; }

    /* Bulk Output Preview */
    .bulk-preview {
      background: #060711; border: 1px solid rgba(16, 185, 129, 0.38); border-radius: 12px;
      padding: 14px; font-family: var(--mono); font-size: 12.5px; line-height: 1.65;
      white-space: pre-wrap; word-break: break-all; max-height: 360px; overflow-y: auto;
      color: #e2e8f0;
    }

    /* Checkbox Row */
    .check-row {
      display: flex; align-items: center; gap: 10px; padding: 10px 12px;
      border-radius: 10px; background: rgba(255, 255, 255, 0.03);
      border: 1px solid var(--border); cursor: pointer; font-size: 13px;
    }
    .check-row input[type="checkbox"] { width: 17px; height: 17px; accent-color: var(--primary-hi); flex-shrink: 0; }

    /* Modal */
    .modal-backdrop {
      position: fixed; inset: 0; z-index: 90; background: rgba(0, 0, 0, 0.72);
      display: flex; align-items: center; justify-content: center; padding: 16px;
      backdrop-filter: blur(6px);
    }
    .modal-box {
      width: 100%; max-width: 480px; max-height: 92vh; overflow-y: auto;
      background: var(--card-solid); border: 1px solid var(--border-hi);
      border-radius: 16px; padding: 20px; box-shadow: 0 24px 64px rgba(0, 0, 0, 0.65);
    }
    .modal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
    .modal-head h3 { margin: 0; font-size: 16px; font-weight: 800; }

    /* Toast */
    .toast {
      position: fixed; top: 14px; left: 50%; transform: translateX(-50%);
      z-index: 200; padding: 10px 16px; border-radius: 11px;
      font-size: 13px; font-weight: 700; background: #14172b;
      border: 1px solid rgba(16, 185, 129, 0.55); color: #6ee7b7;
      box-shadow: 0 12px 32px rgba(0, 0, 0, 0.6); max-width: 92vw; text-align: center;
    }
    .toast.error { border-color: rgba(239, 68, 68, 0.65); color: #fca5a5; }

    .err-box {
      padding: 10px 12px; border-radius: 10px; background: rgba(239, 68, 68, 0.14);
      border: 1px solid rgba(239, 68, 68, 0.4); color: #fca5a5; font-size: 12.5px;
      margin-bottom: 12px;
    }

    /* Responsive Breakpoints */
    @media (max-width: 960px) {
      .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
      .container { padding: 12px; }
      .topbar { padding: 10px 12px; }
      .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
      .kpi-card { padding: 11px 12px; }
      .kpi-val { font-size: 17px; }
      .grid-2, .grid-3 { grid-template-columns: 1fr; }
      .card { padding: 13px; }
      .btn { padding: 9px 12px; font-size: 12.5px; }
      .topbar-right { width: 100%; justify-content: space-between; }
    }
  </style>
</head>
<body>
  <div id="toast" class="toast hidden"></div>

  <!-- LOGIN VIEW -->
  <section id="loginView" class="login-wrap">
    <div class="login-card">
      <div class="brand-row">
        <img src="/logo.png" alt="PakFlow" onerror="this.style.display='none'" />
        <div>
          <h1>PakFlow Reseller Portal</h1>
          <p>Sign in to manage users, bulk generate &amp; top-up wallet</p>
        </div>
      </div>
      <div id="loginErr" class="err-box hidden"></div>
      <form id="loginForm">
        <div class="field">
          <label for="loginEmail">Reseller Email</label>
          <input id="loginEmail" class="input" type="email" required placeholder="reseller@example.com" autocomplete="username" />
        </div>
        <div class="field">
          <label for="loginPassword">Password</label>
          <input id="loginPassword" class="input" type="password" required placeholder="••••••••" autocomplete="current-password" />
        </div>
        <button id="loginSubmitBtn" type="submit" class="btn btn-primary btn-block">Sign In to Reseller Panel</button>
      </form>
      <div style="margin-top:14px;text-align:center;font-size:12px;color:var(--muted);">
        <a href="/">← Back to Flow by Pak</a>
      </div>
    </div>
  </section>

  <!-- MAIN PORTAL -->
  <div id="portalView" class="hidden">
    <header class="topbar">
      <div class="topbar-left">
        <img src="/logo.png" alt="PakFlow" onerror="this.style.display='none'" />
        <div style="min-width:0;">
          <div id="topResellerName" class="topbar-title">Reseller Portal</div>
          <div id="topResellerEmail" class="topbar-sub"></div>
        </div>
      </div>
      <div class="topbar-right">
        <span id="topWalletBadge" class="badge badge-emerald">Wallet: Rs. 0</span>
        <span id="topQuotaBadge" class="badge badge-purple">Quota: 0 / 50</span>
        <button id="refreshBtn" type="button" class="btn btn-ghost btn-sm">↻ Refresh</button>
        <button id="logoutBtn" type="button" class="btn btn-danger btn-sm">Sign Out</button>
      </div>
    </header>

    <main class="container">
      <div id="broadcastBox" class="notice-banner hidden"></div>

      <!-- KPI Cards -->
      <div class="kpi-grid">
        <div class="kpi-card wallet-hi">
          <span class="kpi-label">Prepaid Wallet Balance</span>
          <span id="kpiWallet" class="kpi-val" style="color:#34d399;">Rs. 0</span>
          <span class="kpi-sub">Auto-deducts when you add users</span>
        </div>
        <div class="kpi-card">
          <span class="kpi-label">Balance Due</span>
          <span id="kpiDue" class="kpi-val" style="color:#fbbf24;">Rs. 0</span>
          <span id="kpiPaidSub" class="kpi-sub">Paid: Rs. 0</span>
        </div>
        <div class="kpi-card">
          <span class="kpi-label">Users / Quota</span>
          <span id="kpiUsers" class="kpi-val" style="color:#a78bfa;">0 / 50</span>
          <span id="kpiActiveSub" class="kpi-sub">Active: 0 · Expired: 0</span>
        </div>
        <div class="kpi-card">
          <span class="kpi-label">Your Reseller Rates</span>
          <span id="kpiRates" class="kpi-val" style="font-size:17px;color:#38bdf8;">Pro 500 · Max 800</span>
          <span id="kpiCreditsSub" class="kpi-sub">Pro 25k · Max 45k Cr</span>
        </div>
      </div>

      <!-- Tabs -->
      <nav class="nav-tabs" role="tablist">
        <button type="button" class="nav-tab active" data-tab="users">👥 My Users</button>
        <button type="button" class="nav-tab" data-tab="bulk">⚡ Bulk Generate Users</button>
        <button type="button" class="nav-tab" data-tab="wallet">💰 Wallet Top-Up &amp; Payments</button>
        <button type="button" class="nav-tab" data-tab="settings">⚙️ Template &amp; Password</button>
      </nav>

      <!-- TAB 1: USERS -->
      <section id="tab-users" class="tab-pane">
        <div class="card">
          <div class="card-head">
            <div>
              <h2 class="card-title">My Users</h2>
              <p class="card-desc">Create single users, bulk generate accounts, or copy welcome details for clients.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <button id="openAddUserBtn" type="button" class="btn btn-primary btn-sm">+ Add User</button>
              <button id="jumpBulkBtn" type="button" class="btn btn-emerald btn-sm">⚡ Bulk Generate</button>
              <button id="jumpTopupBtn" type="button" class="btn btn-amber btn-sm">💰 Top-Up Wallet</button>
            </div>
          </div>
          <div class="grid-2" style="margin-bottom:12px;">
            <input id="userSearchInput" class="input" type="search" placeholder="Search email, name, or password..." />
            <select id="userPlanFilter" class="select">
              <option value="all">All Plans</option>
              <option value="pro">PRO Plan</option>
              <option value="max">MAX Plan</option>
              <option value="demo">DEMO Plan</option>
            </select>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>User &amp; Password</th>
                  <th>Plan &amp; Credits</th>
                  <th>Expiry</th>
                  <th>Billing</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="usersTableBody">
                <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px;">Loading users...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 2: BULK USER GENERATOR -->
      <section id="tab-bulk" class="tab-pane hidden">
        <div class="card">
          <div class="card-head">
            <div>
              <h2 class="card-title">⚡ Bulk User Generator (Random Email &amp; Password)</h2>
              <p class="card-desc">Generate multiple accounts in 1 click with random unique emails &amp; passwords — copy with clean gaps or download as a .txt file.</p>
            </div>
          </div>

          <div class="grid-3">
            <div class="field">
              <label for="bulkCountInput">How Many Users (1 – 50)</label>
              <input id="bulkCountInput" class="input" type="number" min="1" max="50" value="10" />
              <div class="chips">
                <button type="button" class="chip bulk-qty-chip" data-qty="5">5</button>
                <button type="button" class="chip bulk-qty-chip active" data-qty="10">10</button>
                <button type="button" class="chip bulk-qty-chip" data-qty="15">15</button>
                <button type="button" class="chip bulk-qty-chip" data-qty="20">20</button>
                <button type="button" class="chip bulk-qty-chip" data-qty="30">30</button>
                <button type="button" class="chip bulk-qty-chip" data-qty="50">50</button>
              </div>
            </div>

            <div class="field">
              <label for="bulkPlanSelect">Plan for Generated Users</label>
              <select id="bulkPlanSelect" class="select">
                <option value="pro">PRO Plan</option>
                <option value="max">MAX Plan</option>
                <option value="demo">DEMO (2 Hours Trial)</option>
              </select>
            </div>

            <div class="field" id="bulkDevicesField" style="display:none;">
              <label for="bulkDevicesSelect">Devices Per User</label>
              <select id="bulkDevicesSelect" class="select">
                <option value="1">1 Device (Standard)</option>
                <option value="2">2 Devices (2x Rate)</option>
                <option value="3">3 Devices (3x Rate)</option>
              </select>
            </div>
          </div>

          <div class="grid-2" style="margin-top:4px;">
            <div class="field">
              <label for="bulkPrefixInput">Email Prefix (Optional — e.g. flow, ali, pf)</label>
              <input id="bulkPrefixInput" class="input" type="text" maxlength="14" placeholder="Auto (e.g. pf)" />
            </div>
            <div class="field">
              <label for="bulkDomainInput">Email Domain</label>
              <input id="bulkDomainInput" class="input" type="text" value="gmail.com" placeholder="gmail.com" />
            </div>
          </div>

          <label class="check-row" style="margin-bottom:14px;">
            <input id="bulkRandomCredsCb" type="checkbox" checked />
            <span><strong>Auto-Generate Random Unique Emails &amp; Strong Passwords</strong> (guaranteed unique, ready to share)</span>
          </label>

          <!-- Live Cost & Wallet Preview -->
          <div id="bulkCostPreview" style="padding:12px 14px;border-radius:11px;background:rgba(16,185,129,0.09);border:1px solid rgba(16,185,129,0.3);margin-bottom:14px;font-size:13px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
            <span id="bulkCostText">Estimated Cost: Rs. 5,000</span>
            <span id="bulkWalletAfterText" class="mono" style="color:#6ee7b7;font-weight:700;"></span>
          </div>

          <button id="runBulkGenerateBtn" type="button" class="btn btn-emerald btn-block" style="padding:12px 16px;font-size:14px;">
            ⚡ Generate 10 Random Users Now
          </button>
        </div>

        <!-- Bulk Generated Results -->
        <div id="bulkResultCard" class="card hidden">
          <div class="card-head">
            <div>
              <h3 id="bulkResultTitle" class="card-title">Generated Accounts</h3>
              <p class="card-desc">Clean blank-line gap between every account — copy directly to WhatsApp/Telegram or save as .txt</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <button id="copyBulkFullBtn" type="button" class="btn btn-primary btn-sm">📋 Copy All (With Gaps)</button>
              <button id="copyBulkCompactBtn" type="button" class="btn btn-ghost btn-sm">📋 Copy Email/Pass Only</button>
              <button id="downloadBulkTxtBtn" type="button" class="btn btn-emerald btn-sm">⬇ Download .TXT</button>
            </div>
          </div>
          <pre id="bulkResultPre" class="bulk-preview"></pre>
        </div>
      </section>

      <!-- TAB 3: WALLET TOP-UP & PAYMENTS -->
      <section id="tab-wallet" class="tab-pane hidden">
        <div class="grid-2">
          <div class="card">
            <div class="card-head">
              <div>
                <h2 class="card-title">💰 Top-Up Prepaid Wallet / Submit Payment</h2>
                <p class="card-desc">Add advance balance to your wallet — whenever you add single or bulk users, their cost automatically deducts from your wallet!</p>
              </div>
            </div>
            <form id="paymentForm">
              <div class="field">
                <label for="payTypeSelect">Payment Purpose</label>
                <select id="payTypeSelect" class="select">
                  <option value="topup" selected>💰 Prepaid Wallet Top-Up (Advance Balance)</option>
                  <option value="dues">🧾 Clear Pending Balance Due</option>
                </select>
              </div>
              <div class="field">
                <label for="payAmountInput">Amount (PKR)</label>
                <input id="payAmountInput" class="input" type="number" min="100" step="100" required placeholder="e.g. 10000" />
                <div class="chips">
                  <button type="button" class="chip pay-amt-chip" data-amt="2000">Rs. 2,000</button>
                  <button type="button" class="chip pay-amt-chip" data-amt="5000">Rs. 5,000</button>
                  <button type="button" class="chip pay-amt-chip" data-amt="10000">Rs. 10,000</button>
                  <button type="button" class="chip pay-amt-chip" data-amt="20000">Rs. 20,000</button>
                  <button type="button" class="chip pay-amt-chip" data-amt="50000">Rs. 50,000</button>
                </div>
              </div>
              <div class="field">
                <label for="payNoteInput">Transaction ID / Note (Optional)</label>
                <input id="payNoteInput" class="input" type="text" placeholder="e.g. EasyPaisa / SadaPay / Bank TID..." />
              </div>
              <div class="field">
                <label for="payProofInput">Payment Screenshot (Optional)</label>
                <input id="payProofInput" class="input" type="file" accept="image/*" style="padding:7px;" />
              </div>
              <button id="submitPaymentBtn" type="submit" class="btn btn-emerald btn-block">Submit Top-Up Request</button>
            </form>
          </div>

          <div class="card">
            <div class="card-head">
              <div>
                <h2 class="card-title">🏦 Official Payment Account</h2>
                <p class="card-desc">Transfer your Top-Up or Dues amount here, then submit your request on the left.</p>
              </div>
            </div>
            <div id="bankDetailsBox" style="display:flex;flex-direction:column;gap:10px;font-size:13px;"></div>
          </div>
        </div>

        <div class="card">
          <div class="card-head">
            <div>
              <h3 class="card-title">Payment &amp; Top-Up History</h3>
              <p class="card-desc">Once Admin approves your Top-Up, it is added directly to your Prepaid Wallet Balance.</p>
            </div>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Type</th>
                  <th>Amount</th>
                  <th>Note</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody id="paymentsTableBody">
                <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:20px;">No payments submitted yet.</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 4: TEMPLATE & SETTINGS -->
      <section id="tab-settings" class="tab-pane hidden">
        <div class="grid-2">
          <div class="card">
            <div class="card-head">
              <div>
                <h2 class="card-title">💬 Client Welcome Message Template</h2>
                <p class="card-desc">Customize the message copied when you click "Copy Login" for your clients.</p>
              </div>
            </div>
            <div class="field">
              <label for="tplTextarea">Template (Placeholders: {{site_link}}, {{email}}, {{password}}, {{plan}}, {{days}})</label>
              <textarea id="tplTextarea" class="textarea" rows="8"></textarea>
            </div>
            <button id="saveTplBtn" type="button" class="btn btn-primary">Save Welcome Template</button>
          </div>

          <div class="card">
            <div class="card-head">
              <div>
                <h2 class="card-title">🔐 Change Reseller Password</h2>
                <p class="card-desc">Update your reseller portal login password securely.</p>
              </div>
            </div>
            <form id="changePassForm">
              <div class="field">
                <label for="curPassInput">Current Password</label>
                <input id="curPassInput" class="input" type="password" required />
              </div>
              <div class="field">
                <label for="newPassInput">New Password</label>
                <input id="newPassInput" class="input" type="password" minlength="4" required />
              </div>
              <button id="changePassBtn" type="submit" class="btn btn-amber">Update Password</button>
            </form>
          </div>
        </div>
      </section>
    </main>
  </div>

  <!-- ADD / EDIT SINGLE USER MODAL -->
  <div id="userModal" class="modal-backdrop hidden">
    <div class="modal-box">
      <div class="modal-head">
        <h3 id="userModalTitle">+ Add New User</h3>
        <button id="closeUserModalBtn" type="button" class="btn btn-ghost btn-xs">✕</button>
      </div>
      <form id="userForm">
        <input id="editUserId" type="hidden" value="" />
        <div class="field">
          <label for="uNameInput">Client Name (Optional)</label>
          <input id="uNameInput" class="input" type="text" placeholder="Client Name" />
        </div>
        <div class="field">
          <label for="uEmailInput">Email</label>
          <div style="display:flex;gap:6px;">
            <input id="uEmailInput" class="input" type="email" required placeholder="client@gmail.com" />
            <button id="genSingleRandBtn" type="button" class="btn btn-ghost btn-sm" title="Generate random email & password">🎲 Random</button>
          </div>
        </div>
        <div class="field">
          <label for="uPassInput">Password</label>
          <input id="uPassInput" class="input" type="text" required placeholder="Password" />
        </div>
        <div class="grid-2">
          <div class="field">
            <label for="uPlanSelect">Plan</label>
            <select id="uPlanSelect" class="select">
              <option value="pro">PRO Plan</option>
              <option value="max">MAX Plan</option>
              <option value="demo">DEMO (2 Hours)</option>
            </select>
          </div>
          <div class="field" id="uDevicesField" style="display:none;">
            <label for="uDevicesSelect">Devices</label>
            <select id="uDevicesSelect" class="select">
              <option value="1">1 Device</option>
              <option value="2">2 Devices</option>
              <option value="3">3 Devices</option>
            </select>
          </div>
        </div>
        <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:8px;">
          <button id="cancelUserModalBtn" type="button" class="btn btn-ghost">Cancel</button>
          <button id="saveUserBtn" type="submit" class="btn btn-primary">Create &amp; Activate User</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    'use strict';
    const $ = (id) => document.getElementById(id);
    const TOKEN_KEY = 'resellerToken';
    const state = {
      token: localStorage.getItem(TOKEN_KEY) || '',
      me: null,
      users: [],
      payments: [],
      template: '',
      lastBulk: null,
    };

    let toastTimer = null;
    function showToast(msg, isErr = false) {
      const el = $('toast');
      el.textContent = String(msg || '');
      el.className = 'toast' + (isErr ? ' error' : '');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => el.classList.add('hidden'), 4000);
    }

    function esc(v) {
      return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    async function api(path, opts = {}) {
      const headers = Object.assign({ 'Content-Type': 'application/json' }, opts.headers || {});
      if (state.token) headers.Authorization = 'Bearer ' + state.token;
      const resp = await fetch('/api' + path, Object.assign({}, opts, { headers }));
      const data = await resp.json().catch(() => ({}));
      if (resp.status === 401 && path !== '/reseller/login') {
        logoutLocal();
        throw new Error(data.message || 'Session expired. Please sign in again.');
      }
      if (!resp.ok || data.success === false) {
        throw new Error(data.message || data.error || ('Request failed (' + resp.status + ')'));
      }
      return data;
    }

    function copyText(txt, okMsg = 'Copied to clipboard!') {
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(() => showToast(okMsg)).catch(() => fallbackCopy(txt, okMsg));
      } else {
        fallbackCopy(txt, okMsg);
      }
    }
    function fallbackCopy(txt, okMsg) {
      const ta = document.createElement('textarea');
      ta.value = txt; ta.style.position = 'fixed'; ta.style.opacity = '0';
      document.body.appendChild(ta); ta.select();
      try { document.execCommand('copy'); showToast(okMsg); } catch { showToast('Copy failed', true); }
      ta.remove();
    }

    function logoutLocal() {
      state.token = '';
      localStorage.removeItem(TOKEN_KEY);
      $('portalView').classList.add('hidden');
      $('loginView').classList.remove('hidden');
    }

    function switchTab(tabName) {
      document.querySelectorAll('.nav-tab').forEach((b) => b.classList.toggle('active', b.dataset.tab === tabName));
      document.querySelectorAll('.tab-pane').forEach((p) => p.classList.toggle('hidden', p.id !== ('tab-' + tabName)));
    }
    document.querySelectorAll('.nav-tab').forEach((b) => b.addEventListener('click', () => switchTab(b.dataset.tab)));
    $('jumpBulkBtn').addEventListener('click', () => switchTab('bulk'));
    $('jumpTopupBtn').addEventListener('click', () => switchTab('wallet'));

    // Login
    $('loginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      $('loginErr').classList.add('hidden');
      const btn = $('loginSubmitBtn');
      btn.disabled = true; btn.textContent = 'Signing in...';
      try {
        const res = await api('/reseller/login', {
          method: 'POST',
          body: JSON.stringify({
            email: $('loginEmail').value.trim(),
            password: $('loginPassword').value,
          }),
        });
        state.token = res.token;
        localStorage.setItem(TOKEN_KEY, state.token);
        await bootPortal();
      } catch (err) {
        $('loginErr').textContent = err.message || 'Invalid credentials';
        $('loginErr').classList.remove('hidden');
      } finally {
        btn.disabled = false; btn.textContent = 'Sign In to Reseller Panel';
      }
    });

    $('logoutBtn').addEventListener('click', () => {
      logoutLocal();
      showToast('Signed out cleanly');
    });
    $('refreshBtn').addEventListener('click', () => loadAllData(true));

    async function bootPortal() {
      $('loginView').classList.add('hidden');
      $('portalView').classList.remove('hidden');
      await loadAllData(false);
    }

    async function loadAllData(notify) {
      try {
        const [meRes, usersRes, payRes, tplRes] = await Promise.all([
          api('/reseller/me'),
          api('/reseller/users'),
          api('/reseller/payments'),
          api('/reseller/message-template').catch(() => ({ template: '' })),
        ]);
        state.me = meRes;
        state.users = Array.isArray(usersRes.users) ? usersRes.users : [];
        state.payments = Array.isArray(payRes.payments) ? payRes.payments : [];
        state.template = tplRes.template || '';
        renderMe();
        renderUsers();
        renderPayments();
        updateBulkCostPreview();
        if ($('tplTextarea')) $('tplTextarea').value = state.template;
        if (notify) showToast('Refreshed latest wallet & users');
      } catch (err) {
        showToast(err.message || 'Could not load reseller data', true);
      }
    }

    function renderMe() {
      const m = state.me || {};
      const r = m.reseller || {};
      const mt = m.metrics || {};
      const b = m.billing || {};
      const rates = b.rates || { pro: 500, max: 800 };
      const pc = b.planCredits || { pro: 25000, max: 45000 };
      const wallet = Math.round(Number(b.walletBalance || 0));
      const due = Math.round(Number(b.balanceDue || 0));
      const paid = Math.round(Number(b.totalPaid || 0));

      $('topResellerName').textContent = r.name || 'Reseller Portal';
      $('topResellerEmail').textContent = r.email || '';
      $('topWalletBadge').textContent = 'Wallet: Rs. ' + wallet.toLocaleString();
      $('topQuotaBadge').textContent = 'Quota: ' + (mt.totalUsers || 0) + ' / ' + (r.allowedUsers || 50);

      $('kpiWallet').textContent = 'Rs. ' + wallet.toLocaleString();
      $('kpiDue').textContent = 'Rs. ' + due.toLocaleString();
      $('kpiDue').style.color = due > 0 ? (b.isOverdue ? '#f87171' : '#fbbf24') : '#34d399';
      $('kpiPaidSub').textContent = 'Total Paid: Rs. ' + paid.toLocaleString() + ' · Charges: Rs. ' + Math.round(Number(b.totalCharges || 0)).toLocaleString();
      $('kpiUsers').textContent = (mt.totalUsers || 0) + ' / ' + (r.allowedUsers || 50);
      $('kpiActiveSub').textContent = 'Active: ' + (mt.activeUsers || 0) + ' · Expired: ' + (mt.expiredUsers || 0);
      $('kpiRates').textContent = 'Pro Rs.' + Math.round(rates.pro || 500) + ' · Max Rs.' + Math.round(rates.max || 800);
      $('kpiCreditsSub').textContent = 'Pro ' + Math.round((pc.pro || 25000) / 1000) + 'k · Max ' + Math.round((pc.max || 45000) / 1000) + 'k Cr';

      // Multi-device dropdown visibility
      const allowMulti = Boolean(r.allowMultiDevice);
      $('bulkDevicesField').style.display = allowMulti ? '' : 'none';
      $('uDevicesField').style.display = allowMulti ? '' : 'none';

      // Plan labels
      const pd = b.planDurations || { pro: 20, max: 30 };
      const planOptsHtml =
        '<option value="pro">PRO Plan (' + (pd.pro || 20) + 'd · Rs. ' + Math.round(rates.pro || 500) + ')</option>' +
        '<option value="max">MAX Plan (' + (pd.max || 30) + 'd · Rs. ' + Math.round(rates.max || 800) + ')</option>' +
        '<option value="demo">DEMO Trial (2 Hours · Free)</option>';
      const prevBulkPlan = $('bulkPlanSelect').value || 'pro';
      $('bulkPlanSelect').innerHTML = planOptsHtml;
      $('bulkPlanSelect').value = prevBulkPlan;
      const prevUPlan = $('uPlanSelect').value || 'pro';
      $('uPlanSelect').innerHTML = planOptsHtml;
      $('uPlanSelect').value = prevUPlan;

      // Broadcast notice
      const bc = m.broadcast || {};
      const bcEl = $('broadcastBox');
      if (bc.enabled && (bc.title || bc.message)) {
        bcEl.innerHTML = '<strong>📢 ' + esc(bc.title || 'Admin Notice') + '</strong><div style="margin-top:3px;">' + esc(bc.message || '') + '</div>';
        bcEl.classList.remove('hidden');
      } else {
        bcEl.classList.add('hidden');
      }

      // Bank details
      const bk = m.bankDetails || {};
      const rows = [
        ['Bank / Wallet', bk.bankName || 'Contact Admin'],
        ['Account Title', bk.accountTitle || '-'],
        ['Account Number', bk.accountNumber || '-'],
        ['IBAN', bk.iban || '-'],
      ];
      $('bankDetailsBox').innerHTML = rows.map(([k, v]) =>
        '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:9px 11px;border-radius:10px;background:rgba(255,255,255,0.03);border:1px solid var(--border);">' +
          '<div><div style="font-size:11px;color:var(--muted);">' + esc(k) + '</div><div class="mono" style="font-weight:700;margin-top:2px;">' + esc(v) + '</div></div>' +
          (v && v !== '-' ? '<button type="button" class="btn btn-ghost btn-xs copy-bank-btn" data-val="' + esc(v) + '">Copy</button>' : '') +
        '</div>'
      ).join('') + (bk.instructions ? '<div style="font-size:12px;color:var(--muted);padding:6px 2px;">' + esc(bk.instructions) + '</div>' : '');
    }

    $('bankDetailsBox').addEventListener('click', (e) => {
      const btn = e.target.closest('.copy-bank-btn');
      if (btn) copyText(btn.dataset.val || '', 'Account detail copied!');
    });

    function buildClientWelcome(u) {
      const pd = (state.me?.billing?.planDurations) || { pro: 20, max: 30 };
      const pLow = String(u.plan || 'pro').toLowerCase();
      const days = pLow === 'demo' ? '2 Hours' : String(u.daysRemaining || (pLow === 'max' ? (pd.max || 30) : (pd.pro || 20)));
      const tpl = state.template || '🎉 Welcome to PakFlow!\n\n🌐 Website: {{site_link}}\n📧 Email: {{email}}\n🔑 Password: {{password}}\n📦 Plan: {{plan}} ({{days}} Days)';
      return tpl
        .replace(/\{\{\s*site_link\s*\}\}/gi, location.origin)
        .replace(/\{\{\s*email\s*\}\}/gi, u.email || '')
        .replace(/\{\{\s*password\s*\}\}/gi, u.plainPasswordHint || u.password || '(set by reseller)')
        .replace(/\{\{\s*plan\s*\}\}/gi, String(u.plan || 'PRO').toUpperCase())
        .replace(/\{\{\s*days\s*\}\}/gi, days);
    }

    function renderUsers() {
      const q = ($('userSearchInput')?.value || '').trim().toLowerCase();
      const pf = $('userPlanFilter')?.value || 'all';
      const list = state.users.filter((u) => {
        if (pf !== 'all' && String(u.plan || '').toLowerCase() !== pf) return false;
        if (q) {
          const hay = ((u.email || '') + ' ' + (u.name || '') + ' ' + (u.plainPasswordHint || '')).toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });
      const tb = $('usersTableBody');
      if (!list.length) {
        tb.innerHTML = '<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px;">No users found. Use + Add User or ⚡ Bulk Generate!</td></tr>';
        return;
      }
      tb.innerHTML = list.map((u) => {
        const pLow = String(u.plan || 'pro').toLowerCase();
        const planBadge = pLow === 'max' ? 'badge-purple' : (pLow === 'demo' ? 'badge-amber' : 'badge-emerald');
        const payBadge = u.isPaid
          ? '<span class="badge badge-emerald">Paid</span>'
          : (u.isUnpaidOverdue ? '<span class="badge badge-rose">Overdue</span>' : '<span class="badge badge-amber">Grace</span>');
        const exp = u.planExpiresAt ? new Date(u.planExpiresAt).toLocaleDateString() : '-';
        const daysTxt = Number(u.daysRemaining || 0) > 0 ? (u.daysRemaining + 'd left') : 'Expired';
        return (
          '<tr>' +
            '<td><div style="font-weight:700;">' + esc(u.email) + '</div>' +
            '<div class="mono" style="font-size:11.5px;color:var(--muted);">Pass: ' + esc(u.plainPasswordHint || '••••') + (u.name ? (' · ' + esc(u.name)) : '') + '</div></td>' +
            '<td><span class="badge ' + planBadge + '">' + esc(pLow.toUpperCase()) + '</span>' +
            '<div class="mono" style="font-size:11.5px;color:var(--muted);margin-top:3px;">' + Number(u.credits ?? 0).toLocaleString() + ' Cr</div></td>' +
            '<td><div style="font-weight:600;">' + esc(daysTxt) + '</div><div style="font-size:11px;color:var(--muted);">' + esc(exp) + '</div></td>' +
            '<td>' + payBadge + '</td>' +
            '<td><div class="actions-row">' +
              '<button type="button" class="btn btn-emerald btn-xs" data-u-act="copy" data-id="' + u.id + '">Copy Login</button>' +
              '<button type="button" class="btn btn-danger btn-xs" data-u-act="del" data-id="' + u.id + '">Delete</button>' +
            '</div></td>' +
          '</tr>'
        );
      }).join('');
    }
    $('userSearchInput').addEventListener('input', renderUsers);
    $('userPlanFilter').addEventListener('change', renderUsers);

    $('usersTableBody').addEventListener('click', async (e) => {
      const btn = e.target.closest('button[data-u-act]');
      if (!btn) return;
      const id = Number(btn.dataset.id);
      const u = state.users.find((x) => Number(x.id) === id);
      if (!u) return;
      if (btn.dataset.uAct === 'copy') {
        copyText(buildClientWelcome(u), 'Welcome login copied for ' + u.email);
      } else if (btn.dataset.uAct === 'del') {
        if (!confirm('Delete user ' + u.email + '?')) return;
        btn.disabled = true;
        try {
          await api('/reseller/users/' + id, { method: 'DELETE' });
          showToast('User deleted');
          await loadAllData(false);
        } catch (err) { showToast(err.message, true); btn.disabled = false; }
      }
    });

    // Single User Modal
    function openUserModal() {
      $('editUserId').value = '';
      $('uNameInput').value = '';
      $('uEmailInput').value = '';
      $('uPassInput').value = '';
      $('userModal').classList.remove('hidden');
    }
    $('openAddUserBtn').addEventListener('click', openUserModal);
    $('closeUserModalBtn').addEventListener('click', () => $('userModal').classList.add('hidden'));
    $('cancelUserModalBtn').addEventListener('click', () => $('userModal').classList.add('hidden'));

    function randStr(len, chars) {
      let s = '';
      for (let i = 0; i < len; i++) s += chars[Math.floor(Math.random() * chars.length)];
      return s;
    }
    $('genSingleRandBtn').addEventListener('click', () => {
      const slug = ((state.me?.reseller?.name || 'pf').toLowerCase().replace(/[^a-z0-9]/g, '').slice(0, 6)) || 'pf';
      $('uEmailInput').value = slug + randStr(6, 'abcdefghjkmnpqrstuvwxyz23456789') + '@gmail.com';
      $('uPassInput').value = randStr(8, 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789');
    });

    $('userForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = $('saveUserBtn');
      btn.disabled = true; btn.textContent = 'Creating...';
      try {
        const payload = {
          name: $('uNameInput').value.trim(),
          email: $('uEmailInput').value.trim(),
          password: $('uPassInput').value,
          plan: $('uPlanSelect').value,
          maxDevices: Number($('uDevicesSelect').value || 1),
        };
        const res = await api('/reseller/users', { method: 'POST', body: JSON.stringify(payload) });
        $('userModal').classList.add('hidden');
        showToast(res.message || 'User created!');
        if (res.user) copyText(buildClientWelcome(Object.assign({}, res.user, { password: payload.password })), 'User created & login copied!');
        await loadAllData(false);
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; btn.textContent = 'Create & Activate User'; }
    });

    // ── BULK USER GENERATOR ──
    function updateBulkCostPreview() {
      const qty = Math.max(1, Math.min(50, parseInt($('bulkCountInput')?.value || '10', 10) || 10));
      const plan = $('bulkPlanSelect')?.value || 'pro';
      const devs = (state.me?.reseller?.allowMultiDevice) ? Math.max(1, parseInt($('bulkDevicesSelect')?.value || '1', 10) || 1) : 1;
      const rates = (state.me?.billing?.rates) || { pro: 500, max: 800 };
      const unitRate = plan === 'demo' ? 0 : (Number(plan === 'max' ? (rates.max || 800) : (rates.pro || 500)) * devs);
      const totalCost = unitRate * qty;
      const wallet = Number(state.me?.billing?.walletBalance || 0);

      $('runBulkGenerateBtn').textContent = '⚡ Generate ' + qty + ' Random ' + plan.toUpperCase() + ' User' + (qty > 1 ? 's' : '') + ' Now';
      $('bulkCostText').textContent = plan === 'demo'
        ? ('Batch Cost: FREE (' + qty + ' Demo accounts · 2h each)')
        : ('Batch Cost: ' + qty + ' × Rs. ' + unitRate.toLocaleString() + ' = Rs. ' + totalCost.toLocaleString());

      if (wallet > 0 && totalCost > 0) {
        const deduct = Math.min(wallet, totalCost);
        const remWallet = Math.max(0, wallet - totalCost);
        const remDue = Math.max(0, totalCost - wallet);
        $('bulkWalletAfterText').textContent = remDue > 0
          ? ('Wallet pays Rs. ' + Math.round(deduct).toLocaleString() + ' · Due: Rs. ' + Math.round(remDue).toLocaleString())
          : ('Wallet after: Rs. ' + Math.round(remWallet).toLocaleString() + ' (100% Covered ✓)');
        $('bulkWalletAfterText').style.color = remDue > 0 ? '#fcd34d' : '#6ee7b7';
      } else if (wallet > 0) {
        $('bulkWalletAfterText').textContent = 'Wallet Balance: Rs. ' + Math.round(wallet).toLocaleString();
        $('bulkWalletAfterText').style.color = '#6ee7b7';
      } else {
        $('bulkWalletAfterText').textContent = totalCost > 0 ? 'Added to Balance Due (or Top-Up Wallet first)' : 'Free Demo Batch';
        $('bulkWalletAfterText').style.color = '#94a3b8';
      }
    }

    document.querySelectorAll('.bulk-qty-chip').forEach((chip) => {
      chip.addEventListener('click', () => {
        $('bulkCountInput').value = chip.dataset.qty;
        document.querySelectorAll('.bulk-qty-chip').forEach((c) => c.classList.toggle('active', c === chip));
        updateBulkCostPreview();
      });
    });
    ['bulkCountInput', 'bulkPlanSelect', 'bulkDevicesSelect'].forEach((id) => {
      $(id)?.addEventListener('input', updateBulkCostPreview);
      $(id)?.addEventListener('change', updateBulkCostPreview);
    });

    function buildBulkCompactText(createdList) {
      return (createdList || []).map((u) => 'Email: ' + u.email + '\nPassword: ' + u.password).join('\n\n') + '\n';
    }

    $('runBulkGenerateBtn').addEventListener('click', async () => {
      if (!$('bulkRandomCredsCb').checked) {
        showToast('Please tick Random Emails & Passwords to generate bulk users.', true);
        return;
      }
      const count = Math.max(1, Math.min(50, parseInt($('bulkCountInput').value || '10', 10) || 10));
      const plan = $('bulkPlanSelect').value || 'pro';
      const maxDevices = (state.me?.reseller?.allowMultiDevice) ? Number($('bulkDevicesSelect').value || 1) : 1;
      const emailPrefix = $('bulkPrefixInput').value.trim();
      const emailDomain = $('bulkDomainInput').value.trim() || 'gmail.com';
      const btn = $('runBulkGenerateBtn');
      btn.disabled = true;
      btn.textContent = 'Generating ' + count + ' users...';
      try {
        const res = await api('/reseller/users/bulk', {
          method: 'POST',
          body: JSON.stringify({ count, plan, maxDevices, emailPrefix, emailDomain }),
        });
        state.lastBulk = res;
        $('bulkResultTitle').textContent = '✅ Generated ' + res.count + ' ' + plan.toUpperCase() + ' Accounts' +
          (res.deductedFromWallet > 0 ? (' · Rs. ' + Math.round(res.deductedFromWallet).toLocaleString() + ' Deducted from Wallet') : '');
        $('bulkResultPre').textContent = res.copyText || buildBulkCompactText(res.created);
        $('bulkResultCard').classList.remove('hidden');
        $('bulkResultCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
        showToast(res.message || ('Generated ' + res.count + ' users!'));
        await loadAllData(false);
      } catch (err) {
        showToast(err.message || 'Bulk generation failed', true);
      } finally {
        btn.disabled = false;
        updateBulkCostPreview();
      }
    });

    $('copyBulkFullBtn').addEventListener('click', () => {
      if (!state.lastBulk) return;
      copyText(state.lastBulk.copyText || '', 'Copied all ' + state.lastBulk.count + ' accounts with blank-line gaps!');
    });
    $('copyBulkCompactBtn').addEventListener('click', () => {
      if (!state.lastBulk) return;
      copyText(buildBulkCompactText(state.lastBulk.created), 'Copied all emails & passwords with gaps!');
    });
    $('downloadBulkTxtBtn').addEventListener('click', () => {
      if (!state.lastBulk) return;
      const text = state.lastBulk.copyText || buildBulkCompactText(state.lastBulk.created);
      const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      const stamp = new Date().toISOString().slice(0, 10);
      a.href = url;
      a.download = 'pakflow-bulk-' + (state.lastBulk.count || 0) + '-users-' + stamp + '.txt';
      document.body.appendChild(a);
      a.click();
      a.remove();
      setTimeout(() => URL.revokeObjectURL(url), 1500);
      showToast('Downloaded .txt file!');
    });

    // ── WALLET TOP-UP & PAYMENTS ──
    document.querySelectorAll('.pay-amt-chip').forEach((c) => {
      c.addEventListener('click', () => { $('payAmountInput').value = c.dataset.amt; });
    });
    $('payTypeSelect').addEventListener('change', () => {
      $('submitPaymentBtn').textContent = $('payTypeSelect').value === 'topup' ? 'Submit Top-Up Request' : 'Submit Dues Payment';
    });

    function readFileAsDataUrl(file) {
      return new Promise((resolve, reject) => {
        const r = new FileReader();
        r.onload = () => resolve(String(r.result || ''));
        r.onerror = reject;
        r.readAsDataURL(file);
      });
    }

    $('paymentForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const amount = parseFloat($('payAmountInput').value || '0');
      if (!Number.isFinite(amount) || amount <= 0) return showToast('Enter a valid amount', true);
      const btn = $('submitPaymentBtn');
      btn.disabled = true; btn.textContent = 'Submitting...';
      try {
        let proof = null;
        const fileIn = $('payProofInput');
        if (fileIn && fileIn.files && fileIn.files[0]) {
          proof = await readFileAsDataUrl(fileIn.files[0]);
        }
        const res = await api('/reseller/payments', {
          method: 'POST',
          body: JSON.stringify({
            amount,
            type: $('payTypeSelect').value || 'topup',
            note: $('payNoteInput').value.trim(),
            proof,
          }),
        });
        $('payAmountInput').value = '';
        $('payNoteInput').value = '';
        if (fileIn) fileIn.value = '';
        showToast(res.message || 'Top-Up request submitted!');
        await loadAllData(false);
      } catch (err) {
        showToast(err.message || 'Failed to submit payment', true);
      } finally {
        btn.disabled = false;
        $('submitPaymentBtn').textContent = $('payTypeSelect').value === 'topup' ? 'Submit Top-Up Request' : 'Submit Dues Payment';
      }
    });

    function renderPayments() {
      const tb = $('paymentsTableBody');
      if (!state.payments.length) {
        tb.innerHTML = '<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:20px;">No top-ups or payments submitted yet.</td></tr>';
        return;
      }
      tb.innerHTML = state.payments.map((p) => {
        const st = String(p.status || 'pending').toLowerCase();
        const stBadge = st === 'approved' ? '<span class="badge badge-emerald">Approved</span>'
          : (st === 'rejected' ? '<span class="badge badge-rose">Rejected</span>' : '<span class="badge badge-amber">Pending</span>');
        const isTopup = String(p.type || '').toLowerCase() === 'topup' || String(p.note || '').includes('[WALLET TOP-UP]');
        const typeBadge = isTopup ? '<span class="badge badge-emerald">Wallet Top-Up</span>' : '<span class="badge badge-muted">Dues Payment</span>';
        const dt = p.createdAt ? new Date(p.createdAt).toLocaleString() : '-';
        return (
          '<tr>' +
            '<td>' + esc(dt) + '</td>' +
            '<td>' + typeBadge + '</td>' +
            '<td class="mono" style="font-weight:700;">Rs. ' + Math.round(Number(p.amount || 0)).toLocaleString() + '</td>' +
            '<td>' + esc(p.note || '-') + '</td>' +
            '<td>' + stBadge + '</td>' +
          '</tr>'
        );
      }).join('');
    }

    // ── TEMPLATE & PASSWORD ──
    $('saveTplBtn').addEventListener('click', async () => {
      const btn = $('saveTplBtn');
      btn.disabled = true;
      try {
        const res = await api('/reseller/message-template', {
          method: 'PUT',
          body: JSON.stringify({ template: $('tplTextarea').value }),
        });
        state.template = res.template || $('tplTextarea').value;
        showToast(res.message || 'Welcome template saved!');
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    $('changePassForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = $('changePassBtn');
      btn.disabled = true;
      try {
        const res = await api('/reseller/change-password', {
          method: 'POST',
          body: JSON.stringify({
            currentPassword: $('curPassInput').value,
            newPassword: $('newPassInput').value,
          }),
        });
        $('curPassInput').value = ''; $('newPassInput').value = '';
        showToast(res.message || 'Password updated!');
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    // Boot
    if (state.token) {
      bootPortal();
    }
  </script>
</body>
</html>
