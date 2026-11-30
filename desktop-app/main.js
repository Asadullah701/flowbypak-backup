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
const { execSync } = require('child_process');

let autoUpdater = null;
try {
  ({ autoUpdater } = require('electron-updater'));
} catch (_) {
  autoUpdater = null;
}

const API_BASE = process.env.PAKFLOW_API_BASE || 'https://flowbypak.com';
const APP_VERSION = app.getVersion() || '1.0.0';
const IS_DEV = process.argv.includes('--pakflow-dev') || !app.isPackaged;
const TOPBAR_HEIGHT = 56;
const FLOW_HOME_URL = 'https://flow.google.com/';
const NANO_HOME_URL = 'https://labs.google/fx/tools/flow';

// Block remote debugging flags in production builds
if (!IS_DEV) {
  const badFlags = ['--remote-debugging-port', '--inspect', '--inspect-brk', '--remote-debugging-pipe'];
  if (process.argv.some((arg) => badFlags.some((bf) => String(arg).toLowerCase().startsWith(bf)))) {
    app.quit();
  }
}

// Single-instance lock
const gotLock = app.requestSingleInstanceLock();
if (!gotLock) {
  app.quit();
}

// Enable smooth hardware video decoding & disable non-essential telemetry
app.commandLine.appendSwitch('enable-features', 'PlatformHEVCDecoderSupport,VaapiVideoDecoder');
app.commandLine.appendSwitch('disable-background-timer-throttling');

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

function saveVaultState() {
  try {
    const payload = JSON.stringify({
      token: runtime.token || null,
      email: runtime.user?.email || null,
      proxy: runtime.proxy,
      activeSlot: runtime.activeSlot,
      activeMode: runtime.activeMode,
      myProjectsByEmail: runtime.myProjectsByEmail || {},
    });
    const f = stateFilePath();
    if (safeStorage.isEncryptionAvailable()) {
      const enc = safeStorage.encryptString(payload);
      fs.writeFileSync(f, Buffer.concat([Buffer.from('PFV1'), enc]));
    } else {
      fs.writeFileSync(f, Buffer.from('PFV0' + payload, 'utf8'));
    }
  } catch (_) {}
}

function loadVaultState() {
  try {
    const f = stateFilePath();
    if (!fs.existsSync(f)) return;
    const raw = fs.readFileSync(f);
    if (raw.length < 5) return;
    const magic = raw.subarray(0, 4).toString('utf8');
    let jsonStr = '';
    if (magic === 'PFV1' && safeStorage.isEncryptionAvailable()) {
      jsonStr = safeStorage.decryptString(raw.subarray(4));
    } else if (magic === 'PFV0') {
      jsonStr = raw.subarray(4).toString('utf8');
    } else {
      return;
    }
    const parsed = JSON.parse(jsonStr);
    if (parsed && typeof parsed === 'object') {
      if (typeof parsed.token === 'string' && parsed.token.trim()) {
        runtime.token = parsed.token.trim();
      }
      if (parsed.proxy && typeof parsed.proxy === 'object') {
        runtime.proxy = Object.assign({}, runtime.proxy, parsed.proxy);
      }
      if (Number(parsed.activeSlot) >= 1 && Number(parsed.activeSlot) <= 15) {
        runtime.activeSlot = Number(parsed.activeSlot);
      }
      if (parsed.activeMode === 'nano_banana' || parsed.activeMode === 'google_flow') {
        runtime.activeMode = parsed.activeMode;
      }
      if (parsed.myProjectsByEmail && typeof parsed.myProjectsByEmail === 'object') {
        runtime.myProjectsByEmail = parsed.myProjectsByEmail;
      }
    }
  } catch (_) {}
}

