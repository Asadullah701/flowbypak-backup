'use strict';

const {
  app,
  BrowserWindow,
  WebContentsView,
  ipcMain,
  session,
  shell,
  safeStorage,
  Menu,
  net,
} = require('electron');
const path = require('path');
const fs = require('fs');
const os = require('os');
const crypto = require('crypto');
const http = require('http');
const https = require('https');
const tls = require('tls');
const { execSync } = require('child_process');

let autoUpdater = null;
try {
  ({ autoUpdater } = require('electron-updater'));
} catch (_) {
  autoUpdater = null;
}

const API_BASE = process.env.PAKFLOW_API_BASE || 'https://flowbypak.com';
const APP_VERSION = app.getVersion() || '1.0.0';
const IS_DEV = !app.isPackaged;
const TOPBAR_HEIGHT = 56;
const FLOW_HOME_URL = 'https://flow.google.com/';
const NANO_HOME_URL = 'https://flow.google.com/';

// Hardened production guard: block debugger/inspection flags & Node run-as-node tampering
if (!IS_DEV) {
  const badFlags = ['--remote-debugging-port', '--inspect', '--inspect-brk', '--remote-debugging-pipe', '--js-flags'];
  if (
    process.env.ELECTRON_RUN_AS_NODE ||
    process.argv.some((arg) => badFlags.some((bf) => String(arg).toLowerCase().startsWith(bf)))
  ) {
    app.quit();
  }
}

// Crash immunity: never terminate abruptly on transient IPC/network/updater exceptions
process.on('uncaughtException', (err) => {
  try { console.error('[PakFlow] Uncaught exception:', err && err.message ? err.message : err); } catch (_) {}
});
process.on('unhandledRejection', (reason) => {
  try { console.error('[PakFlow] Unhandled rejection:', reason && reason.message ? reason.message : reason); } catch (_) {}
});

// Single-instance lock
const gotLock = app.requestSingleInstanceLock();
if (!gotLock) {
  app.quit();
}

// Enable smooth hardware video decoding, GPU rasterization & standard desktop browser flags
app.commandLine.appendSwitch('enable-features', 'PlatformHEVCDecoderSupport,VaapiVideoDecoder');
app.commandLine.appendSwitch('enable-gpu-rasterization');
app.commandLine.appendSwitch('enable-zero-copy');
app.commandLine.appendSwitch('ignore-gpu-blocklist');
app.commandLine.appendSwitch('disable-background-timer-throttling');
app.commandLine.appendSwitch('disable-blink-features', 'AutomationControlled');

let mainWindow = null;
let flowView = null;
let flowViewVisible = false;
let uiModalOpen = false;
let currentFlowPartition = null;

// Runtime state
const runtime = {
  token: null,
  user: null,
  deviceId: null,
  slots: [],
  activeMode: 'google_flow', // 'google_flow' | 'nano_banana'
  activeSlot: 1,
  assignedServer: null,
  accessPolicy: {},
  lastSlotsVersion: '',
  lastSlotEtag: '',
  cookieHash: '',
  currentSapisid: '',
  currentAccountHash: '',
  googleCookieHeader: '',
  labsCookieHeader: '',
  cookiesBySlot: {},
  proxy: {
    enabled: false,
    selectedAdminId: '',
    selectedAdminName: '',
    protocol: 'http', // 'http' | 'https' | 'socks5'
    host: '',
    port: '',
    username: '',
    password: '',
    lastTestedIp: '',
    lastTestedCountry: '',
  },
  adminProxies: [], // Full credentials kept ONLY in main process RAM; UI only sees id/name/country
  allowCustomProxy: false,
  autoUpdate: true, // Default ON; user can toggle ON/OFF in Updates popup
  zoomFactor: 1.0,
  hotPatchVersion: '',
  myProjectsByEmail: {},
  updateState: {
    status: 'idle', // idle | checking | available | downloading | downloaded | error
    version: '',
    percent: 0,
    forceUpdate: false,
    message: '',
  },
  timers: {
    heartbeat: null,
    cookieSync: null,
    updateCheck: null,
  },
};

// ── Hardware-Bound Device ID ──
function getHardwareDeviceId() {
  if (runtime.deviceId) return runtime.deviceId;
  let machineRaw = '';
  try {
    if (process.platform === 'win32') {
      const out = execSync(
        'reg query "HKEY_LOCAL_MACHINE\\SOFTWARE\\Microsoft\\Cryptography" /v MachineGuid',
        { encoding: 'utf8', timeout: 2500, windowsHide: true }
      );
      const m = out.match(/MachineGuid\s+REG_SZ\s+([^\r\n]+)/i);
      if (m && m[1]) machineRaw = m[1].trim();
    } else if (process.platform === 'darwin') {
      const out = execSync('ioreg -rd1 -c IOPlatformExpertDevice | grep IOPlatformUUID', {
        encoding: 'utf8',
        timeout: 2500,
      });
      const m = out.match(/"IOPlatformUUID"\s*=\s*"([^"]+)"/);
      if (m && m[1]) machineRaw = m[1].trim();
    } else if (fs.existsSync('/etc/machine-id')) {
      machineRaw = fs.readFileSync('/etc/machine-id', 'utf8').trim();
    }
  } catch (_) {}

  const seed = [machineRaw || os.hostname(), os.platform(), os.arch(), os.userInfo().username].join('|');
  const hash = crypto.createHash('sha256').update(seed).digest('hex').slice(0, 20);
  runtime.deviceId = `desk_${process.platform}_${hash}`;
  return runtime.deviceId;
}

// ── Encrypted Local State Persistence (JWT + Saved Proxy Only — NEVER Google Cookies!) ──
function stateFilePath() {
  return path.join(app.getPath('userData'), 'pakflow-vault.bin');
}

function hotPatchDir() {
  return path.join(app.getPath('userData'), 'hot-patch');
}

let vaultSaveTimer = null;
let vaultDirty = false;

function writeVaultStateSyncNow() {
  vaultDirty = false;
  if (vaultSaveTimer) {
    clearTimeout(vaultSaveTimer);
    vaultSaveTimer = null;
  }
  try {
    const payload = JSON.stringify({
      token: runtime.token || null,
      email: runtime.user?.email || null,
      user: runtime.user || null,
      proxy: runtime.proxy,
      activeSlot: runtime.activeSlot,
      activeMode: runtime.activeMode,
      autoUpdate: runtime.autoUpdate !== false,
      zoomFactor: Number(runtime.zoomFactor || 1.0),
      hotPatchVersion: runtime.hotPatchVersion || '',
      myProjectsByEmail: runtime.myProjectsByEmail || {},
    });
    const f = stateFilePath();
    const tmp = f + '.tmp';
    const bak = f + '.bak';
    const buf = safeStorage.isEncryptionAvailable()
      ? Buffer.concat([Buffer.from('PFV1'), safeStorage.encryptString(payload)])
      : Buffer.from('PFV0' + payload, 'utf8');
    // Atomic write with .bak backup so sudden power loss NEVER corrupts the vault!
    fs.writeFileSync(tmp, buf);
    try {
      if (fs.existsSync(f)) fs.copyFileSync(f, bak);
    } catch (_) {}
    fs.renameSync(tmp, f);
  } catch (_) {}
}

function saveVaultState(immediate = false) {
  vaultDirty = true;
  if (immediate) {
    writeVaultStateSyncNow();
    return;
  }
  if (vaultSaveTimer) return;
  vaultSaveTimer = setTimeout(() => {
    vaultSaveTimer = null;
    if (vaultDirty) writeVaultStateSyncNow();
  }, 650);
}

function parseVaultBuffer(raw) {
  if (!raw || raw.length < 5) return null;
  const magic = raw.subarray(0, 4).toString('utf8');
  let jsonStr = '';
  if (magic === 'PFV1' && safeStorage.isEncryptionAvailable()) {
    jsonStr = safeStorage.decryptString(raw.subarray(4));
  } else if (magic === 'PFV0') {
    jsonStr = raw.subarray(4).toString('utf8');
  } else {
    return null;
  }
  const parsed = JSON.parse(jsonStr);
  return parsed && typeof parsed === 'object' ? parsed : null;
}

function loadVaultState() {
  const f = stateFilePath();
  const bak = f + '.bak';
  let parsed = null;
  for (const candidate of [f, bak]) {
    try {
      if (!fs.existsSync(candidate)) continue;
      const raw = fs.readFileSync(candidate);
      parsed = parseVaultBuffer(raw);
      if (parsed) {
        if (candidate === bak) {
          // Auto-heal primary vault from clean backup after power-cut corruption
          try { fs.copyFileSync(bak, f); } catch (_) {}
        }
        break;
      }
    } catch (_) {}
  }
  if (!parsed) return;
  try {
    if (typeof parsed.token === 'string' && parsed.token.trim()) {
      runtime.token = parsed.token.trim();
    }
    if (parsed.user && typeof parsed.user === 'object' && parsed.user.email) {
      runtime.user = parsed.user;
    } else if (typeof parsed.email === 'string' && parsed.email.trim()) {
      runtime.user = { email: parsed.email.trim(), plan: 'pro', credits: 0, daysRemaining: 1 };
    }
    if (parsed.proxy && typeof parsed.proxy === 'object') {
      runtime.proxy = Object.assign({}, runtime.proxy, parsed.proxy);
    }
    if (Number(parsed.activeSlot) >= 1 && Number(parsed.activeSlot) <= 250) {
      runtime.activeSlot = Number(parsed.activeSlot);
    }
    if (parsed.activeMode === 'nano_banana' || parsed.activeMode === 'google_flow') {
      runtime.activeMode = parsed.activeMode;
    }
    if (typeof parsed.autoUpdate === 'boolean') {
      runtime.autoUpdate = parsed.autoUpdate;
    }
    if (Number.isFinite(Number(parsed.zoomFactor)) && Number(parsed.zoomFactor) >= 0.5 && Number(parsed.zoomFactor) <= 1.5) {
      runtime.zoomFactor = Math.round(Number(parsed.zoomFactor) * 10) / 10;
    }
    if (typeof parsed.hotPatchVersion === 'string') {
      runtime.hotPatchVersion = parsed.hotPatchVersion;
    }
    if (parsed.myProjectsByEmail && typeof parsed.myProjectsByEmail === 'object') {
      runtime.myProjectsByEmail = parsed.myProjectsByEmail;
    }
  } catch (_) {}
}

// Clean partial/corrupted updater & hot-patch files left behind after a power cut during update
function cleanCorruptedPendingUpdates() {
  try {
    const localAppData = process.env.LOCALAPPDATA || '';
    if (localAppData) {
      const pendingDir = path.join(localAppData, 'pakflow-desktop-updater', 'pending');
      if (fs.existsSync(pendingDir)) {
        for (const entry of fs.readdirSync(pendingDir)) {
          const full = path.join(pendingDir, entry);
          try {
            const st = fs.statSync(full);
            const low = entry.toLowerCase();
            if (st.isFile() && (st.size === 0 || low.endsWith('.tmp') || low.endsWith('.part') || low.endsWith('.download') || (low.endsWith('.exe') && st.size < 1024 * 1024))) {
              fs.unlinkSync(full);
            }
          } catch (_) {}
        }
      }
    }
  } catch (_) {}
  try {
    const hpDir = hotPatchDir();
    if (fs.existsSync(hpDir)) {
      for (const entry of fs.readdirSync(hpDir)) {
        const full = path.join(hpDir, entry);
        try {
          const st = fs.statSync(full);
          if (st.isFile() && (st.size === 0 || entry.endsWith('.tmp'))) {
            fs.unlinkSync(full);
          }
        } catch (_) {}
      }
    }
  } catch (_) {}
  try {
    const tmpVault = stateFilePath() + '.tmp';
    if (fs.existsSync(tmpVault)) fs.unlinkSync(tmpVault);
  } catch (_) {}
}

// ── Protocol v3 Proof & AES-256-GCM Cookie Decryption (Matches PHP Helpers.php byte-for-byte) ──
const PAKFLOW_EXT_VER = '2.1';
const PAKFLOW_PROTO_SALT = 'PakFlowV3Shield2026';
const PAKFLOW_AES_SALT = 'PakFlowV3AesKey2026';

function computeProtoV3Proof(extVer, bearerToken) {
  const cleanVer = String(extVer || PAKFLOW_EXT_VER).trim().replace(/^[vV]+/, '');
  const tokPrefix = String(bearerToken || '').trim().slice(0, 16);
  return crypto
    .createHash('sha256')
    .update(`PF3::${cleanVer}::${tokPrefix}::${PAKFLOW_PROTO_SALT}`, 'utf8')
    .digest('hex')
    .slice(0, 24);
}

function decryptEncryptedCookies(data, bearerToken, extVer = PAKFLOW_EXT_VER) {
  if (!data || typeof data !== 'object') return [];
  if (String(data.encVersion || '').toLowerCase() === 'aes-gcm-1' && data.encPayload && data.encIv && data.encNonce) {
    try {
      const cleanVer = String(extVer || PAKFLOW_EXT_VER).trim().replace(/^[vV]+/, '');
      const tokPrefix = String(bearerToken || '').trim().slice(0, 16);
      const key = crypto
        .createHash('sha256')
        .update(`PFENC1::${cleanVer}::${tokPrefix}::${String(data.encNonce)}::${PAKFLOW_AES_SALT}`, 'utf8')
        .digest();
      const iv = Buffer.from(String(data.encIv), 'base64');
      const raw = Buffer.from(String(data.encPayload), 'base64');
      if (raw.length > 16) {
        const ciphertext = raw.subarray(0, raw.length - 16);
        const authTag = raw.subarray(raw.length - 16);
        const decipher = crypto.createDecipheriv('aes-256-gcm', key, iv);
        decipher.setAuthTag(authTag);
        const plain = Buffer.concat([decipher.update(ciphertext), decipher.final()]).toString('utf8');
        const parsed = JSON.parse(plain);
        if (Array.isArray(parsed)) return parsed;
      }
    } catch (_) {}
  }
  if (Array.isArray(data.cookies)) return data.cookies;
  if (Array.isArray(data.data)) return data.data;
  return [];
}

// ── Clock-Skew Tolerant TLS & Resilient Direct IPv4 Fallback (Works even if Windows PC Date/Time is wrong or System Proxy is broken!) ──
function isDateSkewAllowedHost(hostname) {
  const h = String(hostname || '').toLowerCase().replace(/\.$/, '');
  if (!h) return false;
  return (
    h === 'flowbypak.com' || h.endsWith('.flowbypak.com') ||
    h === 'flowbypak.site' || h.endsWith('.flowbypak.site') ||
    h === 'flow.google.com' ||
    h === 'labs.google' || h.endsWith('.labs.google') ||
    h === 'google.com' || h.endsWith('.google.com') ||
    h.endsWith('.googleapis.com') ||
    h.endsWith('.gstatic.com') ||
    h.endsWith('.googleusercontent.com') ||
    h.endsWith('.ggpht.com') ||
    h === 'github.com' || h.endsWith('.github.com') ||
    h.endsWith('.githubusercontent.com')
  );
}

