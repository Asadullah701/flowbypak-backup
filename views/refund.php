<?php
declare(strict_types=1);
$__pfUpdated = 'December 9, 2026';
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Refund Policy — PakFlow Studio</title>
  <meta name="description" content="Official Refund &amp; Server Warranty Policy for PakFlow Studio (flowbypak.com) server-based Flow subscriptions." />
  <link rel="icon" type="image/png" href="/flowbypak-logo.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      background: #f8f7ff;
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
      transition: background 0.15s ease, color 0.15s ease;
    }
    .btn-ghost:hover { background: rgba(255,255,255,0.10); color: #fff; text-decoration: none; }
    .btn-cta {
      padding: 9px 18px;
      border-radius: 999px;
      background: linear-gradient(135deg, #8b5cf6, #6d28d9);
      color: #fff;
      font-size: 13px;
      font-weight: 700;
      text-decoration: none;
      transition: opacity 0.15s ease;
    }
    .btn-cta:hover { opacity: 0.92; text-decoration: none; }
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
    .mob-drawer a.m-link.active, .mob-drawer a.m-link:hover { background: rgba(139,92,246,0.18); color: #fff; text-decoration: none; }

    .hero-band {
      background:
        radial-gradient(ellipse 65% 85% at 50% 0%, rgba(168, 85, 247, 0.44), transparent 66%),
        linear-gradient(135deg, #1e0842 0%, #3b0f7a 55%, #5b21b6 100%);
      color: #ffffff;
      text-align: center;
      padding: clamp(44px, 5.5vw, 72px) 24px clamp(56px, 6vw, 84px);
    }
    .badge {
      display: inline-flex;
      align-items: center;
      gap: 7px;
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
    .hero-band h1 { font-size: clamp(28px, 4.5vw, 44px); font-weight: 800; letter-spacing: -0.03em; margin-bottom: 12px; }
    .hero-band p { color: rgba(243,232,255,0.90); font-size: 15px; max-width: 650px; margin: 0 auto; }
    .hero-updated {
      margin-top: 14px;
      font-size: 12.5px;
      color: rgba(233, 213, 255, 0.78);
      font-weight: 600;
    }

    .container {
      max-width: 900px;
      margin: -34px auto 76px;
      padding: 0 24px;
      position: relative;
      z-index: 2;
    }

    .warranty-strip {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 16px;
      margin-bottom: 24px;
    }
    .w-stat {
      background: #ffffff;
      border: 1px solid #e9e5ff;
      border-radius: 18px;
      padding: 20px 22px;
      box-shadow: 0 12px 32px rgba(30, 8, 66, 0.08);
      display: flex;
      flex-direction: column;
      gap: 6px;
    }
    .w-stat-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
    }
    .w-stat-num {
      font-size: 28px;
      font-weight: 800;
      letter-spacing: -0.03em;
      color: #4c1d95;
      line-height: 1.1;
    }
    .w-stat-icon {
      width: 36px;
      height: 36px;
      border-radius: 11px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: #f3e8ff;
      color: #6d28d9;
      flex-shrink: 0;
    }
    .w-stat-icon.green { background: #ecfdf5; color: #059669; }
    .w-stat-icon.amber { background: #fef3c7; color: #d97706; }
    .w-stat-label { font-size: 13.5px; font-weight: 700; color: #0f172a; }
    .w-stat-sub { font-size: 12.5px; color: #64748b; line-height: 1.45; }

    .policy-card {
      background: #ffffff;
      border: 1px solid #e9e5ff;
      border-radius: 22px;
      padding: clamp(24px, 4vw, 40px);
      box-shadow: 0 14px 40px rgba(30, 8, 66, 0.06);
      display: flex;
      flex-direction: column;
      gap: 28px;
    }

    .intro-banner {
      background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%);
      border: 1px solid #ddd6fe;
      border-radius: 16px;
      padding: 18px 20px;
      color: #3b0764;
      font-size: 14.5px;
      line-height: 1.7;
    }
    .intro-banner strong { color: #2e1065; }

    .compare-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 18px;
    }
    .compare-box {
      border-radius: 16px;
      padding: 20px 22px;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .compare-box.eligible {
      background: #ecfdf5;
      border: 1px solid #a7f3d0;
    }
    .compare-box.excluded {
      background: #fff7ed;
      border: 1px solid #fed7aa;
    }
    .compare-head {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 15px;
      font-weight: 800;
    }
    .compare-box.eligible .compare-head { color: #065f46; }
    .compare-box.excluded .compare-head { color: #9a3412; }
    .compare-box ul {
      padding-left: 18px;
      display: flex;
      flex-direction: column;
      gap: 7px;
      font-size: 13.8px;
    }
    .compare-box.eligible li { color: #064e3b; }
    .compare-box.excluded li { color: #7c2d12; }

    section h2 {
      font-size: 18px;
      font-weight: 800;
      color: #0f172a;
      margin-bottom: 10px;
      letter-spacing: -0.015em;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .sec-num {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 26px;
      height: 26px;
      border-radius: 8px;
      background: #f3e8ff;
      color: #6d28d9;
      font-size: 12.5px;
      font-weight: 800;
      flex-shrink: 0;
    }
    section p, section li { color: #475569; font-size: 14.5px; }
    section ul { padding-left: 20px; margin-top: 8px; display: flex; flex-direction: column; gap: 7px; }
    .divider { height: 1px; background: #f1f5f9; border: 0; }

    .support-cta {
      background: linear-gradient(135deg, #1e0842 0%, #4c1d95 100%);
      border-radius: 16px;
      padding: 22px 24px;
      color: #ffffff;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 16px;
    }
    .support-cta h3 { font-size: 16.5px; font-weight: 800; margin-bottom: 4px; }
    .support-cta p { font-size: 13.5px; color: rgba(243, 232, 255, 0.85); margin: 0; }
    .support-cta a.cta-mail {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      border-radius: 999px;
      background: #ffffff;
      color: #4c1d95;
      font-size: 13.5px;
      font-weight: 700;
      text-decoration: none;
      white-space: nowrap;
      transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .support-cta a.cta-mail:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(0,0,0,0.22); text-decoration: none; }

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
    .pf-footer-col a:hover { color: #c4b5fd; text-decoration: none; }
    .pf-footer-bottom {
      display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
      padding-top: 22px; font-size: 13px; color: #71717a;
    }
    .pf-footer-dev { color: #94a3b8; }

    @media (max-width: 820px) {
      .warranty-strip { grid-template-columns: 1fr; }
      .compare-grid { grid-template-columns: 1fr; }
      .pf-footer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 520px) {
      .pf-footer-grid { grid-template-columns: 1fr; }
      .pf-footer-bottom { flex-direction: column; text-align: center; }
    }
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
        <a href="/privacy-policy">Privacy</a>
      </nav>
      <div class="nav-actions">
        <a href="/login" class="btn-ghost">Login</a>
        <a href="/signup" class="btn-cta">Get Started</a>
      </div>
      <button type="button" class="mob-btn" id="rMobToggle" aria-label="Open navigation menu" aria-expanded="false">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
    </div>
  </header>

  <div id="rMobBackdrop" class="mob-backdrop"></div>
  <aside id="rMobDrawer" class="mob-drawer" aria-label="Mobile Navigation">
    <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:12px;border-bottom:1px solid rgba(255,255,255,0.08);">
      <span class="brand"><img src="/flowbypak-logo.png" alt="PakFlow" /><span>PakFlow</span></span>
      <button type="button" id="rMobClose" style="width:36px;height:36px;border-radius:10px;border:1px solid rgba(255,255,255,0.14);background:rgba(255,255,255,0.06);color:#fff;font-size:20px;cursor:pointer;">&times;</button>
    </div>
    <a class="m-link" href="/"><span>Home</span><span>&rarr;</span></a>
    <a class="m-link" href="/about"><span>About</span><span>&rarr;</span></a>
    <a class="m-link" href="/pricing"><span>Pricing</span><span>&rarr;</span></a>
    <a class="m-link" href="/privacy-policy"><span>Privacy Policy</span><span>&rarr;</span></a>
    <a class="m-link active" href="/refund-policy"><span>Refund Policy</span><span>&rarr;</span></a>
    <div style="margin-top:auto;display:flex;flex-direction:column;gap:10px;">
      <a href="/login" class="btn-ghost" style="text-align:center;padding:12px;">Login</a>
      <a href="/signup" class="btn-cta" style="text-align:center;padding:12px;">Get Started Free</a>
    </div>
  </aside>

  <div class="hero-band">
    <span class="badge">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
      Transparent &amp; Customer-First
    </span>
    <h1>Refund &amp; Warranty Policy</h1>
    <p>Clear, fair protection for every server-based PakFlow subscription &mdash; built to deliver the best and smoothest experience in the market.</p>
    <div class="hero-updated">Last updated: <?= htmlspecialchars($__pfUpdated, ENT_QUOTES, 'UTF-8') ?></div>
  </div>

  <main class="container">
    <div class="warranty-strip">
      <div class="w-stat">
        <div class="w-stat-top">
          <span class="w-stat-num">30 Days</span>
          <span class="w-stat-icon" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          </span>
        </div>
        <div class="w-stat-label">Full Package Duration</div>
        <div class="w-stat-sub">Complete monthly access to PakFlow managed Flow servers and workspace sync.</div>
      </div>
      <div class="w-stat">
        <div class="w-stat-top">
          <span class="w-stat-num" style="color:#047857;">25 Days</span>
          <span class="w-stat-icon green" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
          </span>
        </div>
        <div class="w-stat-label">Server Warranty Included</div>
        <div class="w-stat-sub">Covered against unresolved PakFlow server-side issues with smooth refund support.</div>
      </div>
      <div class="w-stat">
        <div class="w-stat-top">
          <span class="w-stat-num" style="color:#b45309;">5 Days</span>
          <span class="w-stat-icon amber" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
          </span>
        </div>
        <div class="w-stat-label">Updates &amp; Server Upgrades</div>
        <div class="w-stat-sub">Allocated for scheduled server upgrades, stability updates, and routine maintenance.</div>
      </div>
    </div>

    <div class="policy-card">
      <div class="intro-banner">
        <strong>Our Commitment:</strong> Our refund policy is smooth, simple, and transparent because we are committed to providing the best and most reliable service in the market. Since PakFlow is a <strong>server-based Flow subscription</strong>, every <strong>30-day package includes a 25-day server warranty</strong>, while the remaining <strong>5 days</strong> cover scheduled server updates, upgrades, and routine infrastructure maintenance.
      </div>

      <div class="compare-grid">
        <div class="compare-box eligible">
          <div class="compare-head">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
            Eligible for Refund (Covered)
          </div>
          <ul>
            <li>A technical issue originates directly from <strong>PakFlow&rsquo;s own servers</strong> within your 25-day server warranty period.</li>
            <li>Our technical team is unable to restore or resolve the server-side issue within a reasonable timeframe.</li>
            <li>Verified duplicate payment or billing error on a valid subscription order.</li>
          </ul>
        </div>
        <div class="compare-box excluded">
          <div class="compare-head">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            Not Eligible for Refund
          </div>
          <ul>
            <li>Any <strong>new policy, restriction, update, or outage launched by Google</strong> (Google Flow / Google Labs) that interrupts or changes how Flow works &mdash; because it comes directly from Google and is outside PakFlow&rsquo;s control.</li>
            <li>Routine maintenance, updates, or upgrades within the 5-day buffer included in the 30-day package.</li>
            <li>Account suspension caused by policy violations (sharing credentials, tampering, or unauthorized automation).</li>
          </ul>
        </div>
      </div>

      <hr class="divider" />

      <section>
        <h2><span class="sec-num">1</span> 30-Day Package &amp; 25-Day Server Warranty</h2>
        <p>
          PakFlow operates on managed, high-availability infrastructure tailored for uninterrupted creative workflows. Every standard <strong>30-day subscription package</strong> carries an explicit <strong>25-day server warranty</strong>. The remaining <strong>5 days</strong> of the billing period account for necessary server updates, security enhancements, session rotations, and capacity upgrades required to keep the platform fast and stable for all users.
        </p>
      </section>

      <section>
        <h2><span class="sec-num">2</span> Server-Side Refund Guarantee</h2>
        <p>
          If you experience a genuine issue caused by <strong>PakFlow&rsquo;s servers</strong> during your warranty window, please contact our support team first so our engineers can diagnose and resolve it immediately. If we are unable to fix the server-side problem, we will process your refund smoothly and without unnecessary friction.
        </p>
      </section>

      <section>
        <h2><span class="sec-num">3</span> Google Policy Changes &amp; Third-Party Interruptions</h2>
        <p>
          Because PakFlow provides server-based access to Google Flow workflows, certain upstream events are completely outside our control. If <strong>Google</strong> introduces a new policy, system change, regional restriction, demand limit, or platform update that interrupts or alters how Flow functions, <strong>no refund will be issued</strong> for such scenarios, as the disruption originates directly from Google rather than PakFlow&rsquo;s servers.
        </p>
        <ul>
          <li>Our team still actively monitors upstream changes and pushes compatibility updates whenever technically possible to keep your workflow running.</li>
          <li>Temporary Google-side &ldquo;high demand&rdquo; notices or generation rate limits are managed by Google and are not server defects.</li>
        </ul>
      </section>

      <section>
        <h2><span class="sec-num">4</span> How to Submit a Warranty or Refund Request</h2>
        <p>To ensure the fastest resolution, please reach out with the following details:</p>
        <ul>
          <li>Your registered <strong>PakFlow account email</strong> and active plan name.</li>
          <li>A brief description (or screenshot) of the server issue you encountered.</li>
          <li>If you purchased your subscription through an <strong>Authorized Reseller</strong>, please contact your reseller directly with your order details so they can coordinate with our team on your behalf.</li>
        </ul>
      </section>

      <div class="support-cta">
        <div>
          <h3>Need help with your subscription?</h3>
          <p>Our support team is here to assist quickly and resolve any server issue smoothly.</p>
        </div>
        <a href="mailto:support@flowbypak.com" class="cta-mail">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
          support@flowbypak.com
        </a>
      </div>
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
      const btn = document.getElementById('rMobToggle');
      const closeBtn = document.getElementById('rMobClose');
      const drawer = document.getElementById('rMobDrawer');
      const bd = document.getElementById('rMobBackdrop');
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
