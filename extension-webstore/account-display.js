/* Show the PakFlow login email in Google's account menu and hide the credit
 * reset subtitle ("Resets on ..."). Display-only: does not switch the Google
 * session or change the extension's login data. */
(() => {
  'use strict';
  const emailPattern = /[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/g;
  const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  const resetLinePattern = /^(?:credits?\s+)?resets?\b(?:\s+(?:on|at|in|every|monthly|daily|weekly|tomorrow|today|next)\b|\s*:|\s+\d|\s+[a-z]{3,9}\s+\d)/i;
  const PAKFLOW_LOGO_URI = "data:image/png;base64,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";
  try { window.__PAKFLOW_LOGO_URI = PAKFLOW_LOGO_URI; } catch (_) {}
  const googleAvatarUrlPattern = /googleusercontent\.com\/(?:a\/|a-\/|ogw\/)/i;
  const googleBrandLogoPattern = /googlelogo|gstatic\.com\/images\/branding|brand(?:ing)?\/google/i;
  const texts = new Map(), attributes = new Map(), names = new Map(), avatarOriginalSrcs = new Map();
  let loginEmail = '', avatarMode = 'pakflow', scheduleTimer = null, styleInjected = false;
  // Synchronously hydrate cached PakFlow email & avatar mode at document_start so frame 0 has 0ms flash!
  try {
    const cachedEmail = sessionStorage.getItem('__pf_mask_email') || localStorage.getItem('__pf_mask_email') || '';
    if (validEmail.test(cachedEmail.trim())) loginEmail = cachedEmail.trim();
    const cachedMode = sessionStorage.getItem('__pf_mask_avatar_mode') || localStorage.getItem('__pf_mask_avatar_mode') || '';
    if (cachedMode === 'google' || cachedMode === 'pakflow') avatarMode = cachedMode;
  } catch (_) {}

  function applyAvatarModeAttr(mode) {
    avatarMode = mode === 'google' ? 'google' : 'pakflow';
    try {
      sessionStorage.setItem('__pf_mask_avatar_mode', avatarMode);
      localStorage.setItem('__pf_mask_avatar_mode', avatarMode);
    } catch (_) {}
    try {
      if (document.documentElement) {
        if (avatarMode === 'google') {
          document.documentElement.setAttribute('data-pakflow-avatar-mode', 'google');
        } else {
          document.documentElement.removeAttribute('data-pakflow-avatar-mode');
        }
      }
    } catch (_) {}
  }
  applyAvatarModeAttr(avatarMode);

  function normalizeText(value) {
    return String(value || '').replace(/[\u200B-\u200D\uFEFF]/g, '').replace(/\s+/g, ' ').trim();
  }

  function isResetLineText(value) {
    const norm = normalizeText(value);
    return Boolean(norm && norm.length <= 140 && resetLinePattern.test(norm));
  }

  function ensureHideResetStyle() {
    if (styleInjected && document.getElementById('pakflow-hide-reset-style')) return;
    const root = document.head || document.documentElement;
    if (!root) return;
    const style = document.createElement('style');
    style.id = 'pakflow-hide-reset-style';
    const isOgsFrame = /^ogs\.google\.com$/i.test(location.hostname);
    style.textContent =
      '[data-pakflow-hide-reset="true"]{display:none!important;visibility:hidden!important;height:0!important;min-height:0!important;max-height:0!important;margin:0!important;padding:0!important;overflow:hidden!important;opacity:0!important;pointer-events:none!important;}' +
      (isOgsFrame
        ? 'html:not([data-pf-ogs-masked="true"]) body{opacity:0!important;visibility:hidden!important;}'
        : '[role="dialog"]:not(#pakflow-home-ultra-popover):not([data-pf-dialog-masked="true"]),.cdk-overlay-pane:not([data-pf-dialog-masked="true"]):has(a[href*="flow_ai_credits_page"],a[href*="myaccount.google.com"],a.upsell-link){opacity:0!important;}') +
      'html:not([data-pakflow-avatar-mode="google"]) img[src*="googleusercontent.com/a/"],html:not([data-pakflow-avatar-mode="google"]) img[src*="googleusercontent.com/a-/"],html:not([data-pakflow-avatar-mode="google"]) img[src*="googleusercontent.com/ogw/"],html:not([data-pakflow-avatar-mode="google"]) img[alt*="Google Account" i]:not([src*="googlelogo"]),html:not([data-pakflow-avatar-mode="google"]) img[alt*="Tài khoản Google" i]:not([src*="googlelogo"]),html:not([data-pakflow-avatar-mode="google"]) a[aria-label*="Google Account" i] img:not([src*="googlelogo"]),html:not([data-pakflow-avatar-mode="google"]) button[aria-label*="Google Account" i] img:not([src*="googlelogo"]),html:not([data-pakflow-avatar-mode="google"]) a[aria-label*="Tài khoản Google" i] img:not([src*="googlelogo"]),html:not([data-pakflow-avatar-mode="google"]) button[aria-label*="Tài khoản Google" i] img:not([src*="googlelogo"]),html:not([data-pakflow-avatar-mode="google"]) [data-pakflow-top-profile="true"] img:not([src*="googlelogo"]),html:not([data-pakflow-avatar-mode="google"]) img[data-pakflow-avatar="true"]{content:url("' + PAKFLOW_LOGO_URI + '")!important;object-fit:cover!important;border-radius:50%!important;background:#0b0d14!important;}' +
      'html:not([data-pakflow-avatar-mode="google"]) [data-pakflow-avatar-host="true"]{background-image:url("' + PAKFLOW_LOGO_URI + '")!important;background-size:cover!important;background-position:center!important;background-repeat:no-repeat!important;color:transparent!important;font-size:0!important;}';
    root.appendChild(style);
    styleInjected = true;
    // Hard failsafe: never let ogs iframe stay hidden longer than 350ms
    if (isOgsFrame) {
      setTimeout(() => {
        try {
          render();
          if (document.documentElement) document.documentElement.setAttribute('data-pf-ogs-masked', 'true');
        } catch (_) {}
      }, 350);
    }
  }

  // Keep the top-right 3-dot project menu clickable so users can download/export full projects!
  function disableUltraThreeDots() {
    ensureHideResetStyle();
  }

  function readLogin() {
    try {
      if (!chrome?.runtime?.id || !chrome?.storage?.local) return;
      chrome.storage.local.get(['userEmail', 'isLoggedIn', 'pf_profile_avatar_mode', 'pf_access_policy'], state => {
        void chrome.runtime?.lastError;
        if (!state) return;
        const email = String(state.userEmail || '').trim();
        loginEmail = (state.isLoggedIn === true || state.isLoggedIn === 'true') && validEmail.test(email) ? email : '';
        try {
          if (loginEmail) {
            sessionStorage.setItem('__pf_mask_email', loginEmail);
            localStorage.setItem('__pf_mask_email', loginEmail);
          } else {
            sessionStorage.removeItem('__pf_mask_email');
            localStorage.removeItem('__pf_mask_email');
          }
        } catch (_) {}
        const modeRaw = state.pf_profile_avatar_mode || state.pf_access_policy?.profileAvatarMode || 'pakflow';
        applyAvatarModeAttr(String(modeRaw).toLowerCase());
        render();
      });
    } catch {}
  }

  function inAccountMenu(element) {
    if (!element || element.nodeType !== 1) return false;
    if (element.closest('#pakflow-my-projects-root,input,textarea,[contenteditable="true"],script,style,noscript')) return false;
    // Google can render the account menu in a dedicated account iframe.
    if (/^ogs\.google\.com$/i.test(location.hostname)) return true;
    for (let node = element, depth = 0; node && depth < 10; node = node.parentElement || node.getRootNode?.()?.host, depth++) {
      if (node.tagName === 'BODY' || node.tagName === 'HTML') break;
      if (node.querySelector && node.querySelector('a[href*="flow_ai_credits_page"],a.upsell-link,[data-fake-total-credits],a[href*="myaccount.google.com"],a[href*="accounts.google.com/Logout"]')) return true;
      const text = node.textContent || '';
      if (text.length < 3000 && /Google Flow credits|Google Ultra Plan|manage your google account|manage subscription|create avatar|visible watermarking|sign out|tài khoản google|đăng xuất/i.test(text)) return true;
      if (node.matches && node.matches('[role="dialog"],[role="menu"],.cdk-overlay-pane') && (/\b(Google|credits|ULTRA)\b/i.test(text) || emailPattern.test(text))) {
        emailPattern.lastIndex = 0;
        return true;
      }
    }
    return false;
  }

  function canHideWholeElement(el) {
    if (!el || el.nodeType !== 1) return false;
    if (el.matches('html,body,head,script,style,a,button,input,textarea,select,img,svg')) return false;
    if (el.hasAttribute('data-fake-total-credits') || el.hasAttribute('data-fake-credits')) return false;
    if (el.querySelector('a,button,input,textarea,select,img,svg,[role="button"],[role="switch"],[role="menuitem"],[data-fake-total-credits],[data-fake-credits]')) return false;
    return true;
  }

  function markHiddenResetElement(el) {
    const baseText = normalizeText(el.textContent);
    let target = el;
    while (target.parentElement && canHideWholeElement(target.parentElement) && normalizeText(target.parentElement.textContent) === baseText) {
      target = target.parentElement;
    }
    if (target.getAttribute('data-pakflow-hide-reset') !== 'true') {
      target.setAttribute('data-pakflow-hide-reset', 'true');
      target.style.setProperty('display', 'none', 'important');
    }
  }

  function scanRootForResetLines(root) {
    if (!root || !root.querySelectorAll) return;
    const elements = root.querySelectorAll('*');
    for (const el of elements) {
      if (el.getAttribute('data-pakflow-hide-reset') === 'true') continue;
      if (!isResetLineText(el.textContent)) continue;
      if (!canHideWholeElement(el)) continue;
      if (!inAccountMenu(el)) continue;
      markHiddenResetElement(el);
    }
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    let tn;
    while ((tn = walker.nextNode())) {
      const parent = tn.parentElement;
      if (!parent || parent.closest('[data-pakflow-hide-reset="true"],script,style,noscript,input,textarea,[contenteditable="true"]')) continue;
      if (!isResetLineText(tn.nodeValue)) continue;
      if (!inAccountMenu(parent)) continue;
      if (canHideWholeElement(parent) && normalizeText(parent.textContent) === normalizeText(tn.nodeValue)) {
        markHiddenResetElement(parent);
      } else {
        const prev = tn.previousSibling;
        if (prev && prev.nodeType === 1 && prev.tagName === 'BR') {
          prev.setAttribute('data-pakflow-hide-reset', 'true');
          prev.style.setProperty('display', 'none', 'important');
        }
        tn.nodeValue = '';
      }
    }
  }

  function hideCreditResetLines() {
    ensureHideResetStyle();
    if (!document.body) return;
    if (/^ogs\.google\.com$/i.test(location.hostname)) {
      scanRootForResetLines(document.body);
      return;
    }
    const roots = new Set();
    for (const container of document.querySelectorAll('[role="dialog"],[role="menu"],.cdk-overlay-pane')) {
      roots.add(container);
    }
    for (const anchor of document.querySelectorAll('a[href*="flow_ai_credits_page"],a.upsell-link,[data-fake-total-credits]')) {
      let box = anchor;
      for (let i = 0; i < 4 && box.parentElement && box.parentElement !== document.body; i++) {
        box = box.parentElement;
      }
      roots.add(box);
    }
    if (roots.size > 0) {
      for (const root of roots) scanRootForResetLines(root);
    }
  }

  function updateText(node) {
    const current = node.nodeValue || '', record = texts.get(node);
    const original = record && current === record.last ? record.original : current;
    const account = loginEmail && inAccountMenu(node.parentElement);
    if (account) updateName(node.parentElement);
    const next = account ? original.replace(emailPattern, () => loginEmail) : original;
    if (next !== current) node.nodeValue = next;
    if (next !== original) texts.set(node, {original, last: next}); else texts.delete(node);
  }

  function updateName(emailElement) {
    const candidates = [emailElement.previousElementSibling, emailElement.parentElement?.previousElementSibling];
    for (const candidate of candidates) {
      if (!candidate || candidate.matches('button,a,h1,h2,img,svg') || candidate.querySelector('button,a,img,svg,input') || candidate.children.length > 2) continue;
      const text = candidate.textContent.trim();
      if (!text || text.length > 120 || text.includes('@') || /^(google|sign out|manage subscription)$/i.test(text)) continue;
      const old = names.get(candidate);
      const original = old && candidate.textContent === old.last ? old.original : candidate.textContent;
      if (candidate.textContent !== 'PakFlow') candidate.textContent = 'PakFlow';
      names.set(candidate, {original, last: 'PakFlow'}); break;
    }
  }


  function isGoogleAvatarImg(img) {
    if (!img || img.tagName !== 'IMG') return false;
    if (img.closest && img.closest('#pakflow-my-projects-root')) return false;
    const saved = avatarOriginalSrcs.get(img);
    const rawSrc = String(saved ? saved.src : (img.getAttribute('src') || img.currentSrc || ''));
    const alt = String(img.getAttribute('alt') || '').trim();
    // NEVER replace Google's brand wordmark ("Google" logo at top-center of Account dialog) or non-square icons
    if (googleBrandLogoPattern.test(rawSrc) || /^google$/i.test(alt)) return false;
    if (googleAvatarUrlPattern.test(rawSrc)) return true;
    if (/google account|tài khoản google|profile photo|account picture/i.test(alt)) return true;
    const isSquareAvatarSize = () => {
      const r = img.getBoundingClientRect ? img.getBoundingClientRect() : null;
      if (!r || r.width < 20 || r.height < 20 || r.width > 96 || r.height > 96) return false;
      return Math.abs(r.width - r.height) <= 10;
    };
    const holder = img.closest && img.closest('a[aria-label],button[aria-label],[data-pakflow-top-profile="true"]');
    if (holder) {
      const aria = String(holder.getAttribute('aria-label') || '');
      if (/google account|tài khoản google|@/i.test(aria) || holder.getAttribute('data-pakflow-top-profile') === 'true') {
        if (isSquareAvatarSize()) return true;
      }
    }
    if (inAccountMenu(img) && isSquareAvatarSize()) return true;
    return false;
  }

  function restoreGoogleAvatars() {
    for (const [img, saved] of avatarOriginalSrcs) {
      if (!img || !img.isConnected) { avatarOriginalSrcs.delete(img); continue; }
      img.removeAttribute('data-pakflow-avatar');
      if (saved.src) img.setAttribute('src', saved.src);
      if (saved.srcset) img.setAttribute('srcset', saved.srcset);
      avatarOriginalSrcs.delete(img);
    }
    if (!document.body) return;
    for (const el of document.querySelectorAll('[data-pakflow-avatar-host="true"]')) {
      el.removeAttribute('data-pakflow-avatar-host');
    }
  }

  function replaceGoogleAvatars() {
    if (!document.body) return;
    if (avatarMode === 'google') {
      restoreGoogleAvatars();
      return;
    }
    const imgs = document.querySelectorAll('img');
    for (const img of imgs) {
      if (!isGoogleAvatarImg(img)) {
        if (img.getAttribute('data-pakflow-avatar') === 'true') {
          const saved = avatarOriginalSrcs.get(img);
          img.removeAttribute('data-pakflow-avatar');
          if (saved && saved.src) img.setAttribute('src', saved.src);
          if (saved && saved.srcset) img.setAttribute('srcset', saved.srcset);
          avatarOriginalSrcs.delete(img);
        }
        continue;
      }
      if (!avatarOriginalSrcs.has(img)) {
        const origSrc = img.getAttribute('src') || '';
        const origSrcset = img.getAttribute('srcset') || '';
        if (origSrc !== PAKFLOW_LOGO_URI) {
          avatarOriginalSrcs.set(img, { src: origSrc, srcset: origSrcset });
        }
      }
      if (img.getAttribute('data-pakflow-avatar') !== 'true') {
        img.setAttribute('data-pakflow-avatar', 'true');
      }
      if (img.getAttribute('src') !== PAKFLOW_LOGO_URI) {
        img.setAttribute('src', PAKFLOW_LOGO_URI);
      }
      if (img.hasAttribute('srcset')) {
        img.removeAttribute('srcset');
      }
    }
    // Also replace letter-only Google profile circles (accounts with no photo — BOTH top bar AND inside opened Google Account dialog!)
    const controls = document.querySelectorAll('a[aria-label*="Google Account" i],button[aria-label*="Google Account" i],a[aria-label*="Tài khoản Google" i],button[aria-label*="Tài khoản Google" i],button[aria-label*="@"],a[aria-label*="@"],[data-pakflow-top-profile="true"],[role="dialog"],.cdk-overlay-pane');
    for (const ctrl of controls) {
      if (ctrl.closest && ctrl.closest('#pakflow-my-projects-root,#pakflow-home-ultra-root')) continue;
      const isDialogRoot = Boolean(ctrl.matches && ctrl.matches('[role="dialog"],.cdk-overlay-pane'));
      if (isDialogRoot) {
        const dTxt = ctrl.textContent || '';
        if (!/@|PakFlow|Google Flow credits|Visible watermarking|Manage your Google Account/i.test(dTxt)) continue;
      } else if (ctrl.querySelector('img[data-pakflow-avatar="true"]')) {
        continue;
      }
      const circles = isDialogRoot ? Array.from(ctrl.querySelectorAll('div,span')) : [ctrl, ...ctrl.querySelectorAll('div,span')];
      for (const el of circles) {
        if (el.getAttribute('data-pakflow-avatar-host') === 'true') break;
        if (el.closest && el.closest('button[aria-label*="close" i],button[mat-dialog-close]')) continue;
        const txt = normalizeText(el.textContent);
        if (!txt || txt.length > 2 || !/^[A-Za-z0-9]{1,2}$/.test(txt)) continue;
        const r = el.getBoundingClientRect ? el.getBoundingClientRect() : null;
        if (!r || r.width < 22 || r.width > 96 || r.height < 22 || r.height > 96 || Math.abs(r.width - r.height) > 10) continue;
        const cs = window.getComputedStyle(el);
        const rad = parseFloat(cs.borderTopLeftRadius || '0') || 0;
        if (rad >= r.width * 0.35 || cs.borderRadius.includes('50%') || cs.borderRadius.includes('999')) {
          el.setAttribute('data-pakflow-avatar-host', 'true');
          break;
        }
      }
    }
  }

  function render() {
    scheduleTimer = null;
    hideCreditResetLines();
    disableUltraThreeDots();
    replaceGoogleAvatars();
    for (const [element, record] of names) {
      if (!element.isConnected) names.delete(element);
      else if (!loginEmail) { if (element.textContent === record.last) element.textContent = record.original; names.delete(element); }
    }
    for (const [node] of texts) {
      if (!node.isConnected) texts.delete(node); else updateText(node);
    }
    if (loginEmail && document.body) {
      // Only walk account dialogs/menus (or ogs.google.com iframe) instead of scanning the whole Flow canvas on every click!
      const walkRoots = /^ogs\.google\.com$/i.test(location.hostname)
        ? [document.body]
        : Array.from(document.querySelectorAll('[role="dialog"],[role="menu"],.cdk-overlay-pane,[data-radix-popper-content-wrapper]'));
      for (const walkRoot of walkRoots) {
        const walker = document.createTreeWalker(walkRoot, NodeFilter.SHOW_TEXT);
        let node;
        while ((node = walker.nextNode())) {
          const parent = node.parentElement;
          if (!parent || parent.closest('script,style,noscript,input,textarea,[contenteditable="true"]')) continue;
          if ((node.nodeValue || '').includes('@') && inAccountMenu(parent)) updateText(node);
        }
      }
    }
    // Multi-language safe: replace any email inside aria-label / title / data-email on account/avatar controls (works on Vietnam "Tài khoản Google" too)
    const candidates = new Set([
      ...document.querySelectorAll('[aria-label*="@"],[title*="@"],[data-email],[aria-label*="Google Account" i],[title*="Google Account" i]'),
      ...attributes.keys()
    ]);
    for (const element of candidates) {
      if (!element.isConnected) { attributes.delete(element); continue; }
      if (element.closest && element.closest('#pakflow-my-projects-root,#pakflow-home-ultra-root,input,textarea')) continue;
      const stored = attributes.get(element) || {};
      for (const name of ['aria-label', 'title', 'data-email']) {
        const current = element.getAttribute(name);
        if (current === null) { delete stored[name]; continue; }
        const record = stored[name], original = record && current === record.last ? record.original : current;
        emailPattern.lastIndex = 0;
        const hasEmailInAttr = emailPattern.test(original);
        emailPattern.lastIndex = 0;
        const accountLabel = hasEmailInAttr || /Google Account|Tài khoản Google/i.test(original) || inAccountMenu(element);
        let next = loginEmail && accountLabel ? original.replace(emailPattern, () => loginEmail) : original;
        if (loginEmail && /(?:Google Account|Tài khoản Google):\s*/i.test(next)) {
          const origNameMatch = original.match(/(?:Google Account|Tài khoản Google):\s*([^(@]+)(?=\s*\()/i);
          if (origNameMatch && origNameMatch[1]) {
            const rawGName = origNameMatch[1].trim();
            if (rawGName && rawGName.toLowerCase() !== 'pakflow') {
              element.setAttribute('data-pf-google-name', rawGName);
            }
          }
          next = next.replace(/((?:Google Account|Tài khoản Google):\s*)[^(@]+(?=\s*\()/i, '$1PakFlow ');
        }
        if (next !== current) element.setAttribute(name, next);
        if (next !== original) stored[name] = {original, last: next}; else delete stored[name];
      }
      if (Object.keys(stored).length) attributes.set(element, stored); else attributes.delete(element);
    }
    // Uncloak masked dialogs / ogs iframe immediately after synchronous masking (0ms original-account flash!)
    try {
      document.querySelectorAll('[role="dialog"]:not(#pakflow-home-ultra-popover):not([data-pf-dialog-masked="true"]),.cdk-overlay-pane:not([data-pf-dialog-masked="true"])').forEach(el => {
        el.setAttribute('data-pf-dialog-masked', 'true');
      });
      if (/^ogs\.google\.com$/i.test(location.hostname) && document.documentElement && document.body && document.body.children.length > 0) {
        document.documentElement.setAttribute('data-pf-ogs-masked', 'true');
      }
    } catch (_) {}
  }

  function schedule(delayMs) {
    if (scheduleTimer) return;
    scheduleTimer = setTimeout(render, typeof delayMs === 'number' ? delayMs : 180);
  }

  chrome.storage.onChanged.addListener((changes, area) => {
    if (area === 'local' && (changes.userEmail || changes.isLoggedIn || changes.pf_profile_avatar_mode || changes.pf_access_policy)) {
      readLogin();
    }
  });

  new MutationObserver(mutations => {
    let dialogRelevant = false;
    for (const m of mutations) {
      if (m.type === 'characterData') {
        if (isResetLineText(m.target?.nodeValue) || (m.target?.nodeValue || '').includes('@')) { dialogRelevant = true; break; }
      } else if (m.type === 'childList' && m.addedNodes.length) {
        for (const n of m.addedNodes) {
          if (n.nodeType === 1 && (n.matches?.('a[href*="flow_ai_credits_page"],[role="dialog"],[role="menu"],.cdk-overlay-pane,[data-radix-popper-content-wrapper]') || n.querySelector?.('a[href*="flow_ai_credits_page"],img[src*="googleusercontent.com"],[role="dialog"]'))) {
            dialogRelevant = true;
            break;
          }
        }
        if (dialogRelevant) break;
      } else if (m.type === 'attributes') {
        const tgt = m.target;
        const attrVal = tgt && tgt.getAttribute ? String(tgt.getAttribute(m.attributeName || '') || '') : '';
        if (attrVal.includes('@') || /Google Account|Tài khoản Google/i.test(attrVal) || (tgt && tgt.closest && tgt.closest('[role="dialog"],.cdk-overlay-pane'))) {
          dialogRelevant = true;
          break;
        }
      }
    }
    // Synchronous pre-paint mask for account popovers/dialogs so original Google info NEVER flashes even for 1ms!
    if (dialogRelevant) {
      if (scheduleTimer) { clearTimeout(scheduleTimer); scheduleTimer = null; }
      render();
      // One fast follow-up micro-sweep for async child text hydration inside the newly mounted dialog
      schedule(16);
    } else {
      schedule(240);
    }
  }).observe(document, {
    subtree: true,
    childList: true,
    characterData: true,
    attributes: true,
    attributeFilter: ['aria-label', 'title', 'data-email']
  });

  ensureHideResetStyle();
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => { render(); }, {once: true});
  } else {
    render();
  }
  readLogin();
})();