// ── API Client (Always Uses Direct Connection to flowbypak.com So Admin IP Monitor Stays Accurate!) ──
async function apiFetch(endpoint, options = {}) {
  const url = endpoint.startsWith('http') ? endpoint : `${API_BASE}${endpoint}`;
  const headers = Object.assign(
    {
      Accept: 'application/json',
      'X-Device-Id': getHardwareDeviceId(),
      'X-PakFlow-Client': 'desktop',
      'X-PakFlow-Desktop-Version': APP_VERSION,
      'X-PakFlow-Extension-Version': '2.0',
      'User-Agent': `PakFlowDesktop/${APP_VERSION} (${os.platform()} ${os.arch()})`,
    },
    options.headers || {}
  );
  if (runtime.token && !headers.Authorization) {
    headers.Authorization = `Bearer ${runtime.token}`;
  }
  if (options.body && typeof options.body === 'object' && !(options.body instanceof Buffer)) {
    headers['Content-Type'] = 'application/json';
    options.body = JSON.stringify(options.body);
  }

  const resp = await net.fetch(url, {
    method: options.method || 'GET',
    headers,
    body: options.body || undefined,
    cache: 'no-store',
  });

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
    launchMode: slotNum >= 11 ? 'nano_banana' : 'google_flow',
    apiBase: API_BASE,
    apiBaseUrl: API_BASE,
    connectedFromSite: API_BASE,
    pakflowWorkingOrigin: API_BASE,
    portalUrl: API_BASE,
    pf_projects_owner_email: email,
    pf_flow_sapisid_str: runtime.currentSapisid || '',
    flowSessionDetached: false,
    pf_flow_lock_state: { locked: false },
  });
}