function attachDateSkewCertHandler(ses) {
  if (!ses || typeof ses.setCertificateVerifyProc !== 'function') return;
  try {
    ses.setCertificateVerifyProc((request, callback) => {
      try {
        const errCode = Number(request && request.errorCode);
        const verRes = String((request && request.verificationResult) || '');
        const host = String((request && request.hostname) || '').toLowerCase();
        // Chromium errorCode -201 === net::ERR_CERT_DATE_INVALID (user's Windows clock/date is wrong).
        // Only relax the date check for our trusted PakFlow / Google Flow / GitHub hosts.
        if ((errCode === -201 || verRes === 'net::ERR_CERT_DATE_INVALID') && isDateSkewAllowedHost(host)) {
          return callback(0);
        }
      } catch (_) {}
      callback(-3); // Standard Chromium verification for everything else
    });
  } catch (_) {}
}

function nodeDirectFetch(urlStr, method, headers, bodyData, relaxDateCheck = false, timeoutMs = 15000) {
  return new Promise((resolve, reject) => {
    let parsed;
    try {
      parsed = new URL(urlStr);
    } catch (e) {
      return reject(e);
    }
    const isHttps = parsed.protocol === 'https:';
    const lib = isHttps ? https : http;
    const reqHeaders = Object.assign({}, headers || {});
    let payloadBuf = null;
    if (bodyData !== undefined && bodyData !== null) {
      payloadBuf = Buffer.isBuffer(bodyData) ? bodyData : Buffer.from(String(bodyData), 'utf8');
      if (!reqHeaders['Content-Length'] && !reqHeaders['content-length']) {
        reqHeaders['Content-Length'] = String(payloadBuf.length);
      }
    }

    const reqOpts = {
      protocol: parsed.protocol,
      hostname: parsed.hostname,
      port: parsed.port || (isHttps ? 443 : 80),
      path: `${parsed.pathname || '/'}${parsed.search || ''}`,
      method: method || 'GET',
      headers: reqHeaders,
      family: 4, // Force IPv4 & bypass broken Windows System Proxy / ISP IPv6 SYN drops
      timeout: timeoutMs,
    };

    if (isHttps) {
      if (relaxDateCheck && isDateSkewAllowedHost(parsed.hostname)) {
        reqOpts.rejectUnauthorized = false;
      } else {
        reqOpts.rejectUnauthorized = true;
      }
    }

    const req = lib.request(reqOpts, (res) => {
      // Even when relaxing PC clock date check, still strictly verify certificate hostname identity!
      if (isHttps && relaxDateCheck && res.socket && typeof res.socket.getPeerCertificate === 'function') {
        try {
          const peerCert = res.socket.getPeerCertificate();
          const idErr = peerCert && Object.keys(peerCert).length > 0
            ? tls.checkServerIdentity(parsed.hostname, peerCert)
            : new Error('Missing peer TLS certificate');
          if (idErr) {
            req.destroy(idErr);
            return;
          }
        } catch (vErr) {
          req.destroy(vErr);
          return;
        }
      }
      const chunks = [];
      res.on('data', (c) => chunks.push(c));
      res.on('end', () => {
        const text = Buffer.concat(chunks).toString('utf8');
        const status = Number(res.statusCode || 0);
        if (status === 304) {
          return resolve({ status: 304, ok: true, data: null, headers: res.headers });
        }
        let data = null;
        try {
          data = text ? JSON.parse(text) : null;
        } catch (_) {
          data = { raw: text };
        }
        resolve({ status, ok: status >= 200 && status < 300, data, headers: res.headers });
      });
    });

    req.on('timeout', () => {
      req.destroy(new Error('ETIMEDOUT: Connection timed out'));
    });
    req.on('error', (err) => reject(err));
    if (payloadBuf) req.write(payloadBuf);
    req.end();
  });
}

function isRetryableNetworkOrCertError(err) {
  const s = `${String(err?.code || '')} ${String(err?.message || '')}`;
  return /ERR_CONNECTION_TIMED_OUT|ERR_TIMED_OUT|ETIMEDOUT|ECONNRESET|EAI_AGAIN|ENOTFOUND|ERR_PROXY|ERR_CONNECTION_REFUSED|ERR_NAME_NOT_RESOLVED|ERR_CERT_DATE_INVALID|CERT_HAS_EXPIRED|CERT_NOT_YET_VALID|AbortError|timed out/i.test(s);
}

function isCertDateError(err) {
  const s = `${String(err?.code || '')} ${String(err?.message || '')}`;
  return /ERR_CERT_DATE_INVALID|CERT_HAS_EXPIRED|CERT_NOT_YET_VALID/i.test(s);
}

// ── API Client (Always Uses Direct Connection to flowbypak.com So Admin IP Monitor Stays Accurate!) ──
async function apiFetch(endpoint, options = {}) {
  const url = endpoint.startsWith('http') ? endpoint : `${API_BASE}${endpoint}`;
  const authTok = options.headers?.Authorization
    ? String(options.headers.Authorization).replace(/^Bearer\s+/i, '').trim()
    : String(runtime.token || '').trim();
  const headers = Object.assign(
    {
      Accept: 'application/json',
      'X-Device-Id': getHardwareDeviceId(),
      'X-PakFlow-Client': 'desktop',
      'X-PakFlow-Desktop-Version': APP_VERSION,
      'X-PakFlow-Dynamic-Slots': '1',
      'X-PakFlow-Extension-Version': PAKFLOW_EXT_VER,
      'X-PakFlow-Proto': '3',
      'X-PakFlow-Proto-Proof': computeProtoV3Proof(PAKFLOW_EXT_VER, authTok),
      'X-PakFlow-Enc': 'aes-gcm-1',
      'User-Agent': `PakFlowDesktop/${APP_VERSION} (${os.platform()} ${os.arch()})`,
    },
    options.headers || {}
  );
  if (runtime.token && !headers.Authorization) {
    headers.Authorization = `Bearer ${runtime.token}`;
  }
  let bodyPayload = options.body;
  if (bodyPayload && typeof bodyPayload === 'object' && !(bodyPayload instanceof Buffer)) {
    headers['Content-Type'] = 'application/json';
    bodyPayload = JSON.stringify(bodyPayload);
  }
  const method = options.method || 'GET';

  // Attempt 1: Fast Chromium net.fetch (with 12s abort guard)
  let primaryErr = null;
  try {
    const ctrl = new AbortController();
    const timer = setTimeout(() => ctrl.abort(), 12000);
    let resp;
    try {
      resp = await net.fetch(url, {
        method,
        headers,
        body: bodyPayload || undefined,
        cache: 'no-store',
        signal: ctrl.signal,
      });
    } finally {
      clearTimeout(timer);
    }

    if (resp.status === 304) {
      return { status: 304, ok: true, data: null, headers: resp.headers };
    }

    let data = null;
    const text = await resp.text();
    try {
      data = text ? JSON.parse(text) : null;
    } catch (_) {
      data = { raw: text };
    }
    return { status: resp.status, ok: resp.ok, data, headers: resp.headers };
  } catch (err) {
    primaryErr = err;
    if (!isRetryableNetworkOrCertError(err)) {
      throw err;
    }
  }

  // Attempt 2 & 3: Direct Node IPv4 HTTPS fallback (bypasses broken Windows System Proxy, ISP IPv6 drops & PC clock date skew!)
  const relaxFirst = isCertDateError(primaryErr);
  let lastErr = primaryErr;
  for (let attempt = 0; attempt < 2; attempt++) {
    try {
      const useRelaxedDate = relaxFirst || attempt === 1;
      return await nodeDirectFetch(url, method, headers, bodyPayload, useRelaxedDate, 15000);
    } catch (fbErr) {
      lastErr = fbErr;
      if (isCertDateError(fbErr) && attempt === 0) {
        continue; // Immediately retry with clock-skew tolerant TLS + strict hostname check
      }
      if (attempt === 0) {
        await new Promise((r) => setTimeout(r, 450));
      }
    }
  }

  const errTxt = String(lastErr?.message || primaryErr?.message || 'Connection failed');
  if (/TIMED_OUT|ETIMEDOUT|timed out|AbortError/i.test(errTxt)) {
    throw new Error('Could not reach flowbypak.com (connection timed out). Check your internet, disable any broken VPN/proxy, or retry.');
  }
  throw lastErr || primaryErr;
}

function sendToUi(channel, payload) {
  try {
    if (mainWindow && !mainWindow.isDestroyed() && mainWindow.webContents) {
      mainWindow.webContents.send(channel, payload);
    }
  } catch (_) {}
}

function getCurrentUserProjects() {
  const em = String(runtime.user?.email || '').toLowerCase();
  if (!em) return [];
  const arr = runtime.myProjectsByEmail[em];
  return Array.isArray(arr) ? arr : [];
}

function buildExtStorageSnapshot() {
  const u = runtime.user || {};
  const email = String(u.email || '').trim();
  const name = String(u.name || (email ? email.split('@')[0] : 'PakFlow')).trim();
  const plan = String(u.plan || 'pro').toLowerCase();
  const credits = Number(u.credits ?? 0);
  const creditsTotal = Number(u.creditsTotal ?? credits);
  const slotNum = Number(runtime.activeSlot || 1);
  const slotStr = 'slot_' + slotNum;
  const tok = String(runtime.token || '').trim();
  const userObj = {
    id: u.id || null,
    email,
    name,
    plan,
    credits,
    creditsTotal,
    daysRemaining: Number(u.daysRemaining ?? 30),
    status: 'active',
  };
  const emKey = '__extstore_' + email.toLowerCase();
  const persisted = (runtime.myProjectsByEmail && typeof runtime.myProjectsByEmail[emKey] === 'object' && runtime.myProjectsByEmail[emKey])
    ? runtime.myProjectsByEmail[emKey]
    : {};

  return Object.assign({}, persisted, {
    isLoggedIn: Boolean(email && tok),
    userEmail: email,
    userName: name,
    userPlan: plan,
    plan,
    credits,
    fakeBalance: credits,
    creditsTotal,
    user: userObj,
    pakflow_user: userObj,
    token: tok,
    authToken: tok,
    userToken: tok,
    pakflow_token: tok,
    flow_token: tok,
    activeSlot: slotStr,
    lastInjectedSlot: slotStr,
    sessionLoopIndex: Math.max(0, slotNum - 1),
    launchMode: resolveSlotMode(slotNum),
    apiBase: API_BASE,
    apiBaseUrl: API_BASE,
    connectedFromSite: API_BASE,
    pakflowWorkingOrigin: API_BASE,
    portalUrl: API_BASE,
    pf_projects_owner_email: email,
    pf_active_account_hash: runtime.currentAccountHash || '',
    pf_slot_account_hashes: runtime.slotAccountHashes || {},
    pf_flow_sapisid_str: runtime.currentSapisid || '',
    pf_hot_patch_dir: hotPatchDir(),
    pf_access_policy: runtime.accessPolicy || {},
    pf_profile_avatar_mode: runtime.accessPolicy?.profileAvatarMode === 'google' ? 'google' : 'pakflow',
    flowSessionDetached: false,
    pf_flow_lock_state: { locked: false },
  });
}

let userMaskPushTimer = null;
let userMaskPendingFull = false;

function buildLightUserMaskPatch() {
  const u = runtime.user || {};
  const email = String(u.email || '').trim();
  const name = String(u.name || (email ? email.split('@')[0] : 'PakFlow')).trim();
  const plan = String(u.plan || 'pro').toLowerCase();
  const credits = Number(u.credits ?? 0);
  const creditsTotal = Number(u.creditsTotal ?? credits);
  const slotNum = Number(runtime.activeSlot || 1);
  const slotStr = 'slot_' + slotNum;
  const tok = String(runtime.token || '').trim();
  const userObj = {
    id: u.id || null,
    email,
    name,
    plan,
    credits,
    creditsTotal,
    daysRemaining: Number(u.daysRemaining ?? 30),
    status: 'active',
  };
  return {
    isLoggedIn: Boolean(email && tok),
    userEmail: email,
    userName: name,
    userPlan: plan,
    plan,
    credits,
    fakeBalance: credits,
    creditsTotal,
    user: userObj,
    pakflow_user: userObj,
    activeSlot: slotStr,
    lastInjectedSlot: slotStr,
    sessionLoopIndex: Math.max(0, slotNum - 1),
    launchMode: resolveSlotMode(slotNum),
    pf_projects_owner_email: email,
    pf_active_account_hash: runtime.currentAccountHash || '',
    pf_slot_account_hashes: runtime.slotAccountHashes || {},
    pf_flow_sapisid_str: runtime.currentSapisid || '',
    pf_access_policy: runtime.accessPolicy || {},
    pf_profile_avatar_mode: runtime.accessPolicy?.profileAvatarMode === 'google' ? 'google' : 'pakflow',
    flowSessionDetached: false,
    pf_flow_lock_state: { locked: false },
  };
}

function sendUserMaskToFlow(includeProjects = false) {
  if (includeProjects) userMaskPendingFull = true;
  if (userMaskPushTimer) return;
  userMaskPushTimer = setTimeout(() => {
    const sendFull = userMaskPendingFull;
    userMaskPendingFull = false;
    userMaskPushTimer = null;
    try {
      if (flowView && flowView.webContents && !flowView.webContents.isDestroyed()) {
        const payload = sendFull ? buildExtStorageSnapshot() : buildLightUserMaskPatch();
        flowView.webContents.send('pakflow:ext-storage-push', payload);
      }
    } catch (_) {}
  }, 90);
}

async function fetchAdminProxies() {
  if (!runtime.token) {
    runtime.adminProxies = [];
    return;
  }
  try {
    const res = await apiFetch('/api/desktop/proxies');
    if (res.ok && res.data) {
      runtime.adminProxies = Array.isArray(res.data.proxies) ? res.data.proxies : [];
      runtime.allowCustomProxy = Boolean(res.data.allowCustomProxy);
      // If user previously selected an Admin proxy that still exists, refresh its credentials silently
      if (runtime.proxy.enabled && runtime.proxy.selectedAdminId) {
        const match = runtime.adminProxies.find((p) => p.id === runtime.proxy.selectedAdminId);
        if (match) {
          runtime.proxy.selectedAdminName = match.name;
          runtime.proxy.protocol = match.protocol;
          runtime.proxy.host = match.host;
          runtime.proxy.port = match.port;
          runtime.proxy.username = match.username || '';
          runtime.proxy.password = match.password || '';
        } else {
          runtime.proxy.enabled = false;
          runtime.proxy.selectedAdminId = '';
          runtime.proxy.selectedAdminName = '';
        }
      }
    }
  } catch (_) {}
}

// ── Blocked Google Account / Billing / Security URLs (Protect Admin Google Account!) ──
const BLOCKED_GOOGLE_PATTERNS = [
  /^https?:\/\/myaccount\.google\.com/i,
  /^https?:\/\/payments\.google\.com/i,
  /^https?:\/\/pay\.google\.com/i,
  /^https?:\/\/one\.google\.com/i,
  /^https?:\/\/mail\.google\.com/i,
  /^https?:\/\/drive\.google\.com/i,
  /^https?:\/\/photos\.google\.com/i,
  /^https?:\/\/takeout\.google\.com/i,
  /^https?:\/\/admin\.google\.com/i,
  /^https?:\/\/console\.cloud\.google\.com/i,
  /^https?:\/\/accounts\.google\.com\/(?:SignOutOptions|Logout|AccountChooser|ManageAccount|v3\/signin\/recovery)/i,
];

