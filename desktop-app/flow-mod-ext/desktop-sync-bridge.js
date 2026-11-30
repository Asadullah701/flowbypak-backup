'use strict';

// Syncs the Desktop App's authenticated PakFlow account (credits, email, plan, slot, SAPISID)
// into chrome.storage.local so all unmodified PakFlow Flow UI & credit scripts work identically to the web extension.
(() => {
  function applyDesktopPayload(data) {
    if (!data || typeof data !== 'object') return;
    try {
      const email = String(data.email || '').trim();
      const name = String(data.name || (email ? email.split('@')[0] : 'PakFlow')).trim();
      const plan = String(data.plan || 'pro').toLowerCase();
      const credits = Number(data.credits ?? 0);
      const creditsTotal = Number(data.creditsTotal ?? credits);
      const slotNum = Number(data.activeSlot || 1);
      const token = String(data.token || '').trim();
      const sapisid = String(data.sapisid || '').trim();
      const apiBase = String(data.apiBase || 'https://flowbypak.com').replace(/\/+$/, '');
      const userObj = {
        id: data.userId || null,
        email,
        name,
        plan,
        credits,
        creditsTotal,
        daysRemaining: Number(data.daysRemaining ?? 30),
        status: 'active',
      };

      const payload = {
        isLoggedIn: Boolean(email && token),
        userEmail: email,
        userName: name,
        userPlan: plan,
        plan,
        credits,
        fakeBalance: credits,
        creditsTotal,
        user: userObj,
        pakflow_user: userObj,
        token,
        authToken: token,
        userToken: token,
        pakflow_token: token,
        flow_token: token,
        activeSlot: 'slot_' + slotNum,
        lastInjectedSlot: slotNum,
        launchMode: slotNum >= 11 ? 'nano_banana' : 'google_flow',
        apiBase,
        apiBaseUrl: apiBase,
        connectedFromSite: apiBase,
        pakflowWorkingOrigin: apiBase,
        portalUrl: apiBase,
        pf_projects_owner_email: email,
        flowSessionDetached: false,
        pf_flow_lock_state: { locked: false },
      };
      if (sapisid) {
        payload.pf_flow_sapisid_str = sapisid;
      }
      if (data.savedProjectsBlob && typeof data.savedProjectsBlob === 'object') {
        if (data.savedProjectsBlob.myProjectsUnified) payload.myProjectsUnified = data.savedProjectsBlob.myProjectsUnified;
        if (data.savedProjectsBlob.myProjectsByIp) payload.myProjectsByIp = data.savedProjectsBlob.myProjectsByIp;
        if (data.savedProjectsBlob.myProjectServerOwnersByIp) payload.myProjectServerOwnersByIp = data.savedProjectsBlob.myProjectServerOwnersByIp;
      }

      if (chrome && chrome.storage && chrome.storage.local) {
        chrome.storage.local.set(payload);
      }
    } catch (_) {}
  }

  window.addEventListener('message', (ev) => {
    if (!ev || ev.source !== window || !ev.data) return;
    if (ev.data.type === '__PAKFLOW_DESKTOP_SYNC__' && ev.data.payload) {
      applyDesktopPayload(ev.data.payload);
    }
  });

  // Notify preload-flow.js that desktop-sync-bridge is ready to receive initial user metadata
  try {
    window.postMessage({ type: '__PAKFLOW_DESKTOP_BRIDGE_READY__' }, '*');
  } catch (_) {}

  // Forward credit & My Projects updates from chrome.storage.local back to Electron main vault
  try {
    if (chrome && chrome.storage && chrome.storage.onChanged) {
      chrome.storage.onChanged.addListener((changes, area) => {
        if (area !== 'local' || !changes) return;
        if (changes.credits && typeof changes.credits.newValue === 'number') {
          window.postMessage({
            type: '__PAKFLOW_DESKTOP_CREDITS_CHANGED__',
            credits: changes.credits.newValue,
          }, '*');
        }
        if (changes.myProjectsUnified || changes.myProjectsByIp || changes.myProjectServerOwnersByIp) {
          chrome.storage.local.get(['myProjectsUnified', 'myProjectsByIp', 'myProjectServerOwnersByIp'], (st) => {
            window.postMessage({
              type: '__PAKFLOW_DESKTOP_PROJECTS_BLOB__',
              blob: {
                myProjectsUnified: st?.myProjectsUnified || null,
                myProjectsByIp: st?.myProjectsByIp || null,
                myProjectServerOwnersByIp: st?.myProjectServerOwnersByIp || null,
              },
            }, '*');
          });
        }
      });
    }
  } catch (_) {}
})();
