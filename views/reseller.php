<?php
declare(strict_types=1);
$resellerTitle = 'PakFlow Reseller Portal';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title><?= htmlspecialchars($resellerTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="icon" type="image/png" href="/logo.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    :root {
      --bg: #06070d;
      --bg-elev: #0c0e19;
      --card: rgba(15, 18, 32, 0.84);
      --card-solid: #101324;
      --card-hover: rgba(22, 26, 46, 0.92);
      --border: rgba(148, 163, 184, 0.14);
      --border-hi: rgba(139, 92, 246, 0.48);
      --text: #f8fafc;
      --text-2: #cbd5e1;
      --muted: #8b9bb4;
      --primary: #7c3aed;
      --primary-hi: #8b5cf6;
      --indigo: #6366f1;
      --emerald: #10b981;
      --emerald-soft: rgba(16, 185, 129, 0.14);
      --amber: #f59e0b;
      --amber-soft: rgba(245, 158, 11, 0.14);
      --rose: #ef4444;
      --rose-soft: rgba(239, 68, 68, 0.14);
      --cyan: #06b6d4;
      --font-sans: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, Roboto, sans-serif;
      --font-mono: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      --radius: 16px;
      --radius-sm: 11px;
      --shadow-card: 0 12px 34px rgba(0, 0, 0, 0.34);
      --ring: 0 0 0 3px rgba(139, 92, 246, 0.25);
    }

    *, *::before, *::after { box-sizing: border-box; }

    html, body {
      margin: 0; padding: 0; min-height: 100%;
      background:
        radial-gradient(ellipse 80% 50% at 15% -10%, rgba(124, 58, 237, 0.20), transparent 55%),
        radial-gradient(ellipse 70% 45% at 88% 0%, rgba(16, 185, 129, 0.12), transparent 52%),
        radial-gradient(ellipse 60% 40% at 50% 100%, rgba(99, 102, 241, 0.08), transparent 60%),
        var(--bg);
      background-attachment: fixed;
      color: var(--text);
      font-family: var(--font-sans);
      font-size: 14px;
      line-height: 1.5;
      -webkit-font-smoothing: antialiased;
      overflow-x: hidden;
    }

    .hidden { display: none !important; }
    .mono { font-family: var(--font-mono); }
    a { color: #a78bfa; text-decoration: none; transition: color .15s; }
    a:hover { color: #c4b5fd; }

    /* Focus Accessibility */
    button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible, a:focus-visible {
      outline: none;
      box-shadow: var(--ring);
    }

    /* Icons */
    .ico { width: 16px; height: 16px; flex-shrink: 0; display: inline-block; vertical-align: middle; }
    .ico-lg { width: 19px; height: 19px; flex-shrink: 0; }

    /* ── LOGIN SCREEN ── */
    .login-wrap {
      min-height: 100vh; min-height: 100dvh;
      display: flex; align-items: center; justify-content: center;
      padding: 24px 16px;
    }
    .login-card {
      width: 100%; max-width: 430px;
      background: linear-gradient(180deg, rgba(19, 22, 40, 0.94), rgba(12, 14, 26, 0.96));
      border: 1px solid rgba(148, 163, 184, 0.18);
      border-radius: 22px; padding: 30px 26px;
      box-shadow: 0 28px 70px rgba(0, 0, 0, 0.62), inset 0 1px 0 rgba(255, 255, 255, 0.06);
      backdrop-filter: blur(20px);
    }
    .brand-row { display: flex; align-items: center; gap: 14px; margin-bottom: 24px; }
    .brand-logo-box {
      width: 46px; height: 46px; border-radius: 14px; flex-shrink: 0;
      background: linear-gradient(135deg, rgba(124, 58, 237, 0.25), rgba(16, 185, 129, 0.18));
      border: 1px solid rgba(139, 92, 246, 0.38);
      display: flex; align-items: center; justify-content: center; overflow: hidden;
    }
    .brand-logo-box img { width: 100%; height: 100%; object-fit: cover; }
    .brand-row h1 { margin: 0; font-size: 20px; font-weight: 800; letter-spacing: -0.025em; }
    .brand-row p { margin: 3px 0 0; font-size: 12.5px; color: var(--muted); }
    .input-icon-wrap { position: relative; }
    .input-icon-wrap .input { padding-right: 42px; }
    .input-eye-btn {
      position: absolute; right: 6px; top: 50%; transform: translateY(-50%);
      width: 32px; height: 32px; border-radius: 8px; border: none;
      background: transparent; color: var(--muted); cursor: pointer;
      display: inline-flex; align-items: center; justify-content: center;
      transition: color .15s, background .15s;
    }
    .input-eye-btn:hover { color: var(--text); background: rgba(255, 255, 255, 0.06); }

    /* ── TOPBAR ── */
    .topbar {
      position: sticky; top: 0; z-index: 50;
      background: rgba(8, 10, 19, 0.86);
      backdrop-filter: blur(18px);
      -webkit-backdrop-filter: blur(18px);
      border-bottom: 1px solid var(--border);
    }
    .topbar-inner {
      max-width: 1320px; margin: 0 auto;
      padding: 11px 20px;
      display: flex; align-items: center; justify-content: space-between; gap: 12px;
    }
    .topbar-left { display: flex; align-items: center; gap: 11px; min-width: 0; }
    .topbar-logo {
      width: 36px; height: 36px; border-radius: 10px; flex-shrink: 0;
      border: 1px solid rgba(139, 92, 246, 0.35); overflow: hidden;
      background: rgba(124, 58, 237, 0.18);
    }
    .topbar-logo img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .topbar-meta { min-width: 0; }
    .topbar-title-row { display: flex; align-items: center; gap: 7px; }
    .topbar-title {
      font-size: 15px; font-weight: 800; letter-spacing: -0.015em;
      white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 240px;
    }
    .partner-pill {
      font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em;
      padding: 2px 7px; border-radius: 999px;
      background: rgba(139, 92, 246, 0.16); color: #c4b5fd;
      border: 1px solid rgba(139, 92, 246, 0.32);
    }
    .topbar-sub {
      font-size: 11.5px; color: var(--muted);
      white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 240px;
    }
    .topbar-right { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }

    /* Currency Segmented Control */
    .curr-switch {
      display: inline-flex; align-items: center;
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid var(--border);
      border-radius: 10px; padding: 3px; gap: 2px;
    }
    .curr-btn {
      border: none; background: transparent; color: var(--muted);
      font-family: var(--font-sans); font-size: 11.5px; font-weight: 700;
      padding: 5px 10px; border-radius: 7px; cursor: pointer;
      transition: all .16s ease; white-space: nowrap;
    }
    .curr-btn:hover { color: var(--text); }
    .curr-btn.active {
      background: linear-gradient(135deg, #7c3aed, #6366f1);
      color: #fff; box-shadow: 0 3px 10px rgba(124, 58, 237, 0.35);
    }

    .top-pill-group { display: flex; align-items: center; gap: 7px; }

    /* ── MAIN SHELL ── */
    .container {
      max-width: 1320px; margin: 0 auto;
      padding: 20px 20px 36px;
    }

    /* Broadcast Notice */
    .notice-banner {
      display: flex; align-items: flex-start; gap: 12px;
      padding: 13px 16px; border-radius: 14px; margin-bottom: 18px;
      background: linear-gradient(135deg, rgba(124, 58, 237, 0.16), rgba(6, 182, 212, 0.09));
      border: 1px solid rgba(139, 92, 246, 0.35);
      font-size: 13px; line-height: 1.5;
    }
    .notice-icon {
      width: 32px; height: 32px; border-radius: 9px; flex-shrink: 0;
      background: rgba(139, 92, 246, 0.22); color: #ddd6fe;
      display: flex; align-items: center; justify-content: center;
    }

    /* ── KPI STAT CARDS ── */
    .kpi-grid {
      display: grid; grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 14px; margin-bottom: 20px;
    }
    .kpi-card {
      position: relative; overflow: hidden;
      background: var(--card); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 16px 17px;
      display: flex; flex-direction: column; gap: 6px;
      box-shadow: var(--shadow-card);
      transition: border-color .18s, transform .18s;
    }
    .kpi-card::before {
      content: ''; position: absolute; top: 0; left: 0; right: 0; height: 2px;
      background: linear-gradient(90deg, transparent, rgba(148, 163, 184, 0.28), transparent);
    }
    .kpi-card.wallet-hi {
      border-color: rgba(16, 185, 129, 0.38);
      background: linear-gradient(145deg, rgba(16, 185, 129, 0.13), rgba(15, 18, 32, 0.92));
    }
    .kpi-card.wallet-hi::before {
      background: linear-gradient(90deg, #10b981, #34d399, transparent);
    }
    .kpi-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .kpi-label {
      font-size: 11px; font-weight: 700; color: var(--muted);
      text-transform: uppercase; letter-spacing: 0.06em;
    }
    .kpi-ico {
      width: 30px; height: 30px; border-radius: 9px;
      display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .kpi-ico.em { background: rgba(16, 185, 129, 0.15); color: #34d399; }
    .kpi-ico.am { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
    .kpi-ico.pu { background: rgba(139, 92, 246, 0.16); color: #c4b5fd; }
    .kpi-ico.cy { background: rgba(6, 182, 212, 0.15); color: #38bdf8; }
    .kpi-val {
      font-size: 23px; font-weight: 800; font-family: var(--font-mono);
      letter-spacing: -0.025em; line-height: 1.2;
    }
    .kpi-sub { font-size: 11.5px; color: var(--muted); line-height: 1.4; }
    .kpi-foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 2px; }
    .quota-bar {
      width: 100%; height: 5px; border-radius: 999px;
      background: rgba(148, 163, 184, 0.14); overflow: hidden; margin-top: 2px;
    }
    .quota-bar-fill {
      height: 100%; border-radius: 999px;
      background: linear-gradient(90deg, #7c3aed, #06b6d4);
      transition: width .35s ease;
    }

    /* ── DESKTOP NAV TABS ── */
    .nav-tabs {
      display: flex; align-items: center; gap: 8px;
      background: rgba(15, 18, 32, 0.72);
      border: 1px solid var(--border);
      border-radius: 14px; padding: 5px;
      margin-bottom: 18px; overflow-x: auto; scrollbar-width: none;
    }
    .nav-tabs::-webkit-scrollbar { display: none; }
    .nav-tab {
      flex: 1 1 auto; display: inline-flex; align-items: center; justify-content: center; gap: 8px;
      padding: 10px 16px; border-radius: 10px; border: 1px solid transparent;
      background: transparent; color: var(--muted);
      font-family: var(--font-sans); font-size: 13px; font-weight: 700;
      cursor: pointer; white-space: nowrap; transition: all .16s ease;
    }
    .nav-tab:hover { color: var(--text); background: rgba(255, 255, 255, 0.04); }
    .nav-tab.active {
      background: linear-gradient(135deg, #7c3aed, #6366f1); color: #fff;
      box-shadow: 0 6px 18px rgba(124, 58, 237, 0.32);
    }
    .tab-count {
      font-size: 11px; font-family: var(--font-mono); font-weight: 700;
      padding: 1px 7px; border-radius: 999px;
      background: rgba(255, 255, 255, 0.14); color: inherit;
    }

    /* ── MOBILE BOTTOM NAV ── */
    .mobile-bottom-nav {
      display: none;
      position: fixed; bottom: 0; left: 0; right: 0; z-index: 60;
      background: rgba(9, 11, 22, 0.94);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border-top: 1px solid rgba(148, 163, 184, 0.18);
      padding: 6px 8px calc(6px + env(safe-area-inset-bottom, 0px));
      grid-template-columns: repeat(4, 1fr); gap: 4px;
    }
    .mnav-btn {
      display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 3px;
      min-height: 48px; border-radius: 11px; border: none;
      background: transparent; color: var(--muted);
      font-family: var(--font-sans); font-size: 10.5px; font-weight: 700;
      cursor: pointer; transition: color .15s, background .15s;
    }
    .mnav-btn.active {
      color: #c4b5fd;
      background: rgba(124, 58, 237, 0.18);
    }

    /* ── CARDS & GRIDS ── */
    .card {
      background: var(--card); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 20px; margin-bottom: 18px;
      backdrop-filter: blur(14px); box-shadow: var(--shadow-card);
    }
    .card-head {
      display: flex; align-items: flex-start; justify-content: space-between;
      gap: 14px; flex-wrap: wrap; margin-bottom: 16px;
    }
    .card-title-row { display: flex; align-items: center; gap: 9px; }
    .card-title { margin: 0; font-size: 16px; font-weight: 800; letter-spacing: -0.015em; }
    .card-desc { margin: 4px 0 0; font-size: 12.5px; color: var(--muted); line-height: 1.45; }
    .card-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }

    .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
    .toolbar-grid {
      display: grid; grid-template-columns: minmax(0, 1fr) 210px; gap: 10px; margin-bottom: 14px;
    }

    /* ── FORM CONTROLS ── */
    .field { margin-bottom: 14px; }
    .field label {
      display: block; font-size: 12px; font-weight: 700;
      color: var(--text-2); margin-bottom: 6px;
    }
    .input, .select, .textarea {
      width: 100%; min-height: 42px;
      background: rgba(6, 8, 17, 0.88); color: var(--text);
      border: 1px solid rgba(148, 163, 184, 0.2); border-radius: var(--radius-sm);
      padding: 10px 13px; font-size: 13.5px; font-family: inherit;
      outline: none; transition: border-color .15s, box-shadow .15s, background .15s;
    }
    .input::placeholder, .textarea::placeholder { color: #64748b; }
    .input:hover, .select:hover, .textarea:hover { border-color: rgba(148, 163, 184, 0.35); }
    .input:focus, .select:focus, .textarea:focus {
      border-color: var(--primary-hi); box-shadow: var(--ring);
      background: rgba(8, 10, 22, 0.96);
    }
    .textarea { resize: vertical; min-height: 124px; font-family: var(--font-mono); font-size: 12.5px; line-height: 1.55; }

    /* ── BUTTONS ── */
    .btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 7px;
      min-height: 40px; border-radius: var(--radius-sm); border: 1px solid transparent;
      padding: 9px 15px; font-size: 13px; font-weight: 700; cursor: pointer;
      font-family: inherit; white-space: nowrap;
      transition: transform .1s ease, opacity .15s, background .15s, border-color .15s, box-shadow .15s;
    }
    .btn:active { transform: scale(0.98); }
    .btn:disabled { opacity: 0.55; cursor: not-allowed; transform: none; }
    .btn-primary {
      background: linear-gradient(135deg, #7c3aed, #6366f1); color: #fff;
      box-shadow: 0 6px 18px rgba(124, 58, 237, 0.30);
    }
    .btn-primary:hover:not(:disabled) { box-shadow: 0 8px 22px rgba(124, 58, 237, 0.44); filter: brightness(1.06); }
    .btn-emerald {
      background: linear-gradient(135deg, #059669, #10b981); color: #fff;
      box-shadow: 0 6px 18px rgba(16, 185, 129, 0.28);
    }
    .btn-emerald:hover:not(:disabled) { box-shadow: 0 8px 22px rgba(16, 185, 129, 0.42); filter: brightness(1.06); }
    .btn-amber {
      background: rgba(245, 158, 11, 0.14); color: #fcd34d;
      border-color: rgba(245, 158, 11, 0.36);
    }
    .btn-amber:hover:not(:disabled) { background: rgba(245, 158, 11, 0.22); }
    .btn-danger {
      background: rgba(239, 68, 68, 0.13); color: #fca5a5;
      border-color: rgba(239, 68, 68, 0.32);
    }
    .btn-danger:hover:not(:disabled) { background: rgba(239, 68, 68, 0.22); }
    .btn-ghost {
      background: rgba(255, 255, 255, 0.045); color: var(--text);
      border-color: var(--border);
    }
    .btn-ghost:hover:not(:disabled) { background: rgba(255, 255, 255, 0.09); border-color: rgba(148, 163, 184, 0.3); }
    .btn-sm { min-height: 35px; padding: 7px 12px; font-size: 12.2px; border-radius: 9px; }
    .btn-xs { min-height: 30px; padding: 5px 9px; font-size: 11.5px; border-radius: 8px; }
    .btn-block { width: 100%; }

    /* ── CHIPS & BADGES ── */
    .chips { display: flex; gap: 7px; flex-wrap: wrap; margin-top: 8px; }
    .chip {
      min-height: 34px; padding: 6px 12px; border-radius: 9px;
      font-size: 12px; font-weight: 700; font-family: var(--font-mono);
      background: rgba(255, 255, 255, 0.04); border: 1px solid var(--border);
      color: var(--text-2); cursor: pointer; transition: all .15s;
    }
    .chip:hover { border-color: rgba(139, 92, 246, 0.5); color: #fff; }
    .chip.active {
      background: rgba(124, 58, 237, 0.24); border-color: var(--primary-hi);
      color: #ede9fe; box-shadow: 0 3px 10px rgba(124, 58, 237, 0.25);
    }
    .badge {
      display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px;
      border-radius: 999px; font-size: 11.2px; font-weight: 700; white-space: nowrap;
      letter-spacing: 0.01em;
    }
    .badge-emerald { background: rgba(16, 185, 129, 0.14); color: #6ee7b7; border: 1px solid rgba(16, 185, 129, 0.34); }
    .badge-purple { background: rgba(139, 92, 246, 0.16); color: #ddd6fe; border: 1px solid rgba(139, 92, 246, 0.36); }
    .badge-amber { background: rgba(245, 158, 11, 0.14); color: #fcd34d; border: 1px solid rgba(245, 158, 11, 0.34); }
    .badge-rose { background: rgba(239, 68, 68, 0.14); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.34); }
    .badge-muted { background: rgba(148, 163, 184, 0.12); color: #cbd5e1; border: 1px solid rgba(148, 163, 184, 0.24); }
    .online-dot {
      display: inline-block; width: 7px; height: 7px; border-radius: 50%;
      background: #10b981; box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
      animation: onlinePulse 1.8s infinite; flex-shrink: 0;
    }
    .online-dot.idle { background: #64748b; animation: none; box-shadow: none; }
    @keyframes onlinePulse {
      0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
      70% { box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
      100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    /* ── DESKTOP TABLES + MOBILE CARD LISTS ── */
    .table-wrap {
      width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch;
      border: 1px solid var(--border); border-radius: 13px;
      background: rgba(7, 9, 18, 0.52);
    }
    table { width: 100%; border-collapse: collapse; min-width: 680px; }
    thead th {
      text-align: left; padding: 11px 14px;
      font-size: 11px; text-transform: uppercase; letter-spacing: 0.06em;
      color: var(--muted); font-weight: 700;
      background: rgba(255, 255, 255, 0.025);
      border-bottom: 1px solid var(--border);
    }
    tbody td {
      text-align: left; padding: 12px 14px;
      border-bottom: 1px solid rgba(148, 163, 184, 0.09);
      font-size: 13px; vertical-align: middle;
    }
    tbody tr:last-child td { border-bottom: none; }
    tbody tr { transition: background .12s; }
    tbody tr:hover { background: rgba(139, 92, 246, 0.05); }
    .actions-row { display: flex; gap: 6px; flex-wrap: wrap; }

    /* Mobile stacked cards (shown <= 760px) */
    .mobile-list { display: none; flex-direction: column; gap: 10px; }
    .m-item {
      background: rgba(8, 10, 20, 0.78);
      border: 1px solid var(--border); border-radius: 14px;
      padding: 14px; display: flex; flex-direction: column; gap: 10px;
    }
    .m-item-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
    .m-email { font-weight: 800; font-size: 13.5px; word-break: break-all; color: var(--text); }
    .m-sub { font-size: 12px; color: var(--muted); margin-top: 2px; word-break: break-all; }
    .m-meta-row {
      display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px;
      padding: 9px 10px; border-radius: 10px;
      background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(148, 163, 184, 0.1);
    }
    .m-meta-lbl { font-size: 10px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); font-weight: 700; }
    .m-meta-val { font-size: 12.2px; font-weight: 700; margin-top: 2px; }
    .m-actions { display: grid; grid-template-columns: 1fr auto; gap: 8px; }

    /* ── BULK GENERATOR SPECIFICS ── */
    .cost-banner {
      padding: 14px 16px; border-radius: 13px; margin-bottom: 16px;
      background: linear-gradient(135deg, rgba(16, 185, 129, 0.10), rgba(15, 18, 32, 0.85));
      border: 1px solid rgba(16, 185, 129, 0.34);
      display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
      font-size: 13.2px;
    }
    .bulk-preview {
      background: #05060d; border: 1px solid rgba(16, 185, 129, 0.35);
      border-radius: 13px; padding: 16px; font-family: var(--font-mono);
      font-size: 12.5px; line-height: 1.7;
      white-space: pre-wrap; word-break: break-all;
      max-height: 380px; overflow-y: auto; color: #e2e8f0; margin: 0;
    }

    /* Checkbox Row */
    .check-row {
      display: flex; align-items: center; gap: 11px; padding: 12px 14px;
      border-radius: 12px; background: rgba(255, 255, 255, 0.03);
      border: 1px solid var(--border); cursor: pointer; font-size: 13px;
      transition: border-color .15s, background .15s;
    }
    .check-row:hover { border-color: rgba(139, 92, 246, 0.4); background: rgba(139, 92, 246, 0.05); }
    .check-row input[type="checkbox"] { width: 18px; height: 18px; accent-color: var(--primary-hi); flex-shrink: 0; }

    /* Toggle Switch */
    .toggle-setting-row {
      display: flex; align-items: center; justify-content: space-between; gap: 14px;
      padding: 14px 16px; border-radius: 13px;
      background: rgba(6, 8, 17, 0.72); border: 1px solid var(--border);
    }
    .toggle-setting-row strong { display: block; font-size: 13.5px; color: var(--text); margin-bottom: 2px; }
    .toggle-setting-row span { display: block; font-size: 12px; color: var(--muted); line-height: 1.45; }
    .pf-switch {
      position: relative; width: 46px; height: 26px; flex-shrink: 0;
      appearance: none; -webkit-appearance: none;
      background: rgba(148, 163, 184, 0.28); border: 1px solid rgba(148, 163, 184, 0.35);
      border-radius: 999px; cursor: pointer; transition: background .18s, border-color .18s;
    }
    .pf-switch::after {
      content: ''; position: absolute; top: 2px; left: 2px;
      width: 20px; height: 20px; border-radius: 50%; background: #fff;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.4); transition: transform .18s ease;
    }
    .pf-switch:checked {
      background: linear-gradient(135deg, #059669, #10b981);
      border-color: rgba(16, 185, 129, 0.6);
    }
    .pf-switch:checked::after { transform: translateX(20px); }
    .pf-switch:disabled { opacity: 0.45; cursor: not-allowed; }

    /* Bank Copy Rows */
    .bank-row {
      display: flex; align-items: center; justify-content: space-between; gap: 10px;
      padding: 11px 13px; border-radius: 12px;
      background: rgba(6, 8, 17, 0.72); border: 1px solid var(--border);
    }
    .bank-lbl { font-size: 11px; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; }
    .bank-val { font-family: var(--font-mono); font-size: 13.5px; font-weight: 700; margin-top: 2px; word-break: break-all; }

    /* Rate Hint Pill */
    .rate-hint {
      display: inline-flex; align-items: center; gap: 6px;
      font-size: 11.8px; color: #6ee7b7; font-family: var(--font-mono);
      margin-top: 7px; padding: 4px 10px; border-radius: 8px;
      background: rgba(16, 185, 129, 0.10); border: 1px solid rgba(16, 185, 129, 0.25);
    }

    /* ── MODAL ── */
    .modal-backdrop {
      position: fixed; inset: 0; z-index: 100; background: rgba(2, 4, 10, 0.76);
      display: flex; align-items: center; justify-content: center; padding: 16px;
      backdrop-filter: blur(8px);
      animation: fadeIn .16s ease;
    }
    .modal-box {
      width: 100%; max-width: 490px; max-height: 90dvh; overflow-y: auto;
      background: var(--card-solid); border: 1px solid var(--border-hi);
      border-radius: 18px; padding: 22px;
      box-shadow: 0 28px 70px rgba(0, 0, 0, 0.72);
      animation: popUp .18s ease;
    }
    .modal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
    .modal-head h3 { margin: 0; font-size: 16.5px; font-weight: 800; }

    /* ── TOAST ── */
    .toast {
      position: fixed; top: 16px; left: 50%; transform: translateX(-50%);
      z-index: 200; padding: 11px 18px; border-radius: 12px;
      font-size: 13px; font-weight: 700; background: #12162b;
      border: 1px solid rgba(16, 185, 129, 0.55); color: #6ee7b7;
      box-shadow: 0 14px 36px rgba(0, 0, 0, 0.65); max-width: 92vw; text-align: center;
      backdrop-filter: blur(12px);
    }
    .toast.error { border-color: rgba(239, 68, 68, 0.65); color: #fca5a5; }

    .err-box {
      padding: 11px 13px; border-radius: 11px; background: var(--rose-soft);
      border: 1px solid rgba(239, 68, 68, 0.42); color: #fca5a5; font-size: 12.8px;
      margin-bottom: 14px;
    }

    .empty-state {
      text-align: center; padding: 34px 16px; color: var(--muted); font-size: 13.2px;
    }

    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes popUp { from { opacity: 0; transform: translateY(8px) scale(0.98); } to { opacity: 1; transform: none; } }

    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { animation: none !important; transition: none !important; }
    }

    /* ── RESPONSIVE BREAKPOINTS ── */
    @media (max-width: 1024px) {
      .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .top-pill-group { display: none; }
    }

    @media (max-width: 760px) {
      body { padding-bottom: 74px; }
      .topbar-inner { padding: 10px 14px; }
      .partner-pill { display: none; }
      .topbar-title { font-size: 14px; max-width: 145px; }
      .topbar-sub { font-size: 11px; max-width: 145px; }
      .hide-xs { display: none; }

      .container { padding: 14px 12px 24px; }
      .nav-tabs { display: none; }
      .mobile-bottom-nav { display: grid; }

      .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
      .kpi-card { padding: 13px; gap: 4px; border-radius: 14px; }
      .kpi-ico { width: 26px; height: 26px; border-radius: 7px; }
      .kpi-val { font-size: 17px; }
      .kpi-label { font-size: 10px; }
      .kpi-sub { font-size: 11px; }

      .card { padding: 15px; border-radius: 14px; margin-bottom: 14px; }
      .card-title { font-size: 15px; }
      .card-actions { width: 100%; }
      .card-actions .btn { flex: 1 1 auto; }

      .grid-2, .grid-3, .toolbar-grid { grid-template-columns: 1fr; gap: 10px; }

      /* Switch Desktop Tables to Native Mobile Cards */
      .table-wrap { display: none; }
      .mobile-list { display: flex; }

      .modal-backdrop { align-items: flex-end; padding: 0; }
      .modal-box {
        max-width: 100%; border-radius: 20px 20px 0 0;
        padding: 20px 16px calc(20px + env(safe-area-inset-bottom, 0px));
        border-left: none; border-right: none; border-bottom: none;
      }
      .upg-plan-grid { grid-template-columns: 1fr; }
    }
    .upg-plan-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 12px; }
    .upg-plan-card {
      position: relative;
      display: flex;
      flex-direction: column;
      gap: 4px;
      padding: 13px 14px;
      border-radius: 13px;
      border: 1.5px solid rgba(148, 163, 184, 0.22);
      background: rgba(15, 23, 42, 0.58);
      cursor: pointer;
      transition: border-color 0.16s ease, background 0.16s ease, transform 0.14s ease;
    }
    .upg-plan-card:hover { border-color: rgba(139, 92, 246, 0.55); transform: translateY(-1px); }
    .upg-plan-card.is-selected {
      border-color: #8b5cf6;
      background: linear-gradient(135deg, rgba(139, 92, 246, 0.18), rgba(16, 185, 129, 0.08));
      box-shadow: 0 0 0 1px rgba(139, 92, 246, 0.35);
    }
    .upg-plan-card input[type="radio"] { position: absolute; opacity: 0; pointer-events: none; }
    .upg-plan-title { font-size: 14px; font-weight: 800; color: #fff; display: flex; align-items: center; justify-content: space-between; gap: 6px; }
    .upg-plan-spec { font-size: 12px; color: #cbd5e1; font-weight: 600; }
    .upg-plan-price { font-size: 13px; font-weight: 800; color: #34d399; margin-top: 4px; font-family: var(--font-mono, monospace); }
    @media (max-width: 760px) {
      .upg-plan-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <div id="toast" class="toast hidden" role="status" aria-live="polite"></div>

  <!-- LOGIN VIEW -->
  <section id="loginView" class="login-wrap">
    <div class="login-card">
      <div class="brand-row">
        <div class="brand-logo-box">
          <img src="/logo.png" alt="PakFlow" onerror="this.style.display='none'" />
        </div>
        <div>
          <h1>PakFlow Reseller Portal</h1>
          <p>Manage clients, bulk accounts &amp; prepaid wallet</p>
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
          <div class="input-icon-wrap">
            <input id="loginPassword" class="input" type="password" required placeholder="Enter password" autocomplete="current-password" />
            <button id="toggleLoginPassBtn" type="button" class="input-eye-btn" aria-label="Show or hide password">
              <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>
        <button id="loginSubmitBtn" type="submit" class="btn btn-primary btn-block" style="min-height:44px;margin-top:4px;">Sign In to Reseller Panel</button>
      </form>
      <div style="margin-top:18px;text-align:center;font-size:12.5px;color:var(--muted);">
        <a href="/">← Back to Flow by Pak</a>
      </div>
    </div>
  </section>

  <!-- MAIN PORTAL -->
  <div id="portalView" class="hidden">
    <header class="topbar">
      <div class="topbar-inner">
        <div class="topbar-left">
          <div class="topbar-logo">
            <img src="/logo.png" alt="PakFlow" onerror="this.style.display='none'" />
          </div>
          <div class="topbar-meta">
            <div class="topbar-title-row">
              <div id="topResellerName" class="topbar-title">Reseller Portal</div>
              <span class="partner-pill">Partner</span>
            </div>
            <div id="topResellerEmail" class="topbar-sub"></div>
          </div>
        </div>

        <div class="topbar-right">
          <div id="currencySwitch" class="curr-switch" role="group" aria-label="Display currency">
            <button type="button" class="curr-btn" data-curr="PKR">PKR</button>
            <button type="button" class="curr-btn" data-curr="USD">$ USD</button>
          </div>
          <div class="top-pill-group">
            <button id="topOnlineBadge" type="button" class="badge badge-emerald" style="cursor:pointer;" title="Click to filter online users right now"><span id="topOnlineDot" class="online-dot idle"></span><span id="topOnlineText">0 Online</span></button>
            <span id="topWalletBadge" class="badge badge-emerald">Wallet: Rs. 0</span>
            <span id="topQuotaBadge" class="badge badge-purple">Quota: 0 / 50</span>
          </div>
          <button id="refreshBtn" type="button" class="btn btn-ghost btn-sm" title="Refresh data" aria-label="Refresh">
            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.64-6.36L21 8"/><path d="M21 3v5h-5"/></svg>
            <span class="hide-xs">Refresh</span>
          </button>
          <button id="logoutBtn" type="button" class="btn btn-danger btn-sm" title="Sign out" aria-label="Sign out">
            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span class="hide-xs">Sign Out</span>
          </button>
        </div>
      </div>
    </header>

    <main class="container">
      <div id="broadcastBox" class="notice-banner hidden"></div>

      <!-- KPI Cards -->
      <section class="kpi-grid" aria-label="Account summary">
        <div class="kpi-card wallet-hi">
          <div class="kpi-top">
            <span class="kpi-label">Prepaid Wallet</span>
            <span class="kpi-ico em">
              <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
            </span>
          </div>
          <span id="kpiWallet" class="kpi-val" style="color:#34d399;">Rs. 0</span>
          <div class="kpi-foot">
            <span class="kpi-sub">Auto-deducts on add</span>
            <button id="kpiQuickTopupBtn" type="button" class="btn btn-xs btn-emerald" style="min-height:24px;padding:2px 8px;font-size:11px;">+ Top-Up</button>
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-top">
            <span class="kpi-label">Balance Due</span>
            <span class="kpi-ico am">
              <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
            </span>
          </div>
          <span id="kpiDue" class="kpi-val" style="color:#fbbf24;">Rs. 0</span>
          <span id="kpiPaidSub" class="kpi-sub">Paid: Rs. 0</span>
        </div>

        <div class="kpi-card">
          <div class="kpi-top">
            <span class="kpi-label">Users / Quota</span>
            <span class="kpi-ico pu">
              <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
          </div>
          <span id="kpiUsers" class="kpi-val" style="color:#c4b5fd;">0 / 50</span>
          <div class="quota-bar"><div id="kpiQuotaFill" class="quota-bar-fill" style="width:0%;"></div></div>
          <div class="kpi-foot" style="flex-wrap:wrap;">
            <span id="kpiActiveSub" class="kpi-sub">Active: 0 · Expired: 0</span>
            <button id="kpiOnlinePill" type="button" class="badge badge-emerald" style="cursor:pointer;padding:2px 8px;font-size:10.5px;" title="Users active in the last 10 minutes"><span id="kpiOnlineDot" class="online-dot idle"></span><span id="kpiOnlineText">0 Online</span></button>
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-top">
            <span class="kpi-label">Partner Rates</span>
            <span class="kpi-ico cy">
              <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 18V6"/></svg>
            </span>
          </div>
          <span id="kpiRates" class="kpi-val" style="font-size:16.5px;color:#38bdf8;">Pro 500 · Max 800</span>
          <span id="kpiCreditsSub" class="kpi-sub">1$ = 300 PKR · Pro 25k · Max 45k Cr</span>
        </div>
      </section>

      <!-- Desktop Tabs -->
      <nav class="nav-tabs" role="tablist" aria-label="Portal sections">
        <button type="button" class="nav-tab active" data-tab="users">
          <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          <span>My Users</span>
          <span id="tabUsersCount" class="tab-count">0</span>
        </button>
        <button type="button" class="nav-tab" data-tab="bulk">
          <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
          <span>Bulk Generate</span>
        </button>
        <button type="button" class="nav-tab" data-tab="wallet">
          <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
          <span>Wallet &amp; Top-Up</span>
        </button>
        <button type="button" class="nav-tab" data-tab="settings">
          <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
          <span>Template &amp; Security</span>
        </button>
      </nav>

      <!-- TAB 1: USERS -->
      <section id="tab-users" class="tab-pane">
        <div class="card">
          <div class="card-head">
            <div>
              <h2 class="card-title">Client Accounts</h2>
              <p class="card-desc">Add single accounts, generate batches in bulk, or copy ready-to-send client credentials.</p>
            </div>
            <div class="card-actions">
              <button id="openAddUserBtn" type="button" class="btn btn-primary btn-sm">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Add User</span>
              </button>
              <button id="jumpBulkBtn" type="button" class="btn btn-emerald btn-sm">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                <span>Bulk Generate</span>
              </button>
              <button id="jumpTopupBtn" type="button" class="btn btn-amber btn-sm">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                <span>Top-Up Wallet</span>
              </button>
            </div>
          </div>

          <div class="toolbar-grid">
            <input id="userSearchInput" class="input" type="search" placeholder="Search email, name, or password..." />
            <select id="userPlanFilter" class="select" aria-label="Filter by plan">
              <option value="subscribed">Subscribed Only (Pro / Max)</option>
              <option value="online">Online Now (Live)</option>
              <option value="offline">Offline Only</option>
              <option value="all">All Accounts (Incl. Demo)</option>
              <option value="pro">PRO Plan</option>
              <option value="max">MAX Plan</option>
              <option value="demo">Demo Trials Only</option>
            </select>
          </div>

          <!-- Desktop Table -->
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
                <tr><td colspan="5" class="empty-state">Loading users...</td></tr>
              </tbody>
            </table>
          </div>

          <!-- Mobile Card List -->
          <div id="usersMobileList" class="mobile-list"></div>
        </div>
      </section>

      <!-- TAB 2: BULK USER GENERATOR -->
      <section id="tab-bulk" class="tab-pane hidden">
        <div class="card">
          <div class="card-head">
            <div>
              <h2 class="card-title">Bulk User Generator</h2>
              <p class="card-desc">Generate up to 50 accounts in one click with unique random emails &amp; passwords — copy with clean blank-line gaps or export as a .TXT file.</p>
            </div>
          </div>

          <div class="grid-3">
            <div class="field">
              <label for="bulkCountInput">Number of Accounts (1 – 50)</label>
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

          <div class="grid-2">
            <div class="field">
              <label for="bulkPrefixInput">Email Prefix (Optional — e.g. flow, ali, pf)</label>
              <input id="bulkPrefixInput" class="input" type="text" maxlength="14" placeholder="Auto (e.g. pf)" />
            </div>
            <div class="field">
              <label for="bulkDomainInput">Email Domain</label>
              <input id="bulkDomainInput" class="input" type="text" value="gmail.com" placeholder="gmail.com" />
            </div>
          </div>

          <label class="check-row" style="margin-bottom:16px;">
            <input id="bulkRandomCredsCb" type="checkbox" checked />
            <span><strong>Auto-Generate Random Unique Emails &amp; Strong Passwords</strong> (guaranteed unique, ready to deliver)</span>
          </label>

          <!-- Live Cost & Wallet Preview -->
          <div id="bulkCostPreview" class="cost-banner">
            <span id="bulkCostText" style="font-weight:700;">Estimated Cost: Rs. 5,000</span>
            <span id="bulkWalletAfterText" class="mono" style="color:#6ee7b7;font-weight:700;"></span>
          </div>

          <button id="runBulkGenerateBtn" type="button" class="btn btn-emerald btn-block" style="min-height:46px;font-size:14px;">
            Generate 10 Random Users Now
          </button>
        </div>

        <!-- Bulk Generated Results -->
        <div id="bulkResultCard" class="card hidden">
          <div class="card-head">
            <div>
              <h3 id="bulkResultTitle" class="card-title">Generated Accounts</h3>
              <p class="card-desc">Every account is separated by a clean blank line for instant WhatsApp/Telegram pasting or .TXT export.</p>
            </div>
            <div class="card-actions">
              <button id="copyBulkFullBtn" type="button" class="btn btn-primary btn-sm">Copy All (With Gaps)</button>
              <button id="copyBulkCompactBtn" type="button" class="btn btn-ghost btn-sm">Copy Email/Pass Only</button>
              <button id="downloadBulkTxtBtn" type="button" class="btn btn-emerald btn-sm">Download .TXT</button>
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
                <h2 class="card-title">Top-Up Prepaid Wallet</h2>
                <p class="card-desc">Deposit advance balance so future single or bulk user creations deduct automatically from your wallet.</p>
              </div>
            </div>
            <form id="paymentForm">
              <div class="field">
                <label for="payTypeSelect">Payment Purpose</label>
                <select id="payTypeSelect" class="select">
                  <option value="topup" selected>Prepaid Wallet Top-Up (Advance Balance)</option>
                  <option value="dues">Clear Pending Balance Due</option>
                </select>
              </div>
              <div class="field">
                <label id="payAmountLabel" for="payAmountInput">Amount (PKR)</label>
                <input id="payAmountInput" class="input" type="number" min="1" step="any" required placeholder="e.g. 10000" />
                <div id="payEquivHint" class="rate-hint">Exchange rate set by Admin: 1 USD ($) = 300 PKR</div>
                <div id="payAmtChips" class="chips">
                  <button type="button" class="chip pay-amt-chip" data-amt="2000">Rs. 2,000</button>
                  <button type="button" class="chip pay-amt-chip" data-amt="5000">Rs. 5,000</button>
                  <button type="button" class="chip pay-amt-chip" data-amt="10000">Rs. 10,000</button>
                  <button type="button" class="chip pay-amt-chip" data-amt="20000">Rs. 20,000</button>
                  <button type="button" class="chip pay-amt-chip" data-amt="50000">Rs. 50,000</button>
                </div>
              </div>
              <div class="field">
                <label for="payNoteInput">Transaction ID / Reference Note (Optional)</label>
                <input id="payNoteInput" class="input" type="text" placeholder="e.g. Wise / Binance / Bank TID..." />
              </div>
              <div class="field">
                <label for="payProofInput">Payment Receipt Screenshot (Optional)</label>
                <input id="payProofInput" class="input" type="file" accept="image/*" style="padding:8px 10px;" />
              </div>
              <button id="submitPaymentBtn" type="submit" class="btn btn-emerald btn-block" style="min-height:44px;">Submit Top-Up Request</button>
            </form>
          </div>

          <div class="card">
            <div class="card-head">
              <div>
                <h2 class="card-title">Official Payment Account</h2>
                <p class="card-desc">Send your Top-Up or Dues transfer to the account below, then submit your confirmation.</p>
              </div>
            </div>
            <div id="bankDetailsBox" style="display:flex;flex-direction:column;gap:10px;font-size:13px;"></div>
          </div>
        </div>

        <div class="card">
          <div class="card-head">
            <div>
              <h3 class="card-title">Payment &amp; Top-Up History</h3>
              <p class="card-desc">Approved Top-Ups credit immediately to your Prepaid Wallet Balance.</p>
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
                <tr><td colspan="5" class="empty-state">No payments submitted yet.</td></tr>
              </tbody>
            </table>
          </div>
          <div id="paymentsMobileList" class="mobile-list"></div>
        </div>
      </section>

      <!-- TAB 4: TEMPLATE & SETTINGS -->
      <section id="tab-settings" class="tab-pane hidden">
        <div class="card">
          <div class="card-head" style="margin-bottom:12px;">
            <div>
              <h2 class="card-title">Display &amp; Live Activity Settings</h2>
              <p class="card-desc">Control whether live online and offline user status indicators are shown in your Reseller Portal.</p>
            </div>
          </div>
          <label class="toggle-setting-row" for="resShowOnlineToggle">
            <div>
              <strong>Show Live Online / Offline Status</strong>
              <span id="resShowOnlineDesc">Displays live Online user count in header &amp; KPI card, plus Online / Offline status pills on every user.</span>
            </div>
            <input id="resShowOnlineToggle" type="checkbox" class="pf-switch" checked />
          </label>
        </div>

        <div class="grid-2">
          <div class="card">
            <div class="card-head">
              <div>
                <h2 class="card-title">Client Welcome Message Template</h2>
                <p class="card-desc">Used automatically whenever you click "Copy Login" for any client.</p>
              </div>
            </div>
            <div class="field">
              <label for="tplTextarea">Placeholders: <span class="mono">{{site_link}} {{email}} {{password}} {{plan}} {{days}}</span></label>
              <textarea id="tplTextarea" class="textarea" rows="8"></textarea>
            </div>
            <button id="saveTplBtn" type="button" class="btn btn-primary">Save Welcome Template</button>
          </div>

          <div class="card">
            <div class="card-head">
              <div>
                <h2 class="card-title">Change Reseller Password</h2>
                <p class="card-desc">Keep your partner portal account secure with a strong password.</p>
              </div>
            </div>
            <form id="changePassForm">
              <div class="field">
                <label for="curPassInput">Current Password</label>
                <input id="curPassInput" class="input" type="password" required autocomplete="current-password" />
              </div>
              <div class="field">
                <label for="newPassInput">New Password</label>
                <input id="newPassInput" class="input" type="password" minlength="4" required autocomplete="new-password" />
              </div>
              <button id="changePassBtn" type="submit" class="btn btn-amber">Update Password</button>
            </form>
          </div>
        </div>
      </section>
    </main>

    <!-- Mobile Bottom Navigation -->
    <nav class="mobile-bottom-nav" aria-label="Mobile navigation">
      <button type="button" class="mnav-btn active" data-tab="users">
        <svg class="ico-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <span>Users</span>
      </button>
      <button type="button" class="mnav-btn" data-tab="bulk">
        <svg class="ico-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
        <span>Bulk Gen</span>
      </button>
      <button type="button" class="mnav-btn" data-tab="wallet">
        <svg class="ico-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
        <span>Wallet</span>
      </button>
      <button type="button" class="mnav-btn" data-tab="settings">
        <svg class="ico-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
        <span>Settings</span>
      </button>
    </nav>
  </div>

  <!-- ADD / EDIT SINGLE USER MODAL -->
  <div id="userModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="userModalTitle">
    <div class="modal-box">
      <div class="modal-head">
        <h3 id="userModalTitle">Add New Client User</h3>
        <button id="closeUserModalBtn" type="button" class="btn btn-ghost btn-xs" aria-label="Close modal">✕</button>
      </div>
      <form id="userForm">
        <input id="editUserId" type="hidden" value="" />
        <div class="field">
          <label for="uNameInput">Client Name (Optional)</label>
          <input id="uNameInput" class="input" type="text" placeholder="Client Name" />
        </div>
        <div class="field">
          <label for="uEmailInput">Email</label>
          <div style="display:flex;gap:8px;">
            <input id="uEmailInput" class="input" type="email" required placeholder="client@gmail.com" />
            <button id="genSingleRandBtn" type="button" class="btn btn-ghost btn-sm" title="Generate random email & password">Random</button>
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
        <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:10px;">
          <button id="cancelUserModalBtn" type="button" class="btn btn-ghost">Cancel</button>
          <button id="saveUserBtn" type="submit" class="btn btn-primary">Create &amp; Activate User</button>
        </div>
      </form>
    </div>
  </div>

  <!-- UPGRADE DEMO ACCOUNT TO PRO / MAX MODAL -->
  <div id="upgradeDemoModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="upgradeDemoTitle">
    <div class="modal-box">
      <div class="modal-head">
        <h3 id="upgradeDemoTitle">Upgrade Demo to Full Plan</h3>
        <button id="closeUpgradeDemoBtn" type="button" class="btn btn-ghost btn-xs" aria-label="Close modal">✕</button>
      </div>
      <form id="upgradeDemoForm">
        <input id="upgDemoUserId" type="hidden" value="" />
        <div style="padding:10px 12px;border-radius:11px;border:1px solid rgba(245,158,11,0.30);background:rgba(245,158,11,0.08);margin-bottom:12px;">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#fbbf24;">Upgrading Demo Account</div>
          <div id="upgDemoUserEmail" style="font-size:14px;font-weight:800;color:#fff;margin-top:2px;word-break:break-all;">-</div>
          <div id="upgDemoUserMeta" style="font-size:11.5px;color:#cbd5e1;margin-top:2px;">Same login &amp; password will stay active — upgraded instantly!</div>
        </div>

        <label style="display:block;font-size:12px;font-weight:700;color:var(--muted);margin-bottom:6px;">Choose Paid Plan</label>
        <div class="upg-plan-grid">
          <label class="upg-plan-card is-selected" id="upgCardPro">
            <input type="radio" name="upgPlanChoice" value="pro" checked />
            <div class="upg-plan-title">
              <span>PRO Plan</span>
              <span class="badge badge-emerald" style="font-size:10px;padding:2px 6px;">Popular</span>
            </div>
            <div class="upg-plan-spec" id="upgProSpec">25,000 Credits · 20 Days</div>
            <div class="upg-plan-price" id="upgProPrice">Rs. 500</div>
          </label>
          <label class="upg-plan-card" id="upgCardMax">
            <input type="radio" name="upgPlanChoice" value="max" />
            <div class="upg-plan-title">
              <span>MAX Plan</span>
              <span class="badge badge-purple" style="font-size:10px;padding:2px 6px;">Best Value</span>
            </div>
            <div class="upg-plan-spec" id="upgMaxSpec">45,000 Credits · 30 Days</div>
            <div class="upg-plan-price" id="upgMaxPrice">Rs. 800</div>
          </label>
        </div>

        <div class="field" id="upgDevicesField" style="display:none;margin-bottom:10px;">
          <label for="upgDevicesSelect">Devices</label>
          <select id="upgDevicesSelect" class="select">
            <option value="1">1 Device</option>
            <option value="2">2 Devices</option>
            <option value="3">3 Devices</option>
          </select>
        </div>

        <div id="upgCostSummary" style="padding:10px 12px;border-radius:10px;border:1px solid rgba(148,163,184,0.18);background:rgba(15,23,42,0.5);font-size:12px;color:#cbd5e1;margin-bottom:12px;"></div>

        <div style="display:flex;gap:8px;justify-content:flex-end;">
          <button id="cancelUpgradeDemoBtn" type="button" class="btn btn-ghost">Cancel</button>
          <button id="confirmUpgradeDemoBtn" type="submit" class="btn btn-primary">Upgrade to PRO Plan</button>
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
      currency: localStorage.getItem('resellerCurrency') === 'USD' ? 'USD' : 'PKR',
      showOnlinePref: localStorage.getItem('resellerShowOnline') !== '0',
      me: null,
      users: [],
      payments: [],
      template: '',
      lastBulk: null,
    };

    function isOnlineStatusEnabled() {
      const adminAllowed = state.me?.metrics?.showOnlineStatus !== false;
      return adminAllowed && Boolean(state.showOnlinePref);
    }

    function syncOnlineToggleUI() {
      const adminAllowed = state.me?.metrics?.showOnlineStatus !== false;
      const enabled = isOnlineStatusEnabled();
      const sw = $('resShowOnlineToggle');
      const desc = $('resShowOnlineDesc');
      if (sw) {
        sw.checked = enabled;
        sw.disabled = !adminAllowed;
      }
      if (desc) {
        desc.textContent = !adminAllowed
          ? 'Online / Offline status visibility is currently disabled by Admin.'
          : (enabled
            ? 'ON — Showing live Online count, Online / Offline pills, and Online/Offline filters.'
            : 'OFF — Online & Offline indicators are hidden. Switch ON anytime to view live status.');
      }
      if ($('topOnlineBadge')) $('topOnlineBadge').style.display = enabled ? '' : 'none';
      if ($('kpiOnlinePill')) $('kpiOnlinePill').style.display = enabled ? '' : 'none';
      const pf = $('userPlanFilter');
      if (pf) {
        const optOn = pf.querySelector('option[value="online"]');
        const optOff = pf.querySelector('option[value="offline"]');
        if (optOn) optOn.hidden = !enabled;
        if (optOff) optOff.hidden = !enabled;
        if (!enabled && (pf.value === 'online' || pf.value === 'offline')) {
          pf.value = 'subscribed';
        }
      }
    }

    $('resShowOnlineToggle')?.addEventListener('change', (e) => {
      state.showOnlinePref = Boolean(e.target.checked);
      localStorage.setItem('resellerShowOnline', state.showOnlinePref ? '1' : '0');
      syncOnlineToggleUI();
      renderUsers();
      showToast(state.showOnlinePref ? 'Live Online / Offline status enabled' : 'Online / Offline status hidden');
    });

    function getUsdRate() {
      const r = Number(state.me?.billing?.usdRate || state.me?.billing?.usdtRate || 300);
      return Number.isFinite(r) && r >= 50 ? r : 300;
    }

    function fmtMoney(pkrVal, showAlt = false) {
      const pkr = Number(pkrVal || 0);
      const rate = getUsdRate();
      const usd = pkr / rate;
      const pkrStr = 'Rs. ' + Math.round(pkr).toLocaleString();
      const usdStr = '$' + usd.toFixed(2);
      if (state.currency === 'USD') {
        return showAlt ? (usdStr + ' (' + pkrStr + ')') : usdStr;
      }
      return showAlt ? (pkrStr + ' (' + usdStr + ')') : pkrStr;
    }

    function syncCurrencyUI() {
      document.querySelectorAll('.curr-btn').forEach((b) => {
        b.classList.toggle('active', b.dataset.curr === state.currency);
      });
      const isUsd = state.currency === 'USD';
      const rate = getUsdRate();
      if ($('payAmountLabel')) {
        $('payAmountLabel').textContent = isUsd
          ? ('Amount (USD $) · 1$ = ' + rate + ' PKR')
          : ('Amount (PKR) · 1$ = ' + rate + ' PKR');
      }
      if ($('payAmountInput')) {
        $('payAmountInput').placeholder = isUsd ? 'e.g. 50' : 'e.g. 10000';
      }
      const chipsWrap = $('payAmtChips');
      if (chipsWrap) {
        const chips = isUsd
          ? [[10, '$10'], [25, '$25'], [50, '$50'], [100, '$100'], [200, '$200']]
          : [[2000, 'Rs. 2,000'], [5000, 'Rs. 5,000'], [10000, 'Rs. 10,000'], [20000, 'Rs. 20,000'], [50000, 'Rs. 50,000']];
        chipsWrap.innerHTML = chips.map(([v, lbl]) =>
          '<button type="button" class="chip pay-amt-chip" data-amt="' + v + '">' + lbl + '</button>'
        ).join('');
      }
      updatePayEquivHint();
    }

    function updatePayEquivHint() {
      const hint = $('payEquivHint');
      if (!hint) return;
      const val = parseFloat($('payAmountInput')?.value || '0');
      const rate = getUsdRate();
      if (!Number.isFinite(val) || val <= 0) {
        hint.textContent = 'Exchange rate set by Admin: 1 USD ($) = ' + rate + ' PKR';
        return;
      }
      if (state.currency === 'USD') {
        hint.textContent = '$' + val.toFixed(2) + ' USD = Rs. ' + Math.round(val * rate).toLocaleString() + ' PKR (at 1$ = ' + rate + ' PKR)';
      } else {
        hint.textContent = 'Rs. ' + Math.round(val).toLocaleString() + ' PKR = $' + (val / rate).toFixed(2) + ' USD (at 1$ = ' + rate + ' PKR)';
      }
    }

    document.querySelectorAll('.curr-btn').forEach((b) => {
      b.addEventListener('click', () => {
        state.currency = b.dataset.curr === 'USD' ? 'USD' : 'PKR';
        localStorage.setItem('resellerCurrency', state.currency);
        if ($('payAmountInput')) $('payAmountInput').value = '';
        syncCurrencyUI();
        if (state.me) {
          renderMe();
          renderPayments();
          updateBulkCostPreview();
        }
      });
    });

    $('payAmtChips')?.addEventListener('click', (e) => {
      const chip = e.target.closest('.pay-amt-chip');
      if (chip && $('payAmountInput')) {
        $('payAmountInput').value = chip.dataset.amt;
        document.querySelectorAll('.pay-amt-chip').forEach((c) => c.classList.toggle('active', c === chip));
        updatePayEquivHint();
      }
    });
    $('payAmountInput')?.addEventListener('input', () => {
      document.querySelectorAll('.pay-amt-chip').forEach((c) => c.classList.remove('active'));
      updatePayEquivHint();
    });

    $('toggleLoginPassBtn')?.addEventListener('click', () => {
      const inp = $('loginPassword');
      if (!inp) return;
      inp.type = inp.type === 'password' ? 'text' : 'password';
    });

    let toastTimer = null;
    function showToast(msg, isErr = false) {
      const el = $('toast');
      el.textContent = String(msg || '');
      el.className = 'toast' + (isErr ? ' error' : '');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => el.classList.add('hidden'), 3800);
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

    function copyText(txt, okMsg = 'Copied to clipboard') {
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
      document.querySelectorAll('.nav-tab, .mnav-btn').forEach((b) => {
        b.classList.toggle('active', b.dataset.tab === tabName);
      });
      document.querySelectorAll('.tab-pane').forEach((p) => {
        p.classList.toggle('hidden', p.id !== ('tab-' + tabName));
      });
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    document.querySelectorAll('.nav-tab, .mnav-btn').forEach((b) => {
      b.addEventListener('click', () => switchTab(b.dataset.tab));
    });
    $('jumpBulkBtn').addEventListener('click', () => switchTab('bulk'));
    $('jumpTopupBtn').addEventListener('click', () => switchTab('wallet'));
    $('kpiQuickTopupBtn').addEventListener('click', () => switchTab('wallet'));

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
      showToast('Signed out');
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
        if (notify) showToast('Synced latest wallet & user balances');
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
      const totalUsers = Number(mt.subscribedUsers ?? mt.totalUsers ?? 0);
      const demoUsers = Number(mt.demoUsersCount ?? mt.demoPlans ?? 0);
      const onlineNow = Number(mt.totalOnlineNow ?? mt.onlineUsersNow ?? 0);
      const allowedUsers = Math.max(1, Number(r.allowedUsers || 50));
      const quotaPct = Math.min(100, Math.round((totalUsers / allowedUsers) * 100));

      $('topResellerName').textContent = r.name || 'Reseller Portal';
      $('topResellerEmail').textContent = r.email || '';
      $('topWalletBadge').textContent = 'Wallet: ' + fmtMoney(wallet);
      $('topQuotaBadge').textContent = 'Quota: ' + totalUsers + ' / ' + allowedUsers;
      if ($('topOnlineText')) $('topOnlineText').textContent = onlineNow + ' Online';
      if ($('topOnlineDot')) $('topOnlineDot').classList.toggle('idle', onlineNow <= 0);
      if ($('kpiOnlineText')) $('kpiOnlineText').textContent = onlineNow + ' Online Now';
      if ($('kpiOnlineDot')) $('kpiOnlineDot').classList.toggle('idle', onlineNow <= 0);
      if ($('tabUsersCount')) $('tabUsersCount').textContent = String(totalUsers);
      syncOnlineToggleUI();

      $('kpiWallet').textContent = fmtMoney(wallet);
      $('kpiDue').textContent = fmtMoney(due);
      $('kpiDue').style.color = due > 0 ? (b.isOverdue ? '#f87171' : '#fbbf24') : '#34d399';
      $('kpiPaidSub').textContent = 'Paid: ' + fmtMoney(paid) + ' · Charges: ' + fmtMoney(b.totalCharges || 0);
      $('kpiUsers').textContent = totalUsers + ' / ' + allowedUsers;
      if ($('kpiQuotaFill')) $('kpiQuotaFill').style.width = quotaPct + '%';
      $('kpiActiveSub').textContent = 'Active: ' + (mt.activeUsers || 0) + ' · Expired: ' + (mt.expiredUsers || 0) + (demoUsers > 0 ? (' · Demo: ' + demoUsers) : '');
      $('kpiRates').textContent = 'Pro ' + fmtMoney(rates.pro || 500) + ' · Max ' + fmtMoney(rates.max || 800);
      $('kpiCreditsSub').textContent = '1$ = ' + getUsdRate() + ' PKR · Pro ' + Math.round((pc.pro || 25000) / 1000) + 'k · Max ' + Math.round((pc.max || 45000) / 1000) + 'k Cr';
      syncCurrencyUI();

      // Multi-device dropdown visibility
      const allowMulti = Boolean(r.allowMultiDevice);
      $('bulkDevicesField').style.display = allowMulti ? '' : 'none';
      $('uDevicesField').style.display = allowMulti ? '' : 'none';

      // Plan labels
      const pd = b.planDurations || { pro: 20, max: 30 };
      const planOptsHtml =
        '<option value="pro">PRO Plan (' + (pd.pro || 20) + 'd · ' + fmtMoney(rates.pro || 500) + ')</option>' +
        '<option value="max">MAX Plan (' + (pd.max || 30) + 'd · ' + fmtMoney(rates.max || 800) + ')</option>' +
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
        bcEl.innerHTML =
          '<div class="notice-icon"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg></div>' +
          '<div><strong>' + esc(bc.title || 'Admin Notice') + '</strong><div style="margin-top:2px;color:var(--text-2);">' + esc(bc.message || '') + '</div></div>';
        bcEl.classList.remove('hidden');
      } else {
        bcEl.classList.add('hidden');
      }

      // Bank details
      const bk = m.bankDetails || {};
      const rows = [
        ['Bank / Payment Method', bk.bankName || 'Contact Admin'],
        ['Account Title', bk.accountTitle || '-'],
        ['Account Number', bk.accountNumber || '-'],
        ['IBAN / Wallet ID', bk.iban || '-'],
      ];
      $('bankDetailsBox').innerHTML = rows.map(([k, v]) =>
        '<div class="bank-row">' +
          '<div style="min-width:0;"><div class="bank-lbl">' + esc(k) + '</div><div class="bank-val">' + esc(v) + '</div></div>' +
          (v && v !== '-' ? '<button type="button" class="btn btn-ghost btn-xs copy-bank-btn" data-val="' + esc(v) + '">Copy</button>' : '') +
        '</div>'
      ).join('') + (bk.instructions ? '<div style="font-size:12.5px;color:var(--muted);padding:6px 2px;line-height:1.5;">' + esc(bk.instructions) + '</div>' : '');
    }

    $('bankDetailsBox').addEventListener('click', (e) => {
      const btn = e.target.closest('.copy-bank-btn');
      if (!btn) return;
      copyText(btn.dataset.val || '', 'Account detail copied');
      const old = btn.textContent;
      btn.textContent = 'Copied';
      setTimeout(() => { btn.textContent = old; }, 1400);
    });

    function buildClientWelcome(u) {
      const pd = (state.me?.billing?.planDurations) || { pro: 20, max: 30 };
      const pLow = String(u.plan || 'pro').toLowerCase();
      const days = pLow === 'demo' ? '2 Hours' : String(u.daysRemaining || (pLow === 'max' ? (pd.max || 30) : (pd.pro || 20)));
      const tpl = state.template || 'Welcome to PakFlow!\n\nWebsite: {{site_link}}\nEmail: {{email}}\nPassword: {{password}}\nPlan: {{plan}} ({{days}} Days)';
      return tpl
        .replace(/\{\{\s*site_link\s*\}\}/gi, location.origin)
        .replace(/\{\{\s*email\s*\}\}/gi, u.email || '')
        .replace(/\{\{\s*password\s*\}\}/gi, u.plainPasswordHint || u.password || '(set by reseller)')
        .replace(/\{\{\s*plan\s*\}\}/gi, String(u.plan || 'PRO').toUpperCase())
        .replace(/\{\{\s*days\s*\}\}/gi, days);
    }

    function renderUsers() {
      const q = ($('userSearchInput')?.value || '').trim().toLowerCase();
      const pf = $('userPlanFilter')?.value || 'subscribed';
      const subCount = state.users.filter((u) => !(u.isDemo || String(u.plan || '').toLowerCase() === 'demo')).length;
      const demoCount = state.users.length - subCount;
      const demoOpt = $('userPlanFilter')?.querySelector('option[value="demo"]');
      if (demoOpt) {
        demoOpt.textContent = demoCount > 0 ? ('Demo Trials Only (' + demoCount + ' · Upgrade Ready)') : 'Demo Trials Only';
      }
      const list = state.users.filter((u) => {
        const isD = Boolean(u.isDemo || String(u.plan || '').toLowerCase() === 'demo');
        if (pf === 'online' && !u.isOnline) return false;
        if (pf === 'offline' && u.isOnline) return false;
        if (pf === 'subscribed' && isD) return false;
        if (pf !== 'all' && pf !== 'subscribed' && pf !== 'online' && pf !== 'offline' && String(u.plan || '').toLowerCase() !== pf) return false;
        if (q) {
          const hay = ((u.email || '') + ' ' + (u.name || '') + ' ' + (u.plainPasswordHint || '')).toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });
      if ($('tabUsersCount')) $('tabUsersCount').textContent = String(subCount);

      const tb = $('usersTableBody');
      const ml = $('usersMobileList');
      if (!list.length) {
        tb.innerHTML = '<tr><td colspan="5" class="empty-state">No users found. Use <strong>Add User</strong> or <strong>Bulk Generate</strong> to create accounts.</td></tr>';
        ml.innerHTML = '<div class="empty-state">No users found. Tap <strong>Add User</strong> or <strong>Bulk Generate</strong> above.</div>';
        return;
      }

      tb.innerHTML = list.map((u) => {
        const pLow = String(u.plan || 'pro').toLowerCase();
        const planBadge = pLow === 'max' ? 'badge-purple' : (pLow === 'demo' ? 'badge-amber' : 'badge-emerald');
        const isD = Boolean(u.isDemo || pLow === 'demo');
        const payBadge = isD
          ? '<span class="badge badge-muted">Demo Trial</span>'
          : (u.isPaid
            ? '<span class="badge badge-emerald">Paid</span>'
            : (u.isUnpaidOverdue ? '<span class="badge badge-rose">Overdue</span>' : '<span class="badge badge-amber">Grace</span>'));
        const exp = u.planExpiresAt ? new Date(u.planExpiresAt).toLocaleDateString() : '-';
        const daysTxt = Number(u.daysRemaining || 0) > 0 ? (u.daysRemaining + 'd left') : 'Expired';
        const daysColor = Number(u.daysRemaining || 0) > 0 ? 'var(--text)' : '#fca5a5';
        const showOn = isOnlineStatusEnabled();
        const onlineTag = !showOn
          ? ''
          : (u.isOnline
            ? ' <span class="badge badge-emerald" style="padding:2px 7px;font-size:10px;vertical-align:middle;"><span class="online-dot"></span>Online' + (u.onlineClientType ? (' · ' + esc(String(u.onlineClientType).toUpperCase())) : '') + '</span>'
            : ' <span class="badge badge-muted" style="padding:2px 7px;font-size:10px;vertical-align:middle;"><span class="online-dot idle"></span>Offline</span>');
        return (
          '<tr>' +
            '<td><div style="font-weight:700;">' + esc(u.email) + onlineTag + '</div>' +
            '<div class="mono" style="font-size:11.5px;color:var(--muted);margin-top:2px;">Pass: ' + esc(u.plainPasswordHint || '••••') + (u.name ? (' · ' + esc(u.name)) : '') + '</div></td>' +
            '<td><span class="badge ' + planBadge + '">' + esc(pLow.toUpperCase()) + '</span>' +
            '<div class="mono" style="font-size:11.5px;color:var(--muted);margin-top:4px;">' + Number(u.credits ?? 0).toLocaleString() + ' Cr</div></td>' +
            '<td><div style="font-weight:700;color:' + daysColor + ';">' + esc(daysTxt) + '</div><div style="font-size:11px;color:var(--muted);">' + esc(exp) + '</div></td>' +
            '<td>' + payBadge + '</td>' +
            '<td><div class="actions-row">' +
              (isD ? '<button type="button" class="btn btn-primary btn-xs" data-u-act="upgrade" data-id="' + u.id + '">Upgrade</button>' : '') +
              '<button type="button" class="btn btn-emerald btn-xs" data-u-act="copy" data-id="' + u.id + '">Copy Login</button>' +
              '<button type="button" class="btn btn-danger btn-xs" data-u-act="del" data-id="' + u.id + '">Delete</button>' +
            '</div></td>' +
          '</tr>'
        );
      }).join('');

      ml.innerHTML = list.map((u) => {
        const pLow = String(u.plan || 'pro').toLowerCase();
        const planBadge = pLow === 'max' ? 'badge-purple' : (pLow === 'demo' ? 'badge-amber' : 'badge-emerald');
        const isD = Boolean(u.isDemo || pLow === 'demo');
        const payBadge = isD
          ? '<span class="badge badge-muted">Demo Trial</span>'
          : (u.isPaid
            ? '<span class="badge badge-emerald">Paid</span>'
            : (u.isUnpaidOverdue ? '<span class="badge badge-rose">Overdue</span>' : '<span class="badge badge-amber">Grace</span>'));
        const daysTxt = Number(u.daysRemaining || 0) > 0 ? (u.daysRemaining + 'd left') : 'Expired';
        const showOnM = isOnlineStatusEnabled();
        const mOnlineTag = !showOnM
          ? ''
          : (u.isOnline
            ? ' <span class="badge badge-emerald" style="padding:2px 6px;font-size:10px;vertical-align:middle;"><span class="online-dot"></span>Online</span>'
            : ' <span class="badge badge-muted" style="padding:2px 6px;font-size:10px;vertical-align:middle;"><span class="online-dot idle"></span>Offline</span>');
        return (
          '<article class="m-item">' +
            '<div class="m-item-head">' +
              '<div style="min-width:0;">' +
                '<div class="m-email">' + esc(u.email) + mOnlineTag + '</div>' +
                '<div class="m-sub mono">Pass: ' + esc(u.plainPasswordHint || '••••') + (u.name ? (' · ' + esc(u.name)) : '') + '</div>' +
              '</div>' +
              payBadge +
            '</div>' +
            '<div class="m-meta-row">' +
              '<div><div class="m-meta-lbl">Plan</div><div class="m-meta-val"><span class="badge ' + planBadge + '" style="padding:2px 7px;font-size:10.5px;">' + esc(pLow.toUpperCase()) + '</span></div></div>' +
              '<div><div class="m-meta-lbl">Credits</div><div class="m-meta-val mono">' + Number(u.credits ?? 0).toLocaleString() + '</div></div>' +
              '<div><div class="m-meta-lbl">Expiry</div><div class="m-meta-val">' + esc(daysTxt) + '</div></div>' +
            '</div>' +
            '<div class="m-actions">' +
              (isD ? '<button type="button" class="btn btn-primary btn-sm" data-u-act="upgrade" data-id="' + u.id + '">Upgrade to Pro/Max</button>' : '') +
              '<button type="button" class="btn btn-emerald btn-sm" data-u-act="copy" data-id="' + u.id + '">Copy Login Message</button>' +
              '<button type="button" class="btn btn-danger btn-sm" data-u-act="del" data-id="' + u.id + '">Delete</button>' +
            '</div>' +
          '</article>'
        );
      }).join('');
    }
    $('userSearchInput').addEventListener('input', renderUsers);
    $('userPlanFilter').addEventListener('change', renderUsers);

    async function handleUserActionClick(e) {
      const btn = e.target.closest('button[data-u-act]');
      if (!btn) return;
      const id = Number(btn.dataset.id);
      const u = state.users.find((x) => Number(x.id) === id);
      if (!u) return;
      if (btn.dataset.uAct === 'copy') {
        copyText(buildClientWelcome(u), 'Welcome login copied for ' + u.email);
      } else if (btn.dataset.uAct === 'upgrade') {
        openUpgradeDemoModal(u);
      } else if (btn.dataset.uAct === 'del') {
        if (!confirm('Delete user ' + u.email + '?')) return;
        btn.disabled = true;
        try {
          await api('/reseller/users/' + id, { method: 'DELETE' });
          showToast('User deleted');
          await loadAllData(false);
        } catch (err) { showToast(err.message, true); btn.disabled = false; }
      }
    }
    $('usersTableBody').addEventListener('click', handleUserActionClick);
    $('usersMobileList').addEventListener('click', handleUserActionClick);

    // Single User Modal
    function openUserModal() {
      $('editUserId').value = '';
      $('uNameInput').value = '';
      $('uEmailInput').value = '';
      $('uPassInput').value = '';
      $('userModal').classList.remove('hidden');
      setTimeout(() => $('uEmailInput')?.focus(), 40);
    }
    function closeUserModal() {
      $('userModal').classList.add('hidden');
    }
    $('openAddUserBtn').addEventListener('click', openUserModal);
    $('closeUserModalBtn').addEventListener('click', closeUserModal);
    $('cancelUserModalBtn').addEventListener('click', closeUserModal);
    $('userModal').addEventListener('click', (e) => { if (e.target === $('userModal')) closeUserModal(); });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        if (!$('userModal').classList.contains('hidden')) closeUserModal();
        if ($('upgradeDemoModal') && !$('upgradeDemoModal').classList.contains('hidden')) closeUpgradeDemoModal();
      }
    });

    // Upgrade Demo Modal
    function getSelectedUpgradePlan() {
      const checked = document.querySelector('input[name="upgPlanChoice"]:checked');
      return (checked && checked.value === 'max') ? 'max' : 'pro';
    }
    function syncUpgradeDemoPreview() {
      const plan = getSelectedUpgradePlan();
      const b = state.me?.billing || {};
      const r = state.me?.reseller || {};
      const rates = b.rates || { pro: 500, max: 800 };
      const pc = b.planCredits || { pro: 25000, max: 45000 };
      const pd = b.planDurations || { pro: 20, max: 30 };
      const allowMulti = Boolean(r.allowMultiDevice);
      const devs = allowMulti ? Math.max(1, parseInt($('upgDevicesSelect')?.value || '1', 10) || 1) : 1;

      const proCr = Number(pc.pro || 25000);
      const maxCr = Number(pc.max || 45000);
      const proDays = Number(pd.pro || 20);
      const maxDays = Number(pd.max || 30);
      const proRate = Number(rates.pro || 500) * devs;
      const maxRate = Number(rates.max || 800) * devs;

      if ($('upgProSpec')) $('upgProSpec').textContent = proCr.toLocaleString() + ' Credits · ' + proDays + ' Days';
      if ($('upgMaxSpec')) $('upgMaxSpec').textContent = maxCr.toLocaleString() + ' Credits · ' + maxDays + ' Days';
      if ($('upgProPrice')) $('upgProPrice').textContent = fmtMoney(proRate) + (devs > 1 ? (' (' + devs + ' Dev)') : '');
      if ($('upgMaxPrice')) $('upgMaxPrice').textContent = fmtMoney(maxRate) + (devs > 1 ? (' (' + devs + ' Dev)') : '');

      if ($('upgCardPro')) $('upgCardPro').classList.toggle('is-selected', plan === 'pro');
      if ($('upgCardMax')) $('upgCardMax').classList.toggle('is-selected', plan === 'max');
      if ($('upgDevicesField')) $('upgDevicesField').style.display = allowMulti ? '' : 'none';

      const chosenCost = plan === 'max' ? maxRate : proRate;
      const chosenCr = plan === 'max' ? maxCr : proCr;
      const chosenDays = plan === 'max' ? maxDays : proDays;
      const wallet = Number(b.walletBalance || 0);
      const walletNote = wallet >= chosenCost
        ? ('Covered by Wallet (Remaining: ' + fmtMoney(wallet - chosenCost) + ')')
        : ('Added to Balance Due (3-day grace active)');

      if ($('upgCostSummary')) {
        $('upgCostSummary').innerHTML =
          '<strong style="color:#fff;">' + plan.toUpperCase() + ' Upgrade:</strong> ' +
          chosenCr.toLocaleString() + ' Credits · ' + chosenDays + ' Days · ' +
          '<strong style="color:#34d399;">' + fmtMoney(chosenCost) + '</strong>' +
          '<div style="font-size:11.5px;color:var(--muted);margin-top:3px;">' + esc(walletNote) + '</div>';
      }
      if ($('confirmUpgradeDemoBtn')) {
        $('confirmUpgradeDemoBtn').textContent = 'Upgrade to ' + plan.toUpperCase() + ' Plan (' + fmtMoney(chosenCost) + ')';
      }
    }
    function openUpgradeDemoModal(u) {
      if (!u || !$('upgradeDemoModal')) return;
      $('upgDemoUserId').value = String(u.id);
      $('upgDemoUserEmail').textContent = u.email || ('User #' + u.id);
      $('upgDemoUserMeta').textContent = (u.name ? (u.name + ' · ') : '') + 'Same email & password stays active — upgraded to full credits & days immediately.';
      const proRadio = document.querySelector('input[name="upgPlanChoice"][value="pro"]');
      if (proRadio) proRadio.checked = true;
      if ($('upgDevicesSelect')) $('upgDevicesSelect').value = '1';
      syncUpgradeDemoPreview();
      $('upgradeDemoModal').classList.remove('hidden');
    }
    function closeUpgradeDemoModal() {
      if ($('upgradeDemoModal')) $('upgradeDemoModal').classList.add('hidden');
    }
    if ($('closeUpgradeDemoBtn')) $('closeUpgradeDemoBtn').addEventListener('click', closeUpgradeDemoModal);
    if ($('cancelUpgradeDemoBtn')) $('cancelUpgradeDemoBtn').addEventListener('click', closeUpgradeDemoModal);
    if ($('upgradeDemoModal')) {
      $('upgradeDemoModal').addEventListener('click', (e) => { if (e.target === $('upgradeDemoModal')) closeUpgradeDemoModal(); });
    }
    document.querySelectorAll('input[name="upgPlanChoice"]').forEach((r) => {
      r.addEventListener('change', syncUpgradeDemoPreview);
    });
    if ($('upgDevicesSelect')) $('upgDevicesSelect').addEventListener('change', syncUpgradeDemoPreview);
    if ($('upgradeDemoForm')) {
      $('upgradeDemoForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const uid = Number($('upgDemoUserId')?.value || 0);
        if (!uid) return;
        const plan = getSelectedUpgradePlan();
        const allowMulti = Boolean(state.me?.reseller?.allowMultiDevice);
        const maxDevices = allowMulti ? Math.max(1, parseInt($('upgDevicesSelect')?.value || '1', 10) || 1) : 1;
        const btn = $('confirmUpgradeDemoBtn');
        btn.disabled = true;
        btn.textContent = 'Upgrading...';
        try {
          const res = await api('/reseller/users/' + uid, {
            method: 'PUT',
            body: JSON.stringify({ plan, maxDevices }),
          });
          closeUpgradeDemoModal();
          showToast(res.message || ('Demo upgraded to ' + plan.toUpperCase() + '!'));
          await loadAllData(false);
          // Switch to Subscribed filter so the newly upgraded PRO/MAX account is immediately visible
          if ($('userPlanFilter') && $('userPlanFilter').value === 'demo') {
            $('userPlanFilter').value = 'subscribed';
            renderUsers();
          }
        } catch (err) {
          showToast(err.message || 'Upgrade failed', true);
        } finally {
          btn.disabled = false;
          syncUpgradeDemoPreview();
        }
      });
    }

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
        closeUserModal();
        showToast(res.message || 'User created');
        if (res.user) copyText(buildClientWelcome(Object.assign({}, res.user, { password: payload.password })), 'User created & login copied');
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

      $('runBulkGenerateBtn').textContent = 'Generate ' + qty + ' Random ' + plan.toUpperCase() + ' User' + (qty > 1 ? 's' : '') + ' Now';
      $('bulkCostText').textContent = plan === 'demo'
        ? ('Batch Cost: FREE (' + qty + ' Demo accounts · 2h each)')
        : ('Batch Cost: ' + qty + ' × ' + fmtMoney(unitRate) + ' = ' + fmtMoney(totalCost, true));

      if (wallet > 0 && totalCost > 0) {
        const deduct = Math.min(wallet, totalCost);
        const remWallet = Math.max(0, wallet - totalCost);
        const remDue = Math.max(0, totalCost - wallet);
        $('bulkWalletAfterText').textContent = remDue > 0
          ? ('Wallet covers ' + fmtMoney(deduct) + ' · Due: ' + fmtMoney(remDue))
          : ('Wallet after: ' + fmtMoney(remWallet) + ' (100% Covered)');
        $('bulkWalletAfterText').style.color = remDue > 0 ? '#fcd34d' : '#6ee7b7';
      } else if (wallet > 0) {
        $('bulkWalletAfterText').textContent = 'Wallet Balance: ' + fmtMoney(wallet);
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
        showToast('Tick Random Emails & Passwords to generate bulk users.', true);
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
        $('bulkResultTitle').textContent = 'Generated ' + res.count + ' ' + plan.toUpperCase() + ' Accounts' +
          (res.deductedFromWallet > 0 ? (' · ' + fmtMoney(res.deductedFromWallet) + ' Deducted from Wallet') : '');
        $('bulkResultPre').textContent = res.copyText || buildBulkCompactText(res.created);
        $('bulkResultCard').classList.remove('hidden');
        $('bulkResultCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
        showToast(res.message || ('Generated ' + res.count + ' users'));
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
      copyText(state.lastBulk.copyText || '', 'Copied all ' + state.lastBulk.count + ' accounts with blank-line gaps');
    });
    $('copyBulkCompactBtn').addEventListener('click', () => {
      if (!state.lastBulk) return;
      copyText(buildBulkCompactText(state.lastBulk.created), 'Copied all emails & passwords with gaps');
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
      showToast('Downloaded .txt file');
    });

    // ── WALLET TOP-UP & PAYMENTS ──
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
      const rawAmt = parseFloat($('payAmountInput').value || '0');
      if (!Number.isFinite(rawAmt) || rawAmt <= 0) return showToast('Enter a valid amount', true);
      const rate = getUsdRate();
      const amountPkr = state.currency === 'USD' ? Math.round(rawAmt * rate) : Math.round(rawAmt);
      let noteTxt = $('payNoteInput').value.trim();
      if (state.currency === 'USD') {
        const usdTag = '[$' + rawAmt.toFixed(2) + ' USD @ ' + rate + ' PKR]';
        noteTxt = noteTxt ? (usdTag + ' ' + noteTxt) : usdTag;
      }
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
            amount: amountPkr,
            type: $('payTypeSelect').value || 'topup',
            note: noteTxt,
            proof,
          }),
        });
        $('payAmountInput').value = '';
        $('payNoteInput').value = '';
        if (fileIn) fileIn.value = '';
        document.querySelectorAll('.pay-amt-chip').forEach((c) => c.classList.remove('active'));
        updatePayEquivHint();
        showToast(res.message || 'Top-Up request submitted');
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
      const ml = $('paymentsMobileList');
      if (!state.payments.length) {
        tb.innerHTML = '<tr><td colspan="5" class="empty-state">No top-ups or payments submitted yet.</td></tr>';
        ml.innerHTML = '<div class="empty-state">No top-ups or payments submitted yet.</div>';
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
            '<td class="mono" style="font-weight:700;">' + fmtMoney(p.amount || 0, true) + '</td>' +
            '<td>' + esc(p.note || '-') + '</td>' +
            '<td>' + stBadge + '</td>' +
          '</tr>'
        );
      }).join('');

      ml.innerHTML = state.payments.map((p) => {
        const st = String(p.status || 'pending').toLowerCase();
        const stBadge = st === 'approved' ? '<span class="badge badge-emerald">Approved</span>'
          : (st === 'rejected' ? '<span class="badge badge-rose">Rejected</span>' : '<span class="badge badge-amber">Pending</span>');
        const isTopup = String(p.type || '').toLowerCase() === 'topup' || String(p.note || '').includes('[WALLET TOP-UP]');
        const typeBadge = isTopup ? '<span class="badge badge-emerald">Wallet Top-Up</span>' : '<span class="badge badge-muted">Dues Payment</span>';
        const dt = p.createdAt ? new Date(p.createdAt).toLocaleString() : '-';
        return (
          '<article class="m-item">' +
            '<div class="m-item-head">' +
              '<div><div class="mono" style="font-weight:800;font-size:14px;">' + fmtMoney(p.amount || 0, true) + '</div><div class="m-sub">' + esc(dt) + '</div></div>' +
              stBadge +
            '</div>' +
            '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">' +
              typeBadge +
              '<span style="font-size:12px;color:var(--muted);word-break:break-word;">' + esc(p.note || '-') + '</span>' +
            '</div>' +
          '</article>'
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
        showToast(res.message || 'Welcome template saved');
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
        showToast(res.message || 'Password updated');
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    function jumpToOnlineUsersFilter() {
      switchTab('users');
      if ($('userPlanFilter')) {
        $('userPlanFilter').value = 'online';
        renderUsers();
      }
    }
    $('topOnlineBadge')?.addEventListener('click', jumpToOnlineUsersFilter);
    $('kpiOnlinePill')?.addEventListener('click', jumpToOnlineUsersFilter);

    // Auto-refresh live online count every 45s while portal tab is visible
    setInterval(() => {
      if (state.token && !document.hidden && !$('portalView').classList.contains('hidden')) {
        loadAllData(false);
      }
    }, 45000);

    // Boot
    syncCurrencyUI();
    syncOnlineToggleUI();
    if (state.token) {
      bootPortal();
    }
  </script>
</body>
</html>