function isBlockedGoogleUrl(rawUrl) {
  if (!rawUrl || typeof rawUrl !== 'string') return false;
  return BLOCKED_GOOGLE_PATTERNS.some((rx) => rx.test(rawUrl));
}

// ── Proxy Manager (Scoped ONLY to Flow Session!) ──
function parseProxyQuickInput(raw) {
  const s = String(raw || '').trim();
  if (!s) return null;
  let protocol = 'http';
  let rest = s;
  const protoMatch = s.match(/^(https?|socks5h?|socks4):\/\/(.*)$/i);
  if (protoMatch) {
    protocol = protoMatch[1].toLowerCase().startsWith('socks5') ? 'socks5' : protoMatch[1].toLowerCase();
    rest = protoMatch[2];
  }
  rest = rest.replace(/\/.*$/, '');
  // Format 1: user:pass@host:port
  if (rest.includes('@')) {
    const atIdx = rest.lastIndexOf('@');
    const authPart = rest.slice(0, atIdx);
    const hostPart = rest.slice(atIdx + 1);
    const [host, port] = hostPart.split(':');
    const colonIdx = authPart.indexOf(':');
    const username = colonIdx >= 0 ? decodeURIComponent(authPart.slice(0, colonIdx)) : decodeURIComponent(authPart);
    const password = colonIdx >= 0 ? decodeURIComponent(authPart.slice(colonIdx + 1)) : '';
    if (host && port && /^\d+$/.test(port)) {
      return { protocol, host: host.trim(), port: port.trim(), username, password };
    }
  }
  // Format 2: host:port:user:pass OR host:port
  const parts = rest.split(':');
  if (parts.length === 2 && /^\d+$/.test(parts[1])) {
    return { protocol, host: parts[0].trim(), port: parts[1].trim(), username: '', password: '' };
  }
  if (parts.length >= 4 && /^\d+$/.test(parts[1])) {
    return {
      protocol,
      host: parts[0].trim(),
      port: parts[1].trim(),
      username: parts[2],
      password: parts.slice(3).join(':'),
    };
  }
  return null;
}

function buildProxyRules(proxyCfg) {
  if (!proxyCfg || !proxyCfg.enabled || !proxyCfg.host || !proxyCfg.port) {
    return { mode: 'direct' };
  }
  const proto = ['http', 'https', 'socks5'].includes(proxyCfg.protocol) ? proxyCfg.protocol : 'http';
  const host = String(proxyCfg.host).trim();
  const port = String(proxyCfg.port).trim();
  const scheme = proto === 'socks5' ? 'socks5' : proto === 'https' ? 'https' : 'http';
  return {
    mode: 'fixed_servers',
    proxyRules: `${scheme}=${host}:${port}`,
    proxyBypassRules: '<local>,127.0.0.1,localhost',
  };
}

async function applyProxyToFlowSession(ses, wc) {
  if (!ses) return;
  const rules = buildProxyRules(runtime.proxy);
  await ses.setProxy(rules);
  if (wc && !wc.isDestroyed()) {
    try {
      wc.setWebRTCIPHandlingPolicy(
        runtime.proxy.enabled ? 'disable_non_proxied_udp' : 'default'
      );
    } catch (_) {}
  }
}

// Supply saved proxy credentials automatically for Flow proxy auth challenges
app.on('login', (event, webContents, _details, authInfo, callback) => {
  if (authInfo && authInfo.isProxy && runtime.proxy.enabled && runtime.proxy.username) {
    event.preventDefault();
    callback(runtime.proxy.username, runtime.proxy.password || '');
  }
});

async function testProxyConfig(cfg) {
  const start = Date.now();
  const tempPart = `pakflow_proxy_test_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`;
  const testSes = session.fromPartition(tempPart); // RAM-only temp session
  try {
    const testProxy = Object.assign({}, cfg, { enabled: true });
    await testSes.setProxy(buildProxyRules(testProxy));

    const prevProxy = Object.assign({}, runtime.proxy);
    // Temporarily expose credentials for app.on('login') during test
    runtime.proxy = Object.assign({}, runtime.proxy, testProxy);
    try {
      const resp = await testSes.fetch('https://ipwho.is/', {
        method: 'GET',
        cache: 'no-store',
        signal: AbortSignal.timeout(12000),
      });
      const json = await resp.json().catch(() => ({}));
      const latencyMs = Date.now() - start;
      if (json && json.ip) {
        return {
          ok: true,
          ip: String(json.ip),
          country: String(json.country || json.country_code || 'Unknown'),
          countryCode: String(json.country_code || ''),
          isp: String(json.connection?.isp || json.connection?.org || ''),
          latencyMs,
        };
      }
      // Fallback to ipify
      const resp2 = await testSes.fetch('https://api.ipify.org?format=json', {
        method: 'GET',
        cache: 'no-store',
        signal: AbortSignal.timeout(10000),
      });
      const j2 = await resp2.json().catch(() => ({}));
      if (j2 && j2.ip) {
        return { ok: true, ip: String(j2.ip), country: 'Connected', countryCode: '', isp: '', latencyMs: Date.now() - start };
      }
      return { ok: false, error: 'Proxy responded but could not resolve exit IP.' };
    } finally {
      runtime.proxy = prevProxy;
    }
  } catch (err) {
    return { ok: false, error: err && err.message ? err.message : 'Proxy connection failed or timed out.' };
  } finally {
    try {
      await testSes.clearStorageData();
      await testSes.clearCache();
    } catch (_) {}
  }
}

// ── RAM-Only Cookie & Session Engine (100% Parity with Chrome Extension session-engine.js!) ──
const AUTH_COOKIE_NAMES = new Set([
  'SID', 'HSID', 'SSID', 'APISID', 'SAPISID',
  '__Secure-1PSID', '__Secure-3PSID',
  '__Secure-1PAPISID', '__Secure-3PAPISID',
  '__Secure-1PSIDTS', '__Secure-3PSIDTS',
  '__Secure-1PSIDCC', '__Secure-3PSIDCC', 'SIDCC',
  '__Secure-next-auth.session-token', 'next-auth.session-token',
]);

// Strip Google rotation cookies so shared sessions are NEVER invalidated/stalled
const BLOCKED_ROTATION_COOKIE_NAMES = new Set([
  '__Secure-1PSIDRTS', '__Secure-3PSIDRTS', 'SIDRTS', '__Secure-STRP',
  'LSID', '__Host-1PLSID', '__Host-3PLSID', '__Host-GAPS',
  'ACCOUNT_CHOOSER', 'SMSV', 'OTZ',
]);

const SAPISID_COOKIE_NAMES = new Set([
  'SAPISID', 'APISID', '__Secure-1PAPISID', '__Secure-3PAPISID',
]);

function deduplicateCookies(rawList) {
  if (!Array.isArray(rawList)) return [];
  const byKey = new Map();
  const googleWideAuth = new Set();
  for (const ck of rawList) {
    if (!ck || !ck.name) continue;
    const name = String(ck.name).trim();
    if (BLOCKED_ROTATION_COOKIE_NAMES.has(name)) continue;
    const cleanHost = String(ck.domain || '.google.com').trim().toLowerCase().replace(/^\.+/, '') || 'google.com';
    if (AUTH_COOKIE_NAMES.has(name) && cleanHost === 'google.com') {
      googleWideAuth.add(name);
    }
  }
  for (const ck of rawList) {
    if (!ck || !ck.name) continue;
    const name = String(ck.name).trim();
    if (BLOCKED_ROTATION_COOKIE_NAMES.has(name)) continue;
    const cleanHost = String(ck.domain || '.google.com').trim().toLowerCase().replace(/^\.+/, '') || 'google.com';
    if (cleanHost === 'accounts.google.com' || cleanHost.endsWith('.accounts.google.com')) continue;
    if (AUTH_COOKIE_NAMES.has(name) && googleWideAuth.has(name) && cleanHost !== 'google.com' && cleanHost.endsWith('.google.com')) {
      continue;
    }
    const ckPath = String(ck.path || '/');
    const key = `${cleanHost}|${ckPath}|${name}`;
    const prev = byKey.get(key);
    if (!prev || (prev.hostOnly && !ck.hostOnly)) {
      byKey.set(key, ck);
    }
  }
  return Array.from(byKey.values());
}

function computeAccountHash(cookies) {
  if (!Array.isArray(cookies) || !cookies.length) return '';
  let seed = '';
  const priority = ['SAPISID', '__Secure-1PAPISID', '__Secure-3PAPISID', 'SID', '__Secure-1PSID', '__Secure-3PSID'];
  for (const key of priority) {
    const found = cookies.find((c) => c && String(c.name || '').trim() === key && c.value);
    if (found) {
      seed = `${key}:${String(found.value).trim()}`;
      break;
    }
  }
  if (!seed) return '';
  let h = 0x811c9dc5;
  for (let i = 0; i < seed.length; i++) {
    h ^= seed.charCodeAt(i);
    h = Math.imul(h, 0x01000193) >>> 0;
  }
  return 'acc_' + h.toString(16).padStart(8, '0');
}

function extractSapisidCookieString(cookies) {
  if (!Array.isArray(cookies) || !cookies.length) return '';
  const map = new Map();
  for (const c of cookies) {
    if (!c || !c.name || !c.value) continue;
    const name = String(c.name).trim();
    if (SAPISID_COOKIE_NAMES.has(name) && !map.has(name)) {
      map.set(name, `${name}=${String(c.value).trim()}`);
    }
  }
  return Array.from(map.values()).join('; ');
}

function applySessionCookieHeaders(cleanCookies) {
  const googleMap = new Map();
  const labsMap = new Map();
  for (const c of cleanCookies || []) {
    if (!c || !c.name) continue;
    const name = String(c.name).trim();
    const val = String(c.value ?? '');
    if (!name || /[\r\n\0]/.test(name) || /[\r\n\0]/.test(val)) continue;
    const dom = String(c.domain || '').toLowerCase();
    if (dom.includes('labs.google')) {
      labsMap.set(name, `${name}=${val}`);
    } else {
      googleMap.set(name, `${name}=${val}`);
    }
  }
  runtime.googleCookieHeader = Array.from(googleMap.values()).join('; ');
  runtime.labsCookieHeader = Array.from(labsMap.values()).join('; ');
  runtime.currentSapisid = extractSapisidCookieString(cleanCookies);
  runtime.currentAccountHash = computeAccountHash(cleanCookies);
}

function mapSameSite(raw) {
  const s = String(raw || '').toLowerCase();
  if (s === 'no_restriction' || s === 'none') return 'no_restriction';
  if (s === 'strict') return 'strict';
  if (s === 'lax') return 'lax';
  return 'unspecified';
}

let googleJarClearedOnce = false;

async function clearGoogleJarCookies(ses, force = false) {
  if (!ses) return;
  if (googleJarClearedOnce && !force) return;
  try {
    const existing = await ses.cookies.get({});
    const removals = [];
    for (const c of existing) {
      const dom = String(c.domain || '').replace(/^\./, '').toLowerCase();
      if (/(?:^|\.)(?:flow\.google\.com|labs\.google|aisandbox-pa\.googleapis\.com|ogs\.google\.com|clients6\.google\.com|accounts\.google\.com)$/i.test(dom) || dom === 'google.com') {
        const scheme = c.secure ? 'https' : 'http';
        const hostForUrl = dom === 'google.com' ? 'www.google.com' : dom;
        removals.push(ses.cookies.remove(`${scheme}://${hostForUrl}${c.path || '/'}`, c.name).catch(() => {}));
      }
    }
    if (removals.length > 0) await Promise.all(removals);
    googleJarClearedOnce = true;
  } catch (_) {}
}

async function injectCookiesIntoSession(ses, rawCookiesArr, opts = {}) {
  const cookiesArr = deduplicateCookies(rawCookiesArr);
  if (!ses || cookiesArr.length === 0) return 0;
  // 100% parity with Chrome Extension session-engine.js:
  // Deliver Google Flow cookies strictly in RAM via webRequest Cookie header ONLY to Flow/Labs/API domains,
  // while keeping Chromium's disk cookie jar 100% free of shared Google cookies (so www.google.com stays clean
  // and ZERO shared Google cookies ever touch disk!).
  applySessionCookieHeaders(cookiesArr);
  await clearGoogleJarCookies(ses);
  if (opts.clearFlowOriginStorage) {
    try {
      await ses.clearStorageData({
        origin: 'https://flow.google.com',
        storages: ['localstorage', 'indexdb'],
      });
      await ses.clearStorageData({
        origin: 'https://labs.google',
        storages: ['localstorage', 'indexdb'],
      });
    } catch (_) {}
  }
  return cookiesArr.length;
}

// ── Create / Manage Native Flow WebContentsView ──
function layoutFlowView() {
  if (!mainWindow || mainWindow.isDestroyed() || !flowView) return;
  if (mainWindow.isMinimized()) return;
  const [w, h] = mainWindow.getContentSize();
  if (w < 100 || h < 100) return;
  if (flowViewVisible && !uiModalOpen) {
    flowView.setBounds({ x: 0, y: TOPBAR_HEIGHT, width: Math.max(320, w), height: Math.max(200, h - TOPBAR_HEIGHT) });
  } else {
    flowView.setBounds({ x: 0, y: h + 50, width: 0, height: 0 });
  }
}

