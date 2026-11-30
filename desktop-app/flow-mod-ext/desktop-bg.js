'use strict';

try {
  importScripts('projects-store.js');
} catch (_) {}

let creditDeductInFlight = false;
let lastCreditDeductMs = 0;

function bgGet(keys) {
  return new Promise((resolve) => {
    try {
      chrome.storage.local.get(keys, (st) => resolve(st || {}));
    } catch (_) {
      resolve({});
    }
  });
}

function bgSet(obj) {
  return new Promise((resolve) => {
    try {
      chrome.storage.local.set(obj, () => resolve());
    } catch (_) {
      resolve();
    }
  });
}

async function deductCreditsOnServer(rawAmount) {
  const now = Date.now();
  if (creditDeductInFlight || now - lastCreditDeductMs < 2500) {
    return { ok: true, deduped: true };
  }
  creditDeductInFlight = true;
  lastCreditDeductMs = now;
  try {
    const st = await bgGet([
      'userToken', 'pakflow_token', 'flow_token', 'authToken', 'token',
      'pakflowWorkingOrigin', 'apiBase', 'connectedFromSite', 'user', 'credits', 'creditsTotal',
    ]);
    const tok = st.userToken || st.pakflow_token || st.flow_token || st.authToken || st.token || '';
    if (!tok) return { ok: false, error: 'Not authenticated' };
    const origin = String(st.pakflowWorkingOrigin || st.apiBase || st.connectedFromSite || 'https://flowbypak.com').replace(/\/+$/, '');
    let reqAmt = Math.round(Number(rawAmount));
    if (!Number.isFinite(reqAmt) || reqAmt < 1 || reqAmt > 200) reqAmt = 20;

    const res = await fetch(`${origin}/api/user/deduct-credits?ext_v=2.0`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        Authorization: `Bearer ${tok}`,
        'X-PakFlow-Client': 'desktop',
        'X-PakFlow-Extension-Version': '2.0',
      },
      body: JSON.stringify({ amount: reqAmt }),
    });
    const data = await res.json().catch(() => ({}));
    if (res.ok && typeof data.credits === 'number') {
      const nextCredits = Math.max(0, Math.round(data.credits));
      const nextUser = Object.assign({}, st.user || {}, { credits: nextCredits });
      await bgSet({ credits: nextCredits, fakeBalance: nextCredits, user: nextUser, pakflow_user: nextUser });
      return { ok: true, credits: nextCredits };
    }
    return { ok: false, status: res.status };
  } catch (err) {
    return { ok: false, error: err && err.message ? err.message : 'Credit sync failed' };
  } finally {
    creditDeductInFlight = false;
  }
}

chrome.runtime.onMessage.addListener((msg, _sender, sendResponse) => {
  if (!msg || typeof msg !== 'object') return false;

  if (msg.type === 'PAKFLOW_DEDUCT_CREDITS') {
    if (msg.projectId && globalThis.PakFlowProjects && typeof globalThis.PakFlowProjects.save === 'function') {
      globalThis.PakFlowProjects.save(() => Promise.resolve('default'), {
        id: String(msg.projectId),
        rawId: msg.rawId ? String(msg.rawId) : String(msg.projectId),
        url: msg.url ? String(msg.url) : '',
        prompt: msg.prompt ? String(msg.prompt) : '',
        confirmed: true,
      }).catch(() => {});
    }
    deductCreditsOnServer(msg.amount).then((res) => sendResponse(res));
    return true;
  }

  if (msg.type === 'PAKFLOW_CONFIRM_ACTIVE_PROJECT') {
    if (msg.id && globalThis.PakFlowProjects && typeof globalThis.PakFlowProjects.save === 'function') {
      globalThis.PakFlowProjects.save(() => Promise.resolve('default'), {
        id: String(msg.id),
        rawId: msg.rawId ? String(msg.rawId) : String(msg.id),
        url: msg.url ? String(msg.url) : '',
        title: msg.title ? String(msg.title) : '',
        prompt: msg.prompt ? String(msg.prompt) : '',
        thumbnail: msg.thumbnail ? String(msg.thumbnail) : '',
        confirmed: true,
      }).then((res) => sendResponse({ ok: true, count: res?.activeSlotCount || 0 }))
        .catch(() => sendResponse({ ok: false }));
      return true;
    }
    sendResponse({ ok: false });
    return false;
  }

  if (msg.type === 'PAKFLOW_PATCH_PROJECT_META') {
    if (Array.isArray(msg.patches) && msg.patches.length > 0 && globalThis.PakFlowProjects && typeof globalThis.PakFlowProjects.patchMetadata === 'function') {
      globalThis.PakFlowProjects.patchMetadata(() => Promise.resolve('default'), msg.patches)
        .then((res) => sendResponse({ ok: true, count: res?.activeSlotCount || 0 }))
        .catch(() => sendResponse({ ok: false }));
      return true;
    }
    sendResponse({ ok: false });
    return false;
  }

  if (msg.type === 'PAKFLOW_PRUNE_DEAD_PROJECT') {
    if (msg.id && globalThis.PakFlowProjects && typeof globalThis.PakFlowProjects.remove === 'function') {
      globalThis.PakFlowProjects.remove(() => Promise.resolve('default'), String(msg.id))
        .then(() => sendResponse({ ok: true }))
        .catch(() => sendResponse({ ok: false }));
      return true;
    }
    sendResponse({ ok: false });
    return false;
  }

  if (msg.type === 'PAKFLOW_OPEN_SAVED_PROJECT') {
    sendResponse({ ok: true });
    return false;
  }

  return false;
});
