'use strict';

// Guaranteed Direct-Injection Engine for PakFlow Desktop Studio (Zero loadExtension quirks!).
// Runs in Chromium's ISOLATED world at document_start with full chrome.* shim, injects
// flow-main.js & credit-tracker-main.js into MAIN world via webFrame.executeJavaScript,
// and executes all PakFlow modded UI / My Projects / Account Masking / Credit scripts directly.
const { ipcRenderer, webFrame } = require('electron');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const HOST = (() => {
  try { return String(location.hostname || '').toLowerCase(); } catch (_) { return ''; }
})();
const IS_FLOW_HOST = HOST === 'flow.google.com' || HOST === 'labs.google' || HOST.endsWith('.labs.google') || HOST === 'ogs.google.com' || HOST === 'accounts.google.com';

if (IS_FLOW_HOST) {
  const EXT_DIR = path.join(__dirname, 'flow-mod-ext');
  const fileTextCache = new Map();

  // 1) Synchronous initial storage snapshot from Electron Main Process (available BEFORE any script runs!)
  let storeCache = {};
  try {
    const snap = ipcRenderer.sendSync('pakflow:ext-storage-init');
    if (snap && typeof snap === 'object') storeCache = Object.assign({}, snap);
  } catch (_) {}

  const HOT_PATCH_DIR = typeof storeCache.pf_hot_patch_dir === 'string' && storeCache.pf_hot_patch_dir
    ? storeCache.pf_hot_patch_dir
    : '';

  const readExtFile = (name) => {
    if (fileTextCache.has(name)) return fileTextCache.get(name);
    try {
      if (HOT_PATCH_DIR) {
        const hp = path.join(HOT_PATCH_DIR, name);
        if (fs.existsSync(hp)) {
          const val = fs.readFileSync(hp, 'utf8');
          fileTextCache.set(name, val);
          return val;
        }
      }
      const p = path.join(EXT_DIR, name);
      const val = fs.existsSync(p) ? fs.readFileSync(p, 'utf8') : '';
      fileTextCache.set(name, val);
      return val;
    } catch (_) {
      return '';
    }
  };
  const readExtDataUrl = (name) => {
    const key = '__b64_' + name;
    if (fileTextCache.has(key)) return fileTextCache.get(key);
    try {
      const p = path.join(EXT_DIR, name);
      if (!fs.existsSync(p)) return '';
      const buf = fs.readFileSync(p);
      const val = 'data:image/png;base64,' + buf.toString('base64');
      fileTextCache.set(key, val);
      return val;
    } catch (_) {
      return '';
    }
  };

  const changeListeners = new Set();

  function emitStorageChanges(changes) {
    if (!changes || Object.keys(changes).length === 0) return;
    for (const fn of changeListeners) {
      try { fn(changes, 'local'); } catch (_) {}
    }
  }

  // 1b) Stamp SAPISID bridge attribute, avatar mode & sessionStorage cache immediately (before Google Flow boots!)
  function syncAvatarModeEarly() {
    try {
      const mode = String(storeCache.pf_profile_avatar_mode || storeCache.pf_access_policy?.profileAvatarMode || 'pakflow').toLowerCase();
      if (document.documentElement) {
        if (mode === 'google') {
          document.documentElement.setAttribute('data-pakflow-avatar-mode', 'google');
        } else {
          document.documentElement.removeAttribute('data-pakflow-avatar-mode');
        }
      }
    } catch (_) {}
  }

  function syncSapisidEarly() {
    try {
      const raw = typeof storeCache.pf_flow_sapisid_str === 'string' ? storeCache.pf_flow_sapisid_str.trim() : '';
      if (raw) {
        if (document.documentElement) {
          document.documentElement.setAttribute('data-pf-sapisid', raw);
        }
        try { sessionStorage.setItem('__pf_sapisid_cache', raw); } catch (_) {}
      }
    } catch (_) {}
  }
  syncSapisidEarly();
  syncAvatarModeEarly();

  // Receive live updates from main process (credits change, slot switch, user refresh)
  ipcRenderer.on('pakflow:ext-storage-push', (_e, patch) => {
    if (!patch || typeof patch !== 'object') return;
    const changes = {};
    for (const [k, v] of Object.entries(patch)) {
      const oldVal = storeCache[k];
      let same = oldVal === v;
      if (!same && typeof oldVal === 'object' && typeof v === 'object' && oldVal !== null && v !== null) {
        try { same = JSON.stringify(oldVal) === JSON.stringify(v); } catch (_) { same = false; }
      }
      storeCache[k] = v;
      if (!same) {
        changes[k] = { oldValue: oldVal, newValue: v };
      }
    }
    if (Object.prototype.hasOwnProperty.call(patch, 'pf_flow_sapisid_str')) {
      syncSapisidEarly();
    }
    if (Object.prototype.hasOwnProperty.call(patch, 'pf_profile_avatar_mode') || Object.prototype.hasOwnProperty.call(patch, 'pf_access_policy')) {
      syncAvatarModeEarly();
    }
    emitStorageChanges(changes);
  });

  // 2) Spec-compliant chrome.* shim inside ISOLATED world
  const chromeShim = {
    runtime: {
      id: 'pakflow-desktop-engine',
      lastError: null,
      getManifest: () => ({ version: '2.0', name: 'PakFlow Desktop Engine', manifest_version: 3 }),
      getURL: (rel) => {
        const clean = String(rel || '').replace(/^\/+/, '');
        if (/\.png$/i.test(clean)) return readExtDataUrl(clean);
        return clean;
      },
      sendMessage: (msg, cb) => {
        ipcRenderer.invoke('pakflow:ext-runtime-message', msg)
          .then((res) => { if (typeof cb === 'function') cb(res); })
          .catch(() => { if (typeof cb === 'function') cb({ ok: false }); });
      },
      onMessage: {
        addListener: () => {},
        removeListener: () => {},
      },
    },
    storage: {
      local: {
        get: (keys, cb) => {
          let out = {};
          if (keys === null || keys === undefined) {
            out = Object.assign({}, storeCache);
          } else if (typeof keys === 'string') {
            if (Object.prototype.hasOwnProperty.call(storeCache, keys)) out[keys] = storeCache[keys];
          } else if (Array.isArray(keys)) {
            for (const k of keys) {
              if (Object.prototype.hasOwnProperty.call(storeCache, k)) out[k] = storeCache[k];
            }
          } else if (typeof keys === 'object') {
            out = Object.assign({}, keys);
            for (const k of Object.keys(keys)) {
              if (Object.prototype.hasOwnProperty.call(storeCache, k)) out[k] = storeCache[k];
            }
          }
          if (typeof cb === 'function') {
            Promise.resolve(out).then((v) => { try { cb(v); } catch (_) {} });
          }
          return Promise.resolve(out);
        },
        set: (items, cb) => {
          if (items && typeof items === 'object') {
            const changes = {};
            for (const [k, v] of Object.entries(items)) {
              const oldVal = storeCache[k];
              storeCache[k] = v;
              changes[k] = { oldValue: oldVal, newValue: v };
            }
            ipcRenderer.send('pakflow:ext-storage-set', items);
            emitStorageChanges(changes);
          }
          if (typeof cb === 'function') {
            Promise.resolve().then(() => { try { cb(); } catch (_) {} });
          }
          return Promise.resolve();
        },
        remove: (keys, cb) => {
          const arr = Array.isArray(keys) ? keys : [keys];
          const changes = {};
          for (const k of arr) {
            if (Object.prototype.hasOwnProperty.call(storeCache, k)) {
              changes[k] = { oldValue: storeCache[k], newValue: undefined };
              delete storeCache[k];
            }
          }
          ipcRenderer.send('pakflow:ext-storage-remove', arr);
          emitStorageChanges(changes);
          if (typeof cb === 'function') {
            Promise.resolve().then(() => { try { cb(); } catch (_) {} });
          }
          return Promise.resolve();
        },
      },
      onChanged: {
        addListener: (fn) => { if (typeof fn === 'function') changeListeners.add(fn); },
        removeListener: (fn) => { changeListeners.delete(fn); },
      },
    },
  };

  globalThis.chrome = chromeShim;
  try { window.chrome = chromeShim; } catch (_) {}

  // 3) Inject CSS helper (re-checks safely once DOM root exists)
  const cssProjects = readExtFile('projects-ui.css');
  const cssAppearance = HOST === 'flow.google.com' ? readExtFile('flow-appearance.css') : '';
  function injectCssSafe() {
    const root = document.head || document.documentElement;
    if (!root) return false;
    if (cssProjects && !document.getElementById('pf-desk-projects-css')) {
      const s = document.createElement('style');
      s.id = 'pf-desk-projects-css';
      s.textContent = cssProjects;
      root.appendChild(s);
    }
    if (cssAppearance && !document.getElementById('pf-desk-appearance-css')) {
      const s = document.createElement('style');
      s.id = 'pf-desk-appearance-css';
      s.textContent = cssAppearance;
      root.appendChild(s);
    }
    return true;
  }

  // 4) Inject MAIN-world scripts sequentially in ONE atomic execution (100% identical to manifest world: "MAIN")
  // Also keep navigator.userAgentData Client Hints consistent with the HTTP Sec-CH-UA / User-Agent headers.
  const chromeVer = String(process.versions.chrome || '134.0.6998.205');
  const chromeMajor = chromeVer.split('.')[0] || '134';
  const platName = process.platform === 'darwin' ? 'macOS' : 'Windows';
  const uaHintAlignSrc = `(() => {
    try {
      const brands = [
        { brand: 'Google Chrome', version: ${JSON.stringify(chromeMajor)} },
        { brand: 'Chromium', version: ${JSON.stringify(chromeMajor)} },
        { brand: 'Not:A-Brand', version: '24' }
      ];
      const fullVersionList = [
        { brand: 'Google Chrome', version: ${JSON.stringify(chromeVer)} },
        { brand: 'Chromium', version: ${JSON.stringify(chromeVer)} },
        { brand: 'Not:A-Brand', version: '24.0.0.0' }
      ];
      const uaData = {
        brands,
        mobile: false,
        platform: ${JSON.stringify(platName)},
        getHighEntropyValues: async () => ({
          architecture: 'x86',
          bitness: '64',
          brands,
          fullVersionList,
          mobile: false,
          model: '',
          platform: ${JSON.stringify(platName)},
          platformVersion: '15.0.0',
          uaFullVersion: ${JSON.stringify(chromeVer)},
          wow64: false
        }),
        toJSON: () => ({ brands, mobile: false, platform: ${JSON.stringify(platName)} })
      };
      Object.defineProperty(Navigator.prototype, 'userAgentData', { get: () => uaData, configurable: true });
      Object.defineProperty(Navigator.prototype, 'webdriver', { get: () => false, configurable: true });
    } catch (_) {}
  })();`;

  const mainWorldFiles = [];
  if (HOST === 'flow.google.com' || HOST === 'labs.google' || HOST.endsWith('.labs.google')) {
    mainWorldFiles.push('mobile-desktop-shim.js');
  }
  if (HOST === 'flow.google.com') mainWorldFiles.push('flow-main.js');
  if (HOST === 'flow.google.com' || HOST === 'labs.google' || HOST.endsWith('.labs.google')) {
    mainWorldFiles.push('credit-tracker-main.js');
  }
  const errors = [];
  let loadedCount = 0;

  // Run Client Hints alignment + MAIN-world scripts strictly in order
  const mainChunks = [uaHintAlignSrc];
  let mainFileCount = 0;
  for (const f of mainWorldFiles) {
    const src = readExtFile(f);
    if (!src) continue;
    mainFileCount++;
    mainChunks.push(`try {\n${src}\n} catch (__pfErr) { console.debug('MAIN:${f}', __pfErr); }`);
  }
  if (mainChunks.length > 0) {
    webFrame.executeJavaScript(mainChunks.join('\n;\n'), false)
      .then(() => { loadedCount += mainFileCount; })
      .catch((err) => { errors.push(`MAIN_BUNDLE:${err?.message || err}`); });
  }

  // 5) Execute ISOLATED-world scripts — run heavy UI scripts ONLY in top frame (never in hidden Google iframes!)
  const IS_TOP_FRAME = (() => {
    try { return window === window.top; } catch (_) { return false; }
  })();
  const isolatedFiles = ['error-shield.js', 'account-display.js'];
  if (IS_TOP_FRAME) {
    if (HOST === 'flow.google.com' || HOST === 'labs.google' || HOST.endsWith('.labs.google')) {
      isolatedFiles.push('about-refresh.js');
    }
    isolatedFiles.push('flow-create-switch.js', 'projects-ui.js', 'content.js');
    if (HOST === 'flow.google.com') {
      isolatedFiles.push('flow-redirect.js', 'nano-flow-helper.js', 'core_module.js');
    }
  }
  if (HOST === 'flow.google.com' || HOST === 'labs.google' || HOST.endsWith('.labs.google')) {
    isolatedFiles.push('credit-tracker-bridge.js');
  }

  // Ensure TrustedHTML pass-through default policy if Trusted Types is active
  try {
    if (window.trustedTypes && typeof window.trustedTypes.createPolicy === 'function' && !window.trustedTypes.defaultPolicy) {
      window.trustedTypes.createPolicy('default', {
        createHTML: (s) => s,
        createScript: (s) => s,
        createScriptURL: (s) => s,
      });
    }
  } catch (_) {}

  let isoRan = false;
  function runIsolatedBundle() {
    if (isoRan) return;
    isoRan = true;
    injectCssSafe();
    for (const f of isolatedFiles) {
      const src = readExtFile(f);
      if (!src) continue;
      try {
        // vm.runInThisContext compiles via V8 C++ (100% immune to Google Flow's page CSP)
        // and IIFE prevents top-level const/let collisions across bundled scripts.
        const fn = vm.runInThisContext(
          `(function(chrome, window, document, globalThis){\n${src}\n})`,
          { filename: `pakflow-mod://${f}` }
        );
        fn(chromeShim, window, document, globalThis);
        loadedCount++;
      } catch (err) {
        errors.push(`ISO:${f}:${err?.message || err}`);
      }
    }
    if (window === window.top) {
      ipcRenderer.send('pakflow:mod-ui-status', {
        ok: errors.length === 0 && loadedCount >= 10,
        host: HOST,
        loadedCount,
        errorCount: errors.length,
        errors: errors.slice(0, 5),
      });
    }
  }

  // Zero-Flash Early Injection:
  // Stamp Flow privacy cover + CSS the instant <html> appears (BEFORE first paint!),
  // and run the isolated mod bundle as soon as <html>/<body> exists instead of waiting for slow DOMContentLoaded!
  function applyPrePaintShield() {
    if (!document.documentElement) return false;
    syncSapisidEarly();
    syncAvatarModeEarly();
    injectCssSafe();
    try {
      const p = String(location.pathname || '/');
      const isFlowHome = (HOST === 'flow.google.com' && !/^\/(?:project\/|about(?:\/|$)|404(?:\/|$)|login(?:\/|$)|signin(?:\/|$))/i.test(p))
        || (HOST.endsWith('labs.google') && /^\/fx\/(?:[a-z]{2}(?:-[a-z]{2})?\/)?tools\/flow\/?$/i.test(p));
      if (window === window.top && isFlowHome) {
        document.documentElement.setAttribute('data-pakflow-flow-home', 'true');
      }
    } catch (_) {}
    return true;
  }

  if (applyPrePaintShield()) {
    if (document.body) {
      runIsolatedBundle();
    }
  }
  if (!isoRan) {
    try {
      const earlyObs = new MutationObserver(() => {
        applyPrePaintShield();
        if (document.body) {
          earlyObs.disconnect();
          runIsolatedBundle();
        }
      });
      earlyObs.observe(document, { childList: true, subtree: true });
    } catch (_) {}
  }
  window.addEventListener('DOMContentLoaded', () => {
    applyPrePaintShield();
    runIsolatedBundle();
  }, { once: true });
}