async function ensureFlowView(_slotNum) {
  // Persistent Chromium workspace cache (identical to normal Chrome profile performance & browser storage),
  // while ALL Google Flow auth cookies stay 100% RAM-only via webRequest headers (zero Google cookies on disk!).
  const partName = 'persist:pakflow_studio';
  if (flowView && currentFlowPartition === partName && !flowView.webContents.isDestroyed()) {
    await applyProxyToFlowSession(flowView.webContents.session, flowView.webContents);
    return flowView;
  }

  if (flowView && mainWindow && !mainWindow.isDestroyed()) {
    try {
      mainWindow.contentView.removeChildView(flowView);
      flowView.webContents.close({ waitForBeforeUnload: false });
    } catch (_) {}
    flowView = null;
  }

  currentFlowPartition = partName;
  const flowSes = session.fromPartition(partName);
  attachDateSkewCertHandler(flowSes);

  // Clean consistent Chrome Desktop User-Agent + matching Client Hints (Sec-CH-UA)
  const chromeVer = process.versions.chrome || '134.0.6998.205';
  const chromeMajor = String(chromeVer).split('.')[0] || '134';
  const platformName = process.platform === 'darwin' ? '"macOS"' : '"Windows"';
  const cleanUa = process.platform === 'darwin'
    ? `Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/${chromeVer} Safari/537.36`
    : `Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/${chromeVer} Safari/537.36`;
  const secChUa = `"Google Chrome";v="${chromeMajor}", "Chromium";v="${chromeMajor}", "Not:A-Brand";v="24"`;
  const secChUaFull = `"Google Chrome";v="${chromeVer}", "Chromium";v="${chromeVer}", "Not:A-Brand";v="24.0.0.0"`;
  flowSes.setUserAgent(cleanUa);

  // 1) Mirror Chrome Extension DNR rules 78106 & 78107: block background RotateCookies / Logout
  flowSes.webRequest.onBeforeRequest(
    { urls: ['*://accounts.google.com/*RotateCookies*', '*://accounts.google.com/*Logout*'] },
    (details, callback) => {
      const urlStr = String(details.url || '');
      if (/RotateCookies/i.test(urlStr)) {
        return callback({ cancel: true });
      }
      const ref = String(details.referrer || '');
      if (/Logout/i.test(urlStr) && /flow\.google\.com|labs\.google|ogs\.google\.com/i.test(ref)) {
        return callback({ cancel: true });
      }
      callback({});
    }
  );

  // 2) Mirror Chrome Extension DNR rules 78103, 78104, 78108 + consistent Chrome Client Hints:
  // Scoped strictly to Google/Flow/Labs/API/Media domains (zero IPC overhead on unrelated static CDNs!).
  flowSes.webRequest.onBeforeSendHeaders(
    {
      urls: [
        'https://flow.google.com/*',
        'https://aisandbox-pa.googleapis.com/*',
        'https://ogs.google.com/*',
        'https://clients6.google.com/*',
        'https://www.google.com/*',
        'https://*.googleusercontent.com/*',
        'https://googleusercontent.com/*',
        'https://*.ggpht.com/*',
        'https://ggpht.com/*',
        'https://labs.google/*',
        'https://*.labs.google/*',
      ],
    },
    (details, callback) => {
      const headers = details.requestHeaders || {};
      const urlStr = String(details.url || '').toLowerCase();

      // Keep Sec-CH-UA Client Hints 100% consistent with User-Agent
      for (const k of Object.keys(headers)) {
        const lk = k.toLowerCase();
        if (lk === 'sec-ch-ua') headers[k] = secChUa;
        else if (lk === 'sec-ch-ua-full-version-list') headers[k] = secChUaFull;
        else if (lk === 'sec-ch-ua-mobile') headers[k] = '?0';
        else if (lk === 'sec-ch-ua-platform') headers[k] = platformName;
      }

      const isLabs = /^https:\/\/(?:[^/]+\.)?labs\.google\//.test(urlStr);
      const isFlowApiOrMedia = /^https:\/\/(?:flow\.google\.com|aisandbox-pa\.googleapis\.com|ogs\.google\.com|clients6\.google\.com|(?:[^/]+\.)?googleusercontent\.com|(?:[^/]+\.)?ggpht\.com)\//.test(urlStr);
      if (isLabs || isFlowApiOrMedia) {
        const desiredCookie = isLabs
          ? (runtime.labsCookieHeader || runtime.googleCookieHeader)
          : runtime.googleCookieHeader;
        if (desiredCookie) {
          for (const k of Object.keys(headers)) {
            if (k.toLowerCase() === 'cookie') delete headers[k];
          }
          headers.Cookie = desiredCookie;
        }
      }
      callback({ requestHeaders: headers });
    }
  );

  // 3) Strip Set-Cookie on Flow/API domains (prevents session rotation/clobbering) AND exempt
  // PakFlow's internal UI injection (projects-ui.js / content.js) from Trusted Types innerHTML restriction.
  flowSes.webRequest.onHeadersReceived(
    {
      urls: [
        'https://flow.google.com/*',
        'https://aisandbox-pa.googleapis.com/*',
        'https://ogs.google.com/*',
        'https://clients6.google.com/*',
        'https://*.googleusercontent.com/*',
        'https://googleusercontent.com/*',
        'https://*.ggpht.com/*',
        'https://ggpht.com/*',
        'https://labs.google/*',
        'https://*.labs.google/*',
      ],
    },
    (details, callback) => {
      const headers = details.responseHeaders || {};
      const urlStr = String(details.url || '').toLowerCase();
      const isUiHost = /^https:\/\/(?:flow\.google\.com|(?:[^/]+\.)?labs\.google|ogs\.google\.com)\//.test(urlStr);
      for (const k of Object.keys(headers)) {
        const lk = k.toLowerCase();
        if (lk === 'set-cookie') {
          delete headers[k];
        } else if (isUiHost && (lk === 'content-security-policy' || lk === 'content-security-policy-report-only')) {
          headers[k] = (headers[k] || []).map((val) =>
            String(val)
              .replace(/require-trusted-types-for\s+[^;]+;?/gi, '')
              .replace(/trusted-types\s+[^;]+;?/gi, '')
          );
        }
      }
      callback({ responseHeaders: headers });
    }
  );

  // 4) Surface clear feedback if Google Flow's Veo API returns HTTP 400/401/403/429 (rate-limit / out of credits on slot)
  let lastGenErrToastTs = 0;
  flowSes.webRequest.onCompleted(
    { urls: ['https://aisandbox-pa.googleapis.com/*'] },
    (details) => {
      if (details.method === 'POST' && details.statusCode >= 400) {
        const now = Date.now();
        if (now - lastGenErrToastTs > 10000) {
          lastGenErrToastTs = now;
          const hint = details.statusCode === 429
            ? 'Server busy / rate-limited — try switching Server or wait 15s.'
            : details.statusCode === 401 || details.statusCode === 403
              ? 'Session auth rejected — click Reload or switch Server.'
              : `Google Flow API returned HTTP ${details.statusCode}. Try switching Server.`;
          sendToUi('pakflow:toast', { text: `Generation notice (${details.statusCode}): ${hint}`, type: 'warn' });
        }
      }
    }
  );

  // Native Downloads → ~/Downloads/PakFlow/
  flowSes.on('will-download', (_ev, item) => {
    try {
      const dlDir = path.join(app.getPath('downloads'), 'PakFlow');
      fs.mkdirSync(dlDir, { recursive: true });
      const safeName = item.getFilename().replace(/[<>:"/\\|?*]+/g, '_');
      const savePath = path.join(dlDir, safeName);
      item.setSavePath(savePath);
      sendToUi('pakflow:download-event', { status: 'started', filename: safeName, savePath });
      item.on('updated', (_e, st) => {
        if (st === 'progressing' && item.getTotalBytes() > 0) {
          const pct = Math.round((item.getReceivedBytes() / item.getTotalBytes()) * 100);
          sendToUi('pakflow:download-event', { status: 'progress', filename: safeName, percent: pct });
        }
      });
      item.once('done', (_e, st) => {
        sendToUi('pakflow:download-event', { status: st === 'completed' ? 'completed' : 'failed', filename: safeName, savePath });
      });
    } catch (_) {}
  });

  flowView = new WebContentsView({
    webPreferences: {
      session: flowSes,
      preload: path.join(__dirname, 'preload-flow.js'),
      contextIsolation: true,
      nodeIntegration: false,
      nodeIntegrationInSubFrames: true,
      sandbox: false,
      devTools: IS_DEV,
      spellcheck: true,
      backgroundThrottling: false,
    },
  });

  const wc = flowView.webContents;

  // Preload-flow.js injects CSS synchronously at document_start BEFORE first paint;
  // on dom-ready we only sync latest user mask/credits cleanly.
  wc.on('dom-ready', () => {
    try { wc.setZoomFactor(Number(runtime.zoomFactor || 1.0)); } catch (_) {}
    try { sendUserMaskToFlow(); } catch (_) {}
  });

  // Hard security: block DevTools shortcuts, force-close DevTools & protect Google Admin account/billing pages
  if (!IS_DEV) {
    wc.on('devtools-opened', () => {
      try { wc.closeDevTools(); } catch (_) {}
    });
  }
  wc.on('before-input-event', (event, input) => {
    if (!IS_DEV) {
      const k = String(input.key || '').toLowerCase();
      if (
        k === 'f12' ||
        ((input.control || input.meta) && input.shift && ['i', 'j', 'c'].includes(k)) ||
        ((input.control || input.meta) && k === 'u')
      ) {
        event.preventDefault();
      }
    }
  });

  // Auto-capture ANY Google Flow project navigation directly from webContents (100% guaranteed project save!)
  const autoCaptureProjectFromUrl = (rawUrl) => {
    try {
      const u = String(rawUrl || '').trim();
      const m = u.match(/^https:\/\/(?:flow\.google\.com|(?:[a-z0-9-]+\.)?labs\.google)\/(?:fx\/tools\/flow\/)?project\/([a-z0-9_-]{8,80})/i);
      if (!m || !m[1]) return;
      const rawId = m[1].trim();
      if (!rawId) return;
      const pageTitle = String(wc.getTitle() || '').replace(/\s*[-–|]\s*(?:Google\s+)?Flow.*$/i, '').trim();
      saveProjectToExtStore({
        id: rawId.toLowerCase(),
        rawId,
        url: u,
        title: pageTitle && !/^(?:flow|google flow|untitled)$/i.test(pageTitle) ? pageTitle : '',
        slot: 'slot_' + Number(runtime.activeSlot || 1),
      });
    } catch (_) {}
  };
  wc.on('did-navigate-in-page', (_e, navUrl, isMainFrame) => {
    if (isMainFrame) autoCaptureProjectFromUrl(navUrl);
  });
  wc.on('did-navigate', (_e, navUrl) => {
    autoCaptureProjectFromUrl(navUrl);
  });

  // Auto-recover smoothly if Chromium renderer process crashes (e.g. GPU reset or low RAM)
  wc.on('render-process-gone', (_e, details) => {
    try {
      if (details && details.reason !== 'clean-exit') {
        sendToUi('pakflow:toast', { text: 'Flow studio recovered from a glitch. Reloading...', type: 'warn' });
        setTimeout(() => {
          try {
            if (flowView && flowView.webContents && !flowView.webContents.isDestroyed()) {
              flowView.webContents.reload();
            }
          } catch (_) {}
        }, 700);
      }
    } catch (_) {}
  });

  wc.on('will-navigate', (event, targetUrl) => {
    if (isBlockedGoogleUrl(targetUrl)) {
      event.preventDefault();
      sendToUi('pakflow:toast', { text: 'Google account & billing pages are protected by PakFlow.', type: 'warn' });
    }
  });

  wc.setWindowOpenHandler(({ url }) => {
    if (isBlockedGoogleUrl(url)) return { action: 'deny' };
    if (/^https?:\/\/(?:flow\.google\.com|labs\.google)/i.test(url)) {
      wc.loadURL(url).catch(() => {});
      return { action: 'deny' };
    }
    shell.openExternal(url).catch(() => {});
    return { action: 'deny' };
  });

  wc.on('did-finish-load', () => {
    sendUserMaskToFlow();
    sendToUi('pakflow:flow-status', { loading: false, url: wc.getURL() });
  });
  wc.on('did-start-loading', () => {
    sendToUi('pakflow:flow-status', { loading: true, url: wc.getURL() });
  });
  wc.on('did-fail-load', (_e, code, desc, url) => {
    if (code === -3) return; // Aborted normal redirect
    sendToUi('pakflow:flow-status', { loading: false, error: `${desc} (${code})`, url });
  });

  await applyProxyToFlowSession(flowSes, wc);
  mainWindow.contentView.addChildView(flowView);
  layoutFlowView();
  return flowView;
}

function setFlowViewVisible(visible) {
  flowViewVisible = Boolean(visible);
  layoutFlowView();
}

function resolveSlotMode(slotNum) {
  const n = Number(slotNum || 0);
  const found = Array.isArray(runtime.slots) ? runtime.slots.find((s) => Number(s.slotNumber) === n) : null;
  if (found && found.mode) {
    return String(found.mode).toLowerCase() === 'nano_banana' ? 'nano_banana' : 'google_flow';
  }
  return (n >= 11 && n <= 15) ? 'nano_banana' : 'google_flow';
}

// ── Slot Sync & Launch Flow ──
async function fetchSlotsList(mode = 'google_flow') {
  const qMode = mode === 'nano_banana' ? 'nano' : 'flow';
  const res = await apiFetch(`/api/slots?mode=${qMode}&includeCookies=0&ext_v=${PAKFLOW_EXT_VER}`);
  if (!res.ok || !res.data) {
    throw new Error(res.data?.message || res.data?.error || 'Could not fetch server slots.');
  }
  if (res.data.flowLocked) {
    throw new Error(res.data.message || 'Your plan is locked or expired. Please renew your plan.');
  }
  runtime.slots = Array.isArray(res.data.slots) ? res.data.slots : (Array.isArray(res.data.files) ? res.data.files : []);
  const nextHashes = {};
  for (const s of runtime.slots) {
    const sKey = s && s.id ? String(s.id) : (s && s.slotNumber ? ('slot_' + s.slotNumber) : '');
    const sHash = s && typeof s.accountHash === 'string' ? s.accountHash.trim() : '';
    if (sKey && sHash) nextHashes[sKey] = sHash;
  }
  runtime.slotAccountHashes = nextHashes;
  runtime.assignedServer = res.data.assignedServer || null;
  runtime.accessPolicy = res.data.accessPolicy || {};
  if (res.data.slotsVersion) runtime.lastSlotsVersion = String(res.data.slotsVersion);
  return res.data;
}

async function launchSlot(slotNum, opts = {}) {
  const prevSlot = Number(runtime.activeSlot || 0);
  const mode = resolveSlotMode(slotNum);
  runtime.activeMode = mode;
  runtime.activeSlot = slotNum;
  saveVaultState();

  sendToUi('pakflow:flow-status', { loading: true, message: `Syncing Server ${slotNum}...` });

  // Use fresh RAM-cached cookies (<5 min) or inline cookies from /api/slots for near-instant server switching!
  let cookies = null;
  let versionTs = 0;
  const cachedMem = runtime.cookiesBySlot[slotNum];
  const cachedSlot = runtime.slots.find((s) => Number(s.slotNumber) === Number(slotNum));
  if (!opts.forceRefetch && cachedMem && Array.isArray(cachedMem.cookies) && cachedMem.cookies.length > 0 && (Date.now() - Number(cachedMem.ts || 0)) < 300000) {
    cookies = cachedMem.cookies;
    versionTs = Number(cachedSlot?.versionTs || 0);
  } else if (!opts.forceRefetch && cachedSlot && Array.isArray(cachedSlot.cookies) && cachedSlot.cookies.length > 0) {
    cookies = cachedSlot.cookies;
    versionTs = Number(cachedSlot.versionTs || 0);
  } else {
    const hdrs = {};
    if (!opts.forceRefetch && runtime.lastSlotEtag && runtime.activeSlot === slotNum) {
      hdrs['If-None-Match'] = runtime.lastSlotEtag;
    }
    const cRes = await apiFetch(`/api/cookies/${slotNum}?ext_v=${PAKFLOW_EXT_VER}`, { headers: hdrs });
    if (cRes.status === 401 && cRes.data?.forceLogout) {
      await handleForcedLogout(formatLogoutReason(cRes.data, 'Session expired or signed in on another device.'));
      return { ok: false, error: formatLogoutReason(cRes.data, 'Session expired.') };
    }
    if (cRes.status === 429) {
      throw new Error(cRes.data?.message || 'Too many server switches. Please wait a few minutes.');
    }
    if (cRes.status === 304 && flowView) {
      setFlowViewVisible(true);
      sendToUi('pakflow:flow-status', { loading: false, slotNumber: slotNum });
      return { ok: true, slotNumber: slotNum, cached: true };
    }
    if (!cRes.ok || !cRes.data || cRes.data.flowLocked) {
      throw new Error(cRes.data?.message || cRes.data?.error || `Server ${slotNum} is not available right now.`);
    }
    cookies = decryptEncryptedCookies(cRes.data, runtime.token, PAKFLOW_EXT_VER);
    versionTs = Number(cRes.data.versionTs || 0);
    const etag = cRes.headers?.get?.('etag');
    if (etag) runtime.lastSlotEtag = etag;
  }

  if (!cookies || cookies.length === 0) {
    throw new Error(`Server ${slotNum} currently has no active session cookies. Please select another server.`);
  }

  const view = await ensureFlowView(slotNum);
  const slotChanged = prevSlot !== Number(slotNum);
  const injected = await injectCookiesIntoSession(view.webContents.session, cookies, {
    clearFlowOriginStorage: slotChanged,
  });
  if (injected <= 0) {
    throw new Error('Failed to inject session cookies into secure workspace.');
  }

  runtime.cookiesBySlot[slotNum] = { cookies, ts: Date.now(), accountHash: runtime.currentAccountHash };
  runtime.cookieHash = crypto.createHash('md5').update(JSON.stringify(cookies.map((c) => [c.name, c.value]))).digest('hex');
  if (versionTs > 0) runtime.lastSlotsVersion = String(versionTs);

  setFlowViewVisible(true);
  const safeCustomUrl = (opts.targetUrl && /^https:\/\/(?:flow\.google\.com|(?:[a-z0-9-]+\.)?labs\.google)\//i.test(String(opts.targetUrl)))
    ? String(opts.targetUrl).trim()
    : '';
  const targetUrl = safeCustomUrl || (mode === 'nano_banana' ? NANO_HOME_URL : FLOW_HOME_URL);
  await view.webContents.loadURL(targetUrl);
  sendUserMaskToFlow();
  sendToUi('pakflow:state-sync', getPublicUiState());
  return { ok: true, slotNumber: slotNum, cookieCount: injected };
}

// ── Background Heartbeat & Lightweight Version Polling ──
function stopBackgroundLoops() {
  if (runtime.timers.heartbeat) clearInterval(runtime.timers.heartbeat);
  if (runtime.timers.cookieSync) clearInterval(runtime.timers.cookieSync);
  runtime.timers.heartbeat = null;
  runtime.timers.cookieSync = null;
}

function startBackgroundLoops() {
  stopBackgroundLoops();
  // 1) Auth & Credits Heartbeat every 60s
  runtime.timers.heartbeat = setInterval(async () => {
    if (!runtime.token) return;
    try {
      const res = await apiFetch('/api/auth/me');
      if (res.status === 401 || res.data?.forceLogout || res.data?.loggedOutOtherDevice) {
        await handleForcedLogout(formatLogoutReason(res.data, 'Session ended. Please sign in again.'));
        return;
      }
      if (res.ok && res.data?.user) {
        runtime.user = res.data.user;
        if (res.data.accessPolicy && typeof res.data.accessPolicy === 'object') {
          runtime.accessPolicy = res.data.accessPolicy;
        }
        if (typeof res.data.token === 'string' && res.data.token.trim() && res.data.token.trim() !== runtime.token) {
          runtime.token = res.data.token.trim();
          saveVaultState();
        }
        sendUserMaskToFlow();
        sendToUi('pakflow:state-sync', getPublicUiState());
        const stLower = String(runtime.user.status || '').toLowerCase();
        if (stLower === 'suspended' || stLower === 'expired' || runtime.user.planActive === false) {
          await handleForcedLogout('Your plan has expired or been suspended. Please contact support.');
        }
      }
    } catch (_) {}
  }, 60000);

  // 2) Lightweight /api/slots/version check every 45s — silently updates RAM cookies & live accessPolicy!
  runtime.timers.cookieSync = setInterval(async () => {
    if (!runtime.token || !flowView || flowView.webContents.isDestroyed()) return;
    try {
      const vr = await apiFetch(`/api/slots/version?slot=${runtime.activeSlot}`);
      if (!vr.ok || !vr.data) return;
      if (vr.data.accessPolicy && typeof vr.data.accessPolicy === 'object') {
        const prevMode = runtime.accessPolicy?.profileAvatarMode;
        runtime.accessPolicy = vr.data.accessPolicy;
        if (prevMode !== runtime.accessPolicy.profileAvatarMode) {
          sendUserMaskToFlow();
        }
      }
      const remoteVer = String(vr.data.version || '');
      if (!runtime.lastSlotsVersion) {
        runtime.lastSlotsVersion = remoteVer;
        return;
      }
      if (remoteVer && remoteVer !== runtime.lastSlotsVersion) {
        runtime.lastSlotsVersion = remoteVer;
        runtime.lastSlotEtag = '';
        const cRes = await apiFetch(`/api/cookies/${runtime.activeSlot}?ext_v=${PAKFLOW_EXT_VER}`);
        if (cRes.ok && cRes.data && !cRes.data.flowLocked) {
          const freshCookies = decryptEncryptedCookies(cRes.data, runtime.token, PAKFLOW_EXT_VER);
          if (freshCookies.length > 0 && flowView && !flowView.webContents.isDestroyed()) {
            await injectCookiesIntoSession(flowView.webContents.session, freshCookies);
            runtime.cookiesBySlot[runtime.activeSlot] = { cookies: freshCookies, ts: Date.now(), accountHash: runtime.currentAccountHash };
            sendUserMaskToFlow();
          }
        }
      }
    } catch (_) {}
  }, 45000);
}

function formatLogoutReason(data, fallback) {
  const msg = data && typeof data.message === 'string' ? data.message.trim() : '';
  if (msg && msg !== 'device_session_revoked' && msg !== 'session_revoked') {
    return msg;
  }
  const err = data && typeof data.error === 'string' ? data.error.trim().toLowerCase() : '';
  if (err === 'device_session_revoked' || data?.loggedOutOtherDevice) {
    return 'Signed out: your account was logged in on another device or browser. Sign in again to use this PC.';
  }
  if (err === 'session_revoked') {
    return 'Your session was refreshed by Admin. Please sign in again.';
  }
  if (err === 'account_suspended' || err === 'suspended') {
    return 'Your account is suspended. Please contact support.';
  }
  return fallback || 'Your session ended. Please sign in again.';
}

async function handleForcedLogout(reason) {
  stopBackgroundLoops();
  runtime.token = null;
  runtime.user = null;
  runtime.slots = [];
  runtime.lastSlotEtag = '';
  runtime.currentSapisid = '';
  runtime.currentAccountHash = '';
  runtime.googleCookieHeader = '';
  runtime.labsCookieHeader = '';
  runtime.cookiesBySlot = {};
  cloudProjectsLastSig = '';
  saveVaultState(true);
  setFlowViewVisible(false);
  if (flowView && mainWindow && !mainWindow.isDestroyed()) {
    try {
      mainWindow.contentView.removeChildView(flowView);
      const oldSes = flowView.webContents.session;
      flowView.webContents.close({ waitForBeforeUnload: false });
      await clearGoogleJarCookies(oldSes, true);
      await oldSes.clearStorageData({ origin: 'https://flow.google.com', storages: ['localstorage', 'indexdb', 'cookies'] }).catch(() => {});
      await oldSes.clearStorageData({ origin: 'https://labs.google', storages: ['localstorage', 'indexdb', 'cookies'] }).catch(() => {});
    } catch (_) {}
    flowView = null;
    currentFlowPartition = null;
  }
  sendToUi('pakflow:forced-logout', { reason: reason || 'Signed out.' });
  sendToUi('pakflow:state-sync', getPublicUiState());
}

// ── Lightweight In-App Hot-Patch (~50KB instant Flow UI/Mod update without full .exe!) ──
async function checkAndApplyHotPatch(dApp) {
  try {
    if (!dApp || typeof dApp !== 'object') return false;
    const remotePatchVer = String(dApp.hotPatchVersion || '').trim();
    const filesMap = dApp.hotPatchFiles && typeof dApp.hotPatchFiles === 'object' ? dApp.hotPatchFiles : null;
    if (!remotePatchVer || !filesMap || remotePatchVer === runtime.hotPatchVersion) return false;
    const allowedNames = new Set([
      'projects-ui.js', 'projects-ui.css', 'projects-store.js', 'flow-appearance.css', 'account-display.js',
      'core_module.js', 'content.js', 'credit-tracker-main.js', 'credit-tracker-bridge.js',
      'mobile-desktop-shim.js', 'flow-main.js', 'flow-redirect.js', 'nano-flow-helper.js',
      'about-refresh.js', 'error-shield.js',
    ]);
    const dir = hotPatchDir();
    fs.mkdirSync(dir, { recursive: true });
    let appliedCount = 0;
    for (const [fname, url] of Object.entries(filesMap)) {
      const cleanName = path.basename(String(fname || ''));
      if (!allowedNames.has(cleanName) || !/^https:\/\//i.test(String(url || ''))) continue;
      const resp = await net.fetch(String(url), { cache: 'no-store' });
      if (!resp.ok) continue;
      const txt = await resp.text();
      if (txt && txt.length > 20 && txt.length < 2 * 1024 * 1024) {
        fs.writeFileSync(path.join(dir, cleanName), txt, 'utf8');
        appliedCount++;
      }
    }
    if (appliedCount > 0) {
      runtime.hotPatchVersion = remotePatchVer;
      saveVaultState();
      sendToUi('pakflow:toast', { text: `Instant Patch ${remotePatchVer} applied (${appliedCount} file(s)) — refreshing workspace...`, type: 'success' });
      sendToUi('pakflow:state-sync', getPublicUiState());
      if (flowView && !flowView.webContents.isDestroyed()) {
        flowView.webContents.reload();
      }
      return true;
    }
  } catch (_) {}
  return false;
}

function compareSemver(a, b) {
  const pa = String(a || '0').replace(/^v/i, '').split('.').map((x) => parseInt(x, 10) || 0);
  const pb = String(b || '0').replace(/^v/i, '').split('.').map((x) => parseInt(x, 10) || 0);
  const len = Math.max(pa.length, pb.length);
  for (let i = 0; i < len; i++) {
    const diff = (pa[i] || 0) - (pb[i] || 0);
    if (diff !== 0) return diff;
  }
  return 0;
}

const GITHUB_UPDATE_FEED_URL = 'https://github.com/pakrizwan69/flow/releases/latest/download/';

function resolveDesktopFeedUrl(dApp) {
  const raw = dApp && dApp.updateFeedUrl ? String(dApp.updateFeedUrl).trim() : '';
  if (raw && /^https?:\/\//i.test(raw) && !/\/downloads\/desktop\/?$/i.test(raw)) {
    return raw.endsWith('/') ? raw : `${raw}/`;
  }
  return GITHUB_UPDATE_FEED_URL;
}

// ── Zero-Uninstall Delta Auto-Updater (`electron-updater`) + Silent Auto-Download ──
let triggerBackgroundUpdateCheck = null;
let autoDownloadTriggeredVer = '';

async function initAutoUpdater() {
  if (!autoUpdater || !app.isPackaged) return;
  autoUpdater.autoDownload = runtime.autoUpdate !== false;
  autoUpdater.autoInstallOnAppQuit = runtime.autoUpdate !== false;
  autoUpdater.allowDowngrade = false;

  autoUpdater.on('checking-for-update', () => {
    // Keep existing available/downloaded badge visible during background re-checks
    if (runtime.updateState.status === 'available' || runtime.updateState.status === 'downloaded' || runtime.updateState.status === 'downloading') {
      return;
    }
    runtime.updateState = { status: 'checking', version: '', percent: 0, forceUpdate: false, message: 'Checking for updates...' };
    sendToUi('pakflow:update-state', runtime.updateState);
  });
  autoUpdater.on('update-available', (info) => {
    const ver = String(info?.version || '');
    const autoDl = runtime.autoUpdate !== false;
    runtime.updateState = {
      status: autoDl ? 'downloading' : 'available',
      version: ver,
      percent: 0,
      forceUpdate: runtime.updateState.forceUpdate,
      message: autoDl
        ? `v${ver} launched — silently downloading update in background...`
        : `v${ver} launched! Click Download Update to install (no uninstall needed).`,
    };
    sendToUi('pakflow:update-state', runtime.updateState);
    // Guarantee silent background download starts immediately when autoUpdate is ON
    if (autoDl && ver && autoDownloadTriggeredVer !== ver) {
      autoDownloadTriggeredVer = ver;
      setTimeout(() => {
        if (runtime.updateState.status === 'downloading' && Number(runtime.updateState.percent || 0) === 0) {
          autoUpdater.downloadUpdate().catch(() => {});
        }
      }, 1500);
    }
  });
  autoUpdater.on('download-progress', (prog) => {
    runtime.updateState = Object.assign({}, runtime.updateState, {
      status: 'downloading',
      percent: Math.round(Number(prog?.percent || 0)),
    });
    sendToUi('pakflow:update-state', runtime.updateState);
  });
  autoUpdater.on('update-downloaded', (info) => {
    const ver = String(info?.version || runtime.updateState.version || '');
    autoUpdater.autoInstallOnAppQuit = true;
    runtime.updateState = {
      status: 'downloaded',
      version: ver,
      percent: 100,
      forceUpdate: runtime.updateState.forceUpdate,
      message: `v${ver} downloaded & ready! Click Restart & Apply (or it auto-installs silently when you close PakFlow).`,
    };
    sendToUi('pakflow:update-state', runtime.updateState);
  });
  autoUpdater.on('update-not-available', () => {
    if (runtime.updateState.status === 'checking') {
      runtime.updateState = { status: 'idle', version: '', percent: 0, forceUpdate: false, message: '' };
      sendToUi('pakflow:update-state', runtime.updateState);
    }
  });
  autoUpdater.on('error', () => {
    autoDownloadTriggeredVer = '';
    if (runtime.updateState.status === 'checking' || runtime.updateState.status === 'downloading') {
      runtime.updateState = { status: 'idle', version: '', percent: 0, forceUpdate: false, message: '' };
      sendToUi('pakflow:update-state', runtime.updateState);
    }
  });

  const checkFeedsWithFallback = async (dApp) => {
    const primaryUrl = resolveDesktopFeedUrl(dApp);
    const urls = primaryUrl === GITHUB_UPDATE_FEED_URL
      ? [GITHUB_UPDATE_FEED_URL]
      : [primaryUrl, GITHUB_UPDATE_FEED_URL];
    let lastRes = null;
    for (const feedUrl of urls) {
      try {
        autoUpdater.setFeedURL({ provider: 'generic', url: feedUrl });
        const res = await autoUpdater.checkForUpdates();
        lastRes = res;
        const fv = String(res?.updateInfo?.version || '').trim().replace(/^v/i, '');
        if (fv && compareSemver(fv, APP_VERSION) > 0) {
          return res;
        }
      } catch (_) {}
    }
    return lastRes;
  };

  const runCheck = async () => {
    try {
      if (runtime.updateState.status === 'downloading' || runtime.updateState.status === 'downloaded') {
        return;
      }
      const autoOn = runtime.autoUpdate !== false;
      autoUpdater.autoDownload = autoOn;
      autoUpdater.autoInstallOnAppQuit = autoOn;

      const cfg = await apiFetch('/api/desktop/config').catch(() => ({ ok: false }));
      let dApp = null;
      if (cfg.ok && cfg.data?.desktopApp) {
        dApp = cfg.data.desktopApp;
        runtime.updateState.forceUpdate = Boolean(dApp.forceUpdate);
        await checkAndApplyHotPatch(dApp);
      }

      // ALWAYS check GitHub Releases feed (with automatic fallback) so silent auto-download works even if DB feedUrl is stale!
      const res = await checkFeedsWithFallback(dApp);
      const feedVer = String(res?.updateInfo?.version || '').trim().replace(/^v/i, '');
      const cfgVer = String(dApp?.version || '').trim().replace(/^v/i, '');
      const hasFeedNewer = Boolean(feedVer && compareSemver(feedVer, APP_VERSION) > 0);

      if (!hasFeedNewer && cfgVer && compareSemver(cfgVer, APP_VERSION) > 0) {
        runtime.updateState = {
          status: 'available',
          version: cfgVer,
          percent: 0,
          forceUpdate: Boolean(dApp?.forceUpdate),
          downloadUrl: dApp?.downloadUrl
            ? (String(dApp.downloadUrl).startsWith('http') ? String(dApp.downloadUrl) : `${API_BASE}${dApp.downloadUrl}`)
            : `${API_BASE}/downloads/desktop`,
          message: `v${cfgVer} launched! Click Download Update to install.`,
        };
        sendToUi('pakflow:update-state', runtime.updateState);
      } else if (!hasFeedNewer && runtime.updateState.status === 'checking') {
        runtime.updateState = { status: 'idle', version: '', percent: 0, forceUpdate: false, message: '' };
        sendToUi('pakflow:update-state', runtime.updateState);
      }
    } catch (_) {}
  };

  triggerBackgroundUpdateCheck = runCheck;
  setTimeout(runCheck, 3000);
  runtime.timers.updateCheck = setInterval(runCheck, 5 * 60 * 1000);
}

function getPublicUiState() {
  return {
    appVersion: APP_VERSION,
    isDev: IS_DEV,
    autoUpdate: runtime.autoUpdate !== false,
    zoomFactor: Number(runtime.zoomFactor || 1.0),
    hotPatchVersion: runtime.hotPatchVersion || '',
    authenticated: Boolean(runtime.token && runtime.user),
    user: runtime.user,
    slots: runtime.slots.map((s) => ({
      slotNumber: s.slotNumber,
      name: s.name,
      serverType: s.serverType,
      isActive: s.isActive,
      hasCookies: s.hasCookies,
      mode: s.mode,
    })),
    activeMode: runtime.activeMode,
    activeSlot: runtime.activeSlot,
    assignedServer: runtime.assignedServer,
    proxy: {
      enabled: Boolean(runtime.proxy.enabled),
      selectedAdminId: runtime.proxy.selectedAdminId || '',
      selectedAdminName: runtime.proxy.selectedAdminName || '',
      protocol: runtime.proxy.protocol || 'http',
      host: runtime.proxy.selectedAdminId ? '' : (runtime.proxy.host || ''),
      port: runtime.proxy.selectedAdminId ? '' : (runtime.proxy.port || ''),
      username: runtime.proxy.selectedAdminId ? '' : (runtime.proxy.username || ''),
      hasPassword: Boolean(!runtime.proxy.selectedAdminId && runtime.proxy.password),
      lastTestedIp: runtime.proxy.lastTestedIp || '',
      lastTestedCountry: runtime.proxy.lastTestedCountry || '',
    },
    allowCustomProxy: Boolean(runtime.allowCustomProxy),
    adminProxies: (runtime.adminProxies || []).map((p) => ({
      id: p.id,
      name: p.name,
      country: p.country || '',
      protocol: p.protocol || 'http',
    })),
    updateState: runtime.updateState,
  };
}

// ── Main Window Creation ──
function createMainWindow() {
  Menu.setApplicationMenu(null);
  mainWindow = new BrowserWindow({
    width: 1360,
    height: 860,
    minWidth: 960,
    minHeight: 640,
    backgroundColor: '#07070c',
    title: `PakFlow Desktop Studio v${APP_VERSION}`,
    icon: path.join(__dirname, 'assets', 'icon.png'),
    show: false,
    webPreferences: {
      preload: path.join(__dirname, 'preload-ui.js'),
      contextIsolation: true,
      nodeIntegration: false,
      sandbox: true,
      devTools: IS_DEV,
    },
  });

  mainWindow.once('ready-to-show', () => {
    mainWindow.show();
  });

  mainWindow.on('resize', layoutFlowView);
  mainWindow.on('maximize', () => { layoutFlowView(); setTimeout(layoutFlowView, 80); });
  mainWindow.on('unmaximize', () => { layoutFlowView(); setTimeout(layoutFlowView, 80); });
  mainWindow.on('restore', () => { layoutFlowView(); setTimeout(layoutFlowView, 120); setTimeout(layoutFlowView, 320); });
  mainWindow.on('show', () => { layoutFlowView(); setTimeout(layoutFlowView, 80); });

  if (!IS_DEV) {
    mainWindow.webContents.on('devtools-opened', () => {
      try { mainWindow.webContents.closeDevTools(); } catch (_) {}
    });
    mainWindow.webContents.on('before-input-event', (event, input) => {
      const k = String(input.key || '').toLowerCase();
      if (k === 'f12' || ((input.control || input.meta) && input.shift && ['i', 'j', 'c'].includes(k))) {
        event.preventDefault();
      }
    });
  }

  mainWindow.loadFile(path.join(__dirname, 'renderer', 'index.html'));
}

// ── IPC Handlers ──
ipcMain.handle('pakflow:bootstrap', async () => {
  loadVaultState();
  if (runtime.token) {
    try {
      const me = await apiFetch('/api/auth/me');
      if (me.ok && me.data?.user) {
        runtime.user = me.data.user;
        if (me.data.accessPolicy && typeof me.data.accessPolicy === 'object') {
          runtime.accessPolicy = me.data.accessPolicy;
        }
        if (typeof me.data.token === 'string' && me.data.token.trim()) {
          runtime.token = me.data.token.trim();
        }
        saveVaultState();
        const bootMode = runtime.activeMode === 'nano_banana' ? 'nano_banana' : 'google_flow';
        await Promise.all([
          fetchSlotsList(bootMode).catch(() => {}),
          fetchAdminProxies(),
          pullCloudProjectsFromServer(),
        ]);
        const firstActiveBoot = runtime.slots.find((s) => s && s.isActive && s.hasCookies);
        const defaultSlot = bootMode === 'nano_banana'
          ? Number(firstActiveBoot?.slotNumber || runtime.activeSlot || 11)
          : Number(runtime.assignedServer?.defaultSlot || runtime.activeSlot || firstActiveBoot?.slotNumber || 1);
        startBackgroundLoops();
        launchSlot(defaultSlot).catch((err) => {
          sendToUi('pakflow:toast', { text: err.message || 'Could not launch Flow slot', type: 'error' });
        });
      } else if (me.status === 401 || me.data?.forceLogout || me.data?.loggedOutOtherDevice) {
        runtime.token = null;
        runtime.user = null;
        saveVaultState();
      } else if (runtime.user) {
        // Transient network / 5xx error: keep user signed in persistently and retry in background!
        startBackgroundLoops();
      }
    } catch (_) {
      if (runtime.user) startBackgroundLoops();
    }
  }
  return getPublicUiState();
});

ipcMain.handle('pakflow:login', async (_e, { email, password }) => {
  const cleanEmail = String(email || '').trim();
  const cleanPass = String(password || '');
  if (!cleanEmail || !cleanPass) {
    return { ok: false, error: 'Email and password are required.' };
  }
  try {
    const res = await apiFetch('/api/auth/login', {
      method: 'POST',
      body: {
        email: cleanEmail,
        password: cleanPass,
        deviceId: getHardwareDeviceId(),
        clientApp: 'pakflow_desktop',
      },
    });
    if (!res.ok || !res.data?.token) {
      return {
        ok: false,
        error: res.data?.message || res.data?.error || 'Invalid email or password.',
      };
    }
    runtime.token = res.data.token;
    runtime.user = res.data.user || { email: cleanEmail };
    if (res.data.accessPolicy && typeof res.data.accessPolicy === 'object') {
      runtime.accessPolicy = res.data.accessPolicy;
    }
    saveVaultState(true);

    await Promise.all([
      fetchSlotsList('google_flow'),
      fetchAdminProxies(),
      pullCloudProjectsFromServer(),
    ]);
    const assigned = Number(runtime.assignedServer?.defaultSlot || 1);
    startBackgroundLoops();
    await launchSlot(assigned);
    return { ok: true, state: getPublicUiState() };
  } catch (err) {
    return { ok: false, error: err && err.message ? err.message : 'Login failed. Check your internet connection.' };
  }
});

ipcMain.handle('pakflow:logout', async () => {
  try {
    if (runtime.token) {
      await apiFetch('/api/auth/signout', { method: 'POST', body: {} }).catch(() => {});
    }
  } catch (_) {}
  await handleForcedLogout('You have signed out cleanly.');
  return { ok: true };
});

ipcMain.handle('pakflow:switch-slot', async (_e, { slotNumber, mode }) => {
  try {
    const nextMode = mode || resolveSlotMode(Number(slotNumber));
    if (nextMode !== runtime.activeMode || !runtime.slots.length) {
      await fetchSlotsList(nextMode);
    }
    const firstActiveInMode = runtime.slots.find((s) => s && s.isActive && s.hasCookies);
    const targetNum = Number(slotNumber)
      || (nextMode === 'nano_banana'
        ? Number(firstActiveInMode?.slotNumber || runtime.slots[0]?.slotNumber || 11)
        : Number(runtime.assignedServer?.defaultSlot || firstActiveInMode?.slotNumber || 1));
    const curUrl = (flowView && !flowView.webContents.isDestroyed()) ? String(flowView.webContents.getURL() || '') : '';
    const isStuckOnAbout = /\/about(?:\/|$)/i.test(curUrl);
    await launchSlot(targetNum, { forceRefetch: isStuckOnAbout });
    return { ok: true, state: getPublicUiState() };
  } catch (err) {
    return { ok: false, error: err && err.message ? err.message : 'Could not switch server.' };
  }
});

ipcMain.handle('pakflow:reload-flow', async (_e, { hard }) => {
  try {
    if (hard) {
      await launchSlot(runtime.activeSlot, { forceRefetch: true });
    } else if (flowView && !flowView.webContents.isDestroyed()) {
      flowView.webContents.reload();
    }
    return { ok: true };
  } catch (err) {
    return { ok: false, error: err?.message || 'Reload failed.' };
  }
});

ipcMain.handle('pakflow:set-zoom', (_e, factor) => {
  const z = Math.round(Math.max(0.5, Math.min(1.5, Number(factor) || 1.0)) * 10) / 10;
  runtime.zoomFactor = z;
  try {
    if (flowView && flowView.webContents && !flowView.webContents.isDestroyed()) {
      flowView.webContents.setZoomFactor(z);
    }
  } catch (_) {}
  saveVaultState();
  return { ok: true, zoomFactor: z };
});

ipcMain.handle('pakflow:set-modal-open', (_e, isOpen) => {
  uiModalOpen = Boolean(isOpen);
  layoutFlowView();
  return { ok: true };
});

ipcMain.handle('pakflow:set-auto-update', (_e, enabled) => {
  runtime.autoUpdate = Boolean(enabled);
  if (autoUpdater) {
    autoUpdater.autoDownload = runtime.autoUpdate;
    autoUpdater.autoInstallOnAppQuit = runtime.autoUpdate;
  }
  saveVaultState();
  sendToUi('pakflow:state-sync', getPublicUiState());
  // If user just enabled Auto-Update and a new release is already waiting, start downloading right away!
  if (runtime.autoUpdate && autoUpdater && app.isPackaged) {
    if (runtime.updateState.status === 'available') {
      autoUpdater.downloadUpdate().catch(() => {
        if (typeof triggerBackgroundUpdateCheck === 'function') triggerBackgroundUpdateCheck();
      });
    } else if (runtime.updateState.status === 'idle' && typeof triggerBackgroundUpdateCheck === 'function') {
      triggerBackgroundUpdateCheck();
    }
  }
  return { ok: true, autoUpdate: runtime.autoUpdate, state: getPublicUiState() };
});

ipcMain.handle('pakflow:download-update-now', async () => {
  const fallbackUrl = runtime.updateState && runtime.updateState.downloadUrl ? String(runtime.updateState.downloadUrl) : '';
  if (!autoUpdater || !app.isPackaged) {
    if (fallbackUrl) {
      shell.openExternal(fallbackUrl);
      return { ok: true, openedExternal: true };
    }
    return { ok: false, error: 'Packaged app required for delta download.' };
  }
  try {
    runtime.updateState = Object.assign({}, runtime.updateState, {
      status: 'downloading',
      percent: 0,
      message: `Downloading update v${runtime.updateState.version || ''}...`,
    });
    sendToUi('pakflow:update-state', runtime.updateState);
    try {
      await autoUpdater.downloadUpdate();
    } catch (dlErr) {
      // If updateInfo wasn't cached yet (e.g. detected via /api/desktop/config), refresh feed once and retry
      const cfg = await apiFetch('/api/desktop/config').catch(() => ({ ok: false }));
      const dApp = cfg.ok && cfg.data?.desktopApp ? cfg.data.desktopApp : null;
      autoUpdater.autoDownload = true;
      autoUpdater.setFeedURL({ provider: 'generic', url: resolveDesktopFeedUrl(dApp) });
      const res = await autoUpdater.checkForUpdates().catch(() => null);
      if (res && res.updateInfo && compareSemver(res.updateInfo.version, APP_VERSION) > 0) {
        return { ok: true };
      }
      if (fallbackUrl) {
        shell.openExternal(fallbackUrl);
        runtime.updateState = Object.assign({}, runtime.updateState, {
          status: 'available',
          message: `Opened installer download in browser for v${runtime.updateState.version || ''}.`,
        });
        sendToUi('pakflow:update-state', runtime.updateState);
        return { ok: true, openedExternal: true };
      }
      throw dlErr;
    }
    return { ok: true };
  } catch (err) {
    return { ok: false, error: err?.message || 'Download failed.' };
  }
});

ipcMain.handle('pakflow:check-update-now', async () => {
  try {
    const cfg = await apiFetch('/api/desktop/config').catch(() => ({ ok: false }));
    if (cfg.ok && cfg.data?.desktopApp) {
      const patched = await checkAndApplyHotPatch(cfg.data.desktopApp);
      if (patched) {
        return { ok: true, status: 'hot-patched', version: APP_VERSION, message: `Instant patch ${runtime.hotPatchVersion} applied!` };
      }
    }
    if (!autoUpdater || !app.isPackaged) {
      return { ok: true, status: 'up-to-date', version: APP_VERSION, message: `Running v${APP_VERSION}` };
    }
    autoUpdater.autoDownload = runtime.autoUpdate !== false;
    autoUpdater.autoInstallOnAppQuit = runtime.autoUpdate !== false;
    const dApp = cfg.ok && cfg.data?.desktopApp ? cfg.data.desktopApp : null;
    const primaryUrl = resolveDesktopFeedUrl(dApp);
    const feedUrls = primaryUrl === GITHUB_UPDATE_FEED_URL
      ? [GITHUB_UPDATE_FEED_URL]
      : [primaryUrl, GITHUB_UPDATE_FEED_URL];
    let res = null;
    for (const feedUrl of feedUrls) {
      autoUpdater.setFeedURL({ provider: 'generic', url: feedUrl });
      res = await autoUpdater.checkForUpdates().catch((e) => ({ __err: e }));
      const fv = String(res?.updateInfo?.version || '').trim().replace(/^v/i, '');
      if (fv && compareSemver(fv, APP_VERSION) > 0) break;
    }
    const remoteVer = String(res?.updateInfo?.version || '').trim();
    if (remoteVer && compareSemver(remoteVer, APP_VERSION) > 0) {
      if (runtime.autoUpdate !== false) {
        autoUpdater.downloadUpdate().catch(() => {});
      }
      return {
        ok: true,
        status: 'available',
        version: remoteVer,
        message: runtime.autoUpdate !== false
          ? `Silently downloading update v${remoteVer}...`
          : `New version v${remoteVer} available!`,
      };
    }
    const cfgVer = String(dApp?.version || '').trim().replace(/^v/i, '');
    if (cfgVer && compareSemver(cfgVer, APP_VERSION) > 0) {
      const dlUrl = dApp?.downloadUrl
        ? (String(dApp.downloadUrl).startsWith('http') ? String(dApp.downloadUrl) : `${API_BASE}${dApp.downloadUrl}`)
        : `${API_BASE}/downloads/desktop`;
      runtime.updateState = {
        status: 'available',
        version: cfgVer,
        percent: 0,
        forceUpdate: Boolean(dApp?.forceUpdate),
        downloadUrl: dlUrl,
        message: `New version v${cfgVer} is available!`,
      };
      sendToUi('pakflow:update-state', runtime.updateState);
      return { ok: true, status: 'available', version: cfgVer, downloadUrl: dlUrl, message: `New version v${cfgVer} available!` };
    }
    if (res && res.__err) {
      throw res.__err;
    }
    return { ok: true, status: 'up-to-date', version: APP_VERSION, message: `You are on the latest version (v${APP_VERSION})` };
  } catch (err) {
    return { ok: false, error: err?.message || 'Update check failed.' };
  }
});

ipcMain.handle('pakflow:proxy-parse', (_e, rawString) => {
  return parseProxyQuickInput(rawString);
});

ipcMain.handle('pakflow:proxy-test', async (_e, cfg) => {
  const result = await testProxyConfig(cfg);
  if (result.ok) {
    runtime.proxy.lastTestedIp = result.ip || '';
    runtime.proxy.lastTestedCountry = result.country || '';
  }
  return result;
});

ipcMain.handle('pakflow:proxy-refresh-admin', async () => {
  await fetchAdminProxies();
  return getPublicUiState();
});

ipcMain.handle('pakflow:proxy-select-admin', async (_e, proxyId) => {
  const id = String(proxyId || '').trim();
  if (!id || id === 'direct') {
    runtime.proxy = Object.assign({}, runtime.proxy, {
      enabled: false,
      selectedAdminId: '',
      selectedAdminName: '',
      host: '',
      port: '',
      username: '',
      password: '',
      lastTestedIp: '',
      lastTestedCountry: '',
    });
  } else {
    const match = (runtime.adminProxies || []).find((p) => p.id === id);
    if (!match) {
      return { ok: false, error: 'Selected proxy is no longer available. Click Refresh.' };
    }
    runtime.proxy = {
      enabled: true,
      selectedAdminId: match.id,
      selectedAdminName: match.name,
      protocol: match.protocol || 'http',
      host: match.host,
      port: match.port,
      username: match.username || '',
      password: match.password || '',
      lastTestedIp: '',
      lastTestedCountry: match.country || '',
    };
  }
  saveVaultState();
  if (flowView && !flowView.webContents.isDestroyed()) {
    await applyProxyToFlowSession(flowView.webContents.session, flowView.webContents);
    flowView.webContents.reload();
  }
  sendToUi('pakflow:state-sync', getPublicUiState());
  return { ok: true, state: getPublicUiState() };
});

// ── Direct-Injection Flow Engine Storage, Cloud MySQL Projects Sync & Runtime Message Handlers ──
function getUserExtStoreBucket() {
  const em = String(runtime.user?.email || '').toLowerCase();
  if (!em) return null;
  const key = '__extstore_' + em;
  if (!runtime.myProjectsByEmail[key] || typeof runtime.myProjectsByEmail[key] !== 'object') {
    runtime.myProjectsByEmail[key] = {};
  }
  return runtime.myProjectsByEmail[key];
}

let cloudProjectsPushTimer = null;
let cloudProjectsLastSig = '';
let suppressingCloudPush = false;

function normalizeProjectListForCloud(projects) {
  if (!Array.isArray(projects)) return [];
  const out = [];
  const seen = new Set();
  for (const p of projects) {
    if (!p || !p.id) continue;
    const rawId = String(p.rawId || p.id || '').trim();
    const id = rawId.toLowerCase();
    if (!id || seen.has(id)) continue;
    seen.add(id);
    const thumbStr = typeof p.thumbnail === 'string' ? p.thumbnail.trim() : '';
    const validThumb = (
      /^https:\/\//i.test(thumbStr) ||
      (/^data:image\/(?:jpeg|jpg|webp|png);base64,/i.test(thumbStr) && thumbStr.length <= 65000)
    ) ? thumbStr : '';
    const slotStr = /^slot_\d+$/i.test(String(p.slot || '')) ? String(p.slot) : ('slot_' + Number(runtime.activeSlot || 1));
    out.push({
      id,
      rawId: rawId || id,
      title: String(p.title || 'Flow Project').slice(0, 120),
      customTitle: Boolean(p.customTitle),
      slot: slotStr,
      accountHash: p.accountHash ? String(p.accountHash) : '',
      url: (p.url && /^https:\/\/(?:flow\.google\.com|(?:[a-z0-9-]+\.)?labs\.google)\//i.test(String(p.url)))
        ? String(p.url).trim()
        : `https://flow.google.com/project/${rawId || id}`,
      thumbnail: validThumb,
      prompt: String(p.prompt || '').slice(0, 180),
      createdAt: Number(p.createdAt || p.updatedAt || Date.now()),
      updatedAt: Number(p.updatedAt || p.createdAt || Date.now()),
    });
    if (out.length >= 100) break;
  }
  return out;
}

function scheduleCloudProjectsPush(replaceAll = false) {
  if (suppressingCloudPush || !runtime.token || !runtime.user?.email) return;
  if (cloudProjectsPushTimer) clearTimeout(cloudProjectsPushTimer);
  cloudProjectsPushTimer = setTimeout(async () => {
    cloudProjectsPushTimer = null;
    try {
      const bucket = getUserExtStoreBucket();
      if (!bucket || !Array.isArray(bucket.myProjectsUnified)) return;
      const slim = normalizeProjectListForCloud(bucket.myProjectsUnified);
      const sig = (replaceAll ? 'R:' : 'M:') + slim.map((p) => `${p.id}|${p.title}|${p.slot}|${p.thumbnail ? p.thumbnail.length : 0}`).join(';');
      if (!replaceAll && sig === cloudProjectsLastSig) return;
      cloudProjectsLastSig = sig;
      await apiFetch('/api/user/projects?ext_v=2.0', {
        method: 'POST',
        body: { projects: slim, replace: Boolean(replaceAll) },
      }).catch(() => {});
    } catch (_) {}
  }, 1400);
}

async function pullCloudProjectsFromServer() {
  if (!runtime.token || !runtime.user?.email) return;
  try {
    lastCloudPullTs = Date.now();
    const res = await apiFetch('/api/user/projects?ext_v=2.0');
    if (!res.ok || !res.data || !Array.isArray(res.data.projects)) return;
    const bucket = getUserExtStoreBucket();
    if (!bucket) return;
    const email = String(runtime.user.email).toLowerCase();
    const byId = new Map();
    const ingest = (arr) => {
      if (!Array.isArray(arr)) return;
      for (const raw of arr) {
        if (!raw || typeof raw !== 'object') continue;
        const rawOwner = String(raw.ownerEmail || '').trim().toLowerCase();
        if (rawOwner && rawOwner !== email) continue;
        const m = String(raw.url || '').match(/\/project\/([^/?#]+)/i);
        const rawId = String(raw.rawId || m?.[1] || raw.id || '').trim();
        const id = rawId.toLowerCase();
        if (!id) continue;
        const prev = byId.get(id);
        const item = Object.assign({}, raw, {
          id,
          rawId: rawId || id,
          ownerEmail: email,
          confirmed: true,
          slot: /^slot_\d+$/i.test(String(raw.slot || '')) ? String(raw.slot) : 'slot_1',
          url: (raw.url && /^https:\/\/(?:flow\.google\.com|(?:[a-z0-9-]+\.)?labs\.google)\//i.test(String(raw.url)))
            ? String(raw.url).trim()
            : `https://flow.google.com/project/${rawId || id}`,
          createdAt: Number(raw.createdAt || raw.updatedAt || Date.now()),
          updatedAt: Number(raw.updatedAt || raw.createdAt || Date.now()),
        });
        if (!prev) {
          byId.set(id, item);
        } else {
          const newer = (item.updatedAt || 0) >= (prev.updatedAt || 0) ? item : prev;
          const older = newer === item ? prev : item;
          const bestThumb = (newer.thumbnail && String(newer.thumbnail).startsWith('data:image/'))
            ? newer.thumbnail
            : (older.thumbnail && String(older.thumbnail).startsWith('data:image/')
              ? older.thumbnail
              : (newer.thumbnail || older.thumbnail || ''));
          byId.set(id, Object.assign({}, older, newer, {
            id,
            rawId: (newer.rawId && newer.rawId !== id) ? newer.rawId : (older.rawId || newer.rawId || id),
            ownerEmail: email,
            confirmed: true,
            accountHash: newer.accountHash || older.accountHash || '',
            thumbnail: bestThumb,
            title: prev.customTitle ? prev.title : (item.customTitle ? item.title : (newer.title || older.title || 'Flow Project')),
            customTitle: Boolean(prev.customTitle || item.customTitle),
            createdAt: Math.min(prev.createdAt || Date.now(), item.createdAt || Date.now()),
            updatedAt: Math.max(prev.updatedAt || 0, item.updatedAt || 0),
          }));
        }
      }
    };
    ingest(bucket.myProjectsUnified);
    ingest(res.data.projects);
    const merged = Array.from(byId.values()).sort((a, b) => (b.updatedAt || 0) - (a.updatedAt || 0)).slice(0, 120);
    suppressingCloudPush = true;
    try {
      bucket.myProjectsUnified = merged;
      bucket.myProjectsByIp = { default: merged };
      bucket.pf_projects_owner_email = email;
      saveVaultState();
      sendUserMaskToFlow();
    } finally {
      setTimeout(() => { suppressingCloudPush = false; }, 1200);
    }
  } catch (_) {}
}

const recentlyDeletedProjects = new Map();
function isRecentlyDeletedProject(id) {
  const k = String(id || '').toLowerCase();
  if (!k) return false;
  const ts = recentlyDeletedProjects.get(k);
  if (!ts) return false;
  if (Date.now() - ts > 120000) { recentlyDeletedProjects.delete(k); return false; }
  return true;
}

function saveProjectToExtStore(item) {
  const bucket = getUserExtStoreBucket();
  if (!bucket || !item || !item.id) return 0;
  const email = String(runtime.user?.email || '').toLowerCase();
  const slotStr = 'slot_' + Number(runtime.activeSlot || 1);
  const rawId = String(item.rawId || item.id).trim();
  const id = rawId.toLowerCase();
  if (isRecentlyDeletedProject(id)) return (bucket.myProjectsUnified || []).length;
  const list = Array.isArray(bucket.myProjectsUnified) ? bucket.myProjectsUnified.slice() : [];
  const idx = list.findIndex((p) => p && String(p.id).toLowerCase() === id);
  const prev = idx >= 0 ? list[idx] : null;
  const nextEntry = Object.assign(prev ? Object.assign({}, prev) : {}, {
    id,
    rawId: (rawId && rawId !== id) ? rawId : (prev?.rawId || rawId),
    url: item.url ? String(item.url) : (prev?.url || `https://flow.google.com/project/${rawId}`),
    title: item.title ? String(item.title) : (prev?.title || (item.prompt ? String(item.prompt).slice(0, 60) : '')),
    prompt: item.prompt ? String(item.prompt) : (prev?.prompt || ''),
    thumbnail: item.thumbnail ? String(item.thumbnail) : (prev?.thumbnail || ''),
    slot: prev?.slot || slotStr,
    accountHash: prev?.accountHash || runtime.currentAccountHash || '',
    ownerEmail: email,
    confirmed: true,
    createdAt: prev?.createdAt || Date.now(),
    updatedAt: Date.now(),
  });
  if (idx >= 0) list.splice(idx, 1);
  list.unshift(nextEntry);
  bucket.myProjectsUnified = list.slice(0, 120);
  bucket.myProjectsByIp = { default: bucket.myProjectsUnified };
  saveVaultState();
  sendUserMaskToFlow(true);
  scheduleCloudProjectsPush(false);
  return bucket.myProjectsUnified.length;
}

ipcMain.on('pakflow:ext-storage-init', (event) => {
  event.returnValue = buildExtStorageSnapshot();
});

ipcMain.on('pakflow:ext-storage-set', (_e, items) => {
  const bucket = getUserExtStoreBucket();
  if (!bucket || !items || typeof items !== 'object') return;
  const persistKeys = [
    'myProjectsUnified', 'myProjectsByIp', 'myProjectServerOwnersByIp',
    'pf_projects_owner_email', 'pf_active_account_hash',
  ];
  let dirty = false;
  let projectsChanged = false;
  for (const k of persistKeys) {
    if (Object.prototype.hasOwnProperty.call(items, k)) {
      bucket[k] = items[k];
      dirty = true;
      if (k === 'myProjectsUnified' || k === 'myProjectsByIp') projectsChanged = true;
    }
  }
  if (dirty) saveVaultState();
  if (projectsChanged) scheduleCloudProjectsPush(false);
});

ipcMain.on('pakflow:ext-storage-remove', (_e, keys) => {
  const bucket = getUserExtStoreBucket();
  if (!bucket || !Array.isArray(keys)) return;
  let dirty = false;
  for (const k of keys) {
    if (Object.prototype.hasOwnProperty.call(bucket, k)) {
      delete bucket[k];
      dirty = true;
    }
  }
  if (dirty) saveVaultState();
});

let lastCreditDeductTs = 0;
let lastCloudPullTs = 0;
const pendingProjectDrafts = new Map();

function buildProjectsListResponse() {
  const bucket = getUserExtStoreBucket();
  const email = String(runtime.user?.email || '').trim().toLowerCase();
  const activeSlot = 'slot_' + Number(runtime.activeSlot || 1);
  const activeHash = String(runtime.currentAccountHash || '').trim();
  const rawAll = (bucket && Array.isArray(bucket.myProjectsUnified)) ? bucket.myProjectsUnified : [];
  const all = rawAll
    .filter((p) => {
      if (!p || !p.id) return false;
      const pOwner = String(p.ownerEmail || '').trim().toLowerCase();
      if (email && pOwner && pOwner !== email) return false;
      return true;
    })
    .sort((a, b) => Number(b.updatedAt || b.createdAt || 0) - Number(a.updatedAt || a.createdAt || 0));

  const seen = new Set();
  const activeSlotList = [];
  for (const p of all) {
    const id = String(p.id).toLowerCase();
    if (!id || seen.has(id)) continue;
    seen.add(id);
    const pSlot = /^slot_\d+$/i.test(String(p.slot || '')) ? String(p.slot) : 'slot_1';
    if (activeHash) {
      // STRICT Account Lock: only show projects created under the CURRENT Google Account on this slot!
      if (p.accountHash && p.accountHash === activeHash) activeSlotList.push(p);
    } else if (pSlot === activeSlot) {
      activeSlotList.push(p);
    }
  }
  return {
    success: true,
    ok: true,
    ip: 'default',
    activeSlot,
    projects: activeSlotList,
    allProjects: all,
    activeSlotCount: activeSlotList.length,
    ownedIds: activeSlotList.map((p) => p.id),
  };
}

ipcMain.handle('pakflow:ext-runtime-message', async (_e, msg) => {
  if (!msg || typeof msg !== 'object') return { success: false, ok: false };
  const t = String(msg.type || '');

  // ── Chrome Extension content.js My Saved Projects Protocol (100% Parity & Non-Blocking!) ──
  if (t === 'GET_MY_PROJECTS') {
    const now = Date.now();
    if (runtime.token && (now - lastCloudPullTs > 20000)) {
      lastCloudPullTs = now;
      // Non-blocking background cloud pull so UI drawer opens instantaneously (0ms)!
      pullCloudProjectsFromServer()
        .then(() => { sendUserMaskToFlow(true); })
        .catch(() => {});
    }
    return buildProjectsListResponse();
  }

  if (t === 'SAVE_MY_PROJECT') {
    const rawUrl = String(msg.url || '').trim();
    const m = rawUrl.match(/\/project\/([^/?#]+)/i);
    const rawId = String(msg.rawId || m?.[1] || msg.id || '').trim();
    const id = rawId.toLowerCase();
    if (id) {
      pendingProjectDrafts.delete(id);
      saveProjectToExtStore({
        id,
        rawId: rawId || id,
        url: rawUrl || (`https://flow.google.com/project/${rawId}`),
        title: msg.title || '',
        customTitle: Boolean(msg.customTitle),
        prompt: msg.prompt || '',
        thumbnail: msg.thumbnail || '',
        slot: msg.slot || ('slot_' + Number(runtime.activeSlot || 1)),
      });
    }
    return buildProjectsListResponse();
  }

  if (t === 'RENAME_MY_PROJECT' && msg.id) {
    const cleanTitle = String(msg.title || '').trim();
    const bucket = getUserExtStoreBucket();
    if (cleanTitle && bucket && Array.isArray(bucket.myProjectsUnified)) {
      const targetId = String(msg.id).toLowerCase();
      const item = bucket.myProjectsUnified.find((p) => p && String(p.id).toLowerCase() === targetId);
      if (item) {
        item.title = cleanTitle.slice(0, 120);
        item.customTitle = true;
        item.updatedAt = Date.now();
        bucket.myProjectsByIp = { default: bucket.myProjectsUnified };
        saveVaultState();
        sendUserMaskToFlow(true);
        scheduleCloudProjectsPush(false);
      }
    }
    return buildProjectsListResponse();
  }

  if (t === 'DELETE_MY_PROJECT' && msg.id) {
    const bucket = getUserExtStoreBucket();
    if (bucket && Array.isArray(bucket.myProjectsUnified)) {
      const targetId = String(msg.id).toLowerCase();
      recentlyDeletedProjects.set(targetId, Date.now());
      bucket.myProjectsUnified = bucket.myProjectsUnified.filter((x) => x && String(x.id).toLowerCase() !== targetId);
      bucket.myProjectsByIp = { default: bucket.myProjectsUnified };
      saveVaultState();
      sendUserMaskToFlow(true);
      scheduleCloudProjectsPush(true);
    }
    return buildProjectsListResponse();
  }

  if (t === 'SET_ACTIVE_PROJECT_URL') {
    const rawUrl = String(msg.url || '').trim();
    const m = rawUrl.match(/\/project\/([^/?#]+)/i);
    if (m && m[1]) {
      const rawId = m[1].trim();
      const id = rawId.toLowerCase();
      pendingProjectDrafts.delete(id);
      saveProjectToExtStore({
        id,
        rawId,
        url: rawUrl,
        title: msg.title || '',
        slot: 'slot_' + Number(runtime.activeSlot || 1),
      });
    }
    return { success: true, ok: true };
  }

  if (t === 'CLEAR_ACTIVE_PROJECT_URL' || t === 'FLOW_PAGE_PULSE_OK' || t === 'PAKFLOW_KEEPALIVE_PING') {
    return { success: true, ok: true };
  }

  if (t === 'SYNC_COOKIES_NOW') {
    try {
      const slotNum = Number(runtime.activeSlot || 1);
      const cRes = await apiFetch(`/api/cookies/${slotNum}?ext_v=${PAKFLOW_EXT_VER}`);
      if (cRes.ok && cRes.data && !cRes.data.flowLocked) {
        const freshCookies = decryptEncryptedCookies(cRes.data, runtime.token, PAKFLOW_EXT_VER);
        if (freshCookies.length > 0 && flowView && !flowView.webContents.isDestroyed()) {
          await injectCookiesIntoSession(flowView.webContents.session, freshCookies);
          runtime.cookiesBySlot[slotNum] = { cookies: freshCookies, ts: Date.now(), accountHash: runtime.currentAccountHash };
          return { ok: true, success: true, status: 'synced', count: freshCookies.length };
        }
      }
      return { ok: false, success: false, status: 'no_cookies' };
    } catch (_) {
      return { ok: false, success: false, status: 'error' };
    }
  }

  if (t === 'CHECK_FLOW_ACCESS') {
    return {
      success: true,
      ok: true,
      allowed: Boolean(runtime.token && runtime.user),
      isLoggedIn: Boolean(runtime.token && runtime.user),
      plan: String(runtime.user?.plan || 'ultra'),
      credits: Number(runtime.user?.credits ?? 0),
    };
  }

  if (t === 'PAKFLOW_DEDUCT_CREDITS') {
    if (msg.projectId) {
      saveProjectToExtStore({
        id: msg.projectId,
        rawId: msg.rawId || msg.projectId,
        url: msg.url || '',
        prompt: msg.prompt || '',
      });
    }
    const now = Date.now();
    if (now - lastCreditDeductTs < 2500) return { ok: true, deduped: true };
    lastCreditDeductTs = now;
    try {
      let amt = Math.round(Number(msg.amount));
      if (!Number.isFinite(amt) || amt < 1 || amt > 200) amt = 20;
      const res = await apiFetch(`/api/user/deduct-credits?ext_v=${encodeURIComponent(PAKFLOW_EXT_VER)}`, {
        method: 'POST',
        body: { amount: amt },
      });
      if (res.ok && typeof res.data?.credits === 'number') {
        const nextCr = Math.max(0, Math.round(res.data.credits));
        if (runtime.user) runtime.user.credits = nextCr;
        sendUserMaskToFlow();
        sendToUi('pakflow:state-sync', getPublicUiState());
        return { ok: true, credits: nextCr };
      }
      return { ok: false, status: res.status };
    } catch (err) {
      return { ok: false, error: err?.message || 'Credit deduct failed' };
    }
  }

  if (t === 'PAKFLOW_CONFIRM_ACTIVE_PROJECT' && msg.id) {
    const cnt = saveProjectToExtStore(msg);
    return { ok: true, count: cnt };
  }

  if (t === 'PAKFLOW_PATCH_PROJECT_META' && Array.isArray(msg.patches)) {
    const bucket = getUserExtStoreBucket();
    if (bucket && Array.isArray(bucket.myProjectsUnified)) {
      let modified = false;
      for (const patch of msg.patches) {
        if (!patch || !patch.id) continue;
        const p = bucket.myProjectsUnified.find((x) => x && String(x.id).toLowerCase() === String(patch.id).toLowerCase());
        if (p) {
          if (patch.title && !p.customTitle) { p.title = String(patch.title); modified = true; }
          if (patch.thumbnail && String(patch.thumbnail) !== String(p.thumbnail || '')) { p.thumbnail = String(patch.thumbnail); modified = true; }
          if (patch.prompt) { p.prompt = String(patch.prompt); modified = true; }
          if (modified) p.updatedAt = Date.now();
        }
      }
      if (modified) {
        bucket.myProjectsByIp = { default: bucket.myProjectsUnified };
        saveVaultState();
        sendUserMaskToFlow();
        scheduleCloudProjectsPush(false);
      }
    }
    return { ok: true };
  }

  if (t === 'PAKFLOW_PRUNE_DEAD_PROJECT' && msg.id) {
    const bucket = getUserExtStoreBucket();
    if (bucket && Array.isArray(bucket.myProjectsUnified)) {
      bucket.myProjectsUnified = bucket.myProjectsUnified.filter((x) => x && String(x.id).toLowerCase() !== String(msg.id).toLowerCase());
      bucket.myProjectsByIp = { default: bucket.myProjectsUnified };
      saveVaultState();
      sendUserMaskToFlow();
      scheduleCloudProjectsPush(true);
    }
    return { ok: true };
  }

  if (t === 'PAKFLOW_OPEN_SAVED_PROJECT') {
    const rawTarget = String(msg.targetUrl || msg.url || '').trim();
    const safeUrl = /^https:\/\/(?:flow\.google\.com|(?:[a-z0-9-]+\.)?labs\.google)\//i.test(rawTarget)
      ? rawTarget
      : (msg.rawId || msg.id ? `https://flow.google.com/project/${String(msg.rawId || msg.id)}` : '');
    if (!safeUrl) return { ok: false, navigated: false };

    let targetSlot = Number(msg.slotNumber) || Number(runtime.activeSlot) || 1;
    const reqHash = String(msg.accountHash || '').trim();
    if (reqHash) {
      for (const [sk, entry] of Object.entries(runtime.cookiesBySlot || {})) {
        if (entry && entry.accountHash === reqHash) {
          const parsed = parseInt(sk, 10);
          if (parsed >= 1 && parsed <= 250) {
            targetSlot = parsed;
            break;
          }
        }
      }
    }

    const needSlotSwitch = Boolean(msg.forceReinject) || (targetSlot !== Number(runtime.activeSlot));
    if (needSlotSwitch) {
      try {
        await launchSlot(targetSlot, { forceRefetch: Boolean(msg.forceReinject), targetUrl: safeUrl });
        return { ok: true, navigated: true, targetUrl: safeUrl, slotNumber: targetSlot };
      } catch (_) {
        return { ok: false, navigated: false, targetUrl: safeUrl };
      }
    }
    if (flowView && !flowView.webContents.isDestroyed()) {
      flowView.webContents.loadURL(safeUrl).catch(() => {});
      return { ok: true, navigated: true, targetUrl: safeUrl, slotNumber: targetSlot };
    }
    return { ok: false, navigated: false, targetUrl: safeUrl };
  }

  return { ok: true };
});

ipcMain.on('pakflow:mod-ui-status', (_e, status) => {
  sendToUi('pakflow:flow-status', { modUi: status });
});

ipcMain.handle('pakflow:flow-projects-get', () => getCurrentUserProjects());

ipcMain.handle('pakflow:flow-project-record', (_e, proj) => {
  const em = String(runtime.user?.email || '').toLowerCase();
  if (!em || !proj || !proj.id) return getCurrentUserProjects();
  const list = getCurrentUserProjects().filter((x) => x.id !== proj.id);
  list.unshift({
    id: String(proj.id),
    url: String(proj.url || ''),
    title: String(proj.title || ('Project ' + String(proj.id).slice(0, 8))),
    slot: runtime.activeSlot,
    updatedAt: Date.now(),
  });
  runtime.myProjectsByEmail[em] = list.slice(0, 80);
  saveVaultState();
  return runtime.myProjectsByEmail[em];
});

ipcMain.handle('pakflow:flow-project-delete', (_e, projectId) => {
  const em = String(runtime.user?.email || '').toLowerCase();
  if (!em || !projectId) return getCurrentUserProjects();
  runtime.myProjectsByEmail[em] = getCurrentUserProjects().filter((x) => x.id !== String(projectId));
  saveVaultState();
  return runtime.myProjectsByEmail[em];
});

ipcMain.handle('pakflow:proxy-save', async (_e, cfg) => {
  const next = {
    enabled: Boolean(cfg?.enabled),
    selectedAdminId: '',
    selectedAdminName: '',
    protocol: ['http', 'https', 'socks5'].includes(cfg?.protocol) ? cfg.protocol : 'http',
    host: String(cfg?.host || '').trim(),
    port: String(cfg?.port || '').trim(),
    username: String(cfg?.username || '').trim(),
    password: cfg?.password !== undefined && cfg.password !== '__KEEP__' ? String(cfg.password) : runtime.proxy.password,
    lastTestedIp: String(cfg?.lastTestedIp || runtime.proxy.lastTestedIp || ''),
    lastTestedCountry: String(cfg?.lastTestedCountry || runtime.proxy.lastTestedCountry || ''),
  };
  if (next.enabled && (!next.host || !/^\d+$/.test(next.port))) {
    return { ok: false, error: 'Valid Proxy Host and numeric Port are required.' };
  }
  runtime.proxy = next;
  saveVaultState();
  if (flowView && !flowView.webContents.isDestroyed()) {
    await applyProxyToFlowSession(flowView.webContents.session, flowView.webContents);
    flowView.webContents.reload();
  }
  sendToUi('pakflow:state-sync', getPublicUiState());
  return { ok: true, state: getPublicUiState() };
});

ipcMain.handle('pakflow:update-install', () => {
  if (autoUpdater && runtime.updateState.status === 'downloaded') {
    autoUpdater.quitAndInstall(false, true);
    return { ok: true };
  }
  return { ok: false };
});

ipcMain.handle('pakflow:open-downloads', () => {
  const dlDir = path.join(app.getPath('downloads'), 'PakFlow');
  fs.mkdirSync(dlDir, { recursive: true });
  shell.openPath(dlDir).catch(() => {});
  return { ok: true };
});

ipcMain.handle('pakflow:open-external', (_e, url) => {
  if (/^https?:\/\//i.test(String(url || ''))) {
    shell.openExternal(String(url)).catch(() => {});
  }
  return { ok: true };
});

// ── App Lifecycle ──
app.on('second-instance', () => {
  if (mainWindow) {
    if (mainWindow.isMinimized()) mainWindow.restore();
    mainWindow.focus();
  }
});

app.on('certificate-error', (event, _webContents, url, error, certificate, callback) => {
  try {
    if (error === 'net::ERR_CERT_DATE_INVALID' && certificate && certificate.issuerName) {
      const host = new URL(url).hostname;
      if (isDateSkewAllowedHost(host)) {
        event.preventDefault();
        return callback(true);
      }
    }
  } catch (_) {}
  callback(false);
});

app.whenReady().then(() => {
  attachDateSkewCertHandler(session.defaultSession);
  cleanCorruptedPendingUpdates();
  createMainWindow();
  initAutoUpdater();
});

app.on('child-process-gone', (_e, details) => {
  try {
    if (details && details.type === 'GPU' && details.reason !== 'clean-exit') {
      console.error('[PakFlow] GPU child process recovered:', details.reason);
    }
  } catch (_) {}
});

app.on('before-quit', () => {
  try { writeVaultStateSyncNow(); } catch (_) {}
});

app.on('window-all-closed', () => {
  stopBackgroundLoops();
  try { writeVaultStateSyncNow(); } catch (_) {}
  if (process.platform !== 'darwin') {
    app.quit();
  }
});
