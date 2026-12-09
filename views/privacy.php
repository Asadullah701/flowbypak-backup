<?php
declare(strict_types=1);
$__pfUpdated = 'December 4, 2026';
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="google-site-verification" content="wR4H4lO2yGQYZdAm1085Thn0qJfRDfga3RLeJjZ1zOc" />
  <title>Privacy Policy — PakFlow Studio &amp; Chrome Extension</title>
  <meta name="description" content="Official Privacy Policy for PakFlow Studio (flowbypak.com) and the PakFlow Chrome Extension." />
  <link rel="icon" type="image/png" href="/flowbypak-logo.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      background: #ffffff;
      color: #0f172a;
      line-height: 1.7;
      min-height: 100vh;
      -webkit-font-smoothing: antialiased;
    }
    .nav-outer {
      position: sticky;
      top: 0;
      z-index: 50;
      background: rgba(8, 7, 14, 0.92);
      backdrop-filter: blur(18px);
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }
    .nav-inner {
      max-width: 1200px;
      margin: 0 auto;
      padding: 13px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
    }
    .brand {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
      color: #fff;
      font-weight: 800;
      font-size: 18px;
      letter-spacing: -0.02em;
    }
    .brand img { width: 32px; height: 32px; border-radius: 9px; border: 1px solid rgba(255,255,255,0.16); }
    .nav-pill {
      display: flex;
      align-items: center;
      gap: 4px;
      padding: 5px 7px;
      border-radius: 999px;
      background: rgba(255,255,255,0.05);
      border: 1px solid rgba(255,255,255,0.10);
    }
    .nav-pill a {
      color: #d4d4d8;
      text-decoration: none;
      font-size: 13px;
      font-weight: 600;
      padding: 7px 16px;
      border-radius: 999px;
      transition: background 0.15s ease, color 0.15s ease;
    }
    .nav-pill a:hover { color: #fff; background: rgba(255,255,255,0.08); }
    .nav-pill a.active { background: #fff; color: #09090b; }
    .nav-actions { display: flex; align-items: center; gap: 10px; }
    .btn-ghost {
      padding: 8px 16px;
      border-radius: 999px;
      border: 1px solid rgba(255,255,255,0.16);
      background: rgba(255,255,255,0.04);
      color: #e5e7eb;
      font-size: 13px;
      font-weight: 600;
      text-decoration: none;
    }
    .btn-cta {
      padding: 9px 18px;
      border-radius: 999px;
      background: linear-gradient(135deg, #8b5cf6, #6d28d9);
      color: #fff;
      font-size: 13px;
      font-weight: 700;
      text-decoration: none;
    }
    .mob-btn {
      display: none;
      width: 40px;
      height: 40px;
      border-radius: 10px;
      border: 1px solid rgba(255,255,255,0.16);
      background: rgba(255,255,255,0.06);
      color: #fff;
      align-items: center;
      justify-content: center;
      cursor: pointer;
    }
    @media (max-width: 860px) {
      .nav-pill, .nav-actions { display: none; }
      .mob-btn { display: inline-flex; }
    }
    .mob-backdrop {
      position: fixed; inset: 0; background: rgba(4,3,10,0.72); backdrop-filter: blur(6px);
      z-index: 98; opacity: 0; pointer-events: none; transition: opacity 0.2s ease;
    }
    .mob-backdrop.open { opacity: 1; pointer-events: auto; }
    .mob-drawer {
      position: fixed; top: 0; right: 0; bottom: 0; width: min(320px, 86vw);
      background: #0b0914; border-left: 1px solid rgba(139,92,246,0.28);
      z-index: 99; padding: 20px; display: flex; flex-direction: column; gap: 16px;
      transform: translateX(102%); transition: transform 0.24s ease;
    }
    .mob-drawer.open { transform: translateX(0); }
    .mob-drawer a.m-link {
      display: flex; justify-content: space-between; padding: 12px 14px; border-radius: 12px;
      color: #e4e4e7; text-decoration: none; font-size: 14.5px; font-weight: 600;
    }
    .mob-drawer a.m-link.active, .mob-drawer a.m-link:hover { background: rgba(139,92,246,0.18); color: #fff; }
    .hero-band {
      background:
        radial-gradient(ellipse 60% 80% at 50% 0%, rgba(168, 85, 247, 0.42), transparent 65%),
        linear-gradient(135deg, #1e0842 0%, #3b0f7a 55%, #5b21b6 100%);
      color: #ffffff;
      text-align: center;
      padding: clamp(40px, 5vw, 66px) 24px;
    }
    .badge {
      display: inline-block;
      padding: 6px 14px;
      border-radius: 999px;
      background: rgba(255,255,255,0.12);
      border: 1px solid rgba(255,255,255,0.22);
      color: #f3e8ff;
      font-size: 11.5px;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      margin-bottom: 14px;
    }
    .hero-band h1 { font-size: clamp(28px, 4.5vw, 44px); font-weight: 800; letter-spacing: -0.03em; margin-bottom: 10px; }
    .hero-band p { color: rgba(243,232,255,0.88); font-size: 14.5px; max-width: 640px; margin: 0 auto; }
    .container {
      max-width: 860px;
      margin: 40px auto 72px;
      padding: 0 24px;
    }
    .highlight {
      background: #ecfdf5;
      border: 1px solid #a7f3d0;
      border-radius: 14px;
      padding: 16px 18px;
      color: #065f46;
      font-size: 13.8px;
      margin-bottom: 24px;
    }
    .policy-card {
      background: #ffffff;
      border: 1px solid #e9e5ff;
      border-radius: 22px;
      padding: clamp(24px, 4vw, 38px);
      box-shadow: 0 14px 40px rgba(30, 8, 66, 0.06);
      display: flex;
      flex-direction: column;
      gap: 28px;
    }
    section h2 { font-size: 18px; font-weight: 800; color: #0f172a; margin-bottom: 10px; letter-spacing: -0.015em; }
    section p, section li { color: #475569; font-size: 14.5px; }
    section ul { padding-left: 20px; margin-top: 8px; display: flex; flex-direction: column; gap: 7px; }
    code { background: #f3e8ff; padding: 2px 6px; border-radius: 5px; font-size: 13px; color: #6d28d9; font-weight: 600; }
    a { color: #7c3aed; text-decoration: none; }
    a:hover { text-decoration: underline; }
    footer {
      background: #07060d;
      color: #94a3b8;
      border-top: 1px solid rgba(255,255,255,0.08);
      padding: 48px 24px 26px;
    }
    .pf-footer-inner { max-width: 1160px; margin: 0 auto; width: 100%; }
    .pf-footer-grid {
      display: grid;
      grid-template-columns: 1.6fr 1fr 1fr 1.1fr;
      gap: 32px;
      padding-bottom: 32px;
      border-bottom: 1px solid rgba(255,255,255,0.08);
    }
    .pf-footer-brand p { margin-top: 12px; font-size: 13.5px; line-height: 1.6; color: #94a3b8; max-width: 300px; }
    .pf-footer-col h4 { font-size: 12px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: #fff; margin-bottom: 14px; }
    .pf-footer-col ul { list-style: none; display: flex; flex-direction: column; gap: 10px; }
    .pf-footer-col a { color: #94a3b8; text-decoration: none; font-size: 13.5px; font-weight: 500; }
    .pf-footer-col a:hover { color: #c4b5fd; }
    .pf-footer-bottom {
      display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
      padding-top: 22px; font-size: 13px; color: #71717a;
    }
    .pf-footer-dev { color: #94a3b8; }
    .pf-footer-dev a { color: #c4b5fd; font-weight: 700; text-decoration: none; border-bottom: 1px dashed rgba(196,181,253,0.5); }
    @media (max-width: 820px) { .pf-footer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 520px) { .pf-footer-grid { grid-template-columns: 1fr; } .pf-footer-bottom { flex-direction: column; text-align: center; } }
  </style>
</head>
<body>
  <header class="nav-outer">
    <div class="nav-inner">
      <a href="/" class="brand">
        <img src="/flowbypak-logo.png" alt="PakFlow" />
        <span>PakFlow</span>
      </a>
      <nav class="nav-pill">
        <a href="/">Home</a>
        <a href="/about">About</a>
        <a href="/pricing">Pricing</a>
        <a href="/privacy-policy" class="active">Privacy</a>
      </nav>
      <div class="nav-actions">
        <a href="/login" class="btn-ghost">Login</a>
        <a href="/signup" class="btn-cta">Get Started</a>
      </div>
      <button type="button" class="mob-btn" id="pMobToggle" aria-label="Open navigation menu" aria-expanded="false">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
    </div>
  </header>

  <div id="pMobBackdrop" class="mob-backdrop"></div>
  <aside id="pMobDrawer" class="mob-drawer" aria-label="Mobile Navigation">
    <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:12px;border-bottom:1px solid rgba(255,255,255,0.08);">
      <span class="brand"><img src="/flowbypak-logo.png" alt="PakFlow" /><span>PakFlow</span></span>
      <button type="button" id="pMobClose" style="width:36px;height:36px;border-radius:10px;border:1px solid rgba(255,255,255,0.14);background:rgba(255,255,255,0.06);color:#fff;font-size:20px;cursor:pointer;">&times;</button>
    </div>
    <a class="m-link" href="/"><span>Home</span><span>&rarr;</span></a>
    <a class="m-link" href="/about"><span>About</span><span>&rarr;</span></a>
    <a class="m-link" href="/pricing"><span>Pricing</span><span>&rarr;</span></a>
    <a class="m-link active" href="/privacy-policy"><span>Privacy Policy</span><span>&rarr;</span></a>
    <div style="margin-top:auto;display:flex;flex-direction:column;gap:10px;">
      <a href="/login" class="btn-ghost" style="text-align:center;padding:12px;">Login</a>
      <a href="/signup" class="btn-cta" style="text-align:center;padding:12px;">Get Started Free</a>
    </div>
  </aside>

  <div class="hero-band">
    <span class="badge">Chrome Web Store &amp; Web Platform</span>
    <h1>Privacy Policy</h1>
    <p>Last Updated: <?= htmlspecialchars($__pfUpdated, ENT_QUOTES, 'UTF-8') ?> &middot; Applies to <strong>flowbypak.com</strong> and the <strong>PakFlow Chrome Extension</strong></p>
  </div>

  <main class="container">
    <div class="highlight">
      <strong>Chrome Web Store Limited Use Disclosure:</strong> The use of information received from Google APIs and Chrome Extension APIs adheres strictly to the Chrome Web Store User Data Policy, including the Limited Use requirements. We never sell user data, never track general browsing history, and never use user data for advertising.
    </div>

    <div class="policy-card">
      <section>
        <h2>1. Scope, Operator &amp; Single Purpose</h2>
        <p>
          This Privacy Policy explains how <strong>PakFlow</strong> ("we", "our", or "us"), operated by <strong>Flow by Pak</strong> at <code>https://flowbypak.com</code>, collects, uses, handles, stores, and shares user data across the <strong>PakFlow Chrome Extension</strong>, the <strong>PakFlow Desktop &amp; Android Apps</strong>, and the <strong>PakFlow Web Portal</strong>. The Chrome Extension has a single purpose: synchronizing authorized AI creative studio workspace sessions, account credit balances, and user-saved project links between the PakFlow Portal (<code>flowbypak.com</code>) and Google Flow Studio (<code>flow.google.com</code> / <code>labs.google</code>).
        </p>
      </section>

      <section>
        <h2>2. User Data We Collect</h2>
        <p>We collect only the minimum data strictly required to provide your PakFlow subscription and workspace synchronization:</p>
        <ul>
          <li><strong>Account &amp; Authentication Information:</strong> Your registered email address, display name, subscription plan tier, account status, and bearer authentication token (JWT) created when you sign in to <code>flowbypak.com</code> or the PakFlow Extension.</li>
          <li><strong>Device &amp; License Identifiers:</strong> A pseudonymous, randomly generated device identifier (<code>deviceId</code>) and your connection IP address, used solely to enforce single-device/plan concurrency limits and detect unauthorized account sharing.</li>
          <li><strong>Workspace Session &amp; Cookie State:</strong> Authorized workspace session tokens and cookies fetched from PakFlow servers and applied strictly to <code>flow.google.com</code>, <code>labs.google</code>, and <code>aisandbox-pa.googleapis.com</code> so you can open and switch between assigned Google Flow and Nano Banana Pro servers.</li>
          <li><strong>User-Created Project Metadata:</strong> When you generate media inside Google Flow Studio, the extension captures the project URL, project title, media type, and thumbnail link of your creations so you can view and reopen them from your personal <em>My Projects</em> drawer across sessions.</li>
          <li><strong>Usage &amp; AI Credit Telemetry:</strong> Credit deduction counters (per video/image generation), active slot selection, and extension/app version strings used to keep your remaining credit balance accurate and deliver compatibility updates.</li>
        </ul>
      </section>

      <section>
        <h2>3. How We Use &amp; Handle User Data</h2>
        <p>Every category of collected user data is processed strictly for core product functionality:</p>
        <ul>
          <li><strong>Authentication &amp; Access Control:</strong> Verifying your active subscription, enforcing plan device limits, and automatically signing out older sessions when you log in on a new device.</li>
          <li><strong>Studio Session Synchronization:</strong> Injecting and refreshing authorized Google Flow / Nano Banana Pro workspace cookies and network headers so your studio tabs stay connected without manual configuration.</li>
          <li><strong>Project Vault &amp; Credit Tracking:</strong> Saving your personal project links in your PakFlow account and updating your live AI credit balance after each generation.</li>
          <li><strong>Abuse Prevention &amp; Reliability:</strong> Detecting automated credential scraping, expired sessions, or broken slots so we can maintain service uptime for all subscribers.</li>
        </ul>
      </section>

      <section>
        <h2>4. Data Storage, Security &amp; Retention</h2>
        <ul>
          <li><strong>Local Browser Storage:</strong> Authentication tokens, active slot preferences, cached UI status, and local project drawer entries are stored locally inside Chrome's sandboxed <code>chrome.storage.local</code> (and OS-encrypted local vault in the Desktop App). Workspace session cookies are applied strictly to supported studio domains and cleared immediately upon sign-out.</li>
          <li><strong>Server-Side Storage:</strong> Your PakFlow account profile, subscription dates, credit balance, active device session ID, and synced Project Vault metadata are stored in our secured MySQL database hosted for <code>flowbypak.com</code>.</li>
          <li><strong>Encryption in Transit:</strong> All network communication between the PakFlow Chrome Extension, apps, and our servers is encrypted using HTTPS (TLS 1.2/1.3). Sensitive session payloads are additionally encrypted end-to-end using AES-256-GCM.</li>
          <li><strong>Retention Period:</strong> Account and Project Vault data are retained only while your PakFlow account remains active. Ephemeral session telemetry and IP activity logs are automatically purged on a rolling 48-hour to 14-day schedule. When you sign out or uninstall the extension, all local browser storage and injected studio cookies are removed.</li>
        </ul>
      </section>

      <section>
        <h2>5. Data Sharing &amp; All Parties User Data Is Shared With</h2>
        <p>We strictly limit data transfers to the following specific parties required to deliver the service:</p>
        <ul>
          <li><strong>PakFlow Servers (<code>flowbypak.com</code> — First-Party Service Provider):</strong> Receives your authentication token, pseudonymous device ID, extension version, credit deduction events, and saved Project Vault metadata to operate your subscription and sync your projects.</li>
          <li><strong>Google LLC (<code>flow.google.com</code>, <code>labs.google</code>, <code>aisandbox-pa.googleapis.com</code>):</strong> Receives workspace session cookies and standard HTTPS requests directly from your browser when you open and generate media inside Google Flow Studio.</li>
          <li><strong>Infrastructure &amp; Hosting Providers:</strong> Our first-party web and database servers are hosted on managed cloud infrastructure (Hostinger VPS / Cloudflare DNS) under strict data-processing and confidentiality controls solely to serve <code>flowbypak.com</code>.</li>
        </ul>
        <p style="margin-top:10px;">
          <strong>No Other Parties:</strong> We <strong>do not</strong> sell, rent, lease, or share your personal data, browsing history, or authentication data with any advertisers, data brokers, marketing networks, credit agencies, or unrelated third parties. We <strong>never</strong> monitor or collect browsing history on websites outside <code>flowbypak.com</code> and supported Google Flow studio domains.
        </p>
      </section>

      <section>
        <h2>6. Chrome Extension Permissions Explained</h2>
        <ul>
          <li><code>cookies</code> &amp; <code>declarativeNetRequestWithHostAccess</code>: Used strictly on <code>flowbypak.com</code> and Google Flow studio domains (<code>flow.google.com</code>, <code>labs.google</code>, <code>aisandbox-pa.googleapis.com</code>) to attach and refresh authorized workspace session headers.</li>
          <li><code>storage</code> &amp; <code>alarms</code>: Used locally in Chrome to store your PakFlow login state, active server selection, Project Vault cache, and periodic background session health checks.</li>
          <li><code>tabs</code>, <code>scripting</code>, &amp; <code>browsingData</code>: Used only on PakFlow and Google Flow studio tabs to launch the studio, render your <em>My Projects</em> drawer and credit counter, and clear stale studio cache when switching workspace servers.</li>
        </ul>
      </section>

      <section>
        <h2>7. Your Privacy Rights, Opt-Out &amp; Contact Us</h2>
        <p>
          You have full control over your data at any time: you may sign out inside the extension popup to immediately revoke your local session and clear studio cookies, delete any saved project from the <em>My Projects</em> drawer, uninstall the Chrome Extension at any time via <code>chrome://extensions</code>, or request complete access, export, or permanent deletion of your PakFlow account and server-side data (completed within 7 business days).
        </p>
        <p style="margin-top:8px;">
          For privacy questions, data access, or account deletion requests, contact us at:
          <a href="mailto:support@flowbypak.com">support@flowbypak.com</a> or <a href="mailto:flowbypak.site@gmail.com">flowbypak.site@gmail.com</a>.
        </p>
      </section>
    </div>
  </main>

  <footer>
    <div class="pf-footer-inner">
      <div class="pf-footer-grid">
        <div class="pf-footer-brand">
          <a href="/" class="brand">
            <img src="/flowbypak-logo.png" alt="PakFlow" />
            <span>PakFlow</span>
          </a>
          <p>AI Video Creation Platform giving creators direct 1-click access to Google Flow (Veo 3.1) &amp; Cloud Project Vault.</p>
        </div>
        <div class="pf-footer-col">
          <h4>Pages</h4>
          <ul>
            <li><a href="/">Home</a></li>
            <li><a href="/about">About</a></li>
            <li><a href="/pricing">Pricing</a></li>
            <li><a href="/dashboard">Dashboard</a></li>
          </ul>
        </div>
        <div class="pf-footer-col">
          <h4>Account</h4>
          <ul>
            <li><a href="/login">Sign In</a></li>
            <li><a href="/signup">Get Started Free</a></li>
            <li><a href="/privacy-policy">Privacy Policy</a></li>
            <li><a href="/refund-policy">Refund Policy</a></li>
          </ul>
        </div>
        <div class="pf-footer-col">
          <h4>Support</h4>
          <ul>
            <li><a href="mailto:support@flowbypak.com">support@flowbypak.com</a></li>
            <li><a href="/pricing">Authorized Resellers</a></li>
          </ul>
        </div>
      </div>
      <div class="pf-footer-bottom">
        <span>&copy; <?= date('Y') ?> PakFlow Studio. All rights reserved.</span>
        <span class="pf-footer-dev">Developed by <strong style="color:#c4b5fd;font-weight:700;">Aivrasol Softwares</strong></span>
      </div>
    </div>
  </footer>

  <script>
    (function () {
      const btn = document.getElementById('pMobToggle');
      const closeBtn = document.getElementById('pMobClose');
      const drawer = document.getElementById('pMobDrawer');
      const bd = document.getElementById('pMobBackdrop');
      const toggle = (open) => {
        drawer.classList.toggle('open', open);
        bd.classList.toggle('open', open);
        btn.setAttribute('aria-expanded', String(open));
        document.body.style.overflow = open ? 'hidden' : '';
      };
      btn.addEventListener('click', () => toggle(!drawer.classList.contains('open')));
      closeBtn.addEventListener('click', () => toggle(false));
      bd.addEventListener('click', () => toggle(false));
      document.addEventListener('keydown', (e) => { if (e.key === 'Escape') toggle(false); });
    })();
  </script>
</body>
</html>
