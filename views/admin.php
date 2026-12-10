<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PakFlow Admin Console</title>
  <link rel="icon" href="/flowbypak-logo.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --bg: #0b1120;
      --bg-elevated: #0f172a;
      --card: #111827;
      --card-hover: #162033;
      --muted-bg: #1e293b;
      --border: rgba(148, 163, 184, 0.14);
      --border-strong: rgba(148, 163, 184, 0.26);
      --text: #f8fafc;
      --text-secondary: #cbd5e1;
      --text-muted: #94a3b8;
      --primary: #2563eb;
      --primary-hover: #3b82f6;
      --emerald: #10b981;
      --amber: #f59e0b;
      --rose: #ef4444;
      --sidebar-w: 248px;
      --radius: 12px;
      --radius-sm: 8px;
      --font-sans: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      --font-mono: "JetBrains Mono", ui-monospace, SFMono-Regular, Menlo, monospace;
    }
    @media (max-width: 1360px) and (min-width: 1121px) {
      :root { --sidebar-w: 228px; }
    }
    html, body {
      min-height: 100%;
      background: var(--bg);
      color: var(--text);
      font-family: var(--font-sans);
      font-size: 14px;
      line-height: 1.5;
      -webkit-font-smoothing: antialiased;
      overflow-x: hidden;
    }
    /* Custom slim dark scrollbars everywhere (no thick white Windows bars) */
    * {
      scrollbar-width: thin;
      scrollbar-color: rgba(148, 163, 184, 0.28) transparent;
    }
    *::-webkit-scrollbar { width: 6px; height: 6px; }
    *::-webkit-scrollbar-track { background: transparent; }
    *::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.28); border-radius: 999px; }
    *::-webkit-scrollbar-thumb:hover { background: rgba(148, 163, 184, 0.45); }

    .hidden { display: none !important; }
    button, input, select, textarea { font-family: inherit; }
    button:focus-visible, a:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible {
      outline: 2px solid var(--primary-hover);
      outline-offset: 2px;
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { transition: none !important; animation: none !important; }
    }

    /* ── Login Screen ── */
    .login-shell {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      background:
        radial-gradient(ellipse 65% 50% at 50% 0%, rgba(37, 99, 235, 0.16), transparent 65%),
        var(--bg);
    }
    .login-card {
      width: 100%;
      max-width: 420px;
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 32px 28px;
      box-shadow: 0 24px 64px rgba(0, 0, 0, 0.45);
    }
    .login-brand { display: flex; align-items: center; gap: 12px; margin-bottom: 24px; }
    .login-brand img {
      width: 40px; height: 40px; border-radius: 10px;
      border: 1px solid var(--border-strong); object-fit: cover;
    }
    .login-brand h1 { font-size: 18px; font-weight: 800; letter-spacing: -0.02em; }
    .login-brand p { font-size: 12px; color: var(--text-muted); }

    /* ── App Shell (Desktop Sidebar + Collapsible Drawer <= 1120px) ── */
    .shell { display: flex; min-height: 100vh; width: 100%; }
    .sidebar-backdrop {
      position: fixed; inset: 0; z-index: 40;
      background: rgba(2, 6, 23, 0.72); backdrop-filter: blur(4px);
    }
    .sidebar {
      position: fixed; top: 0; left: 0; bottom: 0;
      width: var(--sidebar-w); z-index: 50;
      background: var(--bg-elevated);
      border-right: 1px solid var(--border);
      display: flex; flex-direction: column;
      transition: transform 0.2s ease;
    }
    @media (max-width: 1120px) {
      .sidebar { transform: translateX(-100%); width: 260px; }
      .sidebar.is-open { transform: translateX(0); }
    }
    .sidebar-head {
      height: 62px; padding: 0 16px;
      display: flex; align-items: center; justify-content: space-between;
      border-bottom: 1px solid var(--border); flex-shrink: 0;
    }
    .brand-link { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); min-width: 0; }
    .brand-link img {
      width: 30px; height: 30px; border-radius: 8px;
      border: 1px solid var(--border-strong); object-fit: cover; flex-shrink: 0;
    }
    .brand-title { font-size: 15px; font-weight: 800; letter-spacing: -0.02em; line-height: 1.1; }
    .brand-sub { font-size: 11px; color: var(--text-muted); font-weight: 500; }
    .sidebar-nav {
      flex: 1; overflow-y: auto; padding: 10px 10px 14px;
      display: flex; flex-direction: column; gap: 2px;
    }
    .nav-group-label {
      font-size: 10px; font-weight: 700; text-transform: uppercase;
      letter-spacing: 0.07em; color: #64748b; padding: 11px 10px 5px;
    }
    .nav-group-label:first-child { padding-top: 2px; }
    .nav-btn {
      width: 100%; display: flex; align-items: center; gap: 9px;
      padding: 8px 10px; border-radius: var(--radius-sm);
      border: 1px solid transparent; background: transparent;
      color: var(--text-muted); font-size: 12.75px; font-weight: 600;
      cursor: pointer; text-align: left; text-decoration: none;
      transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .nav-btn > span:first-of-type { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .nav-btn svg { width: 16px; height: 16px; flex-shrink: 0; opacity: 0.85; }
    .nav-btn:hover { background: rgba(255, 255, 255, 0.04); color: var(--text); }
    .nav-btn.active {
      background: rgba(37, 99, 235, 0.14);
      border-color: rgba(59, 130, 246, 0.28);
      color: #ffffff;
    }
    .nav-btn.active svg { color: #60a5fa; opacity: 1; }
    .nav-badge {
      margin-left: auto; font-family: var(--font-mono); font-size: 10.5px; font-weight: 600;
      padding: 1px 6px; border-radius: 999px; background: var(--muted-bg); color: var(--text-secondary);
      flex-shrink: 0;
    }
    .nav-badge.warn { background: rgba(245, 158, 11, 0.18); color: #fcd34d; }
    .sidebar-foot {
      padding: 10px; border-top: 1px solid var(--border);
      display: flex; flex-direction: column; gap: 3px; flex-shrink: 0;
    }

    /* ── Main Column ── */
    .main-col { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    @media (min-width: 1121px) {
      .main-col { padding-left: var(--sidebar-w); }
    }
    .topbar {
      position: sticky; top: 0; z-index: 30;
      min-height: 62px; padding: 10px 22px;
      background: rgba(11, 17, 32, 0.9);
      backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
      gap: 10px; flex-wrap: wrap;
    }
    .topbar-left { display: flex; align-items: center; gap: 11px; min-width: 0; flex: 1; }
    .menu-toggle {
      display: inline-flex; align-items: center; justify-content: center;
      width: 36px; height: 36px; border-radius: var(--radius-sm);
      border: 1px solid var(--border); background: var(--card); color: var(--text);
      cursor: pointer; flex-shrink: 0;
    }
    @media (min-width: 1121px) { .menu-toggle { display: none; } }
    .page-title { font-size: 16.5px; font-weight: 800; letter-spacing: -0.02em; color: var(--text); line-height: 1.2; }
    .page-sub { font-size: 12px; color: var(--text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .topbar-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

    .countdown-pill {
      display: inline-flex; align-items: center; gap: 7px;
      padding: 6px 11px; border-radius: var(--radius-sm);
      background: var(--card); border: 1px solid var(--border-strong);
      color: var(--text-secondary); font-family: var(--font-mono);
      font-size: 11.5px; font-weight: 600; cursor: pointer;
    }
    .countdown-pill:hover { border-color: #60a5fa; background: var(--card-hover); color: #fff; }
    .status-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--emerald); flex-shrink: 0; }
    .maint-pill {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 5px 10px; border-radius: 999px;
      background: rgba(239, 68, 68, 0.16); border: 1px solid rgba(239, 68, 68, 0.38);
      color: #fca5a5; font-size: 11.5px; font-weight: 700; cursor: pointer;
    }

    .workspace {
      width: 100%; max-width: 1480px; margin: 0 auto;
      padding: 20px 22px; display: flex; flex-direction: column; gap: 18px; min-width: 0;
    }
    @media (max-width: 768px) {
      .topbar { padding: 10px 14px; }
      .workspace { padding: 14px; gap: 14px; }
      .page-sub { display: none; }
    }

    /* ── Buttons ── */
    .btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 6px;
      padding: 8px 13px; border-radius: var(--radius-sm);
      border: 1px solid transparent; font-size: 12.75px; font-weight: 600;
      cursor: pointer; text-decoration: none; white-space: nowrap;
      transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease, opacity 0.15s ease;
    }
    .btn svg { width: 15px; height: 15px; flex-shrink: 0; }
    .btn:disabled { opacity: 0.55; cursor: not-allowed; }
    .btn-primary { background: var(--primary); color: #ffffff; }
    .btn-primary:hover { background: var(--primary-hover); }
    .btn-emerald { background: var(--emerald); color: #052e16; font-weight: 700; }
    .btn-emerald:hover { background: #34d399; }
    .btn-amber { background: var(--amber); color: #1c1917; font-weight: 700; }
    .btn-amber:hover { background: #fbbf24; }
    .btn-danger { background: rgba(239, 68, 68, 0.14); border-color: rgba(239, 68, 68, 0.3); color: #fca5a5; }
    .btn-danger:hover { background: rgba(239, 68, 68, 0.24); color: #fff; }
    .btn-ghost { background: var(--card); border-color: var(--border); color: var(--text-secondary); }
    .btn-ghost:hover { background: var(--muted-bg); border-color: var(--border-strong); color: #fff; }
    .btn-sm { padding: 5px 9px; font-size: 11.75px; }
    .btn-xs { padding: 3px 7px; font-size: 11px; border-radius: 6px; }
    .btn-icon { padding: 7px; }

    /* ── Cards, Subtabs & Grids ── */
    .card {
      background: var(--card); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 18px; min-width: 0;
    }
    @media (max-width: 640px) { .card { padding: 14px; } }
    .card-head {
      display: flex; align-items: flex-start; justify-content: space-between;
      gap: 12px; flex-wrap: wrap; margin-bottom: 14px;
    }
    .card-title { font-size: 15px; font-weight: 700; color: var(--text); letter-spacing: -0.01em; }
    .card-desc { font-size: 12.25px; color: var(--text-muted); margin-top: 2px; }

    .subtabs {
      display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
      padding: 5px; border-radius: 10px;
      background: var(--bg-elevated); border: 1px solid var(--border);
      margin-bottom: 16px;
    }
    .subtab-btn {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 7px 13px; border-radius: 7px; border: 1px solid transparent;
      background: transparent; color: var(--text-muted);
      font-size: 12.5px; font-weight: 600; cursor: pointer;
      transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .subtab-btn:hover { color: var(--text); background: rgba(255, 255, 255, 0.04); }
    .subtab-btn.active {
      background: rgba(37, 99, 235, 0.16);
      border-color: rgba(59, 130, 246, 0.34);
      color: #ffffff;
    }

    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 12px;
    }
    .kpi-grid.kpi-grid-5 {
      grid-template-columns: repeat(6, minmax(0, 1fr));
    }
    @media (max-width: 1380px) {
      .kpi-grid.kpi-grid-5 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 1279px) {
      .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .kpi-grid.kpi-grid-5 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 820px) {
      .kpi-grid.kpi-grid-5 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 560px) {
      .kpi-grid, .kpi-grid.kpi-grid-5 { grid-template-columns: 1fr; }
    }

    .kpi-card {
      background: var(--card); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 15px 16px;
      display: flex; flex-direction: column; gap: 7px;
      min-width: 0; overflow: hidden;
    }
    .kpi-top {
      display: flex; align-items: center; justify-content: space-between; gap: 8px;
      color: var(--text-muted); font-size: 12px; font-weight: 600;
    }
    .kpi-icon {
      width: 30px; height: 30px; border-radius: 8px; background: var(--muted-bg);
      display: flex; align-items: center; justify-content: center; color: #60a5fa; flex-shrink: 0;
    }
    .kpi-icon.emerald { color: #34d399; background: rgba(16, 185, 129, 0.12); }
    .kpi-icon.amber { color: #fbbf24; background: rgba(245, 158, 11, 0.12); }
    .kpi-icon.rose { color: #f87171; background: rgba(239, 68, 68, 0.12); }
    .kpi-val {
      font-family: var(--font-mono);
      font-size: clamp(18px, 1.7vw, 24px);
      font-weight: 700; letter-spacing: -0.02em;
      color: var(--text); line-height: 1.15;
      overflow-wrap: anywhere; word-break: break-word;
    }
    .kpi-val.is-compact { font-size: clamp(16px, 1.35vw, 20px); }
    .kpi-sub { font-size: 11.75px; color: var(--text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
    @media (max-width: 1279px) { .grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 820px) { .grid-2, .grid-3 { grid-template-columns: 1fr; } }

    /* ── Toolbar & Filters ── */
    .toolbar {
      display: flex; align-items: center; justify-content: space-between;
      gap: 10px; flex-wrap: wrap; margin-bottom: 14px;
    }
    .search-box { position: relative; flex: 1; min-width: 200px; max-width: 380px; }
    @media (max-width: 640px) { .search-box { max-width: 100%; width: 100%; } }
    .search-box svg {
      position: absolute; left: 11px; top: 50%; transform: translateY(-50%);
      width: 15px; height: 15px; color: var(--text-muted); pointer-events: none;
    }
    .search-box input { padding-left: 34px; }
    .filter-group { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

    /* ── Form Controls ── */
    .field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 13px; min-width: 0; }
    .field:last-child { margin-bottom: 0; }
    .field label { font-size: 12px; font-weight: 600; color: var(--text-secondary); }
    .input, .select, .textarea {
      width: 100%; min-width: 0; padding: 8px 11px; border-radius: var(--radius-sm);
      border: 1px solid var(--border-strong); background: var(--bg); color: var(--text);
      font-size: 13px; transition: border-color 0.15s ease;
    }
    .textarea { min-height: 120px; resize: vertical; line-height: 1.55; font-family: var(--font-sans); }
    .textarea.mono { font-family: var(--font-mono); font-size: 12px; }
    .input:focus, .select:focus, .textarea:focus { border-color: var(--primary-hover); }

    /* ── Tables ── */
    .table-wrap {
      width: 100%; max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch;
      border: 1px solid var(--border); border-radius: 10px; background: var(--bg-elevated);
    }
    table { width: 100%; border-collapse: collapse; text-align: left; }
    thead th {
      padding: 10px 11px; font-size: 10.75px; font-weight: 700;
      text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted);
      background: rgba(15, 23, 42, 0.92); border-bottom: 1px solid var(--border); white-space: nowrap;
    }
    tbody td {
      padding: 10px 11px; border-bottom: 1px solid var(--border);
      font-size: 12.75px; color: var(--text-secondary); vertical-align: middle;
    }
    tbody tr:last-child td { border-bottom: 0; }
    tbody tr:hover { background: rgba(255, 255, 255, 0.025); }
    .user-cell-name { font-weight: 700; color: var(--text); font-size: 13px; line-height: 1.3; }
    .user-cell-email { font-size: 11.75px; color: var(--text-muted); word-break: break-word; }
    .actions-cell { display: flex; align-items: center; gap: 5px; flex-wrap: wrap; }
    .quick-ext-row { display: inline-flex; align-items: center; gap: 4px; flex-wrap: wrap; }

    /* ── Badges ── */
    .badge {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 2.5px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;
      white-space: nowrap; border: 1px solid transparent;
    }
    .badge-emerald { background: rgba(16, 185, 129, 0.14); border-color: rgba(16, 185, 129, 0.3); color: #34d399; }
    .badge-blue { background: rgba(37, 99, 235, 0.16); border-color: rgba(59, 130, 246, 0.32); color: #93c5fd; }
    .badge-amber { background: rgba(245, 158, 11, 0.14); border-color: rgba(245, 158, 11, 0.3); color: #fcd34d; }
    .badge-rose { background: rgba(239, 68, 68, 0.14); border-color: rgba(239, 68, 68, 0.3); color: #fca5a5; }
    .badge-muted { background: var(--muted-bg); border-color: var(--border); color: var(--text-muted); }

    /* ── Progress Bars (Analytics) ── */
    .bar-row { display: flex; flex-direction: column; gap: 5px; margin-bottom: 12px; }
    .bar-row:last-child { margin-bottom: 0; }
    .bar-meta { display: flex; justify-content: space-between; font-size: 12.5px; font-weight: 600; }
    .bar-track { height: 8px; border-radius: 999px; background: var(--muted-bg); overflow: hidden; }
    .bar-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #2563eb, #38bdf8); transition: width 0.35s ease; }

    /* ── Session Shuffle Hero & Slot Cards ── */
    .shuffle-hero {
      display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 14px; align-items: center;
      padding: 16px 18px; border-radius: var(--radius);
      background: var(--bg-elevated); border: 1px solid var(--border-strong); margin-bottom: 14px;
    }
    @media (max-width: 700px) { .shuffle-hero { grid-template-columns: 1fr; } }
    .countdown-clock {
      font-family: var(--font-mono); font-size: clamp(24px, 3vw, 32px); font-weight: 700;
      color: var(--text); letter-spacing: -0.02em; line-height: 1.1; margin: 4px 0;
    }
    .countdown-clock.is-off { font-size: 18px; color: var(--text-muted); }

    .session-card {
      background: var(--bg-elevated); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 15px; display: flex; flex-direction: column; gap: 11px;
      min-width: 0; transition: border-color 0.15s ease;
    }
    .session-card:hover { border-color: var(--border-strong); }
    .session-card.is-active { border-color: rgba(16, 185, 129, 0.34); }
    .session-card-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .session-name { font-size: 13.5px; font-weight: 700; color: var(--text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .session-meta {
      display: flex; align-items: center; justify-content: space-between; gap: 8px;
      font-size: 11.5px; color: var(--text-muted); font-family: var(--font-mono); flex-wrap: wrap;
    }
    .session-pool-check {
      display: inline-flex; align-items: center; gap: 7px;
      font-size: 12px; font-weight: 600; color: var(--text-secondary); cursor: pointer;
    }
    .session-pool-check input { width: 15px; height: 15px; accent-color: var(--emerald); cursor: pointer; }
    .session-actions { display: flex; gap: 6px; flex-wrap: wrap; }

    /* ── Toggle Row & Chips ── */
    .toggle-row {
      display: flex; align-items: center; justify-content: space-between; gap: 14px;
      padding: 12px 14px; border-radius: 10px;
      background: var(--bg-elevated); border: 1px solid var(--border); margin-bottom: 10px;
    }
    .toggle-row strong { display: block; font-size: 13px; color: var(--text); }
    .toggle-row span { display: block; font-size: 11.75px; color: var(--text-muted); margin-top: 2px; }
    .switch {
      width: 42px; height: 24px; appearance: none;
      background: var(--muted-bg); border: 1px solid var(--border-strong);
      border-radius: 999px; position: relative; cursor: pointer; flex-shrink: 0;
      transition: background 0.16s ease, border-color 0.16s ease;
    }
    .switch::after {
      content: ""; position: absolute; top: 2px; left: 2px;
      width: 18px; height: 18px; border-radius: 50%; background: #cbd5e1;
      transition: transform 0.16s ease, background 0.16s ease;
    }
    .switch:checked { background: var(--emerald); border-color: var(--emerald); }
    .switch:checked::after { transform: translateX(18px); background: #ffffff; }

    .chips { display: flex; flex-wrap: wrap; gap: 6px; margin: 6px 0 12px; }
    .chip {
      padding: 5px 10px; border-radius: 6px; border: 1px solid var(--border);
      background: var(--bg-elevated); color: var(--text-secondary);
      font-size: 12px; font-weight: 600; cursor: pointer;
    }
    .chip:hover { border-color: var(--primary-hover); color: #fff; background: var(--muted-bg); }

    .preview-box {
      background: var(--bg); border: 1px solid var(--border); border-radius: 10px;
      padding: 14px; font-size: 13px; line-height: 1.6; color: var(--text-secondary);
      white-space: pre-wrap; word-break: break-word; min-height: 180px;
    }

    /* ── Plan Config Cards ── */
    .plan-card {
      background: var(--bg-elevated); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 15px; display: flex; flex-direction: column; gap: 10px;
    }
    .plan-card-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }

    /* ── Modals ── */
    .modal-backdrop {
      position: fixed; inset: 0; z-index: 80;
      background: rgba(2, 6, 23, 0.78); backdrop-filter: blur(6px);
      display: flex; align-items: center; justify-content: center;
      padding: 14px; overflow-y: auto;
    }
    .modal {
      width: 100%; max-width: min(94vw, 540px); max-height: calc(100dvh - 28px);
      background: var(--card); border: 1px solid var(--border-strong);
      border-radius: 14px; display: flex; flex-direction: column; overflow: hidden;
      margin: auto; box-shadow: 0 24px 64px rgba(0, 0, 0, 0.6);
    }
    .modal > form {
      display: flex;
      flex-direction: column;
      flex: 1;
      min-height: 0;
      overflow: hidden;
    }
    .modal.modal-lg { max-width: min(96vw, 940px); }
    .modal-head {
      padding: 14px 18px; border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between; gap: 10px;
      background: var(--bg-elevated); flex-shrink: 0;
    }
    .modal-head h3 { font-size: 15px; font-weight: 700; }
    .modal-body { padding: 16px 18px; overflow-y: auto; -webkit-overflow-scrolling: touch; flex: 1; min-height: 0; }
    .modal-foot {
      padding: 12px 18px; border-top: 1px solid var(--border);
      display: flex; justify-content: flex-end; align-items: center; gap: 8px;
      flex-wrap: wrap; background: var(--bg-elevated); flex-shrink: 0;
    }
    @media (max-width: 640px) {
      .modal-backdrop { padding: 10px; align-items: flex-end; }
      .modal { max-width: 100%; max-height: 92dvh; border-radius: 16px 16px 12px 12px; }
      .modal-head { padding: 12px 14px; }
      .modal-body { padding: 14px; }
      .modal .grid-2, .modal .grid-3 { grid-template-columns: 1fr !important; gap: 10px !important; }
      .modal-foot { padding: 10px 14px; }
      .modal-foot .btn { flex: 1 1 120px; justify-content: center; }
    }

    /* ── Toast & Alerts ── */
    .toast {
      position: fixed; right: 16px; bottom: 16px; z-index: 120;
      max-width: min(92vw, 390px); padding: 11px 15px; border-radius: 10px;
      background: var(--card); border: 1px solid var(--border-strong); color: var(--text);
      font-size: 13px; font-weight: 600; box-shadow: 0 18px 40px rgba(0, 0, 0, 0.55);
      display: flex; align-items: center; gap: 10px;
    }
    .toast.ok { border-color: rgba(16, 185, 129, 0.45); }
    .toast.err { border-color: rgba(239, 68, 68, 0.45); color: #fecaca; }

    .alert-box {
      padding: 10px 13px; border-radius: var(--radius-sm); font-size: 13px;
      font-weight: 500; margin-bottom: 14px;
    }
    .alert-box.err { background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(239, 68, 68, 0.3); color: #fca5a5; }
    .alert-box.warn { background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.34); color: #fde68a; }
    .empty-state { text-align: center; padding: 32px 14px; color: var(--text-muted); font-size: 13px; }
    .proof-thumb {
      width: 44px; height: 34px; border-radius: 6px; object-fit: cover;
      border: 1px solid var(--border-strong); cursor: pointer; vertical-align: middle;
    }
  </style>
</head>
<body>
  <!-- ADMIN LOGIN VIEW -->
  <section id="loginView" class="login-shell hidden">
    <div class="login-card">
      <div class="login-brand">
        <img src="/flowbypak-logo.png" alt="PakFlow" />
        <div>
          <h1>PakFlow Admin</h1>
          <p>Sign in to manage users, resellers, sessions &amp; releases</p>
        </div>
      </div>
      <div id="loginError" class="alert-box err hidden"></div>
      <form id="adminLoginForm">
        <div class="field">
          <label for="adminEmail">Admin Email</label>
          <input id="adminEmail" class="input" type="email" placeholder="admin@flowbypak.com" required autocomplete="username" />
        </div>
        <div class="field">
          <label for="adminPassword">Password</label>
          <input id="adminPassword" class="input" type="password" placeholder="Enter password" required autocomplete="current-password" />
        </div>
        <button id="adminLoginBtn" type="submit" class="btn btn-primary" style="width:100%;padding:11px;margin-top:6px;">Sign In to Console</button>
      </form>
    </div>
  </section>

  <!-- MAIN ADMIN CONSOLE -->
  <div id="appShell" class="shell hidden">
    <div id="sidebarBackdrop" class="sidebar-backdrop hidden"></div>
    <aside id="sidebar" class="sidebar" aria-label="Admin Navigation">
      <div class="sidebar-head">
        <a href="/admin" class="brand-link">
          <img src="/flowbypak-logo.png" alt="PakFlow" />
          <div>
            <div class="brand-title">PakFlow</div>
            <div class="brand-sub">Admin Console</div>
          </div>
        </a>
        <button id="closeSidebarBtn" type="button" class="menu-toggle" aria-label="Close Menu">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
      </div>

      <nav class="sidebar-nav">
        <div class="nav-group-label">Core Management</div>
        <button type="button" class="nav-btn active" data-view="users">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          <span>Users &amp; Approvals</span>
          <span class="nav-badge" id="navUsersCount">0</span>
        </button>
        <button type="button" class="nav-btn" data-view="sessions">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="3" width="20" height="7" rx="2"/><rect x="2" y="14" width="20" height="7" rx="2"/><path d="M6 6.5h.01M6 17.5h.01"/></svg>
          <span>Flow Sessions (1–15)</span>
          <span class="nav-badge" id="navSessionsCount">0</span>
        </button>
        <button type="button" class="nav-btn" data-view="resellers">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/><path d="M9 9h.01M9 12h.01M9 15h.01"/></svg>
          <span>Resellers &amp; Payouts</span>
          <span class="nav-badge" id="navResellersCount">0</span>
        </button>
        <button type="button" class="nav-btn" data-view="analytics">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
          <span>Analytics &amp; Revenue</span>
        </button>
        <button type="button" class="nav-btn" data-view="reports">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><circle cx="12" cy="11" r="2.5"/></svg>
          <span>Reports &amp; Live Monitor</span>
          <span class="nav-badge" id="navReportsAlertBadge" style="display:none;background:rgba(239,68,68,0.22);color:#fca5a5;border:1px solid rgba(239,68,68,0.45);">0</span>
        </button>
        <button type="button" class="nav-btn" data-view="plans">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
          <span>Plans &amp; Pricing</span>
        </button>

        <div class="nav-group-label">Distribution &amp; Access</div>
        <button type="button" class="nav-btn" data-view="extension">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M3.27 6.96 12 12.01l8.73-5.05M12 22.08V12"/></svg>
          <span>Extension Builder</span>
          <span class="nav-badge" id="navExtVer">v1.7</span>
        </button>
        <button type="button" class="nav-btn" data-view="security">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          <span>Access Lock &amp; Policy</span>
        </button>
        <button type="button" class="nav-btn" data-view="template">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          <span>Welcome Template</span>
        </button>

        <div class="nav-group-label">Operations</div>
        <button type="button" class="nav-btn" data-view="settings">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
          <span>Settings &amp; Broadcast</span>
        </button>
        <a href="/admin/email" class="nav-btn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
          <span>Email Studio</span>
        </a>
      </nav>

      <div class="sidebar-foot">
        <a href="/" target="_blank" rel="noopener noreferrer" class="nav-btn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
          <span>Open User Portal</span>
        </a>
        <button id="sidebarLogoutBtn" type="button" class="nav-btn" style="color:#fca5a5;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          <span>Sign Out</span>
        </button>
      </div>
    </aside>

    <div class="main-col">
      <header class="topbar">
        <div class="topbar-left">
          <button id="openSidebarBtn" type="button" class="menu-toggle" aria-label="Open Navigation">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
          <div style="min-width:0;">
            <h2 id="topbarTitle" class="page-title">Users &amp; Approvals</h2>
            <p id="topbarSub" class="page-sub">Manage accounts, quick extend, reset limits &amp; device locks</p>
          </div>
        </div>
        <div class="topbar-right">
          <button id="topMaintPill" type="button" class="maint-pill hidden" title="Maintenance Mode is Active">Maintenance ON</button>
          <button id="topCountdownPill" type="button" class="countdown-pill hidden" title="Auto Session Shuffle Countdown">
            <span class="status-dot"></span>
            <span id="topCountdownText">Shuffle 00:00:00</span>
          </button>
          <button id="topAddUserBtn" type="button" class="btn btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            <span>Add User</span>
          </button>
          <button id="topRefreshBtn" type="button" class="btn btn-ghost btn-icon" title="Refresh Data" aria-label="Refresh">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
          </button>
        </div>
      </header>

      <main class="workspace">
        <!-- VIEW 1: USERS & APPROVALS -->
        <section id="view-users" class="view-pane">
          <div class="kpi-grid kpi-grid-5" style="margin-bottom:16px;">
            <div class="kpi-card">
              <div class="kpi-top">
                <span>Total Users</span>
                <span class="kpi-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></span>
              </div>
              <div class="kpi-val" id="kpiTotal">0</div>
              <div class="kpi-sub">Registered accounts</div>
            </div>
            <div class="kpi-card">
              <div class="kpi-top">
                <span>Active Plans</span>
                <span class="kpi-icon emerald"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></span>
              </div>
              <div class="kpi-val" id="kpiActive" style="color:#34d399;">0</div>
              <div class="kpi-sub">Paid Flow access</div>
            </div>
            <div class="kpi-card">
              <div class="kpi-top">
                <span>Expired</span>
                <span class="kpi-icon amber"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></span>
              </div>
              <div class="kpi-val" id="kpiExpired" style="color:#fbbf24;">0</div>
              <div class="kpi-sub">Pending renewal</div>
            </div>
            <div class="kpi-card">
              <div class="kpi-top">
                <span>Suspended / Locked</span>
                <span class="kpi-icon rose"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
              </div>
              <div class="kpi-val" id="kpiSuspended" style="color:#f87171;">0</div>
              <div class="kpi-sub">Restricted accounts</div>
            </div>
            <div class="kpi-card">
              <div class="kpi-top">
                <span>Site Free Trial</span>
                <span class="kpi-icon emerald"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg></span>
              </div>
              <div class="kpi-val" id="kpiSiteTrial" style="color:#38bdf8;">0</div>
              <div class="kpi-sub" id="kpiSiteTrialSub">0 total · Auto Slot</div>
            </div>
            <div class="kpi-card">
              <div class="kpi-top">
                <span>Reseller Demo</span>
                <span class="kpi-icon amber"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
              </div>
              <div class="kpi-val" id="kpiResellerDemo" style="color:#a78bfa;">0</div>
              <div class="kpi-sub" id="kpiResellerDemoSub">0 total reseller demos</div>
            </div>
          </div>

          <!-- Pending Approvals Card (Auto-visible when pending > 0) -->
          <div id="pendingApprovalsCard" class="card hidden" style="margin-bottom:16px;border-color:rgba(245,158,11,0.38);">
            <div class="card-head">
              <div>
                <h3 class="card-title" style="color:#fcd34d;">Pending User Approvals (<span id="pendingCountNum">0</span>)</h3>
                <p class="card-desc">Approve or reject new account requests waiting for activation.</p>
              </div>
            </div>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>User</th>
                    <th>Requested Plan</th>
                    <th>Reseller</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="pendingTableBody"></tbody>
              </table>
            </div>
          </div>

          <div class="card">
            <div class="toolbar">
              <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input id="userSearchInput" class="input" type="search" placeholder="Search name, email or username..." />
              </div>
              <div class="filter-group">
                <select id="userPlanFilter" class="select" style="width:auto;min-width:124px;">
                  <option value="all">All Plans</option>
                  <option value="pro">Pro</option>
                  <option value="max">Max</option>
                  <option value="demo">Demo</option>
                  <option value="basic">Basic (Free)</option>
                </select>
                <select id="userStatusFilter" class="select" style="width:auto;min-width:136px;">
                  <option value="all">All Statuses</option>
                  <option value="active">Active</option>
                  <option value="expiring">Expiring (&le; 7d)</option>
                  <option value="expired">Expired</option>
                  <option value="suspended">Suspended / Locked</option>
                </select>
                <select id="userAddedByFilter" class="select" style="width:auto;min-width:136px;">
                  <option value="all">All Added By</option>
                  <option value="Admin">Admin</option>
                </select>
                <select id="userDevicesFilter" class="select" style="width:auto;min-width:142px;">
                  <option value="all">All Devices</option>
                  <option value="multi">Multi-Device (&gt;1)</option>
                  <option value="single">Single Device (1)</option>
                </select>
              </div>
            </div>

            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>User</th>
                    <th>Plan &amp; Credits</th>
                    <th>Days &amp; Quick Extend</th>
                    <th>Status</th>
                    <th>Devices</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="usersTableBody">
                  <tr><td colspan="6" class="empty-state">Loading users...</td></tr>
                </tbody>
              </table>
            </div>
            <div id="usersPaginationBar" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:12px;padding-top:12px;border-top:1px solid var(--border);font-size:12.5px;color:var(--text-muted);">
              <span id="usersPageInfo">Showing 0 users</span>
              <div style="display:flex;align-items:center;gap:8px;">
                <button id="usersPrevBtn" type="button" class="btn btn-ghost btn-sm" disabled>Previous</button>
                <span id="usersPageIndicator" style="font-family:var(--font-mono);color:var(--text-secondary);font-weight:600;">Page 1 / 1</span>
                <button id="usersNextBtn" type="button" class="btn btn-ghost btn-sm" disabled>Next</button>
              </div>
            </div>
          </div>
        </section>

        <!-- VIEW 2: GOOGLE FLOW SESSIONS (1-10) & NANO BANANA (11-15) -->
        <section id="view-sessions" class="view-pane hidden">
          <div class="card" style="margin-bottom:16px;">
            <div class="shuffle-hero">
              <div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--text-muted);">Next Automatic Session Shuffle</div>
                <div id="liveCountdownClock" class="countdown-clock is-off">Timer Off</div>
                <div id="liveCountdownMeta" style="font-size:12.25px;color:var(--text-muted);">Epoch #1 · Enable timer to automatically rotate users across active sessions</div>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button id="assignEqualBtn" type="button" class="btn btn-emerald" title="Assign all users equally across all active Google Flow servers as their default server">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v18M3 7h18M5 7l-2 6h4l-2-6zm14 0l-2 6h4l-2-6z"/></svg>
                  <span>Assign Servers Equally</span>
                </button>
                <button id="reshuffleNowBtn" type="button" class="btn btn-amber">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/><polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/><line x1="4" y1="4" x2="9" y2="9"/></svg>
                  <span>Reshuffle All Users Now</span>
                </button>
              </div>
            </div>

            <div style="margin:12px 0;padding:12px 14px;border-radius:11px;border:1px solid rgba(148,163,184,0.16);background:rgba(15,23,42,0.45);">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
                <strong style="font-size:12.5px;color:#e2e8f0;">⚖️ Smart Equal Server Distribution (Filter Users &amp; Choose Servers)</strong>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                  <button id="eqSelectAllActiveBtn" type="button" class="btn btn-ghost btn-xs">Select All Active</button>
                  <button id="eqClearSlotsBtn" type="button" class="btn btn-ghost btn-xs">Clear</button>
                </div>
              </div>
              <div class="grid-2" style="gap:10px;margin-bottom:10px;">
                <div class="field" style="margin-bottom:0;">
                  <label for="equalUserFilter">Which Users to Assign</label>
                  <select id="equalUserFilter" class="select">
                    <option value="live_now">Live / Online Right Now (Last 10m)</option>
                    <option value="active_plan" selected>Active Plan Users (Paid &amp; Active)</option>
                    <option value="active_24h">Active Today (Last 24h)</option>
                    <option value="all">All Registered Users (Overall)</option>
                  </select>
                </div>
                <div class="field" style="margin-bottom:0;">
                  <label for="equalPlanFilter">Plan Filter</label>
                  <select id="equalPlanFilter" class="select">
                    <option value="paid" selected>Paid Plans Only (Excl. Demo)</option>
                    <option value="all">All Plans (Incl. Demo)</option>
                    <option value="pro">PRO Plan Only</option>
                    <option value="max">MAX Plan Only</option>
                    <option value="ultra">ULTRA Plan Only</option>
                    <option value="demo">DEMO Plan Only</option>
                  </select>
                </div>
              </div>
              <div style="font-size:11.5px;color:var(--text-muted);margin-bottom:6px;">Choose servers to divide selected users equally across (empty/standby servers are disabled):</div>
              <div id="equalSlotPickerGrid" style="display:flex;gap:6px;flex-wrap:wrap;"></div>
            </div>

            <div id="equalDistSummaryBox" class="hidden" style="margin:12px 0;padding:11px 14px;border-radius:11px;border:1px solid rgba(16,185,129,0.38);background:linear-gradient(135deg,rgba(16,185,129,0.11),rgba(99,102,241,0.08));">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:6px;">
                <strong id="equalDistTitle" style="font-size:12.5px;color:#6ee7b7;">⚖️ Equal Default Server Split Active</strong>
                <button id="clearEqualModeBtn" type="button" class="btn btn-ghost btn-xs">Reset to Single Default</button>
              </div>
              <div id="equalDistChips" style="display:flex;gap:6px;flex-wrap:wrap;"></div>
            </div>

            <div class="toggle-row">
              <div>
                <strong>Automatic Session Rotation Timer</strong>
                <span>Distributes users across selected ACTIVE sessions and rotates everyone when the countdown reaches 00:00:00.</span>
              </div>
              <input id="shuffleEnabledToggle" type="checkbox" class="switch" />
            </div>

            <div class="grid-2" style="margin-top:12px;">
              <div class="field">
                <label for="shuffleIntervalInput">Shuffle Interval (Minutes)</label>
                <input id="shuffleIntervalInput" class="input" type="number" min="5" max="43200" value="60" />
                <div class="chips" style="margin-top:6px;margin-bottom:0;">
                  <button type="button" class="chip" data-mins="5">5m</button>
                  <button type="button" class="chip" data-mins="15">15m</button>
                  <button type="button" class="chip" data-mins="30">30m</button>
                  <button type="button" class="chip" data-mins="60">1h</button>
                  <button type="button" class="chip" data-mins="120">2h</button>
                  <button type="button" class="chip" data-mins="360">6h</button>
                  <button type="button" class="chip" data-mins="720">12h</button>
                  <button type="button" class="chip" data-mins="1440">24h</button>
                </div>
              </div>
              <div class="field">
                <label for="defaultSlotSelect">Default Fallback Session</label>
                <select id="defaultSlotSelect" class="select">
                  <option value="1">Session 1</option>
                  <option value="2">Session 2</option>
                  <option value="3">Session 3</option>
                  <option value="4">Session 4</option>
                  <option value="5">Session 5</option>
                  <option value="6">Session 6</option>
                  <option value="7">Session 7</option>
                  <option value="8">Session 8</option>
                  <option value="9">Session 9</option>
                  <option value="10">Session 10</option>
                </select>
                <div style="margin-top:8px;">
                  <button id="saveShuffleBtn" type="button" class="btn btn-primary">Save Shuffle &amp; Pool Settings</button>
                </div>
              </div>
            </div>
          </div>

          <!-- Dedicated Platform Slot Routing & Per-User Random Equal Slot Limit -->
          <div class="card" style="margin-bottom:16px;border-color:rgba(99,102,241,0.34);">
            <div class="card-head">
              <div>
                <h3 class="card-title">Platform-Specific Dedicated Slots &amp; Per-User Server Limit <span id="platSlotsStatusBadge" class="badge badge-muted" style="margin-left:8px;">OFF</span></h3>
                <p class="card-desc">Assign unique Google Flow slots separately for <strong>Mac Extension</strong>, <strong>Windows Chrome Extension</strong>, <strong>Desktop App</strong>, and <strong>Mobile App</strong> &mdash; AND optionally cap how many random equally-balanced servers each user sees (slashes Google &ldquo;high demand&rdquo;!). Works instantly with zero app/extension update.</p>
              </div>
              <button id="savePlatformSlotsBtn" type="button" class="btn btn-emerald">Save Platform &amp; User Slot Rules</button>
            </div>
            <div class="toggle-row" style="margin-bottom:14px;">
              <div>
                <strong>Enable Platform-Specific Slot Routing</strong>
                <span>When ON, each platform ONLY sees and connects to its own assigned slots (and direct requests to other platforms&rsquo; slots auto-redirect safely). Demo/Trial slot lock still takes priority for trial users.</span>
              </div>
              <input id="platSlotsEnabledToggle" type="checkbox" class="switch" />
            </div>
            <div style="display:flex;flex-direction:column;gap:12px;">
              <div style="padding:12px 14px;border-radius:11px;border:1px solid rgba(139,92,246,0.28);background:rgba(139,92,246,0.06);">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                  <strong style="font-size:12.5px;color:#e9d5ff;">Mac Users (macOS Chrome Extension) <span id="platMacCountBadge" class="badge badge-muted" style="margin-left:6px;font-size:10.5px;">All Slots</span> <span id="platMacDistBadge" class="badge badge-muted" style="margin-left:4px;font-size:10px;">Full Selected</span></strong>
                  <button type="button" class="btn btn-ghost btn-xs" data-plat-clear="mac">Clear (Use All)</button>
                </div>
                <div id="platMacSlotsPicker" style="display:flex;gap:6px;flex-wrap:wrap;"></div>
                <div style="margin-top:9px;padding-top:9px;border-top:1px dashed rgba(139,92,246,0.22);display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                  <label for="platMacPerUserInput" style="font-size:11.5px;font-weight:700;color:#ddd6fe;margin:0;">Mac Equal Divide / User:</label>
                  <input id="platMacPerUserInput" class="input" type="number" min="0" max="50" value="0" style="width:68px;padding:4px 8px;font-size:12px;" />
                  <div class="chips" style="margin:0;">
                    <button type="button" class="chip" data-plat-cap-target="platMacPerUserInput" data-plat-cap-val="0">Full</button>
                    <button type="button" class="chip" data-plat-cap-target="platMacPerUserInput" data-plat-cap-val="1">1</button>
                    <button type="button" class="chip" data-plat-cap-target="platMacPerUserInput" data-plat-cap-val="2">2</button>
                    <button type="button" class="chip" data-plat-cap-target="platMacPerUserInput" data-plat-cap-val="3">3</button>
                    <button type="button" class="chip" data-plat-cap-target="platMacPerUserInput" data-plat-cap-val="4">4</button>
                    <button type="button" class="chip" data-plat-cap-target="platMacPerUserInput" data-plat-cap-val="5">5</button>
                  </div>
                </div>
              </div>
              <div style="padding:12px 14px;border-radius:11px;border:1px solid rgba(245,158,11,0.30);background:rgba(245,158,11,0.06);">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                  <strong style="font-size:12.5px;color:#fde68a;">Windows / Linux Chrome Extension <span id="platWinExtCountBadge" class="badge badge-muted" style="margin-left:6px;font-size:10.5px;">All Slots</span> <span id="platWinExtDistBadge" class="badge badge-muted" style="margin-left:4px;font-size:10px;">Full Selected</span></strong>
                  <button type="button" class="btn btn-ghost btn-xs" data-plat-clear="win_ext">Clear (Use All)</button>
                </div>
                <div id="platWinExtSlotsPicker" style="display:flex;gap:6px;flex-wrap:wrap;"></div>
                <div style="margin-top:9px;padding-top:9px;border-top:1px dashed rgba(245,158,11,0.22);display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                  <label for="platWinExtPerUserInput" style="font-size:11.5px;font-weight:700;color:#fde68a;margin:0;">Win Ext Equal Divide / User:</label>
                  <input id="platWinExtPerUserInput" class="input" type="number" min="0" max="50" value="0" style="width:68px;padding:4px 8px;font-size:12px;" />
                  <div class="chips" style="margin:0;">
                    <button type="button" class="chip" data-plat-cap-target="platWinExtPerUserInput" data-plat-cap-val="0">Full</button>
                    <button type="button" class="chip" data-plat-cap-target="platWinExtPerUserInput" data-plat-cap-val="1">1</button>
                    <button type="button" class="chip" data-plat-cap-target="platWinExtPerUserInput" data-plat-cap-val="2">2</button>
                    <button type="button" class="chip" data-plat-cap-target="platWinExtPerUserInput" data-plat-cap-val="3">3</button>
                    <button type="button" class="chip" data-plat-cap-target="platWinExtPerUserInput" data-plat-cap-val="4">4</button>
                    <button type="button" class="chip" data-plat-cap-target="platWinExtPerUserInput" data-plat-cap-val="5">5</button>
                  </div>
                </div>
              </div>
              <div style="padding:12px 14px;border-radius:11px;border:1px solid rgba(59,130,246,0.28);background:rgba(59,130,246,0.06);">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                  <strong style="font-size:12.5px;color:#bfdbfe;">Desktop App Users (Windows / Electron) <span id="platDesktopCountBadge" class="badge badge-muted" style="margin-left:6px;font-size:10.5px;">All Slots</span> <span id="platDesktopDistBadge" class="badge badge-muted" style="margin-left:4px;font-size:10px;">Full Selected</span></strong>
                  <button type="button" class="btn btn-ghost btn-xs" data-plat-clear="desktop">Clear (Use All)</button>
                </div>
                <div id="platDesktopSlotsPicker" style="display:flex;gap:6px;flex-wrap:wrap;"></div>
                <div style="margin-top:9px;padding-top:9px;border-top:1px dashed rgba(59,130,246,0.22);display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                  <label for="platDesktopPerUserInput" style="font-size:11.5px;font-weight:700;color:#bfdbfe;margin:0;">Desktop Equal Divide / User:</label>
                  <input id="platDesktopPerUserInput" class="input" type="number" min="0" max="50" value="0" style="width:68px;padding:4px 8px;font-size:12px;" />
                  <div class="chips" style="margin:0;">
                    <button type="button" class="chip" data-plat-cap-target="platDesktopPerUserInput" data-plat-cap-val="0">Full</button>
                    <button type="button" class="chip" data-plat-cap-target="platDesktopPerUserInput" data-plat-cap-val="1">1</button>
                    <button type="button" class="chip" data-plat-cap-target="platDesktopPerUserInput" data-plat-cap-val="2">2</button>
                    <button type="button" class="chip" data-plat-cap-target="platDesktopPerUserInput" data-plat-cap-val="3">3</button>
                    <button type="button" class="chip" data-plat-cap-target="platDesktopPerUserInput" data-plat-cap-val="4">4</button>
                    <button type="button" class="chip" data-plat-cap-target="platDesktopPerUserInput" data-plat-cap-val="5">5</button>
                  </div>
                </div>
              </div>
              <div style="padding:12px 14px;border-radius:11px;border:1px solid rgba(16,185,129,0.28);background:rgba(16,185,129,0.06);">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                  <strong style="font-size:12.5px;color:#a7f3d0;">Mobile App Users (Android) <span id="platMobileCountBadge" class="badge badge-muted" style="margin-left:6px;font-size:10.5px;">All Slots</span> <span id="platMobileDistBadge" class="badge badge-muted" style="margin-left:4px;font-size:10px;">Full Selected</span></strong>
                  <button type="button" class="btn btn-ghost btn-xs" data-plat-clear="mobile">Clear (Use All)</button>
                </div>
                <div id="platMobileSlotsPicker" style="display:flex;gap:6px;flex-wrap:wrap;"></div>
                <div style="margin-top:9px;padding-top:9px;border-top:1px dashed rgba(16,185,129,0.22);display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                  <label for="platMobilePerUserInput" style="font-size:11.5px;font-weight:700;color:#a7f3d0;margin:0;">Mobile Equal Divide / User:</label>
                  <input id="platMobilePerUserInput" class="input" type="number" min="0" max="50" value="0" style="width:68px;padding:4px 8px;font-size:12px;" />
                  <div class="chips" style="margin:0;">
                    <button type="button" class="chip" data-plat-cap-target="platMobilePerUserInput" data-plat-cap-val="0">Full</button>
                    <button type="button" class="chip" data-plat-cap-target="platMobilePerUserInput" data-plat-cap-val="1">1</button>
                    <button type="button" class="chip" data-plat-cap-target="platMobilePerUserInput" data-plat-cap-val="2">2</button>
                    <button type="button" class="chip" data-plat-cap-target="platMobilePerUserInput" data-plat-cap-val="3">3</button>
                    <button type="button" class="chip" data-plat-cap-target="platMobilePerUserInput" data-plat-cap-val="4">4</button>
                    <button type="button" class="chip" data-plat-cap-target="platMobilePerUserInput" data-plat-cap-val="5">5</button>
                  </div>
                </div>
              </div>

              <!-- Universal Fallback Per-User Random Equal Visible Server Cap -->
              <div style="padding:14px 15px;border-radius:11px;border:1px solid rgba(236,72,153,0.34);background:linear-gradient(135deg,rgba(236,72,153,0.08),rgba(99,102,241,0.07));">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:8px;">
                  <div>
                    <strong style="font-size:13px;color:#fbcfe8;">Universal Fallback Equal Servers Per User <span id="perUserCapBadge" class="badge badge-muted" style="margin-left:6px;font-size:10.5px;">Show All (Off)</span></strong>
                    <div style="font-size:11.5px;color:var(--text-muted);margin-top:3px;">Applies to any platform set to <strong>Full (0)</strong> above (or when Platform Routing is OFF). Per-platform limits above &amp; Reseller rules below always take priority.</div>
                  </div>
                  <button id="reshufflePerUserSlotsBtn" type="button" class="btn btn-amber btn-xs" title="Give every user a fresh balanced random subset of servers">Re-Randomize Users</button>
                </div>
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                  <div style="display:flex;align-items:center;gap:6px;">
                    <label for="perUserSlotCountInput" style="font-size:12px;font-weight:700;color:#e2e8f0;margin:0;">Universal Fallback:</label>
                    <input id="perUserSlotCountInput" class="input" type="number" min="0" max="50" value="0" style="width:86px;padding:6px 10px;" />
                  </div>
                  <div class="chips" style="margin:0;">
                    <button type="button" class="chip" data-per-user-cap="0">All (Off)</button>
                    <button type="button" class="chip" data-per-user-cap="1">1 Server</button>
                    <button type="button" class="chip" data-per-user-cap="2">2 Servers</button>
                    <button type="button" class="chip" data-per-user-cap="3">3 Servers</button>
                    <button type="button" class="chip" data-per-user-cap="4">4 Servers</button>
                    <button type="button" class="chip" data-per-user-cap="5">5 Servers</button>
                  </div>
                </div>
              </div>
            </div>
            <div id="platSlotsHint" style="margin-top:10px;font-size:12px;color:var(--text-muted);"></div>
          </div>

          <!-- Reseller Session & Extension Access Overview (Full Management Inside Flow Sessions) -->
          <div class="card" style="margin-bottom:16px;border-color:rgba(168,85,247,0.34);">
            <div class="card-head">
              <div>
                <h3 class="card-title">Reseller Session &amp; Extension Access Management <span id="flowResellerCustomBadge" class="badge badge-muted" style="margin-left:8px;">0 Custom Rules</span></h3>
                <p class="card-desc">See every reseller&rsquo;s dedicated Flow sessions, Extension Cutoff bypass (Windows / Mac), and per-user random equal server distribution at a glance. Click <strong>View Details</strong> or <strong>Configure</strong> to edit live.</p>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <input id="flowResellerSearchInput" class="input" type="search" placeholder="Search reseller..." style="width:185px;padding:6px 10px;font-size:12.5px;" />
                <select id="flowResellerFilterSelect" class="select" style="width:165px;padding:6px 10px;font-size:12.5px;">
                  <option value="custom">Custom Rules Only</option>
                  <option value="all">All Resellers</option>
                </select>
              </div>
            </div>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Reseller</th>
                    <th>Extension Cutoff Access</th>
                    <th>Assigned Flow Sessions</th>
                    <th>Per-User Equal Divide</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="flowResellerRoutingBody">
                  <tr><td colspan="5" class="empty-state">Loading reseller routing overview...</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="card">
            <div class="card-head">
              <div>
                <h3 class="card-title">Cookie Sessions Manager (Dynamic — Up to 250 Slots)</h3>
                <p class="card-desc">Add as many Google Flow or Nano Banana slots as you need directly from here. Paste JSON/Netscape cookies or upload .json/.txt files.</p>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <button id="addSlot1Btn" type="button" class="btn btn-primary btn-sm">+ Add 1 Slot</button>
                <button id="addSlot5Btn" type="button" class="btn btn-ghost btn-sm">+5 Slots</button>
                <button id="addSlot10Btn" type="button" class="btn btn-ghost btn-sm">+10 Slots</button>
                <button id="bulkEnableSlotsBtn" type="button" class="btn btn-emerald btn-sm">Enable All Loaded</button>
                <button id="bulkStandbySlotsBtn" type="button" class="btn btn-ghost btn-sm">Standby All</button>
              </div>
            </div>
            <div class="subtabs" id="slotGroupTabs">
              <button type="button" class="subtab-btn active" data-slot-tab="flow" id="tabFlowSlotsBtn">Google Flow Servers (10)</button>
              <button type="button" class="subtab-btn" data-slot-tab="nano" id="tabNanoSlotsBtn">Nano Banana Pro (5)</button>
            </div>
            <div id="sessionsGrid" class="grid-3">
              <div class="empty-state">Loading sessions...</div>
            </div>
          </div>
        </section>

        <!-- VIEW 3: RESELLERS & PAYOUTS (COMPLETE 4-SUBTAB SUITE) -->
        <section id="view-resellers" class="view-pane hidden">
          <div class="kpi-grid" style="margin-bottom:16px;">
            <div class="kpi-card">
              <div class="kpi-top">
                <span>Total Resellers</span>
                <span class="kpi-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/></svg></span>
              </div>
              <div class="kpi-val" id="kpiResellersTotal">0</div>
              <div class="kpi-sub">Authorized partners</div>
            </div>
            <div class="kpi-card">
              <div class="kpi-top">
                <span>Reseller Users</span>
                <span class="kpi-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></span>
              </div>
              <div class="kpi-val" id="kpiResellerUsersTotal" style="color:#60a5fa;">0</div>
              <div class="kpi-sub">Total accounts created</div>
            </div>
            <div class="kpi-card">
              <div class="kpi-top">
                <span>Outstanding Dues</span>
                <span class="kpi-icon amber"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></span>
              </div>
              <div class="kpi-val" id="kpiResellersDue" style="color:#fbbf24;">Rs. 0</div>
              <div class="kpi-sub" id="kpiResellersDueSub">Pending collection</div>
            </div>
            <div class="kpi-card">
              <div class="kpi-top">
                <span>Total Collected</span>
                <span class="kpi-icon emerald"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></span>
              </div>
              <div class="kpi-val" id="kpiResellersPaid" style="color:#34d399;">Rs. 0</div>
              <div class="kpi-sub" id="kpiResellersPaidSub">Cleared payouts</div>
            </div>
          </div>

          <div class="subtabs" id="resellerSubtabs">
            <button type="button" class="subtab-btn active" data-rtab="partners">Reseller Partners</button>
            <button type="button" class="subtab-btn" data-rtab="analytics">Analytics (Aaj &amp; Signups)</button>
            <button type="button" class="subtab-btn" data-rtab="payments">Payment Receipts <span class="nav-badge warn" id="pendingPayBadge" style="display:none;">0</span></button>
            <button type="button" class="subtab-btn" data-rtab="config">Rates, Bank &amp; Notice</button>
          </div>

          <!-- Sub-tab 1: Reseller Partners -->
          <div id="rtab-partners" class="rtab-pane">
            <div class="card">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Authorized Resellers</h3>
                  <p class="card-desc">Search resellers, inspect every reseller's users, manage dues or edit rates &amp; discounts.</p>
                </div>
                <button id="openAddResellerBtn" type="button" class="btn btn-primary">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                  <span>Add Reseller</span>
                </button>
              </div>
              <div class="toolbar">
                <div class="search-box">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                  <input id="resellerSearchInput" class="input" type="search" placeholder="Search reseller by name, email or WhatsApp..." />
                </div>
                <div class="filter-group">
                  <select id="resellerDueFilter" class="select" style="width:auto;min-width:155px;">
                    <option value="all">All Resellers</option>
                    <option value="due">Has Balance Due</option>
                    <option value="overdue">Overdue (&gt; 3d)</option>
                    <option value="cleared">Cleared / Paid</option>
                    <option value="suspended">Suspended</option>
                  </select>
                </div>
              </div>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Reseller</th>
                      <th>WhatsApp</th>
                      <th>Users &amp; Quota</th>
                      <th>Billing &amp; Dues</th>
                      <th>Status</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody id="resellersTableBody">
                    <tr><td colspan="6" class="empty-state">Loading resellers...</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Sub-tab 2: Resellers Analytics (Aaj & Signups) -->
          <div id="rtab-analytics" class="rtab-pane hidden">
            <div class="kpi-grid" style="margin-bottom:14px;">
              <div class="kpi-card">
                <div class="kpi-top"><span>Added Today (Aaj)</span></div>
                <div class="kpi-val" id="raTodayVal" style="color:#60a5fa;">0</div>
                <div class="kpi-sub">Signups in last 24h</div>
              </div>
              <div class="kpi-card">
                <div class="kpi-top"><span>Added This Week</span></div>
                <div class="kpi-val" id="raWeekVal" style="color:#34d399;">0</div>
                <div class="kpi-sub">Last 7 days total</div>
              </div>
              <div class="kpi-card">
                <div class="kpi-top"><span>Overdue Resellers</span></div>
                <div class="kpi-val" id="raOverdueVal" style="color:#f87171;">0</div>
                <div class="kpi-sub">Past 3-day grace period</div>
              </div>
              <div class="kpi-card">
                <div class="kpi-top"><span>Active Network Users</span></div>
                <div class="kpi-val" id="raTotalUsersVal">0</div>
                <div class="kpi-sub">Across all resellers</div>
              </div>
            </div>
            <div class="card">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Resellers Real-Time Performance &amp; Daily Signups</h3>
                  <p class="card-desc">Track today's signups, weekly growth, 3-day grace status, and clear dues in 1 click.</p>
                </div>
                <button id="refreshResellerAnalyticsBtn" type="button" class="btn btn-ghost btn-sm">Refresh Analytics</button>
              </div>
              <div class="toolbar">
                <div class="search-box">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                  <input id="raSearchInput" class="input" type="search" placeholder="Filter reseller analytics..." />
                </div>
              </div>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Reseller Partner</th>
                      <th>Today (Aaj)</th>
                      <th>This Week</th>
                      <th>Total Users</th>
                      <th>Balance Due</th>
                      <th>Status</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody id="raTableBody">
                    <tr><td colspan="7" class="empty-state">Loading analytics...</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Sub-tab 3: Payment Receipts & Approvals -->
          <div id="rtab-payments" class="rtab-pane hidden">
            <div class="card">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Reseller Balance Top-up Approvals</h3>
                  <p class="card-desc">Inspect payment screenshots, Trx IDs, and approve or reject reseller payment submissions.</p>
                </div>
              </div>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Reseller</th>
                      <th>Amount Paid</th>
                      <th>Proof Screenshot</th>
                      <th>Note / Trx ID</th>
                      <th>Date &amp; Status</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody id="paymentsTableBody">
                    <tr><td colspan="6" class="empty-state">Loading payments...</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Sub-tab 4: Rates, Bank Details & Reseller Notice Board -->
          <div id="rtab-config" class="rtab-pane hidden">
            <div class="grid-2" style="margin-bottom:16px;">
              <div class="card">
                <div class="card-head">
                  <div>
                    <h3 class="card-title">Partner Bank Account &amp; Billing Details</h3>
                    <p class="card-desc">Displayed to resellers on their payment submission page.</p>
                  </div>
                </div>
                <div class="field">
                  <label for="rbBankName">Bank Name</label>
                  <input id="rbBankName" class="input" type="text" placeholder="Raqami Islamic Digital Bank" />
                </div>
                <div class="field">
                  <label for="rbAccountTitle">Account Title (Name)</label>
                  <input id="rbAccountTitle" class="input" type="text" placeholder="Account Holder Name" />
                </div>
                <div class="grid-2">
                  <div class="field">
                    <label for="rbAccountNumber">Account Number</label>
                    <input id="rbAccountNumber" class="input" type="text" />
                  </div>
                  <div class="field">
                    <label for="rbIban">IBAN</label>
                    <input id="rbIban" class="input" type="text" />
                  </div>
                </div>
                <div class="field">
                  <label for="rbInstructions">Instructions / Note for Resellers</label>
                  <textarea id="rbInstructions" class="textarea" style="min-height:80px;"></textarea>
                </div>
                <button id="saveResellerBankBtn" type="button" class="btn btn-primary">Save Bank Details</button>
              </div>

              <div class="card">
                <div class="card-head">
                  <div>
                    <h3 class="card-title">Default Reseller Rates &amp; Plan Credits</h3>
                    <p class="card-desc">Wholesale PKR price &amp; default AI credits granted per user created by resellers (editable per partner too).</p>
                  </div>
                </div>
                <div class="grid-2">
                  <div class="field">
                    <label for="rrPro">PRO Plan Rate (Rs.)</label>
                    <input id="rrPro" class="input" type="number" min="0" value="500" />
                  </div>
                  <div class="field">
                    <label for="rrMax">MAX Plan Rate (Rs.)</label>
                    <input id="rrMax" class="input" type="number" min="0" value="800" />
                  </div>
                  <div class="field">
                    <label for="rcPro">PRO User Credits (Default 25k)</label>
                    <input id="rcPro" class="input" type="number" min="100" step="100" value="25000" />
                  </div>
                  <div class="field">
                    <label for="rcMax">MAX User Credits (Default 45k)</label>
                    <input id="rcMax" class="input" type="number" min="100" step="100" value="45000" />
                  </div>
                  <div class="field">
                    <label for="rdPro">PRO Plan Duration (Days · Default 20)</label>
                    <input id="rdPro" class="input" type="number" min="1" max="3650" value="20" />
                  </div>
                  <div class="field">
                    <label for="rdMax">MAX Plan Duration (Days · Default 30)</label>
                    <input id="rdMax" class="input" type="number" min="1" max="3650" value="30" />
                  </div>
                  <div class="field" style="grid-column:1 / -1;">
                    <label for="rrUsdRate">Currency Rate: 1 USD ($) = ? PKR (For Abroad Resellers)</label>
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                      <input id="rrUsdRate" class="input" type="number" min="50" max="5000" step="1" value="300" style="max-width:220px;" />
                      <span id="rrUsdPreview" style="font-size:12px;color:var(--text-muted);font-family:var(--font-mono);">1$ = 300 PKR · Abroad resellers see USD prices automatically</span>
                    </div>
                  </div>
                  <div class="toggle-row" style="grid-column:1 / -1;margin-bottom:4px;">
                    <div>
                      <strong>Show Live Online / Offline Status in Reseller Portal</strong>
                      <span>Allows resellers to see how many of their users are online/offline right now (with an on/off toggle in their Settings too).</span>
                    </div>
                    <input id="rrShowOnlineToggle" type="checkbox" class="switch" checked />
                  </div>
                </div>
                <button id="saveResellerRatesBtn" type="button" class="btn btn-primary" style="margin-bottom:18px;">Save Rates, Credits, Days &amp; USD Rate</button>

                <div style="border-top:1px solid var(--border);padding-top:16px;">
                  <div class="card-title" style="margin-bottom:8px;">Reseller Partner Notice Board</div>
                  <div class="toggle-row">
                    <div>
                      <strong>Show Announcement to Resellers</strong>
                      <span>Displays a notice banner inside the Reseller Portal.</span>
                    </div>
                    <input id="rbcEnabled" type="checkbox" class="switch" />
                  </div>
                  <div class="field">
                    <label for="rbcTitle">Announcement Heading</label>
                    <input id="rbcTitle" class="input" type="text" placeholder="Hello dear resellers," />
                  </div>
                  <div class="field">
                    <label for="rbcMessage">Announcement Message Body</label>
                    <textarea id="rbcMessage" class="textarea" style="min-height:85px;"></textarea>
                  </div>
                  <div class="grid-2">
                    <div class="field">
                      <label for="rbcPhone1">Contact Phone 1</label>
                      <input id="rbcPhone1" class="input" type="text" placeholder="+92 331 0356428" />
                    </div>
                    <div class="field">
                      <label for="rbcPhone2">Contact Phone 2</label>
                      <input id="rbcPhone2" class="input" type="text" placeholder="+92 319 8273690" />
                    </div>
                  </div>
                  <button id="saveResellerBroadcastBtn" type="button" class="btn btn-emerald">Save Reseller Notice</button>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- VIEW 4: ANALYTICS & REVENUE (RESTORED FROM OLD ADMIN PANEL) -->
        <section id="view-analytics" class="view-pane hidden">
          <div class="kpi-grid" style="margin-bottom:16px;">
            <div class="kpi-card">
              <div class="kpi-top">
                <span>Estimated MRR</span>
                <span class="kpi-icon emerald"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span>
              </div>
              <div class="kpi-val" id="anMrrVal" style="color:#34d399;">Rs. 0</div>
              <div class="kpi-sub">Based on active subscriptions</div>
            </div>
            <div class="kpi-card">
              <div class="kpi-top">
                <span>Active Retention Rate</span>
                <span class="kpi-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg></span>
              </div>
              <div class="kpi-val" id="anRetentionVal" style="color:#60a5fa;">0%</div>
              <div class="kpi-sub">Active vs total accounts</div>
            </div>
            <div class="kpi-card">
              <div class="kpi-top">
                <span>Expiring In 7 Days</span>
                <span class="kpi-icon amber"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></span>
              </div>
              <div class="kpi-val" id="anExpiringVal" style="color:#fbbf24;">0</div>
              <div class="kpi-sub">Ready for renewal reminder</div>
            </div>
            <div class="kpi-card">
              <div class="kpi-top">
                <span>Active Paid Users</span>
                <span class="kpi-icon emerald"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></span>
              </div>
              <div class="kpi-val" id="anPaidActiveVal">0</div>
              <div class="kpi-sub">Currently valid plans</div>
            </div>
          </div>

          <div class="grid-2">
            <div class="card">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Plan Subscriptions Distribution</h3>
                  <p class="card-desc">Live account breakdown across all subscription tiers.</p>
                </div>
              </div>
              <div id="planDistContainer">
                <div class="empty-state">Loading distribution...</div>
              </div>
            </div>

            <div class="card">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Accounts Expiring Soon (&le; 7 Days)</h3>
                  <p class="card-desc">Send renewal reminders or extend plans in 1 click.</p>
                </div>
                <button id="runExpiryEmailsBtn" type="button" class="btn btn-amber btn-sm">Send Expiry Emails</button>
              </div>
              <div class="table-wrap" style="max-height:360px;overflow-y:auto;">
                <table>
                  <thead>
                    <tr>
                      <th>User</th>
                      <th>Plan</th>
                      <th>Days Left</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody id="expiringUsersBody">
                    <tr><td colspan="4" class="empty-state">Loading expiring accounts...</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </section>

        <!-- VIEW 4B: SIMPLE & STRONG REAL-TIME MONITOR -->
        <section id="view-reports" class="view-pane hidden">
          <!-- Compact Top Control Bar -->
          <div class="card" style="margin-bottom:12px;padding:10px 14px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
              <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <select id="repWindowSelect" class="select" style="width:auto;min-width:124px;padding:5px 10px;">
                  <option value="15">Live 15 min</option>
                  <option value="60" selected>Last 1 Hour</option>
                  <option value="360">Last 6 Hours</option>
                  <option value="1440">Last 24 Hours</option>
                </select>
                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;color:var(--text-secondary);cursor:pointer;">
                  <input id="repAutoRefreshToggle" type="checkbox" checked style="accent-color:#10b981;cursor:pointer;" />
                  <span style="display:inline-flex;align-items:center;gap:5px;"><span id="repLivePulseDot" style="width:8px;height:8px;border-radius:99px;background:#34d399;box-shadow:0 0 8px #34d399;display:inline-block;"></span>Live:</span>
                </label>
                <select id="repRefreshSecSelect" class="select" style="width:auto;min-width:68px;padding:4px 8px;font-size:12px;">
                  <option value="5">5s</option>
                  <option value="10" selected>10s</option>
                  <option value="30">30s</option>
                </select>
                <select id="repDaysSelect" class="select" style="width:auto;min-width:94px;padding:4px 8px;font-size:12px;" title="Daily Trend Window">
                  <option value="7">7 Days</option>
                  <option value="14" selected>14 Days</option>
                  <option value="30">30 Days</option>
                </select>
              </div>
              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <span id="repLastUpdated" style="font-size:11.5px;color:var(--text-muted);font-family:var(--font-mono);">Not loaded</span>
                <button id="repOpenForceLogoutAllBtn" type="button" class="btn btn-danger btn-sm" title="Force logout all users (with optional login cooldown timer)">Force Logout All</button>
                <button id="repToggleShieldBtn" type="button" class="btn btn-ghost btn-sm" style="border-color:rgba(139,92,246,0.45);color:#ddd6fe;">Security Shield &#9662;</button>
                <button id="repRefreshBtn" type="button" class="btn btn-primary btn-sm">Refresh</button>
              </div>
            </div>
            <!-- Live Login Cooldown Banner (shown only while cooldown timer is active) -->
            <div id="repCooldownBanner" class="hidden" style="margin-top:10px;padding:9px 12px;border-radius:9px;background:rgba(245,158,11,0.12);border:1px solid rgba(245,158,11,0.45);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
              <div style="display:flex;align-items:center;gap:8px;font-size:12.5px;color:#fde68a;font-weight:700;">
                <span style="width:8px;height:8px;border-radius:99px;background:#f59e0b;box-shadow:0 0 8px #f59e0b;display:inline-block;"></span>
                <span id="repCooldownText">Login Cooldown Active: 00:00 remaining</span>
              </div>
              <button id="repCancelCooldownBtn" type="button" class="btn btn-ghost btn-xs" style="border-color:rgba(245,158,11,0.55);color:#fde68a;">Cancel Cooldown Now</button>
            </div>
          </div>

          <!-- 4 Clean Summary Cards -->
          <div class="kpi-grid" style="margin-bottom:12px;">
            <div class="kpi-card" id="repCardOnline" style="cursor:pointer;" title="Click to view all live online users">
              <div class="kpi-label">Online Now (5m)</div>
              <div class="kpi-val" id="repKpiOnline5m" style="color:#34d399;">0</div>
              <div class="kpi-sub" id="repKpiDesktopLive" style="color:#cbd5e1;">Desktop: 0 · Chrome Ext: 0</div>
              <div class="kpi-sub" id="repKpiOnlineSub" style="margin-top:2px;opacity:0.8;">1h: 0 · 24h: 0</div>
            </div>
            <div class="kpi-card" id="repCardThieves" style="cursor:pointer;border-color:rgba(244,63,94,0.45);background:rgba(244,63,94,0.06);" title="Click to view confirmed thieves &amp; watchlist">
              <div class="kpi-label" style="color:#fda4af;">Confirmed Thieves</div>
              <div class="kpi-val" id="repKpiCulprits" style="color:#fb7185;">0</div>
              <div class="kpi-sub" id="repKpiCulpritsSub">Watchlist: 0 · High-confidence only</div>
            </div>
            <div class="kpi-card" id="repCardSuspended" style="cursor:pointer;border-color:rgba(245,158,11,0.4);" title="Click to view suspended accounts">
              <div class="kpi-label" style="color:#fcd34d;">Suspended Accounts</div>
              <div class="kpi-val" id="repKpiSuspended" style="color:#fbbf24;">0</div>
              <div class="kpi-sub">Frozen snapshots &amp; 1-click restore</div>
            </div>
            <div class="kpi-card" id="repCardSameIp" style="cursor:pointer;border-color:rgba(139,92,246,0.4);" title="Click to view Same-IP clusters">
              <div class="kpi-label" style="color:#d8b4fe;">Same-IP Clusters</div>
              <div class="kpi-val" id="repKpiSameIp" style="color:#c084fc;">0</div>
              <div class="kpi-sub" id="repKpiTodaySub">Today: +0 / -0 · Active: 0</div>
            </div>
          </div>

          <!-- Hidden compatibility placeholders -->
          <span id="repKpiOnline15m" class="hidden">0</span>
          <span id="repKpiMixSub" class="hidden"></span>
          <span id="repKpiZeroCredit" class="hidden">0</span>
          <span id="repKpiDesktopSub" class="hidden"></span>
          <span id="repKpiExtLive" class="hidden">0</span>
          <span id="repKpiExtSub" class="hidden"></span>
          <span id="repKpiTodayNew" class="hidden">+0 / -0</span>
          <span id="repKpiScripts24h" class="hidden">0</span>

          <!-- Collapsible Server-Side Cookie Security Shield -->
          <div id="repShieldPanel" class="card hidden" style="margin-bottom:14px;border-color:rgba(139,92,246,0.34);">
            <div class="card-head" style="margin-bottom:10px;">
              <div>
                <h3 class="card-title">Security Shield &amp; Official Extension Lock</h3>
                <p class="card-desc">Server-side cookie protection &amp; Chrome Web Store Extension ID lock (blocks modified/third-party extensions).</p>
              </div>
              <button id="repSaveSecPolicyBtn" type="button" class="btn btn-primary btn-sm">Save Security Policy</button>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;margin-bottom:12px;">
              <label style="display:flex;align-items:flex-start;gap:10px;background:rgba(255,255,255,0.025);border:1px solid var(--border);border-radius:10px;padding:10px 12px;cursor:pointer;">
                <input id="secStrictBearerToggle" type="checkbox" style="margin-top:2px;width:16px;height:16px;accent-color:#8b5cf6;" />
                <span>
                  <strong style="display:block;font-size:12.5px;color:var(--text-primary);">Strict Bearer-Only Auth</strong>
                  <span style="display:block;font-size:11px;color:var(--text-muted);margin-top:2px;">Blocks anonymous IP cookie pulls without valid Bearer token.</span>
                </span>
              </label>
              <label style="display:flex;align-items:flex-start;gap:10px;background:rgba(255,255,255,0.025);border:1px solid var(--border);border-radius:10px;padding:10px 12px;cursor:pointer;">
                <input id="secSingleSlotInlineToggle" type="checkbox" style="margin-top:2px;width:16px;height:16px;accent-color:#8b5cf6;" />
                <span>
                  <strong style="display:block;font-size:12.5px;color:var(--text-primary);">Single-Slot Inline Cookies</strong>
                  <span style="display:block;font-size:11px;color:var(--text-muted);margin-top:2px;">Stops bulk 10-server cookie dumps on /api/slots.</span>
                </span>
              </label>
              <label style="display:flex;align-items:flex-start;gap:10px;background:rgba(255,255,255,0.025);border:1px solid var(--border);border-radius:10px;padding:10px 12px;cursor:pointer;">
                <input id="secBlockBlankExtToggle" type="checkbox" style="margin-top:2px;width:16px;height:16px;accent-color:#ef4444;" />
                <span>
                  <strong style="display:block;font-size:12.5px;color:var(--text-primary);">Block No-Ext Scripts (403)</strong>
                  <span style="display:block;font-size:11px;color:var(--text-muted);margin-top:2px;">Blocks Python/Node/cURL scripts with blank ext_v.</span>
                </span>
              </label>
              <div style="background:rgba(255,255,255,0.025);border:1px solid var(--border);border-radius:10px;padding:10px 12px;">
                <label for="secScrapeGuardMode" style="display:block;font-size:12.5px;font-weight:700;color:var(--text-primary);margin-bottom:5px;">Multi-Slot Scrape Guard</label>
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                  <select id="secScrapeGuardMode" class="select" style="width:auto;min-width:128px;padding:5px 8px;font-size:12px;">
                    <option value="off">Off</option>
                    <option value="alert">Alert Only (Safe)</option>
                    <option value="throttle">Auto-Throttle (429)</option>
                  </select>
                  <input id="secMaxSlotsHr" class="input" type="number" min="2" max="15" value="4" title="Max distinct slots per hour" style="width:58px;padding:5px 8px;font-size:12px;" />
                  <span style="font-size:11px;color:var(--text-muted);">slots/hr</span>
                </div>
              </div>
            </div>

            <!-- Official Chrome Extension ID Whitelist Lock -->
            <div style="background:rgba(16,185,129,0.06);border:1px solid rgba(16,185,129,0.35);border-radius:10px;padding:12px 14px;">
              <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;flex:1;min-width:260px;">
                  <input id="secEnforceExtIdToggle" type="checkbox" style="margin-top:2px;width:16px;height:16px;accent-color:#10b981;" />
                  <span>
                    <strong style="display:block;font-size:13px;color:#6ee7b7;">Lock to Official Chrome Extension ID Only (Block Modified &amp; Other Extensions)</strong>
                    <span style="display:block;font-size:11.5px;color:var(--text-muted);margin-top:2px;">Blocks any modified/unpacked copy or third-party extension with HTTP 403. Official Desktop App stays allowed. <em>Only enable when users are on Chrome Web Store (unpacked ZIP installs get random IDs).</em></span>
                  </span>
                </label>
                <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;flex:1;min-width:260px;">
                  <input id="secAutoSuspendModdersToggle" type="checkbox" style="margin-top:2px;width:16px;height:16px;accent-color:#ef4444;" />
                  <span>
                    <strong style="display:block;font-size:13px;color:#fda4af;">⚡ Auto-Suspend Confirmed Modders &amp; Script Thieves (Instant Ban)</strong>
                    <span style="display:block;font-size:11.5px;color:var(--text-muted);margin-top:2px;">Competitor-grade protection: instantly suspends &amp; logs out any account caught using an unpacked/modified extension, forged protocol, third-party injected UI/script, or Python/curl raw API scraper.</span>
                  </span>
                </label>
              </div>
              <div style="margin-top:10px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <input id="secAllowedExtIdsInput" class="input" type="text" placeholder="Paste 32-char Chrome Web Store Extension ID(s), comma separated..." style="flex:1;min-width:280px;font-family:var(--font-mono);font-size:12px;" />
              </div>
              <div style="margin-top:8px;font-size:11px;color:var(--text-muted);display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                <strong style="color:#cbd5e1;">Live Detected IDs (24h):</strong>
                <div id="secDetectedExtIdsBox" style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                  <span>Waiting for traffic...</span>
                </div>
              </div>
            </div>

            <!-- Safe Extension Release Banner & Old-Extension Kill Switch -->
            <div style="margin-top:12px;background:rgba(99,102,241,0.08);border:1px solid rgba(129,140,248,0.38);border-radius:10px;padding:12px 14px;">
              <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px;">
                <div>
                  <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;">
                    <input id="secSoftBannerToggle" type="checkbox" style="margin-top:2px;width:16px;height:16px;accent-color:#818cf8;" />
                    <span>
                      <strong style="display:block;font-size:12.5px;color:#c7d2fe;">Show Update Banner Inside Extension (Soft)</strong>
                      <span style="display:block;font-size:11px;color:var(--text-muted);margin-top:2px;">Shows "Version X.Y Released — Click to Download" bar at top of new extension without blocking live users.</span>
                    </span>
                  </label>
                  <div style="margin-top:8px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                    <input id="secSoftBannerVerInput" class="input" type="text" placeholder="2.0" value="2.0" style="width:74px;padding:5px 8px;font-family:var(--font-mono);font-size:12px;" title="Released Version (e.g. 2.0)" />
                    <input id="secSoftBannerUrlInput" class="input" type="text" placeholder="/downloads/latest" value="/downloads/latest" style="flex:1;min-width:150px;padding:5px 8px;font-family:var(--font-mono);font-size:11.5px;" title="Download URL or /dashboard" />
                  </div>
                </div>
                <div>
                  <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;">
                    <input id="secEnforceNewProtoToggle" type="checkbox" style="margin-top:2px;width:16px;height:16px;accent-color:#ef4444;" />
                    <span>
                      <strong style="display:block;font-size:12.5px;color:#fda4af;">Kill Old Extensions (Require New v2 Protocol Only)</strong>
                      <span style="display:block;font-size:11px;color:var(--text-muted);margin-top:2px;">Keep <strong>OFF</strong> while testing <code>extension-next/</code> (live users stay 100% safe). Flip <strong>ON</strong> when ready to launch — blocks all old extensions with 403 immediately (1-click OFF rolls back).</span>
                    </span>
                  </label>
                  <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;margin-top:10px;padding-top:10px;border-top:1px solid rgba(239,68,68,0.25);">
                    <input id="secDisableAllExtToggle" type="checkbox" style="margin-top:2px;width:16px;height:16px;accent-color:#dc2626;" />
                    <span>
                      <strong style="display:block;font-size:12.5px;color:#fca5a5;">⛔ Cut Off ALL Chrome Extensions (Full Kill Switch)</strong>
                      <span style="display:block;font-size:11px;color:var(--text-muted);margin-top:2px;">ON karne par <strong>har version</strong> ki Chrome Extension (1.x, 2.0, 2.1, Web Store, Unpacked) 100% cut off ho jayegi aur User Panel se Extension download hide ho jayega. <strong>Desktop App &amp; Mobile App 100% chalti rahengi.</strong></span>
                    </span>
                  </label>
                  <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;margin-top:8px;padding-left:26px;">
                    <input id="secAllowMacExtToggle" type="checkbox" style="margin-top:2px;width:15px;height:15px;accent-color:#10b981;" />
                    <span>
                      <strong style="display:block;font-size:12px;color:#6ee7b7;">Allow Chrome Extension on macOS (Mac Only)</strong>
                      <span style="display:block;font-size:11px;color:var(--text-muted);margin-top:2px;">Windows users stay cut off &amp; see Maintenance popup, while Mac users keep using existing Chrome Extension with zero warnings.</span>
                    </span>
                  </label>
                </div>
              </div>
            </div>
          </div>

          <!-- Selective Bulk Action Bar (appears only when checkboxes are ticked) -->
          <div id="repBulkActionBar" class="hidden" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:9px 14px;margin-bottom:10px;border-radius:10px;background:rgba(99,102,241,0.14);border:1px solid rgba(129,140,248,0.48);">
            <span style="font-size:12.5px;font-weight:800;color:#e0e7ff;"><span id="repBulkSelCount">0</span> user(s) selected</span>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
              <button type="button" id="repBulkCooldownBtn" class="btn btn-ghost btn-xs" style="border-color:rgba(245,158,11,0.75);background:rgba(245,158,11,0.14);color:#fde68a;font-weight:700;">Set Cooldown</button>
              <button type="button" id="repBulkClearCooldownBtn" class="btn btn-ghost btn-xs" style="border-color:rgba(52,211,153,0.6);color:#6ee7b7;">End Cooldown</button>
              <button type="button" id="repBulkLogoutBtn" class="btn btn-ghost btn-xs" style="border-color:rgba(251,191,36,0.6);color:#fde68a;">Force Logout Selected</button>
              <button type="button" id="repBulkSuspendBtn" class="btn btn-danger btn-xs">Suspend Selected</button>
              <button type="button" id="repBulkClearBtn" class="btn btn-ghost btn-xs">Clear</button>
            </div>
          </div>

          <!-- Clean 4-Tab Bar -->
          <div id="reportsSubtabs" class="subtabs" style="margin-bottom:12px;">
            <button type="button" class="subtab-btn active" data-reptab="live" id="repTabBtnLive">Live Online (0)</button>
            <button type="button" class="subtab-btn" data-reptab="thieves" id="repTabBtnThieves">Thieves &amp; Same-IP (0)</button>
            <button type="button" class="subtab-btn" data-reptab="suspended" id="repTabBtnSuspended">Suspended (0)</button>
            <button type="button" class="subtab-btn" data-reptab="more" id="repTabBtnMore">More Reports</button>
          </div>

          <!-- TAB 1 (DEFAULT): LIVE ONLINE ACTIVE USERS (SIMPLE 5-COLUMN VIEW) -->
          <div id="reptab-live" class="reptab-pane">
            <div class="card">
              <div class="card-head" style="margin-bottom:10px;">
                <div>
                  <h3 class="card-title">Live Online Users</h3>
                  <p class="card-desc">Active users right now. Click <strong>Panel</strong> to inspect any user &amp; their live logs safely (zero logout, zero IP mix).</p>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                  <select id="repLiveSortSelect" class="select" style="width:auto;min-width:144px;">
                    <option value="latest" selected>Sort: Most Recent</option>
                    <option value="threats">Sort: Thieves First</option>
                    <option value="pulls1h">Sort: Highest Pulls/1h</option>
                    <option value="pulls24h">Sort: Highest Pulls/24h</option>
                  </select>
                  <div class="search-box" style="max-width:220px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input id="repLiveSearchInput" class="input" type="search" placeholder="Search email, IP, PAK..." />
                  </div>
                </div>
              </div>
              <div id="repLiveFilterPills" style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:12px;">
                <button type="button" class="btn btn-primary btn-xs" data-live-filter="all">All (0)</button>
                <button type="button" class="btn btn-ghost btn-xs" data-live-filter="pc" style="border-color:rgba(56,189,248,0.45);color:#7dd3fc;">PC (0)</button>
                <button type="button" class="btn btn-ghost btn-xs" data-live-filter="mobile" style="border-color:rgba(245,158,11,0.45);color:#fde68a;">Mobile (0)</button>
                <button type="button" class="btn btn-ghost btn-xs" data-live-filter="desktop" style="border-color:rgba(168,85,247,0.45);color:#d8b4fe;">Desktop App (0)</button>
                <button type="button" class="btn btn-ghost btn-xs" data-live-filter="android" style="border-color:rgba(16,185,129,0.55);color:#6ee7b7;">Android App (0)</button>
                <button type="button" class="btn btn-ghost btn-xs" data-live-filter="extension" style="border-color:rgba(56,189,248,0.45);color:#7dd3fc;">Chrome Ext (0)</button>
                <button type="button" class="btn btn-ghost btn-xs" data-live-filter="logged_out" style="border-color:rgba(192,132,252,0.45);color:#e9d5ff;">Re-Logged In (0)</button>
                <button type="button" class="btn btn-ghost btn-xs" data-live-filter="cooldown" style="border-color:rgba(245,158,11,0.65);color:#fcd34d;">On Cooldown (0)</button>
              </div>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th style="width:28px;"><input type="checkbox" id="repLiveSelectAll" title="Select all shown" style="accent-color:#8b5cf6;cursor:pointer;" /></th>
                      <th>User</th>
                      <th>Country &amp; App</th>
                      <th>Activity</th>
                      <th>Status</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody id="repLiveUsersBody">
                    <tr><td colspan="6" class="empty-state">Loading live online users...</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- TAB 2: HIGH-CONFIDENCE THIEVES & SAME-IP CLUSTERS -->
          <div id="reptab-thieves" class="reptab-pane hidden">
            <div class="card" style="margin-bottom:14px;border-color:rgba(244,63,94,0.38);">
              <div class="card-head" style="margin-bottom:10px;">
                <div>
                  <h3 class="card-title" style="color:#fda4af;">Caught Thieves &amp; Watchlist</h3>
                  <p class="card-desc">High-confidence abuse only (API scripts, fast bots, mass 0-credit scrapers). Normal users &amp; VPN users are not flagged.</p>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                  <div id="repHarvFilterPills" style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                    <button type="button" class="btn btn-primary btn-xs" data-harv-filter="threats" style="border-color:rgba(244,63,94,0.65);">Confirmed Thieves (0)</button>
                    <button type="button" class="btn btn-ghost btn-xs" data-harv-filter="tamper" style="border-color:rgba(239,68,68,0.6);color:#fca5a5;">Modders &amp; Scripts (0)</button>
                    <button type="button" class="btn btn-ghost btn-xs" data-harv-filter="watch" style="border-color:rgba(245,158,11,0.5);color:#fde68a;">Watchlist (0)</button>
                    <button type="button" class="btn btn-ghost btn-xs" data-harv-filter="all">All (0)</button>
                  </div>
                  <div class="search-box" style="max-width:200px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input id="repHarvSearchInput" class="input" type="search" placeholder="Search suspect..." />
                  </div>
                </div>
              </div>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th style="width:28px;"><input type="checkbox" id="repHarvSelectAll" title="Select all shown" style="accent-color:#8b5cf6;cursor:pointer;" /></th>
                      <th>User</th>
                      <th>Country &amp; App</th>
                      <th>Why Flagged</th>
                      <th>Pulls &amp; Credits</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody id="repHarvestersBody">
                    <tr><td colspan="6" class="empty-state">Checking for active thieves...</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="card" style="border-color:rgba(245,158,11,0.35);">
              <div class="card-head" style="margin-bottom:10px;">
                <div>
                  <h3 class="card-title" style="color:#fcd34d;">Same-IP Multi-Account Clusters (2+ Accounts on 1 IP)</h3>
                  <p class="card-desc">Multiple accounts active from the exact same IP address.</p>
                </div>
              </div>
              <div id="repSameIpContainer">
                <div class="empty-state">Loading Same-IP clusters...</div>
              </div>
            </div>
          </div>

          <!-- TAB 3: SUSPENDED ACCOUNTS ARCHIVE -->
          <div id="reptab-suspended" class="reptab-pane hidden">
            <div class="card" style="border-color:rgba(244,63,94,0.4);">
              <div class="card-head" style="margin-bottom:10px;">
                <div>
                  <h3 class="card-title" style="color:#fda4af;">Suspended Accounts</h3>
                  <p class="card-desc">Suspended users with frozen snapshot at time of suspension. Restore in 1 click here or in the Users tab.</p>
                </div>
                <div class="search-box" style="max-width:220px;">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                  <input id="repSuspSearchInput" class="input" type="search" placeholder="Search suspended email..." />
                </div>
              </div>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>User</th>
                      <th>Suspension Snapshot</th>
                      <th>Country &amp; IP</th>
                      <th>Saved Pulls</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody id="repSuspendedBody">
                    <tr><td colspan="5" class="empty-state">Loading suspended accounts...</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- TAB 4: MORE REPORTS (LIVE LOGS / DAILY SIGNUPS / RESELLER DEVICES) -->
          <div id="reptab-more" class="reptab-pane hidden">
            <div id="repMoreSwitchPills" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
              <button type="button" class="btn btn-primary btn-sm" data-more-pane="cctv">Live Activity Logs</button>
              <button type="button" class="btn btn-ghost btn-sm" data-more-pane="daily">Daily Signups &amp; Expired</button>
              <button type="button" class="btn btn-ghost btn-sm" data-more-pane="devices">Reseller Devices</button>
            </div>

            <!-- MORE PANE 1: LIVE ACTIVITY LOGS (CCTV) -->
            <div id="repmore-cctv" class="repmore-pane">
              <div class="card">
                <div class="card-head" style="margin-bottom:10px;">
                  <div>
                    <h3 class="card-title">Live Activity Logs</h3>
                    <p class="card-desc">Real-time stream of cookie pulls, credit usage, logins, and blocked extensions.</p>
                  </div>
                  <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;" id="repCctvFilterPills">
                    <button type="button" class="btn btn-primary btn-xs" data-cctv-filter="all">All</button>
                    <button type="button" class="btn btn-ghost btn-xs" data-cctv-filter="COOKIE_PULL">Cookie Pulls</button>
                    <button type="button" class="btn btn-ghost btn-xs" data-cctv-filter="UNOFFICIAL_EXT" style="border-color:rgba(244,63,94,0.5);color:#fda4af;">Blocked Ext</button>
                    <button type="button" class="btn btn-ghost btn-xs" data-cctv-filter="CREDITS_USED">Credits</button>
                    <button type="button" class="btn btn-ghost btn-xs" data-cctv-filter="LOGIN">Logins</button>
                  </div>
                </div>
                <div id="repCctvFeedBody" style="max-height:520px;overflow-y:auto;border-radius:10px;background:#020617;border:1px solid var(--border);">
                  <div class="empty-state">Loading live logs...</div>
                </div>
              </div>
            </div>

            <!-- MORE PANE 2: DAILY REPORTS -->
            <div id="repmore-daily" class="repmore-pane hidden">
              <div class="card">
                <div class="card-head">
                  <div>
                    <h3 class="card-title">Daily Signups &amp; Expirations (PKT)</h3>
                    <p class="card-desc">Day-by-day breakdown of Direct Paid, Reseller, Trial signups vs expirations.</p>
                  </div>
                </div>
                <div class="table-wrap">
                  <table>
                    <thead>
                      <tr>
                        <th>Date (PKT)</th>
                        <th>Total New</th>
                        <th>Direct Paid</th>
                        <th>Reseller</th>
                        <th>Site Trial</th>
                        <th>Expired</th>
                        <th>Net Growth</th>
                      </tr>
                    </thead>
                    <tbody id="repDailyTrendBody">
                      <tr><td colspan="7" class="empty-state">Loading daily reports...</td></tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            <!-- MORE PANE 3: RESELLER DEVICES -->
            <div id="repmore-devices" class="repmore-pane hidden">
              <div class="card" style="margin-bottom:16px;border-color:rgba(245,158,11,0.34);">
                <div class="card-head">
                  <div>
                    <h3 class="card-title">Reseller Multi-Device Allocation Audit</h3>
                    <p class="card-desc" id="repDevicesAuditSub">Track total devices allocated by every reseller.</p>
                  </div>
                  <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <button id="repOpenMultiDevInUsersBtn" type="button" class="btn btn-ghost btn-sm">Filter Multi-Dev in Users</button>
                    <button id="repShiftUnauthorizedBtn" type="button" class="btn btn-amber btn-sm">Shift Unauthorized to 1 Device</button>
                  </div>
                </div>
                <div class="table-wrap">
                  <table>
                    <thead>
                      <tr>
                        <th>Reseller</th>
                        <th>Device Permission</th>
                        <th>Users</th>
                        <th>Multi-Dev Users</th>
                        <th>Total Devices</th>
                        <th>Actions</th>
                      </tr>
                    </thead>
                    <tbody id="repResellerDevicesBody">
                      <tr><td colspan="6" class="empty-state">Loading reseller device audit...</td></tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <div class="card">
                <div class="card-head">
                  <div>
                    <h3 class="card-title">All Multi-Device Users (&gt;1 Device)</h3>
                    <p class="card-desc">Users currently allowed on 2+ devices across Direct Admin &amp; Resellers.</p>
                  </div>
                </div>
                <div class="table-wrap">
                  <table>
                    <thead>
                      <tr>
                        <th>User</th>
                        <th>Origin / Reseller</th>
                        <th>Plan &amp; Status</th>
                        <th>Allowed Devices</th>
                        <th>Actions</th>
                      </tr>
                    </thead>
                    <tbody id="repMultiDevUsersBody">
                      <tr><td colspan="5" class="empty-state">Loading multi-device users...</td></tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- VIEW 5: SUBSCRIPTION PLANS & PRICING (RESTORED FROM OLD ADMIN PANEL) -->
        <section id="view-plans" class="view-pane hidden">
          <!-- Public Self-Service Free Trial Control Card (Separate from Reseller Demo) -->
          <div class="card" style="margin-bottom:16px;border-color:rgba(139,92,246,0.32);">
            <div class="card-head">
              <div>
                <h3 class="card-title">Public Site Free Trial Control <span id="demoStatusBadge" class="badge badge-muted" style="margin-left:8px;">OFF</span></h3>
                <p class="card-desc">Controls the Free Trial on your main Pricing/Home page (completely separate from Reseller 2h Demo). Set any duration in Hours or Days &amp; lock all Site Trial users to a specific Cookie Slot.</p>
              </div>
              <button id="saveDemoConfigBtn" type="button" class="btn btn-emerald">Save Trial Settings</button>
            </div>
            <div class="toggle-row" style="margin-bottom:14px;">
              <div>
                <strong>Enable Free Trial on Site (Home &amp; Pricing Self-Activation)</strong>
                <span id="demoToggleSub">When OFF, Free Trial card is hidden from Home &amp; Pricing pages and self-activation is blocked.</span>
              </div>
              <input id="demoEnabledToggle" type="checkbox" class="switch" />
            </div>
            <div class="grid-2" style="margin-bottom:8px;">
              <div class="field">
                <label for="demoDurationVal">Trial Duration (Any Hours or Days)</label>
                <div style="display:flex;gap:8px;">
                  <input id="demoDurationVal" class="input" type="number" min="0.5" max="365" step="any" value="2" style="flex:1;" />
                  <select id="demoDurationUnit" class="select" style="width:130px;">
                    <option value="hours">Hours</option>
                    <option value="days">Days</option>
                  </select>
                </div>
              </div>
              <div class="field">
                <label for="demoCreditsVal">Site Trial AI Credits</label>
                <input id="demoCreditsVal" class="input" type="number" min="50" step="100" value="2000" />
              </div>
            </div>
            <div class="field" style="margin-bottom:12px;">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                <label style="margin-bottom:0;">Dedicated Cookie Session Slots (Demo / Site Trial Users)</label>
                <div style="display:flex;gap:6px;">
                  <button id="demoClearSlotsBtn" type="button" class="btn btn-ghost btn-xs">No Lock (Auto)</button>
                </div>
              </div>
              <div style="font-size:11.5px;color:var(--text-muted);margin-bottom:8px;">Select 1 or multiple slots (e.g. Slot 8, 9, 10). Demo users will be locked ONLY to selected slots and divided equally across them. Leave all unchecked for Auto/Normal pool.</div>
              <div id="demoAssignedSlotsPicker" style="display:flex;gap:6px;flex-wrap:wrap;"></div>
              <div class="toggle-row" style="margin-top:10px;margin-bottom:0;">
                <div>
                  <strong>Also Lock Reseller Demo Users to Selected Slots</strong>
                  <span>When ON, both Site Free Trials AND Reseller Demos stay locked to the selected demo slot(s).</span>
                </div>
                <input id="demoIncludeResellerToggle" type="checkbox" class="switch" />
              </div>
            </div>
            <div class="grid-2" style="margin-top:4px;">
              <div class="toggle-row" style="margin-bottom:0;">
                <div>
                  <strong>1 IP = 1 Free Trial</strong>
                  <span>Blocks repeat trial claims from the same IP address.</span>
                </div>
                <input id="demoOnePerIp" type="checkbox" class="switch" checked />
              </div>
              <div class="toggle-row" style="margin-bottom:0;">
                <div>
                  <strong>1 Device ID = 1 Free Trial</strong>
                  <span>Tracks browser/device ID to block multiple trials on same PC/phone.</span>
                </div>
                <input id="demoOnePerDevice" type="checkbox" class="switch" checked />
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-head">
              <div>
                <h3 class="card-title">Plan Manager &amp; Pricing Configuration</h3>
                <p class="card-desc">Configure display names, PKR pricing, credits, visibility, and plan perks shown across the portal.</p>
              </div>
              <button id="savePlansBtn" type="button" class="btn btn-primary">Save All Plans</button>
            </div>
            <div id="plansEditorGrid" class="grid-3">
              <div class="empty-state">Loading plans...</div>
            </div>
          </div>
        </section>

        <!-- VIEW 6: EXTENSION BUILDER, DESKTOP & MOBILE APP RELEASES -->
        <section id="view-extension" class="view-pane hidden">
          <!-- PakFlow Desktop App (Windows / macOS + Zero-Uninstall Auto-Updater) -->
          <div class="card" style="margin-bottom:16px;border-color:rgba(139,92,246,0.42);">
            <div class="card-head">
              <div>
                <h3 class="card-title">PakFlow Desktop App (Windows / Auto-Updates) <span id="deskAppLivePill" class="badge badge-muted" style="margin-left:8px;">OFF</span></h3>
                <p id="deskAppLiveMeta" class="card-desc">Publish your Windows .exe + latest.yml + .blockmap (or paste a GitHub Releases URL) — gives users a Desktop App button alongside Web Extension and delivers zero-uninstall auto-updates.</p>
              </div>
              <a id="deskAppDownloadLink" href="/downloads/desktop" class="btn btn-ghost btn-sm hidden" target="_blank" rel="noopener noreferrer">Test Download</a>
            </div>
            <div class="toggle-row" style="margin-bottom:10px;">
              <div>
                <strong>Show "Download Desktop App" Button on User Portal</strong>
                <span>Gives users the choice to use the fast Desktop App (with built-in Proxy &amp; Auto-Updates) or Web Extension.</span>
              </div>
              <input id="deskAppEnabled" type="checkbox" class="switch" />
            </div>
            <div class="toggle-row" style="margin-bottom:14px;">
              <div>
                <strong>Force Update (Mandatory)</strong>
                <span>When ON, older Desktop App versions immediately prompt users to restart &amp; install the new version.</span>
              </div>
              <input id="deskAppForceUpdate" type="checkbox" class="switch" />
            </div>
            <div class="grid-3" style="margin-bottom:10px;gap:10px;">
              <div class="field">
                <label for="deskAppVersion">Latest Version (e.g. 2.0.4)</label>
                <input id="deskAppVersion" class="input" type="text" placeholder="2.0.4" value="2.0.4" />
              </div>
              <div class="field">
                <label for="deskAppMinVersion">Min Allowed Version (Blocks Older/Modded)</label>
                <input id="deskAppMinVersion" class="input" type="text" placeholder="1.0.0" value="1.0.0" />
              </div>
              <div class="field">
                <label for="deskAppFile">Upload Release File (.exe, latest.yml, .blockmap)</label>
                <div style="display:flex;gap:8px;align-items:center;">
                  <input id="deskAppFile" class="input" type="file" accept=".exe,.yml,.yaml,.blockmap,.dmg,.zip" style="padding:6px 8px;" />
                  <button id="uploadDeskAppBtn" type="button" class="btn btn-primary" style="white-space:nowrap;">Upload File</button>
                </div>
              </div>
            </div>
            <div class="grid-2" style="margin-bottom:12px;">
              <div class="field">
                <label for="deskAppUrl">Direct Download URL (Installer .exe or GitHub Releases link)</label>
                <input id="deskAppUrl" class="input" type="text" placeholder="/downloads/desktop or https://github.com/.../releases/latest/download/PakFlow-Setup-1.0.0.exe" />
              </div>
              <div class="field">
                <label for="deskAppFeedUrl">Auto-Update Feed URL (Folder containing latest.yml &amp; .blockmap)</label>
                <input id="deskAppFeedUrl" class="input" type="text" placeholder="https://flowbypak.com/downloads/desktop/ or https://github.com/.../releases/latest/download/" />
              </div>
            </div>
            <button id="saveDeskAppBtn" type="button" class="btn btn-primary" style="margin-bottom:16px;">Save Desktop App Settings</button>

            <!-- Admin-Managed Proxy Pool for Desktop App -->
            <div style="border-top:1px solid var(--border);padding-top:14px;">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
                <div>
                  <strong style="font-size:13.5px;color:var(--text-primary);">Desktop App Managed Proxy Pool</strong>
                  <div style="font-size:11.5px;color:var(--text-muted);margin-top:2px;">Add proxies here — Desktop App customers simply select a proxy name (e.g. USA Fast #1) and connect in 1 click without ever seeing your IP/password.</div>
                </div>
                <label style="display:inline-flex;align-items:center;gap:6px;font-size:11.5px;color:var(--text-secondary);cursor:pointer;">
                  <input id="deskAllowCustomProxy" type="checkbox" style="accent-color:#8b5cf6;" />
                  <span>Allow customer custom proxy</span>
                </label>
              </div>
              <div style="display:grid;grid-template-columns:1fr 110px 2fr auto;gap:8px;margin-bottom:10px;">
                <input id="deskNewProxyName" class="input" type="text" placeholder="Label (e.g. USA Fast #1)" />
                <input id="deskNewProxyCountry" class="input" type="text" placeholder="Country (US)" />
                <input id="deskNewProxyRaw" class="input" type="text" placeholder="host:port:user:pass  or  socks5://user:pass@host:port" />
                <button id="deskAddProxyBtn" type="button" class="btn btn-emerald" style="white-space:nowrap;">+ Add Proxy</button>
              </div>
              <div id="deskProxiesList" style="display:flex;flex-direction:column;gap:6px;">
                <div style="font-size:12px;color:var(--text-muted);">No desktop proxies added yet.</div>
              </div>
            </div>
          </div>

          <!-- Android Mobile App (APK) Manager -->
          <div class="card" style="margin-bottom:16px;border-color:rgba(16,185,129,0.34);">
            <div class="card-head">
              <div>
                <h3 class="card-title">Android Mobile App (APK) <span id="mobAppLivePill" class="badge badge-muted" style="margin-left:8px;">OFF</span></h3>
                <p id="mobAppLiveMeta" class="card-desc">Upload your Android .apk file or paste a direct link — shows a "Download Mobile App" button on User Dashboard.</p>
              </div>
              <a id="mobAppDownloadLink" href="/downloads/mobile-app" class="btn btn-ghost btn-sm hidden" download>Test APK Download</a>
            </div>
            <div class="toggle-row" style="margin-bottom:10px;">
              <div>
                <strong>Show "Download Mobile App" Button on User Portal</strong>
                <span>When ON, logged-in users see the green Mobile App button next to Launch Google Flow (and in Account Menu).</span>
              </div>
              <input id="mobAppEnabled" type="checkbox" class="switch" />
            </div>
            <div class="toggle-row" style="margin-bottom:14px;">
              <div>
                <strong>Force Update Old APKs (Mandatory)</strong>
                <span>When ON, Android App versions older than the Version below show a mandatory in-app update dialog &amp; block cookie sync until updated.</span>
              </div>
              <input id="mobAppForceUpdate" type="checkbox" class="switch" />
            </div>
            <div class="grid-2" style="margin-bottom:10px;">
              <div class="field">
                <label for="mobAppVersion">App Version (e.g. 2.7)</label>
                <input id="mobAppVersion" class="input" type="text" placeholder="2.7" value="2.7" />
              </div>
              <div class="field">
                <label for="mobAppFile">Upload Android APK (.apk — supports large files via chunked upload)</label>
                <div style="display:flex;gap:8px;align-items:center;">
                  <input id="mobAppFile" class="input" type="file" accept=".apk,application/vnd.android.package-archive" style="padding:6px 8px;" />
                  <button id="uploadMobAppBtn" type="button" class="btn btn-emerald" style="white-space:nowrap;">Upload APK</button>
                </div>
              </div>
            </div>
            <div class="grid-2" style="margin-bottom:12px;">
              <div class="field">
                <label for="mobAppUrl">Direct Download URL (Auto-filled after APK upload, or paste Google Drive / Play Store link)</label>
                <input id="mobAppUrl" class="input" type="text" placeholder="/downloads/mobile-app or https://..." />
              </div>
              <div class="field">
                <label for="mobAppNotes">Release Notes (Shown in Android App update popup)</label>
                <input id="mobAppNotes" class="input" type="text" placeholder="e.g. New UI, faster sessions &amp; accurate credits" />
              </div>
            </div>
            <button id="saveMobAppBtn" type="button" class="btn btn-primary">Save Mobile App Settings</button>
          </div>

          <div class="card" style="margin-bottom:16px;">
            <div class="card-head" style="margin-bottom:0;">
              <div>
                <h3 class="card-title">Current Live Extension Release</h3>
                <p id="extLiveMeta" class="card-desc">Checking active release...</p>
              </div>
              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <span id="extLivePill" class="badge badge-emerald">v1.7</span>
                <a id="extLiveDownloadBtn" href="/downloads/latest" class="btn btn-ghost btn-sm" download>Download Current ZIP</a>
              </div>
            </div>
          </div>

          <div class="card" style="margin-bottom:16px;border-color:rgba(239,68,68,0.42);background:linear-gradient(180deg,rgba(239,68,68,0.09),rgba(15,23,42,0.58));">
            <div class="card-head">
              <div>
                <h3 class="card-title" style="color:#fca5a5;">⛔ Full Chrome Extension Cutoff (Master Kill Switch)</h3>
                <p class="card-desc">Agar aap isay <strong>ON</strong> kar dein to <strong>saari Chrome Extensions (har version — old, new, Web Store, unpacked)</strong> 100% cut off ho jayengi, cookies wipe ho jayengi, aur User Panel par sirf Desktop / Mobile App show hoga. <strong>Desktop App &amp; Mobile App bilkul chalti rahengi.</strong></p>
              </div>
              <span id="extCutoffLiveBadge" class="badge badge-emerald">Extensions: ACTIVE</span>
            </div>
            <div class="toggle-row" style="margin-bottom:10px;">
              <div>
                <strong>Cut Off ALL Chrome Extensions</strong>
                <span>1-click ON = Full Extension Cutoff across entire platform · OFF = Extensions normal resume.</span>
              </div>
              <input id="extCutoffAllToggle" type="checkbox" class="switch" />
            </div>
            <div class="toggle-row" style="margin-bottom:10px;border-color:rgba(16,185,129,0.32);background:rgba(16,185,129,0.06);">
              <div>
                <strong style="color:#6ee7b7;">Allow Chrome Extension on macOS (Mac Only)</strong>
                <span>When Cutoff is ON: Windows extensions stay 100% blocked + see Maintenance popup, while Mac users keep using their existing Chrome Extension with zero warnings.</span>
              </div>
              <input id="extAllowMacToggle" type="checkbox" class="switch" />
            </div>
            <div class="field" style="margin-bottom:10px;">
              <label for="extCutoffMsgInput">Cutoff Message Shown to Extension Users</label>
              <input id="extCutoffMsgInput" class="input" type="text" placeholder="Dear User, our Chrome Extension is currently under maintenance to serve you better. We kindly request you to download and use the PakFlow Desktop App or Mobile App from your User Panel for a smoother experience. Thank you for your patience!" />
            </div>
            <button id="saveExtCutoffBtn" type="button" class="btn btn-danger">Save Extension Cutoff</button>
          </div>

          <div class="card" style="margin-bottom:16px;border-color:rgba(16,185,129,0.32);background:linear-gradient(180deg,rgba(16,185,129,0.07),rgba(15,23,42,0.55));">
            <div class="card-head">
              <div>
                <h3 class="card-title">Allowed Extension Version Range (Min – Max)</h3>
                <p class="card-desc">Sirf is range ke andar ki extensions server se connect ho sakti hain. Testing ke liye Max zyada rakhein (e.g. Min <code>2.0</code>, Max <code>2.2</code>); blank chhorne par Max auto active ZIP version rahega.</p>
              </div>
              <span id="extRangeLiveBadge" class="badge badge-emerald">v2.0 – v2.0</span>
            </div>
            <div class="grid-2">
              <div class="field">
                <label for="extRangeMinVer">Min Allowed Version (Older versions blocked)</label>
                <input id="extRangeMinVer" class="input" type="text" placeholder="2.0" />
              </div>
              <div class="field">
                <label for="extRangeMaxVer">Max Allowed Version (Optional — blank = Auto live version)</label>
                <input id="extRangeMaxVer" class="input" type="text" placeholder="e.g. 2.2 (leave blank for Auto)" />
              </div>
            </div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
              <button id="saveExtRangeBtn" type="button" class="btn btn-emerald">Save Version Range</button>
              <button id="resetExtMaxAutoBtn" type="button" class="btn btn-ghost btn-sm">Reset Max to Auto</button>
            </div>
          </div>

          <div class="grid-2" style="margin-bottom:16px;">
            <div class="card">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Regenerate Extension ZIP (From Repo)</h3>
                  <p class="card-desc">Packages Chrome-ready .zip directly from <code>extension-src/</code>, updates version in manifest + popup + scripts.</p>
                </div>
              </div>
              <div class="grid-2">
                <div class="field">
                  <label for="extNewVer">New Version (e.g. 2.1)</label>
                  <input id="extNewVer" class="input" type="text" placeholder="2.1" />
                </div>
                <div class="field">
                  <label for="extMinVer">Min Required Version</label>
                  <input id="extMinVer" class="input" type="text" placeholder="2.1" />
                </div>
              </div>
              <div class="field">
                <label for="extMaxVer">Max Allowed Version (Optional — blank = Auto new version)</label>
                <input id="extMaxVer" class="input" type="text" placeholder="Leave blank for Auto (or e.g. 2.2)" />
              </div>
              <div class="field">
                <label for="extReleaseNote">Dashboard Release Banner Text (Optional)</label>
                <input id="extReleaseNote" class="input" type="text" placeholder="Faster session sync &amp; fixes" />
              </div>
              <div class="field">
                <label for="extPortalUrl">Custom Portal URL (Optional — leave blank for dynamic origin)</label>
                <input id="extPortalUrl" class="input" type="url" placeholder="https://flowbypak.com" />
              </div>
              <button id="regenExtBtn" type="button" class="btn btn-primary">Regenerate &amp; Publish ZIP</button>
            </div>

            <div class="card">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Upload Custom Extension ZIP</h3>
                  <p class="card-desc">Upload your own pre-built .zip package to publish immediately for all users.</p>
                </div>
              </div>
              <div class="field">
                <label for="uploadZipInput">Select .zip File</label>
                <input id="uploadZipInput" class="input" type="file" accept=".zip" />
              </div>
              <div class="field">
                <label for="uploadZipVer">Version Label (e.g. 1.9)</label>
                <input id="uploadZipVer" class="input" type="text" placeholder="1.9" />
              </div>
              <div class="field">
                <label for="uploadZipNote">Release Note (Optional)</label>
                <input id="uploadZipNote" class="input" type="text" placeholder="Custom build release" />
              </div>
              <button id="uploadExtBtn" type="button" class="btn btn-emerald">Upload &amp; Publish ZIP</button>
            </div>
          </div>

          <div class="card" style="margin-bottom:16px;border-color:rgba(139,92,246,0.35);background:linear-gradient(180deg,rgba(139,92,246,0.08),rgba(15,23,42,0.55));">
            <div class="card-head">
              <div>
                <h3 class="card-title">Chrome Web Store Package (1-Click Install &amp; Silent Auto-Update)</h3>
                <p class="card-desc">Builds 100% Chrome Web Store policy-compliant <code>PakFlow_WebStore_vX.Y.zip</code> from <code>extension-webstore/</code> (includes auto-disabler for old unpacked copies, zero risk to live ZIP).</p>
              </div>
              <span class="badge badge-purple">Unlisted Store Ready</span>
            </div>
            <div class="grid-2">
              <div class="field">
                <label for="wsExtVer">Web Store Version (must be higher than previous store upload, e.g. 1.8 → 1.9)</label>
                <input id="wsExtVer" class="input" type="text" value="1.8" placeholder="1.8" />
              </div>
              <div class="field">
                <label for="wsPortalUrl">Custom Portal URL (Optional)</label>
                <input id="wsPortalUrl" class="input" type="url" placeholder="https://flowbypak.com" />
              </div>
            </div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
              <button id="buildWebStoreBtn" type="button" class="btn btn-primary">Build &amp; Download Web Store ZIP</button>
              <a id="downloadWebStoreLink" href="/downloads/PakFlow_WebStore_v1.8.zip" class="btn btn-ghost btn-sm" download="PakFlow_WebStore_v1.8.zip">Download PakFlow_WebStore_v1.8.zip</a>
              <a href="/privacy-policy" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-sm">Open Privacy Policy URL &rarr;</a>
            </div>
          </div>

          <div class="card">
            <div class="card-head">
              <div>
                <h3 class="card-title">Extension Download Settings &amp; Trial Access</h3>
                <p class="card-desc">Control Chrome Web Store 1-Click link, Free Trial extension access, direct download URL, and installation guide.</p>
              </div>
            </div>
            <div class="toggle-row">
              <div>
                <strong>Allow Free Trial Extension Access</strong>
                <span>When enabled, Free / Basic trial users can download and use the Google Flow extension.</span>
              </div>
              <input id="trialExtAccessToggle" type="checkbox" class="switch" />
            </div>
            <div class="field" style="margin-top:12px;">
              <label for="extWebStoreUrl">Chrome Web Store URL (Leave blank until Google approves — paste Unlisted link here to enable 1-Click "Add to Chrome" on User Portal)</label>
              <input id="extWebStoreUrl" class="input" type="url" placeholder="https://chromewebstore.google.com/detail/pakflow/..." />
            </div>
            <div class="grid-2" style="margin-top:12px;">
              <div class="field">
                <label for="extDirectUrl">Direct ZIP Download Link (Fallback / Mobile ZIP)</label>
                <input id="extDirectUrl" class="input" type="text" placeholder="/downloads/PakFlow_v1.7.zip" />
              </div>
              <div class="field">
                <label for="extInstructions">Installation Instructions</label>
                <textarea id="extInstructions" class="textarea" style="min-height:95px;"></textarea>
              </div>
            </div>
            <button id="saveExtMetaBtn" type="button" class="btn btn-primary">Save Extension Settings</button>
          </div>
        </section>

        <!-- VIEW 7: ACCESS LOCK & SECURITY -->
        <section id="view-security" class="view-pane hidden">
          <div class="grid-2">
            <div class="card">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Google Flow Access Lock Policy</h3>
                  <p class="card-desc">Enforced directly inside the PakFlow Chrome Extension.</p>
                </div>
              </div>
              <div class="toggle-row">
                <div>
                  <strong>Require PakFlow Portal Tab Open</strong>
                  <span>Locks Google Flow if the user closes their PakFlow portal tab beyond the grace period.</span>
                </div>
                <input id="polPortalOpen" type="checkbox" class="switch" />
              </div>
              <div class="toggle-row">
                <div>
                  <strong>Block Flow on Logout</strong>
                  <span>Wipes Flow cookies and locks Google Flow immediately when a user signs out.</span>
                </div>
                <input id="polLogout" type="checkbox" class="switch" checked />
              </div>
              <div class="toggle-row">
                <div>
                  <strong>Block Flow on Expired / Basic Plan</strong>
                  <span>Wipes Flow cookies and blocks access as soon as a subscription expires.</span>
                </div>
                <input id="polExpired" type="checkbox" class="switch" checked />
              </div>
              <div style="display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end;margin-top:10px;">
                <div class="field" style="flex:1;min-width:200px;max-width:240px;margin-bottom:0;">
                  <label for="polGraceSec">Portal Close Grace Period (Seconds)</label>
                  <input id="polGraceSec" class="input" type="number" min="5" max="120" value="15" />
                </div>
                <div class="field" style="flex:1;min-width:240px;max-width:300px;margin-bottom:0;">
                  <label for="polProfileAvatarMode">Flow Profile DP (Avatar Mode)</label>
                  <select id="polProfileAvatarMode" class="input">
                    <option value="pakflow">PakFlow Logo (Default)</option>
                    <option value="google">Original Google Account DP</option>
                  </select>
                </div>
              </div>
              <div class="muted" style="font-size:11.5px;margin:6px 0 12px;">Controls whether users see the PakFlow logo or the original Google account profile photo inside Google Flow (applies live across Extension, Desktop &amp; Mobile).</div>
              <button id="savePolicyBtn" type="button" class="btn btn-primary" style="margin-bottom:18px;">Save Access Policy</button>

              <div style="border-top:1px solid var(--border);padding-top:14px;">
                <div class="card-title" style="margin-bottom:8px;">Public Account Registration Control</div>
                <div class="toggle-row">
                  <div>
                    <strong id="pubRegStatusLabel">Public Registration is ENABLED</strong>
                    <span>Allow visitors to self-register trial accounts from the public portal.</span>
                  </div>
                  <input id="pubRegToggle" type="checkbox" class="switch" />
                </div>
              </div>
            </div>

            <div class="card">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Platform Maintenance Mode &amp; Custom URL</h3>
                  <p class="card-desc">Pause normal user logins during upgrades or redirect users to your WhatsApp/update page.</p>
                </div>
              </div>
              <div class="toggle-row">
                <div>
                  <strong>Enable Maintenance Mode</strong>
                  <span>Blocks normal user login and displays your maintenance notice.</span>
                </div>
                <input id="maintEnabled" type="checkbox" class="switch" />
              </div>
              <div class="field">
                <label for="maintTitle">Maintenance Headline / Title</label>
                <input id="maintTitle" class="input" type="text" placeholder="Scheduled System Maintenance" />
              </div>
              <div class="field">
                <label for="maintMessage">Maintenance Notice Message</label>
                <textarea id="maintMessage" class="textarea" style="min-height:85px;"></textarea>
              </div>
              <div class="grid-2">
                <div class="field">
                  <label for="maintCustomUrl">Custom Redirect / Support URL</label>
                  <input id="maintCustomUrl" class="input" type="url" placeholder="https://whatsapp.com/channel/..." />
                </div>
                <div class="field">
                  <label for="maintCustomUrlTitle">Custom URL Button Label</label>
                  <input id="maintCustomUrlTitle" class="input" type="text" placeholder="Join WhatsApp Channel for Updates" />
                </div>
              </div>
              <div class="toggle-row">
                <div>
                  <strong>Direct Auto-Redirect to Custom URL</strong>
                  <span>Automatically forwards visitors to your custom URL when maintenance is active.</span>
                </div>
                <input id="maintRedirect" type="checkbox" class="switch" />
              </div>
              <button id="saveMaintBtn" type="button" class="btn btn-primary">Save Maintenance Settings</button>
            </div>
          </div>

          <!-- SMTP Email & Signup OTP Configuration + 7-Day Safe DB & Cache Cleanup -->
          <div class="grid-2" style="margin-top:16px;">
            <div class="card" style="border-color:rgba(139,92,246,0.32);">
              <div class="card-head">
                <div>
                  <h3 class="card-title">SMTP Email &amp; Signup OTP Settings <span id="smtpStatusBadge" class="badge badge-muted" style="margin-left:6px;">Default / .env</span></h3>
                  <p class="card-desc">Configure any SMTP provider (Gmail App Password, Brevo, Resend, Hostinger, Zoho) for Signup OTP, Welcome, and Password Reset emails.</p>
                </div>
              </div>
              <div class="toggle-row" style="margin-bottom:10px;">
                <div>
                  <strong>Use Custom SMTP Credentials</strong>
                  <span>Overrides default Hostinger SMTP immediately (no VPS restart needed).</span>
                </div>
                <input id="smtpEnabledToggle" type="checkbox" class="switch" />
              </div>
              <div class="chips" style="margin-bottom:10px;">
                <button type="button" class="chip" data-smtp-preset="gmail">Gmail (587)</button>
                <button type="button" class="chip" data-smtp-preset="brevo">Brevo (587)</button>
                <button type="button" class="chip" data-smtp-preset="resend">Resend (465)</button>
                <button type="button" class="chip" data-smtp-preset="hostinger">Hostinger (465)</button>
                <button type="button" class="chip" data-smtp-preset="zoho">Zoho (465)</button>
              </div>
              <div class="grid-2">
                <div class="field">
                  <label for="smtpHostInput">SMTP Host</label>
                  <input id="smtpHostInput" class="input" type="text" placeholder="smtp.gmail.com" />
                </div>
                <div class="field">
                  <label for="smtpPortInput">SMTP Port (465 SSL / 587 TLS)</label>
                  <input id="smtpPortInput" class="input" type="number" min="1" max="65535" value="587" />
                </div>
              </div>
              <div class="grid-2">
                <div class="field">
                  <label for="smtpUserInput">SMTP Username / Login</label>
                  <input id="smtpUserInput" class="input" type="text" placeholder="you@gmail.com or SMTP login" />
                </div>
                <div class="field">
                  <label for="smtpPassInput">SMTP Password / App Password</label>
                  <input id="smtpPassInput" class="input" type="password" placeholder="Enter SMTP password / app key" autocomplete="new-password" />
                </div>
              </div>
              <div class="grid-2">
                <div class="field">
                  <label for="smtpFromEmailInput">From Email Address</label>
                  <input id="smtpFromEmailInput" class="input" type="email" placeholder="support@flowbypak.com" />
                </div>
                <div class="field">
                  <label for="smtpFromNameInput">From Display Name</label>
                  <input id="smtpFromNameInput" class="input" type="text" value="PakFlow Support" />
                </div>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px;">
                <button id="saveSmtpBtn" type="button" class="btn btn-primary">Save SMTP Settings</button>
              </div>
              <div style="padding-top:12px;border-top:1px solid var(--border);display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <input id="smtpTestEmailInput" class="input" type="email" placeholder="Test recipient email (e.g. your@gmail.com)" style="flex:1;min-width:190px;" />
                <button id="testSmtpBtn" type="button" class="btn btn-emerald btn-sm">Send Test OTP</button>
              </div>
            </div>

            <div class="card" style="border-color:rgba(16,185,129,0.32);">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Database 7-Day Auto-Cleanup &amp; Size <span id="dbTotalSizeBadge" class="badge badge-muted" style="margin-left:6px;">-- MB</span></h3>
                  <p class="card-desc">Safely clears old logs, stale cache files, and inline project thumbnails older than N days while keeping <strong>100% of users, resellers, slots &amp; project links intact</strong>.</p>
                </div>
                <button id="refreshDbStatsBtn" type="button" class="btn btn-ghost btn-xs">Refresh Size</button>
              </div>
              <div id="dbTablesSummaryBox" style="padding:10px 12px;border-radius:10px;border:1px solid var(--border);background:rgba(15,23,42,0.5);font-size:12px;color:#cbd5e1;margin-bottom:12px;font-family:var(--font-mono);">Click <strong>Refresh Size</strong> to inspect live MySQL table sizes.</div>
              <div class="grid-2" style="margin-bottom:10px;">
                <div class="field" style="margin-bottom:0;">
                  <label for="dbKeepDaysInput">Keep Recent Data (Days)</label>
                  <input id="dbKeepDaysInput" class="input" type="number" min="1" max="90" value="7" />
                </div>
                <div class="toggle-row" style="margin-bottom:0;align-items:center;">
                  <div>
                    <strong style="font-size:12.5px;">Strip Old Project Thumbnails</strong>
                    <span style="font-size:11px;">Removes base64 previews older than N days (links/titles stay 100% safe!).</span>
                  </div>
                  <input id="dbStripThumbsToggle" type="checkbox" class="switch" checked />
                </div>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
                <button id="runDbCleanupBtn" type="button" class="btn btn-emerald">Run 7-Day Cleanup Now</button>
              </div>
              <div id="dbLastCleanupInfo" style="font-size:11.5px;color:var(--text-muted);">No cleanup run recorded yet.</div>
            </div>
          </div>
        </section>

        <!-- VIEW 8: WELCOME MESSAGE TEMPLATE -->
        <section id="view-template" class="view-pane hidden">
          <div class="grid-2">
            <div class="card">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Welcome Message Template</h3>
                  <p class="card-desc">Auto-opens with 1-click Copy whenever you create a user or click Share Login. Click any chip to insert.</p>
                </div>
              </div>
              <div id="tplChips" class="chips"></div>
              <div class="field">
                <label for="tplTextarea">Template Body</label>
                <textarea id="tplTextarea" class="textarea" style="min-height:220px;"></textarea>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button id="saveTplBtn" type="button" class="btn btn-primary">Save Template</button>
                <button id="resetTplBtn" type="button" class="btn btn-ghost">Reset Default</button>
              </div>
            </div>

            <div class="card">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Live Message Preview</h3>
                  <p class="card-desc">Preview with sample user credentials and current portal origin.</p>
                </div>
              </div>
              <div id="tplPreviewBox" class="preview-box"></div>
            </div>
          </div>

          <div class="grid-2" style="margin-top:16px;">
            <div class="card" style="border-color:rgba(139,92,246,0.32);">
              <div class="card-head">
                <div>
                  <h3 class="card-title">🤝 Reseller Welcome Message Template</h3>
                  <p class="card-desc">Auto-opens with 1-click Copy &amp; WhatsApp whenever you add a new Reseller or click <strong>Copy Login</strong> in the Resellers table.</p>
                </div>
              </div>
              <div id="resellerTplChips" class="chips"></div>
              <div class="field">
                <label for="resellerTplTextarea">Reseller Template Body</label>
                <textarea id="resellerTplTextarea" class="textarea" style="min-height:220px;"></textarea>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button id="saveResellerTplBtn" type="button" class="btn btn-primary">Save Reseller Template</button>
                <button id="resetResellerTplBtn" type="button" class="btn btn-ghost">Reset Default</button>
              </div>
            </div>

            <div class="card" style="border-color:rgba(139,92,246,0.32);">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Live Reseller Message Preview</h3>
                  <p class="card-desc">Preview with sample reseller credentials, quota, rates &amp; portal link.</p>
                </div>
              </div>
              <div id="resellerTplPreviewBox" class="preview-box"></div>
            </div>
          </div>
        </section>

        <!-- VIEW 9: SETTINGS & BROADCAST -->
        <section id="view-settings" class="view-pane hidden">
          <div class="grid-2">
            <div class="card">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Platform &amp; Communication Channels</h3>
                  <p class="card-desc">Brand settings, fallback WhatsApp support for direct users, and official community channel link.</p>
                </div>
              </div>
              <div class="field">
                <label for="setBrandName">Brand Name</label>
                <input id="setBrandName" class="input" type="text" placeholder="Flow by Pak" />
              </div>
              <div class="field">
                <label for="setWhatsapp">Direct Support WhatsApp Number or URL</label>
                <input id="setWhatsapp" class="input" type="text" placeholder="+923001234567 or https://wa.me/..." />
              </div>
              <div class="field">
                <label for="setChannel">Community Channel Link (WhatsApp / Telegram)</label>
                <input id="setChannel" class="input" type="url" placeholder="https://whatsapp.com/channel/..." />
              </div>
              <div class="field">
                <label for="setSupportEmail">Support Email</label>
                <input id="setSupportEmail" class="input" type="email" placeholder="flowbypak.site@gmail.com" />
              </div>
              <button id="savePlatformSettingsBtn" type="button" class="btn btn-primary">Save Platform Settings</button>
            </div>

            <div class="card">
              <div class="card-head">
                <div>
                  <h3 class="card-title">Global Broadcast Announcement</h3>
                  <p class="card-desc">Publish a live banner alert across the user dashboard.</p>
                </div>
              </div>
              <div class="toggle-row">
                <div>
                  <strong>Show Broadcast Banner</strong>
                  <span>Toggle announcement visibility on user portal</span>
                </div>
                <input id="bcEnabled" type="checkbox" class="switch" />
              </div>
              <div class="grid-2">
                <div class="field">
                  <label for="bcTitle">Banner Title</label>
                  <input id="bcTitle" class="input" type="text" placeholder="Platform Update" />
                </div>
                <div class="field">
                  <label for="bcType">Alert Style</label>
                  <select id="bcType" class="select">
                    <option value="info">Info (Blue)</option>
                    <option value="success">Success (Green)</option>
                    <option value="warning">Warning (Amber)</option>
                    <option value="danger">Alert (Red)</option>
                  </select>
                </div>
              </div>
              <div class="field">
                <label for="bcMessage">Message Content</label>
                <textarea id="bcMessage" class="textarea" style="min-height:105px;"></textarea>
              </div>
              <button id="saveBroadcastBtn" type="button" class="btn btn-primary">Publish Broadcast</button>
            </div>
          </div>
        </section>
      </main>
    </div>
  </div>

  <!-- MODAL: ADD / EDIT USER -->
  <div id="userModal" class="modal-backdrop hidden">
    <div class="modal" role="dialog" aria-modal="true">
      <div class="modal-head">
        <h3 id="userModalTitle">Add New User</h3>
        <button type="button" class="btn btn-ghost btn-icon" data-close-modal="userModal" aria-label="Close">&times;</button>
      </div>
      <form id="userForm">
        <div class="modal-body">
          <input type="hidden" id="uEditId" />
          <div class="grid-2">
            <div class="field">
              <label for="uName">Full Name</label>
              <input id="uName" class="input" type="text" placeholder="Ali Khan" />
            </div>
            <div class="field">
              <label for="uEmail">Email Address</label>
              <input id="uEmail" class="input" type="email" placeholder="user@example.com" required />
            </div>
          </div>
          <div class="field">
            <label for="uPassword">Password <span id="uPassHint" style="font-weight:400;color:var(--text-muted);"></span></label>
            <div style="display:flex;gap:8px;">
              <input id="uPassword" class="input" type="text" placeholder="Min 4 characters" />
              <button id="genPassBtn" type="button" class="btn btn-ghost">Generate</button>
            </div>
          </div>
          <div class="grid-2">
            <div class="field">
              <label for="uPlan">Subscription Plan</label>
              <select id="uPlan" class="select">
                <option value="pro">Pro (20 Days · 25k Credits)</option>
                <option value="max">Max (30 Days · 45k Credits)</option>
                <option value="demo">Demo (Timed Auto-Lock · 2h Default)</option>
                <option value="basic">Basic (Free)</option>
              </select>
            </div>
            <div class="field" id="uDaysFieldWrap">
              <label for="uDays">Validity (Days)</label>
              <input id="uDays" class="input" type="number" min="0" max="3650" value="20" />
            </div>
            <div class="field hidden" id="uDemoHoursFieldWrap">
              <label for="uDemoHours">Demo Duration (Hours — Auto-Closes)</label>
              <input id="uDemoHours" class="input" type="number" min="0.05" max="720" step="any" value="2" placeholder="2" />
              <div style="display:flex;gap:4px;flex-wrap:wrap;margin-top:6px;">
                <button type="button" class="btn btn-ghost btn-xs" data-demo-hrs="0.5">30m</button>
                <button type="button" class="btn btn-ghost btn-xs" data-demo-hrs="1">1h</button>
                <button type="button" class="btn btn-ghost btn-xs" data-demo-hrs="2">2h</button>
                <button type="button" class="btn btn-ghost btn-xs" data-demo-hrs="6">6h</button>
                <button type="button" class="btn btn-ghost btn-xs" data-demo-hrs="12">12h</button>
                <button type="button" class="btn btn-ghost btn-xs" data-demo-hrs="24">24h</button>
              </div>
            </div>
          </div>
          <div class="grid-3">
            <div class="field">
              <label for="uStatus">Account Status</label>
              <select id="uStatus" class="select">
                <option value="active">Active</option>
                <option value="suspended">Suspended</option>
              </select>
            </div>
            <div class="field">
              <label for="uCredits">AI Credits</label>
              <input id="uCredits" class="input" type="number" min="0" max="10000000" value="45000" />
            </div>
            <div class="field">
              <label for="uMaxDevices">Allowed Devices</label>
              <input id="uMaxDevices" class="input" type="number" min="1" max="50" value="1" />
            </div>
          </div>
          <div class="field">
            <label for="uAddedBy">Added By (Admin Name)</label>
            <input id="uAddedBy" class="input" type="text" maxlength="60" placeholder="Admin" value="Admin" />
          </div>
          <!-- Edit-only Quick Actions -->
          <div id="uEditQuickTools" class="hidden" style="margin-top:10px;padding:12px;border-radius:10px;background:var(--bg-elevated);border:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
            <div>
              <div style="font-size:12.5px;font-weight:700;">Instant Limit Reset &amp; Unlock</div>
              <div style="font-size:11.5px;color:var(--text-muted);">Restores plan credits, resets quota &amp; clears device locks.</div>
            </div>
            <button id="uModalResetLimitBtn" type="button" class="btn btn-amber btn-sm">Reset Limit Now</button>
          </div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn btn-ghost" data-close-modal="userModal">Cancel</button>
          <button id="userFormSubmitBtn" type="submit" class="btn btn-primary">Create User</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: COPY / SHARE WELCOME MESSAGE -->
  <div id="welcomeCopyModal" class="modal-backdrop hidden">
    <div class="modal" role="dialog" aria-modal="true">
      <div class="modal-head">
        <div>
          <h3 id="welcomeModalHeading">Share Client Login</h3>
          <p id="welcomeCopySub" style="font-size:12px;color:var(--text-muted);margin-top:2px;"></p>
        </div>
        <button type="button" class="btn btn-ghost btn-icon" data-close-modal="welcomeCopyModal" aria-label="Close">&times;</button>
      </div>
      <div class="modal-body">
        <div class="field">
          <label for="welcomeCopyText">Ready-to-Send Message</label>
          <textarea id="welcomeCopyText" class="textarea" style="min-height:200px;"></textarea>
        </div>
      </div>
      <div class="modal-foot">
        <button id="welcomeEditTplJumpBtn" type="button" class="btn btn-ghost">Edit Template</button>
        <a id="welcomeWaLink" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-ghost">Share via WhatsApp</a>
        <button id="welcomeCopyBtn" type="button" class="btn btn-emerald">Copy Message</button>
      </div>
    </div>
  </div>

  <!-- MODAL: EDIT SESSION COOKIES (PASTE JSON/NETSCAPE OR UPLOAD FILE) -->
  <div id="slotModal" class="modal-backdrop hidden">
    <div class="modal" role="dialog" aria-modal="true">
      <div class="modal-head">
        <h3 id="slotModalTitle">Update Session Cookies</h3>
        <button type="button" class="btn btn-ghost btn-icon" data-close-modal="slotModal" aria-label="Close">&times;</button>
      </div>
      <form id="slotForm">
        <div class="modal-body">
          <input type="hidden" id="slotNumInput" />
          <div class="field">
            <label for="slotNameInput">Session Display Name</label>
            <input id="slotNameInput" class="input" type="text" placeholder="Session 1" />
          </div>
          <div class="field">
            <label for="slotFileInput">Upload Cookie File (.json / .txt — optional)</label>
            <input id="slotFileInput" class="input" type="file" accept=".json,.txt" />
          </div>
          <div class="field">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <label for="slotCookiesInput">Cookies Content (JSON Array or Netscape Text)</label>
              <button id="slotClearInputBtn" type="button" class="btn btn-ghost btn-xs">Clear Input</button>
            </div>
            <textarea id="slotCookiesInput" class="textarea mono" placeholder='[{"name":"SID","value":"...","domain":".google.com"}]'></textarea>
          </div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn btn-ghost" data-close-modal="slotModal">Cancel</button>
          <button id="slotSaveBtn" type="submit" class="btn btn-primary">Save &amp; Sync Cookies</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: ADD / EDIT RESELLER -->
  <div id="resellerModal" class="modal-backdrop hidden">
    <div class="modal" role="dialog" aria-modal="true">
      <div class="modal-head">
        <h3 id="resellerModalTitle">Add Reseller</h3>
        <button type="button" class="btn btn-ghost btn-icon" data-close-modal="resellerModal" aria-label="Close">&times;</button>
      </div>
      <form id="resellerForm">
        <div class="modal-body">
          <input type="hidden" id="rEditId" />
          <div class="grid-2">
            <div class="field">
              <label for="rName">Reseller Name</label>
              <input id="rName" class="input" type="text" placeholder="Partner Name" required />
            </div>
            <div class="field">
              <label for="rEmail">Email</label>
              <input id="rEmail" class="input" type="email" placeholder="partner@example.com" required />
            </div>
          </div>
          <div class="grid-2">
            <div class="field">
              <label for="rPassword">Password</label>
              <input id="rPassword" class="input" type="text" placeholder="Leave blank on edit to keep" />
            </div>
            <div class="field">
              <label for="rWhatsapp">WhatsApp Number / Link</label>
              <input id="rWhatsapp" class="input" type="text" placeholder="03001234567 or https://wa.me/..." />
            </div>
          </div>
          <div class="grid-2">
            <div class="field">
              <label for="rAllowedUsers">Allowed Users Quota</label>
              <input id="rAllowedUsers" class="input" type="number" min="1" max="10000" value="50" />
            </div>
            <div class="field">
              <label for="rStatus">Account Status</label>
              <select id="rStatus" class="select">
                <option value="active">Active</option>
                <option value="suspended">Suspended</option>
              </select>
            </div>
          </div>
          <div class="grid-2">
            <div class="field">
              <label for="rProRate">Assigned Pro Price (Rs. PKR)</label>
              <input id="rProRate" class="input" type="number" min="0" placeholder="Default (500)" />
            </div>
            <div class="field">
              <label for="rMaxRate">Assigned Max Price (Rs. PKR)</label>
              <input id="rMaxRate" class="input" type="number" min="0" placeholder="Default (800)" />
            </div>
          </div>
          <div class="grid-2">
            <div class="field">
              <label for="rProCredits">Pro Plan Credits (Optional Override)</label>
              <input id="rProCredits" class="input" type="number" min="100" step="100" placeholder="Default (25,000)" />
            </div>
            <div class="field">
              <label for="rMaxCredits">Max Plan Credits (Optional Override)</label>
              <input id="rMaxCredits" class="input" type="number" min="100" step="100" placeholder="Default (45,000)" />
            </div>
          </div>
          <div class="grid-2">
            <div class="field">
              <label for="rDiscount">Flat Discount (Rs.)</label>
              <input id="rDiscount" class="input" type="number" min="0" value="0" />
            </div>
            <div class="field">
              <label for="rDiscountPct">Discount (%)</label>
              <input id="rDiscountPct" class="input" type="number" min="0" max="100" value="0" />
            </div>
          </div>
          <div class="field">
            <label for="rAddedBy">Added By (Admin Name)</label>
            <input id="rAddedBy" class="input" type="text" maxlength="60" placeholder="Admin" value="Admin" />
          </div>
          <div class="field" style="background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:10px;padding:10px 12px;">
            <label style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0;cursor:pointer;">
              <span>
                <strong style="display:block;color:var(--text-primary);font-size:13px;">Allow Multi-Device Allocation (2–5 Devices)</strong>
                <span style="display:block;font-size:11.5px;color:var(--text-muted);margin-top:2px;">Default OFF (1 Device only). Enable only for trusted resellers; all extra devices are tracked in Reports &amp; Resellers table.</span>
              </span>
              <input id="rAllowMultiDevice" type="checkbox" style="width:18px;height:18px;accent-color:#8b5cf6;cursor:pointer;flex-shrink:0;" />
            </label>
          </div>
          <div class="field" style="background:rgba(139,92,246,0.06);border:1px solid rgba(139,92,246,0.28);border-radius:10px;padding:12px 13px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
              <strong style="color:#e9d5ff;font-size:12.5px;">Dedicated Flow Sessions &amp; Extension Cutoff Access <span id="rAssignedSlotsBadge" class="badge badge-muted" style="margin-left:6px;font-size:10px;">Normal / All Slots</span></strong>
              <button id="rClearAssignedSlotsBtn" type="button" class="btn btn-ghost btn-xs">Clear Slots</button>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:8px;margin-bottom:10px;">
              <label style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 10px;border-radius:8px;border:1px solid rgba(245,158,11,0.34);background:rgba(245,158,11,0.07);margin:0;cursor:pointer;">
                <span>
                  <strong style="display:block;font-size:12px;color:#fde68a;">Allow Windows Extension</strong>
                  <span style="display:block;font-size:10.5px;color:var(--text-muted);">Bypass Global Cutoff for Windows users</span>
                </span>
                <input id="rAllowWinExtBypass" type="checkbox" style="width:17px;height:17px;accent-color:#f59e0b;cursor:pointer;flex-shrink:0;" />
              </label>
              <label style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 10px;border-radius:8px;border:1px solid rgba(139,92,246,0.38);background:rgba(139,92,246,0.10);margin:0;cursor:pointer;">
                <span>
                  <strong style="display:block;font-size:12px;color:#e9d5ff;">Allow Mac Extension</strong>
                  <span style="display:block;font-size:10.5px;color:var(--text-muted);">Bypass Global Cutoff for macOS users</span>
                </span>
                <input id="rAllowMacExtBypass" type="checkbox" style="width:17px;height:17px;accent-color:#8b5cf6;cursor:pointer;flex-shrink:0;" />
              </label>
            </div>
            <div style="font-size:11.5px;color:var(--text-muted);margin-bottom:8px;">Optional: Lock ALL users of this reseller (Extension, Desktop &amp; Mobile) to ONLY checked sessions. Leave empty to use all active / platform slots.</div>
            <div id="rAssignedSlotsPicker" style="display:flex;gap:6px;flex-wrap:wrap;"></div>
            <div style="margin-top:10px;padding-top:10px;border-top:1px dashed rgba(139,92,246,0.28);">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                <strong style="font-size:12px;color:#f5d0fe;">Random Equal Servers Per User (For This Reseller)</strong>
                <span id="rPerUserDistBadge" class="badge badge-muted" style="font-size:10px;">Inherit (Platform/Global)</span>
              </div>
              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <select id="rPerUserSlotMode" class="select" style="width:180px;padding:5px 9px;font-size:12px;">
                  <option value="inherit">Inherit (Platform / Global)</option>
                  <option value="all">Show Full Pool (No Cap)</option>
                  <option value="custom">Equal Random Limit (Set K)</option>
                </select>
                <input id="rPerUserSlotCount" class="input" type="number" min="1" max="50" value="2" style="width:74px;padding:5px 8px;font-size:12px;display:none;" />
                <div class="chips" style="margin:0;">
                  <button type="button" class="chip" data-r-pu-preset="inherit">Inherit</button>
                  <button type="button" class="chip" data-r-pu-preset="all">Full</button>
                  <button type="button" class="chip" data-r-pu-preset="1">1</button>
                  <button type="button" class="chip" data-r-pu-preset="2">2</button>
                  <button type="button" class="chip" data-r-pu-preset="3">3</button>
                  <button type="button" class="chip" data-r-pu-preset="4">4</button>
                </div>
              </div>
              <div style="font-size:11px;color:var(--text-muted);margin-top:5px;">Example: Pick <strong>2</strong> &rarr; every user of this reseller sees 2 random equally-balanced active servers (from their assigned slots above, or from total active slots if none checked).</div>
            </div>
          </div>
          <div class="field" id="rTotalPaidWrap">
            <label for="rTotalPaid">Recorded Paid Balance (Rs. PKR) — Adjust directly if needed</label>
            <input id="rTotalPaid" class="input" type="number" min="0" step="1" placeholder="0" />
          </div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn btn-ghost" data-close-modal="resellerModal">Cancel</button>
          <button id="resellerSubmitBtn" type="submit" class="btn btn-primary">Save Reseller</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: RESELLER SESSION & ACCESS DETAILS (FROM FLOW SESSIONS) -->
  <div id="resellerRoutingDetailModal" class="modal-backdrop hidden">
    <div class="modal" role="dialog" aria-modal="true" style="max-width:620px;">
      <div class="modal-head">
        <div>
          <h3 id="rrdModalTitle">Reseller Session &amp; Access Details</h3>
          <p id="rrdModalSub" style="font-size:12px;color:var(--text-muted);margin-top:2px;"></p>
        </div>
        <button type="button" class="btn btn-ghost btn-icon" data-close-modal="resellerRoutingDetailModal" aria-label="Close">&times;</button>
      </div>
      <div id="rrdModalBody" class="modal-body" style="display:flex;flex-direction:column;gap:14px;"></div>
      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" data-close-modal="resellerRoutingDetailModal">Close</button>
        <button id="rrdEditRulesBtn" type="button" class="btn btn-primary">Edit Reseller Rules</button>
      </div>
    </div>
  </div>

  <!-- MODAL: MANAGE RESELLER DUES & RECORD PAYMENT -->
  <div id="resellerDuesModal" class="modal-backdrop hidden">
    <div class="modal" role="dialog" aria-modal="true">
      <div class="modal-head">
        <div>
          <h3 id="duesModalTitle">Manage Reseller Dues</h3>
          <div id="duesModalSub" style="font-size:12px;color:var(--text-muted);margin-top:2px;"></div>
        </div>
        <button type="button" class="btn btn-ghost btn-icon" data-close-modal="resellerDuesModal" aria-label="Close">&times;</button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="duesResellerId" />
        <div class="grid-3" style="margin-bottom:14px;gap:10px;">
          <div class="kpi-card" style="padding:11px;">
            <div class="kpi-top"><span>Total Charges</span></div>
            <div class="kpi-val is-compact" id="duesTotalCharges">Rs. 0</div>
          </div>
          <div class="kpi-card" style="padding:11px;">
            <div class="kpi-top"><span>Total Paid</span></div>
            <div class="kpi-val is-compact" id="duesTotalPaid" style="color:#34d399;">Rs. 0</div>
          </div>
          <div class="kpi-card" style="padding:11px;">
            <div class="kpi-top"><span>Balance Due</span></div>
            <div class="kpi-val is-compact" id="duesBalanceVal" style="color:#fbbf24;">Rs. 0</div>
          </div>
        </div>

        <div id="duesUsersSummary" style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px;"></div>

        <div style="padding:13px;border-radius:10px;background:var(--bg-elevated);border:1px solid var(--border);margin-bottom:12px;">
          <div style="font-size:13px;font-weight:700;margin-bottom:4px;">Option 1 · Full Clearance (1-Click)</div>
          <div style="font-size:12px;color:var(--text-muted);margin-bottom:11px;">Sets reseller balance due to <strong>Rs. 0</strong>, marks all reseller users as <strong>PAID &amp; ACTIVE</strong>, and approves pending payment receipts immediately on the reseller portal.</div>
          <button id="duesClearAllBtn" type="button" class="btn btn-emerald" style="width:100%;">Clear All Dues (Set Rs. 0)</button>
        </div>

        <form id="duesPartialForm" style="padding:13px;border-radius:10px;background:var(--bg-elevated);border:1px solid var(--border);">
          <div style="font-size:13px;font-weight:700;margin-bottom:4px;">Option 2 · Record Partial / Custom Payment</div>
          <div style="font-size:12px;color:var(--text-muted);margin-bottom:10px;">Add a specific PKR amount received from this reseller without clearing remaining balance.</div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <input id="duesPartialAmount" class="input" type="number" min="1" step="1" placeholder="Enter amount in Rs. (e.g. 2500)" style="flex:1;min-width:150px;" required />
            <button id="duesRecordPartialBtn" type="submit" class="btn btn-primary">Record Payment</button>
          </div>
        </form>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" data-close-modal="resellerDuesModal">Close</button>
      </div>
    </div>
  </div>

  <!-- MODAL: VIEW RESELLER'S USERS -->
  <!-- Modal: Force Logout All + Cooldown Timer -->
  <div id="forceLogoutAllModal" class="modal-backdrop hidden">
    <div class="modal-box" style="max-width:480px;width:94%;">
      <div class="modal-head" style="padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
        <div>
          <h3 style="margin:0;font-size:16px;font-weight:800;color:#fda4af;">Force Logout All Users</h3>
          <div style="font-size:11.5px;color:var(--text-muted);margin-top:2px;">Signs out Chrome Extension, Desktop App &amp; Web Portal sessions</div>
        </div>
        <button type="button" id="flaCloseBtn" class="btn btn-ghost btn-xs" style="font-size:15px;padding:3px 9px;">&times;</button>
      </div>
      <div style="padding:16px 18px;">
        <div style="margin-bottom:12px;">
          <label for="flaScopeSelect" style="display:block;font-size:12px;font-weight:700;color:var(--text-secondary);margin-bottom:5px;">Target Users</label>
          <select id="flaScopeSelect" class="select" style="width:100%;">
            <option value="zero_credit" selected>0-Credit Cookie Pullers Only (Recommended)</option>
            <option value="suspects">Flagged Suspects Only (Active Thieves &amp; Watchlist)</option>
            <option value="extension">Chrome Extension Users Only (Keep Desktop App Online)</option>
            <option value="active24h">Active Users Only (Last 24 Hours)</option>
            <option value="all">All Users (Everyone on Chrome, Desktop &amp; Portal)</option>
          </select>
        </div>
        <div style="margin-bottom:12px;">
          <label for="flaCooldownSelect" style="display:block;font-size:12px;font-weight:700;color:var(--text-secondary);margin-bottom:5px;">Login Cooldown Timer (Wait before users can re-login)</label>
          <select id="flaCooldownSelect" class="select" style="width:100%;">
            <option value="0" selected>No Cooldown (0 min — Can re-login immediately)</option>
            <option value="2">2 Minutes Cooldown</option>
            <option value="5">5 Minutes Cooldown</option>
            <option value="10">10 Minutes Cooldown</option>
            <option value="15">15 Minutes Cooldown</option>
            <option value="30">30 Minutes Cooldown</option>
            <option value="60">60 Minutes Cooldown</option>
            <option value="custom">Custom Minutes...</option>
          </select>
          <input id="flaCustomMinInput" class="input hidden" type="number" min="1" max="240" value="5" placeholder="Enter cooldown minutes (1-240)" style="width:100%;margin-top:8px;" />
        </div>
        <div style="padding:10px 12px;border-radius:8px;background:rgba(244,63,94,0.09);border:1px solid rgba(244,63,94,0.3);font-size:11.5px;color:#fecdd3;line-height:1.45;">
          <strong>Note:</strong> Your Super Admin session is <strong>never</strong> logged out. As soon as users sign back in, they appear live in Monitor with a purple <strong>RE-LOGGED IN</strong> tag!
        </div>
      </div>
      <div style="padding:12px 18px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:8px;">
        <button type="button" id="flaCancelBtn" class="btn btn-ghost btn-sm">Cancel</button>
        <button type="button" id="flaConfirmBtn" class="btn btn-danger btn-sm">Force Logout Now</button>
      </div>
    </div>
  </div>

  <!-- Modal: Per-User / Selected Users Cooldown Period -->
  <div id="userCooldownModal" class="modal-backdrop hidden">
    <div class="modal-box" style="max-width:460px;width:94%;">
      <div class="modal-head" style="padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
        <div>
          <h3 id="ucdModalTitle" style="margin:0;font-size:16px;font-weight:800;color:#fcd34d;">Set Cooldown Period</h3>
          <div id="ucdModalSub" style="font-size:11.5px;color:var(--text-muted);margin-top:3px;">Temporarily block login &amp; cookie pulls for selected user(s)</div>
        </div>
        <button type="button" id="ucdCloseBtn" class="btn btn-ghost btn-xs" style="font-size:15px;padding:3px 9px;">&times;</button>
      </div>
      <div style="padding:16px 18px;display:flex;flex-direction:column;gap:12px;">
        <div>
          <label for="ucdDurationSelect" style="display:block;font-size:12px;font-weight:700;color:var(--text-secondary);margin-bottom:5px;">Cooldown Duration</label>
          <select id="ucdDurationSelect" class="select" style="width:100%;">
            <option value="5">5 Minutes</option>
            <option value="15" selected>15 Minutes</option>
            <option value="30">30 Minutes</option>
            <option value="60">1 Hour (60 min)</option>
            <option value="180">3 Hours (180 min)</option>
            <option value="360">6 Hours (360 min)</option>
            <option value="1440">24 Hours (1440 min)</option>
            <option value="custom">Custom Minutes...</option>
          </select>
          <input id="ucdCustomMinInput" class="input hidden" type="number" min="1" max="10080" value="20" placeholder="Enter cooldown minutes (1 - 10080)" style="width:100%;margin-top:8px;" />
        </div>
        <div>
          <label for="ucdReasonInput" style="display:block;font-size:12px;font-weight:700;color:var(--text-secondary);margin-bottom:5px;">Reason (Optional — logged in forensic history)</label>
          <input id="ucdReasonInput" class="input" type="text" placeholder="e.g. Suspicious cookie pulls / temporary pause" style="width:100%;" />
        </div>
        <label style="display:flex;align-items:flex-start;gap:9px;cursor:pointer;padding:9px 11px;border-radius:8px;background:rgba(245,158,11,0.09);border:1px solid rgba(245,158,11,0.3);">
          <input id="ucdForceLogoutChk" type="checkbox" checked style="margin-top:2px;width:15px;height:15px;accent-color:#f59e0b;" />
          <span style="font-size:11.5px;color:#fde68a;line-height:1.4;">
            <strong>Also Force Logout immediately (Recommended)</strong><br/>
            Kicks active sessions right now &amp; blocks login + cookie sync until cooldown ends (you can cancel anytime).
          </span>
        </label>
      </div>
      <div style="padding:12px 18px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:8px;">
        <button type="button" id="ucdCancelBtn" class="btn btn-ghost btn-sm">Cancel</button>
        <button type="button" id="ucdConfirmBtn" class="btn btn-primary btn-sm" style="background:linear-gradient(135deg,#f59e0b,#d97706);border:none;color:#0b1120;font-weight:800;">Apply Cooldown</button>
      </div>
    </div>
  </div>

  <!-- Modal: Ghost Admin User Panel + Live Forensic Logs (Zero Logout, Zero IP Mix!) -->
  <div id="ghostUserPanelModal" class="modal-backdrop hidden">
    <div class="modal-box" style="max-width:960px;width:96%;max-height:92vh;display:flex;flex-direction:column;">
      <div class="modal-head" style="padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:10px;">
        <div>
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <h3 id="ghostModalTitle" style="font-size:16px;font-weight:800;margin:0;color:#fff;">Ghost User Panel</h3>
            <span class="badge badge-emerald" style="font-size:10.5px;">Ghost Mode · Zero Logout · Zero IP Mix</span>
          </div>
          <div id="ghostModalSub" style="font-size:11.5px;color:var(--text-muted);margin-top:3px;">Read-only view of user's panel + live forensic logs</div>
        </div>
        <div style="display:flex;align-items:center;gap:6px;">
          <button type="button" id="ghostRefreshBtn" class="btn btn-ghost btn-xs">Refresh Logs</button>
          <button type="button" id="ghostCloseBtn" class="btn btn-ghost btn-xs" style="font-size:15px;padding:3px 9px;">&times;</button>
        </div>
      </div>
      <div id="ghostModalBody" style="padding:16px 18px;overflow-y:auto;flex:1;">
        <div class="empty-state">Loading user panel &amp; logs...</div>
      </div>
      <div id="ghostModalFoot" style="padding:12px 18px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;background:rgba(255,255,255,0.02);">
        <div style="font-size:11px;color:#6ee7b7;">Safe Admin Inspection: User session stays untouched and your Admin IP is NEVER recorded.</div>
        <div id="ghostModalActions" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;"></div>
      </div>
    </div>
  </div>

  <div id="resellerUsersModal" class="modal-backdrop hidden">
    <div class="modal modal-lg" role="dialog" aria-modal="true">
      <div class="modal-head">
        <div style="min-width:0;">
          <h3 id="rUsersModalTitle">Reseller Users</h3>
          <div id="rUsersModalSub" style="font-size:12px;color:var(--text-muted);margin-top:2px;overflow:hidden;text-overflow:ellipsis;"></div>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
          <button id="rUsersOpenDuesBtn" type="button" class="btn btn-amber btn-sm">Manage Dues</button>
          <button type="button" class="btn btn-ghost btn-icon" data-close-modal="resellerUsersModal" aria-label="Close">&times;</button>
        </div>
      </div>
      <div class="modal-body">
        <div id="rUsersStatsRow" style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px;"></div>
        <div id="rUsersSegmentTabs" class="subtabs" style="margin-bottom:12px;">
          <button type="button" class="subtab-btn active" data-ru-tab="subscribed">Subscribed Users (<span id="rUsersSubCnt">0</span>)</button>
          <button type="button" class="subtab-btn" data-ru-tab="demo">Demo Users (<span id="rUsersDemoCnt">0</span>)</button>
          <button type="button" class="subtab-btn" data-ru-tab="all">All (<span id="rUsersAllCnt">0</span>)</button>
        </div>
        <div class="toolbar" style="margin-bottom:10px;">
          <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input id="rUsersSearchInput" class="input" type="search" placeholder="Search this reseller's users by name or email..." />
          </div>
          <div class="filter-group">
            <select id="rUsersPayFilter" class="select" style="width:auto;min-width:155px;">
              <option value="all">All Users</option>
              <option value="online">Online Now (Live)</option>
              <option value="multi">Multi-Device (&gt;1)</option>
              <option value="paid">Paid</option>
              <option value="unpaid">Unpaid / Due</option>
              <option value="overdue">Overdue</option>
              <option value="expired">Expired</option>
            </select>
          </div>
        </div>
        <!-- Bulk Multi-Select Action Bar -->
        <div id="rUsersBulkBar" class="hidden" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:10px 12px;margin-bottom:10px;border-radius:10px;background:rgba(124,58,237,0.14);border:1px solid rgba(139,92,246,0.42);">
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <strong id="rUsersSelectedCount" style="font-size:12.5px;color:#ede9fe;">0 selected</strong>
            <button id="rUsersSelectAllVisibleBtn" type="button" class="btn btn-ghost btn-xs">Select All Visible</button>
            <button id="rUsersClearSelBtn" type="button" class="btn btn-ghost btn-xs">Clear</button>
          </div>
          <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
            <button id="rUsersBulkSuspendBtn" type="button" class="btn btn-amber btn-xs" data-ru-bulk="suspend">Suspend Selected</button>
            <button id="rUsersBulkUnsuspendBtn" type="button" class="btn btn-primary btn-xs" data-ru-bulk="unsuspend">Unsuspend Selected</button>
            <button id="rUsersBulkDeleteBtn" type="button" class="btn btn-danger btn-xs" data-ru-bulk="delete">Delete Selected</button>
          </div>
        </div>
        <div class="table-wrap" style="max-height:55vh;overflow-y:auto;">
          <table>
            <thead>
              <tr>
                <th style="width:36px;text-align:center;"><input id="rUsersSelectAllCb" type="checkbox" title="Select all visible users (Shift+Click rows for range select)" style="width:15px;height:15px;cursor:pointer;accent-color:#8b5cf6;" /></th>
                <th>User</th>
                <th>Plan &amp; Credits</th>
                <th>Days Left</th>
                <th>Payment</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="rUsersTableBody">
              <tr><td colspan="7" class="empty-state">Loading users...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-foot">
        <span id="rUsersFooterCount" style="margin-right:auto;font-size:12px;color:var(--text-muted);"></span>
        <button type="button" class="btn btn-ghost" data-close-modal="resellerUsersModal">Close</button>
      </div>
    </div>
  </div>

  <!-- MODAL: PAYMENT PROOF LIGHTBOX -->
  <div id="proofModal" class="modal-backdrop hidden">
    <div class="modal modal-lg" role="dialog" aria-modal="true" style="max-width:min(94vw,680px);">
      <div class="modal-head">
        <h3 id="proofModalTitle">Payment Receipt Proof</h3>
        <button type="button" class="btn btn-ghost btn-icon" data-close-modal="proofModal" aria-label="Close">&times;</button>
      </div>
      <div class="modal-body" style="text-align:center;">
        <img id="proofModalImg" src="" alt="Payment Proof" style="max-width:100%;max-height:70vh;border-radius:10px;border:1px solid var(--border-strong);" />
        <p id="proofModalMeta" style="margin-top:10px;font-size:12.5px;color:var(--text-muted);"></p>
      </div>
      <div class="modal-foot">
        <a id="proofModalOpenRaw" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-sm">Open Full Size</a>
        <button type="button" class="btn btn-primary btn-sm" data-close-modal="proofModal">Close</button>
      </div>
    </div>
  </div>

  <div id="toast" class="toast hidden" role="status" aria-live="polite"></div>

  <script>
  (() => {
    'use strict';

    const TOKEN_KEY = 'flowbypak_admin_token';
    const DEFAULT_TEMPLATE =
      'Welcome to PakFlow!\n\n' +
      'Portal Link: {{site_link}}\n' +
      'Name: {{name}}\n' +
      'Email: {{email}}\n' +
      'Password: {{password}}\n' +
      'Plan: {{plan}} ({{days}} days)\n\n' +
      'Sign in on the portal, download the latest Chrome extension from the top bar, and launch Google Flow in 1 click.\n' +
      'Support: {{whatsapp}}';
    const PLACEHOLDERS = ['{{site_link}}', '{{email}}', '{{password}}', '{{name}}', '{{plan}}', '{{days}}', '{{whatsapp}}'];
    const DEFAULT_RESELLER_TEMPLATE =
      '🤝 Welcome to PakFlow Reseller Program!\n' +
      'Your reseller account is ready:\n\n' +
      '🌐 Reseller Portal: {{reseller_link}}\n' +
      '👤 Name: {{name}}\n' +
      '📧 Email: {{email}}\n' +
      '🔑 Password: {{password}}\n' +
      '👥 User Quota: {{quota}} Users\n' +
      '💰 Rates: Pro Rs. {{pro_rate}} | Max Rs. {{max_rate}}\n' +
      '📞 Support WhatsApp: {{whatsapp}}\n\n' +
      'Login to your Reseller Panel to create & manage your clients anytime!';
    const RESELLER_PLACEHOLDERS = ['{{reseller_link}}', '{{name}}', '{{email}}', '{{password}}', '{{quota}}', '{{pro_rate}}', '{{max_rate}}', '{{whatsapp}}'];

    const VIEW_META = {
      users: ['Users & Approvals', 'Manage accounts, quick extend, reset limits & device locks'],
      sessions: ['Flow Sessions (1–15)', 'Google Flow (1–10), Nano Banana Pro (11–15) & live auto-shuffle'],
      resellers: ['Resellers & Payouts', 'Partners, daily analytics, payment receipts, bank & rates'],
      analytics: ['Analytics & Revenue', 'Estimated MRR, plan distribution & expiring account alerts'],
      reports: ['Reports & Live Monitor', 'Live concurrent users, daily signups/expiries, same-IP culprit radar & reseller device audit'],
      plans: ['Plans & Pricing', 'Manage subscription tiers, PKR pricing, credits & visibility'],
      extension: ['Extension Builder', 'Regenerate Chrome .zip from repo, upload builds & trial access'],
      security: ['Access Lock & Policy', 'Flow locks, public registration & maintenance mode'],
      template: ['Welcome Template', 'Customize the message copied when creating or sharing accounts'],
      settings: ['Settings & Broadcast', 'Platform channels, support contacts & global announcements'],
    };

    const PLAN_KEYS = ['basic', 'pro', 'max', 'demo'];

    let state = {
      users: [],
      usersPage: 1,
      usersLimit: 50,
      usersTotalFiltered: 0,
      usersTotalPages: 1,
      usersStats: { total: 0, active: 0, activeDemo: 0, activeDemoSite: 0, activeDemoReseller: 0, totalDemo: 0, expired: 0, suspended: 0 },
      pendingApprovals: [],
      stats: null,
      expiringUsers: [],
      slots: [],
      activeSlotGroup: 'flow',
      resellers: [],
      resellerAnalytics: null,
      resellerConfig: null,
      payments: [],
      controls: null,
      settings: null,
      activeView: 'users',
      activeResellerTab: 'partners',
      activeReportsTab: 'radar',
      reportsData: null,
      countdown: { enabled: false, targetMs: 0, epoch: 1, intervalMinutes: 60, lastShuffledAt: null },
      autoRefreshedTarget: 0,
    };

    const $ = (id) => document.getElementById(id);
    let toastTimer = null;

    function showToast(msg, isErr) {
      const el = $('toast');
      el.textContent = msg;
      el.className = 'toast ' + (isErr ? 'err' : 'ok');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => el.classList.add('hidden'), 3600);
    }

    function esc(s) {
      return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    // Overflow-proof PKR formatter for KPI cards (exact value preserved in tooltip)
    function formatPKRCard(amount) {
      const n = Math.round(Number(amount || 0));
      const exact = 'Rs. ' + n.toLocaleString();
      if (Math.abs(n) >= 1_000_000_000) {
        return { text: 'Rs. ' + (n / 1_000_000_000).toFixed(2) + 'B', exact, compact: true };
      }
      if (Math.abs(n) >= 10_000_000) {
        return { text: 'Rs. ' + (n / 1_000_000).toFixed(2) + 'M', exact, compact: true };
      }
      return { text: exact, exact, compact: exact.length >= 11 };
    }

    function setPkrKpi(elId, subId, amount, fallbackSub) {
      const el = $(elId);
      if (!el) return;
      const f = formatPKRCard(amount);
      el.textContent = f.text;
      el.title = f.exact;
      el.classList.toggle('is-compact', f.compact);
      if (subId && $(subId)) {
        $(subId).textContent = (f.text !== f.exact) ? ('Exact: ' + f.exact) : fallbackSub;
        $(subId).title = f.exact;
      }
    }

    function getToken() {
      try { return localStorage.getItem(TOKEN_KEY) || ''; } catch { return ''; }
    }

    async function api(path, opts = {}) {
      const headers = Object.assign({ Accept: 'application/json' }, opts.headers || {});
      const tok = getToken();
      if (tok) headers.Authorization = 'Bearer ' + tok;
      if (opts.body && typeof opts.body === 'string' && !headers['Content-Type']) {
        headers['Content-Type'] = 'application/json';
      }
      const res = await fetch(path, Object.assign({}, opts, { headers, cache: 'no-store' }));
      const data = await res.json().catch(() => ({}));
      if (res.status === 401 || res.status === 403) {
        if (path !== '/api/admin/login') {
          localStorage.removeItem(TOKEN_KEY);
          showLogin();
        }
        throw new Error(data.message || data.error || 'Session expired');
      }
      if (!res.ok) throw new Error(data.message || data.error || ('HTTP ' + res.status));
      return data;
    }

    function formatClock(sec) {
      const s = Math.max(0, Math.floor(sec));
      const h = Math.floor(s / 3600);
      const m = Math.floor((s % 3600) / 60);
      const r = s % 60;
      const p = (n) => (n < 10 ? '0' + n : String(n));
      return p(h) + ':' + p(m) + ':' + p(r);
    }

    function formatWa(raw) {
      const s = String(raw || '').trim();
      if (!s) return 'Contact support';
      if (/^https?:\/\//i.test(s)) return s;
      const d = s.replace(/\D/g, '');
      if (d.length >= 9) return 'https://wa.me/' + (d.startsWith('0') && d.length === 11 ? '92' + d.slice(1) : d);
      return s;
    }

    function fillTemplate(tpl, vars) {
      let out = String(tpl || DEFAULT_TEMPLATE);
      const map = {
        '{{site_link}}': vars.site_link || window.location.origin,
        '{{email}}': vars.email || '',
        '{{password}}': vars.password || '(Existing Password)',
        '{{name}}': vars.name || vars.email || 'User',
        '{{plan}}': String(vars.plan || 'Pro').toUpperCase(),
        '{{days}}': String(vars.days ?? 30),
        '{{whatsapp}}': formatWa(vars.whatsapp),
      };
      for (const [k, v] of Object.entries(map)) out = out.split(k).join(String(v));
      return out;
    }

    function openShareLoginModal(user, headingText) {
      const tpl = (state.controls && state.controls.messageTemplate) || DEFAULT_TEMPLATE;
      const wa = (state.settings && (state.settings.whatsappSupport || state.settings.whatsappNumber || state.settings.whatsappPhone)) || '';
      const isDemo = String(user.plan || '').toLowerCase() === 'demo';
      const demoHrsVal = Number(user.demoHours || 2);
      const durationLabel = isDemo
        ? ((demoHrsVal < 1 ? (Math.round(demoHrsVal * 60) + ' Mins') : (demoHrsVal + ' Hours')) + ' Demo')
        : String(user.days ?? user.daysRemaining ?? 30);
      let msg = fillTemplate(tpl, {
        site_link: window.location.origin,
        name: user.name || user.username || (user.email || '').split('@')[0],
        email: user.email || '',
        password: user.password || user.plainPasswordHint || '(Use your saved password)',
        plan: user.plan || 'pro',
        days: durationLabel,
        whatsapp: wa,
      });
      if (isDemo) {
        msg = msg.replace(/\(\s*([0-9.]+\s*(?:Hours|Mins)\s*Demo)\s*days\s*\)/gi, '($1)');
      }
      $('welcomeModalHeading').textContent = headingText || 'Share Client Login';
      $('welcomeCopySub').textContent = (user.email || '') + ' · ' + String(user.plan || 'pro').toUpperCase() + ' (' + (isDemo ? durationLabel : ((user.days ?? user.daysRemaining ?? 0) + ' days')) + ')';
      $('welcomeCopyText').value = msg;
      $('welcomeWaLink').href = 'https://wa.me/?text=' + encodeURIComponent(msg);
      $('welcomeCopyModal').classList.remove('hidden');
    }

    function fillResellerTemplate(tpl, vars) {
      let out = String(tpl || DEFAULT_RESELLER_TEMPLATE);
      const map = {
        '{{reseller_link}}': vars.reseller_link || (window.location.origin + '/reseller'),
        '{{site_link}}': vars.reseller_link || (window.location.origin + '/reseller'),
        '{{name}}': vars.name || vars.email || 'Reseller',
        '{{email}}': vars.email || '',
        '{{password}}': vars.password || '(Use your saved password)',
        '{{quota}}': String(vars.quota ?? 50),
        '{{pro_rate}}': String(vars.pro_rate ?? 500),
        '{{max_rate}}': String(vars.max_rate ?? 800),
        '{{whatsapp}}': vars.whatsapp || 'Contact Support',
      };
      Object.entries(map).forEach(([k, v]) => { out = out.split(k).join(String(v)); });
      return out;
    }

    function openShareResellerModal(reseller, headingText) {
      const tpl = (state.controls && state.controls.resellerMessageTemplate) || DEFAULT_RESELLER_TEMPLATE;
      const supportWa = (state.settings && (state.settings.whatsappSupport || state.settings.whatsappNumber || state.settings.whatsappPhone)) || '';
      const defRates = (state.settings && state.settings.resellerRates) || {};
      const effProRate = Math.round(Number(reseller.proRate ?? (reseller.rates && reseller.rates.pro) ?? defRates.pro ?? 500));
      const effMaxRate = Math.round(Number(reseller.maxRate ?? (reseller.rates && reseller.rates.max) ?? defRates.max ?? 800));
      const msg = fillResellerTemplate(tpl, {
        reseller_link: window.location.origin + '/reseller',
        name: reseller.name || (reseller.email || '').split('@')[0],
        email: reseller.email || '',
        password: reseller.password || '(Use your saved password)',
        quota: reseller.allowedUsers ?? 50,
        pro_rate: effProRate,
        max_rate: effMaxRate,
        whatsapp: supportWa,
      });
      const rPhoneDigits = String(reseller.whatsapp || '').replace(/[^\d]/g, '');
      const waTarget = rPhoneDigits
        ? ('https://wa.me/' + rPhoneDigits + '?text=' + encodeURIComponent(msg))
        : ('https://wa.me/?text=' + encodeURIComponent(msg));
      $('welcomeModalHeading').textContent = headingText || 'Share Reseller Login';
      $('welcomeCopySub').textContent = (reseller.name || 'Reseller') + ' · ' + (reseller.email || '') + ' · Quota: ' + (reseller.allowedUsers ?? 50) + ' users';
      $('welcomeCopyText').value = msg;
      $('welcomeWaLink').href = waTarget;
      $('welcomeCopyModal').classList.remove('hidden');
    }

    // ── Countdown Engine ──
    function syncCountdown(sh) {
      if (!sh) return;
      const enabled = Boolean(sh.enabled);
      let targetMs = 0;
      if (enabled) {
        if (typeof sh.remainingSeconds === 'number') targetMs = Date.now() + Math.max(0, sh.remainingSeconds) * 1000;
        else if (sh.nextShuffleTs) targetMs = Number(sh.nextShuffleTs) * 1000;
        else if (sh.nextShuffleAt) targetMs = Date.parse(sh.nextShuffleAt) || 0;
      }
      state.countdown = {
        enabled,
        targetMs,
        epoch: Number(sh.shuffleEpoch || 1),
        intervalMinutes: Number(sh.intervalMinutes || 60),
        lastShuffledAt: sh.lastShuffledAt || null,
      };
      tickCountdown();
    }

    function tickCountdown() {
      const c = state.countdown;
      const topPill = $('topCountdownPill');
      const topTxt = $('topCountdownText');
      const clock = $('liveCountdownClock');
      const meta = $('liveCountdownMeta');

      if (!c.enabled || !c.targetMs) {
        topPill.classList.add('hidden');
        clock.textContent = 'Timer Off';
        clock.classList.add('is-off');
        meta.textContent = 'Epoch #' + c.epoch + (c.lastShuffledAt ? (' · Last reshuffled ' + new Date(c.lastShuffledAt).toLocaleTimeString()) : ' · Enable timer below to auto-rotate sessions');
        return;
      }
      const left = Math.max(0, Math.ceil((c.targetMs - Date.now()) / 1000));
      const fmt = formatClock(left);
      topPill.classList.remove('hidden');
      topTxt.textContent = 'Shuffle ' + fmt;
      clock.textContent = fmt;
      clock.classList.remove('is-off');
      meta.textContent = 'Epoch #' + c.epoch + ' · Every ' + c.intervalMinutes + ' min' + (c.lastShuffledAt ? (' · Last reshuffle ' + new Date(c.lastShuffledAt).toLocaleTimeString()) : '');

      if (left <= 0 && state.autoRefreshedTarget !== c.targetMs) {
        state.autoRefreshedTarget = c.targetMs;
        setTimeout(() => loadControlsOnly(), 1200);
      }
    }
    setInterval(tickCountdown, 1000);

    // ── View Navigation & Mobile Drawer ──
    function setView(viewName) {
      state.activeView = viewName;
      document.querySelectorAll('.view-pane').forEach((el) => el.classList.toggle('hidden', el.id !== 'view-' + viewName));
      document.querySelectorAll('.nav-btn[data-view]').forEach((b) => b.classList.toggle('active', b.dataset.view === viewName));
      const meta = VIEW_META[viewName] || ['Admin Console', ''];
      $('topbarTitle').textContent = meta[0];
      $('topbarSub').textContent = meta[1];
      closeDrawer();
      if (viewName === 'analytics') loadAnalyticsView();
      if (viewName === 'reports') loadReportsView();
      if (viewName === 'resellers' && state.activeResellerTab === 'analytics') loadResellerAnalytics();
      if (viewName === 'resellers' && state.activeResellerTab === 'config') loadResellerConfig();
    }

    function openDrawer() {
      $('sidebar').classList.add('is-open');
      $('sidebarBackdrop').classList.remove('hidden');
    }
    function closeDrawer() {
      $('sidebar').classList.remove('is-open');
      $('sidebarBackdrop').classList.add('hidden');
    }

    document.querySelectorAll('.nav-btn[data-view]').forEach((btn) => {
      btn.addEventListener('click', () => setView(btn.dataset.view));
    });
    $('openSidebarBtn').addEventListener('click', openDrawer);
    $('closeSidebarBtn').addEventListener('click', closeDrawer);
    $('sidebarBackdrop').addEventListener('click', closeDrawer);
    $('topCountdownPill').addEventListener('click', () => setView('sessions'));
    $('topMaintPill').addEventListener('click', () => setView('security'));

    // Reseller subtabs
    document.querySelectorAll('#resellerSubtabs .subtab-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const tab = btn.dataset.rtab;
        state.activeResellerTab = tab;
        document.querySelectorAll('#resellerSubtabs .subtab-btn').forEach((b) => b.classList.toggle('active', b === btn));
        document.querySelectorAll('.rtab-pane').forEach((p) => p.classList.toggle('hidden', p.id !== 'rtab-' + tab));
        if (tab === 'analytics') loadResellerAnalytics();
        if (tab === 'config') loadResellerConfig();
      });
    });

    // Slot group subtabs (Flow 1-10 vs Nano Banana 11-15)
    document.querySelectorAll('#slotGroupTabs .subtab-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.activeSlotGroup = btn.dataset.slotTab;
        document.querySelectorAll('#slotGroupTabs .subtab-btn').forEach((b) => b.classList.toggle('active', b === btn));
        renderSessions();
      });
    });

    // Modal close helpers
    document.querySelectorAll('[data-close-modal]').forEach((b) => {
      b.addEventListener('click', () => $(b.dataset.closeModal).classList.add('hidden'));
    });
    document.querySelectorAll('.modal-backdrop').forEach((bd) => {
      bd.addEventListener('click', (e) => { if (e.target === bd) bd.classList.add('hidden'); });
    });

    // ── Data Loading ──
    async function loadControlsOnly() {
      try {
        const cfg = await api('/api/admin/controls/config');
        state.controls = cfg;
        renderControls(cfg);
      } catch {}
    }

    function buildUsersUrl(page) {
      const params = new URLSearchParams();
      params.set('page', String(Math.max(1, page || state.usersPage || 1)));
      params.set('limit', String(state.usersLimit || 50));
      const q = $('userSearchInput').value.trim();
      const planF = $('userPlanFilter').value;
      const statusF = $('userStatusFilter').value;
      const addedByF = $('userAddedByFilter') ? $('userAddedByFilter').value : 'all';
      const devicesF = $('userDevicesFilter') ? $('userDevicesFilter').value : 'all';
      if (q) params.set('q', q);
      if (planF && planF !== 'all') params.set('plan', planF);
      if (statusF && statusF !== 'all') params.set('status', statusF);
      if (addedByF && addedByF !== 'all') params.set('addedBy', addedByF);
      if (devicesF && devicesF !== 'all') params.set('devices', devicesF);
      return '/api/admin/users?' + params.toString();
    }

    function syncAddedByFilterOptions(opts) {
      const sel = $('userAddedByFilter');
      if (!sel || !Array.isArray(opts)) return;
      const curVal = sel.value || 'all';
      const seen = new Set(['all']);
      const list = ['Admin'];
      opts.forEach((v) => {
        const clean = String(v || '').trim();
        if (clean && !list.some((x) => x.toLowerCase() === clean.toLowerCase())) list.push(clean);
      });
      sel.innerHTML = '<option value="all">All Added By</option>' + list.map((name) => {
        seen.add(name);
        return '<option value="' + esc(name) + '">' + esc(name) + '</option>';
      }).join('');
      sel.value = seen.has(curVal) ? curVal : 'all';
    }

    function applyUsersResponse(data) {
      state.users = Array.isArray(data.users) ? data.users : [];
      state.usersPage = Math.max(1, Number(data.page || 1));
      state.usersLimit = Math.max(10, Number(data.limit || state.usersLimit || 50));
      state.usersTotalFiltered = Number(data.totalFiltered ?? data.total ?? state.users.length);
      state.usersTotalPages = Math.max(1, Number(data.totalPages || 1));
      if (Array.isArray(data.addedByOptions)) syncAddedByFilterOptions(data.addedByOptions);
      if (data.stats && typeof data.stats === 'object') {
        state.usersStats = {
          total: Number(data.stats.total || 0),
          active: Number(data.stats.active || 0),
          activeDemo: Number(data.stats.activeDemo || 0),
          activeDemoSite: Number(data.stats.activeDemoSite || 0),
          activeDemoReseller: Number(data.stats.activeDemoReseller || 0),
          totalDemoSite: Number(data.stats.totalDemoSite || 0),
          totalDemoReseller: Number(data.stats.totalDemoReseller || 0),
          totalDemo: Number(data.stats.totalDemo || 0),
          expired: Number(data.stats.expired || 0),
          suspended: Number(data.stats.suspended || 0),
        };
      }
      renderUsers();
    }

    async function loadUsersPage(page) {
      const targetPage = Math.max(1, Number(page || 1));
      try {
        const data = await api(buildUsersUrl(targetPage));
        applyUsersResponse(data);
      } catch (err) {
        showToast(err.message, true);
      }
    }

    async function loadAnalyticsView() {
      const [statsRes, expRes] = await Promise.allSettled([
        api('/api/admin/stats'),
        api('/api/admin/users?status=expiring&limit=100'),
      ]);
      if (statsRes.status === 'fulfilled') state.stats = statsRes.value;
      if (expRes.status === 'fulfilled') state.expiringUsers = Array.isArray(expRes.value.users) ? expRes.value.users : [];
      renderAnalytics();
    }

    async function loadResellerAnalytics() {
      try {
        const res = await api('/api/admin/resellers/analytics');
        state.resellerAnalytics = res;
        renderResellerAnalytics();
      } catch (err) {
        showToast(err.message, true);
      }
    }

    async function loadResellerConfig() {
      try {
        const res = await api('/api/admin/settings/reseller-config');
        state.resellerConfig = res;
        renderResellerConfig(res);
      } catch (err) {
        showToast(err.message, true);
      }
    }

    async function loadAll() {
      const [usersRes, pendingRes, slotsRes, cfgRes, resellersRes, paymentsRes, settingsRes] = await Promise.allSettled([
        api(buildUsersUrl(state.usersPage)),
        api('/api/admin/pending-approvals'),
        api('/api/admin/slots'),
        api('/api/admin/controls/config'),
        api('/api/admin/resellers'),
        api('/api/admin/reseller-payments'),
        api('/api/admin/settings'),
      ]);

      if (usersRes.status === 'fulfilled') applyUsersResponse(usersRes.value);
      if (pendingRes.status === 'fulfilled') {
        state.pendingApprovals = Array.isArray(pendingRes.value.pending) ? pendingRes.value.pending : [];
        renderPendingApprovals();
      }
      if (slotsRes.status === 'fulfilled') {
        state.slots = Array.isArray(slotsRes.value.slots) ? slotsRes.value.slots : [];
      }
      if (cfgRes.status === 'fulfilled') {
        state.controls = cfgRes.value;
        renderControls(cfgRes.value);
      }
      renderSessions();

      if (resellersRes.status === 'fulfilled') {
        state.resellers = Array.isArray(resellersRes.value.resellers) ? resellersRes.value.resellers : [];
        renderResellers();
        renderFlowResellerRoutingTable();
      }
      if (paymentsRes.status === 'fulfilled') {
        state.payments = Array.isArray(paymentsRes.value.payments) ? paymentsRes.value.payments : [];
        renderPayments();
      }
      if (settingsRes.status === 'fulfilled') {
        state.settings = settingsRes.value.settings || {};
        renderSettings(state.settings);
        renderPlansEditor(state.settings);
      }
      if (state.activeView === 'analytics') loadAnalyticsView();
      loadReportsView(true);
      if (state.activeView === 'resellers' && state.activeResellerTab === 'analytics') loadResellerAnalytics();
      if (state.activeView === 'resellers' && state.activeResellerTab === 'config') loadResellerConfig();
    }

    // ── Render: Pending Approvals ──
    function renderPendingApprovals() {
      const list = state.pendingApprovals || [];
      const card = $('pendingApprovalsCard');
      $('pendingCountNum').textContent = String(list.length);
      if (!list.length) {
        card.classList.add('hidden');
        return;
      }
      card.classList.remove('hidden');
      $('pendingTableBody').innerHTML = list.map((u) => (
        '<tr>' +
          '<td><div class="user-cell-name">' + esc(u.name || u.username || 'User') + '</div><div class="user-cell-email">' + esc(u.email) + '</div></td>' +
          '<td><span class="badge badge-blue">' + esc(String(u.plan || 'pro').toUpperCase()) + '</span> <span style="font-size:11.5px;color:var(--text-muted);">(' + Number(u.requestedDays || 20) + 'd)</span></td>' +
          '<td>' + esc(u.resellerName || u.resellerEmail || 'Direct') + '</td>' +
          '<td><div class="actions-cell">' +
            '<button type="button" class="btn btn-emerald btn-sm" data-pend-act="approve" data-id="' + u.id + '">Approve</button>' +
            '<button type="button" class="btn btn-danger btn-sm" data-pend-act="reject" data-id="' + u.id + '">Reject</button>' +
          '</div></td>' +
        '</tr>'
      )).join('');
    }

    $('pendingTableBody').addEventListener('click', async (e) => {
      const btn = e.target.closest('button[data-pend-act]');
      if (!btn) return;
      const id = Number(btn.dataset.id);
      const act = btn.dataset.pendAct;
      btn.disabled = true;
      try {
        const res = await api('/api/admin/users/' + id + '/' + act, { method: 'PUT', body: '{}' });
        showToast(res.message || ('Request ' + act + 'd'));
        await loadAll();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    // ── Render: Users ──
    function renderUsers() {
      const stStats = state.usersStats || { total: 0, active: 0, activeDemo: 0, activeDemoSite: 0, activeDemoReseller: 0, totalDemoSite: 0, totalDemoReseller: 0, totalDemo: 0, expired: 0, suspended: 0 };
      const activeDemoSite = Number(stStats.activeDemoSite ?? 0);
      const activeDemoRes = Number(stStats.activeDemoReseller ?? 0);
      const totalDemoSite = Number(stStats.totalDemoSite ?? 0);
      const totalDemoRes = Number(stStats.totalDemoReseller ?? 0);
      const assignedTrialSlot = Number((state.settings && state.settings.demoConfig && state.settings.demoConfig.assignedSlot) || 0);
      $('kpiTotal').textContent = stStats.total.toLocaleString();
      $('kpiActive').textContent = stStats.active.toLocaleString();
      $('kpiExpired').textContent = stStats.expired.toLocaleString();
      $('kpiSuspended').textContent = stStats.suspended.toLocaleString();
      if ($('kpiSiteTrial')) $('kpiSiteTrial').textContent = activeDemoSite.toLocaleString();
      if ($('kpiSiteTrialSub')) {
        $('kpiSiteTrialSub').textContent = totalDemoSite.toLocaleString() + ' total · ' + (assignedTrialSlot >= 1 ? ('Slot ' + assignedTrialSlot) : 'Auto Slot');
      }
      if ($('kpiResellerDemo')) $('kpiResellerDemo').textContent = activeDemoRes.toLocaleString();
      if ($('kpiResellerDemoSub')) {
        $('kpiResellerDemoSub').textContent = totalDemoRes.toLocaleString() + ' total reseller demos';
      }
      $('navUsersCount').textContent = stStats.total.toLocaleString();

      const rows = state.users;
      const totalF = state.usersTotalFiltered;
      const startIdx = totalF > 0 ? ((state.usersPage - 1) * state.usersLimit + 1) : 0;
      const endIdx = totalF > 0 ? Math.min(totalF, startIdx + rows.length - 1) : 0;
      $('usersPageInfo').textContent = totalF > 0
        ? ('Showing ' + startIdx.toLocaleString() + '–' + endIdx.toLocaleString() + ' of ' + totalF.toLocaleString() + ' users')
        : 'Showing 0 users';
      $('usersPageIndicator').textContent = 'Page ' + state.usersPage + ' / ' + state.usersTotalPages;
      $('usersPrevBtn').disabled = state.usersPage <= 1;
      $('usersNextBtn').disabled = state.usersPage >= state.usersTotalPages;

      const tbody = $('usersTableBody');
      if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="empty-state">No users match your filter.</td></tr>';
        return;
      }

      tbody.innerHTML = rows.map((u) => {
        const plan = String(u.plan || 'basic').toUpperCase();
        const isDemo = plan === 'DEMO' || Boolean(u.isDemo);
        const days = Number(u.daysRemaining || 0);
        const expMs = u.planExpiresAt ? Date.parse(String(u.planExpiresAt)) : 0;
        const remSec = expMs > Date.now() ? Math.floor((expMs - Date.now()) / 1000) : Number(u.remainingSeconds || 0);
        const isDemoActive = isDemo && remSec > 0;
        const isSusp = String(u.status || '').toLowerCase() === 'suspended' || u.isLocked;
        const statusBadge = isSusp
          ? '<span class="badge badge-rose">Suspended</span><div style="font-size:10px;color:#fda4af;margin-top:2px;">by Admin</div>'
          : ((isDemo ? isDemoActive : (days > 0 || plan === 'BASIC'))
            ? '<span class="badge badge-emerald">' + (isDemo ? 'Demo Active' : 'Active') + '</span>'
            : '<span class="badge badge-amber">Expired</span>');
        const planBadge = plan === 'BASIC' || plan === 'FREE'
          ? '<span class="badge badge-muted">' + esc(plan) + '</span>'
          : (isDemo
            ? '<span class="badge badge-amber">DEMO</span>'
            : '<span class="badge badge-blue">' + esc(plan) + '</span>');
        let validityLabel = days + 'd left';
        if (isDemo) {
          if (remSec <= 0) {
            validityLabel = '0m (Ended)';
          } else if (remSec < 3600) {
            validityLabel = Math.max(1, Math.ceil(remSec / 60)) + 'm left';
          } else {
            const dh = Math.floor(remSec / 3600);
            const dm = Math.floor((remSec % 3600) / 60);
            validityLabel = dm > 0 ? (dh + 'h ' + dm + 'm left') : (dh + 'h left');
          }
        }
        const resellerTag = u.resellerName
          ? (' <span class="badge badge-muted" style="margin-left:4px;font-size:10px;">' + esc(u.resellerName) + '</span>')
          : (' <span class="badge badge-muted" style="margin-left:4px;font-size:10px;opacity:0.85;">by ' + esc(u.addedBy || 'Admin') + '</span>');
        const credNum = Number(u.credits ?? 0);
        return (
          '<tr>' +
            '<td><div class="user-cell-name">' + esc(u.name || u.username || 'User') + resellerTag + '</div><div class="user-cell-email">' + esc(u.email) + '</div></td>' +
            '<td>' + planBadge + '<div style="font-size:11px;color:var(--text-muted);font-family:var(--font-mono);margin-top:3px;">' + credNum.toLocaleString() + ' cr</div></td>' +
            '<td>' +
              '<div style="font-family:var(--font-mono);font-weight:700;margin-bottom:4px;">' + validityLabel + '</div>' +
              '<div class="quick-ext-row">' +
                '<button type="button" class="btn btn-ghost btn-xs" data-act="ext-days" data-days="7" data-id="' + u.id + '">+7d</button>' +
                '<button type="button" class="btn btn-ghost btn-xs" data-act="ext-days" data-days="15" data-id="' + u.id + '">+15d</button>' +
                '<button type="button" class="btn btn-ghost btn-xs" data-act="ext-days" data-days="30" data-id="' + u.id + '">+30d</button>' +
              '</div>' +
            '</td>' +
            '<td>' + statusBadge + '</td>' +
            '<td style="font-family:var(--font-mono);"><span class="badge badge-muted">' + Math.max(1, Number(u.maxDevices || 1)) + ' Dev' + (Number(u.maxDevices || 1) > 1 ? 's' : '') + '</span> <span style="font-size:11px;color:var(--text-muted);">(' + Number(u.deviceSwitchCount || 0) + ' sw)</span></td>' +
            '<td><div class="actions-cell">' +
              (isSusp
                ? '<button type="button" class="btn btn-primary btn-xs" data-act="unsuspend-user" data-id="' + u.id + '" title="Re-activate this suspended user immediately">Unsuspend</button>'
                : '<button type="button" class="btn btn-amber btn-xs" data-act="suspend-user" data-id="' + u.id + '" title="Suspend &amp; kick this user">Suspend</button>') +
              '<button type="button" class="btn btn-ghost btn-xs" data-act="inspect-user" data-id="' + u.id + '" title="Open Read-Only Ghost User Panel + Live Logs (Zero Logout, Zero IP Mix)" style="border-color:rgba(139,92,246,0.55);color:#ddd6fe;">Panel</button>' +
              '<button type="button" class="btn btn-ghost btn-xs" data-act="force-logout-user" data-id="' + u.id + '" title="Force logout from Chrome, Desktop &amp; Portal (watch Monitor when they log back in)" style="border-color:rgba(251,191,36,0.45);color:#fde68a;">Logout</button>' +
              '<button type="button" class="btn btn-ghost btn-xs" data-act="share-user" data-id="' + u.id + '" title="Copy / Share Login">Share</button>' +
              '<button type="button" class="btn btn-ghost btn-xs" data-act="edit-user" data-id="' + u.id + '">Edit</button>' +
              '<button type="button" class="btn btn-ghost btn-xs" data-act="reset-limit" data-id="' + u.id + '" title="Restore credits, quota &amp; unlock">Reset</button>' +
              '<button type="button" class="btn btn-ghost btn-xs" data-act="reset-dev" data-id="' + u.id + '" title="Reset Device Lock">Unlock</button>' +
              '<button type="button" class="btn btn-danger btn-xs" data-act="del-user" data-id="' + u.id + '">Delete</button>' +
            '</div></td>' +
          '</tr>'
        );
      }).join('');
    }

    let userSearchDebounce = null;
    $('userSearchInput').addEventListener('input', () => {
      clearTimeout(userSearchDebounce);
      userSearchDebounce = setTimeout(() => loadUsersPage(1), 280);
    });
    $('userPlanFilter').addEventListener('change', () => loadUsersPage(1));
    $('userStatusFilter').addEventListener('change', () => loadUsersPage(1));
    if ($('userAddedByFilter')) $('userAddedByFilter').addEventListener('change', () => loadUsersPage(1));
    if ($('userDevicesFilter')) $('userDevicesFilter').addEventListener('change', () => loadUsersPage(1));
    $('usersPrevBtn').addEventListener('click', () => { if (state.usersPage > 1) loadUsersPage(state.usersPage - 1); });
    $('usersNextBtn').addEventListener('click', () => { if (state.usersPage < state.usersTotalPages) loadUsersPage(state.usersPage + 1); });

    $('usersTableBody').addEventListener('click', async (e) => {
      const btn = e.target.closest('button[data-act]');
      if (!btn) return;
      const id = Number(btn.dataset.id);
      const act = btn.dataset.act;
      const user = state.users.find((u) => Number(u.id) === id);
      if (!user) return;

      if (act === 'edit-user') {
        openUserModal(user);
      } else if (act === 'inspect-user') {
        openGhostUserPanel(id);
      } else if (act === 'suspend-user' || act === 'unsuspend-user') {
        const isUnsusp = act === 'unsuspend-user';
        if (!isUnsusp && !confirm('Suspend ' + user.email + ' and revoke all active sessions?')) return;
        btn.disabled = true;
        try {
          const res = await api('/api/admin/reports/suspend-user', {
            method: 'POST',
            body: JSON.stringify({
              userId: id,
              action: isUnsusp ? 'unsuspend' : 'suspend',
              reason: isUnsusp ? '' : 'Suspended by Admin (Users Panel)'
            })
          });
          showToast(res.message || (isUnsusp ? 'User unsuspended' : 'User suspended'));
          await loadUsersPage(state.usersPage);
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      } else if (act === 'force-logout-user') {
        if (!confirm('Force logout ' + user.email + ' from ALL devices (Chrome Extension, Desktop App & Portal)? You can watch Live Monitor to see when they log back in.')) return;
        btn.disabled = true;
        try {
          const res = await api('/api/admin/reports/force-logout', {
            method: 'POST',
            body: JSON.stringify({ userId: id })
          });
          showToast(res.message || 'User force logged out');
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      } else if (act === 'share-user') {
        openShareLoginModal(user, 'Share Client Login · ' + (user.name || user.email));
      } else if (act === 'ext-days') {
        const addDays = Number(btn.dataset.days || 30);
        btn.disabled = true;
        try {
          await api('/api/admin/users/' + id, { method: 'PUT', body: JSON.stringify({ addDays }) });
          showToast('Extended ' + user.email + ' by +' + addDays + ' days');
          await loadUsersPage(state.usersPage);
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      } else if (act === 'reset-limit') {
        btn.disabled = true;
        try {
          const res = await api('/api/admin/users/' + id + '/reset-limit', { method: 'POST', body: '{}' });
          showToast(res.message || 'Limit & credits reset');
          await loadUsersPage(state.usersPage);
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      } else if (act === 'reset-dev') {
        btn.disabled = true;
        try {
          const res = await api('/api/admin/users/' + id + '/reset-device-lock', { method: 'POST', body: '{}' });
          showToast(res.message || 'Device lock reset');
          await loadUsersPage(state.usersPage);
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      } else if (act === 'del-user') {
        if (!confirm('Delete user ' + user.email + '?')) return;
        btn.disabled = true;
        try {
          await api('/api/admin/users/' + id, { method: 'DELETE' });
          showToast('User deleted');
          await loadAll();
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      }
    });

    // ── Add / Edit User Modal ──
    function getDefaultCreditsForPlan(planKey) {
      const p = String(planKey || 'pro').toLowerCase();
      const rc = (state.resellerConfig && state.resellerConfig.planCredits) || (state.settings && state.settings.resellerPlanCredits) || {};
      if (p === 'demo') return Number(rc.demo || 2000);
      if (p === 'pro' || p === 'plus') return Number(rc.pro || 25000);
      if (p === 'max' || p === 'ultra') return Number(rc.max || 45000);
      if (p === 'vibe') return 10000;
      if (p === 'basic' || p === 'free') return 0;
      return 25000;
    }

    function getDefaultDaysForPlan(plan) {
      const p = String(plan || 'pro').toLowerCase();
      const pd = (state.resellerConfig && state.resellerConfig.planDurations)
        || (state.settings && state.settings.planDurations)
        || {};
      const pl = (state.settings && state.settings.plans) || {};
      if (p === 'pro' || p === 'plus') return Math.max(1, Number(pd.pro || (pl.pro && pl.pro.days) || 20));
      if (p === 'max' || p === 'ultra') return Math.max(1, Number(pd.max || (pl.max && pl.max.days) || 30));
      if (p === 'basic' || p === 'free' || p === 'demo') return 0;
      return Math.max(1, Number(pd.pro || 20));
    }

    function syncUserPlanOptionLabels() {
      const sel = $('uPlan');
      if (!sel) return;
      const proDays = getDefaultDaysForPlan('pro');
      const maxDays = getDefaultDaysForPlan('max');
      const proCr = Math.round(getDefaultCreditsForPlan('pro') / 1000);
      const maxCr = Math.round(getDefaultCreditsForPlan('max') / 1000);
      const optPro = sel.querySelector('option[value="pro"]');
      const optMax = sel.querySelector('option[value="max"]');
      if (optPro) optPro.textContent = 'Pro (' + proDays + ' Days · ' + proCr + 'k Credits)';
      if (optMax) optMax.textContent = 'Max (' + maxDays + ' Days · ' + maxCr + 'k Credits)';
    }

    function syncUserPlanModeUI(applyDefaults) {
      const p = String($('uPlan').value || 'pro').toLowerCase();
      const isDemo = (p === 'demo');
      $('uDaysFieldWrap').classList.toggle('hidden', isDemo);
      $('uDemoHoursFieldWrap').classList.toggle('hidden', !isDemo);
      if (applyDefaults) {
        if (isDemo) {
          $('uDemoHours').value = 2;
        } else {
          $('uDays').value = getDefaultDaysForPlan(p);
        }
        $('uCredits').value = getDefaultCreditsForPlan(p);
      }
    }

    $('uPlan').addEventListener('change', () => {
      const isCreate = !$('uEditId').value.trim();
      syncUserPlanModeUI(isCreate || $('uPlan').value === 'demo');
    });

    document.querySelectorAll('[data-demo-hrs]').forEach((chip) => {
      chip.addEventListener('click', () => {
        $('uDemoHours').value = chip.dataset.demoHrs;
      });
    });

    function openUserModal(user) {
      $('userForm').reset();
      syncUserPlanOptionLabels();
      if (user) {
        const rawPlanLow = String(user.plan || 'pro').toLowerCase();
        const uPlanLow = rawPlanLow === 'plus' ? 'pro' : (rawPlanLow === 'ultra' ? 'max' : (['basic', 'pro', 'max', 'demo'].includes(rawPlanLow) ? rawPlanLow : 'pro'));
        $('userModalTitle').textContent = 'Edit User';
        $('uEditId').value = user.id;
        $('uName').value = user.name || '';
        $('uEmail').value = user.email || '';
        $('uPassword').value = '';
        $('uPassword').required = false;
        $('uPassHint').textContent = '(leave blank to keep current)';
        $('uPlan').value = uPlanLow;
        syncUserPlanModeUI(false);
        if (uPlanLow === 'demo') {
          const remHrs = user.planExpiresAt
            ? Math.max(0.1, Math.round(((Date.parse(user.planExpiresAt) - Date.now()) / 3600000) * 10) / 10)
            : (user.demoHours || 2);
          $('uDemoHours').value = Number.isFinite(remHrs) && remHrs > 0 ? remHrs : (user.demoHours || 2);
        } else {
          $('uDays').value = user.daysRemaining ?? getDefaultDaysForPlan(uPlanLow);
        }
        $('uStatus').value = String(user.status || 'active').toLowerCase() === 'suspended' ? 'suspended' : 'active';
        $('uCredits').value = user.credits ?? getDefaultCreditsForPlan(uPlanLow);
        $('uMaxDevices').value = Math.max(1, Number(user.maxDevices || 1));
        if ($('uAddedBy')) $('uAddedBy').value = user.addedBy || 'Admin';
        $('uEditQuickTools').classList.remove('hidden');
        $('userFormSubmitBtn').textContent = 'Save Changes';
      } else {
        $('userModalTitle').textContent = 'Add New User';
        $('uEditId').value = '';
        $('uPassword').required = true;
        $('uPassHint').textContent = '';
        $('uPlan').value = 'pro';
        $('uStatus').value = 'active';
        $('uMaxDevices').value = 1;
        if ($('uAddedBy')) {
          let lastAb = 'Admin';
          try { lastAb = localStorage.getItem('pakflow_last_added_by') || 'Admin'; } catch (_) {}
          $('uAddedBy').value = lastAb;
        }
        syncUserPlanModeUI(true);
        $('uEditQuickTools').classList.add('hidden');
        $('userFormSubmitBtn').textContent = 'Create User';
      }
      $('userModal').classList.remove('hidden');
    }

    $('uModalResetLimitBtn').addEventListener('click', async () => {
      const id = Number($('uEditId').value);
      if (!id) return;
      const btn = $('uModalResetLimitBtn');
      btn.disabled = true;
      try {
        const res = await api('/api/admin/users/' + id + '/reset-limit', { method: 'POST', body: '{}' });
        showToast(res.message || 'Limit reset & unlocked');
        $('userModal').classList.add('hidden');
        await loadAll();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    $('topAddUserBtn').addEventListener('click', () => openUserModal(null));
    $('genPassBtn').addEventListener('click', () => {
      const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789@#';
      let out = '';
      for (let i = 0; i < 10; i++) out += chars[Math.floor(Math.random() * chars.length)];
      $('uPassword').value = out;
    });

    $('userForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const editId = $('uEditId').value.trim();
      const chosenPlan = $('uPlan').value;
      const isDemo = String(chosenPlan || '').toLowerCase() === 'demo';
      const rawCredits = parseInt($('uCredits').value, 10);
      const demoHrsVal = parseFloat($('uDemoHours').value);
      const demoHours = Number.isFinite(demoHrsVal) && demoHrsVal > 0 ? demoHrsVal : 2;
      const rawMaxDevs = parseInt($('uMaxDevices').value, 10);
      const maxDevices = Number.isFinite(rawMaxDevs) && rawMaxDevs >= 1 ? Math.min(50, rawMaxDevs) : 1;
      const addedByVal = ($('uAddedBy') && $('uAddedBy').value.trim()) ? $('uAddedBy').value.trim() : 'Admin';
      try { localStorage.setItem('pakflow_last_added_by', addedByVal); } catch (_) {}
      const payload = {
        name: $('uName').value.trim(),
        email: $('uEmail').value.trim(),
        plan: chosenPlan,
        status: $('uStatus').value,
        credits: Number.isFinite(rawCredits) && rawCredits >= 0 ? rawCredits : getDefaultCreditsForPlan(chosenPlan),
        maxDevices,
        addedBy: addedByVal,
      };
      if (isDemo) {
        payload.demoHours = demoHours;
      } else {
        payload.days = parseInt($('uDays').value, 10) || 0;
      }
      const pass = $('uPassword').value.trim();
      if (pass) payload.password = pass;

      const btn = $('userFormSubmitBtn');
      btn.disabled = true;
      try {
        if (editId) {
          await api('/api/admin/users/' + editId, { method: 'PUT', body: JSON.stringify(payload) });
          $('userModal').classList.add('hidden');
          showToast('User updated');
        } else {
          await api('/api/admin/users', { method: 'POST', body: JSON.stringify(payload) });
          $('userModal').classList.add('hidden');
          showToast(isDemo ? ('Demo user created (' + demoHours + 'h auto-lock)') : 'User created');
          openShareLoginModal({
            name: payload.name,
            email: payload.email,
            password: pass,
            plan: payload.plan,
            days: payload.days,
            demoHours: isDemo ? demoHours : null,
          }, isDemo ? 'Demo Account Created — Copy Login' : 'User Created — Copy Welcome Message');
        }
        await loadAll();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    $('welcomeCopyText').addEventListener('input', () => {
      $('welcomeWaLink').href = 'https://wa.me/?text=' + encodeURIComponent($('welcomeCopyText').value);
    });
    $('welcomeCopyBtn').addEventListener('click', async () => {
      const txt = $('welcomeCopyText').value;
      try { await navigator.clipboard.writeText(txt); }
      catch { $('welcomeCopyText').select(); document.execCommand('copy'); }
      showToast('Welcome message copied to clipboard');
    });
    $('welcomeEditTplJumpBtn').addEventListener('click', () => {
      $('welcomeCopyModal').classList.add('hidden');
      setView('template');
    });

    // ── Render: Sessions (Dynamic Unlimited Flow & Nano Banana Slots) ──
    function isNanoSlotObj(s) {
      if (!s) return false;
      const m = String(s.mode || '').toLowerCase();
      if (m === 'nano_banana' || m === 'nano') return true;
      if (m === 'google_flow' || m === 'flow') return false;
      const st = String(s.serverType || '').toLowerCase();
      if (st) return st.includes('nano');
      const n = Number(s.slotNumber || 0);
      return n >= 11 && n <= 15;
    }

    function syncDynamicSlotDropdowns(flowSlots) {
      const defSel = $('defaultSlotSelect');
      if (defSel && Array.isArray(flowSlots) && flowSlots.length) {
        const curVal = defSel.value || String((state.controls && state.controls.serverShuffle && state.controls.serverShuffle.defaultSlot) || 1);
        defSel.innerHTML = flowSlots.map((s) => {
          const n = Number(s.slotNumber);
          return '<option value="' + n + '">Session ' + n + '</option>';
        }).join('');
        defSel.value = flowSlots.some((s) => String(s.slotNumber) === String(curVal)) ? String(curVal) : String(flowSlots[0].slotNumber);
      }
      const eqPicker = $('equalSlotPickerGrid');
      if (eqPicker && Array.isArray(flowSlots) && flowSlots.length) {
        const prevChecked = new Set(Array.from(document.querySelectorAll('input[name="equalSlotCb"]:checked')).map((el) => Number(el.value)));
        const savedPool = (state.controls && state.controls.serverShuffle && Array.isArray(state.controls.serverShuffle.poolSlots))
          ? new Set(state.controls.serverShuffle.poolSlots.map(Number))
          : new Set();
        const usePrev = prevChecked.size > 0;
        eqPicker.innerHTML = flowSlots.map((s) => {
          const n = Number(s.slotNumber);
          const cnt = Number(s.cookieCount || 0);
          const active = String(s.status || '').toUpperCase() === 'ACTIVE' && cnt > 0;
          const isChecked = active && (usePrev ? prevChecked.has(n) : (savedPool.size ? savedPool.has(n) : true));
          const style = active
            ? 'display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:8px;border:1px solid rgba(16,185,129,0.38);background:rgba(16,185,129,0.09);font-size:12px;font-weight:600;color:#e2e8f0;cursor:pointer;'
            : 'display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:8px;border:1px solid rgba(148,163,184,0.16);background:rgba(15,23,42,0.4);font-size:12px;color:#64748b;opacity:0.6;cursor:not-allowed;';
          return '<label style="' + style + '">' +
            '<input type="checkbox" name="equalSlotCb" value="' + n + '"' + (isChecked ? ' checked' : '') + (active ? '' : ' disabled') + ' />' +
            '<span>S' + n + (active ? (' · Active (' + cnt + ')') : ' · Empty') + '</span>' +
          '</label>';
        }).join('');
      }
      renderDemoSlotsPicker(flowSlots);
      renderPlatformSlotsPickers(flowSlots);
    }

    function updatePlatformSlotsHint() {
      const mac = Array.from(document.querySelectorAll('input[name="platSlotMacCb"]:checked')).map((i) => Number(i.value)).sort((a, b) => a - b);
      const winExt = Array.from(document.querySelectorAll('input[name="platSlotWinExtCb"]:checked')).map((i) => Number(i.value)).sort((a, b) => a - b);
      const desk = Array.from(document.querySelectorAll('input[name="platSlotDesktopCb"]:checked')).map((i) => Number(i.value)).sort((a, b) => a - b);
      const mob = Array.from(document.querySelectorAll('input[name="platSlotMobileCb"]:checked')).map((i) => Number(i.value)).sort((a, b) => a - b);
      const readCap = (id) => Math.max(0, Math.min(50, parseInt($(id)?.value || '0', 10) || 0));
      const macCap = readCap('platMacPerUserInput');
      const winExtCap = readCap('platWinExtPerUserInput');
      const deskCap = readCap('platDesktopPerUserInput');
      const mobCap = readCap('platMobilePerUserInput');
      const perUserCnt = readCap('perUserSlotCountInput');

      const setBadge = (id, list) => {
        const el = $(id);
        if (!el) return;
        el.textContent = list.length ? ('Slots: ' + list.map((n) => '#' + n).join(', ')) : 'All Slots';
        el.className = 'badge ' + (list.length ? 'badge-emerald' : 'badge-muted');
      };
      const setDistBadge = (id, cap) => {
        const el = $(id);
        if (!el) return;
        el.textContent = cap > 0 ? (cap + ' Equal / User') : 'Full Selected';
        el.className = 'badge ' + (cap > 0 ? 'badge-emerald' : 'badge-muted');
      };
      setBadge('platMacCountBadge', mac);
      setBadge('platWinExtCountBadge', winExt);
      setBadge('platDesktopCountBadge', desk);
      setBadge('platMobileCountBadge', mob);
      setDistBadge('platMacDistBadge', macCap);
      setDistBadge('platWinExtDistBadge', winExtCap);
      setDistBadge('platDesktopDistBadge', deskCap);
      setDistBadge('platMobileDistBadge', mobCap);

      const puBadge = $('perUserCapBadge');
      if (puBadge) {
        const ep = Number((state.controls && state.controls.platformSlotRouting && state.controls.platformSlotRouting.perUserSlotEpoch) || 1);
        puBadge.textContent = perUserCnt > 0 ? (perUserCnt + ' Random Equal / User · Seed #' + ep) : ('Show All (Off) · Seed #' + ep);
        puBadge.className = 'badge ' + (perUserCnt > 0 ? 'badge-emerald' : 'badge-muted');
      }

      const anyPlatCap = macCap > 0 || winExtCap > 0 || deskCap > 0 || mobCap > 0;
      const en = $('platSlotsEnabledToggle') ? $('platSlotsEnabledToggle').checked : false;
      const stBadge = $('platSlotsStatusBadge');
      if (stBadge) {
        const activeAny = en || perUserCnt > 0 || anyPlatCap;
        stBadge.textContent = en ? ((anyPlatCap || perUserCnt > 0) ? 'ACTIVE + EQUAL SPLIT' : 'ACTIVE') : ((anyPlatCap || perUserCnt > 0) ? 'EQUAL SPLIT ONLY' : 'OFF');
        stBadge.className = 'badge ' + (activeAny ? 'badge-emerald' : 'badge-muted');
      }

      const hint = $('platSlotsHint');
      if (!hint) return;
      const seen = {};
      const overlaps = [];
      [['Mac', mac], ['Win Ext', winExt], ['Desktop', desk], ['Mobile', mob]].forEach(([label, arr]) => {
        arr.forEach((n) => {
          if (seen[n]) overlaps.push('Slot #' + n + ' (' + seen[n] + ' & ' + label + ')');
          else seen[n] = label;
        });
      });
      if (overlaps.length) {
        hint.innerHTML = '<span style="color:#fbbf24;">Note: Shared across multiple platforms: ' + esc(overlaps.join(', ')) + '. Uncheck duplicates if you want 100% unique slots per platform.</span>';
      } else if ((en && (mac.length || winExt.length || desk.length || mob.length)) || perUserCnt > 0 || anyPlatCap) {
        hint.innerHTML = '<span style="color:#6ee7b7;">Ready — click Save Platform &amp; User Slot Rules to apply immediately to all live users.</span>';
      } else {
        hint.textContent = 'Tip: Pick unique ACTIVE slots per platform and/or set Equal Divide per platform (e.g. Mac 2, Desktop 3) so users never crowd Server 1.';
      }
    }

    function renderPlatformSlotsPickers(flowSlotsInput) {
      const macEl = $('platMacSlotsPicker');
      const winExtEl = $('platWinExtSlotsPicker');
      const deskEl = $('platDesktopSlotsPicker');
      const mobEl = $('platMobileSlotsPicker');
      if (!macEl || !winExtEl || !deskEl || !mobEl) return;
      const flowSlots = Array.isArray(flowSlotsInput) && flowSlotsInput.length
        ? flowSlotsInput
        : (Array.isArray(state.slots) ? state.slots.filter((s) => !isNanoSlotObj(s)).sort((a, b) => Number(a.slotNumber || 0) - Number(b.slotNumber || 0)) : []);
      if (!flowSlots.length) return;

      const cfg = (state.controls && state.controls.platformSlotRouting) || {};
      if ($('platSlotsEnabledToggle')) $('platSlotsEnabledToggle').checked = Boolean(cfg.enabled);
      if ($('platMacPerUserInput')) $('platMacPerUserInput').value = String(Number(cfg.macPerUserCount || 0));
      if ($('platWinExtPerUserInput')) $('platWinExtPerUserInput').value = String(Number(cfg.winExtPerUserCount || 0));
      if ($('platDesktopPerUserInput')) $('platDesktopPerUserInput').value = String(Number(cfg.desktopPerUserCount || 0));
      if ($('platMobilePerUserInput')) $('platMobilePerUserInput').value = String(Number(cfg.mobilePerUserCount || 0));
      if ($('perUserSlotCountInput')) $('perUserSlotCountInput').value = String(Number(cfg.perUserSlotCount || 0));

      const renderGroup = (container, inputName, savedArr, accentRgb) => {
        const selected = new Set(Array.isArray(savedArr) ? savedArr.map(Number) : []);
        container.innerHTML = flowSlots.map((s) => {
          const n = Number(s.slotNumber);
          const cnt = Number(s.cookieCount || 0);
          const active = String(s.status || '').toUpperCase() === 'ACTIVE' && cnt > 0;
          const checked = selected.has(n);
          const borderCol = checked ? ('rgba(' + accentRgb + ',0.75)') : (active ? 'rgba(148,163,184,0.28)' : 'rgba(148,163,184,0.14)');
          const bgCol = checked ? ('rgba(' + accentRgb + ',0.20)') : 'rgba(15,23,42,0.5)';
          return '<label style="display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:8px;border:1px solid ' + borderCol + ';background:' + bgCol + ';font-size:12px;font-weight:600;color:' + (active ? '#e2e8f0' : '#94a3b8') + ';cursor:pointer;">' +
            '<input type="checkbox" name="' + inputName + '" value="' + n + '"' + (checked ? ' checked' : '') + ' />' +
            '<span>S' + n + (active ? (' · Active (' + cnt + ')') : ' · Empty') + '</span>' +
          '</label>';
        }).join('');
      };

      renderGroup(macEl, 'platSlotMacCb', cfg.macSlots || [], '139,92,246');
      renderGroup(winExtEl, 'platSlotWinExtCb', cfg.winExtSlots || [], '245,158,11');
      renderGroup(deskEl, 'platSlotDesktopCb', cfg.desktopSlots || [], '59,130,246');
      renderGroup(mobEl, 'platSlotMobileCb', cfg.mobileSlots || [], '16,185,129');

      [macEl, winExtEl, deskEl, mobEl].forEach((wrap) => {
        wrap.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
          cb.addEventListener('change', updatePlatformSlotsHint);
        });
      });
      updatePlatformSlotsHint();
    }

    function renderDemoSlotsPicker(flowSlotsInput) {
      const picker = $('demoAssignedSlotsPicker');
      if (!picker) return;
      const flowSlots = Array.isArray(flowSlotsInput) && flowSlotsInput.length
        ? flowSlotsInput
        : (Array.isArray(state.slots) ? state.slots.filter((s) => !isNanoSlotObj(s)).sort((a, b) => Number(a.slotNumber || 0) - Number(b.slotNumber || 0)) : []);
      if (!flowSlots.length) return;
      const dc = (state.settings && state.settings.demoConfig) || {};
      const selected = new Set(
        Array.isArray(dc.assignedSlots) && dc.assignedSlots.length
          ? dc.assignedSlots.map(Number)
          : (Number(dc.assignedSlot || 0) > 0 ? [Number(dc.assignedSlot)] : [])
      );
      picker.innerHTML = flowSlots.map((s) => {
        const n = Number(s.slotNumber);
        const cnt = Number(s.cookieCount || 0);
        const active = String(s.status || '').toUpperCase() === 'ACTIVE' && cnt > 0;
        const checked = selected.has(n);
        const borderCol = checked ? 'rgba(99,102,241,0.7)' : (active ? 'rgba(148,163,184,0.28)' : 'rgba(148,163,184,0.14)');
        const bgCol = checked ? 'rgba(99,102,241,0.18)' : 'rgba(15,23,42,0.5)';
        return '<label style="display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:8px;border:1px solid ' + borderCol + ';background:' + bgCol + ';font-size:12px;font-weight:600;color:' + (active ? '#e2e8f0' : '#94a3b8') + ';cursor:pointer;">' +
          '<input type="checkbox" name="demoAssignedSlotCb" value="' + n + '"' + (checked ? ' checked' : '') + ' />' +
          '<span>Slot ' + n + (active ? ' · Active' : ' · Empty') + '</span>' +
        '</label>';
      }).join('');
    }

    function renderSessions() {
      const grid = $('sessionsGrid');
      const allSlots = (Array.isArray(state.slots) ? state.slots : [])
        .slice()
        .sort((a, b) => Number(a.slotNumber || 0) - Number(b.slotNumber || 0));

      const flowSlots = allSlots.filter((s) => !isNanoSlotObj(s));
      const nanoSlots = allSlots.filter((s) => isNanoSlotObj(s));

      let flowActiveCount = 0;
      flowSlots.forEach((s) => {
        if (String(s.status || '').toUpperCase() === 'ACTIVE' && Number(s.cookieCount || 0) > 0) flowActiveCount++;
      });
      $('navSessionsCount').textContent = flowActiveCount + '/' + Math.max(10, flowSlots.length);
      if ($('tabFlowSlotsBtn')) $('tabFlowSlotsBtn').textContent = 'Google Flow Servers (' + flowSlots.length + ')';
      if ($('tabNanoSlotsBtn')) $('tabNanoSlotsBtn').textContent = 'Nano Banana Pro (' + nanoSlots.length + ')';
      syncDynamicSlotDropdowns(flowSlots);

      const hasSavedPool = state.controls && state.controls.serverShuffle && Array.isArray(state.controls.serverShuffle.poolSlots) && state.controls.serverShuffle.poolSlots.length > 0;
      const pool = hasSavedPool
        ? state.controls.serverShuffle.poolSlots.map(Number)
        : flowSlots.map((s) => Number(s.slotNumber));

      const isNano = state.activeSlotGroup === 'nano';
      const targetSlots = isNano ? nanoSlots : flowSlots;
      const cards = [];

      targetSlots.forEach((s) => {
        const n = Number(s.slotNumber);
        const defaultName = isNano ? ('Nano Slot ' + n) : ('Session ' + n);
        const isActive = String(s.status || '').toUpperCase() === 'ACTIVE' && Number(s.cookieCount || 0) > 0;
        const displayName = String(s.name || defaultName).replace(/^Server\s*/i, isNano ? 'Nano Slot ' : 'Session ');
        const updated = s.updatedAt ? new Date(s.updatedAt).toLocaleString() : 'Not uploaded';
        const poolHtml = isNano ? '' : (
          '<label class="session-pool-check">' +
            '<input type="checkbox" name="sessionPoolCb" value="' + n + '" ' + (pool.includes(n) ? 'checked' : '') + ' />' +
            '<span>Include in Auto-Shuffle Pool</span>' +
          '</label>'
        );
        const removeBtnHtml = n >= 16
          ? '<button type="button" class="btn btn-danger btn-sm" data-slot-act="remove" data-num="' + n + '" title="Delete this extra slot">Remove</button>'
          : '';
        cards.push(
          '<div class="session-card ' + (isActive ? 'is-active' : '') + '">' +
            '<div class="session-card-head">' +
              '<div class="session-name">' + esc(displayName) + '</div>' +
              (isActive ? '<span class="badge badge-emerald">ACTIVE</span>' : (Number(s.cookieCount || 0) > 0 ? '<span class="badge badge-amber">STANDBY</span>' : '<span class="badge badge-muted">EMPTY</span>')) +
            '</div>' +
            '<div class="session-meta">' +
              '<span>' + Number(s.cookieCount || 0) + ' cookies &middot; #' + n + '</span>' +
              '<span style="font-family:var(--font-sans);font-size:11px;">' + esc(updated) + '</span>' +
            '</div>' +
            poolHtml +
            '<div class="session-actions">' +
              '<button type="button" class="btn btn-ghost btn-sm" data-slot-act="edit" data-num="' + n + '">Cookies</button>' +
              '<button type="button" class="btn btn-ghost btn-sm" data-slot-act="toggle" data-num="' + n + '">' + (isActive ? 'Standby' : 'Activate') + '</button>' +
              '<button type="button" class="btn btn-danger btn-sm" data-slot-act="clear" data-num="' + n + '">Clear</button>' +
              removeBtnHtml +
            '</div>' +
          '</div>'
        );
      });
      grid.innerHTML = cards.length ? cards.join('') : '<div class="empty-state">No slots in this group yet. Click "+ Add 1 Slot" above.</div>';
    }

    async function handleAddSlots(count, btnEl) {
      const mode = state.activeSlotGroup === 'nano' ? 'nano_banana' : 'google_flow';
      if (btnEl) btnEl.disabled = true;
      try {
        const res = await api('/api/admin/slots/create', {
          method: 'POST',
          body: JSON.stringify({ mode, count }),
        });
        showToast(res.message || ('Added ' + count + ' new slot(s)'));
        await loadAll();
      } catch (err) { showToast(err.message, true); }
      finally { if (btnEl) btnEl.disabled = false; }
    }
    if ($('addSlot1Btn')) $('addSlot1Btn').addEventListener('click', () => handleAddSlots(1, $('addSlot1Btn')));
    if ($('addSlot5Btn')) $('addSlot5Btn').addEventListener('click', () => handleAddSlots(5, $('addSlot5Btn')));
    if ($('addSlot10Btn')) $('addSlot10Btn').addEventListener('click', () => handleAddSlots(10, $('addSlot10Btn')));

    $('bulkEnableSlotsBtn').addEventListener('click', async () => {
      const btn = $('bulkEnableSlotsBtn');
      btn.disabled = true;
      try {
        const res = await api('/api/admin/slots/bulk', { method: 'POST', body: JSON.stringify({ action: 'enable_all' }) });
        showToast(res.message || 'All loaded slots enabled');
        await loadAll();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    $('bulkStandbySlotsBtn').addEventListener('click', async () => {
      if (!confirm('Set all active slots to STANDBY?')) return;
      const btn = $('bulkStandbySlotsBtn');
      btn.disabled = true;
      try {
        const res = await api('/api/admin/slots/bulk', { method: 'POST', body: JSON.stringify({ action: 'disable_all' }) });
        showToast(res.message || 'All slots set to STANDBY');
        await loadAll();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    $('sessionsGrid').addEventListener('click', async (e) => {
      const btn = e.target.closest('button[data-slot-act]');
      if (!btn) return;
      const num = Number(btn.dataset.num);
      const act = btn.dataset.slotAct;
      const slot = state.slots.find((s) => Number(s.slotNumber) === num) || { slotNumber: num, name: 'Session ' + num, cookies: [] };

      if (act === 'edit') {
        $('slotModalTitle').textContent = 'Update Slot ' + num + ' Cookies';
        $('slotNumInput').value = num;
        $('slotNameInput').value = String(slot.name || ('Session ' + num));
        $('slotFileInput').value = '';
        $('slotCookiesInput').value = Array.isArray(slot.cookies) && slot.cookies.length ? JSON.stringify(slot.cookies, null, 2) : '';
        $('slotModal').classList.remove('hidden');
      } else if (act === 'toggle') {
        btn.disabled = true;
        try {
          const nextStatus = String(slot.status || '').toUpperCase() === 'ACTIVE' ? 'STANDBY' : 'ACTIVE';
          await api('/api/admin/slots/' + num + '/status', { method: 'POST', body: JSON.stringify({ status: nextStatus }) });
          showToast('Slot ' + num + ' set to ' + nextStatus);
          await loadAll();
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      } else if (act === 'clear') {
        if (!confirm('Clear all cookies from Slot ' + num + '?')) return;
        btn.disabled = true;
        try {
          await api('/api/admin/slots/' + num, { method: 'DELETE' });
          showToast('Slot ' + num + ' cleared');
          await loadAll();
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      } else if (act === 'remove') {
        if (!confirm('Permanently delete extra Slot ' + num + ' and its cookies?')) return;
        btn.disabled = true;
        try {
          const res = await api('/api/admin/slots/' + num + '/remove', { method: 'POST' });
          showToast(res.message || ('Slot ' + num + ' removed'));
          await loadAll();
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      }
    });

    $('slotFileInput').addEventListener('change', (e) => {
      const file = e.target.files && e.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = () => { $('slotCookiesInput').value = String(reader.result || ''); showToast('Loaded ' + file.name); };
      reader.readAsText(file);
    });
    $('slotClearInputBtn').addEventListener('click', () => { $('slotCookiesInput').value = ''; $('slotFileInput').value = ''; });

    $('slotForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const num = Number($('slotNumInput').value);
      const name = $('slotNameInput').value.trim() || ('Session ' + num);
      const raw = $('slotCookiesInput').value.trim();
      if (!raw) return showToast('Paste cookies JSON/Netscape or upload a file', true);
      let payloadCookies = raw;
      if (raw.startsWith('[') || raw.startsWith('{')) {
        try { payloadCookies = JSON.parse(raw); } catch { payloadCookies = raw; }
      }
      const btn = $('slotSaveBtn');
      btn.disabled = true;
      try {
        const res = await api('/api/admin/slots/' + num, { method: 'POST', body: JSON.stringify({ name, cookies: payloadCookies }) });
        $('slotModal').classList.add('hidden');
        showToast(res.message || ('Slot ' + num + ' saved'));
        await loadAll();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    document.querySelectorAll('[data-mins]').forEach((chip) => {
      chip.addEventListener('click', () => { $('shuffleIntervalInput').value = chip.dataset.mins; });
    });

    $('saveShuffleBtn').addEventListener('click', async () => {
      const btn = $('saveShuffleBtn');
      const checked = Array.from(document.querySelectorAll('input[name="sessionPoolCb"]:checked')).map((i) => Number(i.value));
      const poolSlots = checked.length
        ? checked
        : ((state.controls && state.controls.serverShuffle && state.controls.serverShuffle.poolSlots) || []);
      btn.disabled = true;
      try {
        const res = await api('/api/admin/controls/server-shuffle', {
          method: 'PUT',
          body: JSON.stringify({
            enabled: $('shuffleEnabledToggle').checked,
            intervalMinutes: parseInt($('shuffleIntervalInput').value, 10) || 60,
            defaultSlot: parseInt($('defaultSlotSelect').value, 10) || 1,
            poolSlots,
            resetTimer: true,
          }),
        });
        if (res.serverShuffle) syncCountdown(res.serverShuffle);
        showToast(res.message || 'Session shuffle settings saved');
        await loadControlsOnly();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    $('reshuffleNowBtn').addEventListener('click', async () => {
      const btn = $('reshuffleNowBtn');
      btn.disabled = true;
      try {
        const res = await api('/api/admin/controls/reshuffle-now', { method: 'POST', body: '{}' });
        if (res.serverShuffle) syncCountdown(res.serverShuffle);
        showToast(res.message || 'All user sessions reshuffled');
        await loadControlsOnly();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    if ($('eqSelectAllActiveBtn')) {
      $('eqSelectAllActiveBtn').addEventListener('click', () => {
        document.querySelectorAll('input[name="equalSlotCb"]:not(:disabled)').forEach((cb) => { cb.checked = true; });
      });
    }
    if ($('eqClearSlotsBtn')) {
      $('eqClearSlotsBtn').addEventListener('click', () => {
        document.querySelectorAll('input[name="equalSlotCb"]').forEach((cb) => { cb.checked = false; });
      });
    }
    if ($('demoClearSlotsBtn')) {
      $('demoClearSlotsBtn').addEventListener('click', () => {
        document.querySelectorAll('input[name="demoAssignedSlotCb"]').forEach((cb) => { cb.checked = false; });
      });
    }
    if ($('platSlotsEnabledToggle')) {
      $('platSlotsEnabledToggle').addEventListener('change', updatePlatformSlotsHint);
    }
    ['perUserSlotCountInput', 'platMacPerUserInput', 'platWinExtPerUserInput', 'platDesktopPerUserInput', 'platMobilePerUserInput'].forEach((id) => {
      if ($(id)) $(id).addEventListener('input', updatePlatformSlotsHint);
    });
    document.querySelectorAll('[data-plat-cap-target]').forEach((chip) => {
      chip.addEventListener('click', () => {
        const tid = chip.getAttribute('data-plat-cap-target');
        const val = chip.getAttribute('data-plat-cap-val') || '0';
        if (tid && $(tid)) {
          $(tid).value = val;
          updatePlatformSlotsHint();
        }
      });
    });
    document.querySelectorAll('[data-per-user-cap]').forEach((chip) => {
      chip.addEventListener('click', () => {
        if ($('perUserSlotCountInput')) {
          $('perUserSlotCountInput').value = chip.getAttribute('data-per-user-cap') || '0';
          updatePlatformSlotsHint();
        }
      });
    });
    document.querySelectorAll('[data-plat-clear]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const grp = btn.getAttribute('data-plat-clear');
        const map = { mac: 'platSlotMacCb', win_ext: 'platSlotWinExtCb', desktop: 'platSlotDesktopCb', mobile: 'platSlotMobileCb' };
        if (map[grp]) {
          document.querySelectorAll('input[name="' + map[grp] + '"]').forEach((cb) => { cb.checked = false; });
          updatePlatformSlotsHint();
        }
      });
    });
    async function submitPlatformSlotsConfig(extraPayload) {
      const btn = $('savePlatformSlotsBtn');
      const rBtn = $('reshufflePerUserSlotsBtn');
      const readCap = (id) => Math.max(0, Math.min(50, parseInt($(id)?.value || '0', 10) || 0));
      const enabled = $('platSlotsEnabledToggle') ? $('platSlotsEnabledToggle').checked : false;
      const macSlots = Array.from(document.querySelectorAll('input[name="platSlotMacCb"]:checked')).map((i) => Number(i.value));
      const winExtSlots = Array.from(document.querySelectorAll('input[name="platSlotWinExtCb"]:checked')).map((i) => Number(i.value));
      const desktopSlots = Array.from(document.querySelectorAll('input[name="platSlotDesktopCb"]:checked')).map((i) => Number(i.value));
      const mobileSlots = Array.from(document.querySelectorAll('input[name="platSlotMobileCb"]:checked')).map((i) => Number(i.value));
      const macPerUserCount = readCap('platMacPerUserInput');
      const winExtPerUserCount = readCap('platWinExtPerUserInput');
      const desktopPerUserCount = readCap('platDesktopPerUserInput');
      const mobilePerUserCount = readCap('platMobilePerUserInput');
      const perUserSlotCount = readCap('perUserSlotCountInput');
      if (btn) btn.disabled = true;
      if (rBtn) rBtn.disabled = true;
      try {
        const res = await api('/api/admin/controls/platform-slots', {
          method: 'PUT',
          body: JSON.stringify(Object.assign({
            enabled,
            macSlots,
            winExtSlots,
            desktopSlots,
            mobileSlots,
            macPerUserCount,
            winExtPerUserCount,
            desktopPerUserCount,
            mobilePerUserCount,
            perUserSlotCount,
          }, extraPayload || {})),
        });
        if (state.controls && res.platformSlotRouting) {
          state.controls.platformSlotRouting = res.platformSlotRouting;
        }
        showToast(res.message || 'Platform & user slot rules saved!');
        await loadControlsOnly();
        renderFlowResellerRoutingTable();
      } catch (err) {
        showToast(err.message, true);
      } finally {
        if (btn) btn.disabled = false;
        if (rBtn) rBtn.disabled = false;
      }
    }
    if ($('savePlatformSlotsBtn')) {
      $('savePlatformSlotsBtn').addEventListener('click', () => submitPlatformSlotsConfig({}));
    }
    if ($('reshufflePerUserSlotsBtn')) {
      $('reshufflePerUserSlotsBtn').addEventListener('click', () => {
        const anyCap = ['perUserSlotCountInput', 'platMacPerUserInput', 'platWinExtPerUserInput', 'platDesktopPerUserInput', 'platMobilePerUserInput']
          .some((id) => (parseInt($(id)?.value || '0', 10) || 0) > 0)
          || (state.resellers || []).some((r) => Number(r.perUserSlotCount || 0) > 0);
        if (!anyCap) {
          showToast('Set an Equal Divide limit (1 or higher) on any platform, reseller, or universal fallback first!', true);
          return;
        }
        submitPlatformSlotsConfig({ reshufflePerUser: true });
      });
    }

    if ($('assignEqualBtn')) {
      $('assignEqualBtn').addEventListener('click', async () => {
        const btn = $('assignEqualBtn');
        const picked = Array.from(document.querySelectorAll('input[name="equalSlotCb"]:checked')).map((i) => Number(i.value));
        const fallbackPool = Array.from(document.querySelectorAll('input[name="sessionPoolCb"]:checked')).map((i) => Number(i.value));
        const poolSlots = picked.length ? picked : fallbackPool;
        if (!poolSlots.length) {
          showToast('Please select at least 1 active server to divide users across.', true);
          return;
        }
        const userFilter = ($('equalUserFilter') && $('equalUserFilter').value) || 'active_plan';
        const planFilter = ($('equalPlanFilter') && $('equalPlanFilter').value) || 'paid';
        btn.disabled = true;
        const origHtml = btn.innerHTML;
        btn.textContent = 'Assigning Equally...';
        try {
          const res = await api('/api/admin/controls/assign-servers-equally', {
            method: 'POST',
            body: JSON.stringify({ poolSlots, userFilter, planFilter }),
          });
          if (res.serverShuffle) syncCountdown(res.serverShuffle);
          showToast(res.message || 'Servers assigned equally!');
          await loadControlsOnly();
        } catch (err) { showToast(err.message || 'Failed to assign servers equally', true); }
        finally {
          btn.disabled = false;
          btn.innerHTML = origHtml;
        }
      });
    }

    if ($('clearEqualModeBtn')) {
      $('clearEqualModeBtn').addEventListener('click', async () => {
        const btn = $('clearEqualModeBtn');
        btn.disabled = true;
        try {
          const res = await api('/api/admin/controls/server-shuffle', {
            method: 'PUT',
            body: JSON.stringify({
              enabled: false,
              clearEqualMode: true,
              defaultSlot: parseInt($('defaultSlotSelect').value, 10) || 1,
            }),
          });
          if (res.serverShuffle) syncCountdown(res.serverShuffle);
          showToast('Reset to single default server');
          await loadControlsOnly();
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      });
    }

    // ── Render: Controls ──
    function renderControls(cfg) {
      if (!cfg) return;
      const sh = cfg.serverShuffle || {};
      $('shuffleEnabledToggle').checked = Boolean(sh.enabled);
      $('shuffleIntervalInput').value = sh.intervalMinutes || 60;

      // Dynamically populate Default Fallback Session dropdown with all Google Flow slots (up to 250)
      const defSel = $('defaultSlotSelect');
      if (defSel && Array.isArray(cfg.slots) && cfg.slots.length) {
        const flowSlots = cfg.slots.filter((s) => !s.isNano && String(s.mode || '') !== 'nano_banana');
        if (flowSlots.length) {
          defSel.innerHTML = flowSlots.map((s) =>
            '<option value="' + Number(s.slotNumber) + '">Session ' + Number(s.slotNumber) + (s.name ? (' · ' + esc(s.name)) : '') + '</option>'
          ).join('');
          syncDynamicSlotDropdowns(flowSlots);
        }
      }
      if (defSel) defSel.value = String(sh.defaultSlot || 1);
      renderPlatformSlotsPickers(Array.isArray(cfg.slots) ? cfg.slots.filter((s) => !s.isNano && String(s.mode || '') !== 'nano_banana') : null);
      if ($('equalUserFilter') && sh.equalFilter) $('equalUserFilter').value = sh.equalFilter;
      if ($('equalPlanFilter') && sh.equalPlanFilter) $('equalPlanFilter').value = sh.equalPlanFilter;
      syncCountdown(sh);

      // Render Equal Default Server Distribution Breakdown
      const eqBox = $('equalDistSummaryBox');
      const eqTitle = $('equalDistTitle');
      const eqChips = $('equalDistChips');
      if (eqBox && eqTitle && eqChips) {
        const summary = Array.isArray(sh.equalSummary) ? sh.equalSummary : [];
        if (sh.equalMode && !sh.enabled && summary.length) {
          const totalU = summary.reduce((acc, item) => acc + Number(item.count || 0), 0);
          const avg = summary.length ? (totalU / summary.length).toFixed(1).replace(/\.0$/, '') : '0';
          const fltTag = sh.equalFilterLabel ? (' (' + sh.equalFilterLabel + ')') : '';
          eqTitle.textContent = '⚖️ Equal Split Active' + fltTag + ' · ' + totalU + ' users across ' + summary.length + ' selected servers (~' + avg + '/server)' +
            (sh.equalAssignedAt ? (' · Updated ' + new Date(sh.equalAssignedAt).toLocaleString()) : '');
          eqChips.innerHTML = summary.map((item) =>
            '<span class="badge badge-emerald" style="font-family:var(--font-mono);font-size:11px;">#' + Number(item.slotNumber) + ' (' + esc(item.name || ('Server ' + item.slotNumber)) + '): ' + Number(item.count || 0) + ' users</span>'
          ).join('');
          eqBox.classList.remove('hidden');
        } else {
          eqBox.classList.add('hidden');
        }
      }

      const ext = cfg.extension || {};
      const ver = String(ext.version || '1.7');
      const fname = String(ext.fileName || ('PakFlow_v' + ver + '.zip'));
      $('navExtVer').textContent = 'v' + ver;
      $('extLivePill').textContent = 'v' + ver + (ext.fileSize ? (' · ' + ext.fileSize) : '');
      $('extLiveMeta').textContent = fname + (ext.updatedAt ? (' · Updated ' + new Date(ext.updatedAt).toLocaleString()) : '') + (cfg.extensionSourceReady ? ' · Repo source ready' : '');
      $('extLiveDownloadBtn').href = ext.downloadUrl || '/downloads/latest';
      $('extLiveDownloadBtn').setAttribute('download', fname);

      const parts = ver.split('.');
      const suggested = parts.length >= 2 && !isNaN(parseInt(parts[1], 10)) ? (parts[0] + '.' + (parseInt(parts[1], 10) + 1)) : ver;
      if (!$('extNewVer').value) $('extNewVer').value = suggested;
      const minVerVal = String(cfg.minExtVersion || ver);
      const maxVerExplicit = String(cfg.maxExtVersion || '').trim();
      const maxVerEff = String(cfg.effectiveMaxExtVersion || maxVerExplicit || ver);
      $('extMinVer').value = minVerVal;
      if ($('extMaxVer')) $('extMaxVer').value = maxVerExplicit;
      if ($('extRangeMinVer')) $('extRangeMinVer').value = minVerVal;
      if ($('extRangeMaxVer')) $('extRangeMaxVer').value = maxVerExplicit;
      if ($('extRangeLiveBadge')) {
        $('extRangeLiveBadge').textContent = 'Allowing: v' + minVerVal + ' – v' + maxVerEff + (maxVerExplicit ? '' : ' (Auto Max)');
      }
      $('extReleaseNote').value = ext.releaseNote || '';
      if ($('extWebStoreUrl')) $('extWebStoreUrl').value = ext.webStoreUrl || '';

      const ap = cfg.accessPolicy || {};
      const smtpCfg = cfg.smtp || {};
      if ($('smtpEnabledToggle')) $('smtpEnabledToggle').checked = Boolean(smtpCfg.enabled);
      if ($('smtpHostInput') && document.activeElement !== $('smtpHostInput')) $('smtpHostInput').value = smtpCfg.host || 'smtp.hostinger.com';
      if ($('smtpPortInput') && document.activeElement !== $('smtpPortInput')) $('smtpPortInput').value = String(smtpCfg.port || 465);
      if ($('smtpUserInput') && document.activeElement !== $('smtpUserInput')) $('smtpUserInput').value = smtpCfg.user || '';
      if ($('smtpPassInput')) {
        $('smtpPassInput').value = '';
        $('smtpPassInput').placeholder = smtpCfg.hasPass ? 'Saved (leave blank to keep current)' : 'Enter SMTP password / app key';
      }
      if ($('smtpFromEmailInput') && document.activeElement !== $('smtpFromEmailInput')) $('smtpFromEmailInput').value = smtpCfg.fromEmail || smtpCfg.user || 'support@flowbypak.com';
      if ($('smtpFromNameInput') && document.activeElement !== $('smtpFromNameInput')) $('smtpFromNameInput').value = smtpCfg.fromName || 'PakFlow Support';
      if ($('smtpStatusBadge')) {
        $('smtpStatusBadge').textContent = smtpCfg.enabled ? ('ACTIVE · ' + (smtpCfg.host || 'SMTP')) : 'Default / .env';
        $('smtpStatusBadge').className = 'badge ' + (smtpCfg.enabled ? 'badge-emerald' : 'badge-muted');
      }
      const dbm = cfg.dbMaintenance || {};
      if ($('dbKeepDaysInput') && document.activeElement !== $('dbKeepDaysInput')) $('dbKeepDaysInput').value = String(dbm.autoCleanupDays || 7);
      if ($('dbStripThumbsToggle')) $('dbStripThumbsToggle').checked = dbm.stripOldThumbnails !== false;
      if ($('dbLastCleanupInfo') && dbm.lastReport) {
        const lr = dbm.lastReport;
        $('dbLastCleanupInfo').textContent = 'Last run: ' + (dbm.lastRunAt ? new Date(dbm.lastRunAt).toLocaleString() : '-') +
          ' · Reclaimed ' + Number(lr.reclaimedMB || 0) + ' MB (Now ' + Number(lr.afterMB || 0) + ' MB · ' + Number(lr.strippedThumbnails || 0) + ' thumbnails stripped)';
      }
      $('polPortalOpen').checked = Boolean(ap.requirePortalOpen);
      $('polLogout').checked = ap.blockOnLogout !== false;
      $('polExpired').checked = ap.blockOnExpired !== false;
      $('polGraceSec').value = ap.portalGraceSeconds || 15;
      if ($('polProfileAvatarMode')) {
        $('polProfileAvatarMode').value = ap.profileAvatarMode === 'google' ? 'google' : 'pakflow';
      }
      const extCutoffOn = Boolean(ap.disableAllExtensions);
      const allowMacOn = Boolean(ap.allowMacExtensions);
      if ($('extCutoffAllToggle')) $('extCutoffAllToggle').checked = extCutoffOn;
      if ($('secDisableAllExtToggle')) $('secDisableAllExtToggle').checked = extCutoffOn;
      if ($('extAllowMacToggle')) $('extAllowMacToggle').checked = allowMacOn;
      if ($('secAllowMacExtToggle')) $('secAllowMacExtToggle').checked = allowMacOn;
      if ($('extCutoffMsgInput') && document.activeElement !== $('extCutoffMsgInput')) {
        const rawApCutMsg = String(ap.disableAllExtensionsMessage || '').trim();
        const oldBluntCutMsg = 'Chrome Extension access is currently disabled by Admin. Please use the PakFlow Desktop App or Mobile App from your User Panel.';
        $('extCutoffMsgInput').value = (!rawApCutMsg || rawApCutMsg === oldBluntCutMsg)
          ? 'Dear User, our Chrome Extension is currently under maintenance to serve you better. We kindly request you to download and use the PakFlow Desktop App or Mobile App from your User Panel for a smoother experience. Thank you for your patience!'
          : rawApCutMsg;
      }
      if ($('extCutoffLiveBadge')) {
        $('extCutoffLiveBadge').textContent = extCutoffOn
          ? (allowMacOn ? 'WINDOWS CUT OFF (Mac Allowed)' : 'ALL EXTENSIONS CUT OFF')
          : 'Extensions: ACTIVE';
        $('extCutoffLiveBadge').className = 'badge ' + (extCutoffOn ? (allowMacOn ? 'badge-amber' : 'badge-rose') : 'badge-emerald');
      }

      const tpl = cfg.messageTemplate || DEFAULT_TEMPLATE;
      $('tplTextarea').value = tpl;
      updateTplPreview();

      const rtpl = cfg.resellerMessageTemplate || DEFAULT_RESELLER_TEMPLATE;
      if ($('resellerTplTextarea')) {
        $('resellerTplTextarea').value = rtpl;
        updateResellerTplPreview();
      }
    }

    // Master Full Chrome Extension Cutoff Kill Switch
    async function saveExtensionCutoffPolicy(isEnabled, allowMacOverride) {
      const allowMac = (typeof allowMacOverride === 'boolean')
        ? allowMacOverride
        : Boolean($('extAllowMacToggle')?.checked);
      const msg = ($('extCutoffMsgInput') ? $('extCutoffMsgInput').value.trim() : '') ||
        'Dear User, our Chrome Extension is currently under maintenance to serve you better. We kindly request you to download and use the PakFlow Desktop App or Mobile App from your User Panel for a smoother experience. Thank you for your patience!';
      const res = await api('/api/admin/controls/access-policy', {
        method: 'PUT',
        body: JSON.stringify({
          disableAllExtensions: Boolean(isEnabled),
          allowMacExtensions: allowMac,
          disableAllExtensionsMessage: msg,
        }),
      });
      if ($('secDisableAllExtToggle')) $('secDisableAllExtToggle').checked = Boolean(isEnabled);
      if ($('extCutoffAllToggle')) $('extCutoffAllToggle').checked = Boolean(isEnabled);
      if ($('secAllowMacExtToggle')) $('secAllowMacExtToggle').checked = allowMac;
      if ($('extAllowMacToggle')) $('extAllowMacToggle').checked = allowMac;
      showToast(
        isEnabled
          ? (allowMac ? 'Windows Chrome Extensions CUT OFF! (macOS Extension + Desktop & Mobile stay online)' : 'ALL Chrome Extensions CUT OFF immediately! (Desktop & Mobile stay online)')
          : 'Chrome Extensions re-enabled!',
        false
      );
      await loadControlsOnly();
      return res;
    }
    if ($('extCutoffAllToggle')) {
      $('extCutoffAllToggle').addEventListener('change', async () => {
        const checked = Boolean($('extCutoffAllToggle').checked);
        try {
          await saveExtensionCutoffPolicy(checked);
        } catch (err) {
          $('extCutoffAllToggle').checked = !checked;
          showToast(err.message || 'Failed to update extension cutoff', true);
        }
      });
    }
    if ($('extAllowMacToggle')) {
      $('extAllowMacToggle').addEventListener('change', async () => {
        const allowMac = Boolean($('extAllowMacToggle').checked);
        try {
          await saveExtensionCutoffPolicy(Boolean($('extCutoffAllToggle')?.checked), allowMac);
        } catch (err) {
          $('extAllowMacToggle').checked = !allowMac;
          showToast(err.message || 'Failed to update macOS extension setting', true);
        }
      });
    }
    if ($('saveExtCutoffBtn')) {
      $('saveExtCutoffBtn').addEventListener('click', async () => {
        const btn = $('saveExtCutoffBtn');
        btn.disabled = true;
        btn.textContent = 'Saving...';
        try {
          await saveExtensionCutoffPolicy(Boolean($('extCutoffAllToggle')?.checked));
        } catch (err) {
          showToast(err.message || 'Failed to save extension cutoff', true);
        } finally {
          btn.disabled = false;
          btn.textContent = 'Save Extension Cutoff';
        }
      });
    }

    // Extension Version Range Save (without rebuilding ZIP)
    if ($('saveExtRangeBtn')) {
      $('saveExtRangeBtn').addEventListener('click', async () => {
        const btn = $('saveExtRangeBtn');
        const minExtVersion = ($('extRangeMinVer') ? $('extRangeMinVer').value.trim() : '');
        const maxExtVersion = ($('extRangeMaxVer') ? $('extRangeMaxVer').value.trim() : '');
        if (!minExtVersion) return showToast('Enter Min Allowed Version (e.g. 2.0)', true);
        btn.disabled = true;
        btn.textContent = 'Saving...';
        try {
          const res = await api('/api/admin/extension/version-range', {
            method: 'POST',
            body: JSON.stringify({ minExtVersion, maxExtVersion }),
          });
          showToast(res.message || 'Extension version range updated');
          await loadControlsOnly();
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; btn.textContent = 'Save Version Range'; }
      });
    }
    if ($('resetExtMaxAutoBtn')) {
      $('resetExtMaxAutoBtn').addEventListener('click', async () => {
        if ($('extRangeMaxVer')) $('extRangeMaxVer').value = '';
        if ($('extMaxVer')) $('extMaxVer').value = '';
        if ($('saveExtRangeBtn')) $('saveExtRangeBtn').click();
      });
    }

    // Extension Regenerate, Upload & Settings
    $('regenExtBtn').addEventListener('click', async () => {
      const btn = $('regenExtBtn');
      const version = $('extNewVer').value.trim();
      if (!version) return showToast('Enter a version number (e.g. 1.9)', true);
      btn.disabled = true;
      btn.textContent = 'Building ZIP...';
      try {
        const res = await api('/api/admin/extension/regenerate', {
          method: 'POST',
          body: JSON.stringify({
            version,
            minExtVersion: $('extMinVer').value.trim(),
            maxExtVersion: $('extMaxVer') ? $('extMaxVer').value.trim() : '',
            releaseNote: $('extReleaseNote').value.trim(),
            portalUrl: $('extPortalUrl').value.trim(),
          }),
        });
        showToast(res.message || 'Extension regenerated');
        $('extNewVer').value = '';
        await loadControlsOnly();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; btn.textContent = 'Regenerate & Publish ZIP'; }
    });

    $('uploadExtBtn').addEventListener('click', async () => {
      const btn = $('uploadExtBtn');
      const file = $('uploadZipInput').files && $('uploadZipInput').files[0];
      if (!file) return showToast('Select a .zip file first', true);
      btn.disabled = true;
      btn.textContent = 'Uploading...';
      try {
        const b64 = await new Promise((resolve, reject) => {
          const r = new FileReader();
          r.onload = () => resolve(String(r.result || ''));
          r.onerror = () => reject(new Error('Failed to read file'));
          r.readAsDataURL(file);
        });
        const res = await api('/api/admin/upload-extension', {
          method: 'POST',
          body: JSON.stringify({
            type: 'flow',
            fileName: file.name,
            fileData: b64,
            version: $('uploadZipVer').value.trim(),
            releaseNote: $('uploadZipNote').value.trim(),
          }),
        });
        showToast(res.message || 'Extension uploaded');
        $('uploadZipInput').value = '';
        await loadControlsOnly();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; btn.textContent = 'Upload & Publish ZIP'; }
    });

    $('trialExtAccessToggle').addEventListener('change', async () => {
      try {
        const res = await api('/api/admin/settings/trial-extension-access', {
          method: 'PUT',
          body: JSON.stringify({ allowTrialExtensionAccess: $('trialExtAccessToggle').checked }),
        });
        showToast(res.message || 'Trial extension access updated');
      } catch (err) { showToast(err.message, true); }
    });

    if ($('buildWebStoreBtn')) {
      $('buildWebStoreBtn').addEventListener('click', async () => {
        const btn = $('buildWebStoreBtn');
        const version = ($('wsExtVer').value || '1.8').trim();
        if (!version) return showToast('Enter a Web Store version (e.g. 1.8)', true);
        btn.disabled = true;
        btn.textContent = 'Building Web Store ZIP...';
        try {
          const res = await api('/api/admin/extension/build-webstore', {
            method: 'POST',
            body: JSON.stringify({
              version,
              portalUrl: ($('wsPortalUrl') && $('wsPortalUrl').value.trim()) || '',
            }),
          });
          const pkg = res.package || {};
          if (pkg.downloadUrl && $('downloadWebStoreLink')) {
            $('downloadWebStoreLink').href = pkg.downloadUrl;
            $('downloadWebStoreLink').setAttribute('download', pkg.fileName || ('PakFlow_WebStore_v' + version + '.zip'));
            $('downloadWebStoreLink').textContent = 'Download ' + (pkg.fileName || ('PakFlow_WebStore_v' + version + '.zip'));
            $('downloadWebStoreLink').click();
          }
          showToast(res.message || 'Web Store ZIP ready');
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; btn.textContent = 'Build & Download Web Store ZIP'; }
      });
    }

    $('saveExtMetaBtn').addEventListener('click', async () => {
      const btn = $('saveExtMetaBtn');
      btn.disabled = true;
      try {
        const curFlow = (state.settings && state.settings.extensions && state.settings.extensions.flow) || {};
        const wsUrl = $('extWebStoreUrl') ? $('extWebStoreUrl').value.trim() : (curFlow.webStoreUrl || '');
        const updatedFlow = Object.assign({}, curFlow, {
          webStoreUrl: wsUrl,
          downloadUrl: $('extDirectUrl').value.trim() || curFlow.downloadUrl || '/downloads/latest',
          instructions: $('extInstructions').value,
        });
        await api('/api/admin/settings', {
          method: 'PUT',
          body: JSON.stringify({
            extensions: {
              flow: updatedFlow,
            },
          }),
        });
        if (state.settings && state.settings.extensions) {
          state.settings.extensions.flow = updatedFlow;
        }
        showToast(wsUrl ? 'Chrome Web Store 1-Click URL saved & live on User Portal!' : 'Extension settings saved (Standard ZIP mode active)');
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    function renderDesktopAppSettings(da) {
      const enabled = Boolean(da && da.enabled);
      const ver = (da && da.version) ? String(da.version) : '1.0.0';
      const url = (da && da.downloadUrl) ? String(da.downloadUrl) : '/downloads/desktop';
      const feedUrl = (da && da.updateFeedUrl) ? String(da.updateFeedUrl) : 'https://flowbypak.com/downloads/desktop/';
      const fName = (da && da.fileName) ? String(da.fileName) : '';
      const fSize = (da && da.fileSize) ? String(da.fileSize) : '';
      if ($('deskAppEnabled')) $('deskAppEnabled').checked = enabled;
      if ($('deskAppForceUpdate')) $('deskAppForceUpdate').checked = Boolean(da && da.forceUpdate);
      if ($('deskAllowCustomProxy')) $('deskAllowCustomProxy').checked = Boolean(da && da.allowCustomProxy);
      if ($('deskAppVersion')) $('deskAppVersion').value = ver;
      if ($('deskAppMinVersion')) $('deskAppMinVersion').value = (da && da.minVersion) ? String(da.minVersion) : '1.0.0';
      if ($('deskAppUrl')) $('deskAppUrl').value = url;
      if ($('deskAppFeedUrl')) $('deskAppFeedUrl').value = feedUrl;
      renderDeskProxiesList(Array.isArray(da && da.proxies) ? da.proxies : []);
      if ($('deskAppLivePill')) {
        $('deskAppLivePill').textContent = enabled && url ? ('LIVE · v' + ver) : 'OFF';
        $('deskAppLivePill').className = (enabled && url) ? 'badge badge-emerald' : 'badge badge-muted';
      }
      if ($('deskAppLiveMeta')) {
        $('deskAppLiveMeta').textContent = (fName && fSize)
          ? ('Active Installer: ' + fName + ' (' + fSize + ') — ' + (enabled ? 'Visible on User Dashboard' : 'Hidden from users'))
          : (url ? ('Active Link: ' + url) : 'Publish your Windows .exe + latest.yml + .blockmap (or paste a GitHub Releases URL).');
      }
      if ($('deskAppDownloadLink')) {
        $('deskAppDownloadLink').classList.toggle('hidden', !url);
        if (url) $('deskAppDownloadLink').href = url;
      }
    }

    async function uploadFileChunked(endpoint, fieldName, file, extraFields, onProgress) {
      const CHUNK_SIZE = 1500 * 1024; // 1.5 MB chunks — bypasses Nginx 413 & PHP upload_max_filesize limits
      const totalChunks = Math.max(1, Math.ceil(file.size / CHUNK_SIZE));
      const uploadId = 'up_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
      let lastData = null;
      for (let i = 0; i < totalChunks; i++) {
        const start = i * CHUNK_SIZE;
        const end = Math.min(file.size, start + CHUNK_SIZE);
        const slice = totalChunks === 1 ? file : file.slice(start, end);
        const fd = new FormData();
        fd.append(fieldName, slice, file.name);
        fd.append('fileName', file.name);
        fd.append('chunkIndex', String(i));
        fd.append('totalChunks', String(totalChunks));
        fd.append('uploadId', uploadId);
        if (extraFields && typeof extraFields === 'object') {
          Object.keys(extraFields).forEach((k) => fd.append(k, String(extraFields[k])));
        }
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Authorization': 'Bearer ' + getToken() },
          body: fd,
        });
        const rawText = await res.text();
        let data = {};
        try { data = JSON.parse(rawText); } catch (_e) {}
        if (!res.ok || !data.success) {
          throw new Error(data.message || data.error || ('Upload failed (HTTP ' + res.status + ')'));
        }
        lastData = data;
        if (typeof onProgress === 'function') {
          onProgress(Math.min(100, Math.round(((i + 1) / totalChunks) * 100)));
        }
      }
      return lastData || {};
    }

    if ($('uploadDeskAppBtn')) {
      $('uploadDeskAppBtn').addEventListener('click', async () => {
        const fileIn = $('deskAppFile');
        const f = fileIn && fileIn.files && fileIn.files[0];
        if (!f) return showToast('Please choose a Desktop release file (.exe, .zip, latest.yml, .blockmap) first', true);
        const btn = $('uploadDeskAppBtn');
        btn.disabled = true;
        btn.textContent = 'Uploading 0%...';
        try {
          const data = await uploadFileChunked(
            '/api/admin/desktop-app/upload',
            'file',
            f,
            { version: ($('deskAppVersion')?.value || '1.0.0').trim() || '1.0.0' },
            (pct) => { btn.textContent = 'Uploading ' + pct + '%...'; }
          );
          if (state.settings) state.settings.desktopApp = data.desktopApp;
          renderDesktopAppSettings(data.desktopApp);
          fileIn.value = '';
          showToast(data.message || 'Desktop file uploaded & enabled!');
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; btn.textContent = 'Upload File'; }
      });
    }

    function parseAdminProxyString(raw) {
      const s = String(raw || '').trim();
      if (!s) return null;
      let protocol = 'http';
      let rest = s;
      const pm = s.match(/^(https?|socks5h?):\/\/(.*)$/i);
      if (pm) {
        protocol = pm[1].toLowerCase().startsWith('socks5') ? 'socks5' : pm[1].toLowerCase();
        rest = pm[2];
      }
      rest = rest.replace(/\/.*$/, '');
      if (rest.includes('@')) {
        const at = rest.lastIndexOf('@');
        const auth = rest.slice(0, at);
        const hp = rest.slice(at + 1).split(':');
        const ci = auth.indexOf(':');
        if (hp[0] && hp[1] && /^\d+$/.test(hp[1])) {
          return {
            protocol,
            host: hp[0].trim(),
            port: hp[1].trim(),
            username: ci >= 0 ? decodeURIComponent(auth.slice(0, ci)) : decodeURIComponent(auth),
            password: ci >= 0 ? decodeURIComponent(auth.slice(ci + 1)) : '',
          };
        }
      }
      const parts = rest.split(':');
      if (parts.length === 2 && /^\d+$/.test(parts[1])) {
        return { protocol, host: parts[0].trim(), port: parts[1].trim(), username: '', password: '' };
      }
      if (parts.length >= 4 && /^\d+$/.test(parts[1])) {
        return { protocol, host: parts[0].trim(), port: parts[1].trim(), username: parts[2], password: parts.slice(3).join(':') };
      }
      return null;
    }

    function renderDeskProxiesList(proxies) {
      const wrap = $('deskProxiesList');
      if (!wrap) return;
      if (!proxies || !proxies.length) {
        wrap.innerHTML = '<div style="font-size:12px;color:var(--text-muted);padding:8px 0;">No desktop proxies added yet. Paste a proxy above to make it available in the Desktop App.</div>';
        return;
      }
      wrap.innerHTML = proxies.map((p, idx) => (
        '<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 11px;border-radius:10px;background:rgba(255,255,255,0.03);border:1px solid var(--border);">' +
          '<div style="min-width:0;">' +
            '<strong style="font-size:12.5px;color:#fff;">' + esc(p.name || ('Proxy #' + (idx + 1))) + (p.country ? (' · ' + esc(p.country)) : '') + '</strong> ' +
            '<span class="badge ' + (p.enabled ? 'badge-emerald' : 'badge-muted') + '" style="font-size:10px;">' + (p.enabled ? 'ON' : 'OFF') + '</span>' +
            '<div style="font-size:11px;color:var(--text-muted);font-family:var(--font-mono);margin-top:2px;">' + esc(String(p.protocol || 'http').toUpperCase()) + '://' + esc(p.host) + ':' + esc(p.port) + (p.username ? ' (auth)' : '') + '</div>' +
          '</div>' +
          '<div style="display:flex;gap:6px;flex-shrink:0;">' +
            '<button type="button" class="btn btn-ghost btn-xs" data-dpx-act="toggle" data-idx="' + idx + '">' + (p.enabled ? 'Disable' : 'Enable') + '</button>' +
            '<button type="button" class="btn btn-danger btn-xs" data-dpx-act="del" data-idx="' + idx + '">Delete</button>' +
          '</div>' +
        '</div>'
      )).join('');
    }

    async function persistDesktopProxies(nextProxies) {
      const cur = (state.settings && state.settings.desktopApp) || {};
      const next = Object.assign({}, cur, {
        proxies: nextProxies,
        allowCustomProxy: Boolean($('deskAllowCustomProxy')?.checked),
        updatedAt: new Date().toISOString(),
      });
      await api('/api/admin/settings', { method: 'PUT', body: JSON.stringify({ desktopApp: next }) });
      if (state.settings) state.settings.desktopApp = next;
      renderDesktopAppSettings(next);
    }

    if ($('deskAddProxyBtn')) {
      $('deskAddProxyBtn').addEventListener('click', async () => {
        const name = ($('deskNewProxyName')?.value || '').trim();
        const country = ($('deskNewProxyCountry')?.value || '').trim();
        const raw = ($('deskNewProxyRaw')?.value || '').trim();
        const parsed = parseAdminProxyString(raw);
        if (!parsed) return showToast('Invalid proxy format. Use host:port:user:pass or http://user:pass@host:port', true);
        const cur = (state.settings && state.settings.desktopApp) || {};
        const list = Array.isArray(cur.proxies) ? cur.proxies.slice() : [];
        list.push({
          id: 'px_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6),
          name: name || (country ? (country + ' Proxy #' + (list.length + 1)) : ('PakFlow Proxy #' + (list.length + 1))),
          country,
          protocol: parsed.protocol,
          host: parsed.host,
          port: parsed.port,
          username: parsed.username,
          password: parsed.password,
          enabled: true,
        });
        try {
          await persistDesktopProxies(list);
          $('deskNewProxyName').value = '';
          $('deskNewProxyCountry').value = '';
          $('deskNewProxyRaw').value = '';
          showToast('Desktop proxy added! Users can now connect in 1 click.');
        } catch (err) { showToast(err.message, true); }
      });
    }

    if ($('deskProxiesList')) {
      $('deskProxiesList').addEventListener('click', async (e) => {
        const btn = e.target.closest('button[data-dpx-act]');
        if (!btn) return;
        const idx = Number(btn.dataset.idx);
        const act = btn.dataset.dpxAct;
        const cur = (state.settings && state.settings.desktopApp) || {};
        const list = Array.isArray(cur.proxies) ? cur.proxies.slice() : [];
        if (!list[idx]) return;
        if (act === 'toggle') list[idx].enabled = !list[idx].enabled;
        else if (act === 'del') list.splice(idx, 1);
        try {
          await persistDesktopProxies(list);
          showToast(act === 'del' ? 'Proxy removed' : 'Proxy updated');
        } catch (err) { showToast(err.message, true); }
      });
    }

    if ($('saveDeskAppBtn')) {
      $('saveDeskAppBtn').addEventListener('click', async () => {
        const btn = $('saveDeskAppBtn');
        btn.disabled = true;
        try {
          const cur = (state.settings && state.settings.desktopApp) || {};
          const next = Object.assign({}, cur, {
            enabled: Boolean($('deskAppEnabled')?.checked),
            forceUpdate: Boolean($('deskAppForceUpdate')?.checked),
            allowCustomProxy: Boolean($('deskAllowCustomProxy')?.checked),
            version: ($('deskAppVersion')?.value || '1.0.0').trim() || '1.0.0',
            minVersion: ($('deskAppMinVersion')?.value || '1.0.0').trim() || '1.0.0',
            downloadUrl: ($('deskAppUrl')?.value || '').trim(),
            updateFeedUrl: ($('deskAppFeedUrl')?.value || 'https://flowbypak.com/downloads/desktop/').trim(),
            updatedAt: new Date().toISOString(),
          });
          await api('/api/admin/settings', { method: 'PUT', body: JSON.stringify({ desktopApp: next }) });
          if (state.settings) state.settings.desktopApp = next;
          renderDesktopAppSettings(next);
          showToast('Desktop App settings saved!');
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      });
    }

    function renderMobileAppSettings(ma) {
      const enabled = Boolean(ma && ma.enabled);
      const forceUpd = Boolean(ma && ma.forceUpdate);
      const ver = (ma && ma.version) ? String(ma.version) : '2.7';
      const url = (ma && ma.downloadUrl) ? String(ma.downloadUrl) : '';
      const notes = (ma && ma.releaseNotes) ? String(ma.releaseNotes) : '';
      const fName = (ma && ma.fileName) ? String(ma.fileName) : '';
      const fSize = (ma && ma.fileSize) ? String(ma.fileSize) : '';
      if ($('mobAppEnabled')) $('mobAppEnabled').checked = enabled;
      if ($('mobAppForceUpdate')) $('mobAppForceUpdate').checked = forceUpd;
      if ($('mobAppVersion')) $('mobAppVersion').value = ver;
      if ($('mobAppUrl')) $('mobAppUrl').value = url;
      if ($('mobAppNotes')) $('mobAppNotes').value = notes;
      if ($('mobAppLivePill')) {
        $('mobAppLivePill').textContent = enabled && url ? ('LIVE · v' + ver + (forceUpd ? ' · FORCE' : '')) : 'OFF';
        $('mobAppLivePill').className = (enabled && url) ? 'badge badge-emerald' : 'badge badge-muted';
      }
      if ($('mobAppLiveMeta')) {
        $('mobAppLiveMeta').textContent = (fName && fSize)
          ? ('Current APK: ' + fName + ' (' + fSize + ') — ' + (enabled ? 'Visible on User Dashboard' : 'Hidden from users'))
          : (url ? ('Active Link: ' + url) : 'Upload your Android .apk file or paste a direct link — shows a "Download Mobile App" button on User Dashboard.');
      }
      if ($('mobAppDownloadLink')) {
        $('mobAppDownloadLink').classList.toggle('hidden', !url);
        if (url) $('mobAppDownloadLink').href = url;
      }
    }

    if ($('uploadMobAppBtn')) {
      $('uploadMobAppBtn').addEventListener('click', async () => {
        const fileIn = $('mobAppFile');
        const f = fileIn && fileIn.files && fileIn.files[0];
        if (!f) return showToast('Please choose an .apk file first', true);
        if (!f.name.toLowerCase().endsWith('.apk')) return showToast('Only .apk files are allowed', true);
        const btn = $('uploadMobAppBtn');
        btn.disabled = true;
        btn.textContent = 'Uploading 0%...';
        try {
          const data = await uploadFileChunked(
            '/api/admin/mobile-app/upload',
            'apk',
            f,
            { version: ($('mobAppVersion')?.value || '2.7').trim() || '2.7' },
            (pct) => { btn.textContent = 'Uploading ' + pct + '%...'; }
          );
          if (state.settings) state.settings.mobileApp = data.mobileApp;
          renderMobileAppSettings(data.mobileApp);
          fileIn.value = '';
          showToast(data.message || 'APK uploaded & enabled!');
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; btn.textContent = 'Upload APK'; }
      });
    }

    if ($('saveMobAppBtn')) {
      $('saveMobAppBtn').addEventListener('click', async () => {
        const btn = $('saveMobAppBtn');
        btn.disabled = true;
        try {
          const cur = (state.settings && state.settings.mobileApp) || {};
          const next = Object.assign({}, cur, {
            enabled: Boolean($('mobAppEnabled')?.checked),
            forceUpdate: Boolean($('mobAppForceUpdate')?.checked),
            version: ($('mobAppVersion')?.value || '2.7').trim() || '2.7',
            downloadUrl: ($('mobAppUrl')?.value || '').trim(),
            releaseNotes: ($('mobAppNotes')?.value || '').trim(),
            updatedAt: new Date().toISOString(),
          });
          await api('/api/admin/settings', { method: 'PUT', body: JSON.stringify({ mobileApp: next }) });
          if (state.settings) state.settings.mobileApp = next;
          renderMobileAppSettings(next);
          showToast('Mobile App settings saved!');
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      });
    }

    // Policy, Public Registration & Maintenance
    $('savePolicyBtn').addEventListener('click', async () => {
      const btn = $('savePolicyBtn');
      btn.disabled = true;
      try {
        const res = await api('/api/admin/controls/access-policy', {
          method: 'PUT',
          body: JSON.stringify({
            requirePortalOpen: $('polPortalOpen').checked,
            blockOnLogout: $('polLogout').checked,
            blockOnExpired: $('polExpired').checked,
            portalGraceSeconds: parseInt($('polGraceSec').value, 10) || 15,
            profileAvatarMode: ($('polProfileAvatarMode') && $('polProfileAvatarMode').value === 'google') ? 'google' : 'pakflow',
          }),
        });
        showToast(res.message || 'Access lock policy saved');
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    $('pubRegToggle').addEventListener('change', async () => {
      const enabled = $('pubRegToggle').checked;
      $('pubRegStatusLabel').textContent = enabled ? 'Public Registration is ENABLED (Open)' : 'Public Registration is DISABLED (Restricted)';
      try {
        await api('/api/admin/settings', { method: 'PUT', body: JSON.stringify({ allowPublicRegistration: enabled }) });
        showToast(enabled ? 'Public registration enabled' : 'Public registration disabled');
      } catch (err) { showToast(err.message, true); }
    });

    $('saveMaintBtn').addEventListener('click', async () => {
      const btn = $('saveMaintBtn');
      btn.disabled = true;
      try {
        const enabled = $('maintEnabled').checked;
        const res = await api('/api/admin/maintenance', {
          method: 'POST',
          body: JSON.stringify({
            enabled,
            title: $('maintTitle').value.trim(),
            message: $('maintMessage').value.trim(),
            customUrl: $('maintCustomUrl').value.trim(),
            customUrlTitle: $('maintCustomUrlTitle').value.trim(),
            redirectToCustomUrl: $('maintRedirect').checked,
          }),
        });
        $('topMaintPill').classList.toggle('hidden', !enabled);
        showToast(res.message || 'Maintenance settings updated');
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    // ── SMTP Configuration & Test Email ──
    document.querySelectorAll('[data-smtp-preset]').forEach((chip) => {
      chip.addEventListener('click', () => {
        const p = chip.getAttribute('data-smtp-preset');
        const map = {
          gmail: { host: 'smtp.gmail.com', port: 587 },
          brevo: { host: 'smtp-relay.brevo.com', port: 587 },
          resend: { host: 'smtp.resend.com', port: 465, user: 'resend' },
          hostinger: { host: 'smtp.hostinger.com', port: 465 },
          zoho: { host: 'smtp.zoho.com', port: 465 },
        };
        const cfg = map[p];
        if (!cfg) return;
        if ($('smtpHostInput')) $('smtpHostInput').value = cfg.host;
        if ($('smtpPortInput')) $('smtpPortInput').value = String(cfg.port);
        if (cfg.user && $('smtpUserInput')) $('smtpUserInput').value = cfg.user;
        if ($('smtpEnabledToggle')) $('smtpEnabledToggle').checked = true;
      });
    });

    if ($('saveSmtpBtn')) {
      $('saveSmtpBtn').addEventListener('click', async () => {
        const btn = $('saveSmtpBtn');
        btn.disabled = true;
        try {
          const payload = {
            enabled: Boolean($('smtpEnabledToggle')?.checked),
            host: ($('smtpHostInput')?.value || '').trim(),
            port: parseInt($('smtpPortInput')?.value || '587', 10) || 587,
            user: ($('smtpUserInput')?.value || '').trim(),
            fromEmail: ($('smtpFromEmailInput')?.value || '').trim(),
            fromName: ($('smtpFromNameInput')?.value || '').trim() || 'PakFlow Support',
          };
          const passVal = $('smtpPassInput')?.value || '';
          if (passVal !== '') payload.pass = passVal;
          const res = await api('/api/admin/controls/smtp', { method: 'PUT', body: JSON.stringify(payload) });
          showToast(res.message || 'SMTP settings saved!');
          await loadControlsOnly();
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      });
    }

    if ($('testSmtpBtn')) {
      $('testSmtpBtn').addEventListener('click', async () => {
        const btn = $('testSmtpBtn');
        const toEmail = ($('smtpTestEmailInput')?.value || '').trim();
        if (!toEmail) { showToast('Enter a recipient email address first!', true); return; }
        btn.disabled = true;
        const origTxt = btn.textContent;
        btn.textContent = 'Sending...';
        try {
          const payload = {
            toEmail,
            host: ($('smtpHostInput')?.value || '').trim(),
            port: parseInt($('smtpPortInput')?.value || '587', 10) || 587,
            user: ($('smtpUserInput')?.value || '').trim(),
            fromEmail: ($('smtpFromEmailInput')?.value || '').trim(),
            fromName: ($('smtpFromNameInput')?.value || '').trim() || 'PakFlow Support',
          };
          const passVal = $('smtpPassInput')?.value || '';
          if (passVal !== '') payload.pass = passVal;
          const res = await api('/api/admin/controls/smtp/test', { method: 'POST', body: JSON.stringify(payload) });
          showToast(res.message || 'Test OTP email sent!');
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; btn.textContent = origTxt; }
      });
    }

    // ── Database 7-Day Safe Auto-Cleanup & Size Monitor ──
    function renderDbStatsBox(stats) {
      if (!stats) return;
      if ($('dbTotalSizeBadge')) {
        $('dbTotalSizeBadge').textContent = Number(stats.totalMB || 0).toFixed(1) + ' MB';
        $('dbTotalSizeBadge').className = 'badge ' + (Number(stats.totalMB || 0) > 400 ? 'badge-amber' : 'badge-emerald');
      }
      const box = $('dbTablesSummaryBox');
      if (box) {
        const top = (Array.isArray(stats.tables) ? stats.tables : []).slice(0, 6);
        const dc = stats.diskCacheFiles || {};
        box.innerHTML =
          '<div style="color:#fff;font-weight:700;margin-bottom:6px;">Total DB: ' + Number(stats.totalMB || 0).toFixed(2) + ' MB (Unused reclaimable: ' + Number(stats.totalFreeUnusedMB || 0).toFixed(2) + ' MB)</div>' +
          top.map((t) =>
            '<div style="display:flex;justify-content:space-between;gap:8px;padding:2px 0;border-bottom:1px solid rgba(148,163,184,0.10);">' +
              '<span>' + esc(t.name) + ' <span style="color:#94a3b8;">(' + Number(t.rows || 0).toLocaleString() + ' rows)</span></span>' +
              '<span style="color:#6ee7b7;font-weight:700;">' + Number(t.sizeMB || 0).toFixed(2) + ' MB</span>' +
            '</div>'
          ).join('') +
          '<div style="margin-top:6px;color:#94a3b8;font-size:11px;">Disk Caches: me=' + Number(dc.meCache || 0) + ' · proj=' + Number(dc.projCache || 0) + ' · bypass=' + Number(dc.resellerExtBypass || 0) + '</div>';
      }
    }
    async function loadDbMaintenanceStats() {
      const btn = $('refreshDbStatsBtn');
      if (btn) btn.disabled = true;
      try {
        const res = await api('/api/admin/maintenance/db-stats');
        if (res && res.stats) renderDbStatsBox(res.stats);
      } catch (err) { showToast(err.message, true); }
      finally { if (btn) btn.disabled = false; }
    }
    if ($('refreshDbStatsBtn')) $('refreshDbStatsBtn').addEventListener('click', loadDbMaintenanceStats);
    if ($('runDbCleanupBtn')) {
      $('runDbCleanupBtn').addEventListener('click', async () => {
        const days = Math.max(1, Math.min(90, parseInt($('dbKeepDaysInput')?.value || '7', 10) || 7));
        const stripThumbs = Boolean($('dbStripThumbsToggle')?.checked);
        if (!confirm('Run safe ' + days + '-day DB & cache cleanup now?\n\n100% of users, resellers, slots, payments, and project links stay untouched. Only old logs, stale cache files, and inline base64 thumbnails older than ' + days + ' days will be cleaned.')) return;
        const btn = $('runDbCleanupBtn');
        btn.disabled = true;
        const origTxt = btn.textContent;
        btn.textContent = 'Cleaning & Optimizing...';
        try {
          const res = await api('/api/admin/maintenance/db-cleanup', {
            method: 'POST',
            body: JSON.stringify({ keepDays: days, stripOldThumbnails: stripThumbs, optimizeTables: true }),
          });
          showToast(res.message || 'Cleanup complete!');
          if (res.stats) renderDbStatsBox(res.stats);
          await loadControlsOnly();
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; btn.textContent = origTxt; }
      });
    }

    // Template Editor
    function updateTplPreview() {
      $('tplPreviewBox').textContent = fillTemplate($('tplTextarea').value, {
        site_link: window.location.origin,
        name: 'Ali Khan',
        email: 'ali@example.com',
        password: 'Pass@1234',
        plan: 'PRO',
        days: 30,
        whatsapp: (state.settings && (state.settings.whatsappSupport || state.settings.whatsappNumber)) || '+923001234567',
      });
    }
    PLACEHOLDERS.forEach((ph) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'chip';
      b.textContent = ph;
      b.addEventListener('click', () => {
        const ta = $('tplTextarea');
        const st = ta.selectionStart ?? ta.value.length;
        const en = ta.selectionEnd ?? ta.value.length;
        ta.value = ta.value.slice(0, st) + ph + ta.value.slice(en);
        ta.focus();
        ta.setSelectionRange(st + ph.length, st + ph.length);
        updateTplPreview();
      });
      $('tplChips').appendChild(b);
    });
    $('tplTextarea').addEventListener('input', updateTplPreview);
    $('resetTplBtn').addEventListener('click', () => { $('tplTextarea').value = DEFAULT_TEMPLATE; updateTplPreview(); });
    $('saveTplBtn').addEventListener('click', async () => {
      const btn = $('saveTplBtn');
      const tpl = $('tplTextarea').value.trim();
      if (!tpl) return showToast('Template cannot be empty', true);
      btn.disabled = true;
      try {
        await api('/api/admin/controls/message-template', { method: 'PUT', body: JSON.stringify({ template: tpl }) });
        if (state.controls) state.controls.messageTemplate = tpl;
        showToast('Welcome message template saved');
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    // Reseller Welcome Template Editor
    function updateResellerTplPreview() {
      const ta = $('resellerTplTextarea');
      const box = $('resellerTplPreviewBox');
      if (!ta || !box) return;
      box.textContent = fillResellerTemplate(ta.value, {
        reseller_link: window.location.origin + '/reseller',
        name: 'Usman Traders',
        email: 'usman@reseller.com',
        password: 'Reseller@123',
        quota: 50,
        pro_rate: 500,
        max_rate: 800,
        whatsapp: (state.settings && state.settings.whatsappPhone) || '+92 300 0000000',
      });
    }
    if ($('resellerTplChips')) {
      RESELLER_PLACEHOLDERS.forEach((ph) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'chip';
        b.textContent = ph;
        b.addEventListener('click', () => {
          const ta = $('resellerTplTextarea');
          if (!ta) return;
          const st = ta.selectionStart ?? ta.value.length;
          const en = ta.selectionEnd ?? ta.value.length;
          ta.value = ta.value.slice(0, st) + ph + ta.value.slice(en);
          ta.focus();
          ta.setSelectionRange(st + ph.length, st + ph.length);
          updateResellerTplPreview();
        });
        $('resellerTplChips').appendChild(b);
      });
    }
    if ($('resellerTplTextarea')) $('resellerTplTextarea').addEventListener('input', updateResellerTplPreview);
    if ($('resetResellerTplBtn')) $('resetResellerTplBtn').addEventListener('click', () => {
      if ($('resellerTplTextarea')) $('resellerTplTextarea').value = DEFAULT_RESELLER_TEMPLATE;
      updateResellerTplPreview();
    });
    if ($('saveResellerTplBtn')) {
      $('saveResellerTplBtn').addEventListener('click', async () => {
        const btn = $('saveResellerTplBtn');
        const rtpl = ($('resellerTplTextarea') ? $('resellerTplTextarea').value.trim() : '');
        if (!rtpl) return showToast('Reseller template cannot be empty', true);
        btn.disabled = true;
        try {
          await api('/api/admin/controls/message-template', { method: 'PUT', body: JSON.stringify({ resellerTemplate: rtpl }) });
          if (state.controls) state.controls.resellerMessageTemplate = rtpl;
          showToast('Reseller welcome template saved');
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      });
    }

    // ── Resellers, Analytics, Receipts & Config ──
    let activeResellerUsersState = { resellerId: 0, reseller: null, billing: null, users: [], tab: 'subscribed', selectedIds: new Set(), visibleIds: [], lastCheckedId: null };

    function renderResellers() {
      const all = state.resellers || [];
      $('navResellersCount').textContent = all.length.toLocaleString();

      let totalUsers = 0, totalDue = 0, totalPaid = 0;
      all.forEach((r) => {
        totalUsers += Number(r.usersCreated || 0);
        totalDue += Number(r.balanceDue || 0);
        totalPaid += Number(r.totalPaid || 0);
      });
      $('kpiResellersTotal').textContent = all.length.toLocaleString();
      $('kpiResellerUsersTotal').textContent = totalUsers.toLocaleString();
      setPkrKpi('kpiResellersDue', 'kpiResellersDueSub', totalDue, 'Pending collection');
      setPkrKpi('kpiResellersPaid', 'kpiResellersPaidSub', totalPaid, 'Cleared payouts');

      const q = ($('resellerSearchInput')?.value || '').trim().toLowerCase();
      const dueF = $('resellerDueFilter')?.value || 'all';
      const filtered = all.filter((r) => {
        if (q) {
          const hay = ((r.name || '') + ' ' + (r.email || '') + ' ' + (r.whatsapp || '')).toLowerCase();
          if (!hay.includes(q)) return false;
        }
        const due = Number(r.balanceDue || 0);
        const st = String(r.status || 'active').toLowerCase();
        if (dueF === 'due' && due <= 0) return false;
        if (dueF === 'overdue' && !r.isOverdue) return false;
        if (dueF === 'cleared' && due > 0) return false;
        if (dueF === 'suspended' && st !== 'suspended') return false;
        return true;
      });

      const tb = $('resellersTableBody');
      if (!filtered.length) {
        tb.innerHTML = '<tr><td colspan="6" class="empty-state">' + (all.length ? 'No resellers match your search or filter.' : 'No resellers added yet.') + '</td></tr>';
        return;
      }
      tb.innerHTML = filtered.map((r) => {
        const wa = r.whatsapp ? '<span class="badge badge-emerald">' + esc(r.whatsapp) + '</span>' : '<span class="badge badge-muted">Not set</span>';
        const due = Number(r.balanceDue || 0);
        const wallet = Number(r.walletBalance || 0);
        const paid = Number(r.totalPaid || 0);
        const charges = Number(r.totalCharges || 0);
        const paidDisp = formatPKRCard(paid);
        const uCount = Number(r.usersCreated || 0);
        const demoCount = Number(r.demoUsersCount || 0);
        const onlineCount = Number(r.onlineUsersCount || 0);
        const quota = Number(r.allowedUsers || 50);
        const st = String(r.status || 'active').toLowerCase();
        const dueColor = due > 0 ? (r.isOverdue ? '#f87171' : '#fbbf24') : '#34d399';
        const statusBadge = st === 'suspended'
          ? '<span class="badge badge-rose">Suspended</span>'
          : (r.isOverdue
            ? '<span class="badge badge-rose">Overdue (' + Number(r.overdueUsersCount || 0) + ')</span>'
            : (due > 0
              ? '<span class="badge badge-amber">Due</span>'
              : (wallet > 0
                ? '<span class="badge badge-emerald">Wallet Rs. ' + Math.round(wallet).toLocaleString() + '</span>'
                : '<span class="badge badge-emerald">Cleared</span>')));
        const effProRate = Math.round(Number((r.rates && r.rates.pro) ?? r.proRate ?? 500));
        const effMaxRate = Math.round(Number((r.rates && r.rates.max) ?? r.maxRate ?? 800));
        const hasCustomRate = r.proRate != null || r.maxRate != null;
        const multiDevUsers = Number(r.multiDeviceUsers || 0);
        const totalDevs = Number(r.totalDevicesAllocated || uCount);
        const extraDevs = Number(r.extraDevices || 0);
        const multiPermBadge = r.allowMultiDevice
          ? '<span class="badge badge-emerald" style="font-size:10px;padding:2px 6px;">Multi-Dev ON</span>'
          : '<span class="badge badge-muted" style="font-size:10px;padding:2px 6px;">1 Dev Only</span>';
        const multiCountBtn = multiDevUsers > 0
          ? '<button type="button" class="btn btn-amber btn-xs" style="padding:2px 6px;font-size:10px;" data-r-act="multi-users" data-id="' + r.id + '" title="Filter multi-device users of this reseller">' + multiDevUsers + ' Multi-Dev (+' + extraDevs + ')</button>'
          : '';
        const demoCountBtn = demoCount > 0
          ? '<button type="button" class="btn btn-amber btn-xs" style="padding:2px 7px;font-size:10.5px;" data-r-act="demo-users" data-id="' + r.id + '" title="View demo trial users of this reseller (excluded from subscribed quota)">Demo (' + demoCount + ')</button>'
          : '';
        const onlineCountBtn = onlineCount > 0
          ? '<button type="button" class="btn btn-xs" style="padding:2px 7px;font-size:10.5px;background:rgba(16,185,129,0.16);color:#6ee7b7;border:1px solid rgba(16,185,129,0.42);" data-r-act="online-users" data-id="' + r.id + '" title="Users of this reseller currently online (last 10m)">&#9679; ' + onlineCount + ' Online</button>'
          : '<span class="badge badge-muted" style="font-size:10px;padding:2px 6px;" title="No users online in last 10m">0 Online</span>';
        const assignedSlotList = Array.isArray(r.assignedSlots) ? r.assignedSlots.map(Number).filter((n) => n >= 1) : [];
        const rTags = [];
        if (assignedSlotList.length) {
          rTags.push('<span class="badge" style="background:rgba(139,92,246,0.18);color:#d8b4fe;border:1px solid rgba(139,92,246,0.42);font-size:10px;padding:2px 6px;font-family:var(--font-mono);" title="Dedicated Flow sessions">S#' + assignedSlotList.join(',#') + '</span>');
        }
        if (r.allowWinExtensionUnderCutoff) {
          rTags.push('<span class="badge badge-amber" style="font-size:10px;padding:2px 6px;" title="Allowed Windows Chrome Extension even under Global Cutoff">Win Ext ON</span>');
        }
        if (r.allowMacExtensionUnderCutoff) {
          rTags.push('<span class="badge badge-emerald" style="font-size:10px;padding:2px 6px;" title="Allowed Mac Chrome Extension even under Global Cutoff">Mac Ext ON</span>');
        }
        if (r.perUserSlotCount !== null && r.perUserSlotCount !== undefined && r.perUserSlotCount !== '') {
          const rpu = Number(r.perUserSlotCount);
          rTags.push('<span class="badge" style="background:rgba(236,72,153,0.16);color:#f9a8d4;border:1px solid rgba(236,72,153,0.38);font-size:10px;padding:2px 6px;">' + (rpu > 0 ? (rpu + ' Equal/User') : 'Full Pool') + '</span>');
        }
        const assignedSlotsPill = rTags.length ? ('<div style="margin-top:4px;display:flex;gap:4px;flex-wrap:wrap;">' + rTags.join('') + '</div>') : '';
        return (
          '<tr>' +
            '<td><div class="user-cell-name">' + esc(r.name || 'Reseller') + '</div><div class="user-cell-email">' + esc(r.email) + '</div>' + assignedSlotsPill + '</td>' +
            '<td>' + wa + '</td>' +
            '<td>' +
              '<div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">' +
                '<button type="button" class="btn btn-ghost btn-xs" data-r-act="users" data-id="' + r.id + '" title="View subscribed users of this reseller (excludes Demo)">' +
                  'Users (' + uCount + '/' + quota + ')' +
                '</button>' +
                demoCountBtn +
                onlineCountBtn +
                multiPermBadge +
              '</div>' +
              '<div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:4px;font-size:11px;color:var(--text-muted);font-family:var(--font-mono);">' +
                '<span>Devices: ' + totalDevs + '</span>' +
                multiCountBtn +
              '</div>' +
            '</td>' +
            '<td>' +
              (wallet > 0
                ? '<div style="font-family:var(--font-mono);font-weight:700;color:#34d399;">Wallet: Rs. ' + Math.round(wallet).toLocaleString() + '</div>'
                : '<div style="font-family:var(--font-mono);font-weight:700;color:' + dueColor + ';">Due: Rs. ' + Math.round(due).toLocaleString() + '</div>') +
              '<div style="font-size:11px;color:var(--text-muted);font-family:var(--font-mono);" title="Paid ' + esc(paidDisp.exact) + ' / Total Rs. ' + Math.round(charges).toLocaleString() + '">Paid ' + esc(paidDisp.text) + ' / Rs. ' + Math.round(charges).toLocaleString() + '</div>' +
              '<div style="font-size:10.5px;color:' + (hasCustomRate ? '#c084fc' : 'var(--text-muted)') + ';font-family:var(--font-mono);margin-top:2px;">Pro: Rs. ' + effProRate.toLocaleString() + ' · Max: Rs. ' + effMaxRate.toLocaleString() + (hasCustomRate ? ' (Custom)' : '') + '</div>' +
            '</td>' +
            '<td>' + statusBadge + '</td>' +
            '<td><div class="actions-cell">' +
              '<button type="button" class="btn btn-emerald btn-xs" data-r-act="share" data-id="' + r.id + '" title="Copy welcome login template for this reseller">Copy Login</button>' +
              '<button type="button" class="btn btn-ghost btn-xs" data-r-act="users" data-id="' + r.id + '">Users</button>' +
              '<button type="button" class="btn ' + (due > 0 ? 'btn-amber' : 'btn-primary') + ' btn-xs" data-r-act="dues" data-id="' + r.id + '" title="Clear dues or add Prepaid Wallet Top-Up">' + (due > 0 ? 'Clear / Top-Up' : '+ Top-Up') + '</button>' +
              '<button type="button" class="btn btn-ghost btn-xs" data-r-act="edit" data-id="' + r.id + '">Edit</button>' +
              '<button type="button" class="btn btn-danger btn-xs" data-r-act="del" data-id="' + r.id + '">Delete</button>' +
            '</div></td>' +
          '</tr>'
        );
      }).join('');
    }

    $('resellerSearchInput').addEventListener('input', renderResellers);
    $('resellerDueFilter').addEventListener('change', renderResellers);

    function renderResellerAnalytics() {
      const data = state.resellerAnalytics;
      if (!data) return;
      const sum = data.summary || {};
      $('raTodayVal').textContent = Number(sum.totalUsersToday || 0).toLocaleString();
      $('raWeekVal').textContent = Number(sum.totalUsersThisWeek || 0).toLocaleString();
      $('raOverdueVal').textContent = Number(sum.totalOverdueResellers || 0).toLocaleString();
      $('raTotalUsersVal').textContent = Number(sum.totalResellerUsers || 0).toLocaleString();

      const q = ($('raSearchInput')?.value || '').trim().toLowerCase();
      const rows = (Array.isArray(data.resellers) ? data.resellers : []).filter((r) => {
        if (!q) return true;
        return ((r.name || '') + ' ' + (r.email || '') + ' ' + (r.whatsapp || '')).toLowerCase().includes(q);
      });
      const tb = $('raTableBody');
      if (!rows.length) {
        tb.innerHTML = '<tr><td colspan="7" class="empty-state">No reseller analytics match your filter.</td></tr>';
        return;
      }
      tb.innerHTML = rows.map((r) => {
        const due = Math.round(Number(r.balanceDue || 0));
        const stBadge = r.isOverdue
          ? '<span class="badge badge-rose">Overdue (' + Number(r.overdueUsersCount || 0) + ')</span>'
          : (due > 0 ? '<span class="badge badge-amber">Due</span>' : '<span class="badge badge-emerald">Cleared</span>');
        return (
          '<tr>' +
            '<td><div class="user-cell-name">' + esc(r.name) + '</div><div class="user-cell-email">' + esc(r.email) + '</div></td>' +
            '<td style="font-family:var(--font-mono);font-weight:700;color:#60a5fa;">' + Number(r.usersToday || 0) + '</td>' +
            '<td style="font-family:var(--font-mono);font-weight:600;color:#34d399;">' + Number(r.usersThisWeek || 0) + '</td>' +
            '<td style="font-family:var(--font-mono);">' + Number(r.usersCreated || 0) + ' / ' + Number(r.allowedUsers || 50) + '</td>' +
            '<td style="font-family:var(--font-mono);font-weight:700;color:' + (due > 0 ? '#fbbf24' : '#34d399') + ';">Rs. ' + due.toLocaleString() + '</td>' +
            '<td>' + stBadge + '</td>' +
            '<td><div class="actions-cell">' +
              '<button type="button" class="btn btn-ghost btn-xs" data-ra-act="users" data-id="' + r.id + '">Users</button>' +
              '<button type="button" class="btn ' + (due > 0 ? 'btn-amber' : 'btn-ghost') + ' btn-xs" data-ra-act="dues" data-id="' + r.id + '">' + (due > 0 ? 'Clear (0)' : 'Dues') + '</button>' +
            '</div></td>' +
          '</tr>'
        );
      }).join('');
    }

    $('raSearchInput').addEventListener('input', renderResellerAnalytics);
    $('refreshResellerAnalyticsBtn').addEventListener('click', loadResellerAnalytics);
    $('raTableBody').addEventListener('click', (e) => {
      const btn = e.target.closest('button[data-ra-act]');
      if (!btn) return;
      const id = Number(btn.dataset.id);
      if (btn.dataset.raAct === 'users') openResellerUsersModal(id);
      else if (btn.dataset.raAct === 'dues') {
        const r = state.resellers.find((x) => Number(x.id) === id) || (state.resellerAnalytics?.resellers || []).find((x) => Number(x.id) === id);
        if (r) openResellerDuesModal(r);
      }
    });

    function renderResellerConfig(cfg) {
      if (!cfg) return;
      const b = cfg.bankDetails || {};
      $('rbBankName').value = b.bankName || '';
      $('rbAccountTitle').value = b.accountTitle || '';
      $('rbAccountNumber').value = b.accountNumber || '';
      $('rbIban').value = b.iban || '';
      $('rbInstructions').value = b.instructions || '';

      const rates = cfg.rates || {};
      $('rrPro').value = rates.pro ?? 500;
      $('rrMax').value = rates.max ?? 800;
      if ($('rrUsdRate')) {
        const ur = Number(cfg.usdRate || 300);
        $('rrUsdRate').value = ur;
        if ($('rrUsdPreview')) {
          $('rrUsdPreview').textContent = '1$ = ' + ur + ' PKR · Pro: $' + ((Number(rates.pro || 500)) / ur).toFixed(2) + ' · Max: $' + ((Number(rates.max || 800)) / ur).toFixed(2);
        }
      }
      if ($('rrShowOnlineToggle')) {
        $('rrShowOnlineToggle').checked = cfg.showOnlineStatus !== false;
      }

      const pc = cfg.planCredits || {};
      if ($('rcPro')) $('rcPro').value = pc.pro ?? 25000;
      if ($('rcMax')) $('rcMax').value = pc.max ?? 45000;

      const pd = cfg.planDurations || (state.settings && state.settings.planDurations) || {};
      if ($('rdPro')) $('rdPro').value = pd.pro ?? 20;
      if ($('rdMax')) $('rdMax').value = pd.max ?? 30;
      syncUserPlanOptionLabels();

      const bc = cfg.broadcast || {};
      $('rbcEnabled').checked = Boolean(bc.enabled);
      $('rbcTitle').value = bc.title || '';
      $('rbcMessage').value = bc.message || '';
      $('rbcPhone1').value = bc.phone1 || '';
      $('rbcPhone2').value = bc.phone2 || '';
    }

    $('saveResellerBankBtn').addEventListener('click', async () => {
      const btn = $('saveResellerBankBtn');
      btn.disabled = true;
      try {
        const res = await api('/api/admin/settings/reseller-bank', {
          method: 'PUT',
          body: JSON.stringify({
            bankName: $('rbBankName').value.trim(),
            accountTitle: $('rbAccountTitle').value.trim(),
            accountNumber: $('rbAccountNumber').value.trim(),
            iban: $('rbIban').value.trim(),
            instructions: $('rbInstructions').value.trim(),
          }),
        });
        showToast(res.message || 'Reseller bank details saved');
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    function updateAdminUsdPreview() {
      if (!$('rrUsdPreview')) return;
      const ur = Math.max(50, parseFloat($('rrUsdRate')?.value || '300') || 300);
      const pr = parseFloat($('rrPro')?.value || '500') || 0;
      const mr = parseFloat($('rrMax')?.value || '800') || 0;
      $('rrUsdPreview').textContent = '1$ = ' + ur + ' PKR · Pro: $' + (pr / ur).toFixed(2) + ' · Max: $' + (mr / ur).toFixed(2);
    }
    ['rrUsdRate', 'rrPro', 'rrMax'].forEach((id) => {
      $(id)?.addEventListener('input', updateAdminUsdPreview);
    });

    $('saveResellerRatesBtn').addEventListener('click', async () => {
      const btn = $('saveResellerRatesBtn');
      btn.disabled = true;
      try {
        const proRateVal = parseFloat($('rrPro').value) || 0;
        const maxRateVal = parseFloat($('rrMax').value) || 0;
        const proDaysVal = Math.max(1, parseInt($('rdPro')?.value || '20', 10) || 20);
        const maxDaysVal = Math.max(1, parseInt($('rdMax')?.value || '30', 10) || 30);
        const usdRateVal = Math.max(50, Math.min(5000, parseFloat($('rrUsdRate')?.value || '300') || 300));
        const res = await api('/api/admin/settings/reseller-rates', {
          method: 'PUT',
          body: JSON.stringify({
            pro: proRateVal,
            max: maxRateVal,
            plus: proRateVal,
            ultra: maxRateVal,
            basic: 0,
            usdRate: usdRateVal,
            showOnlineStatus: $('rrShowOnlineToggle') ? Boolean($('rrShowOnlineToggle').checked) : true,
            proCredits: parseInt($('rcPro')?.value || '25000', 10) || 25000,
            maxCredits: parseInt($('rcMax')?.value || '45000', 10) || 45000,
            proDays: proDaysVal,
            maxDays: maxDaysVal,
          }),
        });
        if ($('rrUsdPreview')) {
          $('rrUsdPreview').textContent = '1$ = ' + usdRateVal + ' PKR · Pro: $' + (proRateVal / usdRateVal).toFixed(2) + ' · Max: $' + (maxRateVal / usdRateVal).toFixed(2);
        }
        if (state.resellerConfig && res.planCredits) state.resellerConfig.planCredits = res.planCredits;
        if (state.resellerConfig && res.planDurations) state.resellerConfig.planDurations = res.planDurations;
        if (state.settings && res.planDurations) state.settings.planDurations = res.planDurations;
        syncUserPlanOptionLabels();
        showToast(res.message || 'Reseller rates, credits & plan durations updated');
        await loadAll();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    $('saveResellerBroadcastBtn').addEventListener('click', async () => {
      const btn = $('saveResellerBroadcastBtn');
      btn.disabled = true;
      try {
        const res = await api('/api/admin/settings/reseller-broadcast', {
          method: 'PUT',
          body: JSON.stringify({
            enabled: $('rbcEnabled').checked,
            title: $('rbcTitle').value.trim(),
            message: $('rbcMessage').value.trim(),
            phone1: $('rbcPhone1').value.trim(),
            phone2: $('rbcPhone2').value.trim(),
          }),
        });
        showToast(res.message || 'Reseller notice board updated');
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    function openResellerDuesModal(r) {
      if (!r) return;
      $('duesResellerId').value = r.id;
      $('duesModalTitle').textContent = 'Manage Dues · ' + (r.name || 'Reseller');
      $('duesModalSub').textContent = (r.email || '') + (r.whatsapp ? (' · ' + r.whatsapp) : '');
      const due = Math.round(Number(r.balanceDue || 0));
      const paid = Math.round(Number(r.totalPaid || 0));
      const charges = Math.round(Number(r.totalCharges || 0));
      const pFmt = formatPKRCard(paid);
      $('duesTotalCharges').textContent = 'Rs. ' + charges.toLocaleString();
      $('duesTotalPaid').textContent = pFmt.text;
      $('duesTotalPaid').title = pFmt.exact;
      $('duesBalanceVal').textContent = 'Rs. ' + due.toLocaleString();
      $('duesBalanceVal').style.color = due > 0 ? (r.isOverdue ? '#f87171' : '#fbbf24') : '#34d399';
      $('duesUsersSummary').innerHTML =
        '<span class="badge badge-blue">Total Users: ' + Number(r.usersCreated || 0) + '</span>' +
        '<span class="badge badge-emerald">Paid: ' + Number(r.paidUsersCount || 0) + '</span>' +
        '<span class="badge badge-amber">In Grace: ' + Number(r.graceUsersCount || 0) + '</span>' +
        '<span class="badge badge-rose">Overdue: ' + Number(r.overdueUsersCount || 0) + '</span>';
      $('duesClearAllBtn').textContent = due > 0
        ? ('Clear All Dues · Rs. ' + due.toLocaleString() + ' → Rs. 0')
        : 'Confirm All Dues Cleared (Rs. 0)';
      $('duesPartialAmount').value = due > 0 ? String(due) : '';
      $('resellerDuesModal').classList.remove('hidden');
    }

    function isResellerRowDemo(u) {
      return Boolean(u && (u.isDemo || String(u.plan || '').toLowerCase() === 'demo'));
    }

    function syncResellerUsersBulkBar() {
      const sel = activeResellerUsersState.selectedIds || new Set();
      const vis = activeResellerUsersState.visibleIds || [];
      const n = sel.size;
      const bar = $('rUsersBulkBar');
      if (bar) bar.classList.toggle('hidden', n === 0);
      if ($('rUsersSelectedCount')) $('rUsersSelectedCount').textContent = n + ' user' + (n === 1 ? '' : 's') + ' selected';
      if ($('rUsersBulkSuspendBtn')) $('rUsersBulkSuspendBtn').textContent = 'Suspend (' + n + ')';
      if ($('rUsersBulkUnsuspendBtn')) $('rUsersBulkUnsuspendBtn').textContent = 'Unsuspend (' + n + ')';
      if ($('rUsersBulkDeleteBtn')) $('rUsersBulkDeleteBtn').textContent = 'Delete (' + n + ')';
      const headCb = $('rUsersSelectAllCb');
      if (headCb) {
        const visSelected = vis.filter((id) => sel.has(id)).length;
        headCb.checked = vis.length > 0 && visSelected === vis.length;
        headCb.indeterminate = visSelected > 0 && visSelected < vis.length;
      }
    }

    function renderResellerUsersModalTable() {
      const allRows = activeResellerUsersState.users || [];
      const activeTab = activeResellerUsersState.tab || 'subscribed';
      document.querySelectorAll('#rUsersSegmentTabs .subtab-btn').forEach((b) => {
        b.classList.toggle('active', b.dataset.ruTab === activeTab);
      });
      const tabRows = allRows.filter((u) => {
        const isD = isResellerRowDemo(u);
        if (activeTab === 'subscribed') return !isD;
        if (activeTab === 'demo') return isD;
        return true;
      });
      const q = ($('rUsersSearchInput')?.value || '').trim().toLowerCase();
      const pf = $('rUsersPayFilter')?.value || 'all';
      const filtered = tabRows.filter((u) => {
        if (q) {
          const hay = ((u.name || '') + ' ' + (u.email || '') + ' ' + (u.username || '')).toLowerCase();
          if (!hay.includes(q)) return false;
        }
        if (pf === 'online' && !u.isOnline) return false;
        if (pf === 'multi' && Number(u.maxDevices || 1) <= 1) return false;
        if (pf === 'paid' && (!u.isPaid || isResellerRowDemo(u))) return false;
        if (pf === 'unpaid' && (u.isPaid || isResellerRowDemo(u))) return false;
        if (pf === 'overdue' && !u.isUnpaidOverdue) return false;
        if (pf === 'expired') {
          if (isResellerRowDemo(u)) {
            if (Number(u.remainingSeconds || 0) > 0) return false;
          } else if (Number(u.daysRemaining || 0) > 0) {
            return false;
          }
        }
        return true;
      });
      activeResellerUsersState.visibleIds = filtered.map((u) => Number(u.id));
      const sel = activeResellerUsersState.selectedIds || new Set();
      const tabLabel = activeTab === 'demo' ? 'demo user(s)' : (activeTab === 'subscribed' ? 'subscribed user(s)' : 'total user(s)');
      $('rUsersFooterCount').textContent = 'Showing ' + filtered.length + ' of ' + tabRows.length + ' ' + tabLabel + ' · Tip: Shift+Click checkboxes for quick range select';
      const tb = $('rUsersTableBody');
      if (!filtered.length) {
        const emptyMsg = tabRows.length
          ? 'No users match your search or filter.'
          : (activeTab === 'demo' ? 'This reseller has not created any Demo users.' : 'This reseller has not created any Subscribed users yet.');
        tb.innerHTML = '<tr><td colspan="7" class="empty-state">' + emptyMsg + '</td></tr>';
        syncResellerUsersBulkBar();
        return;
      }
      tb.innerHTML = filtered.map((u) => {
        const uid = Number(u.id);
        const isChecked = sel.has(uid);
        const isDemo = isResellerRowDemo(u);
        const plan = isDemo ? 'DEMO' : String(u.plan || 'pro').toUpperCase();
        const days = Number(u.daysRemaining || 0);
        const remSec = Number(u.remainingSeconds || 0);
        const cred = Number(u.credits || 0);
        const payBadge = isDemo
          ? '<span class="badge badge-muted">Demo Trial (Free)</span>'
          : (u.isPaid
            ? '<span class="badge badge-emerald">Paid</span>'
            : (u.isUnpaidOverdue
              ? '<span class="badge badge-rose">Overdue · Rs. ' + Math.round(Number(u.amountDue || 0)).toLocaleString() + '</span>'
              : '<span class="badge badge-amber">Due · Rs. ' + Math.round(Number(u.amountDue || 0)).toLocaleString() + '</span>'));
        const stLower = String(u.status || 'active').toLowerCase();
        const isRuSusp = (stLower === 'suspended' || stLower === 'admin_suspended' || u.isLocked);
        const isActiveRow = isDemo ? (remSec > 0) : (days > 0);
        const stBadge = (isRuSusp || stLower === 'unpaid_suspended')
          ? '<span class="badge badge-rose">' + (stLower === 'unpaid_suspended' ? 'Unpaid Lock' : 'Suspended by Admin') + '</span>'
          : (isActiveRow ? '<span class="badge badge-emerald">Active</span>' : '<span class="badge badge-amber">Expired</span>');
        const uMaxDev = Math.max(1, Number(u.maxDevices || 1));
        const devBadge = uMaxDev > 1
          ? ' <span class="badge badge-amber" style="font-size:10px;padding:1px 6px;">' + uMaxDev + ' Devs</span>'
          : ' <span class="badge badge-muted" style="font-size:10px;padding:1px 6px;">1 Dev</span>';
        const timeLeftCell = isDemo
          ? (remSec > 0 ? (remSec >= 3600 ? (Math.floor(remSec / 3600) + 'h ' + Math.floor((remSec % 3600) / 60) + 'm') : (Math.max(1, Math.ceil(remSec / 60)) + 'm')) : 'Expired')
          : (days + 'd');
        const onlinePill = u.isOnline
          ? ' <span class="badge badge-emerald" style="font-size:10px;padding:1px 6px;">&#9679; Online</span>'
          : '';
        return (
          '<tr style="' + (isChecked ? 'background:rgba(124,58,237,0.11);' : '') + '">' +
            '<td style="text-align:center;"><input type="checkbox" class="ru-row-cb" data-id="' + uid + '" ' + (isChecked ? 'checked' : '') + ' style="width:15px;height:15px;cursor:pointer;accent-color:#8b5cf6;" /></td>' +
            '<td><div class="user-cell-name">' + esc(u.name || u.username || 'User') + onlinePill + '</div><div class="user-cell-email">' + esc(u.email) + '</div></td>' +
            '<td><span class="badge ' + (isDemo ? 'badge-amber' : 'badge-blue') + '">' + esc(plan) + '</span>' + devBadge + '<div style="font-size:11px;color:var(--text-muted);font-family:var(--font-mono);margin-top:3px;">' + cred.toLocaleString() + ' cr</div></td>' +
            '<td style="font-family:var(--font-mono);font-weight:600;">' + esc(timeLeftCell) + '</td>' +
            '<td>' + payBadge + '</td>' +
            '<td>' + stBadge + '</td>' +
            '<td><div class="actions-cell">' +
              (isRuSusp
                ? '<button type="button" class="btn btn-primary btn-xs" data-ru-act="unsuspend" data-id="' + uid + '">Unsuspend</button>'
                : '<button type="button" class="btn btn-amber btn-xs" data-ru-act="suspend" data-id="' + uid + '">Suspend</button>') +
              '<button type="button" class="btn btn-ghost btn-xs" data-ru-act="edit" data-id="' + uid + '">Edit</button>' +
              '<button type="button" class="btn btn-ghost btn-xs" data-ru-act="unlock" data-id="' + uid + '">Unlock</button>' +
              '<button type="button" class="btn btn-danger btn-xs" data-ru-act="del" data-id="' + uid + '">Delete</button>' +
            '</div></td>' +
          '</tr>'
        );
      }).join('');
      syncResellerUsersBulkBar();
    }

    async function openResellerUsersModal(resellerId, initialFilter, initialTab) {
      const startTab = initialTab || 'subscribed';
      activeResellerUsersState = { resellerId, reseller: null, billing: null, users: [], tab: startTab, selectedIds: new Set(), visibleIds: [], lastCheckedId: null };
      $('rUsersModalTitle').textContent = 'Loading reseller users...';
      $('rUsersModalSub').textContent = '';
      $('rUsersStatsRow').innerHTML = '';
      $('rUsersSearchInput').value = '';
      $('rUsersPayFilter').value = initialFilter || 'all';
      $('rUsersTableBody').innerHTML = '<tr><td colspan="7" class="empty-state">Loading users...</td></tr>';
      syncResellerUsersBulkBar();
      $('resellerUsersModal').classList.remove('hidden');
      try {
        const data = await api('/api/admin/resellers/' + resellerId + '/users');
        activeResellerUsersState = {
          resellerId,
          reseller: data.reseller || null,
          billing: data.billing || null,
          users: Array.isArray(data.users) ? data.users : [],
          tab: startTab,
          selectedIds: new Set(),
          visibleIds: [],
          lastCheckedId: null,
        };
        const r = activeResellerUsersState.reseller || {};
        const b = activeResellerUsersState.billing || {};
        const subUsers = activeResellerUsersState.users.filter((u) => !isResellerRowDemo(u));
        const demoUsers = activeResellerUsersState.users.filter((u) => isResellerRowDemo(u));
        const multiCnt = subUsers.filter((u) => Number(u.maxDevices || 1) > 1).length;
        const totDevCnt = subUsers.reduce((acc, u) => acc + Math.max(1, Number(u.maxDevices || 1)), 0);
        if ($('rUsersSubCnt')) $('rUsersSubCnt').textContent = String(subUsers.length);
        if ($('rUsersDemoCnt')) $('rUsersDemoCnt').textContent = String(demoUsers.length);
        if ($('rUsersAllCnt')) $('rUsersAllCnt').textContent = String(activeResellerUsersState.users.length);
        $('rUsersModalTitle').textContent = (r.name || 'Reseller') + ' · Subscribed (' + subUsers.length + ')' + (demoUsers.length ? (' · Demo (' + demoUsers.length + ')') : '');
        $('rUsersModalSub').textContent = (r.email || '') + (r.whatsapp ? (' · WhatsApp: ' + r.whatsapp) : '');
        const due = Math.round(Number(b.balanceDue || 0));
        const onNowCnt = Number(b.onlineUsersCount ?? activeResellerUsersState.users.filter((u) => u.isOnline).length);
        $('rUsersStatsRow').innerHTML =
          '<span class="badge ' + (onNowCnt > 0 ? 'badge-emerald' : 'badge-muted') + '">&#9679; Online Now: ' + onNowCnt + '</span>' +
          '<span class="badge badge-blue">Subscribed Quota: ' + subUsers.length + ' / ' + Number(r.allowedUsers || 50) + '</span>' +
          '<span class="badge ' + (demoUsers.length > 0 ? 'badge-amber' : 'badge-muted') + '">Demo Users: ' + demoUsers.length + '</span>' +
          '<span class="badge ' + (r.allowMultiDevice ? 'badge-emerald' : 'badge-muted') + '">' + (r.allowMultiDevice ? 'Multi-Dev ON' : '1 Dev Only') + '</span>' +
          '<span class="badge ' + (multiCnt > 0 ? 'badge-amber' : 'badge-muted') + '">Devices: ' + totDevCnt + (multiCnt > 0 ? (' (' + multiCnt + ' multi-dev)') : '') + '</span>' +
          '<span class="badge ' + (due > 0 ? 'badge-amber' : 'badge-emerald') + '">Balance Due: Rs. ' + due.toLocaleString() + '</span>' +
          '<span class="badge badge-emerald">Paid Users: ' + Number(b.paidUsersCount || 0) + '</span>' +
          '<span class="badge badge-amber">Grace: ' + Number(b.graceUsersCount || 0) + '</span>' +
          (Number(b.overdueUsersCount || 0) > 0 ? '<span class="badge badge-rose">Overdue: ' + Number(b.overdueUsersCount || 0) + '</span>' : '');
        renderResellerUsersModalTable();
      } catch (err) {
        $('rUsersTableBody').innerHTML = '<tr><td colspan="7" class="empty-state">' + esc(err.message) + '</td></tr>';
        showToast(err.message, true);
      }
    }

    $('rUsersSegmentTabs')?.addEventListener('click', (e) => {
      const btn = e.target.closest('button[data-ru-tab]');
      if (!btn) return;
      activeResellerUsersState.tab = btn.dataset.ruTab || 'subscribed';
      renderResellerUsersModalTable();
    });

    $('rUsersSelectAllCb')?.addEventListener('change', (e) => {
      const checked = Boolean(e.target.checked);
      const sel = activeResellerUsersState.selectedIds;
      (activeResellerUsersState.visibleIds || []).forEach((id) => {
        if (checked) sel.add(id);
        else sel.delete(id);
      });
      renderResellerUsersModalTable();
    });
    $('rUsersSelectAllVisibleBtn')?.addEventListener('click', () => {
      (activeResellerUsersState.visibleIds || []).forEach((id) => activeResellerUsersState.selectedIds.add(id));
      renderResellerUsersModalTable();
    });
    $('rUsersClearSelBtn')?.addEventListener('click', () => {
      activeResellerUsersState.selectedIds.clear();
      activeResellerUsersState.lastCheckedId = null;
      renderResellerUsersModalTable();
    });
    $('rUsersTableBody')?.addEventListener('click', (e) => {
      const cb = e.target.closest('input.ru-row-cb');
      if (!cb) return;
      const uid = Number(cb.dataset.id);
      const sel = activeResellerUsersState.selectedIds;
      const vis = activeResellerUsersState.visibleIds || [];
      if (e.shiftKey && activeResellerUsersState.lastCheckedId != null) {
        const a = vis.indexOf(activeResellerUsersState.lastCheckedId);
        const b = vis.indexOf(uid);
        if (a !== -1 && b !== -1) {
          const lo = Math.min(a, b), hi = Math.max(a, b);
          for (let i = lo; i <= hi; i++) {
            if (cb.checked) sel.add(vis[i]);
            else sel.delete(vis[i]);
          }
          activeResellerUsersState.lastCheckedId = uid;
          renderResellerUsersModalTable();
          return;
        }
      }
      if (cb.checked) sel.add(uid);
      else sel.delete(uid);
      activeResellerUsersState.lastCheckedId = uid;
      const tr = cb.closest('tr');
      if (tr) tr.style.background = cb.checked ? 'rgba(124,58,237,0.11)' : '';
      syncResellerUsersBulkBar();
    });

    $('rUsersBulkBar')?.addEventListener('click', async (e) => {
      const btn = e.target.closest('button[data-ru-bulk]');
      if (!btn) return;
      const action = btn.dataset.ruBulk;
      const ids = Array.from(activeResellerUsersState.selectedIds || []);
      if (!ids.length) return showToast('Select at least one user first', true);
      const rName = activeResellerUsersState.reseller?.name || 'this reseller';
      const promptMsg = action === 'delete'
        ? ('PERMANENTLY DELETE ' + ids.length + ' selected user(s) of ' + rName + '?\n\nThis cannot be undone.')
        : (action === 'suspend'
          ? ('Suspend ' + ids.length + ' selected user(s) of ' + rName + '?\n\nThey will be logged out immediately and shown as Suspended by Admin.')
          : ('Unsuspend (re-activate) ' + ids.length + ' selected user(s) of ' + rName + '?'));
      if (!confirm(promptMsg)) return;
      const bulkBtns = $('rUsersBulkBar').querySelectorAll('button[data-ru-bulk]');
      bulkBtns.forEach((b) => { b.disabled = true; });
      const origTxt = btn.textContent;
      btn.textContent = 'Processing ' + ids.length + '...';
      try {
        const res = await api('/api/admin/resellers/' + activeResellerUsersState.resellerId + '/users/bulk-action', {
          method: 'POST',
          body: JSON.stringify({ action, userIds: ids }),
        });
        showToast(res.message || ('Updated ' + ids.length + ' user(s)'));
        await loadAll();
        await openResellerUsersModal(activeResellerUsersState.resellerId, $('rUsersPayFilter')?.value || 'all', activeResellerUsersState.tab);
      } catch (err) {
        showToast(err.message || 'Bulk action failed', true);
      } finally {
        bulkBtns.forEach((b) => { b.disabled = false; });
        btn.textContent = origTxt;
        syncResellerUsersBulkBar();
      }
    });

    $('rUsersSearchInput').addEventListener('input', renderResellerUsersModalTable);
    $('rUsersPayFilter').addEventListener('change', renderResellerUsersModalTable);
    $('rUsersOpenDuesBtn').addEventListener('click', () => {
      const r = state.resellers.find((x) => Number(x.id) === Number(activeResellerUsersState.resellerId));
      if (r) {
        $('resellerUsersModal').classList.add('hidden');
        openResellerDuesModal(r);
      }
    });
    $('rUsersTableBody').addEventListener('click', async (e) => {
      const btn = e.target.closest('button[data-ru-act]');
      if (!btn) return;
      const uid = Number(btn.dataset.id);
      const act = btn.dataset.ruAct;
      const u = (activeResellerUsersState.users || []).find((x) => Number(x.id) === uid);
      if (!u) return;
      if (act === 'edit') {
        $('resellerUsersModal').classList.add('hidden');
        openUserModal(u);
      } else if (act === 'suspend' || act === 'unsuspend') {
        const isUnsusp = act === 'unsuspend';
        if (!isUnsusp && !confirm('Suspend ' + u.email + ' (will show as Suspended by Admin in Reseller Panel)?')) return;
        btn.disabled = true;
        try {
          const res = await api('/api/admin/reports/suspend-user', {
            method: 'POST',
            body: JSON.stringify({
              userId: uid,
              action: isUnsusp ? 'unsuspend' : 'suspend',
              reason: isUnsusp ? '' : 'Suspended by Admin'
            })
          });
          showToast(res.message || (isUnsusp ? 'User unsuspended' : 'User suspended'));
          await openResellerUsersModal(activeResellerUsersState.resellerId, $('rUsersPayFilter')?.value || 'all', activeResellerUsersState.tab);
          await loadUsersPage(state.usersPage);
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      } else if (act === 'unlock') {
        btn.disabled = true;
        try {
          const res = await api('/api/admin/users/' + uid + '/reset-device-lock', { method: 'POST', body: '{}' });
          showToast(res.message || 'Device lock reset');
          await openResellerUsersModal(activeResellerUsersState.resellerId, $('rUsersPayFilter')?.value || 'all', activeResellerUsersState.tab);
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      } else if (act === 'del') {
        if (!confirm('Delete user ' + u.email + '?')) return;
        btn.disabled = true;
        try {
          await api('/api/admin/users/' + uid, { method: 'DELETE' });
          showToast('User deleted');
          await loadAll();
          await openResellerUsersModal(activeResellerUsersState.resellerId, $('rUsersPayFilter')?.value || 'all', activeResellerUsersState.tab);
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      }
    });

    $('duesClearAllBtn').addEventListener('click', async () => {
      const id = Number($('duesResellerId').value);
      if (!id) return;
      const btn = $('duesClearAllBtn');
      btn.disabled = true;
      btn.textContent = 'Clearing dues...';
      try {
        const res = await api('/api/admin/resellers/' + id + '/clear-dues', { method: 'POST', body: '{}' });
        showToast(res.message || 'Reseller dues cleared to Rs. 0');
        $('resellerDuesModal').classList.add('hidden');
        await loadAll();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    $('duesPartialForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const id = Number($('duesResellerId').value);
      const amount = parseFloat($('duesPartialAmount').value);
      if (!id || !amount || amount <= 0) return showToast('Enter a valid amount in Rs.', true);
      const btn = $('duesRecordPartialBtn');
      btn.disabled = true;
      try {
        const res = await api('/api/admin/resellers/' + id + '/record-payment', {
          method: 'POST',
          body: JSON.stringify({ amount }),
        });
        showToast(res.message || 'Payment recorded');
        $('resellerDuesModal').classList.add('hidden');
        await loadAll();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    function renderPayments() {
      const list = state.payments || [];
      const pendingCnt = list.filter((p) => String(p.status || 'pending').toLowerCase() === 'pending').length;
      const badgeEl = $('pendingPayBadge');
      if (badgeEl) {
        badgeEl.textContent = String(pendingCnt);
        badgeEl.style.display = pendingCnt > 0 ? 'inline-flex' : 'none';
      }
      const tb = $('paymentsTableBody');
      if (!list.length) {
        tb.innerHTML = '<tr><td colspan="6" class="empty-state">No reseller payment requests submitted yet.</td></tr>';
        return;
      }
      tb.innerHTML = list.slice(0, 120).map((p) => {
        const st = String(p.status || 'pending').toLowerCase();
        const badge = st === 'approved' ? '<span class="badge badge-emerald">Approved</span>'
          : (st === 'rejected' ? '<span class="badge badge-rose">Rejected</span>' : '<span class="badge badge-amber">Pending</span>');
        const proofCell = p.proof
          ? '<div style="display:flex;align-items:center;gap:6px;"><img src="' + esc(p.proof) + '" class="proof-thumb" data-p-proof="' + p.id + '" alt="Proof" /><button type="button" class="btn btn-ghost btn-xs" data-p-proof="' + p.id + '">View</button></div>'
          : '<span style="font-size:11.5px;color:var(--text-muted);">No screenshot</span>';
        const dt = p.createdAt ? new Date(p.createdAt).toLocaleString() : '';
        const actions = st === 'pending'
          ? '<button type="button" class="btn btn-emerald btn-xs" data-p-act="approve" data-id="' + p.id + '">Approve</button>' +
            '<button type="button" class="btn btn-danger btn-xs" data-p-act="reject" data-id="' + p.id + '">Reject</button>'
          : '<span style="font-size:11.5px;color:var(--text-muted);">Resolved</span>';
        const isTopup = String(p.type || '').toLowerCase() === 'topup' || String(p.note || '').includes('[WALLET TOP-UP]');
        const typeTag = isTopup ? ' <span class="badge badge-emerald" style="font-size:10px;padding:2px 6px;">TOP-UP</span>' : '';
        return (
          '<tr>' +
            '<td><div class="user-cell-name">' + esc(p.resellerName || ('#' + p.resellerId)) + typeTag + '</div><div class="user-cell-email">' + esc(p.resellerEmail || '') + '</div></td>' +
            '<td style="font-family:var(--font-mono);font-weight:700;">Rs. ' + Number(p.amount || 0).toLocaleString() + '</td>' +
            '<td>' + proofCell + '</td>' +
            '<td>' + esc(p.note || p.method || p.reference || '-') + '</td>' +
            '<td>' + badge + '<div style="font-size:10.75px;color:var(--text-muted);margin-top:3px;">' + esc(dt) + '</div></td>' +
            '<td><div class="actions-cell">' + actions + '</div></td>' +
          '</tr>'
        );
      }).join('');
    }

    $('paymentsTableBody').addEventListener('click', async (e) => {
      const proofEl = e.target.closest('[data-p-proof]');
      if (proofEl) {
        const pid = Number(proofEl.dataset.pProof);
        const p = (state.payments || []).find((x) => Number(x.id) === pid);
        if (p && p.proof) {
          $('proofModalTitle').textContent = 'Payment Proof · ' + (p.resellerName || p.resellerEmail || ('#' + p.resellerId));
          $('proofModalImg').src = p.proof;
          $('proofModalOpenRaw').href = p.proof;
          $('proofModalMeta').textContent = 'Amount: Rs. ' + Number(p.amount || 0).toLocaleString() + (p.note ? (' · Note: ' + p.note) : '');
          $('proofModal').classList.remove('hidden');
        }
        return;
      }
      const btn = e.target.closest('button[data-p-act]');
      if (!btn) return;
      const id = Number(btn.dataset.id);
      const act = btn.dataset.pAct;
      let body = '{}';
      if (act === 'reject') {
        const reason = prompt('Optional rejection reason:', 'Invalid or unclear proof');
        if (reason === null) return;
        body = JSON.stringify({ reason });
      }
      btn.disabled = true;
      try {
        await api('/api/admin/reseller-payments/' + id + '/' + act, { method: 'PUT', body });
        showToast('Payment ' + act + 'd');
        await loadAll();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    function hasResellerCustomRouting(r) {
      if (!r) return false;
      const hasSlots = Array.isArray(r.assignedSlots) && r.assignedSlots.length > 0;
      const hasPu = r.perUserSlotCount !== null && r.perUserSlotCount !== undefined && r.perUserSlotCount !== '';
      return hasSlots || hasPu || Boolean(r.allowWinExtensionUnderCutoff) || Boolean(r.allowMacExtensionUnderCutoff);
    }

    function openEditResellerById(id) {
      const r = (state.resellers || []).find((x) => Number(x.id) === Number(id));
      if (!r) return;
      $('resellerModalTitle').textContent = 'Edit Reseller';
      $('rEditId').value = r.id;
      $('rName').value = r.name || '';
      $('rEmail').value = r.email || '';
      $('rPassword').value = '';
      $('rPassword').required = false;
      $('rWhatsapp').value = r.whatsapp || '';
      $('rAllowedUsers').value = r.allowedUsers ?? 50;
      $('rStatus').value = String(r.rawStatus || r.status || 'active').toLowerCase() === 'suspended' ? 'suspended' : 'active';
      $('rProRate').value = r.proRate != null ? r.proRate : '';
      $('rMaxRate').value = r.maxRate != null ? r.maxRate : '';
      if ($('rProCredits')) $('rProCredits').value = r.proCredits != null ? r.proCredits : '';
      if ($('rMaxCredits')) $('rMaxCredits').value = r.maxCredits != null ? r.maxCredits : '';
      $('rDiscount').value = r.discount ?? 0;
      $('rDiscountPct').value = r.discountPercent ?? 0;
      if ($('rAddedBy')) $('rAddedBy').value = r.addedBy || 'Admin';
      if ($('rAllowMultiDevice')) $('rAllowMultiDevice').checked = Boolean(r.allowMultiDevice);
      if ($('rAllowWinExtBypass')) $('rAllowWinExtBypass').checked = Boolean(r.allowWinExtensionUnderCutoff);
      if ($('rAllowMacExtBypass')) $('rAllowMacExtBypass').checked = Boolean(r.allowMacExtensionUnderCutoff);
      renderResellerAssignedSlotsPicker(Array.isArray(r.assignedSlots) ? r.assignedSlots : []);
      applyResellerPerUserControl(r.perUserSlotCount);
      $('rTotalPaid').value = Math.round(Number(r.totalPaid || 0));
      $('rTotalPaidWrap').classList.remove('hidden');
      $('resellerModal').classList.remove('hidden');
    }

    let activeRrdResellerId = 0;
    function openResellerRoutingDetailModal(id) {
      const r = (state.resellers || []).find((x) => Number(x.id) === Number(id));
      if (!r || !$('resellerRoutingDetailModal')) return;
      activeRrdResellerId = Number(r.id);
      $('rrdModalTitle').textContent = (r.name || 'Reseller') + ' — Session & Extension Policy';
      $('rrdModalSub').textContent = (r.email || '') + ' · Subscribed Users: ' + Number(r.usersCreated || 0) + ' · Online Now: ' + Number(r.onlineUsersCount || 0);

      const ap = (state.controls && state.controls.accessPolicy) || {};
      const globalCut = Boolean(ap.disableAllExtensions);
      const globalMac = Boolean(ap.allowMacExtensions);
      const winOk = !globalCut || Boolean(r.allowWinExtensionUnderCutoff);
      const macOk = !globalCut || globalMac || Boolean(r.allowMacExtensionUnderCutoff);

      const flowSlots = (Array.isArray(state.slots) ? state.slots : []).filter((s) => !isNanoSlotObj(s));
      const slotByNum = {};
      flowSlots.forEach((s) => { slotByNum[Number(s.slotNumber)] = s; });
      const assigned = Array.isArray(r.assignedSlots) ? r.assignedSlots.map(Number).filter((n) => n >= 1) : [];
      const effectivePool = assigned.length
        ? assigned.map((n) => slotByNum[n] || { slotNumber: n, status: 'MISSING', cookieCount: 0 })
        : flowSlots.filter((s) => String(s.status || '').toUpperCase() === 'ACTIVE' && Number(s.cookieCount || 0) > 0);

      const activePoolCount = effectivePool.filter((s) => String(s.status || '').toUpperCase() === 'ACTIVE' && Number(s.cookieCount || 0) > 0).length;
      const puVal = (r.perUserSlotCount === null || r.perUserSlotCount === undefined || r.perUserSlotCount === '') ? null : Number(r.perUserSlotCount);
      const distDesc = puVal === null
        ? 'Inherit from Platform / Universal settings'
        : (puVal === 0 ? 'Show Full Pool (all assigned/active servers visible)' : ('Random Equal Split: ' + puVal + ' active server(s) per user'));

      const slotBadgesHtml = effectivePool.length
        ? effectivePool.map((s) => {
            const n = Number(s.slotNumber);
            const cnt = Number(s.cookieCount || 0);
            const act = String(s.status || '').toUpperCase() === 'ACTIVE' && cnt > 0;
            return '<span class="badge ' + (act ? 'badge-emerald' : 'badge-rose') + '" style="font-family:var(--font-mono);font-size:11px;padding:4px 8px;">S' + n + ' · ' + (act ? ('Active (' + cnt + ')') : 'EMPTY') + '</span>';
          }).join('')
        : '<span class="badge badge-rose">No active Flow sessions available</span>';

      $('rrdModalBody').innerHTML =
        '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;">' +
          '<div style="padding:10px 12px;border-radius:10px;border:1px solid var(--border);background:rgba(15,23,42,0.5);">' +
            '<div style="font-size:11px;color:var(--text-muted);">Windows Chrome Ext</div>' +
            '<div style="margin-top:4px;">' + (winOk ? '<span class="badge badge-emerald">ALLOWED' + (globalCut ? ' (Bypass)' : '') + '</span>' : '<span class="badge badge-rose">BLOCKED (Cutoff)</span>') + '</div>' +
          '</div>' +
          '<div style="padding:10px 12px;border-radius:10px;border:1px solid var(--border);background:rgba(15,23,42,0.5);">' +
            '<div style="font-size:11px;color:var(--text-muted);">Mac Chrome Ext</div>' +
            '<div style="margin-top:4px;">' + (macOk ? '<span class="badge badge-emerald">ALLOWED' + (globalCut && r.allowMacExtensionUnderCutoff ? ' (Reseller Bypass)' : (globalCut ? ' (Global Mac)' : '')) + '</span>' : '<span class="badge badge-rose">BLOCKED (Cutoff)</span>') + '</div>' +
          '</div>' +
          '<div style="padding:10px 12px;border-radius:10px;border:1px solid var(--border);background:rgba(15,23,42,0.5);">' +
            '<div style="font-size:11px;color:var(--text-muted);">Desktop &amp; Mobile App</div>' +
            '<div style="margin-top:4px;"><span class="badge badge-emerald">ALWAYS ALLOWED</span></div>' +
          '</div>' +
        '</div>' +
        '<div style="padding:12px 14px;border-radius:11px;border:1px solid rgba(139,92,246,0.3);background:rgba(139,92,246,0.06);">' +
          '<div style="font-size:12px;font-weight:700;color:#e9d5ff;margin-bottom:8px;">' + (assigned.length ? ('Dedicated Assigned Sessions (' + assigned.length + ' selected · ' + activePoolCount + ' active)') : ('Using All Active Flow Sessions (' + activePoolCount + ' active)')) + '</div>' +
          '<div style="display:flex;gap:6px;flex-wrap:wrap;">' + slotBadgesHtml + '</div>' +
        '</div>' +
        '<div style="padding:12px 14px;border-radius:11px;border:1px solid rgba(236,72,153,0.3);background:rgba(236,72,153,0.06);">' +
          '<div style="font-size:12px;font-weight:700;color:#fbcfe8;">Per-User Random Equal Distribution</div>' +
          '<div style="font-size:12.5px;color:#e2e8f0;margin-top:4px;">' + esc(distDesc) + '</div>' +
          (activePoolCount > 0 && Number(r.onlineUsersCount || 0) > 0
            ? '<div style="font-size:11.5px;color:var(--text-muted);margin-top:4px;">Estimated live load across ' + activePoolCount + ' active slot(s): ~' + Math.max(1, Math.ceil((Number(r.onlineUsersCount || 0) * (puVal > 0 ? Math.min(puVal, activePoolCount) : 1)) / activePoolCount)) + ' online user(s)/server.</div>'
            : '') +
        '</div>';

      $('resellerRoutingDetailModal').classList.remove('hidden');
    }

    if ($('rrdEditRulesBtn')) {
      $('rrdEditRulesBtn').addEventListener('click', () => {
        if ($('resellerRoutingDetailModal')) $('resellerRoutingDetailModal').classList.add('hidden');
        if (activeRrdResellerId > 0) openEditResellerById(activeRrdResellerId);
      });
    }

    function renderFlowResellerRoutingTable() {
      const tb = $('flowResellerRoutingBody');
      if (!tb) return;
      const all = Array.isArray(state.resellers) ? state.resellers : [];
      const customCount = all.filter(hasResellerCustomRouting).length;
      const cBadge = $('flowResellerCustomBadge');
      if (cBadge) {
        cBadge.textContent = customCount + ' Custom Rule' + (customCount === 1 ? '' : 's');
        cBadge.className = 'badge ' + (customCount > 0 ? 'badge-emerald' : 'badge-muted');
      }
      const q = ($('flowResellerSearchInput')?.value || '').trim().toLowerCase();
      const flt = $('flowResellerFilterSelect')?.value || 'custom';
      const rows = all.filter((r) => {
        if (flt === 'custom' && !hasResellerCustomRouting(r)) return false;
        if (q) {
          const hay = ((r.name || '') + ' ' + (r.email || '')).toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });
      if (!rows.length) {
        tb.innerHTML = '<tr><td colspan="5" class="empty-state">' +
          (flt === 'custom' && all.length
            ? 'No custom reseller rules configured yet. Switch filter to <strong>All Resellers</strong> to configure any reseller.'
            : 'No resellers found.') +
        '</td></tr>';
        return;
      }
      tb.innerHTML = rows.map((r) => {
        const slots = Array.isArray(r.assignedSlots) ? r.assignedSlots.map(Number).filter((n) => n >= 1) : [];
        const extPills = [];
        if (r.allowWinExtensionUnderCutoff) extPills.push('<span class="badge badge-amber" style="font-size:10.5px;">Win Ext Bypass</span>');
        if (r.allowMacExtensionUnderCutoff) extPills.push('<span class="badge badge-emerald" style="font-size:10.5px;">Mac Ext Bypass</span>');
        const extHtml = extPills.length ? ('<div style="display:flex;gap:5px;flex-wrap:wrap;">' + extPills.join('') + '</div>') : '<span class="badge badge-muted" style="font-size:10.5px;">Follow Global</span>';
        const slotsHtml = slots.length
          ? '<span class="badge" style="background:rgba(139,92,246,0.18);color:#d8b4fe;border:1px solid rgba(139,92,246,0.42);font-family:var(--font-mono);font-size:11px;">#' + slots.join(', #') + '</span>'
          : '<span class="badge badge-muted" style="font-size:10.5px;">All Active / Platform</span>';
        const puRaw = r.perUserSlotCount;
        const puHtml = (puRaw === null || puRaw === undefined || puRaw === '')
          ? '<span class="badge badge-muted" style="font-size:10.5px;">Inherit</span>'
          : (Number(puRaw) > 0
            ? '<span class="badge badge-emerald" style="font-size:10.5px;">' + Number(puRaw) + ' Random Equal / User</span>'
            : '<span class="badge" style="background:rgba(59,130,246,0.16);color:#93c5fd;border:1px solid rgba(59,130,246,0.35);font-size:10.5px;">Show Full Pool</span>');
        return '<tr>' +
          '<td><div class="user-cell-name">' + esc(r.name || 'Reseller') + '</div><div class="user-cell-email">' + esc(r.email || '') + ' · ' + Number(r.usersCreated || 0) + ' users (' + Number(r.onlineUsersCount || 0) + ' online)</div></td>' +
          '<td>' + extHtml + '</td>' +
          '<td>' + slotsHtml + '</td>' +
          '<td>' + puHtml + '</td>' +
          '<td><div style="display:flex;gap:6px;flex-wrap:wrap;">' +
            '<button type="button" class="btn btn-ghost btn-xs" data-frr-act="details" data-id="' + r.id + '">View Details</button>' +
            '<button type="button" class="btn btn-primary btn-xs" data-frr-act="edit" data-id="' + r.id + '">Configure</button>' +
          '</div></td>' +
        '</tr>';
      }).join('');
    }
    if ($('flowResellerSearchInput')) $('flowResellerSearchInput').addEventListener('input', renderFlowResellerRoutingTable);
    if ($('flowResellerFilterSelect')) $('flowResellerFilterSelect').addEventListener('change', renderFlowResellerRoutingTable);
    if ($('flowResellerRoutingBody')) {
      $('flowResellerRoutingBody').addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-frr-act]');
        if (!btn) return;
        const id = Number(btn.dataset.id);
        if (btn.dataset.frrAct === 'details') openResellerRoutingDetailModal(id);
        else if (btn.dataset.frrAct === 'edit') openEditResellerById(id);
      });
    }

    function applyResellerPerUserControl(val) {
      const modeSel = $('rPerUserSlotMode');
      const cntInp = $('rPerUserSlotCount');
      const badge = $('rPerUserDistBadge');
      if (!modeSel || !cntInp) return;
      if (val === null || val === undefined || val === '') {
        modeSel.value = 'inherit';
        cntInp.style.display = 'none';
        if (badge) { badge.textContent = 'Inherit (Platform/Global)'; badge.className = 'badge badge-muted'; }
      } else if (Number(val) === 0) {
        modeSel.value = 'all';
        cntInp.style.display = 'none';
        if (badge) { badge.textContent = 'Show Full Pool'; badge.className = 'badge badge-emerald'; }
      } else {
        modeSel.value = 'custom';
        cntInp.style.display = '';
        cntInp.value = String(Math.max(1, Math.min(50, Number(val))));
        if (badge) { badge.textContent = cntInp.value + ' Random Equal / User'; badge.className = 'badge badge-emerald'; }
      }
    }
    function syncResellerPerUserFromUI() {
      const mode = $('rPerUserSlotMode')?.value || 'inherit';
      const cntInp = $('rPerUserSlotCount');
      const badge = $('rPerUserDistBadge');
      if (mode === 'custom') {
        if (cntInp) cntInp.style.display = '';
        const v = Math.max(1, Math.min(50, parseInt(cntInp?.value || '2', 10) || 2));
        if (badge) { badge.textContent = v + ' Random Equal / User'; badge.className = 'badge badge-emerald'; }
      } else if (mode === 'all') {
        if (cntInp) cntInp.style.display = 'none';
        if (badge) { badge.textContent = 'Show Full Pool'; badge.className = 'badge badge-emerald'; }
      } else {
        if (cntInp) cntInp.style.display = 'none';
        if (badge) { badge.textContent = 'Inherit (Platform/Global)'; badge.className = 'badge badge-muted'; }
      }
    }
    if ($('rPerUserSlotMode')) $('rPerUserSlotMode').addEventListener('change', syncResellerPerUserFromUI);
    if ($('rPerUserSlotCount')) $('rPerUserSlotCount').addEventListener('input', syncResellerPerUserFromUI);
    document.querySelectorAll('[data-r-pu-preset]').forEach((chip) => {
      chip.addEventListener('click', () => {
        const p = chip.getAttribute('data-r-pu-preset');
        if (p === 'inherit') applyResellerPerUserControl(null);
        else if (p === 'all') applyResellerPerUserControl(0);
        else applyResellerPerUserControl(Number(p));
      });
    });

    function updateResellerAssignedSlotsBadge() {
      const badge = $('rAssignedSlotsBadge');
      if (!badge) return;
      const checked = Array.from(document.querySelectorAll('input[name="rAssignedSlotCb"]:checked')).map((i) => Number(i.value)).sort((a, b) => a - b);
      badge.textContent = checked.length ? ('Slots: #' + checked.join(', #')) : 'Normal / All Slots';
      badge.className = 'badge ' + (checked.length ? 'badge-emerald' : 'badge-muted');
    }

    function renderResellerAssignedSlotsPicker(selectedArr) {
      const picker = $('rAssignedSlotsPicker');
      if (!picker) return;
      const selected = new Set(Array.isArray(selectedArr) ? selectedArr.map(Number) : []);
      const flowSlots = (Array.isArray(state.slots) ? state.slots : [])
        .filter((s) => !isNanoSlotObj(s))
        .sort((a, b) => Number(a.slotNumber || 0) - Number(b.slotNumber || 0));
      if (!flowSlots.length) {
        picker.innerHTML = '<span style="font-size:11.5px;color:var(--text-muted);">No Flow sessions loaded yet.</span>';
        updateResellerAssignedSlotsBadge();
        return;
      }
      picker.innerHTML = flowSlots.map((s) => {
        const n = Number(s.slotNumber);
        const cnt = Number(s.cookieCount || 0);
        const active = String(s.status || '').toUpperCase() === 'ACTIVE' && cnt > 0;
        const checked = selected.has(n);
        const borderCol = checked ? 'rgba(139,92,246,0.80)' : (active ? 'rgba(148,163,184,0.28)' : 'rgba(148,163,184,0.14)');
        const bgCol = checked ? 'rgba(139,92,246,0.22)' : 'rgba(15,23,42,0.5)';
        return '<label style="display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:8px;border:1px solid ' + borderCol + ';background:' + bgCol + ';font-size:11.5px;font-weight:600;color:' + (active ? '#e2e8f0' : '#94a3b8') + ';cursor:pointer;">' +
          '<input type="checkbox" name="rAssignedSlotCb" value="' + n + '"' + (checked ? ' checked' : '') + ' />' +
          '<span>S' + n + (active ? (' · Active (' + cnt + ')') : ' · Empty') + '</span>' +
        '</label>';
      }).join('');
      picker.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
        cb.addEventListener('change', updateResellerAssignedSlotsBadge);
      });
      updateResellerAssignedSlotsBadge();
    }

    if ($('rClearAssignedSlotsBtn')) {
      $('rClearAssignedSlotsBtn').addEventListener('click', () => {
        document.querySelectorAll('input[name="rAssignedSlotCb"]').forEach((cb) => { cb.checked = false; });
        updateResellerAssignedSlotsBadge();
      });
    }

    $('openAddResellerBtn').addEventListener('click', () => {
      $('resellerForm').reset();
      $('rEditId').value = '';
      $('resellerModalTitle').textContent = 'Add Reseller';
      $('rPassword').required = true;
      $('rAllowedUsers').value = 50;
      $('rStatus').value = 'active';
      $('rProRate').value = '';
      $('rMaxRate').value = '';
      if ($('rProCredits')) $('rProCredits').value = '';
      if ($('rMaxCredits')) $('rMaxCredits').value = '';
      $('rDiscount').value = 0;
      $('rDiscountPct').value = 0;
      if ($('rAddedBy')) {
        let lastAb = 'Admin';
        try { lastAb = localStorage.getItem('pakflow_last_added_by') || 'Admin'; } catch (_) {}
        $('rAddedBy').value = lastAb;
      }
      if ($('rAllowMultiDevice')) $('rAllowMultiDevice').checked = false;
      if ($('rAllowWinExtBypass')) $('rAllowWinExtBypass').checked = false;
      if ($('rAllowMacExtBypass')) $('rAllowMacExtBypass').checked = false;
      renderResellerAssignedSlotsPicker([]);
      applyResellerPerUserControl(null);
      $('rTotalPaidWrap').classList.add('hidden');
      $('resellerModal').classList.remove('hidden');
    });

    $('resellersTableBody').addEventListener('click', async (e) => {
      const btn = e.target.closest('button[data-r-act]');
      if (!btn) return;
      const id = Number(btn.dataset.id);
      const act = btn.dataset.rAct;
      const r = state.resellers.find((x) => Number(x.id) === id);
      if (!r) return;

      if (act === 'share') {
        openShareResellerModal(r, 'Share Reseller Login');
      } else if (act === 'users') {
        openResellerUsersModal(id, 'all', 'subscribed');
      } else if (act === 'demo-users') {
        openResellerUsersModal(id, 'all', 'demo');
      } else if (act === 'online-users') {
        openResellerUsersModal(id, 'online', 'all');
      } else if (act === 'multi-users') {
        openResellerUsersModal(id, 'multi', 'subscribed');
      } else if (act === 'dues') {
        openResellerDuesModal(r);
      } else if (act === 'edit') {
        openEditResellerById(r.id);
      } else if (act === 'del') {
        if (!confirm('Delete reseller ' + r.email + '?')) return;
        try {
          await api('/api/admin/resellers/' + id, { method: 'DELETE' });
          showToast('Reseller deleted');
          await loadAll();
        } catch (err) { showToast(err.message, true); }
      }
    });

    $('resellerForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const editId = $('rEditId').value.trim();
      const payload = {
        name: $('rName').value.trim(),
        email: $('rEmail').value.trim(),
        whatsapp: $('rWhatsapp').value.trim(),
        allowedUsers: parseInt($('rAllowedUsers').value, 10) || 50,
        status: $('rStatus').value,
        proRate: $('rProRate').value.trim() === '' ? null : parseFloat($('rProRate').value),
        maxRate: $('rMaxRate').value.trim() === '' ? null : parseFloat($('rMaxRate').value),
        proCredits: ($('rProCredits') && $('rProCredits').value.trim() !== '') ? parseInt($('rProCredits').value, 10) : null,
        maxCredits: ($('rMaxCredits') && $('rMaxCredits').value.trim() !== '') ? parseInt($('rMaxCredits').value, 10) : null,
        discount: Math.max(0, parseFloat($('rDiscount').value) || 0),
        discountPercent: Math.max(0, Math.min(100, parseFloat($('rDiscountPct').value) || 0)),
        addedBy: ($('rAddedBy') && $('rAddedBy').value.trim()) ? $('rAddedBy').value.trim() : 'Admin',
        allowMultiDevice: Boolean($('rAllowMultiDevice') && $('rAllowMultiDevice').checked),
        allowWinExtensionUnderCutoff: Boolean($('rAllowWinExtBypass') && $('rAllowWinExtBypass').checked),
        allowMacExtensionUnderCutoff: Boolean($('rAllowMacExtBypass') && $('rAllowMacExtBypass').checked),
        assignedSlots: Array.from(document.querySelectorAll('input[name="rAssignedSlotCb"]:checked')).map((i) => Number(i.value)).sort((a, b) => a - b),
        perUserSlotCount: (() => {
          const m = $('rPerUserSlotMode')?.value || 'inherit';
          if (m === 'inherit') return null;
          if (m === 'all') return 0;
          return Math.max(1, Math.min(50, parseInt($('rPerUserSlotCount')?.value || '2', 10) || 2));
        })(),
      };
      try { localStorage.setItem('pakflow_last_added_by', payload.addedBy); } catch (_) {}
      if (editId && $('rTotalPaid').value.trim() !== '') {
        payload.totalPaid = Math.max(0, parseFloat($('rTotalPaid').value) || 0);
      }
      if ($('rPassword').value.trim()) payload.password = $('rPassword').value.trim();
      const btn = $('resellerSubmitBtn');
      btn.disabled = true;
      try {
        if (editId) {
          await api('/api/admin/resellers/' + editId, { method: 'PUT', body: JSON.stringify(payload) });
          showToast('Reseller updated');
          $('resellerModal').classList.add('hidden');
          await loadAll();
        } else {
          await api('/api/admin/resellers', { method: 'POST', body: JSON.stringify(payload) });
          showToast('Reseller created');
          $('resellerModal').classList.add('hidden');
          await loadAll();
          openShareResellerModal(payload, 'Reseller Created — Copy Login!');
        }
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    // ── Render: Analytics & Revenue ──
    function renderAnalytics() {
      const st = state.stats || {};
      const plansCfg = (state.settings && state.settings.plans) || {};
      const bd = st.planBreakdown || {};
      const total = Number(st.totalUsers || state.usersStats.total || 0);
      const active = Number(st.activeSubscribers || state.usersStats.active || 0);

      let estMrr = 0;
      const defaultPrices = { vibe: 1500, plus: 2500, pro: 3500, max: 5000, ultra: 8000, heavy: 5999 };
      Object.entries(bd).forEach(([k, count]) => {
        const key = k.toLowerCase();
        if (key === 'basic' || key === 'free' || key === 'starter') return;
        const price = Number((plansCfg[key] && plansCfg[key].price) ?? defaultPrices[key] ?? 0);
        estMrr += price * Number(count || 0);
      });
      // Scale MRR proportionally by active ratio
      const paidTotal = Object.entries(bd).reduce((acc, [k, c]) => (['basic', 'free', 'starter'].includes(k) ? acc : acc + Number(c || 0)), 0);
      const activeRatio = paidTotal > 0 ? Math.min(1, active / paidTotal) : 0;
      const mrrVal = Math.round(estMrr * activeRatio);
      const retention = total > 0 ? Math.round((active / total) * 100) : 0;

      setPkrKpi('anMrrVal', null, mrrVal, 'Based on active subscriptions');
      $('anRetentionVal').textContent = retention + '%';
      $('anExpiringVal').textContent = String((state.expiringUsers || []).length);
      $('anPaidActiveVal').textContent = active.toLocaleString();

      // Distribution Bars
      const distRows = ['pro', 'max', 'demo', 'basic', 'plus', 'ultra', 'vibe', 'free']
        .map((k) => ({ key: k, count: Number(bd[k] || 0) }))
        .filter((r) => r.count > 0 || ['pro', 'max', 'demo', 'basic'].includes(r.key));
      const maxC = Math.max(1, ...distRows.map((r) => r.count));
      $('planDistContainer').innerHTML = distRows.map((r) => {
        const pct = Math.round((r.count / Math.max(1, total)) * 100);
        const w = Math.round((r.count / maxC) * 100);
        return (
          '<div class="bar-row">' +
            '<div class="bar-meta"><span>' + esc(r.key.toUpperCase()) + '</span><span style="font-family:var(--font-mono);color:var(--text-secondary);">' + r.count.toLocaleString() + ' (' + pct + '%)</span></div>' +
            '<div class="bar-track"><div class="bar-fill" style="width:' + w + '%;"></div></div>' +
          '</div>'
        );
      }).join('');

      // Expiring Soon Table
      const exp = state.expiringUsers || [];
      const tb = $('expiringUsersBody');
      if (!exp.length) {
        tb.innerHTML = '<tr><td colspan="4" class="empty-state">No paid accounts expiring in the next 7 days.</td></tr>';
        return;
      }
      tb.innerHTML = exp.map((u) => {
        const days = Number(u.daysRemaining || 0);
        const msg = 'Hi ' + (u.name || u.email) + ', your PakFlow ' + String(u.plan || 'Pro').toUpperCase() + ' plan expires in ' + days + ' day(s). Reply here to renew smoothly!';
        return (
          '<tr>' +
            '<td><div class="user-cell-name">' + esc(u.name || 'User') + '</div><div class="user-cell-email">' + esc(u.email) + '</div></td>' +
            '<td><span class="badge badge-blue">' + esc(String(u.plan || 'pro').toUpperCase()) + '</span></td>' +
            '<td><span class="badge badge-amber">' + days + 'd left</span></td>' +
            '<td><div class="actions-cell">' +
              '<button type="button" class="btn btn-emerald btn-xs" data-exp-ext="' + u.id + '">+30d</button>' +
              '<a href="https://wa.me/?text=' + encodeURIComponent(msg) + '" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-xs">Remind</a>' +
            '</div></td>' +
          '</tr>'
        );
      }).join('');
    }

    $('expiringUsersBody').addEventListener('click', async (e) => {
      const btn = e.target.closest('button[data-exp-ext]');
      if (!btn) return;
      const uid = Number(btn.dataset.expExt);
      btn.disabled = true;
      try {
        await api('/api/admin/users/' + uid, { method: 'PUT', body: JSON.stringify({ addDays: 30 }) });
        showToast('Extended user by +30 days');
        await loadAnalyticsView();
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    $('runExpiryEmailsBtn').addEventListener('click', async () => {
      const btn = $('runExpiryEmailsBtn');
      btn.disabled = true;
      try {
        const res = await api('/api/admin/run-expiry-emails', { method: 'POST', body: '{}' });
        showToast('Expiry reminder run complete');
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    // ── Render & Save: Subscription Plans & Pricing ──
    function syncDemoStatusBadge() {
      const enabled = Boolean($('demoEnabledToggle')?.checked);
      const badge = $('demoStatusBadge');
      const sub = $('demoToggleSub');
      if (badge) {
        badge.textContent = enabled ? 'ON · LIVE ON SITE' : 'OFF · HIDDEN';
        badge.className = enabled ? 'badge badge-emerald' : 'badge badge-muted';
      }
      if (sub) {
        sub.textContent = enabled
          ? 'Free Demo card is VISIBLE on Home & Pricing pages. Users can self-activate (1 per IP & Device).'
          : 'When OFF, Free Demo card is hidden from Home & Pricing pages and self-activation is blocked.';
      }
    }

    if ($('demoEnabledToggle')) {
      $('demoEnabledToggle').addEventListener('change', () => {
        syncDemoStatusBadge();
        if ($('saveDemoConfigBtn')) $('saveDemoConfigBtn').click();
      });
    }

    if ($('saveDemoConfigBtn')) {
      $('saveDemoConfigBtn').addEventListener('click', async () => {
        const btn = $('saveDemoConfigBtn');
        const unit = ($('demoDurationUnit')?.value === 'days') ? 'days' : 'hours';
        const rawVal = parseFloat($('demoDurationVal')?.value || '2');
        const val = unit === 'days'
          ? Math.max(1, Math.min(365, Math.round(Number.isFinite(rawVal) ? rawVal : 1)))
          : Math.max(0.5, Math.min(720, Math.round((Number.isFinite(rawVal) ? rawVal : 2) * 10) / 10));
        const credits = Math.max(50, parseInt($('demoCreditsVal')?.value || '2000', 10) || 2000);
        const assignedSlots = Array.from(document.querySelectorAll('input[name="demoAssignedSlotCb"]:checked'))
          .map((cb) => Number(cb.value))
          .filter((n) => Number.isFinite(n) && n >= 1 && n <= 250);
        const assignedSlot = assignedSlots.length ? assignedSlots[0] : 0;
        const demoConfig = {
          enabled: Boolean($('demoEnabledToggle')?.checked),
          durationValue: val,
          durationUnit: unit,
          credits,
          assignedSlot,
          assignedSlots,
          includeResellerDemos: Boolean($('demoIncludeResellerToggle')?.checked),
          onePerIp: Boolean($('demoOnePerIp')?.checked),
          onePerDevice: Boolean($('demoOnePerDevice')?.checked),
        };
        btn.disabled = true;
        try {
          const res = await api('/api/admin/settings', { method: 'PUT', body: JSON.stringify({ demoConfig }) });
          if (state.settings) {
            state.settings.demoConfig = (res.settings && res.settings.demoConfig) || demoConfig;
            if (res.settings && res.settings.plans) state.settings.plans = res.settings.plans;
          }
          syncDemoStatusBadge();
          renderPlansEditor(state.settings || { demoConfig });
          renderUsers();
          const slotsTxt = assignedSlots.length ? (' · Slots ' + assignedSlots.map((n) => '#' + n).join(', ')) : ' · Auto Pool';
          showToast('Demo/Trial settings saved (' + (demoConfig.enabled ? 'ON' : 'OFF') + ' · ' + val + ' ' + unit + slotsTxt + ')');
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      });
    }

    function renderPlansEditor(st) {
      const plans = (st && st.plans) || {};
      const pd = (st && st.planDurations) || {};
      const dc = (st && st.demoConfig) || {};
      if ($('demoEnabledToggle')) $('demoEnabledToggle').checked = Boolean(dc.enabled);
      if ($('demoDurationVal')) $('demoDurationVal').value = dc.durationValue ?? 2;
      if ($('demoDurationUnit')) $('demoDurationUnit').value = dc.durationUnit === 'days' ? 'days' : 'hours';
      if ($('demoCreditsVal')) $('demoCreditsVal').value = dc.credits ?? (plans.demo && plans.demo.credits) ?? 2000;
      if ($('demoIncludeResellerToggle')) $('demoIncludeResellerToggle').checked = Boolean(dc.includeResellerDemos);
      renderDemoSlotsPicker();
      if ($('demoOnePerIp')) $('demoOnePerIp').checked = dc.onePerIp !== false;
      if ($('demoOnePerDevice')) $('demoOnePerDevice').checked = dc.onePerDevice !== false;
      syncDemoStatusBadge();
      const defaultMeta = {
        basic: { name: 'Basic', price: 0, credits: 0, days: 0, description: 'Free starter account' },
        pro: { name: 'Pro', price: 3500, credits: 25000, days: Number(pd.pro || 20), description: 'High-speed Google Flow rendering & 25,000 credits' },
        max: { name: 'Max', price: 5000, credits: 45000, days: Number(pd.max || 30), description: 'Heavy creators: 45,000 credits & VIP priority queue' },
        demo: { name: 'Demo', price: 0, credits: 2000, days: 0, description: 'Timed 2-hour trial account (auto-locks on expiry)' },
      };
      const grid = $('plansEditorGrid');
      grid.innerHTML = PLAN_KEYS.map((key) => {
        const def = defaultMeta[key] || { name: key.toUpperCase(), price: 0, credits: 0, days: 0, description: '' };
        const p = Object.assign({}, def, plans[key] || {});
        const daysVal = key === 'pro' ? Number(pd.pro ?? p.days ?? 20) : (key === 'max' ? Number(pd.max ?? p.days ?? 30) : Number(p.days ?? 0));
        return (
          '<div class="plan-card" data-plan-key="' + key + '">' +
            '<div class="plan-card-head">' +
              '<span class="badge badge-blue">' + esc(key.toUpperCase()) + '</span>' +
              '<label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;color:var(--text-secondary);cursor:pointer;">' +
                '<span>Visible</span>' +
                '<input type="checkbox" class="switch" data-pf="visible" ' + (p.visible !== false ? 'checked' : '') + ' />' +
              '</label>' +
            '</div>' +
            '<div class="field"><label>Plan Display Name</label><input class="input" type="text" data-pf="name" value="' + esc(p.name || def.name) + '" /></div>' +
            '<div class="grid-3">' +
              '<div class="field"><label>Price (PKR)</label><input class="input" type="number" min="0" data-pf="price" value="' + Number(p.price || 0) + '" /></div>' +
              '<div class="field"><label>Credits</label><input class="input" type="number" min="0" data-pf="credits" value="' + Number(p.credits || 0) + '" /></div>' +
              '<div class="field"><label>Duration (Days)</label><input class="input" type="number" min="0" max="3650" data-pf="days" value="' + daysVal + '"' + (key === 'demo' ? ' title="Demo uses hours (2h default)"' : '') + ' /></div>' +
            '</div>' +
            '<div class="field"><label>Description / Perks</label><textarea class="textarea" style="min-height:68px;" data-pf="description">' + esc(p.description || '') + '</textarea></div>' +
          '</div>'
        );
      }).join('');
    }

    $('savePlansBtn').addEventListener('click', async () => {
      const btn = $('savePlansBtn');
      const existingPlans = (state.settings && state.settings.plans) || {};
      const updated = {};
      const nextDurations = { basic: 0, pro: 20, max: 30, demo: 0 };
      document.querySelectorAll('#plansEditorGrid .plan-card').forEach((card) => {
        const key = card.dataset.planKey;
        const daysNum = Math.max(0, Math.min(3650, parseInt(card.querySelector('[data-pf="days"]')?.value || '0', 10) || 0));
        if (key === 'pro') nextDurations.pro = Math.max(1, daysNum || 20);
        if (key === 'max') nextDurations.max = Math.max(1, daysNum || 30);
        if (key === 'basic') nextDurations.basic = daysNum;
        updated[key] = Object.assign({}, existingPlans[key] || {}, {
          visible: card.querySelector('[data-pf="visible"]').checked,
          name: card.querySelector('[data-pf="name"]').value.trim() || key.toUpperCase(),
          price: parseInt(card.querySelector('[data-pf="price"]').value, 10) || 0,
          credits: parseInt(card.querySelector('[data-pf="credits"]').value, 10) || 0,
          days: key === 'pro' ? nextDurations.pro : (key === 'max' ? nextDurations.max : daysNum),
          description: card.querySelector('[data-pf="description"]').value.trim(),
        });
      });
      btn.disabled = true;
      try {
        await api('/api/admin/settings', { method: 'PUT', body: JSON.stringify({ plans: updated, planDurations: nextDurations }) });
        if (state.settings) {
          state.settings.plans = updated;
          state.settings.planDurations = nextDurations;
        }
        if (state.resellerConfig) state.resellerConfig.planDurations = nextDurations;
        if ($('rdPro')) $('rdPro').value = nextDurations.pro;
        if ($('rdMax')) $('rdMax').value = nextDurations.max;
        syncUserPlanOptionLabels();
        showToast('All subscription plans & durations saved');
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    // ── Platform Settings & Broadcast ──
    function renderSettings(st) {
      $('setBrandName').value = st.brandName || 'Flow by Pak';
      $('setWhatsapp').value = st.whatsappSupport || st.whatsappNumber || st.whatsappPhone || '';
      $('setChannel').value = st.whatsappChannel || '';
      $('setSupportEmail').value = st.supportEmail || 'flowbypak.site@gmail.com';

      const m = st.maintenance || {};
      $('maintEnabled').checked = Boolean(m.enabled);
      $('maintTitle').value = m.title || 'Scheduled System Maintenance';
      $('maintMessage').value = m.message || '';
      $('maintCustomUrl').value = m.customUrl || '';
      $('maintCustomUrlTitle').value = m.customUrlTitle || 'Join WhatsApp Channel for Updates';
      $('maintRedirect').checked = Boolean(m.redirectToCustomUrl);
      $('topMaintPill').classList.toggle('hidden', !m.enabled);

      const pubReg = st.allowPublicRegistration !== false;
      $('pubRegToggle').checked = pubReg;
      $('pubRegStatusLabel').textContent = pubReg ? 'Public Registration is ENABLED (Open)' : 'Public Registration is DISABLED (Restricted)';

      $('trialExtAccessToggle').checked = Boolean(st.allowTrialExtensionAccess);
      const flowExt = (st.extensions && st.extensions.flow) || {};
      if ($('extWebStoreUrl')) $('extWebStoreUrl').value = flowExt.webStoreUrl || '';
      $('extDirectUrl').value = flowExt.downloadUrl || '';
      $('extInstructions').value = flowExt.instructions || '';
      renderDesktopAppSettings(st.desktopApp || {});
      renderMobileAppSettings(st.mobileApp || {});

      const bc = st.broadcast || {};
      $('bcEnabled').checked = Boolean(bc.enabled);
      $('bcTitle').value = bc.title || '';
      $('bcType').value = bc.type || 'info';
      $('bcMessage').value = bc.message || '';
    }

    $('savePlatformSettingsBtn').addEventListener('click', async () => {
      const btn = $('savePlatformSettingsBtn');
      btn.disabled = true;
      try {
        const wa = $('setWhatsapp').value.trim();
        await api('/api/admin/settings', {
          method: 'PUT',
          body: JSON.stringify({
            brandName: $('setBrandName').value.trim() || 'Flow by Pak',
            whatsappSupport: wa,
            whatsappNumber: wa,
            whatsappPhone: wa,
            whatsappChannel: $('setChannel').value.trim(),
            supportEmail: $('setSupportEmail').value.trim(),
          }),
        });
        showToast('Platform settings saved');
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    $('saveBroadcastBtn').addEventListener('click', async () => {
      const btn = $('saveBroadcastBtn');
      btn.disabled = true;
      try {
        await api('/api/admin/broadcast', {
          method: 'POST',
          body: JSON.stringify({
            enabled: $('bcEnabled').checked,
            title: $('bcTitle').value.trim(),
            type: $('bcType').value || 'info',
            message: $('bcMessage').value.trim(),
          }),
        });
        showToast('Broadcast announcement updated');
      } catch (err) { showToast(err.message, true); }
      finally { btn.disabled = false; }
    });

    // ── Reports, Live Monitor & Same-IP Culprit Radar ──
    function formatAgoSec(sec) {
      const s = Math.max(0, Number(sec || 0));
      if (s < 60) return s + 's ago';
      if (s < 3600) return Math.floor(s / 60) + 'm ago';
      return (s / 3600).toFixed(1) + 'h ago';
    }

    function formatMinutesHm(mins) {
      const m = Math.max(0, Number(mins || 0));
      if (m < 60) return m + 'm';
      const h = Math.floor(m / 60);
      const r = m % 60;
      return h + 'h ' + r + 'm';
    }

    document.querySelectorAll('#reportsSubtabs .subtab-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const tab = btn.dataset.reptab;
        state.activeReportsTab = tab;
        document.querySelectorAll('#reportsSubtabs .subtab-btn').forEach((b) => b.classList.toggle('active', b === btn));
        document.querySelectorAll('.reptab-pane').forEach((p) => p.classList.toggle('hidden', p.id !== 'reptab-' + tab));
      });
    });

    async function loadReportsView(silent) {
      const win = Number($('repWindowSelect')?.value || 60);
      const days = Number($('repDaysSelect')?.value || 14);
      try {
        const data = await api('/api/admin/reports/overview?windowMinutes=' + win + '&days=' + days);
        state.reportsData = data;
        renderReportsView(data);
      } catch (err) {
        if (!silent) showToast(err.message || 'Failed to load reports', true);
      }
    }

    function renderReportsView(data) {
      if (!data) return;
      const live = data.live || {};
      const today = data.today || {};
      const policy = data.accessPolicy || {};

      // Sidebar alert badge (Thieves/Bots + Same-IP Clusters)
      const thievesCount = Number(live.confirmedThievesCount || 0);
      const watchCount = Number(live.suspiciousCount || 0);
      const clusterCount = Number(live.sameIpClusterCount || 0);
      const alertCount = thievesCount > 0 ? thievesCount : clusterCount;
      const badge = $('navReportsAlertBadge');
      if (badge) {
        if (alertCount > 0) {
          badge.textContent = String(alertCount);
          badge.style.display = 'inline-flex';
        } else {
          badge.style.display = 'none';
        }
      }

      if ($('repLastUpdated')) {
        $('repLastUpdated').textContent = 'Updated ' + new Date().toLocaleTimeString();
      }
      if ($('repKpiOnline5m')) $('repKpiOnline5m').textContent = Number(live.online5m || 0).toLocaleString();
      if ($('repKpiOnlineSub')) {
        $('repKpiOnlineSub').textContent =
          '1h: ' + Number(live.online60m || 0) + ' · 24h: ' + Number(live.active24h || 0);
      }
      const plat = live.platforms || {};
      if ($('repKpiDesktopLive')) {
        $('repKpiDesktopLive').textContent =
          'Desktop: ' + Number(plat.desktopOnline5m || 0) + ' · Chrome Ext: ' + Number(plat.extensionOnline5m || 0);
      }
      if ($('repKpiTodaySub')) {
        $('repKpiTodaySub').textContent =
          'Today: +' + Number(today.newToday || 0) + ' / -' + Number(today.expiredToday || 0) + ' · Active: ' + Number(today.activeUsers || 0).toLocaleString();
      }
      if ($('repKpiCulprits')) $('repKpiCulprits').textContent = thievesCount.toLocaleString();
      if ($('repKpiCulpritsSub')) {
        $('repKpiCulpritsSub').textContent = 'Watchlist: ' + watchCount + ' · High-confidence only';
      }
      const suspHistCountTop = Array.isArray(data.suspendedHistory) ? data.suspendedHistory.length : Number(live.suspendedCount || 0);
      if ($('repKpiSuspended')) $('repKpiSuspended').textContent = suspHistCountTop.toLocaleString();
      if ($('repKpiSameIp')) $('repKpiSameIp').textContent = clusterCount.toLocaleString();

      // Sync Security Policy Controls
      if ($('secStrictBearerToggle')) $('secStrictBearerToggle').checked = Boolean(policy.strictBearerCookieAuth ?? true);
      if ($('secSingleSlotInlineToggle')) $('secSingleSlotInlineToggle').checked = Boolean(policy.singleSlotInlineCookies ?? true);
      if ($('secBlockBlankExtToggle')) $('secBlockBlankExtToggle').checked = Boolean(policy.blockBlankExtVersion ?? false);
      if ($('secScrapeGuardMode')) $('secScrapeGuardMode').value = policy.multiSlotScrapeGuard || 'alert';
      if ($('secMaxSlotsHr')) $('secMaxSlotsHr').value = Number(policy.maxSlotsPerHour || 4);
      if ($('secEnforceExtIdToggle')) $('secEnforceExtIdToggle').checked = Boolean(policy.enforceOfficialExtIds ?? false);
      if ($('secAutoSuspendModdersToggle')) $('secAutoSuspendModdersToggle').checked = Boolean(policy.autoSuspendModders ?? false);
      const parsedAllowedIds = Array.isArray(policy.allowedExtensionIds)
        ? policy.allowedExtensionIds
        : String(policy.allowedExtensionIds || '').split(/[\s,;]+/).map((x) => x.trim().toLowerCase()).filter(Boolean);
      if ($('secAllowedExtIdsInput') && document.activeElement !== $('secAllowedExtIdsInput')) {
        $('secAllowedExtIdsInput').value = parsedAllowedIds.join(', ');
      }
      if ($('secSoftBannerToggle')) $('secSoftBannerToggle').checked = Boolean(policy.softUpdateBannerEnabled ?? false);
      if ($('secSoftBannerVerInput') && document.activeElement !== $('secSoftBannerVerInput')) {
        $('secSoftBannerVerInput').value = String(policy.softUpdateBannerVersion || '2.0');
      }
      if ($('secSoftBannerUrlInput') && document.activeElement !== $('secSoftBannerUrlInput')) {
        $('secSoftBannerUrlInput').value = String(policy.softUpdateBannerUrl || '/downloads/latest');
      }
      if ($('secEnforceNewProtoToggle')) $('secEnforceNewProtoToggle').checked = Boolean(policy.enforceNewExtProto ?? false);
      if ($('secDisableAllExtToggle')) $('secDisableAllExtToggle').checked = Boolean(policy.disableAllExtensions ?? false);
      if ($('secAllowMacExtToggle')) $('secAllowMacExtToggle').checked = Boolean(policy.allowMacExtensions ?? false);
      const detBox = $('secDetectedExtIdsBox');
      if (detBox) {
        const detIds = Array.isArray(data.detectedExtensionIds) ? data.detectedExtensionIds : [];
        const allowedSet = new Set(parsedAllowedIds.map((x) => String(x).toLowerCase()));
        if (!detIds.length) {
          detBox.innerHTML = '<span style="color:var(--text-muted);">No Chrome extension IDs seen in last 24h yet.</span>';
        } else {
          detBox.innerHTML = detIds.slice(0, 8).map((item) => {
            const idStr = String(item.id || '').toLowerCase();
            const isAllowed = allowedSet.has(idStr);
            return (
              '<span style="display:inline-flex;align-items:center;gap:5px;padding:2px 7px;border-radius:6px;background:' + (isAllowed ? 'rgba(16,185,129,0.16)' : 'rgba(255,255,255,0.05)') + ';border:1px solid ' + (isAllowed ? 'rgba(16,185,129,0.45)' : 'var(--border)') + ';font-family:var(--font-mono);font-size:10.5px;color:#e2e8f0;">' +
                '<span>' + esc(idStr) + '</span>' +
                '<span style="color:#94a3b8;">(' + Number(item.users || 0) + 'u)</span>' +
                (isAllowed
                  ? '<span style="color:#34d399;font-weight:800;">ALLOWED</span>'
                  : '<button type="button" class="btn btn-ghost btn-xs" data-add-ext-id="' + esc(idStr) + '" style="padding:1px 5px;font-size:10px;border-color:rgba(16,185,129,0.45);color:#6ee7b7;">+ Allow</button>') +
              '</span>'
            );
          }).join('');
        }
      }

      // 1. Same-IP Multi-Account Clusters
      const clusters = Array.isArray(data.multiAccountIps) ? data.multiAccountIps : [];
      const ipWrap = $('repSameIpContainer');
      if (ipWrap) {
        if (!clusters.length) {
          ipWrap.innerHTML = '<div class="empty-state" style="padding:26px 14px;color:#34d399;">No IP address is currently running 2+ accounts simultaneously in this window.</div>';
        } else {
          ipWrap.innerHTML = clusters.map((c) => {
            const isCrit = c.riskLevel === 'CRITICAL';
            const borderCol = isCrit ? 'rgba(239,68,68,0.45)' : 'rgba(245,158,11,0.4)';
            const riskBadge = isCrit
              ? '<span class="badge badge-rose">CRITICAL · ' + c.accountCount + ' Accounts</span>'
              : '<span class="badge badge-amber">WARNING · ' + c.accountCount + ' Accounts</span>';
            const slotsStr = (c.slotsHit && c.slotsHit.length) ? ('Slots: #' + c.slotsHit.join(', #')) : 'No cookie pulls';
            const rowsHtml = (c.accounts || []).map((a) => {
              const stLow = String(a.status || 'active').toLowerCase();
              const isSusp = stLow === 'suspended';
              const aSlots = (a.slotsHit && a.slotsHit.length) ? ('#' + a.slotsHit.join(', #')) : '—';
              return (
                '<tr>' +
                  '<td><div class="user-cell-name">' + esc(a.email || ('User #' + a.userId)) + '</div><div class="user-cell-email">' + esc(a.resellerName || 'Direct / Admin') + ' · ' + esc(String(a.plan || '').toUpperCase()) + (a.maxDevices > 1 ? (' · ' + a.maxDevices + ' Devs') : '') + '</div></td>' +
                  '<td>' + (isSusp ? '<span class="badge badge-rose">Suspended</span>' : '<span class="badge badge-emerald">Active</span>') + '</td>' +
                  '<td style="font-family:var(--font-mono);font-size:12px;">' + formatMinutesHm(a.activeMinutesToday) + '</td>' +
                  '<td style="font-family:var(--font-mono);font-size:12px;">' + Number(a.cookieFetches1h || 0) + '/h · ' + Number(a.cookieFetches24h || 0) + 'd<div style="font-size:10.5px;color:var(--text-muted);">' + esc(aSlots) + '</div></td>' +
                  '<td style="font-family:var(--font-mono);font-size:11.5px;color:var(--text-muted);">' + formatAgoSec(a.lastSeenAgoSec) + (a.extVersion ? (' · v' + esc(a.extVersion)) : '') + '</td>' +
                  '<td><div class="actions-cell">' +
                    (isSusp
                      ? '<button type="button" class="btn btn-ghost btn-xs" data-rep-act="unsuspend" data-uid="' + a.userId + '" data-email="' + esc(a.email) + '">Unsuspend</button>'
                      : '<button type="button" class="btn btn-danger btn-xs" data-rep-act="suspend" data-uid="' + a.userId + '" data-email="' + esc(a.email) + '">Suspend</button>') +
                    '<button type="button" class="btn btn-ghost btn-xs" data-rep-act="inspect" data-uid="' + a.userId + '" style="border-color:rgba(139,92,246,0.5);color:#ddd6fe;">Open Panel</button>' +
                    '<button type="button" class="btn btn-ghost btn-xs" data-rep-act="logout" data-uid="' + a.userId + '" data-email="' + esc(a.email) + '" style="border-color:rgba(251,191,36,0.45);color:#fde68a;" title="Force logout from all devices &amp; watch re-login">Force Logout</button>' +
                  '</div></td>' +
                '</tr>'
              );
            }).join('');
            return (
              '<div style="border:1px solid ' + borderCol + ';border-radius:12px;padding:12px;margin-bottom:12px;background:rgba(255,255,255,0.02);">' +
                '<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:10px;">' +
                  '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">' +
                    '<span style="font-family:var(--font-mono);font-size:14px;font-weight:800;color:#fff;">' + formatCountryBadgeHtml(c.country) + ' IP: ' + esc(c.ip) + '</span>' +
                    riskBadge +
                    '<span class="badge badge-muted">' + Number(c.uniqueDevices || 0) + ' device(s)</span>' +
                    '<span class="badge badge-blue">' + Number(c.totalCookieFetches1h || 0) + ' pulls/1h · ' + esc(slotsStr) + '</span>' +
                  '</div>' +
                  '<button type="button" class="btn btn-danger btn-xs" data-rep-act="suspend-ip" data-ip="' + esc(c.ip) + '" data-count="' + c.accountCount + '">Suspend All ' + c.accountCount + ' on IP</button>' +
                '</div>' +
                '<div class="table-wrap"><table><thead><tr><th>Account &amp; Origin</th><th>Status</th><th>Online Today</th><th>Cookie Pulls &amp; Slots</th><th>Last Seen</th><th>Actions</th></tr></thead><tbody>' + rowsHtml + '</tbody></table></div>' +
              '</div>'
            );
          }).join('');
        }
      }

      // Sync Force Logout All Cooldown Timer Banner
      syncReportsCooldownBanner(data.forceLogoutCooldown || null);

      // Update clean 4-tab counts
      const actSuspCount = Array.isArray(data.activeSuspects) ? data.activeSuspects.length : Number(live.activeSuspectsCount || 0);
      const liveOnlyCount = Array.isArray(data.liveOnlineUsers) ? data.liveOnlineUsers.length : Number(live.liveOnlineOnlyCount || 0);
      const suspHistCount = Array.isArray(data.suspendedHistory) ? data.suspendedHistory.length : Number(live.suspendedCount || 0);
      if ($('repTabBtnLive')) $('repTabBtnLive').textContent = 'Live Online (' + liveOnlyCount + ')';
      if ($('repTabBtnThieves')) $('repTabBtnThieves').textContent = 'Thieves & Same-IP (' + (actSuspCount + clusterCount) + ')';
      if ($('repTabBtnSuspended')) $('repTabBtnSuspended').textContent = 'Suspended (' + suspHistCount + ')';

      // Render Live Activity Logs
      renderRepCctvFeed();

      // Render Thieves & Watchlist
      renderRepHarvestersTable();

      // Render Live Online Users
      renderRepLiveUsersTable();

      // Render Suspended Accounts Archive
      renderRepSuspendedTable();

      // 4. Daily Trend Table
      const trend = Array.isArray(data.dailyTrend) ? data.dailyTrend : [];
      const dailyBody = $('repDailyTrendBody');
      if (dailyBody) {
        if (!trend.length) {
          dailyBody.innerHTML = '<tr><td colspan="7" class="empty-state">No daily data available.</td></tr>';
        } else {
          dailyBody.innerHTML = trend.map((d, idx) => {
            const net = Number(d.netChange || 0);
            const netCol = net > 0 ? '#34d399' : (net < 0 ? '#f87171' : 'var(--text-muted)');
            return (
              '<tr' + (idx === 0 ? ' style="background:rgba(139,92,246,0.08);"' : '') + '>' +
                '<td style="font-family:var(--font-mono);font-weight:700;">' + esc(d.date) + (idx === 0 ? ' <span class="badge badge-blue" style="font-size:10px;">Today</span>' : '') + '</td>' +
                '<td style="font-family:var(--font-mono);font-weight:700;color:#60a5fa;">+' + Number(d.newUsers || 0) + '</td>' +
                '<td style="font-family:var(--font-mono);">' + Number(d.newDirectPaid || 0) + '</td>' +
                '<td style="font-family:var(--font-mono);color:#c084fc;">' + Number(d.newReseller || 0) + '</td>' +
                '<td style="font-family:var(--font-mono);color:#34d399;">' + Number(d.newSiteTrial || 0) + '</td>' +
                '<td style="font-family:var(--font-mono);color:#fbbf24;">' + Number(d.expiredCount || 0) + '</td>' +
                '<td style="font-family:var(--font-mono);font-weight:700;color:' + netCol + ';">' + (net > 0 ? '+' + net : String(net)) + '</td>' +
              '</tr>'
            );
          }).join('');
        }
      }

      // 5. Reseller Device Audit & Multi-Device Users List
      const unauthCnt = Number(data.unauthorizedMultiDevUsersCount || 0);
      if ($('repDevicesAuditSub')) {
        $('repDevicesAuditSub').textContent =
          'Multi-device users across platform: ' + Number(today.multiDeviceUsersTotal || 0) +
          ' (Reseller: ' + Number(today.resellerMultiDeviceUsers || 0) + ' · Unauthorized while OFF: ' + unauthCnt + ').';
      }
      if ($('repShiftUnauthorizedBtn')) {
        $('repShiftUnauthorizedBtn').textContent = 'Shift Unauthorized (' + unauthCnt + ') to 1 Device';
        $('repShiftUnauthorizedBtn').disabled = unauthCnt <= 0;
      }

      const rAudit = Array.isArray(data.resellerDeviceAudit) ? data.resellerDeviceAudit : [];
      const rDevBody = $('repResellerDevicesBody');
      if (rDevBody) {
        if (!rAudit.length) {
          rDevBody.innerHTML = '<tr><td colspan="6" class="empty-state">No resellers found.</td></tr>';
        } else {
          rDevBody.innerHTML = rAudit.map((r) => {
            const permBadge = r.allowMultiDevice
              ? '<span class="badge badge-emerald">Multi-Dev ON</span>'
              : '<span class="badge badge-muted">1 Dev Only (OFF)</span>';
            const multiBadge = r.multiDeviceUsers > 0
              ? '<span class="badge ' + (r.allowMultiDevice ? 'badge-blue' : 'badge-amber') + '">' + r.multiDeviceUsers + ' user(s)</span>'
              : '<span style="color:var(--text-muted);">0</span>';
            return (
              '<tr>' +
                '<td><div class="user-cell-name">' + esc(r.name || 'Reseller') + '</div><div class="user-cell-email">' + esc(r.email) + '</div></td>' +
                '<td>' + permBadge + '</td>' +
                '<td style="font-family:var(--font-mono);">' + Number(r.totalUsers || 0) + '</td>' +
                '<td>' + multiBadge + '</td>' +
                '<td style="font-family:var(--font-mono);font-weight:700;">' + Number(r.totalDevicesAllocated || 0) + (r.extraDevices > 0 ? (' <span style="color:#fbbf24;">(+' + r.extraDevices + ')</span>') : '') + '</td>' +
                '<td><div class="actions-cell">' +
                  '<button type="button" class="btn btn-ghost btn-xs" data-rep-dev="inspect" data-rid="' + r.id + '">Inspect Multi-Dev</button>' +
                  '<button type="button" class="btn ' + (r.allowMultiDevice ? 'btn-ghost' : 'btn-primary') + ' btn-xs" data-rep-dev="toggle-perm" data-rid="' + r.id + '" data-allow="' + (r.allowMultiDevice ? '1' : '0') + '">' + (r.allowMultiDevice ? 'Disable Multi-Dev' : 'Enable Multi-Dev') + '</button>' +
                  (r.multiDeviceUsers > 0 ? '<button type="button" class="btn btn-amber btn-xs" data-rep-dev="shift-one" data-rid="' + r.id + '" data-rname="' + esc(r.name || 'Reseller') + '">Shift to 1 Dev</button>' : '') +
                '</div></td>' +
              '</tr>'
            );
          }).join('');
        }
      }

      const mList = Array.isArray(data.multiDeviceUsersList) ? data.multiDeviceUsersList : [];
      const mBody = $('repMultiDevUsersBody');
      if (mBody) {
        if (!mList.length) {
          mBody.innerHTML = '<tr><td colspan="5" class="empty-state">All users are currently on 1 Device.</td></tr>';
        } else {
          mBody.innerHTML = mList.map((u) => {
            const stCls = u.status === 'active' ? 'badge-emerald' : (u.status === 'suspended' ? 'badge-rose' : 'badge-amber');
            return (
              '<tr>' +
                '<td><div class="user-cell-name">' + esc(u.name || u.email) + '</div><div class="user-cell-email">' + esc(u.email) + '</div></td>' +
                '<td>' + esc(u.resellerName || 'Direct / Admin') + (u.unauthorized ? ' <span class="badge badge-amber" style="font-size:10px;">Reseller OFF</span>' : '') + '</td>' +
                '<td><span class="badge badge-blue">' + esc(String(u.plan || '').toUpperCase()) + '</span> <span class="badge ' + stCls + '">' + esc(u.status) + '</span></td>' +
                '<td style="font-family:var(--font-mono);font-weight:700;color:#fbbf24;">' + u.maxDevices + ' Devices <span style="font-size:11px;color:var(--text-muted);">(' + Number(u.activeDevicesCount || 0) + ' active)</span></td>' +
                '<td><button type="button" class="btn btn-ghost btn-xs" data-rep-dev="find-user" data-email="' + esc(u.email) + '">Open in Users</button></td>' +
              '</tr>'
            );
          }).join('');
        }
      }
    }

    let repHarvFilterMode = 'threats';
    let repLiveFilterMode = 'all';
    let repCctvFilterMode = 'all';
    let repSlotFilterNum = 0;
    const repSelectedUserIds = new Set();

    function syncRepBulkBar() {
      const bar = $('repBulkActionBar');
      const cntEl = $('repBulkSelCount');
      if (!bar || !cntEl) return;
      const n = repSelectedUserIds.size;
      cntEl.textContent = String(n);
      bar.classList.toggle('hidden', n <= 0);
    }

    function formatTrustGradeHtml(grade) {
      const g = String(grade || 'B').toUpperCase();
      const styles = {
        'F': 'background:rgba(244,63,94,0.22);border:1px solid rgba(244,63,94,0.65);color:#fda4af;',
        'D': 'background:rgba(249,115,22,0.2);border:1px solid rgba(249,115,22,0.55);color:#fdba74;',
        'C': 'background:rgba(245,158,11,0.18);border:1px solid rgba(245,158,11,0.5);color:#fde68a;',
        'B': 'background:rgba(148,163,184,0.14);border:1px solid rgba(148,163,184,0.35);color:#cbd5e1;',
        'A+': 'background:rgba(16,185,129,0.2);border:1px solid rgba(16,185,129,0.55);color:#6ee7b7;',
      };
      return '<span style="display:inline-flex;align-items:center;justify-content:center;min-width:26px;height:22px;padding:0 5px;border-radius:6px;font-family:var(--font-mono);font-size:11px;font-weight:900;' + (styles[g] || styles.B) + '" title="Trust Grade (' + esc(g) + ')">' + esc(g) + '</span>';
    }

    function renderRepServerHeatmap(list) {
      const bar = $('repServerHeatmapBar');
      const clr = $('repClearSlotFilterBtn');
      if (!bar) return;
      if (clr) clr.classList.toggle('hidden', repSlotFilterNum <= 0);
      const items = Array.isArray(list) ? list : [];
      const shown = items.filter((s) => Number(s.pulls1h || 0) > 0 || Number(s.slot) <= 10 || (Array.isArray(state.slots) && state.slots.some((sl) => Number(sl.slotNumber) === Number(s.slot) && !isNanoSlotObj(sl) && String(sl.status || '').toUpperCase() === 'ACTIVE')));
      if (!shown.length) {
        bar.innerHTML = '<span style="font-size:11px;color:var(--text-muted);">No cookie traffic in last 1h</span>';
        return;
      }
      bar.innerHTML = shown.map((s) => {
        const num = Number(s.slot);
        const pulls = Number(s.pulls1h || 0);
        const users = Number(s.uniqueUsers1h || 0);
        const active = repSlotFilterNum === num;
        const hot = pulls >= 30;
        const bg = active
          ? 'background:#4f46e5;border-color:#818cf8;color:#fff;'
          : (hot ? 'background:rgba(244,63,94,0.16);border-color:rgba(244,63,94,0.5);color:#fda4af;'
            : (pulls > 0 ? 'background:rgba(56,189,248,0.12);border-color:rgba(56,189,248,0.35);color:#bae6fd;'
              : 'background:rgba(255,255,255,0.03);border-color:var(--border);color:var(--text-muted);'));
        return '<button type="button" data-slot-filter="' + num + '" style="cursor:pointer;border:1px solid;border-radius:7px;padding:3px 8px;font-family:var(--font-mono);font-size:11px;font-weight:700;' + bg + '" title="Click to filter users touching Server #' + num + '">S' + num + (pulls > 0 ? (' · ' + pulls + ' (' + users + 'u)') : '') + '</button>';
      }).join('');
    }

    function renderRepCctvFeed() {
      const body = $('repCctvFeedBody');
      const data = state.reportsData;
      if (!body || !data) return;
      const allEv = Array.isArray(data.liveCctvEvents) ? data.liveCctvEvents : [];
      const pills = $('repCctvFilterPills');
      if (pills) {
        pills.querySelectorAll('button[data-cctv-filter]').forEach((b) => {
          const active = b.dataset.cctvFilter === repCctvFilterMode;
          b.classList.toggle('btn-primary', active);
          b.classList.toggle('btn-ghost', !active);
        });
      }
      const list = allEv.filter((ev) => {
        if (repCctvFilterMode !== 'all' && ev.type !== repCctvFilterMode) return false;
        if (repSlotFilterNum > 0 && Number(ev.slotNumber || 0) !== repSlotFilterNum) return false;
        return true;
      });
      if (!list.length) {
        body.innerHTML = '<div class="empty-state" style="padding:26px;">No live CCTV events match this filter yet — new cookie pulls, logins &amp; credit generations appear here in real time.</div>';
        return;
      }
      const badgeCls = (tp) => {
        if (tp === 'SHADOW_REGRAB' || tp === 'SUSPENDED' || tp === 'UNOFFICIAL_EXT') return 'badge-rose';
        if (tp === 'COOKIE_PULL' || tp === 'FORCE_LOGOUT') return 'badge-amber';
        if (tp === 'CREDITS_USED' || tp === 'UNSUSPENDED') return 'badge-emerald';
        return 'badge-blue';
      };
      body.innerHTML = list.map((ev) => {
        const tsStr = ev.createdAt ? new Date(ev.createdAt * 1000).toTimeString().slice(0, 8) : '--:--:--';
        return (
          '<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 12px;border-bottom:1px solid rgba(148,163,184,0.1);font-size:12px;">' +
            '<div style="display:flex;align-items:center;gap:8px;min-width:0;flex:1;flex-wrap:wrap;">' +
              '<span style="font-family:var(--font-mono);font-size:11px;color:var(--text-muted);min-width:60px;">' + esc(tsStr) + '</span>' +
              '<span class="badge ' + badgeCls(ev.type) + '" style="font-size:10px;min-width:96px;justify-content:center;">' + esc(ev.type) + '</span>' +
              '<strong style="color:#f8fafc;">' + esc(ev.email) + '</strong>' +
              '<span style="color:#cbd5e1;">' + esc(ev.detail) + '</span>' +
            '</div>' +
            '<div style="display:flex;align-items:center;gap:6px;white-space:nowrap;">' +
              '<span style="font-family:var(--font-mono);font-size:11px;color:var(--text-muted);">' + (ev.ip ? (formatCountryBadgeHtml(ev.country, false) + esc(ev.ip)) : '') + ' · ' + formatAgoSec(ev.agoSec) + '</span>' +
              '<button type="button" class="btn btn-ghost btn-xs" data-rep-act="inspect" data-uid="' + ev.userId + '" style="border-color:rgba(139,92,246,0.5);color:#ddd6fe;">Panel</button>' +
              '<button type="button" class="btn btn-ghost btn-xs" data-rep-act="logout" data-uid="' + ev.userId + '" data-email="' + esc(ev.email) + '" style="border-color:rgba(251,191,36,0.45);color:#fde68a;">Logout</button>' +
              (ev.isSuspended ? '' : '<button type="button" class="btn btn-danger btn-xs" data-rep-act="suspend" data-uid="' + ev.userId + '" data-email="' + esc(ev.email) + '">Suspend</button>') +
            '</div>' +
          '</div>'
        );
      }).join('');
    }

    function formatSuspendSnapshotHtml(snap) {
      if (!snap || typeof snap !== 'object') return '';
      const when = snap.suspendedAt ? new Date(snap.suspendedAt).toLocaleString() : '';
      const c1h = Number(snap.cookieFetches1h || 0);
      const c24h = Number(snap.cookieFetches24h || 0);
      const sl = Array.isArray(snap.slotsHit) ? snap.slotsHit : [];
      const slStr = sl.length ? ('#' + sl.join(', #')) : '0 slots';
      const ipStr = snap.lastIp || (Array.isArray(snap.ips) && snap.ips[0]) || '';
      return (
        '<div style="margin-top:5px;padding:5px 8px;border-radius:7px;background:rgba(244,63,94,0.12);border:1px solid rgba(244,63,94,0.35);font-size:11px;line-height:1.4;color:#fecdd3;">' +
          '<strong>Frozen at Suspend:</strong> ' + c1h + ' pulls/1h · ' + c24h + '/24h · ' + esc(slStr) +
          (ipStr ? (' · IP ' + esc(ipStr)) : '') +
          (when ? ('<div style="font-size:10px;color:#fda4af;opacity:0.85;">' + esc(when) + (snap.reason ? (' — ' + esc(snap.reason)) : '') + '</div>') : '') +
        '</div>'
      );
    }

    function formatForceLogoutTagHtml(row) {
      const fAt = Number(row.forcedLogoutAt || 0);
      if (!fAt) return '';
      const nowSec = Math.floor(Date.now() / 1000);
      if ((nowSec - fAt) > 86400) return '';
      if (row.reloggedAfterLogout) {
        const diffSec = Math.max(1, Number(row.lastLoginTs || nowSec) - fAt);
        const diffStr = diffSec < 60 ? (diffSec + 's') : (diffSec < 3600 ? (Math.round(diffSec / 60) + 'm') : (Math.round(diffSec / 3600) + 'h'));
        return '<div style="margin-top:4px;"><span class="badge" style="background:rgba(168,85,247,0.22);border:1px solid rgba(192,132,252,0.55);color:#e9d5ff;font-size:10px;font-weight:800;">RE-LOGGED IN (+' + diffStr + ' after logout)</span></div>';
      }
      if (row.waitingAfterLogout) {
        const agoSec = Math.max(1, nowSec - fAt);
        return '<div style="margin-top:4px;"><span class="badge badge-amber" style="font-size:10px;font-weight:700;">Force Logged Out (' + formatAgoSec(agoSec) + ') · Waiting</span></div>';
      }
      return '';
    }

    function formatCountryBadgeHtml(country, showIsp) {
      const c = (country && typeof country === 'object') ? country : {};
      const flag = c.flag || '🌐';
      const sh = c.short && c.short !== '—' ? c.short : (c.code || '—');
      const name = c.name || sh;
      const isp = String(c.isp || '').trim();
      const isVps = Boolean(c.isHosting);
      const isProxy = Boolean(c.isProxy);
      let html = sh === '—'
        ? '<span class="badge badge-muted" style="font-size:10px;padding:1px 6px;margin-right:4px;" title="Unknown country">🌐 —</span>'
        : '<span class="badge" style="background:rgba(148,163,184,0.14);border:1px solid rgba(148,163,184,0.28);color:#f1f5f9;font-size:10.5px;font-weight:800;padding:1px 6px;margin-right:4px;" title="' + esc(name + (isp ? (' · ' + isp) : '')) + '">' + esc(flag) + ' ' + esc(sh) + '</span>';
      if (isVps) {
        html += '<span class="badge badge-rose" style="font-size:9.5px;padding:1px 5px;margin-right:4px;font-weight:800;" title="Datacenter / VPS / RDP IP">VPS</span>';
      } else if (isProxy) {
        html += '<span class="badge badge-amber" style="font-size:9.5px;padding:1px 5px;margin-right:4px;font-weight:800;" title="Proxy / VPN IP">PROXY</span>';
      }
      if (showIsp && isp && isp !== 'Localhost') {
        html += '<div style="font-size:10px;color:var(--text-muted);margin-top:2px;max-width:190px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="' + esc(isp) + '">' + esc(isp) + '</div>';
      }
      return html;
    }

    function formatCreditsCellHtml(row) {
      const crToday = Number(row.creditsUsedToday ?? row.suspensionSnapshot?.creditsUsedToday ?? 0);
      const crEver = Number(row.creditsSpentEver || 0);
      const crRem = Number(row.creditsRemaining || 0);
      const hasPulls = Number(row.cookieFetches1h || 0) >= 10 || Number(row.cookieFetches24h || 0) >= 20;
      const isZeroAlert = Boolean(row.isZeroCreditPuller) || (crToday <= 0 && hasPulls);
      if (crToday > 0) {
        return (
          '<div style="font-family:var(--font-mono);font-weight:800;color:#34d399;font-size:13px;">' + crToday.toLocaleString() + ' cr</div>' +
          '<div style="font-size:10.5px;color:var(--text-muted);">Left: ' + crRem.toLocaleString() + '</div>'
        );
      }
      if (isZeroAlert) {
        return (
          '<span class="badge badge-rose" style="font-weight:800;font-size:11px;">0 cr used</span>' +
          '<div style="font-size:10.5px;color:#fda4af;margin-top:2px;">' + (crEver <= 0 ? 'Never generated!' : ('Total spent: ' + crEver.toLocaleString())) + '</div>'
        );
      }
      return (
        '<div style="font-family:var(--font-mono);font-weight:700;color:var(--text-muted);font-size:12px;">0 cr today</div>' +
        '<div style="font-size:10.5px;color:var(--text-muted);">' + (crRem > 0 ? ('Left: ' + crRem.toLocaleString()) : '—') + '</div>'
      );
    }

    function formatClientBadgeHtml(row) {
      const ct = String(row.clientType || row.suspensionSnapshot?.clientType || '').toLowerCase();
      const dv = String(row.desktopVersion || row.suspensionSnapshot?.desktopVersion || '').trim();
      const ev = String(row.extVersion || row.suspensionSnapshot?.extVersion || '').trim();
      const dp = String(row.devicePlatform || '').trim();
      const isMob = Boolean(row.isMobile) || /mobile|android|iphone|ipad/i.test(dp);
      const devBadge = dp
        ? (isMob
          ? ' <span class="badge badge-amber" style="font-size:10px;margin-top:3px;" title="' + esc(dp) + '">&#128241; ' + esc(dp) + '</span>'
          : ' <span class="badge badge-muted" style="font-size:10px;margin-top:3px;" title="' + esc(dp) + '">&#128187; ' + esc(dp) + '</span>')
        : '';
      if (ct === 'android') {
        const aVer = dv || '2.0';
        const latestMob = String(state.reportsData?.latestMobileAppVersion || '2.7').replace(/^v/i, '');
        const isOutdatedMob = parseFloat(aVer) < (parseFloat(latestMob) - 0.001);
        return '<span class="badge ' + (isOutdatedMob ? 'badge-amber' : 'badge-emerald') + '" style="font-size:10px;margin-top:3px;" title="PakFlow Native Android App' + (isOutdatedMob ? (' (Update available: v' + esc(latestMob) + ')') : ' (Latest)') + '">&#128241; Android App v' + esc(aVer) + (isOutdatedMob ? ' (Old)' : '') + '</span>';
      }
      if (ct === 'desktop' && dv && dv !== '1.0') {
        return '<span class="badge" style="background:rgba(168,85,247,0.18);color:#d8b4fe;border:1px solid rgba(168,85,247,0.45);font-size:10px;margin-top:3px;">Desktop v' + esc(dv) + '</span>' + devBadge;
      }
      if (ev) {
        const maxOfficial = parseFloat(state.reportsData?.officialExtVersion || '2.0') || 2.0;
        const evNum = parseFloat(ev);
        const isBad = ev === '1.5' || ev === '1.6' || (Number.isFinite(evNum) && evNum > maxOfficial + 0.001);
        return '<span class="badge ' + (isBad ? 'badge-rose' : 'badge-blue') + '" style="font-size:10px;margin-top:3px;">Ext v' + esc(ev) + '</span>' + devBadge;
      }
      const pulls = Number(row.cookieFetches24h || row.cookieFetches1h || row.suspensionSnapshot?.cookieFetches24h || 0);
      if (pulls > 0) {
        return '<span class="badge badge-rose" style="font-size:10px;margin-top:3px;" title="Pulled cookies directly without Chrome Extension connected!">NO EXT (API)</span>' + devBadge;
      }
      return '<span class="badge badge-muted" style="font-size:10px;margin-top:3px;" title="Web portal login only — extension not installed or not connected yet (0 cookie pulls)">Web Portal (No Ext)</span>' + devBadge;
    }

    function renderRepHarvestersTable() {
      const data = state.reportsData;
      const harvBody = $('repHarvestersBody');
      if (!data || !harvBody) return;
      const allSuspects = Array.isArray(data.activeSuspects)
        ? data.activeSuspects
        : (Array.isArray(data.harvesterSuspects) ? data.harvesterSuspects.filter((x) => !x.isSuspended && String(x.status || '').toLowerCase() !== 'suspended') : []);

      let cThreats = 0, cTamper = 0, cWatch = 0;
      allSuspects.forEach((s) => {
        if (s.isTamperModder) cTamper++;
        if (s.verdict === 'THIEF' || s.verdict === 'BOT') cThreats++;
        else cWatch++;
      });

      const pillsWrap = $('repHarvFilterPills');
      if (pillsWrap) {
        pillsWrap.querySelectorAll('button[data-harv-filter]').forEach((b) => {
          const f = b.dataset.harvFilter;
          const active = f === repHarvFilterMode;
          b.classList.toggle('btn-primary', active);
          b.classList.toggle('btn-ghost', !active);
          if (f === 'all') b.textContent = 'All (' + allSuspects.length + ')';
          else if (f === 'threats') b.textContent = 'Confirmed Thieves (' + cThreats + ')';
          else if (f === 'tamper') b.textContent = 'Modders & Scripts (' + cTamper + ')';
          else if (f === 'watch') b.textContent = 'Watchlist (' + cWatch + ')';
        });
      }

      const q = ($('repHarvSearchInput')?.value || '').trim().toLowerCase();
      let list = allSuspects.filter((s) => {
        if (repHarvFilterMode === 'tamper' && !s.isTamperModder) return false;
        if (repHarvFilterMode === 'threats' && !(s.verdict === 'THIEF' || s.verdict === 'BOT')) return false;
        if (repHarvFilterMode === 'watch' && (s.verdict === 'THIEF' || s.verdict === 'BOT')) return false;
        if (!q) return true;
        const cStr = (s.country?.short || '') + ' ' + (s.country?.name || '');
        const hay = ((s.email || '') + ' ' + (s.resellerName || '') + ' ' + (s.ips || []).join(' ') + ' ' + cStr + ' ' + (s.verdictLabel || '') + ' ' + (s.verdictReason || '')).toLowerCase();
        return hay.includes(q);
      });

      // Priority Sort: Confirmed Modders/Tamper -> Confirmed Thieves (0,0 credits first) -> Watchlist -> Others
      const prioRank = (x) => {
        if (x.isTamperModder) return 5;
        const isConf = (x.verdict === 'THIEF' || x.verdict === 'BOT');
        const isZeroZero = (Number(x.creditsUsedToday || 0) <= 0 && Number(x.creditsSpentEver || 0) <= 0);
        const hasPulls = (Number(x.cookieFetches24h || 0) > 0 || Number(x.cookieFetches1h || 0) > 0);
        if (isConf && isZeroZero) return 4;
        if (isConf) return 3;
        if (isZeroZero && hasPulls) return 2;
        return 1;
      };
      list = list.slice().sort((a, b) => {
        const pa = prioRank(a), pb = prioRank(b);
        if (pb !== pa) return pb - pa;
        const p24a = Number(a.cookieFetches24h || 0), p24b = Number(b.cookieFetches24h || 0);
        if (p24b !== p24a) return p24b - p24a;
        const p1a = Number(a.cookieFetches1h || 0), p1b = Number(b.cookieFetches1h || 0);
        if (p1b !== p1a) return p1b - p1a;
        return Number(b.riskScore || 0) - Number(a.riskScore || 0);
      });

      if (!list.length) {
        harvBody.innerHTML = '<tr><td colspan="6" class="empty-state" style="color:#34d399;padding:24px;">All clear! No confirmed thieves or suspicious accounts right now.</td></tr>';
        return;
      }

      harvBody.innerHTML = list.map((s) => {
        const isRed = s.verdict === 'THIEF' || s.verdict === 'BOT';
        const vCls = isRed ? 'badge-rose' : 'badge-amber';
        const rowBg = isRed
          ? 'background:rgba(239,68,68,0.07);border-left:3px solid #ef4444;'
          : 'background:rgba(245,158,11,0.04);border-left:3px solid #f59e0b;';
        const slotsArr = Array.isArray(s.slotsHit) ? s.slotsHit : [];
        const p1 = Number(s.cookieFetches1h || 0);
        const p24 = Number(s.cookieFetches24h || 0);
        const crEver = Number(s.creditsSpentEver || 0);
        const crToday = Number(s.creditsUsedToday || 0);
        const checkedAttr = repSelectedUserIds.has(Number(s.userId)) ? ' checked' : '';
        return (
          '<tr style="' + rowBg + '">' +
            '<td><input type="checkbox" class="rep-row-chk" data-uid="' + s.userId + '"' + checkedAttr + ' style="accent-color:#8b5cf6;cursor:pointer;" /></td>' +
            '<td><div class="user-cell-name">' + esc(s.email || ('User #' + s.userId)) + '</div><div class="user-cell-email">' + esc(s.resellerName || 'Direct / Admin') + ' · ' + esc(String(s.plan || '').toUpperCase()) + '</div></td>' +
            '<td style="font-family:var(--font-mono);font-size:11.5px;"><div>' + formatCountryBadgeHtml(s.country, false) + esc((s.ips || [])[0] || '—') + (s.ipCount > 1 ? (' <span style="color:#fbbf24;">+' + (s.ipCount - 1) + '</span>') : '') + '</div>' + formatClientBadgeHtml(s) + '</td>' +
            '<td><span class="badge ' + vCls + '" style="font-weight:800;">' + esc(s.verdictLabel || (isRed ? 'THIEF' : 'WATCH')) + '</span>' + formatForceLogoutTagHtml(s) + formatUserCooldownBadgeHtml(s) + '<div style="font-size:11.5px;color:#cbd5e1;margin-top:4px;max-width:260px;line-height:1.35;">' + esc(s.verdictReason || '') + '</div></td>' +
            '<td style="font-family:var(--font-mono);font-size:12px;">' +
              '<strong style="color:' + (p1 >= 20 ? '#f87171' : '#fff') + ';">' + p1.toLocaleString() + '/1h</strong> · <span style="color:var(--text-muted);">' + p24.toLocaleString() + '/24h</span> · ' + slotsArr.length + ' srv' +
              '<div style="font-size:11px;margin-top:2px;color:' + (crEver <= 0 ? '#fda4af' : '#34d399') + ';">Credits: ' + crToday.toLocaleString() + ' today (' + crEver.toLocaleString() + ' ever)</div>' +
            '</td>' +
            '<td><div class="actions-cell">' +
              '<button type="button" class="btn btn-ghost btn-xs" data-rep-act="inspect" data-uid="' + s.userId + '" style="border-color:rgba(139,92,246,0.55);color:#ddd6fe;">Panel</button>' +
              '<button type="button" class="btn btn-ghost btn-xs" data-rep-act="logout" data-uid="' + s.userId + '" data-email="' + esc(s.email) + '" style="border-color:rgba(251,191,36,0.5);color:#fde68a;">Logout</button>' +
              '<button type="button" class="btn btn-danger btn-xs" data-rep-act="suspend" data-uid="' + s.userId + '" data-email="' + esc(s.email) + '">Suspend</button>' +
            '</div></td>' +
          '</tr>'
        );
      }).join('');
    }

    function renderRepSuspendedTable() {
      const data = state.reportsData;
      const body = $('repSuspendedBody');
      if (!data || !body) return;
      const allSusp = Array.isArray(data.suspendedHistory) ? data.suspendedHistory : [];
      const q = ($('repSuspSearchInput')?.value || '').trim().toLowerCase();
      const list = allSusp.filter((s) => {
        if (!q) return true;
        const hay = ((s.email || '') + ' ' + (s.resellerName || '') + ' ' + (s.ips || []).join(' ') + ' ' + (s.country?.short || '') + ' ' + (s.suspensionSnapshot?.reason || '')).toLowerCase();
        return hay.includes(q);
      });
      if (!list.length) {
        body.innerHTML = '<tr><td colspan="5" class="empty-state">No suspended accounts found.</td></tr>';
        return;
      }
      body.innerHTML = list.map((s) => {
        const snap = s.suspensionSnapshot || null;
        const p1 = Number(snap?.cookieFetches1h ?? s.cookieFetches1h ?? 0);
        const p24 = Number(snap?.cookieFetches24h ?? s.cookieFetches24h ?? 0);
        const slotsArr = Array.isArray(snap?.slotsHit) && snap.slotsHit.length ? snap.slotsHit : (Array.isArray(s.slotsHit) ? s.slotsHit : []);
        const slotsStr = slotsArr.length ? ('#' + slotsArr.join(', #')) : '—';
        const ipMain = (s.ips && s.ips[0]) || snap?.lastIp || '—';
        return (
          '<tr style="background:rgba(244,63,94,0.08);border-left:3px solid #f43f5e;">' +
            '<td><div class="user-cell-name">' + esc(s.email || ('User #' + s.userId)) + '</div><div class="user-cell-email">' + esc(s.resellerName || 'Direct / Admin') + ' · ' + esc(String(s.plan || '').toUpperCase()) + ' · <strong style="color:#fb7185;">SUSPENDED BY ADMIN</strong></div></td>' +
            '<td>' + (snap ? formatSuspendSnapshotHtml(snap) : '<span class="badge badge-rose">Suspended</span><div style="font-size:11px;color:var(--text-muted);margin-top:3px;">' + esc(s.verdictReason || 'Suspended by Admin') + '</div>') + '</td>' +
            '<td style="font-family:var(--font-mono);font-size:11.5px;"><div>' + formatCountryBadgeHtml(s.country, false) + esc(ipMain) + '</div>' + formatClientBadgeHtml(s) + '</td>' +
            '<td style="font-family:var(--font-mono);font-size:12px;"><strong style="color:#fda4af;">' + p1.toLocaleString() + '/1h</strong> · <span style="color:#fbbf24;">' + p24.toLocaleString() + '/24h</span><div style="font-size:10.5px;color:var(--text-muted);margin-top:2px;">' + slotsArr.length + ' srv (' + esc(slotsStr) + ')</div></td>' +
            '<td><div class="actions-cell">' +
              '<button type="button" class="btn btn-ghost btn-xs" data-rep-act="inspect" data-uid="' + s.userId + '" style="border-color:rgba(139,92,246,0.55);color:#ddd6fe;">Open Panel</button>' +
              '<button type="button" class="btn btn-primary btn-xs" data-rep-act="unsuspend" data-uid="' + s.userId + '" data-email="' + esc(s.email) + '">Unsuspend</button>' +
            '</div></td>' +
          '</tr>'
        );
      }).join('');
    }

    function renderRepLiveUsersTable() {
      const data = state.reportsData;
      const body = $('repLiveUsersBody');
      if (!data || !body) return;
      const allLive = Array.isArray(data.liveOnlineUsers)
        ? data.liveOnlineUsers
        : (Array.isArray(data.liveActiveUsers) ? data.liveActiveUsers.filter((x) => !x.isSuspended && String(x.status || '').toLowerCase() !== 'suspended') : []);

      let cLoggedOut = 0, cDesktop = 0, cAndroid = 0, cExt = 0, cMobile = 0, cPc = 0, cCooldown = 0;
      allLive.forEach((u) => {
        const isAnd = String(u.clientType || '') === 'android';
        const isDesk = !isAnd && String(u.clientType || '') === 'desktop' && Boolean(u.desktopVersion) && u.desktopVersion !== '1.0';
        const isExtension = !isAnd && !isDesk && (String(u.clientType || '') === 'extension' || Boolean(u.extVersion));
        const isMob = isAnd || Boolean(u.isMobile) || /mobile|android|iphone|ipad/i.test(String(u.devicePlatform || ''));
        if (u.reloggedAfterLogout || u.waitingAfterLogout) cLoggedOut++;
        if (u.cooldownActive || Number(u.cooldownRemainingSec || 0) > 0) cCooldown++;
        if (isDesk) cDesktop++;
        if (isAnd) cAndroid++;
        if (isExtension) cExt++;
        if (isMob) cMobile++;
        else if (u.devicePlatform) cPc++;
      });
      const pillsWrap = $('repLiveFilterPills');
      if (pillsWrap) {
        pillsWrap.querySelectorAll('button[data-live-filter]').forEach((b) => {
          const f = b.dataset.liveFilter;
          const active = f === repLiveFilterMode;
          b.classList.toggle('btn-primary', active);
          b.classList.toggle('btn-ghost', !active);
          if (f === 'all') b.textContent = 'All (' + allLive.length + ')';
          else if (f === 'pc') b.textContent = 'PC (' + cPc + ')';
          else if (f === 'mobile') b.textContent = 'Mobile (' + cMobile + ')';
          else if (f === 'desktop') b.textContent = 'Desktop App (' + cDesktop + ')';
          else if (f === 'android') b.textContent = 'Android App (' + cAndroid + ')';
          else if (f === 'extension') b.textContent = 'Chrome Ext (' + cExt + ')';
          else if (f === 'logged_out') b.textContent = 'Re-Logged In (' + cLoggedOut + ')';
          else if (f === 'cooldown') b.textContent = 'On Cooldown (' + cCooldown + ')';
        });
      }

      const q = ($('repLiveSearchInput')?.value || '').trim().toLowerCase();
      let list = allLive.filter((u) => {
        const isAnd = String(u.clientType || '') === 'android';
        const isDesk = !isAnd && String(u.clientType || '') === 'desktop' && Boolean(u.desktopVersion) && u.desktopVersion !== '1.0';
        const isExtension = !isAnd && !isDesk && (String(u.clientType || '') === 'extension' || Boolean(u.extVersion));
        const isMob = isAnd || Boolean(u.isMobile) || /mobile|android|iphone|ipad/i.test(String(u.devicePlatform || ''));
        if (repLiveFilterMode === 'mobile' && !isMob) return false;
        if (repLiveFilterMode === 'pc' && (isMob || !u.devicePlatform)) return false;
        if (repLiveFilterMode === 'desktop' && !isDesk) return false;
        if (repLiveFilterMode === 'android' && !isAnd) return false;
        if (repLiveFilterMode === 'extension' && !isExtension) return false;
        if (repLiveFilterMode === 'logged_out' && !(u.reloggedAfterLogout || u.waitingAfterLogout)) return false;
        if (repLiveFilterMode === 'cooldown' && !(u.cooldownActive || Number(u.cooldownRemainingSec || 0) > 0)) return false;
        if (!q) return true;
        const cStr = (u.country?.short || '') + ' ' + (u.country?.name || '') + ' ' + (u.devicePlatform || '');
        return ((u.email || '') + ' ' + (u.ip || '') + ' ' + cStr + ' ' + (u.resellerName || '') + ' ' + (u.plan || '') + ' ' + (u.clientType || '')).toLowerCase().includes(q);
      });

      const sortBy = $('repLiveSortSelect')?.value || 'latest';
      const vRank = { THIEF: 4, BOT: 3, SUSPICIOUS: 2, NORMAL: 1 };
      list = list.slice().sort((a, b) => {
        if (sortBy === 'threats') {
          const ra = vRank[a.verdict || 'NORMAL'] || 1;
          const rb = vRank[b.verdict || 'NORMAL'] || 1;
          if (rb !== ra) return rb - ra;
          return Number(b.cookieFetches1h || 0) - Number(a.cookieFetches1h || 0);
        }
        if (sortBy === 'pulls1h') return Number(b.cookieFetches1h || 0) - Number(a.cookieFetches1h || 0);
        if (sortBy === 'pulls24h') return Number(b.cookieFetches24h || 0) - Number(a.cookieFetches24h || 0);
        return (b.lastSeenAt || 0) - (a.lastSeenAt || 0);
      });

      if (!list.length) {
        body.innerHTML = '<tr><td colspan="6" class="empty-state">No active live users match this filter right now.</td></tr>';
        return;
      }
      body.innerHTML = list.map((u) => {
        const isThreat = u.verdict === 'THIEF' || u.verdict === 'BOT';
        const isWatch = u.verdict === 'SUSPICIOUS';
        const vCls = isThreat ? 'badge-rose' : (isWatch ? 'badge-amber' : 'badge-emerald');
        const vTxt = isThreat ? (u.verdictLabel || 'THIEF') : (isWatch ? 'Watch' : 'Normal');
        const rowStyle = isThreat ? 'background:rgba(239,68,68,0.07);border-left:3px solid #ef4444;' : (isWatch ? 'background:rgba(245,158,11,0.04);' : '');
        const slotsArr = Array.isArray(u.slotsHit) ? u.slotsHit : [];
        const p1 = Number(u.cookieFetches1h || 0);
        const p24 = Number(u.cookieFetches24h || 0);
        const crToday = Number(u.creditsUsedToday || 0);
        const checkedAttr = repSelectedUserIds.has(Number(u.userId)) ? ' checked' : '';
        return (
          '<tr style="' + rowStyle + '">' +
            '<td><input type="checkbox" class="rep-row-chk" data-uid="' + u.userId + '"' + checkedAttr + ' style="accent-color:#8b5cf6;cursor:pointer;" /></td>' +
            '<td><div class="user-cell-name">' + esc(u.email || ('User #' + u.userId)) + '</div><div class="user-cell-email">' + esc(u.resellerName || 'Direct / Admin') + ' · ' + esc(String(u.plan || '').toUpperCase()) + (u.maxDevices > 1 ? (' · ' + u.maxDevices + ' Dev') : '') + '</div></td>' +
            '<td style="font-family:var(--font-mono);font-size:12px;"><div>' + formatCountryBadgeHtml(u.country, false) + '<span>' + esc(u.ip) + '</span></div>' + formatClientBadgeHtml(u) + '</td>' +
            '<td style="font-family:var(--font-mono);font-size:12px;">' +
              '<strong style="color:' + (p1 >= 30 ? '#f87171' : 'var(--text-primary)') + ';">' + p1.toLocaleString() + '/1h</strong> · <span style="color:var(--text-muted);">' + p24.toLocaleString() + '/24h · ' + slotsArr.length + ' srv</span>' +
              '<div style="font-size:11px;margin-top:2px;color:' + (crToday > 0 ? '#34d399' : 'var(--text-muted)') + ';">Credits today: ' + crToday.toLocaleString() + '</div>' +
            '</td>' +
            '<td><span class="badge ' + vCls + '" style="font-weight:800;">' + esc(vTxt) + '</span>' + formatForceLogoutTagHtml(u) + formatUserCooldownBadgeHtml(u) + '<div style="font-family:var(--font-mono);font-size:11px;color:#34d399;margin-top:3px;">' + formatAgoSec(u.lastSeenAgoSec) + '</div></td>' +
            '<td><div class="actions-cell">' +
              '<button type="button" class="btn btn-ghost btn-xs" data-rep-act="inspect" data-uid="' + u.userId + '" style="border-color:rgba(139,92,246,0.55);color:#ddd6fe;">Panel</button>' +
              '<button type="button" class="btn btn-ghost btn-xs" data-rep-act="logout" data-uid="' + u.userId + '" data-email="' + esc(u.email) + '" style="border-color:rgba(251,191,36,0.5);color:#fde68a;">Logout</button>' +
              '<button type="button" class="btn ' + (isThreat ? 'btn-danger' : 'btn-ghost') + ' btn-xs" data-rep-act="suspend" data-uid="' + u.userId + '" data-email="' + esc(u.email) + '">Suspend</button>' +
            '</div></td>' +
          '</tr>'
        );
      }).join('');
    }

    function formatCooldownShort(sec) {
      const s = Math.max(0, Math.floor(Number(sec || 0)));
      if (s <= 0) return '0s';
      const d = Math.floor(s / 86400);
      const h = Math.floor((s % 86400) / 3600);
      const m = Math.floor((s % 3600) / 60);
      const r = s % 60;
      if (d > 0) return d + 'd ' + h + 'h';
      if (h > 0) return m > 0 ? (h + 'h ' + m + 'm') : (h + 'h');
      if (m > 0) return m + 'm ' + r + 's';
      return r + 's';
    }

    function formatUserCooldownBadgeHtml(u) {
      if (!u) return '';
      const untilTs = Number(u.cooldownUntilTs || 0);
      const remSec = untilTs > 0 ? Math.max(0, untilTs - Math.floor(Date.now() / 1000)) : Number(u.cooldownRemainingSec || 0);
      if (remSec <= 0) return '';
      const uid = Number(u.userId || u.id || 0);
      const email = esc(u.email || ('User #' + uid));
      const reasonTip = u.cooldownReason ? (' title="' + esc(u.cooldownReason) + '"') : '';
      return (
        '<div style="display:flex;align-items:center;gap:4px;margin-top:4px;flex-wrap:wrap;"' + reasonTip + '>' +
          '<span class="badge badge-amber" style="font-size:10px;font-weight:800;border-color:rgba(245,158,11,0.65);color:#fde68a;">⏳ Cooldown: ' + formatCooldownShort(remSec) + '</span>' +
          '<button type="button" class="btn btn-ghost btn-xs" data-rep-act="clear-cooldown" data-uid="' + uid + '" data-email="' + email + '" style="padding:1px 6px;font-size:10px;border-color:rgba(52,211,153,0.55);color:#6ee7b7;" title="End Cooldown Now">End</button>' +
        '</div>'
      );
    }

    let ucdTargetUserIds = [];
    let ucdTargetLabel = '';
    let ucdFromGhostModal = false;
    function openUserCooldownModal(userIds, label, fromGhost = false) {
      const ids = Array.isArray(userIds) ? userIds.map((x) => Number(x)).filter((x) => x > 0) : [];
      if (!ids.length) return showToast('Select at least 1 user first.', true);
      ucdTargetUserIds = ids;
      ucdTargetLabel = label || (ids.length + ' selected user(s)');
      ucdFromGhostModal = Boolean(fromGhost);
      const modal = $('userCooldownModal');
      if (!modal) return;
      if ($('ucdModalTitle')) $('ucdModalTitle').textContent = 'Set Cooldown Period (' + ids.length + ' user' + (ids.length === 1 ? '' : 's') + ')';
      if ($('ucdModalSub')) $('ucdModalSub').textContent = 'Target: ' + ucdTargetLabel;
      if ($('ucdDurationSelect')) $('ucdDurationSelect').value = '15';
      if ($('ucdCustomMinInput')) { $('ucdCustomMinInput').classList.add('hidden'); $('ucdCustomMinInput').value = '20'; }
      if ($('ucdReasonInput')) $('ucdReasonInput').value = '';
      if ($('ucdForceLogoutChk')) $('ucdForceLogoutChk').checked = true;
      modal.classList.remove('hidden');
    }

    let activeGhostUserId = 0;
    async function openGhostUserPanel(userId) {
      const uid = Number(userId || 0);
      if (!uid) return;
      activeGhostUserId = uid;
      const modal = $('ghostUserPanelModal');
      if (!modal) return;
      modal.classList.remove('hidden');
      $('ghostModalTitle').textContent = 'Loading User #' + uid + '...';
      $('ghostModalSub').textContent = 'Ghost Admin Read-Only Inspector (Zero Logout · Zero IP Mix)';
      $('ghostModalBody').innerHTML = '<div class="empty-state" style="padding:36px;">Fetching Ghost User Panel &amp; Live Forensic Logs...</div>';
      $('ghostModalActions').innerHTML = '';
      try {
        const res = await api('/api/admin/reports/user-inspector/' + uid);
        const u = res.user || {};
        const t = res.telemetry || {};
        const ips = Array.isArray(res.ips) ? res.ips : [];
        const events = Array.isArray(res.events) ? res.events : [];
        const projs = Array.isArray(res.projects) ? res.projects : [];
        const devs = Array.isArray(u.activeDevices) ? u.activeDevices : [];
        const pctCr = u.creditsTotal > 0 ? Math.min(100, Math.round((u.credits / u.creditsTotal) * 100)) : 0;

        $('ghostModalTitle').textContent = (u.name || u.email || ('User #' + uid)) + ' · ' + String(u.plan || '').toUpperCase();
        $('ghostModalSub').textContent = (u.email || '') + ' · ' + (u.resellerName || 'Direct / Admin') + ' · ' + (u.isSuspended ? 'SUSPENDED BY ADMIN' : (u.daysRemaining + 'd remaining'));

        const ipsHtml = ips.length ? ips.map((x) =>
          '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px 10px;border-radius:8px;background:rgba(255,255,255,0.03);border:1px solid var(--border);margin-bottom:6px;font-size:11.5px;font-family:var(--font-mono);">' +
            '<div>' + formatCountryBadgeHtml(x.country, false) + '<strong>' + esc(x.ip) + '</strong>' + (x.country?.isp ? (' <span style="color:var(--text-muted);font-family:var(--font-sans);">(' + esc(x.country.isp) + ')</span>') : '') + '</div>' +
            '<div style="display:flex;align-items:center;gap:6px;">' + formatClientBadgeHtml(x) + '<span style="color:#fbbf24;">' + Number(x.cookieFetches1h || 0) + '/1h · ' + Number(x.cookieFetches24h || 0) + '/24h</span><span style="color:var(--text-muted);">' + formatAgoSec(x.lastSeenAgoSec) + '</span></div>' +
          '</div>'
        ).join('') : '<div style="font-size:12px;color:var(--text-muted);">No IP activity in last 48h.</div>';

        const evColor = (tp) => {
          if (tp === 'SHADOW_REGRAB' || tp === 'SUSPENDED') return 'badge-rose';
          if (tp === 'COOKIE_PULL' || tp === 'FORCE_LOGOUT') return 'badge-amber';
          if (tp === 'CREDITS_USED' || tp === 'UNSUSPENDED') return 'badge-emerald';
          return 'badge-blue';
        };
        const eventsHtml = events.length ? events.map((ev) =>
          '<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:6px 9px;border-bottom:1px dashed rgba(148,163,184,0.14);font-size:11.5px;">' +
            '<div style="display:flex;align-items:center;gap:7px;min-width:0;">' +
              '<span class="badge ' + evColor(ev.type) + '" style="font-size:9.5px;min-width:96px;justify-content:center;">' + esc(ev.type) + '</span>' +
              '<span style="color:#e2e8f0;word-break:break-word;">' + esc(ev.detail) + '</span>' +
            '</div>' +
            '<div style="font-family:var(--font-mono);font-size:10.5px;color:var(--text-muted);white-space:nowrap;">' +
              (ev.ip ? (formatCountryBadgeHtml(ev.country, false) + esc(ev.ip) + ' · ') : '') + formatAgoSec(ev.agoSec) +
            '</div>' +
          '</div>'
        ).join('') : '<div style="padding:18px;text-align:center;color:var(--text-muted);font-size:12px;">No recent forensic events recorded yet (new events appear live in real time).</div>';

        const projsHtml = projs.length ? projs.map((p) =>
          '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:5px 8px;border-radius:6px;background:rgba(255,255,255,0.025);margin-bottom:4px;font-size:11.5px;">' +
            '<span style="color:#e2e8f0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + esc(p.title || 'Project') + '</span>' +
            '<span style="font-size:10.5px;color:var(--text-muted);font-family:var(--font-mono);">' + (p.updatedAt ? esc(String(p.updatedAt).slice(0, 10)) : 'Saved') + '</span>' +
          '</div>'
        ).join('') : '<div style="font-size:11.5px;color:var(--text-muted);">0 Flow cloud projects saved.</div>';

        $('ghostModalBody').innerHTML =
          '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;margin-bottom:14px;">' +
            '<div style="padding:10px 12px;border-radius:10px;background:rgba(255,255,255,0.03);border:1px solid var(--border);">' +
              '<div style="font-size:10.5px;color:var(--text-muted);text-transform:uppercase;">Credits Remaining</div>' +
              '<div style="font-size:18px;font-weight:800;font-family:var(--font-mono);color:#34d399;margin-top:2px;">' + Number(u.credits || 0).toLocaleString() + '</div>' +
              '<div style="height:5px;border-radius:99px;background:rgba(255,255,255,0.08);margin:5px 0;"><div style="height:100%;border-radius:99px;background:#34d399;width:' + pctCr + '%;"></div></div>' +
              '<div style="font-size:10.5px;color:var(--text-muted);">Today: <strong style="color:' + (Number(t.creditsUsedToday || 0) > 0 ? '#34d399' : '#fb7185') + ';">' + Number(t.creditsUsedToday || 0).toLocaleString() + '</strong> · Ever: <strong>' + Number(u.creditsSpentEver || 0).toLocaleString() + '</strong></div>' +
            '</div>' +
            '<div style="padding:10px 12px;border-radius:10px;background:rgba(255,255,255,0.03);border:1px solid var(--border);">' +
              '<div style="font-size:10.5px;color:var(--text-muted);text-transform:uppercase;">Cookie Pulls</div>' +
              '<div style="font-size:18px;font-weight:800;font-family:var(--font-mono);color:#fbbf24;margin-top:2px;">' + Number(t.cookieFetches1h || 0) + '/1h · ' + Number(t.cookieFetches24h || 0) + '/24h</div>' +
              '<div style="font-size:10.5px;color:var(--text-muted);margin-top:4px;">5m: ' + Number(t.cookieFetches5m || 0) + ' · Fast(&lt;8s): ' + Number(t.rapidBurstHits || 0) + ' · Days: ' + Number(t.cookieDaysCount || 0) + '</div>' +
            '</div>' +
            '<div style="padding:10px 12px;border-radius:10px;background:rgba(255,255,255,0.03);border:1px solid var(--border);">' +
              '<div style="font-size:10.5px;color:var(--text-muted);text-transform:uppercase;">Stealth Fingerprint</div>' +
              '<div style="font-size:13px;font-weight:800;font-family:var(--font-mono);color:#e2e8f0;margin-top:4px;">304 Cache: ' + Number(t.etag304Hits || 0) + ' · Proj: ' + Number(t.projectsHits || 0) + '</div>' +
              '<div style="font-size:10.5px;color:' + ((t.shadowRegrabSlots || []).length >= 2 ? '#fb7185' : 'var(--text-muted)') + ';margin-top:4px;">Shadow Re-Grabs: ' + (t.shadowRegrabSlots || []).length + ' · Servers: ' + ((t.slotsHit24h || []).length ? ('#' + t.slotsHit24h.join(', #')) : 'None') + '</div>' +
            '</div>' +
            '<div style="padding:10px 12px;border-radius:10px;background:rgba(255,255,255,0.03);border:1px solid var(--border);">' +
              '<div style="font-size:10.5px;color:var(--text-muted);text-transform:uppercase;">Account &amp; Devices</div>' +
              '<div style="font-size:13px;font-weight:800;color:#fff;margin-top:4px;">' + devs.length + ' / ' + Number(u.maxDevices || 1) + ' Active Dev(s)</div>' +
              '<div style="font-size:10.5px;color:var(--text-muted);margin-top:4px;">' + (u.plainPasswordHint ? ('Pass: <code style="color:#c4b5fd;">' + esc(u.plainPasswordHint) + '</code>') : 'Pass: hashed') + ' · Logouts: ' + Number(u.forcedLogoutCount || 0) + '</div>' +
            '</div>' +
          '</div>' +
          (u.cooldownActive && Number(u.cooldownRemainingSec || 0) > 0
            ? '<div style="margin-bottom:12px;padding:10px 14px;border-radius:10px;background:rgba(245,158,11,0.13);border:1px solid rgba(245,158,11,0.5);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">' +
                '<div style="font-size:12px;color:#fde68a;"><strong>⏳ Personal Cooldown Active:</strong> ' + formatCooldownShort(u.cooldownRemainingSec) + ' remaining' + (u.cooldownReason ? (' <span style="color:#cbd5e1;">· ' + esc(u.cooldownReason) + '</span>') : '') + '</div>' +
                '<button type="button" class="btn btn-ghost btn-xs" id="ghostBannerEndCdBtn" style="border-color:rgba(52,211,153,0.65);color:#6ee7b7;font-weight:700;">End Cooldown Now</button>' +
              '</div>'
            : '') +
          (u.suspensionSnapshot ? formatSuspendSnapshotHtml(u.suspensionSnapshot) + '<div style="height:10px;"></div>' : '') +
          '<div style="display:grid;grid-template-columns:1.35fr 0.65fr;gap:12px;margin-bottom:14px;">' +
            '<div><div style="font-size:11px;font-weight:800;color:#cbd5e1;text-transform:uppercase;margin-bottom:6px;">IPs &amp; Network Fingerprint (Last 48h)</div>' + ipsHtml + '</div>' +
            '<div><div style="font-size:11px;font-weight:800;color:#cbd5e1;text-transform:uppercase;margin-bottom:6px;">User Cloud Projects (' + Number(res.projectsCount || 0) + ')</div>' + projsHtml + '</div>' +
          '</div>' +
          '<div>' +
            '<div style="font-size:11px;font-weight:800;color:#cbd5e1;text-transform:uppercase;margin-bottom:6px;">Live Forensic Activity Logs (Last 60 Events)</div>' +
            '<div style="max-height:240px;overflow-y:auto;border-radius:10px;background:#020617;border:1px solid var(--border);">' + eventsHtml + '</div>' +
          '</div>';

        $('ghostModalActions').innerHTML =
          '<button type="button" class="btn btn-ghost btn-xs" id="ghostActOpenUsers">Open in Users Tab</button>' +
          (u.cooldownActive && Number(u.cooldownRemainingSec || 0) > 0
            ? '<button type="button" class="btn btn-ghost btn-xs" id="ghostActEndCd" style="border-color:rgba(52,211,153,0.65);color:#6ee7b7;">End Cooldown</button>'
            : '') +
          '<button type="button" class="btn btn-ghost btn-xs" id="ghostActSetCd" style="border-color:rgba(245,158,11,0.7);background:rgba(245,158,11,0.12);color:#fcd34d;">Set Cooldown</button>' +
          '<button type="button" class="btn btn-ghost btn-xs" id="ghostActLogout" style="border-color:rgba(251,191,36,0.55);color:#fde68a;">Force Logout</button>' +
          (u.isSuspended
            ? '<button type="button" class="btn btn-primary btn-xs" id="ghostActUnsusp">Unsuspend User</button>'
            : '<button type="button" class="btn btn-danger btn-xs" id="ghostActSusp">Suspend User</button>');

        const handleGhostEndCooldown = async () => {
          try {
            const r = await api('/api/admin/reports/user-cooldown', {
              method: 'POST',
              body: JSON.stringify({ userIds: [uid], action: 'clear' }),
            });
            showToast(r.message || 'Cooldown ended');
            openGhostUserPanel(uid);
            loadReportsView(true);
          } catch (err) { showToast(err.message, true); }
        };
        if ($('ghostBannerEndCdBtn')) $('ghostBannerEndCdBtn').onclick = handleGhostEndCooldown;
        if ($('ghostActEndCd')) $('ghostActEndCd').onclick = handleGhostEndCooldown;
        if ($('ghostActSetCd')) $('ghostActSetCd').onclick = () => {
          openUserCooldownModal([uid], u.email || ('User #' + uid), true);
        };

        if ($('ghostActOpenUsers')) $('ghostActOpenUsers').onclick = () => {
          modal.classList.add('hidden');
          if ($('userSearchInput')) $('userSearchInput').value = u.email || '';
          setView('users');
          loadUsersPage(1);
        };
        if ($('ghostActLogout')) $('ghostActLogout').onclick = async () => {
          try {
            const r = await api('/api/admin/reports/force-logout', { method: 'POST', body: JSON.stringify({ userId: uid }) });
            showToast(r.message || 'Force logged out');
            openGhostUserPanel(uid);
            loadReportsView(true);
          } catch (err) { showToast(err.message, true); }
        };
        if ($('ghostActSusp')) $('ghostActSusp').onclick = async () => {
          if (!confirm('Suspend ' + (u.email || ('User #' + uid)) + '?')) return;
          try {
            const r = await api('/api/admin/reports/suspend-user', { method: 'POST', body: JSON.stringify({ userId: uid, action: 'suspend' }) });
            showToast(r.message || 'Suspended');
            openGhostUserPanel(uid);
            loadReportsView(true);
          } catch (err) { showToast(err.message, true); }
        };
        if ($('ghostActUnsusp')) $('ghostActUnsusp').onclick = async () => {
          try {
            const r = await api('/api/admin/reports/suspend-user', { method: 'POST', body: JSON.stringify({ userId: uid, action: 'unsuspend' }) });
            showToast(r.message || 'Unsuspended');
            openGhostUserPanel(uid);
            loadReportsView(true);
          } catch (err) { showToast(err.message, true); }
        };
      } catch (err) {
        $('ghostModalBody').innerHTML = '<div class="empty-state" style="color:#fb7185;">' + esc(err.message || 'Failed to load user panel') + '</div>';
      }
    }
    if ($('ghostCloseBtn')) $('ghostCloseBtn').addEventListener('click', () => $('ghostUserPanelModal')?.classList.add('hidden'));
    if ($('ghostRefreshBtn')) $('ghostRefreshBtn').addEventListener('click', () => { if (activeGhostUserId) openGhostUserPanel(activeGhostUserId); });
    if ($('ghostUserPanelModal')) {
      $('ghostUserPanelModal').addEventListener('click', (e) => {
        if (e.target === $('ghostUserPanelModal')) $('ghostUserPanelModal').classList.add('hidden');
      });
    }
    if ($('repSuspSearchInput')) $('repSuspSearchInput').addEventListener('input', renderRepSuspendedTable);

    if ($('repHarvFilterPills')) {
      $('repHarvFilterPills').addEventListener('click', (e) => {
        const b = e.target.closest('button[data-harv-filter]');
        if (!b) return;
        repHarvFilterMode = b.dataset.harvFilter || 'all';
        renderRepHarvestersTable();
      });
    }
    if ($('repHarvSortSelect')) $('repHarvSortSelect').addEventListener('change', renderRepHarvestersTable);
    if ($('repHarvMinPulls')) $('repHarvMinPulls').addEventListener('change', renderRepHarvestersTable);
    if ($('repHarvSearchInput')) $('repHarvSearchInput').addEventListener('input', renderRepHarvestersTable);

    if ($('repLiveFilterPills')) {
      $('repLiveFilterPills').addEventListener('click', (e) => {
        const b = e.target.closest('button[data-live-filter]');
        if (!b) return;
        repLiveFilterMode = b.dataset.liveFilter || 'all';
        renderRepLiveUsersTable();
      });
    }
    if ($('repLiveSortSelect')) $('repLiveSortSelect').addEventListener('change', renderRepLiveUsersTable);
    if ($('repLiveSourceFilter')) $('repLiveSourceFilter').addEventListener('change', renderRepLiveUsersTable);
    if ($('repLiveMinPulls')) $('repLiveMinPulls').addEventListener('change', renderRepLiveUsersTable);

    if ($('repRefreshBtn')) $('repRefreshBtn').addEventListener('click', () => loadReportsView(false));
    if ($('repWindowSelect')) $('repWindowSelect').addEventListener('change', () => loadReportsView(false));
    if ($('repDaysSelect')) $('repDaysSelect').addEventListener('change', () => loadReportsView(false));
    if ($('repLiveSearchInput')) $('repLiveSearchInput').addEventListener('input', renderRepLiveUsersTable);

    if ($('repSaveSecPolicyBtn')) {
      $('repSaveSecPolicyBtn').addEventListener('click', async () => {
        const btn = $('repSaveSecPolicyBtn');
        btn.disabled = true;
        try {
          const rawIds = ($('secAllowedExtIdsInput')?.value || '')
            .split(/[\s,;]+/)
            .map((x) => x.trim().toLowerCase())
            .filter((x) => /^[a-p]{32}$/.test(x));
          const enforceIds = Boolean($('secEnforceExtIdToggle')?.checked);
          if (enforceIds && rawIds.length === 0) {
            showToast('Please add at least one valid 32-character Chrome Extension ID before enabling Official Extension Lock.', true);
            btn.disabled = false;
            return;
          }
          const payload = {
            strictBearerCookieAuth: Boolean($('secStrictBearerToggle')?.checked),
            singleSlotInlineCookies: Boolean($('secSingleSlotInlineToggle')?.checked),
            blockBlankExtVersion: Boolean($('secBlockBlankExtToggle')?.checked),
            multiSlotScrapeGuard: $('secScrapeGuardMode')?.value || 'alert',
            maxSlotsPerHour: Math.max(2, Math.min(15, parseInt($('secMaxSlotsHr')?.value || '4', 10) || 4)),
            enforceOfficialExtIds: enforceIds,
            autoSuspendModders: Boolean($('secAutoSuspendModdersToggle')?.checked),
            allowedExtensionIds: Array.from(new Set(rawIds)),
            softUpdateBannerEnabled: Boolean($('secSoftBannerToggle')?.checked),
            softUpdateBannerVersion: ($('secSoftBannerVerInput')?.value || '2.0').trim(),
            softUpdateBannerUrl: ($('secSoftBannerUrlInput')?.value || '/downloads/latest').trim(),
            enforceNewExtProto: Boolean($('secEnforceNewProtoToggle')?.checked),
            disableAllExtensions: Boolean($('secDisableAllExtToggle')?.checked),
            allowMacExtensions: Boolean($('secAllowMacExtToggle')?.checked),
          };
          const res = await api('/api/admin/controls/access-policy', { method: 'PUT', body: JSON.stringify(payload) });
          showToast(res.message || 'Security policy saved!');
          await loadReportsView(true);
        } catch (err) {
          showToast(err.message || 'Failed to save policy', true);
        } finally {
          btn.disabled = false;
        }
      });
    }

    if ($('secDetectedExtIdsBox')) {
      $('secDetectedExtIdsBox').addEventListener('click', (e) => {
        const b = e.target.closest('button[data-add-ext-id]');
        if (!b) return;
        const idToAdd = String(b.dataset.addExtId || '').trim().toLowerCase();
        const inp = $('secAllowedExtIdsInput');
        if (!inp || !/^[a-p]{32}$/.test(idToAdd)) return;
        const cur = inp.value.split(/[\s,;]+/).map((x) => x.trim().toLowerCase()).filter((x) => /^[a-p]{32}$/.test(x));
        if (!cur.includes(idToAdd)) cur.push(idToAdd);
        inp.value = cur.join(', ');
        showToast('Added Extension ID to allowlist — click Save Security Policy to apply.');
      });
    }

    if ($('repMoreSwitchPills')) {
      $('repMoreSwitchPills').addEventListener('click', (e) => {
        const b = e.target.closest('button[data-more-pane]');
        if (!b) return;
        const target = b.dataset.morePane;
        $('repMoreSwitchPills').querySelectorAll('button[data-more-pane]').forEach((btn) => {
          const on = btn === b;
          btn.classList.toggle('btn-primary', on);
          btn.classList.toggle('btn-ghost', !on);
        });
        document.querySelectorAll('.repmore-pane').forEach((p) => {
          p.classList.toggle('hidden', p.id !== 'repmore-' + target);
        });
      });
    }

    if ($('repOpenMultiDevInUsersBtn')) {
      $('repOpenMultiDevInUsersBtn').addEventListener('click', () => {
        if ($('userSearchInput')) $('userSearchInput').value = '';
        if ($('userPlanFilter')) $('userPlanFilter').value = 'all';
        if ($('userStatusFilter')) $('userStatusFilter').value = 'all';
        if ($('userAddedByFilter')) $('userAddedByFilter').value = 'all';
        if ($('userDevicesFilter')) $('userDevicesFilter').value = 'multi';
        setView('users');
        loadUsersPage(1);
      });
    }

    if ($('repShiftUnauthorizedBtn')) {
      $('repShiftUnauthorizedBtn').addEventListener('click', async () => {
        try {
          const preview = await api('/api/admin/resellers/enforce-single-device', {
            method: 'POST',
            body: JSON.stringify({ scope: 'unauthorized', dryRun: true }),
          });
          const cnt = Number(preview.affectedCount || 0);
          if (cnt <= 0) return showToast('No unauthorized multi-device reseller users found.');
          if (!confirm('Shift ' + cnt + ' reseller user(s) to 1 Device? Past reseller billing stays unchanged; extra active sessions will be signed out.')) return;
          const res = await api('/api/admin/resellers/enforce-single-device', {
            method: 'POST',
            body: JSON.stringify({ scope: 'unauthorized', dryRun: false }),
          });
          showToast(res.message || ('Shifted ' + cnt + ' users to 1 Device'));
          await loadAll();
          await loadReportsView(true);
        } catch (err) { showToast(err.message, true); }
      });
    }

    if ($('view-reports')) {
      $('view-reports').addEventListener('click', async (e) => {
        const actBtn = e.target.closest('button[data-rep-act]');
        if (actBtn) {
          const act = actBtn.dataset.repAct;
          const uid = Number(actBtn.dataset.uid || 0);
          const email = actBtn.dataset.email || '';
          const ip = actBtn.dataset.ip || '';
          if (act === 'inspect') {
            openGhostUserPanel(uid);
          } else if (act === 'suspend' || act === 'unsuspend') {
            if (act === 'suspend' && !confirm('Suspend ' + email + ' and kick all active sessions immediately?')) return;
            actBtn.disabled = true;
            try {
              const res = await api('/api/admin/reports/suspend-user', { method: 'POST', body: JSON.stringify({ userId: uid, action: act }) });
              showToast(res.message || 'Updated');
              await loadReportsView(true);
            } catch (err) { showToast(err.message, true); }
            finally { actBtn.disabled = false; }
          } else if (act === 'logout') {
            actBtn.disabled = true;
            try {
              const res = await api('/api/admin/reports/force-logout', { method: 'POST', body: JSON.stringify({ userId: uid }) });
              showToast(res.message || 'Session kicked');
              await loadReportsView(true);
            } catch (err) { showToast(err.message, true); }
            finally { actBtn.disabled = false; }
          } else if (act === 'clear-cooldown') {
            actBtn.disabled = true;
            try {
              const res = await api('/api/admin/reports/user-cooldown', { method: 'POST', body: JSON.stringify({ userIds: [uid], action: 'clear' }) });
              showToast(res.message || ('Cooldown ended for ' + email));
              await loadReportsView(true);
            } catch (err) { showToast(err.message, true); }
            finally { actBtn.disabled = false; }
          } else if (act === 'suspend-ip') {
            const cnt = Number(actBtn.dataset.count || 0);
            if (!confirm('SUSPEND ALL ' + cnt + ' account(s) active on IP ' + ip + ' and revoke their sessions immediately?')) return;
            actBtn.disabled = true;
            try {
              const win = Number($('repWindowSelect')?.value || 60);
              const res = await api('/api/admin/reports/suspend-ip', { method: 'POST', body: JSON.stringify({ ip, windowMinutes: win }) });
              showToast(res.message || 'All accounts on IP suspended');
              await loadReportsView(true);
            } catch (err) { showToast(err.message, true); }
            finally { actBtn.disabled = false; }
          }
          return;
        }

        const devBtn = e.target.closest('button[data-rep-dev]');
        if (devBtn) {
          const dAct = devBtn.dataset.repDev;
          const rid = Number(devBtn.dataset.rid || 0);
          if (dAct === 'inspect' && rid > 0) {
            openResellerUsersModal(rid, 'multi');
          } else if (dAct === 'toggle-perm' && rid > 0) {
            const nextAllow = devBtn.dataset.allow !== '1';
            devBtn.disabled = true;
            try {
              await api('/api/admin/resellers/' + rid, { method: 'PUT', body: JSON.stringify({ allowMultiDevice: nextAllow }) });
              showToast(nextAllow ? 'Multi-device allocation ENABLED for reseller' : 'Multi-device allocation DISABLED (1 Dev Only)');
              await loadAll();
              await loadReportsView(true);
            } catch (err) { showToast(err.message, true); }
            finally { devBtn.disabled = false; }
          } else if (dAct === 'shift-one' && rid > 0) {
            const rname = devBtn.dataset.rname || ('Reseller #' + rid);
            if (!confirm('Shift all multi-device users of ' + rname + ' to 1 Device? Past billing stays unchanged.')) return;
            devBtn.disabled = true;
            try {
              const res = await api('/api/admin/resellers/enforce-single-device', {
                method: 'POST',
                body: JSON.stringify({ resellerId: rid, scope: 'reseller', dryRun: false }),
              });
              showToast(res.message || 'Shifted to 1 Device');
              await loadAll();
              await loadReportsView(true);
            } catch (err) { showToast(err.message, true); }
            finally { devBtn.disabled = false; }
          } else if (dAct === 'find-user') {
            const em = devBtn.dataset.email || '';
            if ($('userSearchInput')) $('userSearchInput').value = em;
            if ($('userDevicesFilter')) $('userDevicesFilter').value = 'multi';
            setView('users');
            loadUsersPage(1);
          }
        }
      });
    }

    function jumpReportsTabAndFilter(tabName, filterMode) {
      const tabBtn = document.querySelector('#reportsSubtabs .subtab-btn[data-reptab="' + tabName + '"]');
      if (tabBtn) tabBtn.click();
      if (tabName === 'live') {
        repLiveFilterMode = filterMode || 'all';
        renderRepLiveUsersTable();
      } else if (tabName === 'thieves') {
        repHarvFilterMode = filterMode || 'threats';
        renderRepHarvestersTable();
      }
    }
    if ($('repCardOnline')) $('repCardOnline').addEventListener('click', () => jumpReportsTabAndFilter('live', 'all'));
    if ($('repCardThieves')) $('repCardThieves').addEventListener('click', () => jumpReportsTabAndFilter('thieves', 'threats'));
    if ($('repCardSuspended')) $('repCardSuspended').addEventListener('click', () => jumpReportsTabAndFilter('suspended', 'all'));
    if ($('repCardSameIp')) $('repCardSameIp').addEventListener('click', () => jumpReportsTabAndFilter('thieves', 'all'));
    if ($('repToggleShieldBtn') && $('repShieldPanel')) {
      $('repToggleShieldBtn').addEventListener('click', () => {
        const hidden = $('repShieldPanel').classList.toggle('hidden');
        $('repToggleShieldBtn').innerHTML = hidden ? 'Security Shield &#9662;' : 'Security Shield &#9652;';
      });
    }

    // Force Logout All + Live Cooldown Timer
    let repCooldownUntilTs = 0;
    let repCooldownScope = 'all';
    let repCooldownTickTimer = null;

    function updateCooldownCountdownText() {
      const banner = $('repCooldownBanner');
      const txt = $('repCooldownText');
      if (!banner || !txt) return;
      const nowSec = Math.floor(Date.now() / 1000);
      const rem = repCooldownUntilTs - nowSec;
      if (rem <= 0) {
        repCooldownUntilTs = 0;
        banner.classList.add('hidden');
        if (repCooldownTickTimer) {
          clearInterval(repCooldownTickTimer);
          repCooldownTickTimer = null;
        }
        return;
      }
      const m = Math.floor(rem / 60);
      const s = rem % 60;
      const mmss = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
      const scopeTxt = repCooldownScope === 'suspects' ? 'Suspects' : (repCooldownScope === 'active24h' ? 'Active 24h' : 'All Users');
      txt.textContent = 'Login Cooldown Active (' + scopeTxt + '): ' + mmss + ' remaining';
      banner.classList.remove('hidden');
    }

    function syncReportsCooldownBanner(cd) {
      if (!cd || !cd.active || !cd.untilTs) {
        repCooldownUntilTs = 0;
        updateCooldownCountdownText();
        return;
      }
      repCooldownUntilTs = Number(cd.untilTs || 0);
      repCooldownScope = String(cd.scope || 'all');
      updateCooldownCountdownText();
      if (!repCooldownTickTimer && repCooldownUntilTs > 0) {
        repCooldownTickTimer = setInterval(updateCooldownCountdownText, 1000);
      }
    }

    if ($('repOpenForceLogoutAllBtn')) {
      $('repOpenForceLogoutAllBtn').addEventListener('click', () => {
        $('forceLogoutAllModal')?.classList.remove('hidden');
      });
    }
    if ($('flaCloseBtn')) $('flaCloseBtn').addEventListener('click', () => $('forceLogoutAllModal')?.classList.add('hidden'));
    if ($('flaCancelBtn')) $('flaCancelBtn').addEventListener('click', () => $('forceLogoutAllModal')?.classList.add('hidden'));
    if ($('forceLogoutAllModal')) {
      $('forceLogoutAllModal').addEventListener('click', (e) => {
        if (e.target === $('forceLogoutAllModal')) $('forceLogoutAllModal').classList.add('hidden');
      });
    }
    if ($('flaCooldownSelect')) {
      $('flaCooldownSelect').addEventListener('change', () => {
        const isCust = $('flaCooldownSelect').value === 'custom';
        $('flaCustomMinInput')?.classList.toggle('hidden', !isCust);
      });
    }
    if ($('flaConfirmBtn')) {
      $('flaConfirmBtn').addEventListener('click', async () => {
        const scope = $('flaScopeSelect')?.value || 'all';
        const selCd = $('flaCooldownSelect')?.value || '0';
        const cdMin = selCd === 'custom'
          ? Math.max(1, Math.min(240, parseInt($('flaCustomMinInput')?.value || '5', 10) || 5))
          : Math.max(0, parseInt(selCd, 10) || 0);
        const scopeName = scope === 'all'
          ? 'ALL USERS'
          : (scope === 'zero_credit'
            ? 'ALL 0-CREDIT COOKIE PULLERS'
            : (scope === 'extension'
              ? 'ALL CHROME EXTENSION USERS (Desktop stays online)'
              : (scope === 'suspects' ? 'ALL FLAGGED SUSPECTS' : 'ALL ACTIVE 24H USERS')));
        const msgConfirm = 'Force logout ' + scopeName + '?' + (cdMin > 0 ? ('\n\nLogin Cooldown: ' + cdMin + ' minute(s).') : '\n\nNo cooldown (users can re-login immediately).');
        if (!confirm(msgConfirm)) return;

        const btn = $('flaConfirmBtn');
        btn.disabled = true;
        btn.textContent = 'Logging out...';
        try {
          const payload = { scope, cooldownMinutes: cdMin };
          if (scope === 'suspects' && state.reportsData && Array.isArray(state.reportsData.activeSuspects)) {
            payload.userIds = state.reportsData.activeSuspects.map((x) => Number(x.userId)).filter((n) => n > 0);
          } else if (scope === 'zero_credit' && state.reportsData) {
            const pool = (state.reportsData.activeSuspects || []).concat(state.reportsData.liveOnlineUsers || []);
            payload.userIds = Array.from(new Set(pool.filter((x) => x.isZeroCreditPuller).map((x) => Number(x.userId)).filter((n) => n > 0)));
          }
          const res = await api('/api/admin/reports/force-logout-all', {
            method: 'POST',
            body: JSON.stringify(payload),
          });
          $('forceLogoutAllModal')?.classList.add('hidden');
          showToast(res.message || 'Force logout completed!');
          if (res.untilTs && res.untilTs > 0) {
            syncReportsCooldownBanner({ active: true, untilTs: res.untilTs, scope });
          }
          await loadReportsView(true);
        } catch (err) {
          showToast(err.message || 'Force logout failed', true);
        } finally {
          btn.disabled = false;
          btn.textContent = 'Force Logout Now';
        }
      });
    }
    if ($('repCancelCooldownBtn')) {
      $('repCancelCooldownBtn').addEventListener('click', async () => {
        const btn = $('repCancelCooldownBtn');
        btn.disabled = true;
        try {
          const res = await api('/api/admin/reports/clear-logout-cooldown', { method: 'POST', body: '{}' });
          syncReportsCooldownBanner(null);
          showToast(res.message || 'Cooldown cancelled');
        } catch (err) {
          showToast(err.message || 'Failed to cancel cooldown', true);
        } finally {
          btn.disabled = false;
        }
      });
    }

    // Server Heatmap filter + CCTV filter + Bulk Checkboxes
    if ($('repServerHeatmapBar')) {
      $('repServerHeatmapBar').addEventListener('click', (e) => {
        const b = e.target.closest('button[data-slot-filter]');
        if (!b) return;
        const num = Number(b.dataset.slotFilter || 0);
        repSlotFilterNum = (repSlotFilterNum === num) ? 0 : num;
        renderRepServerHeatmap(state.reportsData?.serverHeatmap || []);
        renderRepHarvestersTable();
        renderRepLiveUsersTable();
        renderRepCctvFeed();
      });
    }
    if ($('repClearSlotFilterBtn')) {
      $('repClearSlotFilterBtn').addEventListener('click', () => {
        repSlotFilterNum = 0;
        renderRepServerHeatmap(state.reportsData?.serverHeatmap || []);
        renderRepHarvestersTable();
        renderRepLiveUsersTable();
        renderRepCctvFeed();
      });
    }
    if ($('repCctvFilterPills')) {
      $('repCctvFilterPills').addEventListener('click', (e) => {
        const b = e.target.closest('button[data-cctv-filter]');
        if (!b) return;
        repCctvFilterMode = b.dataset.cctvFilter || 'all';
        renderRepCctvFeed();
      });
    }
    if ($('view-reports')) {
      $('view-reports').addEventListener('change', (e) => {
        const chk = e.target;
        if (chk.classList && chk.classList.contains('rep-row-chk')) {
          const uid = Number(chk.dataset.uid || 0);
          if (uid > 0) {
            if (chk.checked) repSelectedUserIds.add(uid);
            else repSelectedUserIds.delete(uid);
            syncRepBulkBar();
          }
        } else if (chk.id === 'repHarvSelectAll' || chk.id === 'repLiveSelectAll') {
          const tbodyId = chk.id === 'repHarvSelectAll' ? 'repHarvestersBody' : 'repLiveUsersBody';
          const boxes = document.querySelectorAll('#' + tbodyId + ' input.rep-row-chk');
          boxes.forEach((b) => {
            b.checked = chk.checked;
            const uid = Number(b.dataset.uid || 0);
            if (uid > 0) {
              if (chk.checked) repSelectedUserIds.add(uid);
              else repSelectedUserIds.delete(uid);
            }
          });
          syncRepBulkBar();
        }
      });
    }
    if ($('repBulkClearBtn')) {
      $('repBulkClearBtn').addEventListener('click', () => {
        repSelectedUserIds.clear();
        document.querySelectorAll('#view-reports input.rep-row-chk, #repHarvSelectAll, #repLiveSelectAll').forEach((b) => { b.checked = false; });
        syncRepBulkBar();
      });
    }
    if ($('repBulkCooldownBtn')) {
      $('repBulkCooldownBtn').addEventListener('click', () => {
        const ids = Array.from(repSelectedUserIds);
        if (!ids.length) return;
        openUserCooldownModal(ids, ids.length + ' selected user(s)', false);
      });
    }
    if ($('repBulkClearCooldownBtn')) {
      $('repBulkClearCooldownBtn').addEventListener('click', async () => {
        const ids = Array.from(repSelectedUserIds);
        if (!ids.length) return;
        if (!confirm('End cooldown immediately for ' + ids.length + ' selected user(s)?')) return;
        const btn = $('repBulkClearCooldownBtn');
        btn.disabled = true;
        try {
          const res = await api('/api/admin/reports/user-cooldown', {
            method: 'POST',
            body: JSON.stringify({ userIds: ids, action: 'clear' }),
          });
          showToast(res.message || ('Cooldown ended for ' + ids.length + ' user(s)'));
          repSelectedUserIds.clear();
          syncRepBulkBar();
          await loadReportsView(true);
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      });
    }
    if ($('ucdDurationSelect')) {
      $('ucdDurationSelect').addEventListener('change', () => {
        const isCustom = $('ucdDurationSelect').value === 'custom';
        $('ucdCustomMinInput')?.classList.toggle('hidden', !isCustom);
        if (isCustom) $('ucdCustomMinInput')?.focus();
      });
    }
    const closeUcdModal = () => $('userCooldownModal')?.classList.add('hidden');
    if ($('ucdCloseBtn')) $('ucdCloseBtn').addEventListener('click', closeUcdModal);
    if ($('ucdCancelBtn')) $('ucdCancelBtn').addEventListener('click', closeUcdModal);
    if ($('userCooldownModal')) {
      $('userCooldownModal').addEventListener('click', (e) => {
        if (e.target === $('userCooldownModal')) closeUcdModal();
      });
    }
    if ($('ucdConfirmBtn')) {
      $('ucdConfirmBtn').addEventListener('click', async () => {
        if (!ucdTargetUserIds.length) return closeUcdModal();
        const selVal = $('ucdDurationSelect')?.value || '15';
        const minutes = selVal === 'custom'
          ? Math.max(1, Math.min(10080, Number($('ucdCustomMinInput')?.value || 15)))
          : Number(selVal || 15);
        if (!minutes || minutes < 1) return showToast('Enter valid cooldown minutes (1-10080).', true);
        const reason = ($('ucdReasonInput')?.value || '').trim();
        const forceLogout = Boolean($('ucdForceLogoutChk')?.checked);
        const btn = $('ucdConfirmBtn');
        btn.disabled = true;
        try {
          const res = await api('/api/admin/reports/user-cooldown', {
            method: 'POST',
            body: JSON.stringify({
              userIds: ucdTargetUserIds,
              action: 'set',
              minutes,
              forceLogout,
              reason,
            }),
          });
          showToast(res.message || ('Cooldown set for ' + ucdTargetUserIds.length + ' user(s)'));
          closeUcdModal();
          if (ucdFromGhostModal && activeGhostUserId) {
            openGhostUserPanel(activeGhostUserId);
          } else {
            repSelectedUserIds.clear();
            syncRepBulkBar();
          }
          await loadReportsView(true);
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      });
    }
    if ($('repBulkLogoutBtn')) {
      $('repBulkLogoutBtn').addEventListener('click', async () => {
        const ids = Array.from(repSelectedUserIds);
        if (!ids.length) return;
        if (!confirm('Force logout ' + ids.length + ' selected user(s) from all devices?')) return;
        const btn = $('repBulkLogoutBtn');
        btn.disabled = true;
        try {
          const res = await api('/api/admin/reports/force-logout-all', {
            method: 'POST',
            body: JSON.stringify({ scope: 'selected', userIds: ids, cooldownMinutes: 0 }),
          });
          showToast(res.message || ('Force logged out ' + ids.length + ' user(s)'));
          repSelectedUserIds.clear();
          syncRepBulkBar();
          await loadReportsView(true);
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      });
    }
    if ($('repBulkSuspendBtn')) {
      $('repBulkSuspendBtn').addEventListener('click', async () => {
        const ids = Array.from(repSelectedUserIds);
        if (!ids.length) return;
        if (!confirm('Suspend ' + ids.length + ' selected user(s) and revoke all sessions?')) return;
        const btn = $('repBulkSuspendBtn');
        btn.disabled = true;
        try {
          const res = await api('/api/admin/reports/bulk-suspend', {
            method: 'POST',
            body: JSON.stringify({ userIds: ids }),
          });
          showToast(res.message || ('Suspended ' + ids.length + ' user(s)'));
          repSelectedUserIds.clear();
          syncRepBulkBar();
          await loadReportsView(true);
        } catch (err) { showToast(err.message, true); }
        finally { btn.disabled = false; }
      });
    }

    let repAutoTimer = null;
    function scheduleReportsAutoRefresh() {
      if (repAutoTimer) {
        clearInterval(repAutoTimer);
        repAutoTimer = null;
      }
      const enabled = Boolean($('repAutoRefreshToggle')?.checked);
      const dot = $('repLivePulseDot');
      if (dot) {
        dot.style.background = enabled ? '#34d399' : '#64748b';
        dot.style.boxShadow = enabled ? '0 0 8px #34d399' : 'none';
      }
      if (!enabled) return;
      const sec = Math.max(5, Number($('repRefreshSecSelect')?.value || 10));
      repAutoTimer = setInterval(() => {
        if (state.activeView === 'reports' && $('repAutoRefreshToggle')?.checked && getToken()) {
          loadReportsView(true);
        }
      }, sec * 1000);
    }
    if ($('repAutoRefreshToggle')) $('repAutoRefreshToggle').addEventListener('change', scheduleReportsAutoRefresh);
    if ($('repRefreshSecSelect')) $('repRefreshSecSelect').addEventListener('change', scheduleReportsAutoRefresh);
    scheduleReportsAutoRefresh();

    // ── Auth Boot ──
    function showLogin() {
      $('appShell').classList.add('hidden');
      $('loginView').classList.remove('hidden');
    }
    function showConsole() {
      $('loginView').classList.add('hidden');
      $('appShell').classList.remove('hidden');
    }

    $('adminLoginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      $('loginError').classList.add('hidden');
      const btn = $('adminLoginBtn');
      btn.disabled = true;
      btn.textContent = 'Signing in...';
      try {
        const res = await api('/api/admin/login', {
          method: 'POST',
          body: JSON.stringify({
            email: $('adminEmail').value.trim(),
            password: $('adminPassword').value,
          }),
        });
        if (res.token) {
          localStorage.setItem(TOKEN_KEY, res.token);
          showConsole();
          await loadAll();
        }
      } catch (err) {
        $('loginError').textContent = err.message || 'Invalid credentials';
        $('loginError').classList.remove('hidden');
      } finally {
        btn.disabled = false;
        btn.textContent = 'Sign In to Console';
      }
    });

    $('sidebarLogoutBtn').addEventListener('click', () => {
      localStorage.removeItem(TOKEN_KEY);
      localStorage.removeItem('flowbypak_admin_user');
      showLogin();
    });

    $('topRefreshBtn').addEventListener('click', async () => {
      await loadAll();
      showToast('Data refreshed');
    });

    async function boot() {
      const tok = getToken();
      if (!tok) return showLogin();
      try {
        await api('/api/admin/verify');
        showConsole();
        await loadAll();
      } catch {
        showLogin();
      }
    }

    boot();
  })();
  </script>
</body>
</html>
