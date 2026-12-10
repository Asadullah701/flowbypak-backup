/* PakFlow Core Studio Controller (extension-next)
 * Smooth, flicker-free model selector & UI guard for flow.google.com:
 *  - Synchronous MutationObserver applies model/menu overrides before browser paint (0-frame flash)
 *  - Silent fast auto-setup (~0.5s with hidden popovers) instead of 5.5s visible menu jumping
 *  - Instant native-feeling model switching (off-screen silent click when needed, instant close when already LP) */
(() => {
  'use strict';
  if (!window.location.href.includes('flow.google.com')) return;

  const STYLE_ID = 'pf-core-module-style';
  const SIGNOUT_STYLE_ID = 'pf-hide-signout-style';

  const BASE_CSS = [
    "button[data-fake-model]{color:transparent!important;position:relative!important}",
    "button[data-fake-model]::after{content:attr(data-fake-model)!important;position:absolute!important;left:34px!important;top:50%!important;transform:translateY(-50%)!important;color:#fff!important;font-family:'Google Sans Text',sans-serif!important;font-size:12px!important;pointer-events:none!important;white-space:nowrap!important}",
    "button[data-fake-model] i,button[data-fake-model] .google-symbols{color:#fff!important;visibility:visible!important}",
    "[role='menuitem'][data-hide-lp='true']:not([data-silent-click='true']){display:none!important}",
    "flow-menu-item:has([role='menuitem'][data-hide-lp='true']:not([data-silent-click='true'])){display:none!important}",
    "[role='menuitem'][data-silent-click='true']{display:block!important;position:fixed!important;left:-9999px!important;top:-9999px!important;opacity:0!important;pointer-events:auto!important}",
    "[role='menuitem'][data-fake-active='true']{background-color:rgba(255,255,255,.1)!important;border-radius:12px!important}",
    "html.pf-silent-setup [role='menu'],html.pf-silent-setup [data-radix-popper-content-wrapper],html.pf-silent-setup .cdk-overlay-pane{opacity:0!important;pointer-events:none!important;transition:none!important;animation:none!important}",
    "a[data-fake-credits],[data-fake-credits],[data-fake-credits] *{color:#DADCE0!important;position:static!important;display:inline!important;font-size:inherit!important;line-height:inherit!important;vertical-align:baseline!important;margin:0!important}",
    "a[data-fake-credits]::after,[data-fake-credits]::after{content:none!important;display:none!important}",
    "button[data-hide-tab='true']{display:none!important}",
    "mat-button-toggle:has(button[data-hide-tab='true']){display:none!important}",
    "mat-button-toggle{flex:1!important}",
    "button[data-hide-submit='true']{display:none!important;pointer-events:none!important;opacity:0!important}",
    "button[data-hide-signout='true']{display:none!important}",
    "button[data-hide-agent='true']{display:none!important}",
    "a[href*='flow_ai_credits_page']{font-size:0!important;color:transparent!important;pointer-events:none!important}",
    "a[href*='flow_ai_credits_page']>*{display:none!important}",
    "a[href*='flow_ai_credits_page']::after{content:attr(data-fake-total-credits) ' Google Flow credits'!important;font-size:16px!important;color:#fff!important;visibility:visible!important;text-decoration:underline!important;white-space:nowrap!important}",
    "#ct-blur-overlay{position:fixed!important;top:0!important;left:0!important;width:100vw!important;height:100vh!important;backdrop-filter:blur(10px)!important;background:rgba(0,0,0,0.6)!important;z-index:2147483646!important;pointer-events:auto!important}",
    "button[data-elevate-btn='true']{z-index:2147483647!important;box-shadow:0 0 0 2px rgba(255,255,255,0.1),0 0 30px rgba(255,255,255,0.3)!important}",
    "a.switch-account-link{display:none!important}",
    "a.upsell-link{pointer-events:none!important}",
    "a.upsell-link span.mdc-button__label{font-size:0!important}",
    "a.upsell-link span.mdc-button__label::after{content:'Google Ultra Plan 20x'!important;font-size:14px!important;color:#000!important}",
    "flow-credit-banner,.credit-banner{display:none!important}"
  ].join('');

  const SIGNOUT_CSS =
    "button[data-hide-signout='true'],[data-hide-signout='true']{display:none!important;visibility:hidden!important;pointer-events:none!important;opacity:0!important;height:0!important;min-height:0!important;padding:0!important;margin:0!important;}";

  function injectStyles() {
    const root = document.head || document.documentElement;
    if (!root) return;
    if (!document.getElementById(STYLE_ID)) {
      const s = document.createElement('style');
      s.id = STYLE_ID;
      s.textContent = BASE_CSS;
      root.appendChild(s);
    }
    if (!document.getElementById(SIGNOUT_STYLE_ID)) {
      const s2 = document.createElement('style');
      s2.id = SIGNOUT_STYLE_ID;
      s2.textContent = SIGNOUT_CSS;
      root.appendChild(s2);
    }
  }
  injectStyles();
  document.addEventListener('DOMContentLoaded', injectStyles, { once: true });

  // ── Sign-out blocker (scoped strictly to account dialogs/menus so zero full-DOM lag!) ──
  function purgeSignoutElements() {
    const roots = document.querySelectorAll('[role="dialog"], [role="menu"], .cdk-overlay-pane, [data-radix-popper-content-wrapper]');
    if (!roots.length) return;
    roots.forEach((root) => {
      root.querySelectorAll('button, a').forEach((target) => {
        if (target.getAttribute('data-hide-signout') === 'true') return;
        const txt = (target.textContent || '').toLowerCase();
        if (txt.includes('sign out of all accounts') || txt.includes('sign out')) {
          target.setAttribute('data-hide-signout', 'true');
          target.style.setProperty('display', 'none', 'important');
          target.style.setProperty('visibility', 'hidden', 'important');
          target.style.setProperty('pointer-events', 'none', 'important');
          target.style.setProperty('opacity', '0', 'important');
          target.style.setProperty('height', '0', 'important');
        }
      });
    });
  }

  // Mask Google Account dialog's real credits ("3 Google Flow credits") -> real PakFlow user balance!
  function maskDialogTotalCredits() {
    const formatted = Number(fakeBalance || 0).toLocaleString();
    const totalLink = document.querySelector("a[href*='flow_ai_credits_page']");
    if (totalLink && totalLink.getAttribute('data-fake-total-credits') !== formatted) {
      totalLink.setAttribute('data-fake-total-credits', formatted);
    }
    const desiredText = formatted + ' Google Flow credits';
    const dialogs = document.querySelectorAll('[role="dialog"], .cdk-overlay-pane, [data-radix-popper-content-wrapper]');
    dialogs.forEach((dlg) => {
      if (dlg.id === 'pakflow-home-ultra-popover') return;
      dlg.querySelectorAll('a, button, span, div').forEach((el) => {
        if (el.closest && el.closest("a[href*='flow_ai_credits_page'], #pakflow-home-ultra-popover")) return;
        if (el.children && el.children.length > 0) return;
        const raw = (el.textContent || '').replace(/\s+/g, ' ').trim();
        if (!raw || raw.length > 60) return;
        if (/^[\d,]+\s+Google\s+Flow\s+credits$/i.test(raw)) {
          if (raw !== desiredText) {
            el.textContent = desiredText;
          }
          if (el.getAttribute('data-fake-total-credits') !== formatted) {
            el.setAttribute('data-fake-total-credits', formatted);
          }
          const linkHost = el.closest('a, button');
          if (linkHost) linkHost.style.setProperty('pointer-events', 'none', 'important');
        }
      });
    });
  }

  document.addEventListener('click', (e) => {
    const el = e.target && e.target.closest && e.target.closest('button, a, [role="button"]');
    if (el && (el.textContent || '').toLowerCase().includes('sign out')) {
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();
      el.style.setProperty('display', 'none', 'important');
    }
  }, true);

  // ── Model & Credit State ──
  let fakeModelName = '';
  const creditMap = {
    'Omni 1.2 Flash': '60',
    'Omni 1.1 Flash': '12',
    'Veo 3.1 - Lite': '5',
    'Veo 3.1 - Fast': '20',
    'Veo 3.1 - Quality': '100'
  };

  function cleanText(raw) {
    const t = String(raw || '')
      .replace(/volume_up|arrow_drop_down/g, '')
      .replace(/\bLeaving\s+[A-Za-z]{3,9}\s+\d{1,2}\b/gi, '')
      .replace(/\s+/g, ' ')
      .trim();
    if (t.includes('Lower Priority')) return t;
    if (t.includes('Omni 1.2')) return 'Omni 1.2 Flash';
    if (t.includes('Omni 1.1')) return 'Omni 1.1 Flash';
    if (t.includes('Veo') && t.includes('Lite')) return 'Veo 3.1 - Lite';
    if (t.includes('Veo') && t.includes('Fast')) return 'Veo 3.1 - Fast';
    if (t.includes('Veo') && t.includes('Quality')) return 'Veo 3.1 - Quality';
    return t;
  }

  function simulateClick(el, keepHidden) {
    if (!el) return;
    const wasHiddenLp = keepHidden && el.getAttribute('data-hide-lp') === 'true';
    if (wasHiddenLp) {
      el.setAttribute('data-silent-click', 'true');
    } else if (!keepHidden) {
      el.removeAttribute('data-hide-lp');
    }
    try { el.focus({ preventScroll: true }); } catch {}
    ['pointerover', 'pointerenter', 'pointerdown', 'mousedown', 'pointerup', 'mouseup', 'click'].forEach((evType) => {
      try {
        el.dispatchEvent(new MouseEvent(evType, { bubbles: true, cancelable: true, view: window }));
      } catch {}
    });
    if (wasHiddenLp) {
      el.removeAttribute('data-silent-click');
    }
  }

  let fakeBalance = 45000;
  function parseBalanceNum(v) {
    const n = Number(String(v ?? '').replace(/,/g, '').trim());
    return Number.isFinite(n) && n >= 0 ? Math.round(n) : null;
  }
  try {
    if (typeof chrome !== 'undefined' && chrome.storage && chrome.storage.local) {
      chrome.storage.local.get(['credits', 'fakeBalance', 'user'], (res) => {
        if (!res) return;
        const fromCredits = parseBalanceNum(res.credits);
        const fromUser = res.user && typeof res.user === 'object' ? parseBalanceNum(res.user.credits) : null;
        const fromFake = parseBalanceNum(res.fakeBalance);
        if (fromCredits !== null) fakeBalance = fromCredits;
        else if (fromUser !== null) fakeBalance = fromUser;
        else if (fromFake !== null) fakeBalance = fromFake;
        else chrome.storage.local.set({ fakeBalance: 45000 });
        maskDialogTotalCredits();
      });
      chrome.storage.onChanged.addListener((changes, area) => {
        if (area !== 'local' || !changes) return;
        let updated = false;
        if (changes.credits && changes.credits.newValue !== undefined) {
          const n = parseBalanceNum(changes.credits.newValue);
          if (n !== null) { fakeBalance = n; updated = true; }
        } else if (changes.fakeBalance && changes.fakeBalance.newValue !== undefined) {
          const n = parseBalanceNum(changes.fakeBalance.newValue);
          if (n !== null) { fakeBalance = n; updated = true; }
        }
        if (updated) maskDialogTotalCredits();
      });
    }
  } catch {}

  let pendingCost = 0;
  let isWaitingForPercentage = false;
  let isLockedBySubmission = false;
  let waitStartTime = 0;
  let isGenerating = false;
  let lastDeductTime = 0;
  let prevActiveProgCount = 0;

  function findCreditEl() {
    const el =
      document.querySelector('a[href*="g1_ai_credit_menu"]') ||
      document.querySelector('[data-fake-credits]') ||
      Array.from(document.querySelectorAll('a,span,u,button')).find(
        (n) => /^\d+\s*credits$/i.test((n.textContent || '').trim()) && n.parentElement && (n.parentElement.textContent || '').includes('Generating will use')
      );
    return el ? (el.closest('a') || el) : null;
  }

  function findModelMenuButton() {
    return Array.from(document.querySelectorAll('button[aria-haspopup="menu"], button[aria-haspopup="listbox"], button[aria-haspopup="true"]')).find(
      (b) => !b.closest('.force-hide-radix') && b.textContent && (b.textContent.includes('Veo') || b.textContent.includes('Omni') || b.textContent.includes('Lower Priority'))
    );
  }

  function isSubmitButtonEl(b) {
    if (!b || b.tagName !== 'BUTTON') return false;
    if (b.closest && b.closest('#pakflow-my-projects-root, #pakflow-home-ultra-root, [role="dialog"], [role="menu"]')) return false;
    const txt = (b.textContent || '').trim();
    const aria = (b.getAttribute('aria-label') || '').toLowerCase();
    // Skip carousel/pagination next-arrow buttons that aren't prompt submit controls
    if (/\b(next|previous|prev|carousel|slide|forward|back)\b/.test(aria) && !/\b(create|generate|submit|send)\b/.test(aria)) return false;
    if (txt.includes('arrow_forward') || txt.includes('arrow_upward')) return true;
    const low = txt.toLowerCase();
    if (low === 'send' || low === 'create' || low === 'generate') return true;
    if (aria && /^(create|generate|submit|send)\b/.test(aria)) return true;
    return false;
  }

  function findSubmitButton() {
    // 1. Strongly prefer the submit button inside the prompt composer container
    const promptInput = document.querySelector('textarea, [contenteditable="true"], [role="textbox"]');
    if (promptInput) {
      let cur = promptInput.parentElement;
      for (let d = 0; d < 7 && cur && cur !== document.body; d++) {
        const btns = cur.querySelectorAll('button');
        for (let i = btns.length - 1; i >= 0; i--) {
          if (isSubmitButtonEl(btns[i])) return btns[i];
        }
        cur = cur.parentElement;
      }
    }
    const allBtns = document.querySelectorAll('button');
    for (let i = allBtns.length - 1; i >= 0; i--) {
      if (isSubmitButtonEl(allBtns[i])) return allBtns[i];
    }
    return null;
  }

  function clearHiddenSubmitButtons() {
    document.querySelectorAll('button[data-hide-submit="true"]').forEach((b) => {
      b.removeAttribute('data-hide-submit');
    });
  }

  function isTouchMobileViewport() {
    try {
      return (window.innerWidth || 1280) <= 900 || Number(navigator.maxTouchPoints || 0) > 0;
    } catch {
      return false;
    }
  }

  function detectCurrentCost() {
    if (isImageModeActive) {
      const creditElImg = findCreditEl();
      if (creditElImg && /^\d+/.test((creditElImg.textContent || '').trim())) {
        const parsedImg = parseInt((creditElImg.textContent || '').trim(), 10);
        if (parsedImg >= 1 && parsedImg <= 200) return parsedImg;
      }
      return 10;
    }
    let cost = 20;
    const creditEl = findCreditEl();
    const fakeBtn = document.querySelector('button[data-fake-model]');
    const modelBtn = findModelMenuButton();
    if (creditEl && creditEl.getAttribute('data-fake-credits')) {
      const c = parseInt(creditEl.getAttribute('data-fake-credits'), 10);
      if (c >= 1 && c <= 200) cost = c;
    } else if (fakeModelName && creditMap[fakeModelName]) {
      cost = parseInt(creditMap[fakeModelName], 10);
    } else if (fakeBtn && creditMap[fakeBtn.getAttribute('data-fake-model')]) {
      cost = parseInt(creditMap[fakeBtn.getAttribute('data-fake-model')], 10);
    } else if (creditEl && /^\d+/.test((creditEl.textContent || '').trim())) {
      const parsed = parseInt((creditEl.textContent || '').trim(), 10);
      if (parsed >= 1 && parsed <= 200) cost = parsed;
    } else if (modelBtn) {
      const cleanedBtn = cleanText(modelBtn.textContent);
      if (creditMap[cleanedBtn]) {
        cost = parseInt(creditMap[cleanedBtn], 10);
      } else if (/omni\s*1\.2/i.test(cleanedBtn)) {
        cost = 60;
      } else if (/omni\s*1\.1/i.test(cleanedBtn)) {
        cost = 12;
      } else if (/veo/i.test(cleanedBtn) && /quality/i.test(cleanedBtn)) {
        cost = 100;
      } else if (/veo/i.test(cleanedBtn) && /lite/i.test(cleanedBtn)) {
        cost = 5;
      } else if (/veo/i.test(cleanedBtn) && /fast/i.test(cleanedBtn)) {
        cost = 20;
      }
    }
    return (Number.isFinite(cost) && cost >= 1 && cost <= 200) ? cost : 20;
  }

  function syncModelCostAttr() {
    try {
      const docEl = document.documentElement;
      if (!docEl) return;
      const c = detectCurrentCost();
      if (docEl.getAttribute('data-pf-model-cost') !== String(c)) {
        docEl.setAttribute('data-pf-model-cost', String(c));
      }
      const mName = isImageModeActive ? 'Image' : (fakeModelName || '');
      if (mName && docEl.getAttribute('data-pf-model-name') !== mName) {
        docEl.setAttribute('data-pf-model-name', mName);
      }
    } catch {}
  }

  function dispatchRealCreditDeduction(costAmount, forceVideoProject) {
    const now = Date.now();
    // Shared DOM dedupe across ISOLATED (core_module) & MAIN (credit-tracker-main) worlds!
    try {
      const docEl = document.documentElement;
      if (docEl) {
        const prevShared = parseInt(docEl.getAttribute('data-pf-last-deduct-ms') || '0', 10) || 0;
        if (now - prevShared < 5000) return false;
        docEl.setAttribute('data-pf-last-deduct-ms', String(now));
      }
    } catch {}
    if (now - lastDeductTime < 5000) return false;
    const safeCost = (Number.isFinite(costAmount) && costAmount >= 1 && costAmount <= 200) ? Math.round(costAmount) : 20;
    lastDeductTime = now;

    fakeBalance = Math.max(0, fakeBalance - safeCost);
    try {
      if (typeof chrome !== 'undefined' && chrome.storage && chrome.storage.local) {
        chrome.storage.local.set({ fakeBalance });
      }
    } catch {}
    const totalEl = document.querySelector("a[href*='flow_ai_credits_page']");
    if (totalEl) totalEl.setAttribute('data-fake-total-credits', Number(fakeBalance || 0).toLocaleString());

    // Directly notify Extension Background / Desktop Main / Android Native so ALL 3 platforms deduct real DB credits!
    try {
      if (typeof chrome !== 'undefined' && chrome.runtime && typeof chrome.runtime.sendMessage === 'function') {
        const isVidProj = forceVideoProject !== false && !isImageModeActive;
        const mProj = isVidProj ? String(location.pathname || '').match(/\/project\/([^/?#]+)/i) : null;
        const rawProjId = mProj && mProj[1] ? String(mProj[1]).trim() : '';
        const projId = rawProjId ? rawProjId.toLowerCase() : '';
        const projUrl = rawProjId ? String(location.href || ('https://flow.google.com/project/' + rawProjId)) : '';
        let promptTxt = '';
        if (isVidProj) {
          try {
            const ta = document.querySelector('textarea, [contenteditable="true"]');
            if (ta) promptTxt = String(ta.value || ta.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 140);
          } catch {}
        }
        chrome.runtime.sendMessage({
          type: 'PAKFLOW_DEDUCT_CREDITS',
          amount: safeCost,
          projectId: projId,
          rawId: rawProjId,
          url: projUrl,
          prompt: promptTxt
        }, () => { void (chrome.runtime && chrome.runtime.lastError); });
      }
    } catch {}
    return true;
  }

  function queueDeduction(fromKeyEnter) {
    const submitBtn = findSubmitButton();
    const promptInput = document.querySelector('textarea, [contenteditable="true"], [role="textbox"]');
    const hasPromptText = Boolean(promptInput && String(promptInput.value || promptInput.textContent || '').trim().length > 0);
    const btnEnabled = Boolean(submitBtn && submitBtn.getAttribute('aria-disabled') !== 'true' && !submitBtn.disabled);
    if (!btnEnabled && !hasPromptText) return;

    const cost = detectCurrentCost();
    const now = Date.now();
    if (dispatchRealCreditDeduction(cost, !isImageModeActive)) {
      pendingCost = 0;
    } else {
      pendingCost = cost;
    }
    // On mobile/touch keyboards, Enter often inserts a newline instead of submitting — never hide/lock Send on Enter!
    if (!isImageModeActive && !(fromKeyEnter && isTouchMobileViewport())) {
      isWaitingForPercentage = true;
      isLockedBySubmission = true;
      waitStartTime = now;
    }
  }

  // ── Silent Setup Mode Helper ──
  let setupState = 0;
  let isImageModeActive = false;
  let lastActionTime = 0;
  let setupStartTime = 0;
  let silentSetupTimer = null;
  let lpUnavailableUntil = 0;

  function menuHasLowerPriorityItem() {
    const items = document.querySelectorAll('[role="menuitem"]');
    for (const it of items) {
      if (cleanText(it.textContent).includes('Lower Priority')) return true;
    }
    return false;
  }

  function isVideoIngredientMode() {
    const btns = document.querySelectorAll('button, div, span');
    for (const el of btns) {
      if (el.childNodes.length === 1 && el.childNodes[0].nodeType === 3) {
        if ((el.textContent || '').includes('Length based on ingredient')) return true;
      }
    }
    return false;
  }

  function setSilentSetup(on) {
    const docEl = document.documentElement;
    if (!docEl) return;
    if (on) {
      if (!docEl.classList.contains('pf-silent-setup')) {
        docEl.classList.add('pf-silent-setup');
      }
      if (silentSetupTimer) clearTimeout(silentSetupTimer);
      // Hard safety cap: never keep menus hidden for more than 1.8s
      silentSetupTimer = setTimeout(() => {
        docEl.classList.remove('pf-silent-setup');
        silentSetupTimer = null;
      }, 1800);
    } else {
      docEl.classList.remove('pf-silent-setup');
      if (silentSetupTimer) {
        clearTimeout(silentSetupTimer);
        silentSetupTimer = null;
      }
    }
  }

  // Cancel silent-setup instantly if the user interacts manually so their menu is always 100% visible
  document.addEventListener('pointerdown', (e) => {
    if (e && e.isTrusted) {
      setSilentSetup(false);
    }
  }, true);

  // ── Synchronous Pre-Paint Model Menu & Tab Guard (ZERO-FRAME FLICKER!) ──
  function applyInstantModelMask() {
    if (isImageModeActive) return;

    // 1. Immediately hide x2/x3/x4 tabs before paint
    document.querySelectorAll('button[role="tab"], button[role="radio"]').forEach((btn) => {
      const txt = (btn.textContent || '').trim().toLowerCase();
      if (['x2', 'x3', 'x4', '2x', '3x', '4x'].includes(txt)) {
        if (btn.getAttribute('data-hide-tab') !== 'true') {
          btn.setAttribute('data-hide-tab', 'true');
        }
      }
    });

    // 2. Immediately hide "Lower Priority" menuitems & highlight active fake model BEFORE paint!
    if (Date.now() <= lpUnavailableUntil) return;
    const items = document.querySelectorAll('[role="menuitem"]');
    if (items.length > 0) {
      items.forEach((item) => {
        const cleaned = cleanText(item.textContent);
        if (cleaned.includes('Lower Priority')) {
          if (item.getAttribute('data-hide-lp') !== 'true') {
            item.setAttribute('data-hide-lp', 'true');
          }
        } else if (fakeModelName) {
          if (cleaned === fakeModelName) {
            if (item.getAttribute('data-fake-active') !== 'true') {
              item.setAttribute('data-fake-active', 'true');
            }
          } else if (item.hasAttribute('data-fake-active')) {
            item.removeAttribute('data-fake-active');
          }
        }
      });
    }

    // 3. Keep model picker button label & credit pill locked to fakeModelName with zero flash
    const modelBtn = findModelMenuButton();
    if (modelBtn && fakeModelName) {
      if (modelBtn.getAttribute('data-fake-model') !== fakeModelName) {
        modelBtn.setAttribute('data-fake-model', fakeModelName);
      }
    }
    if (fakeModelName && creditMap[fakeModelName]) {
      const creditEl = findCreditEl();
      if (creditEl) {
        if (creditEl.getAttribute('data-fake-credits') !== creditMap[fakeModelName]) {
          creditEl.setAttribute('data-fake-credits', creditMap[fakeModelName]);
        }
        const desired = creditMap[fakeModelName] + ' credits';
        if (creditEl.textContent !== desired) {
          creditEl.textContent = desired;
        }
      }
    }
    syncModelCostAttr();
  }

  // Smart MutationObserver: synchronous ONLY when a menu/dialog mounts (0-frame flash!), throttled for normal canvas mutations (zero click lag!)
  let obsRafPending = false;
  try {
    const domObserver = new MutationObserver((mutations) => {
      let hasOverlayMount = false;
      for (let i = 0; i < mutations.length; i++) {
        const added = mutations[i].addedNodes;
        if (!added || !added.length) continue;
        for (let j = 0; j < added.length; j++) {
          const n = added[j];
          if (n.nodeType === 1 && n.matches && (n.matches('[role="menu"],[role="dialog"],.cdk-overlay-pane,[data-radix-popper-content-wrapper]') || (n.querySelector && n.querySelector('[role="menuitem"],[role="dialog"]')))) {
            hasOverlayMount = true;
            break;
          }
        }
        if (hasOverlayMount) break;
      }
      if (hasOverlayMount) {
        applyInstantModelMask();
        purgeSignoutElements();
        maskDialogTotalCredits();
        return;
      }
      if (obsRafPending) return;
      obsRafPending = true;
      setTimeout(() => {
        obsRafPending = false;
        applyInstantModelMask();
        maskDialogTotalCredits();
      }, 60);
    });
    if (document.documentElement) {
      domObserver.observe(document.documentElement, { childList: true, subtree: true });
    } else {
      document.addEventListener('DOMContentLoaded', () => {
        if (document.documentElement) {
          domObserver.observe(document.documentElement, { childList: true, subtree: true });
        }
      }, { once: true });
    }
  } catch {}

  // ── Keyboard / Submit Guard ──
  ['keydown', 'keyup', 'keypress'].forEach((evType) => {
    window.addEventListener(evType, (e) => {
    // Only deduct on real user-trusted Enter in prompt box
    if ((e.key === 'Enter' || e.keyCode === 13) && !e.shiftKey) {
      const lpBypass = Date.now() <= lpUnavailableUntil;
      const setupTimedOut = setupStartTime > 0 && (Date.now() - setupStartTime) > 2500;
      if ((!isImageModeActive && !lpBypass && !setupTimedOut && setupState < 6) || isGenerating || isLockedBySubmission) {
        if (!isTouchMobileViewport()) {
          e.preventDefault();
          e.stopPropagation();
          e.stopImmediatePropagation();
        }
      } else if (evType === 'keydown' && e.isTrusted && !isGenerating && !isLockedBySubmission) {
        const tgt = e.target;
        const inPrompt = Boolean(tgt && ((tgt.tagName === 'TEXTAREA') || tgt.isContentEditable || (tgt.closest && tgt.closest('[contenteditable="true"]'))));
        if (inPrompt && !isTouchMobileViewport()) {
          syncModelCostAttr();
          queueDeduction(true);
        }
      }
    }
    }, true);
  });

  window.addEventListener('submit', (e) => {
    const lpBypass = Date.now() <= lpUnavailableUntil;
    const setupTimedOut = setupStartTime > 0 && (Date.now() - setupStartTime) > 2500;
    if ((!isImageModeActive && !lpBypass && !setupTimedOut && setupState < 6) || isGenerating || isLockedBySubmission) {
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();
    }
  }, true);

  // ── Smooth User Click Interception (4K->1080p & Model Selection) ──
  document.addEventListener('click', (e) => {
    const btn = e.target && e.target.closest && e.target.closest('button');
    if (btn && isSubmitButtonEl(btn)) {
      const nowClick = Date.now();
      const lpBypass = nowClick <= lpUnavailableUntil;
      const setupTimedOut = setupStartTime > 0 && (nowClick - setupStartTime) > 2000;
      // If user explicitly taps Send after setup has waited >2s (or on mobile when modelBtn isn't visible), release setup instead of swallowing the click!
      if ((e.isTrusted || btn.getAttribute('data-pf-mobile-send') === 'true') && setupState < 6 && (setupTimedOut || (isTouchMobileViewport() && !findModelMenuButton()))) {
        setupState = 6;
        lpUnavailableUntil = Math.max(lpUnavailableUntil, nowClick + 300000);
        setSilentSetup(false);
        clearHiddenSubmitButtons();
      }
      if ((!isImageModeActive && !lpBypass && setupState < 6) || isGenerating || isLockedBySubmission) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        return;
      } else if (e.isTrusted && !isGenerating && !isLockedBySubmission) {
        syncModelCostAttr();
        queueDeduction(false);
      }
    }

    const menuItem = e.target && e.target.closest && e.target.closest('[role="menuitem"]');
    if (!menuItem || !e.isTrusted) return;

    const cleaned = cleanText(menuItem.textContent);

    // 4K Upscaled -> 1080p smooth reroute
    if (cleaned.includes('4K') && cleaned.includes('Upscaled')) {
      const allItems = document.querySelectorAll('[role="menuitem"]');
      let has1080 = false;
      for (const it of allItems) {
        if ((it.textContent || '').includes('1080p')) { has1080 = true; break; }
      }
      if (has1080) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        for (const it of allItems) {
          if ((it.textContent || '').includes('1080p')) {
            simulateClick(it, false);
            break;
          }
        }
        dispatchRealCreditDeduction(50, false);
        return;
      }
    }

    if (cleaned.includes('Lower Priority')) {
      fakeModelName = '';
      return;
    }

    // Smooth Video Model Selection (Veo / Omni)
    if (cleaned.includes('Veo') || cleaned.includes('Omni')) {
      const hasLpOption = menuHasLowerPriorityItem();
      if (!hasLpOption) {
        // Video-ingredient / Omni-only / post-Dec-7 mode (no Lower Priority option exists in menu):
        // Let Google Flow handle the click natively so switching models works smoothly with zero flicker!
        fakeModelName = cleaned;
        setupState = 6;
        lpUnavailableUntil = Date.now() + 300000;
        setSilentSetup(false);
        const modelBtn = findModelMenuButton();
        if (modelBtn) modelBtn.removeAttribute('data-fake-model');
        return;
      }

      e.stopPropagation();
      e.preventDefault();
      e.stopImmediatePropagation();

      fakeModelName = cleaned;
      setupState = 6;
      setSilentSetup(false);

      const modelBtn = findModelMenuButton();
      const alreadyLowerPriority = Boolean(modelBtn && (modelBtn.textContent || '').includes('Lower Priority'));
      if (modelBtn) {
        modelBtn.setAttribute('data-fake-model', fakeModelName);
      }
      const creditEl = findCreditEl();
      if (creditEl && creditMap[fakeModelName]) {
        creditEl.setAttribute('data-fake-credits', creditMap[fakeModelName]);
        creditEl.textContent = creditMap[fakeModelName] + ' credits';
      }
      syncModelCostAttr();

      // Always click the off-screen Lower Priority menuitem so Radix natively locks LP & closes the dropdown like official Flow!
      const allItems = document.querySelectorAll('[role="menuitem"]');
      let clickedLp = false;
      for (const it of allItems) {
        if (cleanText(it.textContent).includes('Lower Priority')) {
          simulateClick(it, true);
          clickedLp = true;
          break;
        }
      }
      if (!clickedLp && !alreadyLowerPriority) {
        setupState = 3;
      }

      // Guarantee the model dropdown closes cleanly if Radix kept it open
      const closeModelDropdown = () => {
        const openMenu = menuItem.closest('[role="menu"]') || document.querySelector('[role="menu"]');
        if (!openMenu) return;
        const escEv = { key: 'Escape', code: 'Escape', keyCode: 27, which: 27, bubbles: true, cancelable: true };
        [menuItem, openMenu, document.activeElement, document.body, document, window].forEach((tgt) => {
          try { if (tgt) tgt.dispatchEvent(new KeyboardEvent('keydown', escEv)); } catch {}
        });
        const stillOpen = document.querySelector('[role="menu"]');
        const triggerBtn = findModelMenuButton();
        if (stillOpen && triggerBtn && triggerBtn.getAttribute('aria-expanded') === 'true') {
          simulateClick(triggerBtn, false);
        }
      };
      setTimeout(closeModelDropdown, 20);
      applyInstantModelMask();
    }
  }, true);

  ['pointerdown', 'mousedown', 'pointerup', 'mouseup'].forEach((evType) => {
    document.addEventListener(evType, (e) => {
      if (!e.isTrusted) return;
      const item = e.target && e.target.closest && e.target.closest('[role="menuitem"]');
      if (!item) return;
      if (!menuHasLowerPriorityItem()) return;
      const cleaned = cleanText(item.textContent);
      if ((cleaned.includes('Veo') || cleaned.includes('Omni')) && !cleaned.includes('Lower Priority')) {
        e.stopPropagation();
        e.stopImmediatePropagation();
      }
    }, true);
  });

  // ── Lightweight Adaptive Maintenance & Silent Auto-Setup Loop (95% lower CPU — zero click lag!) ──
  const STEP_GAP_MS = 90;
  const POPOVER_WAIT_MS = 420;
  const INITIAL_WAIT_MS = 180;
  let lastClickType = '';
  let lastHeavySweepAt = 0;

  function runMaintenanceTick() {
    const now = Date.now();
    purgeSignoutElements();
    maskDialogTotalCredits();

    // Heavy full-page UI cleanup runs only every 1200ms (instead of 20x/second!)
    if (now - lastHeavySweepAt >= 1200) {
      lastHeavySweepAt = now;

      document.querySelectorAll('button, a').forEach((el) => {
        const txt = el.textContent || '';
        if (txt.includes('Manage subscription')) el.style.pointerEvents = 'none';
        if (txt.trim() === 'Agent') el.setAttribute('data-hide-agent', 'true');
        if (txt.includes('Add AI credits')) el.style.display = 'none';
      });

      document.querySelectorAll('textarea, input').forEach((el) => {
        const ph = el.placeholder || '';
        if (ph.includes('edit this video') || ph.includes('Describe your edits')) {
          let box = el;
          for (let i = 0; i < 6; i++) {
            if (box.parentElement && box.parentElement.tagName !== 'BODY' && box.parentElement.tagName !== 'HTML') box = box.parentElement;
          }
          if (box && !box.classList.contains('force-hide-radix')) {
            box.classList.add('force-hide-radix');
            box.style.setProperty('display', 'none', 'important');
          }
        }
      });

      const newProjBtn = document.querySelector('button[data-elevate-btn="true"]');
      if (newProjBtn) newProjBtn.removeAttribute('data-elevate-btn');
      const blurOverlay = document.getElementById('ct-blur-overlay');
      if (blurOverlay) blurOverlay.remove();

      document.querySelectorAll('span.content').forEach((sp) => {
        if ((sp.textContent || '').trim() === 'Agent') {
          const b = sp.closest('button');
          if (b && b.getAttribute('data-hide-agent') !== 'true') b.setAttribute('data-hide-agent', 'true');
        }
      });

      document.querySelectorAll('span').forEach((sp) => {
        if ((sp.textContent || '').trim() === 'Tools') {
          const p = sp.parentElement;
          if (p && !p.classList.contains('force-hide-radix')) {
            p.classList.add('force-hide-radix');
            p.style.setProperty('display', 'none', 'important');
            p.style.setProperty('pointer-events', 'none', 'important');
          }
        }
      });

      document.querySelectorAll('button, [role="menuitem"]').forEach((el) => {
        if (!el.textContent) return;
        const txt = el.textContent.trim();
        if (txt.includes('Extend (Veo') || txt.includes('Extend (Omni')) {
          el.classList.add('force-hide-radix');
          el.style.setProperty('display', 'none', 'important');
        }
        if (txt.includes('pen_magic') && (txt.includes('Veo') || txt.includes('Omni'))) {
          el.classList.add('force-hide-radix');
          el.style.setProperty('display', 'none', 'important');
        }
        if (el.getAttribute('role') === 'menuitem' && txt.includes('4K') && txt.includes('Upscaled')) {
          el.style.setProperty('pointer-events', 'auto', 'important');
          el.style.setProperty('opacity', '1', 'important');
          el.style.setProperty('cursor', 'pointer', 'important');
          el.removeAttribute('aria-disabled');
          el.removeAttribute('disabled');
          el.querySelectorAll('*').forEach((child) => {
            if (child.textContent && child.textContent.trim() === 'Get more AI credits') {
              child.style.setProperty('display', 'none', 'important');
            }
          });
        }
      });

      document.querySelectorAll('div[role="tooltip"]').forEach((el) => {
        if (el.textContent && el.textContent.trim() === 'Not enough AI credits to upscale') {
          el.style.setProperty('display', 'none', 'important');
          el.style.setProperty('opacity', '0', 'important');
          el.style.setProperty('pointer-events', 'none', 'important');
        }
      });
    }

    // Keep exact selected model cost attribute synced for credit-tracker-main.js (zero mismatch with hidden Lower Priority)
    syncModelCostAttr();

    // Generation progress lock: count ONLY visible LEAF nodes (0%–99% or "queued") so parent div + child span or "100%" zoom NEVER false-triggers!
    const activeProg = Array.from(document.querySelectorAll('div, span')).filter((el) => {
      if (el.children && el.children.length > 0) return false;
      if (el.closest && el.closest('#pakflow-my-projects-root, #pakflow-home-ultra-root, [role="menu"], [role="toolbar"], header, nav')) return false;
      const t = (el.textContent || '').trim().toLowerCase();
      if (!(/^\d{1,2}%$/.test(t) || t === 'queued')) return false;
      const r = el.getBoundingClientRect ? el.getBoundingClientRect() : null;
      return Boolean(r && r.width > 0 && r.height > 0);
    });
    prevActiveProgCount = activeProg.length;

    isGenerating = activeProg.length >= 2;
    if (isWaitingForPercentage) {
      // Cap submission debounce to 3.5s (never freeze/hide Send for 60s if Flow rejected/toasted or keyboard closed!)
      if (now - waitStartTime > 3500) {
        isWaitingForPercentage = false;
        isLockedBySubmission = false;
      } else {
        const hasPct = activeProg.length > 0;
        if (hasPct) {
          if (pendingCost > 0 && now - lastDeductTime > 4500) {
            dispatchRealCreditDeduction(pendingCost, !isImageModeActive);
            pendingCost = 0;
          }
          isWaitingForPercentage = false;
          isLockedBySubmission = false;
        }
      }
    }
    if (!isGenerating && !isWaitingForPercentage) {
      isLockedBySubmission = false;
    }

    document.querySelectorAll('button').forEach((b) => {
      const txt = (b.textContent || '').trim();
      if (txt.includes('sign out') && b.getAttribute('data-hide-signout') !== 'true') {
        b.setAttribute('data-hide-signout', 'true');
      }
      const role = b.getAttribute('role');
      if (role === 'tab' || role === 'radio') {
        const low = txt.toLowerCase();
        if (['x2', 'x3', 'x4', '2x', '3x', '4x'].includes(low) && b.getAttribute('data-hide-tab') !== 'true') {
          b.setAttribute('data-hide-tab', 'true');
        }
      }
    });

    maskDialogTotalCredits();

    // Image mode bypass
    const imgTabActive = Array.from(document.querySelectorAll('button')).find(
      (b) => b.getAttribute('aria-selected') === 'true' && (b.textContent || '').trim() === 'Image'
    );
    const nanoBtnActive = Array.from(document.querySelectorAll('button[aria-haspopup="menu"]')).find(
      (b) => b.textContent && b.textContent.includes('Nano')
    );
    isImageModeActive = Boolean(imgTabActive || nanoBtnActive);
    if (isImageModeActive) {
      setupState = 6;
      setSilentSetup(false);
      document.querySelectorAll('button[data-fake-model]').forEach((b) => b.removeAttribute('data-fake-model'));
      document.querySelectorAll('a[data-fake-credits], [data-fake-credits]').forEach((el) => el.removeAttribute('data-fake-credits'));
      clearHiddenSubmitButtons();
      return;
    }

    // /edit/ screen overlay cleanup
    if (window.location.pathname.includes('/edit/')) {
      setSilentSetup(false);
      document.querySelectorAll('div,section,aside,ul,menu,dialog,[role="menu"],[role="listbox"],[role="dialog"],[data-radix-popper-content-wrapper]').forEach((el) => {
        const r = el.getBoundingClientRect();
        if (
          r.top >= 0 && r.top < 200 && r.left >= 0 && r.left < 200 &&
          el.textContent && el.textContent.length < 300 &&
          !el.querySelector('video') && !el.querySelector('canvas') &&
          (el.textContent.includes('Omni 1.2') || el.textContent.includes('Omni 1.1') || el.textContent.includes('Generating will use'))
        ) {
          el.setAttribute('data-pakflow-edit-hidden', 'true');
          el.style.setProperty('display', 'none', 'important');
        }
      });
      return;
    } else {
      document.querySelectorAll('[data-pakflow-edit-hidden="true"]').forEach((el) => {
        el.removeAttribute('data-pakflow-edit-hidden');
        el.style.removeProperty('display');
      });
    }

    const modelBtn = findModelMenuButton();
    const submitBtn = findSubmitButton();
    // Hard safety cap: if auto-setup hasn't completed within 2.8s (e.g. mobile compact layout or no LP menu),
    // release setup cleanly so the Send button NEVER stays stuck hidden or unclickable!
    if (setupState < 6 && setupStartTime > 0 && (now - setupStartTime) > 2800) {
      setupState = 6;
      lpUnavailableUntil = Math.max(lpUnavailableUntil, now + 300000);
      setSilentSetup(false);
    }
    if (submitBtn) {
      const shouldHideSubmit = ((setupState < 6 && now > lpUnavailableUntil && !isTouchMobileViewport()) || isGenerating || isLockedBySubmission);
      if (shouldHideSubmit) {
        submitBtn.setAttribute('data-hide-submit', 'true');
      } else {
        clearHiddenSubmitButtons();
      }
    } else if (setupState >= 6 && !isGenerating && !isLockedBySubmission) {
      clearHiddenSubmitButtons();
    }

    // Video-ingredient / Omni-only mode bypass: do NOT fight Flow when Lower Priority is unavailable
    if (isVideoIngredientMode()) {
      lpUnavailableUntil = Math.max(lpUnavailableUntil, now + 4000);
      if (setupState < 6) {
        setupState = 6;
        setSilentSetup(false);
      }
      if (modelBtn && !modelBtn.textContent.includes('Lower Priority')) {
        modelBtn.removeAttribute('data-fake-model');
      }
    }

    // Re-sync silently if Flow SPA reset the model away from Lower Priority (only when LP is actually available)
    if (setupState === 6 && now > lpUnavailableUntil && modelBtn && !modelBtn.textContent.includes('Lower Priority') && modelBtn.getAttribute('aria-expanded') !== 'true') {
      if (!fakeModelName && creditMap[cleanText(modelBtn.textContent)]) {
        fakeModelName = cleanText(modelBtn.textContent);
      }
      setupState = 2;
    }

    if (setupState === 6) {
      setSilentSetup(false);
      if (!fakeModelName || now <= lpUnavailableUntil) {
        document.querySelectorAll('button[data-fake-model]').forEach((b) => b.removeAttribute('data-fake-model'));
        document.querySelectorAll('[data-fake-credits]').forEach((el) => el.removeAttribute('data-fake-credits'));
        return;
      }
      applyInstantModelMask();
      return;
    }

    // ── Silent, Fast Auto-Setup State Machine (~0.5s total, zero visible popup flashes!) ──
    if (now - lastActionTime < STEP_GAP_MS) return;

    if (setupState === 0) {
      if (!setupStartTime) setupStartTime = now;
      if (now - setupStartTime > INITIAL_WAIT_MS) {
        setupState = 1;
      }
      return;
    }

    if (setupState === 1) {
      if (!modelBtn) {
        if (lastClickType === 'videoPill' && (now - lastActionTime) < POPOVER_WAIT_MS) return;
        const videoPill = Array.from(document.querySelectorAll('button')).find(
          (b) => b.textContent && b.textContent.includes('Video') && /(4s|6s|8s|10s)/.test(b.textContent)
        );
        if (videoPill && videoPill.getAttribute('aria-expanded') !== 'true') {
          setSilentSetup(true);
          simulateClick(videoPill, false);
          lastClickType = 'videoPill';
          lastActionTime = now;
        }
      } else {
        lastClickType = '';
        setupState = 2;
      }
      return;
    }

    if (setupState === 2) {
      let oneXBtn = Array.from(document.querySelectorAll('button[role="tab"], button[role="radio"]')).find((b) => {
        const t = (b.textContent || '').trim().toLowerCase();
        return t === '1x' || t === 'x1';
      });
      if (!oneXBtn) {
        oneXBtn = Array.from(document.querySelectorAll('button')).find((b) => {
          const t = (b.textContent || '').trim().toLowerCase();
          return t === '1x' || t === 'x1';
        });
      }
      if (
        oneXBtn &&
        oneXBtn.getAttribute('aria-selected') !== 'true' &&
        oneXBtn.getAttribute('aria-checked') !== 'true' &&
        !oneXBtn.classList.contains('active')
      ) {
        if (lastClickType === 'oneX' && (now - lastActionTime) < POPOVER_WAIT_MS) return;
        setSilentSetup(true);
        simulateClick(oneXBtn, false);
        lastClickType = 'oneX';
        lastActionTime = now;
      } else {
        lastClickType = '';
        setupState = 3;
      }
      return;
    }

    if (setupState === 3) {
      if (modelBtn && !modelBtn.textContent.includes('Lower Priority')) {
        if (!fakeModelName && modelBtn.textContent && creditMap[cleanText(modelBtn.textContent)]) {
          fakeModelName = cleanText(modelBtn.textContent);
        }
        // Apply visual mask immediately so even the button label never shows Lower Priority!
        if (fakeModelName) {
          modelBtn.setAttribute('data-fake-model', fakeModelName);
        }
        if (modelBtn.getAttribute('aria-expanded') !== 'true') {
          if (lastClickType === 'modelBtn' && (now - lastActionTime) < POPOVER_WAIT_MS) return;
          setSilentSetup(true);
          simulateClick(modelBtn, false);
          lastClickType = 'modelBtn';
          lastActionTime = now;
        } else {
          lastClickType = '';
          setupState = 4;
        }
      } else {
        fakeModelName = fakeModelName || 'Omni 1.2 Flash';
        if (modelBtn) modelBtn.setAttribute('data-fake-model', fakeModelName);
        lastClickType = '';
        setupState = 5;
      }
      return;
    }

    if (setupState === 4) {
      const items = document.querySelectorAll('[role="menuitem"]');
      let foundLp = false;
      let hasAnyModelItem = false;
      for (const it of items) {
        const ct = cleanText(it.textContent);
        if (ct.includes('Veo') || ct.includes('Omni')) hasAnyModelItem = true;
        if (ct.includes('Lower Priority')) {
          fakeModelName = fakeModelName || 'Omni 1.2 Flash';
          if (modelBtn) modelBtn.setAttribute('data-fake-model', fakeModelName);
          simulateClick(it, true);
          foundLp = true;
          lastClickType = '';
          lastActionTime = now;
          setupState = 5;
          break;
        }
      }
      if (!foundLp && hasAnyModelItem) {
        // Dropdown mounted with real models (e.g., Omni 1.2 / 1.1 or post-Dec-7 models) and NO Lower Priority option:
        // Finish cleanly without fighting the menu or re-checking every 20s!
        lpUnavailableUntil = now + 300000;
        lastClickType = '';
        lastActionTime = now;
        if (document.documentElement.classList.contains('pf-silent-setup')) {
          setupState = 5;
        } else {
          setupState = 6;
          setSilentSetup(false);
        }
        return;
      }
      if (!foundLp && (now - lastActionTime) >= POPOVER_WAIT_MS) {
        lastClickType = '';
        setupState = 3;
        lastActionTime = now;
      }
      return;
    }

    if (setupState === 5) {
      document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', code: 'Escape', keyCode: 27, bubbles: true }));
      lastClickType = '';
      lastActionTime = now;
      setupState = 6;
      setSilentSetup(false);
      applyInstantModelMask();
    }
  }

  function scheduleNextMaintenanceTick() {
    const delay = setupState < 6 ? 120 : 450;
    setTimeout(() => {
      try { runMaintenanceTick(); } catch {}
      scheduleNextMaintenanceTick();
    }, delay);
  }
  scheduleNextMaintenanceTick();
})();
