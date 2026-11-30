'use strict';

// Tamper-proof PakFlow Flow UI Modifier (Full Web Extension Parity inside Electron Desktop App).
// 1) Solid black privacy cover on Google Flow homepage (hides all other shared users' projects)
//    while preserving Google Flow's native "+ New project" button in all languages.
// 2) Private "My Projects" floating button & drawer showing ONLY this user's own projects.
// 3) Top-right PakFlow ULTRA + Real PakFlow Credits badge.
// 4) Full account-display.js scrubber: replaces Google Admin email/name with user's PakFlow email,
//    hides "Resets on ..." lines, disables 3-dots near ULTRA, and hides Delete Project trash buttons.
const { ipcRenderer } = require('electron');

let userMeta = null;
let myProjects = [];
let drawerOpen = false;
let renderQueued = false;

const emailPattern = /[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/g;
const resetLinePattern = /^(?:credits?\s+)?resets?\b(?:\s+(?:on|at|in|every|monthly|daily|weekly|tomorrow|today|next)\b|\s*:|\s+\d|\s+[a-z]{3,9}\s+\d)/i;

function normalizeText(v) {
  return String(v || '').replace(/[\u200B-\u200D\uFEFF]/g, '').replace(/\s+/g, ' ').trim();
}

function isFlowHomepage() {
  const host = String(location.hostname || '').toLowerCase();
  const p = String(location.pathname || '/');
  if (host === 'flow.google.com') {
    return !/\/project\//i.test(p) && !/\/scenes?\//i.test(p) && !/\/edit\//i.test(p);
  }
  if (host.endsWith('labs.google')) {
    return /^\/fx\/(?:tools\/flow|about)\/?$/i.test(p);
  }
  return false;
}

function extractCurrentProject() {
  const url = location.href;
  const m = url.match(/\/project\/([a-zA-Z0-9_-]{6,})/i);
  if (!m) return null;
  const rawTitle = (document.title || '').replace(/\s*[-|–—]\s*(?:Flow|Google\s*Labs|Labs).*$/i, '').trim();
  return {
    id: m[1],
    url: url.split('#')[0],
    title: rawTitle && !/^flow$/i.test(rawTitle) ? rawTitle : ('Project ' + m[1].slice(0, 8)),
    updatedAt: Date.now(),
  };
}

function injectFlowPrivacyCss() {
  if (document.getElementById('pakflow-desktop-appearance-css')) return;
  const root = document.head || document.documentElement;
  if (!root) return;
  const style = document.createElement('style');
  style.id = 'pakflow-desktop-appearance-css';
  style.textContent = `
    /* Solid black privacy cover on Flow homepage (exact web extension parity) */
    html[data-pakflow-flow-home="true"],
    html[data-pakflow-flow-home="true"] body {
      background: #050608 !important;
      background-color: #050608 !important;
      min-height: 100vh !important;
      overflow: hidden !important;
    }
    html[data-pakflow-flow-home="true"] body > *:not(#pakflow-my-projects-root):not(#pakflow-home-ultra-root):not(.cdk-overlay-container),
    html[data-pakflow-flow-home="true"] body > *:not(#pakflow-my-projects-root):not(#pakflow-home-ultra-root):not(.cdk-overlay-container) * {
      visibility: hidden !important;
      pointer-events: none !important;
    }
    /* Keep genuine native "+ New project" button visible & clickable in all languages */
    html[data-pakflow-flow-home="true"] body > *:not(#pakflow-my-projects-root):not(#pakflow-home-ultra-root) button.new-project-button,
    html[data-pakflow-flow-home="true"] body > *:not(#pakflow-my-projects-root):not(#pakflow-home-ultra-root) button.new-project-button *,
    html[data-pakflow-flow-home="true"] body > *:not(#pakflow-my-projects-root):not(#pakflow-home-ultra-root) .new-project-button,
    html[data-pakflow-flow-home="true"] body > *:not(#pakflow-my-projects-root):not(#pakflow-home-ultra-root) .new-project-button *,
    html[data-pakflow-flow-home="true"] body > *:not(#pakflow-my-projects-root):not(#pakflow-home-ultra-root) [data-pakflow-real-new-btn="true"],
    html[data-pakflow-flow-home="true"] body > *:not(#pakflow-my-projects-root):not(#pakflow-home-ultra-root) [data-pakflow-real-new-btn="true"] * {
      visibility: visible !important;
      pointer-events: auto !important;
    }
    #pakflow-my-projects-root,
    #pakflow-my-projects-root *,
    #pakflow-home-ultra-root,
    #pakflow-home-ultra-root * {
      visibility: visible !important;
      pointer-events: auto !important;
    }
    /* Block Google Admin account links, billing, delete-project buttons, and 3-dots near ULTRA */
    a[href*="myaccount.google.com"],
    a[href*="accounts.google.com/SignOutOptions"],
    a[href*="accounts.google.com/Logout"],
    a[href*="one.google.com"],
    a[href*="payments.google.com"],
    button[aria-label*="Delete project" i],
    button[aria-label*="Xóa dự án" i],
    [data-pakflow-hide-reset="true"] {
      display: none !important;
      visibility: hidden !important;
      pointer-events: none !important;
    }
    [data-pakflow-unclickable-dots="true"],
    [data-pakflow-unclickable-dots="true"] * {
      pointer-events: none !important;
      cursor: default !important;
    }

    /* PakFlow Branded Homepage Welcome Header (shows logged-in user's name + credits, zero shared projects) */
    #pakflow-home-ultra-root {
      position: fixed;
      top: 22px;
      left: 50%;
      transform: translateX(-50%);
      z-index: 2147483640;
      display: flex;
      align-items: center;
      gap: 12px;
      background: rgba(18, 16, 34, 0.96);
      border: 1px solid rgba(139, 92, 246, 0.55);
      border-radius: 16px;
      padding: 12px 20px;
      color: #f8fafc;
      font-family: "Segoe UI", system-ui, sans-serif;
      box-shadow: 0 18px 44px rgba(0, 0, 0, 0.65);
      max-width: 92vw;
    }
    #pakflow-home-ultra-root .pf-pill-plan {
      background: linear-gradient(135deg, #8b5cf6, #6d28d9);
      color: #fff;
      font-size: 11px;
      font-weight: 800;
      padding: 4px 10px;
      border-radius: 999px;
      letter-spacing: 0.04em;
    }
    #pakflow-home-ultra-root .pf-pill-name {
      font-size: 14px;
      font-weight: 800;
      color: #ffffff;
    }
    #pakflow-home-ultra-root .pf-pill-credits {
      font-size: 12.5px;
      font-weight: 800;
      color: #6ee7b7;
      font-family: Consolas, monospace;
      background: rgba(16, 185, 129, 0.16);
      border: 1px solid rgba(16, 185, 129, 0.42);
      padding: 3px 10px;
      border-radius: 999px;
    }
    #pakflow-home-ultra-root .pf-pill-email {
      font-size: 11.5px;
      color: #94a3b8;
      max-width: 220px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    #pakflow-my-projects-root {
      position: fixed;
      left: 20px;
      bottom: 20px;
      z-index: 2147483641;
      font-family: "Segoe UI", system-ui, sans-serif;
    }
    .pf-mp-fab {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: linear-gradient(135deg, #8b5cf6, #6d28d9);
      color: #fff;
      border: 1px solid rgba(255, 255, 255, 0.18);
      border-radius: 999px;
      padding: 10px 18px;
      font-size: 13px;
      font-weight: 800;
      cursor: pointer;
      box-shadow: 0 12px 30px rgba(109, 40, 217, 0.48);
    }
    .pf-mp-fab:hover { filter: brightness(1.1); }
    .pf-mp-drawer {
      position: fixed;
      left: 20px;
      bottom: 70px;
      width: 360px;
      max-height: 68vh;
      background: #10101c;
      border: 1px solid rgba(139, 92, 246, 0.42);
      border-radius: 16px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.72);
      display: flex;
      flex-direction: column;
      overflow: hidden;
      color: #f8fafc;
    }
    .pf-mp-head {
      padding: 13px 15px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .pf-mp-head strong { font-size: 14px; }
    .pf-mp-list {
      padding: 10px;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .pf-mp-item {
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid rgba(255, 255, 255, 0.09);
      border-radius: 11px;
      padding: 10px 12px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }
    .pf-mp-item:hover { border-color: rgba(139, 92, 246, 0.55); background: rgba(139, 92, 246, 0.1); }
    .pf-mp-title {
      font-size: 12.5px;
      font-weight: 700;
      color: #fff;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      max-width: 215px;
    }
    .pf-mp-sub { font-size: 10.5px; color: #94a3b8; margin-top: 2px; }
    .pf-mp-open {
      background: rgba(16, 185, 129, 0.2);
      border: 1px solid rgba(16, 185, 129, 0.45);
      color: #6ee7b7;
      border-radius: 8px;
      padding: 5px 10px;
      font-size: 11.5px;
      font-weight: 700;
      cursor: pointer;
    }
    .pf-mp-del {
      background: transparent;
      border: 0;
      color: #94a3b8;
      font-size: 13px;
      cursor: pointer;
      padding: 3px 5px;
    }
    .pf-mp-del:hover { color: #f87171; }
  `;
  root.appendChild(style);
}

function tagNativeNewProjectButtons() {
  if (!document.body || !isFlowHomepage()) return;
  const btns = document.querySelectorAll('button, [role="button"], a');
  for (const b of btns) {
    if (b.closest('#pakflow-my-projects-root, #pakflow-home-ultra-root')) continue;
    const t = normalizeText(b.textContent).toLowerCase();
    const aria = normalizeText(b.getAttribute('aria-label')).toLowerCase();
    if (
      b.classList.contains('new-project-button') ||
      /^(?:\+\s*)?(?:new project|create project|dự án mới|nuevo proyecto|nouveau projet)$/i.test(t) ||
      /new project|create project/i.test(aria)
    ) {
      b.setAttribute('data-pakflow-real-new-btn', 'true');
    }
  }
}

function renderPakFlowHomeOverlays() {
  if (!document.body) return;
  const onHome = isFlowHomepage();
  if (onHome) {
    document.documentElement.setAttribute('data-pakflow-flow-home', 'true');
    tagNativeNewProjectButtons();
  } else {
    document.documentElement.removeAttribute('data-pakflow-flow-home');
  }

  // Top-right PakFlow Credits + Plan pill (only on black homepage so Flow editor stays clean)
  let ultraEl = document.getElementById('pakflow-home-ultra-root');
  if (onHome && userMeta) {
    if (!ultraEl) {
      ultraEl = document.createElement('div');
      ultraEl.id = 'pakflow-home-ultra-root';
      document.body.appendChild(ultraEl);
    }
    const planLabel = String(userMeta.plan || 'PRO').toUpperCase();
    const crLabel = Number(userMeta.credits ?? 0).toLocaleString() + ' Cr';
    const userName = String(userMeta.name || (userMeta.email ? String(userMeta.email).split('@')[0] : 'PakFlow User'));
    const emailLabel = String(userMeta.email || '');
    ultraEl.innerHTML =
      '<span class="pf-pill-plan">' + planLabel + '</span>' +
      '<div style="display:flex;flex-direction:column;gap:1px;">' +
        '<span class="pf-pill-name">' + userName.replace(/</g, '&lt;') + '</span>' +
        (emailLabel ? '<span class="pf-pill-email">' + emailLabel.replace(/</g, '&lt;') + '</span>' : '') +
      '</div>' +
      '<span class="pf-pill-credits">' + crLabel + '</span>';
  } else if (ultraEl) {
    ultraEl.remove();
  }

  // Bottom-left Private "My Projects" Floating Button + Drawer (available on homepage & editor!)
  let mpRoot = document.getElementById('pakflow-my-projects-root');
  if (!mpRoot) {
    mpRoot = document.createElement('div');
    mpRoot.id = 'pakflow-my-projects-root';
    document.body.appendChild(mpRoot);
  }
  const count = myProjects.length;
  let html = `<button type="button" class="pf-mp-fab" id="pfMpToggleBtn">My Projects (${count})</button>`;
  if (drawerOpen) {
    const itemsHtml = count
      ? myProjects.map((p) => {
          const safeTitle = String(p.title || 'Project').replace(/</g, '&lt;');
          const safeDate = p.updatedAt ? new Date(p.updatedAt).toLocaleDateString() : '';
          return (
            '<div class="pf-mp-item">' +
              '<div style="min-width:0;">' +
                '<div class="pf-mp-title">' + safeTitle + '</div>' +
                '<div class="pf-mp-sub">' + safeDate + ' · Server #' + (p.slot || userMeta?.activeSlot || 1) + '</div>' +
              '</div>' +
              '<div style="display:flex;align-items:center;gap:4px;flex-shrink:0;">' +
                '<button type="button" class="pf-mp-open" data-pf-open="' + String(p.url || '').replace(/"/g, '&quot;') + '">Open</button>' +
                '<button type="button" class="pf-mp-del" data-pf-del="' + String(p.id || '').replace(/"/g, '&quot;') + '" title="Remove from list">✕</button>' +
              '</div>' +
            '</div>'
          );
        }).join('')
      : '<div style="padding:20px;text-align:center;font-size:12px;color:#94a3b8;">No projects yet. Click <strong>+ New project</strong> to start creating — your projects will appear here privately!</div>';
    html =
      '<div class="pf-mp-drawer">' +
        '<div class="pf-mp-head"><strong>My Private Projects (' + count + ')</strong><button type="button" class="pf-mp-del" id="pfMpCloseBtn">✕</button></div>' +
        '<div class="pf-mp-list">' + itemsHtml + '</div>' +
      '</div>' + html;
  }
  mpRoot.innerHTML = html;

  const tBtn = document.getElementById('pfMpToggleBtn');
  if (tBtn) tBtn.onclick = () => { drawerOpen = !drawerOpen; renderPakFlowHomeOverlays(); };
  const cBtn = document.getElementById('pfMpCloseBtn');
  if (cBtn) cBtn.onclick = () => { drawerOpen = false; renderPakFlowHomeOverlays(); };
  mpRoot.querySelectorAll('[data-pf-open]').forEach((btn) => {
    btn.onclick = () => {
      const target = btn.getAttribute('data-pf-open');
      if (target) location.href = target;
    };
  });
  mpRoot.querySelectorAll('[data-pf-del]').forEach((btn) => {
    btn.onclick = async () => {
      const pid = btn.getAttribute('data-pf-del');
      if (!pid) return;
      myProjects = await ipcRenderer.invoke('pakflow:flow-project-delete', pid).catch(() => myProjects);
      renderPakFlowHomeOverlays();
    };
  });
}

function scrubAccountAndCredits() {
  if (!document.body) return;
  const loginEmail = userMeta?.email ? String(userMeta.email).trim() : '';

  // Hide credit reset subtitles ("Resets on ...")
  for (const el of document.querySelectorAll('span, div, p')) {
    if (el.closest('#pakflow-my-projects-root, #pakflow-home-ultra-root')) continue;
    if (el.getAttribute('data-pakflow-hide-reset') === 'true') continue;
    if (el.children.length > 0) continue;
    const t = normalizeText(el.textContent);
    if (t && t.length <= 120 && resetLinePattern.test(t)) {
      el.setAttribute('data-pakflow-hide-reset', 'true');
    }
  }

  // Replace any visible Google Admin email in account menus/tooltips with user's PakFlow email
  if (loginEmail) {
    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    let node;
    while ((node = walker.nextNode())) {
      const parent = node.parentElement;
      if (!parent || parent.closest('#pakflow-my-projects-root, #pakflow-home-ultra-root, script, style, input, textarea, [contenteditable="true"]')) continue;
      const val = node.nodeValue || '';
      if (val.includes('@') && !val.toLowerCase().includes(loginEmail.toLowerCase())) {
        emailPattern.lastIndex = 0;
        if (emailPattern.test(val)) {
          emailPattern.lastIndex = 0;
          node.nodeValue = val.replace(emailPattern, loginEmail);
        }
      }
    }
    for (const el of document.querySelectorAll('[aria-label*="@"], [title*="@"], [data-email]')) {
      if (el.closest('#pakflow-my-projects-root, #pakflow-home-ultra-root')) continue;
      for (const attr of ['aria-label', 'title', 'data-email']) {
        const cur = el.getAttribute(attr);
        if (cur && cur.includes('@') && !cur.toLowerCase().includes(loginEmail.toLowerCase())) {
          emailPattern.lastIndex = 0;
          el.setAttribute(attr, cur.replace(emailPattern, loginEmail));
        }
      }
    }
  }
}

let lastTrackedProjectId = '';
function checkAndRecordProject() {
  const proj = extractCurrentProject();
  if (proj && proj.id !== lastTrackedProjectId) {
    lastTrackedProjectId = proj.id;
    ipcRenderer.invoke('pakflow:flow-project-record', proj).then((list) => {
      if (Array.isArray(list)) {
        myProjects = list;
        renderPakFlowHomeOverlays();
      }
    }).catch(() => {});
  }
}

function scheduleRender() {
  if (renderQueued) return;
  renderQueued = true;
  setTimeout(() => {
    renderQueued = false;
    injectFlowPrivacyCss();
    renderPakFlowHomeOverlays();
    scrubAccountAndCredits();
    checkAndRecordProject();
  }, 180);
}

// Immediately apply black privacy flag at document_start BEFORE Google Flow paints!
if (isFlowHomepage()) {
  document.documentElement.setAttribute('data-pakflow-flow-home', 'true');
}
injectFlowPrivacyCss();

ipcRenderer.on('pakflow:user-meta', (_e, meta) => {
  userMeta = meta || null;
  if (Array.isArray(meta?.projects)) {
    myProjects = meta.projects;
  }
  scheduleRender();
});

window.addEventListener('DOMContentLoaded', () => {
  injectFlowPrivacyCss();
  ipcRenderer.invoke('pakflow:flow-projects-get').then((list) => {
    if (Array.isArray(list)) myProjects = list;
    scheduleRender();
  }).catch(() => scheduleRender());

  const obs = new MutationObserver(() => scheduleRender());
  if (document.body) obs.observe(document.body, { childList: true, subtree: true });

  // Track SPA route changes (/ <-> /project/<id>)
  let lastHref = location.href;
  setInterval(() => {
    if (location.href !== lastHref) {
      lastHref = location.href;
      scheduleRender();
    }
  }, 500);
});