function sendUserMaskToFlow() {
  try {
    if (flowView && flowView.webContents && !flowView.webContents.isDestroyed()) {
      flowView.webContents.send('pakflow:ext-storage-push', buildExtStorageSnapshot());
    }
  } catch (_) {}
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

// ── RAM-Only Cookie Injection Into Flow Session ──
function mapSameSite(raw) {
  const s = String(raw || '').toLowerCase();
  if (s === 'no_restriction' || s === 'none') return 'no_restriction';
  if (s === 'strict') return 'strict';
  if (s === 'lax') return 'lax';
  return 'unspecified';
}

async function injectCookiesIntoSession(ses, cookiesArr) {
  if (!ses || !Array.isArray(cookiesArr) || cookiesArr.length === 0) return 0;
  // Clear old auth cookies before injecting fresh slot cookies
  try {
    const existing = await ses.cookies.get({});
    for (const c of existing) {
      const dom = String(c.domain || '').replace(/^\./, '');
      if (/(?:^|\.)(?:google\.com|labs\.google)$/i.test(dom)) {
        const scheme = c.secure ? 'https' : 'http';
        await ses.cookies.remove(`${scheme}://${dom}${c.path || '/'}`, c.name).catch(() => {});
      }
    }
  } catch (_) {}

  let setCount = 0;
  for (const raw of cookiesArr) {
    if (!raw || !raw.name || raw.value === undefined || raw.value === null) continue;
    const rawDomain = String(raw.domain || '.google.com').trim();
    const cleanHost = rawDomain.replace(/^\./, '');
    if (!cleanHost) continue;
    const isHostPrefixed = String(raw.name).startsWith('__Host-');
    const isSecurePrefixed = String(raw.name).startsWith('__Secure-');
    const isSecure = Boolean(raw.secure) || isHostPrefixed || isSecurePrefixed || mapSameSite(raw.sameSite) === 'no_restriction';
    const cookiePath = isHostPrefixed ? '/' : (raw.path || '/');
    const url = `${isSecure ? 'https' : 'http'}://${cleanHost}${cookiePath}`;
    const details = {
      url,
      name: String(raw.name),
      value: String(raw.value),
      path: cookiePath,
      secure: isSecure,
      httpOnly: Boolean(raw.httpOnly),
      sameSite: mapSameSite(raw.sameSite),
    };
    if (!isHostPrefixed && rawDomain.startsWith('.')) {
      details.domain = rawDomain;
    }
    const exp = Number(raw.expirationDate || raw.expires || 0);
    if (exp > Math.floor(Date.now() / 1000)) {
      details.expirationDate = exp;
    }
    try {
      await ses.cookies.set(details);
      setCount++;
    } catch (_) {
      // Retry without explicit domain for strict host cookies
      if (details.domain) {
        delete details.domain;
        try {
          await ses.cookies.set(details);
          setCount++;
        } catch (_) {}
      }
    }
  }
  return setCount;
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

async function ensureFlowView(slotNum) {
  const partName = `pakflow_ram_slot_${slotNum}`; // NO 'persist:' prefix => 100% RAM-ONLY cookies!
  if (flowView && currentFlowPartition === partName) {
    await applyProxyToFlowSession(flowView.webContents.session, flowView.webContents);
    return flowView;
  }

  // Destroy previous slot view cleanly so old RAM cookies vanish
  if (flowView && mainWindow && !mainWindow.isDestroyed()) {
    try {
      mainWindow.contentView.removeChildView(flowView);
      const oldSes = flowView.webContents.session;
      flowView.webContents.close({ waitForBeforeUnload: false });
      await oldSes.clearStorageData().catch(() => {});
    } catch (_) {}
    flowView = null;
  }

  currentFlowPartition = partName;
  const flowSes = session.fromPartition(partName);

  // Use clean Chrome Desktop User-Agent so Google Flow & reCAPTCHA behave identically to Chrome
  const chromeVer = process.versions.chrome || '134.0.0.0';
  const cleanUa = `Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/${chromeVer} Safari/537.36`;
  flowSes.setUserAgent(cleanUa);

  // Exempt PakFlow's internal UI injection (projects-ui.js / content.js) from Trusted Types innerHTML restriction,
  // matching Chrome Extension content-script behavior without touching any other security policy.
  flowSes.webRequest.onHeadersReceived(
    { urls: ['https://flow.google.com/*', 'https://labs.google/*', 'https://*.labs.google/*', 'https://ogs.google.com/*'] },
    (details, callback) => {
      const headers = details.responseHeaders || {};
      for (const k of Object.keys(headers)) {
        if (k.toLowerCase() === 'content-security-policy' || k.toLowerCase() === 'content-security-policy-report-only') {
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

  // Also inject Flow privacy & My Projects CSS natively on every navigation commit/dom-ready
  const extDirPath = path.join(__dirname, 'flow-mod-ext');
  const cachedProjCss = fs.existsSync(path.join(extDirPath, 'projects-ui.css'))
    ? fs.readFileSync(path.join(extDirPath, 'projects-ui.css'), 'utf8')
    : '';
  const cachedAppCss = fs.existsSync(path.join(extDirPath, 'flow-appearance.css'))
    ? fs.readFileSync(path.join(extDirPath, 'flow-appearance.css'), 'utf8')
    : '';
  wc.on('dom-ready', () => {
    try {
      const u = wc.getURL() || '';
      if (/^https?:\/\/(?:flow\.google\.com|labs\.google|[^/]+\.labs\.google)/i.test(u)) {
        if (cachedProjCss) wc.insertCSS(cachedProjCss).catch(() => {});
        if (/^https?:\/\/flow\.google\.com/i.test(u) && cachedAppCss) {
          wc.insertCSS(cachedAppCss).catch(() => {});
        }
      }
      sendUserMaskToFlow();
    } catch (_) {}
  });

  // Hard security: block DevTools shortcuts and Google Admin account/billing pages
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

// ── Slot Sync & Launch Flow ──
async function fetchSlotsList(mode = 'google_flow') {
  const qMode = mode === 'nano_banana' ? 'nano' : 'flow';
  const res = await apiFetch(`/api/slots?mode=${qMode}&includeCookies=1&ext_v=2.0`);
  if (!res.ok || !res.data) {
    throw new Error(res.data?.message || res.data?.error || 'Could not fetch server slots.');
  }
  if (res.data.flowLocked) {
    throw new Error(res.data.message || 'Your plan is locked or expired. Please renew your plan.');
  }
  runtime.slots = Array.isArray(res.data.slots) ? res.data.slots : (Array.isArray(res.data.files) ? res.data.files : []);
  runtime.assignedServer = res.data.assignedServer || null;
  runtime.accessPolicy = res.data.accessPolicy || {};
  if (res.data.slotsVersion) runtime.lastSlotsVersion = String(res.data.slotsVersion);
  return res.data;
}

async function launchSlot(slotNum, opts = {}) {
  const mode = slotNum >= 11 ? 'nano_banana' : 'google_flow';
  runtime.activeMode = mode;
  runtime.activeSlot = slotNum;
  saveVaultState();

  sendToUi('pakflow:flow-status', { loading: true, message: `Syncing Server ${slotNum}...` });

  // Use inline cookies from /api/slots if present for assigned slot, else fetch /api/cookies/{slotNum}
  let cookies = null;
  let versionTs = 0;
  const cachedSlot = runtime.slots.find((s) => Number(s.slotNumber) === Number(slotNum));
  if (!opts.forceRefetch && cachedSlot && Array.isArray(cachedSlot.cookies) && cachedSlot.cookies.length > 0) {
    cookies = cachedSlot.cookies;
    versionTs = Number(cachedSlot.versionTs || 0);
  } else {
    const hdrs = {};
    if (!opts.forceRefetch && runtime.lastSlotEtag && runtime.activeSlot === slotNum) {
      hdrs['If-None-Match'] = runtime.lastSlotEtag;
    }
    const cRes = await apiFetch(`/api/cookies/${slotNum}?ext_v=2.0`, { headers: hdrs });
    if (cRes.status === 401 && cRes.data?.forceLogout) {
      await handleForcedLogout(cRes.data.error || 'Session expired or signed in on another device.');
      return { ok: false, error: cRes.data.error };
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
    cookies = Array.isArray(cRes.data.cookies) ? cRes.data.cookies : (Array.isArray(cRes.data.data) ? cRes.data.data : []);
    versionTs = Number(cRes.data.versionTs || 0);
    const etag = cRes.headers?.get?.('etag');
    if (etag) runtime.lastSlotEtag = etag;
  }

  if (!cookies || cookies.length === 0) {
    throw new Error(`Server ${slotNum} currently has no active session cookies. Please select another server.`);
  }

  const view = await ensureFlowView(slotNum);
  const injected = await injectCookiesIntoSession(view.webContents.session, cookies);
  if (injected <= 0) {
    throw new Error('Failed to inject session cookies into secure workspace.');
  }

  // Extract SAPISID for credit-tracker / Flow UI parity
  const sapisidCookie = cookies.find((c) => c && (c.name === '__Secure-3PAPISID' || c.name === 'SAPISID' || c.name === '__Secure-1PAPISID') && c.value);
  runtime.currentSapisid = sapisidCookie ? String(sapisidCookie.value) : '';

  runtime.cookieHash = crypto.createHash('md5').update(JSON.stringify(cookies.map((c) => [c.name, c.value]))).digest('hex');
  if (versionTs > 0) runtime.lastSlotsVersion = String(versionTs);

  setFlowViewVisible(true);
  const targetUrl = mode === 'nano_banana' ? NANO_HOME_URL : FLOW_HOME_URL;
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
      if (res.status === 401 || res.data?.forceLogout) {
        await handleForcedLogout(res.data?.error || res.data?.message || 'Session ended.');
        return;
      }
      if (res.ok && res.data?.user) {
        runtime.user = res.data.user;
        sendUserMaskToFlow();
        sendToUi('pakflow:state-sync', getPublicUiState());
        if (String(runtime.user.status || '').toLowerCase() === 'suspended' || Number(runtime.user.daysRemaining ?? 1) <= 0) {
          await handleForcedLogout('Your plan has expired or been suspended. Please contact support.');
        }
      }
    } catch (_) {}
  }, 60000);

  // 2) Lightweight /api/slots/version check every 45s — silently updates RAM cookies ONLY, NEVER navigates away from active project!
  runtime.timers.cookieSync = setInterval(async () => {
    if (!runtime.token || !flowView || flowView.webContents.isDestroyed()) return;
    try {
      const vr = await apiFetch(`/api/slots/version?slot=${runtime.activeSlot}`);
      if (!vr.ok || !vr.data) return;
      const remoteVer = String(vr.data.version || '');
      if (!runtime.lastSlotsVersion) {
        runtime.lastSlotsVersion = remoteVer;
        return;
      }
      if (remoteVer && remoteVer !== runtime.lastSlotsVersion) {
        runtime.lastSlotsVersion = remoteVer;
        runtime.lastSlotEtag = '';
        const cRes = await apiFetch(`/api/cookies/${runtime.activeSlot}?ext_v=2.0`);
        if (cRes.ok && cRes.data && !cRes.data.flowLocked) {
          const freshCookies = Array.isArray(cRes.data.cookies) ? cRes.data.cookies : (Array.isArray(cRes.data.data) ? cRes.data.data : []);
          if (freshCookies.length > 0 && flowView && !flowView.webContents.isDestroyed()) {
            await injectCookiesIntoSession(flowView.webContents.session, freshCookies);
            const sapisidCookie = freshCookies.find((c) => c && (c.name === '__Secure-3PAPISID' || c.name === 'SAPISID' || c.name === '__Secure-1PAPISID') && c.value);
            if (sapisidCookie) runtime.currentSapisid = String(sapisidCookie.value);
            sendUserMaskToFlow();
          }
        }
      }
    } catch (_) {}
  }, 45000);
}

async function handleForcedLogout(reason) {
  stopBackgroundLoops();
  runtime.token = null;
  runtime.user = null;
  runtime.slots = [];
  runtime.lastSlotEtag = '';
  saveVaultState();
  setFlowViewVisible(false);
  if (flowView && mainWindow && !mainWindow.isDestroyed()) {
    try {
      mainWindow.contentView.removeChildView(flowView);
      const oldSes = flowView.webContents.session;
      flowView.webContents.close({ waitForBeforeUnload: false });
      await oldSes.clearStorageData().catch(() => {});
    } catch (_) {}
    flowView = null;
    currentFlowPartition = null;
  }
  sendToUi('pakflow:forced-logout', { reason: reason || 'Signed out.' });
  sendToUi('pakflow:state-sync', getPublicUiState());
}

// ── Zero-Uninstall Auto-Updater (`electron-updater`) ──
async function initAutoUpdater() {
  if (!autoUpdater || !app.isPackaged) return;
  autoUpdater.autoDownload = true;
  autoUpdater.autoInstallOnAppQuit = true;

  autoUpdater.on('checking-for-update', () => {
    runtime.updateState = { status: 'checking', version: '', percent: 0, forceUpdate: false, message: 'Checking for updates...' };
    sendToUi('pakflow:update-state', runtime.updateState);
  });
  autoUpdater.on('update-available', (info) => {
    runtime.updateState = {
      status: 'downloading',
      version: String(info?.version || ''),
      percent: 0,
      forceUpdate: runtime.updateState.forceUpdate,
      message: `Downloading v${info?.version || ''} in background...`,
    };
    sendToUi('pakflow:update-state', runtime.updateState);
  });
  autoUpdater.on('download-progress', (prog) => {
    runtime.updateState = Object.assign({}, runtime.updateState, {
      status: 'downloading',
      percent: Math.round(Number(prog?.percent || 0)),
    });
    sendToUi('pakflow:update-state', runtime.updateState);
  });
  autoUpdater.on('update-downloaded', (info) => {
    runtime.updateState = {
      status: 'downloaded',
      version: String(info?.version || runtime.updateState.version || ''),
      percent: 100,
      forceUpdate: runtime.updateState.forceUpdate,
      message: `Update v${info?.version || ''} ready! Click Restart to update (3s, no uninstall).`,
    };
    sendToUi('pakflow:update-state', runtime.updateState);
  });
  autoUpdater.on('update-not-available', () => {
    runtime.updateState = { status: 'idle', version: '', percent: 0, forceUpdate: false, message: '' };
    sendToUi('pakflow:update-state', runtime.updateState);
  });
  autoUpdater.on('error', () => {
    runtime.updateState = { status: 'idle', version: '', percent: 0, forceUpdate: false, message: '' };
    sendToUi('pakflow:update-state', runtime.updateState);
  });

  const runCheck = async () => {
    try {
      // Dynamically fetch Admin-configured feed URL (supports GitHub Releases OR flowbypak.com/downloads/desktop/)
      const cfg = await apiFetch('/api/desktop/config');
      if (cfg.ok && cfg.data?.desktopApp) {
        const dApp = cfg.data.desktopApp;
        runtime.updateState.forceUpdate = Boolean(dApp.forceUpdate);
        if (dApp.updateFeedUrl && /^https?:\/\//i.test(String(dApp.updateFeedUrl))) {
          autoUpdater.setFeedURL({ provider: 'generic', url: String(dApp.updateFeedUrl) });
        }
      }
      await autoUpdater.checkForUpdates().catch(() => {});
    } catch (_) {}
  };

  setTimeout(runCheck, 4000);
  runtime.timers.updateCheck = setInterval(runCheck, 2 * 3600 * 1000);
}

function getPublicUiState() {
  return {
    appVersion: APP_VERSION,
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
        await Promise.all([fetchSlotsList('google_flow').catch(() => {}), fetchAdminProxies()]);
        const defaultSlot = Number(runtime.assignedServer?.defaultSlot || runtime.activeSlot || 1);
        startBackgroundLoops();
        launchSlot(defaultSlot).catch((err) => {
          sendToUi('pakflow:toast', { text: err.message || 'Could not launch Flow slot', type: 'error' });
        });
      } else if (me.status === 401) {
        runtime.token = null;
        runtime.user = null;
        saveVaultState();
      }
    } catch (_) {}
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
    saveVaultState();

    await Promise.all([fetchSlotsList('google_flow'), fetchAdminProxies()]);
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
    const nextMode = mode || (Number(slotNumber) >= 11 ? 'nano_banana' : 'google_flow');
    if (nextMode !== runtime.activeMode) {
      await fetchSlotsList(nextMode);
    }
    const targetNum = Number(slotNumber) || (nextMode === 'nano_banana' ? 11 : Number(runtime.assignedServer?.defaultSlot || 1));
    await launchSlot(targetNum, { forceRefetch: true });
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

ipcMain.handle('pakflow:set-modal-open', (_e, isOpen) => {
  uiModalOpen = Boolean(isOpen);
  layoutFlowView();
  return { ok: true };
});

ipcMain.handle('pakflow:check-update-now', async () => {
  if (!autoUpdater || !app.isPackaged) {
    return { ok: true, status: 'up-to-date', version: APP_VERSION, message: `Running v${APP_VERSION}` };
  }
  try {
    const cfg = await apiFetch('/api/desktop/config').catch(() => ({ ok: false }));
    const feedUrl = (cfg.ok && cfg.data?.desktopApp?.updateFeedUrl && /^https?:\/\//i.test(String(cfg.data.desktopApp.updateFeedUrl)))
      ? String(cfg.data.desktopApp.updateFeedUrl)
      : 'https://github.com/pakrizwan69/flow/releases/latest/download/';
    autoUpdater.setFeedURL({ provider: 'generic', url: feedUrl });
    const res = await autoUpdater.checkForUpdates();
    const remoteVer = String(res?.updateInfo?.version || APP_VERSION);
    if (remoteVer && remoteVer !== APP_VERSION) {
      return { ok: true, status: 'available', version: remoteVer, message: `Downloading update v${remoteVer}...` };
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

// ── Direct-Injection Flow Engine Storage & Runtime Message Handlers ──
function getUserExtStoreBucket() {
  const em = String(runtime.user?.email || '').toLowerCase();
  if (!em) return null;
  const key = '__extstore_' + em;
  if (!runtime.myProjectsByEmail[key] || typeof runtime.myProjectsByEmail[key] !== 'object') {
    runtime.myProjectsByEmail[key] = {};
  }
  return runtime.myProjectsByEmail[key];
}

function saveProjectToExtStore(item) {
  const bucket = getUserExtStoreBucket();
  if (!bucket || !item || !item.id) return 0;
  const email = String(runtime.user?.email || '').toLowerCase();
  const slotStr = 'slot_' + Number(runtime.activeSlot || 1);
  const id = String(item.id).trim();
  const list = Array.isArray(bucket.myProjectsUnified) ? bucket.myProjectsUnified.slice() : [];
  const idx = list.findIndex((p) => p && String(p.id).toLowerCase() === id.toLowerCase());
  const nextEntry = Object.assign(idx >= 0 ? list[idx] : {}, {
    id,
    rawId: item.rawId ? String(item.rawId) : id,
    url: item.url ? String(item.url) : (idx >= 0 ? list[idx].url : `https://flow.google.com/project/${id}`),
    title: item.title ? String(item.title) : (idx >= 0 ? list[idx].title : ''),
    prompt: item.prompt ? String(item.prompt) : (idx >= 0 ? list[idx].prompt : ''),
    thumbnail: item.thumbnail ? String(item.thumbnail) : (idx >= 0 ? list[idx].thumbnail : ''),
    slot: slotStr,
    ownerEmail: email,
    confirmed: true,
    updatedAt: Date.now(),
  });
  if (idx >= 0) list.splice(idx, 1);
  list.unshift(nextEntry);
  bucket.myProjectsUnified = list.slice(0, 120);
  bucket.myProjectsByIp = { default: bucket.myProjectsUnified };
  saveVaultState();
  sendUserMaskToFlow();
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
  for (const k of persistKeys) {
    if (Object.prototype.hasOwnProperty.call(items, k)) {
      bucket[k] = items[k];
      dirty = true;
    }
  }
  if (dirty) saveVaultState();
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
ipcMain.handle('pakflow:ext-runtime-message', async (_e, msg) => {
  if (!msg || typeof msg !== 'object') return { ok: false };
  const t = String(msg.type || '');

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
      const res = await apiFetch('/api/user/deduct-credits?ext_v=2.0', {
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
      for (const patch of msg.patches) {
        if (!patch || !patch.id) continue;
        const p = bucket.myProjectsUnified.find((x) => x && String(x.id).toLowerCase() === String(patch.id).toLowerCase());
        if (p) {
          if (patch.title) p.title = String(patch.title);
          if (patch.thumbnail) p.thumbnail = String(patch.thumbnail);
          if (patch.prompt) p.prompt = String(patch.prompt);
        }
      }
      bucket.myProjectsByIp = { default: bucket.myProjectsUnified };
      saveVaultState();
      sendUserMaskToFlow();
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
    }
    return { ok: true };
  }

  if (t === 'PAKFLOW_OPEN_SAVED_PROJECT' && msg.url) {
    if (flowView && !flowView.webContents.isDestroyed()) {
      flowView.webContents.loadURL(String(msg.url)).catch(() => {});
    }
    return { ok: true };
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

app.whenReady().then(() => {
  createMainWindow();
  initAutoUpdater();
});

app.on('window-all-closed', () => {
  stopBackgroundLoops();
  if (process.platform !== 'darwin') {
    app.quit();
  }
});
